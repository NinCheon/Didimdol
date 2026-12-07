/**
 * 미팅룸 엔진의 순수 규칙 — 방 안에 머물기 · 가구 피하기 · 앉을 자리 · 이름표 글자 · 피아노 음 계산
 */
import { describe, it, expect } from 'vitest';
import { clampToRoom, seatAt, labelText, ROOM, SEATS, OBSTACLES, SPAWN } from '../engine.js';
import { midi, freq, PROGRESSION, PATTERNS } from '../piano';

describe('미팅룸 엔진 규칙', () => {
  it('방 밖으로 나가지 않는다', () => {
    const p = clampToRoom(100, -100);
    expect(p.x).toBeLessThan(ROOM.hx);
    expect(p.z).toBeGreaterThan(-ROOM.hz);
  });

  it('가구 안으로 들어가지 않는다 (찻상 한가운데를 누르면 바깥으로 밀어낸다)', () => {
    const table = OBSTACLES[0];
    const p = clampToRoom(table.x, table.z);
    expect(Math.hypot(p.x - table.x, p.z - table.z)).toBeGreaterThanOrEqual(table.r);
  });

  it('처음 자리는 방 안 빈 곳이다', () => {
    for (const s of Object.values(SPAWN)) {
      expect(clampToRoom(s.x, s.z)).toEqual({ x: s.x, z: s.z });
    }
  });

  it('소파 자리 가까이 있으면 그 자리, 아니면 null', () => {
    expect(seatAt(SEATS.mentee.x + 0.1, SEATS.mentee.z)).toBe('mentee');
    expect(seatAt(SEATS.mentor.x, SEATS.mentor.z - 0.2)).toBe('mentor');
    expect(seatAt(0, 3)).toBeNull();
  });

  it('이름표는 제어 문자 없이 20자까지', () => {
    expect(labelText('  김\n멘토\t ')).toBe('김 멘토');
    expect(Array.from(labelText('가'.repeat(30)))).toHaveLength(20);
    expect(labelText(null)).toBe('');
  });
});

describe('피아노 선율 계산', () => {
  it('음 이름을 MIDI 번호와 주파수로 바꾼다', () => {
    expect(midi('C4')).toBe(60);
    expect(midi('A4')).toBe(69);
    expect(midi('F#3')).toBe(54);
    expect(freq(69)).toBeCloseTo(440);
    expect(freq(81)).toBeCloseTo(880);
  });

  it('화음 진행과 펼침 꼴이 서로 맞다 (네 음 화음, 쉼표 외의 칸은 화음 안의 음)', () => {
    expect(PROGRESSION).toHaveLength(4);
    for (const [bass, chord] of PROGRESSION) {
      expect(midi(bass)).toBeLessThan(Math.min(...chord.map(midi)));
      expect(chord).toHaveLength(4);
    }
    for (const p of PATTERNS) {
      expect(p).toHaveLength(8);
      p.forEach((i) => expect(i === null || (i >= 0 && i < 4)).toBe(true));
    }
  });
});
