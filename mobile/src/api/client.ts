import type { ApiErrorResponse } from '../types/api';

let accessToken: string | null = null;

export class ApiError extends Error {
  constructor(
    message: string,
    public readonly status: number | null,
    public readonly response: ApiErrorResponse | null,
  ) {
    super(message);
    this.name = 'ApiError';
  }
}

type ApiRequestOptions = Omit<RequestInit, 'headers'> & {
  authenticated?: boolean;
  headers?: Record<string, string>;
};

function apiBaseUrl(): string {
  const configuredUrl = process.env.EXPO_PUBLIC_API_URL?.trim();

  if (!configuredUrl) {
    throw new ApiError(
      'EXPO_PUBLIC_API_URL is not configured. Copy mobile/.env.example to mobile/.env and use a host reachable from this device.',
      null,
      null,
    );
  }

  return configuredUrl.replace(/\/+$/, '');
}

export function setAccessToken(token: string | null): void {
  accessToken = token;
}

export async function apiRequest<T>(
  path: string,
  options: ApiRequestOptions = {},
): Promise<T> {
  const { authenticated = true, headers: suppliedHeaders = {}, ...requestOptions } = options;
  const headers: Record<string, string> = {
    Accept: 'application/json',
    ...suppliedHeaders,
  };

  if (requestOptions.body !== undefined && headers['Content-Type'] === undefined) {
    headers['Content-Type'] = 'application/json';
  }

  if (authenticated) {
    if (!accessToken) {
      throw new ApiError('The development session is not authenticated.', 401, null);
    }

    headers.Authorization = `Bearer ${accessToken}`;
  }

  let response: Response;

  try {
    response = await fetch(`${apiBaseUrl()}${path}`, {
      ...requestOptions,
      headers,
    });
  } catch (error) {
    if (isAbortError(error)) {
      throw error;
    }

    throw new ApiError(
      'Could not reach the API. Check the configured host, running services, and network access.',
      null,
      null,
    );
  }

  const responseText = await response.text();
  let payload: unknown = null;

  if (responseText) {
    try {
      payload = JSON.parse(responseText);
    } catch {
      payload = null;
    }
  }

  if (!response.ok) {
    const errorResponse = isApiErrorResponse(payload) ? payload : null;

    throw new ApiError(
      errorResponse?.message ?? `API request failed with status ${response.status}.`,
      response.status,
      errorResponse,
    );
  }

  return payload as T;
}

export function errorMessage(error: unknown): string {
  if (error instanceof ApiError) {
    return error.message;
  }

  return 'Something unexpected happened. Please try again.';
}

export function isAbortError(error: unknown): boolean {
  return error instanceof Error && error.name === 'AbortError';
}

function isApiErrorResponse(payload: unknown): payload is ApiErrorResponse {
  return (
    typeof payload === 'object' &&
    payload !== null &&
    'message' in payload &&
    typeof payload.message === 'string'
  );
}
