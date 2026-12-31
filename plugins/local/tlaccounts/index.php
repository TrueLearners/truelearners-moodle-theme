<?php
require_once(__DIR__.'/../../config.php');
if(optional_param('overlay',0,PARAM_BOOL)){$PAGE->set_pagelayout('embedded');$PAGE->requires->js(new moodle_url('/local/tlsparks/assets/overlay-frame.js',['v'=>2026121813]));}

require_login(null,false);if(isguestuser()||!is_https())throw new require_login_exception(null);
\local_tlaccounts\local\accounts::remember((int)$USER->id);
$PAGE->set_context(context_system::instance());$PAGE->set_url('/local/tlaccounts/index.php',optional_param('overlay',0,PARAM_BOOL)?['overlay'=>1]:[]);$PAGE->set_title('Your learning accounts');$PAGE->set_heading('Your learning accounts');
if($_SERVER['REQUEST_METHOD']==='POST'){
 require_sesskey();$action=required_param('action',PARAM_ALPHA);
 if($action==='add'){$GLOBALS['tl_account_transition']=true;$SESSION->tladdingaccount=true;require_logout();$SESSION->wantsurl=(new moodle_url('/my/'))->out(false);redirect(new moodle_url(is_dir($CFG->dirroot.'/local/tlentry')?'/local/tlentry/index.php':'/login/index.php'));}
 if($action==='switch'){ $target=required_param('userid',PARAM_INT);$proof=\local_tlaccounts\local\accounts::records()[$target]??null;if(!$proof||($proof['authuntil']??0)<=time()){$GLOBALS['tl_account_transition']=true;$SESSION->tladdingaccount=true;require_logout();redirect(new moodle_url(is_dir($CFG->dirroot.'/local/tlentry')?'/local/tlentry/index.php':'/login/index.php'));}\local_tlaccounts\local\accounts::switchto(required_param('userid',PARAM_INT));redirect(new moodle_url('/my/'));}
 if($action==='forget'){$rows=\local_tlaccounts\local\accounts::records();unset($rows[required_param('userid',PARAM_INT)]);set_config(\local_tlaccounts\local\accounts::key(),json_encode($rows),'local_tlaccounts');redirect($PAGE->url);}
}
$PAGE->requires->css(new moodle_url('/local/tlaccounts/accounts.css'));$PAGE->requires->js(new moodle_url('/local/tlaccounts/accounts.js'));
$PAGE->requires->css(new moodle_url('/local/tlsparks/assets/widgets.css'));$PAGE->requires->js(new moodle_url('/local/tlsparks/assets/widgets.js'));
$profiles=[];foreach(\local_tlaccounts\local\accounts::records() as $proof){$u=$DB->get_record('user',['id'=>$proof['userid'],'deleted'=>0,'suspended'=>0]);if(!$u)continue;$picture=new user_picture($u);$picture->size=200;$profiles[]=['id'=>(string)$u->id,'label'=>fullname($u),'icon'=>$picture->get_url($PAGE)->out(false),'sparks'=>\local_tlsparks\local\ledger::balance((int)$u->id)];}
echo $OUTPUT->header(),'<main class="container py-4"><dialog open class="tl-account-dialog" aria-labelledby="account-dialog-title"><form method="dialog" class="tl-account-close"><button aria-label="Close account selector">×</button></form><h1 id="account-dialog-title" class="sr-only">Who’s learning?</h1><p>Accounts stay saved in this browser. Learner sign-in is renewed every seven days; signing out revokes quick access to that account. All switches recheck the account status and credentials.</p>';
echo '<div data-sparks-ui="profiles" data-props="',s(json_encode(['profiles'=>$profiles])),'"></div><div data-spark-fallback="profiles"><div class="tl-account-grid">';
foreach(\local_tlaccounts\local\accounts::records() as $proof){
 $u=$DB->get_record('user',['id'=>$proof['userid'],'deleted'=>0,'suspended'=>0]);if(!$u)continue;
 $picture=$OUTPUT->user_picture($u,['size'=>100]);
 if(empty($u->picture)&&get_config('local_tlaccounts','gravatar'))$picture=html_writer::empty_tag('img',['src'=>'https://www.gravatar.com/avatar/'.hash('sha256',strtolower(trim($u->email))).'?s=200&d=identicon','alt'=>'','class'=>'userpicture','width'=>100,'height'=>100,'referrerpolicy'=>'no-referrer']);
 echo '<article class="tl-account-tile">',$picture,'<h2>',s(fullname($u)),'</h2>';
 if(class_exists('local_tlsparks\local\ledger'))echo '<p>',\local_tlsparks\local\ledger::balance((int)$u->id),' Sparks</p>';
 echo '<form method="post"><input type="hidden" name="sesskey" value="',sesskey(),'"><input type="hidden" name="userid" value="',(int)$u->id,'">';
 echo '<button name="action" value="switch" class="btn btn-primary">Switch account</button>';

 echo '<button name="action" value="forget" class="btn btn-secondary">Remove</button></form></article>';
}
echo '</div><form method="post"><input type="hidden" name="sesskey" value="',sesskey(),'"><button name="action" value="add" class="btn btn-primary">Add an account</button></form></div><form method="post" id="tl-account-action" hidden><input name="sesskey" value="'.sesskey().'"><input name="action"><input name="userid"></form></dialog></main>',$OUTPUT->footer();
