import { useCallback, useEffect, useMemo, useRef, useState } from 'react';
import {
  FlatList,
  Pressable,
  RefreshControl,
  StyleSheet,
  Text,
  View,
  type ListRenderItem,
} from 'react-native';
import { SafeAreaView } from 'react-native-safe-area-context';

import { loginForDemo } from '../api/auth';
import { errorMessage, isAbortError, setAccessToken } from '../api/client';
import { createInteraction } from '../api/interactions';
import { PostCard } from '../components/PostCard';
import { SearchBar } from '../components/SearchBar';
import { StateView } from '../components/StateView';
import { useFeed } from '../hooks/useFeed';
import { useSearch } from '../hooks/useSearch';
import { colors, radii, spacing, typography } from '../theme';
import type { ApiUser, DisplayPost } from '../types/api';
import { isFeedItem } from '../types/api';

type AuthStatus = 'loading' | 'ready' | 'error';

interface ReactionFailure {
  postId: number;
  message: string;
}

export function FeedScreen() {
  const [authStatus, setAuthStatus] = useState<AuthStatus>('loading');
  const [authError, setAuthError] = useState<string | null>(null);
  const [authAttempt, setAuthAttempt] = useState(0);
  const [user, setUser] = useState<ApiUser | null>(null);
  const [query, setQuery] = useState('');
  const [reactingIds, setReactingIds] = useState<Set<number>>(() => new Set());
  const [locallyReactedIds, setLocallyReactedIds] = useState<Set<number>>(() => new Set());
  const [reactionFailure, setReactionFailure] = useState<ReactionFailure | null>(null);
  const reactionGuard = useRef<Set<number>>(new Set());
  const successfulReactionGuard = useRef<Set<number>>(new Set());

  useEffect(() => {
    const controller = new AbortController();
    setAccessToken(null);

    void loginForDemo(controller.signal)
      .then((response) => {
        setUser(response.user);
        setAuthStatus('ready');
      })
      .catch((loginError: unknown) => {
        if (!isAbortError(loginError)) {
          setAuthError(errorMessage(loginError));
          setAuthStatus('error');
        }
      });

    return () => controller.abort();
  }, [authAttempt]);

  const isAuthenticated = authStatus === 'ready';
  const feed = useFeed(isAuthenticated);
  const search = useSearch(query, isAuthenticated);
  const isSearchActive = search.isActive;
  const displayedItems: DisplayPost[] = isSearchActive ? search.items : feed.items;

  const reactedIds = useMemo(() => {
    const ids = new Set(locallyReactedIds);

    for (const item of feed.items) {
      if (item.viewer_has_reacted) {
        ids.add(item.id);
      }
    }

    return ids;
  }, [feed.items, locallyReactedIds]);

  const handleReaction = useCallback(
    async (postId: number): Promise<void> => {
      if (
        reactionGuard.current.has(postId) ||
        successfulReactionGuard.current.has(postId) ||
        reactedIds.has(postId)
      ) {
        return;
      }

      reactionGuard.current.add(postId);
      setReactingIds((current) => new Set(current).add(postId));
      setReactionFailure(null);

      try {
        await createInteraction(postId, 'reaction');
        successfulReactionGuard.current.add(postId);
        setLocallyReactedIds((current) => new Set(current).add(postId));
        feed.markReacted(postId);
      } catch (interactionError) {
        setReactionFailure({
          postId,
          message: errorMessage(interactionError),
        });
      } finally {
        reactionGuard.current.delete(postId);
        setReactingIds((current) => {
          const next = new Set(current);
          next.delete(postId);

          return next;
        });
      }
    },
    [feed, reactedIds],
  );

  const renderItem: ListRenderItem<DisplayPost> = useCallback(
    ({ item }) => (
      <PostCard
        onReact={(postId) => {
          void handleReaction(postId);
        }}
        post={item}
        reacted={reactedIds.has(item.id) || (isFeedItem(item) && item.viewer_has_reacted)}
        reacting={reactingIds.has(item.id)}
      />
    ),
    [handleReaction, reactedIds, reactingIds],
  );

  if (authStatus !== 'ready') {
    return (
      <SafeAreaView edges={['top', 'right', 'bottom', 'left']} style={styles.safeArea}>
        <View style={styles.bootstrapBrand}>
          <View style={styles.brandMark}>
            <Text style={styles.brandMarkText}>GU</Text>
          </View>
          <Text style={styles.bootstrapTitle}>Real Connections</Text>
        </View>
        {authStatus === 'loading' ? (
          <StateView
            loading
            message="Signing in as Maya with the seeded development account."
            title="Opening your feed"
          />
        ) : (
          <StateView
            actionLabel="Try again"
            message={authError ?? 'The development login could not be completed.'}
            onAction={() => {
              setAuthStatus('loading');
              setAuthError(null);
              setAuthAttempt((attempt) => attempt + 1);
            }}
            title="Couldn’t sign in"
          />
        )}
      </SafeAreaView>
    );
  }

  const listHeader = (
    <View style={styles.header}>
      <View style={styles.headingRow}>
        <View style={styles.headingCopy}>
          <Text style={styles.eyebrow}>GUISED UP</Text>
          <Text style={styles.title}>Real Connections</Text>
          <Text style={styles.subtitle}>Stories shaped by closeness, meaning, and time.</Text>
        </View>
        <View style={styles.userPill}>
          <View style={styles.onlineDot} />
          <Text style={styles.userPillText}>@{user?.username ?? 'maya'}</Text>
        </View>
      </View>

      <SearchBar
        isSearching={search.isSearching}
        onChangeText={setQuery}
        onClear={() => setQuery('')}
        value={query}
      />

      {isSearchActive && !search.isSearching && !search.error ? (
        <View style={styles.searchContext}>
          <Text style={styles.searchContextText}>
            {search.items.length} semantic {search.items.length === 1 ? 'match' : 'matches'}
          </Text>
          {search.meta?.interpreted_date_filter ? (
            <Text style={styles.dateChip}>{search.meta.interpreted_date_filter}</Text>
          ) : null}
        </View>
      ) : null}

      {reactionFailure ? (
        <View style={styles.reactionError}>
          <View style={styles.reactionErrorCopy}>
            <Text style={styles.reactionErrorTitle}>Reaction wasn’t saved</Text>
            <Text numberOfLines={2} style={styles.reactionErrorMessage}>
              {reactionFailure.message}
            </Text>
          </View>
          <Pressable
            accessibilityRole="button"
            onPress={() => {
              void handleReaction(reactionFailure.postId);
            }}
            style={({ pressed }) => [styles.retryLink, pressed && styles.retryLinkPressed]}
          >
            <Text style={styles.retryLinkText}>Retry</Text>
          </Pressable>
        </View>
      ) : null}
    </View>
  );

  const emptyState = isSearchActive ? (
    search.isSearching ? (
      <StateView loading message="Looking for meaning, not keywords." title="Searching stories" />
    ) : search.error ? (
      <StateView
        actionLabel="Retry search"
        message={search.error}
        onAction={search.retry}
        title="Search hit a snag"
      />
    ) : search.hasSearched ? (
      <StateView
        actionLabel="Clear search"
        message="Try a broader idea, or use today, yesterday, or last week."
        onAction={() => setQuery('')}
        title="No stories matched"
      />
    ) : null
  ) : feed.isInitialLoading ? (
    <StateView loading message="Ranking recent stories for Maya." title="Building your feed" />
  ) : feed.error ? (
    <StateView
      actionLabel="Retry feed"
      message={feed.error}
      onAction={feed.retry}
      title="The feed couldn’t load"
    />
  ) : (
    <StateView
      actionLabel="Refresh"
      message="Create or seed a few posts, then pull down to try again."
      onAction={feed.refresh}
      title="Nothing here yet"
    />
  );

  const listFooter = !isSearchActive ? (
    feed.isLoadingMore ? (
      <StateView compact loading title="Loading more connections" />
    ) : feed.paginationError ? (
      <StateView
        actionLabel="Retry"
        compact
        message={feed.paginationError}
        onAction={feed.retryLoadMore}
        title="More stories couldn’t load"
      />
    ) : (
      <View style={styles.listEnd}>
        <Text style={styles.listEndText}>{feed.meta?.has_more ? '' : 'You’re all caught up.'}</Text>
      </View>
    )
  ) : (
    <View style={styles.listEnd} />
  );

  return (
    <SafeAreaView edges={['top', 'right', 'bottom', 'left']} style={styles.safeArea}>
      <FlatList
        contentContainerStyle={styles.listContent}
        data={displayedItems}
        ItemSeparatorComponent={ItemSeparator}
        keyboardDismissMode="on-drag"
        keyboardShouldPersistTaps="handled"
        keyExtractor={(item) => String(item.id)}
        ListEmptyComponent={emptyState}
        ListFooterComponent={listFooter}
        ListHeaderComponent={listHeader}
        onEndReached={() => {
          if (!isSearchActive) {
            feed.loadMore();
          }
        }}
        onEndReachedThreshold={0.35}
        refreshControl={
          <RefreshControl
            colors={[colors.primary]}
            enabled={!isSearchActive}
            onRefresh={feed.refresh}
            progressBackgroundColor={colors.surfaceRaised}
            refreshing={!isSearchActive && feed.isRefreshing}
            tintColor={colors.primary}
          />
        }
        renderItem={renderItem}
        showsVerticalScrollIndicator={false}
      />
    </SafeAreaView>
  );
}

