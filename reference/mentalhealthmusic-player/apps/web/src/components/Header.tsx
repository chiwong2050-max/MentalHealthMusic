'use client';

import Link from 'next/link';
import { useState } from 'react';
import { Menu, X } from 'lucide-react';
import { siteName } from '@/lib/config';

const LINKS = [
  { href: '/', label: 'Home' },
  { href: '/mood/calm', label: 'Moods' },
  { href: '/playlists', label: 'Playlists' },
  { href: '/favourites', label: 'Favourites' },
  { href: '/breathing', label: 'Breathing' },
  { href: '/need-to-talk', label: 'Need to talk?' },
  { href: '/about', label: 'About' },
];

export default function Header() {
  const [open, setOpen] = useState(false);
  return (
    <header className="sticky top-0 z-40 border-b border-white/10 bg-[#141327]/90 backdrop-blur">
      <div className="mx-auto flex max-w-5xl items-center justify-between px-4 py-3">
        <Link href="/" className="text-lg font-semibold tracking-wide">
          {siteName}
        </Link>
        <nav className="hidden items-center gap-5 md:flex">
          {LINKS.map((l) => (
            <Link key={l.href} href={l.href} className="text-sm text-[#C9C3E3] hover:text-white">
              {l.label}
            </Link>
          ))}
        </nav>
        <button
          onClick={() => setOpen(!open)}
          className="flex items-center gap-2 rounded-lg border border-white/20 px-3 py-1.5 text-sm md:hidden"
          aria-expanded={open}
        >
          {open ? <X size={18} /> : <Menu size={18} />}
          <span>Menu</span>
        </button>
      </div>
      {open && (
        <nav className="flex flex-col gap-1 border-t border-white/10 px-4 pb-4 pt-2 md:hidden">
          {LINKS.map((l) => (
            <Link
              key={l.href}
              href={l.href}
              onClick={() => setOpen(false)}
              className="rounded-lg px-2 py-2 text-[#EDEAF6] hover:bg-white/10"
            >
              {l.label}
            </Link>
          ))}
        </nav>
      )}
    </header>
  );
}
