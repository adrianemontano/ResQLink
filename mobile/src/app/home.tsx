import { router } from 'expo-router';
import { StyleSheet, Text, View } from 'react-native';
import { BrandMark } from '@/components/BrandMark';
import { Card } from '@/components/Card';
import { PrimaryButton } from '@/components/PrimaryButton';
import { Screen } from '@/components/Screen';
import { colors, spacing, typography } from '@/theme';

export default function VolunteerHomeScreen() {
  return <Screen><View style={styles.header}><View><Text style={styles.eyebrow}>VOLUNTEER DASHBOARD</Text><Text style={styles.title}>Good day, volunteer</Text></View><BrandMark compact /></View><Card><Text style={styles.cardTitle}>Need to report an incident?</Text><Text style={styles.body}>Share the location and details so dispatchers can coordinate the right response.</Text><PrimaryButton onPress={() => router.push('/incident/create')}>Create incident report</PrimaryButton></Card><View style={styles.stats}><Stat label="Open reports" value="0" /><Stat label="Completed" value="0" /></View><Card muted><Text style={styles.cardTitle}>Response reminder</Text><Text style={styles.body}>Include a clear landmark and the number of people affected whenever possible.</Text></Card></Screen>;
}

function Stat({ label, value }: { label: string; value: string }) { return <View style={styles.stat}><Text style={styles.value}>{value}</Text><Text style={styles.label}>{label}</Text></View>; }
const styles = StyleSheet.create({ header: { flexDirection: 'row', justifyContent: 'space-between', alignItems: 'center', marginTop: spacing.sm }, eyebrow: { color: colors.orange, fontSize: typography.caption, fontWeight: '700', letterSpacing: 1 }, title: { color: colors.rosewood, fontSize: typography.heading, fontWeight: '800', marginTop: spacing.xs }, cardTitle: { color: colors.rosewood, fontSize: typography.heading, fontWeight: '700', marginBottom: spacing.sm }, body: { color: colors.textLabel, fontSize: typography.body, lineHeight: 22, marginBottom: spacing.lg }, stats: { flexDirection: 'row', gap: spacing.md }, stat: { flex: 1, backgroundColor: colors.surface, borderColor: colors.border, borderWidth: 1, borderRadius: 8, padding: spacing.lg }, value: { color: colors.sangria, fontSize: 28, fontWeight: '800' }, label: { color: colors.muted, fontSize: typography.label, marginTop: spacing.xs } });
