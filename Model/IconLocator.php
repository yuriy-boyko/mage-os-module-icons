<?php
declare(strict_types=1);

namespace MageOS\Icons\Model;

use Magento\Framework\App\Area;
use Magento\Framework\Component\ComponentRegistrar;
use Magento\Framework\Component\ComponentRegistrarInterface;
use Magento\Framework\Exception\FileSystemException;
use Magento\Framework\Filesystem\Driver\File;
use Magento\Framework\View\Design\Fallback\RulePool;
use Magento\Framework\View\Design\ThemeInterface;

/**
 * Finds the SVG files of the icons, for a storefront theme and in any area.
 *
 * The folders are those of Magento's fallback for static files: the theme, its parents, view/frontend and view/base of
 * the module. Magento's asset repository isn't used, because it can only find files with a known name.
 */
class IconLocator
{
    /**
     * Folders of letters, digits, dashes and underscores: no "..", no other file types, no URLs
     */
    private const NAME = '~^[a-z0-9][a-z0-9_-]*(/[a-z0-9][a-z0-9_-]*)*$~iD';

    /**
     * @var array<string,string[]> folders by theme and set
     */
    private array $folders = [];

    /**
     * @param IconSets $iconSets
     * @param RulePool $rulePool
     * @param ComponentRegistrarInterface $componentRegistrar
     * @param File $file
     */
    public function __construct(
        private readonly IconSets $iconSets,
        private readonly RulePool $rulePool,
        private readonly ComponentRegistrarInterface $componentRegistrar,
        private readonly File $file
    ) {
    }

    /**
     * Whether a text can be the name of an icon
     *
     * @param string $icon
     * @return bool
     */
    public function isName(string $icon): bool
    {
        return preg_match(self::NAME, $icon) === 1;
    }

    /**
     * The file of an icon
     *
     * @param string $icon "lucide/heart"
     * @param ThemeInterface $theme
     * @return string|null absolute path, null when there is none
     */
    public function find(string $icon, ThemeInterface $theme): ?string
    {
        $set = $this->isName($icon) ? $this->iconSets->getSetOf($icon) : null;
        if ($set === null) {
            return null;
        }
        foreach ($this->getFolders($set, $theme) as $folder) {
            $path = $folder . '/' . $set->getFile($icon) . '.svg';
            if ($this->isFile($path)) {
                return $path;
            }
        }

        return null;
    }

    /**
     * All icons of a set
     *
     * @param IconSet $set
     * @param ThemeInterface $theme
     * @return array<string,string> absolute paths by icon name, sorted by name
     * @throws FileSystemException
     */
    public function getIcons(IconSet $set, ThemeInterface $theme): array
    {
        $icons = [];
        foreach ($this->getFolders($set, $theme) as $folder) {
            foreach ($this->file->readDirectoryRecursively($folder) as $path) {
                if (!str_ends_with($path, '.svg')) {
                    continue;
                }
                $icon = $set->getIconName(substr($path, strlen($folder) + 1, -4));
                // web/svg of the theme also has the folders of other sets
                if (!isset($icons[$icon]) && $this->isName($icon) && $this->iconSets->getSetOf($icon) === $set) {
                    $icons[$icon] = $path;
                }
            }
        }
        ksort($icons, SORT_NATURAL);

        return $icons;
    }

    /**
     * The files with the words of the icons of a set: the one of its module and "icon-tags.json" next to the icons
     *
     * @param IconSet $set
     * @param ThemeInterface $theme
     * @return string[] absolute paths, the most important last
     */
    public function getTagFiles(IconSet $set, ThemeInterface $theme): array
    {
        $files = array_map(
            static fn (string $folder): string => $folder . '/icon-tags.json',
            array_reverse($this->getFolders($set, $theme))
        );
        if ($set->tags !== '') {
            array_unshift($files, $this->getModulePath($set->tags));
        }

        return array_values(array_filter($files, $this->isFile(...)));
    }

    /**
     * The folders of a set that exist, the most important first
     *
     * @param IconSet $set
     * @param ThemeInterface $theme
     * @return string[]
     */
    private function getFolders(IconSet $set, ThemeInterface $theme): array
    {
        $key = $theme->getFullPath() . '|' . $theme->getId() . '|' . $set->code;
        if (!isset($this->folders[$key])) {
            $folders = [];
            foreach ($set->paths as $path) {
                array_push($folders, ...$this->getThemeFolders($path, $theme));
            }
            if ($set->folder !== '') {
                $folders[] = $this->getModulePath($set->folder);
            }
            $this->folders[$key] = array_values(array_unique(array_filter($folders, $this->isFolder(...))));
        }

        return $this->folders[$key];
    }

    /**
     * Where Magento looks for a static file of the storefront
     *
     * @param string $path "Module_Name::svg/set" or "svg"
     * @param ThemeInterface $theme
     * @return string[]
     */
    private function getThemeFolders(string $path, ThemeInterface $theme): array
    {
        $params = ['area' => Area::AREA_FRONTEND, 'theme' => $theme];
        if (str_contains($path, '::')) {
            [$params['module_name'], $path] = explode('::', $path, 2);
        }

        return array_map(
            static fn (string $folder): string => rtrim($folder, '/') . '/' . trim($path, '/'),
            $this->rulePool->getRule(RulePool::TYPE_STATIC_FILE)->getPatternDirs($params)
        );
    }

    /**
     * The absolute path of a file or folder of a module
     *
     * @param string $path "Module_Name::path"
     * @return string
     */
    private function getModulePath(string $path): string
    {
        [$module, $path] = explode('::', $path, 2);

        return $this->componentRegistrar->getPath(ComponentRegistrar::MODULE, $module) . '/' . trim($path, '/');
    }

    /**
     * Whether a path is a file that can be read
     *
     * @param string $path
     * @return bool
     */
    private function isFile(string $path): bool
    {
        return $this->file->isExists($path) && $this->file->isFile($path) && $this->file->isReadable($path);
    }

    /**
     * Whether a path is a folder
     *
     * @param string $path
     * @return bool
     */
    private function isFolder(string $path): bool
    {
        return $this->file->isExists($path) && $this->file->isDirectory($path);
    }
}
