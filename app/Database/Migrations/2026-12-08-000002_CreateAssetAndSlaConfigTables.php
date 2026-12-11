<?php

declare(strict_types=1);

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreateAssetAndSlaConfigTables extends Migration
{
    public function up(): void
    {
        $engine = ['ENGINE' => 'InnoDB', 'CHARSET' => 'utf8mb4', 'COLLATE' => 'utf8mb4_general_ci'];

        // system_settings (OQ-01, OQ-02, OQ-03, OQ-05)
        $this->forge->addField([
            'id'            => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
            'setting_key'   => ['type' => 'VARCHAR', 'constraint' => 100],
            'setting_value' => ['type' => 'TEXT', 'null' => true],
            'description'   => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
            'updated_by'    => ['type' => 'BIGINT', 'constraint' => 20, 'unsigned' => true, 'null' => true],
            'created_at'    => ['type' => 'DATETIME', 'null' => true],
            'updated_at'    => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey('setting_key');
        $this->forge->createTable('system_settings', true, $engine);

        // asset_categories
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
        $this->forge->createTable('asset_categories', true, $engine);

        // assets
        $this->forge->addField([
            'id'                   => ['type' => 'BIGINT', 'constraint' => 20, 'unsigned' => true, 'auto_increment' => true],
            'asset_code'           => ['type' => 'VARCHAR', 'constraint' => 60],
            'name'                 => ['type' => 'VARCHAR', 'constraint' => 160],
            'category_id'          => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
            'brand'                => ['type' => 'VARCHAR', 'constraint' => 100, 'null' => true],
            'model'                => ['type' => 'VARCHAR', 'constraint' => 100, 'null' => true],
            'serial_number'        => ['type' => 'VARCHAR', 'constraint' => 120, 'null' => true],
            'purchase_date'        => ['type' => 'DATE', 'null' => true],
            'warranty_expiry_date' => ['type' => 'DATE', 'null' => true],
            'condition'            => ['type' => 'ENUM', 'constraint' => ['good', 'fair', 'poor', 'damaged'], 'default' => 'good'],
            'status'               => ['type' => 'ENUM', 'constraint' => ['active', 'maintenance', 'inactive', 'disposed'], 'default' => 'active'],
            'room_id'              => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
            'department_id'        => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
            'description'          => ['type' => 'TEXT', 'null' => true],
            'created_at'           => ['type' => 'DATETIME', 'null' => true],
            'updated_at'           => ['type' => 'DATETIME', 'null' => true],
            'deleted_at'           => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey('asset_code');
        $this->forge->addKey('category_id');
        $this->forge->addKey('room_id');
        $this->forge->addKey('department_id');
        $this->forge->addKey('status');
        $this->forge->addForeignKey('category_id', 'asset_categories', 'id', 'RESTRICT', 'CASCADE');
        $this->forge->addForeignKey('room_id', 'rooms', 'id', 'SET NULL', 'CASCADE');
        $this->forge->addForeignKey('department_id', 'departments', 'id', 'SET NULL', 'CASCADE');
        $this->forge->createTable('assets', true, $engine);

        // asset_qr_codes
        $this->forge->addField([
            'id'           => ['type' => 'BIGINT', 'constraint' => 20, 'unsigned' => true, 'auto_increment' => true],
            'asset_id'     => ['type' => 'BIGINT', 'constraint' => 20, 'unsigned' => true],
            'qr_payload'   => ['type' => 'VARCHAR', 'constraint' => 255],
            'generated_at' => ['type' => 'DATETIME', 'null' => true],
            'generated_by' => ['type' => 'BIGINT', 'constraint' => 20, 'unsigned' => true, 'null' => true],
            'created_at'   => ['type' => 'DATETIME', 'null' => true],
            'updated_at'   => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addKey('asset_id');
        $this->forge->addForeignKey('asset_id', 'assets', 'id', 'CASCADE', 'CASCADE');
        $this->forge->createTable('asset_qr_codes', true, $engine);

        // asset_location_histories
        $this->forge->addField([
            'id'           => ['type' => 'BIGINT', 'constraint' => 20, 'unsigned' => true, 'auto_increment' => true],
            'asset_id'     => ['type' => 'BIGINT', 'constraint' => 20, 'unsigned' => true],
            'from_room_id' => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
            'to_room_id'   => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
            'actor_id'     => ['type' => 'BIGINT', 'constraint' => 20, 'unsigned' => true, 'null' => true],
            'reason'       => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
            'moved_at'     => ['type' => 'DATETIME'],
            'created_at'   => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addKey('asset_id');
        $this->forge->addForeignKey('asset_id', 'assets', 'id', 'RESTRICT', 'CASCADE');
        $this->forge->addForeignKey('from_room_id', 'rooms', 'id', 'SET NULL', 'CASCADE');
        $this->forge->addForeignKey('to_room_id', 'rooms', 'id', 'SET NULL', 'CASCADE');
        $this->forge->addForeignKey('actor_id', 'users', 'id', 'SET NULL', 'CASCADE');
        $this->forge->createTable('asset_location_histories', true, $engine);
    }

    public function down(): void
    {
        $this->forge->dropTable('asset_location_histories', true);
        $this->forge->dropTable('asset_qr_codes', true);
        $this->forge->dropTable('assets', true);
        $this->forge->dropTable('asset_categories', true);
        $this->forge->dropTable('system_settings', true);
    }
}
