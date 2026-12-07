<div class="row justify-content-center">
  <div class="col-lg-9">
    <div class="card shadow-soft mb-4"><div class="card-body p-5 text-center">
      <div class="display-4 text-success"><i class="bi bi-check-circle"></i></div>
      <h1 class="page-title">Percobaan <?= (int) $session['attempt_number'] ?> Selesai</h1>
      <p class="lead"><?= e($exam['title']) ?></p>
      <div class="row g-3 justify-content-center my-4">
        <?php if ($show_score): // hasil tidak ditampilkan → jumlah benar/salah/kosong juga disembunyikan ?>
        <div class="col-6 col-md-3"><div class="p-3 bg-light rounded"><div class="fs-3 fw-bold"><?= (int) $session['correct_count'] ?></div><small>Benar</small></div></div>
        <div class="col-6 col-md-3"><div class="p-3 bg-light rounded"><div class="fs-3 fw-bold"><?= (int) $session['wrong_count'] ?></div><small>Salah</small></div></div>
        <div class="col-6 col-md-3"><div class="p-3 bg-light rounded"><div class="fs-3 fw-bold"><?= (int) $session['blank_count'] ?></div><small>Kosong</small></div></div>
        <?php endif; ?>
        <div class="col-6 col-md-3"><div class="p-3 bg-light rounded"><div class="fs-3 fw-bold"><?= (int) $session['violation_count'] ?></div><small>Pelanggaran</small></div></div>
      </div>
      <?php if ($show_score): ?>
      <div class="display-2 fw-bold text-primary"><?= e((string) $session['percentage']) ?></div>
      <div class="fs-5"><?= $session['percentage'] >= $exam['kkm'] ? 'Lulus' : 'Belum Lulus' ?> • KKM <?= e((string) $exam['kkm']) ?></div>
      <?php else: ?>
      <div class="alert alert-info">Nilai belum ditampilkan oleh guru atau masih menunggu koreksi uraian.</div>
      <?php endif; ?>
      <?php if ($show_score && ($exam['score_model'] ?? 'standard') === 'toefl_itp'): ?>
      <div class="text-start mt-4"><?php $toefl = Toefl::summarize((int) $session['id']); include __DIR__ . '/../_toefl_box.php'; ?></div>
      <?php endif; ?>
      <?php if ($official): ?>
      <div class="alert alert-success mt-4">Nilai resmi menggunakan <?= $exam['attempt_score_mode'] === 'highest' ? 'nilai tertinggi' : 'percobaan terakhir' ?>: <strong><?= e((string) $official['percentage']) ?></strong> dari percobaan <?= (int) $official['attempt_number'] ?>.</div>
      <?php endif; ?>
      <?php if (!empty($feedbacks)): ?>
      <div class="text-start mt-4"><h2 class="h6"><i class="bi bi-chat-square-text"></i> Catatan guru</h2>
        <?php foreach ($feedbacks as $fb): ?>
        <div class="border rounded p-2 mb-2 small"><div class="text-secondary text-truncate"><?= e(mb_strimwidth(RichText::plain((string) $fb['question_text']), 0, 120, '…')) ?></div>
          <div style="white-space:pre-wrap"><?= e((string) $fb['feedback']) ?></div></div>
        <?php endforeach; ?></div>
      <?php endif; ?>
      <div class="d-flex flex-wrap justify-content-center gap-2 mt-4">
        <?php if ($can_retry): ?><a class="btn btn-warning" href="<?= url('siswa/exam/' . $session['exam_id'] . '/start') ?>"><i class="bi bi-arrow-repeat"></i> Ulangi Ujian</a><?php endif; ?>
        <a class="btn btn-primary" href="<?= url('siswa/dashboard') ?>">Kembali ke Daftar Ujian</a>
      </div>
    </div></div>

    <div class="card shadow-soft"><div class="card-body">
      <h2 class="h5">Riwayat Percobaan</h2>
      <div class="table-responsive"><table class="table align-middle">
        <thead><tr><th>Percobaan</th><th>Status</th><th>Nilai</th><th>Mulai</th><th>Selesai</th><th></th></tr></thead>
        <tbody>
        <?php foreach ($attempts as $item): ?>
        <tr class="<?= ($official && $item['id'] == $official['id']) ? 'table-success' : '' ?>">
          <td><?= (int) $item['attempt_number'] ?> <?= ($official && $item['id'] == $official['id']) ? '<span class="badge text-bg-success">resmi</span>' : '' ?></td>
          <td><?= e($item['status']) ?></td>
          <td><?= ($exam['show_score'] && $item['submitted_at']) ? e((string) $item['percentage']) : '-' ?></td>
          <td><?= e(local_dt($item['started_at'])) ?></td>
          <td><?= e(local_dt($item['submitted_at'])) ?></td>
          <td><a class="btn btn-sm btn-outline-primary" href="<?= url('siswa/session/' . $item['id'] . '/result') ?>">Lihat</a></td>
        </tr>
        <?php endforeach; ?>
        </tbody>
      </table></div>
    </div></div>
  </div>
</div>
