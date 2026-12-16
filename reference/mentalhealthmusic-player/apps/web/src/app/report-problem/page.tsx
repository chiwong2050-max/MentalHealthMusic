'use client';

import { useState } from 'react';
import Header from '@/components/Header';
import FooterReportForm from '@/components/FooterReportForm';

export default function ReportProblemPage() {
  const [details, setDetails] = useState('');
  const [state, setState] = useState<'idle' | 'sending' | 'sent' | 'error'>('idle');

  async function send(e: React.FormEvent) {
    e.preventDefault();
    setState('sending');
    try {
      const res = await fetch('/api/feedback', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ kind: 'problem', message: details, page: '/report-problem' }),
      });
      if (!res.ok) throw new Error();
      setState('sent');
      setDetails('');
    } catch {
      setState('error');
    }
  }

  return (
    <div className="min-h-screen bg-[#141327]">
      <Header />
      <main className="mx-auto max-w-3xl px-4 pb-10 pt-10">
        <h1 className="text-3xl font-semibold">Report a problem</h1>
        <p className="mt-2 text-[#C9C3E3]">
          Tell us what went wrong and we will look into it. Thank you for helping us improve.
        </p>
        {state === 'sent' ? (
          <p className="mt-6 rounded-lg bg-green-900/40 px-4 py-3 text-green-200">
            Thank you — your report has been received.
          </p>
        ) : (
          <form onSubmit={send} className="mt-6 space-y-3">
            <textarea
              value={details}
              onChange={(e) => setDetails(e.target.value)}
              placeholder="What happened, and what page were you on?"
              required
              rows={5}
              className="w-full rounded-lg border border-white/20 bg-white/5 px-3 py-2 text-sm"
            />
            <button
              type="submit"
              disabled={state === 'sending'}
              className="rounded-full bg-[#6C5CE7] px-6 py-3 text-sm text-white disabled:opacity-50"
            >
              {state === 'sending' ? 'Sending...' : 'Send report'}
            </button>
            {state === 'error' && (
              <p className="text-sm text-red-300">Sorry, sending failed. Please try again.</p>
            )}
          </form>
        )}
      </main>
      <FooterReportForm page="/report-problem" />
    </div>
  );
}
