import { useCallback, useEffect, useRef, useState } from 'react';

import { errorMessage, isAbortError } from '../api/client';
import { fetchFeed } from '../api/feed';
import type { FeedItem, FeedPaginationMeta } from '../types/api';

type FirstPageMode = 'initial' | 'refresh';

export interface FeedState {
  items: FeedItem[];
  meta: FeedPaginationMeta | null;
  isInitialLoading: boolean;
  isRefreshing: boolean;
  isLoadingMore: boolean;
  error: string | null;
  paginationError: string | null;
  refresh: () => void;
  retry: () => void;
  loadMore: () => void;
  retryLoadMore: () => void;
  markReacted: (postId: number) => void;
}

export function useFeed(enabled: boolean): FeedState {
  const [items, setItems] = useState<FeedItem[]>([]);
  const [meta, setMeta] = useState<FeedPaginationMeta | null>(null);
  const [isInitialLoading, setIsInitialLoading] = useState(false);
  const [isRefreshing, setIsRefreshing] = useState(false);
  const [isLoadingMore, setIsLoadingMore] = useState(false);
  const [error, setError] = useState<string | null>(null);
  const [paginationError, setPaginationError] = useState<string | null>(null);
  const firstPageController = useRef<AbortController | null>(null);
  const paginationController = useRef<AbortController | null>(null);
  const generation = useRef(0);
  const loadingMoreGuard = useRef(false);

  const loadFirstPage = useCallback(
    async (mode: FirstPageMode): Promise<void> => {
      if (!enabled) {
        return;
      }

      generation.current += 1;
      const requestGeneration = generation.current;
      firstPageController.current?.abort();
      paginationController.current?.abort();
      loadingMoreGuard.current = false;
      const controller = new AbortController();
      firstPageController.current = controller;
      setError(null);
      setPaginationError(null);

      if (mode === 'initial') {
        setIsInitialLoading(true);
      } else {
        setIsRefreshing(true);
      }

      try {
        const response = await fetchFeed(1, controller.signal);

        if (generation.current === requestGeneration) {
          setItems(response.data);
          setMeta(response.meta);
        }
      } catch (requestError) {
        if (!isAbortError(requestError) && generation.current === requestGeneration) {
          setError(errorMessage(requestError));
        }
      } finally {
        if (generation.current === requestGeneration) {
          setIsInitialLoading(false);
          setIsRefreshing(false);
        }
      }
    },
    [enabled],
  );

  useEffect(() => {
    const initialLoadTimer = setTimeout(() => {
      if (enabled) {
        void loadFirstPage('initial');
      }
    }, 0);

    return () => {
      clearTimeout(initialLoadTimer);
      firstPageController.current?.abort();
      paginationController.current?.abort();
    };
  }, [enabled, loadFirstPage]);

  const loadMore = useCallback(async (): Promise<void> => {
    if (
      !enabled ||
      !meta?.has_more ||
      isInitialLoading ||
      isRefreshing ||
      loadingMoreGuard.current
    ) {
      return;
    }

    loadingMoreGuard.current = true;
    const requestGeneration = generation.current;
    const nextPage = meta.current_page + 1;
    const controller = new AbortController();
    paginationController.current = controller;
    setIsLoadingMore(true);
    setPaginationError(null);

    try {
      const response = await fetchFeed(nextPage, controller.signal);

      if (generation.current === requestGeneration) {
        setItems((currentItems) => {
          const knownIds = new Set(currentItems.map((item) => item.id));
          const newItems = response.data.filter((item) => !knownIds.has(item.id));

          return [...currentItems, ...newItems];
        });
        setMeta(response.meta);
      }
    } catch (requestError) {
      if (!isAbortError(requestError) && generation.current === requestGeneration) {
        setPaginationError(errorMessage(requestError));
      }
    } finally {
      if (generation.current === requestGeneration) {
        loadingMoreGuard.current = false;
        setIsLoadingMore(false);
      }
    }
  }, [enabled, isInitialLoading, isRefreshing, meta]);

  const markReacted = useCallback((postId: number): void => {
    setItems((currentItems) =>
      currentItems.map((item) =>
        item.id === postId ? { ...item, viewer_has_reacted: true } : item,
      ),
    );
  }, []);

  return {
    items,
    meta,
    isInitialLoading,
    isRefreshing,
    isLoadingMore,
    error,
    paginationError,
    refresh: () => {
      void loadFirstPage('refresh');
    },
    retry: () => {
      void loadFirstPage('initial');
    },
    loadMore: () => {
      void loadMore();
    },
    retryLoadMore: () => {
      void loadMore();
    },
    markReacted,
  };
}
