<?php

declare(strict_types=1);

namespace App\Commands;

use CodeIgniter\CLI\BaseCommand;
use CodeIgniter\CLI\CLI;
use Config\Database;

class SeedLoadTestData extends BaseCommand
{
    protected $group       = 'GearDesk';
    protected $name        = 'loadtest:seed';
    protected $description = 'Menghasilkan data uji performa (default: 1.500 aset dan 5.000 histori tiket) sesuai PRD NFR-PERF-03.';

    public function run(array $params): void
    {
        $assetTarget  = isset($params[0]) && is_numeric($params[0]) ? max(1, (int) $params[0]) : 1500;
        $ticketTarget = isset($params[1]) && is_numeric($params[1]) ? max(1, (int) $params[1]) : 5000;

        $db  = Database::connect();
        $now = date('Y-m-d H:i:s');

        CLI::write("Menyiapkan dataset uji: {$assetTarget} aset dan {$ticketTarget} tiket...", 'yellow');

        $roleRows = $db->table('roles')->get()->getResultArray();
        $roleMap  = [];
        foreach ($roleRows as $r) {
            $roleMap[strtolower((string) $r['slug'])] = (int) $r['id'];
        }

        $requesterId = 1;
        $userRow     = $db->table('users')->where('deleted_at', null)->orderBy('id', 'ASC')->get()->getRowArray();
        if ($userRow !== null) {
            $requesterId = (int) $userRow['id'];
        }

        // Pastikan tersedia minimal 1 lokasi & kategori
        $roomRow = $db->table('rooms AS r')
            ->select('r.id AS room_id, f.id AS floor_id, b.id AS building_id, b.name AS building_name, f.name AS floor_name, r.name AS room_name')
            ->join('floors AS f', 'f.id = r.floor_id', 'inner')
            ->join('buildings AS b', 'b.id = f.building_id', 'inner')
            ->where('r.deleted_at', null)
            ->get()
            ->getRowArray();

        if ($roomRow === null) {
            $db->table('buildings')->insert([
                'code'       => 'BLD-PERF',
                'name'       => 'Gedung Utama Performa',
                'is_active'  => 1,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
            $bId = (int) $db->insertID();

            $db->table('floors')->insert([
                'building_id' => $bId,
                'name'        => 'Lantai 1',
                'level_order' => 1,
                'is_active'   => 1,
                'created_at'  => $now,
                'updated_at'  => $now,
            ]);
            $fId = (int) $db->insertID();

            $db->table('rooms')->insert([
                'floor_id'   => $fId,
                'code'       => 'RM-PERF-01',
                'name'       => 'Ruang Kerja Utama',
                'is_active'  => 1,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
            $rId = (int) $db->insertID();

            $roomRow = [
                'room_id'       => $rId,
                'floor_id'      => $fId,
                'building_id'   => $bId,
                'building_name' => 'Gedung Utama Performa',
                'floor_name'    => 'Lantai 1',
                'room_name'     => 'Ruang Kerja Utama',
            ];
        }

        $catRow = $db->table('asset_categories')->where('deleted_at', null)->get()->getRowArray();
        if ($catRow === null) {
            $db->table('asset_categories')->insert([
                'code'       => 'PERF-CAT',
                'name'       => 'Perangkat Kerja',
                'is_active'  => 1,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
            $assetCatId = (int) $db->insertID();
        } else {
            $assetCatId = (int) $catRow['id'];
        }

        $tktCatRow = $db->table('ticket_categories')->where('deleted_at', null)->get()->getRowArray();
        if ($tktCatRow === null) {
            $db->table('ticket_categories')->insert([
                'code'       => 'PERF-TKT',
                'name'       => 'Gangguan Operasional',
                'is_active'  => 1,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
            $tktCatId = (int) $db->insertID();
        } else {
            $tktCatId = (int) $tktCatRow['id'];
        }

        $existingAssets = (int) $db->table('assets')->where('deleted_at', null)->countAllResults();
        $assetsToCreate = max(0, $assetTarget - $existingAssets);

        $conditions = ['good', 'fair', 'poor'];
        $statuses   = ['active', 'active', 'active', 'maintenance'];
        $batch      = [];
        $batchSize  = 250;

        for ($i = 1; $i <= $assetsToCreate; $i++) {
            $seq     = $existingAssets + $i;
            $batch[] = [
                'asset_code'  => sprintf('AST-PERF-%05d', $seq),
                'name'        => 'Perangkat Uji #' . $seq,
                'category_id' => $assetCatId,
                'brand'       => 'EnterpriseBrand',
                'model'       => 'Model-' . (($seq % 10) + 1),
                'condition'   => $conditions[$seq % count($conditions)],
                'status'      => $statuses[$seq % count($statuses)],
                'room_id'     => (int) $roomRow['room_id'],
                'created_at'  => $now,
                'updated_at'  => $now,
            ];

            if (count($batch) >= $batchSize) {
                $db->table('assets')->insertBatch($batch);
                $batch = [];
            }
        }
        if ($batch !== []) {
            $db->table('assets')->insertBatch($batch);
        }

        $assetIds = array_column(
            $db->table('assets')->select('id')->where('deleted_at', null)->limit($assetTarget)->get()->getResultArray(),
            'id'
        );

        $existingTickets = (int) $db->table('tickets')->countAllResults();
        $ticketsToCreate = max(0, $ticketTarget - $existingTickets);

        $priorities = ['low', 'medium', 'high', 'critical'];
        $tStatuses  = ['open', 'in_progress', 'pending', 'resolved', 'closed'];
        $snapshot   = sprintf('%s / %s / %s', $roomRow['building_name'], $roomRow['floor_name'], $roomRow['room_name']);
        $tBatch     = [];

        for ($j = 1; $j <= $ticketsToCreate; $j++) {
            $seq     = $existingTickets + $j;
            $assetId = $assetIds !== [] ? (int) $assetIds[$seq % count($assetIds)] : null;
            $created = date('Y-m-d H:i:s', time() - (($seq % 90) * 86400));

            $tBatch[] = [
                'ticket_number'          => sprintf('TKT-PERF-%06d', $seq),
                'requester_id'           => $requesterId,
                'asset_id'               => $assetId,
                'category_id'            => $tktCatId,
                'subject'                => 'Tiket Uji Performa #' . $seq,
                'description'            => 'Data sintetis pengujian kapasitas & respons query.',
                'priority'               => $priorities[$seq % count($priorities)],
                'status'                 => $tStatuses[$seq % count($tStatuses)],
                'snapshot_building_id'   => (int) $roomRow['building_id'],
                'snapshot_floor_id'      => (int) $roomRow['floor_id'],
                'snapshot_room_id'       => (int) $roomRow['room_id'],
                'location_snapshot_text' => $snapshot,
                'created_at'             => $created,
                'updated_at'             => $created,
            ];

            if (count($tBatch) >= $batchSize) {
                $db->table('tickets')->insertBatch($tBatch);
                $tBatch = [];
            }
        }
        if ($tBatch !== []) {
            $db->table('tickets')->insertBatch($tBatch);
        }

        $finalAssets  = (int) $db->table('assets')->where('deleted_at', null)->countAllResults();
        $finalTickets = (int) $db->table('tickets')->countAllResults();

        CLI::write("Selesai. Total aset aktif: {$finalAssets}, Total tiket: {$finalTickets}", 'green');
    }
}
