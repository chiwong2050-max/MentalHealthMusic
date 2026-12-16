'use client';

import Link from 'next/link';
import { use } from 'react';
import { useEffect, useState } from 'react';
import { Play } from 'lucide-react';
import Header from '@/components/Header';
import FooterReportForm from '@/components/FooterReportForm';
import PlayerBar from '@/components/PlayerBar';

type Track = { id: number; slug: string; title: string; artist: string };
type Playlist = { name: string; items: Track[] };

export default function SharedPlaylistPage({ params }: { params: Promise<{ code: string }> }) {
  const { code } = use(params);
  const [playlist, setPlaylist] = useState<Playlist | null>(null);
  const [notFound, setNotFound] = useState(false);

  useEffect(() => {
    fetch(`/api/playlists?code=${code}`)
      .then((r) => {
        if (!r.ok) throw new Error();
        return r.json();
      })
      .then(setPlaylist)
      .catch(() => setNotFound(true));
  }, [code]);

  if (notFound) {
    return (
      <div className="min-h-screen bg-[#141327]">
        <Header />
        <main className="mx-auto max-w-3xl px-4 py-16 text-center">
          <h1 className="text-2xl">Playlist not found</h1>
          <Link href="/" className="mt-4 inline-block text-[#A29BFE]">
            Back to home
          </Link>
        </main>
      </div>
    );
  }

  return (
    <div className="min-h-screen bg-[#141327]">
      <Header />
      <main className="mx-auto max-w-3xl px-4 pb-10 pt-10">
        {!playlist ? (
          <p className="text-[#8F89AD]">Loading…</p>
        ) : (
          <>
            <h1 className="text-3xl font-semibold">{playlist.name}</h1>
            <p className="mt-2 text-sm text-[#8F89AD]">
              {playlist.items.length} {playlist.items.length === 1 ? 'sound' : 'sounds'} · shared
              playlist
            </p>
            {playlist.items.length === 0 ? (
              <p className="mt-8 text-[#8F89AD]">This playlist is empty for now.</p>
            ) : (
              <ul className="mt-6 space-y-2">
                {playlist.items.map((t) => (
                  <li key={t.id}>
                    <Link
                      href={`/track/${t.slug}`}
                      className="flex items-center gap-3 rounded-xl border border-white/15 bg-white/5 p-4 hover:bg-white/10"
                    >
                      <Play size={16} className="text-[#A29BFE]" />
                      <div>
                        <p className="font-medium">{t.title}</p>
                        <p className="text-xs text-[#8F89AD]">{t.artist}</p>
                      </div>
                    </Link>
                  </li>
                ))}
              </ul>
            )}
          </>
        )}
      </main>
      <FooterReportForm page={`/shared/${code}`} />
      <PlayerBar />
    </div>
  );
}
