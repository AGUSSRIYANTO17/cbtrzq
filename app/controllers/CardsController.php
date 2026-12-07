<?php
declare(strict_types=1);

/**
 * Kartu peserta / kartu login CBT. Cetak per kelas atau per ujian (semua kelas ujian).
 * Password tidak bisa dibaca dari database (hanya hash), jadi ada dua cara mencetaknya:
 *  - dari hasil impor pengguna terakhir (tersimpan sementara di sesi), atau
 *  - "Reset password lalu cetak" (administrator/proktor) yang membuat password baru dan langsung mencetaknya.
 */
class CardsController
{
    private const BATCH_TTL = 3600; // detik; password di sesi otomatis hangus setelah 1 jam

    private function batch(): ?array
    {
        $b = $_SESSION['card_batch'] ?? null;
        if (!$b || empty($b['rows'])) return null;
        if (time() - (int) ($b['created'] ?? 0) > self::BATCH_TTL) {
            unset($_SESSION['card_batch']);
            return null;
        }
        return $b;
    }

    private function examFor(int $id, array $user): ?array
    {
        if ($id <= 0) return null;
        $exam = Database::one('SELECT e.*, s.name AS subject_name FROM exams e JOIN subjects s ON s.id = e.subject_id WHERE e.id = :id', ['id' => $id]);
        if (!$exam) return null;
        if ($user['role_name'] === 'teacher' && (int) $exam['teacher_id'] !== (int) $user['id']) {
            http_response_code(403); exit('Bukan ujian Anda.');
        }
        return $exam;
    }

    /** Siswa aktif untuk kelas/ujian terpilih. */
    private function students(int $classId, ?array $exam): array
    {
        $where = ['u.active = 1'];
        $params = [];
        if ($classId > 0) {
            $where[] = 'sp.class_id = :cid';
            $params['cid'] = $classId;
        }
        if ($exam) {
            $where[] = 'sp.class_id IN (SELECT class_id FROM exam_classes WHERE exam_id = :eid)';
            $where[] = 'u.id NOT IN (SELECT student_id FROM exam_excluded_students WHERE exam_id = :eid2)';
            $params['eid'] = $exam['id'];
            $params['eid2'] = $exam['id'];
        } elseif ($classId <= 0) {
            return [];
        }
        return Database::all(
            'SELECT u.id AS user_id, u.full_name AS name, u.username, u.card_password, sp.nis, c.name AS class_name
             FROM students sp JOIN users u ON u.id = sp.user_id JOIN classes c ON c.id = sp.class_id
             WHERE ' . implode(' AND ', $where) . ' ORDER BY c.name, u.full_name',
            $params
        );
    }

    public function index(): void
    {
        $user = Auth::requireRole('administrator', 'teacher', 'proctor');
        $src = ($_GET['src'] ?? '') === 'batch' ? 'batch' : 'db';
        $exam = $this->examFor((int) ($_GET['exam_id'] ?? 0), $user);
        $classId = (int) ($_GET['class_id'] ?? 0);
        $variant = ($_GET['variant'] ?? 'ujian') === 'login' ? 'login' : 'ujian';
        $pp = (int) ($_GET['per_page'] ?? 8);
        $perPage = in_array($pp, [4, 6, 8, 10], true) ? $pp : 8;
        $batch = $this->batch();

        $cards = [];
        $withPassword = false;
        if ($src === 'batch') {
            if (!$batch) {
                flash('warning', 'Tidak ada daftar password di sesi ini (atau sudah kedaluwarsa). Impor pengguna atau gunakan "Reset password lalu cetak".');
                redirect('/kartu');
            }
            foreach ($batch['rows'] as $r) {
                $cards[] = ['name' => (string) $r['name'], 'nis' => (string) ($r['nis'] ?? ''), 'class_name' => (string) ($r['class'] ?? $r['class_name'] ?? ''),
                    'username' => (string) $r['username'], 'password' => (string) $r['password'], 'role' => (string) ($r['role'] ?? 'student')];
            }
            $withPassword = true;
        } else {
            foreach ($this->students($classId, $exam) as $s) {
                $cards[] = ['name' => $s['name'], 'nis' => (string) $s['nis'], 'class_name' => (string) $s['class_name'],
                    'username' => $s['username'], 'password' => read_card_password($s['card_password'] ?? null), 'role' => 'student'];
            }
        }

        $classes = Database::all('SELECT id, name FROM classes WHERE active = 1 ORDER BY name');
        $exams = Database::all(
            'SELECT id, title FROM exams' . ($user['role_name'] === 'teacher' ? ' WHERE teacher_id = :t' : '') . ' ORDER BY created_at DESC LIMIT 100',
            $user['role_name'] === 'teacher' ? ['t' => $user['id']] : []
        );
        View::render('cards/index', [
            'title' => $variant === 'login' ? 'Kartu Login' : 'Kartu Peserta Ujian', 'cards' => $cards, 'variant' => $variant, 'per_page' => $perPage,
            'exam' => $exam, 'class_id' => $classId, 'classes' => $classes, 'exams' => $exams, 'settings' => school_settings(),
            'ruang' => trim((string) ($_GET['ruang'] ?? '')), 'sesi' => trim((string) ($_GET['sesi'] ?? '')),
            'note' => trim((string) ($_GET['note'] ?? '')), 'src' => $src, 'with_password' => $withPassword,
            'can_reset' => in_array($user['role_name'], ['administrator', 'proctor'], true),
            'batch_minutes_left' => $batch ? max(1, (int) ceil((self::BATCH_TTL - (time() - (int) $batch['created'])) / 60)) : 0,
            'has_batch' => (bool) $batch, 'base_url' => app_base_url(),
        ], 'print_layout');
    }

