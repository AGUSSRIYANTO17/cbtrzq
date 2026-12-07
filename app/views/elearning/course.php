<?php
$byTopic = [];
foreach ($items as $it) $byTopic[(int) ($it['topic_id'] ?? 0)][] = $it;
$totalDone = count(array_filter($done)); $total = count($items); $pct = $total ? (int) round($totalDone * 100 / $total) : 0;
$renderItems = function (array $list) use ($manage, $types, $done): void { ?>
  <?php if (!$list): ?><div class="list-group-item text-secondary small">Belum ada materi.</div><?php endif; ?>
  <?php foreach ($list as $it): [$label, $icon] = $types[$it['item_type']]; $isDone = $done[(int) $it['id']] ?? false; ?>
  <div class="list-group-item d-flex flex-wrap align-items-center gap-2">
    <i class="bi <?= $icon ?> fs-5 text-primary"></i>
    <a class="flex-grow-1 text-decoration-none fw-semibold" href="<?= url('elearning/items/' . $it['id']) ?>"><?= e($it['title']) ?>
      <span class="badge text-bg-light fw-normal"><?= e($label) ?></span>
      <?php if ($it['item_type'] === 'assignment' && $it['due_at']): ?><span class="badge text-bg-warning fw-normal">Batas <?= e(local_dt($it['due_at'])) ?></span><?php endif; ?>
      <?php if (!empty($it['available_from']) && $it['available_from'] > utcnow()): ?><span class="badge text-bg-info fw-normal"><i class="bi bi-lock"></i> Dibuka <?= e(local_dt($it['available_from'])) ?></span><?php endif; ?>
      <?php if ($manage && !(int) $it['published']): ?><span class="badge text-bg-secondary fw-normal">Disembunyikan</span><?php endif; ?></a>
    <?php if (!$manage): ?>
      <?= $isDone ? '<span class="text-success"><i class="bi bi-check-circle-fill"></i> Selesai</span>' : '<span class="text-secondary"><i class="bi bi-circle"></i></span>' ?>
    <?php else: ?>
      <div class="btn-group btn-group-sm">
        <?php foreach (['up' => 'bi-arrow-up', 'down' => 'bi-arrow-down'] as $dir => $ic): ?>
        <form method="post" action="<?= url('elearning/items/' . $it['id'] . '/move') ?>"><?= Csrf::field() ?><input type="hidden" name="dir" value="<?= $dir ?>"><button class="btn btn-outline-secondary" title="Pindah"><i class="bi <?= $ic ?>"></i></button></form>
        <?php endforeach; ?>
        <?php if ($it['item_type'] === 'assignment'): ?><a class="btn btn-outline-primary" href="<?= url('elearning/items/' . $it['id'] . '/submissions') ?>" title="Pengumpulan"><i class="bi bi-inbox"></i></a><?php endif; ?>
        <form method="post" action="<?= url('elearning/items/' . $it['id'] . '/toggle') ?>"><?= Csrf::field() ?><button class="btn btn-outline-secondary" title="Tampil/sembunyikan"><i class="bi bi-eye<?= (int) $it['published'] ? '' : '-slash' ?>"></i></button></form>
        <a class="btn btn-outline-primary" href="<?= url('elearning/items/' . $it['id'] . '/edit') ?>" title="Ubah"><i class="bi bi-pencil"></i></a>
        <form method="post" action="<?= url('elearning/items/' . $it['id'] . '/delete') ?>" onsubmit="return confirm('Hapus materi ini beserta pengumpulan tugasnya?')"><?= Csrf::field() ?><button class="btn btn-outline-danger" title="Hapus"><i class="bi bi-trash"></i></button></form>
      </div>
    <?php endif; ?>
  </div>
  <?php endforeach;
}; ?>
<div class="d-flex flex-wrap justify-content-between align-items-start gap-2 mb-3">
  <div>
    <a class="small text-decoration-none" href="<?= url('elearning') ?>"><i class="bi bi-arrow-left"></i> E-Learning</a>
    <h1 class="page-title mb-1"><?= e($course['title']) ?></h1>
    <div class="text-secondary small"><span class="badge text-bg-primary"><?= e($course['subject_name']) ?></span> <?= e($course['teacher_name']) ?><?php if ($manage): ?> • Kelas: <?= e(implode(', ', $class_names)) ?> •
      <span class="badge text-bg-<?= $course['status'] === 'published' ? 'success' : 'secondary' ?>"><?= $course['status'] === 'published' ? 'Terbit' : 'Draf' ?></span><?php endif; ?></div>
  </div>
  <?php if ($manage): ?>
  <div class="d-flex flex-wrap gap-2">
    <a class="btn btn-outline-primary" href="<?= url('elearning/' . $course['id'] . '/progress') ?>"><i class="bi bi-graph-up"></i> Progres Siswa</a>
    <a class="btn btn-outline-primary" href="<?= url('elearning/' . $course['id'] . '/attendance') ?>"><i class="bi bi-calendar-check"></i> Presensi</a>
    <a class="btn btn-outline-primary" href="<?= url('elearning/' . $course['id'] . '/grades') ?>"><i class="bi bi-table"></i> Rekap Nilai</a>
    <a class="btn btn-outline-secondary" href="<?= url('elearning/' . $course['id'] . '/edit') ?>"><i class="bi bi-gear"></i> Pengaturan</a>
    <form method="post" action="<?= url('elearning/' . $course['id'] . '/publish') ?>"><?= Csrf::field() ?><button class="btn btn-<?= $course['status'] === 'published' ? 'outline-warning' : 'success' ?>"><?= $course['status'] === 'published' ? 'Jadikan Draf' : 'Terbitkan' ?></button></form>
    <form method="post" action="<?= url('elearning/' . $course['id'] . '/delete') ?>" onsubmit="return confirm('Hapus seluruh kelas belajar ini?')"><?= Csrf::field() ?><button class="btn btn-outline-danger"><i class="bi bi-trash"></i></button></form>
  </div>
  <?php endif; ?>
