<?php

declare(strict_types=1);

namespace Pierotto\TokenizerBundle\Tests\Tokenizer;

use PHPUnit\Framework\TestCase;
use Pierotto\TokenizerBundle\Domain\Exception\ExpiredTokenException;
use Pierotto\TokenizerBundle\Domain\Exception\KeyLoadingException;
use Pierotto\TokenizerBundle\Domain\Exception\TokenDecodeException;
use Pierotto\TokenizerBundle\Domain\Model\AlgorithmDefinition;
use Pierotto\TokenizerBundle\Infrastructure\Jwt\TokenEncoder;
use Pierotto\TokenizerBundle\Infrastructure\OpenSsl\KeyGenerator;

final class TokenizerTest extends TestCase
{
    private TokenEncoder $tokenizer;

    private string $privateKeyFile;

    private string $publicKeyFile;

    protected function setUp(): void
    {
        $algorithm = new AlgorithmDefinition(
            name: 'RS256',
            digest: 'sha256',
            keyBit: 2048,
            keyType: \OPENSSL_KEYTYPE_RSA,
        );

        $keyGenerator = new KeyGenerator();
        $keys = $keyGenerator->generate($algorithm, 'test');

        $this->privateKeyFile = \tempnam(\sys_get_temp_dir(), 'jwt_priv_');
        $this->publicKeyFile = \tempnam(\sys_get_temp_dir(), 'jwt_pub_');

        \file_put_contents($this->privateKeyFile, $keys['private']);
        \file_put_contents($this->publicKeyFile, $keys['public']);

        $this->tokenizer = new TokenEncoder(
            privateKeyFile: $this->privateKeyFile,
            publicKeyFile: $this->publicKeyFile,
            passphrase: 'test',
            algorithm: $algorithm,
        );
    }

    public function testEncodeAndDecode(): void
    {
        $original = new DummyToken(42);
        $token = $this->tokenizer->encode($original);

        /** @var DummyToken $decoded */
        $decoded = $this->tokenizer->decode($token, DummyToken::class);

        $this->assertSame(42, $decoded->getUser());
    }

    public function testDecodeExpiredTokenThrowsExpiredTokenException(): void
    {
        $expired = new DummyToken(42, \time() - 3600);
        $token = $this->tokenizer->encode($expired);

        $this->expectException(ExpiredTokenException::class);
        $this->expectExceptionMessage('The provided token has expired. Please request a new token.');

        $this->tokenizer->decode($token, DummyToken::class);
    }

    public function testDecodeMalformedTokenThrowsTokenDecodeException(): void
    {
        $this->expectException(TokenDecodeException::class);

        $this->tokenizer->decode('not.a.valid.jwt', DummyToken::class);
    }

    public function testDecodeWithWrongPublicKeyThrowsTokenDecodeException(): void
    {
        $token = $this->tokenizer->encode(new DummyToken(7));

        $algorithm = new AlgorithmDefinition(
            name: 'RS256',
            digest: 'sha256',
            keyBit: 2048,
            keyType: \OPENSSL_KEYTYPE_RSA,
        );
        $otherKeys = (new KeyGenerator())->generate($algorithm, 'test');
        $otherPub = \tempnam(\sys_get_temp_dir(), 'jwt_pub_');
        \file_put_contents($otherPub, $otherKeys['public']);

        $foreign = new TokenEncoder(
            privateKeyFile: $this->privateKeyFile,
            publicKeyFile: $otherPub,
            passphrase: 'test',
            algorithm: $algorithm,
        );

        try {
            $this->expectException(TokenDecodeException::class);
            $foreign->decode($token, DummyToken::class);
        } finally {
            @\unlink($otherPub);
        }
    }

    public function testDecodeWithoutFactoryMethodThrowsTokenDecodeException(): void
    {
        $token = $this->tokenizer->encode(new DummyToken(1));

        $this->expectException(TokenDecodeException::class);
        $this->expectExceptionMessage('must implement static method createFromStdObject()');

        $this->tokenizer->decode($token, \stdClass::class);
    }

    public function testEncodeWithMissingPrivateKeyThrowsKeyLoadingException(): void
    {
        $algorithm = new AlgorithmDefinition(
            name: 'RS256',
            digest: 'sha256',
            keyBit: 2048,
            keyType: \OPENSSL_KEYTYPE_RSA,
        );
        $encoder = new TokenEncoder(
            privateKeyFile: '/nonexistent/private.pem',
            publicKeyFile: $this->publicKeyFile,
            passphrase: 'test',
            algorithm: $algorithm,
        );

        $this->expectException(KeyLoadingException::class);

        $encoder->encode(new DummyToken(1));
    }

    protected function tearDown(): void
    {
        @\unlink($this->privateKeyFile);
        @\unlink($this->publicKeyFile);
    }
}
