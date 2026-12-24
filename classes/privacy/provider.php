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
 * Privacy provider: certificate images contain the learner's name and course.
 *
 * @package     local_certimagegen
 * @copyright   2026 Rudraksh Batra <batra.rudraksh@gmail.com>
 * @license     http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace local_certimagegen\privacy;

use core_privacy\local\metadata\collection;
use core_privacy\local\request\approved_contextlist;
use core_privacy\local\request\approved_userlist;
use core_privacy\local\request\contextlist;
use core_privacy\local\request\userlist;
use core_privacy\local\request\writer;
use local_certimagegen\local\certificate_image;

/**
 * Exports and deletes the certificate images of a user.
 */
class provider implements
    \core_privacy\local\metadata\provider,
    \core_privacy\local\request\core_userlist_provider,
    \core_privacy\local\request\plugin\provider {
    /**
     * Describe the stored data.
     *
     * @param collection $collection
     * @return collection
     */
    public static function get_metadata(collection $collection): collection {
        $collection->add_subsystem_link('core_files', [], 'privacy:metadata:core_files');
        return $collection;
    }

    /**
     * Images are stored in the system context.
     *
     * @param int $userid
     * @return contextlist
     */
    public static function get_contexts_for_userid(int $userid): contextlist {
        $contextlist = new contextlist();
        if (self::get_images($userid)) {
            $contextlist->add_system_context();
        }
        return $contextlist;
    }

    /**
     * Users who have an image.
     *
     * @param userlist $userlist
     */
    public static function get_users_in_context(userlist $userlist) {
        global $DB;

        if ($userlist->get_context()->contextlevel != CONTEXT_SYSTEM) {
            return;
        }
        $userids = [];
        $issues = $DB->get_recordset('customcert_issues', null, '', 'id, userid, code');
        foreach ($issues as $issue) {
            if (!isset($userids[$issue->userid]) && certificate_image::get_file((string)$issue->code)) {
                $userids[$issue->userid] = $issue->userid;
            }
        }
        $issues->close();
        $userlist->add_users(array_values($userids));
    }

    /**
     * Export the images.
     *
     * @param approved_contextlist $contextlist
     */
    public static function export_user_data(approved_contextlist $contextlist) {
        foreach ($contextlist->get_contexts() as $context) {
            if ($context->contextlevel == CONTEXT_SYSTEM) {
                foreach (self::get_images((int)$contextlist->get_user()->id) as $file) {
                    writer::with_context($context)
                        ->export_file([get_string('pluginname', 'local_certimagegen')], $file);
                }
            }
        }
    }

    /**
     * Delete all images.
     *
     * @param \context $context
     */
    public static function delete_data_for_all_users_in_context(\context $context) {
        if ($context->contextlevel == CONTEXT_SYSTEM) {
            get_file_storage()->delete_area_files(
                $context->id,
                certificate_image::COMPONENT,
                certificate_image::FILEAREA
            );
        }
    }

    /**
     * Delete the images of one user.
     *
     * @param approved_contextlist $contextlist
     */
    public static function delete_data_for_user(approved_contextlist $contextlist) {
        foreach ($contextlist->get_contexts() as $context) {
            if ($context->contextlevel == CONTEXT_SYSTEM) {
                self::delete_images((int)$contextlist->get_user()->id);
            }
        }
    }

    /**
     * Delete the images of several users.
     *
     * @param approved_userlist $userlist
     */
    public static function delete_data_for_users(approved_userlist $userlist) {
        if ($userlist->get_context()->contextlevel == CONTEXT_SYSTEM) {
            foreach ($userlist->get_userids() as $userid) {
                self::delete_images((int)$userid);
            }
        }
    }

    /**
     * Images of a user.
     *
     * @param int $userid
     * @return \stored_file[]
     */
    private static function get_images(int $userid): array {
        global $DB;

        $images = [];
        foreach ($DB->get_fieldset_select('customcert_issues', 'code', 'userid = ?', [$userid]) as $code) {
            if ($file = certificate_image::get_file((string)$code)) {
                $images[] = $file;
            }
        }
        return $images;
    }

    /**
     * Delete the images of a user.
     *
     * @param int $userid
     */
    private static function delete_images(int $userid): void {
        foreach (self::get_images($userid) as $file) {
            $file->delete();
        }
    }
}
