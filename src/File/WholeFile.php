<?php

declare(strict_types=1);

namespace CoolMS\Core\File;

use CoolMS\Core\Exception\UnreadableFileException;

use function file_get_contents;
use function restore_error_handler;
use function set_error_handler;

/**
 * A file read to its end, or an exception. When a disk fails in the middle of a read, `file_get_contents()` answers
 * what it had until then, or an empty string, and only raises a notice: whoever keeps that answer keeps a part.
 */
final class WholeFile
{
    /** @throws UnreadableFileException */
    public static function read(string $path): string
    {
        /** @var string|null $failure */
        $failure = null;
        set_error_handler(static function (int $level, string $message) use (&$failure): bool {
            $failure ??= $message;

            return true;
        });
        try {
            $content = file_get_contents($path);
        } finally {
            restore_error_handler();
        }
        if (false === $content || null !== $failure) {
            throw new UnreadableFileException($path, $failure ?? 'no reason given');
        }

        return $content;
    }
}
