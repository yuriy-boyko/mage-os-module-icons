<?php
declare(strict_types=1);

namespace MageOS\Icons\Test\Unit\Model;

use MageOS\Icons\Model\SvgCheck;
use PHPUnit\Framework\TestCase;

/**
 * The files written by dev/update-lucide.py
 */
class ShippedIconsTest extends TestCase
{
    public function testEveryLucideIconCanBeUsedAndHasTags(): void
    {
        $module = dirname(__DIR__, 3);
        $tags = json_decode((string)file_get_contents($module . '/etc/icon-tags/lucide.json'), true);
        $files = glob($module . '/icons/lucide/*.svg') ?: [];
        $this->assertGreaterThan(1900, count($files));
        $check = new SvgCheck();
        foreach ($files as $file) {
            $check->parse((string)file_get_contents($file));
            $this->assertNotEmpty($tags[basename($file, '.svg')] ?? [], $file);
        }
        $this->assertCount(count($files), $tags);
        $this->assertContains('love', $tags['heart']);
    }
}
