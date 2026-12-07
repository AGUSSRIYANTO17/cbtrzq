<?php
declare(strict_types=1);

class AdminController
{
    public function dashboard(): void
    {
        Auth::requireRole('administrator');
        $stats = [
            'users' => (int) Database::one('SELECT COUNT(*) c FROM users')['c'],
            'students' => (int) Database::one('SELECT COUNT(*) c FROM students')['c'],
            'teachers' => (int) Database::one('SELECT COUNT(*) c FROM teachers')['c'],
            'classes' => (int) Database::one('SELECT COUNT(*) c FROM classes')['c'],
            'exams' => (int) Database::one('SELECT COUNT(*) c FROM exams')['c'],
            'questions' => (int) Database::one('SELECT COUNT(*) c FROM questions')['c'],
        ];
        $running = (int) Database::one("SELECT COUNT(*) c FROM student_exam_sessions WHERE status = 'in_progress'")['c'];
        View::render('admin/dashboard', ['title' => 'Dashboard Admin', 'stats' => $stats, 'running' => $running, 'server' => $this->safeServerInfo(), 'metrics' => ServerMetrics::snapshot(), 'cache' => Cache::status(), 'cluster' => $this->safeCluster()]);
    }

    /** Status cluster; galat apa pun tidak boleh membuat Dashboard error 500. */
    private function safeCluster(): array
    {
        try {
            return Cluster::status();
        } catch (Throwable $e) {
            error_log('[RZQ EXAM] Cluster::status gagal: ' . $e->getMessage());
            return ['node' => '-', 'redis' => false, 'nodes' => [], 'online' => 0, 'total_rpm' => 0, 'warnings' => ['Status cluster gagal dibaca: ' . $e->getMessage()], 'draining' => false];
        }
    }

    private function safeServerInfo(): array
    {
        try { return server_info(); } catch (Throwable $e) { return []; }
    }

    /** Metrik server (JSON) untuk grafik dashboard yang diperbarui otomatis. */
    public function serverMetrics(): void
    {
        Auth::requireRole('administrator');
        header('Content-Type: application/json; charset=utf-8');
        header('Cache-Control: no-store');
        echo json_encode(ServerMetrics::snapshot(), JSON_UNESCAPED_UNICODE | JSON_PARTIAL_OUTPUT_ON_ERROR);
        exit;
    }

    /** Status server-server aplikasi (banyak server di belakang load balancer), JSON untuk kartu Cluster. */
    public function clusterStatus(): void
    {
        Auth::requireRole('administrator');
        header('Content-Type: application/json; charset=utf-8');
        header('Cache-Control: no-store');
        echo json_encode($this->safeCluster(), JSON_UNESCAPED_UNICODE | JSON_PARTIAL_OUTPUT_ON_ERROR);
        exit;
    }

    // ---------- Pengguna ----------
    public function users(): void
    {
        Auth::requireRole('administrator');
        $role = trim((string) ($_GET['role'] ?? ''));
        $sql = 'SELECT u.*, r.name AS role_name, s.nis, s.class_id, c.name AS class_name
                FROM users u JOIN roles r ON r.id = u.role_id
                LEFT JOIN students s ON s.user_id = u.id LEFT JOIN classes c ON c.id = s.class_id';
        $params = [];
        if ($role) { $sql .= ' WHERE r.name = :role'; $params['role'] = $role; }
        $classId = (int) ($_GET['class_id'] ?? 0);
        if ($classId > 0) { $sql .= ($role ? ' AND' : ' WHERE') . ' s.class_id = :cid'; $params['cid'] = $classId; }
        $sql .= ' ORDER BY FIELD(r.name, \'administrator\', \'teacher\', \'proctor\', \'student\'), c.name, u.full_name';
        $rows = Database::all($sql, $params);
        $classes = Database::all('SELECT id, name FROM classes ORDER BY name');
        View::render('admin/users', ['title' => 'Pengguna', 'users' => $rows, 'active_role' => $role, 'classes' => $classes, 'class_id' => $classId]);
    }

