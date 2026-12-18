<?php
// SPDX-License-Identifier: GPL-3.0-or-later
define('NO_MOODLE_COOKIES',true);
require_once(__DIR__.'/../../config.php');
use webservice_trueagent\local\oauth;
header('Content-Type: application/json');
header('X-Content-Type-Options: nosniff');
$base=oauth::issuer();
if (optional_param('resource',0,PARAM_BOOL)) {
    if (oauth::clerk_required()) {
        echo json_encode(['resource'=>oauth::resource(),'authorization_servers'=>[\webservice_trueagent\local\clerk_identity::issuer()],
            'bearer_methods_supported'=>['header']]);
        exit;
    }
    echo json_encode(['resource'=>oauth::resource(),'authorization_servers'=>[$base],
        'bearer_methods_supported'=>['header'],'scopes_supported'=>['moodle']]);
} else {
    $metadata=['issuer'=>$base,'authorization_endpoint'=>$base.'/authorize.php','token_endpoint'=>$base.'/token.php',
        'authorization_response_iss_parameter_supported'=>true,
        'response_types_supported'=>['code'],'grant_types_supported'=>['authorization_code','refresh_token'],
        'code_challenge_methods_supported'=>['S256'],'token_endpoint_auth_methods_supported'=>['none'],'scopes_supported'=>['moodle']];
    if (get_config('webservice_trueagent','autoclients') !== '0') {
        $metadata['client_id_metadata_document_supported']=true;
        $metadata['registration_endpoint']=$base.'/register.php';
    }
    echo json_encode($metadata);
}
