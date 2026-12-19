// api.js — cliente HTTP del panel (fetch + CSRF + manejo de errores)

const DEFAULT_CSRF_COOKIE = 'csrf_cookie_name';
const DEFAULT_CSRF_HEADER = 'X-CSRF-TOKEN';

export class ApiError extends Error {
  constructor(message, status = 0, payload = null) {
    super(message);
    this.name = 'ApiError';
    this.status = status;
    this.payload = payload;
  }
}

export function getBase() {
  const raw = document.documentElement.dataset.base || '/';
  return raw.endsWith('/') ? raw : `${raw}/`;
}

export function url(path) {
  const base = new URL(getBase(), window.location.href);
  return new URL(String(path || '').replace(/^\/+/, ''), base).href;
}

function readCookie(name) {
  const prefix = `${name}=`;
  const parts = document.cookie ? document.cookie.split('; ') : [];
  for (const part of parts) {
    if (part.startsWith(prefix)) {
      const value = part.slice(prefix.length);
      try {
        return decodeURIComponent(value);
      } catch (e) {
        return value;
      }
    }
  }
  return '';
}

export function csrfToken() {
  const cookie = readCookie(DEFAULT_CSRF_COOKIE);
  if (cookie) {
    return cookie;
  }
  const meta = document.querySelector('meta[name="csrf-token"]');
  return meta ? meta.getAttribute('content') || '' : '';
}

export function csrfHeaderName() {
  const meta = document.querySelector('meta[name="csrf-header"]');
  return (meta && meta.getAttribute('content')) || DEFAULT_CSRF_HEADER;
}

function buildQuery(query) {
  if (!query || typeof query !== 'object') {
    return '';
  }
  const params = new URLSearchParams();
  for (const [key, value] of Object.entries(query)) {
    if (value === undefined || value === null) {
      continue;
    }
    if (typeof value === 'string' && value === '') {
      continue;
    }
    params.append(key, String(value));
  }
  const serialized = params.toString();
  return serialized ? `?${serialized}` : '';
}

function extractErrorMessage(payload, fallback) {
  if (!payload) {
    return fallback;
  }
  if (typeof payload === 'string') {
    return payload;
  }
  if (typeof payload.error === 'string' && payload.error) {
    return payload.error;
  }
  if (typeof payload.message === 'string' && payload.message) {
    return payload.message;
  }
  if (payload.errors && typeof payload.errors === 'object') {
    const first = Object.values(payload.errors)[0];
    if (Array.isArray(first) && first.length) {
      return String(first[0]);
    }
    if (typeof first === 'string') {
      return first;
    }
  }
  return fallback;
}

async function request(method, path, { body, query, signal, headers: extraHeaders } = {}) {
  const target = `${url(path)}${buildQuery(query)}`;
  const headers = {
    Accept: 'application/json',
    'X-Requested-With': 'XMLHttpRequest',
    ...(extraHeaders || {}),
  };

  const upper = method.toUpperCase();
  let payload;
  if (body !== undefined) {
    headers['Content-Type'] = 'application/json';
    payload = JSON.stringify(body);
  }
  if (upper !== 'GET' && upper !== 'HEAD') {
    const token = csrfToken();
    if (token) {
      headers[csrfHeaderName()] = token;
    }
  }

  let response;
  try {
    response = await fetch(target, {
      method: upper,
      headers,
      body: payload,
      credentials: 'same-origin',
      signal,
    });
  } catch (error) {
    if (error && error.name === 'AbortError') {
      throw error;
    }
    throw new ApiError('No se pudo conectar con el servidor. Comprueba tu conexión.', 0, null);
  }

  if (response.status === 401) {
    const loginUrl = url('login');
    if (!window.location.pathname.endsWith('/login')) {
      window.location.href = loginUrl;
    }
    throw new ApiError('Tu sesión ha expirado. Inicia sesión de nuevo.', 401, null);
  }

  const text = await response.text();
  let data = null;
  if (text) {
    try {
      data = JSON.parse(text);
    } catch (e) {
      data = null;
    }
  }

  if (!response.ok) {
    const fallback = response.status === 403
      ? 'No tienes permiso para realizar esta acción.'
      : `Error del servidor (${response.status}).`;
    throw new ApiError(extractErrorMessage(data, fallback), response.status, data);
  }

  // Contrato: envelope {ok:true,data} / {ok:false,error}.
  if (data && typeof data === 'object' && !Array.isArray(data) && Object.prototype.hasOwnProperty.call(data, 'ok')) {
    if (data.ok === true) {
      return data.data;
    }
    throw new ApiError(extractErrorMessage(data, 'La operación no se pudo completar.'), response.status, data);
  }

  // Tolerancia: respuestas directas sin envelope.
  return data;
}

export const api = {
  request,
  get(path, options = {}) {
    return request('GET', path, options);
  },
  post(path, body, options = {}) {
    return request('POST', path, { ...options, body: body === undefined ? {} : body });
  },
  put(path, body, options = {}) {
    return request('PUT', path, { ...options, body });
  },
  del(path, options = {}) {
    return request('DELETE', path, options);
  },
};

// Normaliza listados paginados del backend a una forma estable.
export function normalizeList(payload, fallbackPage = 1, fallbackPerPage = 25) {
  if (Array.isArray(payload)) {
    return {
      items: payload,
      total: payload.length,
      page: fallbackPage,
      perPage: payload.length || fallbackPerPage,
      pages: 1,
    };
  }
  const obj = payload && typeof payload === 'object' ? payload : {};
  let items = [];
  if (Array.isArray(obj.data)) {
    items = obj.data;
  } else if (Array.isArray(obj.items)) {
    items = obj.items;
  } else if (Array.isArray(obj.rows)) {
    items = obj.rows;
  } else if (Array.isArray(obj.results)) {
    items = obj.results;
  }

  const totalRaw = Number(obj.total);
  const total = Number.isFinite(totalRaw) ? totalRaw : items.length;
  const perPageRaw = Number(obj.per_page ?? obj.perPage ?? fallbackPerPage);
  const perPage = Number.isFinite(perPageRaw) && perPageRaw > 0 ? perPageRaw : fallbackPerPage;
  const pageRaw = Number(obj.page ?? obj.current_page ?? fallbackPage);
  const page = Number.isFinite(pageRaw) && pageRaw > 0 ? pageRaw : fallbackPage;
  let pages = Number(obj.pages ?? obj.total_pages ?? obj.last_page ?? 0);
  if (!Number.isFinite(pages) || pages <= 0) {
    pages = Math.max(1, Math.ceil(total / perPage));
  }

  return { items, total, page, perPage, pages };
}
