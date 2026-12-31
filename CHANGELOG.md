# Changelog

All notable changes to `pollora/schedule` are documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.1.0/),
and this project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

## [Unreleased]

## [1.1.4] - 2026-12-31

### Changed

- `pollora/discovery` 0.4 is accepted next to the 0.1 to 0.3 lines and 1.x. Its only break is the cache manager, which this package does not use: nothing to do on a project.

## [1.1.3] - 2026-12-10

### Changed

- Development only, nothing to do on a project: a local PHPStan stub says that `do_action_ref_array()` takes string keys, which WordPress passes on as named arguments, as `php-stubs/wordpress-stubs` 7.2.0 now types them as a list. An integration test checks it on the real WordPress.

## [1.1.2] - 2026-12-07

### Fixed

- A driver chosen in code could be replaced by the configured one. In an application that starts before WordPress (Pollora does), the configured driver waits until WordPress can take hooks. `Schedule::driver()`, called once it could, for instance by a plugin while it loads, did not cancel that wait: the application's boot, or the next use of the scheduler, put the configured driver back. A call made in code now wins. `Schedule::useDriver()` called before WordPress was loaded was replaced the same way, and no longer is.

## [1.1.1] - 2026-12-07

### Fixed

- A driver chosen before `init`, once the scheduler had already been used on WP-Cron, lost the routing of `wp_schedule_event()` at `init` when the `cron` option held events another driver keeps: what a plugin or the core scheduled then went to WP-Cron instead of the chosen driver. The guard WP-Cron sets at `init` now does nothing once another driver routes. When `init` fires during `Schedule::fake()`, that guard now waits for `Schedule::reset()` instead of being hooked on the fake and removed with it.
- `Schedule::reset()` after `Schedule::fake()` brought back the driver but not what goes with it. With a driver other than WP-Cron, the rest of the process had no routing of `wp_schedule_event()` and its siblings, no WP-Cron fallback for protected hooks or for a driver that is not available, and WP-Cron could run the events the driver keeps; on WP-Cron, the guard over the events another driver still keeps was gone; a driver added with `extend()` lost its name.

## [1.1.0] - 2026-12-07

### Added

- `Schedule::restoreHooks()` brings the engine back in step with WordPress after something put WordPress's hooks back to an earlier state, such as a test suite between two tests. It hooks again what the engine hooks once per process (the guard of WordPress's cron functions, the Action Scheduler watchers, the wait for a driver to be ready), and forgets the handlers whose hook is gone so that declaring their event again attaches them. Nothing is hooked twice. Nothing changes unless you call it.

## [1.0.6] - 2026-12-06

### Fixed

- A `#[Schedule]` method whose event could not be placed in WordPress cron was logged without the reason. The log entry now carries the exception, under the `exception` key of its context, as the other discoveries do.

### Changed

- Development only, nothing to do on a project: require the released Patchwork 2.2.6 instead of the pinned commit.

## [1.0.5] - 2026-12-03

### Fixed

- `ScheduleEngine::flush()`, which hands over what was scheduled before the driver was ready (on `action_scheduler_init` with Action Scheduler), stopped at the first event that failed: the ones after it were dropped, and as events are declared again in the same order on every request, they were never scheduled while the failing one stayed. Every event is now tried; the failures are then thrown together as one `ScheduleException` that names the hooks and keeps the first failure as its previous exception. An exception of another class raised by a driver now comes out wrapped in it.

### Changed

