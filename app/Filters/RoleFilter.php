<?php

declare(strict_types=1);

namespace App\Filters;

use CodeIgniter\Filters\FilterInterface;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;

class RoleFilter implements FilterInterface
{
    public function before(RequestInterface $request, $arguments = null)
    {
        $session = session();

        if (!$session->get('is_logged_in')) {
            return redirect()->to(site_url('login'))
                ->with('error', 'Silakan login terlebih dahulu.');
        }

        $allowedRoles = array_map(
            static fn ($role): string => strtolower(trim((string) $role)),
            is_array($arguments) ? $arguments : []
        );

        $currentRole = strtolower(trim((string) ($session->get('user_role') ?? '')));

        if ($allowedRoles !== [] && !in_array($currentRole, $allowedRoles, true)) {
            if ($request->isAJAX()) {
                return service('response')
                    ->setStatusCode(403)
                    ->setJSON([
                        'status'  => 'error',
                        'message' => 'Anda tidak memiliki hak akses (role) untuk tindakan ini.',
                    ]);
            }

            return redirect()->to(site_url('dashboard'))
                ->with('error', 'Akses ditolak: peran Anda tidak berwenang membuka halaman tersebut.');
        }

        return null;
    }

    public function after(RequestInterface $request, ResponseInterface $response, $arguments = null)
    {
        return null;
    }
}
