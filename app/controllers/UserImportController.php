<?php
declare(strict_types=1);

/**
 * Impor pengguna massal (siswa, guru, proktor, admin) dari template Excel (.xlsx) atau CSV.
 * Hanya administrator. Mendukung simulasi (dry run) sehingga file bisa dicek dulu tanpa menyimpan apa pun.
 */
class UserImportController
{
    private const HEADERS = ['peran', 'username', 'nama_lengkap', 'nis', 'nip', 'kelas', 'jenis_kelamin', 'telepon', 'email', 'password'];

    /** kunci kolom => nama-nama header yang dikenali (huruf kecil, tanpa spasi/simbol) */
    private const ALIASES = [
        'peran' => ['peran', 'role', 'jenis', 'jabatan', 'sebagai', 'tipe'],
        'username' => ['username', 'user', 'namapengguna', 'userid', 'login', 'namauser'],
        'nama_lengkap' => ['namalengkap', 'nama', 'fullname', 'namasiswa', 'namapeserta', 'namaguru', 'namapegawai'],
        'nis' => ['nis', 'nomorinduk', 'nomorindukssiswa', 'nisn'],
        'nip' => ['nip', 'nuptk', 'nipnuptk'],
        'kelas' => ['kelas', 'class', 'rombel', 'rombonganbelajar'],
        'jenis_kelamin' => ['jeniskelamin', 'jk', 'gender', 'lp', 'kelamin', 'sex'],
        'telepon' => ['telepon', 'telp', 'hp', 'nohp', 'nomorhp', 'phone', 'whatsapp', 'wa', 'notelp'],
        'email' => ['email', 'surel', 'emailaddress'],
        'password' => ['password', 'sandi', 'katasandi', 'pass', 'katakunci'],
    ];

    private function norm(string $s): string
    {
        return preg_replace('/[^a-z0-9]/', '', mb_strtolower(trim($s))) ?? '';
    }

    private function roleOf(string $raw): ?string
    {
        $r = $this->norm($raw);
        if ($r === '') return 'student';
        return [
            'siswa' => 'student', 'student' => 'student', 'peserta' => 'student', 'pesertadidik' => 'student',
            'guru' => 'teacher', 'teacher' => 'teacher', 'pengajar' => 'teacher',
            'proktor' => 'proctor', 'proctor' => 'proctor', 'pengawas' => 'proctor',
            'admin' => 'administrator', 'administrator' => 'administrator',
        ][$r] ?? null;
    }

    private function genderOf(string $raw): ?string
    {
        $g = $this->norm($raw);
        if ($g === '') return null;
        if (in_array($g, ['l', 'lk', 'laki', 'lakilaki', 'pria', 'male', 'm'], true)) return 'L';
        if (in_array($g, ['p', 'pr', 'perempuan', 'wanita', 'female', 'f'], true)) return 'P';
        return null;
    }

    // ------------------------------------------------------------------
    public function form(): void
    {
        Auth::requireRole('administrator');
        View::render('admin/users_import', [
            'title' => 'Impor Pengguna', 'result' => null,
            'class_count' => (int) Database::one('SELECT COUNT(*) c FROM classes WHERE active = 1')['c'],
            'has_credentials' => !empty($_SESSION['card_batch']['rows']),
        ]);
    }

