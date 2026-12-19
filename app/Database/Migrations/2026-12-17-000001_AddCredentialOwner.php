<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * Propietario de credenciales (device_credentials.user_id) y
 * unicidad de libreta por usuario (address_books.uk_ab_user).
 */
class AddCredentialOwner extends Migration
{
    public function up()
    {
        if (! $this->db->fieldExists('user_id', 'device_credentials')) {
            $this->db->query(
                'ALTER TABLE device_credentials ADD COLUMN user_id INT UNSIGNED NULL AFTER device_id'
            );
        }

        if (! $this->hasIndex('device_credentials', 'idx_cred_user')) {
            $this->db->query(
                'ALTER TABLE device_credentials ADD KEY idx_cred_user (user_id)'
            );
        }

        // Backfill: propietario = creador de la credencial o, si falta, dueño del equipo.
        $this->db->query(
            'UPDATE device_credentials dc
             JOIN devices d ON d.id = dc.device_id
             SET dc.user_id = COALESCE(dc.created_by, d.user_id)
             WHERE dc.user_id IS NULL'
        );

        // Deduplica libretas por usuario antes de crear la clave única:
        // se conserva la de menor id y se reasignan los peers a su guid.
        $this->db->query(
            'UPDATE peers p
             JOIN address_books ab ON ab.guid = p.ab_guid
             JOIN (SELECT user_id, MIN(id) AS keep_id FROM address_books GROUP BY user_id HAVING COUNT(*) > 1) dup
               ON dup.user_id = ab.user_id
             JOIN address_books keep ON keep.id = dup.keep_id
             SET p.ab_guid = keep.guid
             WHERE ab.id <> keep.id'
        );

        $this->db->query(
            'DELETE ab FROM address_books ab
             JOIN (SELECT user_id, MIN(id) AS keep_id FROM address_books GROUP BY user_id HAVING COUNT(*) > 1) dup
               ON dup.user_id = ab.user_id
             WHERE ab.id <> dup.keep_id'
        );

        if (! $this->hasIndex('address_books', 'uk_ab_user')) {
            $this->db->query(
                'ALTER TABLE address_books ADD UNIQUE KEY uk_ab_user (user_id)'
            );
        }

        if ($this->hasIndex('address_books', 'idx_ab_user')) {
            $this->db->query('ALTER TABLE address_books DROP INDEX idx_ab_user');
        }
    }

    public function down()
    {
        if ($this->hasIndex('address_books', 'uk_ab_user')) {
            $this->db->query('ALTER TABLE address_books DROP INDEX uk_ab_user');
        }

        if (! $this->hasIndex('address_books', 'idx_ab_user')) {
            $this->db->query('ALTER TABLE address_books ADD KEY idx_ab_user (user_id)');
        }

        if ($this->hasIndex('device_credentials', 'idx_cred_user')) {
            $this->db->query('ALTER TABLE device_credentials DROP INDEX idx_cred_user');
        }

        if ($this->db->fieldExists('user_id', 'device_credentials')) {
            $this->db->query('ALTER TABLE device_credentials DROP COLUMN user_id');
        }
    }

    private function hasIndex(string $table, string $name): bool
    {
        $indexes = $this->db->getIndexData($table);

        if (array_key_exists($name, $indexes)) {
            return true;
        }

        foreach ($indexes as $index) {
            if (isset($index->name) && (string) $index->name === $name) {
                return true;
            }
        }

        return false;
    }
}
