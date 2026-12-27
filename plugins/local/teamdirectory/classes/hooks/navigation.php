<?php
namespace local_teamdirectory\hooks;

/**
 * Adds the public Meet the Team page directly to Moodle's primary navigation.
 */
class navigation {
    public static function extend_primary(\core\hook\navigation\primary_extend $hook): void {
        if (!get_config('local_teamdirectory', 'pageenabled')) {
            return;
        }
        $primary = $hook->get_primaryview();
        $key = 'local_teamdirectory_public';

        if ($primary->find($key, \navigation_node::TYPE_CUSTOM)) {
            return;
        }

        $primary->add(
            get_string('teamdirectory', 'local_teamdirectory'),
            new \moodle_url('/local/teamdirectory/index.php'),
            \navigation_node::TYPE_CUSTOM,
            null,
            $key,
            new \pix_icon('i/group', get_string('teamdirectory', 'local_teamdirectory'))
        );
    }
}
