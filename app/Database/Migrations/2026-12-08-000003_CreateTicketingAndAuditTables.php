<?php

declare(strict_types=1);

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreateTicketingAndAuditTables extends Migration
{
    public function up(): void
    {
        $engine = ['ENGINE' => 'InnoDB', 'CHARSET' => 'utf8mb4', 'COLLATE' => 'utf8mb4_general_ci'];

        // activity_logs (Audit trail; tabel ticketing/SLA/resolusi didefinisikan pada migrasi 000005-000008)
        $this->forge->addField([
            'id'             => ['type' => 'BIGINT', 'constraint' => 20, 'unsigned' => true, 'auto_increment' => true],
            'actor_user_id'  => ['type' => 'BIGINT', 'constraint' => 20, 'unsigned' => true, 'null' => true],
            'action'         => ['type' => 'VARCHAR', 'constraint' => 80],
            'entity_type'    => ['type' => 'VARCHAR', 'constraint' => 80],
            'entity_id'      => ['type' => 'VARCHAR', 'constraint' => 80, 'null' => true],
            'before_payload' => ['type' => 'TEXT', 'null' => true],
            'after_payload'  => ['type' => 'TEXT', 'null' => true],
            'reason'         => ['type' => 'TEXT', 'null' => true],
            'ip_address'     => ['type' => 'VARCHAR', 'constraint' => 45, 'null' => true],
            'user_agent'     => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
            'created_at'     => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addKey('actor_user_id');
        $this->forge->addKey(['entity_type', 'entity_id']);
        $this->forge->addKey('created_at');
        $this->forge->addForeignKey('actor_user_id', 'users', 'id', 'SET NULL', 'CASCADE');
        $this->forge->createTable('activity_logs', true, $engine);
    }

    public function down(): void
    {
        $this->forge->dropTable('activity_logs', true);
    }
}
