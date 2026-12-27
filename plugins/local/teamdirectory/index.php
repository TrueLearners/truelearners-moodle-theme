<?php
require_once(__DIR__ . '/../../config.php');
require_once($CFG->dirroot . '/cohort/lib.php');
require_once($CFG->dirroot . '/enrol/locallib.php');

$PAGE->set_url(new moodle_url('/local/teamdirectory/index.php'));
$context = context_system::instance();
$PAGE->set_context($context);
$PAGE->set_pagelayout('standard');
$PAGE->set_title(get_config('local_teamdirectory', 'pluginname') ?: get_string('teamdirectory', 'local_teamdirectory'));
$PAGE->set_heading(get_string('teamdirectory', 'local_teamdirectory'));
$PAGE->add_body_class('local-teamdirectory-page');

$pageenabled = (bool)get_config('local_teamdirectory', 'pageenabled');
$canmanage = has_capability('local/teamdirectory:manage', $context);

// The public page can be switched off without locking administrators out of
// the preview. Everyone else gets a 404-style response when it is hidden.
if (!$pageenabled && !$canmanage) {
    http_response_code(404);
    echo $OUTPUT->header();
    echo html_writer::div('Page not found', 'alert alert-secondary');
    echo $OUTPUT->footer();
    exit;
}

$cohortid = (int)get_config('local_teamdirectory', 'tutorcohortid');

// Google-style initials avatars: two initials on a soft, repeatable pastel color.
// The color is stable for each name, so avatars do not change on every page load.
$getavatar = static function(string $name): array {
    $name = trim(preg_replace('/\s+/', ' ', $name));
    $parts = preg_split('/\s+/', $name, -1, PREG_SPLIT_NO_EMPTY) ?: [];
    $initials = '';
    if (!empty($parts)) {
        $initials = core_text::strtoupper(core_text::substr($parts[0], 0, 1));
        if (count($parts) > 1) {
            $initials .= core_text::strtoupper(core_text::substr($parts[count($parts) - 1], 0, 1));
        }
    }
    if ($initials === '') {
        $initials = '?';
    }
    $palette = ['#f3d7bd', '#f6dfaa', '#eec9b8', '#f1d8d5', '#e6d9c8', '#f2cda7', '#ead7c1', '#f4e3bd'];
    $index = abs(crc32(core_text::strtolower($name))) % count($palette);
    return ['initials' => $initials, 'color' => $palette[$index]];
};

$boards = [];
for ($i = 1; $i <= 5; $i++) {
    $boards[] = (object)[
        'position' => $i,
        'name' => trim((string)get_config('local_teamdirectory', 'board'.$i.'name')),
        'role' => trim((string)get_config('local_teamdirectory', 'board'.$i.'role')),
        'email' => trim((string)get_config('local_teamdirectory', 'board'.$i.'email')),
        'appointment' => trim((string)get_config('local_teamdirectory', 'board'.$i.'appointment')),
        'description' => trim((string)get_config('local_teamdirectory', 'board'.$i.'description')),
        'imageurl' => '',
        'avatar' => $getavatar(trim((string)get_config('local_teamdirectory', 'board'.$i.'name'))),
    ];
}

$fs = get_file_storage();
for ($i = 1; $i <= 5; $i++) {
    $files = $fs->get_area_files($context->id, 'local_teamdirectory', 'boardimage', $i, 'id', false);
    if ($files) {
        $file = reset($files);
        $boards[$i - 1]->imageurl = moodle_url::make_pluginfile_url(
            $context->id,
            'local_teamdirectory',
            'boardimage',
            $i,
            $file->get_filepath(),
            $file->get_filename(),
            false
        )->out(false);
    }
}

$statement = (string)get_config('local_teamdirectory', 'statement');
$heroeyebrow = (string)get_config('local_teamdirectory', 'heroeyebrow');
$herotitle1 = (string)get_config('local_teamdirectory', 'herotitle1');
$herotitle2 = (string)get_config('local_teamdirectory', 'herotitle2');
$herotitle3 = (string)get_config('local_teamdirectory', 'herotitle3');
$herosubtitle = (string)get_config('local_teamdirectory', 'herosubtitle');
$footerline1 = (string)get_config('local_teamdirectory', 'footerline1');
$footerline2 = (string)get_config('local_teamdirectory', 'footerline2');
$footercredit = (string)get_config('local_teamdirectory', 'footercredit');
if ($footercredit === '' || $footercredit === '© 2026 · Your Organization') {
    $footercredit = 'TrueLearners';
}

