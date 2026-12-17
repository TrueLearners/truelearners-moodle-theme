<?php
require_once(__DIR__.'/../../config.php');
require_login();
require_capability('moodle/site:config',context_system::instance());
$PAGE->set_context(context_system::instance());
$PAGE->set_url('/local/brevomail/smtp.php');
$PAGE->set_title('Brevo SMTP');
$PAGE->set_heading('Brevo SMTP');
if($_SERVER['REQUEST_METHOD']==='POST'){
 require_sesskey();
 $login=required_param('login',PARAM_RAW_TRIMMED);
 $key=required_param('smtpkey',PARAM_RAW_TRIMMED);
 if(!validate_email($login)||preg_match('/[\r\n]/',$key)||strlen($key)<8)throw new invalid_parameter_exception('Enter the Brevo SMTP login and key.');
 set_config('smtphosts','smtp-relay.brevo.com:587');
 set_config('smtpsecure','tls');
 set_config('smtpauthtype','LOGIN');
 set_config('smtpuser',$login);
 set_config('smtppass',$key);
 redirect(new moodle_url('/admin/settings.php',['section'=>'local_brevomail']),'Moodle outbound email now uses Brevo SMTP.');
}
echo $OUTPUT->header(),'<p>Saving applies Brevo SMTP to all Moodle email. Use the SMTP key from Brevo, which differs from its API key.</p>',
'<form method="post"><input type="hidden" name="sesskey" value="',sesskey(),'">',
'<label for="login">Brevo SMTP login</label><input class="form-control" id="login" name="login" type="email" required>',
'<label for="smtpkey">SMTP key</label><input class="form-control" id="smtpkey" name="smtpkey" type="password" autocomplete="new-password" required>',
'<button class="btn btn-primary">Apply SMTP settings</button></form>',$OUTPUT->footer();
