<?php

declare(strict_types=1);

use Modules\Shared\Contracts\ProductCatalog;
use Modules\Shared\Data\ProductData;

it('ProductData DTO is instantiable', function (): void {
    $dto = new ProductData(id: 1, name: 'Widget', priceCents: 999, stockQuantity: 10);

    expect($dto->id)->toBe(1)
        ->and($dto->name)->toBe('Widget')
        ->and($dto->priceCents)->toBe(999)
        ->and($dto->stockQuantity)->toBe(10);
});

it('ProductCatalog contract is an interface', function (): void {
    $reflection = new ReflectionClass(ProductCatalog::class);
    expect($reflection->isInterface())->toBeTrue();
});
