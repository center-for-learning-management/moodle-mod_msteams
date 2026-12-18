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
 * Backup steps for mod_msteams.
 *
 * @package    mod_msteams
 * @copyright  2010 onwards Andrew Davis (mod_url)
 *              2020 Robert Schrenk (mod_msteams)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die;

/**
 * Defines the backup structure of the activity.
 */
class backup_msteams_activity_structure_step extends backup_activity_structure_step {

    /**
     * Defines the backup structure.
     *
     * @return backup_nested_element
     */
    protected function define_structure() {

        // The module stores no user data.
        $msteams = new backup_nested_element('msteams', array('id'), array(
            'name', 'intro', 'introformat', 'externalurl',
            'timemodified'));

        // Define sources.
        $msteams->set_source_table('msteams', array('id' => backup::VAR_ACTIVITYID));

        // Define file annotations. The intro file area has no itemid.
        $msteams->annotate_files('mod_msteams', 'intro', null);

        // Return the root element, wrapped in the standard activity structure.
        return $this->prepare_activity_structure($msteams);

    }
}
