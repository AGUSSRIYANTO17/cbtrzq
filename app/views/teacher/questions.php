<div class="d-flex justify-content-between align-items-center mb-3">
  <h1 class="page-title mb-0">Bank Soal</h1>
  <div class="d-flex gap-2">
    <?php if (!empty($_GET['subject_id'])): ?><a class="btn btn-outline-info" target="_blank" href="<?= url('guru/subjects/' . (int) $_GET['subject_id'] . '/preview') ?>"><i class="bi bi-eye"></i> Preview Semua Soal Mapel Ini</a><?php endif; ?>
    <a class="btn btn-outline-success" href="<?= url('guru/questions/import') ?>"><i class="bi bi-file-earmark-word"></i> Impor dari Word</a>
    <a class="btn btn-primary" href="<?= url('guru/questions/new') ?>"><i class="bi bi-plus-lg"></i> Soal Baru</a>
  </div>
</div>
<form class="row g-2 mb-3" method="get" action="<?= url('guru/questions') ?>">
  <div class="col-md-3"><select class="form-select" name="subject_id"><option value="">Semua Mapel</option>
    <?php foreach ($subjects as $s): ?><option value="<?= $s['id'] ?>" <?= (($_GET['subject_id'] ?? '') == $s['id']) ? 'selected' : '' ?>><?= e($s['name']) ?></option><?php endforeach; ?>
  </select></div>
  <div class="col-md-3"><select class="form-select" name="type"><option value="">Semua Tipe</option>
    <?php foreach (['single_choice'=>'Pilihan Ganda','multiple_choice'=>'PG Kompleks','true_false'=>'Benar/Salah','short_answer'=>'Isian Singkat','matching'=>'Menjodohkan','category'=>'PG Kompleks Kategori (TKA)','essay'=>'Uraian'] as $k=>$v): ?>
    <option value="<?= $k ?>" <?= (($_GET['type'] ?? '') === $k) ? 'selected' : '' ?>><?= $v ?></option><?php endforeach; ?>
  </select></div>
  <div class="col-md-4"><input class="form-control" name="q" placeholder="Cari teks soal" value="<?= e($_GET['q'] ?? '') ?>"></div>
  <div class="col-md-2"><button class="btn btn-outline-primary w-100">Filter</button></div>
</form>
<div class="card shadow-soft"><div class="card-body">
<div class="table-responsive"><table class="table align-middle">
<thead><tr><th>#</th><th>Soal</th><th>Tipe</th><th>Bobot</th><th>Status</th><th></th></tr></thead>
<tbody>
<?php foreach ($questions as $i => $q): ?>
<tr>
  <td><?= $i + 1 ?></td>
  <td><?php if (!empty($q['section'])): ?><span class="badge text-bg-info"><?= e(Toefl::sectionLabel($q['section'])) ?></span> <?php endif; ?><?php if (!empty($q['passage_id'])): ?><span class="badge text-bg-primary">Wacana #<?= (int) $q['passage_id'] ?></span> <?php endif; ?><?= e(mb_strimwidth(RichText::plain($q['text']), 0, 90, '...')) ?></td>
  <td><?= e(question_type_label($q['question_type'])) ?></td>
  <td><?= e((string) $q['weight']) ?></td>
  <td><span class="badge text-bg-<?= $q['active'] ? 'success' : 'secondary' ?>"><?= $q['active'] ? 'Aktif' : 'Nonaktif' ?></span></td>
  <td class="d-flex gap-1">
    <a class="btn btn-sm btn-outline-secondary" href="<?= url('guru/questions/' . $q['id'] . '/preview') ?>" target="_blank"><i class="bi bi-eye"></i></a>
    <a class="btn btn-sm btn-outline-primary" href="<?= url('guru/questions/' . $q['id'] . '/edit') ?>">Ubah</a>
    <form method="post" action="<?= url('guru/questions/' . $q['id'] . '/toggle') ?>"><?= Csrf::field() ?><button class="btn btn-sm btn-outline-secondary"><?= $q['active'] ? 'Nonaktifkan' : 'Aktifkan' ?></button></form>
    <form method="post" action="<?= url('guru/questions/' . $q['id'] . '/delete') ?>" onsubmit="return confirm('Hapus soal ini secara permanen?')"><?= Csrf::field() ?><button class="btn btn-sm btn-outline-danger">Hapus</button></form>
  </td>
</tr>
<?php endforeach; ?>
</tbody></table></div>
</div></div>
