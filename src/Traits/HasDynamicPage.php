<?php

namespace Amplify\Frontend\Traits;

use Amplify\System\Cms\Models\Page;
use Amplify\System\Facades\AssetsFacade;
use Amplify\System\Support\AssetsLoader;
use Illuminate\Container\Container;
use Illuminate\Contracts\Container\BindingResolutionException;
use Illuminate\Contracts\View\Factory as ViewFactory;
use Illuminate\View\View;

trait HasDynamicPage
{
    /**
     * This program will set the dynamic page configured
     * to display on this request
     * N.B: For page id/type declaration
     *
     * @param null $id
     *
     * @throws \ErrorException
     *
     * @see plugins/Cms/Config/cms.php
     */
    public function loadPageById($id = null): void
    {
        if ($id == null) {
            abort('500', 'Page Id is missing or does not exists.');
        }

        $page = Page::published()->find($id);

        if (!$page) {
            abort(404, 'Page Not Found');
        }

        store()->dynamicPageModel = $page;
    }

    /**
     * This program will set the dynamic page configured
     * to display on this request
     * N.B: For page type declaration
     *
     * @param null $type
     *
     * @throws \ErrorException
     *
     * @see plugins/Cms/Config/cms.php
     */
    public function loadPageByType($type = null): void
    {
        if ($type == null) {
            abort('500', 'Page Type is missing or does not exists.');
        }

        $page = Page::published()->wherePageType($type)->first();

        if (!$page) {
            abort(404, 'Page Not Found');
        }

        store()->dynamicPageModel = $page;
    }

    /**
     * This program will set the dynamic page guessed
     * from slug to display on this request
     * N.B: For page type declaration
     *
     * @param string|null $slug
     *
     * @throws \ErrorException
     *
     * @see plugins/Cms/Config/cms.php
     * @see plugins/Frontend/Config/frontend.php
     */
    public function loadPageBySlug($slug = null): void
    {

        if ($slug == null) {
            abort('500', 'Page Slug is missing or does not exists.');
        }

        $page = Page::published()->whereSlug($slug)->first();

        if (!$page) {
            abort(404, 'Page Not Found');
        }

        if ($page->page_type != 'static_page') {
            abort(403, 'Reserved Page cannot be accessed directly.');
        }

        store()->dynamicPageModel = $page;
    }

    /**
     * @throws BindingResolutionException
     * @throws \ErrorException
     * @throws \Exception
     */
    public function render(): string
    {
        $this->preloadDefaultAssets();

        $page = store('dynamicPageModel');

        push_css($page->styles ?? '', 'internal-style');

        $component = new class($this->wrapPageContent($page->content ?? '')) extends \Illuminate\View\Component {
            protected $template;

            public function __construct($template)
            {
                $this->template = $template;
            }

            public function render()
            {
                return $this->template;
            }
        };

        $view = Container::getInstance()
            ->make(ViewFactory::class)
            ->make($component->resolveView(), [
                'meta_data' => $page->meta_tags ?? [],
            ]);

        $this->injectAllAssets($view);

        return $view->render();

        //        return tap($view->render(), function () use ($view) {
        //            @unlink($view->getPath());
        //        });
    }

    private function injectAllAssets(View &$view): void
    {
        $assets = AssetsFacade::collection();

        foreach (array_keys($assets[AssetsLoader::TYPE_CSS]) as $group) {
            $this->pushToStack($view, AssetsLoader::TYPE_CSS, $group);
        }

        foreach (array_keys($assets[AssetsLoader::TYPE_JS]) as $group) {
            $this->pushToStack($view, AssetsLoader::TYPE_JS, $group);
        }

        foreach (array_keys($assets[AssetsLoader::TYPE_HTML]) as $group) {
            $this->pushToStack($view, AssetsLoader::TYPE_HTML, $group);
        }

    }

    private function pushToStack(View &$view, string $prefix, string $group): void
    {
        $name = ($group == AssetsLoader::DEFAULT_GROUP) ? "{$prefix}-{$group}" : $group;
        $view->getFactory()->startPush($name, trim(AssetsFacade::{$prefix}($group)) . PHP_EOL);
        if (!empty($content)) {
            $view->getFactory()->stopPush();
        }
    }

