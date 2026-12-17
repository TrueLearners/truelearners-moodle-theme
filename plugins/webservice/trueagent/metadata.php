<?php
define('NO_MOODLE_COOKIES',true);
require_once(__DIR__.'/../../config.php');
header('Content-Type: application/json');
$base=(new moodle_url('/webservice/trueagent'))->out(false);
if (optional_param('resource',0,PARAM_BOOL)) {
    echo json_encode(['resource'=>$base.'/server.php','authorization_servers'=>[$base],
        'bearer_methods_supported'=>['header'],'scopes_supported'=>['moodle']]);
} else {
    echo json_encode(['issuer'=>$base,'authorization_endpoint'=>$base.'/authorize.php','token_endpoint'=>$base.'/token.php',
        'response_types_supported'=>['code'],'grant_types_supported'=>['authorization_code'],
        'code_challenge_methods_supported'=>['S256'],'token_endpoint_auth_methods_supported'=>['none'],'scopes_supported'=>['moodle']]);
}
