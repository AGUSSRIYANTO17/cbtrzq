<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
  <h1 class="page-title mb-0"><i class="bi bi-mortarboard-fill text-primary"></i> E-Learning</h1>
  <?php if ($manage): ?><div class="d-flex gap-2"><a class="btn btn-outline-primary" href="<?= url('elearning/paket') ?>"><i class="bi bi-box-seam"></i> Paket Materi Siap Pakai</a>
    <a class="btn btn-primary" href="<?= url('elearning/new') ?>"><i class="bi bi-plus-lg"></i> Kelas Belajar Baru</a></div><?php endif; ?>
</div>
<?php if (empty($courses)): ?>
  <div class="alert alert-info"><?= $manage ? 'Belum ada kelas belajar. Klik "Kelas Belajar Baru" untuk membuat materi pembelajaran bagi kelas Anda.' : 'Belum ada materi pembelajaran untuk kelas Anda.' ?></div>
<?php endif; ?>
<div class="row g-4">
<?php foreach ($courses as $c): ?>
  <div class="col-md-6 col-xl-4">
    <div class="card shadow-soft h-100">
      <div class="card-body d-flex flex-column">
        <div class="d-flex justify-content-between gap-2 mb-2">
          <span class="badge text-bg-primary"><?= e($c['subject_name']) ?></span>
          <?php if ($manage): ?><span class="badge text-bg-<?= $c['status'] === 'published' ? 'success' : 'secondary' ?>"><?= $c['status'] === 'published' ? 'Terbit' : 'Draf' ?></span><?php endif; ?>
        </div>
        <h2 class="h5"><?= e($c['title']) ?></h2>
        <p class="text-secondary small mb-2"><?= e(mb_strimwidth((string) $c['description'], 0, 120, '…')) ?></p>
        <div class="small text-secondary mb-3">
          <i class="bi bi-person"></i> <?= e($c['teacher_name']) ?><br>
          <?php if ($manage): ?><i class="bi bi-building"></i> <?= e((string) $c['class_names']) ?><br><?php endif; ?>
          <i class="bi bi-collection"></i> <?= (int) $c['item_count'] ?> materi
        </div>
        <?php if (!$manage): $pr = $progress[$c['id']]; $pct = $pr['total'] ? (int) round($pr['done'] * 100 / $pr['total']) : 0; ?>
          <div class="progress mb-1" style="height:8px"><div class="progress-bar bg-success" style="width:<?= $pct ?>%"></div></div>
          <div class="small text-secondary mb-3"><?= $pr['done'] ?>/<?= $pr['total'] ?> selesai (<?= $pct ?>%)</div>
        <?php endif; ?>
        <a class="btn btn-<?= $manage ? 'outline-primary' : 'primary' ?> mt-auto" href="<?= url('elearning/' . $c['id']) ?>"><?= $manage ? 'Kelola' : 'Mulai Belajar' ?></a>
      </div>
    </div>
  </div>
<?php endforeach; ?>
</div>
