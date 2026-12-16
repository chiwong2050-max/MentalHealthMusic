// Procedural sound engine using the Web Audio API.
// Everything is generated in the browser — no external audio files needed.

export type GeneratedSoundId =
  | 'gentle-rain'
  | 'ocean-waves'
  | 'soft-wind'
  | 'fireplace'
  | 'brown-noise'
  | 'pink-noise'
  | 'gentle-chimes';

export const GENERATED_SOUNDS: {
  id: GeneratedSoundId;
  title: string;
  mood: string;
}[] = [
  { id: 'gentle-rain', title: 'Gentle Rain', mood: 'rain' },
  { id: 'ocean-waves', title: 'Ocean Waves', mood: 'ocean' },
  { id: 'soft-wind', title: 'Soft Wind', mood: 'nature' },
  { id: 'fireplace', title: 'Fireplace', mood: 'nature' },
  { id: 'brown-noise', title: 'Soft Brown Noise', mood: 'sleep' },
  { id: 'pink-noise', title: 'Soft Pink Noise', mood: 'focus' },
  { id: 'gentle-chimes', title: 'Gentle Chimes', mood: 'gratitude' },
];

type Voice = {
  nodes: AudioNode[];
  gain: GainNode;
  stop: () => void;
};

function makeNoiseBuffer(ctx: AudioContext, brown: boolean): AudioBuffer {
  const len = ctx.sampleRate * 4;
  const buffer = ctx.createBuffer(1, len, ctx.sampleRate);
  const data = buffer.getChannelData(0);
  let last = 0;
  for (let i = 0; i < len; i++) {
    const white = Math.random() * 2 - 1;
    if (brown) {
      last = (last + 0.02 * white) / 1.02;
      data[i] = last * 3.5;
    } else {
      data[i] = white;
    }
  }
  return buffer;
}

export class SoundEngine {
  private ctx: AudioContext | null = null;
  private master: GainNode | null = null;
  private voices = new Map<string, Voice>();

  private ensureCtx(): AudioContext {
    if (!this.ctx) {
      const Ctor =
        window.AudioContext ||
        (window as unknown as { webkitAudioContext: typeof AudioContext }).webkitAudioContext;
      this.ctx = new Ctor();
      this.master = this.ctx.createGain();
      this.master.gain.value = 0.8;
      this.master.connect(this.ctx.destination);
    }
    return this.ctx;
  }

  getMasterGain(): GainNode | null {
    return this.master;
  }

  async resume() {
    const ctx = this.ensureCtx();
    if (ctx.state === 'suspended') await ctx.resume();
  }

  setMasterVolume(v: number) {
    if (this.master && this.ctx) {
      this.master.gain.setTargetAtTime(v, this.ctx.currentTime, 0.05);
    }
  }

  /** Smoothly fade the master volume to 0 over the given seconds. */
  fadeOut(seconds: number, onDone: () => void) {
    if (!this.master || !this.ctx) {
      onDone();
      return;
    }
    const g = this.master.gain;
    g.cancelScheduledValues(this.ctx.currentTime);
    g.setValueAtTime(g.value, this.ctx.currentTime);
    g.linearRampToValueAtTime(0, this.ctx.currentTime + seconds);
    window.setTimeout(onDone, seconds * 1000);
  }

  isPlaying(id: string): boolean {
    return this.voices.has(id);
  }

  async play(id: GeneratedSoundId, volume = 0.5) {
    const ctx = this.ensureCtx();
    await this.resume();
    if (this.voices.has(id)) {
      this.setVoiceVolume(id, volume);
      return;
    }
    const gain = ctx.createGain();
    gain.gain.value = 0;
    gain.connect(this.master!);
    const voice = this.buildVoice(ctx, id, gain);
    gain.gain.setTargetAtTime(volume, ctx.currentTime, 0.4);
    this.voices.set(id, voice);
  }

  setVoiceVolume(id: string, volume: number) {
    const voice = this.voices.get(id);
    if (voice && this.ctx) {
      voice.gain.gain.setTargetAtTime(volume, this.ctx.currentTime, 0.1);
    }
  }

  stop(id: string) {
    const voice = this.voices.get(id);
    if (voice) {
      const { gain } = voice;
      if (this.ctx) gain.gain.setTargetAtTime(0, this.ctx.currentTime, 0.2);
      window.setTimeout(() => voice.stop(), 400);
      this.voices.delete(id);
    }
  }

  stopAll() {
    for (const id of Array.from(this.voices.keys())) this.stop(id);
  }

