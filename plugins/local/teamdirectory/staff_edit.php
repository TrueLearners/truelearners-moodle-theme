<?php
require_once(__DIR__ . '/../../config.php');
require_once(__DIR__ . '/classes/form/staff_form.php');

require_login();
$context = context_system::instance();
if (!is_siteadmin()) {
    throw new moodle_exception('nopermissions', 'error', '', 'Meet the Team');
}

$id = optional_param('id', 0, PARAM_INT);
$staff = $id ? $DB->get_record('local_teamdirectory_staff', ['id' => $id], '*', MUST_EXIST) : null;

$PAGE->set_url(new moodle_url('/local/teamdirectory/staff_edit.php', $id ? ['id' => $id] : []));
$PAGE->set_context($context);
$PAGE->set_pagelayout('admin');
$PAGE->set_title($staff ? 'Edit staff member' : 'Add staff member');
$PAGE->set_heading($staff ? 'Edit staff member' : 'Add staff member');

$form = new \local_teamdirectory\form\staff_form(null, ['staff' => $staff]);
if ($form->is_cancelled()) {
    redirect(new moodle_url('/local/teamdirectory/manage.php'));
}
if ($data = $form->get_data()) {
    $record = (object)[
        'name' => trim($data->name),
        'roleclass' => trim($data->roleclass ?? ''),
        'timemodified' => time(),
    ];
    if ($id) {
        $record->id = $id;
        $DB->update_record('local_teamdirectory_staff', $record);
        $staffid = $id;
    } else {
        $record->timecreated = time();
        $record->sortorder = (int)$DB->get_field_sql('SELECT COALESCE(MAX(sortorder), 0) FROM {local_teamdirectory_staff}') + 1;
        $staffid = $DB->insert_record('local_teamdirectory_staff', $record);
    }

    file_save_draft_area_files(
        $data->image,
        $context->id,
        'local_teamdirectory',
        'staffimage',
        $staffid,
        ['subdirs' => 0, 'maxfiles' => 1, 'maxbytes' => 10 * 1024 * 1024,
         'areamaxbytes' => FILE_AREA_MAX_BYTES_UNLIMITED, 'accepted_types' => ['image']]
    );

    redirect(new moodle_url('/local/teamdirectory/manage.php'), 'Staff member saved.', null,
        \core\output\notification::NOTIFY_SUCCESS);
}

echo $OUTPUT->header();
?>
<style>
.tld-staff-edit{max-width:800px;margin:30px auto;background:#fff8ed;border:1px solid #eadfce;border-radius:18px;padding:28px}.tld-staff-edit h2{font-family:Georgia,serif;color:#4d3427}.tld-back{display:inline-block;margin-bottom:20px;color:#a86537}
</style>
<div class="tld-staff-edit">
<a class="tld-back" href="<?= (new moodle_url('/local/teamdirectory/manage.php'))->out() ?>">← Back to Meet the Team</a>
<h2><?= $staff ? 'Edit staff member' : 'Add staff member' ?></h2>
<p>Add exactly one person here. You can add as many staff members as you need, and they do not need Moodle accounts.</p>
<?php $form->display(); ?>
</div>
<?php echo $OUTPUT->footer();
