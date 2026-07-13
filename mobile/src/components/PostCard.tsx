import { useMemo, useState } from 'react';
import {
  ActivityIndicator,
  Image,
  Pressable,
  StyleSheet,
  Text,
  View,
} from 'react-native';

import { colors, radii, spacing, typography } from '../theme';
import type { DisplayPost } from '../types/api';

interface PostCardProps {
  post: DisplayPost;
  reacted: boolean;
  reacting: boolean;
  onReact: (postId: number) => void;
}

export function PostCard({ post, reacted, reacting, onReact }: PostCardProps) {
  const [failedImageUrl, setFailedImageUrl] = useState<string | null>(null);
  const initials = useMemo(() => initialsFor(post.author.name), [post.author.name]);
  const relativeTime = relativeTimeFrom(post.created_at);
  const isSearchResult = 'similarity' in post;

  return (
    <View style={styles.card}>
      <View style={styles.authorRow}>
        <View style={styles.avatar} accessible accessibilityLabel={`${post.author.name} avatar placeholder`}>
          <Text style={styles.avatarText}>{initials}</Text>
        </View>
        <View style={styles.authorCopy}>
          <Text numberOfLines={1} style={styles.name}>
            {post.author.name}
          </Text>
          <Text numberOfLines={1} style={styles.metadata}>
            @{post.author.username} · {relativeTime}
          </Text>
        </View>
        {isSearchResult ? (
          <View style={styles.matchBadge}>
            <Text style={styles.matchText}>{Math.round(post.similarity * 100)}% match</Text>
          </View>
        ) : null}
      </View>

      <Text style={styles.body}>{post.text}</Text>

      {post.image_url && post.image_url !== failedImageUrl ? (
        <Image
          accessibilityLabel={`Image shared by ${post.author.name}`}
          onError={() => setFailedImageUrl(post.image_url)}
          resizeMode="cover"
          source={{ uri: post.image_url }}
          style={styles.image}
        />
      ) : null}

      <View style={styles.footer}>
        <View>
          <Text style={styles.signalLabel}>{isSearchResult ? 'Semantic result' : 'Real connection'}</Text>
          <Text style={styles.signalValue}>
            {isSearchResult
              ? `Authenticity ${Math.round(post.authenticity_score * 100)}%`
              : `Feed score ${Math.round(post.ranking.final_score * 100)}%`}
          </Text>
        </View>
        <Pressable
          accessibilityLabel={reacted ? 'Reacted to post' : 'React to post'}
          accessibilityRole="button"
          accessibilityState={{ disabled: reacted || reacting }}
          disabled={reacted || reacting}
          onPress={() => onReact(post.id)}
          style={({ pressed }) => [
            styles.reactionButton,
            reacted && styles.reactionButtonActive,
            pressed && !reacted && styles.reactionButtonPressed,
          ]}
        >
          {reacting ? (
            <ActivityIndicator color={colors.background} size="small" />
          ) : (
            <Text style={[styles.reactionText, reacted && styles.reactionTextActive]}>
              {reacted ? '♥ Reacted' : '♡ React'}
            </Text>
          )}
        </Pressable>
      </View>
    </View>
  );
}

function initialsFor(name: string): string {
  return name
    .trim()
    .split(/\s+/)
    .slice(0, 2)
    .map((part) => part.charAt(0).toUpperCase())
    .join('');
}

function relativeTimeFrom(value: string): string {
  const timestamp = new Date(value).getTime();

  if (!Number.isFinite(timestamp)) {
    return 'recently';
  }

  const elapsedSeconds = Math.max(0, Math.floor((Date.now() - timestamp) / 1000));

  if (elapsedSeconds < 60) {
    return 'just now';
  }

  const elapsedMinutes = Math.floor(elapsedSeconds / 60);

  if (elapsedMinutes < 60) {
    return `${elapsedMinutes}m ago`;
  }

  const elapsedHours = Math.floor(elapsedMinutes / 60);

  if (elapsedHours < 24) {
    return `${elapsedHours}h ago`;
  }

  const elapsedDays = Math.floor(elapsedHours / 24);

  if (elapsedDays < 7) {
    return `${elapsedDays}d ago`;
  }

  return new Date(timestamp).toLocaleDateString(undefined, {
    day: 'numeric',
    month: 'short',
  });
}

const styles = StyleSheet.create({
  card: {
    gap: spacing.lg,
    padding: spacing.lg,
    borderWidth: 1,
    borderColor: colors.border,
    borderRadius: radii.lg,
    backgroundColor: colors.surface,
  },
  authorRow: {
    flexDirection: 'row',
    alignItems: 'center',
    gap: spacing.md,
  },
  avatar: {
    width: 46,
    height: 46,
    alignItems: 'center',
    justifyContent: 'center',
    borderRadius: radii.pill,
    backgroundColor: colors.primaryMuted,
  },
  avatarText: {
    color: colors.primary,
    fontSize: typography.button,
    fontWeight: '800',
    letterSpacing: 0.6,
  },
  authorCopy: {
    flex: 1,
    gap: 2,
  },
  name: {
    color: colors.text,
    fontSize: typography.body,
    fontWeight: '700',
  },
  metadata: {
    color: colors.textMuted,
    fontSize: typography.metadata,
  },
  matchBadge: {
    paddingHorizontal: spacing.sm,
    paddingVertical: spacing.xs,
    borderRadius: radii.pill,
    backgroundColor: colors.primaryMuted,
  },
  matchText: {
    color: colors.primary,
    fontSize: 11,
    fontWeight: '800',
  },
  body: {
    color: colors.text,
    fontSize: typography.body,
    lineHeight: 25,
  },
  image: {
    width: '100%',
    aspectRatio: 16 / 10,
    borderRadius: radii.md,
    backgroundColor: colors.surfaceRaised,
  },
  footer: {
    flexDirection: 'row',
    alignItems: 'center',
    justifyContent: 'space-between',
    gap: spacing.md,
  },
  signalLabel: {
    color: colors.textFaint,
    fontSize: 11,
    fontWeight: '700',
    letterSpacing: 0.7,
    textTransform: 'uppercase',
  },
  signalValue: {
    marginTop: 2,
    color: colors.textMuted,
    fontSize: typography.metadata,
  },
  reactionButton: {
    minWidth: 104,
    minHeight: 44,
    alignItems: 'center',
    justifyContent: 'center',
    paddingHorizontal: spacing.md,
    borderRadius: radii.pill,
    backgroundColor: colors.primary,
  },
  reactionButtonPressed: {
    backgroundColor: colors.primaryPressed,
  },
  reactionButtonActive: {
    borderWidth: 1,
    borderColor: colors.primary,
    backgroundColor: colors.primaryMuted,
  },
  reactionText: {
    color: colors.background,
    fontSize: typography.button,
    fontWeight: '800',
  },
  reactionTextActive: {
    color: colors.primary,
  },
});
