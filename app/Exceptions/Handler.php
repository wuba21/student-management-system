<?php

namespace App\Exceptions;

use App\Http\Helpers\AppHelper;
use App\Services\AuditLogger;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Foundation\Exceptions\Handler as ExceptionHandler;
use Illuminate\Session\TokenMismatchException;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\Session;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Throwable;



class Handler extends ExceptionHandler
{
    /**
     * A list of the exception types that are not reported.
     *
     * @var array
     */
    protected $dontReport = [
        //
    ];

    /**
     * A list of the inputs that are never flashed for validation exceptions.
     *
     * @var array
     */
    protected $dontFlash = [
        'password',
        'password_confirmation',
    ];

    /**
     * Report or log an exception.
     *
     * @param  \Throwable $exception
     * @return void
     */
    public function report(Throwable $exception)
    {
        parent::report($exception);

        if ($this->shouldAuditException($exception)) {
            try {
                app(AuditLogger::class)->recordException($exception);
            } catch (Throwable $ignored) {
                // Never allow audit logging failures to mask the original exception.
            }
        }
    }

    protected function shouldAuditException(Throwable $exception): bool
    {
        if ($this->shouldntReport($exception)) {
            return false;
        }

        if ($exception instanceof ValidationException
            || $exception instanceof AuthenticationException
            || $exception instanceof AuthorizationException
            || $exception instanceof TokenMismatchException) {
            return false;
        }

        if ($exception instanceof HttpExceptionInterface && $exception->getStatusCode() < 500) {
            return false;
        }

        return true;
    }

    /**
     * Render an exception into an HTTP response.
     *
     * @param  \Illuminate\Http\Request $request
     * @param  \Throwable               $exception
     * @return \Illuminate\Http\Response
     */
    public function render($request, Throwable $exception)
    {
        $response = parent::render($request, $exception);

        if (!config('app.debug')) {
            $statusCode = $response->getStatusCode();
            if (!$request->user() && AppHelper::isFrontendEnabled()) {
                $locale = Session::get('user_locale');
                App::setLocale($locale);

                if ($statusCode === 404) {
                    return response()->view('errors.front_404', [], 404);
                }

                if ($statusCode === 500) {
                    return response()->view('errors.front_500', [], 500);
                }
            }

            if (in_array($statusCode, [403, 404, 500], true)) {
                return response()->view('errors.'.$statusCode, [], $statusCode);
            }

            if ($request->user() && $statusCode === 401) {
                return response()->view('errors.back_401', [], 401);
            }
        }

        return $response;
    }
}
