<?php

/**
 * @author    Joffrey Demetz <joffrey.demetz@gmail.com>
 * @license   MIT License; <https://opensource.org/licenses/MIT>
 */

namespace JDZ\Utils;

use JDZ\Utils\ProcessItem;

/**
 * A stopwatch: times named sections and nested subsections of a run and lists them.
 *
 * The total runs from construction to the first getTime(), toArray() or close():
 * reading it closes the process for good (sections started afterwards are listed,
 * the total no longer moves). Durations come from the monotonic clock (hrtime), so
 * a system clock step does not change them.
 */
class Process
{
    private int $startNs;
    private ?float $end = null;
    private ?float $time = null;
    /** @var ProcessItem[] */
    private array $sections = [];
    private ?ProcessItem $currentSection = null;

    /**
     * The shared instance.
     *
     * @deprecated since 2.0.0, removed in 3.0.0: use create().
     */
    public static function singleton(): self
    {
        return self::create();
    }

    /**
     * The shared instance of the PHP process, created on the first call; it cannot
     * be reset. For a separate timer, use `new Process()`.
     */
    public static function create(): self
    {
        /** @var self|null $instance */
        static $instance;
        if (!isset($instance)) {
            $instance = new self();
        }
        return $instance;
    }

    /**
     * Starts the total.
     */
    public function __construct()
    {
        $this->startNs = \hrtime(true);
    }

    /**
     * The total, formatted ("3 s 4 ms "; see ProcessItem::formatSeconds()). Closes the process.
     */
    public function getTime(): string
    {
        $this->close();
        return $this->formatTime();
    }

    /**
     * Ends the open section (and its subsections), then starts a new one.
     *
     * @return $this
     */
    public function startSection(string $name)
    {
        if ($this->currentSection) {
            $this->endSection();
        }

        $section = new ProcessItem($name);

        $this->sections[] = $section;
        $this->currentSection = $section;

        return $this;
    }

    /**
     * Starts a subsection of the current one.
     *
     * @param bool  $endPrevious  true: end the current subsection first, so the new one is
     *                            its sibling; false: nest the new one inside it
     * @return $this
     *
     * @throws \LogicException  if no section is open (a \LogicException since 2.1.0; still an \Exception)
     */
    public function startSubsection(string $name, bool $endPrevious = true)
    {
        if (true === $endPrevious && $this->currentSection) {
            $this->endSubsection();
        }

        if (!$this->currentSection) {
            throw new \LogicException("No section has been started.");
        }

        $subsection = new ProcessItem($name);
        $this->currentSection->addChild($subsection);
        $this->currentSection = $subsection;

        return $this;
    }

    /**
     * Ends the current subsection and goes back to its parent; does nothing on a section.
     *
     * @return $this
     */
    public function endSubsection()
    {
        if ($this->currentSection && $this->currentSection->parent) {
            $this->currentSection->close();
            $this->currentSection = $this->currentSection->parent;
        }

        return $this;
    }

    /**
     * Ends the current section and every open subsection of it.
     *
     * @return $this
     */
    public function endSection()
    {
        $section = $this->currentSection;
        if (null !== $section) {
            while (null !== ($parent = $section->parent)) {
                $section->close();
                $section = $parent;
            }
            $section->close();
            $this->currentSection = null;
        }

        return $this;
    }

    /**
     * Ends the open section and stops the total (once: later calls keep the first end).
     *
     * @return void
     */
    public function close()
    {
        $this->endSection();

        if (null === $this->end) {
            $this->end = microtime(true);
            $this->time = (\hrtime(true) - $this->startNs) / 1e9;
        }
    }

    /**
     * The report, one line each: "Total exec time : …", then per section a "---- "
     * separator and the section with its subsections indented ("|-- name : time").
     * Closes the process.
     *
     * @return string[]
     */
    public function toArray(): array
    {
        $this->close();

        $list = [];
        $list[] = 'Total exec time : ' . $this->formatTime();
        foreach ($this->sections as $section) {
            $list[] = '---- ';
            $list = $section->export($list);
        }

        return $list;
    }

    private function formatTime(): string
    {
        return ProcessItem::formatSeconds($this->time);
    }
}
