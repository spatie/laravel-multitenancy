<?php

use function Illuminate\Support\defer;

use Illuminate\Support\Defer\DeferredCallbackCollection;
use Illuminate\Support\Facades\Context;
use Illuminate\Support\Facades\Facade;
use Spatie\Multitenancy\Models\Tenant;
use Spatie\Multitenancy\Tasks\ForgetScopedInstancesTask;
use Spatie\Multitenancy\Tests\Feature\Tasks\TestClasses\RememberedTenant;

beforeEach(function () {
    config()->set('multitenancy.switch_tenant_tasks', [ForgetScopedInstancesTask::class]);

    app()->scoped(RememberedTenant::class);

    $this->tenant = Tenant::factory()->create();

    $this->anotherTenant = Tenant::factory()->create();
});

it('resolves scoped instances again for each tenant of a tenant aware command', function () {
    $this
        ->artisan('tenant:remembered')
        ->expectsOutput('Remembered tenant ID is ' . $this->tenant->id)
        ->expectsOutput('Remembered tenant ID is ' . $this->anotherTenant->id)
        ->assertExitCode(0);
});

it('resolves scoped instances again for each tenant in a collection', function () {
    $rememberedIds = [];

    Tenant::all()->eachCurrent(function () use (&$rememberedIds) {
        $rememberedIds[] = app(RememberedTenant::class)->id;
    });

    expect($rememberedIds)->toBe([$this->tenant->id, $this->anotherTenant->id]);
    expect(app(RememberedTenant::class)->id)->toBeNull();
});

it('does not share scoped instances between the landlord and a tenant', function () {
    expect(app(RememberedTenant::class)->id)->toBeNull();

    $this->tenant->execute(
        fn () => expect(app(RememberedTenant::class)->id)->toBe($this->tenant->id)
    );

    expect(app(RememberedTenant::class)->id)->toBeNull();
});

it('leaves scoped instances unchanged when the task is not enabled', function () {
    config()->set('multitenancy.switch_tenant_tasks', []);

    $rememberedTenant = app(RememberedTenant::class);

    $this->tenant->execute(
        fn () => expect(app(RememberedTenant::class))->toBe($rememberedTenant)
    );

    expect(app(RememberedTenant::class))->toBe($rememberedTenant);
});

it('keeps singleton instances', function () {
    app()->singleton('run-statistics', fn () => new stdClass());

    $statistics = app('run-statistics');

    $this->tenant->execute(fn () => expect(app('run-statistics'))->toBe($statistics));

    expect(app('run-statistics'))->toBe($statistics);
});

it('keeps scoped instances when the tenant is already current', function () {
    $this->tenant->makeCurrent();

    $rememberedTenant = app(RememberedTenant::class);

    $this->tenant->execute(
        fn () => expect(app(RememberedTenant::class))->toBe($rememberedTenant)
    );

    expect(app(RememberedTenant::class))->toBe($rememberedTenant);
});

it('resolves facades of scoped instances again', function () {
    $facade = new class () extends Facade {
        protected static function getFacadeAccessor(): string
        {
            return RememberedTenant::class;
        }
    };

    expect($facade::getFacadeRoot()->id)->toBeNull();

    $this->tenant->makeCurrent();

    expect($facade::getFacadeRoot()->id)->toBe($this->tenant->id);
});

it('resolves scoped facades for the restored tenant after a nested switch throws', function () {
    $facade = new class () extends Facade {
        protected static function getFacadeAccessor(): string
        {
            return RememberedTenant::class;
        }
    };

    expect($facade::getFacadeRoot()->id)->toBeNull();

    $this->tenant->execute(function () use ($facade) {
        $originalInstance = $facade::getFacadeRoot();

        expect($originalInstance->id)->toBe($this->tenant->id);

        expect(fn () => $this->anotherTenant->execute(function () use ($facade) {
            expect($facade::getFacadeRoot()->id)->toBe($this->anotherTenant->id);

            throw new RuntimeException('Tenant operation failed');
        }))->toThrow(RuntimeException::class, 'Tenant operation failed');

        expect(Tenant::current()->id)->toBe($this->tenant->id);
        expect($facade::getFacadeRoot()->id)->toBe($this->tenant->id);
        expect($facade::getFacadeRoot())->not->toBe($originalInstance);
    });

    expect($facade::getFacadeRoot()->id)->toBeNull();
});

it('keeps the context', function () {
    Context::add('key', 'value');

    $this->tenant->execute(fn () => expect(Context::get('key'))->toBe('value'));

    expect(Context::get('key'))->toBe('value');
});

it('keeps deferred callbacks', function () {
    $deferred = false;

    defer(function () use (&$deferred) {
        $deferred = true;
    });

    $this->tenant->execute(fn () => null);

    app(DeferredCallbackCollection::class)->invoke();

    expect($deferred)->toBeTrue();
});

it('keeps the scoped instances listed in except', function (string $abstract) {
    config()->set('multitenancy.switch_tenant_tasks', [
        ForgetScopedInstancesTask::class => ['except' => [$abstract]],
    ]);

    app()->alias(RememberedTenant::class, 'remembered-tenant');

    $rememberedTenant = app(RememberedTenant::class);

    $this->tenant->execute(function () use ($rememberedTenant) {
        expect(app(RememberedTenant::class))->toBe($rememberedTenant);
        expect(app('remembered-tenant'))->toBe($rememberedTenant);
    });

    expect(app(RememberedTenant::class))->toBe($rememberedTenant);
    expect(app('remembered-tenant'))->toBe($rememberedTenant);
})->with([RememberedTenant::class, 'remembered-tenant']);
