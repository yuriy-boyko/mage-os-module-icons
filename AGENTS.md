# Guide for agents and contributors

`MageOS_Icons` prints SVG icons on the storefront and lists them for pickers in the admin. How to use it is in [README.md](README.md); this
file is for changing it. The picker itself is in `mage-os/module-advanced-widget-icons`.

## Where things are

| Path | What it does |
| --- | --- |
| `ViewModel/Icons.php` | `renderHtml()`: the icon as inline SVG, for templates |
| `Model/IconSets.php`, `Model/IconSet.php` | The sets of `etc/di.xml`; which set a name belongs to |
| `Model/IconLocator.php` | Finds the files, for any storefront theme and from any area |
| `Model/IconReader.php` | Reads a file through `SvgCheck`; logs a refused one |
| `Model/SvgCheck.php` | Refuses SVG files that could do more than draw |
| `Model/IconCatalog.php` | Lists of icons with search words for pickers, of all themes in use; cached |
| `Model/StorefrontThemes.php` | The themes in use |
| `icons/lucide/`, `etc/icon-tags/lucide.json` | Lucide, written by `dev/update-lucide.py` |

## Rules

- **Every icon goes through `IconReader`.** Never print or return the content of an SVG file in another way.
- **`SvgCheck` is a list of what is allowed.** Add an element or attribute only when it can't run code or load anything, with a test. `data-` attributes
  are taken out, because Luma runs `data-bind` and `data-mage-init`. It is not
  a sanitizer: don't build an upload or a field for pasted SVG on it.
- **Names are stored in content.** A changed name or prefix, like the one of `lucide/heart`, breaks saved pages.
- **`renderHtml()` keeps its arguments:** templates of other modules call it.
- **It works in every theme.** Nothing that depends on a theme or its JavaScript and CSS.
- **An icon that doesn't exist prints nothing** and never breaks the page.
- **Lucide stays at 0.563.0.** Newer versions renamed and removed icons. Don't edit `icons/lucide` or `lucide.json` by
  hand: change the script and run it. Don't read the whole folder either, it has 1914 files.
- **The Lucide files stay outside of `view/`**, or static content deploy copies them for every theme and language.

## Good to know

- Files are looked up in the `frontend` area with Magento's fallback rules. In the admin the asset repository would look in the admin theme.
- In developer mode the lists are not cached. In production `cache:flush` is needed after adding icons (tag `MAGEOS_ICONS`).
- Ids in an SVG get a random end, because an id used twice in a page breaks gradients and masks. Don't compare the whole output in a test.
- The arguments of a CMS widget replace the `data` of `di.xml`: a widget block gets the view model in its constructor.

## Checks

In a clone of the module, outside of a store:

```bash
composer install
vendor/bin/phpcs -s
vendor/bin/phpstan analyse
vendor/bin/phpunit
```

All three have to pass without warnings. In a store the unit tests run with
`vendor/bin/phpunit -c dev/tests/unit/phpunit.xml.dist <module>/Test/Unit`. Don't leave the `vendor` folder of the module inside a store:
`setup:di:compile` would scan it.

`Test/Integration` needs Magento's integration test framework (`dev/tests/integration`). Its themes are in `_files/design`. GitHub Actions runs
everything on the supported Magento and Mage-OS versions (`.github/workflows/ci.yml`).

## Conventions

- PHP 8.2 to 8.5, `declare(strict_types=1)`, Magento2 coding standard with lines of up to 120 characters, PHPStan level 8.
- Tests with a data provider have the `@dataProvider` annotation and the PHPUnit attribute: Magento 2.4.7 to 2.4.9 use different PHPUnit versions.
- Comments and documentation are in plain English and say why, not what.
- A change that users or developers notice gets a line in `CHANGELOG.md` under "Unreleased", and the README is updated.
