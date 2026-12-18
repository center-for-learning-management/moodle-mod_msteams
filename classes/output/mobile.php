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
 * Mobile app output for mod_msteams.
 *
 * @package    mod_msteams
 * @copyright  2020 Robert Schrenk
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace mod_msteams\output;

defined('MOODLE_INTERNAL') || die();

use context_module;
use html_writer;
use moodle_url;

/**
 * Mobile app output.
 */
class mobile {

    /**
     * Returns the activity view for the mobile app.
     *
     * @param array $args Arguments from the app, including 'cmid'.
     * @return array Templates for the app.
     */
    public static function mobile_course_view($args) {
        global $DB, $CFG;
        require_once($CFG->dirroot . '/mod/msteams/lib.php');

        $cmid = $args['cmid'];

        // Verify course context.
        $cm = get_coursemodule_from_id('msteams', $cmid);
        if (!$cm) {
            throw new \moodle_exception('invalidcoursemodule');
        }
        $course = $DB->get_record('course', array('id' => $cm->course));
        if (!$course) {
            throw new \moodle_exception('coursemisconf');
        }
        require_course_login($course, false, $cm, true, true);
        $context = context_module::instance($cm->id);
        require_capability('mod/msteams:view', $context);
        $msteam = $DB->get_record('msteams', array('id'=>$cm->instance), '*', MUST_EXIST);
        msteams_view($msteam, $course, $cm, $context);
        $exturl = trim($msteam->externalurl);
        // Only valid Teams links are shown.
        if (!msteams_is_valid_url($exturl)) {
            $outstring = s(get_string('invalidstoredurl', 'msteams'));
        } else {
            $outstring = html_writer::link(new moodle_url($exturl), get_string('externalurl', 'msteams'));
        }

        return array(
            'templates'  => array(
                array(
                    'id'   => 'main',
                    'html' => '<h1 class="text-center">'.$outstring.'</h1>',
                ),
            ),
        );
    }
}