<?php

declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Controllers\BaseController;
use App\Services\QrCodeService;
use CodeIgniter\HTTP\RedirectResponse;
use CodeIgniter\HTTP\ResponseInterface;
use Config\Database;

class QrLabelController extends BaseController
{
    private QrCodeService $qrService;

    public function __construct()
    {
        $this->qrService = new QrCodeService();
    }

    public function label(int $assetId): string|RedirectResponse
    {
        $actorId = session()->get('user_id') !== null ? (int) session()->get('user_id') : null;
        $qrData  = $this->qrService->ensureAssetQr($assetId, $actorId);

        if ($qrData === null) {
            return redirect()->to(site_url('admin/assets'))->with('error', 'Aset tidak ditemukan atau sudah diarsipkan.');
        }

        $db     = Database::connect();
        $userId = (int) (session()->get('user_id') ?? 0);
        $unreadNotifications = 0;
        if ($db->tableExists('notifications') && $userId > 0) {
            $unreadNotifications = (int) $db->table('notifications')
                ->where('user_id', $userId)
                ->where('is_read', 0)
                ->countAllResults();
        }

        $svgMarkup = $this->qrService->generateQrSvg((string) $qrData['scan_url'], 220);

        return view('admin/assets/qr_label', [
            'title'                        => 'Label QR Aset ' . (string) $qrData['asset_code'] . ' — GearDesk IT',
            'page_heading'                 => 'Label QR Cetak Aset',
            'asset'                        => $qrData['asset'],
            'asset_code'                   => $qrData['asset_code'],
            'scan_url'                     => $qrData['scan_url'],
            'qr_record'                    => $qrData['qr_record'],
            'qr_svg'                       => $svgMarkup,
            'unread_notifications_count' => $unreadNotifications,
        ]);
    }

    public function downloadSvg(int $assetId): ResponseInterface|RedirectResponse
    {
        $actorId = session()->get('user_id') !== null ? (int) session()->get('user_id') : null;
        $qrData  = $this->qrService->ensureAssetQr($assetId, $actorId);

        if ($qrData === null) {
            return redirect()->to(site_url('admin/assets'))->with('error', 'Aset tidak ditemukan.');
        }

        $svg      = $this->qrService->generateQrSvg((string) $qrData['scan_url'], 360);
        $filename = 'QR-' . preg_replace('/[^A-Za-z0-9\-_]/', '_', (string) $qrData['asset_code']) . '.svg';

        return $this->response
            ->setHeader('Content-Type', 'image/svg+xml; charset=UTF-8')
            ->setHeader('Content-Disposition', 'attachment; filename="' . $filename . '"')
            ->setBody($svg);
    }
}
