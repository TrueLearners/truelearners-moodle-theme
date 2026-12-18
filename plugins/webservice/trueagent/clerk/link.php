<?php
// SPDX-License-Identifier: GPL-3.0-or-later
require_once(__DIR__.'/../../../config.php');
use webservice_trueagent\local\clerk_identity;
$PAGE->set_context(context_system::instance());$PAGE->set_url('/webservice/trueagent/clerk/link.php');
$PAGE->set_title('Link Clerk and Moodle');$PAGE->set_heading('Verify your account link');
require_login(null,false);
if (isguestuser() || !is_https() || !clerk_identity::ready()) throw new moodle_exception('nopermissions','error','','Account linking');
$proof=$SESSION->tlclerkproof??null;
if (!$proof || $proof->expires<=time() || ($proof->moodleid && (int)$proof->moodleid!==(int)$USER->id)) throw new invalid_parameter_exception('The linking request expired or belongs to another Moodle account. Start again.');
$proof->moodleid=$USER->id;$SESSION->tlclerkproof=$proof;
if ($_SERVER['REQUEST_METHOD']==='POST') {
    require_sesskey();
    if (!hash_equals($proof->nonce,required_param('nonce',PARAM_RAW_TRIMMED))) throw new invalid_parameter_exception('Invalid linking nonce');
    unset($SESSION->tlclerkproof);
    if (optional_param('cancel',0,PARAM_BOOL)) redirect(new moodle_url('/webservice/trueagent/account.php'));
    $link=clerk_identity::link($proof,$USER->id);
    redirect(clerk_identity::resume($link,$proof->request));
}
echo $OUTPUT->header(),'<main class="container py-4"><h2>Confirm both accounts</h2><dl><dt>Clerk identity</dt><dd>',s($proof->subject),
    '</dd><dt>Verified issuer</dt><dd>',s($proof->issuer),'</dd><dt>Moodle account</dt><dd>',s(fullname($USER)),' (',s($USER->username),
    ')</dd></dl><p>You have signed in to both accounts. This link lets this Clerk identity authenticate as this Moodle account. Moodle permissions remain unchanged.</p>',
    '<form method="post"><input type="hidden" name="sesskey" value="',sesskey(),'"><input type="hidden" name="nonce" value="',s($proof->nonce),
    '"><button class="btn btn-primary">Link these accounts</button> <button class="btn btn-secondary" name="cancel" value="1">Cancel</button></form></main>',$OUTPUT->footer();
