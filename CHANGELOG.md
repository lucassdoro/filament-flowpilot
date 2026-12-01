# Changelog

All notable changes to this project are documented in this file.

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
