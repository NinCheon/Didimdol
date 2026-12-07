<?php

namespace Plugins\Sirsoft\SocialLogin\Services;

use App\Enums\AttachmentSourceType;
use App\Http\Requests\User\UploadAvatarRequest;
use App\Models\User;
use App\Services\AttachmentService;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * 간편 가입 회원의 프로필 사진을 제공자에서 받아 코어 프로필 사진(attachments, collection=avatar)으로 저장한다
 *
 * 서버가 외부 주소를 받으므로 SSRF 를 막는다: 카카오·구글 이미지 서버 호스트만 허용하고(https 로 올림),
 * 리디렉션을 따라가지 않는다. 파일은 코어 프로필 사진 업로드와 같은 기준(크기·형식)으로 검사한다.
 * 실패는 가입을 막지 않는다 — 사진은 부가 정보다.
 */
class ProfileImageImporter
{
    /** 허용 호스트 접미사 (제공자 이미지 서버) */
    private const ALLOWED_HOST_SUFFIXES = ['.kakaocdn.net', '.googleusercontent.com'];

    /** 허용 MIME → 확장자 (코어 UploadAvatarRequest::ALLOWED_MIMES 와 같은 집합) */
    private const MIME_EXT = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/gif' => 'gif', 'image/webp' => 'webp'];

    public function __construct(
        private AttachmentService $attachments,
    ) {}

    /**
     * 제공자 이미지 서버 주소인지 판정합니다 (http/https, 허용 호스트, 사용자 정보·포트 없음).
     */
    public static function isAllowedUrl(string $url): bool
    {
        $parts = parse_url(trim($url));
        if (! is_array($parts) || ! in_array(strtolower($parts['scheme'] ?? ''), ['http', 'https'], true)) {
            return false;
        }
        if (isset($parts['user']) || isset($parts['pass']) || isset($parts['port'])) {
            return false;
        }
        $host = strtolower($parts['host'] ?? '');
        foreach (self::ALLOWED_HOST_SUFFIXES as $suffix) {
            if ($host !== '' && str_ends_with($host, $suffix) && strlen($host) > strlen($suffix)) {
                return true;
            }
        }

        return false;
    }

    /**
     * https 로 올립니다 (카카오는 http 주소를 주기도 한다).
     */
    public static function normalizeUrl(string $url): string
    {
        return (string) preg_replace('#^http://#i', 'https://', trim($url));
    }

    /**
     * 사진을 받아 회원의 프로필 사진으로 저장합니다. 이미 프로필 사진이 있으면 덮어쓰지 않는다.
     *
     * @return bool 저장했으면 true
     */
    public function import(User $user, string $url): bool
    {
        if (! self::isAllowedUrl($url) || $user->avatarAttachment()->exists()) {
            return false;
        }

        $tmp = null;
        try {
            $response = Http::withOptions(['allow_redirects' => false])->timeout(10)->get(self::normalizeUrl($url));
            $body = $response->successful() ? $response->body() : '';
            $maxBytes = UploadAvatarRequest::MAX_FILE_SIZE * 1024;
            if ($body === '' || strlen($body) > $maxBytes) {
                return false;
            }

            // 응답 헤더가 아니라 실제 내용으로 형식을 판정한다
            $mime = (new \finfo(FILEINFO_MIME_TYPE))->buffer($body) ?: '';
            if (! isset(self::MIME_EXT[$mime]) || @getimagesizefromstring($body) === false) {
                return false;
            }

            $tmp = tempnam(sys_get_temp_dir(), 'g7sa');
            if ($tmp === false || file_put_contents($tmp, $body) === false) {
                return false;
            }
            $file = new UploadedFile($tmp, 'avatar.'.self::MIME_EXT[$mime], $mime, null, true);

            $this->attachments->upload($file, User::class, $user->id, 'avatar', AttachmentSourceType::Plugin, SocialCredentials::PLUGIN);

            return true;
        } catch (Throwable $e) {
            // 출하 기본 로그 수준이 error 라 warning 은 남지 않는다
            Log::error('간편 가입 프로필 사진 가져오기 실패', ['user_id' => $user->id, 'error' => $e->getMessage()]);

            return false;
        } finally {
            if (is_string($tmp) && is_file($tmp)) {
                @unlink($tmp);
            }
        }
    }
}
