<?php
[$typeLabel, $typeIcon] = $types[$item['item_type']];
$render = function (?string $c): string {
    $c = (string) $c;
    return str_contains($c, '<') ? RichText::sanitize($c) : nl2br(e($c));
};
$due = $item['due_at'] ? new DateTime($item['due_at'], new DateTimeZone('UTC')) : null;
$late = $due && $submission && new DateTime($submission['submitted_at'], new DateTimeZone('UTC')) > $due;
$ext = strtolower(pathinfo((string) $item['file_filename'], PATHINFO_EXTENSION));
$fileUrl = url('elearning/file/' . $item['id']);
?>
<a class="small text-decoration-none" href="<?= url('elearning/' . $course['id']) ?>"><i class="bi bi-arrow-left"></i> <?= e($course['title']) ?></a>
<div class="d-flex flex-wrap justify-content-between align-items-start gap-2 mb-3">
  <h1 class="page-title mb-0"><i class="bi <?= $typeIcon ?> text-primary"></i> <?= e($item['title']) ?></h1>
  <div class="d-flex gap-2 align-items-center">
    <span class="badge text-bg-light"><?= e($typeLabel) ?></span>
    <?php if (!$manage): ?><?= $done ? '<span class="badge text-bg-success"><i class="bi bi-check-circle"></i> Selesai</span>' : '' ?><?php endif; ?>
    <?php if ($manage): ?><a class="btn btn-sm btn-outline-primary" href="<?= url('elearning/items/' . $item['id'] . '/edit') ?>"><i class="bi bi-pencil"></i> Ubah</a>
      <?php if ($item['item_type'] === 'assignment'): ?><a class="btn btn-sm btn-primary" href="<?= url('elearning/items/' . $item['id'] . '/submissions') ?>"><i class="bi bi-inbox"></i> Pengumpulan</a><?php endif; ?><?php endif; ?>
  </div>