    public function userForm(): void
    {
        Auth::requireRole('administrator');
        $classes = Database::all('SELECT * FROM classes WHERE active = 1 ORDER BY name');
        View::render('admin/user_form', ['title' => 'Pengguna Baru', 'edit_user' => null, 'classes' => $classes]);
    }

    private function validateAndSaveUser(?int $userId): void
    {
        $username = trim((string) input('username'));
        $fullName = trim((string) input('full_name'));
        $email = trim((string) input('email')) ?: null;
        $role = input('role_name', 'student');
        $password = (string) input('password');
        if (!$username || !$fullName) throw new InvalidArgumentException('Username dan nama lengkap wajib diisi.');
        if (!in_array($role, ['administrator', 'teacher', 'proctor', 'student'], true)) throw new InvalidArgumentException('Peran tidak valid.');
        $dupSql = 'SELECT id FROM users WHERE username = :u' . ($userId ? ' AND id != :id' : '');
        $dupParams = ['u' => $username]; if ($userId) $dupParams['id'] = $userId;
        if (Database::one($dupSql, $dupParams)) throw new InvalidArgumentException('Username sudah digunakan.');
        if (!$userId && strlen($password) < 8) throw new InvalidArgumentException('Password awal minimal 8 karakter.');

        $roleId = Database::one('SELECT id FROM roles WHERE name = :n', ['n' => $role])['id'];
        if ($role === 'student') {
            $wasActiveStudent = $userId ? Database::one(
                "SELECT u.id FROM users u JOIN roles r ON r.id = u.role_id WHERE u.id = :id AND r.name = 'student' AND u.active = 1",
                ['id' => $userId]
            ) : null;
            if (!$wasActiveStudent) License::assertCanAddStudents(1);
        }
        Database::beginTransaction();
        try {
            if ($userId) {
                $sets = 'username=:u, full_name=:fn, email=:em, role_id=:rid, active=:act';
                $params = ['u' => $username, 'fn' => $fullName, 'em' => $email, 'rid' => $roleId, 'act' => input('active') === '1' ? 1 : 1, 'id' => $userId];
                if ($password !== '') {
                    if (strlen($password) < 8) throw new InvalidArgumentException('Password baru minimal 8 karakter.');
                    $sets .= ', password_hash=:ph, must_change_password=1';
                    $params['ph'] = password_hash($password, PASSWORD_DEFAULT);
                }
                Database::run("UPDATE users SET {$sets} WHERE id=:id", $params);
                if ($password !== '') store_card_password((int) $userId, $password);
            } else {
                Database::run(
                    'INSERT INTO users (username, full_name, email, password_hash, role_id, active, must_change_password, created_at)
                     VALUES (:u, :fn, :em, :ph, :rid, 1, 1, :now)',
                    ['u' => $username, 'fn' => $fullName, 'em' => $email, 'ph' => password_hash($password, PASSWORD_DEFAULT), 'rid' => $roleId, 'now' => utcnow()]
                );
                $userId = Database::lastInsertId();
                store_card_password((int) $userId, $password);
            }

            if ($role === 'student') {
                $nis = trim((string) input('nis'));
                $classId = input_int('class_id');
                if (!$nis || !$classId) throw new InvalidArgumentException('NIS dan kelas wajib diisi untuk siswa.');
                $existing = Database::one('SELECT id FROM students WHERE user_id = :uid', ['uid' => $userId]);
                $dupNis = Database::one('SELECT id FROM students WHERE nis = :n AND user_id != :uid', ['n' => $nis, 'uid' => $userId]);
                if ($dupNis) throw new InvalidArgumentException('NIS sudah digunakan siswa lain.');
                if ($existing) {
                    Database::run('UPDATE students SET nis=:n, class_id=:cid, gender=:g WHERE user_id=:uid', ['n' => $nis, 'cid' => $classId, 'g' => input('gender'), 'uid' => $userId]);
                } else {
                    Database::run('INSERT INTO students (user_id, nis, class_id, gender) VALUES (:uid, :n, :cid, :g)', ['uid' => $userId, 'n' => $nis, 'cid' => $classId, 'g' => input('gender')]);
                }
            } elseif ($role === 'teacher') {
                $existing = Database::one('SELECT id FROM teachers WHERE user_id = :uid', ['uid' => $userId]);
                if ($existing) {
                    Database::run('UPDATE teachers SET nip=:nip, phone=:ph WHERE user_id=:uid', ['nip' => input('nip'), 'ph' => input('phone'), 'uid' => $userId]);
                } else {
                    Database::run('INSERT INTO teachers (user_id, nip, phone) VALUES (:uid, :nip, :ph)', ['uid' => $userId, 'nip' => input('nip'), 'ph' => input('phone')]);
                }
            }
            Database::commit();
        } catch (Throwable $e) {
            Database::rollBack();
            throw $e;
        }
    }

