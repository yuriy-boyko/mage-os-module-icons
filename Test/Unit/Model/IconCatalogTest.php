<?php
declare(strict_types=1);

namespace MageOS\Icons\Test\Unit\Model;

use MageOS\Icons\Model\IconCatalog;
use MageOS\Icons\Model\IconReader;
use MageOS\Icons\Model\StorefrontThemes;
use MageOS\Icons\Model\SvgCheck;
use Magento\Framework\App\CacheInterface;
use Magento\Framework\App\State;
use Magento\Framework\Filesystem\Driver\File;
use Magento\Framework\Serialize\Serializer\Json;
use PHPUnit\Framework\TestCase;
use Psr\Log\LoggerInterface;

class IconCatalogTest extends TestCase
{
    use IconFiles;

    private const SETS = [
        'theme' => ['prefix' => '', 'path' => 'svg'],
        'lucide' => ['folder' => 'MageOS_Icons::icons/lucide', 'tags' => 'MageOS_Icons::tags.json', 'disabled' => true],
    ];

    /**
     * @var array<string,string>
     */
    private array $cached = [];

    protected function setUp(): void
    {
        $this->writeFiles([
            'MageOS_Icons/icons/lucide/heart.svg' => 'own',
            'MageOS_Icons/tags.json' => '{"heart": ["love", 5]}',
            'child/web/svg/logo.svg' => 'child',
            'child/web/svg/both.svg' => 'child',
            'child/web/svg/bad.svg' => '<svg xmlns="http://www.w3.org/2000/svg"><script/></svg>',
            'child/web/svg/icon-tags.json' => '{"logo": ["brand"]}',
            'other/web/svg/both.svg' => 'other',
            'child/web/svg/half.svg' => '<svg><script/></svg>',
            'other/web/svg/half.svg' => '<svg viewBox="0 0 1 1"><path d="M0"/></svg>',
            'other/web/svg/icon-tags.json' => 'not JSON',
        ]);
    }

    protected function tearDown(): void
    {
        $this->deleteFiles();
    }

    public function testListsTheIconsOfAllThemes(): void
    {
        $icons = $this->createCatalog(State::MODE_DEVELOPER)->getSet('theme');

        $this->assertSame(['both', 'half', 'logo'], array_column($icons, 'name'), 'without the unsafe file');
        $this->assertSame([], $icons[0]['themes'], 'in every theme');
        $this->assertStringContainsString('d="child"', $icons[0]['svg']);
        $this->assertSame(['other'], $icons[1]['themes'], 'the file of the other theme is unsafe');
        $this->assertStringStartsWith('<svg xmlns="http://www.w3.org/2000/svg" viewBox', $icons[1]['svg']);
        $this->assertSame(['child'], $icons[2]['themes']);
        $this->assertSame(['brand'], $icons[2]['tags']);
        $this->assertSame([], $this->cached, 'developer mode');
    }

    public function testADisabledSetIsNotOfferedButItsIconsAreKnown(): void
    {
        $catalog = $this->createCatalog(State::MODE_PRODUCTION);

        $this->assertSame([], $catalog->getSet('lucide'));
        $this->assertSame([], $catalog->getSet('typo'));
        $icons = $catalog->getIcons(['lucide/heart', 'lucide/heart', 'gone', '../x']);
        $this->assertCount(1, $icons);
        $this->assertSame('lucide/heart', $icons[0]['name']);
        $this->assertSame('lucide', $icons[0]['set']);
        $this->assertSame(['love'], $icons[0]['tags']);
    }

    public function testCachesInProduction(): void
    {
        $icons = $this->createCatalog(State::MODE_PRODUCTION)->getSet('theme');
        $this->assertCount(1, $this->cached);
        $this->deleteFiles();

        $this->assertSame($icons, $this->createCatalog(State::MODE_PRODUCTION)->getSet('theme'));
    }

    private function createCatalog(string $mode): IconCatalog
    {
        $sets = $this->createSets(self::SETS);
        $themes = $this->createStub(StorefrontThemes::class);
        $themes->method('getAll')->willReturn([
            'child' => $this->createTheme('child'),
            'other' => $this->createTheme('other'),
        ]);
        $cache = $this->createStub(CacheInterface::class);
        $cache->method('load')->willReturnCallback(fn ($key) => $this->cached[$key] ?? false);
        $cache->method('save')->willReturnCallback(function ($data, $key): bool {
            $this->cached[$key] = $data;

            return true;
        });
        $state = $this->createStub(State::class);
        $state->method('getMode')->willReturn($mode);
        $logger = $this->createStub(LoggerInterface::class);
        $file = new File();

        return new IconCatalog(
            $sets,
            $this->createLocator($sets),
            new IconReader($file, new SvgCheck(), $logger),
            $themes,
            $file,
            $cache,
            new Json(),
            $state,
            $logger
        );
    }
}
