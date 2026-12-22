<?php
declare(strict_types=1);

namespace MageOS\Icons\Model;

use JsonException;
use Magento\Framework\App\CacheInterface;
use Magento\Framework\App\State;
use Magento\Framework\Exception\FileSystemException;
use Magento\Framework\Filesystem\Driver\File;
use Magento\Framework\Serialize\Serializer\Json;
use Magento\Framework\View\Design\ThemeInterface;
use Psr\Log\LoggerInterface;

/**
 * The icons to choose from, with their drawing and the words they are found by.
 *
 * Content isn't tied to one theme, so the icons of all themes in use are listed; `themes` names them when an icon isn't
 * in every one.
 */
class IconCatalog
{
    public const CACHE_TAG = 'MAGEOS_ICONS';

    /**
     * @param IconSets $iconSets
     * @param IconLocator $locator
     * @param IconReader $reader
     * @param StorefrontThemes $themes
     * @param File $file
     * @param CacheInterface $cache
     * @param Json $json
     * @param State $state
     * @param LoggerInterface $logger
     */
    public function __construct(
        private readonly IconSets $iconSets,
        private readonly IconLocator $locator,
        private readonly IconReader $reader,
        private readonly StorefrontThemes $themes,
        private readonly File $file,
        private readonly CacheInterface $cache,
        private readonly Json $json,
        private readonly State $state,
        private readonly LoggerInterface $logger
    ) {
    }

    /**
     * All icons of an offered set
     *
     * @param string $code
     * @return array<int,array{name:string,set:string,svg:string,tags:string[],themes:string[]}>
     * @throws FileSystemException
     */
    public function getSet(string $code): array
    {
        $set = $this->iconSets->getOffered()[$code] ?? null;
        if ($set === null) {
            return [];
        }
        $themes = $this->themes->getAll();
        // in developer mode a new file is there at once
        $isCached = $this->state->getMode() !== State::MODE_DEVELOPER;
        $key = 'mageos_icons_' . hash('sha256', (string)$this->json->serialize([
            $code, $set->prefix, $set->paths, $set->folder, $set->tags, array_keys($themes),
        ]));
        $cached = $isCached ? $this->cache->load($key) : false;
        if ($cached) {
            return (array)$this->json->unserialize($cached);
        }

        $files = [];
        foreach ($themes as $id => $theme) {
            foreach ($this->locator->getIcons($set, $theme) as $icon => $path) {
                $files[$icon][$id] = $path;
            }
        }
        ksort($files, SORT_NATURAL);
        $icons = $this->describe($files, $themes);
        if ($isCached) {
            $this->cache->save((string)$this->json->serialize($icons), $key, [self::CACHE_TAG]);
        }

        return $icons;
    }

    /**
     * Icons by name, also of disabled sets; names without an icon are left out
     *
     * @param string[] $names
     * @return array<int,array{name:string,set:string,svg:string,tags:string[],themes:string[]}>
     */
    public function getIcons(array $names): array
    {
        $themes = $this->themes->getAll();
        $files = [];
        foreach (array_unique($names) as $name) {
            foreach ($themes as $id => $theme) {
                $path = $this->locator->find($name, $theme);
                if ($path !== null) {
                    $files[$name][$id] = $path;
                }
            }
        }

        return $this->describe($files, $themes);
    }

    /**
     * What the picker shows of the icons
     *
     * @param array<string,array<int|string,string>> $files paths by icon name and theme
     * @param array<int|string,ThemeInterface> $themes
     * @return array<int,array{name:string,set:string,svg:string,tags:string[],themes:string[]}>
     */
    private function describe(array $files, array $themes): array
    {
        $icons = [];
        $tags = [];
        foreach ($files as $name => $paths) {
            $name = (string)$name;
            $set = $this->iconSets->getSetOf($name);
            // a theme can have a file of its own that is refused: the icon isn't printed there
            $drawings = array_filter(array_map($this->draw(...), array_combine($paths, $paths)));
            if ($set === null || $drawings === []) {
                continue;
            }
            $paths = array_intersect($paths, array_keys($drawings));
            $tags[$set->code] ??= $this->getTags($set, $themes);
            $icons[] = [
                'name' => $name,
                'set' => $set->code,
                'svg' => (string)reset($drawings),
                'tags' => $tags[$set->code][$set->getFile($name)] ?? [],
                'themes' => count($paths) === count($themes) ? [] : array_values(array_map(
                    static fn (ThemeInterface $theme): string => (string)$theme->getCode(),
                    array_intersect_key($themes, $paths)
                )),
            ];
        }

        return $icons;
    }

    /**
     * The SVG of a file
     *
     * @param string $path
     * @return string empty when the file can't be used
     */
    private function draw(string $path): string
    {
        $svg = $this->reader->read($path);
        $xml = $svg === null ? '' : (string)$svg->saveXML($svg->documentElement);

        // a page draws an SVG without the namespace, an image doesn't
        return $svg?->documentElement?->namespaceURI === null
            ? (string)preg_replace('/^<svg/i', '<svg xmlns="http://www.w3.org/2000/svg"', $xml)
            : $xml;
    }

    /**
     * The words of the icons of a set
     *
     * @param IconSet $set
     * @param array<int|string,ThemeInterface> $themes
     * @return array<string,string[]> by file name in the set
     */
    private function getTags(IconSet $set, array $themes): array
    {
        $files = [];
        foreach ($themes as $theme) {
            array_push($files, ...$this->locator->getTagFiles($set, $theme));
        }
        $tags = [];
        foreach (array_unique($files) as $file) {
            try {
                $words = json_decode($this->file->fileGetContents($file), true, 4, JSON_THROW_ON_ERROR);
            } catch (JsonException | FileSystemException $e) {
                $this->logger->warning(sprintf('The icon tags %s are not used: %s', $file, $e->getMessage()));
                continue;
            }
            foreach (is_array($words) ? $words : [] as $name => $list) {
                $tags[(string)$name] = array_values(array_filter((array)$list, 'is_string'));
            }
        }

        return $tags;
    }
}
