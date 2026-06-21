<?php

declare(strict_types=1);

namespace Modules\Catalog\Livewire;

use Illuminate\View\View;
use Livewire\Attributes\Computed;
use Livewire\Component;
use Modules\Shared\Contracts\ProductCatalog;
use Modules\Shared\Data\ProductData;

/**
 * Public storefront product-browsing component.
 *
 * Depends only on the Shared ProductCatalog contract — never on Catalog Eloquent models.
 * Products are a @Computed property (not public state) because Livewire 3 cannot
 * dehydrate/serialize readonly PHP objects. Computed properties are re-derived on each
 * render and never stored as serialized component state.
 *
 * The same pattern is used in CreateOrder (Order module), proving the contract is
 * universally useful across the application.
 */
class ProductBrowser extends Component
{
    /**
     * Available (in-stock) products fetched from the shared contract.
     *
     * @return list<ProductData>
     */
    #[Computed]
    public function products(): array
    {
        return app(ProductCatalog::class)->listAvailable();
    }

    public function render(): View
    {
        return view('catalog::livewire.product-browser')
            ->layout('catalog::layouts.storefront');
    }
}