    public function userCreate(): void
    {
        Auth::requireRole('administrator');
        Csrf::verify();
        try {
            $this->validateAndSaveUser(null);
            flash('success', 'Pengguna berhasil ditambahkan.');
            redirect('/admin/users');
        } catch (Throwable $e) {
            flash('danger', $e->getMessage());
            redirect('/admin/users/new');
        }
    }

    public function userEditForm(string $id): void
    {
        Auth::requireRole('administrator');
        $user = Database::one(
            'SELECT u.*, r.name AS role_name, s.nis, s.class_id, s.gender, t.nip, t.phone FROM users u JOIN roles r ON r.id = u.role_id
             LEFT JOIN students s ON s.user_id = u.id LEFT JOIN teachers t ON t.user_id = u.id WHERE u.id = :id',
            ['id' => $id]
        );
        if (!$user) { http_response_code(404); exit('Pengguna tidak ditemukan.'); }
        $classes = Database::all('SELECT * FROM classes WHERE active = 1 ORDER BY name');
        View::render('admin/user_form', ['title' => 'Ubah Pengguna', 'edit_user' => $user, 'classes' => $classes]);
    }

    public function userEditSubmit(string $id): void
    {
        Auth::requireRole('administrator');
        Csrf::verify();
        try {
            $this->validateAndSaveUser((int) $id);
            flash('success', 'Pengguna berhasil diperbarui.');
            redirect('/admin/users');
        } catch (Throwable $e) {
            flash('danger', $e->getMessage());
            redirect('/admin/users/' . $id . '/edit');
        }
    }

    public function userToggle(string $id): void
    {
        $me = Auth::requireRole('administrator');
        Csrf::verify();
        if ((int) $id === (int) $me['id']) { flash('danger', 'Tidak dapat menonaktifkan akun sendiri.'); redirect('/admin/users'); }
        $u = Database::one('SELECT * FROM users WHERE id = :id', ['id' => $id]);
        if ($u && !$u['active']) {
            $isStudent = Database::one("SELECT 1 AS x FROM users u JOIN roles r ON r.id = u.role_id WHERE u.id = :id AND r.name = 'student'", ['id' => $id]);
            if ($isStudent && !License::canAddStudents(1)) {
                flash('danger', License::limitMessage());
                redirect('/admin/users');
            }
        }
        if ($u) Database::run('UPDATE users SET active = :a WHERE id = :id', ['a' => $u['active'] ? 0 : 1, 'id' => $id]);
        redirect('/admin/users');
    }

    /**
     * Hapus siswa beserta seluruh data terkait (sesi ujian, jawaban, foto & rekaman kamera, log login) tanpa melanggar FK.
     * @param int[] $userIds id pengguna berperan siswa
     * @return int jumlah siswa terhapus
     */
    private function purgeStudents(array $userIds): int
    {
        $userIds = array_values(array_unique(array_filter(array_map('intval', $userIds))));
        $deleted = 0;
        foreach (array_chunk($userIds, 300) as $chunk) {
            $in = implode(',', $chunk);
            $photos = Database::all("SELECT p.filename FROM student_photos p JOIN student_exam_sessions s ON s.id = p.session_id WHERE s.student_id IN ({$in})");
            $recs = Database::all("SELECT r.filename FROM camera_recordings r JOIN student_exam_sessions s ON s.id = r.session_id WHERE s.student_id IN ({$in})");
            Database::beginTransaction();
            try {
                $pdo = Database::pdo();
                $pdo->exec("DELETE FROM student_exam_sessions WHERE student_id IN ({$in})");
                $pdo->exec("DELETE FROM login_logs WHERE user_id IN ({$in})");
                $pdo->exec("DELETE u FROM users u JOIN roles r ON r.id = u.role_id WHERE u.id IN ({$in}) AND r.name = 'student'");
                Database::commit();
            } catch (Throwable $e) {
                Database::rollBack();
                throw $e;
            }
            foreach ($photos as $x) { @unlink(storage_path('uploads/exam_photos') . '/' . basename((string) $x['filename'])); }
            foreach ($recs as $x) { @unlink(storage_path('recordings') . '/' . basename((string) $x['filename'])); }
            $deleted += count($chunk);
        }
        return $deleted;
    }