$tutors = [];
$cohortstatus = 'notconfigured';
$cohortname = '';
if ($cohortid > 0) {
    // Cohort IDs are site-wide numeric IDs. Read the cohort row directly rather
    // than relying on its visibility, type, or where it appears in the UI.
    $cohort = $DB->get_record('cohort', ['id' => $cohortid], '*', IGNORE_MISSING);
    if ($cohort) {
        $cohortstatus = 'found';
        $cohortname = format_string($cohort->name);
        $sql = "SELECT u.*
                  FROM {cohort_members} cm
                  JOIN {user} u ON u.id = cm.userid
                 WHERE cm.cohortid = :cohortid
                   AND u.deleted = 0
              ORDER BY u.firstname ASC, u.lastname ASC";
        $users = $DB->get_records_sql($sql, ['cohortid' => $cohortid]);
        foreach ($users as $user) {
            $userpicture = new user_picture($user);
            $userpicture->size = 200;
            $userpicture->link = false;
            // A saved admin-entered role is authoritative, even if the course
            // is hidden, not yet live, or Moodle later detects a different course.
            // Only infer a role from an active course when the override is blank.
            $roleclass = trim((string)get_config('local_teamdirectory', 'staffuserrole_'.$user->id));
            if ($roleclass === '') {
                $courses = enrol_get_users_courses($user->id, true, 'id,fullname,shortname');
                if (!empty($courses)) {
                    // Prefer a course with a real full name, then fall back to shortname.
                    foreach ($courses as $course) {
                        $coursename = trim((string)($course->fullname ?? ''));
                        if ($coursename === '') {
                            $coursename = trim((string)($course->shortname ?? ''));
                        }
                        if ($coursename !== '') {
                            $roleclass = $coursename . ' Tutor';
                            break;
                        }
                    }
                }
            }
            $tutors[] = [
                'name' => fullname($user),
                'userid' => $user->id,
                'roleclass' => $roleclass,
                'picture' => !empty($user->picture) ? $userpicture->get_url($PAGE)->out(false) : '',
                'avatar' => $getavatar(fullname($user)),
            ];
        }
    } else {
        $cohortstatus = 'missing';
    }
}

// Manual staff can be added without Moodle accounts. They are appended after
// cohort staff and use Moodle File API images.
$staff = [];
foreach ($tutors as $tutor) {
    $staff[] = [
        'name' => $tutor['name'],
        'roleclass' => $tutor['roleclass'] ?? (string)get_config('local_teamdirectory', 'staffuserrole_'.$tutor['userid']),
        'picture' => $tutor['picture'],
        'avatar' => $tutor['avatar'],
    ];
}
$manualstaff = $DB->get_records('local_teamdirectory_staff', null, 'sortorder ASC, id ASC');
foreach ($manualstaff as $person) {
    $picture = '';
    $files = $fs->get_area_files($context->id, 'local_teamdirectory', 'staffimage', $person->id, 'id', false);
    if ($files) {
        $file = reset($files);
        $picture = moodle_url::make_pluginfile_url(
            $context->id, 'local_teamdirectory', 'staffimage', $person->id,
            $file->get_filepath(), $file->get_filename(), false
        )->out(false);
    }
    $staff[] = [
        'name' => trim($person->name),
        'roleclass' => trim($person->roleclass),
        'picture' => $picture,
        'avatar' => $getavatar(trim($person->name)),
    ];
}

echo $OUTPUT->header();
?>
<style>
/* Let the design reach every edge of the viewport, including Moodle's otherwise
   empty top strip. Keep the Moodle navigation usable, but blend it into the page. */
