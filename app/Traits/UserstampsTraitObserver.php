<?php
/**
 * Adapted from laravel-userstamps (MIT License, Copyright (c) 2018 Habibur Rahman Shadhin).
 */

namespace App\Traits;

class UserstampsTraitObserver
{
    /**
     * Model's creating event hook.
     *
     * @param \App\Traits\UserstampsTrait $model
     */
    public function creating($model)
    {
        if (! $model->created_by) {
            $model->created_by = $this->getAuthenticatedUserId();
        }

        if (! $model->updated_by) {
            $model->updated_by = $this->getAuthenticatedUserId();
        }
    }

    /**
     * Get authenticated user id depending on model's auth guard.
     *
     * @return int
     */
    protected function getAuthenticatedUserId()
    {
        return auth()->check() ? auth()->id() : 0;
    }

    /**
     * Model's updating event hook.
     *
     * @param \App\Traits\UserstampsTrait $model
     */
    public function updating($model)
    {
        if (! $model->isDirty('updated_by')) {
            $model->updated_by = $this->getAuthenticatedUserId();
        }
    }

    /**
     * Model's saving event hook.
     *
     * @param \App\Traits\UserstampsTrait $model
     */
    public function saving($model)
    {
        if (! $model->isDirty('updated_by')) {
            $model->updated_by = $this->getAuthenticatedUserId();
        }
    }

    /**
     * Model's deleting event hook.
     *
     * @param \App\Traits\UserstampsTrait $model
     */
    public function deleting($model)
    {
        if (! $model->isDirty('deleted_by')) {
            $model->deleted_by = $this->getAuthenticatedUserId();
            $model->save();
        }
    }

    /**
     * Model's restoring event hook.
     *
     * @param \App\Traits\UserstampsTrait $model
     */
    public function restoring($model)
    {
        if (! $model->isDirty('deleted_by')) {
            $model->deleted_by = null;
        }
    }
}
