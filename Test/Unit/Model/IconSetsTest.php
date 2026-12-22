<?php
declare(strict_types=1);

namespace MageOS\Icons\Test\Unit\Model;

use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

class IconSetsTest extends TestCase
{
    use IconFiles;

    public function testReadsTheConfiguration(): void
    {
        $sets = $this->createSets([
            'sport' => ['label' => 'Sport', 'path' => 'Vendor_Theme::svg/sport'],
            'gone' => ['path' => 'Not_Installed::svg', 'sortOrder' => 1],
            'first' => ['path' => 'svg/first', 'sortOrder' => 5],
            'off' => ['path' => 'svg/off', 'disabled' => 'true', 'sortOrder' => 7],
        ]);

        $this->assertSame(['first', 'off', 'sport'], array_keys($sets->getAll()));
        $this->assertSame(['first', 'sport'], array_keys($sets->getOffered()));
        $this->assertSame('sport', $sets->getAll()['sport']->prefix, 'the prefix is the code');
        $this->assertSame('first', $sets->getAll()['first']->label);
        $this->assertTrue($sets->isKnown('gone'));
        $this->assertFalse($sets->isKnown('typo'));
        $this->assertSame('off', $sets->getSetOf('off/x')?->code, 'icons of a disabled set are still found');
        $this->assertNull($sets->getSetOf('typo/x'));
    }

    public function testADisabledSetOfARemovedModule(): void
    {
        $this->assertSame([], $this->createSets(['gone' => ['disabled' => true]])->getAll());
    }

    public function testASetNeedsAPlace(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->createSets(['empty' => ['label' => 'Empty']])->getAll();
    }
}
