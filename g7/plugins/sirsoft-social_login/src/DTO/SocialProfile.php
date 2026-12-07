<?php

namespace Plugins\Sirsoft\SocialLogin\DTO;

use Plugins\Sirsoft\SocialLogin\Enums\SocialProvider;

/**
 * 제공자가 알려 준 사용자 정보 (불변 Value Object)
 *
 * email 은 제공자가 「확인된 이메일」 이라고 밝힌 경우에만 채운다. 확인되지 않은 이메일로 기존 회원을
 * 판정하거나 가입 이메일을 고정하면 남의 이메일을 쓰는 우회로가 된다.
 * avatarUrl 은 제공자 이미지 서버 주소이며, 기본(빈) 프로필 이미지는 담지 않는다.
 */
final readonly class SocialProfile
{
    public function __construct(
        public SocialProvider $provider,
        public string $providerUserId,
        public ?string $email,
        public ?string $name,
        public ?string $nickname = null,
        public ?string $avatarUrl = null,
    ) {}

    /**
     * 캐시 저장용 배열.
     *
     * @return array{provider: string, provider_user_id: string, email: ?string, name: ?string, nickname: ?string, avatar_url: ?string}
     */
    public function toArray(): array
    {
        return [
            'provider' => $this->provider->value,
            'provider_user_id' => $this->providerUserId,
            'email' => $this->email,
            'name' => $this->name,
            'nickname' => $this->nickname,
            'avatar_url' => $this->avatarUrl,
        ];
    }

    /**
     * 캐시에서 되살립니다.
     *
     * @param  array<string, mixed>  $data  저장된 값
     */
    public static function fromArray(array $data): self
    {
        return new self(
            SocialProvider::from($data['provider']),
            (string) $data['provider_user_id'],
            $data['email'] ?? null,
            $data['name'] ?? null,
            $data['nickname'] ?? null,
            $data['avatar_url'] ?? null,
        );
    }
}
