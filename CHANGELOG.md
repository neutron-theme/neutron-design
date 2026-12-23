# Changelog

All notable changes to this project are documented in this file.
The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.1.0/),
and this project adheres to [Semantic Versioning](https://semver.org/).

## [Unreleased]

## [2.1.4] - 2026-12-23

### Fixed

- Talk start page: in dark mode the cards had a background in the wrong colour (wine red,
  brown or green, depending on the palette). They now use the dark surface of the palette.
- Talk start page on narrow screens: the cards stayed blue; they now follow the palette in
  light and dark mode.

## [2.1.3] - 2026-12-17

### Changed

- High contrast themes (Appearance and accessibility): Nextcloud's own contrast colours
  now apply to surfaces, borders, text and accent; Neutron keeps only its shapes and font.
- Custom primary colour (no palette): neutral grey surfaces instead of a violet tint, and
  text on accent buttons uses the colour Nextcloud calculates for readability.
- Talk: 7 more icons get a Neutron counterpart (paste, forum, sorting and more).
- The icon review export only lists choices that are still needed.

### Fixed

- Semi-transparent surfaces in Talk and Mail: the main background colour is now provided
  in the format these apps expect.
- Colour picker buttons on the theming page were hard to read with Amber.
- On phones the content area no longer shows a rounded corner at the top left.
- Keyboard focus stays visible in Windows high contrast (forced colours) mode.
- "Text document" in the app menu is no longer hyphenated.
- The greeting on the dashboard was invisible in light high contrast mode.
- Small preview on the settings page shows a straight selection bar.

## [2.1.2] - 2026-12-13

### Changed

- Palettes: Midnight's second colour is less glaring, the dark surfaces of Petrol and
  Amber carry a hint of their accent, Coral dark uses warm instead of blue surfaces, and
  link text in Amber light meets WCAG AA contrast.
- Info notes and the buttons on the support page use the palette colour instead of
  Nextcloud blue.
- Consistent corner radii and animation timings everywhere; with "reduce motion" page
  transitions are off as well, with "reduce transparency" dialogs no longer blur the page.
- Faster icon styles and fewer style recalculations, especially in long file lists and
  with Talk avatars.
- New store picture.

### Fixed

- Text that was hard to read: Passwords warning and HTTPS report boxes, the
  "Download" button on public shares, "Shared" in the file list, the close button of
  notifications, "Beta" badges and highlighted rows in the account list.
- Quick actions in the app menu ("Event", "Text document") had invisible icons in light
  mode; they now use Neutron icons.
- Read-only tasks showed a filled square instead of a checkbox outline.
- Icon review: a choice pointing to an icon that no longer exists is shown for review
  instead of "confirmed"; "keep original" entries of removed apps no longer appear.
- Settings page: switches and review buttons can no longer be triggered twice.

## [2.1.1] - 2026-12-13

### Added

- App icons without a Neutron counterpart now appear in the review under
  Administration → Theming, marked "App". You can choose a Lucide icon with a preview,
  keep the original or reset, just like interface icons. For about 30 common apps
  (for example Passwords, Passman, Bookmarks, News, Forms) Neutron suggests an icon and
  uses it right away.
- Passwords: built-in key icon.

### Changed

- Administration → Theming checks for new or updated apps itself when opened, so new
  apps show up in the review even where background jobs have not run yet.
- `occ neutron:pruefen` also lists suggested app icons.

### Fixed

- Passwords: the header of the new/edit password dialog, of pop-up windows and of the
  setup wizard was always Nextcloud blue; it now uses the palette's accent colour.

## [2.1.0] - 2026-12-12

### Added

- Colour palette picker under Administration → Theming: vertical colour strips with a
  live light/dark preview, a tab for an own colour, and an "Apply" button. Applying a
  palette also sets Nextcloud's primary and background colour. Replaces the "Set Neutron
  violet" button.
- Colour palettes: besides Neutron (violet) there are *Midnight* (blue), *Teal*,
  *Forest* (green) and the more expressive *Coral*, *Magenta* and *Amber*, each tuned
  for light and dark mode, including surfaces, text, folders and the Talk home page. A
  palette is used when Nextcloud's primary colour matches its accent (#0068E0, #0A7A65,
  #006D44, #C42B3A, #B0186F, #C28400). Every palette is checked for WCAG AA contrast
  during the build.

### Changed

- New store image and a palette overview screenshot showing all seven palettes.
- App description, README and the intro under Administration → Theming now present
  Neutron Design as a design with selectable colour palettes, not a single look.
- All colours of the design are now defined once as palette variables.
- Dark mode: primary buttons in Neutron violet are slightly darker (#7454FF), so
  white text meets the WCAG AA contrast ratio.

### Fixed

- The unread dot on the notification bell was white and invisible on the light header;
  it now uses the accent colour.
- The "×" in selection pills (e.g. the update notification groups under Administration →
  Overview) could be white on the light pill; it now uses the text colour.
- Flow (Settings → Flow): cards of apps such as Talk were Nextcloud blue; they now use
  the accent colour, with the app icon drawn dark where the palette has dark button text.
- Teams: the title and subtitle in the banner were hard to read (dark grey on the accent
  colour). They now use the accent's text colour, the button is inverted, and the blue
  illustration is tinted to match the palette.
- Without a custom logo, Nextcloud's default logo (white) was almost invisible on the
  light header; it is now drawn in the text colour. Custom logos are unchanged.
- With the theme "System default" in dark mode (and on the dark login page) two hover
  colours still used the light values.

## [2.0.5] - 2026-12-12

### Fixed

- Talk: the *Create a card* and *Create a task* entries in the message menu use the
  Lucide icons of Deck and Tasks.

### Changed

- Talk: the pictures on the Talk home page follow the violet accent colour.
- Talk: conversations without a picture of their own (Note to self, Talk updates,
  sample conversations, group, public and other system conversations) show a Lucide
  icon on the accent colour instead of Talk's blue logo and emoji pictures. People
  and pictures chosen by users stay as they are.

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

[Unreleased]: https://github.com/neutron-theme/neutron-design/compare/v2.1.4...HEAD
[2.1.4]: https://github.com/neutron-theme/neutron-design/compare/v2.1.3...v2.1.4
[2.1.3]: https://github.com/neutron-theme/neutron-design/compare/v2.1.2...v2.1.3
[2.1.2]: https://github.com/neutron-theme/neutron-design/compare/v2.1.1...v2.1.2
[2.1.1]: https://github.com/neutron-theme/neutron-design/compare/v2.1.0...v2.1.1
[2.1.0]: https://github.com/neutron-theme/neutron-design/compare/v2.0.5...v2.1.0
[2.0.5]: https://github.com/neutron-theme/neutron-design/compare/v2.0.4...v2.0.5
[2.0.4]: https://github.com/neutron-theme/neutron-design/compare/v2.0.3...v2.0.4
[2.0.3]: https://github.com/neutron-theme/neutron-design/compare/v2.0.2...v2.0.3
[2.0.2]: https://github.com/neutron-theme/neutron-design/compare/v2.0.1...v2.0.2
[2.0.1]: https://github.com/neutron-theme/neutron-design/compare/v2.0.0...v2.0.1
[2.0.0]: https://github.com/neutron-theme/neutron-design/releases/tag/v2.0.0
