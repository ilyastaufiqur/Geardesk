<?php

declare(strict_types=1);

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddActiveAssignmentConstraint extends Migration
{
    private const INDEX_NAME = 'uniq_ticket_assignments_active_ticket';

    public function up(): void
    {
        if (!$this->db->tableExists('ticket_assignments')) {
            return;
        }

        if (!$this->columnExists('ticket_assignments', 'active_ticket_key')) {
            $this->db->query(
                'ALTER TABLE `ticket_assignments` ' .
                    'ADD COLUMN `active_ticket_key` BIGINT UNSIGNED ' .
                    'GENERATED ALWAYS AS (IF(`is_active` = 1, `ticket_id`, NULL)) VIRTUAL'
            );
        }

        if ($this->columnExists('ticket_assignments', 'active_ticket_key') && !$this->indexExists('ticket_assignments', self::INDEX_NAME)) {
            $this->db->query(
                'ALTER TABLE `ticket_assignments` ' .
                    'ADD UNIQUE INDEX `' . self::INDEX_NAME . '` (`active_ticket_key`)'
            );
        }
    }

    public function down(): void
    {
        if (!$this->db->tableExists('ticket_assignments')) {
            return;
        }

        if ($this->indexExists('ticket_assignments', self::INDEX_NAME)) {
            $this->forge->dropKey('ticket_assignments', self::INDEX_NAME);
        }

        if ($this->columnExists('ticket_assignments', 'active_ticket_key')) {
            $this->forge->dropColumn('ticket_assignments', 'active_ticket_key');
        }
    }

    private function columnExists(string $table, string $columnName): bool
    {
        $row = $this->db->query(
            'SELECT 1 FROM INFORMATION_SCHEMA.COLUMNS ' .
                'WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND COLUMN_NAME = ? LIMIT 1',
            [$table, $columnName]
        )->getRowArray();

        return $row !== null;
    }

    private function indexExists(string $table, string $indexName): bool
    {
        $row = $this->db->query(
            'SELECT 1 FROM INFORMATION_SCHEMA.STATISTICS ' .
                'WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND INDEX_NAME = ? LIMIT 1',
            [$table, $indexName]
        )->getRowArray();

        return $row !== null;
    }
}
