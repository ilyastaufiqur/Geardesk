<?php

declare(strict_types=1);

namespace App\Filters;

use CodeIgniter\Filters\FilterInterface;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;

class PermissionFilter implements FilterInterface
{
    public function before(RequestInterface $request, $arguments = null)
    {
        $session = session();

        if (!$session->get('is_logged_in')) {
            return redirect()->to(site_url('login'))
                ->with('error', 'Silakan login terlebih dahulu.');
        }

        $requiredPermissions = array_map(
            static fn ($perm): string => strtolower(trim((string) $perm)),
            is_array($arguments) ? $arguments : []
        );

        $rawPerms = $session->get('user_permissions');
        if (!is_array($rawPerms)) {
            $roleId = (int) ($session->get('role_id') ?? 0);
            if ($roleId <= 0 && !empty($session->get('user_role'))) {
                $db      = \Config\Database::connect();
                $roleRow = $db->table('roles')->where('slug', strtolower((string) $session->get('user_role')))->get()->getRowArray();
                $roleId  = $roleRow !== null ? (int) $roleRow['id'] : 0;
            }
            if ($roleId > 0) {
                $db       = \Config\Database::connect();
                $permRows = $db->table('role_permissions AS rp')
                    ->select('p.slug')
                    ->join('permissions AS p', 'p.id = rp.permission_id', 'inner')
                    ->where('rp.role_id', $roleId)
                    ->get()
                    ->getResultArray();
                $rawPerms = array_map(static fn (array $r): string => (string) $r['slug'], $permRows);
            } else {
                $rawPerms = [];
            }
        }

        $userPermissions = array_map(
            static fn ($perm): string => strtolower(trim((string) $perm)),
            $rawPerms
        );

        foreach ($requiredPermissions as $perm) {
            if ($perm !== '' && !in_array($perm, $userPermissions, true)) {
                if ($request->isAJAX()) {
                    return service('response')
                        ->setStatusCode(403)
                        ->setJSON([
                            'status'  => 'error',
                            'message' => 'Anda tidak memiliki izin (permission) untuk melakukan aksi ini.',
                        ]);
                }

                return redirect()->to(site_url('dashboard'))
                    ->with('error', 'Akses ditolak: izin operasi tidak mencukupi.');
            }
        }

        return null;
    }

    public function after(RequestInterface $request, ResponseInterface $response, $arguments = null)
    {
        return null;
    }
}
