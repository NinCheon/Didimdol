import { default as React } from 'react';
import { EditorAttrs } from '../../types';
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
    me: {
        role: MeetingRole;
        name: string;
    };
    /** 멘토가 아직 들어오지 않았으면 name 이 null — 들어오면 신호가 이름을 실어 온다 */
    peer: {
        role: MeetingRole;
        name: string | null;
    };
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
export declare const MeetingRoom: React.FC<MeetingRoomProps>;
export default MeetingRoom;
