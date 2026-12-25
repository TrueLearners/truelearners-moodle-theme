<?php
// SPDX-License-Identifier: GPL-3.0-or-later
require_once(__DIR__.'/../../config.php');
if(class_exists('\\local_tlsparks\\local\\ledger')){redirect(new moodle_url('/local/tlsparks/prizes.php',['course'=>optional_param('course',0,PARAM_INT),'shop'=>optional_param('shop',0,PARAM_BOOL),'id'=>optional_param('id',0,PARAM_INT)]));}

require_once($CFG->libdir.'/adminlib.php');
require_once($CFG->libdir.'/filelib.php');
admin_externalpage_setup('theme_truelearners_prizes');
$context = context_system::instance();
require_capability('moodle/site:config', $context);
$id = optional_param('id', 0, PARAM_INT);
$base = new moodle_url('/theme/truelearners/prizes.php');
$stored = $id ? get_config('theme_truelearners', 'prize_'.$id) : false;
if ($id && !$stored) {
    throw new moodle_exception('invalidrequest');
}
$item = $stored ? json_decode($stored) : (object)['id'=>0,'active'=>1,'price'=>10];
$form = new \theme_truelearners\local\prize_form();
if ($form->is_cancelled()) {
    redirect($base);
}
if ($data = $form->get_data()) {
    require_sesskey();
    if (!$id) {
        do {
            $id = random_int(1, 2147483647);
        } while (get_config('theme_truelearners', 'prize_'.$id) !== false);
    }
    file_save_draft_area_files($data->image, $context->id, 'theme_truelearners', 'prize', $id,
        \theme_truelearners\local\prize_form::FILES);
    set_config('prize_'.$id, json_encode(['id'=>$id, 'name'=>$data->name, 'description'=>$data->description,
        'price'=>(int)$data->price, 'active'=>(bool)$data->active]), 'theme_truelearners');
    redirect($base);
}
$draft = file_get_submitted_draft_itemid('image');
file_prepare_draft_area($draft, $context->id, 'theme_truelearners', 'prize', $id, \theme_truelearners\local\prize_form::FILES);
$item->image = $draft;
$form->set_data($item);
echo $OUTPUT->header(), '<main class="tl-prizes"><h2>Prize catalog</h2>';
foreach ((array)get_config('theme_truelearners') as $key=>$value) {
    if (str_starts_with($key, 'prize_') && ($prize = json_decode($value))) {
        echo html_writer::link(new moodle_url($base, ['id'=>$prize->id]), s($prize->name).' · '.$prize->price.' Sparks'),
            $prize->active ? '' : ' (withdrawn)', '<br>';
    }
}
echo '<h3>', $id ? 'Edit prize' : 'Add a prize', '</h3>';
$form->display();
echo '</main>', $OUTPUT->footer();
