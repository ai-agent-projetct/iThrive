<?php
/**
 * Shared template behind every /case-studies/*.php route.
 *
 * @var string $studySlug
 */

declare(strict_types=1);

require_once dirname(__DIR__) . '/config.php';

$study = case_study($studySlug);

$page      = 'case-studies';
// What was built, not just who it was for — "AERON — Drone Training & Pilot
// Logbook Platform Case Study" is something people search for; "AERON — Case
// Study" is not. Falls back to the bare title where the suffix would pass the
// 60 characters seo_title() works to.
$pageTitle = $study['title'] . (str_contains($study['title'], ' — ') ? ' Case Study' : ' — Case Study');
if (mb_strlen($pageTitle) > 60) {
    $pageTitle = $study['title'];
}
// Hand-written where the summary runs past a snippet; signed where it is too
// short to fill one.
$pageDesc = $study['meta'] ?? (mb_strlen($study['summary']) < 120
    ? $study['summary'] . ' A case study by ' . SITE_NAME . '.'
    : $study['summary']);
$ogType    = 'article';
$ogImage   = 'case-' . $study['slug'];

$schema = [
    '@type'         => 'Article',
    'headline'      => $study['client'] . ': ' . $study['headline'],
    'description'   => $study['summary'],
    'articleSection'=> 'Case Study',
    'about'         => ['@type' => 'Thing', 'name' => $study['industry']],
    'url'           => canonical('case-studies/' . $study['slug'] . '.php'),
    'author'        => ['@type' => 'Organization', 'name' => SITE_NAME],
    'mentions'      => [
        '@type' => 'Organization',
        'name'  => $study['client'],
        'url'   => $study['url'],
    ],
    'keywords'      => implode(', ', array_merge($study['stack'], [$study['industry']])),
];

/* Ten answers per study, in includes/content-case-faqs.php. A case study is
   read by someone deciding whether their own problem is the same problem, and
   the questions they arrive with are always the ones the narrative does not
   answer: what it cost, how long it took, what broke, whether it would work at
   their size. A slug with no entry simply renders no FAQ section. */
$caseFaqs = defined('CASE_FAQS') ? (CASE_FAQS[$study['slug']] ?? []) : [];
$schemaExtra = faq_schema($caseFaqs, $study['client'] . ' case study — frequently asked questions');

require dirname(__DIR__) . '/header.php';
?>

<section class="hero hero--page" style="--accent: <?= e($study['accent']) ?>">
  <div class="shell case-hero">
    <div>
      <a class="btn-link btn-link--back" href="<?= e(url('case-studies.php')) ?>" style="margin-bottom:18px">
        <?= icon('arrow') ?>All case studies
      </a>

      <div data-reveal style="margin-bottom:18px"><?= client_logo($study, 'logo-plate--lg') ?></div>
      <p class="case-industry" data-reveal><?= icon($study['icon']) ?><?= e($study['industry']) ?></p>
      <h1 class="hero-title" data-reveal style="--d:1;font-size:clamp(2rem,4.2vw,3.1rem)"><?= e($study['title']) ?></h1>
      <p class="hero-lead" data-reveal style="--d:2"><?= e($study['headline']) ?> &mdash; <?= e($study['summary']) ?></p>

      <ul class="tag-row" data-reveal style="--d:3">
        <?php foreach ($study['categories'] as $cat): ?>
          <li class="tag tag--cyan"><?= e(CASE_FILTERS[$cat] ?? $cat) ?></li>
        <?php endforeach; ?>
      </ul>
    </div>

    <div class="case-hero-visual" data-reveal style="--d:2">
      <?php /* A photographic hero when assets/img/case-hero/<slug>.jpg exists;
               the drawn app window otherwise. Eager and high priority: it is
               the largest thing above the fold. */ ?>
      <?php $heroRel = 'assets/img/case-hero/' . $study['slug'] . '.jpg'; ?>
      <?php if (is_file(ROOT_PATH . '/' . $heroRel)): ?>
        <figure class="case-hero-photo">
          <img src="<?= e(asset($heroRel)) ?>" width="1536" height="1024"
               alt="<?= e($study['client'] . ' — ' . $study['headline']) ?>"
               fetchpriority="high" decoding="async">
        </figure>
      <?php else: ?>
        <?php component('mock-window', ['study' => $study]); ?>
      <?php endif; ?>
    </div>
  </div>