- Development only, nothing to do on a project: require the Patchwork commit that fixes directory iteration (antecedent/patchwork#235) until it is released, so a mutation score is not computed from broken test runs.

## [1.0.4] - 2026-11-26

### Fixed

- `ScheduleDiscovery::discover()` found nothing, silently, when it was called without a reflection cache: the contract (`DiscoveryInterface`) makes the cache optional, but the method dereferenced it inside a `try` that swallows every error. It now reflects the class directly when no cache is given.

### Changed

- A handler that cannot be run (a class that does not exist or has no `__invoke()`, a method that is not callable) throws a `ScheduleException` that names it, instead of a PHP `Error`

## [1.0.3] - 2026-11-23

### Fixed

- With Action Scheduler as the driver, the handler of an event received the values of its named arguments only: `->with(['order' => 7])` reached it as `[7]`, while WP-Cron gave `['order' => 7]` (#35). Action Scheduler stores the arguments with their keys, and finds an action by them, but runs the hook with `array_values()`. The driver now tells the engine which action is running, and the handlers it attaches (`->call()`, `#[Schedule]`) take the keys back, so both drivers give the same arguments. Nothing stored changes: actions already scheduled are concerned too. A callback attached straight to the hook with `add_action()` still gets what Action Scheduler passes.

## [1.0.2] - 2026-11-23

### Added

- An integration suite (`tests/Integration`, `composer test:integration`) that runs against a real WordPress and, for the Action Scheduler driver, the real plugin: a recurring event in the `cron` option and its interval, the time of day on the site's clock, a due event run by `wp-cron.php` in another process, an event kept in Action Scheduler's store and indexed in the `cron` option, what a plugin schedules with the core functions, and the plugin's queue runner. It is not part of the default `pest` run; the harness's optional `WordPress integration` job starts it.

### Changed
- Accepts `pollora/discovery` ^0.3 (`^0.1 || ^0.2 || ^0.3 || ^1.0`)

### Fixed

- `Schedule::cancel()` and `Schedule::clear()` counted an event twice, with Action Scheduler as the driver: the entry the index keeps in the `cron` option was still there when WP-Cron cleared the same hook, and the core counted it as one more event. The entry is taken out of the index as soon as the driver has cancelled the event.

## [1.0.1] - 2026-11-19

### Changed
- Accept `pollora/discovery` 0.2 (`^0.1 || ^0.2 || ^1.0`)

## [1.0.0] - 2026-10-14

The public API is now stable: the fluent API, `#[Schedule]`, the drivers and their contracts (`ScheduleDriver`, `Identifies`, `Enqueues`, `FindsEvent`, `ReportsChanges`, `DefersUntilReady`), the `cron` option index and `Schedule::fake()`.

### Documentation
- The README describes `Identifies`, the contract of a driver with no store of its own, and the `laravel` driver the framework builds on it

## [0.1.4] - 2026-10-14

### Fixed
- A `#[Schedule]` method in the application's own classes (`app/`) is scheduled: its discovery is applied while Laravel boots, before WordPress has loaded its cron functions, so the event was never placed and the error was lost. The placement now waits for `init` when it comes that early.

## [0.1.3] - 2026-10-13

What a driver with no store of its own (a queue of deferred jobs) needs. `ScheduleDriver` is unchanged.

### Fixed

- `POLLORA_SCHEDULE_DRIVER` naming a driver the application adds afterwards with `Schedule::extend()` no longer throws when the engine is first used: it starts on WP-Cron, and the application chooses its driver

### Added

- `Contracts\Identifies`: a driver that can only be told what to run, not asked what it holds. The engine gives each placement an identifier (`Event::$id`), hands it over with `placeIdentified()` and writes it in the `cron` entry (`id` key); the driver's job runs only if the entry still exists and carries its identifier, so cancelling is removing the entry
- `CronIndex::idOf()`, and `id` on the events `CronIndex::events()` lists. Recording an event again without an identifier keeps the one the entry had
- `ScheduleEngine::hand()`: give an event to a driver the way the engine does. Migrations and the replay of a direct write to the `cron` option go through it, so a placement made there is identified too

## [0.1.2] - 2026-10-13

What pollora/hook 2.0 queues through: Action Scheduler groups of the caller's choice, and `enqueue()`. `ScheduleDriver` is unchanged.

### Added

- `ActionSchedulerDriver` takes the group of its actions (`new ActionSchedulerDriver('crm')`), `pollora/schedule` by default. Every query, cancellation and observation uses the instance's group, and the `cron` index follows the default group only: another package can queue work in a group of its own without it ever reaching the index
- `Contracts\Enqueues` and `ActionSchedulerDriver::enqueue()`: store an event as it is, with no duplicate check, for a caller that gives each event an identifier of its own. A time that is now or past queues an async action (`as_enqueue_async_action()`)

## [0.1.1] - 2026-10-13

The Action Scheduler driver and the `cron` option as an index of every driver. `ScheduleDriver` is unchanged, so the framework's `^0.1` still holds; 1.0.0 comes with the framework's release.

### Added

- `ActionSchedulerDriver`: events are Action Scheduler actions, in a group of their own (`pollora/schedule`), so cancelling a hook never reaches the actions another plugin keeps on it. The core's ten-minute window ignores a duplicate single event
- `Schedule::driver('action-scheduler')`, or `POLLORA_SCHEDULE_DRIVER`, chooses the driver of the site; `Schedule::extend()` adds one. WordPress's own scheduling functions follow it, for the core, plugins and themes, through the `pre_schedule_event`, `pre_reschedule_event`, `pre_unschedule_event`, `pre_clear_scheduled_hook`, `pre_unschedule_hook` and `pre_get_scheduled_event` filters
- What stays on WP-Cron: events already in the `cron` option (nothing moves until a migration says so, so a recurring event WP-Cron runs keeps rescheduling itself there), Action Scheduler's own queue runner (`action_scheduler_run_queue`) and the hooks given to `ScheduleEngine::protect()` or the `pollora/schedule/protected_hooks` filter, and every event when the driver is not there
- Events scheduled before Action Scheduler is ready are kept and given to it on `action_scheduler_init`, once each
- The `cron` option indexes every event, whoever keeps it: an event another driver keeps is written there with a `driver` key (an entry without it is WP-Cron's own), so `wp_next_scheduled()`, Site Health, WP Crontrol and Query Monitor see it without a query to the driver. The engine writes the entry when it schedules and cancels, and Action Scheduler's own reports (stored, completed, failed, cancelled) keep it current
- WP-Cron never runs an event another driver keeps (`pre_get_ready_cron_jobs`), and a direct write to the option that removes or moves such an entry reaches its driver (`pre_update_option_cron`). Running an event with `wp cron event run`, which reschedules and then unschedules the old time, leaves it scheduled
- `Migrator`, `ScheduleEngine::reindex()`: move pending events from one driver to another, in both directions and safe to run again (the event is created in the target before it leaves the source), keeping a recurring event's own interval; `--dry-run` shows what would move. Hooks the driver protects stay on WP-Cron
- WP-CLI: `wp cron event list` gains `type` (`once` or `recurring`) and `driver` and their filters, extending the command WP-CLI bundles without removing anything; `wp pollora schedule migrate [--from=] [--to=] [--dry-run]`
- `Schedule::boot()`: an application that starts before WordPress chooses the driver at once, and the engine hooks into WordPress as soon as `add_filter()` exists
- `Contracts\ReportsChanges`, for a driver that runs its own events and tells when one ran, failed or was cancelled; `Event::$driver`

### Changed

- `pre_get_scheduled_event` is no longer filtered: the index answers `wp_get_scheduled_event()` natively

## [0.1.0] - 2026-10-13

A first version for the framework's next release to build on; 1.0.0 comes with that release.

### Added

- `Schedule`, a fluent API over one engine: `Schedule::event()` for a recurring event, `Schedule::once()` for a single one, `cancel()`, `clear()`, `next()` and `events()`
- `ScheduleDriver`, the contract of a place where events are kept (WordPress's vocabulary: hook, timestamp, arguments, recurrence), and `WpCronDriver`, the default, a thin layer over WordPress's own functions that never writes the `cron` option
- `Schedule::fake()` and its assertions (`assertScheduled()`, `assertNotScheduled()`, `assertScheduledTimes()`, `assertNothingScheduled()`)
- `Recurrence` and `When`: one place for the schedule keys and the first run of an event, in the site's timezone

### Changed

- `ScheduleDiscovery` (`#[Schedule]`), moved from `pollora/framework` with its history and its FQCN, schedules through the engine: same hook names, same schedule keys
