<?php
// SPDX-License-Identifier: GPL-3.0-or-later
define('AJAX_SCRIPT', true);
require_once(__DIR__.'/../../config.php');
require_once($CFG->dirroot.'/course/lib.php');

use local_trueagent\local\search;

if (!empty($CFG->forcelogin)) {
    require_login();
}
$PAGE->set_context(context_system::instance());
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: private, no-store');
$query = core_text::substr(trim(required_param('q', PARAM_TEXT)), 0, 180);
$overview = optional_param('overview', 0, PARAM_BOOL);
if (core_text::strlen($query) < 2) {
    echo json_encode(['results'=>[]]);
    exit;
}

if ($overview) {
    $provider = $_SERVER['REQUEST_METHOD'] === 'POST' && confirm_sesskey()
        ? array_key_first(search::providers()) : null;
    if (!$provider) {
        http_response_code(403);
        echo json_encode(['error'=>'AI answers are available to authorized staff.']);
        exit;
    }
    if (($SESSION->trueagent_last_answer ?? 0) > time() - 8) {
        http_response_code(429);
        echo json_encode(['error'=>'Wait a few seconds before requesting another answer.']);
        exit;
    }
    $SESSION->trueagent_last_answer = time();
    \core\session\manager::write_close();
    try {
        echo json_encode(['answer'=>search::answer($provider, $query, search::page_matches($query))], JSON_INVALID_UTF8_SUBSTITUTE);
    } catch (Throwable $exception) {
        http_response_code(502);
        echo json_encode(['error'=>'The AI provider could not answer. Site search is still available.']);
    }
    exit;
}

$matches = [];
$add = static function ($title, $url, $kind) use (&$matches) {
    $matches[$url] = ['title'=>html_entity_decode(strip_tags($title), ENT_QUOTES | ENT_HTML5, 'UTF-8'),
        'url'=>$url, 'kind'=>$kind];
};
foreach (search::page_matches($query, isloggedin() && !isguestuser()) as $item) {
    $add($item['title'], $item['url'], $item['kind']);
}
foreach (core_course_category::search_courses(['search'=>$query], ['limit'=>10]) as $course) {
    if ($course->visible && ($category = core_course_category::get($course->category, IGNORE_MISSING)) && $category->visible) {
        $add($course->fullname, (new moodle_url('/course/view.php', ['id'=>$course->id]))->out(false), 'Course');
    }
}
$more = '';
if (isloggedin() && !isguestuser() && \core_search\manager::is_global_search_enabled()) {
    $more = (new moodle_url('/search/index.php', ['q'=>$query]))->out(false);
    try {
        $search = \core_search\manager::instance();
        foreach ($search->search((object)['q'=>$query], 12) ?: [] as $document) {
            $add($document->get('title'), $document->get_doc_url()->out(false), 'Moodle result');
        }
    } catch (Throwable $exception) {
        // Keep the live public page and course results if the global index is unavailable.
    }
}
echo json_encode(['results'=>array_slice(array_values($matches), 0, 14), 'more'=>$more], JSON_INVALID_UTF8_SUBSTITUTE);
