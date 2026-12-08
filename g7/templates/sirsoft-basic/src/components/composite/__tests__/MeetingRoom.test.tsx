// @vitest-environment jsdom
/**
 * MeetingRoom — 입장 확인 · 거절 안내 · 신호(상대 접속·새 메시지·늦게 온 멘토 이름) · 메시지 보내기 · 내쫓김 · 피아노는 누를 때만
 *
 * 3D 엔진은 불러오지 못한 것으로 두고(채팅만 쓰는 미팅룸) 화면 동작만 본다.
 */
import { describe, it, expect, vi, beforeEach, afterEach } from 'vitest';
import { render, screen, fireEvent, act, cleanup, waitFor } from '@testing-library/react';

vi.mock('../../../meeting-room/loadEngine', () => ({
  loadEngine: vi.fn(() => Promise.reject(new Error('no webgl'))),
}));
const pianoStop = vi.fn();
vi.mock('../../../meeting-room/piano', () => ({
  startPiano: vi.fn(() => ({ setVolume: vi.fn(), stop: pianoStop })),
}));

import { MeetingRoom } from '../MeetingRoom';
import { startPiano } from '../../../meeting-room/piano';

const BASE = '/api/modules/sirsoft-jobfit/mentoring/posts/7/room';
const enterData = {
  room_id: 1, post_id: 7,
  me: { role: 'mentee', name: '새싹' },
  peer: { role: 'mentor', name: '김멘토' },
  scheduled_label: '12월 9일 (수) 오후 7:00',
};
const msg = (id: number, body: string, mine = false) => ({ id, body, mine, sender_role: mine ? 'mentee' : 'mentor', sender_name: mine ? '새싹' : '김멘토', time_label: '19:0' + id });

