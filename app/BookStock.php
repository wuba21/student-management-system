<?php

namespace App;

use Illuminate\Database\Eloquent\Model;

class BookStock extends Model
{
    protected $fillable = [
        'book_id',
        'quantity',
    ];

    protected $casts = [
        'quantity' => 'integer',
    ];

    public function book()
    {
        return $this->belongsTo('App\Book', 'book_id');
    }
}
