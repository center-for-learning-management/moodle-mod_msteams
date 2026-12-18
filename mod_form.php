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
 * Activity settings form for mod_msteams.
 *
 * @package    mod_msteams
 * @copyright  2020 Center for Learning Management (www.lernmanagement.at)
 * @author     Robert Schrenk
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die;

require_once($CFG->dirroot.'/course/moodleform_mod.php');
require_once($CFG->dirroot.'/mod/msteams/lib.php');

/**
 * Activity settings form.
 */
class mod_msteams_mod_form extends moodleform_mod {

    /**
     * Defines the form elements.
     */
    function definition() {
        global $CFG, $PAGE;

        $mform = $this->_form;

        // Meetings app. Once the meeting is created, the app loads tiny_teamsmeeting's result.php with a
        // signed token, and that page posts the link to this form (see amd/src/main.js).
        $appurl = trim((string)get_config('msteams', 'meetingapplink'));
        if ($appurl === '') {
            $appurl = trim((string)get_config('tiny_teamsmeeting', 'meetingapplink'));
        }
        if ($appurl !== '' && clean_param($appurl, PARAM_URL) === $appurl && str_starts_with($appurl, 'https://')) {
            $iframeurl = new moodle_url($appurl, [
                'url' => $CFG->wwwroot,
                'locale' => current_language(),
                'msession' => \tiny_teamsmeeting\token::generate(current_language()),
                'editor' => 'tiny',
                'courseid' => $this->get_course()->id,
                'previewmode' => 'options',
            ]);
            $html = html_writer::tag('iframe', '', [
                'id' => 'meetingapp',
                'class' => 'hidden',
                'src' => $iframeurl->out(false),
                'width' => '100%',
                'height' => '500',
                // The app gets the site URL as a parameter, so no referrer is sent.
                'referrerpolicy' => 'no-referrer',
                'title' => get_string('modulename', 'msteams'),
            ]);
            $html .= html_writer::tag('p', get_string('urlsuccessfullycreated', 'mod_msteams'),
                ['id' => 'meetingsuccess', 'class' => 'alert alert-success hidden']);
            $mform->addElement('html', $html);
            $PAGE->requires->js_call_amd('mod_msteams/main', 'meetingcheck', [msteams_allowed_hosts()]);
        }

        $mform->addElement('header', 'general', get_string('general', 'form'));
        $mform->addElement('text', 'name', get_string('name'), array('size'=>'48'));
        if (!empty($CFG->formatstringstriptags)) {
            $mform->setType('name', PARAM_TEXT);
        } else {
            $mform->setType('name', PARAM_CLEANHTML);
        }

        $mform->addRule('name', null, 'required', null, 'client');
        $mform->addRule('name', get_string('maximumchars', '', 255), 'maxlength', 255, 'client');

        $mform->addElement('text', 'externalurl', get_string('url', 'msteams'), array('readonly' => 'readonly', 'size'=>'48'));
        $mform->addHelpButton('externalurl', 'url', 'msteams');
        $mform->setType('externalurl', PARAM_RAW_TRIMMED);
        $mform->addRule('externalurl', null, 'required', null, 'client');
        $this->standard_intro_elements();
        $element = $mform->getElement('introeditor');
        $attributes = $element->getAttributes();
        $attributes['rows'] = 5;
        $element->setAttributes($attributes);

        $this->standard_coursemodule_elements();

        $this->add_action_buttons();
    }

    /**
     * Checks that the meeting URL is a valid Teams link.
     *
     * @param array $data
     * @param array $files
     * @return array Errors.
     */
    function validation($data, $files) {
        global $CFG;
        require_once($CFG->dirroot . '/mod/url/locallib.php');
        $errors = parent::validation($data, $files);
        // The field is read-only only in the browser.
        if (!msteams_is_valid_url(url_fix_submitted_url((string)($data['externalurl'] ?? '')))) {
            $errors['externalurl'] = get_string('invalidmeetingurl', 'msteams');
        }
        return $errors;
    }

}
