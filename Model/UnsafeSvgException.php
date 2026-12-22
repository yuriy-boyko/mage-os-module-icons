<?php
declare(strict_types=1);

namespace MageOS\Icons\Model;

use RuntimeException;

/**
 * An SVG file that isn't used, see SvgCheck. The message says why ("it has a DOCTYPE").
 */
class UnsafeSvgException extends RuntimeException
{
}
