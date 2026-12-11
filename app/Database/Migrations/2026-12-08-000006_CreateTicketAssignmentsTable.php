<?php

declare(strict_types=1);

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreateTicketAssignmentsTable extends Migration
{
    public function up(): void
    {
        $engine = ['ENGINE' => 'InnoDB', 'CHARSET' => 'utf8mb4', 'COLLATE' => 'utf8mb4_general_ci'];

        if (!$this->db->tableExists('ticket_assignments')) {
            $this->forge->addField([
                'id'            => ['type' => 'BIGINT', 'constraint' => 20, 'unsigned' => true, 'auto_increment' => true],
                'ticket_id'     => ['type' => 'BIGINT', 'constraint' => 20, 'unsigned' => true],
                'technician_id' => ['type' => 'BIGINT', 'constraint' => 20, 'unsigned' => true],
                'assigned_by'   => ['type' => 'BIGINT', 'constraint' => 20, 'unsigned' => true, 'null' => true],
                'action_type'   => ['type' => 'VARCHAR', 'constraint' => 30, 'default' => 'self_assign'],
                'reason'        => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
                'is_active'     => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 1],
                'assigned_at'   => ['type' => 'DATETIME'],
                'ended_at'      => ['type' => 'DATETIME', 'null' => true],
                'created_at'    => ['type' => 'DATETIME', 'null' => true],
            ]);
            $this->forge->addKey('id', true);
            $this->forge->addKey('ticket_id');
            $this->forge->addKey('technician_id');
            $this->forge->addKey(['ticket_id', 'is_active']);
            $this->forge->addForeignKey('ticket_id', 'tickets', 'id', 'RESTRICT', 'CASCADE');
            $this->forge->addForeignKey('technician_id', 'users', 'id', 'RESTRICT', 'CASCADE');
            $this->forge->addForeignKey('assigned_by', 'users', 'id', 'SET NULL', 'CASCADE');
            $this->forge->createTable('ticket_assignments', true, $engine);
        }
    }

    public function down(): void
    {
        if ($this->db->tableExists('ticket_assignments')) {
            $this->forge->dropTable('ticket_assignments', true);
        }
    }
}
