<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SystemAudit extends Model
{
    protected $attributes = [
    'level' => 'info',
];

    protected $fillable = [
        'complaint_id',
        'user_id',
        'user_role',
        'action',
        'level',
        'context',
        'ip_address',
        'route',
        'user_agent',
    ];

    protected $casts = [
        'context' => 'array',
    ];
}
