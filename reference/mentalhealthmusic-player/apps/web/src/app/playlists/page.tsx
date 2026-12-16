'use client';

import Link from 'next/link';
import { useEffect, useState } from 'react';
import { Trash2, Share2 } from 'lucide-react';
import Header from '@/components/Header';
import FooterReportForm from '@/components/FooterReportForm';
import PlayerBar from '@/components/PlayerBar';

type Playlist = { id: number; name: string; share_code: string };

export default function PlaylistsPage() {
  const [playlists, setPlaylists] = useState<Playlist[]>([]);
  const [name, setName] = useState('');
  const [error, setError] = useState('');

  useEffect(() => {
    try {
      setPlaylists(JSON.parse(localStorage.getItem('mhm-playlists') || '[]'));
    } catch {
      setPlaylists([]);
    }
  }, []);

  function save(next: Playlist[]) {
    setPlaylists(next);
    localStorage.setItem('mhm-playlists', JSON.stringify(next));
  }

  async function create() {
    if (!name.trim()) return;
    setError('');
    try {
      const res = await fetch('/api/playlists', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ name }),
      });
      if (!res.ok) throw new Error();
      const p = await res.json();
      save([...playlists, p]);
      setName('');
    } catch {
      setError('Could not create the playlist. Please try again.');
    }
  }

  return (
    <div className="min-h-screen bg-[#141327]">
      <Header />
      <main className="mx-auto max-w-3xl px-4 pb-10 pt-10">
        <h1 className="text-3xl font-semibold">Playlists</h1>
        <p className="mt-2 text-[#C9C3E3]">
          Make a gentle list of sounds, then share it with a link.
        </p>

        <div className="mt-6 flex gap-2">
          <input
            value={name}
            onChange={(e) => setName(e.target.value)}
            placeholder="New playlist name"
            className="flex-1 rounded-lg border border-white/20 bg-white/5 px-3 py-2 text-sm"
          />
          <button onClick={create} className="rounded-lg bg-[#6C5CE7] px-4 py-2 text-sm">
            Create
          </button>
        </div>
        {error && <p className="mt-2 text-sm text-red-300">{error}</p>}

        {playlists.length === 0 ? (
          <p className="mt-8 text-sm text-[#8F89AD]">
            No playlists yet. Create one above, or add sounds from any track page.
          </p>
        ) : (
          <ul className="mt-6 space-y-2">
            {playlists.map((p) => (
              <li
                key={p.id}
                className="flex items-center gap-3 rounded-xl border border-white/15 bg-white/5 p-4"
              >
                <span className="flex-1 truncate">{p.name}</span>
                <Link
                  href={`/shared/${p.share_code}`}
                  className="flex items-center gap-1 text-sm text-[#A29BFE]"
                >
                  <Share2 size={14} /> Open
                </Link>
                <button
                  onClick={() => save(playlists.filter((x) => x.id !== p.id))}
                  className="p-2 text-[#8F89AD] hover:text-red-300"
                  aria-label={`Delete ${p.name}`}
                >
                  <Trash2 size={16} />
                </button>
              </li>
            ))}
          </ul>
        )}
      </main>
      <FooterReportForm page="/playlists" />
      <PlayerBar />
    </div>
  );
}
