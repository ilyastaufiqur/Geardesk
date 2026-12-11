<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Services\QrCodeService;
use CodeIgniter\HTTP\RedirectResponse;
use Config\Database;

class AuthController extends BaseController
{
    public function loginForm(): string|RedirectResponse
    {
        if (session()->get('is_logged_in') === true) {
            return redirect()->to(site_url('dashboard'));
        }

        return view('auth/login', [
            'title' => 'Masuk — GearDesk IT Helpdesk',
        ]);
    }

    public function attemptLogin(): RedirectResponse
    {
        if (!$this->validate([
            'email'    => 'required|valid_email',
            'password' => 'required|min_length[4]',
        ])) {
            return redirect()->back()->withInput()->with('error', 'Format email atau password tidak valid.');
        }

        $email    = strtolower(trim((string) $this->request->getPost('email')));
        $password = (string) $this->request->getPost('password');

        $db   = Database::connect();
        $user = $db->table('users AS u')
            ->select('u.*, r.slug AS role_slug, r.name AS role_name')
            ->join('roles AS r', 'r.id = u.role_id', 'left')
            ->where('LOWER(u.email)', $email)
            ->where('u.deleted_at', null)
            ->get()
            ->getRowArray();

        if ($user === null || !password_verify($password, (string) $user['password_hash'])) {
            return redirect()->back()->withInput()->with('error', 'Email atau password salah.');
        }

        if ((int) ($user['is_active'] ?? 0) !== 1) {
            return redirect()->back()->withInput()->with('error', 'Akun Anda sedang nonaktif. Hubungi administrator IT.');
        }

        $session     = session();
        $intendedRaw = $session->get('intended_url');
        $session->regenerate(true);
        $session->remove('intended_url');

        $permRows = $db->table('role_permissions AS rp')
            ->select('p.slug')
            ->join('permissions AS p', 'p.id = rp.permission_id', 'inner')
            ->where('rp.role_id', (int) $user['role_id'])
            ->get()
            ->getResultArray();
        $userPermissions = array_map(static fn (array $r): string => (string) $r['slug'], $permRows);

        $db->table('users')
            ->where('id', (int) $user['id'])
            ->update(['last_login_at' => date('Y-m-d H:i:s')]);

        $session->set([
            'is_logged_in'     => true,
            'user_id'          => (int) $user['id'],
            'user_name'        => (string) $user['name'],
            'user_email'       => (string) $user['email'],
            'role_id'          => (int) $user['role_id'],
            'user_role'        => strtolower((string) ($user['role_slug'] ?? 'employee')),
            'role_name'        => (string) ($user['role_name'] ?? 'Employee'),
            'user_permissions' => $userPermissions,
            'user_is_active'   => (int) ($user['is_active'] ?? 0),
            'department_id'    => $user['department_id'] !== null ? (int) $user['department_id'] : null,
            'logged_in_at'     => date('Y-m-d H:i:s'),
        ]);

        $qrService    = new QrCodeService();
        $safeIntended = $qrService->sanitizeIntendedUrl(is_string($intendedRaw) ? $intendedRaw : null);
        if ($safeIntended !== null) {
            return redirect()->to(site_url(ltrim($safeIntended, '/')))->with('success', 'Selamat datang kembali, ' . (string) $user['name'] . '.');
        }

        return redirect()->to(site_url('dashboard'))->with('success', 'Selamat datang kembali, ' . (string) $user['name'] . '.');
    }

    public function logout(): RedirectResponse
    {
        $session = session();
        $session->remove(['is_logged_in', 'user_id', 'user_name', 'user_email', 'role_id', 'user_role', 'role_name', 'user_permissions', 'user_is_active', 'department_id', 'logged_in_at', 'intended_url']);
        $session->destroy();

        return redirect()->to(site_url('login'))->with('success', 'Anda telah keluar dari sesi.');
    }
}