html:has(body.local-teamdirectory-page),
body.local-teamdirectory-page,
.local-teamdirectory-page #page-wrapper,
.local-teamdirectory-page #page,
.local-teamdirectory-page #page-content,
.local-teamdirectory-page #region-main-box,
.local-teamdirectory-page #region-main,
.local-teamdirectory-page .main-inner,
.local-teamdirectory-page .container-fluid,
.local-teamdirectory-page #topofscroll {
  background:#fff7ea !important;
}
body.local-teamdirectory-page { margin:0!important; padding:0!important; }
.local-teamdirectory-page #page-wrapper {padding-top:0!important;margin-top:0!important;}
.local-teamdirectory-page #page,
.local-teamdirectory-page #page.drawers,
.local-teamdirectory-page #topofscroll,
.local-teamdirectory-page #page-content,
.local-teamdirectory-page #region-main-box,
.local-teamdirectory-page #region-main,
.local-teamdirectory-page .main-inner,
.local-teamdirectory-page .container-fluid {
  margin-top:0!important;
  padding-top:0!important;
  padding-left:0!important;
  padding-right:0!important;
  border:0!important;
  border-radius:0!important;
  box-shadow:none!important;
}
.local-teamdirectory-page #page-header,
.local-teamdirectory-page .page-header-headings,
.local-teamdirectory-page #region-main > .region_main_settings_menu_proxy,
.local-teamdirectory-page #region-main > .region_main_settings_menu_proxy + .drawer-toggles {
  display:none!important;
}
.local-teamdirectory-page nav.navbar,
.local-teamdirectory-page .navbar.fixed-top {
  background:rgba(255,247,234,.94)!important;
  border:0!important;
  box-shadow:none!important;
  backdrop-filter:blur(18px) saturate(145%);
  -webkit-backdrop-filter:blur(18px) saturate(145%);
}
.tl-team-page{width:100vw!important;max-width:none!important;margin-left:calc(50% - 50vw)!important;margin-right:calc(50% - 50vw)!important;border:0!important;border-radius:0!important;box-shadow:none!important;--cream:#fff7ea;--yellow:#f7d99a;--yellow2:#f4e7bd;--orange:#e9aa7a;--orange2:#f3c8a6;--peach:#f1c8aa;--brown:#50382d;--brown2:#7b6256;background:var(--cream);color:var(--brown);font-family:system-ui,-apple-system,BlinkMacSystemFont,"Segoe UI",sans-serif;overflow:hidden;width:100%;margin:0;padding:0}
.tl-team-page *{box-sizing:border-box}
.tl-wrap{width:min(1200px,90%);margin:auto}
.tl-hero{min-height:80vh;display:flex;align-items:center;position:relative;padding:80px 0}
.tl-eyebrow{text-transform:uppercase;letter-spacing:.25em;font-size:12px;font-weight:800;margin-bottom:25px;opacity:.75}
.tl-title{margin:0;font-family:Georgia,"Times New Roman",serif;font-size:clamp(64px,12vw,165px);line-height:.8;letter-spacing:-.065em;font-weight:700}
.tl-title span{display:block;opacity:0;transform:translateY(70px);animation:tlUp 1s cubic-bezier(.16,1,.3,1) forwards}
.tl-title span:nth-child(2){animation-delay:.12s;margin-left:9vw}.tl-title span:nth-child(3){animation-delay:.24s;margin-left:18vw}
.tl-subtitle{max-width:570px;margin:55px 0 0 auto;font-size:17px;line-height:1.75;color:var(--brown2);opacity:0;animation:tlFade 1s ease .55s forwards}
.tl-scroll{margin-top:65px;display:flex;gap:14px;align-items:center;font-size:11px;text-transform:uppercase;letter-spacing:.18em;font-weight:800;opacity:.65}.tl-scroll i{width:55px;height:1px;background:var(--brown);display:block}
.tl-blob{position:absolute;border-radius:50%;pointer-events:none;z-index:0}.tl-b1{width:180px;height:180px;background:var(--yellow);left:-90px;top:8%;animation:tlFloat 7s ease-in-out infinite}.tl-b2{width:240px;height:240px;background:var(--orange2);right:-110px;top:34%;animation:tlFloat2 9s ease-in-out infinite}.tl-b3{width:110px;height:110px;background:var(--yellow2);left:15%;bottom:8%;animation:tlFloat 6s ease-in-out infinite}
.tl-hero .tl-wrap{position:relative;z-index:2}
.tl-section{padding:120px 0;position:relative}.tl-board{background:var(--yellow)}.tl-head{display:flex;justify-content:space-between;align-items:flex-end;gap:30px;margin-bottom:70px}.tl-kicker{font-size:12px;text-transform:uppercase;letter-spacing:.18em;font-weight:800;opacity:.7}.tl-h2{font-family:Georgia,"Times New Roman",serif;font-size:clamp(50px,8vw,100px);line-height:.9;letter-spacing:-.055em;margin:12px 0 0}.tl-head p{max-width:380px;line-height:1.7;color:var(--brown2);font-size:14px}
.tl-boardgrid{display:grid;grid-template-columns:repeat(12,1fr);column-gap:34px;row-gap:76px;align-items:start}.tl-team-page.tl-motion-ready .tl-card{opacity:0;transform:translate3d(0,58px,0) scale(.985);filter:blur(2px);transition:opacity 1s cubic-bezier(.22,1,.36,1),transform 1.15s cubic-bezier(.22,1,.36,1),filter .9s cubic-bezier(.22,1,.36,1)}.tl-team-page .tl-card.show{opacity:1;transform:translate3d(0,0,0) scale(1);filter:blur(0)}.tl-card:nth-child(1){grid-column:span 5}.tl-card:nth-child(2){grid-column:span 5;margin-top:130px}.tl-card:nth-child(3){grid-column:span 4;margin-top:20px}.tl-card:nth-child(4){grid-column:span 4;margin-top:110px}.tl-card:nth-child(5){grid-column:span 4;margin-top:20px}.tl-photo{aspect-ratio:4/5;background:var(--orange2);overflow:hidden;position:relative;border-radius:8px;box-shadow:0 18px 48px rgba(80,56,45,.10)}.tl-photo img{width:100%;height:100%;object-fit:cover;display:block;transition:transform 1s cubic-bezier(.16,1,.3,1),filter .5s}.tl-card:hover .tl-photo img{transform:scale(1.06);filter:saturate(1.08)}.tl-photo .placeholder{width:100%;height:100%;display:flex;align-items:center;justify-content:center;font-family:Georgia,serif;font-size:clamp(54px,9vw,120px);font-weight:700;opacity:1;color:var(--brown);background:var(--avatar-color,var(--orange2));letter-spacing:-.05em}.tl-avatar .tl-initials{width:100%;height:100%;display:flex;align-items:center;justify-content:center;background:var(--avatar-color,var(--orange2));color:var(--brown);font-family:Georgia,serif;font-weight:700;font-size:23px;letter-spacing:-.04em}.tl-info{padding:17px 2px}.tl-name{font-family:Georgia,serif;font-size:28px;margin:0 0 5px}.tl-role{text-transform:uppercase;letter-spacing:.14em;font-size:11px;font-weight:800;color:#a86537}.tl-desc{max-width:430px;line-height:1.65;font-size:14px;color:var(--brown2);margin:13px 0 0}
.tl-contact-actions{display:flex;flex-wrap:wrap;gap:9px;margin-top:18px}.tl-action{display:inline-flex;align-items:center;justify-content:center;padding:10px 15px;border-radius:999px;background:#e9aa7a;color:#50382d!important;font-size:12px;font-weight:800;text-decoration:none!important;transition:transform .2s,background .2s}.tl-action:hover{transform:translateY(-2px);background:#f2cda7}.tl-action-secondary{background:transparent;border:1px solid rgba(80,56,45,.35)}.tl-statement{padding:170px 0;background:var(--orange);color:var(--cream);position:relative;overflow:hidden}.tl-statement p{font-family:Georgia,serif;font-size:clamp(45px,7vw,92px);line-height:1;letter-spacing:-.05em;max-width:1050px;margin:0}.tl-statement em{color:var(--yellow2);font-style:normal}.tl-ring{position:absolute;width:280px;height:280px;border:1px solid rgba(255,255,255,.45);border-radius:50%;right:-80px;bottom:-80px;animation:tlSpin 18s linear infinite}
.tl-staff{background:#fff7ea}.tl-stafflist{border-top:1px solid rgba(77,52,39,.25)}.tl-staffmember{display:grid;grid-template-columns:70px 1fr;gap:25px;align-items:center;padding:26px 8px;border-bottom:1px solid rgba(77,52,39,.25);position:relative;overflow:hidden;opacity:0;transform:translateY(35px);transition:opacity .7s ease,transform .7s ease,padding .4s ease}.tl-staffmember.show{opacity:1;transform:none}.tl-staffmember:before{content:"";position:absolute;inset:0 auto 0 0;width:0;background:var(--yellow2);transition:width .5s cubic-bezier(.16,1,.3,1);z-index:0}.tl-staffmember:hover:before{width:100%}.tl-staffmember>*{position:relative;z-index:1}.tl-num{font-size:11px;font-weight:800;letter-spacing:.12em;opacity:.45}.tl-person{display:flex;align-items:center;gap:22px}.tl-avatar{width:70px;height:70px;border-radius:50%;overflow:hidden;background:var(--orange2);flex:0 0 auto}.tl-avatar img{width:100%;height:100%;object-fit:cover;transition:transform .6s}.tl-staffmember:hover .tl-avatar img{transform:scale(1.1)}.tl-staffname{font-family:Georgia,serif;font-size:28px;margin:0}.tl-staffrole{text-transform:uppercase;letter-spacing:.13em;font-size:11px;font-weight:800;color:#a86537;margin-top:5px}.tl-empty{padding:45px 10px;color:var(--brown2);font-size:14px}
.tl-footer{background:#5a3928;color:var(--cream);padding:110px 0;text-align:center}.tl-footer h2{font-family:Georgia,serif;font-size:clamp(45px,8vw,100px);line-height:.9;letter-spacing:-.055em;margin:0}.tl-footer p{opacity:.7;font-size:12px;margin-top:35px}.tl-footer .tl-collabline{font-size:16px;line-height:1.6;max-width:650px;margin:30px auto 20px;opacity:.85}.tl-footer .tl-collab-button{margin:0 auto;background:#f2cda6;color:#50382d!important}
@keyframes tlUp{to{opacity:1;transform:none}}@keyframes tlFade{to{opacity:1;transform:none}}@keyframes tlFloat{50%{transform:translateY(-25px) rotate(8deg)}}@keyframes tlFloat2{50%{transform:translateY(30px) rotate(-9deg)}}@keyframes tlSpin{to{transform:rotate(360deg)}}
/* v2.0.2: smoother motion and restrained liquid-glass details. */
.tl-team-page{isolation:isolate;min-height:100vh;position:relative;overflow:clip;}
.tl-hero{min-height:calc(100svh - 0px);overflow:hidden;background:radial-gradient(ellipse at 78% 18%,rgba(255,255,255,.72),transparent 34%),linear-gradient(135deg,#fff7ea 0%,#fff3df 54%,#fbe9d4 100%);}
.tl-hero:before{content:"";position:absolute;width:min(45vw,560px);aspect-ratio:1;right:-7%;top:7%;border-radius:44% 56% 58% 42% / 42% 42% 58% 58%;background:linear-gradient(135deg,rgba(255,255,255,.72),rgba(245,204,164,.18) 42%,rgba(241,192,143,.35));border:1px solid rgba(255,255,255,.8);box-shadow:inset 0 1px 0 rgba(255,255,255,.9),0 24px 90px rgba(128,86,54,.08);backdrop-filter:blur(12px);-webkit-backdrop-filter:blur(12px);animation:tlLiquid 13s ease-in-out infinite;pointer-events:none;}
.tl-hero:after{content:"";position:absolute;inset:0;background:linear-gradient(115deg,transparent 25%,rgba(255,255,255,.2) 42%,transparent 57%);transform:translateX(-120%);animation:tlShimmer 11s ease-in-out 1.2s infinite;pointer-events:none;}
.tl-blob{filter:blur(.2px);box-shadow:inset 0 2px 8px rgba(255,255,255,.55),0 18px 55px rgba(110,72,46,.08);border:1px solid rgba(255,255,255,.45);}
.tl-board,.tl-staff{position:relative;isolation:isolate;}
.tl-board:before,.tl-staff:before{content:"";position:absolute;inset:0;z-index:-1;pointer-events:none;background:radial-gradient(ellipse at 5% 10%,rgba(255,255,255,.55),transparent 35%),radial-gradient(ellipse at 95% 85%,rgba(239,190,147,.13),transparent 32%);}
.tl-card{will-change:transform;transform:translate3d(0,58px,0) scale(.985);transition:opacity .95s cubic-bezier(.2,.75,.2,1),transform 1s cubic-bezier(.16,1,.3,1),filter .6s;filter:blur(4px);}
.tl-team-page .tl-card.show{filter:blur(0);transform:translate3d(0,0,0) scale(1);}
.tl-photo{border-radius:8px;box-shadow:0 16px 45px rgba(80,56,45,.08);transition:border-radius .7s cubic-bezier(.16,1,.3,1),box-shadow .7s;}
.tl-card:hover .tl-photo{border-radius:22px;box-shadow:0 28px 65px rgba(80,56,45,.15);}
.tl-staffmember{backdrop-filter:blur(0);transition:opacity .8s cubic-bezier(.16,1,.3,1),transform .8s cubic-bezier(.16,1,.3,1),background .5s,border-color .5s;}
.tl-staffmember.show{animation:tlStaffSettle .8s cubic-bezier(.16,1,.3,1) both;}
.tl-staffmember:hover{background:rgba(255,255,255,.42);}
.tl-avatar{border:1px solid rgba(255,255,255,.65);box-shadow:0 8px 25px rgba(80,56,45,.09);transition:transform .6s cubic-bezier(.16,1,.3,1),box-shadow .6s;}
.tl-staffmember:hover .tl-avatar{transform:translateY(-3px) scale(1.04);box-shadow:0 14px 30px rgba(80,56,45,.14);}
.tl-action{box-shadow:inset 0 1px 0 rgba(255,255,255,.5),0 5px 16px rgba(80,56,45,.08);transition:transform .35s cubic-bezier(.16,1,.3,1),background .35s,box-shadow .35s;}
.tl-action:hover{transform:translateY(-3px) scale(1.025);box-shadow:inset 0 1px 0 rgba(255,255,255,.7),0 12px 28px rgba(80,56,45,.14);}
.tl-footer{position:relative;isolation:isolate;background:linear-gradient(135deg,#654536,#4e3429 75%);}
.tl-footer:before{content:"";position:absolute;inset:18px;border:1px solid rgba(255,255,255,.12);border-radius:28px;pointer-events:none;z-index:-1;}
.tl-collab-button{backdrop-filter:blur(14px);-webkit-backdrop-filter:blur(14px);border:1px solid rgba(255,255,255,.55);}
@keyframes tlLiquid{0%,100%{border-radius:44% 56% 58% 42% / 42% 42% 58% 58%;transform:translate3d(0,0,0) rotate(-5deg)}50%{border-radius:58% 42% 44% 56% / 55% 35% 65% 45%;transform:translate3d(-18px,22px,0) rotate(5deg)}}
@keyframes tlShimmer{0%,68%,100%{transform:translateX(-120%)}82%{transform:translateX(120%)}}
@keyframes tlStaffSettle{0%{filter:blur(3px)}100%{filter:blur(0)}}
/* v2.1.0: resilient photo fallback and calmer, more fluid motion. */
.tl-photo .placeholder{position:absolute;inset:0;z-index:0}
.tl-photo img{position:absolute;inset:0;z-index:1;width:100%;height:100%;object-fit:cover}
.tl-avatar{position:relative;isolation:isolate}
.tl-avatar .tl-initials{position:absolute;inset:0;z-index:0}
.tl-avatar img{position:absolute;inset:0;z-index:1;width:100%;height:100%;object-fit:cover;display:block;border-radius:inherit}
.tl-card{transform:translate3d(0,34px,0) scale(.992);filter:blur(1.5px);transition:opacity 1s cubic-bezier(.22,1,.36,1),transform 1.15s cubic-bezier(.22,1,.36,1),filter .9s cubic-bezier(.22,1,.36,1)}
.tl-team-page .tl-card.show{transform:translate3d(0,0,0) scale(1);filter:blur(0)}
.tl-staffmember{transform:translate3d(0,22px,0);transition:opacity 1s cubic-bezier(.22,1,.36,1),transform 1.1s cubic-bezier(.22,1,.36,1),background .45s cubic-bezier(.22,1,.36,1),border-color .45s}
.tl-staffmember.show{transform:translate3d(0,0,0);animation:none}
.tl-photo img,.tl-avatar img{transition:transform 1.1s cubic-bezier(.22,1,.36,1),filter .65s cubic-bezier(.22,1,.36,1)}
.tl-staffmember:hover .tl-avatar{transform:translateY(-2px) scale(1.035)}
.tl-staffmember:before{transition:width .7s cubic-bezier(.22,1,.36,1)}
.tl-action{transition:transform .45s cubic-bezier(.22,1,.36,1),background .45s,box-shadow .45s}
@media(prefers-reduced-motion:reduce){.tl-team-page *, .tl-team-page *:before,.tl-team-page *:after{animation-duration:.01ms!important;animation-iteration-count:1!important;scroll-behavior:auto!important;transition-duration:.01ms!important}.tl-card,.tl-staffmember{opacity:1!important;transform:none!important;filter:none!important}}
@media(max-width:800px){.tl-hero:before{width:70vw;right:-25%;top:5%;opacity:.7}.tl-team-page{margin:0!important}.tl-hero{min-height:70vh;padding:65px 0}.tl-title{font-size:clamp(58px,18vw,110px)}.tl-title span:nth-child(2){margin-left:4vw}.tl-title span:nth-child(3){margin-left:8vw}.tl-subtitle{margin:45px 0 0}.tl-section{padding:85px 0}.tl-head{display:block;margin-bottom:50px}.tl-head p{margin-top:25px}.tl-boardgrid{display:block}.tl-card,.tl-card:nth-child(1),.tl-card:nth-child(2),.tl-card:nth-child(3),.tl-card:nth-child(4),.tl-card:nth-child(5){margin:0 0 76px}.tl-photo{aspect-ratio:4/5}.tl-statement{padding:110px 0}.tl-staffmember{grid-template-columns:35px 1fr;gap:13px;padding:22px 4px}.tl-person{gap:14px}.tl-avatar{width:56px;height:56px}.tl-staffname{font-size:22px}}

/* v2.1.1: reliable photo-over-initials layering and a softer, woven scroll rhythm. */
.tl-avatar,.tl-photo{position:relative;isolation:isolate;overflow:hidden}
.tl-avatar .tl-initials,.tl-photo .placeholder{position:absolute;inset:0;z-index:0;transition:opacity .45s ease,visibility .45s ease}
.tl-avatar img,.tl-photo img{position:absolute;inset:0;z-index:2;width:100%;height:100%;object-fit:cover;display:block}
.tl-staffmember{--weave:0px;transform:translate3d(var(--weave),24px,0);transition:opacity 1s cubic-bezier(.22,1,.36,1),transform 1.2s cubic-bezier(.22,1,.36,1),background .5s ease}
.tl-staffmember:nth-child(odd){--weave:-16px}
.tl-staffmember:nth-child(even){--weave:16px}
.tl-staffmember.show{transform:translate3d(0,0,0)}
.tl-card{transform:translate3d(0,42px,0) scale(.985);transition:opacity 1.1s cubic-bezier(.22,1,.36,1),transform 1.25s cubic-bezier(.22,1,.36,1),filter .9s ease}
.tl-team-page .tl-card.show{transform:translate3d(0,0,0) scale(1)}
.tl-staffmember:after{content:"";position:absolute;top:0;bottom:0;left:-120%;width:55%;background:linear-gradient(105deg,transparent,rgba(255,255,255,.38),transparent);transform:skewX(-12deg);transition:left 1s cubic-bezier(.22,1,.36,1);pointer-events:none;z-index:0}
.tl-staffmember:hover:after{left:140%}
.tl-staffmember>*{z-index:1}
.tl-avatar img{transition:transform 1.2s cubic-bezier(.22,1,.36,1),filter .7s ease}
.tl-staffmember:hover .tl-avatar img{transform:scale(1.07)}
@media(prefers-reduced-motion:reduce){.tl-staffmember,.tl-card{transform:none!important;transition:none!important}.tl-staffmember:after{display:none!important}}


.tl-team-page .tl-photo>img,.tl-team-page .tl-avatar>img{opacity:1;visibility:visible;max-width:none}
</style>

<div class="tl-team-page">
  <div class="tl-blob tl-b1"></div><div class="tl-blob tl-b2"></div><div class="tl-blob tl-b3"></div>

  <section class="tl-hero">
    <div class="tl-wrap">
      <div class="tl-eyebrow"><?= s($heroeyebrow) ?></div>
      <h1 class="tl-title">
        <span><?= s($herotitle1) ?></span>
        <span><?= s($herotitle2) ?></span>
        <span><?= s($herotitle3) ?></span>
      </h1>
      <p class="tl-subtitle"><?= s($herosubtitle) ?></p>
      <div class="tl-scroll"><i></i>Scroll to meet everyone</div>
    </div>
  </section>

  <section class="tl-section tl-board">
    <div class="tl-wrap">
      <div class="tl-head">
        <div><div class="tl-kicker">01 / Leadership</div><h2 class="tl-h2">The Board</h2></div>
        <p>Meet the people helping shape our programs, build our community, and make learning more accessible for everyone.</p>
      </div>
      <div class="tl-boardgrid">
        <?php foreach ($boards as $board): ?>
          <article class="tl-card tl-reveal">
            <div class="tl-photo">
              <div class="placeholder tl-initials" style="--avatar-color:<?= s($board->avatar['color']) ?>"><?= s($board->avatar['initials']) ?></div>
              <?php if ($board->imageurl): ?>
                <img src="<?= s($board->imageurl) ?>" alt="<?= s($board->name) ?>" loading="lazy" onload="if(this.naturalWidth>0){this.previousElementSibling.style.opacity='0';this.previousElementSibling.style.visibility='hidden';}" onerror="this.style.display='none';this.previousElementSibling.style.opacity='1';this.previousElementSibling.style.visibility='visible';">
              <?php endif; ?>
            </div>
            <div class="tl-info">
              <h3 class="tl-name"><?= s($board->name) ?></h3>
              <div class="tl-role"><?= s($board->role) ?></div>
              <?php if ($board->description !== ''): ?><p class="tl-desc"><?= nl2br(s($board->description)) ?></p><?php endif; ?>
              <div class="tl-contact-actions">
                <?php if (!empty($board->email)): ?><a class="tl-action" href="mailto:<?= s($board->email) ?>">Email me</a><?php endif; ?>
                <?php if (!empty($board->appointment)): ?><a class="tl-action tl-action-secondary" href="<?= s($board->appointment) ?>" target="_blank" rel="noopener noreferrer">Schedule an appointment</a>
                <?php elseif (!empty($board->email)): ?><a class="tl-action tl-action-secondary" href="mailto:<?= s($board->email) ?>?subject=Appointment%20request">Schedule an appointment</a><?php endif; ?>
              </div>
            </div>
          </article>
        <?php endforeach; ?>
      </div>
    </div>
  </section>

  <section class="tl-statement">
    <div class="tl-wrap"><p><?= s($statement) ?></p></div>
    <div class="tl-ring"></div>
  </section>

  <section class="tl-section tl-staff">
    <div class="tl-wrap">
      <div class="tl-head">
        <div><div class="tl-kicker">02 / Staff</div><h2 class="tl-h2">Our Staff</h2></div>
        <p>Meet the people who work directly with our students.</p>
      </div>
      <div class="tl-stafflist">
        <?php if (!$staff): ?>
          <div class="tl-empty">No staff are currently listed. Add people manually or connect a Moodle cohort.</div>
        <?php else: ?>
          <?php foreach ($staff as $i => $person): ?>
            <article class="tl-staffmember tl-staff-reveal">
              <div class="tl-num"><?= sprintf('%02d', $i + 1) ?></div>
              <div class="tl-person">
                <div class="tl-avatar">
                  <div class="placeholder tl-initials" style="--avatar-color:<?= s($person['avatar']['color']) ?>"><?= s($person['avatar']['initials']) ?></div>
                  <?php if (!empty($person['picture'])): ?>
                    <img src="<?= s($person['picture']) ?>" alt="<?= s($person['name']) ?>" loading="lazy" onload="if(this.naturalWidth>0){this.previousElementSibling.style.opacity='0';this.previousElementSibling.style.visibility='hidden';}" onerror="this.style.display='none';this.previousElementSibling.style.opacity='1';this.previousElementSibling.style.visibility='visible';">
                  <?php endif; ?>
                </div>
                <div>
                  <h3 class="tl-staffname"><?= s($person['name']) ?></h3>
                  <?php if (!empty($person['roleclass'])): ?><div class="tl-staffrole"><?= s($person['roleclass']) ?></div><?php endif; ?>
                </div>
              </div>
            </article>
          <?php endforeach; ?>
        <?php endif; ?>
      </div>
    </div>
  </section>

  <footer class="tl-footer">
    <div class="tl-wrap">
      <h2><?= s($footerline1) ?><br><?= s($footerline2) ?></h2>
      <p class="tl-collabline">Want to work with a team that believes learning should feel welcoming and meaningful?</p>
      <?php $collabemail = trim((string)get_config('local_teamdirectory', 'collabemail')); ?>
      <?php if ($collabemail !== ''): ?><a class="tl-action tl-collab-button" href="mailto:<?= s($collabemail) ?>?subject=Collaboration%20with%20TrueLearners">Reach out to us for a collaboration</a><?php endif; ?>
      <p><?= s($footercredit) ?></p>
    </div>
  </footer>
</div>

<script>
(function(){
  const cards = document.querySelectorAll('.tl-reveal,.tl-staff-reveal,.tl-head');
  const reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
  if ('IntersectionObserver' in window && !reduceMotion) {
    document.querySelector('.tl-team-page')?.classList.add('tl-motion-ready');
    const io = new IntersectionObserver(entries => {
      entries.forEach(entry => {
        if(entry.isIntersecting){
          entry.target.classList.add('show');
          io.unobserve(entry.target);
        }
      });
    }, {threshold:.08, rootMargin:'0px 0px -5% 0px'});
    cards.forEach((el,i)=>{el.style.transitionDelay=(i%6)*70+'ms';io.observe(el);});
  } else { cards.forEach(el=>el.classList.add('show')); }

  const b1=document.querySelector('.tl-b1'), b2=document.querySelector('.tl-b2');
  let scrollTick = false;
  if (!reduceMotion) {
    window.addEventListener('scroll', () => {
      if(scrollTick) return;
      scrollTick = true;
      requestAnimationFrame(() => {
        const y = window.scrollY || 0;
        if(b1) b1.style.translate = `0 ${Math.min(y*.055,70)}px`;
        if(b2) b2.style.translate = `0 ${Math.max(-y*.035,-55)}px`;
        scrollTick = false;
      });
    }, {passive:true});
    document.addEventListener('mousemove', e => {
      const x=(e.clientX/window.innerWidth-.5);
      const y=(e.clientY/window.innerHeight-.5);
      if(b1)b1.style.translate=`${x*12}px ${y*12}px`;
      if(b2)b2.style.translate=`${x*-15}px ${y*-15}px`;
    }, {passive:true});
  }
  document.documentElement.style.scrollBehavior = reduceMotion ? 'auto' : 'smooth';
})();
</script>
<?php
echo $OUTPUT->footer();
