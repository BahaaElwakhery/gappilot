<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PlatformEmailSetting extends Model
{
    protected $table = 'platform_email_settings';

    protected $guarded = ['id'];

    protected $hidden = [
        'username',
        'password',
    ];

    protected function casts(): array
    {
        return [
            'username' => 'encrypted',
            'password' => 'encrypted',
            'enabled' => 'boolean',
            'last_tested_at' => 'datetime',
        ];
    }
}
