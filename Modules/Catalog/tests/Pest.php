<?php

declare(strict_types=1);

/*
 * Pest configuration for the Catalog module.
 * All feature tests in this module use the Laravel TestCase (with DB, service container, etc.).
 */

pest()->extend(Tests\TestCase::class)
    ->use(Illuminate\Foundation\Testing\RefreshDatabase::class)
    ->in(__DIR__ . '/Feature');
