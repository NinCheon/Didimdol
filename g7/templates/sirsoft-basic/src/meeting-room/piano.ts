/**
 * 미팅룸 피아노 선율 — 음원 파일 없이 브라우저에서 만든다 (저작권·외부 요청 없음)
 *
 * 느린 박자(분당 60박 안팎)로 Cmaj7 → Am7 → Fmaj7 → G6sus 를 돌며, 왼손은 마디 첫 박의 낮은 음,
 * 오른손은 화음을 천천히 펼쳐 친다. 가끔 펜타토닉 음 하나를 위에 얹어 같은 마디도 매번 조금씩 다르게 들린다.
 * 소리는 배음 몇 개를 더한 뒤 천천히 사라지게 하고, 만든 잔향(합성 임펄스)을 살짝 섞어 방 안에서 치는 느낌을 낸다.
 *
 * 자동 재생하지 않는다 — 사용자가 「피아노 선율 켜기」를 눌렀을 때만 시작한다(브라우저 정책과 배려).
 */

export interface Piano {
  /** 0~1 */
  setVolume(volume: number): void;
  stop(): void;
}

/** 음 이름 → MIDI 번호 (C4 = 60) */
const NOTE: Record<string, number> = { C: 0, D: 2, E: 4, F: 5, G: 7, A: 9, B: 11 };
export function midi(name: string): number {
  const m = /^([A-G])(#|b)?(\d)$/.exec(name);
  if (!m) throw new Error(`bad note ${name}`);
  return 12 * (Number(m[3]) + 1) + NOTE[m[1]] + (m[2] === '#' ? 1 : m[2] === 'b' ? -1 : 0);
}
export const freq = (n: number) => 440 * Math.pow(2, (n - 69) / 12);

/** 화음 진행 — [왼손 낮은 음, 오른손 화음 음들] */
export const PROGRESSION: Array<[string, string[]]> = [
  ['C3', ['E4', 'G4', 'B4', 'D5']],
  ['A2', ['C4', 'E4', 'G4', 'B4']],
  ['F2', ['A3', 'C4', 'E4', 'G4']],
  ['G2', ['D4', 'F4', 'A4', 'C5']],
];
const MELODY = ['C5', 'D5', 'E5', 'G5', 'A5'].map(midi);

/** 오른손 펼침 순서 (한 마디 8분음표 여덟 칸 — null 은 쉼) */
export const PATTERNS: Array<Array<number | null>> = [
  [0, 1, 2, 3, 2, 1, null, 1],
  [0, 2, 1, 3, null, 2, 1, null],
  [0, 1, 3, 2, 1, null, 2, null],
];

export function startPiano(volume = 0.5): Piano | null {
  const Ctx = (window as any).AudioContext || (window as any).webkitAudioContext;
  if (!Ctx) return null;
  const ctx: AudioContext = new Ctx();

  const master = ctx.createGain();
  master.gain.value = 0;
  master.gain.linearRampToValueAtTime(Math.max(0, Math.min(1, volume)) * 0.8, ctx.currentTime + 2);
  const tone = ctx.createBiquadFilter();
  tone.type = 'lowpass';
  tone.frequency.value = 3200;
  tone.connect(master);
  master.connect(ctx.destination);

  // 잔향 — 서서히 줄어드는 잡음으로 임펄스를 만든다
  const reverb = ctx.createConvolver();
  const len = Math.floor(ctx.sampleRate * 3.2);
  const impulse = ctx.createBuffer(2, len, ctx.sampleRate);
  for (let ch = 0; ch < 2; ch++) {
    const d = impulse.getChannelData(ch);
    for (let i = 0; i < len; i++) d[i] = (Math.random() * 2 - 1) * Math.pow(1 - i / len, 2.6);
  }
  reverb.buffer = impulse;
  const wet = ctx.createGain();
  wet.gain.value = 0.32;
  reverb.connect(wet).connect(tone);
  const dry = ctx.createGain();
  dry.gain.value = 0.85;
  dry.connect(tone);
  dry.connect(reverb);

  /** 피아노 음 하나 — 배음을 더하고, 높은 배음부터 먼저 사라진다 */
  const strike = (note: number, at: number, velocity: number, length = 3.2) => {
    const f = freq(note);
    const env = ctx.createGain();
    env.gain.setValueAtTime(0, at);
    env.gain.linearRampToValueAtTime(velocity, at + 0.006);
    env.gain.exponentialRampToValueAtTime(velocity * 0.35, at + 0.5);
    env.gain.exponentialRampToValueAtTime(0.0008, at + length);
    const bright = ctx.createBiquadFilter();
    bright.type = 'lowpass';
    bright.frequency.setValueAtTime(Math.min(9000, f * 9), at);
    bright.frequency.exponentialRampToValueAtTime(Math.max(400, f * 2.2), at + length * 0.7);
    env.connect(bright).connect(dry);
    const partials: Array<[number, number]> = [[1, 1], [2, 0.42], [3, 0.2], [4, 0.1], [5.02, 0.05]];
    for (const [mult, gain] of partials) {
      const osc = ctx.createOscillator();
      osc.type = 'sine';
      osc.frequency.value = f * mult * (1 + (mult - 1) * 0.0007); // 현의 미세한 비조화
      const g = ctx.createGain();
      g.gain.value = gain;
      osc.connect(g).connect(env);
      osc.start(at);
      osc.stop(at + length + 0.1);
    }
  };

  const BEAT = 1.0; // 초 — 분당 60박
  const EIGHTH = BEAT / 2;
  let bar = 0;
  let nextBarAt = ctx.currentTime + 0.3;
  let timer = 0;
  let stopped = false;

  const scheduleBar = (at: number) => {
    const [bass, chord] = PROGRESSION[bar % PROGRESSION.length];
    const notes = chord.map(midi);
    strike(midi(bass), at, 0.32, 4.6);
    strike(midi(bass) + 12, at + 0.02, 0.12, 4.0); // 옥타브를 살짝 겹쳐 울림을 채운다
    const pattern = PATTERNS[Math.floor(Math.random() * PATTERNS.length)];
    pattern.forEach((idx, i) => {
      if (idx === null) return;
      const human = (Math.random() - 0.5) * 0.025; // 사람이 치는 듯한 미세한 어긋남
      strike(notes[idx], at + i * EIGHTH + human, 0.11 + Math.random() * 0.05, 3.0);
    });
    // 두 마디에 한 번쯤 위에 멜로디 한 음
    if (Math.random() < 0.55) {
      const note = MELODY[Math.floor(Math.random() * MELODY.length)];
      strike(note, at + BEAT * (Math.random() < 0.5 ? 1.5 : 2.5), 0.13, 3.6);
    }
    bar++;
  };

  const tick = () => {
    if (stopped) return;
    // 1.5초 앞까지 미리 예약한다 (탭이 가려져 타이머가 늦어져도 끊기지 않게)
    while (nextBarAt < ctx.currentTime + 1.5) {
      scheduleBar(nextBarAt);
      nextBarAt += BEAT * 4;
    }
    timer = window.setTimeout(tick, 400);
  };
  tick();

  return {
    setVolume(v) {
      const vol = Math.max(0, Math.min(1, v)) * 0.8;
      master.gain.cancelScheduledValues(ctx.currentTime);
      master.gain.setTargetAtTime(vol, ctx.currentTime, 0.2);
    },
    stop() {
      stopped = true;
      window.clearTimeout(timer);
      try {
        master.gain.cancelScheduledValues(ctx.currentTime);
        master.gain.setValueAtTime(master.gain.value, ctx.currentTime);
        master.gain.linearRampToValueAtTime(0, ctx.currentTime + 0.8);
        window.setTimeout(() => ctx.close().catch(() => {}), 900);
      } catch {
        ctx.close().catch(() => {});
      }
    },
  };
}
