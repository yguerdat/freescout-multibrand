<?php

namespace Modules\MultiBrand\Providers;

use Illuminate\Support\ServiceProvider;
use Modules\MultiBrand\Services\Brands;

define('MULTIBRAND_MODULE', 'multibrand');

class MultiBrandServiceProvider extends ServiceProvider
{
    protected $defer = false;

    public function boot()
    {
        $this->loadViewsFrom(__DIR__.'/../Resources/views', 'multibrand');
        $this->loadJsonTranslationsFrom(__DIR__.'/../Resources/lang');
        $this->loadRoutesFrom(__DIR__.'/../Http/routes.php');

        // Root of a custom domain -> its portal or knowledge base; main URL of a
        // branded portal -> its custom domain. Global: the portal routes do not
        // use the "web" middleware group, and the root route redirects to the
        // login page before the group's last middleware runs.
        $this->app->make(\Illuminate\Contracts\Http\Kernel::class)
            ->pushMiddleware(\Modules\MultiBrand\Http\Middleware\BrandDomain::class);

        $this->hooks();
    }

    public function register()
    {
        //
    }

    public function hooks()
    {
        // A custom domain is trusted for the portal and knowledge base of its
        // mailbox only (and for its root, which redirects to one of them): the
        // rest of the application stays on the main domain.
        \Eventy::addFilter('app.is_trusted_host', function ($is_trusted, $host) {
            if ($is_trusted) {
                return $is_trusted;
            }
            $brands = Brands::forHost($host);
            if (!$brands) {
                return $is_trusted;
            }
            $path = '/'.ltrim(request()->path(), '/');
            if ($path === '/') {
                return true;
            }
            foreach ($brands as $brand) {
                if (Brands::isBrandPath($path, $brand)) {
                    return true;
                }
            }

            return $is_trusted;
        }, 20, 2);

        // Look of the customer-facing pages of a branded mailbox.
        \Eventy::addAction('layout.head', function () {
            $brand = Brands::current();
            if ($brand) {
                echo Brands::styleTag($brand);
                // The Knowledge Base has its own menu setting; the portal has none.
                $route = request()->route();
                if ($route && strpos((string)$route->getName(), 'enduserportal.') === 0) {
                    echo Brands::menuScript($brand);
                }
            }
        });

        // After the Customization module (10), which sets the logo of every page.
        \Eventy::addFilter('layout.header_logo', function ($logo) {
            $brand = Brands::current();
            if ($brand && $brand['logo']) {
                return Brands::logoUrl($brand);
            }

            return $logo;
        }, 30);

        \Eventy::addFilter('layout.theme_color', function ($color) {
            $brand = Brands::current();
            if ($brand && Brands::normalizeColor($brand['header_bg'])) {
                return Brands::normalizeColor($brand['header_bg']);
            }

            return $color;
        }, 30);

        // Portal links in e-mails sent to customers -> custom domain.
        \Event::listen(\Illuminate\Mail\Events\MessageSending::class, function ($event) {
            try {
                Brands::rewriteMessage($event->message);
            } catch (\Throwable $e) {
                \Helper::logException($e);
            }
        });

        // Entry in the settings menu of a mailbox.
        \Eventy::addAction('mailboxes.settings.menu', function ($mailbox) {
            if (auth()->user() && auth()->user()->isAdmin()) {
                echo \View::make('multibrand::partials/settings_menu', ['mailbox' => $mailbox])->render();
            }
        }, 45);
    }
}