    public function userDelete(string $id): void
    {
        $me = Auth::requireRole('administrator');
        Csrf::verify();
        $id = (int) $id;
        if ($id === (int) $me['id']) { flash('danger', 'Tidak dapat menghapus akun sendiri.'); redirect('/admin/users'); }
        $u = Database::one('SELECT u.id, u.full_name, r.name AS role_name FROM users u JOIN roles r ON r.id = u.role_id WHERE u.id = :id', ['id' => $id]);
        if (!$u) { flash('warning', 'Pengguna tidak ditemukan.'); redirect('/admin/users'); }
        try {
            if ($u['role_name'] === 'student') {
                $this->purgeStudents([$id]);
                flash('success', "Siswa {$u['full_name']} beserta data ujiannya berhasil dihapus.");
                redirect('/admin/users');
            }
            // guru / proktor / admin: pertahankan bila memiliki data (soal, ujian, mapel, kelas e-learning, wacana)
            $owned = false;
            foreach (['exams', 'subjects', 'questions', 'question_passages', 'elearning_courses'] as $t) {
                try { if (Database::one("SELECT 1 AS x FROM {$t} WHERE teacher_id = :id LIMIT 1", ['id' => $id])) { $owned = true; break; } } catch (Throwable $e) { /* tabel opsional */ }
            }
            if ($owned) {
                Database::run('UPDATE users SET active = 0 WHERE id = :id', ['id' => $id]);
                flash('warning', 'Akun memiliki data terkait (soal/ujian/mapel) dan dinonaktifkan agar riwayat tetap aman.');
            } else {
                Database::run('DELETE FROM login_logs WHERE user_id = :id', ['id' => $id]);
                Database::run('DELETE FROM users WHERE id = :id', ['id' => $id]);
                flash('success', 'Pengguna berhasil dihapus.');
            }
        } catch (Throwable $e) {
            if ($e instanceof RuntimeException && str_contains($e->getMessage(), 'redirect')) throw $e;
            try { Database::run('UPDATE users SET active = 0 WHERE id = :id', ['id' => $id]); } catch (Throwable $e2) {}
            flash('warning', 'Akun tidak bisa dihapus karena masih terhubung data lain; akun dinonaktifkan. (' . $e->getMessage() . ')');
        }
        redirect('/admin/users');
    }

