<?php

namespace Tests\Unit;

use App\Http\Middleware\ReadOnlyLogViewerMiddleware;
use Illuminate\Http\Request;
use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Tests\TestCase;

class ReadOnlyLogViewerMiddlewareTest extends TestCase
{
    public function test_regular_log_viewer_requests_are_allowed()
    {
        $request = Request::create('/logs', 'GET');
        $response = (new ReadOnlyLogViewerMiddleware())->handle($request, function () {
            return response('ok');
        });

        $this->assertSame('ok', $response->getContent());
    }

    #[DataProvider('destructiveRequests')]
    public function test_destructive_log_viewer_requests_are_rejected($method, $uri)
    {
        $this->expectException(HttpException::class);

        $request = Request::create($uri, $method);
        (new ReadOnlyLogViewerMiddleware())->handle($request, function () {
            return response('ok');
        });
    }

    public static function destructiveRequests()
    {
        return [
            ['DELETE', '/logs/api/files/current'],
            ['POST', '/logs/api/clear-cache-all'],
            ['POST', '/logs/api/delete-multiple-files'],
            ['POST', '/logs/api/files/current/clear-cache'],
            ['POST', '/logs/api/folders/current/clear-cache'],
            ['GET', '/logs?del=laravel.log'],
            ['GET', '/logs?delall=1'],
            ['GET', '/logs?clean=1'],
        ];
    }
}
