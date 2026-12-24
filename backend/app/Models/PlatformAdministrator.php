<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PlatformAdministrator extends Model
{
    protected $guarded = ['id'];

    protected $hidden = [
        'granted_by',
    ];

    protected function casts(): array
    {
        return [
            'revoked_at' => 'datetime',
        ];
    }
}
