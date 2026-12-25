<?php
require_once(__DIR__.'/../../config.php');
require_login(null,false);
if(get_config('theme_truelearners','version') && (int)get_config('theme_truelearners','version')<2026121811)throw new moodle_exception('migrationpending','local_tlsparks');
$learner=(int)optional_param('learner',$USER->id,PARAM_INT);
$PAGE->set_context(context_system::instance());$PAGE->set_url('/local/tlsparks/reward.php',['learner'=>$learner]);
$PAGE->set_title('A birthday spark');$PAGE->set_heading('A birthday spark');
$claimed=false;
if($_SERVER['REQUEST_METHOD']==='POST'){require_sesskey();if($learner!==(int)$USER->id){if(!class_exists('local_tlaccounts\\local\\accounts'))throw new invalid_parameter_exception('Sign into the gift recipient account');\local_tlaccounts\local\accounts::switchto($learner);}$claimed=\local_tlsparks\local\birthdays::claim((int)$USER->id);}
\local_tlsparks\local\ui::prepare();
echo $OUTPUT->header(),'<main class="container py-4"><h1>Happy birthday!</h1><p>A little spark for your next adventure.</p>';
if($claimed)echo '<p>500 Sparks are saved in your account. Have a wonderful birthday!</p>';
else if($learner!==(int)$USER->id){
 if(class_exists('local_tlaccounts\\local\\accounts')&&isset(\local_tlaccounts\local\accounts::records()[$learner]))echo '<p>This gift is for another learner saved in this browser.</p><form method="post"><input type="hidden" name="sesskey" value="',sesskey(),'"><button class="btn btn-primary">Switch to the gift recipient and collect</button></form>';
 else echo '<p>Sign into the learner account that received this gift.</p>',html_writer::link(new moodle_url('/local/tlaccounts/index.php'),'Switch learner account');
}
else if(\local_tlsparks\local\birthdays::due((string)get_user_preferences('local_tlsparks_dob',''),\local_tlsparks\local\birthdays::today()))echo \local_tlsparks\local\ui::mount('birthday',[]),'<form id="spark-birthday-claim" method="post"><input type="hidden" name="sesskey" value="',sesskey(),'"><button class="btn btn-primary">Open your 500-Sparks gift</button></form>';
else echo '<p>Your birthday gift is available on your birthday. Make sure you are signed into the right learner account.</p>';
echo '</main>',$OUTPUT->footer();
