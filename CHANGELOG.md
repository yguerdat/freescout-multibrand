# Changelog

All notable changes to this module are documented here. The format is based on
[Keep a Changelog](https://keepachangelog.com/), and the project adheres to
[Semantic Versioning](https://semver.org/).

## [1.2.2] — 2026-12-01

### Fixed
- **Pages other modules add to the portal or knowledge base were not
  branded** (e.g. `/help/{id}/org/…` of an organizations module). The brand
  of a page is now found from its address (`/help/{id}…`, `/hc/{id}…`) rather
  than from the route names of the End-User Portal and Knowledge Base; the
  portal menu links are added on these pages too.

## [1.2.1] — 2026-12-01

### Security
- **Banner HTML is now cleaned with an allowlist** (DOMDocument): only basic
  text elements and the attributes `class`, `id`, `title`, `lang`, `dir`,
  `href`, `target` and `rel` are kept; links must be http(s), mailto or
  relative. `Helper::stripDangerousTags()` removes dangerous tags but keeps
  event-handler attributes such as `onerror`, so an administrator could store
  script in the banner shown to customers. The banner is cleaned again when
  the page is rendered, which also covers values saved with 1.2.0.

## [1.2.0] — 2026-12-01

### Added
- **Banner** setting: HTML shown under the header of the portal and knowledge
  base of the mailbox, in a `.multibrand-banner` block. It is cleaned with
  FreeScout's `Helper::stripDangerousTags()` when saved and inserted by the
  same CSP-nonce script as the portal menu links.

## [1.1.0] — 2026-12-01

### Added
- **Portal menu**: links added to the navigation bar of the End-User Portal,
  as `[Text](URL)` (e.g. a link to the knowledge base). The portal layout has
  no hook for it: the links are added by a small script carrying FreeScout's
  CSP nonce.

### Fixed
- **Scripts did not run on a custom domain** (dropdowns, ticket list, menus).
  FreeScout builds the URLs of its style sheets, scripts, fonts and images with
  its main URL, and its Content-Security-Policy only allows scripts from the
  page's own domain. Pages of a custom domain now load these files from that
  domain. This also removes the CORS errors on fonts.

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
