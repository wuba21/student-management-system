<?php

namespace App;

use Illuminate\Database\Eloquent\Model;

class DatabaseBackupSetting extends Model
{
    protected $fillable = [
        'retention_days',
        'format',
    ];

    protected $casts = [
        'retention_days' => 'integer',
    ];

    public static function current(): self
    {
        return static::firstOrCreate(
            ['id' => 1],
            ['retention_days' => 30, 'format' => 'zip']
        );
    }
}
