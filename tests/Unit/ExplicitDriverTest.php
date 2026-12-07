<?php

declare(strict_types=1);

use Brain\Monkey\Functions;
use Pollora\Schedule\Drivers\ActionSchedulerDriver;
use Pollora\Schedule\Schedule;
use Pollora\Schedule\ScheduleEngine;
use Pollora\Schedule\Tests\Support\HookTable;

require_once __DIR__.'/../Support/ActionSchedulerFake.php';
require_once __DIR__.'/../Support/HookTable.php';

/*
 * A driver chosen in code wins over the configured one, which waits for WordPress when the application starts before it.
 */

beforeEach(function (): void {
    $this->table = HookTable::install();
    $this->previousDriver = getenv('POLLORA_SCHEDULE_DRIVER');
    putenv('POLLORA_SCHEDULE_DRIVER');

    Functions\when('did_action')->justReturn(0);
    Functions\when('_get_cron_array')->justReturn([]);

    // As an application leaves it before WordPress: an engine that has wired nothing yet
    (new ReflectionClass(Schedule::class))->setStaticPropertyValue('engine', new ScheduleEngine);
});

afterEach(function (): void {
    (new ReflectionClass(Schedule::class))->setStaticPropertyValue('drivers', []);
    putenv($this->previousDriver === false ? 'POLLORA_SCHEDULE_DRIVER' : 'POLLORA_SCHEDULE_DRIVER='.$this->previousDriver);
});

it('keeps the driver chosen in code when the application boots', function (): void {
    (new ReflectionClass(Schedule::class))->setStaticPropertyValue('wanted', 'wp-cron');

    Schedule::driver('action-scheduler');
    $routed = $this->table->shape();
    Schedule::boot();

    expect(Schedule::engine()->driverName())->toBe('action-scheduler')
        ->and($this->table->shape())->toBe($routed)
        ->toHaveKey('pre_schedule_event');
});

it('keeps it at the first use of the scheduler too', function (): void {
    (new ReflectionClass(Schedule::class))->setStaticPropertyValue('wanted', 'wp-cron');

    Schedule::driver('action-scheduler');

    expect(Schedule::engine()->driverName())->toBe('action-scheduler')
        ->and($this->table->shape())->toHaveKey('pre_schedule_event');
});

it('keeps WP-Cron chosen in code over a configured driver', function (): void {
    (new ReflectionClass(Schedule::class))->setStaticPropertyValue('wanted', 'action-scheduler');

    Schedule::driver('wp-cron');
    Schedule::boot();

    expect(Schedule::engine()->driverName())->toBe('wp-cron')
        ->and($this->table->shape())->not->toHaveKey('pre_schedule_event');
});

it('keeps the choice after restoreHooks()', function (): void {
    (new ReflectionClass(Schedule::class))->setStaticPropertyValue('wanted', 'wp-cron');
    Schedule::driver('action-scheduler');
    $routed = $this->table->shape();

    $this->table->wipe();
    Schedule::restoreHooks();
    Schedule::boot();

    expect(Schedule::engine()->driverName())->toBe('action-scheduler')
        ->and($this->table->shape())->toBe($routed);
});

it('keeps the choice through fake() and reset()', function (): void {
    (new ReflectionClass(Schedule::class))->setStaticPropertyValue('wanted', 'wp-cron');
    Schedule::driver('action-scheduler');

    Schedule::fake();
    Schedule::boot();
    Schedule::reset();

    expect(Schedule::engine()->driverName())->toBe('action-scheduler')
        ->and($this->table->shape())->toHaveKey('pre_schedule_event');
});

it('keeps the configured driver when the one asked for in code does not exist', function (): void {
    (new ReflectionClass(Schedule::class))->setStaticPropertyValue('wanted', 'action-scheduler');

    expect(fn () => Schedule::driver('nope'))->toThrow(InvalidArgumentException::class);
    Schedule::boot();

    expect(Schedule::engine()->driverName())->toBe('action-scheduler');
});

it('wires WordPress around a driver given as an instance, without replacing it', function (): void {
    $engine = Schedule::engine();
    $driver = new ActionSchedulerDriver('instance');
    $engine->useDriver($driver);

    // What useDriver() leaves behind before WordPress is there: the wiring waits, no name does
    (new ReflectionClass(Schedule::class))->setStaticPropertyValue('wanted', '');
    $this->table->wipe();
    Schedule::boot();

    expect($engine->driver())->toBe($driver)
        ->and($engine->driverNamed('action-scheduler'))->toBeInstanceOf(ActionSchedulerDriver::class)
        ->and($this->table->shape())->toHaveKey('init');
});

it('resolves the choices of a request in their order, WordPress loaded in the middle', function (string $scenario, string $expected): void {
    $process = proc_open([PHP_BINARY, __DIR__.'/../Support/before-wordpress.php', $scenario], [1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $pipes);
    $output = stream_get_contents($pipes[1]);
    $errors = stream_get_contents($pipes[2]);
    array_map(fclose(...), $pipes);

    expect(proc_close($process))->toBe(0, $errors)
        ->and($output)->toBe($expected);
})->with([
    'only the configuration' => ['configuration-only', 'configured'],
    'code before WordPress' => ['driver-before-wordpress', 'chosen'],
    'code while the plugins load' => ['driver-while-plugins-load', 'chosen'],
    'an instance before WordPress' => ['instance-before-wordpress', 'instance'],
    'an instance, then a name, before WordPress' => ['instance-then-name-before-wordpress', 'chosen'],
]);
