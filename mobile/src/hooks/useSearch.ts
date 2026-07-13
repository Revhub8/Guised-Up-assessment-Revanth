import { useEffect, useRef, useState } from 'react';

import { errorMessage, isAbortError } from '../api/client';
import { searchPosts } from '../api/search';
import type { SearchItem, SearchMeta } from '../types/api';

const SEARCH_DEBOUNCE_MS = 400;

export interface SearchState {
  items: SearchItem[];
  meta: SearchMeta | null;
  isActive: boolean;
  isSearching: boolean;
  hasSearched: boolean;
  error: string | null;
  retry: () => void;
}

export function useSearch(query: string, enabled: boolean): SearchState {
  const [items, setItems] = useState<SearchItem[]>([]);
  const [meta, setMeta] = useState<SearchMeta | null>(null);
  const [isSearching, setIsSearching] = useState(false);
  const [hasSearched, setHasSearched] = useState(false);
  const [error, setError] = useState<string | null>(null);
  const [retryNonce, setRetryNonce] = useState(0);
  const requestSequence = useRef(0);
  const normalizedQuery = query.trim();
  const isActive = normalizedQuery.length >= 2;

  useEffect(() => {
    requestSequence.current += 1;
    const sequence = requestSequence.current;
    let controller: AbortController | null = null;
    const resetTimer = setTimeout(() => {
      setItems([]);
      setMeta(null);
      setError(null);
      setIsSearching(enabled && normalizedQuery.length >= 2);
      setHasSearched(false);
    }, 0);

    if (!enabled || normalizedQuery.length < 2) {
      return () => clearTimeout(resetTimer);
    }

    const timer = setTimeout(() => {
      controller = new AbortController();

      void searchPosts(normalizedQuery, controller.signal)
        .then((response) => {
          if (requestSequence.current === sequence) {
            setItems(response.data);
            setMeta(response.meta);
            setHasSearched(true);
          }
        })
        .catch((requestError: unknown) => {
          if (!isAbortError(requestError) && requestSequence.current === sequence) {
            setItems([]);
            setMeta(null);
            setError(errorMessage(requestError));
            setHasSearched(true);
          }
        })
        .finally(() => {
          if (requestSequence.current === sequence) {
            setIsSearching(false);
          }
        });
    }, SEARCH_DEBOUNCE_MS);

    return () => {
      clearTimeout(resetTimer);
      clearTimeout(timer);
      controller?.abort();
    };
  }, [enabled, normalizedQuery, retryNonce]);

  return {
    items,
    meta,
    isActive,
    isSearching,
    hasSearched,
    error,
    retry: () => {
      setRetryNonce((value) => value + 1);
    },
  };
}
