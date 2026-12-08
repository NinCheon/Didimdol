/**
 * MeetingRoom — 디딤돌 멘토링 미팅룸
 *
 * 멘토링 게시판 질문 글에서 정한 시간에 멘티와 멘토 두 사람만 들어오는 작은 3D 상담실.
 * 장면은 따로 빌드한 엔진(meeting-room-engine)이 그리고, 이 컴포넌트는 입장 확인·채팅·피아노 선율·상태 안내를 맡는다.
 *
 * - 입장: GET {endpoint}/{postId}/room/enter — 참여자가 아니거나 열린 시간이 아니면 안내만 보여 준다.
 * - 신호: 2초마다 POST .../sync 로 내 아바타 위치를 보내고, 상대 위치와 새 메시지를 받는다(실시간 서버 없이 동작).
 * - 채팅: POST .../messages. 대화는 두 사람만 읽는다.
 * - 피아노: 음원 파일 없이 브라우저가 만든다. 자동 재생하지 않고 「피아노 선율 켜기」를 눌렀을 때만 시작한다.
 * - WebGL 이 없거나 엔진을 못 불러오면 채팅만 쓰는 간단한 미팅룸으로 대신 보여 준다.
 *
 * @example
 * { "type": "composite", "name": "MeetingRoom", "props": { "postId": "{{route.id}}" } }
 */
import React, { useCallback, useEffect, useRef, useState } from 'react';
import { Div } from '../basic/Div';
import { Span } from '../basic/Span';
import { Button } from '../basic/Button';
import { P } from '../basic/P';
import { H2 } from '../basic/H2';
import { Textarea } from '../basic/Textarea';
import { Input } from '../basic/Input';
import { I } from '../basic/I';
import type { EditorAttrs } from '../../types';
import { loadEngine, type MeetingEngine } from '../../meeting-room/loadEngine';
import { startPiano, type Piano } from '../../meeting-room/piano';

const G7Core = () => (window as any).G7Core;
const t = (key: string, params?: Record<string, string | number>) => G7Core()?.t?.(`didimdol.room.${key}`, params) ?? key;
const Ico = ({ name, className = '' }: { name: string; className?: string }) => <I className={`fa-solid ${name} ${className}`} aria-hidden="true" />;

export type MeetingRole = 'mentee' | 'mentor';

export interface MeetingMessage {
  id: number;
  body: string;
  mine: boolean;
  sender_role: MeetingRole;
  sender_name: string;
  time_label: string;
}

export interface MeetingEnterInfo {
  room_id: number;
  post_id: number;
  me: { role: MeetingRole; name: string };
  /** 멘토가 아직 들어오지 않았으면 name 이 null — 들어오면 신호가 이름을 실어 온다 */
  peer: { role: MeetingRole; name: string | null };
  scheduled_label: string | null;
}

export interface MeetingRoomProps {
  /** 멘토링 질문 글 번호 (route.id) */
  postId?: string | number;
  /** 나가기 버튼이 돌아갈 주소 (기본: 질문 글) */
  backPath?: string;
  /** 미팅룸 API 기본 주소 */
  endpoint?: string;
  /** 신호 간격(ms) — 테스트용 */
  syncInterval?: number;
  className?: string;
  id?: string;
  editorAttrs?: EditorAttrs;
}

const DEFAULT_ENDPOINT = '/api/modules/sirsoft-jobfit/mentoring/posts';
const MAX_LENGTH = 500;
const MAX_MESSAGES = 300;

function prefersReducedMotion(): boolean {
  try {
    return window.matchMedia('(prefers-reduced-motion: reduce)').matches;
  } catch {
    return false;
  }
}

/** 실패 응답 → 화면 문구 (서버가 준 다국어 문구를 우선) */
function errorText(e: any, fallback: string): string {
  const status = e?.response?.status;
  if (status === 429) return t('too_many');
  return e?.response?.data?.message ?? fallback;
}