</div>
<?php if (!$manage): ?><div class="d-flex gap-2 mb-3">
  <a class="btn btn-sm btn-outline-primary" href="<?= url('elearning/' . $course['id'] . '/attendance') ?>"><i class="bi bi-calendar-check"></i> Presensi Saya</a>
  <a class="btn btn-sm btn-outline-primary" href="<?= url('elearning/' . $course['id'] . '/grades') ?>"><i class="bi bi-table"></i> Nilai Saya</a></div><?php endif; ?>
<?php if (!empty($announcements) || $manage): ?>
<div class="card shadow-soft mb-3 border-warning"><div class="card-header bg-warning-subtle fw-semibold"><i class="bi bi-megaphone"></i> Pengumuman</div><div class="list-group list-group-flush">
  <?php foreach ($announcements as $a): ?>
  <div class="list-group-item"><div class="d-flex justify-content-between gap-2"><strong><?= $a['pinned'] ? '<i class="bi bi-pin-angle-fill text-danger"></i> ' : '' ?><?= e($a['title']) ?></strong>
    <span class="small text-secondary text-nowrap"><?= e(local_dt($a['created_at'])) ?> • <?= e($a['full_name']) ?>
      <?php if ($manage): ?><form class="d-inline" method="post" action="<?= url('elearning/announcements/' . $a['id'] . '/delete') ?>" onsubmit="return confirm('Hapus pengumuman?')"><?= Csrf::field() ?><button class="btn btn-link btn-sm p-0 text-danger"><i class="bi bi-trash"></i></button></form><?php endif; ?></span></div>
    <?php if ($a['body']): ?><div class="small question-rich-content"><?= nl2br(e($a['body'])) ?></div><?php endif; ?></div>
  <?php endforeach; ?>
  <?php if (!$announcements): ?><div class="list-group-item small text-secondary">Belum ada pengumuman.</div><?php endif; ?>
  <?php if ($manage): ?><form class="list-group-item row g-2 m-0" method="post" action="<?= url('elearning/' . $course['id'] . '/announcements') ?>"><?= Csrf::field() ?>
    <div class="col-md-4"><input class="form-control form-control-sm" name="title" placeholder="Judul pengumuman" maxlength="200" required></div>
    <div class="col-md-5"><input class="form-control form-control-sm" name="body" placeholder="Isi singkat (opsional)" maxlength="5000"></div>
    <div class="col-md-1 d-flex align-items-center"><label class="form-check small"><input class="form-check-input" type="checkbox" name="pinned" value="1"> Sematkan</label></div>
    <div class="col-md-2"><button class="btn btn-sm btn-warning w-100">Terbitkan</button></div></form><?php endif; ?>
