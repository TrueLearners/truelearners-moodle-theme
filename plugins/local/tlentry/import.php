<?php
// This file is part of Moodle - http://moodle.org/
require(__DIR__ . '/../../config.php');
require_login();
$context = context_system::instance();
require_capability('moodle/site:config', $context);

$PAGE->set_context($context);
$PAGE->set_url(new moodle_url('/local/tlentry/import.php'));
$PAGE->set_pagelayout('admin');
$PAGE->set_title('Clerk account importer');
$PAGE->set_heading('Clerk account importer');

$enabled = get_config('local_tlentry', 'autoimportenabled') !== '0';
$secret = trim((string)get_config('local_tlentry', 'clerksecretkey'));
$domain = strtolower(trim((string)get_config('local_tlentry', 'importdomain')));
if ($domain === '') {
    $domain = 'truelearners.org';
}

if (optional_param('queueimport', 0, PARAM_BOOL)) {
    require_sesskey();
    if (!$enabled) {
        redirect($PAGE->url, 'Automatic Clerk provisioning is disabled in plugin settings.', null, \core\output\notification::NOTIFY_WARNING);
    }
    if ($secret === '') {
        redirect($PAGE->url, 'Add the Clerk Backend API secret key in plugin settings first.', null, \core\output\notification::NOTIFY_ERROR);
    }
    \core\task\manager::queue_adhoc_task(new \local_tlentry\task\auto_import_accounts());
    redirect($PAGE->url, 'Clerk import has been queued. Moodle cron will process accounts in the background.', null, \core\output\notification::NOTIFY_SUCCESS);
}

echo $OUTPUT->header();
echo $OUTPUT->notification('The importer provisions every non-deleted Moodle account with a non-empty email address outside @' . s($domain) . ', regardless of Moodle authentication type (including Google OAuth2 accounts). It includes staff accounts too. Moodle records, roles, enrolments, and passwords are never deleted or changed. No email or password-reset notifications are sent.', \core\output\notification::NOTIFY_INFO);
if (!$enabled) {
    echo $OUTPUT->notification('Automatic provisioning is disabled. Enable it in the plugin settings to queue an import.', \core\output\notification::NOTIFY_WARNING);
}
if ($secret === '') {
    echo $OUTPUT->notification('Add your Clerk Backend API secret key in plugin settings. The key is stored server-side and is never shown here.', \core\output\notification::NOTIFY_WARNING);
}
echo $OUTPUT->heading('Automatic account provisioning');
echo html_writer::tag('p', 'The plugin queues an import automatically when installed or upgraded. It also checks daily, so if the Clerk secret key is added after installation, accounts will be picked up on the next scheduled run.');
echo html_writer::tag('p', 'Moodle usernames are intentionally not sent to Clerk. Each Clerk user receives a stable external ID in the format moodle-user-ID. Email addresses are created as reserved, not verified.');
echo html_writer::start_tag('form', ['method' => 'post', 'action' => $PAGE->url->out(false)]);
echo html_writer::empty_tag('input', ['type' => 'hidden', 'name' => 'sesskey', 'value' => sesskey()]);
echo html_writer::empty_tag('input', ['type' => 'hidden', 'name' => 'queueimport', 'value' => 1]);
echo html_writer::tag('button', 'Queue import now', ['type' => 'submit', 'class' => 'btn btn-primary', 'disabled' => (!$enabled || $secret === '')]);
echo html_writer::end_tag('form');
echo html_writer::div(html_writer::link(new moodle_url('/admin/settings.php', ['section' => 'local_tlentry']), 'Return to plugin settings'), 'mt-3');
echo $OUTPUT->footer();
