<?php

namespace Modules\MultiBrand\Services;

use App\Mailbox;

/**
 * Per-mailbox brands: custom domain and look of the customer-facing pages
 * (End-User Portal and Knowledge Base) of a mailbox.
 *
 * Settings are stored in the mailbox meta, under the "multibrand" key.
 */
class Brands
{
    const META_KEY = 'multibrand';
    const CACHE_KEY = 'multibrand.brands';
    const CACHE_MINUTES = 60;

    const HOME_PORTAL = 'portal';
    const HOME_KB = 'kb';

    // SVG logos are cleaned on upload by \Helper::uploadFile() (enshrined/svg-sanitize),
    // as for the logo of FreeScout's Customization module.
    const LOGO_EXTENSIONS =['png', 'jpg', 'jpeg', 'gif', 'svg', 'webp'];
    const LOGO_MIMES = ['image/png', 'image/jpeg', 'image/gif', 'image/svg+xml', 'image/svg', 'image/webp'];

    /** Brands resolved during this request, by encoded mailbox ID. */
    protected static $brands = null;

    public static function defaults()
    {
        return [
            'domain'         => '',
            'redirect'       => true,
            'home'           => self::HOME_PORTAL,
            'logo'           => '',
            'hide_name'      => false,
            'header_bg'      => '',
            'header_text'    => '',
            'css'            => '',
            'menu'           => '',
            'banner'         => '',
        ];
    }

    /** Elements kept in a banner; any other element is replaced by its content. */
    const BANNER_TAGS = ['div', 'span', 'p', 'br', 'strong', 'b', 'em', 'i', 'u', 'small', 'a',
        'h1', 'h2', 'h3', 'h4', 'h5', 'h6', 'ul', 'ol', 'li', 'section', 'header', 'hr'];
    /** Attributes kept in a banner (no event handlers, no style, no src). */
    const BANNER_ATTRIBUTES = ['class', 'id', 'title', 'lang', 'dir', 'href', 'target', 'rel'];

    /**
     * Banner HTML as stored: allowlist of elements and attributes, links limited
     * to http(s), mailto and relative URLs.
     */
    public static function sanitizeBanner($html)
    {
        $html = trim((string)$html);
        if ($html === '' || !class_exists(\DOMDocument::class)) {
            return '';
        }

        $doc = new \DOMDocument();
        $previous = libxml_use_internal_errors(true);
        $doc->loadHTML('<?xml encoding="UTF-8"?><div id="multibrand-root">'.$html.'</div>', LIBXML_NONET);
        libxml_clear_errors();
        libxml_use_internal_errors($previous);

        $root = $doc->getElementById('multibrand-root');
        if (!$root) {
            return '';
        }
        self::sanitizeNode($root);

        $out = '';
        foreach ($root->childNodes as $child) {
            $out .= $doc->saveHTML($child);
        }

        return trim($out);
    }

    protected static function sanitizeNode(\DOMNode $node)
    {
        // Copy: the list changes while nodes are replaced.
        $children = [];
        foreach ($node->childNodes as $child) {
            $children[] = $child;
        }
        foreach ($children as $child) {
            if ($child instanceof \DOMElement) {
                $tag = strtolower($child->tagName);
                if (in_array($tag, ['script', 'style', 'iframe', 'object', 'embed', 'template', 'noscript', 'svg', 'math'])) {
                    $node->removeChild($child);
                    continue;
                }
                self::sanitizeNode($child);
                if (!in_array($tag, self::BANNER_TAGS)) {
                    // Keep the (already cleaned) content, drop the element.
                    while ($child->firstChild) {
                        $node->insertBefore($child->firstChild, $child);
                    }
                    $node->removeChild($child);
                    continue;
                }
                $attributes = [];
                foreach ($child->attributes as $attribute) {
                    $attributes[] = $attribute->name;
                }
                foreach ($attributes as $name) {
                    $value = $child->getAttribute($name);
                    $keep = in_array(strtolower($name), self::BANNER_ATTRIBUTES);
                    if ($keep && strtolower($name) === 'href') {
                        $keep = (bool)preg_match('#^(https?://|mailto:|/|\#)#i', trim($value));
                    }
                    if (!$keep) {
                        $child->removeAttribute($name);
                    }
                }
                if ($tag === 'a' && $child->getAttribute('target') === '_blank') {
                    $child->setAttribute('rel', 'noopener noreferrer');
                }
            } elseif ($child instanceof \DOMComment || $child instanceof \DOMProcessingInstruction) {
                $node->removeChild($child);
            }
        }
    }

