# Changelog

All notable changes to `laravel-multitenancy` will be documented in this file

## 4.4.0 - 2026-12-18

### What's changed

* Add the opt-in `ForgetScopedInstancesTask` to prevent scoped services and cached facade roots from reusing another tenant's data in tenant-aware commands and tenant collections. Thanks to @webard for #658.
* Document how to enable the task, preserve selected services, and handle nested tenant switches. Existing applications keep their current behavior unless they enable the task.
* Fix the RoadRunner archive download used by the test suite.

The task preserves Laravel's context, deferred callbacks, and configured exceptions. Nested switches restore the original tenant with fresh scoped instances; they do not restore the previous service objects. Singletons and existing references are not reset.

**Full changelog:** https://github.com/spatie/laravel-multitenancy/compare/4.3.2...4.4.0

## 4.3.2 - 2026-11-26

### Fixed

- Keep resolved cache stores in sync with the current tenant prefix, so rate limiters resolved before a tenant switch keep each tenant’s counts separate. Restore the landlord prefix when leaving a tenant. (#657)
- Stores without `setPrefix()` retain the existing reset behavior. Named rate limiters remain registered.

**Full Changelog**: https://github.com/spatie/laravel-multitenancy/compare/4.3.1...4.3.2

## 4.3.1 - 2026-11-04

### Fixed

- Avoid deserializing ordinary queued jobs merely to determine tenant awareness. This removes redundant model-restoration queries and lets Laravel honor `deleteWhenMissingModels`, including for encrypted jobs.
- Preserve configured `queueable_to_job` property/method targets instead of inferring their identity from `displayName`.
- Preserve custom queue-action overrides, including resolvers that require a job instance.

### Compatibility

- The optimization applies only to unmapped jobs using the exact default `MakeQueueTenantAwareAction` class with a resolvable payload class name.
- Configured wrappers (including queued mailables, notifications, listeners, broadcasts and closures), action subclasses, and payloads without a resolvable class retain the previous deserialization path and its model-restoration/missing-model limitations. Legacy string-job behavior is unchanged.
- PHP 8.3–8.5 and Laravel 12–13 remain supported. No dependency constraints, public customization contracts or configuration APIs were changed.

### Validation

- Replace protected-method probes with real queue-worker regressions covering missing/present models, deletion policy, encryption, wrapper properties/methods, custom display names, distinct tenant contexts and object-sensitive action overrides.
- Full local Laravel 12 and 13 suites pass: 184 tests and 830 assertions on each.
- All six upstream PR CI combinations pass; formatter, PHP syntax and Composer validation pass. The changed action passes PHPStan level 0; full-source analysis retains eight identical pre-existing `new.static` warnings.

Thanks to @stevethomas for the original contribution and @maxrice for the missing-model reproduction in #653.

**Full Changelog**: https://github.com/spatie/laravel-multitenancy/compare/4.3.0...4.3.1

## 4.3.0 - 2026-10-26

### Added

- Add opt-in `--continue-on-error` to `tenants:artisan`. Custom commands using `TenantAware` can opt in by adding `{--continue-on-error}` to their signature.
- Report tenant exceptions through the application exception handler, show the failing tenant and exception message, and continue processing the remaining selected tenants.

### Safety and compatibility

- Exceptions still stop the run by default. Keep that default for operations such as MySQL DDL migrations where continuing can repeat a partial failure across tenants.
- In continuation mode, return status `1` if any selected tenant throws or returns a nonzero exit code, avoiding OS exit-status wraparound and cancellation by custom exit codes. Return status `0` when all selected tenants succeed.
- Restore the original tenant context after activation failures before continuing. Stop if context restoration itself fails.
- Preserve existing custom-command aggregation when continuation is not enabled, `TenantsArtisanCommand::handle(): void` subclass compatibility, and all 4.2.3 inner-command exit-status fixes.
- PHP 8.3–8.5 and Laravel 12–13 remain supported; no dependencies or supported matrix combinations were removed.

### Validation

- Add regressions for both command invocation paths, selected/excluded tenants, first/last failures, exception reporting, repeated invocations, context restoration and failed recovery, and 255/256/257 failing tenants at the OS exit boundary.
- All six PHP/Laravel CI combinations pass with 171 tests and 761 assertions each, including RoadRunner. Main tests and styling pass before publication.

Thanks to @benddailey for the feature in #652.

**Full Changelog**: https://github.com/spatie/laravel-multitenancy/compare/4.2.3...4.3.0

## 4.2.3 - 2026-10-26

### Fixes

- Return exit status 1 from `tenants:artisan` when any selected tenant command returns a nonzero exit code, while continuing to process the remaining tenants.
- Avoid summed exit codes wrapping to success at the OS boundary.
- Reset failure state between command invocations and preserve compatibility with existing subclasses that override `handle(): void`.

### Upgrade notes

Inner command failures were previously ignored. Deploy pipelines and scheduler failure hooks will now detect them. Successful commands, an empty tenant list with no explicit selection, and tenant selection behavior remain unchanged. Exceptions still stop the run; no exception-handling behavior was changed. PHP 8.3–8.5 and Laravel 12–13 remain supported.

### Testing and tooling

- Provision MySQL 8.4 explicitly in CI instead of relying on a removed hosted-runner init script.
- Add regressions for selected and excluded tenants, first and last tenant failures, continued processing, repeated invocations, subclass compatibility, and OS exit status.
- All six PHP/Laravel matrix jobs pass with 136 tests and 553 assertions each, including RoadRunner coverage.

Thanks to @benddailey for the original fix in #651.

**Full Changelog**: https://github.com/spatie/laravel-multitenancy/compare/4.2.2...4.2.3

## 4.2.2 - 2026-10-19

### Fixes

- Restore landlord routes after tenant requests and operations in long-running workers, including uncached landlord routes.
- Load existing tenant route caches without relying on Laravel's memoized landlord cache status, and skip missing cache files.
- Clean up tenant state after Octane requests, concurrent tasks, ticks, and worker errors.
- Register queue listeners once at application boot rather than on every Octane request.
- Unwind partially completed tenant switches and continue remaining cleanup tasks after a failure. Always clear the current tenant binding and context when forget tasks throw.
- Preserve protected configureQueue() overrides in custom Multitenancy subclasses.

### Compatibility and upgrade notes

- Requires PHP 8.3 or higher and Laravel 12 or 13.
- Custom switch tasks must tolerate forgetCurrent() after a partially completed makeCurrent(). Cleanup failures still propagate; failed rollback cleanup is reported while preserving the original switch exception.
- Do not set APP_ROUTES_CACHE in the worker's real environment when using SwitchRouteCacheTask. Interleaved tenant switches within the same process remain unsupported, and the Octane cache driver does not provide tenant isolation through cache prefixes.

### Testing and tooling

- Add real Octane worker and RoadRunner HTTP regression coverage.
- Test PHP 8.3–8.5 and Laravel 12–13 using compatible Pest 4/5 versions; modernize Redis and formatting tooling.

Thanks to @masterix21 for the original fixes in #650.

**Full Changelog**: https://github.com/spatie/laravel-multitenancy/compare/4.2.1...4.2.2

## 4.2.1 - 2026-09-22

### What's Changed

* Fix documentation link in README by @flavius-constantin in https://github.com/spatie/laravel-multitenancy/pull/649
* Return SUCCESS from TenantAware when no tenants exist by @webard in https://github.com/spatie/laravel-multitenancy/pull/648

### New Contributors

* @flavius-constantin made their first contribution in https://github.com/spatie/laravel-multitenancy/pull/649
* @webard made their first contribution in https://github.com/spatie/laravel-multitenancy/pull/648

**Full Changelog**: https://github.com/spatie/laravel-multitenancy/compare/4.2.0...4.2.1

## 4.2.0 - 2026-08-07

### What's Changed

Processing a job no longer leaves the surrounding code with a different current tenant than it had before (#639, #643).

On the `sync` connection and through `dispatchSync()`, a job runs inside the request that dispatched it. A job that is not tenant aware forgot the current tenant and never put it back, so the rest of the request continued without one. A tenant aware job for another tenant left that other tenant current. Whatever tenant was current before a job starts is now restored when it finishes, on both the success and the failure path, and nested sync dispatches restore per level.

`queue:retry` behaves the same way. It needs the tenant of a failed job while it pushes that job back onto the queue, but the tenant of the code that ran the command is restored once it finishes. This matters when retrying jobs from a request with `Artisan::call('queue:retry')`.

**Behaviour worth knowing about when upgrading:** on a queue worker the tenant of a processed job no longer stays current after that job finishes. Every job binds its own tenant, so jobs are unaffected, but code reading `Tenant::current()` in between jobs now sees no tenant. Listeners that are part of processing a job, `Queue::after()` and `JobFailed` for instance, still see the tenant of the job they are handling.

* Update actions/checkout to v7 (#644)

**Full Changelog**: https://github.com/spatie/laravel-multitenancy/compare/4.1.5...4.2.0

## 4.1.5 - 2026-07-22

### What's Changed

* Fix tenant id retrival during job retry by @gazben in https://github.com/spatie/laravel-multitenancy/pull/642

**Full Changelog**: https://github.com/spatie/laravel-multitenancy/compare/4.1.4...4.1.5

## 4.1.4 - 2026-07-17

### What's Changed

* Support legacy queue payloads in tenant-awareness detection by @ragulka in https://github.com/spatie/laravel-multitenancy/pull/640

### New Contributors

* @ragulka made their first contribution in https://github.com/spatie/laravel-multitenancy/pull/640

**Full Changelog**: https://github.com/spatie/laravel-multitenancy/compare/4.1.3...4.1.4

## 4.1.3 - 2026-05-22

### What's Changed

* Resolve tenant from payload context when retrying jobs by @freekmurze in https://github.com/spatie/laravel-multitenancy/pull/638

**Full Changelog**: https://github.com/spatie/laravel-multitenancy/compare/4.1.2...4.1.3

## 4.1.2 - 2026-05-13

### What's Changed

* Add Laravel Boost skill by @victoryoalli in https://github.com/spatie/laravel-multitenancy/pull/635

### New Contributors

* @victoryoalli made their first contribution in https://github.com/spatie/laravel-multitenancy/pull/635

**Full Changelog**: https://github.com/spatie/laravel-multitenancy/compare/4.1.1...4.1.2

## 4.1.1 - 2026-04-12

### What's Changed

* Add description to TenantsArtisanCommand by @dac514 in https://github.com/spatie/laravel-multitenancy/pull/633

### New Contributors

* @dac514 made their first contribution in https://github.com/spatie/laravel-multitenancy/pull/633

**Full Changelog**: https://github.com/spatie/laravel-multitenancy/compare/4.1.0...4.1.1

## 4.0.9 - 2026-02-09

### What's Changed

* Fix #617: Add default value for TasksCollection constructor parameter by @freekmurze in https://github.com/spatie/laravel-multitenancy/pull/625
* Fix #620: Handle JobRetryRequested in queue tenant awareness by @freekmurze in https://github.com/spatie/laravel-multitenancy/pull/624

**Full Changelog**: https://github.com/spatie/laravel-multitenancy/compare/4.0.8...4.0.9

## 4.0.8 - 2026-02-09

### What's Changed

* Fix tenant context not being restored when exception occurs in `execute()` by @moisish in https://github.com/spatie/laravel-multitenancy/pull/622
* Bump minimum testbench to ^9.1.4 to fix `$latestResponse` error on prefer-lowest
* Fix notification test assertions for Laravel 11/12 compatibility

### New Contributors

* @moisish made their first contribution in https://github.com/spatie/laravel-multitenancy/pull/622

**Full Changelog**: https://github.com/spatie/laravel-multitenancy/compare/4.0.7...4.0.8

## 4.0.7 - 2025-09-26

### What's Changed

* Fix syntax for tenant aware interface config by @danharrin in https://github.com/spatie/laravel-multitenancy/pull/608

### New Contributors

* @danharrin made their first contribution in https://github.com/spatie/laravel-multitenancy/pull/608

**Full Changelog**: https://github.com/spatie/laravel-multitenancy/compare/4.0.6...4.0.7

## 4.0.6 - 2025-09-26

### What's Changed

* Command state persistence with `TenantAware` by @SethSharp in https://github.com/spatie/laravel-multitenancy/pull/602
* Add types to TenantCollection by @markieo1 in https://github.com/spatie/laravel-multitenancy/pull/596
* Update issue template by @AlexVanderbist in https://github.com/spatie/laravel-multitenancy/pull/603
* feat: Add configuration option to specify `TenantAware` and `NotTenantAware` interfaces by @przemyslaw-przylucki in https://github.com/spatie/laravel-multitenancy/pull/607

### New Contributors

* @SethSharp made their first contribution in https://github.com/spatie/laravel-multitenancy/pull/602
* @markieo1 made their first contribution in https://github.com/spatie/laravel-multitenancy/pull/596
* @przemyslaw-przylucki made their first contribution in https://github.com/spatie/laravel-multitenancy/pull/607

**Full Changelog**: https://github.com/spatie/laravel-multitenancy/compare/4.0.5...4.0.6

## 4.0.5 - 2025-05-12

### What's Changed

* Update using-multiple-databases.md by @najbo in https://github.com/spatie/laravel-multitenancy/pull/584
* \[Bugfix\]: Jobs with `ShouldBeEncrypted` need to be decrypted by @Joel-Jensen in https://github.com/spatie/laravel-multitenancy/pull/588

### New Contributors

* @najbo made their first contribution in https://github.com/spatie/laravel-multitenancy/pull/584
* @Joel-Jensen made their first contribution in https://github.com/spatie/laravel-multitenancy/pull/588

**Full Changelog**: https://github.com/spatie/laravel-multitenancy/compare/4.0.4...4.0.5

## 4.0.4 - 2025-02-20

### What's Changed

* Laravel 12.x Compatibility by @laravel-shift in https://github.com/spatie/laravel-multitenancy/pull/580

**Full Changelog**: https://github.com/spatie/laravel-multitenancy/compare/4.0.3...4.0.4

## 4.0.3 - 2024-12-22

### What's Changed

* Docs: Fix formatting in interface code block by @inmanturbo in https://github.com/spatie/laravel-multitenancy/pull/560
* Show name of the job in the Exception by @michaelnabil230 in https://github.com/spatie/laravel-multitenancy/pull/570

### New Contributors

* @michaelnabil230 made their first contribution in https://github.com/spatie/laravel-multitenancy/pull/570

**Full Changelog**: https://github.com/spatie/laravel-multitenancy/compare/4.0.2...4.0.3

## 4.0.2 - 2024-08-23

### What's Changed

* Update using-a-custom-tenant-model.md by @thoresuenert in https://github.com/spatie/laravel-multitenancy/pull/553
* Fix an exception when requiring a tenant to be active to unserialize a model

### New Contributors

* @thoresuenert made their first contribution in https://github.com/spatie/laravel-multitenancy/pull/553

**Full Changelog**: https://github.com/spatie/laravel-multitenancy/compare/4.0.1...4.0.2

## 4.0.1 - 2024-08-19

* Fix NotTenantAware notifications, mailables, closures, listeners & broadcast events in a default tenant aware application

**Full Changelog**: https://github.com/spatie/laravel-multitenancy/compare/4.0.0...4.0.1

## 4.0.0 - 2024-07-24

### What's Changed

* Refactor registerTenantFinder method to reduce complexity by @misaf in https://github.com/spatie/laravel-multitenancy/pull/536
* Contract IsTenant replace Tenant uses by @masterix21 in https://github.com/spatie/laravel-multitenancy/pull/544

### New Contributors

* @misaf made their first contribution in https://github.com/spatie/laravel-multitenancy/pull/536

**Full Changelog**: https://github.com/spatie/laravel-multitenancy/compare/3.2.0...4.0.0

## 3.2.0 - 2024-03-12

### What's Changed

* Laravel 11.x Compatibility by @laravel-shift in https://github.com/spatie/laravel-multitenancy/pull/522

### New Contributors

* @laravel-shift made their first contribution in https://github.com/spatie/laravel-multitenancy/pull/522

**Full Changelog**: https://github.com/spatie/laravel-multitenancy/compare/3.1.1...3.2.0

## 3.1.1 - 2024-01-09

### What's Changed

* Update migration stub by @sevannerse in https://github.com/spatie/laravel-multitenancy/pull/495
* Correct Typos by @jacobmllr95 in https://github.com/spatie/laravel-multitenancy/pull/501
* Add new `TenantNotFoundForRequestEvent` by @jacobmllr95 in https://github.com/spatie/laravel-multitenancy/pull/502

### New Contributors

* @sevannerse made their first contribution in https://github.com/spatie/laravel-multitenancy/pull/495
* @jacobmllr95 made their first contribution in https://github.com/spatie/laravel-multitenancy/pull/501

**Full Changelog**: https://github.com/spatie/laravel-multitenancy/compare/3.1.0...3.1.1

## 3.1.0 - 2023-09-27

### What's Changed

- Add support to queued closures by @masterix21 in https://github.com/spatie/laravel-multitenancy/pull/492

**Full Changelog**: https://github.com/spatie/laravel-multitenancy/compare/3.0.3...3.1.0

## 3.0.3 - 2023-06-30

### What's Changed

- \[no ci\] Fix typo in config comment by @inmanturbo in https://github.com/spatie/laravel-multitenancy/pull/454
- \[FIX\] unmatched double quote (typo) by @inmanturbo in https://github.com/spatie/laravel-multitenancy/pull/459
- \[FIX\] Bind or forget current tenant by @raymadrona in https://github.com/spatie/laravel-multitenancy/pull/471

### New Contributors

- @inmanturbo made their first contribution in https://github.com/spatie/laravel-multitenancy/pull/454
- @raymadrona made their first contribution in https://github.com/spatie/laravel-multitenancy/pull/471

**Full Changelog**: https://github.com/spatie/laravel-multitenancy/compare/3.0.2...3.0.3

## 3.0.2 - 2023-02-09

### What's Changed

- Fresh Tenant on each job by @masterix21 in https://github.com/spatie/laravel-multitenancy/pull/438

**Full Changelog**: https://github.com/spatie/laravel-multitenancy/compare/3.0.1...3.0.2

## 3.0.1 - 2023-02-03

### What's Changed

- Correct doc url version for v3 by @l3aro in https://github.com/spatie/laravel-multitenancy/pull/412
- docs: update composer command for install by @alexrififi in https://github.com/spatie/laravel-multitenancy/pull/413
- Add PHP 8.2 Support by @patinthehat in https://github.com/spatie/laravel-multitenancy/pull/424
- Update broken shield badge by @erikn69 in https://github.com/spatie/laravel-multitenancy/pull/437
- Laravel 10.x Support by @erikn69 in https://github.com/spatie/laravel-multitenancy/pull/435

### New Contributors

- @l3aro made their first contribution in https://github.com/spatie/laravel-multitenancy/pull/412
- @patinthehat made their first contribution in https://github.com/spatie/laravel-multitenancy/pull/424
- @erikn69 made their first contribution in https://github.com/spatie/laravel-multitenancy/pull/437

**Full Changelog**: https://github.com/spatie/laravel-multitenancy/compare/3.0.0...3.0.1

## 3.0.0 - 2022-10-28

### Breaking change

- `NotTenantAware` jobs will now forget any current tenant that might have been set when starting processing.

## 2.3.9 - 2022-10-30

- Fix an issue where the `Illuminate\Cache\Repository` was not being cleared from the container

**Full Changelog**: https://github.com/spatie/laravel-multitenancy/compare/2.3.8...2.3.9

## 2.3.8 - 2022-09-08

### What's Changed

- Replace id with getKey() so uuids could be used as primary keys by @lartisan in https://github.com/spatie/laravel-multitenancy/pull/392

### New Contributors

- @lartisan made their first contribution in https://github.com/spatie/laravel-multitenancy/pull/392

**Full Changelog**: https://github.com/spatie/laravel-multitenancy/compare/2.3.7...2.3.8

## 2.3.7 - 2022-07-01

### What's Changed

- Prefix Cache Task - Cache Store by @moisish in https://github.com/spatie/laravel-multitenancy/pull/374

### New Contributors

- @moisish made their first contribution in https://github.com/spatie/laravel-multitenancy/pull/374

**Full Changelog**: https://github.com/spatie/laravel-multitenancy/compare/2.3.6...2.3.7

## 2.3.6 - 2022-05-17

## What's Changed

- Docs: fix the link to the video introduction by @PovilasKorop in https://github.com/spatie/laravel-multitenancy/pull/361
- Change return type hint for `Tenant` class from `self` to `static` by @ksassnowski in https://github.com/spatie/laravel-multitenancy/pull/365

## New Contributors

- @PovilasKorop made their first contribution in https://github.com/spatie/laravel-multitenancy/pull/361
- @ksassnowski made their first contribution in https://github.com/spatie/laravel-multitenancy/pull/365

**Full Changelog**: https://github.com/spatie/laravel-multitenancy/compare/2.3.5...2.3.6

## 2.3.5 - 2022-04-08

## What's Changed

- Refresh connection resolver for models after switching database by @AlexVanderbist in https://github.com/spatie/laravel-multitenancy/pull/355
- Fix cache prefixes not being updated by @AlexVanderbist in https://github.com/spatie/laravel-multitenancy/pull/355
- Better compatibility with Octane

**Full Changelog**: https://github.com/spatie/laravel-multitenancy/compare/2.3.4...2.3.5

## 2.3.4 - 2022-03-30

## What's Changed

- Remove link to filesystem doc that doesn't exist by @skoontastic in https://github.com/spatie/laravel-multitenancy/pull/349
- Fix migration tests by @masterix21 in https://github.com/spatie/laravel-multitenancy/pull/352
- Improves the SwitchRouteCacheTask by @masterix21 in https://github.com/spatie/laravel-multitenancy/pull/351

## New Contributors

- @skoontastic made their first contribution in https://github.com/spatie/laravel-multitenancy/pull/349

**Full Changelog**: https://github.com/spatie/laravel-multitenancy/compare/2.3.3...2.4.0

## 2.3.3 - 2022-02-28

- docs: change method visibility in example by @medvinator in https://github.com/spatie/laravel-multitenancy/pull/326
- added ; in the php code by @MJunaidAhmad in https://github.com/spatie/laravel-multitenancy/pull/329
- Removing typehint for compatibility by @telkins in https://github.com/spatie/laravel-multitenancy/pull/336

**Full Changelog**: https://github.com/spatie/laravel-multitenancy/compare/2.3.2...2.3.3

## 2.3.2 - 2022-01-19

- add support for Laravel 9

## 2.3.1 - 2021-11-29

- Reload Router instance when switching route cache on Laravel Octane by @AlexVanderbist in https://github.com/spatie/laravel-multitenancy/pull/309

**Full Changelog**: https://github.com/spatie/laravel-multitenancy/compare/2.3.0...2.3.1

## 2.3.0 - 2021-11-26

- Add route cache path switcher by @AlexVanderbist in https://github.com/spatie/laravel-multitenancy/pull/308

**Full Changelog**: https://github.com/spatie/laravel-multitenancy/compare/2.2.0...2.3.0

## 2.2.0 - 2021-10-26

- Handle JobRetryRequested queue event and fix (#259)
- 🐛 tenants:artisan backslashes (#296)

## 2.1.1 - 2021-08-18

- add filterCurrent and rejectCurrent to TenantCollection (#275)

## 2.1.0 - 2021-05-04

- add Laravel Octane support

## 2.0.0 - 2021-03-12

- drop support for PHP 7

## 1.6.11 - 2020-12-17

- allow PHP 8

## 1.6.10 - 2020-12-03

- NeedsTenant ability to return or redirect

## 1.6.9 - 2020-09-27

- fix for BroadcastEvent (#142)

## 1.6.8 - 2020-09-24

- add ability to dispatch events tenant aware

## 1.6.7 - 2020-09-07

- add support for Laravel 8

## 1.6.6 - 2020-08-24

- restored check isCurrent from makeCurrent

## 1.6.5 - 2020-08-21

- 🐛 removed check isCurrent from makeCurrent

## 1.6.4 - 2020-08-11

- forget current when making new tenant current

## 1.6.3 - 2020-08-07

- removed $guarded from Tenant model

## 1.6.2 - 2020-08-07

- TenantAware now uses the Tenant model from config

## 1.6.1 - 2020-08-06

- TenantsArtisanCommand now uses TenantAware trait

## 1.6.0 - 2020-08-06

- added `TenantAware`

## 1.5.1 - 2020-07-30

- 🐛 properly handle queued mailables and notification (#78)

## 1.5.0 - 2020-07-23

- database switch fails with misconfigured tenant (#92)

## 1.4.0 - 2020-07-02

- added `execute` for the landlord

## 1.3.0 - 2020-06-25

- added `$tenant->execute($callable)` to execute isolated tenant code (#60)

## 1.2.0 - 2020-06-21

- `tenant:artisan` search field customizable using config (#52)

## 1.1.5 - 2020-06-21

- allow mass assignment when creating a new tenant by default (#57)

## 1.1.4 - 2020-06-17

- improve error handling of tenant aware jobs

## 1.1.3 - 2020-06-01

- always register the tenants artisan command, so it may be called from web requests as well.

## 1.1.2 - 2020-05-24

- remove unused import from config (#20)

## 1.1.1 - 2020-05-21

- use the configured tenant model in artisan command (#17)

## 1.1.0 - 2020-05-18

- fix published migration name
- ask for artisan command if none is given

## 1.0.0 - 2020-05-16

- initial release