</div>
<div class="card shadow-soft mb-3"><div class="card-body">
  <?php if ($item['item_type'] === 'video'): ?>
    <?php if ($item['file_filename']): ?>
      <video class="w-100 rounded bg-dark mb-3" controls preload="metadata" style="max-height:70vh"><source src="<?= e($fileUrl) ?>" type="video/<?= $ext === 'webm' ? 'webm' : 'mp4' ?>">Peramban Anda tidak mendukung pemutar video.</video>
    <?php elseif ($embed): ?>
      <div class="ratio ratio-16x9 mb-3"><iframe src="<?= e($embed) ?>" allowfullscreen loading="lazy" referrerpolicy="strict-origin-when-cross-origin" title="<?= e($item['title']) ?>"></iframe></div>
    <?php elseif ($item['url']): ?>
      <a class="btn btn-primary mb-3" target="_blank" rel="noopener" href="<?= e($item['url']) ?>"><i class="bi bi-box-arrow-up-right"></i> Buka Video</a>
    <?php endif; ?>
  <?php elseif ($item['item_type'] === 'file' && $item['file_filename']): ?>
    <div class="d-flex align-items-center gap-3 border rounded p-3 mb-3">
      <i class="bi bi-file-earmark-arrow-down fs-1 text-primary"></i>
      <div class="flex-grow-1"><div class="fw-semibold"><?= e($item['file_original']) ?></div><div class="small text-secondary"><?= strtoupper($ext) ?></div></div>
      <?php if (in_array($ext, ['pdf', 'jpg', 'jpeg', 'png', 'gif', 'webp'], true)): ?><a class="btn btn-outline-primary" target="_blank" href="<?= e($fileUrl) ?>"><i class="bi bi-eye"></i> Lihat</a><?php endif; ?>
      <a class="btn btn-primary" href="<?= e($fileUrl) ?>?dl=1"><i class="bi bi-download"></i> Unduh</a>
    </div>
    <?php if ($ext === 'pdf'): ?><iframe src="<?= e($fileUrl) ?>" class="w-100 border rounded mb-3" style="height:70vh" title="Pratinjau PDF"></iframe>
    <?php elseif (in_array($ext, ['jpg', 'jpeg', 'png', 'gif', 'webp'], true)): ?><img class="img-fluid rounded mb-3" src="<?= e($fileUrl) ?>" alt="<?= e($item['title']) ?>">
    <?php elseif (in_array($ext, ['mp3', 'ogg'], true)): ?><audio class="w-100 mb-3" controls src="<?= e($fileUrl) ?>"></audio><?php endif; ?>
  <?php elseif ($item['item_type'] === 'link'): ?>
    <a class="btn btn-primary mb-3" target="_blank" rel="noopener noreferrer" href="<?= e((string) $item['url']) ?>"><i class="bi bi-box-arrow-up-right"></i> Buka Tautan</a>
    <div class="small text-secondary mb-3"><?= e((string) $item['url']) ?></div>
  <?php elseif ($item['item_type'] === 'exam'): ?>
    <?php if ($exam): ?>
      <div class="alert alert-light border"><strong><?= e($exam['title']) ?></strong><br><span class="small text-secondary"><i class="bi bi-clock"></i> <?= (int) $exam['duration_minutes'] ?> menit • Dibuka <?= e(local_dt($exam['start_at'])) ?> • Ditutup <?= e(local_dt($exam['end_at'])) ?></span></div>
      <?php if (!$manage): ?><a class="btn btn-<?= $done ? 'outline-success' : 'primary' ?> mb-3" href="<?= url('siswa/exam/' . $exam['id'] . '/start') ?>"><i class="bi bi-ui-checks"></i> <?= $done ? 'Lihat / Ulangi Ujian' : 'Masuk Ujian' ?></a>
      <?php else: ?><a class="btn btn-outline-primary mb-3" href="<?= url('guru/exams') ?>">Kelola Ujian</a><?php endif; ?>
    <?php else: ?><div class="alert alert-warning">Ujian untuk materi ini sudah tidak tersedia.</div><?php endif; ?>
  <?php endif; ?>

  <?php if ($item['content']): ?><div class="question-rich-content"><?= $render($item['content']) ?></div><?php endif; ?>

  <?php if ($item['item_type'] === 'assignment'): ?>
    <hr>
    <div class="d-flex flex-wrap gap-3 small text-secondary mb-3">
      <span><i class="bi bi-calendar-event"></i> Batas: <?= $item['due_at'] ? e(local_dt($item['due_at'])) : 'tanpa batas' ?></span>
      <span><i class="bi bi-trophy"></i> Nilai maksimal: <?= e((string) $item['max_score']) ?></span>
    </div>
    <?php if (!$manage): ?>
      <?php if ($submission): ?>
      <div class="alert alert-<?= $submission['graded_at'] ? 'success' : 'info' ?>">
        <div><strong>Sudah dikumpulkan</strong> pada <?= e(local_dt($submission['submitted_at'])) ?><?= $late ? ' <span class="badge text-bg-warning">Terlambat</span>' : '' ?></div>
        <?php if ($submission['file_filename']): ?><div><i class="bi bi-paperclip"></i> <a href="<?= url('elearning/submission-file/' . $submission['id']) ?>"><?= e($submission['file_original']) ?></a></div><?php endif; ?>
        <?php if ($submission['text_answer']): ?><div class="mt-1 border-start ps-2"><?= nl2br(e($submission['text_answer'])) ?></div><?php endif; ?>
        <?php if ($submission['graded_at']): ?><hr class="my-2"><div><strong>Nilai: <?= e((string) $submission['score']) ?></strong> / <?= e((string) $item['max_score']) ?></div>
          <?php if ($submission['feedback']): ?><div>Catatan guru: <?= nl2br(e($submission['feedback'])) ?></div><?php endif; ?><?php endif; ?>
      </div>
      <?php endif; ?>
      <?php if (!$submission || !$submission['graded_at']): ?>
      <form method="post" enctype="multipart/form-data" action="<?= url('elearning/items/' . $item['id'] . '/submit') ?>" class="row g-2">
        <?= Csrf::field() ?>
        <div class="col-12"><label class="form-label"><?= $submission ? 'Perbarui jawaban' : 'Jawaban teks' ?></label><textarea class="form-control" name="text_answer" rows="4"><?= e($submission['text_answer'] ?? '') ?></textarea></div>
        <div class="col-md-8"><label class="form-label">Berkas tugas (pdf, doc, ppt, xls, gambar, zip; maks. <?= (int) config_val('elearning_submit_max_mb', 10) ?> MB)</label><input class="form-control" type="file" name="file"></div>
        <div class="col-md-4 d-flex align-items-end"><button class="btn btn-primary w-100"><i class="bi bi-send"></i> <?= $submission ? 'Kirim Ulang' : 'Kumpulkan' ?></button></div>
      </form>
      <?php endif; ?>
    <?php endif; ?>
  <?php endif; ?>

  <?php if (!$manage && !in_array($item['item_type'], ['assignment', 'exam'], true)): ?>
    <form method="post" action="<?= url('elearning/items/' . $item['id'] . '/complete') ?>" class="mt-3"><?= Csrf::field() ?>
      <?php if ($done): ?><input type="hidden" name="undo" value="1"><button class="btn btn-outline-secondary btn-sm">Batalkan tanda selesai</button>
      <?php else: ?><button class="btn btn-success"><i class="bi bi-check2-circle"></i> Tandai Selesai</button><?php endif; ?>
    </form>
  <?php endif; ?>
