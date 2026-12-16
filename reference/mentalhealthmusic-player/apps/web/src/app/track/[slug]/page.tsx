'use client';

import Link from 'next/link';
import { useEffect, useState } from 'react';
import { use } from 'react';
import { Play, Heart, Share2, Flag, ListPlus } from 'lucide-react';
import Header from '@/components/Header';
import FooterReportForm from '@/components/FooterReportForm';
import PlayerBar from '@/components/PlayerBar';

type Track = {
  id: number;
  slug: string;
  title: string;
  artist: string;
  licence: string;
  credit_url: string | null;
  kind: string;
  mood: string | null;
  play_count: number;
};

export default function TrackPage({ params }: { params: Promise<{ slug: string }> }) {
  const { slug } = use(params);
  const [track, setTrack] = useState<Track | null>(null);
  const [notFound, setNotFound] = useState(false);
  const [fav, setFav] = useState(false);
  const [showAdd, setShowAdd] = useState(false);
  const [playlistName, setPlaylistName] = useState('');
  const [message, setMessage] = useState('');

  useEffect(() => {
    fetch(`/api/tracks/${slug}`)
      .then((r) => {
        if (!r.ok) {
          setNotFound(true);
          return null;
        }
        return r.json();
      })
      .then((t) => t && setTrack(t));
  }, [slug]);

  function deviceKey() {
    let k = localStorage.getItem('mhm-device-key');
    if (!k) {
      k = `device-${Math.floor(performance.now()).toString(36)}-${Math.floor(performance.timeOrigin).toString(36)}`;
      localStorage.setItem('mhm-device-key', k);
    }
    return k;
  }

  async function play() {
    if (!track) return;
    await fetch(`/api/tracks/${slug}`, { method: 'POST' });
    if (track.kind === 'generated') {
      usePlayerSafePlay(slug);
    } else if (track.audio_url) {
      const a = new Audio(track.audio_url);
      a.play().catch(() => setMessage('This audio link could not be played.'));
    }
  }

  function usePlayerSafePlay(slug: string) {
    // Generated sounds are played through the mixer in the player bar.
    const { toggleSound } = usePlayerStore();
    const sound = slug as never;
    toggleSound(sound);
  }

  function usePlayerStore() {
    // eslint-disable-next-line @typescript-eslint/no-var-requires
    return require('@/lib/player-store').usePlayer.getState();
  }

  async function toggleFav() {
    if (!track) return;
    const res = await fetch('/api/favourites', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({ deviceKey: deviceKey(), trackId: track.id }),
    });
    const d = await res.json();
    setFav(d.added);
  }

  async function addToPlaylist() {
    if (!track || !playlistName.trim()) return;
    const res = await fetch('/api/playlists', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({ name: playlistName, trackId: track.id, deviceKey: deviceKey() }),
    });
    const p = await res.json();
    setMessage(`Added to “${p.name}”. Share link: /shared/${p.share_code}`);
    setShowAdd(false);
  }

  function share() {
    const url = window.location.href;
    if (navigator.share) {
      navigator.share({ title: track?.title, url }).catch(() => {});
    } else {
      navigator.clipboard.writeText(url);
      setMessage('Link copied to clipboard.');
    }
  }

  async function report() {
    if (!track) return;
    await fetch('/api/reports', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({
        trackId: track.id,
        reason: 'Reported from track page',
        deviceKey: deviceKey(),
      }),
    });
    setMessage('Thank you — your report has been sent.');
  }

  if (notFound) {
    return (
      <div className="min-h-screen bg-[#141327]">
        <Header />
        <main className="mx-auto max-w-5xl px-4 py-16 text-center">
          <h1 className="text-2xl">Sound not found</h1>
          <Link href="/" className="mt-4 inline-block text-[#A29BFE]">
            Back to home
          </Link>
        </main>
      </div>
    );
  }

  if (!track) return <div className="min-h-screen bg-[#141327]" />;

  return (
    <div className="min-h-screen bg-[#141327]">
      <Header />
      <main className="mx-auto max-w-3xl px-4 pb-10 pt-10">
        <h1 className="text-3xl font-semibold">{track.title}</h1>
        <p className="mt-2 text-[#C9C3E3]">{track.artist}</p>
        {track.mood && (
          <Link href={`/mood/${track.mood}`} className="mt-2 inline-block text-sm text-[#A29BFE]">
            More {track.mood} sounds
          </Link>
        )}

        <button
          onClick={play}
          className="mt-6 flex items-center gap-2 rounded-full bg-[#6C5CE7] px-8 py-4 text-lg font-medium text-white hover:bg-[#7D6FF0]"
        >
          <Play size={20} /> Play
        </button>

        <div className="mt-6 flex flex-wrap gap-3">
          <button
            onClick={toggleFav}
            className="flex items-center gap-2 rounded-full border border-white/25 px-4 py-2 text-sm hover:bg-white/10"
          >
            <Heart size={16} /> {fav ? 'Favourited' : 'Favourite'}
          </button>
          <button
            onClick={() => setShowAdd(!showAdd)}
            className="flex items-center gap-2 rounded-full border border-white/25 px-4 py-2 text-sm hover:bg-white/10"
          >
            <ListPlus size={16} /> Add to playlist
          </button>
          <button
            onClick={share}
            className="flex items-center gap-2 rounded-full border border-white/25 px-4 py-2 text-sm hover:bg-white/10"
          >
            <Share2 size={16} /> Share
          </button>
          <button
            onClick={report}
            className="flex items-center gap-2 rounded-full border border-white/25 px-4 py-2 text-sm hover:bg-white/10"
          >
            <Flag size={16} /> Report
          </button>
        </div>

        {showAdd && (
          <div className="mt-4 rounded-xl border border-white/15 bg-white/5 p-4">
            <label className="text-sm text-[#C9C3E3]">New playlist name</label>
            <div className="mt-2 flex gap-2">
              <input
                value={playlistName}
                onChange={(e) => setPlaylistName(e.target.value)}
                placeholder="e.g. Wind-down"
                className="flex-1 rounded-lg border border-white/20 bg-white/5 px-3 py-2 text-sm"
              />
              <button onClick={addToPlaylist} className="rounded-lg bg-[#6C5CE7] px-4 py-2 text-sm">
                Add
              </button>
            </div>
          </div>
        )}

        {message && <p className="mt-4 rounded-lg bg-white/10 px-4 py-3 text-sm">{message}</p>}

        <div className="mt-8 rounded-xl border border-white/15 bg-white/5 p-4 text-sm">
          <h2 className="font-semibold">Credit and licence</h2>
          <p className="mt-2 text-[#C9C3E3]">
            {track.licence}
            {track.credit_url && (
              <>
                {' — '}
                <a
                  href={track.credit_url}
                  target="_blank"
                  rel="noopener noreferrer"
                  className="text-[#A29BFE] underline"
                >
                  view source
                </a>
              </>
            )}
          </p>
        </div>
      </main>
      <FooterReportForm page={`/track/${slug}`} />
      <PlayerBar />
    </div>
  );
}
