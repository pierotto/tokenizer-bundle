<?php

declare(strict_types=1);

namespace Pierotto\TokenizerBundle\Tests\Command;

use PHPUnit\Framework\TestCase;
use Pierotto\TokenizerBundle\Domain\Model\AlgorithmDefinition;
use Pierotto\TokenizerBundle\Infrastructure\OpenSsl\KeyGenerator;
use Pierotto\TokenizerBundle\Infrastructure\Symfony\Command\GenerateKeysCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Tester\CommandTester;
use Symfony\Component\Filesystem\Filesystem;

final class GenerateKeysCommandTest extends TestCase
{
    private string $tmpDir;

    private string $privateKey;

    private string $publicKey;

    protected function setUp(): void
    {
        $this->tmpDir = \sys_get_temp_dir() . '/tokenizer-cmd-' . \uniqid('', true);
        \mkdir($this->tmpDir);
        $this->privateKey = $this->tmpDir . '/private.pem';
        $this->publicKey = $this->tmpDir . '/public.pem';
    }

    protected function tearDown(): void
    {
        @\unlink($this->privateKey);
        @\unlink($this->publicKey);
        @\rmdir($this->tmpDir);
    }

    public function testExecuteWritesKeyPair(): void
    {
        $command = $this->createCommand();
        $tester = new CommandTester($command);

        $exitCode = $tester->execute([]);

        $this->assertSame(Command::SUCCESS, $exitCode);
        $this->assertFileExists($this->privateKey);
        $this->assertFileExists($this->publicKey);
        $this->assertStringContainsString('Done!', $tester->getDisplay());

        $this->assertNotFalse(\openssl_pkey_get_private('file://' . $this->privateKey, 'pass'));
        $this->assertNotFalse(\openssl_pkey_get_public('file://' . $this->publicKey));
    }

    public function testExecuteFailsWhenKeysAlreadyExist(): void
    {
        \file_put_contents($this->privateKey, 'existing');

        $command = $this->createCommand();
        $tester = new CommandTester($command);

        $exitCode = $tester->execute([]);

        $this->assertSame(Command::FAILURE, $exitCode);
        $this->assertStringContainsString('Key already exist!', $tester->getDisplay());
        $this->assertFileDoesNotExist($this->publicKey);
    }

    private function createCommand(): GenerateKeysCommand
    {
        return new GenerateKeysCommand(
            passphrase: 'pass',
            privateKey: $this->privateKey,
            publicKey: $this->publicKey,
            algorithmDefinition: new AlgorithmDefinition('RS256', 'sha256', 2048, \OPENSSL_KEYTYPE_RSA),
            filesystem: new Filesystem(),
            keyGenerator: new KeyGenerator(),
        );
    }
}
