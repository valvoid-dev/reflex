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

namespace Valvoid\Reflex;

use Exception;
use Valvoid\Box\Box;
use Valvoid\Reflex\Config\Config;
use Valvoid\Reflex\Runners\Runner;

/**
 * Wrapper to execute configured test runners.
 */
readonly class Reflex
{
    /**
     * Constructs the wrapper.
     *
     * @param Config $configuration Common config.
     * @param Box $box Dependency injection container.
     */
    public function __construct(
        private Config $configuration,
        private Box $box) {}

    /**
     * Executes a configured runner.
     *
     * @param string $id Runner ID to execute.
     * @return bool Indicator for success or failure.
     * @throws Exception Error.
     */
    public function execute(string $id): bool
    {
        $this->configuration->setUpRunner($id);

        return $this->box->get(Runner::class)
            ->execute();
    }
}