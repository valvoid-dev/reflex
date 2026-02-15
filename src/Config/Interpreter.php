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

/**
 * Config interpreter.
 */
class Interpreter
{
    /**
     * Validates config schema for trailing overlay.
     *
     * @param string $file Config file.
     * @param mixed $content Potential config.
     * @throws Exception Error.
     */
    public function validateSchema(string $file, mixed $content): void
    {
        if (!is_array($content))
            throw new Exception(
                "Config file '$file' must return array.'"
            );

        foreach ($content as $id => $runner)
            if (!is_string($id) || $id == '')
                throw new Exception(
                    "Config file '$file' must contain " .
                    "an assoc array with non-empty ID strings.'"
                );

            elseif (!is_array($runner) || empty($runner))
                throw new Exception(
                    "Runner wrapper '$id' in file '$file' " .
                    "must be an assoc array with non-empty " .
                    "parameter strings."
                );

            else foreach ($runner as $param => $argument)
                if (!is_string($param) || $param == '')
                    throw new Exception(
                        "Runner wrapper '$id' in file " .
                        "'$file' must contain non-empty parameter " .
                        "strings.'"
                    );
    }
}