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
 * Library of functions and constants for mod_msteams.
 *
 * @package    mod_msteams
 * @copyright  2020 Center for Learning Management (www.lernmanagement.at)
 * @author     Robert Schrenk
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die;

/** Default hosts allowed for the meeting link (setting msteams/allowedhosts). */
define('MSTEAMS_DEFAULT_ALLOWED_HOSTS', "teams.microsoft.com\nteams.live.com\nteams.microsoft.us\ngov.teams.microsoft.us\ndod.teams.microsoft.us");

/**
 * Returns the hosts allowed for the meeting link, in lowercase.
 *
 * @return string[]
 */
function msteams_allowed_hosts(): array {
    $config = get_config('msteams', 'allowedhosts');
    if ($config === false || trim((string)$config) === '') {
        $config = MSTEAMS_DEFAULT_ALLOWED_HOSTS;
    }
    $hosts = preg_split('/[\s,]+/', strtolower((string)$config), -1, PREG_SPLIT_NO_EMPTY);
    return array_values(array_unique($hosts));
}

/**
 * Checks that a URL is an https link to an allowed Microsoft Teams host.
 *
 * @param string|null $url URL to check.
 * @return bool
 */
function msteams_is_valid_url(?string $url): bool {
    $url = trim((string)$url);
    if ($url === '' || strlen($url) > 2048 || preg_match('/[\s"\'<>\\\\`]/', $url)) {
        return false;
    }
    $parts = parse_url($url);
    if ($parts === false || empty($parts['scheme']) || strtolower($parts['scheme']) !== 'https' || empty($parts['host'])
            || isset($parts['user']) || isset($parts['pass']) || isset($parts['port'])) {
        return false;
    }
    return in_array(strtolower($parts['host']), msteams_allowed_hosts(), true);
}

/**
 * Returns the features supported by the module.
 *
 * @param string $feature FEATURE_xx constant.
 * @return mixed True if supported, false if not, null if unknown.
 */
function msteams_supports($feature) {
    switch($feature) {
        case FEATURE_GROUPS:                  return false;
        case FEATURE_GROUPINGS:               return false;
        case FEATURE_MOD_INTRO:               return true;
        case FEATURE_COMPLETION_TRACKS_VIEWS: return true;
        case FEATURE_GRADE_HAS_GRADE:         return false;
        case FEATURE_GRADE_OUTCOMES:          return false;
        case FEATURE_BACKUP_MOODLE2:          return true;
        case FEATURE_SHOW_DESCRIPTION:        return true;
        case FEATURE_MOD_PURPOSE:             return MOD_PURPOSE_COMMUNICATION;

        default: return null;
    }
}

/**
 * Resets user data on course reset. The module has no user data.
 *
 * @param stdClass $data Data submitted from the reset course form.
 * @return array Status array.
 */
function msteams_reset_userdata($data) {

    // Any changes to the list of dates that needs to be rolled should be same during course restore and course reset.
    // See MDL-9367.

    return array();
}

/**
 * Adds an MS Teams instance.
 *
 * @param stdClass $data Form data.
 * @param moodleform_mod|null $mform
 * @return int New instance id.
 */
function msteams_add_instance($data, $mform=array()) {
    global $CFG, $DB;

    require_once($CFG->dirroot.'/mod/url/locallib.php');

    $data->externalurl = url_fix_submitted_url($data->externalurl);
    if (!msteams_is_valid_url($data->externalurl)) {
        throw new moodle_exception('invalidmeetingurl', 'msteams');
    }
    $data->timemodified = time();
    $data->id = $DB->insert_record('msteams', $data);

    $completiontimeexpected = !empty($data->completionexpected) ? $data->completionexpected : null;
    \core_completion\api::update_completion_date_event($data->coursemodule, 'msteams', $data->id, $completiontimeexpected);

    return $data->id;
}

/**
 * Updates an MS Teams instance.
 *
 * @param stdClass $data Form data.
 * @param moodleform_mod|null $mform
 * @return bool
 */
function msteams_update_instance($data, $mform) {
    global $CFG, $DB;

    require_once($CFG->dirroot.'/mod/url/locallib.php');
    $data->externalurl = url_fix_submitted_url($data->externalurl);
    if (!msteams_is_valid_url($data->externalurl)) {
        throw new moodle_exception('invalidmeetingurl', 'msteams');
    }
    $data->timemodified = time();
    $data->id           = $data->instance;

    $DB->update_record('msteams', $data);

    $completiontimeexpected = !empty($data->completionexpected) ? $data->completionexpected : null;
    \core_completion\api::update_completion_date_event($data->coursemodule, 'msteams', $data->id, $completiontimeexpected);

    return true;
}

/**
 * Deletes an MS Teams instance.
 *
 * @param int $id Instance id.
 * @return bool
 */
function msteams_delete_instance($id) {
    global $DB;

    if (!$msteams = $DB->get_record('msteams', array('id'=>$id))) {
        return false;
    }

    $cm = get_coursemodule_from_instance('msteams', $id);
    if ($cm) {
        \core_completion\api::update_completion_date_event($cm->id, 'msteams', $id, null);
    }

    // Context files are deleted automatically.

    $DB->delete_records('msteams', array('id'=>$msteams->id));

    return true;
}

/**
 * Returns the information needed to show the activity on the course page.
 *
 * @param stdClass $coursemodule
 * @return cached_cm_info|null
 */