    /** Hapus massal siswa: semua kelas (class_id=0) atau satu kelas. Wajib mengetik HAPUS. */
    public function studentsBulkDelete(): void
    {
        Auth::requireRole('administrator');
        Csrf::verify();
        if (strtoupper(trim((string) ($_POST['confirm'] ?? ''))) !== 'HAPUS') {
            flash('danger', 'Penghapusan dibatalkan: ketik HAPUS pada kolom konfirmasi.');
            redirect('/admin/users?role=student');
        }
        $classId = (int) ($_POST['class_id'] ?? 0);
        $sql = "SELECT u.id FROM users u JOIN roles r ON r.id = u.role_id LEFT JOIN students s ON s.user_id = u.id WHERE r.name = 'student'";
        $params = [];
        if ($classId > 0) { $sql .= ' AND s.class_id = :cid'; $params['cid'] = $classId; }
        $ids = array_map(fn ($r) => (int) $r['id'], Database::all($sql, $params));
        if (!$ids) { flash('info', 'Tidak ada siswa yang cocok untuk dihapus.'); redirect('/admin/users?role=student'); }
        $busy = Database::one("SELECT COUNT(*) AS c FROM student_exam_sessions WHERE status = 'in_progress' AND student_id IN (" . implode(',', $ids) . ')');
        if ((int) ($busy['c'] ?? 0) > 0 && ($_POST['force'] ?? '') !== '1') {
            flash('danger', 'Ada ' . (int) $busy['c'] . ' siswa yang sedang mengerjakan ujian. Tunggu ujian selesai, atau centang "tetap hapus" bila yakin.');
            redirect('/admin/users?role=student');
        }
        try {
            $n = $this->purgeStudents($ids);
            $label = $classId > 0 ? 'kelas ' . (Database::one('SELECT name FROM classes WHERE id = :id', ['id' => $classId])['name'] ?? '') : 'semua kelas';
            flash('success', "{$n} siswa ({$label}) beserta data ujian, rekaman, dan log loginnya berhasil dihapus.");
        } catch (Throwable $e) {
            flash('danger', 'Penghapusan gagal dan dibatalkan: ' . $e->getMessage());
        }
        redirect('/admin/users?role=student');
    }

    // ---------- Kelas ----------
    public function classes(): void
    {
        Auth::requireRole('administrator');
        if ($_SERVER['REQUEST_METHOD'] === 'POST') { $this->classesCreate(); return; }
        $rows = Database::all('SELECT c.*, (SELECT COUNT(*) FROM students s WHERE s.class_id = c.id) AS student_count FROM classes c ORDER BY name');
        View::render('admin/classes', ['title' => 'Kelas', 'classes' => $rows]);
    }

    public function classesCreate(): void
    {
        Auth::requireRole('administrator');
        Csrf::verify();
        $name = trim((string) input('name'));
        if (!$name) { flash('danger', 'Nama kelas wajib diisi.'); redirect('/admin/classes'); }
        if (Database::one('SELECT id FROM classes WHERE name = :n', ['n' => $name])) { flash('danger', 'Nama kelas sudah ada.'); redirect('/admin/classes'); }
        Database::run('INSERT INTO classes (name, major, grade_level, active) VALUES (:n, :m, :g, 1)', ['n' => $name, 'm' => input('major'), 'g' => input('grade_level')]);
        flash('success', 'Kelas berhasil ditambahkan.');
        redirect('/admin/classes');
    }

    public function classToggle(string $id): void
    {
        Auth::requireRole('administrator');
        Csrf::verify();
        $c = Database::one('SELECT * FROM classes WHERE id = :id', ['id' => $id]);
        if ($c) Database::run('UPDATE classes SET active = :a WHERE id = :id', ['a' => $c['active'] ? 0 : 1, 'id' => $id]);
        redirect('/admin/classes');
    }

    public function classEditForm(string $id): void
    {
        Auth::requireRole('administrator');
        $c = Database::one('SELECT * FROM classes WHERE id = :id', ['id' => $id]);
        if (!$c) { http_response_code(404); exit('Kelas tidak ditemukan.'); }
        View::render('admin/class_form', ['title' => 'Ubah Kelas', 'class' => $c]);
    }

    public function classEditSubmit(string $id): void
    {
        Auth::requireRole('administrator');
        Csrf::verify();
        $name = trim((string) input('name'));
        if (!$name) { flash('danger', 'Nama kelas wajib diisi.'); redirect('/admin/classes/' . $id . '/edit'); }
        Database::run('UPDATE classes SET name=:n, major=:m, grade_level=:g WHERE id=:id', ['n' => $name, 'm' => input('major'), 'g' => input('grade_level'), 'id' => $id]);
        flash('success', 'Kelas berhasil diperbarui.');
        redirect('/admin/classes');
    }

    public function classDelete(string $id): void
    {
        Auth::requireRole('administrator');
        Csrf::verify();
        $used = Database::one('SELECT id FROM students WHERE class_id = :id LIMIT 1', ['id' => $id]);
        if ($used) {
            Database::run('UPDATE classes SET active = 0 WHERE id = :id', ['id' => $id]);
            flash('warning', 'Kelas masih memiliki siswa dan dinonaktifkan.');
        } else {
            Database::run('DELETE FROM classes WHERE id = :id', ['id' => $id]);
            flash('success', 'Kelas berhasil dihapus.');
        }
        redirect('/admin/classes');
    }

