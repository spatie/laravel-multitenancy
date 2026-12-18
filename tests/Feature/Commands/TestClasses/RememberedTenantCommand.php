<?php

namespace Spatie\Multitenancy\Tests\Feature\Commands\TestClasses;

use Illuminate\Console\Command;
use Spatie\Multitenancy\Commands\Concerns\TenantAware;
use Spatie\Multitenancy\Tests\Feature\Tasks\TestClasses\RememberedTenant;

class RememberedTenantCommand extends Command
{
    use TenantAware;

    protected $signature = 'tenant:remembered {--tenant=*}';

    protected $description = 'Output the tenant remembered by a scoped service';

    public function handle(RememberedTenant $rememberedTenant)
    {
        $this->line('Remembered tenant ID is ' . $rememberedTenant->id);
    }
}
