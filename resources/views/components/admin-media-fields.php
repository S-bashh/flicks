<?php /** @var array $form, $genres */ $v = static fn (string $k) => $form[$k] ?? ''; ?>
  <fieldset class="field span2 checks"><legend>Genres</legend>
    <?php foreach ($genres as $g): ?><label class="check"><input type="checkbox" name="genres[]" value="<?= (int) $g['id'] ?>"<?= in_array((int) $g['id'], array_map('intval', $form['genre_ids'] ?? []), true) ? ' checked' : '' ?>> <?= e($g['name']) ?></label><?php endforeach; ?>
    <?php if (!$genres): ?><span class="muted">No genres yet. <a class="link link--inline" href="<?= e(base_url('admin/genres')) ?>">Add genres</a></span><?php endif; ?>
  </fieldset>
  <div class="field span2"><label for="cast">Cast (one per line: Name | Character)</label><textarea id="cast" name="cast" rows="5" maxlength="6000"><?= e($form['cast_text'] ?? '') ?></textarea></div>

  <?php foreach (['poster' => 'Poster', 'backdrop' => 'Backdrop'] as $k => $label): $cur = $v($k . '_path'); $local = $cur && str_starts_with((string) $cur, 'uploads/'); ?>
  <div class="field span2 imgfield"><label for="<?= $k ?>"><?= $label ?></label>
    <?php if ($cur && image_url($cur, 'w185')): ?><img class="imgfield__thumb" src="<?= e(image_url($cur, 'w185')) ?>" alt="Current <?= e(strtolower($label)) ?>" width="<?= $k === 'poster' ? 80 : 160 ?>"><?php endif; ?>
    <input id="<?= $k ?>" type="file" name="<?= $k ?>" accept="image/jpeg,image/png,image/webp">
    <input type="text" name="<?= $k ?>_path" value="<?= e($local ? '' : (string) $cur) ?>" placeholder="…or a TMDB path (/abc.jpg) or https:// image URL" aria-label="<?= $label ?> path or URL" maxlength="255">
    <?php if ($cur): ?><label class="check"><input type="checkbox" name="remove_<?= $k ?>" value="1"> Remove current <?= strtolower($label) ?></label><?php endif; ?>
  </div>
  <?php endforeach; ?>
