<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class BankTransferResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id'                      => $this->id,
            'company_bank_account_id' => $this->company_bank_account_id,
            'company_bank_account'    => $this->whenLoaded('companyBankAccount', fn () => [
                'id'                  => $this->companyBankAccount->id,
                'bank_name'           => $this->companyBankAccount->bank_name,
                'account_holder_name' => $this->companyBankAccount->account_holder_name,
                'iban'                => $this->companyBankAccount->iban,
            ]),
            'reference_number'  => $this->reference_number,
            'justification_path' => $this->justification_path,
            'resolved_by'        => $this->resolved_by,
            'resolved_at'        => $this->resolved_at?->toIso8601String(),
            'rejection_reason'   => $this->rejection_reason,
            'created_at'         => $this->created_at->toIso8601String(),
        ];
    }
}
