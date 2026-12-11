<?php

declare(strict_types=1);

namespace App\Filters;

use CodeIgniter\Filters\FilterInterface;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;

class AuthFilter implements FilterInterface
{
    public function before(RequestInterface $request, $arguments = null)
    {
        $session = session();

        if (!$session->get('is_logged_in') || empty($session->get('user_id'))) {
            $path = trim($request->getUri()->getPath(), '/');
            if ($path !== '' && $path !== 'login' && $path !== 'logout') {
                $intended = '/' . ltrim($path, '/');
                $query    = $request->getUri()->getQuery();
                if ($query !== '') {
                    $intended .= '?' . $query;
                }
                $session->set('intended_url', $intended);
            }

            if ($request->isAJAX()) {
                return service('response')
                    ->setStatusCode(401)
                    ->setJSON([
                        'status'  => 'error',
                        'message' => 'Sesi berakhir atau belum login. Silakan masuk terlebih dahulu.',
                    ]);
            }

            return redirect()->to(site_url('login'))
                ->with('error', 'Silakan login terlebih dahulu untuk mengakses halaman ini.');
        }

        $userId = (int) ($session->get('user_id') ?? 0);
        if ((int) ($session->get('user_is_active') ?? 0) !== 1) {
            $session->destroy();

            if ($request->isAJAX()) {
                return service('response')
                    ->setStatusCode(401)
                    ->setJSON([
                        'status'  => 'error',
                        'message' => 'Akun Anda tidak aktif. Hubungi Administrator.',
                    ]);
            }

            return redirect()->to(site_url('login'))
                ->with('error', 'Akun Anda tidak aktif. Hubungi Administrator.');
        }

        // Verifikasi status aktif akun secara real-time di database agar penonaktifan oleh Admin langsung berlaku
        $db = \Config\Database::connect();
        if ($db->tableExists('users') && $userId > 0) {
            $userRow = $db->table('users')
                ->select('id, is_active, deleted_at')
                ->where('id', $userId)
                ->get()
                ->getRowArray();

            if ($userRow === null || (int) ($userRow['is_active'] ?? 0) !== 1 || $userRow['deleted_at'] !== null) {
                $session->destroy();

                if ($request->isAJAX()) {
                    return service('response')
                        ->setStatusCode(401)
                        ->setJSON([
                            'status'  => 'error',
                            'message' => 'Akun Anda telah dinonaktifkan atau diarsipkan.',
                        ]);
                }

                return redirect()->to(site_url('login'))
                    ->with('error', 'Akun Anda tidak aktif atau telah diarsipkan. Hubungi Administrator.');
            }
        }

        return null;
    }

    public function after(RequestInterface $request, ResponseInterface $response, $arguments = null)
    {
        return null;
    }
}
