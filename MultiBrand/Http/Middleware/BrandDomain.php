<?php

namespace Modules\MultiBrand\Http\Middleware;

use Closure;
use Modules\MultiBrand\Services\Brands;

class BrandDomain
{
    public function handle($request, Closure $next)
    {
        if (!in_array($request->method(), ['GET', 'HEAD'])) {
            return $next($request);
        }
        $path = '/'.ltrim($request->path(), '/');
        // Runs for every request: leave quickly when it is none of ours.
        if ($path !== '/' && strpos($path, '/help/') !== 0) {
            return $next($request);
        }
        $host = mb_strtolower($request->getHost());

        // Root of a custom domain: the portal or knowledge base of its mailbox.
        if ($path === '/') {
            if ($host === mb_strtolower(\Helper::getDomain())) {
                return $next($request);
            }
            $brands = Brands::forHost($host);
            if ($brands) {
                return redirect()->away(Brands::homeUrl($brands[0]));
            }

            return $next($request);
        }

        // Portal of a branded mailbox opened on another domain (main URL, old
        // links): same page on its custom domain. Widget forms are left alone,
        // they are embedded in other sites.
        if (preg_match('#^/help/([0-9]+)(/|$)#', $path, $m)) {
            $brand = Brands::forEncodedId($m[1]);
            if ($brand && $brand['domain'] !== '' && !empty($brand['redirect']) && $host !== $brand['domain']) {
                return redirect()->away('https://'.$brand['domain'].$request->getRequestUri());
            }
        }

        return $next($request);
    }
}
