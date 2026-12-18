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
 * Admin settings for mod_msteams.
 *
 * @package    mod_msteams
 * @copyright  2020 Center for Learning Management (www.lernmanagement.at)
 * @author     Robert Schrenk
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die;

if ($ADMIN->fulltree) {
    require_once("$CFG->libdir/resourcelib.php");
    require_once("$CFG->dirroot/mod/msteams/lib.php");

    // Activity defaults.
    $settings->add(new admin_setting_heading('urlmodeditdefaults', get_string('modeditdefaults', 'admin'), get_string('condifmodeditdefaults', 'admin')));

    // Meeting application link.
    $name = new lang_string('meetingsapplink', 'msteams');
    $desc = new lang_string('meetingsapplink_desc', 'msteams');
    $default = 'https://enomsteams.z16.web.core.windows.net';

    $setting = new admin_setting_configtext('msteams/meetingapplink',
                                              $name,
                                              $desc,
                                              $default);
    $settings->add($setting);

    // Hosts allowed for the meeting link, one per line.
    $settings->add(new admin_setting_configtextarea('msteams/allowedhosts',
        new lang_string('allowedhosts', 'msteams'),
        new lang_string('allowedhosts_desc', 'msteams'),
        MSTEAMS_DEFAULT_ALLOWED_HOSTS, PARAM_TEXT, 40, 5));
}
