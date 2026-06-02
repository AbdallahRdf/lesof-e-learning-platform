<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphOne;

class BankTransfer extends Model
{
    use HasFactory, HasUuids;

    protected $fillable = [
        'company_bank_account_id',
        'justification_path',
        'reference_number',
        'resolved_by',
        'resolved_at',
        'rejection_reason'
    ];

    protected $casts = [
        'resolved_at' => 'datetime'
    ];

    public function companyBankAccount(): BelongsTo
    {
        return $this->belongsTo(CompanyBankAccount::class);
    }

    public function payment(): MorphOne
    {
        return $this->morphOne(Payment::class, 'payment_method');
    }
}
