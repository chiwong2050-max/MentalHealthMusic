'use client';

import { useState } from 'react';
import { disclaimer } from '@/lib/config';

export default function FooterReportForm({ page }: { page?: string }) {
  const [message, setMessage] = useState('');
  const [email, setEmail] = useState('');
  const [state, setState] = useState<'idle' | 'sending' | 'sent' | 'error'>('idle');

  async function send(e: React.FormEvent) {
    e.preventDefault();
    if (!message.trim()) return;
    setState('sending');
    try {
      const res = await fetch('/api/feedback', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ message, email, page }),
      });
      if (!res.ok) throw new Error('Send failed');
      setState('sent');
      setMessage('');
      setEmail('');
    } catch {
      setState('error');
    }
  }

  return (
    <footer className="mt-16 border-t border-white/10 bg-[#100F20] px-4 py-10">
      <div className="mx-auto max-w-5xl">
        <h2 className="text-lg font-semibold">Report a problem / Suggest an idea</h2>
        {state === 'sent' ? (
          <p className="mt-3 rounded-lg bg-green-900/40 px-4 py-3 text-green-200">
            Thank you — your message has been sent. We read every one.
          </p>
        ) : (
          <form onSubmit={send} className="mt-3 flex flex-col gap-3 sm:flex-row">
            <input
              value={message}
              onChange={(e) => setMessage(e.target.value)}
              placeholder="What went wrong, or what would you like?"
              className="flex-1 rounded-lg border border-white/20 bg-white/5 px-3 py-2 text-sm"
              required
            />
            <input
              value={email}
              onChange={(e) => setEmail(e.target.value)}
              placeholder="Your email (optional)"
              type="email"
              className="rounded-lg border border-white/20 bg-white/5 px-3 py-2 text-sm sm:w-56"
            />
            <button
              type="submit"
              disabled={state === 'sending'}
              className="rounded-lg border border-white/30 px-4 py-2 text-sm hover:bg-white/10 disabled:opacity-50"
            >
              {state === 'sending' ? 'Sending...' : 'Send'}
            </button>
          </form>
        )}
        {state === 'error' && (
          <p className="mt-2 text-sm text-red-300">
            Sorry, sending failed. Please try again in a moment.
          </p>
        )}
        <p className="mt-6 text-xs text-[#8F89AD]">{disclaimer}</p>
        <p className="mt-2 text-xs text-[#8F89AD]">
          All sounds are either made here in your browser or openly licensed with credit.
        </p>
      </div>
    </footer>
  );
}
