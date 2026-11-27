import { AuthTokenResponse, UserAccount } from '../types/api';
import {
  apiRequest,
  clearInMemoryAuthTokens,
  setInMemoryAuthTokens,
} from './apiClient';

export interface LoginCredentials {
  email: string;
  password: string;
}

export async function login(credentials: LoginCredentials): Promise<AuthTokenResponse> {
  const response = await apiRequest<AuthTokenResponse>('/auth/login', {
    method: 'POST',
    body: credentials,
    skipAuth: true,
    retryOnUnauthorized: false,
  });

  setInMemoryAuthTokens(response.data.access_token, response.data.csrf_token);
  return response.data;
}

export async function refreshSession(): Promise<AuthTokenResponse | null> {
  try {
    const response = await apiRequest<AuthTokenResponse>('/auth/refresh', {
      method: 'POST',
      skipAuth: true,
      retryOnUnauthorized: false,
    });
    setInMemoryAuthTokens(response.data.access_token, response.data.csrf_token);
    return response.data;
  } catch {
    clearInMemoryAuthTokens();
    return null;
  }
}

export async function fetchCurrentUser(): Promise<UserAccount> {
  const response = await apiRequest<UserAccount>('/auth/me', {
    method: 'GET',
  });
  return response.data;
}

export async function logout(): Promise<void> {
  try {
    await apiRequest<{ message: string }>('/auth/logout', {
      method: 'POST',
      retryOnUnauthorized: false,
    });
  } finally {
    clearInMemoryAuthTokens();
  }
}
