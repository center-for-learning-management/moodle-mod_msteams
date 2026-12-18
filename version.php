<?php
// This file is part of Moodle - http://moodle.org/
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
// along with Moodle.  If not, see <http://www.gnu.org/licenses/>.

/**
 * Version information for mod_msteams.
 *
 * @package    mod_msteams
 * @copyright  2020 Center for Learning Management (www.lernmanagement.at)
 * @author     Robert Schrenk
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$plugin->version   = 2026121801;
// Moodle 5.2, required by tiny_teamsmeeting 5.2.3.
$plugin->requires  = 2026042000;
$plugin->supported = [502, 502];
$plugin->component = 'mod_msteams';
$plugin->maturity  = MATURITY_STABLE;
$plugin->release   = '1.7.1';
$plugin->dependencies = [
    // Provides the signed token and result.php used to receive the meeting link.
    'tiny_teamsmeeting' => 2026042003,
];
