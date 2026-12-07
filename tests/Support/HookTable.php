<?php

declare(strict_types=1);

namespace Pollora\Schedule\Tests\Support;

use Brain\Monkey\Functions;
use Closure;

/**
 * A stand-in for `$wp_filter` that keys callbacks as WordPress does, so hooking the same one twice adds nothing.
 * Emptying it is what a test suite does when it puts the hooks back as they were.
 */
final class HookTable
{
    /** @var array<string, array<string, array{callable, int, int}>> */
    public array $hooks = [];

    public static function install(): self
    {
        $table = new self;
        Functions\when('add_action')->alias($table->add(...));
        Functions\when('add_filter')->alias($table->add(...));
        Functions\when('has_action')->alias($table->has(...));
        Functions\when('remove_filter')->alias($table->remove(...));

        return $table;
    }

    public function add(string $hook, callable $callback, int $priority = 10, int $accepted = 1): bool
    {
        $this->hooks[$hook][self::id($callback)] = [$callback, $priority, $accepted];

        return true;
    }

    public function has(string $hook, callable $callback): int|false
    {
        return $this->hooks[$hook][self::id($callback)][1] ?? false;
    }

    public function remove(string $hook, callable $callback): bool
    {
        unset($this->hooks[$hook][self::id($callback)]);

        if (($this->hooks[$hook] ?? null) === []) {
            unset($this->hooks[$hook]);
        }

        return true;
    }

    public function wipe(): void
    {
        $this->hooks = [];
    }

    /**
     * Each hook with the priority and accepted arguments of its callbacks, sorted by name.
     *
     * @return array<string, list<array{int, int}>>
     */
    public function shape(): array
    {
        $shape = array_map(
            static fn (array $callbacks): array => array_values(array_map(static fn (array $entry): array => [$entry[1], $entry[2]], $callbacks)),
            $this->hooks,
        );
        ksort($shape);

        return $shape;
    }

    public function fire(string $hook, mixed ...$args): void
    {
        foreach ($this->hooks[$hook] ?? [] as [$callback, , $accepted]) {
            $callback(...array_slice($args, 0, $accepted));
        }
    }

    private static function id(callable $callback): string
    {
        if ($callback instanceof Closure) {
            return spl_object_hash($callback);
        }

        return is_array($callback) ? spl_object_hash($callback[0]).$callback[1] : $callback;
    }
}