function ItemSeparator() {
  return <View style={styles.separator} />;
}

const styles = StyleSheet.create({
  safeArea: {
    flex: 1,
    backgroundColor: colors.background,
  },
  bootstrapBrand: {
    flexDirection: 'row',
    alignItems: 'center',
    gap: spacing.md,
    paddingHorizontal: spacing.xl,
    paddingTop: spacing.xl,
  },
  brandMark: {
    width: 42,
    height: 42,
    alignItems: 'center',
    justifyContent: 'center',
    borderRadius: radii.md,
    backgroundColor: colors.primary,
  },
  brandMarkText: {
    color: colors.background,
    fontSize: typography.button,
    fontWeight: '900',
  },
  bootstrapTitle: {
    color: colors.text,
    fontSize: 20,
    fontWeight: '800',
  },
  listContent: {
    flexGrow: 1,
    paddingHorizontal: spacing.lg,
    paddingBottom: spacing.xl,
  },
  header: {
    gap: spacing.lg,
    paddingTop: spacing.lg,
    paddingBottom: spacing.xl,
  },
  headingRow: {
    flexDirection: 'row',
    alignItems: 'flex-start',
    justifyContent: 'space-between',
    gap: spacing.md,
  },
  headingCopy: {
    flex: 1,
    gap: spacing.xs,
  },
  eyebrow: {
    color: colors.primary,
    fontSize: 11,
    fontWeight: '900',
    letterSpacing: 2.2,
  },
  title: {
    color: colors.text,
    fontSize: typography.title,
    fontWeight: '800',
    letterSpacing: -0.7,
  },
  subtitle: {
    maxWidth: 310,
    color: colors.textMuted,
    fontSize: typography.button,
    lineHeight: 21,
  },
  userPill: {
    flexDirection: 'row',
    alignItems: 'center',
    gap: spacing.sm,
    paddingHorizontal: spacing.md,
    paddingVertical: spacing.sm,
    borderWidth: 1,
    borderColor: colors.border,
    borderRadius: radii.pill,
    backgroundColor: colors.surface,
  },
  onlineDot: {
    width: 7,
    height: 7,
    borderRadius: radii.pill,
    backgroundColor: colors.primary,
  },
  userPillText: {
    color: colors.textMuted,
    fontSize: typography.metadata,
    fontWeight: '700',
  },
  searchContext: {
    flexDirection: 'row',
    alignItems: 'center',
    justifyContent: 'space-between',
    paddingHorizontal: spacing.xs,
  },
  searchContextText: {
    color: colors.textMuted,
    fontSize: typography.metadata,
  },
  dateChip: {
    overflow: 'hidden',
    paddingHorizontal: spacing.sm,
    paddingVertical: spacing.xs,
    borderRadius: radii.pill,
    color: colors.primary,
    backgroundColor: colors.primaryMuted,
    fontSize: 11,
    fontWeight: '800',
  },
  reactionError: {
    flexDirection: 'row',
    alignItems: 'center',
    gap: spacing.md,
    padding: spacing.md,
    borderWidth: 1,
    borderColor: colors.danger,
    borderRadius: radii.md,
    backgroundColor: colors.dangerMuted,
  },
  reactionErrorCopy: {
    flex: 1,
    gap: 2,
  },
  reactionErrorTitle: {
    color: colors.text,
    fontSize: typography.button,
    fontWeight: '800',
  },
  reactionErrorMessage: {
    color: colors.textMuted,
    fontSize: 12,
  },
  retryLink: {
    paddingHorizontal: spacing.md,
    paddingVertical: spacing.sm,
    borderRadius: radii.pill,
    backgroundColor: colors.primary,
  },
  retryLinkPressed: {
    backgroundColor: colors.primaryPressed,
  },
  retryLinkText: {
    color: colors.background,
    fontSize: typography.metadata,
    fontWeight: '900',
  },
  separator: {
    height: spacing.md,
  },
  listEnd: {
    minHeight: spacing.xxl,
    alignItems: 'center',
    justifyContent: 'center',
    paddingTop: spacing.lg,
  },
  listEndText: {
    color: colors.textFaint,
    fontSize: typography.metadata,
  },
});
