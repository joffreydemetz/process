# Upgrade Guide

## From 2.x to 3.0.0

3.0.0 requires **PHP 8.5** and runs on 8.6. On PHP 8.2 to 8.4, stay on the 2.1 line (`^2.1`): it still gets fixes.

### The formatted times

| 2.x | 3.0.0 |
|---|---|
| `'3 s 4 ms '` | `'3 s 4 ms'` |
| `'0ms'` | `'0 ms'` |

This is what `getTime()`, `toArray()`, `export()` and `formatSeconds()` give. If your code compares or parses them,
or glues text after the trailing space, adapt it.

### Removed

| 2.x | 3.0.0 |
|---|---|
| `Process::singleton()` | `Process::create()` |
| `$item->findByName('x')` | `'x' === $item->name` |
| `new ProcessItem('x', $parent)` | `$parent->addChild(new ProcessItem('x'))` |
| `new ProcessItem()` | `new ProcessItem('ROOT')` |

### `ProcessItem` is read only

`name`, `parent`, `children`, `start`, `end` and `time` are still public to read. Writing one from outside is an
`Error`: use `addChild()` and `close()`.

### Return types

`startSection()`, `startSubsection()`, `endSection()`, `endSubsection()`, `ProcessItem::addChild()` and both `close()`
declare `: static`. An override must declare it too.

### Also in 3.0.0

- `declare(strict_types=1)` in every file. How your code calls the package does not change.
- PHPUnit 13 for the package's own tests.

## From 1.x to 2.0.0

The 1.0.0 entry point was `Process::singleton()`. Since 2.0.0 it is `Process::create()`; `singleton()` is deprecated but still there (it delegates to `create()`).
