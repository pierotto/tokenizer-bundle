<?php

declare(strict_types=1);

namespace Pierotto\TokenizerBundle\Tests\DependencyInjection;

use PHPUnit\Framework\TestCase;
use Pierotto\TokenizerBundle\Application\Factory\AlgorithmFactory;
use Pierotto\TokenizerBundle\Application\Token\Tokenizer;
use Pierotto\TokenizerBundle\Domain\Exception\InvalidAlgorithmException;
use Pierotto\TokenizerBundle\Domain\Model\AlgorithmDefinition;
use Pierotto\TokenizerBundle\Domain\Token\TokenEncoderInterface;
use Pierotto\TokenizerBundle\Infrastructure\Jwt\TokenEncoder;
use Pierotto\TokenizerBundle\Infrastructure\OpenSsl\KeyGenerator;
use Pierotto\TokenizerBundle\Infrastructure\Symfony\Command\GenerateKeysCommand;
use Pierotto\TokenizerBundle\Infrastructure\Symfony\DependencyInjection\TokenizerExtension;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\Filesystem\Filesystem;

final class TokenizerExtensionTest extends TestCase
{
    public function testLoadRegistersAllServiceDefinitionsWithDefaults(): void
    {
        $container = $this->loadExtension([
            'tokenizer' => [
                'private_key' => '/tmp/private.pem',
                'public_key' => '/tmp/public.pem',
            ],
        ]);

        $this->assertTrue($container->hasDefinition(Tokenizer::class));
        $this->assertTrue($container->hasDefinition(TokenEncoderInterface::class));
        $this->assertTrue($container->hasDefinition(GenerateKeysCommand::class));
        $this->assertTrue($container->hasDefinition(AlgorithmFactory::class));
        $this->assertTrue($container->hasDefinition(AlgorithmDefinition::class));
        $this->assertTrue($container->hasDefinition(KeyGenerator::class));

        $this->assertTrue($container->getDefinition(Tokenizer::class)->isPublic());
        $this->assertTrue($container->getDefinition(GenerateKeysCommand::class)->isPublic());
        $this->assertContains('console.command', \array_keys($container->getDefinition(GenerateKeysCommand::class)->getTags()));
    }

    public function testLoadCompilesAndInstantiatesTokenizerWithDefaults(): void
    {
        $container = $this->loadExtension([
            'tokenizer' => [
                'private_key' => '/tmp/private.pem',
                'public_key' => '/tmp/public.pem',
            ],
        ]);
        $container->compile();

        $tokenizer = $container->get(Tokenizer::class);
        $this->assertInstanceOf(Tokenizer::class, $tokenizer);

        $command = $container->get(GenerateKeysCommand::class);
        $this->assertInstanceOf(GenerateKeysCommand::class, $command);
    }

    public function testLoadFailsForUnknownAlgorithm(): void
    {
        $this->expectException(InvalidAlgorithmException::class);

        $container = $this->loadExtension([
            'tokenizer' => [
                'algorithm' => 'XX999',
                'private_key' => '/tmp/private.pem',
                'public_key' => '/tmp/public.pem',
            ],
        ]);
        $container->getDefinition(AlgorithmDefinition::class)->setPublic(true);
        $container->compile();
        $container->get(AlgorithmDefinition::class);
    }

    public function testLoadConfiguresCustomAlgorithm(): void
    {
        $container = $this->loadExtension([
            'tokenizer' => [
                'algorithm' => 'ES256',
                'private_key' => '/tmp/private.pem',
                'public_key' => '/tmp/public.pem',
            ],
        ]);
        $container->getDefinition(AlgorithmDefinition::class)->setPublic(true);
        $container->compile();

        $algorithm = $container->get(AlgorithmDefinition::class);
        $this->assertInstanceOf(AlgorithmDefinition::class, $algorithm);
        $this->assertSame('ES256', $algorithm->name);
        $this->assertSame('prime256v1', $algorithm->curve);
    }

    public function testTokenEncoderWiredWithConfiguredKeyPaths(): void
    {
        $container = $this->loadExtension([
            'tokenizer' => [
                'private_key' => '/etc/keys/priv.pem',
                'public_key' => '/etc/keys/pub.pem',
                'passphrase' => 'secret',
            ],
        ]);
        $container->getDefinition(TokenEncoderInterface::class)->setPublic(true);
        $container->compile();

        $encoder = $container->get(TokenEncoderInterface::class);
        $this->assertInstanceOf(TokenEncoder::class, $encoder);
    }

    public function testAlgorithmsParameterContainsAsymmetricOnly(): void
    {
        $container = $this->loadExtension([
            'tokenizer' => [
                'private_key' => '/tmp/private.pem',
                'public_key' => '/tmp/public.pem',
            ],
        ]);

        $algorithms = $container->getParameter('tokenizer_algorithms');
        $this->assertIsArray($algorithms);
        $this->assertSame(['RS256', 'RS384', 'RS512', 'ES256', 'ES384', 'ES512'], \array_keys($algorithms));
        $this->assertArrayNotHasKey('HS256', $algorithms);
    }

    /**
     * @param array<string, array<string, mixed>> $config
     */
    private function loadExtension(array $config): ContainerBuilder
    {
        $container = new ContainerBuilder();
        $container->register('filesystem', Filesystem::class);
        (new TokenizerExtension())->load($config, $container);

        return $container;
    }
}
