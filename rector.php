<?php

declare(strict_types=1);

// Rector, dry-run in CI and locally: composer rector:check. Install:
//   composer require --dev rector/rector:^2.9 driftingly/rector-laravel:^2.7

use Rector\Config\RectorConfig;
use Rector\TypeDeclaration\Rector\Property\TypedPropertyFromAssignsRector;
use RectorLaravel\Set\LaravelSetList;

return RectorConfig::configure()
    ->withPaths([
        __DIR__.'/app',
        __DIR__.'/database',
        __DIR__.'/routes',
    ])
    ->withSkip([
        __DIR__.'/database/migrations',        // applied migrations are immutable
        __DIR__.'/bootstrap/cache',
        __DIR__.'/storage',
        __DIR__.'/vendor',
        // Livewire and Filament public properties are hydrated from the client: do not auto-type them
        TypedPropertyFromAssignsRector::class => [
            __DIR__.'/app/Filament',
            __DIR__.'/app/Livewire',
        ],
    ])
    ->withPhpSets(php84: true)
    ->withPreparedSets(
        deadCode: true,
        codeQuality: true,
        typeDeclarations: true,
    )
    ->withComposerBased(laravel: true)
    ->withSets([
        LaravelSetList::LARAVEL_CODE_QUALITY,
        LaravelSetList::LARAVEL_COLLECTION,
        LaravelSetList::LARAVEL_IF_HELPERS,
    ])
    ->withImportNames(removeUnusedImports: true)
    ->withCache(__DIR__.'/storage/framework/cache/rector');
