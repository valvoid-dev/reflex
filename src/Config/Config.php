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

namespace Valvoid\Reflex\Config;

use Exception;
use Valvoid\Box\Box;
use Valvoid\Reflex\Bus\Bus;
use Valvoid\Reflex\Coverage\Coverage;
use Valvoid\Reflex\Doubles\Faker;
use Valvoid\Reflex\Runners\Runner;
use Valvoid\Reflex\Runners\Test\Runner as DefaultRunner;
use Valvoid\Reflex\Validations\Validation;
use Valvoid\Reflex\Wrappers\Dir;
use Valvoid\Reflex\Wrappers\File;

/**
 * Config.
 */
class Config
{
    /** @var array|array[] Merged config. */
    private array $content = [];

    /**
     * Constructs the config.
     *
     * @param Box $box Dependency injection container.
     * @param Dir $dir Wrapper for standard directory operations.
     * @param File $file Wrapper for standard file operations.
     * @param array $config Runtime config.
     * @throws Exception Error.
     */
    public function __construct(
        private readonly Box $box,
        private readonly Dir $dir,
        private readonly File $file,
        array $config = [])
    {
        $file = $this->dir->getDirname(__DIR__, 2) .
            "/state/extensions.php";

        // get config from extensions
        // fusions builtin logic
        if (!$this->file->is($file))
            throw new Exception(
                "Cant find extensions '$file."
            );

        $extensions = $this->file->require($file);

        if ($extensions === false)
            throw new Exception(
                "Cant read extensions '$file."
            );

        // end == root package in asc order
        // other dependencies may have production extension
        // forget to separate or whatever
        // jump over to root since it's the only package that
        // should have dev files
        $extension = end($extensions["/config"]);

        // actually replaceable by runtime config
        // but runtime should be used as temp change
        if ($extension === false)
            throw new Exception(
                "No config. Map at least one file."
            );

        // mapped config can be a dir with local and
        // dev configs for example
        // do not loop recursive nested dirs
        if ($this->dir->is($extension)) {
            $filenames = $this->dir->getFilenames($extension);

            if ($filenames === false)
                throw new Exception(
                    "Cant scan dir '$extension'."
                );

            // ascending order
            // dev.php, local.php, ...
            foreach ($filenames as $filename)
                if ($filename != "." &&
                    $filename != "..") {
                    $file = "$extension/$filename";

                    if ($this->file->is($file))
                        $this->loadPersistedConfig($file);
                }

        // or just single dev file
        } else $this->loadPersistedConfig($extension);

        // has runtime config
        if (!empty($config)) {
            $this->box->get(Interpreter::class)
                ->validateSchema("runtime", $config);

            $this->box->get(Normalizer::class)
                ->overlay($this->content,

                    // top runtime layer
                    // overlay all persisted
                    $config);
        }
    }

    /**
     * Loads config from a file.
     *
     * @param string $file Config file.
     * @throws Exception Error.
     */
    private function loadPersistedConfig(string $file): void
    {
        $config = $this->file->require($file);

        if ($config === false)
            throw new Exception(
                "Cant load config '$file'."
            );

        $this->box->get(Interpreter::class)
            ->validateSchema($file, $config);

        $this->box->get(Normalizer::class)
            ->overlay($this->content,

                // persisted layer
                // overlay previous
                $config);
    }

    /**
     * Prepares runner execution.
     *
     * @param string $id Runner ID to set up.
     * @throws Exception Error.
     */
    public function setUpRunner(string $id): void
    {
        if (!isset($this->content[$id]))
            throw new Exception(
                "Wrapper with ID '$id' not found."
            );

        $config = $this->content[$id];

        // custom runner
        if (isset($config["runner"])) {
            $class = $config["runner"];

            if (!is_subclass_of($class, Runner::class))
                throw new Exception(
                    "The 'runner' value in wrapper '$id' must " .
                    "implement the '" . Runner::class . "' interface."
                );

            unset($config["runner"]);

        } else $class = DefaultRunner::class;

        $this->box->map($class, Runner::class);
        $this->box->inject($class,
            config: $config);

        $this->box->recycle(Faker::class,
            Coverage::class,
            Validation::class,
            Bus::class);
    }
}