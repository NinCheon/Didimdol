/**
 * 미팅룸 3D 엔진(engine.js)의 공개 표면 타입 — 화면 컴포넌트는 loadEngine.ts 의 MeetingEngine 계약으로만 쓴다
 */
export const ROOM: { hx: number; hz: number; wallH: number };
export const SEATS: Record<'mentee' | 'mentor', { x: number; z: number; face: number }>;
export const SPAWN: Record<'mentee' | 'mentor', { x: number; z: number }>;
export const ROLE_COLORS: Record<'mentee' | 'mentor', { body: string; foot: string; leaf: string }>;
export const OBSTACLES: Array<{ x: number; z: number; r: number }>;
export function clampToRoom(x: number, z: number): { x: number; z: number };
export function seatAt(x: number, z: number): 'mentee' | 'mentor' | null;
export function labelText(name: unknown): string;
export function create(container: HTMLElement, options?: Record<string, unknown>): import('./loadEngine').MeetingEngine;
export function supported(): boolean;
export const version: string;
