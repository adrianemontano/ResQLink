import { StyleSheet, Text, View } from 'react-native';
import { colors, radii } from '@/theme';
export function BrandMark({ compact = false }: { compact?: boolean }) { return <View style={[styles.mark, compact && styles.compact]}><Text style={[styles.letter, compact && styles.compactLetter]}>R</Text></View>; }
const styles = StyleSheet.create({ mark: { width: 64, height: 64, borderRadius: radii.lg, backgroundColor: colors.sangria, alignItems: 'center', justifyContent: 'center' }, compact: { width: 44, height: 44, borderRadius: radii.md }, letter: { color: colors.surface, fontSize: 34, fontWeight: '800' }, compactLetter: { fontSize: 24 } });