</section>

<?php /* The screen gallery, when there is one: the Phantom Gallery, full
         width and a full viewport tall, straight after the hero. Keyed by slug
         the same way as the film below — a study gains it the moment
         assets/img/case-gallery/<slug>/ holds images, and every other study
         skips it.

         Captions come from the file names, <group>-<nn>.webp: rider-07.webp
         puts "RIDER APP" in the title slot and "07" where the component shows
         a year. A group with no entry in $galleryTitles is titled from its
         name, so a new study only needs its files named.

         Groups are spread evenly through the sequence rather than dealt
         round-robin. The grid tiles items along a diagonal, so neighbours in
         the list sit side by side on screen — and round-robin over uneven
         groups (Jaumo is 23 / 15 / 2) ends in a long run of one kind. */ ?>
<?php
$galleryDir   = 'assets/img/case-gallery/' . $study['slug'];
$galleryFiles = is_dir(ROOT_PATH . '/' . $galleryDir) ? (glob(ROOT_PATH . '/' . $galleryDir . '/*.webp') ?: []) : [];
if ($galleryFiles !== []):
    $GLOBALS['ithrive_needs_phantom'] = true;
    $galleryTitles = [
        'rider'    => 'Rider App',
        'driver'   => 'Driver App',
        'customer' => 'Customer App',
        'partner'  => 'Delivery Partner',
        'patient'  => 'Patient App',
        'doctor'   => 'Doctor App',
        'store'    => 'Web Store',
        'desktop'  => 'Desktop Site',
        'mobile'   => 'Mobile Site',
        'erp'       => 'ERP Web App',
        'erpmobile' => 'ERP Mobile',
        'app'      => 'Mobile App',
        'platform'  => 'Platform Admin',
        'platformm' => 'Admin on Mobile',
        'admin'    => 'Admin Panel',
        'brand'    => 'Brand',
    ];
    $galleryGroups = [];
    sort($galleryFiles);
    foreach ($galleryFiles as $file) {
        $name = basename($file, '.webp');
        [$group, $num] = array_pad(explode('-', $name, 2), 2, '');
        $galleryGroups[$group][] = [
            'title' => $galleryTitles[$group] ?? ucfirst($group),
            'year'  => $num,
            'src'   => asset($galleryDir . '/' . basename($file)),
        ];
    }
    /* Known groups in $galleryTitles order, anything else after. */
    $galleryOrder = array_values(array_unique(array_merge(
        array_intersect(array_keys($galleryTitles), array_keys($galleryGroups)),
        array_keys($galleryGroups)
    )));
    $galleryRank  = array_flip($galleryOrder);
    $gallerySlots = [];
    foreach ($galleryGroups as $group => $groupItems) {
        foreach ($groupItems as $i => $item) {
            $gallerySlots[] = [($i + 0.5) / count($groupItems), $galleryRank[$group], $item];
        }
    }
    usort($gallerySlots, static fn (array $a, array $b): int => [$a[0], $a[1]] <=> [$b[0], $b[1]]);
    $galleryItems = array_column($gallerySlots, 2);

    $galleryKinds = array_map(
        /* Lower-cased for the running sentence, but acronyms keep their capitals
           so a screen reader says "ERP", not "erp". */
        static fn (string $g): string => implode(' ', array_map(
            static fn (string $w): string => strlen($w) > 1 && ctype_upper($w) ? $w : strtolower($w),
            explode(' ', $galleryTitles[$g] ?? $g)
        )),
        $galleryOrder
    );
    $galleryLast  = array_pop($galleryKinds);
    $galleryKinds = $galleryKinds === [] ? $galleryLast : implode(', ', $galleryKinds) . ' and ' . $galleryLast;
?>
<section class="case-phantom">
  <div class="pg-stage" data-phantom-gallery role="img"
       aria-label="<?= e($study['client'] . ' — ' . count($galleryItems) . ' images: ' . $galleryKinds . '. Drag to explore; click and hold to zoom out.') ?>">
    <script type="application/json"><?= json_encode($galleryItems, JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP | JSON_THROW_ON_ERROR) ?></script>
  </div>
