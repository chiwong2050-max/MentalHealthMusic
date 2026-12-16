'use client';

import { useState } from 'react';
import Header from '@/components/Header';
import FooterReportForm from '@/components/FooterReportForm';

const PHASES = [
  { name: 'Breathe in', seconds: 4 },
  { name: 'Hold', seconds: 4 },
  { name: 'Breathe out', seconds: 6 },
];

export default function BreathingPage() {
  const [running, setRunning] = useState(false);
  const [phaseIndex, setPhaseIndex] = useState(0);
  const [secondsLeft, setSecondsLeft] = useState(PHASES[0].seconds);
  const [reducedMotion, setReducedMotion] = useState(false);

  function start() {
    setRunning(true);
    setPhaseIndex(0);
    setSecondsLeft(PHASES[0].seconds);
  }

  function stop() {
    setRunning(false);
  }

  if (running) {
    const timer = setTimeout(() => {
      if (secondsLeft > 1) {
        setSecondsLeft(secondsLeft - 1);
      } else {
        const next = (phaseIndex + 1) % PHASES.length;
        setPhaseIndex(next);
        setSecondsLeft(PHASES[next].seconds);
      }
    }, 1000);
    void timer;
  }

  const phase = PHASES[phaseIndex];
  const scale = phase.name === 'Breathe in' ? 1.3 : phase.name === 'Hold' ? 1.3 : 1;

  return (
    <div className="min-h-screen bg-[#141327]">
      <Header />
      <main className="mx-auto max-w-3xl px-4 pb-10 pt-10 text-center">
        <h1 className="text-3xl font-semibold">Breathing helper</h1>
        <p className="mt-2 text-[#C9C3E3]">
          A simple rhythm: breathe in for 4, hold for 4, breathe out for 6. Follow the circle.
        </p>

        <label className="mt-4 inline-flex items-center gap-2 text-sm">
          <input
            type="checkbox"
            checked={reducedMotion}
            onChange={(e) => setReducedMotion(e.target.checked)}
          />
          Reduce motion
        </label>

        <div className="mt-10 flex items-center justify-center">
          <div
            className="flex items-center justify-center rounded-full bg-[#6C5CE7]/30 border-2 border-[#A29BFE] transition-transform"
            style={{
              width: 200,
              height: 200,
              transform: running && !reducedMotion ? `scale(${scale})` : 'scale(1)',
              transitionDuration: `${phase.seconds * 1000}ms`,
            }}
          >
            <div>
              <p className="text-lg font-medium">{running ? phase.name : 'Ready?'}</p>
              {running && <p className="text-3xl font-semibold">{secondsLeft}</p>}
            </div>
          </div>
        </div>

        <div className="mt-8">
          {running ? (
            <button
              onClick={stop}
              className="rounded-full border border-white/25 px-8 py-3 hover:bg-white/10"
            >
              Stop
            </button>
          ) : (
            <button
              onClick={start}
              className="rounded-full bg-[#6C5CE7] px-8 py-3 text-white hover:bg-[#7D6FF0]"
            >
              Start breathing
            </button>
          )}
        </div>

        <div className="mt-10 text-left text-sm text-[#C9C3E3]">
          <h2 className="font-semibold text-white">How it works</h2>
          <ol className="mt-2 list-decimal space-y-1 pl-5">
            <li>Breathe in gently through your nose for a count of 4.</li>
            <li>Hold your breath softly for a count of 4.</li>
            <li>Breathe out slowly through your mouth for a count of 6.</li>
            <li>Repeat for a few minutes, for as long as it feels helpful.</li>
          </ol>
        </div>
      </main>
      <FooterReportForm page="/breathing" />
    </div>
  );
}