    /** Folders of public/ served as static files by the web server. */
    const ASSET_PATHS = ['css/', 'js/', 'fonts/', 'img/', 'modules/', 'storage/uploads/', 'favicon'];

    /**
     * Points the static files of an HTML page (built with the main URL of
     * FreeScout) to the domain the page is served on.
     */
    public static function localizeAssets($response, $host)
    {
        if (!is_object($response) || !method_exists($response, 'getContent') || !method_exists($response, 'setContent')) {
            return;
        }
        if ($response instanceof \Symfony\Component\HttpFoundation\BinaryFileResponse
            || $response instanceof \Symfony\Component\HttpFoundation\StreamedResponse
        ) {
            return;
        }
        $type = (string)$response->headers->get('Content-Type');
        if ($type !== '' && stripos($type, 'text/html') === false) {
            return;
        }
        $content = $response->getContent();
        $app_url = rtrim((string)config('app.url'), '/');
        if (!is_string($content) || $content === '' || $app_url === '' || strpos($content, $app_url) === false) {
            return;
        }
        $replace = [];
        foreach (self::ASSET_PATHS as $asset_path) {
            $replace[$app_url.'/'.$asset_path] = 'https://'.$host.'/'.$asset_path;
        }
        $response->setContent(strtr($content, $replace));
    }

    /**
     * Links added to the menu of the portal: "[Label](URL)" items, as in the
     * menu setting of the Knowledge Base. Only http(s) and relative URLs.
     */
    public static function menuLinks(array $brand)
    {
        $links = [];
        if (preg_match_all('/\[([^\]]+)\]\(([^)\s]+)\)/', (string)$brand['menu'], $m, PREG_SET_ORDER)) {
            foreach ($m as $item) {
                $url = trim($item[2]);
                if (!preg_match('#^(https?://|/)#i', $url)) {
                    continue;
                }
                $links[] = ['label' => trim($item[1]), 'url' => $url];
            }
        }

        return $links;
    }

    /**
     * Script adding what the portal and knowledge base layouts have no hook for:
     * the menu links of the brand (portal only, the knowledge base has its own
     * menu setting) and its banner under the header.
     */
    public static function domScript(array $brand, $with_menu)
    {
        $links = $with_menu ? self::menuLinks($brand) : [];
        $banner = self::sanitizeBanner($brand['banner']);
        if (!$links && $banner === '') {
            return '';
        }
        $flags = JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE;

        // FreeScout's Content-Security-Policy only runs inline scripts that carry its nonce.
        $nonce = method_exists(\Helper::class, 'cspNonceAttr') ? ' '.\Helper::cspNonceAttr() : '';

        return '<script id="multibrand-dom"'.$nonce.'>document.addEventListener("DOMContentLoaded",function(){'
            .'var links='.json_encode($links, $flags).',banner='.json_encode($banner, $flags).';'
            .'var ul=document.querySelector("#app-navbar-collapse .navbar-nav");'
            .'if(ul){for(var i=links.length-1;i>=0;i--){'
            .'var li=document.createElement("li"),a=document.createElement("a");'
            .'a.href=links[i].url;a.textContent=links[i].label;li.className="multibrand-menu-item";li.appendChild(a);'
            .'ul.insertBefore(li,ul.firstChild);}}'
            .'var nav=document.querySelector(".navbar-static-top");'
            .'if(banner&&nav){var d=document.createElement("div");d.className="multibrand-banner";d.innerHTML=banner;'
            .'nav.parentNode.insertBefore(d,nav.nextSibling);}'
            .'});</script>';
    }

    /** Settings of a mailbox, with defaults for missing values. */
    public static function settings(Mailbox $mailbox)
    {
        $meta = $mailbox->meta[self::META_KEY] ?? [];
        if (!is_array($meta)) {
            $meta = [];
        }

        return array_merge(self::defaults(), $meta);
    }

    /**
     * ID used in the End-User Portal and Knowledge Base URLs (/help/{id}, /hc/{id}).
     * Both modules use the same algorithm (see EndUserPortal::encodeMailboxId()).
     */
    public static function encodeMailboxId($mailbox_id)
    {
        return (string)crc32(config('app.key').'enduserportal'.$mailbox_id);
    }

