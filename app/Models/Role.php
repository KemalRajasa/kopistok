<?php

namespace App\Models;

use Database\Factories\RoleFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['name'])]
class Role extends Model
{
    /** @use HasFactory<RoleFactory> */
    use HasFactory;

    public const ADMIN = 'admin';

    public const STAFF = 'staff';

    public const OWNER = 'owner';

    public const ALL = [self::ADMIN, self::STAFF, self::OWNER];

    public function users(): HasMany
    {
        return $this->hasMany(User::class);
    }
}
