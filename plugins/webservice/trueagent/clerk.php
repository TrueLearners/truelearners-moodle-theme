<?php
// SPDX-License-Identifier: GPL-3.0-or-later
require_once(__DIR__.'/../../config.php');
use webservice_trueagent\local\clerk_identity;
if (!is_https() || !clerk_identity::ready()) throw new moodle_exception('nopermissions','error','','Clerk sign-in');
$consent=defined('TRUEAGENT_CONSENT');
$request=$consent?'':optional_param('request','',PARAM_RAW_TRIMMED);
if ($request!=='' && !clerk_identity::request_valid($request)) throw new invalid_parameter_exception('This sign-in request expired. Start again from ChatGPT.');
$PAGE->set_context(context_system::instance());$PAGE->set_url('/webservice/trueagent/clerk.php',['request'=>$request]);
$PAGE->set_pagelayout('login');$PAGE->set_title('TrueAgent · Clerk sign-in');$PAGE->set_heading('Connect your accounts');
$nonce=bin2hex(random_bytes(32));$SESSION->tlclerkchallenge=(object)['nonce'=>$nonce,'request'=>$request,'expires'=>time()+600];
$fallback=$request!=='' ? new moodle_url($SESSION->tlclerkrequests[$request]->url,['login'=>'moodle']) : new moodle_url('/webservice/trueagent/account.php');
if ($consent) {
    $query=$_SERVER['QUERY_STRING']??'';
    if (strlen($query)>16384 || preg_match('/[\\x00-\\x1f#]/',$query)) throw new invalid_parameter_exception('Invalid consent request');
    $SESSION->tlclerkchallenge->consent=$query;
}
$issuer=clerk_identity::issuer();$key=(string)get_config('webservice_trueagent','clerk_key');
// Clerk's UMD bundles register anonymous AMD modules under Moodle's RequireJS.
// Keep this short-lived authentication document independent of that loader.
header('Content-Type: text/html; charset=utf-8');
header('Cache-Control: no-store');
header('Referrer-Policy: no-referrer');
header('X-Frame-Options: DENY');
echo '<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">',
    '<title>TrueLearners · Connect your account</title><style>body{margin:0;background:#fffdf5;color:#103b34;font:1rem/1.55 system-ui}main{max-width:28rem;margin:6vh auto;padding:1rem}h1{font: bold 2rem Georgia}a{color:#006854}button.btn{background:#00594e;color:white;border:0;border-radius:.6rem;padding:.8rem 1rem;font:inherit;cursor:pointer}#tl-clerk-signin{display:grid;justify-items:center}</style>',
    '<script defer src="',s((new moodle_url('/webservice/trueagent/assets/clerk.js',['v'=>2026121811]))->out(false)),'"></script></head><body>',
    '<main class="container py-4" id="tl-clerk" data-consent="',($consent?'1':'0'),'" data-nonce="',s($nonce),'" data-sesskey="',s(sesskey()),
    '" data-verify="',s((new moodle_url('/webservice/trueagent/clerk/verify.php'))->out(false)),'" data-return="',s($PAGE->url->out(false)),
    '" data-key="',s($key),'" data-sdk="',s($issuer.'/npm/@clerk/clerk-js@6/dist/clerk.browser.js'),'" data-ui="',s($issuer.'/npm/@clerk/ui@1/dist/ui.browser.js'),'">',
    '<h1>Continue with Clerk</h1><p>Sign in to Clerk, then verify your existing Moodle account. Linking never changes your Moodle permissions.</p>',
    '<div id="tl-clerk-signin"></div><p id="tl-clerk-status" role="status">Loading Clerk sign-in…</p>',
    '<button type="button" class="btn btn-primary" id="tl-clerk-continue" hidden>Verify Clerk account</button>',
    '<p><a href="',$fallback->out(),'">Use Moodle login / manage connections</a></p>',
    '<noscript>Clerk sign-in requires JavaScript. Use the Moodle login link instead.</noscript></main></body></html>';