    public function template(): void
    {
        Auth::requireRole('administrator');
        $format = ($_GET['format'] ?? 'xlsx') === 'csv' ? 'csv' : 'xlsx';
        if ($format === 'csv') {
            while (ob_get_level() > 0) ob_end_clean();
            header('Content-Type: text/csv; charset=utf-8');
            header('Content-Disposition: attachment; filename="template_import_pengguna.csv"');
            echo "\xEF\xBB\xBF" . implode(';', self::HEADERS) . "\r\n";
            exit;
        }

        $x = new XlsxWriter();
        $s = $x->addSheet('Pengguna');
        $x->addRow($s, self::HEADERS, 'header');
        $x->freezeRows($s, 1);
        $x->setWidths($s, [12, 20, 32, 16, 22, 14, 14, 16, 28, 16]);

        $g = $x->addSheet('Petunjuk');
        $x->addRow($g, ['PETUNJUK PENGISIAN TEMPLATE IMPOR PENGGUNA'], 'title');
        foreach ([
            'Isi data pada sheet "Pengguna" mulai baris ke-2. Jangan mengubah/menghapus baris judul (baris 1). Urutan kolom bebas, tetapi nama kolom harus tetap.',
            'peran: siswa (default bila kosong), guru, proktor, atau admin.',
            'username: kosong = memakai NIS (siswa). Wajib untuk guru/proktor/admin. Siswa juga bisa login memakai NIS.',
            'nama_lengkap: wajib. nis: wajib untuk siswa. nip: opsional untuk guru. kelas: wajib untuk siswa (harus sama dengan nama kelas di aplikasi, mis. X TKJ 1).',
            'jenis_kelamin: L atau P. telepon & email: opsional (email tidak boleh kembar).',
            'password: kosong = dibuatkan otomatis (acak 8 karakter atau seragam, sesuai pilihan saat impor). Bila diisi minimal 8 karakter.',
            'Format kolom nis, nip, dan telepon sebaiknya Teks agar angka 0 di depan tidak hilang.',
            'Gunakan opsi "Simulasi" saat mengunggah untuk mengecek isi file tanpa menyimpan data.',
        ] as $line) {
            $x->addRow($g, [$line], 'normal');
        }
        $x->addRow($g, []);
        $x->addRow($g, ['CONTOH BARIS (jangan disalin ke sheet Pengguna bila bukan data asli)'], 'bold');
        $x->addRow($g, self::HEADERS, 'header');
        foreach ([
            ['siswa', '', 'Ahmad Fauzi', '1234567', '', 'X TKJ 1', 'L', '', '', ''],
            ['siswa', '', 'Siti Aisyah', '1234568', '', 'X TKJ 1', 'P', '081234567890', 'siti@contoh.sch.id', 'rahasia123'],
            ['guru', 'budi.s', 'Budi Santoso, S.Pd', '', '198001012005011001', '', 'L', '081234567891', 'budi@contoh.sch.id', ''],
            ['proktor', 'proktor1', 'Rina Pengawas', '', '', '', 'P', '', '', ''],
        ] as $row) {
            $x->addRow($g, $row, 'cell');
        }
        $x->setWidths($g, [12, 20, 32, 16, 22, 14, 14, 16, 28, 16]);

        $k = $x->addSheet('Daftar Kelas');
        $x->addRow($k, ['Nama Kelas (salin persis ke kolom kelas)', 'Jurusan', 'Tingkat', 'Jumlah Siswa'], 'header');
        foreach (Database::all('SELECT c.name, c.major, c.grade_level, (SELECT COUNT(*) FROM students s WHERE s.class_id = c.id) AS n FROM classes c WHERE c.active = 1 ORDER BY c.name') as $c) {
            $x->addRow($k, [(string) $c['name'], (string) $c['major'], (string) $c['grade_level'], ['v' => (int) $c['n'], 's' => 'int']], 'cell');
        }
        $x->setWidths($k, [38, 24, 12, 14]);
        $x->download('template_import_pengguna.xlsx');
    }

