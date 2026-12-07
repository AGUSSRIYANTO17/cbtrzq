<?php
declare(strict_types=1);

/**
 * Paket materi siap pakai: Matematika SMK Kelas XI (Fase F) - Fungsi Komposisi dan Fungsi Invers.
 * Dipasang lewat menu E-Learning > Paket Materi. Semua materi dapat diubah guru setelah dipasang.
 */
return [
    'key' => 'matematika-fungsi-komposisi-invers',
    'title' => 'Matematika XI: Fungsi Komposisi dan Fungsi Invers',
    'summary' => 'Paket 5 pertemuan untuk SMK kelas XI (Fase F, Kurikulum Merdeka): materi, latihan, studi kasus dunia kerja, mini proyek, refleksi, dan kuis CBT 19 soal (pilihan ganda, PG kompleks, kategori model TKA, menjodohkan, isian, uraian).',
    'description' => "Kelas belajar Matematika (Umum) SMK kelas XI, Fase F, topik Fungsi Komposisi dan Fungsi Invers. Disusun untuk 5 pertemuan (2 JP/pertemuan) dengan alur: mengingat prasyarat, memahami konsep, berlatih, menerapkan pada konteks bidang keahlian, lalu bernalar dan merefleksi. Setiap pertemuan memiliki materi, latihan, dan pembahasan (disembunyikan sampai guru menampilkannya).",
    'topics' => [
        'Mulai Belajar',
        'Pertemuan 1 - Fungsi: Mengingat dan Menguatkan',
        'Pertemuan 2 - Fungsi Komposisi',
        'Pertemuan 3 - Menentukan Fungsi dari Hasil Komposisi',
        'Pertemuan 4 - Fungsi Invers',
        'Pertemuan 5 - Penerapan di Dunia Kerja',
        'Evaluasi dan Refleksi',
    ],
    'items' => [
        // ---------------------------------------------------------------- 0
        ['topic' => 0, 'type' => 'text', 'title' => 'Peta Belajar: Tujuan, Prasyarat, dan Alur', 'published' => 1, 'content' => <<<'HTML'
<h2>Mengapa fungsi komposisi dan invers?</h2>
<p>Di dunia kerja, hampir semua proses terjadi bertahap. Harga barang dikenai diskon lalu ongkos kirim. Jam kerja mesin menentukan jumlah produk, lalu jumlah produk menentukan biaya. Tegangan sensor diubah menjadi suhu. Dua hal yang sering kita lakukan: <strong>menggabungkan tahapan</strong> (komposisi) dan <strong>membalik proses</strong> (invers) untuk mencari nilai awal dari hasil akhir.</p>
<h3>Tujuan Pembelajaran</h3>
<ol>
<li>Menjelaskan fungsi, domain, kodomain, daerah hasil, serta fungsi satu-satu, onto, dan bijektif.</li>
<li>Menentukan fungsi komposisi dua atau tiga fungsi beserta nilainya dan domainnya.</li>
<li>Menentukan fungsi awal jika hasil komposisi dan salah satu fungsi diketahui.</li>
<li>Menentukan fungsi invers (linear, pecahan linear, kuadrat dengan pembatasan domain) dan memakai sifat-sifatnya.</li>
<li>Memodelkan dan menyelesaikan masalah kontekstual sesuai bidang keahlian dengan komposisi dan invers.</li>
</ol>
<h3>Prasyarat</h3>
<p>Operasi aljabar, persamaan linear satu variabel, memfaktorkan, dan menyubstitusi nilai ke dalam rumus.</p>
<h3>Alur 5 Pertemuan (2 JP per pertemuan)</h3>
<table><thead><tr><th>Pertemuan</th><th>Fokus</th><th>Kegiatan utama</th></tr></thead><tbody>
<tr><td>1</td><td>Fungsi (penguatan)</td><td>Cek prasyarat, membaca materi, latihan 1</td></tr>
<tr><td>2</td><td>Fungsi komposisi</td><td>Membaca materi, latihan 2, eksplorasi urutan</td></tr>
<tr><td>3</td><td>Menentukan fungsi dari komposisi</td><td>Membaca materi, latihan 3</td></tr>
<tr><td>4</td><td>Fungsi invers</td><td>Membaca materi, latihan 4</td></tr>
<tr><td>5</td><td>Penerapan di dunia kerja</td><td>Studi kasus, mini proyek bidang keahlian</td></tr>
</tbody></table>
<h3>Cara Belajar</h3>
<ul>
<li><strong>Sadar tujuan</strong>: sebelum membaca, tulis satu hal yang ingin kamu pahami hari ini.</li>
<li><strong>Bermakna</strong>: hubungkan setiap konsep dengan contoh di bidang keahlianmu.</li>
<li><strong>Menyenangkan</strong>: berdiskusilah dengan teman, kerjakan latihan dulu sebelum melihat pembahasan.</li>
</ul>
<h3>Penilaian</h3>
<p>Latihan (mandiri, tidak dinilai), mini proyek (portofolio), refleksi, dan kuis CBT. Tandai setiap materi sebagai selesai agar progres belajarmu tercatat.</p>
HTML],
        ['topic' => 0, 'type' => 'text', 'title' => 'Cek Prasyarat (Mandiri, Tanpa Nilai)', 'published' => 1, 'content' => <<<'HTML'
<p>Kerjakan di buku catatan. Tujuannya hanya untuk mengetahui seberapa siap kamu. Pembahasan tersedia pada materi "Pembahasan Cek Prasyarat dan Latihan 1" bila guru sudah menampilkannya.</p>
<ol>
<li>Hitung nilai 3x − 4 untuk x = 5.</li>
<li>Selesaikan 2x + 7 = 15.</li>
<li>Sederhanakan (x + 2)².</li>
<li>Jika y = 5x − 10, nyatakan x dalam y.</li>
<li>Sebuah toko memberi diskon 20% untuk barang seharga Rp150.000. Berapa harga setelah diskon?</li>
</ol>
HTML],
        // ---------------------------------------------------------------- 1
        ['topic' => 1, 'type' => 'text', 'title' => 'Materi 1: Mengingat Kembali Fungsi', 'published' => 1, 'content' => <<<'HTML'
<h2>Apa itu fungsi?</h2>
<p>Fungsi adalah aturan yang memasangkan <strong>setiap</strong> anggota himpunan A (domain) dengan <strong>tepat satu</strong> anggota himpunan B (kodomain). Ditulis f : A → B dan nilai fungsi di x ditulis f(x).</p>
<table><thead><tr><th>Istilah</th><th>Arti</th></tr></thead><tbody>
<tr><td>Domain (Df)</td><td>Semua nilai x yang boleh dimasukkan</td></tr>
<tr><td>Kodomain</td><td>Himpunan tempat hasil fungsi "boleh" berada</td></tr>
<tr><td>Daerah hasil (range, Rf)</td><td>Nilai f(x) yang benar-benar dihasilkan</td></tr>
</tbody></table>
<h3>Contoh kontekstual</h3>
<p>Tarif parkir motor: Rp3.000 untuk jam pertama dan Rp2.000 untuk tiap jam berikutnya. Jika j adalah lama parkir (jam, bilangan bulat, j ≥ 1), maka T(j) = 3.000 + 2.000(j − 1). Untuk j = 4, T(4) = 3.000 + 2.000 × 3 = Rp9.000.</p>
<h3>Domain alami</h3>
<ul>
<li>f(x) = 1/(x + 3): penyebut tidak boleh nol, sehingga x ≠ −3.</li>
<li>f(x) = √(x − 2): bilangan di bawah akar tidak boleh negatif, sehingga x ≥ 2.</li>
</ul>
<h3>Jenis fungsi (penting untuk invers!)</h3>
<ul>
<li><strong>Satu-satu (injektif)</strong>: dua x berbeda selalu menghasilkan f(x) berbeda. Contoh: f(x) = 2x + 1. Bukan satu-satu: f(x) = x² pada bilangan real karena f(2) = f(−2) = 4.</li>
<li><strong>Onto (surjektif)</strong>: semua anggota kodomain mendapat pasangan, atau daerah hasil = kodomain.</li>
<li><strong>Bijektif</strong>: satu-satu sekaligus onto. <em>Hanya fungsi bijektif yang memiliki invers.</em></li>
</ul>
<blockquote>Ingat: tes garis horizontal. Jika ada garis mendatar yang memotong grafik lebih dari satu titik, fungsi itu tidak satu-satu.</blockquote>
<h3>Contoh Soal</h3>
<p><strong>1.</strong> f(x) = 3x − 4 dengan domain {1, 2, 3, 4}. Tentukan daerah hasilnya.<br>Jawab: f(1) = −1, f(2) = 2, f(3) = 5, f(4) = 8. Jadi Rf = {−1, 2, 5, 8}.</p>
<p><strong>2.</strong> Tentukan domain f(x) = (x + 1)/(x² − 9).<br>Jawab: x² − 9 = 0 saat x = 3 atau x = −3, maka domain: semua bilangan real kecuali 3 dan −3.</p>
HTML],
        ['topic' => 1, 'type' => 'text', 'title' => 'Latihan 1 (Mandiri)', 'published' => 1, 'content' => <<<'HTML'
<ol>
<li>Diketahui f(x) = 5 − 2x. Tentukan f(−3) dan nilai a jika f(a) = −1.</li>
<li>Tentukan domain alami f(x) = √(2x − 6).</li>
<li>Tentukan domain alami f(x) = (x + 1)/(x² − 9).</li>
<li>Tarif parkir mobil: Rp5.000 untuk jam pertama, Rp3.000 untuk tiap jam berikutnya. Tulis fungsi tarif T(j) dan hitung T(5).</li>
<li>Apakah f(x) = x² − 1 pada bilangan real merupakan fungsi bijektif? Jelaskan alasanmu.</li>
</ol>
HTML],
        ['topic' => 1, 'type' => 'text', 'title' => 'Pembahasan Cek Prasyarat dan Latihan 1', 'published' => 0, 'content' => <<<'HTML'
<h3>Cek Prasyarat</h3>
<ol><li>3(5) − 4 = 11</li><li>2x = 8 sehingga x = 4</li><li>x² + 4x + 4</li><li>x = (y + 10)/5</li><li>Diskon 20% berarti membayar 80%: 0,8 × 150.000 = Rp120.000</li></ol>
<h3>Latihan 1</h3>
<ol>
<li>f(−3) = 5 − 2(−3) = 11. Untuk f(a) = −1: 5 − 2a = −1 sehingga a = 3.</li>
<li>2x − 6 ≥ 0 sehingga x ≥ 3.</li>
<li>x ≠ 3 dan x ≠ −3.</li>
<li>T(j) = 5.000 + 3.000(j − 1). T(5) = 5.000 + 12.000 = Rp17.000.</li>
<li>Bukan bijektif. Tidak satu-satu karena f(2) = f(−2) = 3, dan tidak onto pada bilangan real karena daerah hasilnya hanya y ≥ −1.</li>
</ol>
HTML],
        // ---------------------------------------------------------------- 2
        ['topic' => 2, 'type' => 'text', 'title' => 'Materi 2: Fungsi Komposisi', 'published' => 1, 'content' => <<<'HTML'
<h2>Mesin dua tahap</h2>
<p>Bayangkan dua mesin berurutan. Mesin g mengolah bahan x menjadi g(x). Hasilnya langsung masuk ke mesin f menjadi f(g(x)). Proses dua tahap itu disebut <strong>fungsi komposisi</strong>:</p>
<blockquote>(f ∘ g)(x) = f(g(x)) dibaca "f bundaran g di x". Kerjakan <strong>g dulu</strong>, lalu f.</blockquote>
<h3>Contoh 1: Menentukan rumus komposisi</h3>
<p>f(x) = 2x + 3 dan g(x) = x² − 1.</p>
<ul>
<li>(f ∘ g)(x) = f(g(x)) = 2(x² − 1) + 3 = <strong>2x² + 1</strong></li>
<li>(g ∘ f)(x) = g(f(x)) = (2x + 3)² − 1 = <strong>4x² + 12x + 8</strong></li>
<li>(f ∘ g)(2) = 2(2²) + 1 = 9. Cek: g(2) = 3 lalu f(3) = 9.</li>
</ul>
<h3>Contoh 2: Urutan itu penting (diskon dan kupon)</h3>
<p>Harga barang x. Toko memberi diskon 10% dan kupon potongan Rp20.000.</p>
<table><thead><tr><th>Urutan</th><th>Rumus</th><th>x = Rp200.000</th></tr></thead><tbody>
<tr><td>Kupon dulu, lalu diskon</td><td>0,9(x − 20.000) = 0,9x − 18.000</td><td>Rp162.000</td></tr>
<tr><td>Diskon dulu, lalu kupon</td><td>0,9x − 20.000</td><td>Rp160.000</td></tr>
</tbody></table>
<p>Hasilnya berbeda, jadi secara umum <strong>(f ∘ g)(x) ≠ (g ∘ f)(x)</strong>.</p>
<h3>Sifat-sifat</h3>
<ol>
<li>Tidak komutatif: f ∘ g ≠ g ∘ f (pada umumnya).</li>
<li>Asosiatif: (f ∘ g) ∘ h = f ∘ (g ∘ h).</li>
<li>Ada fungsi identitas I(x) = x sehingga f ∘ I = I ∘ f = f.</li>
</ol>
<h3>Domain fungsi komposisi</h3>
<p>Domain (f ∘ g) adalah nilai x yang boleh masuk ke g <em>dan</em> hasil g(x)-nya boleh masuk ke f.</p>
<p>Contoh: f(x) = √x dan g(x) = x − 4. (f ∘ g)(x) = √(x − 4), dengan syarat x − 4 ≥ 0 sehingga <strong>x ≥ 4</strong>.</p>
<h3>Komposisi tiga fungsi</h3>
<p>f(x) = x + 1, g(x) = 2x, h(x) = x − 5. (f ∘ g ∘ h)(x) = f(g(h(x))) = f(2(x − 5)) = 2x − 10 + 1 = <strong>2x − 9</strong>. Untuk x = 7 hasilnya 5.</p>
<h3>Mau melihat videonya?</h3>
<p>Cari di mesin pencari video dengan kata kunci "fungsi komposisi kelas 11", lalu catat satu hal baru yang belum ada pada materi ini. Guru juga dapat menambahkan tautan video pilihan lewat menu Materi Baru.</p>
HTML],
        ['topic' => 2, 'type' => 'text', 'title' => 'Latihan 2 (Mandiri)', 'published' => 1, 'content' => <<<'HTML'
<ol>
<li>f(x) = x − 3 dan g(x) = 2x + 1. Tentukan (f ∘ g)(x), (g ∘ f)(x), dan (f ∘ g)(4).</li>
<li>f(x) = x² dan g(x) = x + 2. Tentukan (f ∘ g)(x), (g ∘ f)(x), dan (g ∘ f)(−3).</li>
<li>f(x) = √x dan g(x) = x − 9. Tentukan rumus dan domain (f ∘ g)(x).</li>
<li>Harga barang Rp200.000. Diskon 10% kemudian kupon Rp20.000 versus kupon dulu kemudian diskon. Mana yang lebih hemat bagi pembeli? Tunjukkan dengan fungsi.</li>
<li>f(x) = x + 1, g(x) = 2x, h(x) = x − 5. Tentukan (f ∘ g ∘ h)(x) dan (f ∘ g ∘ h)(7).</li>
</ol>
<p><em>Tantangan:</em> Cari satu contoh pasangan fungsi f dan g (selain f = g) sehingga f ∘ g = g ∘ f. Petunjuk: coba fungsi kelipatan, misalnya f(x) = 2x dan g(x) = 5x.</p>
HTML],
        ['topic' => 2, 'type' => 'text', 'title' => 'Pembahasan Latihan 2', 'published' => 0, 'content' => <<<'HTML'
<ol>
<li>(f ∘ g)(x) = (2x + 1) − 3 = 2x − 2. (g ∘ f)(x) = 2(x − 3) + 1 = 2x − 5. (f ∘ g)(4) = 6.</li>
<li>(f ∘ g)(x) = (x + 2)² = x² + 4x + 4. (g ∘ f)(x) = x² + 2. (g ∘ f)(−3) = 9 + 2 = 11.</li>
<li>(f ∘ g)(x) = √(x − 9), domain x ≥ 9.</li>
<li>Diskon dulu lalu kupon: 0,9x − 20.000 = Rp160.000. Kupon dulu lalu diskon: 0,9x − 18.000 = Rp162.000. Pembeli lebih hemat bila <strong>diskon dulu, baru kupon</strong> (Rp160.000).</li>
<li>(f ∘ g ∘ h)(x) = f(g(x − 5)) = f(2x − 10) = 2x − 9. Untuk x = 7: 5.</li>
</ol>
<p><em>Tantangan:</em> f(g(x)) = 2(5x) = 10x dan g(f(x)) = 5(2x) = 10x. Jadi pada fungsi kelipatan, komposisi bersifat komutatif.</p>
HTML],
        // ---------------------------------------------------------------- 3
        ['topic' => 3, 'type' => 'text', 'title' => 'Materi 3: Mencari Fungsi dari Hasil Komposisi', 'published' => 1, 'content' => <<<'HTML'
<h2>Membalik pertanyaan</h2>
<p>Pada pertemuan 2 kita menghitung (f ∘ g)(x) dari f dan g. Sekarang kebalikannya: hasil komposisi dan <strong>salah satu</strong> fungsi diketahui, kita cari fungsi yang satunya.</p>
<h3>Kasus A: yang dicari fungsi bagian luar (f), g diketahui</h3>
<p>Misalkan g(x) = t, ubah x menjadi bentuk t, lalu substitusikan ke (f ∘ g)(x).</p>
<p><strong>Contoh.</strong> g(x) = x + 2 dan (f ∘ g)(x) = x² + 4x + 5. Tentukan f(x).</p>
<ol>
<li>Misal t = x + 2 sehingga x = t − 2.</li>
<li>f(t) = (t − 2)² + 4(t − 2) + 5 = t² − 4t + 4 + 4t − 8 + 5 = t² + 1.</li>
<li>Jadi <strong>f(x) = x² + 1</strong>. Cek: f(x + 2) = (x + 2)² + 1 = x² + 4x + 5 ✓.</li>
</ol>
<p><strong>Contoh lain.</strong> g(x) = 2x − 1 dan (f ∘ g)(x) = 4x² − 2x + 3. Maka x = (t + 1)/2, sehingga f(t) = (t + 1)² − (t + 1) + 3 = t² + t + 3. Jadi f(x) = x² + x + 3.</p>
<h3>Kasus B: yang dicari fungsi bagian dalam (g), f diketahui</h3>
<p>Karena f(g(x)) = (f ∘ g)(x), selesaikan persamaannya untuk g(x).</p>
<p><strong>Contoh.</strong> f(x) = 3x − 1 dan (f ∘ g)(x) = 6x + 8. Maka 3·g(x) − 1 = 6x + 8, sehingga 3·g(x) = 6x + 9 dan <strong>g(x) = 2x + 3</strong>. Cek: f(2x + 3) = 6x + 9 − 1 = 6x + 8 ✓.</p>
<h3>Kasus C: yang dicari fungsi f dari (g ∘ f)</h3>
<p>Jika g diketahui dan (g ∘ f)(x) diketahui, tentukan f dengan cara Kasus B.</p>
<blockquote>Selalu lakukan pengecekan: substitusikan jawabanmu, hasilnya harus sama dengan komposisi yang diketahui.</blockquote>
HTML],
        ['topic' => 3, 'type' => 'text', 'title' => 'Latihan 3 (Mandiri)', 'published' => 1, 'content' => <<<'HTML'
<ol>
<li>f(x) = x + 5 dan (f ∘ g)(x) = 3x + 8. Tentukan g(x).</li>
<li>g(x) = x − 1 dan (f ∘ g)(x) = x² + 2x + 3. Tentukan f(x).</li>
<li>g(x) = 2x + 1 dan (f ∘ g)(x) = 4x² + 4x + 3. Tentukan f(x).</li>
<li>f(x) = 3x − 2 dan (g ∘ f)(x) = 6x + 1. Tentukan g(x).</li>
<li>f(x) = x − 2 dan (f ∘ g)(x) = x² − 3x + 1. Tentukan g(x).</li>
</ol>
HTML],
        ['topic' => 3, 'type' => 'text', 'title' => 'Pembahasan Latihan 3', 'published' => 0, 'content' => <<<'HTML'
<ol>
<li>g(x) + 5 = 3x + 8 sehingga g(x) = 3x + 3.</li>
<li>t = x − 1, x = t + 1. f(t) = (t + 1)² + 2(t + 1) + 3 = t² + 4t + 6. Jadi f(x) = x² + 4x + 6.</li>
<li>x = (t − 1)/2. f(t) = (t − 1)² + 2(t − 1) + 3 = t² + 2. Jadi f(x) = x² + 2.</li>
<li>t = 3x − 2, x = (t + 2)/3. g(t) = 6(t + 2)/3 + 1 = 2t + 5. Jadi g(x) = 2x + 5. Cek: g(3x − 2) = 6x − 4 + 5 = 6x + 1 ✓.</li>
<li>g(x) − 2 = x² − 3x + 1 sehingga g(x) = x² − 3x + 3.</li>
</ol>
HTML],
        // ---------------------------------------------------------------- 4
        ['topic' => 4, 'type' => 'text', 'title' => 'Materi 4: Fungsi Invers', 'published' => 1, 'content' => <<<'HTML'
<h2>Membalik sebuah proses</h2>
<p>Konversi Celsius ke Fahrenheit: F = 9C/5 + 32. Bila kita punya F dan ingin kembali ke C, kita membalik prosesnya. Pembalik fungsi inilah <strong>fungsi invers</strong>, ditulis f⁻¹ (bukan 1/f).</p>
<blockquote>f(a) = b  ⟺  f⁻¹(b) = a. Fungsi f punya invers jika dan hanya jika f bijektif.</blockquote>
<h3>Langkah menentukan invers</h3>
<ol>
<li>Tulis y = f(x).</li>
<li>Nyatakan x dalam y (x = ...).</li>
<li>Ganti y menjadi x. Itulah f⁻¹(x).</li>
</ol>
<h3>Contoh 1: fungsi linear</h3>
<p>f(x) = 3x − 5. y = 3x − 5 sehingga x = (y + 5)/3. Jadi <strong>f⁻¹(x) = (x + 5)/3</strong>. Cek: f(f⁻¹(x)) = 3·(x + 5)/3 − 5 = x ✓.</p>
<h3>Contoh 2: fungsi pecahan linear</h3>
<p>f(x) = (2x + 1)/(x − 3), x ≠ 3. y(x − 3) = 2x + 1 sehingga xy − 3y = 2x + 1, maka x(y − 2) = 3y + 1 dan x = (3y + 1)/(y − 2). Jadi <strong>f⁻¹(x) = (3x + 1)/(x − 2), x ≠ 2</strong>.</p>
<blockquote>Rumus cepat: f(x) = (ax + b)/(cx + d) memiliki invers f⁻¹(x) = (−dx + b)/(cx − a). Pada contoh, a = 2, b = 1, c = 1, d = −3, sehingga f⁻¹(x) = (3x + 1)/(x − 2) ✓.</blockquote>
<h3>Contoh 3: fungsi kuadrat (domain dibatasi)</h3>
<p>f(x) = x² + 2x dengan x ≥ −1. Karena f(x) = (x + 1)² − 1 maka y + 1 = (x + 1)². Pada domain x ≥ −1 berlaku x + 1 ≥ 0, sehingga x = −1 + √(y + 1). Jadi <strong>f⁻¹(x) = √(x + 1) − 1, x ≥ −1</strong>.</p>
<p>Tanpa pembatasan domain, f(x) = x² + 2x bukan fungsi satu-satu sehingga tidak punya invers.</p>
<h3>Sifat-sifat invers</h3>
<ol>
<li>(f ∘ f⁻¹)(x) = (f⁻¹ ∘ f)(x) = x.</li>
<li>(f⁻¹)⁻¹ = f.</li>
<li>(f ∘ g)⁻¹ = g⁻¹ ∘ f⁻¹ (urutan dibalik, seperti melepas sepatu lalu kaus kaki).</li>
</ol>
<p><strong>Contoh sifat 3.</strong> f(x) = x + 2 dan g(x) = 3x. (f ∘ g)(x) = 3x + 2 sehingga (f ∘ g)⁻¹(x) = (x − 2)/3. Di lain pihak g⁻¹(x) = x/3 dan f⁻¹(x) = x − 2, sehingga (g⁻¹ ∘ f⁻¹)(x) = (x − 2)/3. Hasilnya sama ✓.</p>
HTML],
        ['topic' => 4, 'type' => 'text', 'title' => 'Latihan 4 (Mandiri)', 'published' => 1, 'content' => <<<'HTML'
<ol>
<li>f(x) = 7x + 3. Tentukan f⁻¹(x) dan f⁻¹(10).</li>
<li>f(x) = (x − 4)/3. Tentukan f⁻¹(x).</li>
<li>f(x) = (2x + 5)/(x + 1), x ≠ −1. Tentukan f⁻¹(x) dan syaratnya.</li>
<li>f(x) = x² − 4x + 1 dengan x ≥ 2. Tentukan f⁻¹(x) dan f⁻¹(1).</li>
<li>f(x) = 2x + 1 dan g(x) = x − 4. Tentukan (f ∘ g)⁻¹(x) dengan dua cara: langsung, dan memakai g⁻¹ ∘ f⁻¹.</li>
</ol>
HTML],
        ['topic' => 4, 'type' => 'text', 'title' => 'Pembahasan Latihan 4', 'published' => 0, 'content' => <<<'HTML'
<ol>
<li>x = (y − 3)/7 sehingga f⁻¹(x) = (x − 3)/7 dan f⁻¹(10) = 1.</li>
<li>y = (x − 4)/3 sehingga x = 3y + 4, maka f⁻¹(x) = 3x + 4.</li>
<li>y(x + 1) = 2x + 5, x(y − 2) = 5 − y, x = (5 − y)/(y − 2). Jadi f⁻¹(x) = (5 − x)/(x − 2), x ≠ 2.</li>
<li>f(x) = (x − 2)² − 3 sehingga y + 3 = (x − 2)². Karena x ≥ 2: x = 2 + √(y + 3). Jadi f⁻¹(x) = 2 + √(x + 3), x ≥ −3. f⁻¹(1) = 2 + 2 = 4 (cek: f(4) = 16 − 16 + 1 = 1 ✓).</li>
<li>Langsung: (f ∘ g)(x) = 2(x − 4) + 1 = 2x − 7, sehingga (f ∘ g)⁻¹(x) = (x + 7)/2. Dengan sifat: g⁻¹(x) = x + 4, f⁻¹(x) = (x − 1)/2, (g⁻¹ ∘ f⁻¹)(x) = (x − 1)/2 + 4 = (x + 7)/2 ✓.</li>
</ol>
HTML],
        // ---------------------------------------------------------------- 5
        ['topic' => 5, 'type' => 'text', 'title' => 'Materi 5: Studi Kasus Dunia Kerja', 'published' => 1, 'content' => <<<'HTML'
<h2>Komposisi dan invers di tempat kerja</h2>
<p>Pelajari keempat kasus berikut. Pilih kasus yang paling dekat dengan program keahlianmu untuk dibahas bersama kelompok.</p>
<h3>Kasus 1: Konversi suhu (teknik, kuliner, kesehatan)</h3>
<p>Celsius ke Fahrenheit: f(C) = 9C/5 + 32. Fahrenheit kembali ke Celsius adalah inversnya: f⁻¹(F) = 5(F − 32)/9. Sebuah oven menunjukkan 77°F, maka suhunya 5(77 − 32)/9 = 25°C.</p>
<h3>Kasus 2: Biaya produksi (permesinan, otomotif, manufaktur)</h3>
<p>Mesin bubut menghasilkan p(t) = 12t unit untuk t jam kerja. Biaya produksi b(p) = 8.500p + 150.000 rupiah.</p>
<ul>
<li>Biaya menurut jam kerja: (b ∘ p)(t) = 8.500(12t) + 150.000 = <strong>102.000t + 150.000</strong>.</li>
<li>Untuk 5 jam: Rp660.000.</li>
<li>Dengan anggaran Rp1.170.000, lama kerja memakai invers: t = (1.170.000 − 150.000)/102.000 = <strong>10 jam</strong>.</li>
</ul>
<h3>Kasus 3: Harga jual (akuntansi, bisnis ritel, pemasaran)</h3>
<p>Harga pokok x. Harga jual dengan laba 25%: f(x) = 1,25x. Harga setelah diskon 10%: g(y) = 0,9y. Maka (g ∘ f)(x) = 1,125x. Jika harga akhir pelanggan Rp90.000, harga pokok: x = 90.000/1,125 = <strong>Rp80.000</strong>.</p>
<h3>Kasus 4: Sensor suhu (TKJ, elektronika, mekatronika)</h3>
<p>Sensor suhu analog menghasilkan tegangan V = 0,01T + 0,5 volt untuk suhu T°C. Mikrokontroler membaca V lalu menghitung suhu dengan invers: T = (V − 0,5)/0,01 = 100V − 50. Bila V = 0,75 volt maka T = 25°C.</p>
<h3>Pertanyaan diskusi</h3>
<ol>
<li>Pada Kasus 3, apakah (g ∘ f)(x) sama dengan (f ∘ g)(x)? Jelaskan.</li>
<li>Mengapa pada Kasus 2 kita memakai invers dan bukan sekadar coba-coba nilai t?</li>
<li>Sebutkan satu proses di bidang keahlianmu yang terdiri dari dua tahap atau lebih.</li>
</ol>
HTML],
        ['topic' => 5, 'type' => 'assignment', 'title' => 'Mini Proyek: Model Fungsi di Bidang Keahlianku', 'published' => 1, 'max' => 100, 'content' => <<<'HTML'
<h3>Petunjuk</h3>
<p>Kerjakan secara individu atau berpasangan. Buat <strong>satu situasi nyata dari bidang keahlianmu</strong> yang melibatkan dua tahap proses, lalu modelkan dengan fungsi.</p>
<ol>
<li>Jelaskan situasinya (1 paragraf) dan tentukan fungsi f dan g beserta artinya (apa input dan outputnya).</li>
<li>Tentukan (f ∘ g)(x) dan (g ∘ f)(x). Bandingkan dan jelaskan mana yang sesuai dengan urutan proses sebenarnya.</li>
<li>Tentukan fungsi invers dari salah satu fungsi (atau komposisinya) dan jelaskan manfaatnya, misalnya mencari nilai awal dari hasil akhir.</li>
<li>Beri satu contoh perhitungan dengan angka dan lakukan pengecekan.</li>
</ol>
<h3>Rubrik penilaian (total 100)</h3>
<table><thead><tr><th>Aspek</th><th>Skor</th></tr></thead><tbody>
<tr><td>Kesesuaian situasi dengan bidang keahlian dan kejelasan makna fungsi</td><td>20</td></tr>
<tr><td>Ketepatan komposisi (dua urutan) dan penjelasannya</td><td>25</td></tr>
<tr><td>Ketepatan fungsi invers dan manfaatnya</td><td>25</td></tr>
<tr><td>Contoh numerik dan pengecekan</td><td>20</td></tr>
<tr><td>Kerapian dan kejujuran karya</td><td>10</td></tr>
</tbody></table>
<p>Kumpulkan dalam bentuk teks di kolom jawaban dan/atau unggah berkas (foto tulisan tangan yang jelas, PDF, atau dokumen).</p>
HTML],
        // ---------------------------------------------------------------- 6
        ['topic' => 6, 'type' => 'text', 'title' => 'Rangkuman dan Rumus Penting', 'published' => 1, 'content' => <<<'HTML'
<h2>Rangkuman</h2>
<table><thead><tr><th>Konsep</th><th>Rumus / ide pokok</th></tr></thead><tbody>
<tr><td>Fungsi komposisi</td><td>(f ∘ g)(x) = f(g(x)); kerjakan g dulu</td></tr>
<tr><td>Sifat komposisi</td><td>Tidak komutatif; asosiatif; identitas I(x) = x</td></tr>
<tr><td>Domain (f ∘ g)</td><td>x ∈ Dg dan g(x) ∈ Df</td></tr>
<tr><td>Mencari fungsi dari komposisi</td><td>Misal g(x) = t lalu nyatakan x dalam t; atau selesaikan f(g(x)) untuk g(x)</td></tr>
<tr><td>Syarat invers</td><td>Fungsi harus bijektif (batasi domain bila perlu)</td></tr>
<tr><td>Langkah invers</td><td>y = f(x) → x dalam y → ganti y menjadi x</td></tr>
<tr><td>Invers pecahan linear</td><td>f(x) = (ax + b)/(cx + d) → f⁻¹(x) = (−dx + b)/(cx − a)</td></tr>
<tr><td>Sifat invers</td><td>f ∘ f⁻¹ = f⁻¹ ∘ f = I; (f ∘ g)⁻¹ = g⁻¹ ∘ f⁻¹</td></tr>
</tbody></table>
<h3>Kesalahan yang sering terjadi</h3>
<ul>
<li>Terbalik urutan: (f ∘ g)(x) dikerjakan g dulu, bukan f dulu.</li>
<li>Menulis f⁻¹(x) sebagai 1/f(x). Keduanya berbeda.</li>
<li>Lupa membatasi domain saat mencari invers fungsi kuadrat.</li>
<li>Pada (f ∘ g)⁻¹, lupa membalik urutan menjadi g⁻¹ ∘ f⁻¹.</li>
</ul>
HTML],
        ['topic' => 6, 'type' => 'text', 'title' => 'Pengayaan: Soal Bernalar Tingkat Tinggi', 'published' => 1, 'content' => <<<'HTML'
<p>Untuk kamu yang ingin menantang diri. Kerjakan tanpa terburu-buru dan tuliskan alasan tiap langkah.</p>
<ol>
<li>Fungsi linear f(x) = ax + b dengan a &gt; 0 memenuhi f(f(x)) = 4x + 9. Tentukan f(x).</li>
<li>Tunjukkan bahwa f(x) = (x + 1)/(x − 1), x ≠ 1, adalah fungsi yang inversnya adalah dirinya sendiri. Hitung f(5) dan f(f(5)).</li>
<li>Jika f(x) = 2x + 3 dan (f ∘ g)(x) = 6x + 1, tentukan g(x) lalu (g ∘ f)(x). Apakah f ∘ g = g ∘ f?</li>
</ol>
<p><em>Petunjuk soal 1:</em> f(f(x)) = a(ax + b) + b = a²x + ab + b. Samakan koefisien dengan 4x + 9.</p>
<p><em>Jawaban singkat untuk mengecek:</em> (1) f(x) = 2x + 3. (2) f(5) = 3/2 dan f(f(5)) = 5. (3) g(x) = 3x − 1 dan (g ∘ f)(x) = 6x + 8; f ∘ g ≠ g ∘ f.</p>
HTML],
        ['topic' => 6, 'type' => 'exam', 'title' => 'Kuis: Fungsi Komposisi dan Invers', 'published' => 1, 'content' => 'Kerjakan kuis CBT setelah menyelesaikan Pertemuan 1 sampai 5. Baca petunjuk dan token dari gurumu. Kuis dapat diulang sesuai kesempatan yang diberikan.'],
        ['topic' => 6, 'type' => 'assignment', 'title' => 'Refleksi Belajar', 'published' => 1, 'max' => 100, 'content' => <<<'HTML'
<p>Jawablah dengan jujur dan dengan kalimatmu sendiri (tidak ada jawaban benar atau salah).</p>
<ol>
<li>Konsep apa yang paling kamu pahami pada topik ini? Berikan contohnya.</li>
<li>Bagian mana yang masih membingungkan? Apa yang akan kamu lakukan untuk memahaminya?</li>
<li>Bagaimana komposisi atau invers dapat membantumu di pekerjaan atau bidang keahlianmu kelak?</li>
<li>Bagaimana kamu menilai kontribusimu dalam diskusi dan kerja kelompok? (1 sampai 5 beserta alasannya)</li>
</ol>
HTML],
    ],
    // ------------------------------------------------------------------ bank soal & kuis
    'exam' => [
        'title' => 'Kuis Fungsi Komposisi dan Invers (XI)',
        'duration' => 45, 'kkm' => 75, 'max_attempts' => 2,
        'instructions' => 'Kuis latihan Fungsi Komposisi dan Invers. Kerjakan dengan jujur. Soal terdiri dari pilihan ganda, pilihan ganda kompleks, kategori (benar/salah), menjodohkan, isian singkat, dan uraian.',
    ],
    'material' => 'Fungsi Komposisi dan Invers',
    'questions' => [
        ['type' => 'single_choice', 'level' => 'C1', 'diff' => 'mudah', 'weight' => 1, 'key' => 'B',
         'text' => 'Diketahui f(x) = 2x − 3. Nilai f(5) adalah ....',
         'options' => ['5', '7', '10', '13', '15'],
         'explanation' => 'f(5) = 2(5) − 3 = 7.', 'indicator' => 'Menghitung nilai fungsi'],
        ['type' => 'single_choice', 'level' => 'C3', 'diff' => 'sedang', 'weight' => 1, 'key' => 'C',
         'text' => 'Diketahui f(x) = 3x + 1 dan g(x) = x² − 2. Rumus (f ∘ g)(x) adalah ....',
         'options' => ['3x² − 2', 'x² + 3x − 1', '3x² − 5', '9x² + 6x − 1', '3x² + 1'],
         'explanation' => '(f ∘ g)(x) = f(g(x)) = 3(x² − 2) + 1 = 3x² − 5.', 'indicator' => 'Menentukan rumus fungsi komposisi'],
        ['type' => 'single_choice', 'level' => 'C3', 'diff' => 'mudah', 'weight' => 1, 'key' => 'D',
         'text' => 'Diketahui f(x) = x + 4 dan g(x) = 2x − 1. Nilai (g ∘ f)(3) adalah ....',
         'options' => ['7', '9', '11', '13', '15'],
         'explanation' => 'f(3) = 7 kemudian g(7) = 2(7) − 1 = 13.', 'indicator' => 'Menghitung nilai fungsi komposisi'],
        ['type' => 'single_choice', 'level' => 'C4', 'diff' => 'sedang', 'weight' => 1, 'key' => 'A',
         'text' => 'Diketahui f(x) = 2x − 1 dan (f ∘ g)(x) = 6x + 5. Fungsi g(x) adalah ....',
         'options' => ['3x + 3', '3x + 2', '6x + 3', '6x + 6', '12x + 11'],
         'explanation' => '2·g(x) − 1 = 6x + 5 sehingga g(x) = 3x + 3.', 'indicator' => 'Menentukan fungsi dalam dari hasil komposisi'],
        ['type' => 'single_choice', 'level' => 'C4', 'diff' => 'sulit', 'weight' => 1, 'key' => 'E',
         'text' => 'Diketahui g(x) = x − 2 dan (f ∘ g)(x) = x² − 4x + 7. Fungsi f(x) adalah ....',
         'options' => ['x² + 1', 'x² + 2', 'x² − 3', 'x² + 4', 'x² + 3'],
         'explanation' => 'Misal t = x − 2, x = t + 2. f(t) = (t + 2)² − 4(t + 2) + 7 = t² + 3. Jadi f(x) = x² + 3.', 'indicator' => 'Menentukan fungsi luar dari hasil komposisi'],
        ['type' => 'single_choice', 'level' => 'C2', 'diff' => 'mudah', 'weight' => 1, 'key' => 'C',
         'text' => 'Diketahui f(x) = 4x − 7. Nilai f⁻¹(9) adalah ....',
         'options' => ['2', '3', '4', '5', '6'],
         'explanation' => 'f⁻¹(x) = (x + 7)/4 sehingga f⁻¹(9) = 16/4 = 4.', 'indicator' => 'Menentukan nilai fungsi invers'],
        ['type' => 'single_choice', 'level' => 'C3', 'diff' => 'sedang', 'weight' => 1, 'key' => 'B',
         'text' => 'Invers dari f(x) = (3x + 2)/(x − 1), x ≠ 1, adalah f⁻¹(x) = ....',
         'options' => ['(x − 2)/(x + 3)', '(x + 2)/(x − 3), x ≠ 3', '(x − 1)/(3x + 2)', '(3x − 2)/(x + 1)', '(x + 2)/(x + 3)'],
         'explanation' => 'y(x − 1) = 3x + 2 → x(y − 3) = y + 2 → x = (y + 2)/(y − 3). Jadi f⁻¹(x) = (x + 2)/(x − 3), x ≠ 3.', 'indicator' => 'Menentukan invers fungsi pecahan linear'],
        ['type' => 'single_choice', 'level' => 'C4', 'diff' => 'sulit', 'weight' => 1, 'key' => 'D',
         'text' => 'Diketahui f(x) = 2x + 1 dan g(x) = x − 3. Rumus (f ∘ g)⁻¹(x) adalah ....',
         'options' => ['(x − 5)/2', '(x − 7)/2', '2x + 5', '(x + 5)/2', '(x + 7)/2'],
         'explanation' => '(f ∘ g)(x) = 2(x − 3) + 1 = 2x − 5. Inversnya (x + 5)/2.', 'indicator' => 'Menentukan invers fungsi komposisi'],
        ['type' => 'single_choice', 'level' => 'C4', 'diff' => 'sedang', 'weight' => 1, 'key' => 'B',
         'text' => 'Sebuah mesin menghasilkan p(t) = 20t unit untuk t jam kerja. Pendapatan dari p unit adalah r(p) = 15.000p − 200.000 rupiah. Pendapatan setelah mesin bekerja 8 jam adalah ....',
         'options' => ['Rp1.800.000', 'Rp2.200.000', 'Rp2.400.000', 'Rp2.600.000', 'Rp3.000.000'],
         'explanation' => 'p(8) = 160 unit. r(160) = 15.000 × 160 − 200.000 = 2.400.000 − 200.000 = Rp2.200.000.', 'indicator' => 'Menerapkan fungsi komposisi pada masalah kontekstual'],
        ['type' => 'multiple_choice', 'level' => 'C3', 'diff' => 'sedang', 'weight' => 2, 'key' => 'A,C,E',
         'text' => 'Diketahui f(x) = x + 1, g(x) = 2x, dan h(x) = x². Pilih <strong>semua</strong> pernyataan yang benar.',
         'options' => ['(f ∘ g)(x) = 2x + 1', '(g ∘ f)(x) = 2x + 1', '(f ∘ h)(x) = x² + 1', '(h ∘ f)(x) = x² + 1', '(g ∘ h)(x) = 2x²'],
         'explanation' => '(g ∘ f)(x) = 2(x + 1) = 2x + 2 dan (h ∘ f)(x) = (x + 1)², sehingga pernyataan B dan D salah.', 'indicator' => 'Menentukan beberapa fungsi komposisi'],
        ['type' => 'multiple_choice', 'level' => 'C4', 'diff' => 'sulit', 'weight' => 2, 'key' => 'A,C,E',
         'text' => 'Pada daerah asalnya, fungsi manakah yang memiliki fungsi invers? Pilih <strong>semua</strong> yang benar.',
         'options' => ['f(x) = 2x + 5, x bilangan real', 'f(x) = x², x bilangan real', 'f(x) = x³, x bilangan real', 'f(x) = |x|, x bilangan real', 'f(x) = (x + 1)/(x − 2), x ≠ 2'],
         'explanation' => 'Invers ada bila fungsi satu-satu (bijektif pada daerah hasilnya). x² dan |x| tidak satu-satu karena f(2) = f(−2).', 'indicator' => 'Menganalisis syarat fungsi invers'],
        ['type' => 'category', 'level' => 'C3', 'diff' => 'sedang', 'weight' => 2,
         'categories' => ['Benar', 'Salah'],
         'text' => 'Diketahui f(x) = x + 3 dan g(x) = 2x. Tentukan apakah setiap pernyataan berikut Benar atau Salah.',
         'statements' => [['(f ∘ g)(1) = 5', 'Benar'], ['(g ∘ f)(1) = 5', 'Salah'], ['(f ∘ g)(x) = (g ∘ f)(x) untuk setiap x', 'Salah'], ['(f ∘ g)(x) = 2x + 3', 'Benar']],
         'explanation' => '(f ∘ g)(x) = 2x + 3 sehingga (f ∘ g)(1) = 5. (g ∘ f)(x) = 2x + 6 sehingga (g ∘ f)(1) = 8, dan keduanya tidak sama.', 'indicator' => 'Menganalisis pernyataan tentang komposisi'],
        ['type' => 'category', 'level' => 'C3', 'diff' => 'sedang', 'weight' => 2,
         'categories' => ['Benar', 'Salah'],
         'text' => 'Diketahui f(x) = 2x − 6. Tentukan apakah setiap pernyataan berikut Benar atau Salah.',
         'statements' => [['f⁻¹(x) = (x + 6)/2', 'Benar'], ['f⁻¹(4) = 5', 'Benar'], ['f⁻¹(x) = x/2 − 6', 'Salah'], ['f⁻¹(0) = −3', 'Salah'], ['(f ∘ f⁻¹)(7) = 7', 'Benar']],
         'explanation' => 'y = 2x − 6 sehingga x = (y + 6)/2. f⁻¹(4) = 5 dan f⁻¹(0) = 3. Selalu berlaku (f ∘ f⁻¹)(x) = x.', 'indicator' => 'Menganalisis pernyataan tentang invers'],
        ['type' => 'category', 'level' => 'C2', 'diff' => 'mudah', 'weight' => 2,
         'categories' => ['Sesuai', 'Tidak Sesuai'],
         'text' => 'Tentukan apakah setiap pernyataan berikut <strong>sesuai</strong> atau <strong>tidak sesuai</strong> dengan sifat fungsi komposisi dan invers.',
         'statements' => [['Komposisi fungsi bersifat komutatif: f ∘ g = g ∘ f untuk semua f dan g', 'Tidak Sesuai'], ['Komposisi fungsi bersifat asosiatif: (f ∘ g) ∘ h = f ∘ (g ∘ h)', 'Sesuai'], ['(f ∘ g)⁻¹ = g⁻¹ ∘ f⁻¹', 'Sesuai'], ['(f ∘ g)⁻¹ = f⁻¹ ∘ g⁻¹ untuk semua f dan g', 'Tidak Sesuai'], ['Untuk fungsi identitas I(x) = x berlaku f ∘ I = I ∘ f = f', 'Sesuai']],
         'explanation' => 'Komposisi tidak komutatif secara umum. Invers komposisi membalik urutan: (f ∘ g)⁻¹ = g⁻¹ ∘ f⁻¹.', 'indicator' => 'Mengenali sifat komposisi dan invers'],
        ['type' => 'matching', 'level' => 'C3', 'diff' => 'sedang', 'weight' => 2,
         'text' => 'Jodohkan setiap fungsi dengan fungsi inversnya.',
         'pairs' => [['f(x) = x − 7', 'x + 7'], ['f(x) = 5x', 'x/5'], ['f(x) = 2x + 3', '(x − 3)/2'], ['f(x) = 1/x, x ≠ 0', '1/x']],
         'decoys' => ['2x − 3'],
         'explanation' => 'Invers dicari dengan menyatakan x dalam y. Fungsi 1/x adalah invers dirinya sendiri.', 'indicator' => 'Menentukan fungsi invers sederhana'],
        ['type' => 'matching', 'level' => 'C2', 'diff' => 'sedang', 'weight' => 2,
         'text' => 'Jodohkan situasi berikut dengan konsep yang tepat.',
         'pairs' => [['Menghitung harga akhir setelah diskon kemudian ongkos kirim', 'Fungsi komposisi'], ['Menentukan jam kerja dari upah yang diterima', 'Fungsi invers'], ['Menentukan harga sebelum diskon dari harga yang dibayar', 'Fungsi invers'], ['Proses bertahap bahan menjadi produk menjadi pendapatan', 'Fungsi komposisi']],
         'decoys' => ['Fungsi konstan'],
         'explanation' => 'Proses dua tahap berurutan adalah komposisi. Mencari nilai awal dari hasil adalah invers.', 'indicator' => 'Mengaitkan konteks dengan konsep'],
        ['type' => 'short_answer', 'level' => 'C3', 'diff' => 'mudah', 'weight' => 1, 'answers' => ['18'],
         'text' => 'Diketahui f(x) = 5x − 2 dan g(x) = x + 1. Nilai (f ∘ g)(3) adalah ....',
         'explanation' => 'g(3) = 4 kemudian f(4) = 5(4) − 2 = 18.', 'indicator' => 'Menghitung nilai fungsi komposisi'],
        ['type' => 'short_answer', 'level' => 'C3', 'diff' => 'sedang', 'weight' => 1, 'answers' => ['-6', '−6'],
         'text' => 'Diketahui f(x) = 2x + 8. Nilai f⁻¹(−4) adalah ....',
         'explanation' => 'f⁻¹(x) = (x − 8)/2 sehingga f⁻¹(−4) = (−4 − 8)/2 = −6.', 'indicator' => 'Menentukan nilai fungsi invers'],
        ['type' => 'essay', 'level' => 'C5', 'diff' => 'sulit', 'weight' => 4,
         'text' => 'Sebuah toko komputer memberi diskon 15% untuk semua laptop, yaitu g(x) = 0,85x. Pelanggan kemudian memakai voucher potongan Rp50.000, yaitu f(x) = x − 50.000, dengan x harga laptop.<br><br>a. Tulis rumus (f ∘ g)(x) dan jelaskan artinya.<br>b. Hitung harga yang dibayar untuk laptop seharga Rp8.000.000.<br>c. Bila voucher dipakai lebih dulu lalu diskon, tuliskan rumusnya dan bandingkan hasilnya untuk laptop yang sama.<br>d. Seorang pelanggan membayar Rp4.200.000 (diskon lalu voucher). Tentukan harga awal laptopnya.',
         'explanation' => 'Rubrik (skor 4): a) (f ∘ g)(x) = 0,85x − 50.000, artinya diskon dulu kemudian voucher (1). b) Rp6.750.000 (1). c) (g ∘ f)(x) = 0,85(x − 50.000) = 0,85x − 42.500 sehingga Rp6.757.500, berbeda sehingga urutan berpengaruh (1). d) 0,85x − 50.000 = 4.200.000 sehingga x = 4.250.000/0,85 = Rp5.000.000 (1).', 'indicator' => 'Menyelesaikan masalah kontekstual dengan komposisi dan invers'],
    ],
];
