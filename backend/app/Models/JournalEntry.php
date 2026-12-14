<?php

namespace App\Models;

use Illuminate\Database\Eloquent\SoftDeletes;

class JournalEntry extends TenantModel
{
    use SoftDeletes;

    protected $table = 'journal_entries';

    public function lines()
    {
        return $this->hasMany(JournalLine::class);
    }

    public function fiscalPeriod()
    {
        return $this->belongsTo(FiscalPeriod::class);
    }
}
