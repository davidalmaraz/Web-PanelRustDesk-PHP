<?php

use App\Libraries\PanelLocale;
use CodeIgniter\Router\RouteCollection;

/**
 * Rutas del panel RustDesk.
 *
 * @var RouteCollection $routes
 */

// Raíz: redirige al panel
$routes->get('/', static function () {
    return redirect()->to('/panel');
});

// Autenticación pública del panel
$routes->get('login', 'Panel\Auth::loginForm');
$routes->post('login', 'Panel\Auth::login', ['filter' => 'csrf']);
$routes->get('logout', 'Panel\Auth::logout');
$routes->get('setup', 'Panel\Setup::index');
$routes->post('setup', 'Panel\Setup::store', ['filter' => 'csrf']);

// Puente JS de traducciones del panel (público)
$routes->get('i18n/(:segment).js', 'Panel\I18n::script/$1');

// API compatible con clientes RustDesk (sin CSRF, con CORS)
$routes->group('api', ['filter' => 'apicors'], static function (RouteCollection $routes): void {
    $routes->options('', 'Api\LoginOptions::options');
    $routes->options('(:any)', 'Api\LoginOptions::options');

    $routes->get('login-options', 'Api\LoginOptions::index');
    $routes->post('login', 'Api\Login::index');
    $routes->post('logout', 'Api\Logout::index');
    $routes->post('currentUser', 'Api\CurrentUser::index');
    $routes->post('heartbeat', 'Api\Heartbeat::index');
    $routes->post('sysinfo', 'Api\Sysinfo::index');
    $routes->post('sysinfo_ver', 'Api\Sysinfo::version');
    $routes->get('users', 'Api\Users::index');

    // Grupos/equipos compartidos (no soportado): listas vacías válidas para el cliente.
    $routes->get('peers', 'Api\Peers::index');
    $routes->get('device-group/accessible', 'Api\DeviceGroups::accessible');

    // Libreta de direcciones legacy
    $routes->get('ab', 'Api\AddressBook::legacyGet');
    $routes->post('ab', 'Api\AddressBook::legacyPost');
    $routes->post('ab/settings', 'Api\AddressBook::settings');
    $routes->post('ab/personal', 'Api\AddressBook::personal');
    $routes->post('ab/shared/profiles', 'Api\AddressBook::sharedProfiles');
    $routes->post('ab/peers', 'Api\AddressBook::peers');
    $routes->post('ab/tags/(:segment)', 'Api\AddressBook::tags/$1');

    // Libreta de direcciones nueva
    $routes->post('ab/peer/add/(:segment)', 'Api\AddressBook::peerAdd/$1');
    $routes->put('ab/peer/update/(:segment)', 'Api\AddressBook::peerUpdate/$1');
    $routes->delete('ab/peer/(:segment)', 'Api\AddressBook::peerDelete/$1');
    $routes->post('ab/tag/add/(:segment)', 'Api\AddressBook::tagAdd/$1');
    $routes->put('ab/tag/rename/(:segment)', 'Api\AddressBook::tagRename/$1');
    $routes->put('ab/tag/update/(:segment)', 'Api\AddressBook::tagUpdate/$1');
    $routes->delete('ab/tag/(:segment)', 'Api\AddressBook::tagDelete/$1');

    // Auditoría
    $routes->post('audit/conn', 'Api\Audit::conn');
    $routes->post('audit/action', 'Api\Audit::action');
});

// Vistas del panel (requieren sesión)
$routes->group('panel', ['filter' => 'panelauth'], static function (RouteCollection $routes): void {
    $routes->get('/', 'Panel\Dashboard::index');
    $routes->get('devices', 'Panel\Devices::index');
    $routes->get('addressbook', 'Panel\AddressBook::index');
    $routes->get('groups', 'Panel\Groups::index');
    $routes->get('audit', 'Panel\Audit::index');
    $routes->get('users', 'Panel\Users::index', ['filter' => 'paneladmin']);
    $routes->get('settings', 'Panel\Settings::index', ['filter' => 'paneladmin']);
});

