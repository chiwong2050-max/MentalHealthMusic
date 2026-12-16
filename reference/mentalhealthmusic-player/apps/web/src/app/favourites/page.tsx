'use client';

import Link from 'next/link';
import { useEffect, useState } from 'react';
import { Heart, Clock } from 'lucide-react';
import Header from '@/components/Header';
import FooterReportForm from '@/components/FooterReportForm';
import PlayerBar from '@/components/PlayerBar';

type Track = { id: number; slug: string; title: string; artist: string };

export default function FavouritesPage() {
  const [favourites, setFavourites] = useState<Track[]>([]);
  const [recent, setRecent] = useState<string[]>([]);

  useEffect(() => {
    const key = localStorage.getItem('mhm-device-key');
    if (key) {
      fetch(`/api/favourites?deviceKey=${key}`)
        .then((r) => r.json())
        .then((d) => setFavourites(d.tracks || []))
        .catch(() => setFavourites([]));
    }
    try {
      setRecent(JSON.parse(localStorage.getItem('mhm-recent') || '[]'));
    } catch {
      setRecent([]);
    }
  }, []);

  return (
    <div className="min-h-screen bg-[#141327]">
      <Header />
      <main className="mx-auto max-w-3xl px-4 pb-10 pt-10">
        <h1 className="text-3xl font-semibold">Favourites</h1>
        {favourites.length === 0 ? (
          <p className="mt-4 text-sm text-[#8F89AD]">
            Nothing favourited yet. Tap the heart on any sound to save it here.
          </p>
        ) : (
          <ul className="mt-4 space-y-2">
            {favourites.map((t) => (
              <li key={t.id}>
                <Link
                  href={`/track/${t.slug}`}
                  className="flex items-center gap-3 rounded-xl border border-white/15 bg-white/5 p-4 hover:bg-white/10"
                >
                  <Heart size={16} className="text-[#A29BFE]" />
                  <div>
                    <p className="font-medium">{t.title}</p>
                    <p className="text-xs text-[#8F89AD]">{t.artist}</p>
                  </div>
                </Link>
              </li>
            ))}
          </ul>
        )}

        <h2 className="mt-10 flex items-center gap-2 text-xl font-semibold">
          <Clock size={18} /> Recently played
        </h2>
        {recent.length === 0 ? (
          <p className="mt-4 text-sm text-[#8F89AD]">Sounds you play will show up here.</p>
        ) : (
          <ul className="mt-4 space-y-1 text-sm text-[#C9C3E3]">
            {recent.map((title, i) => (
              <li key={i}>{title}</li>
            ))}
          </ul>
        )}
      </main>
      <FooterReportForm page="/favourites" />
      <PlayerBar />
    </div>
  );
}
