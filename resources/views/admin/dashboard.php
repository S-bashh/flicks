<?php /** @var array $totals, $clicks, $recent @var array|null $activity */
$max = max(1, max($clicks)); $n = count($clicks); $w = 560; $h = 150; $bw = $w / $n; ?>
<h1 class="page__title">Dashboard</h1>
<?php if (!empty($inbox) && ($inbox['removals'] > 0 || $inbox['messages'] > 0)): ?>
<div class="flash flash--warning"><strong>Needs attention:</strong>
  <?php if ($inbox['removals'] > 0): ?><a class="link link--inline" href="<?= e(base_url('admin/inbox?tab=removal')) ?>"><?= (int) $inbox['removals'] ?> open content-removal request<?= $inbox['removals'] === 1 ? '' : 's' ?></a><?php endif; ?>
  <?php if ($inbox['messages'] > 0): ?> <a class="link link--inline" href="<?= e(base_url('admin/inbox?tab=messages')) ?>"><?= (int) $inbox['messages'] ?> new message<?= $inbox['messages'] === 1 ? '' : 's' ?></a><?php endif; ?></div>
<?php endif; ?>
<?php if (!empty($health)): $warns = count(array_filter($health, static fn ($h) => $h[0] === 'warn')); ?>
<details class="panel"<?= $warns ? ' open' : '' ?>><summary><strong>System checks</strong> <span class="badge badge--<?= $warns ? 'draft' : 'published' ?>"><?= $warns ? $warns . ' to review' : 'all good' ?></span></summary>
  <ul class="plain" style="margin-top:var(--s2)"><?php foreach ($health as [$lvl, $label, $hint]): ?>
    <li><span aria-hidden="true"><?= $lvl === 'ok' ? '✓' : ($lvl === 'warn' ? '⚠' : 'ℹ') ?></span> <span class="sr"><?= $lvl === 'ok' ? 'OK:' : ($lvl === 'warn' ? 'Warning:' : 'Info:') ?></span>
      <strong><?= e($label) ?></strong><?php if ($lvl !== 'ok' && $hint): ?> <span class="muted">— <?= e($hint) ?></span><?php endif; ?></li>
  <?php endforeach; ?></ul></details>
<?php endif; ?>
<div class="stats">
  <?php foreach ([['Movies', $totals['movies']], ['TV shows', $totals['shows']], ['Episodes', $totals['episodes']], ['Registered users', $totals['users']], ['Download sources', $totals['links']], ['Outbound link clicks', $totals['clicks']]] as [$label, $val]): ?>
    <div class="stat"><span class="stat__n"><?= number_format((int) $val) ?></span><span class="stat__l"><?= e($label) ?></span></div>
  <?php endforeach; ?>
</div>
<section class="panel">
  <h2>Outbound link clicks, last 14 days</h2>
  <p class="muted">A click means a visitor continued to an external site. It does not confirm a download.</p>
  <svg class="chart" viewBox="0 0 <?= $w ?> <?= $h + 22 ?>" role="img" aria-label="Bar chart of outbound link clicks per day for the last 14 days. Total <?= array_sum($clicks) ?>.">
    <?php $i = 0; foreach ($clicks as $d => $c): $bh = $c > 0 ? max(3, ($c / $max) * ($h - 16)) : 1; $x = $i * $bw + 4; ?>
      <rect x="<?= round($x, 1) ?>" y="<?= round($h - $bh, 1) ?>" width="<?= round($bw - 8, 1) ?>" height="<?= round($bh, 1) ?>" rx="3" class="chart__bar"><title><?= e(date('j M', strtotime($d))) ?>: <?= (int) $c ?></title></rect>
      <?php if ($c > 0): ?><text x="<?= round($x + ($bw - 8) / 2, 1) ?>" y="<?= round($h - $bh - 4, 1) ?>" text-anchor="middle" class="chart__v"><?= (int) $c ?></text><?php endif; ?>
      <?php if ($i === 0 || $i === $n - 1 || $i === intdiv($n, 2)): ?><text x="<?= round($x + ($bw - 8) / 2, 1) ?>" y="<?= $h + 16 ?>" text-anchor="middle" class="chart__x"><?= e(date('j M', strtotime($d))) ?></text><?php endif; ?>
    <?php $i++; endforeach; ?>
  </svg>
</section>
<div class="cols">
  <section class="panel"><h2>Recently added</h2>
    <?php if (!$recent): ?><p class="empty">No content yet.</p><?php else: ?>
    <ul class="plain"><?php foreach ($recent as $r): ?>
      <li><a href="<?= e(base_url(($r['kind'] === 'movie' ? 'admin/movies/' : 'admin/tv-shows/') . $r['id'] . '/edit')) ?>"><?= e($r['title']) ?></a>
        <span class="badge badge--<?= e($r['status']) ?>"><?= e($r['status']) ?></span> <span class="muted"><?= $r['kind'] === 'movie' ? 'Movie' : 'TV' ?></span></li>
    <?php endforeach; ?></ul><?php endif; ?>
  </section>
  <?php if ($activity !== null): ?>
  <section class="panel"><h2>Recent activity</h2>
    <?php if (!$activity): ?><p class="empty">Nothing logged yet.</p><?php else: ?>
    <ul class="plain"><?php foreach ($activity as $a): ?>
      <li><code><?= e($a['action']) ?></code> <span class="muted">by <?= e($a['username'] ?? 'guest') ?> · <?= e(date('j M H:i', strtotime($a['created_at']))) ?></span></li>
    <?php endforeach; ?></ul><?php endif; ?>
  </section>
  <?php endif; ?>
</div>
