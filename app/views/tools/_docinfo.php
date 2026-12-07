<table class="doc-info">
<?php foreach ($rows as [$k, $v]): if ($v === '' || $v === null) continue; ?>
<tr><td class="k"><?= e($k) ?></td><td class="c">:</td><td><?= e((string) $v) ?></td></tr>
<?php endforeach; ?>
</table>
