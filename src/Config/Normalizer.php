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

/**
 * Config normalizer.
 */
class Normalizer
{
    /**
     * Overlays common config.
     *
     * @param array $config Common config.
     * @param array $layer On top config.
     */
    public function overlay(array &$config, array $layer): void
    {
        foreach ($layer as $id => $runner)
            if ($runner === null) // drop runner ID
                unset($config[$id]);

            // overlay or drop runner argument
            else foreach ($runner as $param => $argument)
                if ($argument === null)
                    unset($config[$id][$param]);

                else $config[$id][$param] = $argument;
    }
}