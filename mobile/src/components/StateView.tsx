import { ActivityIndicator, Pressable, StyleSheet, Text, View } from 'react-native';

import { colors, radii, spacing, typography } from '../theme';

interface StateViewProps {
  title: string;
  message?: string;
  actionLabel?: string;
  loading?: boolean;
  compact?: boolean;
  onAction?: () => void;
}

export function StateView({
  title,
  message,
  actionLabel,
  loading = false,
  compact = false,
  onAction,
}: StateViewProps) {
  return (
    <View style={[styles.container, compact && styles.compact]}>
      {loading ? <ActivityIndicator color={colors.primary} size={compact ? 'small' : 'large'} /> : null}
      <Text style={[styles.title, compact && styles.compactTitle]}>{title}</Text>
      {message ? <Text style={styles.message}>{message}</Text> : null}
      {actionLabel && onAction ? (
        <Pressable
          accessibilityRole="button"
          onPress={onAction}
          style={({ pressed }) => [styles.button, pressed && styles.buttonPressed]}
        >
          <Text style={styles.buttonText}>{actionLabel}</Text>
        </Pressable>
      ) : null}
    </View>
  );
}

const styles = StyleSheet.create({
  container: {
    minHeight: 280,
    alignItems: 'center',
    justifyContent: 'center',
    gap: spacing.md,
    padding: spacing.xl,
  },
  compact: {
    minHeight: 0,
    paddingVertical: spacing.lg,
  },
  title: {
    color: colors.text,
    fontSize: 20,
    fontWeight: '700',
    textAlign: 'center',
  },
  compactTitle: {
    fontSize: typography.button,
  },
  message: {
    maxWidth: 320,
    color: colors.textMuted,
    fontSize: typography.button,
    lineHeight: 21,
    textAlign: 'center',
  },
  button: {
    minHeight: 44,
    justifyContent: 'center',
    paddingHorizontal: spacing.lg,
    borderRadius: radii.pill,
    backgroundColor: colors.primary,
  },
  buttonPressed: {
    backgroundColor: colors.primaryPressed,
  },
  buttonText: {
    color: colors.background,
    fontSize: typography.button,
    fontWeight: '800',
  },
});
