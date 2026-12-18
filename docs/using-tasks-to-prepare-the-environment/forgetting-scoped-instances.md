---
title: Forgetting scoped instances
weight: 6
---

Laravel forgets the instances of services registered with `scoped()` between queued jobs and between Octane requests, but not when another tenant is made current in the same process. When a tenant aware command or `eachCurrent` loops over tenants, a scoped service that remembers data of the first tenant returns that data for the next tenants too.

The `Spatie\Multitenancy\Tasks\ForgetScopedInstancesTask` forgets the scoped instances, and the instances resolved by facades, whenever the current tenant changes.

To use this task, you should add it to the `switch_tenant_tasks` key in the `multitenancy` config file. Put it last, so instances resolved by the other tasks are forgotten too.

```php
// in config/multitenancy.php

'switch_tenant_tasks' => [
    // other tasks
    \Spatie\Multitenancy\Tasks\ForgetScopedInstancesTask::class,
],
```

Laravel's context and deferred callbacks are kept. If other scoped services should survive a tenant switch, for instance one that collects statistics for all tenants, pass them as `except`.

```php
'switch_tenant_tasks' => [
    // other tasks
    \Spatie\Multitenancy\Tasks\ForgetScopedInstancesTask::class => [
        'except' => [\App\Support\RunStatistics::class],
    ],
],
```

The task runs on every switch, also when you switch to another tenant during a request or a job, for instance with `$tenant->execute()` or `Artisan::call()`. The scoped instances that existed before the switch are not put back afterwards, they are resolved again. Nothing is forgotten when the tenant is already the current one.

Singletons, static properties and objects that already hold a reference to a scoped instance are not affected.