function msteams_get_coursemodule_info($coursemodule) {
    global $CFG, $DB;
    require_once("$CFG->dirroot/mod/url/locallib.php");

    if (!$msteam = $DB->get_record('msteams', array('id'=>$coursemodule->instance),
            'id, name, externalurl, intro, introformat')) {
        return NULL;
    }

    $info = new cached_cm_info();
    $info->name = $msteam->name;

    $info->icon = url_guess_icon($msteam->externalurl);

    $fullurl = "$CFG->wwwroot/mod/msteams/view.php?id=$coursemodule->id&amp;redirect=1";
    // Open in a new tab without giving the Teams page access to window.opener.
    $info->onclick = "window.open('$fullurl', '_blank', 'noopener'); return false;";

    if ($coursemodule->showdescription) {
        // Convert intro to html. Do not filter cached version, filters run at display time.
        $info->content = format_module_intro('msteams', $msteam, $coursemodule->id, false);
    }

    return $info;
}

/**
 * Returns the page types of the module.
 *
 * @param string $pagetype Current page type.
 * @param stdClass|null $parentcontext Block's parent context.
 * @param stdClass $currentcontext Current context of block.
 * @return array
 */
function msteams_page_type_list($pagetype, $parentcontext, $currentcontext) {
    $module_pagetype = array('mod-msteams-*'=>get_string('page-mod-msteams-x', 'msteams'));
    return $module_pagetype;
}

/**
 * Exports the meeting link as course contents.
 *
 * @param cm_info|stdClass $cm
 * @param string $baseurl
 * @return array Empty if the stored URL is not a valid Teams link.
 */
function msteams_export_contents($cm, $baseurl) {
    global $CFG, $DB;
    require_once("$CFG->dirroot/mod/url/locallib.php");
    $contents = array();
    $context = context_module::instance($cm->id);

    $course = $DB->get_record('course', array('id'=>$cm->course), '*', MUST_EXIST);
    $msteamsrecord = $DB->get_record('msteams', array('id'=>$cm->instance), '*', MUST_EXIST);

    $fullurl = $msteamsrecord->externalurl;
    // Never export an invalid URL. Return an array: core_course_get_contents() counts the result.
    if (!msteams_is_valid_url($fullurl)) {
        return [];
    }

    $msteam = array();
    $msteam['type'] = 'url';
    $msteam['filename']     = clean_param(format_string($msteamsrecord->name), PARAM_FILE);
    $msteam['filepath']     = null;
    $msteam['filesize']     = 0;
    $msteam['fileurl']      = $fullurl;
    $msteam['timecreated']  = null;
    $msteam['timemodified'] = $msteamsrecord->timemodified;
    $msteam['sortorder']    = null;
    $msteam['userid']       = null;
    $msteam['author']       = null;
    $msteam['license']      = null;
    $contents[] = $msteam;

    return $contents;
}

/**
 * Mark the activity completed (if required) and trigger the course_module_viewed event.
 *
 * @param  stdClass $msteam     msteams record
 * @param  stdClass $course     course object
 * @param  stdClass $cm         course module object
 * @param  stdClass $context    context object
 * @since Moodle 3.0
 */
function msteams_view($msteam, $course, $cm, $context) {

    // Trigger course_module_viewed event.
    $params = array(
        'context' => $context,
        'objectid' => $msteam->id
    );

    $event = \mod_msteams\event\course_module_viewed::create($params);
    $event->add_record_snapshot('course_modules', $cm);
    $event->add_record_snapshot('course', $course);
    $event->add_record_snapshot('msteams', $msteam);
    $event->trigger();

    // Completion.
    $completion = new completion_info($course);
    $completion->set_module_viewed($cm);
}

/**
 * Check if the module has any update that affects the current user since a given time.
 *
 * @param  cm_info $cm course module data
 * @param  int $from the time to check updates from
 * @param  array $filter  if we need to check only specific updates
 * @return stdClass an object with the different type of areas indicating if they were updated or not
 * @since Moodle 3.2
 */
function msteams_check_updates_since(cm_info $cm, $from, $filter = array()) {
    $updates = course_check_module_updates_since($cm, $from, array('content'), $filter);
    return $updates;
}

/**
 * This function receives a calendar event and returns the action associated with it, or null if there is none.
 *
 * This is used by block_myoverview in order to display the event appropriately. If null is returned then the event
 * is not displayed on the block.
 *
 * @param calendar_event $event
 * @param \core_calendar\action_factory $factory
 * @param int $userid ID override for calendar events
 * @return \core_calendar\local\event\entities\action_interface|null
 */
function mod_msteams_core_calendar_provide_event_action(calendar_event $event,
                                                       \core_calendar\action_factory $factory, $userid = 0) {

    global $USER;
    if (empty($userid)) {
        $userid = $USER->id;
    }

    $cm = get_fast_modinfo($event->courseid, $userid)->instances['msteams'][$event->instance];

    $completion = new \completion_info($cm->get_course());

    $completiondata = $completion->get_data($cm, false, $userid);

    if ($completiondata->completionstate != COMPLETION_INCOMPLETE) {
        return null;
    }

    return $factory->create_instance(
        get_string('view'),
        new \moodle_url('/mod/msteams/view.php', ['id' => $cm->id]),
        1,
        true
    );
}