</section>
<?php endif; ?>

<?php /* The product film, when there is one: a dark full-width band, heading
         centred above a frameless video that plays itself muted and on loop,
         the call to action beneath. Keyed by slug, so a study gains its film
         the moment assets/video/case-studies/<slug>.mp4 exists; no content
         edit, and a study without one simply skips the band.
         The markup ships with native controls so the film still plays with
         JavaScript off; case-film.js swaps those for autoplay-in-view plus
         pause and sound buttons. */ ?>
<?php
$filmRel   = 'assets/video/case-studies/' . $study['slug'] . '.mp4';
// The same film as VP9, which Chrome, Edge and Firefox pick first because it is
// the smaller download; Safari skips it and takes the H.264 MP4 underneath.
$webmRel   = 'assets/video/case-studies/' . $study['slug'] . '.webm';
$posterRel = 'assets/img/case-video/' . $study['slug'] . '.jpg';
if (is_file(ROOT_PATH . '/' . $filmRel)):
    $GLOBALS['ithrive_needs_casefilm'] = true;
?>
<section class="case-film" style="--accent: <?= e($study['accent']) ?>" aria-labelledby="case-film-title">
  <div class="shell case-film-head">
    <p class="eyebrow" data-reveal>See It In Action</p>
    <h2 class="section-title" id="case-film-title" data-reveal style="--d:1"><?= e($study['client']) ?>, live</h2>
    <p class="section-lead" data-reveal style="--d:2">A walkthrough of the working product: the screens, the flows and the moments that made the difference.</p>
  </div>

  <div class="case-film-stage" data-reveal style="--d:2">
    <video class="case-film-video" data-case-film controls muted loop playsinline preload="metadata"
           <?= is_file(ROOT_PATH . '/' . $posterRel) ? 'poster="' . e(asset($posterRel)) . '"' : '' ?>
           width="1280" height="720" aria-label="<?= e($study['client']) ?> product walkthrough">
      <?php if (is_file(ROOT_PATH . '/' . $webmRel)): ?>
      <source src="<?= e(asset($webmRel)) ?>" type="video/webm">
      <?php endif; ?>
      <source src="<?= e(asset($filmRel)) ?>" type="video/mp4">
    </video>
    <div class="case-film-controls" hidden>
      <button class="case-film-btn" type="button" data-case-film-play aria-label="Pause video"><?= icon('pause', 'icon case-film-icon-pause') ?><?= icon('play', 'icon case-film-icon-play') ?></button>
      <button class="case-film-btn" type="button" data-case-film-sound aria-label="Turn sound on"><?= icon('volume-x', 'icon case-film-icon-muted') ?><?= icon('volume-2', 'icon case-film-icon-sound') ?></button>
    </div>
  </div>

  <div class="shell case-film-foot" data-reveal>
    <h3>Want a product that works like this?</h3>
    <p>Tell us what you are building. A senior engineer reads every brief and replies with scope, stack and a realistic timeline.</p>
    <button class="btn btn-primary" type="button" data-modal-open>Build something like this<?= icon('arrow') ?></button>
  </div>
</section>
<?php endif; ?>

