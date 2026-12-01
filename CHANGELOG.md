# Changelog

All notable changes to this project are documented in this file.

## 1.0.1 - 2026-12-01

### Fixed

- The editor now works inside Filament modals and slide-overs, where the modal's focus trap kept keyboard input out of it.
- The editor overlay is no longer tied to the Livewire DOM, so a re-render while it is open cannot remove it.
- Saving twice in quick succession no longer drops the second save.
- `flowpilot:install` fails with a message instead of a stack trace on network errors, read-only folders and failed moves.
- `flowpilot:install` streams the download to disk instead of holding it in memory.
- Regional locales such as `es_ES` load draw.io's `es` translation instead of falling back to English.

### Changed

- `flowpilot:install` requires a checksum unless `--no-verify` is passed, keeps the current editor when a reinstall fails, refuses an empty `path` and refuses to replace a folder it did not install.
- `version` and `checksum` are empty in the published config and default to the release the package was tested with, so a published config no longer pins an old draw.io. Set `FLOWPILOT_DRAWIO_VERSION` and `FLOWPILOT_DRAWIO_CHECKSUM` to pin one.
- Focus moves into the editor when it opens and returns to the button when it closes. A Close button, and Escape, close the overlay while the editor is still loading, so a blocked or missing editor no longer leaves a blank screen.
- Removing a diagram asks for confirmation.
- Messages from the editor are checked against its origin as well as its window.
- The preview follows the Filament gray palette in light and dark mode.

## 1.0.0 - 2026-12-01

First release, for Filament 4 and 5 on Laravel 11, 12 and 13.

### Added

- `DiagramEditor` form field that opens the full draw.io editor in a full-screen overlay and saves the drawing as an SVG with the diagram embedded.
- `DiagramEntry` infolist entry that shows the saved diagram.
- `previewHeight()` on both components.
- `php artisan flowpilot:install` downloads a pinned draw.io release, checks its SHA-256 checksum and serves it from your public directory.
- `FLOWPILOT_STEALTH=false` shows the template gallery.
- `FLOWPILOT_EDITOR_URL` to load the editor from your own draw.io server or from embed.diagrams.net instead.
- English and Brazilian Portuguese translations. The editor follows the app locale.
