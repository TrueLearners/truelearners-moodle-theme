<?php
// SPDX-License-Identifier: GPL-3.0-or-later
$entry = __DIR__.'/../../local/trueagent/search.php';
if (!is_file($entry)) {
    http_response_code(404);
    exit;
}
require $entry;
