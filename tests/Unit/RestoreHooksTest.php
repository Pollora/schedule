<?php

declare(strict_types=1);

use Brain\Monkey\Functions;
use Pollora\Schedule\Drivers\ActionSchedulerDriver;
use Pollora\Schedule\Event;
use Pollora\Schedule\Schedule;
use Pollora\Schedule\ScheduleEngine;
use Pollora\Schedule\Support\CronIndex;
use Pollora\Schedule\Tests\Support\HookTable;
use Pollora\Schedule\Tests\Support\ReadyProbe;

require_once __DIR__.'/../Support/EngineProbes.php';
require_once __DIR__.'/../Support/HookTable.php';

beforeEach(function (): void {
    $this->table = HookTable::install();
    $this->cron = [];

    Functions\when('remove_filter')->justReturn(true);
    Functions\when('did_action')->justReturn(0);
    Functions\when('_get_cron_array')->alias(fn (): array => $this->cron);
    Functions\when('_set_cron_array')->alias(function (array $cron): bool {
        $this->cron = $cron;

        return true;
    });
});

it('lets a handler whose hook is gone be attached again', function (): void {
    $engine = Schedule::engine();
    $runs = 0;
    $handler = function () use (&$runs): void {
        $runs++;
    };
    $engine->attach('digest', $handler);
    $this->table->wipe();

    Schedule::restoreHooks();

    // Not put back: it comes with whoever declared it
    expect($this->table->hooks)->not->toHaveKey('digest');

    $engine->attach('digest', $handler);
    $this->table->fire('digest');

    expect($runs)->toBe(1);
});

it('does not attach twice a handler that is still hooked', function (): void {
    $engine = Schedule::engine();
    $engine->attach('digest', 'digest_ready');

    Schedule::restoreHooks();
    $engine->attach('digest', 'digest_ready');

    expect($this->table->hooks['digest'])->toHaveCount(1);
});

it('puts back the guard waiting for init', function (): void {
    Schedule::engine();
    $before = $this->table->shape();
    expect($before)->toBe(['init' => [[0, 1]]]);
    $this->table->wipe();

    Schedule::restoreHooks();
    Schedule::restoreHooks();

    expect($this->table->shape())->toBe($before);
});

it('puts back the filters that route WordPress to the chosen driver, and its watchers', function (): void {
    $engine = new ScheduleEngine;
    $engine->selectDriver(new ActionSchedulerDriver, 'action-scheduler');
    $before = $this->table->shape();
    expect($before)->toHaveKeys(['pre_schedule_event', 'pre_update_option_cron', 'action_scheduler_stored_action', 'action_scheduler_before_execute']);
    $this->table->wipe();

    $engine->restoreHooks();
    $engine->restoreHooks();

    expect($this->table->shape())->toBe($before);
});

it('puts back the reconciliation a deletion asked for', function (): void {
    $driver = new ActionSchedulerDriver;
    $calls = [];
    $driver->observe(function (string $hook) use (&$calls): void {
        $calls[] = $hook;
    });
    $this->table->fire('action_scheduler_deleted_action', 1);
    $this->table->wipe();

    $driver->restoreHooks();
    $this->table->fire('shutdown', null);

    expect($calls)->toBe(['']);
});

it('puts back the flush waiting for the driver to be ready', function (): void {
    $driver = new ReadyProbe;
    $driver->ready = false;
    $engine = new ScheduleEngine($driver);
    $engine->schedule(new Event('digest', 4_000_000_000));
    $this->table->wipe();

    $engine->restoreHooks();

    expect($this->table->shape())->toBe(['probe_ready' => [[20, 1]]]);

    $driver->ready = true;
    $this->table->fire('probe_ready');

    expect($driver->log)->toBe(['once:digest']);
});

it('puts back the guard installed for events another driver kept', function (): void {
    Functions\when('did_action')->justReturn(1);
    CronIndex::record(new Event('digest', 4_000_000_000), 'action-scheduler');
    $engine = new ScheduleEngine;
    $engine->guardIfNeeded(static fn (): array => ['action-scheduler' => new ActionSchedulerDriver]);
    $before = $this->table->shape();
    expect($before)->toHaveKey('pre_get_ready_cron_jobs')->not->toHaveKey('pre_schedule_event');
    $this->table->wipe();

    $engine->restoreHooks();

    expect($this->table->shape())->toBe($before);
});

it('does nothing when nothing was scheduled', function (): void {
    Schedule::restoreHooks();

    expect($this->table->hooks)->toBe([])
        ->and((new ReflectionClass(Schedule::class))->getStaticPropertyValue('engine'))->toBeNull();
});
