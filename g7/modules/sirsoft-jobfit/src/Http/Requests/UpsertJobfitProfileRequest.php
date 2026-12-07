<?php

namespace Modules\Sirsoft\Jobfit\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpsertJobfitProfileRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $requirementKeys = [
            'spreadsheet', 'process_documentation', 'quality_basics',
            'document_writing', 'public_service', 'schedule_management',
            'programming_basics', 'team_project', 'portfolio',
        ];
        $workTags = [
            'structured_process', 'data_focus', 'cross_team', 'people_interaction',
            'deadline_pressure', 'problem_solving', 'deep_focus', 'collaboration',
        ];

        // 디딤돌 자기상태표 화면은 아래 다섯 기록만 보낸다. 맞는자리 시절 항목은 보낼 때만 검증한다(sometimes).
        $fieldKeys = ['mech', 'elec', 'chem', 'it', 'ai', 'material', 'energy', 'infra'];

        return [
            'region' => ['sometimes', 'required', Rule::in(['daegu', 'gyeongbuk', 'daegu-gyeongbuk'])],
            'target_roles' => ['sometimes', 'array', 'max:5'],
            'target_roles.*' => [Rule::in(['manufacturing_quality', 'public_health_admin', 'software_development'])],
            'prepared_requirement_keys' => ['sometimes', 'array', 'max:9'],
            'prepared_requirement_keys.*' => ['distinct', Rule::in($requirementKeys)],
            'preferred_work_tags' => ['sometimes', 'array', 'max:8'],
            'preferred_work_tags.*' => ['distinct', Rule::in($workTags)],
            'avoid_work_tags' => ['sometimes', 'array', 'max:8'],
            'avoid_work_tags.*' => ['distinct', Rule::in($workTags)],
            'experience_summary' => ['sometimes', 'nullable', 'string', 'max:1000'],
            'interest_fields' => ['sometimes', 'nullable', 'array', 'max:8'],
            'interest_fields.*' => ['distinct', Rule::in($fieldKeys)],
            'interest_note' => ['sometimes', 'nullable', 'string', 'max:200'],
            'experience_note' => ['sometimes', 'nullable', 'string', 'max:1000'],
            'explore_note' => ['sometimes', 'nullable', 'string', 'max:200'],
            'next_step' => ['sometimes', 'nullable', 'string', 'max:200'],
        ];
    }
}