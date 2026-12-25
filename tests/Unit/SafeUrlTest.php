<?php

namespace Tests\Unit;

use App\Helper\SafeUrl;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class SafeUrlTest extends TestCase
{
    public static function urls(): array
    {
        $safe = [
            'https://example.com/a?b=c:d', 'HTTP://example.com', 'mailto:a@example.com', 'tel:+441234',
            '/services', 'services', '?a=b:c', '#top', '//example.com', '/a:b',
        ];
        $unsafe = [
            'javascript:alert(1)', 'JavaScript:alert(1)', ' javascript:alert(1)', "java\tscript:alert(1)",
            "\x01javascript:alert(1)", 'data:text/html,x', 'vbscript:x', '', null,
        ];

        return [
            ...array_map(fn ($url) => [$url, $url], $safe),
            ...array_map(fn ($url) => [$url, '#'], $unsafe),
        ];
    }

    #[DataProvider('urls')]
    public function test_it_allows_only_safe_addresses(?string $url, string $expected): void
    {
        $this->assertSame($expected, SafeUrl::clean($url));
    }
}
