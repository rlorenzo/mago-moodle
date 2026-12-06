<?php
// This file is part of Moodle - https://moodle.org/
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.
//
// Moodle is distributed in the hope that it will be useful,
// but WITHOUT ANY WARRANTY; without even the implied warranty of
// MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
// GNU General Public License for more details.
//
// You should have received a copy of the GNU General Public License
// along with Moodle.  If not, see <https://www.gnu.org/licenses/>.

// @mago-expect lint:moodle/valid-variable-name
$camelCase = 1;

// @mago-expect lint:moodle/valid-variable-name
$with_underscore = 2;

$lowercase = 3;

// A code silenced with phpcs:ignore stays silenced.
$also_underscore = 4; // phpcs:ignore moodle.NamingConventions.ValidVariableName.VariableNameUnderscore
