<?php
declare(strict_types=1);

namespace MageOS\Icons\Model;

/**
 * An icon set of the "sets" argument of IconSets
 */
class IconSet
{
    /**
     * @param string $code
     * @param string $label
     * @param string $prefix start of the icon names, without a slash at the end; '' for the icons of the theme
     * @param string[] $paths asset paths looked up in the theme ("Module_Name::svg/set", "svg")
     * @param string $folder "Module_Name::folder", looked up last; '' for none
     * @param string $tags "Module_Name::file.json" with the words of the icons; '' for none
     * @param bool $isDisabled not offered to choose from; icons that are used already are still printed
     */
    public function __construct(
        public readonly string $code,
        public readonly string $label,
        public readonly string $prefix,
        public readonly array $paths,
        public readonly string $folder = '',
        public readonly string $tags = '',
        public readonly bool $isDisabled = false
    ) {
    }

    /**
     * The name of an icon with the prefix of the set
     *
     * @param string $file path of the file in the set, without ".svg"
     * @return string
     */
    public function getIconName(string $file): string
    {
        return $this->prefix === '' ? $file : $this->prefix . '/' . $file;
    }

    /**
     * Whether an icon name starts with the prefix of the set
     *
     * @param string $icon
     * @return bool
     */
    public function hasIcon(string $icon): bool
    {
        return $this->prefix === '' || str_starts_with($icon, $this->prefix . '/');
    }

    /**
     * The path of an icon in the set, without ".svg"
     *
     * @param string $icon
     * @return string
     */
    public function getFile(string $icon): string
    {
        return $this->prefix === '' ? $icon : substr($icon, strlen($this->prefix) + 1);
    }
}
