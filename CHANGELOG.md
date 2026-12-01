# Changelog

All notable changes to this module are documented here. The format is based on
[Keep a Changelog](https://keepachangelog.com/), and the project adheres to
[Semantic Versioning](https://semver.org/).

## [1.0.4] — 2026-12-01

Same changes as 1.0.3, whose tag was set on the wrong commit and has no release.

## [1.0.3] — 2026-12-01

### Fixed
- `@import` rules of the custom CSS (e.g. web fonts) are moved to the top of
  the generated style sheet: browsers ignore them after other rules.

## [1.0.2] — 2026-12-01

### Fixed
- **Settings page opened the mailbox's conversation list.** Its address,
  `/mailbox/{id}/brand`, was caught by FreeScout's own folder route
  (`/mailbox/{id}/{folder_id}`). The page is now at `/multibrand/mailbox/{id}`;
  the "Brand & Domain" entry of the mailbox settings menu points to it.

## [1.0.1] — 2026-12-01

### Security
- Custom CSS: every "<" is now escaped (`\3c `), so the value can never close
  its `<style>` tag. The previous filter removed `</style` once and could be
  bypassed by nesting it. Only administrators can edit this field.

## [1.0.0] — 2026-12-01

### Added
- Per-mailbox custom domain for the End-User Portal and the Knowledge Base,
  trusted for the pages of that mailbox only.
- Root of a custom domain redirects to the portal or the knowledge base.
- Portal opened on the main domain redirects to the custom domain; portal
  links in customer e-mails use the custom domain.
- Per-mailbox logo, header background and text colors, option to hide the
  mailbox name, and custom CSS for the portal and knowledge base pages.
- English, French and German translations.
