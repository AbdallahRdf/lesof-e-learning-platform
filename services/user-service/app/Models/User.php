<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

// 'id' is fillable because the Auth Service always provides it — we never auto-generate it here
#[Table(key: 'id', keyType: 'string', incrementing: false)]
#[Fillable(['id', 'first_name', 'last_name', 'phone', 'avatar_url'])]
class User extends Model
{
    use HasFactory;
}