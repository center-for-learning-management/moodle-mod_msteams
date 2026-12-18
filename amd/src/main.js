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
 * Fills the meeting URL with the link created in the meetings app.
 *
 * Once the meeting is created, the app loads tiny_teamsmeeting's result.php in the iframe, which
 * posts {action: 'insertMeeting', url} to this page.
 *
 * @module     mod_msteams/main
 * @copyright  2020 Robert Schrenk
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
define([], function() {

    /**
     * Checks that a URL is an https link to an allowed Teams host. The server checks it again on save.
     *
     * @param {string} value
     * @param {string[]} hosts Allowed hosts, lowercase.
     * @returns {boolean}
     */
    var isMeetingUrl = function(value, hosts) {
        if (typeof value !== 'string' || value === '' || value.length > 2048) {
            return false;
        }
        try {
            var url = new URL(value);
            return url.protocol === 'https:' && url.port === '' && url.username === '' && url.password === '' &&
                hosts.indexOf(url.hostname.toLowerCase()) !== -1;
        } catch (e) {
            return false;
        }
    };

    return {
        isMeetingUrl: isMeetingUrl,

        /**
         * Shows the meetings app if the activity has no link yet, and waits for its message.
         *
         * @param {string[]} hosts Allowed hosts, lowercase.
         */
        meetingcheck: function(hosts) {
            var input = document.querySelector('form[action="modedit.php"] input[name="externalurl"]');
            var iframe = document.getElementById('meetingapp');
            if (!input || !iframe || input.value !== '') {
                return;
            }
            iframe.classList.remove('hidden');

            var onMessage = function(event) {
                if (event.origin !== window.location.origin || event.source !== iframe.contentWindow) {
                    return;
                }
                var data = event.data || {};
                if (data.action !== 'insertMeeting' || !isMeetingUrl(data.url, hosts || [])) {
                    return;
                }
                input.value = data.url;
                input.dispatchEvent(new Event('change', {bubbles: true}));
                iframe.classList.add('hidden');
                var success = document.getElementById('meetingsuccess');
                if (success) {
                    success.classList.remove('hidden');
                }
                window.removeEventListener('message', onMessage);
            };
            window.addEventListener('message', onMessage);
        },
    };
});
