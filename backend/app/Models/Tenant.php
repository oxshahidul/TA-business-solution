<?php

namespace App\Models;

use App\Support\HasDomainCasts;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Tenant extends Model
{
    use HasDomainCasts;
    use HasFactory;
    use SoftDeletes;

    protected $guarded = [];

    public function plan()
    {
        return $this->belongsTo(Plan::class);
    }

    public function users()
    {
        return $this->belongsToMany(User::class, 'tenant_users')
            ->wherePivot('status', 'active')
            ->withPivot('status', 'joined_at');
    }

    public function subscriptions()
    {
        return $this->hasMany(Subscription::class);
    }
}
