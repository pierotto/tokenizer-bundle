<?php

declare(strict_types=1);

namespace Pierotto\TokenizerBundle\Tests\OpenSsl;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Pierotto\TokenizerBundle\Domain\Model\AlgorithmDefinition;
use Pierotto\TokenizerBundle\Infrastructure\OpenSsl\KeyGenerator;

final class KeyGeneratorTest extends TestCase
{
    /**
     * @return iterable<string, array{AlgorithmDefinition}>
     */
    public static function algorithmProvider(): iterable
    {
        yield 'RS256' => [new AlgorithmDefinition('RS256', 'sha256', 2048, \OPENSSL_KEYTYPE_RSA)];
        yield 'RS384' => [new AlgorithmDefinition('RS384', 'sha384', 2048, \OPENSSL_KEYTYPE_RSA)];
        yield 'RS512' => [new AlgorithmDefinition('RS512', 'sha512', 4096, \OPENSSL_KEYTYPE_RSA)];
        yield 'ES256' => [new AlgorithmDefinition('ES256', 'sha256', 256, \OPENSSL_KEYTYPE_EC, 'prime256v1')];
        yield 'ES384' => [new AlgorithmDefinition('ES384', 'sha384', 384, \OPENSSL_KEYTYPE_EC, 'secp384r1')];
        yield 'ES512' => [new AlgorithmDefinition('ES512', 'sha512', 521, \OPENSSL_KEYTYPE_EC, 'secp521r1')];
    }

    #[DataProvider('algorithmProvider')]
    public function testGenerateProducesParseablePrivateAndPublicKey(AlgorithmDefinition $algorithm): void
    {
        $keys = (new KeyGenerator())->generate($algorithm, 'pass');

        $private = \openssl_pkey_get_private($keys['private'], 'pass');
        $this->assertNotFalse($private, \sprintf('Private key for %s must be parseable.', $algorithm->name));

        $public = \openssl_pkey_get_public($keys['public']);
        $this->assertNotFalse($public, \sprintf('Public key for %s must be parseable.', $algorithm->name));

        $details = \openssl_pkey_get_details($private);
        $this->assertNotFalse($details);
        $this->assertSame($algorithm->keyType, $details['type']);
    }

    public function testGenerateWithoutPassphraseProducesUnencryptedPrivateKey(): void
    {
        $algorithm = new AlgorithmDefinition('RS256', 'sha256', 2048, \OPENSSL_KEYTYPE_RSA);

        $keys = (new KeyGenerator())->generate($algorithm, null);

        $private = \openssl_pkey_get_private($keys['private']);
        $this->assertNotFalse($private);
    }

    public function testGenerateThrowsOnInvalidConfig(): void
    {
        $algorithm = new AlgorithmDefinition('BROKEN', 'sha256', 1, \OPENSSL_KEYTYPE_RSA);

        $this->expectException(\RuntimeException::class);

        (new KeyGenerator())->generate($algorithm, null);
    }
}
