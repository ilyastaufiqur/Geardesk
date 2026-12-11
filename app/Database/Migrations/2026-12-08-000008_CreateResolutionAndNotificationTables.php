<?php

declare(strict_types=1);

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreateResolutionAndNotificationTables extends Migration
{
    public function up(): void
    {
        $engine = ['ENGINE' => 'InnoDB', 'CHARSET' => 'utf8mb4', 'COLLATE' => 'utf8mb4_general_ci'];

        if (!$this->db->tableExists('ticket_resolutions')) {
            $this->forge->addField([
                'id'             => ['type' => 'BIGINT', 'constraint' => 20, 'unsigned' => true, 'auto_increment' => true],
                'ticket_id'      => ['type' => 'BIGINT', 'constraint' => 20, 'unsigned' => true],
                'episode_number' => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'default' => 1],
                'diagnosis'      => ['type' => 'TEXT'],
                'action_taken'   => ['type' => 'TEXT'],
                'solution'       => ['type' => 'TEXT'],
                'resolved_by'    => ['type' => 'BIGINT', 'constraint' => 20, 'unsigned' => true],
                'resolved_at'    => ['type' => 'DATETIME'],
                'created_at'     => ['type' => 'DATETIME', 'null' => true],
            ]);
            $this->forge->addKey('id', true);
            $this->forge->addUniqueKey(['ticket_id', 'episode_number']);
            $this->forge->addKey('resolved_by');
            $this->forge->addForeignKey('ticket_id', 'tickets', 'id', 'RESTRICT', 'CASCADE');
            $this->forge->addForeignKey('resolved_by', 'users', 'id', 'RESTRICT', 'CASCADE');
            $this->forge->createTable('ticket_resolutions', true, $engine);
        }

        if (!$this->db->tableExists('ticket_reopen_histories')) {
            $this->forge->addField([
                'id'          => ['type' => 'BIGINT', 'constraint' => 20, 'unsigned' => true, 'auto_increment' => true],
                'ticket_id'   => ['type' => 'BIGINT', 'constraint' => 20, 'unsigned' => true],
                'reopened_by' => ['type' => 'BIGINT', 'constraint' => 20, 'unsigned' => true],
                'reason'      => ['type' => 'TEXT'],
                'reopened_at' => ['type' => 'DATETIME'],
                'created_at'  => ['type' => 'DATETIME', 'null' => true],
            ]);
            $this->forge->addKey('id', true);
            $this->forge->addUniqueKey('ticket_id');
            $this->forge->addForeignKey('ticket_id', 'tickets', 'id', 'RESTRICT', 'CASCADE');
            $this->forge->addForeignKey('reopened_by', 'users', 'id', 'RESTRICT', 'CASCADE');
            $this->forge->createTable('ticket_reopen_histories', true, $engine);
        }

        if (!$this->db->tableExists('notifications')) {
            $this->forge->addField([
                'id'         => ['type' => 'BIGINT', 'constraint' => 20, 'unsigned' => true, 'auto_increment' => true],
                'user_id'    => ['type' => 'BIGINT', 'constraint' => 20, 'unsigned' => true],
                'ticket_id'  => ['type' => 'BIGINT', 'constraint' => 20, 'unsigned' => true, 'null' => true],
                'type'       => ['type' => 'VARCHAR', 'constraint' => 50],
                'title'      => ['type' => 'VARCHAR', 'constraint' => 160],
                'message'    => ['type' => 'TEXT'],
                'link_url'   => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
                'is_read'    => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 0],
                'read_at'    => ['type' => 'DATETIME', 'null' => true],
                'created_at' => ['type' => 'DATETIME', 'null' => true],
            ]);
            $this->forge->addKey('id', true);
            $this->forge->addKey(['user_id', 'is_read']);
            $this->forge->addKey('created_at');
            $this->forge->addForeignKey('user_id', 'users', 'id', 'CASCADE', 'CASCADE');
            $this->forge->addForeignKey('ticket_id', 'tickets', 'id', 'SET NULL', 'CASCADE');
            $this->forge->createTable('notifications', true, $engine);
        }
    }

    public function down(): void
    {
        foreach (['notifications', 'ticket_reopen_histories', 'ticket_resolutions'] as $table) {
            if ($this->db->tableExists($table)) {
                $this->forge->dropTable($table, true);
            }
        }
    }
}
