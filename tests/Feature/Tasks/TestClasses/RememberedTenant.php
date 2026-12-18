<?php

namespace Spatie\Multitenancy\Tests\Feature\Tasks\TestClasses;

use Spatie\Multitenancy\Models\Tenant;

class RememberedTenant
{
    public ?int $id;

    public function __construct()
    {
        $this->id = Tenant::current()?->id;
    }
}
