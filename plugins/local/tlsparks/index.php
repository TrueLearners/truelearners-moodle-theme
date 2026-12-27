<?php
require_once(__DIR__.'/../../config.php');
if(optional_param('overlay',0,PARAM_BOOL)){$PAGE->set_pagelayout('embedded');$PAGE->requires->js(new moodle_url('/local/tlsparks/assets/overlay-frame.js',['v'=>2026121813]));}

require_login(null,false);
if(get_config('theme_truelearners','version') && (int)get_config('theme_truelearners','version')<2026121811)throw new moodle_exception('migrationpending','local_tlsparks');
if(isguestuser())throw new require_login_exception(null);
\local_tlsparks\local\awards::synchronize((int)$USER->id);
$PAGE->set_context(context_system::instance());
$PAGE->set_url('/local/tlsparks/index.php');
$PAGE->set_title('My Sparks');$PAGE->set_heading('My Sparks');
\local_tlsparks\local\ui::prepare();
echo $OUTPUT->header(),'<main class="container py-4"><h1>My Sparks</h1><p><strong>',
    \local_tlsparks\local\ledger::balance((int)$USER->id),'</strong> Sparks available</p>';
echo html_writer::link(new moodle_url('/local/tlsparks/birthday.php',optional_param('overlay',0,PARAM_BOOL)?['overlay'=>1]:[]),'Your birthday');
$history=$DB->get_records('local_tlsparks_ledger',['userid'=>$USER->id],'timecreated DESC,id DESC','id,amount,reason,timecreated',0,100);
$ordered=array_reverse(array_values($history));
$running=\local_tlsparks\local\ledger::balance((int)$USER->id)-array_sum(array_map(fn($r)=>(int)$r->amount,$ordered));
$chart=[];
foreach($ordered as $r){$running+=(int)$r->amount;$chart[]=['date'=>userdate($r->timecreated),'balance'=>$running];}
echo \local_tlsparks\local\ui::mount('chart',['rows'=>$chart]);
$table=new html_table();$table->head=['Date','What happened','Sparks'];
foreach($history as $entry)$table->data[]=[s(userdate($entry->timecreated)),s($entry->reason),($entry->amount>0?'+':'').(int)$entry->amount];
echo html_writer::table($table),'<p>Showing the latest 100 transactions.</p></main>',$OUTPUT->footer();
