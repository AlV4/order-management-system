<?php

declare(strict_types=1);

namespace Modules\Catalog\Providers;

use Modules\Catalog\Services\CatalogProductService;
use Modules\Shared\Contracts\ProductCatalog;
use Nwidart\Modules\Support\ModuleServiceProvider;

/**
 * Catalog module service provider.
 *
 * Binding strategy: CatalogProductService implements the Shared ProductCatalog
 * interface and is registered here as a singleton. Order (and any other consumer)
 * resolves ProductCatalog from the container and never names the concrete class.
 * This is the Dependency Inversion binding that makes the module boundary work.
 * See ADR-0002.
 */
class CatalogServiceProvider extends ModuleServiceProvider
{
    protected string $name = 'Catalog';

    protected string $nameLower = 'catalog';

    /** @var string[] */
    protected array $providers = [
        EventServiceProvider::class,
        RouteServiceProvider::class,
    ];

    public function register(): void
    {
        parent::register();

        // Bind the Shared contract to our concrete implementation.
        // Singleton: one instance per request cycle — appropriate for a stateless read service.
        $this->app->singleton(ProductCatalog::class, CatalogProductService::class);
    }
}
