import { router } from 'expo-router';
import { StyleSheet, Text, View } from 'react-native';

import { hasPublicConfiguration } from '@/config/environment';
import { BrandMark } from '@/components/BrandMark';
import { Card } from '@/components/Card';
import { PrimaryButton } from '@/components/PrimaryButton';
import { Screen } from '@/components/Screen';
import { colors, spacing, typography } from '@/theme';

export default function HomeScreen() {
  const isConfigured = hasPublicConfiguration();

  return (
    <Screen>
      <View style={styles.header}>
        <BrandMark />
        <View style={styles.headerCopy}>
          <Text style={styles.eyebrow}>VOLUNTEER RESPONSE</Text>
          <Text style={styles.title}>ResQLink</Text>
          <Text style={styles.subtitle}>Report incidents. Help communities respond.</Text>
        </View>
      </View>

      <Card muted>
        <Text style={styles.statusTitle}>Ready when your community needs you</Text>
        <Text style={styles.statusText}>
          {isConfigured
            ? 'Local API and map configuration detected.'
            : 'Connect the app to the ResQLink server to start submitting incident reports.'}
        </Text>
      </Card>

      <View style={styles.features}>
        <Feature title="Fast reporting" text="Send clear incident details to dispatchers." />
        <Feature title="Local-first" text="Choose a location even when connectivity is limited." />
        <Feature title="Stay informed" text="Keep your response team updated with useful details." />
      </View>

      <View style={styles.actions}>
        <PrimaryButton onPress={() => router.push('/login')}>Sign in as volunteer</PrimaryButton>
        <Text style={styles.footer}>ResQLink emergency coordination</Text>
      </View>
    </Screen>
  );
}

function Feature({ title, text }: { title: string; text: string }) {
  return (
    <View style={styles.feature}>
      <View style={styles.dot} />
      <View style={styles.featureCopy}>
        <Text style={styles.featureTitle}>{title}</Text>
        <Text style={styles.featureText}>{text}</Text>
      </View>
    </View>
  );
}

const styles = StyleSheet.create({
  header: { flexDirection: 'row', alignItems: 'center', gap: spacing.lg, marginTop: spacing.xl },
  headerCopy: { flex: 1, gap: spacing.xs },
  eyebrow: { color: colors.orange, fontSize: typography.caption, fontWeight: '700', letterSpacing: 1 },
  title: { color: colors.rosewood, fontSize: typography.title, fontWeight: '800' },
  subtitle: { color: colors.muted, fontSize: typography.body, lineHeight: 21 },
  statusTitle: { color: colors.rosewood, fontSize: typography.heading, fontWeight: '700' },
  statusText: { color: colors.textLabel, fontSize: typography.body, lineHeight: 22, marginTop: spacing.sm },
  features: { gap: spacing.lg, marginTop: spacing.md },
  feature: { flexDirection: 'row', gap: spacing.md, alignItems: 'flex-start' },
  dot: { width: 10, height: 10, borderRadius: 5, backgroundColor: colors.orange, marginTop: 5 },
  featureCopy: { flex: 1, gap: 2 },
  featureTitle: { color: colors.text, fontSize: typography.body, fontWeight: '700' },
  featureText: { color: colors.muted, fontSize: typography.label, lineHeight: 19 },
  actions: { marginTop: 'auto', gap: spacing.lg, paddingTop: spacing.xxl },
  footer: { color: colors.muted, fontSize: typography.caption, textAlign: 'center' },
});
