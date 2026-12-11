<?php

declare(strict_types=1);

namespace App\Services;

use chillerlan\QRCode\Common\EccLevel;
use chillerlan\QRCode\QRCode;
use chillerlan\QRCode\QROptions;
use CodeIgniter\Database\ConnectionInterface;
use Config\Database;

class QrCodeService
{
    private ConnectionInterface $db;

    public function __construct(?ConnectionInterface $db = null)
    {
        $this->db = $db ?? Database::connect();
    }

    /**
     * Membangun URL tujuan QR yang hanya memuat kode aset sebagai identifier.
     */
    public function buildScanUrl(string $assetCode): string
    {
        $cleanCode = strtoupper(trim($assetCode));

        return rtrim(site_url('scan/' . rawurlencode($cleanCode)), '/');
    }

    /**
     * Memastikan record pada asset_qr_codes tersedia dan mengembalikan payload QR.
     *
     * @return array<string, mixed>|null
     */
    public function ensureAssetQr(int $assetId, ?int $actorId = null): ?array
    {
        $asset = $this->db->table('assets AS a')
            ->select(
                'a.id, a.asset_code, a.name, a.status, a.condition, a.brand, a.model, ' .
                    'ac.name AS category_name, d.name AS department_name, ' .
                    'r.code AS room_code, r.name AS room_name, f.name AS floor_name, b.name AS building_name'
            )
            ->join('asset_categories AS ac', 'ac.id = a.category_id', 'left')
            ->join('departments AS d', 'd.id = a.department_id', 'left')
            ->join('rooms AS r', 'r.id = a.room_id', 'left')
            ->join('floors AS f', 'f.id = r.floor_id', 'left')
            ->join('buildings AS b', 'b.id = f.building_id', 'left')
            ->where('a.id', $assetId)
            ->where('a.deleted_at', null)
            ->get()
            ->getRowArray();

        if ($asset === null) {
            return null;
        }

        $assetCode = strtoupper(trim((string) $asset['asset_code']));
        $scanUrl   = $this->buildScanUrl($assetCode);
        $now       = date('Y-m-d H:i:s');

        $qrRow = null;
        if ($this->db->tableExists('asset_qr_codes')) {
            $qrRow = $this->db->table('asset_qr_codes')
                ->where('asset_id', $assetId)
                ->get()
                ->getRowArray();

            if ($qrRow === null) {
                $this->db->table('asset_qr_codes')->insert([
                    'asset_id'     => $assetId,
                    'qr_payload'   => $scanUrl,
                    'generated_by' => $actorId,
                    'generated_at' => $now,
                    'created_at'   => $now,
                    'updated_at'   => $now,
                ]);
                $qrRow = $this->db->table('asset_qr_codes')
                    ->where('asset_id', $assetId)
                    ->get()
                    ->getRowArray();
            } elseif ((string) ($qrRow['qr_payload'] ?? '') !== $scanUrl) {
                $this->db->table('asset_qr_codes')
                    ->where('id', (int) $qrRow['id'])
                    ->update([
                        'qr_payload' => $scanUrl,
                        'updated_at' => $now,
                    ]);
                $qrRow['qr_payload'] = $scanUrl;
            }
        }

        return [
            'asset'      => $asset,
            'asset_code' => $assetCode,
            'scan_url'   => $scanUrl,
            'qr_record'  => $qrRow,
        ];
    }

