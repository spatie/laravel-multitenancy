<?php

namespace Spatie\Multitenancy\Tasks;

use Illuminate\Log\Context\Repository as ContextRepository;
use Illuminate\Support\Defer\DeferredCallbackCollection;
use Illuminate\Support\Facades\Facade;
use Spatie\Multitenancy\Contracts\IsTenant;

class ForgetScopedInstancesTask implements SwitchTenantTask
{
    /** @param array<int, string> $except */
    public function __construct(
        protected array $except = []
    ) {
    }

    public function makeCurrent(IsTenant $tenant): void
    {
        $this->forgetScopedInstances();
    }

    public function forgetCurrent(): void
    {
        $this->forgetScopedInstances();
    }

    protected function forgetScopedInstances(): void
    {
        // The context and the deferred callbacks belong to the request, job or command, not to the tenant.
        $instancesToKeep = collect([ContextRepository::class, DeferredCallbackCollection::class, ...$this->except])
            ->map(fn (string $abstract) => app()->getAlias($abstract))
            ->filter(fn (string $abstract) => app()->resolved($abstract))
            ->mapWithKeys(fn (string $abstract) => [$abstract => app($abstract)]);

        app()->forgetScopedInstances();

        $instancesToKeep->each(fn (mixed $instance, string $abstract) => app()->instance($abstract, $instance));

        Facade::clearResolvedInstances();
    }
}
