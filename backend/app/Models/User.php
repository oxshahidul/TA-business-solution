<?php

namespace App\Models;

use App\Support\HasDomainCasts;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Laravel\Sanctum\HasApiTokens;
use Spatie\Permission\Traits\HasRoles;

class User extends Authenticatable
{
    use HasApiTokens;
    use HasDomainCasts;
    use HasFactory;
    use HasRoles;
    use SoftDeletes;

    protected $guarded = [];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    public function tenants()
    {
        return $this->belongsToMany(Tenant::class, 'tenant_users')
            ->wherePivot('status', 'active')
            ->withPivot('status', 'joined_at');
    }

    public function memberships()
    {
        return $this->hasMany(TenantUser::class);
    }
}