    /**
     * Every mailbox that has brand settings, keyed by encoded mailbox ID.
     * Cached: this is read on every request to a custom domain and on every
     * customer-facing page.
     */
    public static function all()
    {
        if (self::$brands !== null) {
            return self::$brands;
        }

        try {
            self::$brands = \Cache::remember(self::CACHE_KEY, self::CACHE_MINUTES, function () {
                $brands = [];
                foreach (Mailbox::all() as $mailbox) {
                    if (empty($mailbox->meta[self::META_KEY])) {
                        continue;
                    }
                    $brand = self::settings($mailbox);
                    $brand['mailbox_id'] = $mailbox->id;
                    $brand['encoded_id'] = self::encodeMailboxId($mailbox->id);
                    $brands[$brand['encoded_id']] = $brand;
                }

                return $brands;
            });
        } catch (\Throwable $e) {
            // Database not ready (installation, migrations): no brands.
            self::$brands = [];
        }

        return self::$brands;
    }

    public static function forget()
    {
        self::$brands = null;
        \Cache::forget(self::CACHE_KEY);
    }

    public static function forEncodedId($encoded_id)
    {
        $brands = self::all();

        return $brands[(string)$encoded_id] ?? null;
    }

    public static function forMailbox($mailbox_id)
    {
        return self::forEncodedId(self::encodeMailboxId($mailbox_id));
    }

    /** Brands whose custom domain is this host. */
    public static function forHost($host)
    {
        $host = mb_strtolower(trim((string)$host));
        if ($host === '') {
            return [];
        }

        return array_values(array_filter(self::all(), function ($brand) use ($host) {
            return $brand['domain'] !== '' && $brand['domain'] === $host;
        }));
    }

    /**
     * "https://support.example.com/path" or "Support.Example.com:443" -> "support.example.com".
     * Returns '' when the value is not a valid host name.
     */
    public static function normalizeDomain($value)
    {
        $value = mb_strtolower(trim((string)$value));
        if ($value === '') {
            return '';
        }
        if (strpos($value, '://') === false) {
            $value = 'https://'.$value;
        }
        $host = (string)parse_url($value, PHP_URL_HOST);
        if (!preg_match('/^(?=.{1,253}$)([a-z0-9]([a-z0-9-]{0,61}[a-z0-9])?\.)+[a-z][a-z0-9-]{0,62}$/', $host)) {
            return '';
        }

        return $host;
    }

    /** "#1a2b3c" and "#abc" (also without "#"), else ''. */
    public static function normalizeColor($value)
    {
        $value = trim((string)$value);
        if ($value !== '' && $value[0] !== '#') {
            $value = '#'.$value;
        }

        return preg_match('/^#([0-9a-fA-F]{3}|[0-9a-fA-F]{6})$/', $value) ? strtolower($value) : '';
    }

    /** Does this path belong to the portal or knowledge base of this brand? */
    public static function isBrandPath($path, array $brand)
    {
        $path = '/'.ltrim((string)$path, '/');
        $id = preg_quote($brand['encoded_id'], '#');

        // End-User Portal: /help/{id}, /help/{id}/..., /help/widget/form/{id}
        if (preg_match('#^/help/(widget/form/)?'.$id.'(/|$)#', $path)) {
            return true;
        }
        // Knowledge Base: /hc/{id}..., /{locale}/hc/{id}...
        if (preg_match('#^/([a-zA-Z]{2,3}([_-][a-zA-Z]{2,4})?/)?hc/'.$id.'(/|$)#', $path)) {
            return true;
        }

        return false;
    }

    /** Where the root of a custom domain leads. */
    public static function homeUrl(array $brand)
    {
        $base = 'https://'.$brand['domain'];
        if ($brand['home'] === self::HOME_KB) {
            return $base.'/hc/'.$brand['encoded_id'];
        }

        return $base.'/help/'.$brand['encoded_id'];
    }

    /**
     * Brand of the customer-facing page being rendered (portal or knowledge base
     * of a mailbox), else null. Agent pages and widget forms are never branded.
     */
    public static function current()
    {
        $route = request()->route();
        if (!$route || !is_object($route)) {
            return null;
        }
        // Widget forms are embedded in other sites. (Agent settings pages are under
        // /mailbox/…, never matched by the address below.)
        if (strpos((string)$route->getName(), 'widget') !== false) {
            return null;
        }
        // By address rather than by route name, so that pages other modules add
        // to the portal or knowledge base (e.g. /help/{id}/org/… of OrgPortal)
        // are branded too.
        $encoded_id = self::encodedIdFromPath(request()->path());

        return $encoded_id ? self::forEncodedId($encoded_id) : null;
    }

