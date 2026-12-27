# Changelog

## 3.0.0 — 2026-12-27

PHP >= 8.5, tested on 8.5 and 8.6. The 2.1 line stays open for fixes on PHP 8.2 to 8.4. How to move:
[UPGRADE.md](UPGRADE.md).

### Removed

- `Process::singleton()`: use `Process::create()`, the same shared instance.
- `ProcessItem::findByName()`, which searched nothing: compare `$item->name`.
- The `$parent` argument of `ProcessItem` (the parent was never told) and its default name `ROOT`.

### Changed

- A formatted time has no trailing space, and a zero gets one before its unit: `3 s 4 ms`, `0 ms`.
- The properties of `ProcessItem` are read only from outside.
- Fluent methods return `static`; `Process::close()` is fluent, like `ProcessItem::close()`.
- `declare(strict_types=1)` in every file.

### Tests

- PHPUnit 13.

## 2.1.0 — 2026-12-20

PHP 8.2 to 8.6 compatibility; still `php >=8.2`. Read [UPGRADE.md](UPGRADE.md) for what 3.0.0 changes.

- `ProcessItem::formatSeconds()`: a NAN or INF time is `0ms`. PHP 8.5 warned that the float was not representable as an int.
- Durations (`time`, the total) are measured with `hrtime()`, the monotonic clock: a system clock step (NTP) during a run gave a wrong or negative duration. `start` and `end` stay wall-clock timestamps, so `end - start` is no longer exactly `time`.
- `startSubsection()` without an open section throws a `\LogicException` (a subclass of `\Exception`: existing catches still work).
- `singleton()`: the deprecation says since 2.0.0, removed in 3.0.0.
- Docblocks on both classes and every method.
- README: requirements (8.2 to 8.6), `new Process()` next to the shared `create()`, reading closes the total, `$endPrevious`, `ProcessItem` and its properties, the trailing space of the formatted time; the coverage line uses `composer test-coverage`. The changelog moved to this file.
- Example: the output comment matches the run.
- composer.json description and keywords. PHPUnit fails on a deprecation.
- Tests: the sleeps wait on the monotonic clock. `usleep()` can wake early on Windows (often the first call of a process), which made the timing tests fail now and then on every PHP version.

## 2.0.2 — 2026-10-10

- Times are rounded to the millisecond before being split: 0.9996 s reads `1 s 0 ms`, not `1000 ms`.
- An item that is not closed yet formats as `0ms` without a PHP deprecation.
- `ProcessItem::formatSeconds()`: the one formatter, shared by `Process` and `ProcessItem`.

## 2.0.1 — 2026-06-03

- Requires PHP >= 8.2.
- PHPUnit 11.

## 2.0.0 — 2025-12-08

- Added `create()`; `singleton()` is deprecated in its favor (still available, delegates to `create()`).
- Unit tests.
- Zero durations formatted correctly.

## 1.0.0 — 2025-01-22

- Initial release: process, sections and subsections timing.
