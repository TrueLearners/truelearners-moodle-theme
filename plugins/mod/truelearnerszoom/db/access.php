<?php
defined('MOODLE_INTERNAL') || die();
$capabilities=[];foreach(['addinstance'=>['editingteacher','manager'],'view'=>['student','teacher','editingteacher','manager'],'host'=>['teacher','editingteacher','manager'],'report'=>['teacher','editingteacher','manager']] as $key=>$roles){$a=[];foreach($roles as $role)$a[$role]=CAP_ALLOW;$capabilities['mod/truelearnerszoom:'.$key]=['captype'=>$key==='view'?'read':'write','contextlevel'=>$key==='addinstance'?CONTEXT_COURSE:CONTEXT_MODULE,'archetypes'=>$a];}
