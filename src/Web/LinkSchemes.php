<?php

declare(strict_types=1);

namespace CoolMS\Core\Web;

use function in_array;
use function preg_match;
use function preg_replace;
use function strtolower;

/**
 * Where a link a person wrote may lead: to an `http`, `https`, `mailto` or `tel` address, or to one with no scheme (a
 * path, an anchor, `//host`). Every other scheme is refused.
 *
 * An address is read at least as strictly as a browser reads it: ASCII whitespace and control characters do not count,
 * wherever they stand, and case does not matter. A caller that wants no address on another host refuses `//` itself.
 */
final class LinkSchemes
{
    /** @var list<string> */
    public const array ALLOWED = ['http', 'https', 'mailto', 'tel'];

    /** The scheme in lower case, or null when the address has none. */
    public static function of(string $address): ?string
    {
        $compact = (string) preg_replace('/[\x00-\x20\x7F]+/', '', $address);

        return 1 === preg_match('/^([a-z][a-z0-9+.\-]*):/i', $compact, $match) ? strtolower($match[1]) : null;
    }

    public static function allows(string $address): bool
    {
        $scheme = self::of($address);

        return null === $scheme || in_array($scheme, self::ALLOWED, true);
    }
}
