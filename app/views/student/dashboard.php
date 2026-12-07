<h1 class="page-title mb-3">Ujian Saya</h1>
<div class="row g-4">
<?php if (empty($exams)): ?>
  <div class="col-12"><div class="alert alert-info">Belum ada ujian untuk kelas Anda.</div></div>
<?php endif; ?>
<?php foreach ($exams as $exam): $p = $progress[$exam['id']]; $state = exam_schedule_state($exam); ?>
  <div class="col-md-6 col-xl-4">
    <div class="card shadow-soft h-100">
      <div class="card-body">
        <div class="d-flex justify-content-between gap-2">
          <span class="badge text-bg-primary"><?= e($exam['title']) ?></span>
          <span class="badge text-bg-<?= $state === 'open' ? 'success' : ($state === 'upcoming' ? 'warning' : 'secondary') ?>"><?= e(schedule_state_label($state)) ?></span>
        </div>
        <h2 class="h5 mt-3"><?= e($exam['title']) ?></h2>
        <p class="text-secondary mb-2">
          <i class="bi bi-calendar"></i> <?= e(local_dt($exam['start_at'])) ?><br>
          <i class="bi bi-calendar-check"></i> Selesai <?= e(local_dt($exam['end_at'])) ?><br>
          <i class="bi bi-clock"></i> <?= (int) $exam['duration_minutes'] ?> menit
        </p>
        <div class="small mb-3">
          <div><strong>Kesempatan:</strong> <?= $p['used'] ?>/<?= (int) $exam['max_attempts'] ?></div>
          <div><strong>Sisa:</strong> <?= $p['remaining'] ?></div>
          <?php if ($p['official'] && $exam['show_score']): ?>
          <div><strong>Nilai resmi:</strong> <?= e((string) $p['official']['percentage']) ?> (percobaan <?= (int) $p['official']['attempt_number'] ?>)</div>
          <?php endif; ?>
        </div>
        <a class="btn btn-<?= $p['active'] ? 'success' : 'primary' ?> w-100" href="<?= url('siswa/exam/' . $exam['id'] . '/start') ?>">
          <?php if ($p['active']): ?>Lanjutkan Ujian
          <?php elseif ($p['remaining'] > 0): ?><?= $p['used'] ? 'Ulangi Ujian' : 'Masuk Ujian' ?>
          <?php else: ?>Lihat Hasil<?php endif; ?>
        </a>
      </div>
    </div>
  </div>
<?php endforeach; ?>
</div>
