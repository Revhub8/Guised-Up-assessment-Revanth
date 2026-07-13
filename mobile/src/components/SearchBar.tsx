import { ActivityIndicator, Pressable, StyleSheet, Text, TextInput, View } from 'react-native';

import { colors, radii, spacing, typography } from '../theme';

interface SearchBarProps {
  value: string;
  isSearching: boolean;
  onChangeText: (value: string) => void;
  onClear: () => void;
}

export function SearchBar({
  value,
  isSearching,
  onChangeText,
  onClear,
}: SearchBarProps) {
  return (
    <View>
      <View style={styles.container}>
        <Text style={styles.icon} accessibilityElementsHidden>
          ⌕
        </Text>
        <TextInput
          accessibilityLabel="Search posts"
          autoCapitalize="none"
          autoCorrect={false}
          maxLength={200}
          onChangeText={onChangeText}
          placeholder="Try “travel stories last week”"
          placeholderTextColor={colors.textFaint}
          returnKeyType="search"
          selectionColor={colors.primary}
          style={styles.input}
          value={value}
        />
        {isSearching ? (
          <ActivityIndicator color={colors.primary} size="small" />
        ) : value.length > 0 ? (
          <Pressable
            accessibilityLabel="Clear search"
            hitSlop={10}
            onPress={onClear}
            style={({ pressed }) => [styles.clearButton, pressed && styles.clearButtonPressed]}
          >
            <Text style={styles.clearText}>Clear</Text>
          </Pressable>
        ) : null}
      </View>
      {value.trim().length === 1 ? (
        <Text style={styles.hint}>Type one more character to search.</Text>
      ) : null}
    </View>
  );
}

const styles = StyleSheet.create({
  container: {
    minHeight: 52,
    flexDirection: 'row',
    alignItems: 'center',
    gap: spacing.sm,
    paddingHorizontal: spacing.md,
    borderWidth: 1,
    borderColor: colors.border,
    borderRadius: radii.md,
    backgroundColor: colors.surfaceRaised,
  },
  icon: {
    color: colors.primary,
    fontSize: 25,
    lineHeight: 26,
  },
  input: {
    flex: 1,
    minHeight: 50,
    paddingVertical: spacing.sm,
    color: colors.text,
    fontSize: typography.body,
  },
  clearButton: {
    paddingHorizontal: spacing.sm,
    paddingVertical: spacing.sm,
    borderRadius: radii.sm,
  },
  clearButtonPressed: {
    backgroundColor: colors.primaryMuted,
  },
  clearText: {
    color: colors.primary,
    fontSize: typography.metadata,
    fontWeight: '700',
  },
  hint: {
    marginTop: spacing.sm,
    marginLeft: spacing.xs,
    color: colors.textMuted,
    fontSize: typography.metadata,
  },
});
