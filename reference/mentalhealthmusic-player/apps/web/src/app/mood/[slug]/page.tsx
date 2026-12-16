'use client';

import Link from 'next/link';
import { useEffect, useState } from 'react';
import { use } from 'react';
import { Play, ChevronLeft, ChevronRight } from 'lucide-react';
import Header from '@/components/Header';
import FooterReportForm from '@/components/FooterReportForm';
import PlayerBar from '@/components/PlayerBar';
import { MOODS } from '@/lib/config';

type Track = {
  id: number;
  slug: string;
  title: string;
  artist: string;
  mood: string | null;
  play_count: number;
};

export default function MoodPage({ params }: { params: Promise<{ slug: string }> }) {
  const { slug } = use(params);
  const mood = MOODS.find((m) => m.slug === slug);
  const [data, setData] = useState<{
    tracks: Track[];
    total: number;
    page: number;
    perPage: number;
  } | null>(null);
  const [page, setPage] = useState(1);
  const [sort, setSort] = useState<'az' | 'newest' | 'most'>('az');

  useEffect(() => {
    fetch(`/api/tracks?mood=${slug}&sort=${sort}&page=${page}&perPage=12`)
      .then((r) => r.json())
      .then(setData)
      .catch(() => setData({ tracks: [], total: 0, page: 1, perPage: 12 }));
  }, [slug, page, sort]);

  if (!mood) {
    return (
      <div className="min-h-screen bg-[#141327]">
        <Header />
        <main className="mx-auto max-w-5xl px-4 py-16 text-center">
          <h1 className="text-2xl">Mood not found</h1>
          <Link href="/" className="mt-4 inline-block text-[#A29BFE]">
            Back to home
          </Link>
        </main>
      </div>
    );
  }

  const totalPages = data ? Math.max(1, Math.ceil(data.total / data.perPage)) : 1;

  return (
    <div className="min-h-screen bg-[#141327]">
      <Header />
      <main className="mx-auto max-w-5xl px-4 pb-10 pt-10">
        <h1 className="text-3xl font-semibold">{mood.name} sounds</h1>
        <p className="mt-2 text-[#C9C3E3]">{mood.description}</p>

        <div className="mt-6 flex flex-wrap items-center gap-2">
          <span className="text-sm text-[#8F89AD]">Sort:</span>
          {(['az', 'newest', 'most'] as const).map((s) => (
            <button
              key={s}
              onClick={() => {
                setSort(s);
                setPage(1);
              }}
              className={`rounded-full px-3 py-1 text-sm ${sort === s ? 'bg-[#6C5CE7]' : 'border border-white/20'}`}
            >
              {s === 'az' ? 'A to Z' : s === 'newest' ? 'Newest' : 'Most played'}
            </button>
          ))}
        </div>

        {data && (
          <p className="mt-4 text-sm text-[#8F89AD]">
            {data.total} {data.total === 1 ? 'sound' : 'sounds'} · page {data.page} of {totalPages}
          </p>
        )}

        {!data ? (
          <p className="mt-8 text-[#8F89AD]">Loading…</p>
        ) : data.tracks.length === 0 ? (
          <div className="mt-8 rounded-2xl border border-white/15 bg-white/5 p-8 text-center">
            <p className="text-[#C9C3E3]">Nothing here yet — but calm is on its way.</p>
            <Link href="/" className="mt-3 inline-block text-[#A29BFE]">
              Back to home
            </Link>
          </div>
        ) : (
          <ul className="mt-4 grid gap-3 sm:grid-cols-2">
            {data.tracks.map((t) => (
              <li key={t.id}>
                <Link
                  href={`/track/${t.slug}`}
                  className="flex items-center gap-3 rounded-xl border border-white/15 bg-white/5 p-4 hover:bg-white/10"
                >
                  <Play size={18} className="shrink-0 text-[#A29BFE]" />
                  <div className="min-w-0 flex-1">
                    <p className="truncate font-medium">{t.title}</p>
                    <p className="truncate text-xs text-[#8F89AD]">
                      {t.artist} · {t.play_count} plays
                    </p>
                  </div>
                </Link>
              </li>
            ))}
          </ul>
        )}

        {totalPages > 1 && (
          <nav className="mt-6 flex items-center justify-center gap-2">
            <button
              onClick={() => setPage((p) => Math.max(1, p - 1))}
              disabled={page <= 1}
              className="rounded-lg border border-white/20 p-2 disabled:opacity-40"
              aria-label="Previous page"
            >
              <ChevronLeft size={16} />
            </button>
            {Array.from({ length: totalPages }, (_, i) => i + 1).map((n) => (
              <button
                key={n}
                onClick={() => setPage(n)}
                className={`h-9 w-9 rounded-lg text-sm ${n === page ? 'bg-[#6C5CE7]' : 'border border-white/20'}`}
              >
                {n}
              </button>
            ))}
            <button
              onClick={() => setPage((p) => Math.min(totalPages, p + 1))}
              disabled={page >= totalPages}
              className="rounded-lg border border-white/20 p-2 disabled:opacity-40"
              aria-label="Next page"
            >
              <ChevronRight size={16} />
            </button>
          </nav>
        )}
      </main>
      <FooterReportForm page={`/mood/${slug}`} />
      <PlayerBar />
    </div>
  );
}
