'use client';

import Link from 'next/link';
import { useEffect, useState } from 'react';
import { Play, ListMusic, Wind } from 'lucide-react';
import Header from '@/components/Header';
import FooterReportForm from '@/components/FooterReportForm';
import PlayerBar from '@/components/PlayerBar';
import { usePlayer } from '@/lib/player-store';
import { GENERATED_SOUNDS } from '@/lib/audio-engine';
import { siteTagline, MOODS } from '@/lib/config';

type FeaturedPlaylist = { id: number; name: string; share_code: string };

export default function HomePage() {
  const { play, lastPlayed } = usePlayer();
  const [featured, setFeatured] = useState<FeaturedPlaylist[]>([]);
  const [hasLast, setHasLast] = useState(false);

  useEffect(() => {
    setHasLast(!!lastPlayed && lastPlayed.length > 0);
    fetch('/api/playlists/featured')
      .then((r) => r.json())
      .then((d) => setFeatured(d.playlists || []))
      .catch(() => setFeatured([]));
  }, [lastPlayed]);

  const moodTiles = MOODS.slice(0, 6);

  return (
    <div className="min-h-screen bg-gradient-to-b from-[#1A1836] via-[#141327] to-[#0F0E1E]">
      <Header />
      <main className="mx-auto max-w-5xl px-4 pb-10 pt-10">
        <h1 className="text-4xl font-semibold tracking-tight sm:text-5xl">Take a calm moment</h1>
        <p className="mt-3 max-w-xl text-[#C9C3E3]">
          {siteTagline} — free, gentle sounds for rest, sleep and focus. No sign-up needed.
        </p>

        <div className="mt-8 flex flex-col gap-3 sm:flex-row sm:items-center">
          <button
            onClick={() => play([{ id: 'gentle-rain', volume: 0.5 }])}
            className="flex items-center justify-center gap-2 rounded-full bg-[#6C5CE7] px-8 py-4 text-lg font-medium text-white shadow-lg hover:bg-[#7D6FF0]"
          >
            <Play size={20} /> Start calm sound
          </button>
          {hasLast && (
            <button
              onClick={() => play(lastPlayed || [])}
              className="rounded-full border border-white/25 px-6 py-3 text-sm hover:bg-white/10"
            >
              Continue where you left off
            </button>
          )}
        </div>

        <h2 className="mt-12 text-xl font-semibold">Choose a mood</h2>
        <div className="mt-4 grid grid-cols-2 gap-3 sm:grid-cols-3 md:grid-cols-6">
          {moodTiles.map((m) => (
            <Link
              key={m.slug}
              href={`/mood/${m.slug}`}
              className="rounded-2xl border border-white/15 bg-white/5 p-5 text-center hover:bg-white/10"
            >
              <Wind className="mx-auto mb-2 text-[#A29BFE]" size={24} />
              <span className="text-sm">{m.name}</span>
            </Link>
          ))}
        </div>

        <h2 className="mt-12 text-xl font-semibold">Mix your own sound</h2>
        <p className="mt-1 text-sm text-[#C9C3E3]">
          Every sound below is generated right here in your browser — no downloads, no accounts.
        </p>
        <div className="mt-4 grid grid-cols-2 gap-3 sm:grid-cols-4 md:grid-cols-7">
          {GENERATED_SOUNDS.map((s) => (
            <button
              key={s.id}
              onClick={() => usePlayer.getState().toggleSound(s.id)}
              className="rounded-xl border border-white/15 bg-white/5 p-4 text-left text-xs hover:bg-white/10"
            >
              <span className="block font-medium">{s.title}</span>
              <span className="text-[#8F89AD] capitalize">{s.mood}</span>
            </button>
          ))}
        </div>

        <h2 className="mt-12 text-xl font-semibold">Featured playlists</h2>
        {featured.length === 0 ? (
          <p className="mt-3 text-sm text-[#8F89AD]">
            No featured playlists yet — check back soon, or make your own on the Playlists page.
          </p>
        ) : (
          <div className="mt-4 grid gap-3 sm:grid-cols-2">
            {featured.map((p) => (
              <Link
                key={p.id}
                href={`/shared/${p.share_code}`}
                className="flex items-center gap-3 rounded-xl border border-white/15 bg-white/5 p-4 hover:bg-white/10"
              >
                <ListMusic size={20} className="text-[#A29BFE]" />
                <span>{p.name}</span>
              </Link>
            ))}
          </div>
        )}

        <div className="mt-12 flex flex-col gap-3 sm:flex-row">
          <Link
            href="/breathing"
            className="rounded-full border border-white/25 px-6 py-3 text-center text-sm hover:bg-white/10"
          >
            Try the breathing helper
          </Link>
          <Link
            href="/need-to-talk"
            className="rounded-full border border-white/25 px-6 py-3 text-center text-sm hover:bg-white/10"
          >
            Need to talk?
          </Link>
        </div>
      </main>
      <FooterReportForm page="/" />
      <PlayerBar />
    </div>
  );
}
