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

namespace Valvoid\Reflex\Wrappers;

/**
 * Xdebug abstraction.
 */
class Debug
{
    /**
     * @param int $group
     * @param int $listType
     * @param array $configuration
     * @return void
     */
    public function setFilter(int $group, int $listType, array $configuration): void
    {
        xdebug_set_filter(
            $group,
            $listType,
            $configuration
        );
    }

    /**
     * This function starts gathering the information for
     * code coverage. The information that is collected
     * consists of an two dimensional array with as primary
     * index the executed filename and as secondary key
     * the line number. The value in the elements represents
     * the total number of execution units on this line
     * have been executed. Options to this function are:
     * XDEBUG_CC_UNUSED Enables scanning of code to figure
     * out which line has executable code. XDEBUG_CC_DEAD_CODE
     * Enables branch analyzes to figure out whether code can
     * be executed.
     *
     * @param int $options
     */
    public function startCodeCoverage(int $options = 0): void
    {
        xdebug_start_code_coverage($options);
    }

    /**
     * Returns a structure which contains information about which lines
     * were executed in your script (including include files).
     *
     * @return array
     */
    public function getCodeCoverage(): array
    {
        return xdebug_get_code_coverage();
    }

    /**
     * This function stops collecting information, the information
     * in memory will be destroyed. If you pass 0 ("false") as argument,
     * then the code coverage information will not be destroyed so
     * that you can resume the gathering of information with the
     * xdebug_start_code_coverage() function again.
     *
     * @param bool $cleanUp Destroy collected information in memory
     */
    public function stopCodeCoverage(bool $cleanUp = true): void
    {
        xdebug_stop_code_coverage($cleanUp);
    }

    /**
     * Returns whether code coverage is active.
     *
     * @return bool
     */
    public function codeCoverageStarted(): bool
    {
        return xdebug_code_coverage_started();
    }
}