export const MeetingRoom: React.FC<MeetingRoomProps> = ({
  postId,
  backPath,
  endpoint = DEFAULT_ENDPOINT,
  syncInterval = 2000,
  className = '',
  id,
  editorAttrs,
}) => {
  const base = `${endpoint}/${encodeURIComponent(String(postId ?? ''))}/room`;
  const back = backPath ?? `/mentoring/${postId ?? ''}`;

  const [phase, setPhase] = useState<'loading' | 'ready' | 'denied'>('loading');
  const [deniedText, setDeniedText] = useState('');
  const [info, setInfo] = useState<MeetingEnterInfo | null>(null);
  const [mode, setMode] = useState<'loading' | '3d' | 'simple'>('loading');
  const [messages, setMessages] = useState<MeetingMessage[]>([]);
  const [peerOnline, setPeerOnline] = useState(false);
  const [ended, setEnded] = useState(false);
  const [draft, setDraft] = useState('');
  const [sending, setSending] = useState(false);
  const [sendError, setSendError] = useState<string | null>(null);
  const [pianoOn, setPianoOn] = useState(false);
  const [volume, setVolume] = useState(0.5);

  const stageRef = useRef<HTMLDivElement | null>(null);
  const engineRef = useRef<MeetingEngine | null>(null);
  const pianoRef = useRef<Piano | null>(null);
  const lastIdRef = useRef(0);
  const listRef = useRef<HTMLDivElement | null>(null);
  const infoRef = useRef<MeetingEnterInfo | null>(null);
  infoRef.current = info;

  const appendMessages = useCallback((incoming: MeetingMessage[]) => {
    if (!Array.isArray(incoming) || incoming.length === 0) return;
    setMessages((prev) => {
      const seen = new Set(prev.map((m) => m.id));
      const merged = [...prev, ...incoming.filter((m) => m && typeof m.id === 'number' && !seen.has(m.id))];
      merged.sort((a, b) => a.id - b.id);
      return merged.slice(-MAX_MESSAGES);
    });
    lastIdRef.current = Math.max(lastIdRef.current, ...incoming.map((m) => (typeof m?.id === 'number' ? m.id : 0)));
  }, []);

  // 입장 확인
  useEffect(() => {
    let alive = true;
    setPhase('loading');
    G7Core()?.api?.get?.(`${base}/enter`)
      .then((res: any) => {
        if (!alive) return;
        const data = res?.data;
        if (!data?.me) {
          setDeniedText(t('load_failed'));
          setPhase('denied');
          return;
        }
        setInfo(data);
        setPhase('ready');
      })
      .catch((e: any) => {
        if (!alive) return;
        setDeniedText(errorText(e, t('load_failed')));
        setPhase('denied');
      });
    return () => { alive = false; };
  }, [base]);

  // 엔진 준비 — WebGL 이 없거나 불러오지 못하면 채팅만 쓰는 미팅룸
  useEffect(() => {
    if (phase !== 'ready' || !info) return;
    let disposed = false;
    const stage = stageRef.current;
    if (!stage) return;
    loadEngine()
      .then((api) => {
        if (disposed) return;
        if (!api.supported()) {
          setMode('simple');
          return;
        }
        const lowPower = window.innerWidth < 768 || (navigator as any).hardwareConcurrency <= 4;
        engineRef.current = api.create(stage, {
          selfName: info.me.name,
          selfRole: info.me.role,
          reducedMotion: prefersReducedMotion(),
          lowPower,
        });
        setMode('3d');
      })
      .catch(() => {
        if (disposed) return;
        setMode('simple');
        G7Core()?.assets?.notifyFailure?.({ id: 'didimdol-meeting-engine', label: t('title'), retry: () => window.location.reload() });
      });
    return () => {
      disposed = true;
      engineRef.current?.dispose();
      engineRef.current = null;
    };
  }, [phase, info]);

  // 신호 — 내 위치를 보내고 상대 위치·새 메시지를 받는다
  useEffect(() => {
    if (phase !== 'ready' || ended) return;
    let alive = true;
    let busy = false;
    let ticks = 0;
    const beat = () => {
      ticks++;
      // 탭이 가려져 있으면 다섯 번에 한 번만 (메시지는 계속 받는다)
      if (busy || (document.hidden && ticks % 5 !== 0)) return;
      busy = true;
      const me = infoRef.current?.me.role ?? 'mentee';
      const state = engineRef.current?.getState() ?? { x: me === 'mentor' ? 1.2 : -1.2, z: 3.4, ry: Math.PI, moving: false };
      G7Core()?.api?.post?.(`${base}/sync`, { ...state, after: lastIdRef.current })
        .then((res: any) => {
          if (!alive) return;
          const data = res?.data ?? {};
          appendMessages(data.messages ?? []);
          const peer = data.peer;
          setPeerOnline(!!peer);
          if (peer?.name && infoRef.current && infoRef.current.peer.name !== peer.name) {
            const next = { ...infoRef.current, peer: { ...infoRef.current.peer, name: peer.name } };
            infoRef.current = next;
            setInfo(next);
          }
          engineRef.current?.setPeer(peer ? { ...peer, name: peer.name ?? infoRef.current?.peer.name ?? '' } : null);
        })
        .catch((e: any) => {
          if (!alive) return;
          // 이 방에 더는 머물 수 없다 (다른 멘토가 자리를 맡았거나 질문이 지워짐)
          if (e?.response?.status === 403 || e?.response?.status === 404) setEnded(true);
        })
        .finally(() => { busy = false; });
    };
    beat();
    const timer = window.setInterval(beat, syncInterval);
    return () => {
      alive = false;
      window.clearInterval(timer);
    };
  }, [phase, ended, base, syncInterval, appendMessages]);

  // 새 메시지가 오면 맨 아래로
  useEffect(() => {
    const el = listRef.current;
    if (el) el.scrollTop = el.scrollHeight;
  }, [messages]);

  // 나갈 때 피아노를 끈다
  useEffect(() => () => {
    pianoRef.current?.stop();
    pianoRef.current = null;
  }, []);

  const togglePiano = useCallback(() => {
    if (pianoRef.current) {
      pianoRef.current.stop();
      pianoRef.current = null;
      setPianoOn(false);
      return;
    }
    const piano = startPiano(volume);
    if (piano) {
      pianoRef.current = piano;
      setPianoOn(true);
    }
  }, [volume]);

  const changeVolume = (v: number) => {
    setVolume(v);
    pianoRef.current?.setVolume(v);
  };

  const send = async () => {
    const body = draft.trim();
    if (!body || sending || ended) return;
    setSending(true);
    setSendError(null);
    try {
      const res = await G7Core().api.post(`${base}/messages`, { body });
      const message = res?.data?.message;
      if (message) appendMessages([message]);
      setDraft('');
    } catch (e: any) {
      if (e?.response?.status === 403 || e?.response?.status === 404) setEnded(true);
      setSendError(errorText(e, t('send_failed')));
    } finally {
      setSending(false);
    }
  };

  const leave = () => {
    pianoRef.current?.stop();
    pianoRef.current = null;
    G7Core()?.dispatch?.({ handler: 'navigate', params: { path: back } });
  };

  // ------------------------------------------------------------------ 입장 전·거절
  if (phase !== 'ready' || !info) {
    return (
      <Div id={id} {...editorAttrs} className={`flex w-full flex-col items-center gap-4 rounded-[22px] bg-didim-mist px-5 py-12 text-center dark:bg-gray-900 ${className}`} data-testid="meeting-room" data-phase={phase}>
        {phase === 'loading' ? (
          <Div className="flex flex-col items-center gap-3 text-didim-green" role="status" data-testid="meeting-loading">
            <Div className="size-8 animate-spin rounded-full border-2 border-didim-green/30 border-t-didim-green" />
            <Span className="text-sm">{t('loading')}</Span>
          </Div>
        ) : (
          <>
            <Ico name="fa-door-closed" className="text-5xl text-didim-green dark:text-emerald-400" />
            <P className="max-w-md text-sm leading-relaxed text-didim-ink dark:text-gray-200 break-keep" data-testid="meeting-denied">{deniedText}</P>
            <Button type="button" onClick={leave} data-testid="meeting-back"
              className="rounded-xl bg-didim-green px-5 py-2.5 text-sm font-bold text-white hover:bg-[#006b4e] cursor-pointer">
              {t('back_to_post')}
            </Button>
          </>
        )}
      </Div>
    );
  }

  // ------------------------------------------------------------------ 미팅룸
  const peerLabel = info.peer.role === 'mentor' ? t('role_mentor') : t('role_mentee');
  return (
    <Div id={id} {...editorAttrs} className={`flex w-full flex-col gap-3 lg:flex-row lg:items-stretch ${className}`} data-testid="meeting-room" data-phase="ready" data-mode={mode} data-ended={ended ? '1' : '0'}>
      {/* 3D 무대 */}
      <Div className="relative min-w-0 flex-1 overflow-hidden rounded-[22px] bg-[#2a2438]">
        <Div
          ref={stageRef as any}
          tabIndex={mode === '3d' ? 0 : -1}
          role={mode === '3d' ? 'application' : undefined}
          aria-label={t('stage_label')}
          className={`relative h-[min(62vh,600px)] min-h-[380px] w-full outline-none ${mode === 'simple' ? 'hidden' : ''}`}
          data-testid="meeting-stage"
        />
        {mode === 'loading' && (
          <Div className="absolute inset-0 flex flex-col items-center justify-center gap-3 text-white/80" role="status">
            <Div className="size-8 animate-spin rounded-full border-2 border-white/30 border-t-white" />
            <Span className="text-sm">{t('engine_loading')}</Span>
          </Div>
        )}
        {mode === 'simple' && (
          <Div className="flex h-[min(50vh,420px)] min-h-[300px] flex-col items-center justify-center gap-6 px-6 text-center text-white" data-testid="meeting-simple">
            <Div className="flex items-end gap-10">
              {[info.me, info.peer].map((p, i) => (
                <Div key={p.role} className={`flex flex-col items-center gap-2 ${i === 1 && !peerOnline ? 'opacity-40' : ''}`}>
                  <Div className={`flex size-16 items-center justify-center rounded-full ${p.role === 'mentor' ? 'bg-[#f6c9a0]' : 'bg-[#9ad9b8]'}`}>
                    <Ico name="fa-seedling" className="text-2xl text-[#2b2a28]" />
                  </Div>
                  <Span className="rounded-full bg-white/90 px-3 py-0.5 text-xs font-bold text-[#2b2a28]">{p.name ?? t('role_mentor')}</Span>
                </Div>
              ))}
            </Div>
            <P className="text-sm text-white/75 break-keep">{t('simple_desc')}</P>
          </Div>
        )}

        {/* 위쪽 안내 — 상대 접속 · 피아노 */}
        <Div className="pointer-events-none absolute inset-x-0 top-0 flex flex-wrap items-start justify-between gap-2 p-3">
          <Div className="pointer-events-auto flex flex-col gap-0.5 rounded-2xl bg-white/90 px-3.5 py-2 shadow-sm backdrop-blur dark:bg-gray-900/85" data-testid="meeting-status">
            <Span className="flex items-center gap-1.5 text-xs font-bold text-didim-ink dark:text-white sm:text-sm">
              <Span className={`inline-block size-2 rounded-full ${peerOnline ? 'bg-emerald-500' : 'bg-gray-400'}`} />
              {info.peer.name === null
                ? t('mentor_waiting')
                : peerOnline ? t('peer_online', { role: peerLabel, name: info.peer.name }) : t('peer_waiting', { role: peerLabel, name: info.peer.name })}
            </Span>
          </Div>
          <Div className="pointer-events-auto flex items-center gap-2 rounded-2xl bg-white/90 px-3 py-2 shadow-sm backdrop-blur dark:bg-gray-900/85">
            <Button type="button" onClick={togglePiano} aria-pressed={pianoOn} data-testid="meeting-piano"
              className={`flex items-center gap-1.5 rounded-full px-3 py-1 text-xs font-bold cursor-pointer sm:text-sm ${pianoOn ? 'bg-[#6b4f8a] text-white' : 'border border-didim-line text-didim-ink dark:border-gray-600 dark:text-gray-100'}`}>
              <Ico name="fa-music" />{pianoOn ? t('piano_off') : t('piano_on')}
            </Button>
            {pianoOn && (
              <Input type="range" min={0} max={1} step={0.05} value={volume} aria-label={t('piano_volume')}
                onChange={(e) => changeVolume(Number(e.target.value))} className="w-20 accent-[#6b4f8a]" data-testid="meeting-piano-volume" />
            )}
          </Div>
        </Div>

        {mode === '3d' && (
          <Div className="pointer-events-none absolute inset-x-0 bottom-0 flex items-end justify-between gap-2 p-3">
            <Span className="rounded-full bg-black/45 px-3 py-1 text-[11px] text-white/90 sm:text-xs break-keep">{t('controls_hint')}</Span>
            <Button type="button" onClick={() => engineRef.current?.sitDown()} data-testid="meeting-sit"
              className="pointer-events-auto rounded-full bg-white/90 px-3.5 py-1.5 text-xs font-bold text-didim-ink shadow-sm hover:bg-white cursor-pointer dark:bg-gray-900/85 dark:text-white sm:text-sm">
              <Ico name="fa-couch" className="mr-1.5" />{t('sit_down')}
            </Button>
          </Div>
        )}

        {ended && (
          <Div className="absolute inset-0 flex flex-col items-center justify-center gap-3 bg-black/55 px-6 text-center text-white" data-testid="meeting-ended">
            <Ico name="fa-moon" className="text-4xl" />
            <P className="text-base font-bold break-keep">{t('ended')}</P>
            <Button type="button" onClick={leave} className="rounded-xl bg-white px-5 py-2.5 text-sm font-bold text-didim-ink cursor-pointer">{t('back_to_post')}</Button>
          </Div>
        )}
      </Div>

      {/* 채팅 */}
      <Div className="flex w-full flex-col overflow-hidden rounded-[22px] border border-didim-line bg-white dark:border-gray-700 dark:bg-gray-900 lg:w-[360px] lg:shrink-0" data-testid="meeting-chat">
        <Div className="flex items-center justify-between gap-2 border-b border-didim-line px-4 py-3 dark:border-gray-700">
          <H2 className="text-sm font-bold text-didim-ink dark:text-white">{t('chat_title')}</H2>
          <Button type="button" onClick={leave} data-testid="meeting-leave"
            className="rounded-full border border-didim-line px-3 py-1 text-xs text-didim-muted hover:text-didim-green cursor-pointer dark:border-gray-600 dark:text-gray-300">
            <Ico name="fa-arrow-right-from-bracket" className="mr-1" />{t('leave')}
          </Button>
        </Div>
        <P className="flex items-center gap-1.5 bg-didim-mist px-4 py-2 text-[11px] text-didim-muted dark:bg-gray-800 dark:text-gray-400 break-keep" data-testid="meeting-private">
          <Ico name="fa-lock" />{t('private_notice')}
        </P>
        <Div ref={listRef as any} className="flex h-[300px] flex-col gap-2.5 overflow-y-auto px-4 py-3 lg:h-auto lg:min-h-[320px] lg:flex-1" role="log" aria-live="polite" data-testid="meeting-messages">
          {messages.length === 0 && (
            <P className="m-auto text-center text-xs text-didim-muted dark:text-gray-500 break-keep" data-testid="meeting-messages-empty">{t('chat_empty')}</P>
          )}
          {messages.map((m) => (
            <Div key={m.id} className={`flex max-w-[85%] flex-col gap-0.5 ${m.mine ? 'self-end items-end' : 'self-start items-start'}`} data-testid="meeting-message">
              {!m.mine && <Span className="text-[11px] font-bold text-didim-muted dark:text-gray-400">{m.sender_name}</Span>}
              <Div className={`whitespace-pre-wrap break-words rounded-2xl px-3 py-2 text-sm leading-relaxed ${m.mine ? 'rounded-br-md bg-didim-green text-white' : 'rounded-bl-md bg-didim-mist text-didim-ink dark:bg-gray-800 dark:text-gray-100'}`}>
                {m.body}
              </Div>
              <Span className="text-[10px] text-didim-muted dark:text-gray-500">{m.time_label}</Span>
            </Div>
          ))}
        </Div>
        <Div className="flex flex-col gap-1.5 border-t border-didim-line p-3 dark:border-gray-700">
          {sendError && <P className="text-xs text-red-600 dark:text-red-400" role="alert" data-testid="meeting-send-error">{sendError}</P>}
          <Div className="flex items-end gap-2">
            <Textarea
              value={draft}
              maxLength={MAX_LENGTH}
              rows={2}
              disabled={ended}
              placeholder={t('chat_placeholder')}
              aria-label={t('chat_placeholder')}
              onChange={(e: React.ChangeEvent<HTMLTextAreaElement>) => setDraft(e.target.value)}
              onKeyDown={(e: React.KeyboardEvent<HTMLTextAreaElement>) => {
                if (e.key === 'Enter' && !e.shiftKey && !(e.nativeEvent as any).isComposing) {
                  e.preventDefault();
                  send();
                }
              }}
              className="min-h-[44px] flex-1 resize-none rounded-xl border border-didim-line bg-white px-3 py-2 text-sm text-didim-ink outline-none focus:border-didim-green dark:border-gray-600 dark:bg-gray-800 dark:text-gray-100"
              data-testid="meeting-input"
            />
            <Button type="button" onClick={send} disabled={sending || ended || draft.trim() === ''} data-testid="meeting-send"
              className="h-[44px] shrink-0 rounded-xl bg-didim-green px-4 text-sm font-bold text-white hover:bg-[#006b4e] disabled:cursor-not-allowed disabled:opacity-50 cursor-pointer">
              {t('send')}
            </Button>
          </Div>
        </Div>
      </Div>
    </Div>
  );
};

export default MeetingRoom;
