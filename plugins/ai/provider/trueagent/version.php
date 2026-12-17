<?php
// SPDX-License-Identifier: GPL-3.0-or-later
defined('MOODLE_INTERNAL') || die();
$plugin->component = 'aiprovider_trueagent';
$plugin->version = 2026121801;
$plugin->requires = 2024100700;
$plugin->supported = [405, 405];
$plugin->maturity = MATURITY_BETA;
$plugin->dependencies = ['aiprovider_openai'=>2024100700];
