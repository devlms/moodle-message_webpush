<?php
// This file is part of Moodle - https://moodle.org/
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
// along with Moodle.  If not, see <https://www.gnu.org/licenses/>.

/**
 * English strings.
 *
 * @package    message_webpush
 * @copyright  2026 DevLMS
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$string['allbrowsers'] = 'All your browsers';
$string['backtopreferences'] = 'Back to notification preferences';
$string['browser'] = 'Browser';
$string['browsercount'] = 'Browsers with notifications on: {$a}';
$string['browserremoved'] = 'The browser was removed. It no longer gets your notifications.';
$string['browsers'] = 'Browser notifications';
$string['denied'] = 'Notifications are blocked for this site in this browser. Allow them in the browser\'s site settings (the icon next to the address), then reload this page.';
$string['extrahosts'] = 'Other push services';
$string['extrahosts_desc'] = 'The site only sends to the push services of the major browsers: {$a}. If a browser your users need uses another one, add its host name here, one per line. A leading *. allows its subdomains.';
$string['failed'] = 'Something went wrong in this browser. Reload the page and try again.';
$string['insecure'] = 'Browsers only allow notifications on sites served over HTTPS.';
$string['intro'] = 'Get your notifications as pop-ups from your browser, even when Moodle is not open. Not on iPhone or iPad yet.';
$string['keysready'] = 'The site\'s push keys are ready.';
$string['lastconfirmed'] = 'Last confirmed';
$string['managebrowsers'] = 'Manage browsers';
$string['nobrowsers'] = 'No browsers yet. Open this page in each browser where you want notifications and turn them on there.';
$string['nojs'] = 'This page needs JavaScript to turn notifications on in this browser.';
$string['nokeys'] = 'PHP on this server cannot create the P-256 keys browser notifications need (the OpenSSL extension without elliptic curves, or no OpenSSL configuration). Users cannot turn notifications on until it can.';
$string['nokeysuser'] = 'Browser notifications are not ready on this site yet. Your administrator has been shown why.';
$string['nothttps'] = 'This site is not on HTTPS, so browsers will not allow notifications.';
$string['notyet'] = 'Not yet';
$string['pluginname'] = 'Browser notifications';
$string['privacy:metadata:pushservice'] = 'Notifications are sent, encrypted, to the push service of the browser (Google for Chrome and Edge on Android, Mozilla for Firefox, Microsoft for Edge on Windows, Apple for Safari), which passes them on to the browser. The push service cannot read them.';
$string['privacy:metadata:pushservice:endpoint'] = 'The address the push service gave the browser.';
$string['privacy:metadata:pushservice:message'] = 'The notification, encrypted so that only the browser can read it.';
$string['privacy:metadata:subs'] = 'Browsers in which the user turned on notifications.';
$string['privacy:metadata:subs:endpoint'] = 'The push service address of the browser.';
$string['privacy:metadata:subs:keys'] = 'The keys the browser gave for encrypting notifications to it.';
$string['privacy:metadata:subs:label'] = 'The browser and system, such as Chrome on Windows.';
$string['privacy:metadata:subs:timeacked'] = 'When the browser last confirmed it showed a notification.';
$string['privacy:metadata:subs:timecreated'] = 'When the user turned notifications on in the browser.';
$string['privacy:metadata:subs:userid'] = 'The user.';
$string['quiet'] = 'Not confirmed for over {$a} days';
$string['quiethelp'] = 'A browser confirms each notification it shows. When a browser has not confirmed one for over {$a} days (it may be uninstalled or never opened), it stops counting, so the notification hub sends your notifications another way. It counts again as soon as it shows one.';
$string['remove'] = 'Remove';
$string['shareddevice'] = 'Only turn this on in your own browser. Anyone using this browser profile will see your notifications.';
$string['siteoff'] = 'Browser notifications are turned off on this site.';
$string['staledays'] = 'Stop counting a browser after';
$string['staledays_desc'] = 'Days a browser can go without confirming a notification before it stops counting as set up. The notification hub then uses the next channel. A push service accepts a notification even when the browser is closed, so this is how the site finds out a browser is no longer used.';
$string['status'] = 'Status';
$string['thisbrowser'] = 'This browser';
$string['thisoff'] = 'Notifications are off in this browser.';
$string['thison'] = 'Notifications are on in this browser.';
$string['trybrowsers'] = 'Turn it on in your own browser';
$string['turnedon'] = 'Turned on';
$string['turnoff'] = 'Turn off in this browser';
$string['turnon'] = 'Turn on in this browser';
$string['unknownbrowser'] = 'A browser';
$string['unsupported'] = 'This browser cannot show notifications from websites. Try a recent Chrome, Edge, Firefox or Safari.';