    // ------------------------------------------------------------------
    public function submit(): void
    {
        Auth::requireRole('administrator');
        Csrf::verify();
        @set_time_limit(120);

        if (empty($_FILES['file']['name']) || ($_FILES['file']['error'] ?? 1) !== UPLOAD_ERR_OK) {
            flash('danger', 'Pilih file template (.xlsx atau .csv) terlebih dahulu.');
            redirect('/admin/users/import');
        }
        if (($_FILES['file']['size'] ?? 0) > 4 * 1024 * 1024) {
            flash('danger', 'Ukuran file maksimal 4 MB.');
            redirect('/admin/users/import');
        }
        $ext = strtolower(pathinfo((string) $_FILES['file']['name'], PATHINFO_EXTENSION));
        $mode = input('mode') === 'update' ? 'update' : 'skip';
        $autoClass = input('auto_class') === '1';
        $pwBlank = input('pw_blank') === 'shared' ? 'shared' : 'random';
        $shared = (string) input('shared_password');
        $mustChange = input('must_change') === '1';
        $dry = input('dry_run') === '1';
        if ($pwBlank === 'shared' && strlen($shared) < 8) {
            flash('danger', 'Password seragam minimal 8 karakter.');
            redirect('/admin/users/import');
        }

        try {
            $table = TableReader::read($_FILES['file']['tmp_name'], $ext, 'Pengguna');
        } catch (Throwable $e) {
            flash('danger', 'Gagal membaca file: ' . $e->getMessage());
            redirect('/admin/users/import');
        }

        // --- petakan header ---
        $headerIdx = null;
        foreach ($table as $i => $row) {
            if (array_filter($row, fn ($v) => $v !== '')) { $headerIdx = $i; break; }
        }
        if ($headerIdx === null) {
            flash('danger', 'File kosong.');
            redirect('/admin/users/import');
        }
        $map = [];
        foreach ($table[$headerIdx] as $ci => $h) {
            $n = $this->norm((string) $h);
            foreach (self::ALIASES as $key => $names) {
                if (!isset($map[$key]) && in_array($n, $names, true)) { $map[$key] = $ci; break; }
            }
        }
        if (!isset($map['nama_lengkap']) || (!isset($map['nis']) && !isset($map['username']))) {
            flash('danger', 'Baris judul tidak dikenali. Kolom minimal: nama_lengkap dan nis (siswa) atau username. Unduh template terbaru lalu isi ulang.');
            redirect('/admin/users/import');
        }
        $get = function (array $row, string $key) use ($map): string {
            return isset($map[$key]) ? trim((string) ($row[$map[$key]] ?? '')) : '';
        };

        // --- data yang sudah ada ---
        $byUser = [];
        $byNis = [];
        $emails = [];
        $nips = [];
        foreach (Database::all('SELECT u.id, u.username, u.email, r.name AS role, s.nis, t.nip
                                FROM users u JOIN roles r ON r.id = u.role_id
                                LEFT JOIN students s ON s.user_id = u.id LEFT JOIN teachers t ON t.user_id = u.id') as $u) {
            $byUser[mb_strtolower((string) $u['username'])] = ['id' => (int) $u['id'], 'role' => $u['role']];
            if ($u['nis'] !== null && $u['nis'] !== '') $byNis[(string) $u['nis']] = (int) $u['id'];
            if ($u['email'] !== null && $u['email'] !== '') $emails[mb_strtolower((string) $u['email'])] = (int) $u['id'];
            if ($u['nip'] !== null && $u['nip'] !== '') $nips[(string) $u['nip']] = (int) $u['id'];
        }
        $classes = [];
        foreach (Database::all('SELECT id, name FROM classes') as $c) $classes[mb_strtolower(trim((string) $c['name']))] = (int) $c['id'];
        $roleIds = [];
        foreach (Database::all('SELECT id, name FROM roles') as $r) $roleIds[$r['name']] = (int) $r['id'];

        $result = [
            'dry' => $dry, 'mode' => $mode, 'created' => 0, 'updated' => 0, 'skipped' => 0, 'failed' => [], 'skipped_rows' => [],
            'classes_created' => [], 'creds' => [], 'total' => 0, 'stopped_at' => null,
        ];
        $studentsActive = License::activeStudents(); // batas siswa pada lisensi
        $newStudents = 0;
        $seenInFile = []; // username/NIS yang sudah dibuat/diproses pada berkas ini => nomor baris
        $budget = max(5, (int) config_val('import_time_budget', 20));
        $t0 = microtime(true);
        $pdo = Database::pdo();
        if (!$dry) Database::beginTransaction();

        try {
            $data = array_slice($table, $headerIdx + 1, null, true);
            if (count($data) > 3000) {
                throw new InvalidArgumentException('Maksimal 3000 baris per impor. Bagi file menjadi beberapa bagian.');
            }
            foreach ($data as $ri => $row) {
                $line = $ri + 1;
                if (!array_filter($row, fn ($v) => trim((string) $v) !== '')) continue;
                if ((microtime(true) - $t0) > $budget) { $result['stopped_at'] = $line; break; }
                $result['total']++;

                $name = $get($row, 'nama_lengkap');
                $role = $this->roleOf($get($row, 'peran'));
                $nis = $get($row, 'nis');
                $nip = $get($row, 'nip');
                $username = $get($row, 'username');
                $className = $get($row, 'kelas');
                $gender = $this->genderOf($get($row, 'jenis_kelamin'));
                $phone = $get($row, 'telepon');
                $email = $get($row, 'email');
                $password = $get($row, 'password');
                $label = ['line' => $line, 'name' => $name !== '' ? $name : ($username !== '' ? $username : $nis)];

                $fail = function (string $why) use (&$result, $label): void { $result['failed'][] = $label + ['why' => $why]; };

                if ($role === null) { $fail('Peran tidak dikenali (gunakan siswa, guru, proktor, atau admin).'); continue; }
                if ($name === '') { $fail('nama_lengkap kosong.'); continue; }
                if (mb_strlen($name) > 150) { $fail('nama_lengkap terlalu panjang (maks. 150 karakter).'); continue; }
                if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) { $fail('Format email tidak valid.'); continue; }
                if ($password !== '' && strlen($password) < 8) { $fail('Password minimal 8 karakter (atau kosongkan agar dibuat otomatis).'); continue; }
                if ($get($row, 'jenis_kelamin') !== '' && $gender === null) { $fail('jenis_kelamin harus L atau P.'); continue; }

                $classId = null;
                if ($role === 'student') {
                    if ($nis === '') { $fail('nis kosong (wajib untuk siswa).'); continue; }
                    if ($className === '') { $fail('kelas kosong (wajib untuk siswa).'); continue; }
                    if ($username === '') $username = $nis;
                    $key = mb_strtolower($className);
                    if (isset($classes[$key])) {
                        $classId = $classes[$key];
                    } elseif ($autoClass) {
                        if (!$dry) {
                            Database::run('INSERT INTO classes (name, major, grade_level, active) VALUES (:n, NULL, NULL, 1)', ['n' => $className]);
                            $classId = Database::lastInsertId();
                        } else {
                            $classId = -1;
                        }
                        $classes[$key] = $classId;
                        $result['classes_created'][] = $className;
                    } else {
                        $fail('Kelas "' . $className . '" belum ada di aplikasi (centang "Buat kelas otomatis" atau tambahkan kelasnya dulu).');
                        continue;
                    }
                } elseif ($username === '') {
                    $fail('username kosong (wajib untuk guru/proktor/admin).'); continue;
                }
                if (mb_strlen($username) > 80) { $fail('username terlalu panjang (maks. 80 karakter).'); continue; }
                if (preg_match('/\s/', $username)) { $fail('username tidak boleh mengandung spasi.'); continue; }

                // --- duplikat di dalam berkas yang sama = kesalahan data, bukan "sudah terdaftar" ---
                $dupKey = mb_strtolower($username);
                $dupNisKey = $role === 'student' ? 'nis:' . $nis : null;
                if (isset($seenInFile[$dupKey]) || ($dupNisKey !== null && isset($seenInFile[$dupNisKey]))) {
                    $fail('Duplikat di dalam berkas (username/NIS sama dengan baris ' . ($seenInFile[$dupKey] ?? $seenInFile[$dupNisKey]) . ').');
                    continue;
                }

                // --- cari pengguna yang sudah ada ---
                $existing = $byUser[mb_strtolower($username)] ?? null;
                if ($role === 'student' && isset($byNis[$nis])) {
                    $nisOwner = $byNis[$nis];
                    if ($existing !== null && $existing['id'] !== $nisOwner) { $fail('username dan NIS milik dua pengguna berbeda.'); continue; }
                    if ($existing === null) $existing = ['id' => $nisOwner, 'role' => 'student'];
                }
                if ($existing !== null && $existing['role'] !== $role) {
                    $fail('username/NIS sudah dipakai pengguna dengan peran lain (' . $existing['role'] . ').'); continue;
                }
                if ($email !== '' && isset($emails[mb_strtolower($email)]) && ($existing === null || $emails[mb_strtolower($email)] !== $existing['id'])) {
                    $fail('Email sudah dipakai pengguna lain.'); continue;
                }
                if ($role === 'teacher' && $nip !== '' && isset($nips[$nip]) && ($existing === null || $nips[$nip] !== $existing['id'])) {
                    $fail('NIP sudah dipakai guru lain.'); continue;
                }

                $seenInFile[$dupKey] = $line;
                if ($dupNisKey !== null) $seenInFile[$dupNisKey] = $line;

                if ($existing !== null && $mode === 'skip') {
                    $result['skipped']++;
                    if (count($result['skipped_rows']) < 50) $result['skipped_rows'][] = $label + ['why' => 'Sudah terdaftar (' . $username . ')'];
                    continue;
                }

                if ($existing === null && $role === 'student' && !License::canAddStudents(1, $studentsActive + $newStudents)) {
                    $fail(License::limitMessage()); continue;
                }

                if (!$dry) $pdo->exec('SAVEPOINT imp_row');
                try {
                    if ($existing === null) {
                        $plain = $password !== '' ? $password : ($pwBlank === 'shared' ? $shared : random_password(8));
                        $uid = 0;
                        if (!$dry) {
                            Database::run(
                                'INSERT INTO users (username, full_name, email, password_hash, role_id, active, must_change_password, created_at)
                                 VALUES (:u, :fn, :em, :ph, :rid, 1, :mc, :now)',
                                ['u' => $username, 'fn' => $name, 'em' => $email !== '' ? $email : null, 'ph' => hash_password_bulk($plain),
                                 'rid' => $roleIds[$role], 'mc' => $mustChange ? 1 : 0, 'now' => utcnow()]
                            );
                            $uid = Database::lastInsertId();
                            store_card_password((int) $uid, $plain);
                            if ($role === 'student') {
                                Database::run('INSERT INTO students (user_id, nis, class_id, gender) VALUES (:uid, :n, :cid, :g)', ['uid' => $uid, 'n' => $nis, 'cid' => $classId, 'g' => $gender]);
                            } elseif ($role === 'teacher') {
                                Database::run('INSERT INTO teachers (user_id, nip, phone) VALUES (:uid, :nip, :ph)', ['uid' => $uid, 'nip' => $nip !== '' ? $nip : null, 'ph' => $phone !== '' ? $phone : null]);
                            }
                        } else {
                            $uid = -($result['created'] + 1);
                        }
                        $byUser[mb_strtolower($username)] = ['id' => $uid, 'role' => $role];
                        if ($role === 'student') $byNis[$nis] = $uid;
                        if ($email !== '') $emails[mb_strtolower($email)] = $uid;
                        if ($role === 'teacher' && $nip !== '') $nips[$nip] = $uid;
                        $result['created']++;
                        if ($role === 'student') $newStudents++;
                        $result['creds'][] = [
                            'user_id' => $uid, 'name' => $name, 'username' => $username, 'password' => $plain, 'role' => $role,
                            'nis' => $nis, 'class' => $className,
                        ];
                    } else {
                        $uid = $existing['id'];
                        if (!$dry) {
                            $sets = 'full_name=:fn';
                            $params = ['fn' => $name, 'id' => $uid];
                            if ($email !== '') { $sets .= ', email=:em'; $params['em'] = $email; }
                            if ($password !== '') {
                                $sets .= ', password_hash=:ph, must_change_password=:mc';
                                $params['ph'] = hash_password_bulk($password);
                                $params['mc'] = $mustChange ? 1 : 0;
                            }
                            Database::run("UPDATE users SET {$sets} WHERE id=:id", $params);
                            if ($password !== '') store_card_password((int) $uid, $password);
                            if ($role === 'student') {
                                Database::run('UPDATE students SET nis=:n, class_id=:cid, gender=COALESCE(:g, gender) WHERE user_id=:uid', ['n' => $nis, 'cid' => $classId, 'g' => $gender, 'uid' => $uid]);
                            } elseif ($role === 'teacher') {
                                $t = Database::one('SELECT id FROM teachers WHERE user_id = :u', ['u' => $uid]);
                                if ($t) {
                                    Database::run('UPDATE teachers SET nip=COALESCE(:nip, nip), phone=COALESCE(:ph, phone) WHERE user_id=:uid', ['nip' => $nip !== '' ? $nip : null, 'ph' => $phone !== '' ? $phone : null, 'uid' => $uid]);
                                } else {
                                    Database::run('INSERT INTO teachers (user_id, nip, phone) VALUES (:uid, :nip, :ph)', ['uid' => $uid, 'nip' => $nip !== '' ? $nip : null, 'ph' => $phone !== '' ? $phone : null]);
                                }
                            }
                        }
                        if ($role === 'student') $byNis[$nis] = $uid;
                        if ($email !== '') $emails[mb_strtolower($email)] = $uid;
                        if ($role === 'teacher' && $nip !== '') $nips[$nip] = $uid;
                        $result['updated']++;
                        if ($password !== '') {
                            $result['creds'][] = ['user_id' => $uid, 'name' => $name, 'username' => $username, 'password' => $password, 'role' => $role, 'nis' => $nis, 'class' => $className];
                        }
                    }
                    if (!$dry) $pdo->exec('RELEASE SAVEPOINT imp_row');
                } catch (Throwable $e) {
                    if (!$dry) $pdo->exec('ROLLBACK TO SAVEPOINT imp_row');
                    $fail('Gagal menyimpan: ' . ($e instanceof PDOException ? 'data bentrok dengan data yang sudah ada.' : $e->getMessage()));
                }
            }
            if (!$dry) Database::commit();
        } catch (Throwable $e) {
            if (!$dry) Database::rollBack();
            flash('danger', 'Impor dibatalkan: ' . $e->getMessage());
            redirect('/admin/users/import');
        }

        $result['classes_created'] = array_values(array_unique($result['classes_created']));
        if (!$dry && $result['creds']) {
            $_SESSION['card_batch'] = [
                'created' => time(), 'source' => 'import',
                'rows' => array_map(fn ($c) => $c + ['status' => 'baru/diperbarui'], $result['creds']),
                'meta' => [],
            ];
        }
        View::render('admin/users_import', [
            'title' => $dry ? 'Hasil Simulasi Impor' : 'Hasil Impor Pengguna', 'result' => $result,
            'class_count' => count($classes), 'has_credentials' => !empty($_SESSION['card_batch']['rows']),
        ]);
    }

