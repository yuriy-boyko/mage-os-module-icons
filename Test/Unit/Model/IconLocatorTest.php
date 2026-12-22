<?php
declare(strict_types=1);

namespace MageOS\Icons\Test\Unit\Model;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class IconLocatorTest extends TestCase
{
    use IconFiles;

    private const SETS = [
        'theme' => ['prefix' => '', 'paths' => ['MageOS_Icons::svg', 'Vendor_Theme::svg', 'svg'], 'sortOrder' => 40],
        'lucide' => ['paths' => ['MageOS_Icons::svg/lucide', 'Vendor_Theme::svg/lucide', 'svg/lucide'],
            'folder' => 'MageOS_Icons::icons/lucide', 'sortOrder' => 10],
        'solid' => ['prefix' => 'vendor/solid', 'path' => 'Vendor_Theme::svg/vendor/solid', 'sortOrder' => 20],
    ];

    protected function setUp(): void
    {
        $this->writeFiles([
            'MageOS_Icons/icons/lucide/heart.svg' => 'own',
            'MageOS_Icons/icons/lucide/star.svg' => 'own',
            'MageOS_Icons/icons/lucide/truck.svg' => 'own',
            'MageOS_Icons/icons/lucide/LICENSE' => 'text',
            'Vendor_Theme/view/base/web/svg/lucide/heart.svg' => 'vendor',
            'Vendor_Theme/view/base/web/svg/lucide/star.svg' => 'vendor',
            'Vendor_Theme/view/base/web/svg/vendor/solid/heart.svg' => 'vendor',
            'child/MageOS_Icons/web/svg/lucide/heart.svg' => 'child',
            'child/web/svg/logo.svg' => 'child',
            'child/web/svg/usp/fast.svg' => 'child',
            'child/web/svg/lucide/mine.svg' => 'child',
            'child/web/svg/not an icon.svg' => 'child',
            'child/web/svg/icon-tags.json' => '{"logo": ["brand"]}',
            'parent/web/svg/logo.svg' => 'parent',
            'parent/web/svg/parent-only.svg' => 'parent',
            'parent/Vendor_Theme/web/svg/loader.svg' => 'parent',
            'secret.svg' => 'secret',
        ]);
    }

    protected function tearDown(): void
    {
        $this->deleteFiles();
    }

    /**
     * @dataProvider iconProvider
     * @param string $icon
     * @param string|null $expected
     * @param string[] $modules
     */
    #[DataProvider('iconProvider')]
    public function testFindsTheFirstFile(
        string $icon,
        ?string $expected,
        array $modules = ['MageOS_Icons', 'Vendor_Theme']
    ): void {
        $path = $this->createLocator($this->createSets(self::SETS, $modules))->find($icon, $this->createTheme('child'));

        $this->assertSame($expected, $path === null ? null : substr($path, strlen($this->root) + 1));
    }

    /**
     * @return array<string,array{0:string,1:?string,2?:string[]}>
     */
    public static function iconProvider(): array
    {
        $luma = ['MageOS_Icons'];

        return [
            'theme override' => ['lucide/heart', 'child/MageOS_Icons/web/svg/lucide/heart.svg'],
            'other module before our own' => ['lucide/star', 'Vendor_Theme/view/base/web/svg/lucide/star.svg'],
            'our own when it lacks the icon' => ['lucide/truck', 'MageOS_Icons/icons/lucide/truck.svg'],
            'our own without it' => ['lucide/star', 'MageOS_Icons/icons/lucide/star.svg', $luma],
            'added to a set by the theme' => ['lucide/mine', 'child/web/svg/lucide/mine.svg'],
            'longer prefix' => ['vendor/solid/heart', 'Vendor_Theme/view/base/web/svg/vendor/solid/heart.svg'],
            'set of a disabled module' => ['vendor/solid/heart', null, $luma],
            'theme icon' => ['logo', 'child/web/svg/logo.svg'],
            'parent theme' => ['parent-only', 'parent/web/svg/parent-only.svg'],
            'subfolder' => ['usp/fast', 'child/web/svg/usp/fast.svg'],
            'theme folder of a module' => ['loader', 'parent/Vendor_Theme/web/svg/loader.svg'],
            'theme folder of a disabled module' => ['loader', null, $luma],
            'missing' => ['lucide/nothing', null],
            'outside' => ['../../../secret', null],
            'outside of a set' => ['lucide/../../../secret', null],
            'absolute' => ['/secret', null],
            'other file' => ['LICENSE.txt', null],
            'line break' => ["logo\n", null],
            'empty' => ['', null],
        ];
    }

    public function testListsTheIconsOfASet(): void
    {
        $sets = $this->createSets(self::SETS);
        $locator = $this->createLocator($sets);
        $theme = $this->createTheme('child');

        $this->assertSame(
            ['lucide/heart', 'lucide/mine', 'lucide/star', 'lucide/truck'],
            array_keys($locator->getIcons($sets->getAll()['lucide'], $theme))
        );
        // without the icons of the other sets and names that can't be used
        $icons = $locator->getIcons($sets->getAll()['theme'], $theme);
        $this->assertSame(['loader', 'logo', 'parent-only', 'usp/fast'], array_keys($icons));
        $this->assertStringEndsWith('/child/web/svg/logo.svg', $icons['logo']);
    }

    public function testFindsTheTagFiles(): void
    {
        $sets = $this->createSets(self::SETS);

        $this->assertSame(
            [$this->root . '/child/web/svg/icon-tags.json'],
            $this->createLocator($sets)->getTagFiles($sets->getAll()['theme'], $this->createTheme('child'))
        );
    }
}
