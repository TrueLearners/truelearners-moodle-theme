<?php
require_once(__DIR__.'/../../config.php');
if(optional_param('overlay',0,PARAM_BOOL)){$PAGE->set_pagelayout('embedded');$PAGE->requires->js(new moodle_url('/local/tlsparks/assets/overlay-frame.js',['v'=>2026121813]));}
require_login(null,false);
if(get_config('theme_truelearners','version') && (int)get_config('theme_truelearners','version')<2026121811)throw new moodle_exception('migrationpending','local_tlsparks');
if(isguestuser())throw new require_login_exception(null);
if(!\local_tlsparks\local\awards::eligible((int)$USER->id)){redirect(new moodle_url('/local/tlsparks/index.php'), 'Birthday rewards are available for learner accounts.');}
$PAGE->set_context(context_system::instance());$PAGE->set_url('/local/tlsparks/birthday.php');
$PAGE->set_title('Your birthday');$PAGE->set_heading('Your birthday');
if($_SERVER['REQUEST_METHOD']==='POST'){
 require_sesskey();$date=required_param('birthdate',PARAM_RAW_TRIMMED);
 $d=DateTimeImmutable::createFromFormat('!Y-m-d',$date,new DateTimeZone('UTC'));
 if(!$d||$d->format('Y-m-d')!==$date||$d>new DateTimeImmutable('today',new DateTimeZone('UTC'))||$d<new DateTimeImmutable('-120 years',new DateTimeZone('UTC')))throw new invalid_parameter_exception('Enter a valid birth date');
 if(get_user_preferences('local_tlsparks_dob','')!=='')throw new invalid_parameter_exception('Ask your tutor to correct an existing birth date');
 set_user_preference('local_tlsparks_dob',$date);
 redirect(new moodle_url('/local/tlsparks/index.php',optional_param('overlay',0,PARAM_BOOL)?['overlay'=>1]:[]));
}
$dob=get_user_preferences('local_tlsparks_dob','');
echo $OUTPUT->header(),'<main class="container py-4"><h1>Your birthday</h1><p>Enter the birthday of the child who uses this learner account. This is optional. It helps us send a birthday reward.</p>';
if($dob==='')echo '<form method="post"><input type="hidden" name="sesskey" value="',sesskey(),'"><label for="birthdate">Learner’s birth date</label><input id="birthdate" name="birthdate" type="date" required><button class="btn btn-primary">Save birthday</button></form>';
else echo '<p>Your birthday is saved. Contact your tutor if it needs correcting.</p>';
echo '</main>',$OUTPUT->footer();
