<?php /** @var array $result @var array $query @var string $route */
if ($result['pages'] > 1):
  $cur = $result['page']; $last = $result['pages'];
  $href = static fn (int $n) => base_url($route) . '?' . http_build_query($n > 1 ? $query + ['page' => $n] : $query);
  $from = max(1, $cur - 2); $to = min($last, $cur + 2); ?>
<nav class="pager" aria-label="Pagination">
  <?php if ($cur > 1): ?><a href="<?= e($href($cur - 1)) ?>" rel="prev">Previous</a><?php endif; ?>
  <?php for ($n = $from; $n <= $to; $n++): ?>
    <a href="<?= e($href($n)) ?>"<?= $n === $cur ? ' aria-current="page" class="is-cur"' : '' ?>><?= $n ?></a>
  <?php endfor; ?>
  <?php if ($cur < $last): ?><a href="<?= e($href($cur + 1)) ?>" rel="next">Next</a><?php endif; ?>
</nav>
<?php endif; ?>