describe('MeetingRoom', () => {
  let get: ReturnType<typeof vi.fn>;
  let post: ReturnType<typeof vi.fn>;
  let dispatch: ReturnType<typeof vi.fn>;

  beforeEach(() => {
    get = vi.fn();
    post = vi.fn();
    dispatch = vi.fn();
    (window as any).G7Core = { api: { get, post }, dispatch, t: (k: string, p?: Record<string, unknown>) => k + (p ? JSON.stringify(p) : ''), assets: { notifyFailure: vi.fn() } };
    (window as any).matchMedia = vi.fn().mockReturnValue({ matches: false });
    Element.prototype.scrollTo = vi.fn();
  });
  afterEach(() => {
    cleanup();
    delete (window as any).G7Core;
    vi.clearAllMocks();
  });

  it('참여자가 아니면 서버 안내와 질문으로 돌아가기만 보여 준다', async () => {
    get.mockRejectedValue({ response: { status: 403, data: { message: '이 미팅룸은 멘티와 멘토만 들어갈 수 있습니다.' } } });
    render(<MeetingRoom postId={7} syncInterval={60000} />);
    expect(await screen.findByTestId('meeting-denied')).toHaveTextContent('멘티와 멘토만');
    expect(get).toHaveBeenCalledWith(`${BASE}/enter`);
    fireEvent.click(screen.getByTestId('meeting-back'));
    expect(dispatch).toHaveBeenCalledWith({ handler: 'navigate', params: { path: '/mentoring/7' } });
    expect(post).not.toHaveBeenCalled();
  });

  it('들어오면 신호를 보내 상대 접속과 지난 메시지를 받고, 엔진이 없으면 채팅만 쓰는 미팅룸으로 보여 준다', async () => {
    get.mockResolvedValue({ data: enterData });
    post.mockResolvedValue({ data: { peer: { role: 'mentor', x: 1, z: 0, ry: 0, moving: false }, messages: [msg(1, '안녕하세요')]} });
    render(<MeetingRoom postId={7} syncInterval={60000} />);
    expect(await screen.findByText('안녕하세요')).toBeTruthy();
    const [url, body] = post.mock.calls[0];
    expect(url).toBe(`${BASE}/sync`);
    // 엔진이 없으면 멘티의 처음 자리로 신호를 보낸다
    expect(body).toMatchObject({ x: -1.2, z: 3.4, after: 0 });
    await waitFor(() => expect(screen.getByTestId('meeting-room')).toHaveAttribute('data-mode', 'simple'));
    expect(screen.getByTestId('meeting-status')).toHaveTextContent('peer_online');
    expect(screen.getByTestId('meeting-private')).toBeTruthy();
  });

  it('Enter 로 메시지를 보내고 받은 메시지를 목록에 붙인다 (같은 번호는 한 번만)', async () => {
    get.mockResolvedValue({ data: enterData });
    post.mockImplementation((url: string) => (url.endsWith('/sync')
      ? Promise.resolve({ data: { peer: null, messages: [msg(1, '반가워요')]} })
      : Promise.resolve({ data: { message: msg(2, '질문이 있어요', true) } })));
    render(<MeetingRoom postId={7} syncInterval={60000} />);
    await screen.findByText('반가워요');
    expect(screen.getByTestId('meeting-status')).toHaveTextContent('peer_waiting');
    const input = screen.getByTestId('meeting-input');
    fireEvent.change(input, { target: { value: '  질문이 있어요 ' } });
    await act(async () => { fireEvent.keyDown(input, { key: 'Enter' }); });
    expect(post).toHaveBeenCalledWith(`${BASE}/messages`, { body: '질문이 있어요' });
    await screen.findByText('질문이 있어요');
    expect(screen.getAllByTestId('meeting-message')).toHaveLength(2);
    expect((input as HTMLTextAreaElement).value).toBe('');
  });

  it('멘토가 아직 없으면 기다린다고 보여 주고, 멘토가 들어오면 신호에 실린 이름으로 바꾼다', async () => {
    get.mockResolvedValue({ data: { ...enterData, peer: { role: 'mentor', name: null }, scheduled_label: null } });
    let peer: any = null;
    post.mockImplementation(() => Promise.resolve({ data: { peer, messages: [] } }));
    vi.useFakeTimers({ shouldAdvanceTime: true });
    try {
      render(<MeetingRoom postId={7} syncInterval={1000} />);
      await waitFor(() => expect(screen.getByTestId('meeting-status')).toHaveTextContent('mentor_waiting'));
      peer = { role: 'mentor', name: '박멘토', x: 1, z: 0, ry: 0, moving: false };
      await act(async () => { vi.advanceTimersByTime(1100); });
      await waitFor(() => expect(screen.getByTestId('meeting-status')).toHaveTextContent('박멘토'));
      expect(screen.getByTestId('meeting-status')).toHaveTextContent('peer_online');
    } finally {
      vi.useRealTimers();
    }
  });

  it('신호가 403(더는 머물 수 없음)을 받으면 안내를 띄우고 입력을 막는다', async () => {
    get.mockResolvedValue({ data: enterData });
    post.mockRejectedValue({ response: { status: 403, data: { message: 'seat taken' } } });
    render(<MeetingRoom postId={7} syncInterval={60000} />);
    expect(await screen.findByTestId('meeting-ended')).toBeTruthy();
    expect(screen.getByTestId('meeting-input')).toBeDisabled();
  });

  it('피아노는 자동으로 켜지지 않고, 누르면 켜지고 다시 누르면 꺼진다', async () => {
    get.mockResolvedValue({ data: enterData });
    post.mockResolvedValue({ data: { peer: null, messages: []} });
    render(<MeetingRoom postId={7} syncInterval={60000} />);
    const btn = await screen.findByTestId('meeting-piano');
    expect(startPiano).not.toHaveBeenCalled();
    fireEvent.click(btn);
    expect(startPiano).toHaveBeenCalledTimes(1);
    expect(btn).toHaveAttribute('aria-pressed', 'true');
    expect(screen.getByTestId('meeting-piano-volume')).toBeTruthy();
    fireEvent.click(btn);
    expect(pianoStop).toHaveBeenCalled();
    expect(btn).toHaveAttribute('aria-pressed', 'false');
  });
});
