<?php

declare(strict_types=1);

use Brain\Monkey\Functions;
use Pollora\Schedule\Drivers\ActionSchedulerDriver;
use Pollora\Schedule\Schedule;
use Pollora\Schedule\Support\CronIndex;
use Pollora\Schedule\Tests\Support\HookTable;

require_once __DIR__.'/../Support/ActionSchedulerFake.php';
require_once __DIR__.'/../Support/HookTable.php';

/*
 * The guard of WP-Cron waits for 'init' to read the 'cron' option. What the application chose in the meantime stands.
 */

beforeEach(function (): void {
    $this->table = HookTable::install();
    $this->previousDriver = getenv('POLLORA_SCHEDULE_DRIVER');
    putenv('POLLORA_SCHEDULE_DRIVER');

    Functions\when('did_action')->justReturn(0);
    Functions\when('_get_cron_array')->justReturn([4_000_000_000 => ['digest' => [md5(serialize([])) => ['schedule' => false, 'args' => [], CronIndex::MARKER => 'action-scheduler']]]]);

    // WP-Cron is wired and its guard now waits for 'init'
    Schedule::engine();
});

afterEach(function (): void {
    (new ReflectionClass(Schedule::class))->setStaticPropertyValue('drivers', []);
    putenv($this->previousDriver === false ? 'POLLORA_SCHEDULE_DRIVER' : 'POLLORA_SCHEDULE_DRIVER='.$this->previousDriver);
});

it('keeps the routing of a driver chosen before init', function (): void {
    Schedule::driver('action-scheduler');
    $routed = $this->table->shape();

    $this->table->fire('init');

    expect($this->table->shape())->toBe($routed)
        ->toHaveKey('pre_schedule_event')
        ->toHaveKey('pre_get_ready_cron_jobs');
});

it('keeps the routing of a driver added with extend() and chosen before init', function (): void {
    Schedule::extend('reports-queue', new ActionSchedulerDriver('reports'));
    Schedule::driver('reports-queue');
    $routed = $this->table->shape();

    $this->table->fire('init');

    expect($this->table->shape())->toBe($routed)
        ->toHaveKey('pre_schedule_event');
});

it('keeps the routing when init fires again after restoreHooks()', function (): void {
    Schedule::driver('action-scheduler');
    $this->table->fire('init');
    $routed = $this->table->shape();

    $this->table->wipe();
    Schedule::restoreHooks();
    $this->table->fire('init');

    expect($this->table->shape())->toBe($routed)
        ->toHaveKey('pre_schedule_event');
});

it('hooks nothing when init fires during fake(), and reset() brings the routing back', function (): void {
    Schedule::driver('action-scheduler');
    $routed = $this->table->shape();

    Schedule::fake();
    $faked = $this->table->shape();
    $this->table->fire('init');

    expect($this->table->shape())->toBe($faked)
        ->not->toHaveKey('pre_get_ready_cron_jobs');

    Schedule::reset();

    expect($this->table->shape())->toBe($routed)
        ->toHaveKey('pre_schedule_event');
});

it('still guards when WP-Cron was chosen again before init', function (): void {
    Schedule::driver('action-scheduler');
    Schedule::driver('wp-cron');

    $this->table->fire('init');

    expect($this->table->shape())->toHaveKey('pre_get_ready_cron_jobs')
        ->not->toHaveKey('pre_schedule_event');
});

it('guards after reset() when init fired while WP-Cron was faked', function (): void {
    Schedule::fake();
    $this->table->fire('init');

    expect($this->table->shape())->not->toHaveKey('pre_get_ready_cron_jobs');

    Schedule::reset();

    expect($this->table->shape())->toHaveKey('pre_get_ready_cron_jobs')
        ->not->toHaveKey('pre_schedule_event')
        ->toHaveKey('action_scheduler_stored_action');
});
