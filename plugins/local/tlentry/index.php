<?php
// This file is part of Moodle - http://moodle.org/
require(__DIR__ . '/../../config.php');

use local_tlentry\local\issuer as issuer_helper;

$step = optional_param('step', '', PARAM_ALPHA);
$enabled = (bool)get_config('local_tlentry', 'enabled');
$showgoogle = get_config('local_tlentry', 'showgoogle') !== '0';
$showoldlogin = get_config('local_tlentry', 'showoldlogin') !== '0';

if (!$enabled) {
    redirect(new moodle_url('/login/index.php', ['loginredirect' => 0]));
}

$context = context_system::instance();
$PAGE->set_context($context);
$PAGE->set_url(new moodle_url('/local/tlentry/index.php', ['step' => $step]));
$PAGE->set_pagelayout('login');
$PAGE->set_title(format_string(get_config('local_tlentry', 'heading') ?: get_string('gatewaytitle', 'local_tlentry')));
$PAGE->set_heading('');
$PAGE->add_body_class('local-tlentry-page');
$PAGE->requires->css(new moodle_url('/local/tlentry/styles.css'));

// Moodle handles OAuth state and session validation.
$issuerconfig = [
    'google' => ['id' => (int)get_config('local_tlentry', 'googleissuer'), 'label' => get_config('local_tlentry', 'googlebutton') ?: get_string('googlelabel', 'local_tlentry')],
    'clerk' => ['id' => (int)get_config('local_tlentry', 'clerkissuer'), 'label' => get_config('local_tlentry', 'clerkbutton') ?: get_string('clerklabel', 'local_tlentry')],
    'auth0' => ['id' => (int)get_config('local_tlentry', 'auth0issuer'), 'label' => get_config('local_tlentry', 'auth0button') ?: get_string('auth0label', 'local_tlentry')],
];
$provider = optional_param('provider', '', PARAM_ALPHANUMEXT);
if ($provider !== '') {
    require_sesskey();
    if (!array_key_exists($provider, $issuerconfig)) {
        throw new moodle_exception('invalidparameter');
    }
    $selected = issuer_helper::get_available($issuerconfig[$provider]['id']);
    if (!$selected || !is_enabled_auth('oauth2')) {
        redirect(new moodle_url('/local/tlentry/index.php', ['step' => $provider === 'auth0' ? '' : 'student']), get_string('unavailable', 'local_tlentry'), null, \core\output\notification::NOTIFY_ERROR);
    }
    redirect(new moodle_url('/auth/oauth2/login.php', [
        'id' => $selected->get('id'),
        'sesskey' => sesskey(),
        'wantsurl' => '/',
    ]));
}

$PAGE->requires->js(new moodle_url('/local/tlentry/carousel.js',['v'=>2026122800]));
$defaults=['primarycolor'=>'#123C35','accentcolor'=>'#E6BA45','cardcolor'=>'#FFFFFF','textcolor'=>'#123C35','mutedcolor'=>'#526B62','pagecolor'=>'#FFFDF5'];$vars=[];
foreach($defaults as $key=>$fallback){$value=(string)(get_config('local_tlentry',$key)?:$fallback);if(preg_match('/^#[a-f0-9]{6}$/i',$value))$vars[]='--tl-'.$key.':'.$value;}
$media=\local_tlentry\local\media::slides();$studentstep=$step==='student';
$heading=(string)(get_config('local_tlentry','heading')?:get_string('gatewaytitle','local_tlentry'));
$subtitle=(string)(get_config('local_tlentry','subtitle')?:get_string('gatewaysubtitle','local_tlentry'));
$logo=trim((string)get_config('local_tlentry','logourl'));
echo $OUTPUT->header();
require(__DIR__.'/templates/gateway.php');
echo $OUTPUT->footer();
