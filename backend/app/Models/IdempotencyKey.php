<?php

namespace App\Models;

class IdempotencyKey extends TenantModel
{
    protected $table = 'idempotency_keys';

}