<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
  <h1 class="page-title mb-0">Wacana &amp; Bagian Soal</h1>
  <a class="btn btn-primary" href="<?= url('guru/passages/new') ?>"><i class="bi bi-plus-lg"></i> Wacana Baru</a>
</div>
<div class="alert alert-info small">
  Wacana dipakai bersama oleh beberapa soal: teks bacaan / data (literasi &amp; numerasi TKA), <strong>Reading</strong> dan audio <strong>Listening</strong> TOEFL.
  Di ujian, wacana tampil di atas setiap soal yang memakainya dan soal sewacana selalu berurutan. Wacana juga bisa dibuat otomatis lewat
  <a href="<?= url('guru/questions/import') ?>">impor Word</a> (baris <code>Wacana:</code> ... <code>Akhir Wacana</code>).
</div>
<form class="row g-2 mb-3" method="get">
  <div class="col-md-4"><select class="form-select" name="subject_id" onchange="this.form.submit()"><option value="">Semua mapel</option>
    <?php foreach ($subjects as $s): ?><option value="<?= $s['id'] ?>" <?= (int) ($_GET['subject_id'] ?? 0) === (int) $s['id'] ? 'selected' : '' ?>><?= e($s['name']) ?></option><?php endforeach; ?></select></div>
</form>
<div class="card shadow-soft"><div class="card-body"><div class="table-responsive"><table class="table align-middle">
<thead><tr><th>Judul</th><th>Mapel</th><th>Jenis</th><th>Audio</th><th>Soal</th><th></th></tr></thead><tbody>
<?php foreach ($passages as $p): ?>
<tr>
  <td class="fw-semibold"><?= e($p['title']) ?><div class="small text-secondary"><?= e(mb_strimwidth(trim(RichText::plain((string) $p['content'])), 0, 90, '...')) ?></div></td>
  <td><?= e($p['subject_name']) ?></td>
  <td><?= e(passage_kind_labels()[$p['kind']] ?? $p['kind']) ?></td>
  <td><?php if ($p['audio_filename']): ?><span class="badge text-bg-success"><i class="bi bi-headphones"></i> Ada<?= (int) $p['audio_max_plays'] > 0 ? ' • maks ' . (int) $p['audio_max_plays'] . 'x' : '' ?></span><?php elseif ($p['kind'] === 'listening'): ?><span class="badge text-bg-warning">Belum diunggah</span><?php else: ?>-<?php endif; ?></td>
  <td><?= (int) $p['question_count'] ?></td>
  <td class="text-end text-nowrap">
    <a class="btn btn-sm btn-outline-primary" href="<?= url('guru/passages/' . $p['id'] . '/edit') ?>"><i class="bi bi-pencil"></i></a>
    <form class="d-inline" method="post" action="<?= url('guru/passages/' . $p['id'] . '/delete') ?>" onsubmit="return confirm('Hapus wacana ini? Soal yang memakainya tidak ikut terhapus.')"><?= Csrf::field() ?><button class="btn btn-sm btn-outline-danger"><i class="bi bi-trash"></i></button></form>
  </td>
</tr>
<?php endforeach; if (!$passages): ?><tr><td colspan="6" class="text-center text-secondary py-4">Belum ada wacana.</td></tr><?php endif; ?>
</tbody></table></div></div></div>
