<?php

declare(strict_types=1);

use Brain\Monkey\Functions;
use Pollora\Schedule\Drivers\ActionSchedulerDriver;
use Pollora\Schedule\Drivers\WpCronDriver;
use Pollora\Schedule\Schedule;
use Pollora\Schedule\Support\CronIndex;
use Pollora\Schedule\Tests\Support\HookTable;

require_once __DIR__.'/../Support/ActionSchedulerFake.php';
require_once __DIR__.'/../Support/HookTable.php';

beforeEach(function (): void {
    $this->table = HookTable::install();
    $this->cron = [];
    $this->previousDriver = getenv('POLLORA_SCHEDULE_DRIVER');
    putenv('POLLORA_SCHEDULE_DRIVER');

    Functions\when('did_action')->justReturn(0);
    Functions\when('_get_cron_array')->alias(fn (): array => $this->cron);
});

afterEach(function (): void {
    (new ReflectionClass(Schedule::class))->setStaticPropertyValue('drivers', []);
    putenv($this->previousDriver === false ? 'POLLORA_SCHEDULE_DRIVER' : 'POLLORA_SCHEDULE_DRIVER='.$this->previousDriver);
});

it('routes WordPress to the chosen driver again after fake() and reset()', function (): void {
    Schedule::driver('action-scheduler');
    $driver = Schedule::engine()->driver();
    $hooked = $this->table->shape();

    Schedule::fake();

    expect($this->table->shape())->not->toHaveKey('pre_schedule_event')
        ->not->toHaveKey('pre_get_ready_cron_jobs');

    Schedule::reset();

    expect($this->table->shape())->toBe($hooked)
        ->toHaveKey('pre_schedule_event')
        ->toHaveKey('pre_get_ready_cron_jobs')
        ->and(Schedule::engine()->driver())->toBe($driver)
        // The fallback is back: protected hooks stay on WP-Cron
        ->and(Schedule::engine()->stores())->toHaveCount(2)
        ->and(Schedule::engine()->driverFor('action_scheduler_run_queue'))->toBeInstanceOf(WpCronDriver::class)
        ->and(Schedule::engine()->driverFor('digest'))->toBe($driver);
});

it('keeps the name of a driver added with extend() after fake() and reset()', function (): void {
    $driver = new ActionSchedulerDriver;
    Schedule::extend('reports-queue', $driver);
    Schedule::driver('reports-queue');

    Schedule::fake();
    Schedule::reset();

    expect(Schedule::engine()->driverName())->toBe('reports-queue')
        ->and(Schedule::engine()->driverNamed('reports-queue'))->toBe($driver);
});

it('puts back the guard WP-Cron keeps over the events of another driver, without routing', function (): void {
    $this->cron = [4_000_000_000 => ['digest' => [md5(serialize([])) => ['schedule' => false, 'args' => [], CronIndex::MARKER => 'action-scheduler']]]];

    Schedule::engine();
    $this->table->fire('init');
    $guarded = $this->table->shape();

    Schedule::fake();

    expect($this->table->shape())->not->toHaveKey('pre_get_ready_cron_jobs');

    Schedule::reset();

    expect($this->table->shape())->toBe($guarded)
        ->toHaveKey('pre_get_ready_cron_jobs')
        ->not->toHaveKey('pre_schedule_event')
        ->and(Schedule::engine()->stores())->toHaveCount(1)
        ->and(Schedule::engine()->driverName())->toBe('wp-cron');
});

it('hooks nothing on a site that has no guard to put back', function (): void {
    Schedule::engine();
    $hooked = $this->table->shape();

    Schedule::fake();
    Schedule::reset();

    expect($this->table->shape())->toBe($hooked)
        ->not->toHaveKey('pre_get_ready_cron_jobs');
});
