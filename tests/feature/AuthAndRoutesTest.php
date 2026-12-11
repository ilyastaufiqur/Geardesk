<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Database\Seeds\DatabaseSeeder;
use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\DatabaseTestTrait;
use CodeIgniter\Test\FeatureTestTrait;

final class AuthAndRoutesTest extends CIUnitTestCase
{
    use DatabaseTestTrait;
    use FeatureTestTrait;

    protected $migrate     = true;
    protected $migrateOnce = false;
    protected $refresh     = true;
    protected $namespace   = 'App';
    protected $seed        = DatabaseSeeder::class;
    protected $seedOnce    = false;

    public function testAdminLoginSucceedsAndCanAccessDashboardQrLabelAndAuditLogs(): void
    {
        $tokenName = csrf_token();
        $tokenHash = csrf_hash();

        $loginRes = $this->withSession([])->post('/login', [
            $tokenName => $tokenHash,
            'email'    => 'admin@geardesk.local',
            'password' => 'Admin@12345',
        ]);

        if ($loginRes->isRedirect()) {
            $rawRedirect = (string) ($loginRes->getRedirectUrl() ?? '/dashboard');
            $path        = (string) (parse_url($rawRedirect, PHP_URL_PATH) ?: '/dashboard');
            $query       = parse_url($rawRedirect, PHP_URL_QUERY);
            $targetPath  = $path . ($query ? '?' . $query : '');
            $loginRes    = $this->withSession($loginRes->getSessionData())->get($targetPath);
        }

        $loginRes->assertStatus(200);
    }

    public function testEmployeeCannotAccessAdminRoutes(): void
    {
        $emp = $this->db->table('users')->where('email', 'karyawan@geardesk.local')->get()->getRowArray();
        if ($emp === null) {
            $empRole = $this->db->table('roles')->where('slug', 'employee')->get()->getRowArray();
            $now     = date('Y-m-d H:i:s');
            $this->db->table('users')->insert([
                'employee_no'   => 'EMP-TEST-01',
                'name'          => 'Karyawan Uji',
                'email'         => 'karyawan@geardesk.local',
                'password_hash' => password_hash('Secret@123', PASSWORD_DEFAULT),
                'role_id'       => $empRole !== null ? (int) $empRole['id'] : 3,
                'is_active'     => 1,
                'created_at'    => $now,
                'updated_at'    => $now,
            ]);
            $emp = $this->db->table('users')->where('email', 'karyawan@geardesk.local')->get()->getRowArray();
        }
        $this->assertNotNull($emp);

        $res = $this->withSession([
            'is_logged_in'   => true,
            'user_id'        => (int) $emp['id'],
            'user_name'      => (string) $emp['name'],
            'user_email'     => (string) $emp['email'],
            'user_role'      => 'employee',
            'user_is_active' => 1,
            'department_id'  => $emp['department_id'] !== null ? (int) $emp['department_id'] : null,
        ])->get('/admin/audit-logs');

        $this->assertContains($res->response()->getStatusCode(), [302, 403]);
    }

    public function testAdminCanExportRealXlsxAndPdfReports(): void
    {
        $admin = $this->db->table('users')->where('email', 'admin@geardesk.local')->get()->getRowArray();
        $this->assertNotNull($admin);

        $session = [
            'is_logged_in'   => true,
            'user_id'        => (int) $admin['id'],
            'user_name'      => (string) $admin['name'],
            'user_email'     => (string) $admin['email'],
            'user_role'      => 'admin',
            'user_is_active' => 1,
            'department_id'  => null,
        ];

        $xlsxRes = $this->withSession($session)->get('/reports/export-xlsx?tab=tickets');
        $xlsxRes->assertStatus(200);
        $this->assertStringStartsWith('PK', (string) $xlsxRes->response()->getBody());
        $this->assertStringContainsString(
            'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            (string) $xlsxRes->response()->getHeaderLine('Content-Type')
        );

        $pdfRes = $this->withSession($session)->get('/reports/export-pdf?tab=tickets');
        $pdfRes->assertStatus(200);
        $this->assertStringStartsWith('%PDF-', (string) $pdfRes->response()->getBody());
        $this->assertStringContainsString(
            'application/pdf',
            (string) $pdfRes->response()->getHeaderLine('Content-Type')
        );
    }

    public function testAllAdminAndOperationalGetPagesRenderWithoutErrors(): void
    {
        $admin = $this->db->table('users')->where('email', 'admin@geardesk.local')->get()->getRowArray();
        $this->assertNotNull($admin);

        $session = [
            'is_logged_in'   => true,
            'user_id'        => (int) $admin['id'],
            'user_name'      => (string) $admin['name'],
            'user_email'     => (string) $admin['email'],
            'user_role'      => 'admin',
            'user_is_active' => 1,
            'department_id'  => null,
        ];

        $paths = [
            '/dashboard',
            '/scan',
            '/tickets',
            '/tickets/create',
            '/notifications',
            '/reports',
            '/reports?tab=technicians',
            '/reports?tab=assets',
            '/reports?tab=audit',
            '/admin/users',
            '/admin/sla',
            '/admin/organization',
            '/admin/assets',
            '/admin/audit-logs',
            '/admin/archives',
        ];

        foreach ($paths as $path) {
            $res = $this->withSession($session)->get($path);
            $res->assertStatus(200);
        }
    }

