<?php

declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Controllers\BaseController;
use App\Services\AuditLogService;
use CodeIgniter\HTTP\RedirectResponse;
use Config\Database;

class ArchiveController extends BaseController
{
    /**
     * Peta entitas arsip yang didukung beserta konfigurasi pemulihannya.
     *
     * @return array<string, array{table: string, label: string, activate_col: string, activate_val: int|string}>
     */
    private function entityMap(): array
    {
        return [
            'assets'            => ['table' => 'assets', 'label' => 'Aset IT', 'activate_col' => 'status', 'activate_val' => 'active'],
            'users'             => ['table' => 'users', 'label' => 'Pengguna', 'activate_col' => 'is_active', 'activate_val' => 1],
            'departments'       => ['table' => 'departments', 'label' => 'Departemen', 'activate_col' => 'is_active', 'activate_val' => 1],
            'buildings'         => ['table' => 'buildings', 'label' => 'Gedung', 'activate_col' => 'is_active', 'activate_val' => 1],
            'floors'            => ['table' => 'floors', 'label' => 'Lantai', 'activate_col' => 'is_active', 'activate_val' => 1],
            'rooms'             => ['table' => 'rooms', 'label' => 'Ruangan', 'activate_col' => 'is_active', 'activate_val' => 1],
            'asset_categories'  => ['table' => 'asset_categories', 'label' => 'Kategori Aset', 'activate_col' => 'is_active', 'activate_val' => 1],
            'ticket_categories' => ['table' => 'ticket_categories', 'label' => 'Kategori Tiket', 'activate_col' => 'is_active', 'activate_val' => 1],
        ];
    }

    public function index(): string
    {
        $db     = Database::connect();
        $userId = (int) (session()->get('user_id') ?? 0);

        $archivedAssets = $db->table('assets AS a')
            ->select('a.id, a.asset_code AS code, a.name, a.status, a.deleted_at, ac.name AS extra')
            ->join('asset_categories AS ac', 'ac.id = a.category_id', 'left')
            ->where('a.deleted_at IS NOT NULL', null, false)
            ->orderBy('a.deleted_at', 'DESC')
            ->get()
            ->getResultArray();

        $archivedUsers = $db->table('users AS u')
            ->select('u.id, u.employee_no AS code, u.name, u.email AS extra, u.deleted_at')
            ->where('u.deleted_at IS NOT NULL', null, false)
            ->orderBy('u.deleted_at', 'DESC')
            ->get()
            ->getResultArray();

        $fetchSimple = static function (string $table, string $codeCol = 'code', string $extraCol = 'NULL') use ($db): array {
            if (!$db->tableExists($table)) {
                return [];
            }

            return $db->table($table)
                ->select("id, {$codeCol} AS code, name, {$extraCol} AS extra, deleted_at", false)
                ->where('deleted_at IS NOT NULL', null, false)
                ->orderBy('deleted_at', 'DESC')
                ->get()
                ->getResultArray();
        };

        $archivedFloors = $db->table('floors AS f')
            ->select('f.id, f.level_order AS code, f.name, b.name AS extra, f.deleted_at')
            ->join('buildings AS b', 'b.id = f.building_id', 'left')
            ->where('f.deleted_at IS NOT NULL', null, false)
            ->orderBy('f.deleted_at', 'DESC')
            ->get()
            ->getResultArray();

        $archivedRooms = $db->table('rooms AS r')
            ->select('r.id, r.code, r.name, f.name AS extra, r.deleted_at')
            ->join('floors AS f', 'f.id = r.floor_id', 'left')
            ->where('r.deleted_at IS NOT NULL', null, false)
            ->orderBy('r.deleted_at', 'DESC')
            ->get()
            ->getResultArray();

        $groups = [
            'assets'            => ['label' => 'Aset IT', 'rows' => $archivedAssets],
            'users'             => ['label' => 'Pengguna', 'rows' => $archivedUsers],
            'departments'       => ['label' => 'Departemen', 'rows' => $fetchSimple('departments')],
            'buildings'         => ['label' => 'Gedung', 'rows' => $fetchSimple('buildings', 'code', 'address')],
            'floors'            => ['label' => 'Lantai', 'rows' => $archivedFloors],
            'rooms'             => ['label' => 'Ruangan', 'rows' => $archivedRooms],
            'asset_categories'  => ['label' => 'Kategori Aset', 'rows' => $fetchSimple('asset_categories')],
            'ticket_categories' => ['label' => 'Kategori Tiket', 'rows' => $fetchSimple('ticket_categories', 'code', $db->fieldExists('description', 'ticket_categories') ? 'description' : 'NULL')],
        ];

        $totalArchived = 0;
        foreach ($groups as $g) {
            $totalArchived += count($g['rows']);
        }

        $unreadNotifications = 0;
        if ($db->tableExists('notifications') && $userId > 0) {
            $unreadNotifications = (int) $db->table('notifications')
                ->where('user_id', $userId)
                ->where('is_read', 0)
                ->countAllResults();
        }

        return view('admin/archives/index', [
            'title'                        => 'Data Arsip — GearDesk IT Helpdesk',
            'page_heading'                 => 'Data Master Terarsip',
            'groups'                       => $groups,
            'totalArchived'                => $totalArchived,
            'unread_notifications_count' => $unreadNotifications,
        ]);
    }

    public function restore(): RedirectResponse
    {
        $entityType = trim((string) $this->request->getPost('entity_type'));
        $entityId   = (int) ($this->request->getPost('entity_id') ?? 0);
        $map        = $this->entityMap();

        if (!isset($map[$entityType]) || $entityId <= 0) {
            return redirect()->to(site_url('admin/archives'))->with('error', 'Parameter entitas arsip tidak valid.');
        }

        $cfg = $map[$entityType];
        $db  = Database::connect();
        $row = $db->table($cfg['table'])->where('id', $entityId)->where('deleted_at IS NOT NULL', null, false)->get()->getRowArray();

        if ($row === null) {
            return redirect()->to(site_url('admin/archives'))->with('error', 'Data arsip tidak ditemukan atau sudah dipulihkan.');
        }

        $now     = date('Y-m-d H:i:s');
        $actorId = session()->get('user_id') !== null ? (int) session()->get('user_id') : null;

        $db->transStart();
        $db->table($cfg['table'])->where('id', $entityId)->update([
            'deleted_at'          => null,
            $cfg['activate_col']  => $cfg['activate_val'],
            'updated_at'          => $now,
        ]);

        (new AuditLogService($db))->record(
            $actorId,
            $entityType . '.restored',
            $cfg['table'],
            (string) $entityId,
            ['deleted_at' => $row['deleted_at']],
            ['deleted_at' => null, $cfg['activate_col'] => $cfg['activate_val']],
            'Pemulihan data arsip (' . $cfg['label'] . ') oleh Admin'
        );
        $db->transComplete();

        return redirect()->to(site_url('admin/archives'))->with('success', $cfg['label'] . ' berhasil dipulihkan ke daftar aktif.');
    }
}
