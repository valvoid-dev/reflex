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
 * Abstract standard program logic.
 */
class Program
{
    /**
     * Execute command via shell and return the complete output as a string
     * @link https://php.net/manual/en/function.shell-exec.php
     * @param string $command <p>
     * The command that will be executed.
     * </p>
     * @return string|false|null A string containing the output from the
     * executed command, false if the pipe cannot be established or null
     * if an error occurs or the command produces no output.
     */
    public function shellExec(string $command): string|false|null
    {
        return shell_exec($command);
    }
}