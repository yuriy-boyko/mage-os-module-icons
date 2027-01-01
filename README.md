# Icons for Mage-OS / Magento

[Lucide](https://lucide.dev/icons/) icons and the SVG icons of your theme, printed as inline SVG. Works in every storefront
theme. No JavaScript and no CSS on the storefront.

For an icon field with a searchable picker in CMS widgets, install `mage-os/module-advanced-widget-icons` as well.

## Requirements

- Mage-OS or Magento Open Source 2.4.7 or newer, PHP 8.2 to 8.5

## Installation

```bash
composer require mage-os/module-icons
bin/magento module:enable MageOS_Icons
bin/magento setup:upgrade
```

Until the package is published, install it from GitHub:

```bash
composer config repositories.mageos-icons vcs https://github.com/yuriy-boyko/mage-os-module-icons
composer require "mage-os/module-icons:dev-main as 0.1.0"
```

## Print an icon

`MageOS\Icons\ViewModel\Icons` is a view model:

```xml
<block name="usp" template="Vendor_Module::usp.phtml">
    <arguments>
        <argument name="icons" xsi:type="object">MageOS\Icons\ViewModel\Icons</argument>
    </arguments>
</block>
```

```php
<?php $icons = $block->getData('icons'); ?>
<?= /* @noEscape */ $icons->renderHtml('lucide/truck') ?>
<?= /* @noEscape */ $icons->renderHtml('lucide/heart', 'my-class', 32, 32, ['title' => __('Wishlist')]) ?>
```

The arguments are the name, CSS classes, width, height and more attributes.

- The icon has the colour of the text around it.
- Without a `title` or `aria-label` it is decoration and hidden from screen readers.
- Attributes replace those of the file: `['stroke-width' => 1.5]`.
- An icon that doesn't exist prints nothing.

A widget block gets the view model in its constructor: the arguments of a widget replace the `data` of `di.xml`.

## Names and sets

| Name | File |
| --- | --- |
| `lucide/heart` | Lucide 0.563.0, 1914 icons |
| `my-icon`, `usp/my-icon` | `web/svg/my-icon.svg`, `web/svg/usp/my-icon.svg` of the theme or its parents |

- **Replace a Lucide icon:** `MageOS_Icons/web/svg/lucide/heart.svg` in the theme.
- **Thinner lines:** Lucide draws with a width of 2. In CSS: `svg { stroke-width: 1.5; }`.
- File names have letters, digits, `-` and `_`.

### Your own set

In `etc/di.xml` of a module:

```xml
<type name="MageOS\Icons\Model\IconSets">
    <arguments>
        <argument name="sets" xsi:type="array">
            <item name="sport" xsi:type="array">
                <item name="label" xsi:type="string">Sport</item>
                <item name="path" xsi:type="string">Vendor_Sport::svg</item>
                <item name="sortOrder" xsi:type="number">50</item>
            </item>
        </argument>
    </arguments>
</type>
```

`view/frontend/web/svg/ball.svg` of `Vendor_Sport` is now `sport/ball`.

| Key | Meaning |
| --- | --- |
| `path`, `paths` | Where the files are, as the path of a static file. With several, the first file found is used |
| `folder` | A folder of a module outside of `view`, e.g. `Vendor_Sport::icons`. Static content deploy doesn't copy it; used last |
| `prefix` | Start of the names; the code of the set when left out |
| `label`, `sortOrder` | For pickers |
| `tags` | A JSON file with search words, e.g. `Vendor_Sport::etc/tags.json` |
| `disabled` | `true`: pickers don't offer the set. Icons that are used already are still printed |

Turn off a set you don't want in pickers:

```xml
<item name="lucide" xsi:type="array">
    <item name="disabled" xsi:type="boolean">true</item>
</item>
```

### Search words

Lucide has them. For the icons of a theme add `web/svg/icon-tags.json`:

```json
{"my-icon": ["delivery", "fast"]}
```

## Security

An icon is printed into the page, so an SVG with a script would run there. Files are only used when all of their content can do
nothing but draw. Scripts, `<style>`, `foreignObject`, links, event handlers, Alpine.js attributes, files from elsewhere and a
`DOCTYPE` are refused, and the reason is in `var/log/system.log`. `data-` attributes are
taken out: Luma runs the code in some of them.

This check is for files a developer puts into a theme or a module. It is not a sanitizer for uploaded files.

## Cache

Lists of icons for pickers are cached (tag `MAGEOS_ICONS`), except in developer mode. After adding icons in production run
`bin/magento cache:flush`.

## Development

Working on the code, also with an AI agent: read [AGENTS.md](AGENTS.md) first. Security problems: [SECURITY.md](SECURITY.md).


- `python3 -I dev/update-lucide.py 0.563.0 1.95.0` writes the Lucide files and their search words: the icons of the first version,
  plus the newer words of the second one.
- Unit tests: `vendor/bin/phpunit -c dev/tests/unit/phpunit.xml.dist <module>/Test/Unit`
- Integration tests are in `Test/Integration`, for Magento's integration test framework

## Licence

MIT, see [LICENSE](LICENSE). The Lucide icons are under the ISC licence, some of them under MIT: see [ATTRIBUTION.md](ATTRIBUTION.md).
