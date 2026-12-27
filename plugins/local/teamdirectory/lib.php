<?php
defined('MOODLE_INTERNAL') || die();

/**
 * Add the public Meet the Team page to the primary/global navigation.
 */
function local_teamdirectory_extend_navigation(global_navigation $navigation) {
    if (!get_config('local_teamdirectory', 'pageenabled')) {
        return;
    }
    // Keep the legacy callback as a compatibility fallback for Moodle themes
    // which still build primary navigation from the global navigation tree.
    $url = new moodle_url('/local/teamdirectory/index.php');
    if ($navigation->find('local_teamdirectory_public', navigation_node::TYPE_CUSTOM)) {
        return;
    }

    $node = navigation_node::create(
        get_string('teamdirectory', 'local_teamdirectory'),
        $url,
        navigation_node::TYPE_CUSTOM,
        'local_teamdirectory',
        'local_teamdirectory_public',
        new pix_icon('i/group', get_string('teamdirectory', 'local_teamdirectory'))
    );
    $navigation->add_node($node);
}

/**
 * Serve public board images. The upload itself is admin-only; these files are
 * deliberately public because the Meet the Team page is public.
 */
function local_teamdirectory_pluginfile($course, $cm, $context, $filearea, $args, $forcedownload, array $options = []) {
    if ($context->contextlevel !== CONTEXT_SYSTEM) {
        return false;
    }

    // Public team photos are intentionally available to visitors without login.
    // Both board images and manually-added staff images live in system context.
    if (!in_array($filearea, ['boardimage', 'staffimage'], true)) {
        return false;
    }

    $itemid = (int)array_shift($args);
    if ($filearea === 'boardimage' && ($itemid < 1 || $itemid > 5)) {
        return false;
    }
    if ($filearea === 'staffimage' && $itemid < 1) {
        return false;
    }

    $filename = array_pop($args);
    $filepath = '/' . (empty($args) ? '' : implode('/', $args) . '/');
    $fs = get_file_storage();
    $file = $fs->get_file($context->id, 'local_teamdirectory', $filearea, $itemid, $filepath, $filename);
    if (!$file || $file->is_directory()) {
        return false;
    }
    send_stored_file($file, 86400, 0, false, $options);
}
