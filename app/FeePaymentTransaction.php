<?php

namespace App;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class FeePaymentTransaction extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'invoice_id',
        'tx_ref',
        'gateway',
        'amount',
        'currency',
        'status',
        'gateway_reference',
        'checkout_url',
        'paid_at',
        'initiated_by',
        'raw_payload',
    ];

    protected $casts = [
        'amount' => 'decimal:2',
        'paid_at' => 'datetime',
    ];

    public function invoice()
    {
        return $this->belongsTo('App\StudentFeeInvoice', 'invoice_id');
    }

    public function initiator()
    {
        return $this->belongsTo('App\User', 'initiated_by');
    }
}