// API JSON del panel (sesión + CSRF en mutaciones)
$routes->group('panel/api', ['filter' => 'panelauth'], static function (RouteCollection $routes): void {
    $routes->get('stats', 'Panel\Api::stats');
    $routes->get('me', 'Panel\Api::me');

    $routes->get('devices', 'Panel\Api::devices');
    $routes->get('devices/(:num)', 'Panel\Api::device/$1');
    $routes->put('devices/(:num)', 'Panel\Api::updateDevice/$1', ['filter' => 'csrf']);
    $routes->delete('devices/(:num)', 'Panel\Api::deleteDevice/$1', ['filter' => 'csrf']);
    $routes->post('devices/(:num)/addressbook', 'Panel\Api::addDeviceToAddressBook/$1', ['filter' => 'csrf']);
    $routes->post('addressbook/import', 'Panel\Api::importAddressBook', ['filter' => 'csrf']);
    $routes->get('devices/(:num)/credentials', 'Panel\Api::credentials/$1');
    $routes->post('devices/(:num)/credentials', 'Panel\Api::addCredential/$1', ['filter' => 'csrf']);
    $routes->post('credentials/(:num)/reveal', 'Panel\Api::revealCredential/$1', ['filter' => 'csrf']);
    $routes->delete('credentials/(:num)', 'Panel\Api::deleteCredential/$1', ['filter' => 'csrf']);

    $routes->get('peers', 'Panel\Api::peers');
    $routes->put('peers/(:num)', 'Panel\Api::updatePeer/$1', ['filter' => 'csrf']);
    $routes->delete('peers/(:num)', 'Panel\Api::deletePeer/$1', ['filter' => 'csrf']);

    $routes->get('tags', 'Panel\Api::tags');
    $routes->post('tags', 'Panel\Api::createTag', ['filter' => 'csrf']);
    $routes->put('tags/(:num)', 'Panel\Api::updateTag/$1', ['filter' => 'csrf']);
    $routes->delete('tags/(:num)', 'Panel\Api::deleteTag/$1', ['filter' => 'csrf']);

    $routes->get('groups', 'Panel\Api::groups');
    $routes->post('groups', 'Panel\Api::createGroup', ['filter' => 'csrf']);
    $routes->get('groups/(:num)', 'Panel\Api::group/$1');
    $routes->put('groups/(:num)', 'Panel\Api::updateGroup/$1', ['filter' => 'csrf']);
    $routes->delete('groups/(:num)', 'Panel\Api::deleteGroup/$1', ['filter' => 'csrf']);
    $routes->put('groups/(:num)/peers', 'Panel\Api::setGroupPeers/$1', ['filter' => 'csrf']);
    $routes->post('groups/(:num)/shares', 'Panel\Api::addGroupShare/$1', ['filter' => 'csrf']);
    $routes->delete('groups/(:num)/shares/(:num)', 'Panel\Api::deleteGroupShare/$1/$2', ['filter' => 'csrf']);
    $routes->get('share-users', 'Panel\Api::shareUsers');

    $routes->get('users', 'Panel\Api::users', ['filter' => 'paneladmin']);
    $routes->post('users', 'Panel\Api::createUser', ['filter' => ['paneladmin', 'csrf']]);
    $routes->put('users/(:num)', 'Panel\Api::updateUser/$1', ['filter' => ['paneladmin', 'csrf']]);
    $routes->delete('users/(:num)', 'Panel\Api::deleteUser/$1', ['filter' => ['paneladmin', 'csrf']]);
    $routes->delete('tokens', 'Panel\Api::revokeTokens', ['filter' => 'csrf']);

    $routes->get('audit', 'Panel\Api::audit');
    $routes->get('settings', 'Panel\Api::getSettings', ['filter' => 'paneladmin']);
    $routes->put('settings', 'Panel\Api::updateSettings', ['filter' => ['paneladmin', 'csrf']]);
});

// 404 propio: JSON para la API y página para el panel (el framework fija el estado 404).
$routes->set404Override(static function (string $message = ''): string {
    $request  = service('request');
    $response = service('response');
    $path     = ltrim($request->getPath(), '/');
    $locale   = PanelLocale::apply($request);

    if (str_starts_with($path, 'api/')) {
        $response->setContentType('application/json');

        return json_encode(['error' => lang('Messages.api_not_found')], JSON_UNESCAPED_UNICODE);
    }

    $response->setContentType('text/html');

    return view('errors/html/error_404', ['locale' => $locale]);
});
