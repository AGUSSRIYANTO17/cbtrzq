<a class="btn btn-sm btn-outline-success" target="_blank" href="<?= url('guru/subjects/' . $s['id'] . '/preview') ?>"><i class="bi bi-eye"></i> Preview</a>
<a class="btn btn-sm btn-outline-primary" href="<?= url('guru/subjects/' . $s['id'] . '/edit') ?>">Ubah</a>
<form method="post" action="<?= url('guru/subjects/' . $s['id'] . '/toggle') ?>"><?= Csrf::field() ?><button class="btn btn-sm btn-outline-secondary"><?= $s['active'] ? 'Nonaktifkan' : 'Aktifkan' ?></button></form>
<button type="button" class="btn btn-sm btn-outline-danger" data-bs-toggle="modal" data-bs-target="#delQ<?= (int) $s['id'] ?>"><i class="bi bi-trash3"></i> Hapus Soal</button>
<form method="post" action="<?= url('guru/subjects/' . $s['id'] . '/delete') ?>" onsubmit="return confirm('Hapus mapel ini?')"><?= Csrf::field() ?><button class="btn btn-sm btn-outline-danger">Hapus</button></form>