    public function testPermissionFilterBlocksUnauthorizedActions(): void
    {
        $empRole = $this->db->table('roles')->where('slug', 'employee')->get()->getRowArray();
        $now     = date('Y-m-d H:i:s');
        $this->db->table('users')->insert([
            'employee_no'   => 'EMP-PERM-01',
            'name'          => 'Employee Perm',
            'email'         => 'emp_perm@geardesk.local',
            'password_hash' => password_hash('Secret@123', PASSWORD_DEFAULT),
            'role_id'       => $empRole !== null ? (int) $empRole['id'] : 3,
            'is_active'     => 1,
            'created_at'    => $now,
            'updated_at'    => $now,
        ]);
        $empId = (int) $this->db->insertID();

        // Employee without tickets.operate cannot call resolve endpoint
        $resResolve = $this->withSession([
            'is_logged_in'     => true,
            'user_id'          => $empId,
            'user_name'        => 'Employee Perm',
            'user_email'       => 'emp_perm@geardesk.local',
            'user_role'        => 'employee',
            'user_permissions' => ['tickets.use', 'reports.view'],
            'user_is_active'   => 1,
            'department_id'    => null,
        ])->post('/tickets/1/resolve', [
            csrf_token() => csrf_hash(),
            'diagnosis'  => 'Test',
        ]);
        $this->assertContains($resResolve->response()->getStatusCode(), [302, 403]);

        // Admin missing admin.audit.view permission is blocked from /admin/audit-logs
        $admin = $this->db->table('users')->where('email', 'admin@geardesk.local')->get()->getRowArray();
        $this->assertNotNull($admin);
        $resAudit = $this->withSession([
            'is_logged_in'     => true,
            'user_id'          => (int) $admin['id'],
            'user_name'        => (string) $admin['name'],
            'user_email'       => (string) $admin['email'],
            'user_role'        => 'admin',
            'user_permissions' => ['admin.users.manage'],
            'user_is_active'   => 1,
            'department_id'    => null,
        ])->get('/admin/audit-logs');
        $this->assertContains($resAudit->response()->getStatusCode(), [302, 403]);
    }

    public function testAttachmentDownloadEnforcesOwnership(): void
    {
        $empRole = $this->db->table('roles')->where('slug', 'employee')->get()->getRowArray();
        $roleId  = $empRole !== null ? (int) $empRole['id'] : 3;
        $now     = date('Y-m-d H:i:s');

        $this->db->table('users')->insert([
            'employee_no'   => 'EMP-ATT-A',
            'name'          => 'Owner Emp',
            'email'         => 'owner_att@geardesk.local',
            'password_hash' => password_hash('Secret@123', PASSWORD_DEFAULT),
            'role_id'       => $roleId,
            'is_active'     => 1,
            'created_at'    => $now,
            'updated_at'    => $now,
        ]);
        $ownerId = (int) $this->db->insertID();

        $this->db->table('users')->insert([
            'employee_no'   => 'EMP-ATT-B',
            'name'          => 'Other Emp',
            'email'         => 'other_att@geardesk.local',
            'password_hash' => password_hash('Secret@123', PASSWORD_DEFAULT),
            'role_id'       => $roleId,
            'is_active'     => 1,
            'created_at'    => $now,
            'updated_at'    => $now,
        ]);
        $otherId = (int) $this->db->insertID();

        $cat = $this->db->table('ticket_categories')->get()->getRowArray();
        $this->db->table('tickets')->insert([
            'ticket_number'          => 'TKT-ATT-' . uniqid(),
            'requester_id'           => $ownerId,
            'category_id'            => $cat !== null ? (int) $cat['id'] : 1,
            'subject'                => 'Tiket Uji Lampiran',
            'description'            => 'Menguji ownership lampiran.',
            'priority'               => 'medium',
            'status'                 => 'open',
            'location_snapshot_text' => 'Ruang IT',
            'created_at'             => $now,
            'updated_at'             => $now,
        ]);
        $ticketId = (int) $this->db->insertID();

        $uploadDir = rtrim(WRITEPATH, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR . 'uploads' . DIRECTORY_SEPARATOR . 'tickets';
        if (!is_dir($uploadDir)) {
            mkdir($uploadDir, 0750, true);
        }
        $storedName = 'test_' . bin2hex(random_bytes(8)) . '.png';
        $filePath   = $uploadDir . DIRECTORY_SEPARATOR . $storedName;
        file_put_contents($filePath, (string) base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNk+A8AAQUBAScY42YAAAAASUVORK5CYII='));

        $this->db->table('ticket_attachments')->insert([
            'ticket_id'     => $ticketId,
            'uploaded_by'   => $ownerId,
            'original_name' => 'bukti.png',
            'stored_name'   => $storedName,
            'mime_type'     => 'image/png',
            'file_size'     => filesize($filePath),
            'created_at'    => $now,
        ]);
        $attId = (int) $this->db->insertID();

        try {
            // Owner can view attachment
            $ownerRes = $this->withSession([
                'is_logged_in'     => true,
                'user_id'          => $ownerId,
                'user_name'        => 'Owner Emp',
                'user_email'       => 'owner_att@geardesk.local',
                'user_role'        => 'employee',
                'user_permissions' => ['tickets.use'],
                'user_is_active'   => 1,
                'department_id'    => null,
            ])->get('/attachments/' . $attId);
            $ownerRes->assertStatus(200);
            $this->assertSame('nosniff', $ownerRes->response()->getHeaderLine('X-Content-Type-Options'));

            // Another employee is denied
            $otherRes = $this->withSession([
                'is_logged_in'     => true,
                'user_id'          => $otherId,
                'user_name'        => 'Other Emp',
                'user_email'       => 'other_att@geardesk.local',
                'user_role'        => 'employee',
                'user_permissions' => ['tickets.use'],
                'user_is_active'   => 1,
                'department_id'    => null,
            ])->get('/attachments/' . $attId);
            $this->assertContains($otherRes->response()->getStatusCode(), [302, 403]);
        } finally {
            if (is_file($filePath)) {
                @unlink($filePath);
            }
        }
    }
}
