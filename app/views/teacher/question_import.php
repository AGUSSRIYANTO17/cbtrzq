<h1 class="page-title mb-3">Impor Soal dari Word / Excel</h1>

<div class="alert alert-success">
  <strong>Format tabel (baru):</strong> satu baris = satu soal, di Excel (.xlsx/.csv) atau tabel Word. Kolom: <code>No | Jenis Soal | Soal | A | B | C | D | E | Kunci | Pembahasan | Materi | Indikator | Level | Bobot | Bagian</code>
  (urutan bebas, kolom yang tidak dipakai boleh dihapus; rumus LaTeX <code>$...$</code> dan persamaan Word didukung).
  <a class="alert-link" href="<?= url('static/downloads/template_import_soal_tabel.xlsx') ?>">Unduh template Excel</a> •
  <a class="alert-link" href="<?= url('static/downloads/template_import_soal_tabel.docx') ?>">Unduh template tabel Word</a>.
  <details class="mt-1 small"><summary>Aturan kolom</summary>
    <ul class="mb-0">
      <li><strong>Jenis Soal</strong> (opsional): PG, PG Kompleks, Benar Salah, Isian Singkat, Uraian, Menjodohkan, Kategori. Kosong = dideteksi otomatis.</li>
      <li><strong>Kunci</strong>: PG <code>B</code>; PG kompleks <code>A,C</code>; isian <code>jawaban1|jawaban2</code>; Benar/Salah tanpa kolom opsi: <code>Benar</code> atau <code>Salah</code>; menjodohkan <code>1-A,2-C</code>; kategori <code>a-Benar, b-Salah</code>; uraian dikosongkan.</li>
      <li><strong>Menjodohkan</strong>: isi kolom <code>Kolom A</code> (baris <code>1) ...</code> dipisah Enter) dan <code>Kolom B</code> (baris <code>A. ...</code>). <strong>Kategori</strong>: kolom <code>Kategori</code> berisi <code>Benar | Salah</code>, pernyataan di kolom A, B, C, ...</li>
      <li>Excel: jika ada beberapa sheet, sheet bernama <em>Soal</em> dipakai (bila tidak ada, sheet pertama). Gambar belum didukung di format tabel — tambahkan lewat edit soal atau pakai format daftar Word.</li>
    </ul></details>
</div>
<div class="alert alert-info">
  <strong>Format daftar Word:</strong> unduh template contoh di bawah (berisi semua tipe soal termasuk menjodohkan dan
  kategori model TKA, lengkap dengan gambar), isi soal dengan format nomor + titik, pilihan <code>a.</code> sampai <code>e.</code>, lalu baris
  <code>answer: a</code>. Tempelkan gambar (Insert &rarr; Pictures) langsung setelah kalimat soal atau pada baris
  pilihan tertentu — gambar akan otomatis terpasang ke soal/opsi tersebut. Mata pelajaran dan kelas dipilih di form
  ini, tidak perlu ditulis di dalam file.
  <a class="alert-link" href="<?= url('static/downloads/template_import_soal.docx') ?>">Unduh contoh template (semua tipe soal + gambar)</a>.
</div>

<?php if ($result): ?>
<div class="card shadow-soft mb-4"><div class="card-body">
  <h2 class="h5">Hasil Impor</h2>
  <p class="mb-2"><?= (int) $result['imported'] ?> dari <?= (int) $result['total'] ?> soal berhasil diimpor ke bank soal.</p>
  <?php if (!empty($result['passages'])): ?><p class="mb-2"><?= (int) $result['passages'] ?> wacana dibuat (lihat menu <a href="<?= url('guru/passages') ?>">Wacana &amp; Bagian</a>).</p><?php endif; ?>
  <?php if (!empty($result['listening_passages'])): ?><div class="alert alert-warning py-2">Wacana Listening berikut perlu diunggah audionya: <strong><?= e(implode('; ', $result['listening_passages'])) ?></strong> — buka <a href="<?= url('guru/passages') ?>">Wacana &amp; Bagian</a> &rarr; ubah &rarr; pilih file audio.</div><?php endif; ?>
  <?php if (!empty($result['by_type'])): ?>
  <div class="d-flex flex-wrap gap-2 mb-2">
    <?php foreach ($result['by_type'] as $t => $n): ?><span class="badge text-bg-light border"><?= e(question_type_label($t)) ?>: <?= (int) $n ?></span><?php endforeach; ?>
  </div>
  <?php endif; ?>
  <?php if ($result['failures']): ?>
  <div class="alert alert-warning mb-0">
    <strong>Soal yang gagal diimpor (<?= count($result['failures']) ?>):</strong>
    <ul class="mb-0">
    <?php foreach ($result['failures'] as $f): ?>
      <li>Soal #<?= e((string) $f['number']) ?> "<?= e($f['text']) ?>" — <?= e($f['reason']) ?></li>
    <?php endforeach; ?>
    </ul>
  </div>
  <?php endif; ?>
</div></div>
<?php endif; ?>

