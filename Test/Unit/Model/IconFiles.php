<?php
declare(strict_types=1);

namespace MageOS\Icons\Test\Unit\Model;

use MageOS\Icons\Model\IconLocator;
use MageOS\Icons\Model\IconSets;
use Magento\Framework\Component\ComponentRegistrarInterface;
use Magento\Framework\Filesystem\Driver\File;
use Magento\Framework\Module\Manager;
use Magento\Framework\View\Design\Fallback\Rule\RuleInterface;
use Magento\Framework\View\Design\Fallback\RulePool;
use Magento\Framework\View\Design\ThemeInterface;

/**
 * A small theme with icons on the disk: "child" has the parent "parent". For test cases.
 */
trait IconFiles
{
    /**
     * @var string
     */
    private string $root = '';

    /**
     * @param array<string,string> $files content by path; a short text is the drawing of an icon
     */
    private function writeFiles(array $files): void
    {
        $this->root = sys_get_temp_dir() . '/mageos-icons-' . bin2hex(random_bytes(6));
        foreach ($files as $path => $content) {
            $path = $this->root . '/' . $path;
            if (!is_dir(dirname($path))) {
                mkdir(dirname($path), 0777, true);
            }
            file_put_contents($path, preg_match('/^[\w-]*$/', $content) ? $this->draw($content) : $content);
        }
    }

    /**
     * @param string $path
     */
    private function draw(string $path): string
    {
        return '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24"><path d="' . $path . '"/></svg>';
    }

    private function deleteFiles(): void
    {
        if ($this->root !== '' && is_dir($this->root)) {
            (new File())->deleteDirectory($this->root);
        }
    }

    /**
     * @param string $code
     */
    private function createTheme(string $code): ThemeInterface
    {
        $theme = $this->createStub(ThemeInterface::class);
        $theme->method('getId')->willReturn($code);
        $theme->method('getCode')->willReturn($code);
        $theme->method('getFullPath')->willReturn('frontend/' . $code);

        return $theme;
    }

    /**
     * @param array<string,array<string,mixed>> $sets
     * @param string[] $modules the enabled ones
     */
    private function createSets(array $sets, array $modules = ['MageOS_Icons', 'Vendor_Theme']): IconSets
    {
        $manager = $this->createStub(Manager::class);
        $manager->method('isEnabled')->willReturnCallback(static fn ($name): bool => in_array($name, $modules, true));

        return new IconSets($manager, $sets);
    }

    private function createLocator(IconSets $sets): IconLocator
    {
        $rule = $this->createStub(RuleInterface::class);
        $rule->method('getPatternDirs')->willReturnCallback(function (array $params): array {
            $themes = $params['theme']->getId() === 'child' ? ['child', 'parent'] : [$params['theme']->getId()];
            $module = $params['module_name'] ?? null;
            $folders = array_map(
                fn (string $theme): string => $this->root . "/$theme/" . ($module ? "$module/web" : 'web'),
                $themes
            );

            return $module ? [...$folders, $this->root . "/$module/view/base/web"] : $folders;
        });
        $rulePool = $this->createStub(RulePool::class);
        $rulePool->method('getRule')->willReturn($rule);
        $registrar = $this->createStub(ComponentRegistrarInterface::class);
        $registrar->method('getPath')->willReturnCallback(fn ($type, $name): string => $this->root . '/' . $name);

        return new IconLocator($sets, $rulePool, $registrar, new File());
    }
}
