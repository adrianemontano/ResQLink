import type { TextInputProps } from 'react-native';
import { StyleSheet, Text, TextInput, View } from 'react-native';

import { colors, radii, spacing, typography } from '@/theme';

type FormFieldProps = TextInputProps & {
  label: string;
  error?: string;
  hint?: string;
};

export function FormField({ label, error, hint, ...props }: FormFieldProps) {
  return (
    <View style={styles.wrapper}>
      <Text style={styles.label}>{label}</Text>
      <TextInput
        {...props}
        placeholderTextColor={colors.muted}
        style={[styles.input, props.multiline && styles.multiline, error && styles.errorInput]}
      />
      {error ? <Text style={styles.error}>{error}</Text> : hint ? <Text style={styles.hint}>{hint}</Text> : null}
    </View>
  );
}

const styles = StyleSheet.create({
  wrapper: { gap: spacing.sm },
  label: { color: colors.textLabel, fontFamily: typography.family, fontSize: typography.label, fontWeight: '600' },
  input: { minHeight: 48, borderColor: colors.controlBorder, borderRadius: radii.sm, borderWidth: 1, backgroundColor: colors.surface, color: colors.text, fontFamily: typography.family, fontSize: typography.body, paddingHorizontal: spacing.md },
  multiline: { minHeight: 104, paddingTop: spacing.md, textAlignVertical: 'top' },
  errorInput: { borderColor: colors.danger },
  error: { color: colors.danger, fontSize: typography.caption },
  hint: { color: colors.muted, fontSize: typography.caption },
});