<div class="row g-4">
<div class="col-lg-5">
  <div class="card shadow-soft"><div class="card-body">
    <form method="post" action="<?= url('guru/questions/import') ?>" enctype="multipart/form-data">
      <?= Csrf::field() ?>
      <div class="mb-3"><label class="form-label">Mata Pelajaran</label>
        <select class="form-select" name="subject_id" required>
          <?php foreach ($subjects as $s): ?><option value="<?= $s['id'] ?>"><?= e($s['name']) ?></option><?php endforeach; ?>
        </select>
      </div>
      <div class="mb-3"><label class="form-label">Kelas (opsional)</label>
        <select class="form-select" name="class_id"><option value="">Semua kelas</option>
          <?php foreach ($classes as $c): ?><option value="<?= $c['id'] ?>"><?= e($c['name']) ?></option><?php endforeach; ?>
        </select>
      </div>
      <div class="mb-3"><label class="form-label">File Word (.docx) atau Excel (.xlsx / .csv)</label><input class="form-control" type="file" name="docx" accept=".docx,.xlsx,.csv" required>
        <div class="form-text">Word format daftar (1. soal, a. pilihan) <strong>atau</strong> Word/Excel format tabel (satu baris = satu soal). Dikenali otomatis.</div></div>
      <button class="btn btn-success w-100" type="submit"><i class="bi bi-upload"></i> Impor Sekarang</button>
    </form>
  </div></div>
</div>
<div class="col-lg-7">
  <div class="card shadow-soft"><div class="card-body">
    <h2 class="h6">Format yang didukung</h2>
    <ul class="small mb-3">
      <li><strong>Pilihan ganda</strong>: opsi <code>a.</code>–<code>e.</code>, satu kunci pada <code>answer: b</code>.</li>
      <li><strong>PG kompleks</strong>: beberapa huruf dipisah koma, mis. <code>answer: a,c,e</code>.</li>
      <li><strong>Benar/Salah</strong>: hanya isi opsi a. Benar &amp; b. Salah, tanpa opsi lain.</li>
      <li><strong>Isian singkat</strong>: tanpa opsi a–e, kunci beberapa alternatif dipisah <code>|</code>.</li>
      <li><strong>Uraian</strong>: tulis <code>Jenis Soal: essay</code> sebelum soal, tanpa opsi/answer (dinilai manual).</li>
      <li><strong>Menjodohkan</strong> (baru): tulis blok <code>Kolom A</code> berisi pernyataan bernomor
        <code>1)</code> <code>2)</code> ..., lalu <code>Kolom B</code> berisi pasangan berhuruf <code>A.</code> <code>B.</code> ...
        (boleh lebih banyak dari Kolom A sebagai pengecoh), lalu kunci <code>answer: 1-A,2-C,3-B</code>.</li>
      <li><strong>Kategori (model TKA)</strong>: tulis <code>Jenis Soal: kategori</code> dan <code>Kategori: Benar | Salah</code>
        (2–4 kategori, mis. <code>Ya | Tidak</code>, <code>Fakta | Opini</code>), pernyataan <code>a.</code>–<code>h.</code>,
        lalu kunci <code>answer: a-Benar, b-Salah, c-Benar</code>. Siswa memilih satu kategori untuk tiap pernyataan.</li>
      <li>Baris opsional per soal: <code>Materi:</code>, <code>Indikator:</code>, <code>Level:</code> (C1–C6),
        <code>Bobot:</code>, <code>Pembahasan:</code> — dipakai otomatis untuk Kisi-kisi Soal.</li>
      <li><strong>Wacana bersama</strong> (TKA literasi/numerasi, TOEFL Reading &amp; Listening): tulis <code>Wacana: Judul</code>, teks wacana (boleh banyak paragraf dan gambar),
        lalu <code>Akhir Wacana</code>. Semua soal setelahnya memakai wacana itu sampai ada <code>Wacana:</code> baru atau <code>Tanpa Wacana</code>.
        Untuk Listening tulis <code>Wacana (listening): Judul</code>; audio diunggah setelah impor.</li>
      <li><strong>Bagian soal</strong>: baris <code>Bagian: Listening</code> (atau Structure, Reading, Literasi, Numerasi) berlaku untuk soal-soal berikutnya.
        Bagian Listening/Structure/Reading dipakai skor TOEFL ITP.</li>
      <li>Gambar bisa ditempel pada kalimat soal maupun pada baris pilihan/pernyataan tertentu.</li>
    </ul>
    <pre class="bg-light p-2 rounded small mb-0">Materi: Bangun Datar
Bobot: 1

1. Luas bangun tersebut adalah ...
[tempel gambar di sini]
a. 130 cm²
b. 169 cm²
answer: b

2. Bangun bersisi tiga disebut ...
answer: segitiga|bangun segitiga

3. Jodohkan bangun dengan rumus luasnya.
Kolom A
1) Persegi sisi s
2) Segitiga (alas x tinggi)
Kolom B
A. s x s
B. 1/2 x alas x tinggi
C. π x r x r (pengecoh)
answer: 1-A,2-B

Bagian: Reading
Wacana: Passage 1 - The Water Cycle
Water evaporates from oceans and lakes...
Akhir Wacana

4. What is the main idea of the passage?
a. Evaporation
b. Rainfall
answer: a

Tanpa Wacana
5. Tentukan benar atau salah tiap pernyataan.
Jenis Soal: kategori
Kategori: Benar | Salah
a. 2 adalah bilangan prima
b. 9 adalah bilangan prima
answer: a-Benar, b-Salah</pre>
  </div></div>
</div>
</div>
