<?php

namespace Kassakit\BillingPortal\Tests\Fixtures;

use Danestves\LaravelPolar\Billable;
use Illuminate\Foundation\Auth\User as Authenticatable;

class User extends Authenticatable
{
    use Billable;

    protected $guarded = [];

    protected $table = 'users';
}
