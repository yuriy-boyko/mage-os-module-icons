<?php
declare(strict_types=1);

namespace MageOS\Icons\Test\Integration;

use MageOS\Icons\Model\IconCatalog;
use MageOS\Icons\Model\IconSets;
use MageOS\Icons\ViewModel\Icons;
use Magento\Framework\App\Area;
use Magento\Framework\App\Config\MutableScopeConfigInterface;
use Magento\Framework\Component\ComponentRegistrar;
use Magento\Framework\View\Design\ThemeInterface;
use Magento\Framework\View\DesignInterface;
use Magento\Store\Model\ScopeInterface;
use Magento\TestFramework\Fixture\AppArea;
use Magento\TestFramework\Helper\Bootstrap;
use Magento\Theme\Model\ThemeFactory;
use PHPUnit\Framework\TestCase;

/**
 * The icon sets of di.xml and the icons of a theme and its parent, with Magento's own theme fallback
 *
 * @magentoDbIsolation enabled
 * @magentoAppIsolation enabled
 */
class IconsTest extends TestCase
{
    private const CHILD = 'MageOSIconsTest/child';
    private const PARENT = 'MageOSIconsTest/parent';

    /**
     * @var ThemeInterface|null Magento 2.4.7 sets the properties of a test to null after it
     */
    private ?ThemeInterface $theme = null;

    /**
     * Makes the child theme the theme of the shop
     */
    protected function setUp(): void
    {
        $this->theme = $this->createTheme(self::CHILD, (int)$this->createTheme(self::PARENT)->getId());

        $config = Bootstrap::getObjectManager()->get(MutableScopeConfigInterface::class);
        $config->setValue(DesignInterface::XML_PATH_THEME_ID, $this->theme->getId());
        $config->setValue(
            DesignInterface::XML_PATH_THEME_ID,
            $this->theme->getId(),
            ScopeInterface::SCOPE_STORE,
            'default'
        );
    }

    /**
     * Test the sets of di.xml: Lucide first, and a name without a prefix is an icon of the theme
     */
    #[AppArea(Area::AREA_FRONTEND)]
    public function testTheSetsOfTheModule(): void
    {
        $sets = Bootstrap::getObjectManager()->get(IconSets::class);

        $own = array_values(array_intersect(array_keys($sets->getOffered()), ['lucide', 'theme']));
        $this->assertSame(['lucide', 'theme'], $own);
        $this->assertSame('lucide', $sets->getSetOf('lucide/heart')?->code);
        $this->assertSame('theme', $sets->getSetOf('usp/truck')?->code);
    }

    /**
     * Test an icon comes from the theme, then its parent, then the module
     */
    #[AppArea(Area::AREA_FRONTEND)]
    public function testIconsOfTheThemeItsParentAndTheModule(): void
    {
        $objectManager = Bootstrap::getObjectManager();
        $objectManager->get(DesignInterface::class)->setDesignTheme($this->theme, Area::AREA_FRONTEND);
        $icons = $objectManager->get(Icons::class);

        $this->assertStringContainsString('d="M3"', $icons->renderHtml('shared'), 'the child wins');
        $this->assertStringContainsString('d="M2"', $icons->renderHtml('usp/parent-only'));
        $this->assertStringContainsString('d="M4"', $icons->renderHtml('lucide/heart'), 'replaced by the theme');
        $this->assertStringContainsString('<path', $icons->renderHtml('lucide/truck'), 'of the module');
        $this->assertSame('', $icons->renderHtml('unsafe'));
        $this->assertSame('', $icons->renderHtml('missing'));
        $this->assertSame('', $icons->renderHtml('../shared'));
    }

    /**
     * Test the admin uses the storefront theme of the shop, not its own
     */
    #[AppArea(Area::AREA_ADMINHTML)]
    public function testTheStorefrontThemeIsUsedInTheAdmin(): void
    {
        $icons = Bootstrap::getObjectManager()->get(Icons::class);

        $this->assertStringContainsString('d="M3"', $icons->renderHtml('shared'));
        $this->assertStringContainsString('d="M4"', $icons->renderHtml('lucide/heart'));
    }

    /**
     * Test what a picker lists: the icons of the theme and its parent, and the Lucide icons with their search words
     */
    #[AppArea(Area::AREA_ADMINHTML)]
    public function testTheIconsToChooseFrom(): void
    {
        $catalog = Bootstrap::getObjectManager()->get(IconCatalog::class);

        $icons = array_column($catalog->getSet('theme'), null, 'name');
        $this->assertSame(['shared', 'usp/parent-only'], array_keys($icons), 'without the unsafe file');
        $this->assertSame(['child word'], $icons['shared']['tags']);
        $this->assertSame(['delivery'], $icons['usp/parent-only']['tags']);
        $this->assertSame([], $icons['shared']['themes'], 'in every theme that is used');

        $lucide = array_column($catalog->getSet('lucide'), null, 'name');
        $this->assertGreaterThan(1900, count($lucide));
        $this->assertStringContainsString('d="M4"', $lucide['lucide/heart']['svg']);
        $this->assertContains('love', $lucide['lucide/heart']['tags']);
    }

    /**
     * A theme of the folder _files/design
     *
     * @param string $path
     * @param int|null $parentId
     * @return ThemeInterface
     */
    private function createTheme(string $path, ?int $parentId = null): ThemeInterface
    {
        $fullPath = Area::AREA_FRONTEND . '/' . $path;
        // can be registered only once, and not be removed
        if ((new ComponentRegistrar())->getPath(ComponentRegistrar::THEME, $fullPath) === null) {
            ComponentRegistrar::register(
                ComponentRegistrar::THEME,
                $fullPath,
                __DIR__ . '/_files/design/' . substr((string)strrchr($path, '/'), 1)
            );
        }
        $theme = Bootstrap::getObjectManager()->get(ThemeFactory::class)->create();
        $theme->setData([
            'area' => Area::AREA_FRONTEND,
            'theme_path' => $path,
            'code' => $path,
            'theme_title' => $path,
            'parent_id' => $parentId,
            'type' => ThemeInterface::TYPE_PHYSICAL,
        ]);
        $theme->save();

        return $theme;
    }
}
