import { Platform } from 'react-native';

export const colors = {
  rosewood: '#5A0006', sangria: '#920004', orange: '#F37100', orangeSoft: '#FFF0DF',
  surface: '#FFFFFF', surfaceAlt: '#FAF5F0', surfaceSunken: '#F6EEE6', border: '#EDE2D8',
  controlBorder: '#8A766A', text: '#2B1D1B', textLabel: '#493832', muted: '#6B5B55',
  danger: '#D92200', success: '#476B45', statusReported: '#C81E1E', statusReceived: '#FFB366',
  statusDispatched: '#16A34A', statusCompleted: '#4B5563', severityLow: '#FDC500',
  severityModerate: '#FD8C00', severityHigh: '#DC0000', severityCritical: '#780000',
} as const;
export const spacing = { xs: 4, sm: 8, md: 12, lg: 16, xl: 24, xxl: 32 } as const;
export const radii = { sm: 6, md: 8, lg: 10, xl: 12, pill: 999 } as const;
export const typography = { family: Platform.select({ ios: 'Poppins', android: 'Poppins', default: 'System' }), title: 28, heading: 20, body: 15, label: 13, caption: 12 } as const;
export const shadows = { card: { shadowColor: colors.text, shadowOpacity: 0.08, shadowRadius: 8, shadowOffset: { width: 0, height: 2 }, elevation: 2 } } as const;