    /**
     * Mencari aset berdasarkan kode aset dan memvalidasi kelayakan pembuatan tiket QR.
     *
     * @return array{found: bool, eligible: bool, reason: string, asset: ?array<string, mixed>}
     */
    public function resolveAndValidateAsset(string $rawCode): array
    {
        $code = strtoupper(trim($rawCode));
        if ($code === '') {
            return [
                'found'    => false,
                'eligible' => false,
                'reason'   => 'Kode aset wajib diisi.',
                'asset'    => null,
            ];
        }

        $asset = $this->db->table('assets AS a')
            ->select(
                'a.id, a.asset_code, a.name, a.status, a.condition, a.brand, a.model, ' .
                    'a.room_id, a.department_id, ac.name AS category_name, d.name AS department_name, ' .
                    'r.code AS room_code, r.name AS room_name, f.name AS floor_name, b.name AS building_name'
            )
            ->join('asset_categories AS ac', 'ac.id = a.category_id', 'left')
            ->join('departments AS d', 'd.id = a.department_id', 'left')
            ->join('rooms AS r', 'r.id = a.room_id', 'left')
            ->join('floors AS f', 'f.id = r.floor_id', 'left')
            ->join('buildings AS b', 'b.id = f.building_id', 'left')
            ->where('a.asset_code', $code)
            ->where('a.deleted_at', null)
            ->get()
            ->getRowArray();

        if ($asset === null) {
            return [
                'found'    => false,
                'eligible' => false,
                'reason'   => 'Kode aset "' . $code . '" tidak ditemukan atau sudah diarsipkan. Anda tetap dapat membuat tiket gangguan non-aset.',
                'asset'    => null,
            ];
        }

        $status = strtolower((string) ($asset['status'] ?? 'inactive'));
        if ($status !== 'active') {
            $statusLabel = match ($status) {
                'maintenance' => 'Maintenance (sedang dalam perawatan)',
                'disposed'    => 'Disposed (telah dihapuskan/dilepas)',
                default       => 'Inactive (tidak aktif)',
            };

            return [
                'found'    => true,
                'eligible' => false,
                'reason'   => 'Aset ' . $code . ' berstatus ' . $statusLabel . ' sehingga tidak dapat dibuatkan tiket baru melalui QR.',
                'asset'    => $asset,
            ];
        }

        return [
            'found'    => true,
            'eligible' => true,
            'reason'   => 'Aset aktif terverifikasi dan siap dibuatkan tiket.',
            'asset'    => $asset,
        ];
    }

    /**
     * Memvalidasi intended URL agar hanya mengarah ke path internal yang aman (anti open redirect).
     */
    public function sanitizeIntendedUrl(?string $url): ?string
    {
        if ($url === null) {
            return null;
        }

        $trimmed = trim($url);
        if ($trimmed === '') {
            return null;
        }

        // Tolak URL penuh ber-skema, protocol-relative (//), backslash, atau karakter kontrol
        if (
            str_contains($trimmed, '://')
            || str_starts_with($trimmed, '//')
            || str_contains($trimmed, '\\')
            || preg_match('/[\x00-\x1F\x7F]/', $trimmed) === 1
        ) {
            return null;
        }

        $parts = parse_url($trimmed);
        if ($parts === false || isset($parts['scheme']) || isset($parts['host']) || isset($parts['user']) || isset($parts['pass'])) {
            return null;
        }

        $path = $parts['path'] ?? '';
        if ($path === '' || !str_starts_with($path, '/')) {
            return null;
        }

        $query    = isset($parts['query']) && $parts['query'] !== '' ? '?' . $parts['query'] : '';
        $fragment = isset($parts['fragment']) && $parts['fragment'] !== '' ? '#' . $parts['fragment'] : '';

        return $path . $query . $fragment;
    }

    /**
     * Menghasilkan data SVG QR Code standar ISO/IEC 18004 agar dapat dipindai oleh html5-qrcode dan kamera ponsel.
     */
    public function generateQrSvg(string $payload, int $size = 220): string
    {
        $options = new QROptions([
            'eccLevel'      => EccLevel::M,
            'addQuietzone'  => true,
            'quietzoneSize' => 4,
        ]);

        $qr = new QRCode($options);
        $qr->addByteSegment($payload);
        $matrix = $qr->getQRMatrix();

        $total = $matrix->getSize();
        $cell  = $size / $total;

        $rects = '';
        for ($y = 0; $y < $total; $y++) {
            for ($x = 0; $x < $total; $x++) {
                if ($matrix->check($x, $y)) {
                    $px = round($x * $cell, 2);
                    $py = round($y * $cell, 2);
                    $pw = round($cell + 0.35, 2);
                    $rects .= '<rect x="' . $px . '" y="' . $py . '" width="' . $pw . '" height="' . $pw . '" fill="#0F172A"/>';
                }
            }
        }

        return '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 ' . $size . ' ' . $size . '" width="' . $size . '" height="' . $size . '" shape-rendering="crispEdges" role="img" aria-label="QR Code">'
            . '<rect width="' . $size . '" height="' . $size . '" fill="#FFFFFF"/>'
            . $rects
            . '</svg>';
    }
}