</div></div>
<div class="d-flex justify-content-between">
  <?php if ($prev): ?><a class="btn btn-outline-secondary" href="<?= url('elearning/items/' . $prev['id']) ?>"><i class="bi bi-chevron-left"></i> <?= e(mb_strimwidth($prev['title'], 0, 30, '…')) ?></a><?php else: ?><span></span><?php endif; ?>
  <?php if ($next): ?><a class="btn btn-outline-primary" href="<?= url('elearning/items/' . $next['id']) ?>"><?= e(mb_strimwidth($next['title'], 0, 30, '…')) ?> <i class="bi bi-chevron-right"></i></a><?php endif; ?>
</div>

<div class="card shadow-soft mt-3" id="diskusi"><div class="card-header fw-semibold"><i class="bi bi-chat-dots"></i> Diskusi <span class="badge text-bg-light"><?= count($comments) ?></span></div>
<div class="card-body">
<?php
$byParent = [];
foreach ($comments as $cm) $byParent[(int) ($cm['parent_id'] ?? 0)][] = $cm;
$showComment = function (array $cm, int $depth) use (&$showComment, $byParent, $me, $manage, $item): void { ?>
  <div class="d-flex gap-2 mb-3 <?= $depth ? 'ms-4 ms-md-5' : '' ?>">
    <div class="rounded-circle bg-<?= in_array($cm['role_name'], ['teacher', 'administrator'], true) ? 'primary' : 'secondary' ?> text-white d-flex align-items-center justify-content-center flex-shrink-0" style="width:34px;height:34px"><?= e(mb_strtoupper(mb_substr($cm['full_name'], 0, 1))) ?></div>
    <div class="flex-grow-1">
      <div class="small"><strong><?= e($cm['full_name']) ?></strong> <?= in_array($cm['role_name'], ['teacher', 'administrator'], true) ? '<span class="badge text-bg-primary">Guru</span>' : '' ?> <span class="text-secondary"><?= e(local_dt($cm['created_at'])) ?></span>
        <?php if ($manage || (int) $cm['user_id'] === (int) $me['id']): ?><form class="d-inline" method="post" action="<?= url('elearning/comments/' . $cm['id'] . '/delete') ?>" onsubmit="return confirm('Hapus komentar ini?')"><?= Csrf::field() ?><button class="btn btn-link btn-sm p-0 text-danger"><i class="bi bi-trash"></i></button></form><?php endif; ?></div>
      <div class="question-rich-content" style="white-space:pre-wrap"><?= e($cm['body']) ?></div>
      <?php if ($depth === 0): ?><details class="small"><summary class="text-primary" role="button">Balas</summary>
        <form method="post" action="<?= url('elearning/items/' . $item['id'] . '/comments') ?>" class="d-flex gap-2 mt-1"><?= Csrf::field() ?><input type="hidden" name="parent_id" value="<?= (int) $cm['id'] ?>">
          <input class="form-control form-control-sm" name="body" required maxlength="3000" placeholder="Tulis balasan..."><button class="btn btn-sm btn-primary">Kirim</button></form></details><?php endif; ?>
    </div>
  </div>
  <?php foreach ($byParent[(int) $cm['id']] ?? [] as $child) $showComment($child, 1); ?>
<?php };
foreach ($byParent[0] ?? [] as $cm) $showComment($cm, 0);
if (!$comments): ?><div class="text-secondary small mb-3">Belum ada diskusi. Tanyakan hal yang belum dipahami di sini.</div><?php endif; ?>
<form method="post" action="<?= url('elearning/items/' . $item['id'] . '/comments') ?>"><?= Csrf::field() ?>
  <textarea class="form-control mb-2" name="body" rows="2" maxlength="3000" required placeholder="Tulis pertanyaan atau komentar... (rumus: $x^2$)"></textarea>
  <button class="btn btn-primary btn-sm"><i class="bi bi-send"></i> Kirim</button></form>
</div></div>
