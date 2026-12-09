<?php

declare(strict_types=1);

/**
 * Signature of a WordPress function as pollora/schedule uses it, for static analysis only.
 *
 * `php-stubs/wordpress-stubs` 7.2 types the arguments of `do_action_ref_array()` as a list. WordPress itself
 * passes them to `call_user_func_array()`, which turns a string key into a named argument: wp-cron.php fires a
 * hook that way and the engine does the same, so a handler declared `(int $order)` receives `['order' => 7]`.
 */

/**
 * @param  non-empty-string  $hook_name  The name of the action to be executed.
 * @param  array<int|string, mixed>  $args  The arguments supplied to the functions hooked to `$hook_name`; a string key is a named argument.
 *
 * @phpstan-return void
 */
function do_action_ref_array($hook_name, $args) {}
