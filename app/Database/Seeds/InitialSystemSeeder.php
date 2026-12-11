<?php

declare(strict_types=1);

namespace App\Database\Seeds;

use CodeIgniter\Database\Seeder;

class InitialSystemSeeder extends Seeder
{
    public function run(): void
    {
        $now = date('Y-m-d H:i:s');

        $roles = [
            [
                'name'        => 'Administrator',
                'slug'        => 'admin',
                'description' => 'Mengelola master data, pengguna, aset, QR, SLA, tiket, laporan, dan audit.',
                'created_at'  => $now,
                'updated_at'  => $now,
            ],
            [
                'name'        => 'Technician',
                'slug'        => 'technician',
                'description' => 'Menangani antrean tiket, klaim/transfer PIC, prioritas, pending, dan resolusi.',
                'created_at'  => $now,
                'updated_at'  => $now,
            ],
            [
                'name'        => 'Employee',
                'slug'        => 'employee',
                'description' => 'Membuat tiket via QR/manual, memantau tiket sendiri, konfirmasi, dan reopen.',
                'created_at'  => $now,
                'updated_at'  => $now,
            ],
        ];

        foreach ($roles as $role) {
            $existing = $this->db->table('roles')->where('slug', $role['slug'])->get()->getRowArray();
            if ($existing === null) {
                $this->db->table('roles')->insert($role);
            }
        }

        $permissions = [
            ['name' => 'Kelola Pengguna & RBAC', 'slug' => 'admin.users.manage', 'description' => 'CRUD dan arsip akun pengguna'],
            ['name' => 'Kelola Organisasi & Lokasi', 'slug' => 'admin.org.manage', 'description' => 'CRUD dan arsip departemen, gedung, lantai, ruangan'],
            ['name' => 'Kelola Aset & QR', 'slug' => 'admin.assets.manage', 'description' => 'CRUD, pindah ruangan, arsip, dan cetak QR aset'],
            ['name' => 'Kelola Kebijakan SLA', 'slug' => 'admin.sla.manage', 'description' => 'Mengatur target SLA, jam kerja, istirahat, dan libur'],
            ['name' => 'Lihat Audit Log', 'slug' => 'admin.audit.view', 'description' => 'Melihat jejak audit sistem'],
            ['name' => 'Buat & Lihat Tiket', 'slug' => 'tickets.use', 'description' => 'Membuat tiket, berkomentar, dan memantau tiket'],
            ['name' => 'Operasional Tiket Teknisi', 'slug' => 'tickets.operate', 'description' => 'Ambil tiket, transfer, ubah prioritas, pending, resolve'],
            ['name' => 'Lihat Laporan & Ekspor', 'slug' => 'reports.view', 'description' => 'Melihat laporan dan ekspor XLSX/PDF sesuai peran'],
        ];

        foreach ($permissions as $perm) {
            $existing = $this->db->table('permissions')->where('slug', $perm['slug'])->get()->getRowArray();
            if ($existing === null) {
                $this->db->table('permissions')->insert($perm + ['created_at' => $now, 'updated_at' => $now]);
            }
        }

        $roleRows = $this->db->table('roles')->get()->getResultArray();
        $roleMap  = [];
        foreach ($roleRows as $r) {
            $roleMap[(string) $r['slug']] = (int) $r['id'];
        }

        $permRows = $this->db->table('permissions')->get()->getResultArray();
        $permMap  = [];
        foreach ($permRows as $p) {
            $permMap[(string) $p['slug']] = (int) $p['id'];
        }

        $rolePermissions = [
            'admin'      => array_keys($permMap),
            'technician' => ['tickets.use', 'tickets.operate', 'reports.view'],
            'employee'   => ['tickets.use', 'reports.view'],
        ];

        foreach ($rolePermissions as $roleSlug => $slugList) {
            if (!isset($roleMap[$roleSlug])) {
                continue;
            }
            $roleId = $roleMap[$roleSlug];
            foreach ($slugList as $permSlug) {
                if (!isset($permMap[$permSlug])) {
                    continue;
                }
                $permId = $permMap[$permSlug];
                $exists = $this->db->table('role_permissions')
                    ->where('role_id', $roleId)
                    ->where('permission_id', $permId)
                    ->get()
                    ->getRowArray();
                if ($exists === null) {
                    $this->db->table('role_permissions')->insert([
                        'role_id'       => $roleId,
                        'permission_id' => $permId,
                        'created_at'    => $now,
                    ]);
                }
            }
        }

        if (isset($roleMap['admin'])) {
            $adminEmail   = 'admin@geardesk.local';
            $existingUser = $this->db->table('users')->where('email', $adminEmail)->get()->getRowArray();
            if ($existingUser === null) {
                $this->db->table('users')->insert([
                    'employee_no'   => 'EMP-0001',
                    'name'          => 'System Administrator',
                    'email'         => $adminEmail,
                    'password_hash' => password_hash('Admin@12345', PASSWORD_DEFAULT),
                    'role_id'       => $roleMap['admin'],
                    'is_active'     => 1,
                    'created_at'    => $now,
                    'updated_at'    => $now,
                ]);
            }
        }

        $defaultCategories = [
            ['code' => 'HW', 'name' => 'Perangkat Keras (Hardware)', 'description' => 'Gangguan laptop, PC, printer, monitor, atau periferal'],
            ['code' => 'SW', 'name' => 'Aplikasi & Sistem (Software)', 'description' => 'Kendala OS, aplikasi kantor, akun, atau izin akses'],
            ['code' => 'NET', 'name' => 'Jaringan & Internet', 'description' => 'Gangguan LAN, Wi-Fi, VPN, atau koneksi intranet'],
            ['code' => 'NON-AST', 'name' => 'Permintaan / Gangguan Non-Aset', 'description' => 'Dukungan umum yang tidak terikat pada aset fisik tertentu'],
        ];

        foreach ($defaultCategories as $cat) {
            $exists = $this->db->table('ticket_categories')->where('code', $cat['code'])->get()->getRowArray();
            if ($exists === null) {
                $row = [
                    'code'       => $cat['code'],
                    'name'       => $cat['name'],
                    'is_active'  => 1,
                    'created_at' => $now,
                    'updated_at' => $now,
                ];
                if ($this->db->fieldExists('description', 'ticket_categories')) {
                    $row['description'] = $cat['description'];
                }
                $this->db->table('ticket_categories')->insert($row);
            }
        }

        if ($this->db->tableExists('system_settings')) {
            $settings = [
                [
                    'setting_key'   => 'sla_break_window',
                    'setting_value' => '12:00-13:00',
                    'description'   => 'Jam istirahat kantor 1 jam di luar 8 jam kerja efektif',
                ],
                [
                    'setting_key'   => 'sla_at_risk_threshold_pct',
                    'setting_value' => '25',
                    'description'   => 'Ambang batas persentase sisa SLA untuk status At Risk',
                ],
                [
                    'setting_key'   => 'sla_pause_scope',
                    'setting_value' => 'resolution_only',
                    'description'   => 'Pause saat Pending hanya menjeda Resolution SLA',
                ],
                [
                    'setting_key'   => 'business_calendar_scope',
                    'setting_value' => 'global',
                    'description'   => 'Kalender kerja dan hari libur berlaku global organisasi',
                ],
            ];

            foreach ($settings as $cfg) {
                $exists = $this->db->table('system_settings')->where('setting_key', $cfg['setting_key'])->get()->getRowArray();
                if ($exists === null) {
                    $this->db->table('system_settings')->insert($cfg + [
                        'created_at' => $now,
                        'updated_at' => $now,
                    ]);
                }
            }
        }
    }
}
