<?php

namespace App\Controllers\Api;

use App\Models\AuditModel;
use CodeIgniter\HTTP\ResponseInterface;

/**
 * POST /api/audit/conn y POST /api/audit/action (bearer opcional).
 */
class Audit extends BaseApiController
{
    public function conn(): ResponseInterface
    {
        return $this->handle(function (): ResponseInterface {
            $items = $this->inputItems();
            $uuid  = '';

            foreach ($items as $item) {
                if (is_array($item) && isset($item['uuid']) && is_scalar($item['uuid'])) {
                    $uuid = trim((string) $item['uuid']);
                    break;
                }
            }

            if (($limited = $this->throttle('pub-audit', 120, MINUTE, $uuid !== '' ? 'u_' . $uuid : null)) !== null) {
                return $limited;
            }

            $user    = $this->apiAuth->authenticate();
            $userId  = $user !== null ? (int) $user['id'] : null;
            $model   = new AuditModel();
            $ip      = (string) $this->request->getIPAddress();

            foreach ($items as $item) {
                if (is_array($item)) {
                    $model->insertConn($userId, $item, $ip);
                }
            }

            return $this->emptyOk();
        });
    }

    public function action(): ResponseInterface
    {
        return $this->handle(function (): ResponseInterface {
            $items = $this->inputItems();
            $uuid  = '';

            foreach ($items as $item) {
                if (is_array($item) && isset($item['uuid']) && is_scalar($item['uuid'])) {
                    $uuid = trim((string) $item['uuid']);
                    break;
                }
            }

            if (($limited = $this->throttle('pub-audit', 120, MINUTE, $uuid !== '' ? 'u_' . $uuid : null)) !== null) {
                return $limited;
            }

            $user    = $this->apiAuth->authenticate();
            $userId  = $user !== null ? (int) $user['id'] : null;
            $model   = new AuditModel();
            $ip      = (string) $this->request->getIPAddress();

            foreach ($items as $item) {
                if (is_array($item)) {
                    $model->insertAction($userId, $item, $ip);
                }
            }

            return $this->emptyOk();
        });
    }
}
