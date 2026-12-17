<?php
// SPDX-License-Identifier: GPL-3.0-or-later
define('AJAX_SCRIPT',true);
require_once(__DIR__.'/../../config.php');
require_login();
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
$PAGE->set_context(context_system::instance());
if ($_SERVER['REQUEST_METHOD']!=='POST' || !confirm_sesskey()) {
    http_response_code(403);echo json_encode(['error'=>'Invalid session. Reload the page.']);exit;
}
try {
    if (!\local_trueagent\local\actions::allowed()) {
        http_response_code(403);throw new RuntimeException('Moodle tools require staff permissions.');
    }
    $operation=required_param('operation',PARAM_ALPHA);
    if ($operation==='plan') {
        $query=core_text::substr(trim(required_param('q',PARAM_TEXT)),0,2000);
        if (strlen($query)<3) throw new invalid_parameter_exception('Describe an action.');
        if (($SESSION->trueagent_plan_time ?? 0)>time()-5) throw new RuntimeException('Wait a few seconds before planning another action.');
        $SESSION->trueagent_plan_time=time();
        $data=\local_trueagent\local\actions::plan($query);
    } else if ($operation==='execute') {
        $data=\local_trueagent\local\actions::run(required_param('planid',PARAM_ALPHANUM));
    } else throw new invalid_parameter_exception('Unknown operation');
    echo json_encode($data,JSON_THROW_ON_ERROR|JSON_INVALID_UTF8_SUBSTITUTE);
} catch (Throwable $exception) {
    if ($DB->is_transaction_started()) abort_all_db_transactions();
    if (http_response_code()===200) http_response_code(400);
    echo json_encode(['error'=>'The action could not be completed. Check permissions, parameters, and model configuration.']);
}
