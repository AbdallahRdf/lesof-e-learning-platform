<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class CompanyBankAccount extends Model
{
    use HasFactory, HasUuids;

    protected $fillable = [
        'bank_name',
        'account_holder',
        'iban',
        'swift_bic',
        'is_active'
    ];

    protected $casts = [
        'is_active' => 'boolean'
    ];

    public function bankTransfers(): HasMany
    {
        return $this->hasMany(BankTransfer::class);
    }
}
