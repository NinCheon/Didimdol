<?php

namespace Modules\Sirsoft\Jobfit\Services\Internship;

/**
 * 국가과학기술연구회 소관 정부출연연구기관 23곳의 코드·분야·소재지
 *
 * 수집원(NST 소관기관 채용공고)은 기관명만 주므로, 화면의 분야 필터와 지역 표시는 이 표로 채운다.
 * 분야 키는 자기상태표·직무 탐색과 같은 어휘(mech/elec/chem/it/ai/material/energy/infra)다.
 */
class InstituteCatalog
{
    /**
     * 기관 정의 (code => [이름, 분야 키 목록, 소재지])
     *
     * @var array<string, array{name: string, fields: array<int, string>, region: string}>
     */
    public const INSTITUTES = [
        'kist' => ['name' => '한국과학기술연구원', 'fields' => ['ai', 'material', 'chem'], 'region' => '서울'],
        'nigt' => ['name' => '국가녹색기술연구소', 'fields' => ['energy', 'infra'], 'region' => '서울'],
        'kbsi' => ['name' => '한국기초과학지원연구원', 'fields' => ['chem', 'material'], 'region' => '대전'],
        'kribb' => ['name' => '한국생명공학연구원', 'fields' => ['chem'], 'region' => '대전'],
        'kisti' => ['name' => '한국과학기술정보연구원', 'fields' => ['it', 'ai'], 'region' => '대전'],
        'kiom' => ['name' => '한국한의학연구원', 'fields' => ['chem'], 'region' => '대전'],
        'kitech' => ['name' => '한국생산기술연구원', 'fields' => ['mech', 'material'], 'region' => '천안'],
        'etri' => ['name' => '한국전자통신연구원', 'fields' => ['it', 'ai', 'elec'], 'region' => '대전'],
        'nsr' => ['name' => '국가보안기술연구소', 'fields' => ['it'], 'region' => '대전'],
        'kict' => ['name' => '한국건설기술연구원', 'fields' => ['infra'], 'region' => '고양'],
        'krri' => ['name' => '한국철도기술연구원', 'fields' => ['mech', 'infra'], 'region' => '의왕'],
        'kriss' => ['name' => '한국표준과학연구원', 'fields' => ['elec', 'material'], 'region' => '대전'],
        'kfri' => ['name' => '한국식품연구원', 'fields' => ['chem'], 'region' => '완주'],
        'wikim' => ['name' => '세계김치연구소', 'fields' => ['chem'], 'region' => '광주'],
        'keri' => ['name' => '한국전기연구원', 'fields' => ['elec', 'energy'], 'region' => '창원'],
        'krict' => ['name' => '한국화학연구원', 'fields' => ['chem', 'material'], 'region' => '대전'],
        'kit' => ['name' => '국가독성과학연구소', 'fields' => ['chem'], 'region' => '대전'],
        'kier' => ['name' => '한국에너지기술연구원', 'fields' => ['energy'], 'region' => '대전'],
        'kigam' => ['name' => '한국지질자원연구원', 'fields' => ['energy', 'infra'], 'region' => '대전'],
        'kimm' => ['name' => '한국기계연구원', 'fields' => ['mech'], 'region' => '대전'],
        'kims' => ['name' => '한국재료연구원', 'fields' => ['material'], 'region' => '창원'],
        'kfe' => ['name' => '한국핵융합에너지연구원', 'fields' => ['energy'], 'region' => '대전'],
        'kaeri' => ['name' => '한국원자력연구원', 'fields' => ['energy'], 'region' => '대전'],
    ];

    /**
     * 기관명(수집원 표기)으로 기관 코드를 찾습니다.
     *
     * 「(부설)」 접두나 공백 차이는 무시한다. 소관 기관이 아니면 null (예: 국가과학기술연구회 자체 공고).
     *
     * @param  string  $name  수집원의 기관명
     * @return string|null 기관 코드
     */
    public static function codeFor(string $name): ?string
    {
        $normalized = preg_replace('/\s+|\(부설\)/u', '', $name);

        foreach (self::INSTITUTES as $code => $institute) {
            if ($institute['name'] === $normalized) {
                return $code;
            }
        }

        return null;
    }

    /**
     * 기관 코드의 정의를 반환합니다.
     *
     * @param  string  $code  기관 코드
     * @return array{name: string, fields: array<int, string>, region: string}|null 기관 정의
     */
    public static function get(string $code): ?array
    {
        return self::INSTITUTES[$code] ?? null;
    }
}
