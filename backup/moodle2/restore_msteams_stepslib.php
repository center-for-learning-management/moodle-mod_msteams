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
 * Restore steps for mod_msteams.
 *
 * @package    mod_msteams
 * @subpackage backup-moodle2
 * @copyright  2010 onwards Eloy Lafuente (stronk7) {@link http://stronk7.com} (mod_url)
 *             2020 Robert Schrenk (mod_msteams)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

/**
 * Structure step to restore one MS Teams activity.
 */
class restore_msteams_activity_structure_step extends restore_activity_structure_step {

    /**
     * Defines the restore paths.
     *
     * @return restore_path_element[]
     */
    protected function define_structure() {

        $paths = array();
        $paths[] = new restore_path_element('msteams', '/activity/msteams');

        // Return the paths wrapped in the standard activity structure.
        return $this->prepare_activity_structure($paths);
    }

    /**
     * Restores the instance record.
     *
     * @param array $data
     */
    protected function process_msteams($data) {
        global $CFG, $DB;
        require_once($CFG->dirroot . '/mod/msteams/lib.php');

        $data = (object)$data;
        $oldid = $data->id;
        $data->course = $this->get_courseid();

        // Keep an invalid URL, since allowed hosts may differ between sites, but log it: it is not used until fixed.
        if (!msteams_is_valid_url($data->externalurl ?? '')) {
            $this->log('mod_msteams: activity "' . clean_param($data->name ?? '', PARAM_TEXT) .
                '" has a meeting URL that is not a valid Teams link; it will not be opened until it is edited.',
                backup::LOG_WARNING);
        }

        $newitemid = $DB->insert_record('msteams', $data);
        // Must be called right after inserting the instance record.
        $this->apply_activity_instance($newitemid);
    }

    /**
     * Restores the intro files.
     */
    protected function after_execute() {
        // The intro file area has no itemid.
        $this->add_related_files('mod_msteams', 'intro', null);
    }
}
