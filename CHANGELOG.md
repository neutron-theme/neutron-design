# Changelog

All notable changes to this project are documented in this file.
The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.1.0/),
and this project adheres to [Semantic Versioning](https://semver.org/).

## [Unreleased]

## [2.0.4] - 2026-12-12

### Added

- *Report on GitHub* button in the review list: opens a pre-filled issue with the
  icon name and the Nextcloud and Neutron Design versions. Nothing is sent until
  the admin submits it on GitHub. *Suggest on GitHub* does the same for all
  confirmed mappings.
- Nextcloud's older core icons (CSS classes `icon-<name>`, about 100 of them) now
  use Lucide too, for example in the sharing sidebar, the dashboard widget headers
  and the unified search results.
- Icons that apps embed directly as SVG paths (141 of them) are recognised by their
  path and drawn as Lucide too, for example the Files navigation and filters, the
  *New* menu and the visibility icons on the profile page.

### Changed

- Delete entries in file menus are shown in the error colour.
- Icons in the account menu are 20 px like in every other menu.

### Fixed

- App icons drawn as SVG `<image>` (for example *Administration → Theming →
  Default app priority*) now show the Neutron icons too.

## [2.0.3] - 2026-12-06

### Added

- 36 more Material Design → Lucide icon mappings, many of them for Talk, and a
  Lucide app icon for Talk. Thanks to @NicklasVraa (#1).

### Fixed

- Self-healing now recognises Material Design icons whose names contain digits
  (for example `network-strength2-alert`). Apps use them without the hyphen
  before the digit, so 278 icons were never matched before.

## [2.0.2] - 2026-11-30

### Added

- Own app icon (the Neutron "N") for the app list and settings.

## [2.0.1] - 2026-11-30

### Changed

- New title image for the App Store listing.
- Release workflow uses actions/checkout v5.

## [2.0.0] - 2026-11-30

### Added

- First public version in the Nextcloud App Store.
- Restyles all of Nextcloud 35: rounded panels, Inter typeface, calm motion,
  light and dark.
- Follows the instance's primary colour; tuned palette for Neutron violet
  (`#6D4AFF`) and a button to set it.
- Lucide icons for interface, apps, settings and file types.
- Self-healing: icons of new apps are matched to Lucide offline; review list under
  *Administration → Theming*; bell notification for items to review.
- Web app manifest for the whole instance.
- English, German (informal and formal).

[Unreleased]: https://github.com/neutron-theme/neutron-design/compare/v2.0.4...HEAD
[2.0.4]: https://github.com/neutron-theme/neutron-design/compare/v2.0.3...v2.0.4
[2.0.3]: https://github.com/neutron-theme/neutron-design/compare/v2.0.2...v2.0.3
[2.0.2]: https://github.com/neutron-theme/neutron-design/compare/v2.0.1...v2.0.2
[2.0.1]: https://github.com/neutron-theme/neutron-design/compare/v2.0.0...v2.0.1
[2.0.0]: https://github.com/neutron-theme/neutron-design/releases/tag/v2.0.0
