<div class="cast-table-wrap">
  <table class="cast-table">
    <thead><tr><th scope="col">Actor</th><th scope="col">Character</th></tr></thead>
    <tbody>
      <?php foreach ($cast as $c): ?>
      <tr><td><strong><?= e($c['name']) ?></strong></td><td><?= $c['character_name'] ? e($c['character_name']) : '<span class="muted">—</span>' ?></td></tr>
      <?php endforeach; ?>
    </tbody>
  </table>
</div>
