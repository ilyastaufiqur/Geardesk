<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Services\QrCodeService;
use CodeIgniter\HTTP\RedirectResponse;
use Config\Database;
use Config\Services;

class ScanController extends BaseController
{
    private QrCodeService $qrService;

    public function __construct()
    {
        $this->qrService = new QrCodeService();
    }

    public function index(?string $assetCode = null): string|RedirectResponse
    {
        $session = session();

        if ($session->get('is_logged_in') !== true) {
            $targetPath = $assetCode !== null && trim($assetCode) !== ''
                ? '/scan/' . rawurlencode(strtoupper(trim($assetCode)))
                : '/scan';
            $safeIntended = $this->qrService->sanitizeIntendedUrl($targetPath);
            if ($safeIntended !== null) {
                $session->set('intended_url', $safeIntended);
            }

            return redirect()->to(site_url('login'))->with('error', 'Silakan login terlebih dahulu untuk mengakses data aset dan membuat tiket.');
        }

        $queryCode = $assetCode !== null && trim($assetCode) !== ''
            ? strtoupper(trim($assetCode))
            : strtoupper(trim((string) ($this->request->getGet('code') ?? '')));

        $lookupResult = null;
        if ($queryCode !== '') {
            $throttler = Services::throttler();
            $rateKey   = 'qr_lookup_' . (int) ($session->get('user_id') ?? 0) . '_' . md5((string) $this->request->getIPAddress());
            if ($throttler->check($rateKey, 60, MINUTE) === false) {
                return redirect()->to(site_url('scan'))->with('error', 'Terlalu banyak permintaan pencarian kode aset. Tunggu sebentar sebelum mencoba lagi.');
            }

            $lookupResult = $this->qrService->resolveAndValidateAsset($queryCode);
        }

        $db     = Database::connect();
        $userId = (int) ($session->get('user_id') ?? 0);
        $unreadNotifications = 0;
        if ($db->tableExists('notifications') && $userId > 0) {
            $unreadNotifications = (int) $db->table('notifications')
                ->where('user_id', $userId)
                ->where('is_read', 0)
                ->countAllResults();
        }

        return view('scan/index', [
            'title'                        => 'Scan QR Aset — GearDesk IT Helpdesk',
            'page_heading'                 => 'Scan QR & Lookup Kode Aset',
            'query_code'                   => $queryCode,
            'lookup_result'                => $lookupResult,
            'unread_notifications_count' => $unreadNotifications,
        ]);
    }

    public function lookup(): RedirectResponse
    {
        $throttler = Services::throttler();
        $rateKey   = 'qr_lookup_' . (int) (session()->get('user_id') ?? 0) . '_' . md5((string) $this->request->getIPAddress());
        if ($throttler->check($rateKey, 60, MINUTE) === false) {
            return redirect()->to(site_url('scan'))->with('error', 'Terlalu banyak permintaan pencarian kode aset. Coba lagi dalam satu menit.');
        }

        $code = strtoupper(trim((string) $this->request->getPost('asset_code')));
        if ($code === '') {
            return redirect()->to(site_url('scan'))->with('error', 'Silakan masukkan kode aset terlebih dahulu.');
        }

        return redirect()->to(site_url('scan/' . rawurlencode($code)));
    }
}
