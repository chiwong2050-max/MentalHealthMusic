'use client';

// Embeddable player page: no header, no footer, works inside an iframe.
// See docs/MIGRATION.md for how to embed it.

import { Play, Pause, Square, Volume2, VolumeX } from 'lucide-react';
import { usePlayer } from '@/lib/player-store';
import { GENERATED_SOUNDS } from '@/lib/audio-engine';
import { siteTagline } from '@/lib/config';

export default function EmbedPage() {
  const { playing, masterVolume, muted, play, stopAll, setMasterVolume, toggleMute } = usePlayer();
  const isPlaying = playing.length > 0;

  return (
    <div className="flex min-h-screen flex-col bg-gradient-to-b from-[#1A1836] to-[#0F0E1E] p-4">
      <h1 className="text-lg font-semibold">{siteTagline}</h1>
      <p className="text-xs text-[#8F89AD]">Free calm sounds · not medical advice</p>

      <div className="mt-4 grid grid-cols-2 gap-2">
        {GENERATED_SOUNDS.map((s) => {
          const active = playing.find((p) => p.id === s.id);
          return (
            <button
              key={s.id}
              onClick={() => usePlayer.getState().toggleSound(s.id)}
              className={`rounded-xl px-3 py-2 text-left text-xs ${active ? 'bg-[#6C5CE7]' : 'border border-white/20'}`}
            >
              {s.title}
            </button>
          );
        })}
      </div>

      <div className="mt-auto flex items-center gap-3 pt-4">
        <button
          onClick={() =>
            isPlaying
              ? stopAll()
              : play(usePlayer.getState().lastPlayed || [{ id: 'gentle-rain', volume: 0.5 }])
          }
          className="flex h-10 w-10 items-center justify-center rounded-full bg-[#6C5CE7] text-white"
          aria-label={isPlaying ? 'Pause' : 'Play'}
        >
          {isPlaying ? <Pause size={18} /> : <Play size={18} />}
        </button>
        <button
          onClick={stopAll}
          className="flex h-8 w-8 items-center justify-center rounded-full border border-white/20"
          aria-label="Stop"
        >
          <Square size={12} />
        </button>
        <button onClick={toggleMute} aria-label={muted ? 'Unmute' : 'Mute'} className="p-2">
          {muted ? <VolumeX size={16} /> : <Volume2 size={16} />}
        </button>
        <input
          type="range"
          min={0}
          max={1}
          step={0.01}
          value={muted ? 0 : masterVolume}
          onChange={(e) => setMasterVolume(Number(e.target.value))}
          className="flex-1 accent-[#A29BFE]"
          aria-label="Volume"
        />
      </div>
    </div>
  );
}
