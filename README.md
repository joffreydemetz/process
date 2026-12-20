# Process

A stopwatch for PHP runs: times named sections and nested subsections and lists them as indented lines. It runs nothing itself (no shell, no `proc_open`).

## Requirements

- PHP 8.2 or higher (tested on 8.2 to 8.6)

## Installation

```bash
composer require jdz/process
```

## Quick Start

The complete example is in [examples/example.php](examples/example.php).

```php
use JDZ\Utils\Process;

$process = new Process();

$process->startSection('Main Process');

$process->startSubsection('Loading Data');
sleep(1);
$process->endSubsection();

$process->startSubsection('Processing Data');
sleep(2);
$process->endSubsection();

$process->endSection();

echo $process->getTime(); // "3 s 4 ms " (timings vary)

print_r($process->toArray());
```

`toArray()` returns one string per line (shown here without the trailing spaces):

```text
Total exec time : 3 s 4 ms
----
Main Process : 3 s 4 ms
|- Loading Data : 1 s 1 ms
|- Processing Data : 2 s 2 ms
```

## Process

| Method | Does |
|---|---|
| `new Process()` | a timer; the total starts now |
| `Process::create()` | the shared instance of the PHP process, created on the first call; it cannot be reset. `singleton()` is a deprecated alias (removed in 3.0.0) |
| `startSection(string $name)` | ends the open section, starts a new one |
| `startSubsection(string $name, bool $endPrevious = true)` | `true`: ends the current subsection first (the new one is its sibling); `false`: nests the new one inside it. Throws a `\LogicException` when no section is open |
| `endSubsection()` | ends the current subsection, back to its parent |
| `endSection()` | ends the current section and its open subsections |
| `close()` | ends the open section and stops the total |
| `getTime(): string` | the total, formatted |
| `toArray(): string[]` | the report lines |

**Reading closes.** `getTime()` and `toArray()` call `close()`: the total stops at the first read and never moves again. Sections started afterwards are timed and listed, but they are not in the total. Use one `Process` per run (a `new Process()`, not the shared instance, when a PHP process runs several).

Durations are measured on the monotonic clock (`hrtime()`), so a system clock change (NTP) during a long run does not change them.

## ProcessItem

The node of the tree, one per section or subsection. Its properties are public:

- `name`, `parent` (`?ProcessItem`), `children` (`ProcessItem[]`);
- `start`, `end`: wall-clock timestamps (`microtime(true)`), `end` null until closed;
- `time`: the duration in seconds, null until closed.

| Method | Does |
|---|---|
| `new ProcessItem(string $name = 'ROOT', ?ProcessItem $parent = null)` | starts the item; a given parent is not told (use `addChild()`) |
| `addChild(ProcessItem $child)` | adds a child and makes this item its parent |
| `close()` | closes the children, then the item (once) |
| `export(array $list = [], int $level = 0): string[]` | appends `name : time` and the children, indented |
| `findByName(string $name): bool` | whether the item has this name |
| `ProcessItem::formatSeconds(?float $seconds): string` | the formatter (below) |

## Time Format

- Minutes only when there are some; seconds when there are some or minutes are shown; milliseconds when non-zero or a larger unit is shown.
- Rounded to the millisecond first: 0.9996 s is `1 s 0 ms `.
- The string ends with a space: `3 min 3 s 234 ms `, `2 s 150 ms `. A zero, an unclosed item (`null`), a negative, NAN or INF time is `0ms` (no space). 3.0.0 writes `3 s 4 ms` / `0 ms`: see [UPGRADE.md](UPGRADE.md).

## Testing

```bash
composer test
composer test-coverage
```

## Changelog

See [CHANGELOG.md](CHANGELOG.md).

## License

This library is licensed under the MIT License. See the [LICENSE](LICENSE) file for details.
