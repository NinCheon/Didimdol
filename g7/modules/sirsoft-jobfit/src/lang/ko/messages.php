<?php

return [
    'profile' => [
        'fetched' => '자기상태표를 불러왔습니다.',
        'updated' => '자기상태표를 저장했습니다.',
    ],
    'matches' => [
        'fetched' => '직무 추천을 불러왔습니다.',
    ],
    'email_check' => [
        'available' => '사용할 수 있는 이메일입니다.',
        'taken' => '이미 가입된 이메일입니다.',
    ],
    'portfolio' => [
        'fetched' => '포트폴리오 정리를 불러왔습니다.',
        'analyzed' => '포트폴리오를 정리해 저장했습니다.',
        'deleted' => '포트폴리오 정리를 지웠습니다.',
        'validation' => [
            'need_source' => 'GitHub 주소나 PDF 파일 중 하나 이상을 넣어 주세요.',
            'github_url' => 'github.com/아이디 또는 github.com/아이디/저장소 형식의 주소를 넣어 주세요.',
            'pdf_type' => 'PDF 파일만 올릴 수 있습니다.',
            'pdf_size' => 'PDF 파일은 :mbMB 이하만 올릴 수 있습니다.',
        ],
        'errors' => [
            'not_configured' => '포트폴리오 정리 기능이 아직 준비되지 않았습니다. 운영자에게 문의해 주세요.',
            'github_not_found' => 'GitHub 사용자나 저장소를 찾을 수 없습니다. 공개 주소인지 확인해 주세요.',
            'github_unavailable' => 'GitHub 에서 정보를 가져오지 못했습니다. 잠시 후 다시 시도해 주세요.',
            'github_empty' => '읽을 수 있는 공개 저장소가 없습니다.',
            'pdf_unreadable' => 'PDF 파일을 읽을 수 없습니다. 다른 파일로 시도해 주세요.',
            'ai_busy' => '지금 요청이 많아 정리하지 못했습니다. 잠시 후 다시 시도해 주세요.',
            'ai_unavailable' => '포트폴리오를 정리하지 못했습니다. 잠시 후 다시 시도해 주세요.',
            'ai_refused' => '이 자료로는 정리를 진행할 수 없습니다. 다른 자료로 시도해 주세요.',
            'ai_invalid' => '정리 결과를 만들지 못했습니다. 자료를 줄여 다시 시도해 주세요.',
        ],
    ],
    'mentoring' => [
        'fetched' => '미팅룸 정보를 불러왔습니다.',
        'proposed' => '시간을 제안했어요. 지금 바로 미팅룸에 들어갈 수 있어요.',
        'accepted' => '일정을 확정했어요. 미팅룸에는 언제든 들어갈 수 있어요.',
        'declined' => '제안을 닫았습니다.',
        'cancelled' => '일정을 취소했어요. 미팅룸은 계속 열려 있어요.',
        'entered' => '미팅룸에 들어왔습니다.',
        'synced' => '미팅룸 신호를 확인했습니다.',
        'message_sent' => '메시지를 보냈습니다.',
        'unknown_member' => '회원',
        'time_format' => 'M월 D일 (ddd) A h:mm',
        'errors' => [
            'post_not_found' => '질문 글을 찾을 수 없습니다.',
            'forbidden' => '이 미팅룸에서 할 수 없는 일입니다.',
            'already_confirmed' => '이미 일정이 정해졌습니다.',
            'not_confirmed' => '아직 정해진 일정이 없습니다.',
            'too_many_slots' => '답을 기다리는 제안은 한 사람당 3개까지예요. 기존 제안을 철회한 뒤 다시 제안해 주세요.',
            'slot_not_found' => '제안을 찾을 수 없습니다.',
            'slot_closed' => '이미 닫힌 제안입니다.',
            'not_participant' => '이 미팅룸은 질문을 쓴 멘티와 이 질문을 맡은 멘토만 들어갈 수 있습니다.',
            'seat_taken' => '다른 멘토가 먼저 이 질문을 맡았습니다.',
            'empty_message' => '메시지를 적어 주세요.',
            'unavailable' => '미팅룸을 처리하지 못했습니다. 잠시 뒤 다시 시도해 주세요.',
        ],
        'validation' => [
            'invalid_time' => '날짜와 시각을 다시 확인해 주세요.',
            'past' => '이미 지난 시간이에요. 지금 이후의 시간을 골라 주세요.',
            'too_far' => ':days일 안의 시간을 골라 주세요.',
        ],
    ],
    'trend' => [
        'fetched' => '정출연 채용 트렌드를 불러왔습니다.',
        'learning_fetched' => '학습 추천을 불러왔습니다.',
        'unavailable' => '트렌드를 불러오지 못했습니다. 잠시 후 다시 시도해 주세요.',
    ],
    'internship' => [
        'fetched' => '정부출연연구기관 인턴 공고를 불러왔습니다.',
        'not_found' => '공고를 찾을 수 없습니다.',
        'updated' => '공고를 수정했습니다.',
        'deleted' => '공고를 삭제했습니다.',
        'collected' => '수집을 마쳤습니다. 새 공고 :created건, 마감일 새로 확인 :refreshed건.',
        'collect_failed' => '공고 수집에 실패했습니다. 잠시 후 다시 시도해 주세요.',
        'settings_saved' => '수집 설정을 저장했습니다.',
        'status' => ['pending' => '확인 대기', 'published' => '공개', 'hidden' => '숨김'],
        'category' => ['research' => '연구 인턴', 'experience' => '체험형 인턴', 'admin' => '행정 인턴', 'job' => '일반 채용'],
    ],
    'didimdol' => [
        // 디딤돌 AI 엔진(공고 원문 읽기) 오류
        'errors' => [
            'not_configured' => '디딤돌 AI 분석 기능이 아직 준비되지 않았습니다. 운영자에게 문의해 주세요.',
            'unavailable' => '디딤돌 AI 분석 엔진에 연결하지 못했습니다. 잠시 후 다시 시도해 주세요.',
            'invalid' => '입력한 내용으로 분석을 진행할 수 없습니다. 내용을 확인해 주세요.',
            'robots' => '기관 홈페이지가 이 페이지의 자동 수집을 허용하지 않습니다.',
        ],
    ],
];
