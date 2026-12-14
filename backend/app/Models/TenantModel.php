<?php

namespace App\Models;

use App\Exceptions\TenantException;
use App\Support\HasDomainCasts;
use App\Support\TenantContext;
use App\Support\TenantScope;
use Illuminate\Database\Eloquent\Model;

abstract class TenantModel extends Model
{
    use HasDomainCasts;

    protected $guarded = [];

    protected static function booted(): void
    {
        static::addGlobalScope(new TenantScope);

        static::creating(function (Model $model): void {
            if (! empty($model->tenant_id)) {
                return;
            }

            $tenantId = app(TenantContext::class)->id();

            if ($tenantId === null) {
                throw new TenantException('Cannot create a tenant-owned record without an active tenant.');
            }

            $model->tenant_id = $tenantId;
        });
    }
}