    /**
     * @throws \Exception
     */
    private function preloadDefaultAssets(): void
    {
        $themeFolder = theme()->slug ?? 'demo';

        $themePrefix = "themes/{$themeFolder}/assets";

        foreach (config('amplify.frontend.styles', []) as $group => $styles) {
            foreach ($styles ?? [] as $style) {
                push_css($style, $group);
            }
        }

        push_css([
            mix('css/vendor.min.css', $themePrefix),
            mix('css/widgets.css', 'vendor/widget'),
            mix('css/styles.min.css', $themePrefix),
        ], 'template-style');

        $customStyles = [
            mix('css/custom.css', $themePrefix),
        ];

        if (file_exists(public_path('assets/css/custom.css'))) {
            $customStyles[] = asset('assets/css/custom.css?id='.time());
        }

        push_css($customStyles, 'custom-style');

        foreach (config('amplify.frontend.scripts', []) as $group => $scripts) {
            foreach ($scripts ?? [] as $script) {
                push_js($script, $group);
            }
        }

        push_js([
            mix('js/vendor.min.js', $themePrefix),
        ], 'plugin-script');

        push_js([
            mix('js/scripts.min.js', $themePrefix),
        ], 'template-script');

        $this->pushConfigToFrontend();

        if (file_exists(public_path("{$themePrefix}/js/custom.js"))) {
            push_js([
                mix('js/custom.js', $themePrefix),
            ], 'custom-script');
        }
    }

    private function pushConfigToFrontend()
    {
        $data = [
            'env' => config('app.env', 'local'),
            'name' => config('app.name', 'Amplify'),
            'debug' => config('app.debug', false),
            'client' => strrev(base64_encode(config('amplify.client_code', 'ACP'))),
            'currency' => config('amplify.basic.global_currency', 'USD'),
            'language' => config('amplify.basic.default_language', 'en'),
            'dateTimeFormat' => config('amplify.basic.date_time_format', 'Y-m-d H:i:s'),
            'dateFormat' => config('amplify.basic.date_format', 'Y-m-d'),
            'allowGuestPrice' => config('amplify.basic.enable_guest_pricing', false),
            'isCustomerAuthenticated' => customer_check(),
            'authenticated' => customer_check(),
            'cart' => [
                'maxQuantity' => config('amplify.basic.max_cart_item_quantity', 9999999999),
                'notAvailableMsg' => __(config('amplify.messages.product_unavailable',
                    'Product is not available on our website.'), [
                    'code' => "__product_code__",
                    'email' => config('amplify.cms.email'),
                    'phone' => config('amplify.cms.phone'),
                ]),
            ],
            'recentlyViewedStorageKey' => config('amplify.recently_viewed.local_storage_key', 'amplify-rv'),
            'recentlyViewedMaxItems' => (int) config('amplify.recently_viewed.max_items', 20),
            'recentlyViewedEnabled' => (bool) config('amplify.recently_viewed.enabled', true),
            'url' => [
                'carts' => url()->route('frontend.carts.index'),
                'favourites' => url()->route('frontend.favourites.store'),
                'orderLists' => url()->route('frontend.order-lists.store'),
                'orderExport' => url()->route('frontend.orders.export'),
                'productCompare' => url()->route('frontend.product-compare'),
                'recentlyViewed' => [
                    'index' => url()->route('frontend.recently-viewed.index'),
                    'store' => url()->route('frontend.recently-viewed.store'),
                    'products' => url()->route('frontend.recently-viewed.products'),
                    'merge' => url()->route('frontend.recently-viewed.merge'),
                    'clear' => url()->route('frontend.recently-viewed.clear'),
                    'destroy' => url('/recently-viewed'),
                ],
            ],
            'screen' => [
                'breakpoints' => [
                    'wide' => 1440, //xxl
                    'desktop' => 1200, //xl
                    'laptop' => 991, //lg
                    'tablet' => 768, //md
                    'mobile' => 567, //sm
                ],
                'current' => request()->screen()
            ],
            'fallbackImageSrc' => $this->fallBackImageSrc(),
            'allowedHosts' => config('amplify.frontend.allowed_external_host', []),
        ];


        $jsonConfig = json_encode($data, JSON_PRETTY_PRINT);

        push_js(
            fn() => "Amplify.init({$jsonConfig});",
            'template-script'
        );
    }

    private function fallBackImageSrc(): string
    {
        $filepath = config('amplify.frontend.fallback_image_path', mix('img/placeholder.png', 'vendor/widget'));

        if (str_contains($filepath, 'http')) {
            return $filepath;
        }

        return asset($filepath);
    }

    private function wrapPageContent(string $content): string
    {
        $layout = theme_view('index');

        return <<<HTML
@extends('{$layout}')
@section('content')
    {$content}
@endsection
HTML;

    }

    /**
     * Build a standardized API JSON response.
     *
     * @param int $status HTTP status code (default: 200)
     * @param array $extra Additional data to merge into the response
     */
    public function apiResponse(bool $success, string $message, int $status = 200, array $extra = []): \Illuminate\Http\JsonResponse
    {
        return response()->json(
            array_merge(
                [
                    'success' => $success,
                    'message' => $message,
                ],
                $extra,
            ),
            $status,
        );
    }
}
