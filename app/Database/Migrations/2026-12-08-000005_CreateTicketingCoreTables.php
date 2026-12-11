<?php

declare(strict_types=1);

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreateTicketingCoreTables extends Migration
{
    public function up(): void
    {
        $engine = ['ENGINE' => 'InnoDB', 'CHARSET' => 'utf8mb4', 'COLLATE' => 'utf8mb4_general_ci'];

        if (!$this->db->tableExists('ticket_categories')) {
            $this->forge->addField([
                'id'         => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
                'code'       => ['type' => 'VARCHAR', 'constraint' => 30],
                'name'       => ['type' => 'VARCHAR', 'constraint' => 120],
                'is_active'  => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 1],
                'created_at' => ['type' => 'DATETIME', 'null' => true],
                'updated_at' => ['type' => 'DATETIME', 'null' => true],
                'deleted_at' => ['type' => 'DATETIME', 'null' => true],
            ]);
            $this->forge->addKey('id', true);
            $this->forge->addUniqueKey('code');
            $this->forge->createTable('ticket_categories', true, $engine);
        }

        if (!$this->db->tableExists('tickets')) {
            $this->forge->addField([
                'id'                       => ['type' => 'BIGINT', 'constraint' => 20, 'unsigned' => true, 'auto_increment' => true],
                'ticket_number'            => ['type' => 'VARCHAR', 'constraint' => 40],
                'requester_id'             => ['type' => 'BIGINT', 'constraint' => 20, 'unsigned' => true],
                'asset_id'                 => ['type' => 'BIGINT', 'constraint' => 20, 'unsigned' => true, 'null' => true],
                'category_id'              => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
                'department_id'            => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
                'current_assignee_id'      => ['type' => 'BIGINT', 'constraint' => 20, 'unsigned' => true, 'null' => true],
                'subject'                  => ['type' => 'VARCHAR', 'constraint' => 200],
                'description'              => ['type' => 'TEXT'],
                'priority'                 => ['type' => 'ENUM', 'constraint' => ['critical', 'high', 'medium', 'low'], 'default' => 'medium'],
                'status'                   => ['type' => 'ENUM', 'constraint' => ['open', 'in_progress', 'pending', 'resolved', 'closed'], 'default' => 'open'],
                'location_snapshot_text'   => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
                'snapshot_building_id'     => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
                'snapshot_floor_id'        => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
                'snapshot_room_id'         => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
                'reopen_count'             => ['type' => 'TINYINT', 'constraint' => 2, 'unsigned' => true, 'default' => 0],
                'first_responded_at'       => ['type' => 'DATETIME', 'null' => true],
                'resolved_at'              => ['type' => 'DATETIME', 'null' => true],
                'closed_at'                => ['type' => 'DATETIME', 'null' => true],
                'confirmation_deadline_at' => ['type' => 'DATETIME', 'null' => true],
                'created_at'               => ['type' => 'DATETIME', 'null' => true],
                'updated_at'               => ['type' => 'DATETIME', 'null' => true],
            ]);
            $this->forge->addKey('id', true);
            $this->forge->addUniqueKey('ticket_number');
            $this->forge->addKey('requester_id');
            $this->forge->addKey('asset_id');
            $this->forge->addKey('category_id');
            $this->forge->addKey('department_id');
            $this->forge->addKey('current_assignee_id');
            $this->forge->addKey('status');
            $this->forge->addKey('priority');
            $this->forge->addKey('created_at');
            $this->forge->addKey(['snapshot_building_id', 'snapshot_room_id']);
            $this->forge->addForeignKey('requester_id', 'users', 'id', 'RESTRICT', 'CASCADE');
            $this->forge->addForeignKey('asset_id', 'assets', 'id', 'RESTRICT', 'CASCADE');
            $this->forge->addForeignKey('category_id', 'ticket_categories', 'id', 'RESTRICT', 'CASCADE');
            $this->forge->addForeignKey('department_id', 'departments', 'id', 'SET NULL', 'CASCADE');
            $this->forge->addForeignKey('current_assignee_id', 'users', 'id', 'RESTRICT', 'CASCADE');
            $this->forge->addForeignKey('snapshot_building_id', 'buildings', 'id', 'SET NULL', 'CASCADE');
            $this->forge->addForeignKey('snapshot_floor_id', 'floors', 'id', 'SET NULL', 'CASCADE');
            $this->forge->addForeignKey('snapshot_room_id', 'rooms', 'id', 'SET NULL', 'CASCADE');
            $this->forge->createTable('tickets', true, $engine);
        }

        if (!$this->db->tableExists('ticket_comments')) {
            $this->forge->addField([
                'id'         => ['type' => 'BIGINT', 'constraint' => 20, 'unsigned' => true, 'auto_increment' => true],
                'ticket_id'  => ['type' => 'BIGINT', 'constraint' => 20, 'unsigned' => true],
                'user_id'    => ['type' => 'BIGINT', 'constraint' => 20, 'unsigned' => true],
                'body'       => ['type' => 'TEXT'],
                'created_at' => ['type' => 'DATETIME', 'null' => true],
                'updated_at' => ['type' => 'DATETIME', 'null' => true],
            ]);
            $this->forge->addKey('id', true);
            $this->forge->addKey('ticket_id');
            $this->forge->addForeignKey('ticket_id', 'tickets', 'id', 'RESTRICT', 'CASCADE');
            $this->forge->addForeignKey('user_id', 'users', 'id', 'RESTRICT', 'CASCADE');
            $this->forge->createTable('ticket_comments', true, $engine);
        }

        if (!$this->db->tableExists('ticket_attachments')) {
            $this->forge->addField([
                'id'            => ['type' => 'BIGINT', 'constraint' => 20, 'unsigned' => true, 'auto_increment' => true],
                'ticket_id'     => ['type' => 'BIGINT', 'constraint' => 20, 'unsigned' => true],
                'uploaded_by'   => ['type' => 'BIGINT', 'constraint' => 20, 'unsigned' => true],
                'original_name' => ['type' => 'VARCHAR', 'constraint' => 255],
                'stored_name'   => ['type' => 'VARCHAR', 'constraint' => 255],
                'mime_type'     => ['type' => 'VARCHAR', 'constraint' => 80],
                'file_size'     => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
                'created_at'    => ['type' => 'DATETIME', 'null' => true],
            ]);
            $this->forge->addKey('id', true);
            $this->forge->addKey('ticket_id');
            $this->forge->addForeignKey('ticket_id', 'tickets', 'id', 'RESTRICT', 'CASCADE');
            $this->forge->addForeignKey('uploaded_by', 'users', 'id', 'RESTRICT', 'CASCADE');
            $this->forge->createTable('ticket_attachments', true, $engine);
        }

        if (!$this->db->tableExists('ticket_status_histories')) {
            $this->forge->addField([
                'id'          => ['type' => 'BIGINT', 'constraint' => 20, 'unsigned' => true, 'auto_increment' => true],
                'ticket_id'   => ['type' => 'BIGINT', 'constraint' => 20, 'unsigned' => true],
                'from_status' => ['type' => 'VARCHAR', 'constraint' => 24, 'null' => true],
                'to_status'   => ['type' => 'VARCHAR', 'constraint' => 24],
                'actor_id'    => ['type' => 'BIGINT', 'constraint' => 20, 'unsigned' => true, 'null' => true],
                'reason'      => ['type' => 'TEXT', 'null' => true],
                'created_at'  => ['type' => 'DATETIME', 'null' => true],
            ]);
            $this->forge->addKey('id', true);
            $this->forge->addKey('ticket_id');
            $this->forge->addForeignKey('ticket_id', 'tickets', 'id', 'RESTRICT', 'CASCADE');
            $this->forge->addForeignKey('actor_id', 'users', 'id', 'SET NULL', 'CASCADE');
            $this->forge->createTable('ticket_status_histories', true, $engine);
        }

        if (!$this->db->tableExists('ticket_priority_histories')) {
            $this->forge->addField([
                'id'            => ['type' => 'BIGINT', 'constraint' => 20, 'unsigned' => true, 'auto_increment' => true],
                'ticket_id'     => ['type' => 'BIGINT', 'constraint' => 20, 'unsigned' => true],
                'from_priority' => ['type' => 'VARCHAR', 'constraint' => 20],
                'to_priority'   => ['type' => 'VARCHAR', 'constraint' => 20],
                'actor_id'      => ['type' => 'BIGINT', 'constraint' => 20, 'unsigned' => true, 'null' => true],
                'reason'        => ['type' => 'TEXT'],
                'created_at'    => ['type' => 'DATETIME', 'null' => true],
            ]);
            $this->forge->addKey('id', true);
            $this->forge->addKey('ticket_id');
            $this->forge->addForeignKey('ticket_id', 'tickets', 'id', 'RESTRICT', 'CASCADE');
            $this->forge->addForeignKey('actor_id', 'users', 'id', 'SET NULL', 'CASCADE');
            $this->forge->createTable('ticket_priority_histories', true, $engine);
        }

        $now               = date('Y-m-d H:i:s');
        $defaultCategories = [
            ['code' => 'HW', 'name' => 'Hardware & Perangkat', 'is_active' => 1, 'created_at' => $now, 'updated_at' => $now],
            ['code' => 'SW', 'name' => 'Software & Aplikasi', 'is_active' => 1, 'created_at' => $now, 'updated_at' => $now],
            ['code' => 'NET', 'name' => 'Jaringan & Internet', 'is_active' => 1, 'created_at' => $now, 'updated_at' => $now],
            ['code' => 'ACC', 'name' => 'Akun, Email & Akses', 'is_active' => 1, 'created_at' => $now, 'updated_at' => $now],
        ];

        foreach ($defaultCategories as $cat) {
            $exists = $this->db->table('ticket_categories')->where('code', $cat['code'])->get()->getRowArray();
            if ($exists === null) {
                $this->db->table('ticket_categories')->insert($cat);
            }
        }
    }

    public function down(): void
    {
        foreach ([
            'ticket_priority_histories',
            'ticket_status_histories',
            'ticket_attachments',
            'ticket_comments',
            'tickets',
            'ticket_categories',
        ] as $table) {
            if ($this->db->tableExists($table)) {
                $this->forge->dropTable($table, true);
            }
        }
    }
}
