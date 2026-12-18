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
 * Opens the meeting of an MS Teams activity.
 *
 * @package    mod_msteams
 * @copyright  2020 Robert Schrenk
 *             based on 2009 Petr Skoda  {@link http://skodak.org}
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require('../../config.php');
require_once("$CFG->dirroot/mod/msteams/lib.php");
require_once("$CFG->dirroot/mod/url/locallib.php");
require_once($CFG->libdir . '/completionlib.php');

$id       = optional_param('id', 0, PARAM_INT);        // Course module id.
$u        = optional_param('u', 0, PARAM_INT);         // Instance id.
$redirect = optional_param('redirect', 0, PARAM_BOOL);
$forceview = optional_param('forceview', 0, PARAM_BOOL);

if ($u) {
    $msteam = $DB->get_record('msteams', array('id'=>$u), '*', MUST_EXIST);
    $cm = get_coursemodule_from_instance('msteams', $msteam->id, $msteam->course, false, MUST_EXIST);

} else {
    $cm = get_coursemodule_from_id('msteams', $id, 0, false, MUST_EXIST);
    $msteam = $DB->get_record('msteams', array('id'=>$cm->instance), '*', MUST_EXIST);
}

$course = $DB->get_record('course', array('id'=>$cm->course), '*', MUST_EXIST);

require_course_login($course, true, $cm);
$context = context_module::instance($cm->id);
require_capability('mod/msteams:view', $context);

// Completion and trigger events.
msteams_view($msteam, $course, $cm, $context);

$PAGE->set_url('/mod/msteams/view.php', array('id' => $cm->id));

// The mod_url helpers only print the description with their 'printintro' option, which msteams lacks.
$PAGE->activityheader->set_description(
    html_is_blank($msteam->intro) ? '' : format_module_intro('msteams', $msteam, $cm->id));

// Only valid Teams links are opened; any other stored URL shows a notice.
$exturl = trim($msteam->externalurl);
if (!msteams_is_valid_url($exturl)) {
    url_print_header($msteam, $cm, $course);
    notice(get_string('invalidstoredurl', 'msteams'), new moodle_url('/course/view.php', array('id'=>$cm->course)));
    die;
}
unset($exturl);

$displaytype = RESOURCELIB_DISPLAY_EMBED;
if ($displaytype == RESOURCELIB_DISPLAY_OPEN) {
    $redirect = true;
}

if ($redirect && !$forceview) {
    // From the course or index page: redirect here so completion and logs are recorded.
    $fullurl = str_replace('&amp;', '&', url_get_full_url($msteam, $cm, $course));

    if (!course_get_format($course)->has_view_page()) {
        // If course format does not have a view page, add redirection delay with a link to the edit page.
        // Otherwise teacher is redirected to the external URL without any possibility to edit activity or course settings.
        $editurl = null;
        if (has_capability('moodle/course:manageactivities', $context)) {
            $editurl = new moodle_url('/course/modedit.php', array('update' => $cm->id));
            $edittext = get_string('editthisactivity');
        } else if (has_capability('moodle/course:update', $context->get_course_context())) {
            $editurl = new moodle_url('/course/edit.php', array('id' => $course->id));
            $edittext = get_string('editcoursesettings');
        }
        if ($editurl) {
            redirect($fullurl, html_writer::link($editurl, $edittext)."<br/>".
                    get_string('pageshouldredirect'), 10);
        }
    }
    redirect($fullurl);
}

// Same output as url_print_workaround(), which would reset the description set above.
url_print_header($msteam, $cm, $course);
echo html_writer::div(get_string('clicktoopen', 'url',
    html_writer::link(new moodle_url(url_get_full_url($msteam, $cm, $course)), format_string($cm->name))),
    'urlworkaround');
echo $OUTPUT->footer();