</div></div>
<?php endif; ?>
<?php if ($course['description']): ?><p class="text-secondary"><?= nl2br(e($course['description'])) ?></p><?php endif; ?>
<?php if (!$manage): ?>
<div class="card shadow-soft mb-3"><div class="card-body py-2">
  <div class="d-flex justify-content-between small mb-1"><strong>Progres belajar</strong><span><?= $totalDone ?>/<?= $total ?> materi selesai (<?= $pct ?>%)</span></div>
  <div class="progress" style="height:10px"><div class="progress-bar bg-success" style="width:<?= $pct ?>%"></div></div>
</div></div>
<?php endif; ?>

<?php if ($manage): ?>
<form method="post" action="<?= url('elearning/' . $course['id'] . '/topics') ?>" class="input-group mb-3">
  <?= Csrf::field() ?><input class="form-control" name="title" placeholder="Nama topik / pertemuan baru, mis. Pertemuan 1: Bilangan Bulat" required maxlength="200">
  <button class="btn btn-outline-primary"><i class="bi bi-plus-lg"></i> Tambah Topik</button>
  <a class="btn btn-primary" href="<?= url('elearning/' . $course['id'] . '/items/new') ?>"><i class="bi bi-file-earmark-plus"></i> Materi Baru</a>
</form>
<?php endif; ?>

<?php if (!empty($byTopic[0]) || ($manage && empty($topics))): ?>
<div class="card shadow-soft mb-3"><div class="card-header fw-semibold">Umum</div><div class="list-group list-group-flush"><?php $renderItems($byTopic[0] ?? []); ?></div></div>
<?php endif; ?>
<?php foreach ($topics as $t): $list = $byTopic[(int) $t['id']] ?? []; if (!$manage && !$list) continue; ?>
<div class="card shadow-soft mb-3">
  <div class="card-header d-flex flex-wrap justify-content-between align-items-center gap-2">
    <?php if ($manage): ?>
    <form method="post" action="<?= url('elearning/topics/' . $t['id'] . '/edit') ?>" class="d-flex gap-1 flex-grow-1"><?= Csrf::field() ?>
      <input class="form-control form-control-sm fw-semibold" name="title" value="<?= e($t['title']) ?>" maxlength="200"><button class="btn btn-sm btn-outline-secondary" title="Simpan nama"><i class="bi bi-check2"></i></button></form>
    <div class="btn-group btn-group-sm">
      <?php foreach (['up' => 'bi-arrow-up', 'down' => 'bi-arrow-down'] as $dir => $ic): ?>
      <form method="post" action="<?= url('elearning/topics/' . $t['id'] . '/move') ?>"><?= Csrf::field() ?><input type="hidden" name="dir" value="<?= $dir ?>"><button class="btn btn-outline-secondary"><i class="bi <?= $ic ?>"></i></button></form>
      <?php endforeach; ?>
      <a class="btn btn-outline-primary" href="<?= url('elearning/' . $course['id'] . '/items/new?topic=' . $t['id']) ?>"><i class="bi bi-plus-lg"></i> Materi</a>
      <form method="post" action="<?= url('elearning/topics/' . $t['id'] . '/delete') ?>" onsubmit="return confirm('Hapus topik? Materinya dipindah ke Umum.')"><?= Csrf::field() ?><button class="btn btn-outline-danger"><i class="bi bi-trash"></i></button></form>
    </div>
    <?php else: ?><span class="fw-semibold"><?= e($t['title']) ?></span><?php endif; ?>
  </div>
  <div class="list-group list-group-flush"><?php $renderItems($list); ?></div>
</div>
<?php endforeach; ?>
<?php if (!$manage && !$items): ?><div class="alert alert-info">Belum ada materi yang diterbitkan.</div><?php endif; ?>