    // ---------- Tahun Pelajaran ----------
    public function academicYears(): void
    {
        Auth::requireRole('administrator');
        $rows = Database::all('SELECT * FROM academic_years ORDER BY id DESC');
        View::render('admin/academic_years', ['title' => 'Tahun Pelajaran', 'years' => $rows]);
    }

    public function academicYearsCreate(): void
    {
        Auth::requireRole('administrator');
        Csrf::verify();
        $name = trim((string) input('name'));
        if (!$name) { flash('danger', 'Nama tahun pelajaran wajib diisi.'); redirect('/admin/academic-years'); }
        Database::run('INSERT INTO academic_years (name, semester, active, created_at) VALUES (:n, :s, 0, :now)', ['n' => $name, 's' => input('semester', 'Ganjil'), 'now' => utcnow()]);
        flash('success', 'Tahun pelajaran berhasil ditambahkan.');
        redirect('/admin/academic-years');
    }

    public function academicYearActivate(string $id): void
    {
        Auth::requireRole('administrator');
        Csrf::verify();
        Database::run('UPDATE academic_years SET active = 0');
        Database::run('UPDATE academic_years SET active = 1 WHERE id = :id', ['id' => $id]);
        flash('success', 'Tahun pelajaran aktif berhasil diperbarui.');
        redirect('/admin/academic-years');
    }

    // ---------- Lisensi ----------
    public function licenseForm(): void
    {
        Auth::requireRole('administrator');
        View::render('admin/license', [
            'title' => 'Lisensi',
            'st' => License::status(),
            'students' => License::activeStudents(),
        ]);
    }

    public function licenseActivate(): void
    {
        Auth::requireRole('administrator');
        Csrf::verify();
        $res = License::activate((string) input('license_key'));
        flash($res['ok'] ? 'success' : 'danger', $res['message']);
        redirect('/admin/license');
    }

    public function licenseRemove(): void
    {
        Auth::requireRole('administrator');
        Csrf::verify();
        License::remove();
        flash('warning', 'Kunci lisensi dihapus dari instalasi ini.');
        redirect('/admin/license');
    }

    // ---------- Pengaturan Sekolah ----------
    public function settingsForm(): void
    {
        Auth::requireRole('administrator');
        $settings = Database::one('SELECT * FROM school_settings WHERE id = 1') ?? ['id' => 1];
        View::render('admin/settings', ['title' => 'Pengaturan Sekolah', 'settings' => $settings]);
    }

