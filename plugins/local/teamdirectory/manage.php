<?php
require_once(__DIR__ . '/../../config.php');
require_once(__DIR__ . '/classes/form/manage_form.php');

require_login();
$context = context_system::instance();
if (!is_siteadmin()) {
    throw new moodle_exception('nopermissions', 'error', '', get_string('manage', 'local_teamdirectory'));
}

$PAGE->set_url(new moodle_url('/local/teamdirectory/manage.php'));
$PAGE->set_context($context);
$PAGE->set_pagelayout('admin');
$PAGE->set_title(get_string('manage', 'local_teamdirectory'));
$PAGE->set_heading(get_string('manage', 'local_teamdirectory'));

$defaults = [];
foreach (['tutorcohortid','pageenabled','showinnavigation','heroeyebrow','herotitle1','herotitle2','herotitle3','herosubtitle','statement','footerline1','footerline2','footercredit','collabemail'] as $key) {
    $defaults[$key] = get_config('local_teamdirectory', $key);
    if ($key === 'footercredit' && (!$defaults[$key] || $defaults[$key] === '© 2026 · Your Organization')) {
        $defaults[$key] = 'TrueLearners';
    }
}

// Load each cohort member's saved manual role override into the form. Without
// this, the fields would render blank on every edit and saving the page could
// erase the override, allowing the Moodle course suggestion to appear again.
$defaultcohortid = (int)($defaults['tutorcohortid'] ?? 0);
if ($defaultcohortid > 0) {
    $defaultcohortusers = $DB->get_records_sql(
        "SELECT u.id FROM {cohort_members} cm JOIN {user} u ON u.id = cm.userid WHERE cm.cohortid = :cohortid AND u.deleted = 0",
        ['cohortid' => $defaultcohortid]
    );
    foreach ($defaultcohortusers as $cohortuser) {
        $field = 'staffuserrole_' . $cohortuser->id;
        $defaults[$field] = get_config('local_teamdirectory', $field);
    }
}

$contextid = $context->id;
for ($i = 1; $i <= 5; $i++) {
    foreach (['name','role','email','appointment','description'] as $key) {
        $defaults['board'.$i.$key] = get_config('local_teamdirectory', 'board'.$i.$key);
    }

    $draftid = file_get_submitted_draft_itemid('board'.$i.'image');
    file_prepare_draft_area(
        $draftid,
        $contextid,
        'local_teamdirectory',
        'boardimage',
        $i,
        ['subdirs' => 0, 'maxfiles' => 1, 'maxbytes' => 10 * 1024 * 1024, 'areamaxbytes' => FILE_AREA_MAX_BYTES_UNLIMITED, 'accepted_types' => ['image']]
    );
    $defaults['board'.$i.'image'] = $draftid;
}


$form = new \local_teamdirectory\form\manage_form(null, ['defaults' => $defaults]);

$cohortid = (int)($defaults['tutorcohortid'] ?? 0);
$cohort = $cohortid ? $DB->get_record('cohort', ['id' => $cohortid], 'id,name', IGNORE_MISSING) : false;
$cohortmembers = $cohort ? $DB->count_records('cohort_members', ['cohortid' => $cohortid]) : 0;
$manualstaff = $DB->get_records('local_teamdirectory_staff', null, 'sortorder ASC, id ASC');

if ($form->is_cancelled()) {
    redirect(new moodle_url('/local/teamdirectory/index.php'));
}

if ($data = $form->get_data()) {
    set_config('tutorcohortid', (int)$data->tutorcohortid, 'local_teamdirectory');
    set_config('pageenabled', !empty($data->pageenabled) ? 1 : 0, 'local_teamdirectory');
    // Navigation follows the public-page visibility switch.
    set_config('showinnavigation', !empty($data->pageenabled) ? 1 : 0, 'local_teamdirectory');

    foreach (['heroeyebrow','herotitle1','herotitle2','herotitle3','herosubtitle','statement','footerline1','footerline2','footercredit','collabemail'] as $key) {
        set_config($key, $data->{$key} ?? '', 'local_teamdirectory');
    }

    for ($i = 1; $i <= 5; $i++) {
        set_config('board'.$i.'name', $data->{'board'.$i.'name'} ?? '', 'local_teamdirectory');
        set_config('board'.$i.'role', $data->{'board'.$i.'role'} ?? '', 'local_teamdirectory');
        set_config('board'.$i.'email', $data->{'board'.$i.'email'} ?? '', 'local_teamdirectory');
        set_config('board'.$i.'appointment', $data->{'board'.$i.'appointment'} ?? '', 'local_teamdirectory');
        set_config('board'.$i.'description', $data->{'board'.$i.'description'} ?? '', 'local_teamdirectory');

        file_save_draft_area_files(
            $data->{'board'.$i.'image'},
            $contextid,
            'local_teamdirectory',
            'boardimage',
            $i,
            ['subdirs' => 0, 'maxfiles' => 1, 'maxbytes' => 10 * 1024 * 1024, 'areamaxbytes' => FILE_AREA_MAX_BYTES_UNLIMITED, 'accepted_types' => ['image']]
        );
    }


    // Save manual role/class overrides for cohort members. These overrides always
    // win over the automatically detected Moodle course role. Use the submitted
    // cohort ID, and only update fields actually present in this form so changing
    // cohort settings cannot silently erase an existing override.
    $submittedcohortid = (int)($data->tutorcohortid ?? 0);
    if ($submittedcohortid > 0) {
        $cohortusers = $DB->get_records_sql(
            "SELECT u.id FROM {cohort_members} cm JOIN {user} u ON u.id = cm.userid WHERE cm.cohortid = :cohortid AND u.deleted = 0",
            ['cohortid' => $submittedcohortid]
        );
        foreach ($cohortusers as $u) {
            $field = 'staffuserrole_'.$u->id;
            if (property_exists($data, $field)) {
                set_config($field, trim((string)$data->{$field}), 'local_teamdirectory');
            }
        }
    }

    redirect(new moodle_url('/local/teamdirectory/manage.php'), get_string('saved', 'local_teamdirectory'), null, \core\output\notification::NOTIFY_SUCCESS);
}

