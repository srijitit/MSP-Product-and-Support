<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Admin extends Model
{
    public const ROLE_OWNER = 'owner';

    public const ROLE_KITCHEN_STAFF = 'kitchen_staff';

    public const ROLES = [
        self::ROLE_OWNER,
        self::ROLE_KITCHEN_STAFF,
    ];

    protected $fillable = [
        'name',
        'email',
        'password',
        'role',
    ];
}
