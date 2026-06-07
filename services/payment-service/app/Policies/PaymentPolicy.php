<?php

namespace App\Policies;

use App\Enums\Role;
use App\Models\Payment;
use Illuminate\Auth\GenericUser;

class PaymentPolicy
{
    public function list(GenericUser $user): bool
    {
        return $user->role === Role::ADMIN;
    }

    public function resolve(GenericUser $user, Payment $payment): bool
    {
        return $user->role === Role::ADMIN;
    }
}
