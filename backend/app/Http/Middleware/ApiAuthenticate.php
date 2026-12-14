<?php

namespace App\Http\Middleware;

use Illuminate\Auth\AuthenticationException;
use Illuminate\Auth\Middleware\Authenticate;

/**
 * Ensures unauthenticated API requests never try to redirect to a web login route.
 */
class ApiAuthenticate extends Authenticate
{
    protected function unauthenticated($request, array $guards): never
    {
        throw new AuthenticationException('Unauthenticated.', $guards);
    }
}
