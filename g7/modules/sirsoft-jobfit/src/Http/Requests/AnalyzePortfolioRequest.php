<?php

namespace Modules\Sirsoft\Jobfit\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Modules\Sirsoft\Jobfit\Services\Portfolio\GithubPortfolioReader;

/**
 * 포트폴리오 정리 요청 — GitHub 주소와 PDF 중 하나 이상
 */
class AnalyzePortfolioRequest extends FormRequest
{
    /** 목표 상한 (서버 업로드 한도가 더 작으면 그쪽을 따른다) */
    public const MAX_PDF_KB = 10240;

    public function authorize(): bool
    {
        return true;
    }

    /**
     * 실제로 받을 수 있는 PDF 크기(KB) — php.ini 의 upload_max_filesize·post_max_size 와 목표 상한 중 작은 값.
     * 서버 한도를 넘는 파일은 PHP 가 본문에 싣지 않아 "파일이 없다" 로 보이므로, 규칙도 같은 값을 써야 안내가 맞다.
     */
    public static function maxPdfKilobytes(): int
    {
        $limits = [self::MAX_PDF_KB];
        foreach (['upload_max_filesize', 'post_max_size'] as $key) {
            $bytes = self::iniBytes((string) ini_get($key));
            if ($bytes > 0) {
                $limits[] = intdiv($bytes, 1024);
            }
        }

        return max(1, min($limits));
    }

    public static function iniBytes(string $value): int
    {
        $value = trim($value);
        if ($value === '') {
            return 0;
        }
        $unit = strtolower(substr($value, -1));
        $number = (float) $value;

        return (int) match ($unit) {
            'g' => $number * 1024 ** 3,
            'm' => $number * 1024 ** 2,
            'k' => $number * 1024,
            default => $number,
        };
    }

    protected function prepareForValidation(): void
    {
        if (is_string($this->input('github_url'))) {
            $this->merge(['github_url' => trim($this->input('github_url'))]);
        }
    }

    public function rules(): array
    {
        return [
            'github_url' => [
                'nullable', 'required_without:pdf', 'string', 'max:300',
                function (string $attribute, mixed $value, \Closure $fail) {
                    if (is_string($value) && $value !== '' && GithubPortfolioReader::parse($value) === null) {
                        $fail(__('sirsoft-jobfit::messages.portfolio.validation.github_url'));
                    }
                },
            ],
            'pdf' => ['nullable', 'required_without:github_url', 'file', 'mimes:pdf', 'mimetypes:application/pdf', 'max:'.self::maxPdfKilobytes()],
        ];
    }

    public function messages(): array
    {
        return [
            'github_url.required_without' => __('sirsoft-jobfit::messages.portfolio.validation.need_source'),
            'pdf.required_without' => __('sirsoft-jobfit::messages.portfolio.validation.need_source'),
            'pdf.mimes' => __('sirsoft-jobfit::messages.portfolio.validation.pdf_type'),
            'pdf.mimetypes' => __('sirsoft-jobfit::messages.portfolio.validation.pdf_type'),
            'pdf.max' => __('sirsoft-jobfit::messages.portfolio.validation.pdf_size', ['mb' => round(self::maxPdfKilobytes() / 1024, 1)]),
            'pdf.uploaded' => __('sirsoft-jobfit::messages.portfolio.validation.pdf_size', ['mb' => round(self::maxPdfKilobytes() / 1024, 1)]),
        ];
    }
}
