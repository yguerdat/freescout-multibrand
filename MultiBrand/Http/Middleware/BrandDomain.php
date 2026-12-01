<?php

namespace Modules\MultiBrand\Http\Middleware;

use Closure;
use Modules\MultiBrand\Services\Brands;

class BrandDomain
{
    public function handle($request, Closure $next)
    {
        $host = mb_strtolower($request->getHost());
        $path = '/'.ltrim($request->path(), '/');
        $is_read = in_array($request->method(), ['GET', 'HEAD']);

        // Main domain: only the portal of a branded mailbox is of interest.
        if ($host === mb_strtolower(\Helper::getDomain())) {
            if ($is_read && preg_match('#^/help/([0-9]+)(/|$)#', $path, $m)) {
                // Portal of a branded mailbox opened on the main domain (old links):
                // same page on its custom domain. Widget forms (/help/widget/form/…)
                // are left alone, they are embedded in other sites.
                $brand = Brands::forEncodedId($m[1]);
                if ($brand && $brand['domain'] !== '' && !empty($brand['redirect'])) {
                    return redirect()->away('https://'.$brand['domain'].$request->getRequestUri());
                }
            }

            return $next($request);
        }

        $brands = Brands::forHost($host);
        if (!$brands) {
            return $next($request);
        }

        // Root of a custom domain: the portal or knowledge base of its mailbox.
        if ($path === '/' && $is_read) {
            return redirect()->away(Brands::homeUrl($brands[0]));
        }

        $response = $next($request);

        // Pages of a custom domain load their style sheets, scripts, fonts and
        // images from the same domain, not from the main URL of FreeScout:
        // cross-site loads need CORS (fonts) and are blocked by some browsers
        // and privacy extensions.
        Brands::localizeAssets($response, $host);

        return $response;
    }
}
