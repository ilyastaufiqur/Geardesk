<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Services\NotificationService;
use CodeIgniter\HTTP\RedirectResponse;

class NotificationController extends BaseController
{
    private NotificationService $notifService;

    public function __construct()
    {
        $this->notifService = new NotificationService();
    }

    public function index(): string
    {
        $userId        = (int) (session()->get('user_id') ?? 0);
        $notifications = $this->notifService->getForUser($userId, 100);
        $unreadCount   = count(array_filter($notifications, static fn (array $n): bool => (int) ($n['is_read'] ?? 0) === 0));

        return view('notifications/index', [
            'title'                        => 'Notifikasi In-App — GearDesk IT',
            'page_heading'                 => 'Pusat Notifikasi',
            'notifications'                => $notifications,
            'unread_notifications_count' => $unreadCount,
        ]);
    }

    public function markRead(int $id): RedirectResponse
    {
        $userId = (int) (session()->get('user_id') ?? 0);
        $this->notifService->markRead($id, $userId);

        $redirect = trim((string) ($this->request->getPost('redirect_url') ?? ''));
        if ($redirect !== '' && str_starts_with($redirect, '/') && !str_starts_with($redirect, '//')) {
            return redirect()->to($redirect);
        }

        return redirect()->to(site_url('notifications'))->with('success', 'Notifikasi ditandai sudah dibaca.');
    }

    public function markAllRead(): RedirectResponse
    {
        $userId = (int) (session()->get('user_id') ?? 0);
        $this->notifService->markAllRead($userId);

        return redirect()->to(site_url('notifications'))->with('success', 'Seluruh notifikasi ditandai sudah dibaca.');
    }
}
