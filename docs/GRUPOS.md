# Grupos de dispositivos — contrato (RustPanel)

Función tipo RustDesk Pro: agrupar peers de la libreta y compartirlos con otros usuarios
(lectura / lectura-escritura / control total). El cliente RustDesk solo **consulta** los grupos
(la gestión se hace en este panel).

## Modelo

- `device_groups(id, owner_id, name, note, created_at, updated_at)` — nombre único por dueño.
- `device_group_peers(group_id, peer_id)` — `peer_id` referencia `peers.id` de la libreta del dueño.
- `device_group_shares(group_id, user_id, rule)` — `rule`: 1 lectura, 2 lectura/escritura, 3 control total.

## API del cliente RustDesk (bearer)

- `GET /api/device-group/accessible?current=1&pageSize=100`
  → `{"total":N,"data":[{"name":"Soporte","note":"...","owner":"admin"}]}`
  Incluye grupos propios + compartidos contigo (admin: todos).
- `GET /api/users?current=1&pageSize=100&accessible=&status=1`
  → `{"total":N,"data":[{"name":"bob","display_name":"Bob","email":"","note":"","status":1,"is_admin":false}]}`
  Usuarios visibles: tú, dueños de grupos compartidos contigo y destinatarios de tus grupos
  (admin: todos los activos). Nunca datos sensibles.
- `GET /api/peers?current=1&pageSize=100&accessible=&status=1`
  → `{"total":N,"data":[{"id":"123","info":{"username":"pc-user","os":"Windows","device_name":"PC-01"},
      "status":1,"user":"admin","user_name":"pc-user","device_group_name":"Soporte","note":""}]}`
  Peers de los grupos accesibles, deduplicados por `id`.

## API del panel (sesión + CSRF; envelope `{ok:true,data}` / `{ok:false,error}`)

| Método | Ruta | Cuerpo | Respuesta |
|---|---|---|---|
| GET | `/panel/api/groups` | — | `{items:[Group], total}` |
| POST | `/panel/api/groups` | `{name,note}` | `Group` |
| GET | `/panel/api/groups/{id}` | — | `{group, peers:[PeerRef], available_peers:[PeerRef], shares:[Share], available_users:[UserRef]}` |
| PUT | `/panel/api/groups/{id}` | `{name,note}` | `Group` |
| DELETE | `/panel/api/groups/{id}` | — | `{deleted:true}` |
| PUT | `/panel/api/groups/{id}/peers` | `{peer_ids:[int]}` | `{peers_count:n}` |
| POST | `/panel/api/groups/{id}/shares` | `{user_id,rule}` | `Share` |
| DELETE | `/panel/api/groups/{id}/shares/{userId}` | — | `{deleted:true}` |
| GET | `/panel/api/share-users` | — | `{items:[UserRef]}` |

Tipos:

```jsonc
Group   = {id, name, note, peers_count, shares_count, owner:{id,username},
           is_owner, can_manage, created_at}
PeerRef = {id, peer_id, alias, hostname, platform, username, tags:[]}
Share   = {user_id, username, display_name, rule}
UserRef = {id, username, display_name}
```

Reglas:

- Solo el dueño (o admin) puede editar/eliminar/asignar/compartir; el resto recibe `403`.
- Nombre duplicado del mismo dueño → `409 {"ok":false,"error":"Ya existe un grupo con ese nombre"}`.
- `peer_ids` solo puede incluir peers de la libreta del dueño del grupo.
- No se puede compartir con el propio dueño; `rule` ∈ {1,2,3}.
- El panel lista solo tus grupos (admin: todos). Los grupos compartidos se ven en el cliente.

## UI del panel

- Nueva entrada **Grupos** en el sidebar (clave `groups`, icono `i-groups`), entre Libreta y Auditoría.
- Página `panel/groups.php` con `id="groups-root"`:
  - Cabecera “Grupos” + subtítulo + botón **Nuevo grupo**.
  - Tabla: Grupo (nombre + nota), Equipos (`peers_count`), Compartido con (`shares_count`),
    Propietario (solo admin), Acciones (gestionar, editar, eliminar).
  - Modal crear/editar (nombre obligatorio, nota opcional).
  - Drawer/modal **Gestionar grupo** con dos pestañas:
    - **Equipos**: buscador + lista con checkboxes de `peers` + `available_peers`; guardar `peer_ids`.
    - **Compartir**: lista de `shares` con selector de permiso (1/2/3) y botón quitar;
      alta con `select` de `available_users` + permiso + botón compartir.
  - Confirmación al eliminar; toasts; estados vacío/carga/error.
- Sin scripts inline (CSP), textos en español, usar `api.js` y `ui.js` existentes.
- Registrar `groups` en `PAGE_MODULES` de `public/assets/js/app.js` y añadir el símbolo `i-groups` al sprite.
