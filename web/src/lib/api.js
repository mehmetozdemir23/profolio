/**
 * Client HTTP pour l'API Laravel, en session Sanctum.
 *
 * Le SPA passe par le proxy Vite : même origine, donc le cookie de session
 * et le cookie XSRF suivent naturellement. Il reste à renvoyer le token CSRF
 * dans l'en-tête sur chaque requête qui écrit.
 */

export class ApiError extends Error {
  constructor(status, body) {
    super(body?.message ?? "Une erreur est survenue.");
    this.name = "ApiError";
    this.status = status;
    /** @type {Record<string, string[]>} */
    this.errors = body?.errors ?? {};
  }

  first(field) {
    return this.errors[field]?.[0];
  }

  get isValidation() {
    return this.status === 422;
  }

  get isUnauthenticated() {
    return this.status === 401 || this.status === 419;
  }
}

function readCookie(name) {
  const match = document.cookie.match(new RegExp(`(^|; )${name}=([^;]*)`));

  return match ? decodeURIComponent(match[2]) : null;
}

let csrfRequest = null;

/** Récupère le cookie XSRF une seule fois, même en cas d'appels concurrents. */
async function ensureCsrfCookie() {
  if (readCookie("XSRF-TOKEN")) {
    return;
  }

  csrfRequest ??= fetch("/sanctum/csrf-cookie", {
    credentials: "same-origin",
  }).finally(() => {
    csrfRequest = null;
  });

  await csrfRequest;
}

async function request(method, path, { body, params } = {}) {
  const url = new URL(`/api${path}`, window.location.origin);

  for (const [key, value] of Object.entries(params ?? {})) {
    if (value !== undefined && value !== null && value !== "") {
      url.searchParams.set(key, value);
    }
  }

  const headers = { Accept: "application/json" };

  if (method !== "GET") {
    await ensureCsrfCookie();
    headers["X-XSRF-TOKEN"] = readCookie("XSRF-TOKEN") ?? "";
  }

  if (body !== undefined) {
    headers["Content-Type"] = "application/json";
  }

  const response = await fetch(url, {
    method,
    headers,
    credentials: "same-origin",
    body: body === undefined ? undefined : JSON.stringify(body),
  });

  if (response.status === 204) {
    return null;
  }

  const payload = await response.json().catch(() => null);

  if (!response.ok) {
    const error = new ApiError(response.status, payload);

    // La session a expiré côté serveur : l'application se recale sur l'écran
    // de connexion sans que chaque vue ait à traiter le cas.
    if (error.isUnauthenticated) {
      window.dispatchEvent(new CustomEvent("api:unauthenticated"));
    }

    throw error;
  }

  // Les Resources Laravel enveloppent la charge utile dans `data`.
  return payload?.data ?? payload;
}

export const api = {
  get: (path, params) => request("GET", path, { params }),
  post: (path, body) => request("POST", path, { body }),
  patch: (path, body) => request("PATCH", path, { body }),
  delete: (path) => request("DELETE", path),
};
