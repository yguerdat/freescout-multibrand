# Multi-Brand for FreeScout

One FreeScout, several brands. Give the customer-facing pages of each mailbox
— the **End-User Portal** and the **Knowledge Base** — their own domain and
their own look, while your team keeps working in a single helpdesk.

| | Brand A | Brand B |
|---|---|---|
| Portal | `support.brand-a.com/help/…` | `support.brand-b.com/help/…` |
| Knowledge base | `support.brand-a.com/hc/…` | `support.brand-b.com/hc/…` |
| Logo and header colors | Brand A's | Brand B's |

## Features

Per mailbox (**Mailbox settings › Brand & Domain**):

- **Custom domain** for the End-User Portal and the Knowledge Base of the
  mailbox. Only these pages are served on it: the rest of FreeScout (agent
  login, conversations, settings…) stays on the main domain. No need to add the
  domain to `APP_TRUSTED_HOSTS`.
- **Domain home**: the root of the custom domain opens the portal or the
  knowledge base.
- **Use everywhere** (on by default): the portal opened on the main domain
  redirects to the custom domain, and the portal links in e-mails sent to
  customers (sign-in links, ticket links) use the custom domain.
- **Portal menu**: extra links in the navigation bar of the End-User Portal
  (e.g. to the knowledge base), as `[Text](URL)`.
- **Logo** of the header, replacing the global one (Customization module).
- **Header colors** (background and text), and an option to hide the mailbox
  name next to the logo.
- **Banner**: HTML shown under the header of the portal and knowledge base
  (cleaned with an allowlist of elements and attributes), in a `.multibrand-banner` block to style with the
  custom CSS — e.g. a tagline, or text per language with
  `html[lang^="de"] .my-de { display: inline }`.
- **Custom CSS** added to the portal and knowledge base pages of the mailbox
  only. `@import` rules (web fonts) are moved to the top of the style sheet.

Agent pages and the embeddable widget forms are never changed.

## Requirements

- FreeScout 1.8.100 or later.
- The [End-User Portal](https://freescout.net/module/end-user-portal/) and/or
  [Knowledge Base](https://freescout.net/module/knowledge-base/) modules: this
  module brands their pages.

## Installation

1. Download `MultiBrand.zip` from the
   [latest release](https://github.com/yguerdat/freescout-multibrand/releases/latest)
   and extract it into the `Modules/` folder of FreeScout: you get
   `Modules/MultiBrand`.
2. In FreeScout, **Manage › Modules**: activate **Multi-Brand**.

Updates are then offered in **Manage › Modules**.

Installing from a git clone works too (`Modules/MultiBrand` must be the
`MultiBrand/` folder of this repository); create the public link if your
installation does not do it for you:

```bash
ln -s /path/to/freescout/Modules/MultiBrand/Public /path/to/freescout/public/modules/multibrand
```

## Setting up a custom domain

1. **DNS**: point the domain (e.g. `support.brand-b.com`) to your FreeScout
   server, like the main domain.
2. **Web server**: serve the domain with HTTPS from the same FreeScout
   `public/` folder. With nginx, the simplest is a copy of the FreeScout
   `server { … }` block with `server_name support.brand-b.com;` and its own
   certificate (e.g. `certbot --nginx -d support.brand-b.com`).
3. **FreeScout**: in **Mailbox settings › Brand & Domain**, enter the domain.
   If you use the Knowledge Base, enter **the same domain** in its own settings
   (**Mailbox settings › Knowledge Base › Domain**).

### Behind Cloudflare (or another proxy)

If the domain is proxied, make sure the proxy forwards the original `Host`
header (Cloudflare does) and use the *Full (strict)* SSL mode once the server
has a certificate for the domain. To get that certificate through the proxy,
the webroot method of certbot works well.

## How it works

- FreeScout refuses requests for hosts it does not know ("Untrusted Host").
  The module trusts a custom domain only for the paths of its mailbox
  (`/help/{id}…`, `/hc/{id}…`, `/{locale}/hc/{id}…`) and for its root, which
  redirects.
- FreeScout builds the URLs of its style sheets, scripts, fonts and images
  with its main URL; on a custom domain they are rewritten to that domain, as
  FreeScout's Content-Security-Policy only allows scripts from the page's
  domain (and browsers require CORS for cross-domain fonts).
- Links built while a page is served use the domain of the page, so the portal
  stays on the custom domain once opened there. E-mails are built in the
  background with the main URL of FreeScout: the module rewrites the portal
  links of branded mailboxes just before sending.
- Branding is added through FreeScout's own hooks (`layout.head`,
  `layout.header_logo`, `layout.theme_color`): no core or module file is
  modified.
- Settings are stored in the mailbox (`mailboxes.meta`); there is no database
  migration. Deactivating the module brings everything back as before.

## Translations

English, French and German. Other languages can be added in
`MultiBrand/Resources/lang/<locale>.json` or with FreeScout's translation tool.

## License

[AGPL-3.0](LICENSE), like FreeScout.
