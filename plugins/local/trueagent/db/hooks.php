<?php
// SPDX-License-Identifier: GPL-3.0-or-later
defined('MOODLE_INTERNAL') || die();
$callbacks = [
    ['hook'=>\core\hook\output\before_standard_head_html_generation::class,'callback'=>[\local_trueagent\ui::class,'head']],
    ['hook'=>\core\hook\output\before_footer_html_generation::class,'callback'=>[\local_trueagent\ui::class,'footer']],
];
