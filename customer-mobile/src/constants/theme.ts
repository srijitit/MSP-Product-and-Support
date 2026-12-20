/**
 * Below are the colors that are used in the app. The colors are defined in the light and dark mode.
 * There are many other ways to style your app. For example, [Nativewind](https://www.nativewind.dev/), [Tamagui](https://tamagui.dev/), [unistyles](https://reactnativeunistyles.vercel.app), etc.
 */

import '@/global.css';

import { Platform } from 'react-native';

export const ThemeTokens = {
  primary: '#EB1C22',
  primarySoft: '#FFF4DC',
  secondary: '#8E2F33',
  accent: '#FFCD2C',
  background: '#FFF9EF',
  surface: '#FFFDF8',
  border: '#E5D5BD',
  text: '#2A211D',
  textMuted: '#776B61',
  onPrimary: '#FFFFFF',
  success: '#22C55E',
  danger: '#D93B3B',
} as const;

export const Colors = {
  light: {
    text: ThemeTokens.text,
    textPrimary: ThemeTokens.text,
    textSecondary: ThemeTokens.textMuted,
    background: ThemeTokens.background,
    surface: ThemeTokens.surface,
    border: ThemeTokens.border,
    primary: ThemeTokens.primary,
    primarySoft: ThemeTokens.primarySoft,
    secondary: ThemeTokens.secondary,
    accent: ThemeTokens.accent,
    onPrimary: ThemeTokens.onPrimary,
    backgroundElement: '#F0F0F3',
    backgroundSelected: '#E0E1E6',
  },
  dark: {
    text: '#FFFFFF',
    textPrimary: '#FFFFFF',
    textSecondary: '#B0B4BA',
    background: '#181818',
    surface: '#242424',
    border: '#3A3A3A',
    primary: ThemeTokens.primary,
    primarySoft: '#4A3427',
    secondary: ThemeTokens.secondary,
    accent: ThemeTokens.accent,
    onPrimary: ThemeTokens.onPrimary,
    backgroundElement: '#212225',
    backgroundSelected: '#2E3135',
  },
} as const;

export type ThemeColor = keyof typeof Colors.light & keyof typeof Colors.dark;

export const Fonts = Platform.select({
  ios: {
    sans: 'System',
    serif: 'ui-serif',
    rounded: 'ui-rounded',
    mono: 'ui-monospace',
  },
  android: {
    sans: 'sans-serif',
    serif: 'serif',
    rounded: 'sans-serif',
    mono: 'monospace',
  },
  default: {
    sans: 'sans-serif',
    serif: 'serif',
    rounded: 'sans-serif',
    mono: 'monospace',
  },
  web: {
    sans: 'var(--font-display)',
    serif: 'var(--font-serif)',
    rounded: 'var(--font-rounded)',
    mono: 'var(--font-mono)',
  },
});

export const FontWeights = {
  regular: '400',
  medium: '500',
  semibold: '600',
  bold: '700',
  extraBold: '800',
} as const;

export const Spacing = {
  none: 0,
  half: 2,
  one: 4,
  two: 8,
  three: 16,
  four: 24,
  five: 32,
  six: 64,
} as const;

export const Radius = {
  xs: 4,
  sm: 8,
  md: 12,
  lg: 16,
  xl: 20,
  pill: 999,
} as const;

export const Shadows = {
  sm: {
    shadowColor: '#000000',
    shadowOffset: { width: 0, height: 2 },
    shadowOpacity: 0.04,
    shadowRadius: 4,
    elevation: 2,
  },
  md: {
    shadowColor: '#000000',
    shadowOffset: { width: 0, height: 4 },
    shadowOpacity: 0.06,
    shadowRadius: 8,
    elevation: 4,
  },
  lg: {
    shadowColor: '#000000',
    shadowOffset: { width: 0, height: 6 },
    shadowOpacity: 0.08,
    shadowRadius: 12,
    elevation: 6,
  },
} as const;

export const BottomTabInset = Platform.select({ ios: 50, android: 80 }) ?? 0;
export const MaxContentWidth = 800;
