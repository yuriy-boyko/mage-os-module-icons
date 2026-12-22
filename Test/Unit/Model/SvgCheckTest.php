<?php
declare(strict_types=1);

namespace MageOS\Icons\Test\Unit\Model;

use MageOS\Icons\Model\SvgCheck;
use MageOS\Icons\Model\UnsafeSvgException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class SvgCheckTest extends TestCase
{
    private const OPEN = '<svg xmlns="http://www.w3.org/2000/svg" xmlns:xlink="http://www.w3.org/1999/xlink">';

    /**
     * @dataProvider unsafeProvider
     */
    #[DataProvider('unsafeProvider')]
    public function testRefuses(string $svg): void
    {
        $this->expectException(UnsafeSvgException::class);
        (new SvgCheck())->parse($svg);
    }

    /**
     * @return array<string,array{string}>
     */
    public static function unsafeProvider(): array
    {
        $svg = static fn (string $content): array => [self::OPEN . $content . '</svg>'];

        return [
            'script' => $svg('<script>alert(1)</script>'),
            'script in capitals' => $svg('<SCRIPT>alert(1)</SCRIPT>'),
            'script with a prefix' => $svg('<s:script xmlns:s="http://www.w3.org/2000/svg">alert(1)</s:script>'),
            'HTML element' => $svg('<g><iframe xmlns="http://www.w3.org/1999/xhtml" src="x"/></g>'),
            'foreignObject' => $svg('<foreignObject><p>x</p></foreignObject>'),
            'style' => $svg('<style>* {display: none}</style>'),
            'link' => $svg('<a href="https://example.com"><path d="M0"/></a>'),
            'image' => $svg('<image href="https://example.com/a.png"/>'),
            'animation of a link' => $svg('<set attributeName="href" to="javascript:alert(1)"/>'),
            'event handler' => $svg('<path onclick="alert(1)"/>'),
            'event handler of the root' => ['<svg xmlns="http://www.w3.org/2000/svg" onload="alert(1)"/>'],
            'Alpine.js' => $svg('<path x-init="alert(1)"/>'),
            'Alpine.js, short' => ['<svg xmlns="http://www.w3.org/2000/svg" :class="alert(1)"/>'],
            'javascript' => $svg('<use xlink:href="javascript:alert(1)"/>'),
            'other file' => $svg('<use href="https://example.com/a.svg#x"/>'),
            'other file in a style' => $svg('<path style="fill: url( https://example.com/a )"/>'),
            'other file without url()' => $svg('<g style="background: image-set(\'https://example.com/a\' 1x)"/>'),
            'other file with src()' => $svg('<g style="background: src(\'https://example.com/a\')"/>'),
            'doctype in UTF-16' => ["\xFF\xFE" . mb_convert_encoding(
                '<?xml version="1.0" encoding="UTF-16"?><!DOCTYPE svg [<!ENTITY a "b">]>' . self::OPEN . '&a;</svg>',
                'UTF-16LE',
                'UTF-8'
            )],
            'CSS escape' => $svg('<path style="fill: \75rl(https://example.com/a)"/>'),
            'doctype' => ['<!DOCTYPE svg [<!ENTITY a "b">]>' . self::OPEN . '&a;</svg>'],
            'CDATA' => $svg('<title><![CDATA[<img src=x onerror=alert(1)>]]></title>'),
            'not XML' => [self::OPEN . '<path>'],
            'not an SVG' => ['<html/>'],
            'empty' => [''],
            'too large' => $svg('<path d="' . str_repeat('M0 0', 30000) . '"/>'),
        ];
    }

    public function testKeepsWhatAnIconNeeds(): void
    {
        $content = '<defs><linearGradient id="a"><stop offset="0" stop-color="red"/></linearGradient></defs>'
            . '<path d="M0" style="fill: url(#a)"/><path fill="url( #a)"/><use xlink:href="#a"/><use href="#a"/>';

        $svg = (new SvgCheck())->parse(self::OPEN . $content . '</svg>');
        $this->assertStringContainsString($content, (string)$svg->saveXML());
    }

    /**
     * Knockout runs data-bind in the pages of Luma
     */
    public function testRemovesDataAttributes(): void
    {
        $svg = (new SvgCheck())->parse(
            '<svg xmlns="http://www.w3.org/2000/svg" data-name="Layer 1" DATA-bind="alert(1)" fill="none">'
            . '<path data-mage-init="{}" data-bind="alert(1)" d="M0"/></svg>'
        );

        $this->assertStringNotContainsStringIgnoringCase('data-', (string)$svg->saveXML());
        $this->assertStringContainsString('fill="none"><path d="M0"/>', (string)$svg->saveXML());
    }

    /**
     * HTML ends this comment at once and would run the script
     */
    public function testRemovesComments(): void
    {
        $svg = (new SvgCheck())->parse(self::OPEN . '<g><!--><script>alert(1)</script>--></g><?php echo 1 ?></svg>');

        $this->assertStringNotContainsString('alert', (string)$svg->saveXML());
        $this->assertStringNotContainsString('echo', (string)$svg->saveXML());
    }
}
