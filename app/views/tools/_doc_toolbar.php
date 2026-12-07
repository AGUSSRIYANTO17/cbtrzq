<?php /** $exam, $extra (html string of extra controls) */ ?>
<div class="doc-toolbar no-print"><div class="container-fluid py-2 d-flex flex-wrap gap-2 align-items-center">
  <a class="btn btn-sm btn-outline-secondary" href="<?= url('guru/exams/' . $exam['id'] . '/participants') ?>"><i class="bi bi-arrow-left"></i> Kembali</a>
  <strong class="me-2"><?= e($title) ?></strong>
  <?= $extra ?? '' ?>
  <div class="ms-auto d-flex gap-2"><?= $actions ?? '' ?><button class="btn btn-sm btn-primary" onclick="window.print()"><i class="bi bi-printer"></i> Cetak / PDF</button></div>
</div></div>
