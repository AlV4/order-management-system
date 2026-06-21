<?php

declare(strict_types=1);

namespace Modules\Order\Providers;

use Nwidart\Modules\Support\ModuleServiceProvider;

/**
 * Order module service provider.
 *
 * Note: We do NOT bind ProductCatalog here. That binding is the Catalog module's
 * responsibility (it implements the contract). Order only depends on the interface
 * from Shared — it never names the concrete class (ADR-0002).
 */
class OrderServiceProvider extends ModuleServiceProvider
{
    protected string $name = 'Order';

    protected string $nameLower = 'order';

    /** @var list<class-string> */
    protected array $providers = [
        EventServiceProvider::class,
        RouteServiceProvider::class,
    ];
}
