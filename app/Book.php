<?php

namespace App;

use App\Traits\UserstampsTrait;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Book extends Model
{
    use SoftDeletes;
    use UserstampsTrait;

    protected $fillable = [
        'isbn',
        'title',
        'author',
        'publisher',
        'category',
        'shelf_location',
        'quantity',
        'price_etb',
        'status',
    ];

    protected $casts = [
        'quantity' => 'integer',
        'price_etb' => 'decimal:2',
    ];

    public function stock()
    {
        return $this->hasOne('App\BookStock', 'book_id');
    }

    public function issues()
    {
        return $this->hasMany('App\BookIssue', 'book_id');
    }
}
