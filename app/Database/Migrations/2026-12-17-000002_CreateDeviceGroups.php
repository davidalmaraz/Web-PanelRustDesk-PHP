<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * Grupos de dispositivos y compartición (función tipo RustDesk Pro).
 */
class CreateDeviceGroups extends Migration
{
    public function up()
    {
        if (! $this->db->tableExists('device_groups')) {
            $this->forge->addField([
                'id'         => ['type' => 'BIGINT', 'unsigned' => true, 'auto_increment' => true],
                'owner_id'   => ['type' => 'INT', 'unsigned' => true],
                'name'       => ['type' => 'VARCHAR', 'constraint' => 120],
                'note'       => ['type' => 'VARCHAR', 'constraint' => 255, 'default' => ''],
                'created_at' => ['type' => 'DATETIME', 'null' => true],
                'updated_at' => ['type' => 'DATETIME', 'null' => true],
            ]);
            $this->forge->addKey('id', true);
            $this->forge->addUniqueKey(['owner_id', 'name'], 'uk_group_owner_name');
            $this->forge->addKey('owner_id', false, false, 'idx_group_owner');
            $this->forge->createTable('device_groups', true);
        }

        if (! $this->db->tableExists('device_group_peers')) {
            $this->forge->addField([
                'id'       => ['type' => 'BIGINT', 'unsigned' => true, 'auto_increment' => true],
                'group_id' => ['type' => 'BIGINT', 'unsigned' => true],
                'peer_id'  => ['type' => 'BIGINT', 'unsigned' => true],
            ]);
            $this->forge->addKey('id', true);
            $this->forge->addUniqueKey(['group_id', 'peer_id'], 'uk_group_peer');
            $this->forge->addKey('peer_id', false, false, 'idx_gp_peer');
            $this->forge->createTable('device_group_peers', true);
        }

        if (! $this->db->tableExists('device_group_shares')) {
            $this->forge->addField([
                'id'         => ['type' => 'BIGINT', 'unsigned' => true, 'auto_increment' => true],
                'group_id'   => ['type' => 'BIGINT', 'unsigned' => true],
                'user_id'    => ['type' => 'INT', 'unsigned' => true],
                'rule'       => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 1],
                'created_at' => ['type' => 'DATETIME', 'null' => true],
            ]);
            $this->forge->addKey('id', true);
            $this->forge->addUniqueKey(['group_id', 'user_id'], 'uk_group_share');
            $this->forge->addKey('user_id', false, false, 'idx_gs_user');
            $this->forge->createTable('device_group_shares', true);
        }
    }

    public function down()
    {
        $this->forge->dropTable('device_group_shares', true);
        $this->forge->dropTable('device_group_peers', true);
        $this->forge->dropTable('device_groups', true);
    }
}
