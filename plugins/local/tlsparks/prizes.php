<?php
// SPDX-License-Identifier: GPL-3.0-or-later
require_once(__DIR__.'/../../config.php');
require_once($CFG->libdir.'/adminlib.php');
require_once($CFG->libdir.'/filelib.php');
admin_externalpage_setup('local_tlsparks_prizes');
if(get_config('theme_truelearners','version') && (int)get_config('theme_truelearners','version')<2026121811)throw new moodle_exception('migrationpending','local_tlsparks');
$context = context_system::instance();
require_capability('moodle/site:config', $context);
\local_tlsparks\local\catalog::migrate();
$id = optional_param('id', 0, PARAM_INT);
$base = new moodle_url('/local/tlsparks/prizes.php');
$stored = $id ? get_config('local_tlsparks', 'prize_'.$id) : false;
if ($id && !$stored) {
    throw new moodle_exception('invalidrequest');
}
$item = $stored ? json_decode($stored) : (object)['id'=>0,'active'=>1,'price'=>10];
$form = new \local_tlsparks\local\prize_form();
if ($form->is_cancelled()) {
    redirect($base);
}
if ($data = $form->get_data()) {
    require_sesskey();
    if (!$id) {
        do {
            $id = random_int(1, 2147483647);
        } while (get_config('local_tlsparks', 'prize_'.$id) !== false);
    }
    file_save_draft_area_files($data->image, $context->id, 'local_tlsparks', 'prize', $id,
        \local_tlsparks\local\prize_form::FILES);
    set_config('prize_'.$id, json_encode(['id'=>$id, 'name'=>$data->name, 'description'=>$data->description,
        'price'=>(int)$data->price, 'active'=>(bool)$data->active]), 'local_tlsparks');
    redirect($base);
}
$draft = file_get_submitted_draft_itemid('image');
file_prepare_draft_area($draft, $context->id, 'local_tlsparks', 'prize', $id, \local_tlsparks\local\prize_form::FILES);
$item->image = $draft;
$form->set_data($item);
echo $OUTPUT->header(), '<main class="tl-prizes"><h2>Prize catalog</h2>';
foreach ((array)get_config('local_tlsparks') as $key=>$value) {
    if (str_starts_with($key, 'prize_') && ($prize = json_decode($value))) {
        echo html_writer::link(new moodle_url($base, ['id'=>$prize->id]), s($prize->name).' · '.$prize->price.' Sparks'),
            $prize->active ? '' : ' (withdrawn)', '<br>';
    }
}
echo '<h3>', $id ? 'Edit prize' : 'Add a prize', '</h3>';
$form->display();
echo '</main>', $OUTPUT->footer();
