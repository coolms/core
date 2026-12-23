<?php

declare(strict_types=1);

namespace CoolMS\Core\Tests\File;

use CoolMS\Core\Exception\UnreadableFileException;
use CoolMS\Core\File\WholeFile;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

use function file_put_contents;
use function restore_error_handler;
use function set_error_handler;
use function str_repeat;
use function stream_wrapper_register;
use function stream_wrapper_unregister;
use function sys_get_temp_dir;
use function tempnam;
use function trigger_error;
use function unlink;

final class WholeFileTest extends TestCase
{
    private string $file;

    #[Test]
    public function aFileIsReadToItsEnd(): void
    {
        $content = str_repeat('0123456789', 5000);
        file_put_contents($this->file, $content);

        self::assertSame($content, WholeFile::read($this->file));
    }

    #[Test]
    public function anEmptyFileIsEmpty(): void
    {
        self::assertSame('', WholeFile::read($this->file));
    }

    /** What the function answers by itself is the control: a part, and no sign of it but a notice. */
    #[Test]
    public function aReadThatBreaksOffIsRefused(): void
    {
        $breaksOff = new class {
            /** @var resource|null */
            public $context;

            private int $reads = 0;

            public function stream_open(): bool
            {
                return true;
            }

            public function stream_read(): string
            {
                if (0 === $this->reads++) {
                    return 'the first part';
                }
                trigger_error('read of 8192 bytes failed with errno=5 Input/output error');

                return '';
            }

            public function stream_eof(): bool
            {
                return $this->reads > 1;
            }

            /** @return array<string, int> */
            public function stream_stat(): array
            {
                return [];
            }
        };
        stream_wrapper_register('breaks-off', $breaksOff::class);
        try {
            self::assertSame('the first part', @file_get_contents('breaks-off://file'));

            $this->assertRefused('breaks-off://file', 'errno=5');
        } finally {
            stream_wrapper_unregister('breaks-off');
        }
    }

    #[Test]
    public function aFolderIsNoEmptyFile(): void
    {
        $this->assertRefused(sys_get_temp_dir(), 'directory');
    }

    #[Test]
    public function aFileThatIsNotThereIsRefused(): void
    {
        unlink($this->file);

        $this->assertRefused($this->file, 'No such file');
    }

    #[Test]
    public function theErrorHandlerInUseStays(): void
    {
        $handler = static fn (): bool => true;
        set_error_handler($handler);
        try {
            $this->assertRefused(sys_get_temp_dir(), 'directory');
            $inUse = set_error_handler(null);
            restore_error_handler();
        } finally {
            restore_error_handler();
        }

        self::assertSame($handler, $inUse);
    }

    protected function setUp(): void
    {
        $this->file = (string) tempnam(sys_get_temp_dir(), 'whole-file-');
    }

    protected function tearDown(): void
    {
        @unlink($this->file);
    }

    private function assertRefused(string $path, string $reason): void
    {
        try {
            WholeFile::read($path);
        } catch (UnreadableFileException $refusal) {
            self::assertSame($path, $refusal->path);
            self::assertStringContainsStringIgnoringCase($reason, $refusal->getMessage());

            return;
        }
        self::fail('A part of a file was taken for the whole.');
    }
}
