import type { PropsWithChildren } from 'react';
import { StyleSheet, View } from 'react-native';
import { colors, radii, shadows, spacing } from '@/theme';
export function Card({ children, muted = false }: PropsWithChildren<{ muted?: boolean }>) { return <View style={[styles.card, muted && styles.muted]}>{children}</View>; }
const styles = StyleSheet.create({ card: { backgroundColor: colors.surface, borderColor: colors.border, borderRadius: radii.md, borderWidth: 1, padding: spacing.lg, ...shadows.card }, muted: { backgroundColor: colors.surfaceSunken } });
