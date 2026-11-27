import { ApiResponse } from '../types/api';

const API_BASE_URL = (import.meta.env.VITE_API_BASE_URL as string | undefined) ?? '/api/v1';

export class ApiClientError extends Error {
  public readonly status: number;
  public readonly code: string;
  public readonly details?: Record<string, string[]>;

  constructor(
    status: number,
    code: string,
    message: string,
    details?: Record<string, string[]>
  ) {
    super(message);
    this.name = 'ApiClientError';
    this.status = status;
    this.code = code;
    this.details = details;
  }
}

// Security requirement: Access JWT and CSRF token live in application memory only.
// Never persist tokens in localStorage, sessionStorage, or IndexedDB.
let inMemoryAccessToken: string | null = null;
let inMemoryCsrfToken: string | null = null;
let refreshPromise: Promise<string | null> | null = null;

export function setInMemoryAuthTokens(accessToken: string | null, csrfToken: string | null): void {
  inMemoryAccessToken = accessToken;
  inMemoryCsrfToken = csrfToken;
}

export function getInMemoryAccessToken(): string | null {
  return inMemoryAccessToken;
}

export function clearInMemoryAuthTokens(): void {
  inMemoryAccessToken = null;
  inMemoryCsrfToken = null;
}

async function performTokenRefresh(): Promise<string | null> {
  if (refreshPromise) {
    return refreshPromise;
  }

  refreshPromise = (async () => {
    try {
      const headers: Record<string, string> = {
        Accept: 'application/json',
        'Content-Type': 'application/json',
        'X-Requested-With': 'XMLHttpRequest',
      };

      if (inMemoryCsrfToken) {
        headers['X-CSRF-Token'] = inMemoryCsrfToken;
      }

      const response = await fetch(`${API_BASE_URL}/auth/refresh`, {
        method: 'POST',
        credentials: 'include',
        headers,
      });

      if (!response.ok) {
        clearInMemoryAuthTokens();
        return null;
      }

      const json = (await response.json()) as ApiResponse<{
        access_token: string;
        csrf_token: string;
      }>;

      if (!json.success || !json.data?.access_token) {
        clearInMemoryAuthTokens();
        return null;
      }

      setInMemoryAuthTokens(json.data.access_token, json.data.csrf_token ?? null);
      return json.data.access_token;
    } catch {
      clearInMemoryAuthTokens();
      return null;
    } finally {
      refreshPromise = null;
    }
  })();

  return refreshPromise;
}

interface RequestOptions {
  method?: 'GET' | 'POST' | 'PUT' | 'PATCH' | 'DELETE';
  body?: unknown;
  skipAuth?: boolean;
  retryOnUnauthorized?: boolean;
}

export async function apiRequest<T>(path: string, options: RequestOptions = {}): Promise<ApiResponse<T>> {
  const {
    method = 'GET',
    body,
    skipAuth = false,
    retryOnUnauthorized = true,
  } = options;

  const headers: Record<string, string> = {
    Accept: 'application/json',
    'X-Requested-With': 'XMLHttpRequest',
  };

  const isFormData = typeof FormData !== 'undefined' && body instanceof FormData;

  if (body !== undefined && !isFormData) {
    headers['Content-Type'] = 'application/json';
  }

  if (!skipAuth && inMemoryAccessToken) {
    headers['Authorization'] = `Bearer ${inMemoryAccessToken}`;
  }

  if (method !== 'GET' && inMemoryCsrfToken) {
    headers['X-CSRF-Token'] = inMemoryCsrfToken;
  }

  const response = await fetch(`${API_BASE_URL}${path}`, {
    method,
    credentials: 'include',
    headers,
    body: body === undefined ? undefined : isFormData ? body : JSON.stringify(body),
  });

  if (response.status === 401 && !skipAuth && retryOnUnauthorized && path !== '/auth/refresh') {
    const newAccessToken = await performTokenRefresh();
    if (newAccessToken) {
      return apiRequest<T>(path, {
        ...options,
        retryOnUnauthorized: false,
      });
    }
  }

  let parsed: ApiResponse<T> | null = null;
  try {
    parsed = (await response.json()) as ApiResponse<T>;
  } catch {
    throw new ApiClientError(
      response.status,
      'INVALID_JSON_RESPONSE',
      'Unexpected server response format.'
    );
  }

  if (!response.ok || !parsed.success) {
    throw new ApiClientError(
      response.status,
      parsed.error?.code ?? 'API_ERROR',
      parsed.error?.message ?? 'Request failed.',
      parsed.error?.details
    );
  }

  return parsed;
}

export async function fetchAuthorizedBlob(
  path: string,
  retryOnUnauthorized = true
): Promise<Blob> {
  const headers: Record<string, string> = {
    'X-Requested-With': 'XMLHttpRequest',
  };

  if (inMemoryAccessToken) {
    headers['Authorization'] = `Bearer ${inMemoryAccessToken}`;
  }

  const response = await fetch(`${API_BASE_URL}${path}`, {
    method: 'GET',
    credentials: 'include',
    headers,
  });

  if (response.status === 401 && retryOnUnauthorized) {
    const newAccessToken = await performTokenRefresh();
    if (newAccessToken) {
      return fetchAuthorizedBlob(path, false);
    }
  }

  if (!response.ok) {
    throw new ApiClientError(response.status, 'BLOB_FETCH_ERROR', 'Unable to retrieve protected file.');
  }

  return response.blob();
}
