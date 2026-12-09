<?php

use App\Http\Middleware\ReadOnlyLogViewerMiddleware;
use Opcodes\LogViewer\Http\Middleware\AuthorizeLogViewer;
use Opcodes\LogViewer\Http\Middleware\EnsureFrontendRequestsAreStateful;

return [
    'route_path' => 'logs',
    'middleware' => [
        'web',
        'auth',
        'permission:app_log',
        ReadOnlyLogViewerMiddleware::class,
        AuthorizeLogViewer::class,
    ],
    'api_middleware' => [
        EnsureFrontendRequestsAreStateful::class,
        'auth',
        'permission:app_log',
        ReadOnlyLogViewerMiddleware::class,
        AuthorizeLogViewer::class,
    ],
];
