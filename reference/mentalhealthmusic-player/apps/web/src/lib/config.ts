// Central place for every setting. All values come from environment variables
// so the tool can be moved to another server or embedded in another site.

export const siteName = process.env.NEXT_PUBLIC_SITE_NAME || 'Mental Health Music';
export const siteTagline = process.env.NEXT_PUBLIC_SITE_TAGLINE || 'Take a calm moment';
export const disclaimer =
  process.env.NEXT_PUBLIC_DISCLAIMER ||
  'This app is for relaxation only. It is not medical advice.';
export const defaultCountry = process.env.NEXT_PUBLIC_DEFAULT_COUNTRY || 'au';

export const MOODS = [
  { slug: 'calm', name: 'Calm' },
  { slug: 'sleep', name: 'Sleep' },
  { slug: 'focus', name: 'Focus' },
  { slug: 'uplifting', name: 'Uplifting' },
  { slug: 'nature', name: 'Nature' },
  { slug: 'rain', name: 'Rain' },
  { slug: 'ocean', name: 'Ocean' },
  { slug: 'gratitude', name: 'Gratitude' },
] as const;

export const SLEEP_TIMER_OPTIONS = [15, 30, 45, 60];

export const HELPLINES = [
  { country: 'Australia', lines: ['Lifeline — 13 11 14'] },
  { country: 'New Zealand', lines: ['1737 — call or text 1737'] },
  { country: 'United Kingdom', lines: ['Samaritans — 116 123'] },
  { country: 'United States', lines: ['988 Suicide & Crisis Lifeline — 988'] },
  { country: 'European Union', lines: ['Emergency — 112'] },
];
