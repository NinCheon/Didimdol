<?php

namespace Plugins\Sirsoft\SocialLogin\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Plugins\Sirsoft\SocialLogin\DTO\SocialProfile;
use Plugins\Sirsoft\SocialLogin\Enums\SocialProvider;
use Throwable;

/**
 * 카카오·구글 OAuth 2.0 요청 (인가 주소 만들기 · 코드 교환 · 사용자 정보)
 */
class OAuthClient
{
    /**
     * 제공자 로그인 화면 주소.
     *
     * @param  array{client_id: string, client_secret: string, redirect_uri: string}  $creds  제공자 키
     * @param  string  $state  위조 방지값
     */
    public function authorizeUrl(SocialProvider $provider, array $creds, string $state): string
    {
        return $provider->authorizeUrl().'?'.http_build_query([
            'response_type' => 'code',
            'client_id' => $creds['client_id'],
            'redirect_uri' => $creds['redirect_uri'],
            'state' => $state,
            ...$provider->extraAuthorizeParams(),
        ], '', '&', PHP_QUERY_RFC3986);
    }

    /**
     * 인가 코드로 사용자 정보를 받아옵니다.
     *
     * @param  array{client_id: string, client_secret: string, redirect_uri: string}  $creds  제공자 키
     *
     * @throws SocialLoginException 통신 실패·응답 형식 오류 (provider_error)
     */
    public function fetchProfile(SocialProvider $provider, array $creds, string $code): SocialProfile
    {
        try {
            $token = Http::asForm()->acceptJson()->timeout(15)->post($provider->tokenUrl(), [
                'grant_type' => 'authorization_code',
                'client_id' => $creds['client_id'],
                'client_secret' => $creds['client_secret'],
                'redirect_uri' => $creds['redirect_uri'],
                'code' => $code,
            ]);
            $accessToken = $token->successful() ? (string) $token->json('access_token', '') : '';
            if ($accessToken === '') {
                // 제공자가 준 오류 코드(예: KOE320, invalid_grant)만 남긴다 — 응답 전체에는 토큰이 섞일 수 있다
                Log::error('간편 로그인 토큰 교환 실패', [
                    'provider' => $provider->value,
                    'status' => $token->status(),
                    'error' => $token->json('error_code') ?? $token->json('error'),
                    'description' => $token->json('error_description'),
                ]);

                throw new SocialLoginException('provider_error', 502);
            }

            $profile = Http::withToken($accessToken)->acceptJson()->timeout(15)->get($provider->profileUrl());
            if (! $profile->successful()) {
                Log::error('간편 로그인 사용자 정보 조회 실패', ['provider' => $provider->value, 'status' => $profile->status()]);

                throw new SocialLoginException('provider_error', 502);
            }

            return $this->toProfile($provider, (array) $profile->json());
        } catch (SocialLoginException $e) {
            throw $e;
        } catch (Throwable $e) {
            Log::error('간편 로그인 통신 오류', ['provider' => $provider->value, 'error' => $e->getMessage()]);

            throw new SocialLoginException('provider_error', 502);
        }
    }

    /**
     * 제공자 응답을 공통 형태로 바꿉니다. 이메일은 제공자가 확인했다고 밝힌 것만 쓴다.
     *
     * @param  array<string, mixed>  $data  사용자 정보 응답
     *
     * @throws SocialLoginException 식별자가 없을 때
     */
    public function toProfile(SocialProvider $provider, array $data): SocialProfile
    {
        if ($provider === SocialProvider::Kakao) {
            $account = (array) ($data['kakao_account'] ?? []);
            $profile = (array) ($account['profile'] ?? []);
            $verified = ($account['is_email_verified'] ?? false) === true && ($account['is_email_valid'] ?? false) === true;
            $id = (string) ($data['id'] ?? '');
            $email = $verified ? ($account['email'] ?? null) : null;
            // 카카오는 비즈 앱이 아니면 실명을 주지 않는다 — 닉네임을 이름 칸의 기본값으로도 쓴다
            $nickname = $profile['nickname'] ?? ($data['properties']['nickname'] ?? null);
            $name = $nickname;
            // 기본 프로필 이미지(회색 실루엣)는 가져오지 않는다
            $avatar = ($profile['is_default_image'] ?? false) === true ? null : ($profile['profile_image_url'] ?? ($data['properties']['profile_image'] ?? null));
        } else {
            $id = (string) ($data['sub'] ?? '');
            $email = ($data['email_verified'] ?? false) === true ? ($data['email'] ?? null) : null;
            $name = $data['name'] ?? null;
            $nickname = $data['given_name'] ?? $name;
            $avatar = $data['picture'] ?? null;
        }

        if ($id === '') {
            throw new SocialLoginException('provider_error', 502);
        }

        return new SocialProfile(
            provider: $provider,
            providerUserId: $id,
            email: is_string($email) && filter_var($email, FILTER_VALIDATE_EMAIL) ? mb_strtolower($email) : null,
            name: is_string($name) && $name !== '' ? mb_substr($name, 0, 100) : null,
            nickname: is_string($nickname) && trim($nickname) !== '' ? mb_substr(trim($nickname), 0, 50) : null,
            avatarUrl: is_string($avatar) && ProfileImageImporter::isAllowedUrl($avatar) ? ProfileImageImporter::normalizeUrl($avatar) : null,
        );
    }
}
