<?php

namespace App\Providers;

use App\Observers\AuditModelObserver;
use App\Observers\UserObserver;
use App\Services\AuditLogger;
use App\Support\FormBuilder;
use App\User;
use Illuminate\Queue\Events\JobFailed;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\ServiceProvider;
use Illuminate\Database\Query\Builder;
use Illuminate\Database\Schema\Blueprint;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Bootstrap any application services.
     *
     * @return void
     */
    public function boot()
    {
        //user caching observer
        User::observe(UserObserver::class);

        $auditObserver = new AuditModelObserver();
        foreach (['created', 'updated', 'deleted', 'restored'] as $event) {
            Event::listen('eloquent.'.$event.': *', function ($eventName, $models) use ($auditObserver, $event) {
                $model = $models[0] ?? null;
                if ($model instanceof \Illuminate\Database\Eloquent\Model) {
                    $auditObserver->{$event}($model);
                }
            });
        }

        Event::listen(JobFailed::class, function (JobFailed $event) {
            try {
                app(AuditLogger::class)->record('system.job_failed', null, [
                    'connection' => $event->connectionName,
                    'queue' => $event->job ? $event->job->getQueue() : null,
                    'job' => $event->job ? $event->job->resolveName() : null,
                    'exception' => get_class($event->exception),
                    'message' => mb_substr($event->exception->getMessage(), 0, 1000),
                ]);
            } catch (\Throwable $ignored) {
            }
        });

        //custom if query builder macro
        Builder::macro('if', function ($condition, $column, $operator, $value) {
            if ($condition) {
                return $this->where($column, $operator, $value);
            }

            return $this;
        });

    }

    /**
     * Register any application services.
     *
     * @return void
     */
    public function register()
    {
        $this->app->singleton('school.form', function () {
            return new FormBuilder();
        });

        Blueprint::macro('userstamps', function () {
            $this->unsignedInteger('created_by')->nullable()->index();
            $this->unsignedInteger('updated_by')->nullable()->index();
            $this->unsignedInteger('deleted_by')->nullable()->index();
        });

        Blueprint::macro('dropUserstamps', function () {
            $this->dropColumn(['created_by', 'updated_by', 'deleted_by']);
        });
    }
}
