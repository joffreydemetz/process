<?php

declare(strict_types=1);

/**
 * @author    Joffrey Demetz <joffrey.demetz@gmail.com>
 * @license   MIT License; <https://opensource.org/licenses/MIT>
 */

namespace JDZ\Utils;

/**
 * A timed section of a Process, and the node of its tree. Its properties are read only
 * from outside.
 *
 * `start` and `end` are wall-clock timestamps (microtime); `time` is the duration in
 * seconds, measured on the monotonic clock (hrtime), null until close().
 */
class ProcessItem
{
    public private(set) ?ProcessItem $parent = null;
    public private(set) float $start;
    public private(set) ?float $end = null;
    public private(set) ?float $time = null;
    /** @var list<ProcessItem> */
    public private(set) array $children = [];
    private readonly int $startNs;

    /**
     * Starts the item.
     */
    public function __construct(public readonly string $name)
    {
        $this->start = microtime(true);
        $this->startNs = \hrtime(true);
    }

    /**
     * Adds a child and makes this item its parent.
     */
    public function addChild(ProcessItem $child): static
    {
        $child->parent = $this;
        $this->children[] = $child;
        return $this;
    }

    /**
     * Closes the children, then stops the item (once: later calls keep the first end).
     */
    public function close(): static
    {
        foreach ($this->children as $child) {
            $child->close();
        }

        if (null === $this->end) {
            $this->end = microtime(true);
            $this->time = (\hrtime(true) - $this->startNs) / 1e9;
        }

        return $this;
    }

    /**
     * Appends "name : time" to the list, then the children indented one level deeper
     * ("|- ", "|-- " …).
     *
     * @param list<string>  $list
     * @return list<string>
     */
    public function export(array $list = [], int $level = 0): array
    {
        $prefix = $level > 0 ? '|' . \str_repeat('-', $level) . ' ' : '';

        $list[] = $prefix . $this->name . ' : ' . self::formatSeconds($this->time);

        foreach ($this->children as $child) {
            $list = $child->export($list, $level + 1);
        }

        return $list;
    }

    /**
     * A duration as "M min S s MS ms" (the larger units only when non-zero). Shared with
     * Process. Rounded to the millisecond before splitting, so 0.9996 s is "1 s 0 ms".
     * No time yet, a negative, NAN or INF time is "0 ms".
     */
    public static function formatSeconds(?float $seconds): string
    {
        $seconds ??= 0.0;

        $total = \is_finite($seconds) ? \max(0, (int) round($seconds * 1000)) : 0;
        $minutes = intdiv($total, 60000);
        $remaining = intdiv($total % 60000, 1000);

        $time = ($total % 1000) . ' ms';

        if ($total >= 1000) {
            $time = $remaining . ' s ' . $time;
        }

        if ($minutes > 0) {
            $time = $minutes . ' min ' . $time;
        }

        return $time;
    }
}
