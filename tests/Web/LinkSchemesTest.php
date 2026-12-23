<?php

declare(strict_types=1);

namespace CoolMS\Core\Tests\Web;

use CoolMS\Core\Web\LinkSchemes;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

use function str_repeat;

final class LinkSchemesTest extends TestCase
{
    /** @return iterable<string, array{string, string}> an address, its scheme */
    public static function allowed(): iterable
    {
        yield 'http' => ['http://example.test/a', 'http'];
        yield 'https' => ['https://example.test/a?b=c:d#e', 'https'];
        yield 'upper case' => ['HTTPS://EXAMPLE.TEST', 'https'];
        yield 'mail' => ['mailto:info@example.test', 'mailto'];
        yield 'telephone' => ['tel:+15550100', 'tel'];
        yield 'a space before it' => [' https://example.test', 'https'];
        yield 'no host' => ['http:///a', 'http'];
    }

    /** @return iterable<string, array{string, string}> an address, its scheme */
    public static function refused(): iterable
    {
        yield 'a script' => ['javascript:alert(1)', 'javascript'];
        yield 'mixed case' => ['JaVaScRiPt:alert(1)', 'javascript'];
        yield 'a tab inside' => ["java\tscript:alert(1)", 'javascript'];
        yield 'a line break inside' => ["java\r\nscript:alert(1)", 'javascript'];
        yield 'a line break before the colon' => ["javascript\n:alert(1)", 'javascript'];
        yield 'a null byte inside' => ["java\0script:alert(1)", 'javascript'];
        yield 'control characters before it' => ["\x01\x1F javascript:alert(1)", 'javascript'];
        yield 'three slashes' => ['javascript:///%0aalert(1)', 'javascript'];
        yield 'a port out of range' => ['javascript://a:99999/%0aalert(1)', 'javascript'];
        yield 'the other script' => ['vbscript:x', 'vbscript'];
        yield 'data' => ['data:text/html,x', 'data'];
        yield 'a file' => ['file:///etc/hosts', 'file'];
        yield 'a blob' => ['blob:https://example.test/1', 'blob'];
        yield 'a scheme with a plus, a dot and a hyphen' => ['a1+b.c-d:x', 'a1+b.c-d'];
    }

    /** @return iterable<string, array{string}> */
    public static function withoutAScheme(): iterable
    {
        yield 'nothing' => [''];
        yield 'a path' => ['/about'];
        yield 'a relative path' => ['about/team'];
        yield 'an anchor' => ['#hours'];
        yield 'a query' => ['?q=a:b'];
        yield 'a colon in a later segment' => ['notes/a:2'];
        yield 'a colon after a slash' => ['/notes:2'];
        yield 'another host' => ['//example.test/a'];
        yield 'an encoded colon' => ['javascript%3Aalert(1)'];
        yield 'a colon first' => [':x'];
        yield 'a digit first' => ['1a:x'];
        yield 'a letter outside ASCII' => ["\u{0458}avascript:x"];
    }

    /** @return iterable<string, array{string}> */
    public static function protocolRelative(): iterable
    {
        yield 'two slashes' => ['//example.test/a'];
        yield 'two backslashes' => ['\\\\server\\share'];
        yield 'a slash and a backslash' => ['/\\example.test'];
        yield 'a backslash and a slash' => ['\\/example.test'];
        yield 'more slashes than two' => ['///example.test'];
        yield 'a space before them' => [' //example.test'];
        yield 'a tab between them' => ["/\t/example.test"];
        yield 'a line break and a null byte between them' => ["/\r\n\0\\\\example.test"];
    }

    /** @return iterable<string, array{string}> */
    public static function notProtocolRelative(): iterable
    {
        yield 'nothing' => [''];
        yield 'one slash' => ['/'];
        yield 'one backslash' => ['\\about'];
        yield 'a path' => ['/about//team'];
        yield 'a relative path' => ['about//team'];
        yield 'an address in a query' => ['?next=//example.test'];
        yield 'an anchor' => ['#//'];
        yield 'an address with a scheme' => ['https://example.test'];
        yield 'encoded slashes' => ['%2F%2Fexample.test'];
    }

    #[Test]
    #[DataProvider('allowed')]
    public function aLinkMayLeadThere(string $address, string $scheme): void
    {
        self::assertSame($scheme, LinkSchemes::of($address));
        self::assertTrue(LinkSchemes::allows($address));
    }

    #[Test]
    #[DataProvider('refused')]
    public function aLinkMayNotLeadThere(string $address, string $scheme): void
    {
        self::assertSame($scheme, LinkSchemes::of($address));
        self::assertFalse(LinkSchemes::allows($address));
    }

    #[Test]
    #[DataProvider('withoutAScheme')]
    public function anAddressWithoutASchemeIsAllowed(string $address): void
    {
        self::assertNull(LinkSchemes::of($address));
        self::assertTrue(LinkSchemes::allows($address));
    }

    #[Test]
    #[DataProvider('protocolRelative')]
    public function anAddressThatLeavesTheSchemeToItsPageIsTold(string $address): void
    {
        self::assertTrue(LinkSchemes::isProtocolRelative($address));
        self::assertNull(LinkSchemes::of($address));
        self::assertTrue(LinkSchemes::allows($address), 'what it may lead to is asked apart');
    }

    #[Test]
    #[DataProvider('notProtocolRelative')]
    public function anyOtherAddressIsNot(string $address): void
    {
        self::assertFalse(LinkSchemes::isProtocolRelative($address));
    }

    #[Test]
    public function aLongAddressIsReadToo(): void
    {
        self::assertFalse(LinkSchemes::allows(str_repeat(' ', 1_000_000) . 'javascript:x'));
        self::assertFalse(LinkSchemes::allows(str_repeat("a\t", 1_000_000) . ':x'));
    }
}
