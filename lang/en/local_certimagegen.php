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
 * English strings.
 *
 * @package     local_certimagegen
 * @copyright   2026 Rudraksh Batra <batra.rudraksh@gmail.com>
 * @license     http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$string['badgecount'] = 'Number of badges earned:';
$string['certificateShareURL'] = 'Certificate Share URL';
$string['certificate_img'] = 'Certificate image';
$string['certimage_not_found'] = 'Certificate not found.';
$string['copy'] = 'Copy';
$string['copylink'] = 'Copy Link';
$string['customtextcarddesc'] = 'Shown as a list on the shared certificate, one item per line. The first line is not shown because the course name takes its place. You can use {username}, {activityname} and {coursename}.';
$string['customtextcardlabel'] = 'Shared certificate: course card content';
$string['customtextdesc'] = 'Put each line on a new line. The first line is the heading. You can use {username}, {activityname} and {coursename}.';
$string['customtextlabel'] = 'Shared certificate: header content';
$string['default_cert_image'] = 'Default certificate image';
$string['default_cert_image_desc'] = 'Shown as a preview when a certificate design has no picture of its own.';
$string['default_sharecert_color'] = 'Shared certificate color';
$string['default_sharecert_color_desc'] = 'Color of the border around the shared certificate.';
$string['download'] = 'Download';
$string['generatingimage'] = 'Generating image…';
$string['generationfailed'] = 'The image of certificate issue {$a} could not be created.';
$string['header_instructions'] = 'To give learners a link to their certificates, add this line under Site administration → Appearance → Theme settings → Custom menu items:<br><pre>Certificates|{$a}</pre>';
$string['header_instructions_title'] = 'Header menu';
$string['imagenotready'] = 'The certificate image is being created. Please check again in a few minutes.';
$string['lockedcertificate'] = 'Locked certificate';
$string['messagedesc'] = 'Message sent together with a shared link. It is also the title of the link preview.';
$string['messagelabel'] = 'Message for shared URL';
$string['my_badges'] = 'My Badges';
$string['my_certificate'] = 'My Certificate';
$string['needtodownload_beforeshare'] = 'Certificate must be downloaded before it can be shared.';
$string['nocertificate_moment'] = 'You have no certificates at the moment.';
$string['notselected'] = 'Not selected';
$string['pageheading'] = 'Certificate images are created in the background by cron, usually within a minute or two.';
$string['pdftoppm_missing'] = 'The program pdftoppm (part of Poppler) was not found, so certificate images cannot be created. Install poppler-utils on the server, or set the path under Site administration → Server → System paths.';
$string['pdftoppm_required'] = 'Poppler (pdftoppm) is required';
$string['pluginname'] = 'Certificate Image Generator';
$string['privacy:metadata:core_files'] = 'The plugin stores an image of each issued certificate. It shows what is printed on the certificate, such as the learner\'s name. Anyone who has the share link of the certificate can see it.';
$string['sectionCertificates'] = 'Courses that show the section name';
$string['sectionCertificates_desc'] = 'These courses show the section name instead of the course name. Use Ctrl+click to select or deselect.';
$string['selectcourse'] = 'Add courses';
$string['selectcourseslink'] = 'Add new courses';
$string['share'] = 'Share';
$string['shared_certificate'] = 'Shared Certificate';
$string['sharedescription'] = 'Link preview description';
$string['sharedescription_default'] = '{$a->user} earned this certificate for completing {$a->course}.';
$string['sharedescription_desc'] = 'Description shown when a certificate link is shared on LinkedIn, WhatsApp or Facebook. Leave empty to use the learner and course name.';
$string['taskcleanup'] = 'Delete images of removed certificates';
