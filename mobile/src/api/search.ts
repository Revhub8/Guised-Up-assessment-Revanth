import type { SearchResponse } from '../types/api';
import { apiRequest } from './client';

export function searchPosts(query: string, signal?: AbortSignal): Promise<SearchResponse> {
  return apiRequest<SearchResponse>(`/search?q=${encodeURIComponent(query)}`, { signal });
}
