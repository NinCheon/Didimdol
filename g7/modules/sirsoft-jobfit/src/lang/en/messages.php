<?php

return [
    'profile' => [
        'fetched' => 'Your profile has been loaded.',
        'updated' => 'Your profile has been saved.',
    ],
    'matches' => [
        'fetched' => 'Your job-fit matches have been loaded.',
    ],
    'email_check' => [
        'available' => 'This email is available.',
        'taken' => 'This email is already registered.',
    ],
    'portfolio' => [
        'fetched' => 'Loaded your portfolio summary.',
        'analyzed' => 'Your portfolio has been summarized and saved.',
        'deleted' => 'Your portfolio summary has been deleted.',
        'validation' => [
            'need_source' => 'Enter a GitHub address or upload a PDF.',
            'github_url' => 'Use an address like github.com/username or github.com/username/repository.',
            'pdf_type' => 'Only PDF files can be uploaded.',
            'pdf_size' => 'PDF files must be :mbMB or smaller.',
        ],
        'errors' => [
            'not_configured' => 'Portfolio summaries are not available yet. Please contact the site operator.',
            'github_not_found' => 'GitHub user or repository not found. Make sure it is public.',
            'github_unavailable' => 'Could not read from GitHub. Please try again later.',
            'github_empty' => 'No public repositories to read.',
            'pdf_unreadable' => 'This PDF could not be read. Please try another file.',
            'ai_busy' => 'Too many requests right now. Please try again shortly.',
            'ai_unavailable' => 'Could not summarize your portfolio. Please try again later.',
            'ai_refused' => 'This material cannot be summarized. Please try different material.',
            'ai_invalid' => 'Could not produce a summary. Try with less material.',
        ],
    ],
    'mentoring' => [
        'fetched' => 'Loaded the meeting room.',
        'proposed' => 'Time proposed. You can enter the meeting room right away.',
        'accepted' => 'Schedule confirmed. You can enter the meeting room any time.',
        'declined' => 'Proposal closed.',
        'cancelled' => 'Schedule cancelled. The meeting room stays open.',
        'entered' => 'Entered the meeting room.',
        'synced' => 'Meeting room signal received.',
        'message_sent' => 'Message sent.',
        'unknown_member' => 'Member',
        'time_format' => 'MMM D (ddd) h:mm A',
        'errors' => [
            'post_not_found' => 'Question not found.',
            'forbidden' => 'You cannot do that in this meeting room.',
            'already_confirmed' => 'The schedule is already confirmed.',
            'not_confirmed' => 'No schedule has been confirmed yet.',
            'too_many_slots' => 'You can keep up to 3 open proposals. Withdraw one before proposing again.',
            'slot_not_found' => 'Proposal not found.',
            'slot_closed' => 'This proposal is already closed.',
            'not_participant' => 'Only the mentee who asked and the mentor on this question can enter this room.',
            'seat_taken' => 'Another mentor has already taken this question.',
            'empty_message' => 'Please write a message.',
            'unavailable' => 'Could not process the meeting room. Please try again shortly.',
        ],
        'validation' => [
            'invalid_time' => 'Please check the date and time.',
            'past' => 'That time has passed. Please pick a time from now on.',
            'too_far' => 'Please pick a time within :days days.',
        ],
    ],
    'trend' => [
        'fetched' => 'Loaded research institute hiring trends.',
        'learning_fetched' => 'Loaded learning recommendations.',
        'unavailable' => 'Could not load trends. Please try again later.',
    ],
    'internship' => [
        'fetched' => 'Loaded research internship postings.',
        'not_found' => 'Posting not found.',
        'updated' => 'Posting updated.',
        'deleted' => 'Posting deleted.',
        'collected' => 'Collection finished. :created new postings, :refreshed deadlines found.',
        'collect_failed' => 'Failed to collect postings. Please try again later.',
        'settings_saved' => 'Collection settings saved.',
        'status' => ['pending' => 'Pending review', 'published' => 'Published', 'hidden' => 'Hidden'],
        'category' => ['research' => 'Research intern', 'experience' => 'Experience intern', 'admin' => 'Admin intern', 'job' => 'Job posting'],
    ],
    'didimdol' => [
        // 디딤돌 AI 엔진(공고 원문 읽기) 오류
        'errors' => [
            'not_configured' => 'Didimdol AI analysis is not set up yet. Please contact the administrator.',
            'unavailable' => 'Could not reach the Didimdol AI engine. Please try again later.',
            'invalid' => 'The analysis could not use this input. Please check what you entered.',
            'robots' => "The institute's website does not allow automated reading of this page.",
        ],
    ],
];
