<?php

declare(strict_types=1);

use Brain\Monkey\Functions;
use Pollora\Schedule\Drivers\ActionSchedulerDriver;
use Pollora\Schedule\Event;
use Pollora\Schedule\Exceptions\ScheduleException;
use Pollora\Schedule\ScheduleEngine;

require_once __DIR__.'/../Support/ActionSchedulerFake.php';

beforeEach(function (): void {
    Functions\when('add_action')->justReturn(true);
    Functions\when('_get_cron_array')->justReturn([]);
    Functions\when('wp_get_schedules')->justReturn(['daily' => ['interval' => 86400, 'display' => 'Once Daily']]);

    $this->engine = new ScheduleEngine(new ActionSchedulerDriver);
    $this->time = time() + 3600;

    // Scheduled before 'action_scheduler_init': the engine keeps them
    ActionScheduler::$initialized = false;
});

function storedHooks(): array
{
    return array_values(array_map(static fn (FakeAction $action): string => $action->hook, ActionScheduler_FakeStore::$actions));
}

it('schedules the buffered events that follow one the driver refuses, then says which failed', function (): void {
    $this->engine->schedule(new Event('first', $this->time));
    $this->engine->schedule(new Event('broken', $this->time, 'fortnightly'));
    $this->engine->schedule(new Event('last', $this->time));

    ActionScheduler::$initialized = true;
    $thrown = null;

    try {
        $this->engine->flush();
    } catch (ScheduleException $exception) {
        $thrown = $exception;
    }

    expect(storedHooks())->toBe(['first', 'last'])
        ->and($thrown?->getMessage())->toBe("Buffered events could not be scheduled: 'broken' (Action Scheduler: the event 'broken' has no known recurrence 'fortnightly'.)")
        ->and($thrown?->getPrevious()?->getMessage())->toBe("Action Scheduler: the event 'broken' has no known recurrence 'fortnightly'.");
});

it('names every failed event, with the first failure as the previous exception', function (): void {
    $this->engine->schedule(new Event('broken', $this->time, 'fortnightly'));
    $this->engine->schedule(new Event('fine', $this->time));
    $this->engine->schedule(new Event('worse', $this->time, 'never'));

    ActionScheduler::$initialized = true;
    $thrown = null;

    try {
        $this->engine->flush();
    } catch (ScheduleException $exception) {
        $thrown = $exception;
    }

    expect(storedHooks())->toBe(['fine'])
        ->and($thrown?->getMessage())->toBe("Buffered events could not be scheduled: 'broken' (Action Scheduler: the event 'broken' has no known recurrence 'fortnightly'.); 'worse' (Action Scheduler: the event 'worse' has no known recurrence 'never'.)")
        ->and($thrown?->getPrevious()?->getMessage())->toContain("'broken'");
});

it('does not keep a failed event as pending, nor try it again', function (): void {
    $this->engine->schedule(new Event('broken', $this->time, 'fortnightly'));

    ActionScheduler::$initialized = true;

    expect(fn () => $this->engine->flush())->toThrow(ScheduleException::class)
        ->and($this->engine->next('broken'))->toBeNull();

    // Throws again if the event was kept
    $this->engine->flush();
});
