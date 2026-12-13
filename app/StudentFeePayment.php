<?php

namespace App;

use App\Traits\UserstampsTrait;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class StudentFeePayment extends Model
{
    use SoftDeletes;
    use UserstampsTrait;

    protected $fillable = [
        'invoice_id',
        'receipt_no',
        'amount',
        'payment_method',
        'reference_no',
        'paid_at',
        'received_by',
        'notes',
    ];

    protected $casts = [
        'amount' => 'decimal:2',
        'paid_at' => 'date',
    ];

    public function invoice()
    {
        return $this->belongsTo('App\StudentFeeInvoice', 'invoice_id');
    }

    public function receiver()
    {
        return $this->belongsTo('App\User', 'received_by');
    }
}
