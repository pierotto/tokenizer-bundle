<?php

declare(strict_types=1);

namespace Pierotto\TokenizerBundle\Tests\Tokenizer;

use Pierotto\TokenizerBundle\Domain\Token\TokenInterface;

final class DummyToken implements TokenInterface
{
    public function __construct(
        private readonly int $user,
        private readonly ?int $exp = null,
    ) {
    }

    public static function createFromStdObject(\stdClass $token): self
    {
        return new self($token->user, $token->exp ?? null);
    }

    /**
     * @return array<string, int>
     */
    public function jsonSerialize(): array
    {
        $payload = ['user' => $this->user];
        if (null !== $this->exp) {
            $payload['exp'] = $this->exp;
        }

        return $payload;
    }

    public function getUser(): int
    {
        return $this->user;
    }
}
