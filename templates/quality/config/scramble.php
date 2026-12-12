<?php

// Scramble (dedoc/scramble): OpenAPI from routes, FormRequests and API Resources.
// Copy to config/scramble.php. Export: composer api:export -> docs/openapi.json (committed).

return [
    // Only routes under this prefix are documented.
    'api_path' => 'api',

    'api_domain' => null,

    'export_path' => 'docs/openapi.json',

    'info' => [
        'version' => env('API_VERSION', '1.0.0'),
        'description' => 'bom-excel-parser: synthetic data only.',
    ],

    'ui' => [
        'title' => 'bom-excel-parser',
        'theme' => 'light',
        'hide_try_it' => false,
        'hide_schemas' => false,
        'logo' => '',
        'try_it_credentials_policy' => 'include',
        'layout' => 'responsive',
    ],

    'servers' => null,

    'enum_cases_description_strategy' => 'description',

    // The docs UI (/docs/api) opens outside production by default; define the viewApiDocs gate for other environments.
    'middleware' => [
        'web',
        \Dedoc\Scramble\Http\Middleware\RestrictedDocsAccess::class,
    ],

    'extensions' => [],
];
