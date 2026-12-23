<?php

declare(strict_types=1);

namespace CoolMS\Core\Exception;

use function sprintf;

/** A file that is not there, may not be read, or could not be read to its end ({@see \CoolMS\Core\File\WholeFile}). */
final class UnreadableFileException extends RuntimeException
{
    public function __construct(public readonly string $path, string $reason)
    {
        parent::__construct(sprintf('Cannot read "%s" whole: %s', $path, $reason));
    }
}
