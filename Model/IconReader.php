<?php
declare(strict_types=1);

namespace MageOS\Icons\Model;

use DOMDocument;
use Magento\Framework\Exception\FileSystemException;
use Magento\Framework\Filesystem\Driver\File;
use Psr\Log\LoggerInterface;

/**
 * Reads the SVG file of an icon; a file that can't be used is logged
 */
class IconReader
{
    /**
     * @param File $file
     * @param SvgCheck $svgCheck
     * @param LoggerInterface $logger
     */
    public function __construct(
        private readonly File $file,
        private readonly SvgCheck $svgCheck,
        private readonly LoggerInterface $logger
    ) {
    }

    /**
     * The checked SVG of a file
     *
     * @param string $path absolute path
     * @return DOMDocument|null null when the file can't be used
     */
    public function read(string $path): ?DOMDocument
    {
        try {
            return $this->svgCheck->parse($this->file->fileGetContents($path));
        } catch (UnsafeSvgException | FileSystemException $e) {
            $this->logger->warning(sprintf('The icon %s is not used: %s.', $path, rtrim($e->getMessage(), '.')));

            return null;
        }
    }
}
