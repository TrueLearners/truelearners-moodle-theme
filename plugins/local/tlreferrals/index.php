<?php
require_once(__DIR__.'/../../config.php');
if(optional_param('overlay',0,PARAM_BOOL)){$PAGE->set_pagelayout('embedded');$PAGE->requires->js(new moodle_url('/local/tlsparks/assets/overlay-frame.js',['v'=>2026121813]));}

$code=optional_param('code','',PARAM_ALPHANUM);
$PAGE->set_context(context_system::instance());$PAGE->set_url('/local/tlreferrals/index.php');
$PAGE->set_title('Learn with a friend');$PAGE->set_heading('Learn with a friend');
if($code!==''){
 if(!\local_tlreferrals\local\referrals::owner($code))throw new invalid_parameter_exception('Referral code unavailable');
 if(!isloggedin()||isguestuser())$SESSION->tlreferral=(object)['code'=>$code,'expires'=>time()+86400];
 $themed=$PAGE->theme->name==='truelearners'&&class_exists('theme_truelearners\\local\\design');
 if($themed)\theme_truelearners\local\design::attach($PAGE,'home');
 echo $OUTPUT->header(),'<section class="container py-4"><h1>A friend invited you to TrueLearners</h1><p>Your referral code is <strong>',s($code),'</strong>. Both learners earn Sparks after the new learner registers and enrolls in an eligible course.</p>',html_writer::link(new moodle_url('/login/signup.php'),'Create your learner account'),'</section>';
 if($themed){
  $home=\theme_truelearners\local\design::home($PAGE);
  echo $OUTPUT->render_from_template('theme_truelearners/home',$home);
  echo $PAGE->get_renderer('core','course')->frontpage_available_courses();
  echo $OUTPUT->render_from_template('theme_truelearners/after',$home);
 }else echo '<section class="container py-4"><h2>Free tutoring for all</h2><p>Learn with student tutors in a welcoming community.</p>',html_writer::link(new moodle_url('/'),'Explore TrueLearners'),'</section>';
 echo $OUTPUT->footer();exit;
}
require_login(null,false);if(isguestuser())throw new require_login_exception();
if(!\local_tlsparks\local\awards::eligible((int)$USER->id))throw new moodle_exception('nopermissions','error','','Student referrals');
$code=\local_tlreferrals\local\referrals::code((int)$USER->id);
$url=(new moodle_url('/local/tlreferrals/index.php',['code'=>$code]))->out(false);
\local_tlsparks\local\ui::prepare();
echo $OUTPUT->header(),\local_tlsparks\local\ui::mount('referral',['amount'=>((int)get_config('local_tlreferrals','amount')?:100),'url'=>$url,'image'=>(new moodle_url('/local/tlsparks/assets/referral.svg'))->out(false)]),'<main class="container py-4" data-spark-fallback="referral"><h1>Bring a friend. Share a spark.</h1><p>Your friend joins using this link, then enrolls in a course. Both of you receive Sparks and priority-enrollment eligibility.</p><label for="referral-link">Your invitation link</label><input id="referral-link" class="form-control" readonly value="',s($url),'"><p>Code <strong>',s($code),'</strong></p></main>',$OUTPUT->footer();