echo $OUTPUT->header();
?>
<style>
.tld-admin{max-width:1100px;margin:0 auto}.tld-hero{background:#f8e6bd;border-radius:20px;padding:34px;margin-bottom:25px}.tld-hero h2{font-family:Georgia,serif;font-size:42px;margin:0 0 10px;color:#4d3427}.tld-hero p{color:#76594a;max-width:720px}.tld-link{display:inline-block;background:#e9aa7a;color:#fff;padding:10px 15px;border-radius:8px;text-decoration:none;font-weight:700}.tld-note{background:#fff8ed;border:1px solid #eadfce;border-radius:12px;padding:14px 16px;color:#76594a;margin:15px 0 25px}.tld-admin .mform{background:#fff8ed;border:1px solid #eadfce;border-radius:18px;padding:25px}.tld-admin .mform fieldset{border:0}.tld-admin .mform legend{font-family:Georgia,serif;color:#4d3427;font-size:26px}.tld-admin .fitem{margin-bottom:16px}.tld-admin .filemanager{background:#fff;padding:10px;border-radius:10px;border:1px solid #eadfce}.tld-manual-staff{background:#fff8ed;border:1px solid #eadfce;border-radius:18px;padding:22px;margin:0 0 25px}.tld-manual-head{display:flex;justify-content:space-between;align-items:center;gap:15px}.tld-manual-head h3{font-family:Georgia,serif;color:#4d3427;font-size:28px;margin:0}.tld-manual-head p{margin:5px 0 0;color:#76594a}.tld-empty{padding:22px 0;color:#76594a}.tld-person-row{display:flex;justify-content:space-between;align-items:center;gap:20px;padding:15px 0;border-top:1px solid #eadfce}.tld-person-row span{display:block;color:#a86537;font-size:12px;margin-top:3px}.tld-actions{display:flex;gap:15px}.tld-actions a{color:#a86537;font-weight:700}.tld-actions .tld-delete{color:#9a4f3b}
</style>
<div class="tld-admin">
  <div class="tld-hero">
    <h2>Meet the Team</h2>
    <p>Edit the public team page directly inside Moodle. Board photos are uploaded through Moodle's File Manager, while Staff can be populated from your configured cohort or added manually without Moodle accounts.</p>
    <a class="tld-link" href="<?= (new moodle_url('/local/teamdirectory/index.php'))->out() ?>">Preview public page</a>
  </div>
  <div class="tld-note"><strong>Tutor connection:</strong>
    <?php if ($cohort): ?>
      <span style="color:#367a43">Connected to <strong><?= s($cohort->name) ?></strong> (ID <?= $cohortid ?>) — <?= $cohortmembers ?> member(s).</span>
    <?php elseif ($cohortid): ?>
      <span style="color:#a14d2b">Cohort ID <?= $cohortid ?> was not found in Moodle. Double-check the numeric ID.</span>
    <?php else: ?>
      <span>Enter your cohort's numeric ID below.</span>
    <?php endif; ?>
  </div>
  <div class="tld-note"><strong>Board photos:</strong> click <em>Add...</em> in each image box and upload an image. The uploader accepts image types supported by Moodle. Each board slot allows one image up to 10 MB (or your site's lower upload limit).</div>
  <div class="tld-note"><strong>Staff:</strong> people from the cohort appear automatically. Manual staff are unlimited and are added one at a time below. They do not need Moodle accounts. For cohort members, you can set their role/class directly in the Connection section.</div>
  <div class="tld-manual-staff">
    <div class="tld-manual-head"><div><h3>Manual staff</h3><p><?= count($manualstaff) ?> manually added <?= count($manualstaff) === 1 ? 'person' : 'people' ?>.</p></div><a class="tld-link" href="<?= (new moodle_url('/local/teamdirectory/staff_edit.php'))->out() ?>">+ Add staff member</a></div>
    <?php if (!$manualstaff): ?>
      <div class="tld-empty">No manual staff yet. Click <strong>+ Add staff member</strong> to add one person.</div>
    <?php else: ?>
      <?php foreach ($manualstaff as $person): ?>
        <div class="tld-person-row">
          <div><strong><?= s($person->name) ?></strong><?php if ($person->roleclass): ?><span><?= s($person->roleclass) ?></span><?php endif; ?></div>
          <div class="tld-actions"><a href="<?= (new moodle_url('/local/teamdirectory/staff_edit.php', ['id' => $person->id]))->out() ?>">Edit</a><a class="tld-delete" href="<?= (new moodle_url('/local/teamdirectory/staff_delete.php', ['id' => $person->id, 'sesskey' => sesskey()]))->out() ?>" onclick="return confirm('Remove this staff member?')">Remove</a></div>
        </div>
      <?php endforeach; ?>
    <?php endif; ?>
  </div>
  <?php $form->display(); ?>
</div>
<?php echo $OUTPUT->footer(); ?>
