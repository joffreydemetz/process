<?php

/**
 * @author    Joffrey Demetz <joffrey.demetz@gmail.com>
 * @license   MIT License; <https://opensource.org/licenses/MIT>
 */

namespace JDZ\Utils;

/**
 * A timed section of a Process, and the node of its tree.
 *
 * `start` and `end` are wall-clock timestamps (microtime); `time` is the duration in
 * seconds, measured on the monotonic clock (hrtime, 2.1.0), null until close().
 */
class ProcessItem
{
    public string $name;
    public ?ProcessItem $parent;
    public float $start;
    public ?float $end = null;
    public ?float $time = null;
    /** @var ProcessItem[] */
    public array $children = [];
    private int $startNs;

    /**
     * Starts the item. A given parent is not told: use addChild() on it.
     */
    public function __construct(string $name = 'ROOT', ?ProcessItem $parent = null)
    {
        $this->name = $name;
        $this->parent = $parent;
        $this->start = microtime(true);
        $this->startNs = \hrtime(true);
    }

    /**
     * Whether the item has this name (it searches nothing).
     */
    public function findByName(string $name): bool
    {
        return $this->name === $name;
    }

    /**
     * Adds a child and makes this item its parent.
     *
     * @return $this
     */
    public function addChild(ProcessItem $child)
    {
        $child->parent = $this;
        $this->children[] = $child;
        return $this;
    }

    /**
     * Closes the children, then stops the item (once: later calls keep the first end).
     *
     * @return $this
     */
    public function close()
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
     * @param string[]  $list
     * @return string[]
     */
    public function export(array $list = [], int $level = 0): array
    {
        $prefix = '';
        if ($level > 0) {
            $prefix .= '|' . \str_repeat('-', $level) . ' ';
        }

        $list[] = $prefix . $this->name . ' : ' . $this->formatTime();

        foreach ($this->children as $child) {
            $list = $child->export($list, $level + 1);
        }

        return $list;
    }

    private function formatTime(): string
    {
        return self::formatSeconds($this->time);
    }

    /**
     * A duration as "M min S s MS ms " (the larger units only when non-zero), or
     * "0ms". Shared with Process. Rounded to the millisecond before splitting, so
     * 0.9996 s is "1 s 0 ms " (it printed "1000 ms "); no time yet is "0ms".
     *
     * The string ends with a space, "0ms" excepted: 3.0.0 writes "3 s 4 ms" / "0 ms".
     * A negative, NAN or INF time is "0ms" (NAN and INF warned on PHP 8.5).
     */
    public static function formatSeconds(?float $seconds): string
    {
        $seconds ??= 0.0;
        if (!\is_finite($seconds)) {
            $seconds = 0.0;
        }

        $totalMs = (int) round($seconds * 1000);
        $minutes = intdiv($totalMs, 60000);
        $remainingSeconds = intdiv($totalMs % 60000, 1000);
        $milliseconds = $totalMs % 1000;

        $timeString = '';

        if ($minutes > 0) {
            $timeString .= sprintf("%d min ", $minutes);
        }

        if ($remainingSeconds > 0 || $minutes > 0) {
            $timeString .= sprintf("%d s ", $remainingSeconds);
        }

        if ($milliseconds > 0 || ($minutes > 0 || $remainingSeconds > 0)) {
            $timeString .= sprintf("%d ms ", $milliseconds);
        }

        if ('' === $timeString) {
            $timeString = '0ms';
        }

        return $timeString;
    }
}
