<?php

namespace App\Models;

use CodeIgniter\Model;

/**
 * Ajustes clave/valor del panel.
 */
class SettingModel extends Model
{
    protected $table         = 'settings';
    protected $primaryKey    = 'setting_key';
    protected $returnType    = 'array';
    protected $allowedFields = ['setting_key', 'setting_value', 'updated_at'];
    protected $useTimestamps = false;

    /**
     * Valores por defecto del panel.
     *
     * @var array<string, string>
     */
    public const DEFAULTS = [
        'site_name'                => 'RustPanel',
        'public_url'               => '',
        'online_threshold_seconds' => '240',
        'audit_retention_days'     => '180',
        'sysinfo_version'          => '1',
        'theme_default'            => 'dark',
    ];

    /**
     * Todos los ajustes efectivos (por defecto + guardados).
     *
     * @return array<string, string|null>
     */
    public function all(): array
    {
        $rows = $this->db->table('settings')->get()->getResultArray();
        $map  = self::DEFAULTS;

        foreach ($rows as $row) {
            $map[(string) $row['setting_key']] = $row['setting_value'];
        }

        return $map;
    }

    /**
     * @param mixed $default
     *
     * @return mixed
     */
    public function get(string $key, $default = null)
    {
        if ($default === null && array_key_exists($key, self::DEFAULTS)) {
            $default = self::DEFAULTS[$key];
        }

        $row = $this->db->table('settings')
            ->where('setting_key', $key)
            ->get()
            ->getRowArray();

        if ($row !== null && $row['setting_value'] !== null) {
            return $row['setting_value'];
        }

        return $default;
    }

    /**
     * @param string|null $value
     */
    public function setValue(string $key, $value): void
    {
        $now  = gmdate('Y-m-d H:i:s');
        $row  = $this->db->table('settings')->where('setting_key', $key)->get()->getRowArray();
        $data = [
            'setting_value' => $value === null ? null : (string) $value,
            'updated_at'    => $now,
        ];

        if ($row !== null) {
            $this->db->table('settings')->where('setting_key', $key)->update($data);
        } else {
            $data['setting_key'] = $key;
            $this->db->table('settings')->insert($data);
        }
    }
}
