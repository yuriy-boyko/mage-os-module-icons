<?php
declare(strict_types=1);

namespace MageOS\Icons\Model;

use InvalidArgumentException;
use Magento\Framework\Module\Manager;

/**
 * The icon sets of the shop, configured in di.xml
 */
class IconSets
{
    /**
     * @var array<string,IconSet>|null
     */
    private ?array $iconSets = null;

    /**
     * @param Manager $moduleManager
     * @param array<string,array<string,mixed>> $sets by code: label, sortOrder, disabled, prefix, path or paths,
     *     folder, tags (see etc/di.xml)
     */
    public function __construct(
        private readonly Manager $moduleManager,
        private readonly array $sets = []
    ) {
    }

    /**
     * All sets that have a place to look in, also the disabled ones: their icons may be used in content
     *
     * @return array<string,IconSet> by code, sorted
     */
    public function getAll(): array
    {
        if ($this->iconSets === null) {
            $sets = $this->sets;
            uasort($sets, static fn (array $a, array $b): int
                => (int)($a['sortOrder'] ?? 100) <=> (int)($b['sortOrder'] ?? 100));
            $this->iconSets = [];
            foreach ($sets as $code => $set) {
                $iconSet = $this->create((string)$code, $set);
                if ($iconSet->paths !== [] || $iconSet->folder !== '') {
                    $this->iconSets[$iconSet->code] = $iconSet;
                }
            }
        }

        return $this->iconSets;
    }

    /**
     * The sets to choose from
     *
     * @return array<string,IconSet> by code, sorted
     */
    public function getOffered(): array
    {
        return array_filter($this->getAll(), static fn (IconSet $set): bool => !$set->isDisabled);
    }

    /**
     * Whether di.xml has a set with this code, also when it is disabled or its module is
     *
     * @param string $code
     * @return bool
     */
    public function isKnown(string $code): bool
    {
        return isset($this->sets[$code]);
    }

    /**
     * The set an icon belongs to: the one with the longest prefix
     *
     * @param string $icon
     * @return IconSet|null
     */
    public function getSetOf(string $icon): ?IconSet
    {
        $found = null;
        foreach ($this->getAll() as $set) {
            if ($set->hasIcon($icon) && ($found === null || strlen($set->prefix) > strlen($found->prefix))) {
                $found = $set;
            }
        }

        return $found;
    }

    /**
     * Reads the configuration of a set
     *
     * @param string $code
     * @param array<string,mixed> $set
     * @return IconSet
     */
    private function create(string $code, array $set): IconSet
    {
        $paths = (array)($set['paths'] ?? []);
        if (!empty($set['path'])) {
            $paths[] = $set['path'];
        }
        $isDisabled = filter_var($set['disabled'] ?? false, FILTER_VALIDATE_BOOLEAN);
        // only "disabled" is left when the module with the set was removed
        if ($paths === [] && empty($set['folder']) && !$isDisabled) {
            throw new InvalidArgumentException(sprintf('The icon set "%s" has no "path" or "folder".', $code));
        }

        return new IconSet(
            $code,
            (string)($set['label'] ?? $code),
            trim((string)($set['prefix'] ?? $code), '/'),
            array_values(array_filter(array_map('strval', $paths), $this->isAvailable(...))),
            $this->isAvailable((string)($set['folder'] ?? '')) ? (string)($set['folder'] ?? '') : '',
            $this->isAvailable((string)($set['tags'] ?? '')) ? (string)($set['tags'] ?? '') : '',
            $isDisabled
        );
    }

    /**
     * Whether the module of a path is enabled
     *
     * @param string $path "Module_Name::path", or a path in the theme
     * @return bool
     */
    private function isAvailable(string $path): bool
    {
        return !str_contains($path, '::') || $this->moduleManager->isEnabled(strstr($path, '::', true) ?: '');
    }
}