    public function settingsSubmit(): void
    {
        Auth::requireRole('administrator');
        Csrf::verify();
        Database::run("INSERT IGNORE INTO school_settings (id, school_name) VALUES (1, 'Nama Sekolah')");

        $sets = 'school_name=:sn, school_address=:sa, school_city=:sc, npsn=:np, school_phone=:sp, school_email=:se,
                  school_website=:sw, principal_name=:pn, principal_nip=:pnip, committee_chair_name=:cn, committee_chair_nip=:cnip,
                  active_semester=:asem, kop_line1=:k1, kop_line2=:k2, kop_line3=:k3, kop_address_override=:kao,
                  kop_show_logo=:ksl, gps_mode=:gm, updated_at=:now';
        $params = [
            'sn' => trim((string) input('school_name', 'Nama Sekolah')) ?: 'Nama Sekolah', 'sa' => input('school_address'), 'sc' => input('school_city'),
            'np' => input('npsn'), 'sp' => input('school_phone'), 'se' => input('school_email'), 'sw' => input('school_website'),
            'pn' => input('principal_name'), 'pnip' => input('principal_nip'), 'cn' => input('committee_chair_name'), 'cnip' => input('committee_chair_nip'),
            'asem' => input('active_semester', 'Ganjil'),
            'k1' => mb_substr(trim((string) input('kop_line1')), 0, 200), 'k2' => mb_substr(trim((string) input('kop_line2')), 0, 200),
            'k3' => mb_substr(trim((string) input('kop_line3')), 0, 200), 'kao' => mb_substr(trim((string) input('kop_address_override')), 0, 1000),
            'ksl' => input('kop_show_logo') === '1' ? 1 : 0, 'now' => utcnow(),
            'gm' => in_array(input('gps_mode'), ['off', 'optional', 'required'], true) ? input('gps_mode') : 'off',
        ];
        $current = Database::one('SELECT logo_filename, kop_logo_right_filename FROM school_settings WHERE id = 1') ?? [];

        // Logo kiri
        if (!empty($_FILES['logo']['name'])) {
            $sets .= ', logo_filename=:lg';
            $params['lg'] = save_uploaded_image($_FILES['logo'], 'uploads/questions');
        } elseif (input('remove_logo') === '1') {
            $sets .= ', logo_filename=NULL';
        }
        // Logo kanan (mis. logo dinas/yayasan)
        if (!empty($_FILES['logo_right']['name'])) {
            $sets .= ', kop_logo_right_filename=:lgr';
            $params['lgr'] = save_uploaded_image($_FILES['logo_right'], 'uploads/questions');
        } elseif (input('remove_logo_right') === '1') {
            $sets .= ', kop_logo_right_filename=NULL';
        }
        // Logo aplikasi RZQ EXAM (sidebar, header seluler, halaman login)
        if (!empty($_FILES['app_logo']['name'])) {
            if (($_FILES['app_logo']['size'] ?? 0) > 2 * 1024 * 1024) { flash('danger', 'Logo aplikasi maksimal 2 MB.'); redirect('/admin/settings'); }
            $sets .= ', app_logo_filename=:alg';
            $params['alg'] = save_uploaded_image($_FILES['app_logo'], 'uploads/branding');
        } elseif (input('reset_app_logo') === '1') {
            $sets .= ', app_logo_filename=NULL';
        }
        Database::run("UPDATE school_settings SET {$sets} WHERE id = 1", $params);
        flash('success', 'Pengaturan sekolah dan kop berhasil disimpan.');
        redirect('/admin/settings');
    }

    /** Logo aplikasi RZQ EXAM (publik: dipakai halaman login). Logo unggahan admin, atau logo bawaan. */
    public function appLogo(): void
    {
        $path = null;
        try {
            $row = Database::one('SELECT app_logo_filename FROM school_settings WHERE id = 1');
            if ($row && !empty($row['app_logo_filename'])) {
                $candidate = storage_path('uploads/branding') . '/' . basename((string) $row['app_logo_filename']);
                if (is_file($candidate)) $path = $candidate;
            }
        } catch (Throwable $e) { /* pakai bawaan */ }
        $path = $path ?? BASE_DIR . '/static/img/rzq-exam-logo.png';
        header('Content-Type: ' . (mime_content_type($path) ?: 'image/png'));
        header('Cache-Control: public, max-age=86400');
        readfile($path);
        exit;
    }

    public function schoolLogo(): void
    {
        Auth::requireLogin();
        $column = ($_GET['side'] ?? '') === 'right' ? 'kop_logo_right_filename' : 'logo_filename';
        $s = Database::one("SELECT {$column} AS fn FROM school_settings WHERE id = 1");
        if (!$s || !$s['fn']) { http_response_code(404); exit; }
        $path = storage_path('uploads/questions') . '/' . basename((string) $s['fn']);
        if (!is_file($path)) { http_response_code(404); exit; }
        header('Content-Type: ' . (mime_content_type($path) ?: 'image/png'));
        header('Cache-Control: private, max-age=3600');
        readfile($path);
    }

    public function participantPhoto(string $id): void
    {
        Auth::requireLogin();
        $u = Database::one('SELECT photo_filename FROM users WHERE id = :id', ['id' => $id]);
        if (!$u || !$u['photo_filename']) { http_response_code(404); exit; }
        $path = storage_path('photos') . '/' . $u['photo_filename'];
        if (!is_file($path)) { http_response_code(404); exit; }
        header('Content-Type: ' . (mime_content_type($path) ?: 'image/jpeg'));
        readfile($path);
    }
}
