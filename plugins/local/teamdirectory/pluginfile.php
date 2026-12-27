<?php
// Intentionally no require_login(): board images are public because the
// Meet the Team page is public.

require('../../config.php');

$contextid = required_param('contextid', PARAM_INT);
$filearea = required_param('filearea', PARAM_ALPHANUMEXT);

$context = context::instance_by_id($contextid, MUST_EXIST);

if ($context->contextlevel !== CONTEXT_SYSTEM) {
    send_file_not_found();
}

if (!in_array($filearea, ['boardimage', 'staffimage'], true)) {
    send_file_not_found();
}

$relativepath = get_file_argument();
$forcedownload = optional_param('forcedownload', 0, PARAM_BOOL);

$fs = get_file_storage();
$parts = explode('/', trim($relativepath, '/'));
$itemid = (int)array_shift($parts);
$filename = array_pop($parts);
$filepath = '/' . (empty($parts) ? '' : implode('/', $parts) . '/');

if ($itemid < 1 || !$filename) {
    send_file_not_found();
}
if ($filearea === 'staffimage' && !$DB->record_exists('local_teamdirectory_staff', ['id' => $itemid])) {
    send_file_not_found();
}
if ($filearea === 'boardimage' && $itemid > 5) {
    send_file_not_found();
}

$file = $fs->get_file($contextid, 'local_teamdirectory', $filearea, $itemid, $filepath, $filename);

if (!$file || $file->is_directory()) {
    send_file_not_found();
}

send_stored_file($file, 86400, 0, $forcedownload);
