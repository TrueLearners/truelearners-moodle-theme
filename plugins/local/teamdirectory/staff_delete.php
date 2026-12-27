<?php
require_once(__DIR__ . '/../../config.php');
require_login();
$context = context_system::instance();
if (!is_siteadmin()) {
    throw new moodle_exception('nopermissions', 'error', '', 'Meet the Team');
}
$id = required_param('id', PARAM_INT);
require_sesskey();
$staff = $DB->get_record('local_teamdirectory_staff', ['id' => $id], '*', MUST_EXIST);
$DB->delete_records('local_teamdirectory_staff', ['id' => $id]);
$fs = get_file_storage();
$fs->delete_area_files($context->id, 'local_teamdirectory', 'staffimage', $id);
redirect(new moodle_url('/local/teamdirectory/manage.php'), 'Staff member removed.', null,
    \core\output\notification::NOTIFY_SUCCESS);
