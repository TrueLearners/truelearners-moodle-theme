<?php
// SPDX-License-Identifier: GPL-3.0-or-later
namespace theme_truelearners\privacy;
defined('MOODLE_INTERNAL') || die();
use core_privacy\local\metadata\collection;
use core_privacy\local\request\writer;

final class provider implements \core_privacy\local\metadata\provider,
        \core_privacy\local\request\user_preference_provider {
    public static function get_metadata(collection $collection): collection {
        return $collection->add_user_preference('theme_truelearners_stamps_courseid', 'privacy:metadata')
            ->add_user_preference('tlprize_courseid_prizeid', 'privacy:metadata');
    }

    public static function export_user_preferences(int $userid) {
        foreach (get_user_preferences(null, null, $userid) as $key => $value) {
            if (str_starts_with($key, 'theme_truelearners_stamps_') || str_starts_with($key, 'tlprize_')) {
                writer::export_user_preference('theme_truelearners', $key, $value,
                    get_string('privacy:metadata', 'theme_truelearners'));
            }
        }
    }
}
