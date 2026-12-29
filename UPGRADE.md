# Upgrade instructions

## After the package update of 2026-12-29

This update brings Exponential Layouts 1.6 (`se7enxweb/explayouts` 1.6.0) for the Exponential side of the
project. It has a database update. Run it once per database, from `ezpublish_legacy/`:

```bash
php extension/explayouts/bin/php/upgrade.php -s <siteaccess> --dry-run
php extension/explayouts/bin/php/upgrade.php -s <siteaccess>
php bin/php/ezcache.php --clear-all
```

Running it again changes nothing. Until it has run, layouts are shown, edited and published as before; the layout
history and the visibility and page cache settings of blocks are not available. A database that still has the schema
from before Exponential Layouts 1.5 shows no layouts until the command has run.

## General

Please visit our online documentation for instructions:
https://doc.ezplatform.com/en/latest/releases/updating_ez_platform/

For legacy upgrade procedures, please go to our legacy documentation:
* Go to https://doc.ez.no/display/MAIN
* Click on the version you have
* Go to "Installation and Upgrade Guides"
* Select "Upgrade"

For instance for 5.2 upgrade go to:
https://doc.ez.no/display/EZP52/Upgrade
