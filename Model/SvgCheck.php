<?php
declare(strict_types=1);

namespace MageOS\Icons\Model;

use DOMCdataSection;
use DOMDocument;
use DOMElement;
use DOMNode;
use DOMXPath;

/**
 * Refuses SVG files that could do more than draw: an icon is printed into the page, a script in it would run there.
 *
 * Icons are files of a theme or a module, and this check catches an unsafe file someone downloaded. It isn't a
 * sanitizer for files that visitors or merchants upload.
 */
class SvgCheck
{
    private const MAX_BYTES = 102400;
    private const SVG = 'http://www.w3.org/2000/svg';

    /**
     * Elements that only draw. No script, style, foreignObject, a, animate, set or image
     */
    private const ELEMENTS = [
        'svg', 'g', 'defs', 'symbol', 'use', 'title', 'desc', 'path', 'rect', 'circle', 'ellipse', 'line', 'polyline',
        'polygon', 'text', 'tspan', 'clippath', 'mask', 'pattern', 'lineargradient', 'radialgradient', 'stop',
        'marker',
        'filter', 'feblend', 'fecolormatrix', 'fecomponenttransfer', 'fecomposite', 'fedropshadow', 'feflood',
        'fefunca', 'fefuncb', 'fefuncg', 'fefuncr', 'fegaussianblur', 'femerge', 'femergenode', 'femorphology',
        'feoffset',
    ];

    /**
     * Reads an SVG
     *
     * @param string $svg
     * @return DOMDocument
     * @throws UnsafeSvgException when it can't be used
     */
    public function parse(string $svg): DOMDocument
    {
        if (strlen($svg) > self::MAX_BYTES) {
            throw new UnsafeSvgException('it is larger than 100 KB');
        }
        // before parsing: entities could be expanded while the file is read
        if (preg_match('/<!(DOCTYPE|ENTITY)/i', $svg)) {
            throw new UnsafeSvgException('it has a DOCTYPE');
        }
        $document = new DOMDocument();
        $before = libxml_use_internal_errors(true);
        try {
            $isLoaded = $svg !== '' && $document->loadXML($svg, LIBXML_NONET);
        } finally {
            libxml_clear_errors();
            libxml_use_internal_errors($before);
        }
        $root = $document->documentElement;
        if (!$isLoaded || $root === null || $root->localName !== 'svg') {
            throw new UnsafeSvgException('it is not a valid SVG');
        }
        // a file in another encoding, like UTF-16, hides it from the check of the text
        if ($document->doctype !== null) {
            throw new UnsafeSvgException('it has a DOCTYPE');
        }
        $this->checkElement($root);
        foreach ($root->getElementsByTagName('*') as $element) {
            $this->checkElement($element);
        }
        $this->removeComments($document);

        return $document;
    }

    /**
     * Takes out comments and processing instructions, and refuses CDATA
     *
     * HTML ends them at another place than XML does: harmless text in the file could be a tag in the page.
     *
     * @param DOMDocument $document
     * @return void
     * @throws UnsafeSvgException
     */
    private function removeComments(DOMDocument $document): void
    {
        $xpath = new DOMXPath($document);
        foreach (iterator_to_array($xpath->query('//comment() | //processing-instruction()') ?: []) as $node) {
            if ($node instanceof DOMNode) {
                $node->parentNode?->removeChild($node);
            }
        }
        foreach ($xpath->query('//text()') ?: [] as $node) {
            if ($node instanceof DOMCdataSection) {
                throw new UnsafeSvgException('it has a CDATA section');
            }
        }
    }

    /**
     * Checks an element and its attributes, and takes out data attributes
     *
     * @param DOMElement $element
     * @return void
     * @throws UnsafeSvgException
     */
    private function checkElement(DOMElement $element): void
    {
        // the browser reads the page as HTML and ignores namespaces: a prefix can't make an element harmless
        if (!in_array(strtolower((string)$element->localName), self::ELEMENTS, true)
            || !in_array($element->namespaceURI, [self::SVG, null], true)
            || $element->prefix !== ''
        ) {
            throw new UnsafeSvgException(sprintf('it has the element <%s>', $element->nodeName));
        }
        foreach (iterator_to_array($element->attributes) as $attribute) {
            $name = strtolower($attribute->nodeName);
            // Luma runs the code in data-bind and data-mage-init; drawing programs write harmless ones like data-name
            if (str_starts_with($name, 'data-')) {
                $element->removeAttributeNode($attribute);
                continue;
            }
            $value = (string)$attribute->nodeValue;
            if (!preg_match('/^(xlink:|xml:)?[a-z][a-z0-9_-]*$/', $name) || preg_match('/^(on|x-)/', $name)) {
                throw new UnsafeSvgException(sprintf('it has the attribute "%s"', $attribute->nodeName));
            }
            if (preg_match('/^(xlink:)?href$/', $name) && !preg_match('/^#[\w.-]+$/D', $value)) {
                throw new UnsafeSvgException('it links to something outside of the file');
            }
            // style="..." and attributes like fill="url(#gradient)"
            if (preg_match('/javascript:|expression\s*\(|@import|\\\\/i', $value)
                || preg_match('/(image|image-set|cross-fade|src)\s*\(/i', $value)
                || preg_match('/url\s*\(\s*+(?!["\']?#)/i', $value)
            ) {
                throw new UnsafeSvgException(sprintf('the value of "%s" is not allowed', $attribute->nodeName));
            }
        }
    }
}
