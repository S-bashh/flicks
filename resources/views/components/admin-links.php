<?php /** @var array $links @var string $linkType @var int $parentId @var string|null $anchor @var bool|null $compact */
$uid = $anchor ?? 'links';
$field = static function (string $name, string $label, string $val = '', string $extra = '') { return '<div class="field"><label>' . e($label) . '<input name="' . e($name) . '" value="' . e($val) . '" ' . $extra . '></label></div>'; }; ?>
<section class="<?= !empty($compact) ? 'lk-wrap' : 'panel' ?>" id="<?= e($uid) ?>">
  <?= !empty($compact) ? '<h4>Download sources</h4>' : '<h2>Download sources</h2>' ?>
  <p class="muted">External http(s) URLs only. Visitors never see the real URL; they are sent through a confirmation page. Clicks are counted, not downloads.</p>
  <?php if (!$links): ?><p class="empty">No sources yet.</p><?php endif; ?>
  <?php foreach ($links as $l): ?>
  <div class="lk <?= $l['is_active'] ? '' : 'lk--off' ?>">
    <div class="lk__sum">
      <strong><?= e($l['resolution']) ?></strong> <span class="muted"><?= e(implode(' · ', array_filter([$l['source_name'], $l['file_size'], $l['file_format']]))) ?></span>
      <span class="badge badge--<?= $l['is_active'] ? 'published' : 'draft' ?>"><?= $l['is_active'] ? 'active' : 'disabled' ?></span>
      <span class="muted"><?= (int) $l['click_count'] ?> clicks · <?= e(\App\Services\UrlValidator::host($l['url'])) ?></span>
    </div>
    <div class="lk__act">
      <form method="post" action="<?= e(base_url("admin/links/$linkType/{$l['id']}/toggle")) ?>"><?= csrf_field() ?><button class="btn btn--ghost btn--sm" type="submit"><?= $l['is_active'] ? 'Disable' : 'Enable' ?></button></form>
      <form method="post" action="<?= e(base_url("admin/links/$linkType/{$l['id']}/delete")) ?>" data-confirm="Delete this download source?"><?= csrf_field() ?><button class="btn btn--ghost btn--sm" type="submit">Delete</button></form>
    </div>
    <details class="lk__edit"><summary>Edit / update broken link</summary>
      <form class="form formgrid" method="post" action="<?= e(base_url("admin/links/$linkType/{$l['id']}/update")) ?>"><?= csrf_field() ?>
        <div class="field span2"><label>URL<input type="url" name="url" value="<?= e($l['url']) ?>" required maxlength="2048"></label></div>
        <?= $field('resolution', 'Resolution', $l['resolution'], 'required maxlength="20"') ?>
        <?= $field('source_name', 'Source name', $l['source_name'], 'required maxlength="80"') ?>
        <?= $field('file_size', 'File size', (string) $l['file_size'], 'maxlength="20" placeholder="1.8 GB"') ?>
        <?= $field('file_format', 'Format', (string) $l['file_format'], 'maxlength="10" placeholder="MKV"') ?>
        <label class="check span2"><input type="checkbox" name="is_active" value="1"<?= $l['is_active'] ? ' checked' : '' ?>> Active (visible to visitors)</label>
        <label class="check span2"><input type="checkbox" name="rights_attested" value="1" required> I confirm I am authorised to distribute this content</label>
        <div class="span2"><button class="btn btn--sm" type="submit">Save source</button></div>
      </form>
    </details>
  </div>
  <?php endforeach; ?>
  <?= !empty($compact) ? '<h5>Add a source</h5>' : '<h3>Add a source</h3>' ?>
  <form class="form formgrid" method="post" action="<?= e(base_url("admin/links/$linkType/$parentId/add")) ?>"><?= csrf_field() ?>
    <div class="field span2"><label for="<?= e($uid) ?>-url">URL *</label><input id="<?= e($uid) ?>-url" type="url" name="url" required maxlength="2048" placeholder="https://"></div>
    <div class="field"><label for="<?= e($uid) ?>-res">Resolution *</label><input id="<?= e($uid) ?>-res" name="resolution" required maxlength="20" placeholder="1080p"></div>
    <div class="field"><label for="<?= e($uid) ?>-src">Source name *</label><input id="<?= e($uid) ?>-src" name="source_name" required maxlength="80"></div>
    <div class="field"><label for="<?= e($uid) ?>-size">File size</label><input id="<?= e($uid) ?>-size" name="file_size" maxlength="20" placeholder="1.8 GB"></div>
    <div class="field"><label for="<?= e($uid) ?>-fmt">Format</label><input id="<?= e($uid) ?>-fmt" name="file_format" maxlength="10" placeholder="MKV"></div>
    <label class="check span2"><input type="checkbox" name="is_active" value="1" checked> Active</label>
    <label class="check span2"><input type="checkbox" name="rights_attested" value="1" required> I confirm I am authorised to distribute this content</label>
    <div class="span2"><button class="btn" type="submit">Add source</button></div>
  </form>
</section>
