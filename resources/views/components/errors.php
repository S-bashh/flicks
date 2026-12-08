<?php /** @var string[] $errors */ if (!empty($errors)): ?>
<div class="flash flash--error" role="alert"><ul class="errlist"><?php foreach ($errors as $m): ?><li><?= e($m) ?></li><?php endforeach; ?></ul></div>
<?php endif; ?>
