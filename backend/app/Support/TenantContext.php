<?php

namespace App\Support;

use App\Models\Tenant;

/**
 * Server-side holder of the active tenant.
 * The value is set only from authenticated membership (never from client input).
 */
class TenantContext
{
    protected ?int $tenantId = null;

    protected ?Tenant $tenant = null;

    public function set(int $tenantId): void
    {
        $this->tenantId = $tenantId;
        $this->tenant = null;
    }

    public function id(): ?int
    {
        return $this->tenantId;
    }

    public function has(): bool
    {
        return $this->tenantId !== null;
    }

    public function tenant(): ?Tenant
    {
        if ($this->tenantId === null) {
            return null;
        }

        if (! $this->tenant || $this->tenant->id !== $this->tenantId) {
            $this->tenant = Tenant::withoutGlobalScopes()->find($this->tenantId);
        }

        return $this->tenant;
    }

    public function forget(): void
    {
        $this->tenantId = null;
        $this->tenant = null;
    }
}
