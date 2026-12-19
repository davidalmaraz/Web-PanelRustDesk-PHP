<?php

namespace App\Controllers\Api;

use App\Models\AddressBookModel;
use App\Models\PeerModel;
use App\Models\TagModel;
use CodeIgniter\HTTP\ResponseInterface;

/**
 * Libreta de direcciones RustDesk: legacy (/api/ab) y nueva (/api/ab/*).
 */
class AddressBook extends BaseApiController
{
    // ------------------------------------------------------------------
    // Legacy
    // ------------------------------------------------------------------

    public function legacyGet(): ResponseInterface
    {
        return $this->handle(function (): ResponseInterface {
            $user = $this->apiAuth->authenticate();

            if ($user === null) {
                return $this->failApi(lang('Messages.api_invalid_token'), 401);
            }

            $userId    = (int) $user['id'];
            $peerModel = new PeerModel();
            $tagModel  = new TagModel();

            $peers = $peerModel->listForUser($userId);
            $tags  = $tagModel->listByUser($userId);

            if ($peers === [] && $tags === []) {
                return $this->json(null);
            }

            $tagNames = [];
            $colors   = [];

            foreach ($tags as $tag) {
                $name        = (string) $tag['name'];
                $tagNames[]  = $name;
                $colors[$name] = (int) $tag['color'];
            }

            // (object) garantiza un objeto JSON incluso con claves numéricas como "0".
            $tagColors = $colors === []
                ? '{}'
                : (string) json_encode((object) $colors, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

            $data = [
                'tags'       => $tagNames,
                'peers'      => array_map([PeerModel::class, 'toLegacyPeer'], $peers),
                'tag_colors' => $tagColors,
            ];

            return $this->json([
                'licensed_devices' => 0,
                'data'             => (string) json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
            ]);
        });
    }

    public function legacyPost(): ResponseInterface
    {
        return $this->handle(function (): ResponseInterface {
            $user = $this->apiAuth->authenticate();

            if ($user === null) {
                return $this->failApi(lang('Messages.api_invalid_token'), 401);
            }

            $input = $this->input();

            if (! array_key_exists('data', $input)) {
                return $this->failApi(lang('Messages.api_invalid_data'), 400);
            }

            $data = $input['data'];

            if (is_string($data)) {
                $decoded = json_decode($data, true);

                if (! is_array($decoded)) {
                    return $this->failApi(lang('Messages.api_invalid_data'), 400);
                }

                $data = $decoded;
            }

            if (! is_array($data)) {
                return $this->failApi(lang('Messages.api_invalid_data'), 400);
            }

            $tags = PeerModel::normalizeTags($data['tags'] ?? []);

            $tagColorsRaw = $data['tag_colors'] ?? [];
            $tagColors    = [];

            if (is_string($tagColorsRaw)) {
                $decodedColors = json_decode($tagColorsRaw, true);

                if (is_array($decodedColors)) {
                    $tagColors = $decodedColors;
                }
            } elseif (is_array($tagColorsRaw)) {
                $tagColors = $tagColorsRaw;
            }

            $peers = [];

            if (isset($data['peers']) && is_array($data['peers'])) {
                foreach ($data['peers'] as $peer) {
                    if (is_array($peer)) {
                        $peers[] = $peer;
                    }
                }
            }

            $book = (new AddressBookModel())->ensureForUser((int) $user['id']);

            (new PeerModel())->replaceAllForUser(
                (int) $user['id'],
                (string) $book['guid'],
                $peers,
                $tags,
                $tagColors
            );

            return $this->json(null);
        });
    }

    public function settings(): ResponseInterface
    {
        return $this->handle(function (): ResponseInterface {
            if ($this->apiAuth->authenticate() === null) {
                return $this->failApi(lang('Messages.api_invalid_token'), 401);
            }

            return $this->json(['max_peer_one_ab' => 0]);
        });
    }

    public function personal(): ResponseInterface
    {
        return $this->handle(function (): ResponseInterface {
            $user = $this->apiAuth->authenticate();

            if ($user === null) {
                return $this->failApi(lang('Messages.api_invalid_token'), 401);
            }

            $book = (new AddressBookModel())->ensureForUser((int) $user['id']);

            return $this->json(['guid' => (string) $book['guid']]);
        });
    }

    public function sharedProfiles(): ResponseInterface
    {
        return $this->handle(function (): ResponseInterface {
            if ($this->apiAuth->authenticate() === null) {
                return $this->failApi(lang('Messages.api_invalid_token'), 401);
            }

            return $this->json(['total' => 0, 'data' => []]);
        });
    }

    // ------------------------------------------------------------------
    // Libreta nueva
    // ------------------------------------------------------------------

    public function peers(): ResponseInterface
    {
        return $this->handle(function (): ResponseInterface {
            $user = $this->apiAuth->authenticate();

            if ($user === null) {
                return $this->failApi(lang('Messages.api_invalid_token'), 401);
            }

            $userId = (int) $user['id'];
            $abGuid = (string) ($this->request->getGet('ab') ?? '');

            if ($abGuid !== '') {
                $book = $this->resolveBook($user, $abGuid);

                if ($book instanceof ResponseInterface) {
                    return $book;
                }

                $abGuid = (string) $book['guid'];
            } else {
                $book   = (new AddressBookModel())->ensureForUser($userId);
                $abGuid = (string) $book['guid'];
            }

            $current  = max(1, (int) ($this->request->getGet('current') ?? 1));
            $pageSize = (int) ($this->request->getGet('pageSize') ?? 100);
            $pageSize = min(1000, max(1, $pageSize));

            $rows  = (new PeerModel())->listForUser($userId, $abGuid);
            $total = count($rows);
            $slice = array_slice($rows, ($current - 1) * $pageSize, $pageSize);

            return $this->json([
                'total' => $total,
                'data'  => array_map([PeerModel::class, 'toApiPeer'], $slice),
            ]);
        });
    }

    public function tags(string $guid): ResponseInterface
    {
        return $this->handle(function () use ($guid): ResponseInterface {
            $user = $this->apiAuth->authenticate();

            if ($user === null) {
                return $this->failApi(lang('Messages.api_invalid_token'), 401);
            }

            $book = $this->resolveBook($user, $guid);

            if ($book instanceof ResponseInterface) {
                return $book;
            }

            $items = [];

            foreach ((new TagModel())->listByUser((int) $user['id']) as $tag) {
                $items[] = [
                    'name'  => (string) $tag['name'],
                    'color' => (int) $tag['color'],
                ];
            }

            return $this->json($items);
        });
    }

    public function peerAdd(string $guid): ResponseInterface
    {
        return $this->handle(function () use ($guid): ResponseInterface {
            $user = $this->apiAuth->authenticate();

            if ($user === null) {
                return $this->failApi(lang('Messages.api_invalid_token'), 401);
            }

            $book = $this->resolveBook($user, $guid);

            if ($book instanceof ResponseInterface) {
                return $book;
            }

            $peer = $this->input();

            if (trim((string) ($peer['id'] ?? $peer['peer_id'] ?? '')) === '') {
                return $this->failApi(lang('Messages.api_peer_id_required'), 400);
            }

            (new PeerModel())->upsertPeer((int) $user['id'], (string) $book['guid'], $peer);

            return $this->emptyOk();
        });
    }

    public function peerUpdate(string $guid): ResponseInterface
    {
        return $this->handle(function () use ($guid): ResponseInterface {
            $user = $this->apiAuth->authenticate();

            if ($user === null) {
                return $this->failApi(lang('Messages.api_invalid_token'), 401);
            }

            $book = $this->resolveBook($user, $guid);

            if ($book instanceof ResponseInterface) {
                return $book;
            }

            $fields = $this->input();
            $peerId = trim((string) ($fields['id'] ?? $fields['peer_id'] ?? ''));

            if ($peerId === '') {
                return $this->failApi(lang('Messages.api_peer_id_required'), 400);
            }

            $updated = (new PeerModel())->updatePeerPartial((int) $user['id'], $peerId, $fields);

            if (! $updated) {
                return $this->failApi(lang('Messages.api_peer_not_found'), 404);
            }

            return $this->emptyOk();
        });
    }

    public function peerDelete(string $guid): ResponseInterface
    {
        return $this->handle(function () use ($guid): ResponseInterface {
            $user = $this->apiAuth->authenticate();

            if ($user === null) {
                return $this->failApi(lang('Messages.api_invalid_token'), 401);
            }

            $book = $this->resolveBook($user, $guid);

            if ($book instanceof ResponseInterface) {
                return $book;
            }

            $input = $this->inputAny();
            $ids   = [];

            if (is_array($input)) {
                if (array_is_list($input)) {
                    $ids = $input;
                } elseif (isset($input['ids']) && is_array($input['ids'])) {
                    $ids = $input['ids'];
                } elseif (isset($input['id'])) {
                    $ids = [$input['id']];
                }
            }

            (new PeerModel())->deletePeers((int) $user['id'], $ids);

            return $this->emptyOk();
        });
    }

    public function tagAdd(string $guid): ResponseInterface
    {
        return $this->handle(function () use ($guid): ResponseInterface {
            $user = $this->apiAuth->authenticate();

            if ($user === null) {
                return $this->failApi(lang('Messages.api_invalid_token'), 401);
            }

            $book = $this->resolveBook($user, $guid);

            if ($book instanceof ResponseInterface) {
                return $book;
            }

            $data  = $this->input();
            $name  = trim((string) ($data['name'] ?? ''));
            $color = TagModel::normalizeColor($data['color'] ?? null);

            if ($name === '') {
                return $this->failApi(lang('Messages.api_tag_name_required'), 400);
            }

            (new TagModel())->upsertTag((int) $user['id'], mb_substr($name, 0, 64), $color);

            return $this->emptyOk();
        });
    }

    public function tagRename(string $guid): ResponseInterface
    {
        return $this->handle(function () use ($guid): ResponseInterface {
            $user = $this->apiAuth->authenticate();

            if ($user === null) {
                return $this->failApi(lang('Messages.api_invalid_token'), 401);
            }

            $book = $this->resolveBook($user, $guid);

            if ($book instanceof ResponseInterface) {
                return $book;
            }

            $data = $this->input();
            $old  = trim((string) ($data['old'] ?? $data['old_name'] ?? ''));
            $new  = trim((string) ($data['new'] ?? $data['new_name'] ?? ''));

            if ($old === '' || $new === '') {
                return $this->failApi(lang('Messages.api_tag_names_required'), 400);
            }

            $old  = mb_substr($old, 0, 64);
            $new  = mb_substr($new, 0, 64);
            $tagModel = new TagModel();
            $tag      = $tagModel->findByName((int) $user['id'], $old);

            if ($tag === null) {
                return $this->failApi(lang('Messages.api_tag_not_found'), 404);
            }

            if ($new !== $old && $tagModel->findByName((int) $user['id'], $new) !== null) {
                return $this->failApi(lang('Messages.api_tag_exists'), 400);
            }

            $db = db_connect();
            $db->transBegin();

            try {
                $tagModel->updateTag((int) $tag['id'], $new, (int) $tag['color']);
                (new PeerModel())->renameTagInPeers((int) $user['id'], $old, $new);
                $db->transCommit();
            } catch (\CodeIgniter\Database\Exceptions\DatabaseException $e) {
                $db->transRollback();
                $message = $e->getMessage();

                // Solo la violación de uk_tag_user se traduce a 400; el resto se propaga.
                if (str_contains($message, 'Duplicate entry') || str_contains($message, 'uk_tag_user')) {
                    return $this->failApi(lang('Messages.api_tag_exists'), 400);
                }

                throw $e;
            } catch (\Throwable $e) {
                $db->transRollback();
                throw $e;
            }

            return $this->emptyOk();
        });
    }

    public function tagUpdate(string $guid): ResponseInterface
    {
        return $this->handle(function () use ($guid): ResponseInterface {
            $user = $this->apiAuth->authenticate();

            if ($user === null) {
                return $this->failApi(lang('Messages.api_invalid_token'), 401);
            }

            $book = $this->resolveBook($user, $guid);

            if ($book instanceof ResponseInterface) {
                return $book;
            }

            $data  = $this->input();
            $name  = trim((string) ($data['name'] ?? ''));
            $color = TagModel::normalizeColor($data['color'] ?? null);

            if ($name === '') {
                return $this->failApi(lang('Messages.api_tag_name_required'), 400);
            }

            (new TagModel())->upsertTag((int) $user['id'], mb_substr($name, 0, 64), $color);

            return $this->emptyOk();
        });
    }

    public function tagDelete(string $guid): ResponseInterface
    {
        return $this->handle(function () use ($guid): ResponseInterface {
            $user = $this->apiAuth->authenticate();

            if ($user === null) {
                return $this->failApi(lang('Messages.api_invalid_token'), 401);
            }

            $book = $this->resolveBook($user, $guid);

            if ($book instanceof ResponseInterface) {
                return $book;
            }

            $input = $this->inputAny();
            $names = [];

            if (is_array($input)) {
                if (array_is_list($input)) {
                    $names = $input;
                } elseif (isset($input['tags']) && is_array($input['tags'])) {
                    $names = $input['tags'];
                } elseif (isset($input['name'])) {
                    $names = [$input['name']];
                }
            }

            $names = PeerModel::normalizeTags($names);

            if ($names !== []) {
                $db = db_connect();
                $db->transBegin();

                try {
                    (new TagModel())->deleteByNames((int) $user['id'], $names);
                    (new PeerModel())->removeTagFromPeers((int) $user['id'], $names);
                    $db->transCommit();
                } catch (\Throwable $e) {
                    $db->transRollback();
                    throw $e;
                }
            }

            return $this->emptyOk();
        });
    }

    /**
     * Valida que el guid pertenezca a la libreta del usuario.
     *
     * @return array|ResponseInterface
     */
    private function resolveBook(array $user, string $guid)
    {
        $book = (new AddressBookModel())->findByGuid($guid);

        if ($book === null) {
            return $this->failApi(lang('Messages.api_addressbook_not_found'), 404);
        }

        if ((int) $book['user_id'] !== (int) $user['id']) {
            return $this->failApi(lang('Messages.api_addressbook_forbidden'), 403);
        }

        return $book;
    }
}
