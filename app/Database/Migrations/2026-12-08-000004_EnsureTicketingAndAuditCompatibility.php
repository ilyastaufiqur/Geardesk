<?php

declare(strict_types=1);

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class EnsureTicketingAndAuditCompatibility extends Migration
{
    public function up(): void
    {
        if ($this->db->tableExists('ticket_categories') && !$this->db->fieldExists('description', 'ticket_categories')) {
            $this->forge->addColumn('ticket_categories', [
                'description' => [
                    'type'  => 'VARCHAR',
                    'constraint' => 255,
                    'null'  => true,
                    'after' => 'name',
                ],
            ]);
        }

        if ($this->db->tableExists('ticket_attachments') && !$this->db->fieldExists('stored_name', 'ticket_attachments')) {
            $this->forge->addColumn('ticket_attachments', [
                'stored_name' => [
                    'type'       => 'VARCHAR',
                    'constraint' => 255,
                    'null'       => true,
                    'after'      => 'storage_path',
                ],
            ]);
        }

        if ($this->db->tableExists('ticket_reopen_histories') && !$this->db->fieldExists('reopened_by', 'ticket_reopen_histories')) {
            $this->forge->addColumn('ticket_reopen_histories', [
                'reopened_by' => [
                    'type'       => 'BIGINT',
                    'constraint' => 20,
                    'unsigned'   => true,
                    'null'       => true,
                    'after'      => 'actor_id',
                ],
            ]);
        }
    }

    public function down(): void
    {
        if ($this->db->tableExists('ticket_reopen_histories') && $this->db->fieldExists('reopened_by', 'ticket_reopen_histories')) {
            $this->forge->dropColumn('ticket_reopen_histories', 'reopened_by');
        }

        if ($this->db->tableExists('ticket_attachments') && $this->db->fieldExists('stored_name', 'ticket_attachments')) {
            $this->forge->dropColumn('ticket_attachments', 'stored_name');
        }

        if ($this->db->tableExists('ticket_categories') && $this->db->fieldExists('description', 'ticket_categories')) {
            $this->forge->dropColumn('ticket_categories', 'description');
        }
    }
}
