<?php use local_tlentry\local\issuer as issuer_helper; defined('MOODLE_INTERNAL') || die(); ?>
<main class="tlentry-shell <?= $media?'tlentry-with-media':'' ?>" style="<?= s(implode(';',$vars)) ?>">
<section class="tlentry-form" aria-labelledby="gateway-heading">
<a href="<?= s((new moodle_url('/'))->out(false)) ?>" class="tlentry-brand"><?php if($logo!==''&&clean_param($logo,PARAM_URL)===$logo): ?><img src="<?= s($logo) ?>" alt="TrueLearners"><?php else: ?><span>True<span class="tlentry-serif">Learners</span></span><?php endif; ?></a>
<div class="tlentry-form-inner"><p class="tlentry-eyebrow"><?= get_string('welcomeeyebrow','local_tlentry') ?></p><h1 id="gateway-heading"><?= s($studentstep?get_string('choosemethod','local_tlentry'):$heading) ?></h1><p class="tlentry-intro"><?= s($subtitle) ?></p>
<?php if(!$studentstep): ?>
<a class="tlentry-choice" href="<?= s((new moodle_url('/local/tlentry/index.php',['step'=>'student']))->out(false)) ?>"><span><strong><?= s(get_config('local_tlentry','studenttitle')?:get_string('studenttitle','local_tlentry')) ?></strong><small><?= s(get_config('local_tlentry','studentdescription')?:get_string('studentdescription','local_tlentry')) ?></small></span><span aria-hidden="true">↗</span></a>
<?php endif; ?>
<div class="tlentry-methods">
<?php foreach($studentstep?['google','clerk']:['auth0'] as $key): if($key==='google'&&!$showgoogle)continue;$available=issuer_helper::get_available($issuerconfig[$key]['id'])&&is_enabled_auth('oauth2');$label=format_string($issuerconfig[$key]['label']); ?>
<?php if($available): ?><a class="tlentry-gradient" href="<?= s((new moodle_url('/local/tlentry/index.php',['provider'=>$key,'sesskey'=>sesskey()]))->out(false)) ?>"><?= $label ?><span aria-hidden="true">→</span></a>
<?php else: ?><div class="tlentry-disabled" aria-disabled="true"><strong><?= $label ?></strong><small><?= get_string('unavailable','local_tlentry') ?></small></div><?php endif; ?>
<?php endforeach; ?>
</div>
<?php if($studentstep): ?><a class="tlentry-password" href="<?= s((new moodle_url('/local/tlentry/oldlogin.php'))->out(false)) ?>"><strong><?= get_string('passwordoption','local_tlentry') ?></strong><span><?= get_string('passwordhelp','local_tlentry') ?></span></a><a class="tlentry-back" href="<?= s((new moodle_url('/local/tlentry/index.php'))->out(false)) ?>">← <?= get_string('back','local_tlentry') ?></a><?php endif; ?>
<?php if($showoldlogin): ?><a class="tlentry-old" href="<?= s((new moodle_url('/local/tlentry/oldlogin.php'))->out(false)) ?>"><?= get_string('oldloginwide','local_tlentry') ?><span aria-hidden="true">↗</span></a><?php endif; ?>
<p class="tlentry-security"><?= get_string('securecaption','local_tlentry') ?></p>
</div></section>
<?php if($media): ?><aside class="tlentry-visual" aria-label="<?= get_string('carousel','local_tlentry') ?>"><div class="tlentry-slides"><?php foreach($media as $i=>$slide): ?><figure <?= $i?'hidden':'' ?> data-slide><img src="<?= s($slide['url']) ?>" alt="<?= s($slide['caption']) ?>" <?= $i?'loading="lazy"':'' ?>><figcaption><?= s($slide['caption']) ?></figcaption></figure><?php endforeach; ?></div><?php if(count($media)>1): ?><div class="tlentry-carousel-controls"><button type="button" data-prev aria-label="<?= get_string('previous','local_tlentry') ?>">←</button><span data-slide-position aria-live="polite">1 / <?= count($media) ?></span><button type="button" data-next aria-label="<?= get_string('next','local_tlentry') ?>">→</button></div><?php endif; ?></aside><?php endif; ?>
<?php if(get_config('local_tlentry','testimonialsenabled')): $quotes=\local_tlentry\local\media::testimonials();if($quotes): ?><section class="tlentry-testimonials" aria-label="<?= get_string('testimonials','local_tlentry') ?>"><?php foreach($quotes as $quote): ?><figure><blockquote><?= s($quote['quote']) ?></blockquote><figcaption><?= s($quote['author']) ?></figcaption></figure><?php endforeach; ?></section><?php endif;endif; ?>
</main>
