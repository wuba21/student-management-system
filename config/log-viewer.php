<?php

use App\Http\Middleware\ReadOnlyLogViewerMiddleware;
use Opcodes\LogViewer\Http\Middleware\AuthorizeLogViewer;
use Opcodes\LogViewer\Http\Middleware\EnsureFrontendRequestsAreStateful;

return [
    'route_path' => 'logs',
    'middleware' => [
        'web',
        \App\Http\Middleware\SetLogViewerBackUrl::class,
        'auth',
        'superadmin',
        ReadOnlyLogViewerMiddleware::class,
        AuthorizeLogViewer::class,
    ],
    'api_middleware' => [
        EnsureFrontendRequestsAreStateful::class,
        'auth',
        'superadmin',
        ReadOnlyLogViewerMiddleware::class,
        AuthorizeLogViewer::class,
    ],
];
