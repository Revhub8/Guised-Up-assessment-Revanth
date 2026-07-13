import type { LoginResponse } from '../types/api';
import { apiRequest, setAccessToken } from './client';

const DEMO_CREDENTIALS = {
  email: 'maya@guisedup.test',
  password: 'password',
  device_name: 'expo-demo',
} as const;

export async function loginForDemo(signal?: AbortSignal): Promise<LoginResponse> {
  const response = await apiRequest<LoginResponse>('/login', {
    method: 'POST',
    authenticated: false,
    body: JSON.stringify(DEMO_CREDENTIALS),
    signal,
  });

  setAccessToken(response.token);

  return response;
}
