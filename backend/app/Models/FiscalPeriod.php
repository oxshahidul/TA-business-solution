<?php

namespace App\Models;

class FiscalPeriod extends TenantModel
{
    protected $table = 'fiscal_periods';

    public function journals()
    {
        return $this->hasMany(JournalEntry::class);
    }
}