    /** Unduh daftar akun (username + password) dari impor/reset terakhir yang masih tersimpan di sesi. */
    public function credentials(): void
    {
        Auth::requireRole('administrator', 'proctor');
        $batch = $_SESSION['card_batch'] ?? null;
        if (!$batch || empty($batch['rows'])) {
            flash('warning', 'Tidak ada daftar akun di sesi ini. Lakukan impor atau reset password terlebih dulu.');
            redirect('/admin/users/import');
        }
        $x = new XlsxWriter();
        $s = $x->addSheet('Akun');
        $x->addRow($s, ['DAFTAR AKUN PENGGUNA - RAHASIA'], 'title');
        $x->addRow($s, ['Simpan aman dan hapus setelah dibagikan. Password tidak dapat dilihat lagi di aplikasi.'], 'note');
        $x->addRow($s, []);
        $x->addRow($s, ['No', 'Nama', 'NIS', 'Kelas', 'Peran', 'Username', 'Password'], 'header');
        foreach ($batch['rows'] as $i => $r) {
            $x->addRow($s, [['v' => $i + 1, 's' => 'int'], (string) $r['name'], (string) ($r['nis'] ?? ''), (string) ($r['class'] ?? ''), (string) ($r['role'] ?? ''), (string) $r['username'], (string) $r['password']], 'cell');
        }
        $x->setWidths($s, [6, 32, 16, 14, 12, 20, 16]);
        $x->download('daftar-akun-' . date('Ymd-His') . '.xlsx');
    }
}
