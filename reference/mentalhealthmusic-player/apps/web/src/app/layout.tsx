import type { Metadata } from 'next';
import './global.css';
import { siteName } from '@/lib/config';

export const metadata: Metadata = {
  metadataBase: process.env.APP_URL ? new URL(process.env.APP_URL) : null,
  title: `${siteName} — Take a calm moment`,
  description: 'Free calm music and gentle sounds for rest, sleep and focus. Not medical advice.',
};

export default function RootLayout({ children }: { children: React.ReactNode }) {
  return (
    <html lang="en" className="dark">
      <body className="min-h-screen bg-[#141327] text-[#EDEAF6] antialiased">{children}</body>
    </html>
  );
}
