<?php

namespace Amplify\Frontend\Components\Amplify\Layout;

use Amplify\Frontend\Abstracts\BaseComponent;
use Amplify\Frontend\Traits\HasDynamicPage;
use Amplify\System\Cms\Models\Page;
use Closure;
use Illuminate\Contracts\View\View;

/**
 * @class ErrorPageLayout
 */
class ErrorPage extends BaseComponent
{
    use HasDynamicPage {
        render as renderPage;
    }

    public function __construct(public string $errorNumber = '500')
    {
        parent::__construct();
    }

    /**
     * Get the view / contents that represent the component.
     */
    public function render(): View|Closure|string
    {
        return function ($data) {
            store()->dynamicPageModel = new Page([
                'styles' => '',
                'content' => (string) $data['slot'],
                'meta_tags' => [],
                'has_footer' => true,
                'name' => error_title($this->errorNumber),
                'page_type' => 'static',
                'created_at' => now(),
                'updated_at' => now(),
                'error' => true,
            ]);

            return $this->renderPage();
        };
    }
}
