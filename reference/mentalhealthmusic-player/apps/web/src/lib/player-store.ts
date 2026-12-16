'use client';

// Player state: which generated sounds are playing, their volumes,
// the sleep timer, and what the visitor last played.

import { create } from 'zustand';
import { getEngine, type GeneratedSoundId } from './audio-engine';

export type MixerSound = { id: GeneratedSoundId; volume: number };

type PlayerState = {
  playing: MixerSound[];
  masterVolume: number;
  muted: boolean;
  loop: boolean;
  timerMinutes: number | null;
  timerEndsAt: number | null;
  lastPlayed: MixerSound[] | null;
  lastTrackSlug: string | null;
  play: (sounds: MixerSound[]) => void;
  toggleSound: (id: GeneratedSoundId) => void;
  setVolume: (id: GeneratedSoundId, v: number) => void;
  setMasterVolume: (v: number) => void;
  toggleMute: () => void;
  setLoop: (v: boolean) => void;
  stopAll: () => void;
  startTimer: (minutes: number) => void;
  cancelTimer: () => void;
  setLastTrack: (slug: string | null) => void;
};

const STORAGE_KEY = 'mhm-player-state';

function persist(state: PlayerState) {
  try {
    localStorage.setItem(
      STORAGE_KEY,
      JSON.stringify({
        playing: state.playing,
        masterVolume: state.masterVolume,
        lastPlayed: state.lastPlayed,
        lastTrackSlug: state.lastTrackSlug,
      })
    );
  } catch {
    /* storage unavailable */
  }
}

export const usePlayer = create<PlayerState>((set, get) => ({
  playing: [],
  masterVolume: 0.8,
  muted: false,
  loop: false,
  timerMinutes: null,
  timerEndsAt: null,
  lastPlayed: null,
  lastTrackSlug: null,

  play: (sounds) => {
    const engine = getEngine();
    engine.resume();
    const current = get().playing.map((s) => s.id);
    for (const id of current) {
      if (!sounds.find((s) => s.id === id)) engine.stop(id);
    }
    for (const s of sounds) engine.play(s.id, s.volume);
    set({ playing: sounds, lastPlayed: sounds });
    persist(get());
  },

  toggleSound: (id) => {
    const engine = getEngine();
    engine.resume();
    const playing = get().playing;
    if (playing.find((s) => s.id === id)) {
      engine.stop(id);
      const next = playing.filter((s) => s.id !== id);
      set({ playing: next });
      if (next.length) set({ lastPlayed: next });
    } else {
      engine.play(id, 0.5);
      const next = [...playing, { id, volume: 0.5 }];
      set({ playing: next, lastPlayed: next });
    }
    persist(get());
  },

  setVolume: (id, v) => {
    getEngine().setVoiceVolume(id, v);
    // keep the sound in the list even at 0 so the slider stays visible
    const exists = get().playing.find((s) => s.id === id);
    const next = exists
      ? get().playing.map((s) => (s.id === id ? { ...s, volume: v } : s))
      : [...get().playing, { id, volume: v }];
    set({ playing: next });
    if (next.length) set({ lastPlayed: next });
    persist(get());
  },

  setMasterVolume: (v) => {
    getEngine().setMasterVolume(get().muted ? 0 : v);
    set({ masterVolume: v });
    persist(get());
  },

  toggleMute: () => {
    const muted = !get().muted;
    getEngine().setMasterVolume(muted ? 0 : get().masterVolume);
    set({ muted });
  },

  setLoop: (v) => set({ loop: v }),

  stopAll: () => {
    getEngine().stopAll();
    set({ playing: [], timerMinutes: null, timerEndsAt: null });
    persist(get());
  },

  startTimer: (minutes) => {
    set({
      timerMinutes: minutes,
      timerEndsAt: performance.timeOrigin + performance.now() + minutes * 60000,
    });
    window.setTimeout(() => {
      getEngine().fadeOut(10, () => get().stopAll());
    }, minutes * 60000);
  },

  cancelTimer: () => set({ timerMinutes: null, timerEndsAt: null }),

  setLastTrack: (slug) => {
    set({ lastTrackSlug: slug });
    persist(get());
  },
}));
