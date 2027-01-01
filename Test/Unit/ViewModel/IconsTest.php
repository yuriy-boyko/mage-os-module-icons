<?php
declare(strict_types=1);

namespace MageOS\Icons\Test\Unit\ViewModel;

use MageOS\Icons\Model\IconReader;
use MageOS\Icons\Model\StorefrontThemes;
use MageOS\Icons\Model\SvgCheck;
use MageOS\Icons\Test\Unit\Model\IconFiles;
use MageOS\Icons\ViewModel\Icons;
use Magento\Framework\Escaper;
use Magento\Framework\Filesystem\Driver\File;
use Magento\Framework\Math\Random;
use PHPUnit\Framework\TestCase;
use Psr\Log\LoggerInterface;

class IconsTest extends TestCase
{
    use IconFiles;

    private const NS = 'xmlns="http://www.w3.org/2000/svg"';

    protected function setUp(): void
    {
        $this->writeFiles([
            'child/web/svg/icon.svg' => 'M0',
            'child/web/svg/stroke.svg' => '<svg ' . self::NS . ' class="old" stroke-width="2" width="10">'
                . '<title>Old</title><path d="M0"/></svg>',
            'child/web/svg/ids.svg' => '<svg ' . self::NS . ' xmlns:xlink="http://www.w3.org/1999/xlink" fill="#abc">'
                . '<g id="a"/>'
                . '<path fill="url(#a)" stroke="#abc" d="M0"/><use xlink:href="#a"/></svg>',
            'child/web/svg/words.svg' => '<svg ' . self::NS . ' aria-label="Buy a gift" aria-labelledby="t a">'
                . '<title id="t">Gift</title><g id="a"/><path id="fff" fill="#fff" stroke="#fff" d="M0"/>'
                . '<path id="x:y" style="fill: url(\'#fff\'); stroke: #fff" mask="URL( #x:y )" d="M0"/></svg>',
            'child/web/svg/bad.svg' => '<svg ' . self::NS . ' onload="alert(1)"/>',
        ]);
    }

    protected function tearDown(): void
    {
        $this->deleteFiles();
    }

    public function testPrintsADecoration(): void
    {
        $this->assertSame(
            '<svg ' . self::NS . ' viewBox="0 0 24 24" class="big" width="20" height="24" aria-hidden="true">'
            . '<path d="M0"/></svg>',
            $this->createIcons()->renderHtml('icon', ' big ', 20)
        );
    }

    public function testTheArgumentsReplaceWhatTheFileHas(): void
    {
        $html = $this->createIcons()->renderHtml('stroke', '', null, null, [
            'title' => '</title><script>alert(1)</script>',
            'stroke-width' => 1.5,
            ':class' => "{'a\"b': open}",
            'bad name' => 'x',
        ]);

        $this->assertStringContainsString('stroke-width="1.5"', $html);
        $this->assertStringContainsString('width="10"', $html);
        $this->assertStringContainsString('class="old"', $html);
        $this->assertStringContainsString('role="img"', $html);
        $this->assertStringContainsString('&quot;b', $html);
        $this->assertStringNotContainsString('bad name', $html);
        $this->assertStringNotContainsString('<script', $html);
        $this->assertStringNotContainsString('Old', $html);
        $this->assertStringNotContainsString('aria-hidden', $html);
    }

    public function testTheSameIdIsNeverPrintedTwice(): void
    {
        $icons = $this->createIcons(['aaaaaaaa', 'bbbbbbbb']);
        $first = $icons->renderHtml('ids');

        $this->assertStringContainsString('<g id="a-aaaaaaaa"/>', $first);
        $this->assertStringContainsString('fill="url(#a-aaaaaaaa)"', $first);
        $this->assertStringContainsString('xlink:href="#a-aaaaaaaa"', $first);
        $this->assertSame(2, substr_count($first, '"#abc"'), 'a colour is not an id');
        $this->assertStringContainsString('id="a-bbbbbbbb"', $icons->renderHtml('ids'));
    }

    public function testColoursAndWordsThatEqualAnIdAreKept(): void
    {
        $html = $this->createIcons()->renderHtml('words');

        $this->assertStringContainsString('<path id="fff-aaaaaaaa" fill="#fff" stroke="#fff"', $html);
        // printed with escapeHtmlAttr
        $this->assertStringContainsString('aria-label="Buy a gift"', html_entity_decode($html));
        $this->assertStringContainsString('aria-labelledby="t-aaaaaaaa a-aaaaaaaa"', html_entity_decode($html));
        $this->assertStringContainsString("fill: url('#fff-aaaaaaaa'); stroke: #fff", html_entity_decode($html));
        $this->assertStringContainsString('mask="URL( #x:y-aaaaaaaa )"', $html);
    }

    public function testPrintsNothingInsteadOfFailing(): void
    {
        $icons = $this->createIcons();

        $this->assertSame('', $icons->renderHtml('gone'));
        $this->assertSame('', $icons->renderHtml('../icon'));
        $this->assertSame('', $icons->renderHtml(''));
        $this->assertSame('', $icons->renderHtml('bad'));
    }

    /**
     * @param string[] $random
     */
    private function createIcons(array $random = ['aaaaaaaa']): Icons
    {
        $themes = $this->createStub(StorefrontThemes::class);
        $themes->method('getCurrent')->willReturn($this->createTheme('child'));
        $randomizer = $this->createStub(Random::class);
        $randomizer->method('getRandomString')->willReturnOnConsecutiveCalls(...array_values($random));

        return new Icons(
            $this->createLocator($this->createSets(['theme' => ['prefix' => '', 'path' => 'svg']])),
            new IconReader(new File(), new SvgCheck(), $this->createStub(LoggerInterface::class)),
            $themes,
            new Escaper(),
            $randomizer
        );
    }
}
