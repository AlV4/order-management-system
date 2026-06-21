<?php

/*
|--------------------------------------------------------------------------
| Test Case
|--------------------------------------------------------------------------
|
| The closure you provide to your test functions is always bound to a specific PHPUnit test
| case class. By default, that class is "PHPUnit\Framework\TestCase". Of course, you may
| need to change it using the "pest()" function to bind a different class or traits.
|
| Module tests (Catalog, Order, Shared) must also be covered here because Pest v3 only
| loads a single Pest.php — the one in the configured test directory (tests/). Each module's
| own Pest.php is included by the module's phpunit testsuite definition but Pest's
| extend/use configuration must be declared from THIS file. So we register each module here.
|
*/

// Core application tests
pest()->extend(Tests\TestCase::class)
    ->in('Feature');

// Shared module tests
pest()->extend(Tests\TestCase::class)
    ->use(Illuminate\Foundation\Testing\RefreshDatabase::class)
    ->in('../Modules/Shared/tests/Feature');

// Catalog module tests
pest()->extend(Tests\TestCase::class)
    ->use(Illuminate\Foundation\Testing\RefreshDatabase::class)
    ->in('../Modules/Catalog/tests/Feature');

// Order module tests
pest()->extend(Tests\TestCase::class)
    ->use(Illuminate\Foundation\Testing\RefreshDatabase::class)
    ->in('../Modules/Order/tests/Feature');

/*
|--------------------------------------------------------------------------
| Expectations
|--------------------------------------------------------------------------
*/

expect()->extend('toBeOne', function () {
    return $this->toBe(1);
});
