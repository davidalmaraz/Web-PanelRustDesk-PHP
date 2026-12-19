<?php

namespace App\Models;

use CodeIgniter\Model;
use Throwable;

/**
 * Baúl de credenciales por equipo (secreto cifrado con service('encrypter')).
 */
class CredentialModel extends Model
{
    protected $table         = 'device_credentials';
    protected $primaryKey    = 'id';
    protected $returnType    = 'array';
    protected $allowedFields = ['device_id', 'user_id', 'label', 'secret_enc', 'created_by', 'created_at', 'updated_at'];
    protected $useTimestamps = false;

    public function findById(int $id): ?array
    {
        $row = $this->db->table('device_credentials')->where('id', $id)->get()->getRowArray();

        return $row ?: null;
    }

    /**
     * Credencial visible para el usuario (null = admin ve todas).
     */
    public function findVisible(int $id, ?int $ownerId = null): ?array
    {
        $builder = $this->db->table('device_credentials')->where('id', $id);

        if ($ownerId !== null) {
            $builder->where('user_id', $ownerId);
        }

        $row = $builder->get()->getRowArray();

        return $row ?: null;
    }

    /**
     * Listado sin secretos; con $ownerId solo las credenciales de ese usuario.
     */
    public function listByDevice(int $deviceId, ?int $ownerId = null): array
    {
        $builder = $this->db->table('device_credentials')
            ->select('id, device_id, user_id, label, created_by, created_at, updated_at')
            ->where('device_id', $deviceId);

        if ($ownerId !== null) {
            $builder->where('user_id', $ownerId);
        }

        return $builder->orderBy('id', 'DESC')->get()->getResultArray();
    }

    public function create(int $deviceId, int $userId, string $label, string $secret, ?int $createdBy): int
    {
        $now = gmdate('Y-m-d H:i:s');

        // El handler OpenSSL devuelve bytes binarios; se guardan en base64 para
        // que la columna TEXT (utf8mb4) no altere el criptograma.
        $encrypted = base64_encode(service('encrypter')->encrypt($secret));

        $this->db->table('device_credentials')->insert([
            'device_id'   => $deviceId,
            'user_id'     => $userId,
            'label'       => $label,
            'secret_enc'  => $encrypted,
            'created_by'  => $createdBy,
            'created_at'  => $now,
            'updated_at'  => $now,
        ]);

        return (int) $this->db->insertID();
    }

    public function reveal(int $id): ?string
    {
        $row = $this->findById($id);

        if ($row === null) {
            return null;
        }

        $secret = $this->decryptStored((string) $row['secret_enc']);

        if ($secret === null) {
            log_message('error', 'No se pudo descifrar credencial {id}', ['id' => $id]);
        }

        return $secret;
    }

    /**
     * Descifra un secreto guardado en base64 (o en binario puro como respaldo).
     */
    private function decryptStored(string $stored): ?string
    {
        $encrypter  = service('encrypter');
        $candidates = [];

        $decoded = base64_decode($stored, true);

        if ($decoded !== false) {
            $candidates[] = $decoded;
        }

        $candidates[] = $stored;

        foreach ($candidates as $candidate) {
            try {
                $secret = $encrypter->decrypt($candidate);
            } catch (Throwable $e) {
                continue;
            }

            if (is_string($secret)) {
                return $secret;
            }
        }

        return null;
    }

    public function deleteById(int $id): void
    {
        $this->db->table('device_credentials')->where('id', $id)->delete();
    }

    public function deleteByDevice(int $deviceId): void
    {
        $this->db->table('device_credentials')->where('device_id', $deviceId)->delete();
    }
}
