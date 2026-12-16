'use client';

// Bottom persistent player: play/pause/stop, volume, mute, sleep timer,
// loop, and the sound mixer for generated sounds.

import { useEffect, useState } from 'react';
import {
  Play,
  Pause,
  Square,
  Volume2,
  VolumeX,
  Timer,
  Repeat,
  SlidersHorizontal,
  X,
} from 'lucide-react';
import { usePlayer } from '@/lib/player-store';
import { GENERATED_SOUNDS } from '@/lib/audio-engine';
import { SLEEP_TIMER_OPTIONS } from '@/lib/config';

export default function PlayerBar() {
  const {
    playing,
    masterVolume,
    muted,
    loop,
    timerMinutes,
    toggleSound,
    setVolume,
    setMasterVolume,
    toggleMute,
    setLoop,
    stopAll,
    startTimer,
    cancelTimer,
  } = usePlayer();
  const [showMixer, setShowMixer] = useState(false);
  const [showTimer, setShowTimer] = useState(false);
  const [showKeys, setShowKeys] = useState(false);

  const isPlaying = playing.length > 0;

  // Keyboard shortcuts
  useEffect(() => {
    function onKey(e: KeyboardEvent) {
      if (e.target instanceof HTMLInputElement || e.target instanceof HTMLTextAreaElement) return;
      if (e.code === 'Space') {
        e.preventDefault();
        if (isPlaying) {
          stopAll();
        } else {
          usePlayer
            .getState()
            .play(usePlayer.getState().lastPlayed || [{ id: 'gentle-rain', volume: 0.5 }]);
        }
      }
      if (e.key === 'm') toggleMute();
      if (e.key === 's') stopAll();
      if (e.key === '?') setShowKeys((v) => !v);
    }
    window.addEventListener('keydown', onKey);
    return () => window.removeEventListener('keydown', onKey);
  }, [isPlaying, stopAll, toggleMute]);

  // Media Session (lock screen controls)
  useEffect(() => {
    if ('mediaSession' in navigator) {
      navigator.mediaSession.metadata = new MediaMetadata({
        title: isPlaying
          ? playing.map((s) => GENERATED_SOUNDS.find((g) => g.id === s.id)?.title).join(' + ')
          : 'Silence',
        artist: 'Mental Health Music',
        album: 'Generated sounds',
      });
      navigator.mediaSession.setActionHandler('play', () =>
        usePlayer
          .getState()
          .play(usePlayer.getState().lastPlayed || [{ id: 'gentle-rain', volume: 0.5 }])
      );
      navigator.mediaSession.setActionHandler('pause', () => stopAll());
      navigator.mediaSession.setActionHandler('stop', () => stopAll());
    }
  }, [playing, isPlaying, stopAll]);

  return (
    <>
      {showMixer && (
        <div className="fixed bottom-20 left-0 right-0 z-40 mx-auto max-w-5xl px-4">
          <div className="rounded-2xl border border-white/15 bg-[#1D1B38] p-4 shadow-xl">
            <div className="mb-3 flex items-center justify-between">
              <h3 className="flex items-center gap-2 text-sm font-semibold">
                <SlidersHorizontal size={16} /> Sound mixer
              </h3>
              <button onClick={() => setShowMixer(false)} aria-label="Close mixer">
                <X size={18} />
              </button>
            </div>
            <div className="grid gap-3 sm:grid-cols-2">
              {GENERATED_SOUNDS.map((s) => {
                const current = playing.find((p) => p.id === s.id);
                return (
                  <div key={s.id} className="flex items-center gap-3">
                    <button
                      onClick={() => toggleSound(s.id)}
                      className={`w-28 shrink-0 rounded-lg px-2 py-1.5 text-left text-xs ${current ? 'bg-[#6C5CE7] text-white' : 'border border-white/20 text-[#C9C3E3]'}`}
                    >
                      {s.title}
                    </button>
                    <input
                      type="range"
                      min={0}
                      max={1}
                      step={0.01}
                      value={current?.volume ?? 0}
                      onChange={(e) => setVolume(s.id, Number(e.target.value))}
                      className="flex-1 accent-[#A29BFE]"
                      aria-label={`${s.title} volume`}
                    />
                  </div>
                );
              })}
            </div>
          </div>
        </div>
      )}

      {showTimer && (
        <div className="fixed bottom-20 left-0 right-0 z-40 mx-auto max-w-5xl px-4">
          <div className="rounded-2xl border border-white/15 bg-[#1D1B38] p-4 shadow-xl">
            <div className="mb-3 flex items-center justify-between">
              <h3 className="flex items-center gap-2 text-sm font-semibold">
                <Timer size={16} /> Sleep timer
              </h3>
              <button onClick={() => setShowTimer(false)} aria-label="Close timer">
                <X size={18} />
              </button>
            </div>
            <div className="flex flex-wrap gap-2">
              {SLEEP_TIMER_OPTIONS.map((m) => (
                <button
                  key={m}
                  onClick={() => {
                    startTimer(m);
                    setShowTimer(false);
                  }}
                  className="rounded-lg border border-white/25 px-4 py-2 text-sm hover:bg-white/10"
                >
                  {m} min
                </button>
              ))}
              {timerMinutes && (
                <button
                  onClick={() => {
                    cancelTimer();
                    setShowTimer(false);
                  }}
                  className="rounded-lg bg-[#6C5CE7] px-4 py-2 text-sm"
                >
                  Cancel {timerMinutes} min timer
                </button>
              )}
            </div>
            <p className="mt-2 text-xs text-[#8F89AD]">
              The sound fades out gently over the last 10 seconds.
            </p>
          </div>
        </div>
      )}

      {showKeys && (
        <div className="fixed bottom-20 left-0 right-0 z-40 mx-auto max-w-5xl px-4">
          <div className="rounded-2xl border border-white/15 bg-[#1D1B38] p-4 text-sm shadow-xl">
            <div className="mb-2 flex items-center justify-between">
              <h3 className="font-semibold">Keyboard shortcuts</h3>
              <button onClick={() => setShowKeys(false)} aria-label="Close shortcuts">
                <X size={18} />
              </button>
            </div>
            <ul className="grid gap-1 text-[#C9C3E3] sm:grid-cols-2">
              <li>
                <kbd className="rounded bg-white/10 px-1.5">Space</kbd> Play / stop
              </li>
              <li>
                <kbd className="rounded bg-white/10 px-1.5">M</kbd> Mute
              </li>
              <li>
                <kbd className="rounded bg-white/10 px-1.5">S</kbd> Stop
              </li>
              <li>
                <kbd className="rounded bg-white/10 px-1.5">?</kbd> Show this list
              </li>
            </ul>
          </div>
        </div>
      )}

      <div className="fixed bottom-0 left-0 right-0 z-50 border-t border-white/10 bg-[#1D1B38]/95 backdrop-blur">
        <div className="mx-auto flex max-w-5xl items-center gap-3 px-4 py-3">
          <button
            onClick={() =>
              isPlaying
                ? stopAll()
                : usePlayer
                    .getState()
                    .play(usePlayer.getState().lastPlayed || [{ id: 'gentle-rain', volume: 0.5 }])
            }
            className="flex h-11 w-11 items-center justify-center rounded-full bg-[#6C5CE7] text-white"
            aria-label={isPlaying ? 'Pause' : 'Play'}
          >
            {isPlaying ? <Pause size={20} /> : <Play size={20} />}
          </button>
          <button
            onClick={stopAll}
            className="flex h-9 w-9 items-center justify-center rounded-full border border-white/20"
            aria-label="Stop"
          >
            <Square size={14} />
          </button>
          <div className="hidden min-w-0 flex-1 sm:block">
            <p className="truncate text-sm">
              {isPlaying
                ? playing.map((s) => GENERATED_SOUNDS.find((g) => g.id === s.id)?.title).join(' + ')
                : 'Nothing playing'}
            </p>
          </div>
          <div className="ml-auto flex items-center gap-2">
            <button onClick={toggleMute} aria-label={muted ? 'Unmute' : 'Mute'} className="p-2">
              {muted ? <VolumeX size={18} /> : <Volume2 size={18} />}
            </button>
            <input
              type="range"
              min={0}
              max={1}
              step={0.01}
              value={muted ? 0 : masterVolume}
              onChange={(e) => setMasterVolume(Number(e.target.value))}
              className="hidden w-24 accent-[#A29BFE] sm:block"
              aria-label="Master volume"
            />
            <button
              onClick={() => setLoop(!loop)}
              className={`p-2 ${loop ? 'text-[#A29BFE]' : 'text-[#8F89AD]'}`}
              aria-label="Loop"
            >
              <Repeat size={18} />
            </button>
            <button
              onClick={() => {
                setShowTimer(!showTimer);
                setShowMixer(false);
              }}
              className={`p-2 ${timerMinutes ? 'text-[#A29BFE]' : ''}`}
              aria-label="Sleep timer"
            >
              <Timer size={18} />
            </button>
            <button
              onClick={() => {
                setShowMixer(!showMixer);
                setShowTimer(false);
              }}
              className="p-2"
              aria-label="Sound mixer"
            >
              <SlidersHorizontal size={18} />
            </button>
            <button
              onClick={() => setShowKeys(!showKeys)}
              className="p-2 text-xs"
              aria-label="Keyboard shortcuts"
            >
              ?
            </button>
          </div>
        </div>
      </div>
      <div className="h-20" />
    </>
  );
}