<section class="section section--flush-top" style="--accent: <?= e($study['accent']) ?>">
  <div class="shell">
    <div class="case-metrics" data-reveal>
      <?php foreach ($study['metrics'] as $metric): ?>
        <div class="case-metric"><b><?= e($metric['value']) ?></b><span><?= e($metric['label']) ?></span></div>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<section class="section section--flush-top" style="--accent: <?= e($study['accent']) ?>">
  <div class="shell split">
    <div class="narrative">
      <article class="narrative-block" data-reveal>
        <h2><?= icon('target') ?>The Challenge</h2>
        <p><?= e($study['challenge']) ?></p>
      </article>

      <article class="narrative-block" data-reveal style="--d:1">
        <h2><?= icon('code') ?>The iThrive Solution</h2>
        <p><?= e($study['solution']) ?></p>
      </article>

      <article class="narrative-block" data-reveal style="--d:2">
        <h2><?= icon('trending-up') ?>Value Delivered</h2>
        <p><?= e($study['value']) ?></p>
      </article>
    </div>

    <aside class="detail-aside">
      <h2>Project facts</h2>
      <dl class="detail-meta">
        <div><dt>Client</dt><dd><?= e($study['client']) ?></dd></div>
        <div><dt>Industry</dt><dd><?= e($study['industry']) ?></dd></div>
        <div>
          <dt>Client site</dt>
          <dd><a href="<?= e($study['url']) ?>" target="_blank" rel="noopener noreferrer">
            <?= icon('external') ?><?= e(parse_url($study['url'], PHP_URL_HOST) ?: $study['url']) ?>
          </a></dd>
        </div>
        <div><dt>Delivered</dt><dd><?= e(implode(', ', array_map(static fn (string $c): string => CASE_FILTERS[$c] ?? $c, $study['categories']))) ?></dd></div>
      </dl>

      <h2>Key screens</h2>
      <ul class="check-list" style="margin-top:0">
        <?php foreach ($study['screens'] as $screen): ?>
          <li><span class="check-dot"><?= icon('check') ?></span><?= e($screen) ?></li>
        <?php endforeach; ?>
      </ul>

      <div style="margin-top:24px">
        <button class="btn btn-primary btn-block" type="button" data-modal-open>Build something like this<?= icon('arrow') ?></button>
      </div>
    </aside>
  </div>
</section>

<section class="section section--panel" style="--accent: <?= e($study['accent']) ?>">
  <div class="shell">
    <?php component('section-head', [
        'eyebrow' => 'Inside The Build',
        'title'   => 'What we actually engineered',
        'lead'    => 'Six of the capabilities that made the difference, and why each one was there.',
    ]); ?>

    <div class="grid grid-3">
      <?php foreach ($study['features'] as $i => $feature): ?>
        <?php component('feature-card', ['item' => $feature, 'index' => $i % 3]); ?>
      <?php endforeach; ?>
    </div>

    <div class="section-foot" data-reveal>
      <ul class="tag-row" style="justify-content:center">
        <?php foreach ($study['stack'] as $tag): ?><li class="tag tag--cyan"><?= e($tag) ?></li><?php endforeach; ?>
      </ul>
    </div>
  </div>
</section>

<section class="section">
  <div class="shell">
    <?php component('section-head', [
        'eyebrow' => 'More Work',
        'title'   => 'Other platforms we have shipped',
    ]); ?>

    <div class="case-grid">
      <?php
      $others = array_values(array_filter(
          CASE_STUDIES,
          static fn (array $s): bool => $s['slug'] !== $study['slug']
              && array_intersect($s['categories'], $study['categories']) !== []
      ));
      if (count($others) < 2) {
          $others = array_values(array_filter(
              CASE_STUDIES,
              static fn (array $s): bool => $s['slug'] !== $study['slug']
          ));
      }
      foreach (array_slice($others, 0, 2) as $i => $other) {
          component('case-study-card', ['study' => $other, 'index' => $i]);
      }
      ?>
    </div>

    <div class="section-foot" data-reveal>
      <a class="btn btn-ghost" href="<?= e(url('case-studies.php')) ?>">All <?= count(CASE_STUDIES) ?> case studies<?= icon('arrow') ?></a>
    </div>
  </div>
</section>

<?php
component('faq-section', [
    'faqs'    => $caseFaqs,
    'eyebrow' => 'Questions',
    'title'   => 'What people ask about this project',
    'lead'    => 'Scope, cost, timeline and what we would do differently — the ten that come up when someone recognises their own problem in this one.',
]);

component('cta', ['cta' => [
    'eyebrow'   => 'Start Your Project',
    'title'     => 'Have a version of this problem?',
    'body'      => 'Most of what we build starts with someone describing a manual process they have stopped noticing. Send us yours.',
    'primary'   => ['label' => 'Start Your Project', 'href' => 'contact.php'],
    'secondary' => ['label' => 'See our services', 'href' => 'services.php'],
]]);

require dirname(__DIR__) . '/footer.php';