    /** Reset password semua siswa terpilih menjadi password baru, simpan di sesi, lalu tampilkan kartunya. */
    public function resetPrint(): void
    {
        $user = Auth::requireRole('administrator', 'proctor');
        Csrf::verify();
        @set_time_limit(180);
        $exam = $this->examFor((int) input_int('exam_id', 0), $user);
        $classId = (int) input_int('class_id', 0);
        $mode = input('pw_mode') === 'seragam' ? 'seragam' : 'acak';
        $shared = (string) input('shared_password');
        $mustChange = input('must_change') === '1';
        $back = http_build_query(array_filter([
            'exam_id' => $exam['id'] ?? '', 'class_id' => $classId ?: '', 'variant' => input('variant') === 'login' ? 'login' : 'ujian',
            'per_page' => input('per_page', 8), 'ruang' => input('ruang'), 'sesi' => input('sesi'), 'note' => input('note'),
        ], fn ($v) => $v !== '' && $v !== null));

        if (input('confirm') !== '1') {
            flash('danger', 'Centang kotak konfirmasi untuk mereset password.');
            redirect('/kartu?' . $back);
        }
        if ($mode === 'seragam' && strlen($shared) < 8) {
            flash('danger', 'Password seragam minimal 8 karakter.');
            redirect('/kartu?' . $back);
        }
        $students = $this->students($classId, $exam);
        if (!$students) {
            flash('danger', 'Pilih kelas atau ujian yang memiliki siswa terlebih dulu.');
            redirect('/kartu?' . $back);
        }
        if (count($students) > 400) {
            flash('danger', 'Maksimal 400 siswa per proses (' . count($students) . ' dipilih). Pilih satu kelas saja per proses.');
            redirect('/kartu?' . $back);
        }

        $rows = [];
        Database::beginTransaction();
        try {
            foreach ($students as $s) {
                $plain = $mode === 'seragam' ? $shared : random_password(8);
                Database::run('UPDATE users SET password_hash = :ph, must_change_password = :mc WHERE id = :id',
                    ['ph' => hash_password_bulk($plain), 'mc' => $mustChange ? 1 : 0, 'id' => $s['user_id']]);
                store_card_password((int) $s['user_id'], $plain);
                $rows[] = ['user_id' => (int) $s['user_id'], 'name' => $s['name'], 'nis' => (string) $s['nis'], 'class' => $s['class_name'],
                    'username' => $s['username'], 'password' => $plain, 'role' => 'student', 'status' => 'direset'];
            }
            Database::commit();
        } catch (Throwable $e) {
            Database::rollBack();
            flash('danger', 'Reset password dibatalkan: ' . $e->getMessage());
            redirect('/kartu?' . $back);
        }
        foreach ($students as $s) {
            log_student_activity((int) $s['user_id'], 'password_reset', 'Password direset massal oleh ' . $user['full_name'] . ' (cetak kartu)', null, $exam ? (int) $exam['id'] : null);
        }
        $_SESSION['card_batch'] = ['created' => time(), 'source' => 'reset', 'rows' => $rows, 'meta' => []];
        flash('success', count($rows) . ' password berhasil direset. Cetak kartu sekarang; password tidak dapat dilihat lagi setelah sesi berakhir.');
        redirect('/kartu?src=batch' . ($back !== '' ? '&' . $back : ''));
    }

    public function clear(): void
    {
        Auth::requireRole('administrator', 'teacher', 'proctor');
        Csrf::verify();
        unset($_SESSION['card_batch']);
        flash('success', 'Daftar password di sesi telah dihapus.');
        $back = (string) input('back');
        redirect(preg_match('#^/guru/exams/\d+/bermasalah$#', $back) ? $back : '/kartu');
    }
}
