<?php
declare(strict_types=1);

namespace MageOS\Icons\Model;

use Magento\Framework\App\Area;
use Magento\Framework\View\Design\Theme\ThemeProviderInterface;
use Magento\Framework\View\Design\ThemeInterface;
use Magento\Framework\View\DesignInterface;
use Magento\Store\Model\StoreManagerInterface;

/**
 * The themes the store views use
 */
class StorefrontThemes
{
    /**
     * @param StoreManagerInterface $storeManager
     * @param DesignInterface $design
     * @param ThemeProviderInterface $themeProvider
     */
    public function __construct(
        private readonly StoreManagerInterface $storeManager,
        private readonly DesignInterface $design,
        private readonly ThemeProviderInterface $themeProvider
    ) {
    }

    /**
     * The themes of all active store views
     *
     * @return array<int|string,ThemeInterface> by id
     */
    public function getAll(): array
    {
        $themes = [];
        foreach ($this->storeManager->getStores() as $store) {
            if ($store->getIsActive()) {
                $theme = $this->getTheme((int)$store->getId());
                if ($theme !== null) {
                    $themes[$theme->getId()] = $theme;
                }
            }
        }

        return $themes;
    }

    /**
     * The theme of the page, or of the current store view when this isn't a page of the storefront (e-mails, the admin)
     *
     * @return ThemeInterface|null
     */
    public function getCurrent(): ?ThemeInterface
    {
        $theme = $this->design->getDesignTheme();
        if ($theme->getArea() === Area::AREA_FRONTEND && $theme->getId()) {
            return $theme;
        }

        return $this->getTheme((int)$this->storeManager->getStore()->getId());
    }

    /**
     * The theme configured for a store view
     *
     * @param int $storeId
     * @return ThemeInterface|null
     */
    private function getTheme(int $storeId): ?ThemeInterface
    {
        $configured = $this->design->getConfigurationDesignTheme(Area::AREA_FRONTEND, ['store' => $storeId]);
        $theme = is_numeric($configured)
            ? $this->themeProvider->getThemeById((int)$configured)
            : $this->themeProvider->getThemeByFullPath(Area::AREA_FRONTEND . '/' . $configured);

        return $theme->getId() ? $theme : null;
    }
}
