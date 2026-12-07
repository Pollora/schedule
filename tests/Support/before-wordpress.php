<?php

declare(strict_types=1);

use Pollora\Schedule\Drivers\ActionSchedulerDriver;
use Pollora\Schedule\Schedule;

/*
 * The order of a request where the application starts before WordPress, in a process of its own: Brain Monkey defines
 * add_filter() for the whole test process, so "not loaded yet" cannot be had in a test.
 *
 *     php tests/Support/before-wordpress.php <scenario>
 *
 * Prints the name of the driver in use once WordPress is there and the application has booted.
 */
require __DIR__.'/../../vendor/autoload.php';

function loadWordPress(): void
{
    function add_filter(): bool
    {
        return true;
    }

    function add_action(): bool
    {
        return true;
    }

    function remove_filter(): bool
    {
        return true;
    }

    function did_action(): int
    {
        return 0;
    }
}

if (function_exists('add_filter')) {
    exit('add_filter() exists before WordPress is loaded');
}

$scenario = $argv[1] ?? '';

// What Pollora's SchedulerServiceProvider::register() does with the configured driver
Schedule::extend('configured', new ActionSchedulerDriver('configured'));
Schedule::extend('chosen', new ActionSchedulerDriver('chosen'));
Schedule::useContainer(null);
Schedule::driver('configured');

if ($scenario === 'driver-before-wordpress') {
    Schedule::driver('chosen');
}

if ($scenario === 'instance-before-wordpress') {
    Schedule::useDriver(new ActionSchedulerDriver('instance'));
}

if ($scenario === 'instance-then-name-before-wordpress') {
    Schedule::useDriver(new ActionSchedulerDriver('instance'));
    Schedule::driver('chosen');
}

loadWordPress();

// A plugin, while WordPress loads the plugins
if ($scenario === 'driver-while-plugins-load') {
    Schedule::driver('chosen');
}

// The application has booted
Schedule::boot();

$driver = Schedule::engine()->driver();

echo $driver instanceof ActionSchedulerDriver ? (new ReflectionProperty($driver, 'group'))->getValue($driver) : $driver::class;
