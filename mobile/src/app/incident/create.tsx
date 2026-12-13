import { router } from 'expo-router';
import { StyleSheet, Text } from 'react-native';
import { Card } from '@/components/Card';
import { FormField } from '@/components/FormField';
import { PrimaryButton } from '@/components/PrimaryButton';
import { Screen } from '@/components/Screen';
import { colors, spacing, typography } from '@/theme';

export default function CreateIncidentScreen() {
  return <Screen><Text style={styles.eyebrow}>INCIDENT REPORT</Text><Text style={styles.title}>Tell us what happened</Text><Text style={styles.subtitle}>Provide accurate details. Dispatchers will review the report.</Text><Card><FormField label="Incident category" placeholder="e.g. Flood, Fire, Earthquake" /><FormField label="Barangay" placeholder="Enter the affected barangay" /><FormField label="Nearest landmark" placeholder="Add a recognizable landmark" /><FormField label="People affected" placeholder="0" keyboardType="number-pad" /><FormField label="Notes" placeholder="Describe the situation" multiline /><PrimaryButton onPress={() => router.back()}>Submit incident report</PrimaryButton><PrimaryButton variant="secondary" onPress={() => router.back()}>Cancel</PrimaryButton></Card></Screen>;
}

const styles = StyleSheet.create({ eyebrow: { color: colors.orange, fontSize: typography.caption, fontWeight: '700', letterSpacing: 1, marginTop: spacing.sm }, title: { color: colors.rosewood, fontSize: typography.title, fontWeight: '800' }, subtitle: { color: colors.muted, fontSize: typography.body, lineHeight: 22 }, });
