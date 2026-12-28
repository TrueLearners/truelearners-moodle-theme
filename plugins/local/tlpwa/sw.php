<?php
require_once(__DIR__.'/../../config.php');
header('Content-Type: application/javascript');header('Cache-Control: no-cache');
$base=rtrim(parse_url($CFG->wwwroot,PHP_URL_PATH)??'','/');
header('Service-Worker-Allowed: '.$base.'/');
echo 'const BASE='.json_encode($base).';const ENABLED='.(get_config('local_tlpwa','enabled')?'true':'false').';';
readfile(__DIR__.'/assets/sw.js');
