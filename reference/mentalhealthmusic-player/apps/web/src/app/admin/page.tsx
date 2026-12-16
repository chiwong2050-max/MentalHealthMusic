'use client';

import { useState } from 'react';
import Header from '@/components/Header';
import FooterReportForm from '@/components/FooterReportForm';

const MOODS = ['calm', 'sleep', 'focus', 'uplifting', 'nature', 'rain', 'ocean', 'gratitude'];

export default function AdminPage() {
  const [key, setKey] = useState('');
  const [form, setForm] = useState({
    title: '',
    artist: '',
    licence: 'Creative Commons',
    creditUrl: '',
    audioUrl: '',
    mood: 'calm',
    durationS: '',
  });
  const [state, setState] = useState<'idle' | 'saving' | 'saved' | 'error'>('idle');
  const [error, setError] = useState('');

  async function save(e: React.FormEvent) {
    e.preventDefault();
    setState('saving');
    setError('');
    try {
      const res = await fetch('/api/admin/tracks', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json', 'x-admin-key': key },
        body: JSON.stringify(form),
      });
      const d = await res.json();
      if (!res.ok) throw new Error(d.error || 'Save failed');
      setState('saved');
      setForm({ ...form, title: '', audioUrl: '', creditUrl: '' });
    } catch (err) {
      setState('error');
      setError(err instanceof Error ? err.message : 'Something went wrong');
    }
  }

  return (
    <div className="min-h-screen bg-[#141327]">
      <Header />
      <main className="mx-auto max-w-3xl px-4 pb-10 pt-10">
        <h1 className="text-3xl font-semibold">Admin</h1>
        <p className="mt-2 text-[#C9C3E3]">
          Add openly licensed tracks (Creative Commons or public domain) with full credit.
        </p>

        <form onSubmit={save} className="mt-6 space-y-3">
          <input
            value={key}
            onChange={(e) => setKey(e.target.value)}
            placeholder="Admin key"
            type="password"
            required
            className="w-full rounded-lg border border-white/20 bg-white/5 px-3 py-2 text-sm"
          />
          <div className="grid gap-3 sm:grid-cols-2">
            <input
              value={form.title}
              onChange={(e) => setForm({ ...form, title: e.target.value })}
              placeholder="Title"
              required
              className="rounded-lg border border-white/20 bg-white/5 px-3 py-2 text-sm"
            />
            <input
              value={form.artist}
              onChange={(e) => setForm({ ...form, artist: e.target.value })}
              placeholder="Artist"
              className="rounded-lg border border-white/20 bg-white/5 px-3 py-2 text-sm"
            />
            <input
              value={form.licence}
              onChange={(e) => setForm({ ...form, licence: e.target.value })}
              placeholder="Licence (e.g. CC BY 4.0)"
              className="rounded-lg border border-white/20 bg-white/5 px-3 py-2 text-sm"
            />
            <input
              value={form.creditUrl}
              onChange={(e) => setForm({ ...form, creditUrl: e.target.value })}
              placeholder="Credit link"
              className="rounded-lg border border-white/20 bg-white/5 px-3 py-2 text-sm"
            />
            <input
              value={form.audioUrl}
              onChange={(e) => setForm({ ...form, audioUrl: e.target.value })}
              placeholder="Audio URL"
              required
              className="rounded-lg border border-white/20 bg-white/5 px-3 py-2 text-sm sm:col-span-2"
            />
            <select
              value={form.mood}
              onChange={(e) => setForm({ ...form, mood: e.target.value })}
              className="rounded-lg border border-white/20 bg-white/5 px-3 py-2 text-sm"
            >
              {MOODS.map((m) => (
                <option key={m} value={m} className="text-black">
                  {m}
                </option>
              ))}
            </select>
            <input
              value={form.durationS}
              onChange={(e) => setForm({ ...form, durationS: e.target.value })}
              placeholder="Duration in seconds"
              type="number"
              className="rounded-lg border border-white/20 bg-white/5 px-3 py-2 text-sm"
            />
          </div>
          <button
            type="submit"
            disabled={state === 'saving'}
            className="rounded-full bg-[#6C5CE7] px-6 py-3 text-sm text-white disabled:opacity-50"
          >
            {state === 'saving' ? 'Saving...' : 'Add track'}
          </button>
        </form>

        {state === 'saved' && (
          <p className="mt-4 rounded-lg bg-green-900/40 px-4 py-3 text-green-200">
            Track saved. It will appear on its mood page.
          </p>
        )}
        {state === 'error' && (
          <p className="mt-4 rounded-lg bg-red-900/40 px-4 py-3 text-red-200">{error}</p>
        )}
      </main>
      <FooterReportForm page="/admin" />
    </div>
  );
}
