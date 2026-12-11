<?php

declare(strict_types=1);

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreateSlaTables extends Migration
{
    public function up(): void
    {
        $engine = ['ENGINE' => 'InnoDB', 'CHARSET' => 'utf8mb4', 'COLLATE' => 'utf8mb4_general_ci'];

        if (!$this->db->tableExists('sla_policies')) {
            $this->forge->addField([
                'id'                      => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
                'priority'                => ['type' => 'ENUM', 'constraint' => ['critical', 'high', 'medium', 'low']],
                'name'                    => ['type' => 'VARCHAR', 'constraint' => 100],
                'response_target_minutes' => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
                'resolution_target_mins'  => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
                'at_risk_threshold_pct'   => ['type' => 'TINYINT', 'constraint' => 3, 'unsigned' => true, 'default' => 25],
                'is_active'               => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 1],
                'created_at'              => ['type' => 'DATETIME', 'null' => true],
                'updated_at'              => ['type' => 'DATETIME', 'null' => true],
            ]);
            $this->forge->addKey('id', true);
            $this->forge->addUniqueKey('priority');
            $this->forge->createTable('sla_policies', true, $engine);
        }

        if (!$this->db->tableExists('business_hours')) {
            $this->forge->addField([
                'id'          => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
                'scope'       => ['type' => 'VARCHAR', 'constraint' => 30, 'default' => 'global'],
                'day_of_week' => ['type' => 'TINYINT', 'constraint' => 1, 'unsigned' => true],
                'is_working'  => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 1],
                'start_time'  => ['type' => 'TIME', 'default' => '08:00:00'],
                'end_time'    => ['type' => 'TIME', 'default' => '17:00:00'],
                'break_start' => ['type' => 'TIME', 'null' => true],
                'break_end'   => ['type' => 'TIME', 'null' => true],
                'timezone'    => ['type' => 'VARCHAR', 'constraint' => 64, 'default' => 'Asia/Jakarta'],
                'created_at'  => ['type' => 'DATETIME', 'null' => true],
                'updated_at'  => ['type' => 'DATETIME', 'null' => true],
            ]);
            $this->forge->addKey('id', true);
            $this->forge->addUniqueKey(['scope', 'day_of_week']);
            $this->forge->createTable('business_hours', true, $engine);
        }

        if (!$this->db->tableExists('business_holidays')) {
            $this->forge->addField([
                'id'           => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
                'scope'        => ['type' => 'VARCHAR', 'constraint' => 30, 'default' => 'global'],
                'holiday_date' => ['type' => 'DATE'],
                'name'         => ['type' => 'VARCHAR', 'constraint' => 150],
                'created_by'   => ['type' => 'BIGINT', 'constraint' => 20, 'unsigned' => true, 'null' => true],
                'created_at'   => ['type' => 'DATETIME', 'null' => true],
                'updated_at'   => ['type' => 'DATETIME', 'null' => true],
            ]);
            $this->forge->addKey('id', true);
            $this->forge->addUniqueKey(['scope', 'holiday_date']);
            $this->forge->createTable('business_holidays', true, $engine);
        }

        if (!$this->db->tableExists('ticket_sla_tracking')) {
            $this->forge->addField([
                'id'                        => ['type' => 'BIGINT', 'constraint' => 20, 'unsigned' => true, 'auto_increment' => true],
                'ticket_id'                 => ['type' => 'BIGINT', 'constraint' => 20, 'unsigned' => true],
                'policy_id'                 => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
                'policy_snapshot'           => ['type' => 'TEXT', 'null' => true],
                'response_target_minutes'   => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'default' => 120],
                'response_elapsed_minutes'  => ['type' => 'INT', 'constraint' => 11, 'default' => 0],
                'response_remaining_mins'   => ['type' => 'INT', 'constraint' => 11, 'default' => 120],
                'response_deadline_at'      => ['type' => 'DATETIME', 'null' => true],
                'response_met_at'           => ['type' => 'DATETIME', 'null' => true],
                'response_status'           => ['type' => 'VARCHAR', 'constraint' => 20, 'default' => 'on_track'],
                'resolution_target_mins'    => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'default' => 960],
                'resolution_elapsed_mins'   => ['type' => 'INT', 'constraint' => 11, 'default' => 0],
                'resolution_remaining_mins' => ['type' => 'INT', 'constraint' => 11, 'default' => 960],
                'resolution_deadline_at'    => ['type' => 'DATETIME', 'null' => true],
                'resolution_met_at'         => ['type' => 'DATETIME', 'null' => true],
                'resolution_status'         => ['type' => 'VARCHAR', 'constraint' => 20, 'default' => 'on_track'],
                'at_risk_threshold_pct'     => ['type' => 'TINYINT', 'constraint' => 3, 'unsigned' => true, 'default' => 25],
                'paused_at'                 => ['type' => 'DATETIME', 'null' => true],
                'created_at'                => ['type' => 'DATETIME', 'null' => true],
                'updated_at'                => ['type' => 'DATETIME', 'null' => true],
            ]);
            $this->forge->addKey('id', true);
            $this->forge->addUniqueKey('ticket_id');
            $this->forge->addKey('response_status');
            $this->forge->addKey('resolution_status');
            $this->forge->addForeignKey('ticket_id', 'tickets', 'id', 'RESTRICT', 'CASCADE');
            $this->forge->addForeignKey('policy_id', 'sla_policies', 'id', 'SET NULL', 'CASCADE');
            $this->forge->createTable('ticket_sla_tracking', true, $engine);
        }

        if (!$this->db->tableExists('ticket_sla_pauses')) {
            $this->forge->addField([
                'id'             => ['type' => 'BIGINT', 'constraint' => 20, 'unsigned' => true, 'auto_increment' => true],
                'ticket_id'      => ['type' => 'BIGINT', 'constraint' => 20, 'unsigned' => true],
                'metric'         => ['type' => 'VARCHAR', 'constraint' => 20, 'default' => 'resolution'],
                'paused_at'      => ['type' => 'DATETIME'],
                'resumed_at'     => ['type' => 'DATETIME', 'null' => true],
                'paused_minutes' => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'default' => 0],
                'reason'         => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
                'created_by'     => ['type' => 'BIGINT', 'constraint' => 20, 'unsigned' => true, 'null' => true],
                'created_at'     => ['type' => 'DATETIME', 'null' => true],
            ]);
            $this->forge->addKey('id', true);
            $this->forge->addKey('ticket_id');
            $this->forge->addKey(['ticket_id', 'resumed_at']);
            $this->forge->addForeignKey('ticket_id', 'tickets', 'id', 'RESTRICT', 'CASCADE');
            $this->forge->addForeignKey('created_by', 'users', 'id', 'SET NULL', 'CASCADE');
            $this->forge->createTable('ticket_sla_pauses', true, $engine);
        }

        $now = date('Y-m-d H:i:s');

        $policies = [
            ['priority' => 'critical', 'name' => 'SLA Critical / Urgent', 'response_target_minutes' => 30, 'resolution_target_mins' => 240, 'at_risk_threshold_pct' => 25, 'is_active' => 1, 'created_at' => $now, 'updated_at' => $now],
            ['priority' => 'high', 'name' => 'SLA High', 'response_target_minutes' => 60, 'resolution_target_mins' => 480, 'at_risk_threshold_pct' => 25, 'is_active' => 1, 'created_at' => $now, 'updated_at' => $now],
            ['priority' => 'medium', 'name' => 'SLA Medium', 'response_target_minutes' => 120, 'resolution_target_mins' => 960, 'at_risk_threshold_pct' => 25, 'is_active' => 1, 'created_at' => $now, 'updated_at' => $now],
            ['priority' => 'low', 'name' => 'SLA Low', 'response_target_minutes' => 240, 'resolution_target_mins' => 1440, 'at_risk_threshold_pct' => 25, 'is_active' => 1, 'created_at' => $now, 'updated_at' => $now],
        ];

        foreach ($policies as $pol) {
            $exists = $this->db->table('sla_policies')->where('priority', $pol['priority'])->get()->getRowArray();
            if ($exists === null) {
                $this->db->table('sla_policies')->insert($pol);
            }
        }

        for ($dow = 1; $dow <= 7; $dow++) {
            $exists = $this->db->table('business_hours')->where(['scope' => 'global', 'day_of_week' => $dow])->get()->getRowArray();
            if ($exists === null) {
                $isWork = $dow <= 5 ? 1 : 0;
                $this->db->table('business_hours')->insert([
                    'scope'       => 'global',
                    'day_of_week' => $dow,
                    'is_working'  => $isWork,
                    'start_time'  => '08:00:00',
                    'end_time'    => '17:00:00',
                    'break_start' => $isWork === 1 ? '12:00:00' : null,
                    'break_end'   => $isWork === 1 ? '13:00:00' : null,
                    'timezone'    => 'Asia/Jakarta',
                    'created_at'  => $now,
                    'updated_at'  => $now,
                ]);
            }
        }

        $holidays = [
            ['scope' => 'global', 'holiday_date' => '2026-12-25', 'name' => 'Hari Raya Natal', 'created_at' => $now, 'updated_at' => $now],
            ['scope' => 'global', 'holiday_date' => '2027-01-01', 'name' => 'Tahun Baru Masehi', 'created_at' => $now, 'updated_at' => $now],
        ];

        foreach ($holidays as $hol) {
            $exists = $this->db->table('business_holidays')->where(['scope' => 'global', 'holiday_date' => $hol['holiday_date']])->get()->getRowArray();
            if ($exists === null) {
                $this->db->table('business_holidays')->insert($hol);
            }
        }
    }

    public function down(): void
    {
        foreach ([
            'ticket_sla_pauses',
            'ticket_sla_tracking',
            'business_holidays',
            'business_hours',
            'sla_policies',
        ] as $table) {
            if ($this->db->tableExists($table)) {
                $this->forge->dropTable($table, true);
            }
        }
    }
}
