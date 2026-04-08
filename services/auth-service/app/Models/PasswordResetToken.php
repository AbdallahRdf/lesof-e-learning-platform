<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;

#[Table(name: 'password_reset_tokens', key: 'email', keyType: 'string', incrementing: false)]
#[Fillable(['email', 'token_hash', 'created_at'])]
class PasswordResetToken extends Model
{
    public $timestamps = false;

    protected function casts(): array
    {
        return [
            'created_at' => 'datetime',
        ];
    }

    public function isExpired(): bool
    {
        return $this->created_at->lt(now()->subHour());
    }
}
