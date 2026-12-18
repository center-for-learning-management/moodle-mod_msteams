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
 * Restore task for mod_msteams.
 *
 * @package    mod_msteams
 * @subpackage backup-moodle2
 * @copyright  2010 onwards Eloy Lafuente (stronk7) {@link http://stronk7.com} (mod_url)
 *             2020 Robert Schrenk (mod_msteams)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

require_once($CFG->dirroot . '/mod/msteams/backup/moodle2/restore_msteams_stepslib.php');

/**
 * Defines the settings and steps to restore the activity.
 */
class restore_msteams_activity_task extends restore_activity_task {

    /**
     * No specific settings.
     */
    protected function define_my_settings() {
    }

    /**
     * Adds the structure step.
     */
    protected function define_my_steps() {
        $this->add_step(new restore_msteams_activity_structure_step('msteams_structure', 'msteams.xml'));
    }

    /**
     * Returns the contents processed by the link decoder.
     *
     * @return restore_decode_content[]
     */
    static public function define_decode_contents() {
        $contents = array();

        $contents[] = new restore_decode_content('msteams', array('intro', 'externalurl'), 'msteams');

        return $contents;
    }

    /**
     * Returns the link decoding rules of the activity.
     *
     * @return restore_decode_rule[]
     */
    static public function define_decode_rules() {
        $rules = array();

        $rules[] = new restore_decode_rule('URLINDEX', '/mod/msteams/index.php?id=$1', 'course');
        $rules[] = new restore_decode_rule('URLVIEWBYID', '/mod/msteams/view.php?id=$1', 'course_module');
        $rules[] = new restore_decode_rule('URLVIEWBYU', '/mod/msteams/view.php?u=$1', 'msteams');

        return $rules;

    }

    /**
     * Returns the rules to restore the activity logs.
     *
     * @return restore_log_rule[]
     */
    static public function define_restore_log_rules() {
        $rules = array();

        $rules[] = new restore_log_rule('msteams', 'add', 'view.php?id={course_module}', '{url}');
        $rules[] = new restore_log_rule('msteams', 'update', 'view.php?id={course_module}', '{url}');
        $rules[] = new restore_log_rule('msteams', 'view', 'view.php?id={course_module}', '{url}');

        return $rules;
    }

    /**
     * Returns the rules to restore the course logs not linked to an instance (cmid = 0).
     *
     * @return restore_log_rule[]
     */
    static public function define_restore_log_rules_for_course() {
        $rules = array();

        $rules[] = new restore_log_rule('msteams', 'view all', 'index.php?id={course}', null);

        return $rules;
    }
}