  private buildVoice(ctx: AudioContext, id: string, gain: GainNode): Voice {
    const nodes: AudioNode[] = [];
    const timers: number[] = [];
    const track = (n: AudioNode) => {
      nodes.push(n);
      return n;
    };

    const noiseSource = (brown: boolean, filterType: BiquadFilterType, freq: number, q = 0.7) => {
      const src = track(ctx.createBufferSource());
      src.buffer = makeNoiseBuffer(ctx, brown);
      src.loop = true;
      const filter = track(ctx.createBiquadFilter());
      filter.type = filterType;
      filter.frequency.value = freq;
      filter.Q.value = q;
      src.connect(filter);
      filter.connect(gain);
      src.start();
      return { src, filter };
    };

    if (id === 'gentle-rain') {
      const { filter } = noiseSource(false, 'bandpass', 1400, 0.4);
      // Slow amplitude wobble for a natural feel
      const lfo = track(ctx.createOscillator());
      const lfoGain = track(ctx.createGain());
      lfo.frequency.value = 0.2;
      lfoGain.gain.value = 250;
      lfo.connect(lfoGain);
      lfoGain.connect(filter.frequency);
      lfo.start();
    } else if (id === 'ocean-waves') {
      const { filter } = noiseSource(false, 'lowpass', 600, 0.5);
      const lfo = track(ctx.createOscillator());
      const lfoGain = track(ctx.createGain());
      lfo.frequency.value = 0.09;
      lfoGain.gain.value = 400;
      lfo.connect(lfoGain);
      lfoGain.connect(filter.frequency);
      lfo.start();
      const swell = track(ctx.createOscillator());
      const swellGain = track(ctx.createGain());
      swell.frequency.value = 0.09;
      swellGain.gain.value = 0.35;
      swell.connect(swellGain);
      swellGain.connect(gain.gain);
      swell.start();
    } else if (id === 'soft-wind') {
      const { filter } = noiseSource(false, 'bandpass', 500, 0.3);
      const lfo = track(ctx.createOscillator());
      const lfoGain = track(ctx.createGain());
      lfo.frequency.value = 0.13;
      lfoGain.gain.value = 300;
      lfo.connect(lfoGain);
      lfoGain.connect(filter.frequency);
      lfo.start();
    } else if (id === 'fireplace') {
      noiseSource(false, 'lowpass', 400, 0.6);
      // Random crackles
      const crackle = () => {
        if (!this.voices.has(id)) return;
        const c = ctx.createOscillator();
        const cg = ctx.createGain();
        c.type = 'triangle';
        c.frequency.value = 90 + Math.random() * 500;
        cg.gain.value = 0;
        c.connect(cg);
        cg.connect(gain);
        const t = ctx.currentTime;
        cg.gain.setValueAtTime(0.12 * Math.random(), t);
        cg.gain.exponentialRampToValueAtTime(0.0001, t + 0.06);
        c.start(t);
        c.stop(t + 0.08);
        timers.push(window.setTimeout(crackle, 120 + Math.random() * 900));
      };
      crackle();
    } else if (id === 'brown-noise') {
      noiseSource(true, 'lowpass', 900, 0.5);
    } else if (id === 'pink-noise') {
      // Approximate pink noise: white noise through gentle lowpass
      noiseSource(false, 'lowpass', 1200, 0.4);
    } else if (id === 'gentle-chimes') {
      const notes = [523.25, 587.33, 659.25, 783.99, 880.0];
      const strike = () => {
        if (!this.voices.has(id)) return;
        const f = notes[Math.floor(Math.random() * notes.length)];
        const o = ctx.createOscillator();
        const og = ctx.createGain();
        o.type = 'sine';
        o.frequency.value = f;
        og.gain.value = 0;
        o.connect(og);
        og.connect(gain);
        const t = ctx.currentTime;
        og.gain.setValueAtTime(0.0001, t);
        og.gain.exponentialRampToValueAtTime(0.18, t + 0.02);
        og.gain.exponentialRampToValueAtTime(0.0001, t + 3.5);
        o.start(t);
        o.stop(t + 3.6);
        timers.push(window.setTimeout(strike, 1500 + Math.random() * 3500));
      };
      strike();
    }

    return {
      nodes,
      gain,
      stop: () => {
        timers.forEach((t) => window.clearTimeout(t));
        for (const n of nodes) {
          try {
            if ('stop' in n && typeof (n as OscillatorNode).stop === 'function') {
              (n as OscillatorNode).stop();
            }
            n.disconnect();
          } catch {
            /* already stopped */
          }
        }
        try {
          gain.disconnect();
        } catch {
          /* noop */
        }
      },
    };
  }
}

let engine: SoundEngine | null = null;
export function getEngine(): SoundEngine {
  if (!engine) engine = new SoundEngine();
  return engine;
}
