<?php
require_once(__DIR__.'/../../config.php');require_login(null,false);require_sesskey();
if($_SERVER['REQUEST_METHOD']!=='POST'||!get_config('local_tlpwa','enabled'))throw new moodle_exception('nopermissions','error');
header('Cache-Control: no-store');header('Content-Type: application/json');header('X-Content-Type-Options: nosniff');
echo json_encode(\local_tlpwa\local\exporter::course(required_param('courseid',PARAM_INT)),JSON_INVALID_UTF8_SUBSTITUTE);
