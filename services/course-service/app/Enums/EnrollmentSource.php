<?php

namespace App\Enums;

enum EnrollmentSource: string
{
    case FREE_TIER = 'free_tier';      // course is free, no payment needed
    case TRIAL_TIER = 'trial_tier';     // course has trial, user enrolled for trial
    case PAYMENT = 'payment';        // user paid via Stripe or bank transfer
    case ADMIN_MANUAL = 'admin_manual';   // admin granted access directly
}
