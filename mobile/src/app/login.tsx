import { router } from 'expo-router';
import { StyleSheet, Text, View } from 'react-native';

import { BrandMark } from '@/components/BrandMark';
import { FormField } from '@/components/FormField';
import { PrimaryButton } from '@/components/PrimaryButton';
import { Screen } from '@/components/Screen';
import { colors, spacing, typography } from '@/theme';

export default function LoginScreen() {
  return (
    <Screen>
      <View style={styles.header}><BrandMark compact /><Text style={styles.brand}>ResQLink</Text></View>
      <View style={styles.intro}><Text style={styles.eyebrow}>VOLUNTEER ACCESS</Text><Text style={styles.title}>Welcome back</Text><Text style={styles.subtitle}>Sign in to report an incident and support your community.</Text></View>
      <View style={styles.form}><FormField label="Email or username" placeholder="Enter your email or username" autoCapitalize="none" /><FormField label="Password" placeholder="Enter your password" secureTextEntry autoCapitalize="none" /><Text style={styles.help}>Use the credentials provided by your ResQLink administrator.</Text><PrimaryButton onPress={() => router.replace('/home')}>Sign in</PrimaryButton><PrimaryButton variant="secondary" onPress={() => router.back()}>Back</PrimaryButton></View>
    </Screen>
  );
}

const styles = StyleSheet.create({
  header: { flexDirection: 'row', alignItems: 'center', gap: spacing.md, marginTop: spacing.sm }, brand: { color: colors.rosewood, fontSize: typography.heading, fontWeight: '800' }, intro: { marginTop: spacing.xxl, gap: spacing.sm }, eyebrow: { color: colors.orange, fontSize: typography.caption, fontWeight: '700', letterSpacing: 1 }, title: { color: colors.rosewood, fontSize: typography.title, fontWeight: '800' }, subtitle: { color: colors.muted, fontSize: typography.body, lineHeight: 22 }, form: { gap: spacing.lg, marginTop: spacing.lg }, help: { color: colors.muted, fontSize: typography.caption, lineHeight: 18 },
});