    /** Encoded mailbox ID of a portal (/help/{id}…) or knowledge base (/hc/{id}…) address. */
    public static function encodedIdFromPath($path)
    {
        $path = '/'.ltrim((string)$path, '/');
        if (preg_match('#^/help/([0-9]+)(/|$)#', $path, $m)) {
            return $m[1];
        }
        if (preg_match('#^/(?:[a-zA-Z]{2,3}(?:[_-][a-zA-Z]{2,4})?/)?hc/([0-9]+)(/|$)#', $path, $m)) {
            return $m[1];
        }

        return null;
    }

    /** Is the current page one of the End-User Portal (including pages other modules add to it)? */
    public static function isPortalPage()
    {
        return strpos('/'.ltrim((string)request()->path(), '/'), '/help/') === 0;
    }

    public static function logoUrl(array $brand)
    {
        return $brand['logo'] ? \Helper::uploadedFileUrl($brand['logo']) : '';
    }

    /** <style> block of a brand for the <head> of its pages. */
    public static function styleTag(array $brand)
    {
        $nav = 'html body .navbar.navbar-static-top';
        $css = '';

        // @import rules (e.g. web fonts) only work at the top of a style sheet.
        $custom = (string)$brand['css'];
        $imports = '';
        if (preg_match_all('/@import\s+[^;]+;/i', $custom, $m)) {
            $imports = implode("\n", $m[0])."\n";
            $custom = str_replace($m[0], '', $custom);
        }

        $bg = self::normalizeColor($brand['header_bg']);
        if ($bg) {
            $css .= $nav.'{background-color:'.$bg.' !important;background-image:none !important;border-color:'.$bg.' !important;}';
            $css .= $nav.' .navbar-collapse{border-color:'.$bg.' !important;}';
        }
        $text = self::normalizeColor($brand['header_text']);
        if ($text) {
            $css .= $nav.' .navbar-brand,'.$nav.' .navbar-brand span,'.$nav.' .navbar-nav>li>a,'.$nav.' .navbar-nav>.open>a,'
                .$nav.' .navbar-nav>li>a:hover,'.$nav.' .navbar-nav>li>a:focus{color:'.$text.' !important;}';
            $css .= $nav.' .navbar-toggle{border-color:'.$text.' !important;}';
            $css .= $nav.' .navbar-toggle .icon-bar{background-color:'.$text.' !important;}';
        }
        if (!empty($brand['hide_name'])) {
            $css .= $nav.' .navbar-brand span{display:none !important;}';
        }
        if (trim($custom) !== '') {
            $css .= "\n".$custom;
        }
        $css = $imports.$css;
        // The custom CSS comes from an administrator; make sure it can never close the tag.
        // CSS has no use for "<" outside strings, where "\3c " is its escaped form.
        $css = str_replace('<', '\\3c ', $css);

        return trim($css) === '' ? '' : '<style id="multibrand-style">'.$css.'</style>';
    }

    /**
     * Links to the portal of a branded mailbox in an outgoing e-mail use the main
     * URL of the application (e-mails are built by the queue worker): point them
     * to the custom domain.
     */
    public static function rewriteLinks($text)
    {
        if (!is_string($text) || $text === '' || strpos($text, '/help/') === false) {
            return $text;
        }
        $app_url = rtrim((string)config('app.url'), '/');
        if ($app_url === '') {
            return $text;
        }
        foreach (self::all() as $brand) {
            if ($brand['domain'] === '' || empty($brand['redirect'])) {
                continue;
            }
            $text = preg_replace(
                '#'.preg_quote($app_url, '#').'/help/'.preg_quote($brand['encoded_id'], '#').'(?![0-9])#',
                'https://'.$brand['domain'].'/help/'.$brand['encoded_id'],
                $text
            );
        }

        return $text;
    }

    /** Applies rewriteLinks() to a Swift message and its text/HTML parts. */
    public static function rewriteMessage($message)
    {
        if (!is_object($message) || !method_exists($message, 'getBody')) {
            return;
        }
        $body = $message->getBody();
        if (is_string($body)) {
            $new = self::rewriteLinks($body);
            if ($new !== $body) {
                $message->setBody($new);
            }
        }
        if (method_exists($message, 'getChildren')) {
            foreach ($message->getChildren() as $part) {
                if ($part instanceof \Swift_Attachment || !method_exists($part, 'getBody')) {
                    continue;
                }
                $body = $part->getBody();
                if (is_string($body)) {
                    $new = self::rewriteLinks($body);
                    if ($new !== $body) {
                        $part->setBody($new);
                    }
                }
            }
        }
    }
}
