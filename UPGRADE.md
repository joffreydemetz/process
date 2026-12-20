# Upgrade Guide

## From 2.x to 3.0.0

3.0.0 requires **PHP 8.5**. Until you move, stay on `^2.1`: 2.1.0 runs on PHP 8.2 to 8.6 without a deprecation and keeps receiving fixes on the `2.1` branch.

### Requirements

- PHP 8.5 or later.

### Strict types

Every file declares `strict_types=1`.

### Removed

- `Process::singleton()`: use `Process::create()` (the same shared instance).

### Changed

- Formatted times lose their trailing space and the zero gets one: `'3 s 4 ms'` (was `'3 s 4 ms '`), `'0 ms'` (was `'0ms'`). Compare or parse them with that shape.
- The fluent methods return `static`.

## From 1.x to 2.0.0

The 1.0.0 entry point was `Process::singleton()`. Since 2.0.0 it is `Process::create()`; `singleton()` is deprecated but still there (it delegates to `create()`).
