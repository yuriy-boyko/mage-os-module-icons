<?php
declare(strict_types=1);

namespace MageOS\Icons\ViewModel;

use DOMDocument;
use DOMElement;
use MageOS\Icons\Model\IconLocator;
use MageOS\Icons\Model\IconReader;
use MageOS\Icons\Model\StorefrontThemes;
use Magento\Framework\Escaper;
use Magento\Framework\Math\Random;
use Magento\Framework\View\Element\Block\ArgumentInterface;

/**
 * Prints icons as inline SVG, in every theme
 */
class Icons implements ArgumentInterface
{
    /**
     * The aria attributes that hold ids; the others are text or a state
     */
    private const ARIA_IDS = [
        'aria-labelledby', 'aria-describedby', 'aria-controls', 'aria-owns', 'aria-flowto', 'aria-details',
        'aria-activedescendant', 'aria-errormessage',
    ];

    /**
     * @param IconLocator $locator
     * @param IconReader $reader
     * @param StorefrontThemes $themes
     * @param Escaper $escaper
     * @param Random $random
     */
    public function __construct(
        private readonly IconLocator $locator,
        private readonly IconReader $reader,
        private readonly StorefrontThemes $themes,
        private readonly Escaper $escaper,
        private readonly Random $random
    ) {
    }

    /**
     * The SVG of an icon; nothing when the theme doesn't have it or the file can't be used
     *
     * Without a title or an "aria-label" the icon is decoration and hidden from screen readers.
     *
     * @param string $icon "lucide/heart", or "my-icon" for web/svg/my-icon.svg of the theme
     * @param string $classNames
     * @param int|null $width in px, null for the one in the file
     * @param int|null $height in px, null for the one in the file
     * @param array<string,mixed> $attributes more attributes of the svg element; "title" is printed as its title
     * @return string
     */
    public function renderHtml(
        string $icon,
        string $classNames = '',
        ?int $width = 24,
        ?int $height = 24,
        array $attributes = []
    ): string {
        $theme = $this->themes->getCurrent();
        $path = $theme === null ? null : $this->locator->find($icon, $theme);
        $svg = $path === null ? null : $this->reader->read($path);
        $root = $svg?->documentElement;
        if ($svg === null || $root === null) {
            return '';
        }
        $title = trim((string)($attributes['title'] ?? ''));
        unset($attributes['title']);
        if (trim($classNames) !== '') {
            $attributes['class'] = trim($classNames);
        }
        $attributes += array_filter(['width' => $width, 'height' => $height]);
        $attributes += $title !== '' || !empty($attributes['aria-label'])
            ? ['role' => 'img']
            : ['aria-hidden' => 'true'];

        $this->makeIdsUnique($svg);

        return $this->toHtml($root, $attributes, $title);
    }

    /**
     * Writes the svg element with the attributes of the file and the given ones, which win.
     *
     * Not with DOM: it refuses the attributes of Alpine.js (":class").
     *
     * @param DOMElement $root
     * @param array<string,mixed> $attributes
     * @param string $title
     * @return string
     */
    private function toHtml(DOMElement $root, array $attributes, string $title): string
    {
        $all = ['xmlns' => 'http://www.w3.org/2000/svg'];
        foreach ($root->attributes as $attribute) {
            $all[$attribute->nodeName] = $attribute->nodeValue;
        }
        $html = '<svg';
        foreach (array_replace($all, $attributes) as $name => $value) {
            if ($value === null || !preg_match('/^[a-z_:@][\w:.@-]*$/iD', (string)$name)) {
                continue;
            }
            $value = is_bool($value) ? ($value ? 'true' : 'false') : (string)$value;
            $html .= ' ' . $name . '="' . $this->escaper->escapeHtmlAttr($value, false) . '"';
        }
        $html .= '>' . ($title === '' ? '' : '<title>' . $this->escaper->escapeHtml($title) . '</title>');
        foreach ($root->childNodes as $child) {
            // a given title replaces the one of the file
            if ($child instanceof DOMElement && !($title !== '' && $child->localName === 'title')) {
                $html .= $root->ownerDocument?->saveXML($child);
            }
        }

        return $html . '</svg>';
    }

    /**
     * Gives the ids in an SVG (gradients, masks) an end of their own: the same id twice breaks the second icon.
     *
     * Random and not a counter, because blocks are cached on their own. References are only looked for where SVG has
     * them: a colour like "#fff" or a word of an "aria-label" can equal an id.
     *
     * @param DOMDocument $svg
     * @return void
     */
    private function makeIdsUnique(DOMDocument $svg): void
    {
        $elements = iterator_to_array($svg->getElementsByTagName('*'));
        $ids = [];
        foreach ($elements as $element) {
            if ($element->hasAttribute('id')) {
                $ids[$element->getAttribute('id')] = true;
            }
        }
        if ($ids === []) {
            return;
        }
        $end = '-' . $this->random->getRandomString(8, Random::CHARS_LOWERS);
        $rename = static fn (array $match): string
            => isset($ids[$match[2]]) ? $match[1] . $match[2] . $end : $match[0];
        foreach ($elements as $element) {
            foreach (iterator_to_array($element->attributes) as $attribute) {
                $name = $attribute->nodeName;
                $value = (string)$attribute->nodeValue;
                $pattern = match (true) {
                    in_array($name, ['href', 'xlink:href'], true) => '/^(#)(.+)$/D',
                    in_array($name, self::ARIA_IDS, true) => '/()(\S+)/',
                    str_starts_with($name, 'aria-') => null,
                    // fill="url(#id)", style="fill: url('#id')"
                    default => '/(url\(\s*["\']?#)([^"\')\s]+)/i',
                };
                $new = match (true) {
                    $name === 'id' => $value . $end,
                    $pattern === null => $value,
                    default => (string)preg_replace_callback($pattern, $rename, $value),
                };
                if ($new !== $value) {
                    $element->setAttributeNS($attribute->namespaceURI, $attribute->nodeName, $new);
                }
            }
        }
    }
}
