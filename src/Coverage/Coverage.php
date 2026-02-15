<?php
/*
 * Reflex – PHP Testing Framework
 * Copyright © Valvoid
 *
 * This program is free software: you can redistribute it and/or modify
 * it under the terms of the GNU General Public License as published by
 * the Free Software Foundation, either version 3 of the License, or
 * (at your option) any later version.
 *
 * This program is distributed in the hope that it will be useful,
 * but WITHOUT ANY WARRANTY; without even the implied warranty of
 * MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE. See the
 * GNU General Public License for more details.
 *
 * You should have received a copy of the GNU General Public License
 * along with this program. If not, see <https://www.gnu.org/licenses/>.
 *
 * SPDX-License-Identifier: GPL-3.0-or-later
 */

namespace Valvoid\Reflex\Coverage;

use Exception;
use ReflectionClass;
use Valvoid\Box\Box;
use Valvoid\Reflex\Bus\Bus;
use Valvoid\Reflex\Coverage\Events\Cover;
use Valvoid\Reflex\Coverage\Events\Ignore;
use Valvoid\Reflex\Coverage\Events\Trigger;
use Valvoid\Reflex\Wrappers\Debug;
use Valvoid\Reflex\Wrappers\Program;

/**
 * Code coverage.
 */
class Coverage
{
    /** @var array Total executable code lines. */
    private array $lines = [];

    /** @var array General files. */
    private array $general = [];

    /** @var array Explicit files. */
    private array $explicit = [];

    /** @var array Explicit files filter. */
    private array $cover = [];

    /** @var array Explicit files filter. */
    private array $ignore = [];

    /**
     * Constructs the coverage.
     *
     * @param Box $box
     * @param Debug $debug
     * @param array $code Dirs and files.
     * @param array $ignore
     * @param Program $program
     * @param Bus $bus Event bus.
     * @throws Exception
     */
    public function __construct(
        private readonly Box $box,
        private readonly Debug $debug,
        private readonly array $code,
        array $ignore,
        Program $program,
        Bus $bus)
    {
        // get all lines in diff process
        // ignore script itself
        $command = "php -dauto_prepend_file=" . __DIR__ .
            "/filter.php " . __DIR__ . "/lines.php" .
            " --code=" . implode(',', $code);

        if ($ignore)
            $command .= " --ignore=" . implode(',', $ignore);

        $coverage = $program->shellExec($command);

        if ($coverage === false)
            throw new Exception(
                "Cant execute lines script."
            );

        if ($coverage === null)
            throw new Exception(
                "Cant get total coverage lines."
            );

        $coverage = json_decode($coverage, true);

        if ($coverage === null)
            throw new Exception(
                "Cant decode lines JSON."
            );

        $this->lines = $coverage;

        // do not use xdebug filter
        // it should be prepended file and
        // we are inside process

        $bus->addReceiver(self::class,
            $this->setExplicitCover(...),
            Cover::class);

        $bus->addReceiver(self::class,
            $this->setExplicitIgnore(...),
            Ignore::class);

        $bus->addReceiver(self::class,
            function (Trigger $trigger) {
                $trigger === Trigger::START ?
                    $this->start() :
                    $this->stop();

            }, Trigger::class);
    }

    /**
     * @param Cover $event
     * @throws Exception
     */
    private function setExplicitCover(Cover $event): void
    {
        foreach ($event->getClasses() as $class) {
            $reflection = $this->box->get(ReflectionClass::class,
                objectOrClass: $class);
            $file = $reflection->getFileName();

            $this->cover[] = $file;
        }
    }

    /**
     * @param Ignore $event
     * @throws Exception
     */
    private function setExplicitIgnore(Ignore $event): void
    {
        foreach ($event->getClasses() as $class) {
            $reflection = $this->box->get(ReflectionClass::class,
                objectOrClass: $class);
            $file = $reflection->getFileName();

            $this->ignore[] = $file;
        }
    }

    /**
     * Returns total code coverage in percent.
     *
     * @return float Coverage in percent.
     */
    public function getTotal(): float
    {
        $total =
        $covered = 0;

        foreach ($this->lines as $file => $lines) {
            if (array_key_exists($file, $this->explicit))
                $covered += count($this->explicit[$file]);

            elseif (array_key_exists($file, $this->general))
                $covered += count($this->general[$file]);

            $total += count($lines);
        }

        return ($total > 0) ?
            round(($covered * 100 / $total), 2) :
            0.0;
    }

    /**
     * Starts code coverage.
     */
    private function start(): void
    {
        if ($this->debug->codeCoverageStarted())
            $this->debug->stopCodeCoverage();

        // do not use unused and dead options
        // unpredictable results due to call before (xdebug docs) ...
        // and we are inside method for better usability
        $this->debug->startCodeCoverage();
    }

    /**
     * Stops code coverage.
     */
    private function stop(): void
    {
        // nothing to do
        if (!$this->debug->codeCoverageStarted())
            return;

        $coverage = $this->debug->getCodeCoverage();

        $this->debug->stopCodeCoverage();

        // explicit custom files filter
        if ($this->cover) {
            foreach ($this->cover as $file)
                if (isset($coverage[$file])) {

                    // indicator is actually always 1 since
                    // only usage collected
                    foreach ($coverage[$file] as $line => $_)
                        if (array_key_exists($line, $this->lines[$file]))
                            $this->explicit[$file][$line] = $_;

                    // explicit replaces general
                    if (isset($this->general[$file]))
                        unset($this->general[$file]);
                }

        } else foreach ($coverage as $file => $lines)
            if (str_ends_with($file, ".php") &&
                array_key_exists($file, $this->lines))
                foreach ($this->code as $dir)

                    // not explicit since it drops general and
                    // in config dirs
                    if (!array_key_exists($file, $this->explicit) &&
                        str_starts_with($file, $dir)) {

                        // explicit ignore
                        foreach ($this->ignore as $value)
                            if (str_starts_with($file, $value))
                                continue 2;

                        // indicator is actually always 1 since
                        // only usage collected
                        foreach ($lines as $line => $_)
                            if (array_key_exists($line, $this->lines[$file]))
                                $this->general[$file][$line] = $_;

                        continue 2;
                    }

        // reset per call
        $this->cover =
        $this->ignore = [];
    }
}