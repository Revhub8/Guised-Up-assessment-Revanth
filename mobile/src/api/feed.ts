import type { FeedResponse } from '../types/api';
import { apiRequest } from './client';

export function fetchFeed(page: number, signal?: AbortSignal): Promise<FeedResponse> {
  return apiRequest<FeedResponse>(`/feed?page=${page}`, { signal });
}
