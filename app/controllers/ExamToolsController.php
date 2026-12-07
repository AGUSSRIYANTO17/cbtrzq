<?php
declare(strict_types=1);

/**
 * Perangkat ujian tambahan: peserta & aktivitas, reset peserta, analisis soal,
 * kisi-kisi, daftar hadir, berita acara, preview soal, dan ekspor Excel.
 */
class ExamToolsController
{
    // ------------------------------------------------------------------
    // Akses & data bersama
    // ------------------------------------------------------------------
    private function examFor(int $id, array $user): array
    {
        $exam = Database::one('SELECT * FROM exams WHERE id = :id', ['id' => $id]);
        if (!$exam) { http_response_code(404); exit('Ujian tidak ditemukan.'); }
        if ($user['role_name'] === 'proctor') {
            return $exam; // pengawas boleh melihat/mengisi dokumen pelaksanaan semua ujian
        }
        if ($user['role_name'] !== 'administrator' && (int) $exam['teacher_id'] !== (int) $user['id']) {
            http_response_code(403); exit('Bukan ujian Anda.');
        }
        return $exam;
    }

    private function questionFor(int $id, array $user): array
    {
        $q = Database::one('SELECT * FROM questions WHERE id = :id', ['id' => $id]);
        if (!$q) { http_response_code(404); exit('Soal tidak ditemukan.'); }
        if ($user['role_name'] !== 'administrator' && (int) $q['teacher_id'] !== (int) $user['id']) {
            http_response_code(403); exit('Bukan soal Anda.');
        }
        return $q;
    }

    private function subjectOf(array $exam): array
    {
        return Database::one('SELECT * FROM subjects WHERE id = :id', ['id' => $exam['subject_id']]) ?? ['name' => '-'];
    }

    private function teacherOf(array $exam): array
    {
        return Database::one(
            'SELECT u.full_name, t.nip FROM users u LEFT JOIN teachers t ON t.user_id = u.id WHERE u.id = :id',
            ['id' => $exam['teacher_id']]
        ) ?? ['full_name' => '-', 'nip' => ''];
    }

    private function yearLabel(array $exam): string
    {
        if (!empty($exam['academic_year_id'])) {
            $y = Database::one('SELECT name FROM academic_years WHERE id = :id', ['id' => $exam['academic_year_id']]);
            if ($y) return (string) $y['name'];
        }
        $y = Database::one('SELECT name FROM academic_years WHERE active = 1 ORDER BY id DESC LIMIT 1');
        return $y ? (string) $y['name'] : '';
    }

    private function classNames(array $exam): array
    {
        return array_map(
            fn ($r) => (string) $r['name'],
            Database::all('SELECT c.name FROM exam_classes ec JOIN classes c ON c.id = ec.class_id WHERE ec.exam_id = :id ORDER BY c.name', ['id' => $exam['id']])
        );
    }

    /**
     * Semua peserta ujian (siswa aktif di kelas ujian, minus yang dikecualikan, plus siswa yang
     * ternyata sudah punya sesi) beserta sesi, status, jumlah terjawab, dan nilai resmi.
     */
    private function participantData(array $exam): array
    {
        $eid = (int) $exam['id'];
        $students = [];
        $rows = Database::all(
            'SELECT u.id AS user_id, u.full_name, u.last_gps_lat, u.last_gps_lng, u.last_gps_accuracy, u.last_gps_at, sp.nis, sp.class_id, sp.gender, c.name AS class_name
             FROM exam_classes ec
             JOIN students sp ON sp.class_id = ec.class_id
             JOIN users u ON u.id = sp.user_id
             LEFT JOIN classes c ON c.id = sp.class_id
             WHERE ec.exam_id = :eid AND u.active = 1
               AND u.id NOT IN (SELECT student_id FROM exam_excluded_students WHERE exam_id = :eid2)',
            ['eid' => $eid, 'eid2' => $eid]
        );
        foreach ($rows as $r) {
            $students[(int) $r['user_id']] = $this->blankStudent($r);
        }

        $sessions = Database::all('SELECT * FROM student_exam_sessions WHERE exam_id = :eid ORDER BY attempt_number, id', ['eid' => $eid]);
        $missing = [];
        foreach ($sessions as $s) {
            if (!isset($students[(int) $s['student_id']])) $missing[(int) $s['student_id']] = true;
        }
        if ($missing) {
            $in = implode(',', array_keys($missing));
            foreach (Database::all(
                "SELECT u.id AS user_id, u.full_name, u.last_gps_lat, u.last_gps_lng, u.last_gps_accuracy, u.last_gps_at, sp.nis, sp.class_id, sp.gender, c.name AS class_name
                 FROM users u LEFT JOIN students sp ON sp.user_id = u.id LEFT JOIN classes c ON c.id = sp.class_id
                 WHERE u.id IN ({$in})"
            ) as $r) {
                $students[(int) $r['user_id']] = $this->blankStudent($r);
            }
        }

        $answered = [];
        if ($sessions) {
            $in = implode(',', array_map(fn ($s) => (int) $s['id'], $sessions));
            foreach (Database::all(
                "SELECT session_id, COUNT(*) AS c, MAX(saved_at) AS last_saved FROM student_answers
                 WHERE session_id IN ({$in}) AND answer_text IS NOT NULL AND answer_text NOT IN ('', '[]', '{}')
                 GROUP BY session_id"
            ) as $r) {
                $answered[(int) $r['session_id']] = ['c' => (int) $r['c'], 'last' => $r['last_saved']];
            }
        }
        $faceBySession = [];
        if ($sessions) {
            $in = implode(',', array_map(fn ($s) => (int) $s['id'], $sessions));
            foreach (Database::all(
                "SELECT session_id, MAX(id) AS pid FROM student_photos WHERE kind = 'face' AND session_id IN ({$in}) GROUP BY session_id"
            ) as $r) {
                $faceBySession[(int) $r['session_id']] = (int) $r['pid'];
            }
        }
        $totalQ = (int) (Database::one('SELECT COUNT(*) AS c FROM exam_questions WHERE exam_id = :eid', ['eid' => $eid])['c'] ?? 0);
        $now = time();
        foreach ($sessions as $s) {
            $sid = (int) $s['student_id'];
            if (!isset($students[$sid])) continue;
            $order = json_loads($s['question_order'] ?? null, null);
            $s['total_q'] = is_array($order) ? count($order) : $totalQ;
            $s['answered'] = $answered[(int) $s['id']]['c'] ?? 0;
            $s['last_saved'] = $answered[(int) $s['id']]['last'] ?? null;
            $s['face_photo_id'] = $faceBySession[(int) $s['id']] ?? null;
            $s['online'] = $s['status'] === 'in_progress' && $s['last_seen_at']
                && ($now - strtotime($s['last_seen_at'] . ' UTC')) <= 30;
            $students[$sid]['sessions'][] = $s;
        }

        $summary = ['total' => 0, 'belum' => 0, 'mengerjakan' => 0, 'selesai' => 0, 'terkunci' => 0, 'online' => 0];
        foreach ($students as &$st) {
            $list = $st['sessions'];
            $st['attempts'] = count($list);
            $latest = $list ? end($list) : null;
            $st['latest'] = $latest;
            if (!$latest) {
                $st['status'] = 'belum';
            } elseif ($latest['status'] === 'in_progress') {
                $st['status'] = 'mengerjakan';
            } elseif ($latest['status'] === 'locked' && $latest['submitted_at'] === null) {
                $st['status'] = 'terkunci';
            } else {
                $st['status'] = 'selesai';
            }
            $st['violations'] = array_sum(array_map(fn ($x) => (int) $x['violation_count'], $list));
            $completed = array_values(array_filter($list, fn ($x) => $x['submitted_at'] !== null));
            $st['official'] = Scoring::selectOfficialAttempt($completed, (string) $exam['attempt_score_mode']);
            // Foto wajah terbaru (dari percobaan terakhir yang punya crop) dan lokasi terakhir yang diketahui
            $st['face_photo_id'] = null;
            $st['gps'] = $st['last_gps'];
            foreach (array_reverse($list) as $sess) {
                if ($st['face_photo_id'] === null && !empty($sess['face_photo_id'])) $st['face_photo_id'] = (int) $sess['face_photo_id'];
                if ($sess['gps_lat'] !== null && $sess['gps_lng'] !== null) {
                    $st['gps'] = ['lat' => (float) $sess['gps_lat'], 'lng' => (float) $sess['gps_lng'],
                        'accuracy' => $sess['gps_accuracy'] !== null ? (float) $sess['gps_accuracy'] : null, 'at' => $sess['gps_updated_at']];
                    break;
                }
            }
            $st['gps_denied'] = $latest ? (bool) $latest['gps_denied'] : false;
            $st['answered'] = $latest ? (int) $latest['answered'] : 0;
            $st['total_q'] = $latest ? (int) $latest['total_q'] : $totalQ;
            $st['online'] = $latest ? (bool) $latest['online'] : false;
            $summary['total']++;
            $summary[$st['status']]++;
            if ($st['online']) $summary['online']++;
        }
        unset($st);

        $list = array_values($students);
        usort($list, fn ($a, $b) => [$a['class_name'], mb_strtolower($a['name'])] <=> [$b['class_name'], mb_strtolower($b['name'])]);
        return ['students' => $list, 'summary' => $summary, 'total_questions' => $totalQ];
    }

    private function blankStudent(array $r): array
    {
        return [
            'user_id' => (int) $r['user_id'], 'name' => (string) $r['full_name'], 'nis' => (string) ($r['nis'] ?? ''),
            'class_id' => (int) ($r['class_id'] ?? 0), 'class_name' => (string) ($r['class_name'] ?? ''),
            'gender' => (string) ($r['gender'] ?? ''), 'sessions' => [],
            'last_gps' => (isset($r['last_gps_lat']) && $r['last_gps_lat'] !== null && $r['last_gps_lng'] !== null)
                ? ['lat' => (float) $r['last_gps_lat'], 'lng' => (float) $r['last_gps_lng'], 'accuracy' => $r['last_gps_accuracy'] !== null ? (float) $r['last_gps_accuracy'] : null, 'at' => $r['last_gps_at']]
                : null,
        ];
    }

    public static function statusLabel(string $status): string
    {
        return ['belum' => 'Belum mulai', 'mengerjakan' => 'Mengerjakan', 'selesai' => 'Selesai', 'terkunci' => 'Terkunci'][$status] ?? $status;
    }

    /**
     * Gabungan aktivitas siswa (login, mulai, kumpul, reset) dan pelanggaran, terbaru dulu.
     * @param int[] $studentIds peserta ujian; dipakai untuk menyertakan login/logout mereka
     */
    private function activityLog(array $exam, array $studentIds, ?int $onlyStudent = null, int $limit = 400): array
    {
        $eid = (int) $exam['id'];
        $limit = max(1, min($limit, 2000));
        $params = ['eid' => $eid];
        $where = 'a.exam_id = :eid';
        $ids = implode(',', array_map('intval', $studentIds));
        if ($ids !== '') {
            $since = !empty($exam['start_at']) ? dt_add_minutes((string) $exam['start_at'], -180) : dt_add_minutes(utcnow(), -2880);
            $where = "(a.exam_id = :eid OR (a.exam_id IS NULL AND a.activity_type IN ('login','logout') AND a.created_at >= :since AND a.student_id IN ({$ids})))";
            $params['since'] = $since;
        }
        if ($onlyStudent) {
            $where = "({$where}) AND a.student_id = :only";
            $params['only'] = $onlyStudent;
        }
        $items = [];
        foreach (Database::all(
            "SELECT a.*, u.full_name, c.name AS class_name FROM student_activities a
             JOIN users u ON u.id = a.student_id
             LEFT JOIN students sp ON sp.user_id = u.id LEFT JOIN classes c ON c.id = sp.class_id
             WHERE {$where} ORDER BY a.created_at DESC, a.id DESC LIMIT {$limit}",
            $params
        ) as $r) {
            $items[] = [
                'at' => $r['created_at'], 'student_id' => (int) $r['student_id'], 'name' => $r['full_name'],
                'class_name' => (string) $r['class_name'], 'kind' => 'aktivitas', 'type' => $r['activity_type'],
                'label' => activity_type_label((string) $r['activity_type']), 'detail' => (string) $r['detail'], 'ip' => (string) $r['ip_address'],
            ];
        }
        $vParams = ['eid' => $eid];
        $vWhere = 's.exam_id = :eid';
        if ($onlyStudent) {
            $vWhere .= ' AND s.student_id = :only';
            $vParams['only'] = $onlyStudent;
        }
        foreach (Database::all(
            "SELECT v.*, s.student_id, s.ip_address, u.full_name, c.name AS class_name
             FROM violations v JOIN student_exam_sessions s ON s.id = v.session_id
             JOIN users u ON u.id = s.student_id
             LEFT JOIN students sp ON sp.user_id = u.id LEFT JOIN classes c ON c.id = sp.class_id
             WHERE {$vWhere} ORDER BY v.created_at DESC, v.id DESC LIMIT {$limit}",
            $vParams
        ) as $r) {
            $items[] = [
                'at' => $r['created_at'], 'student_id' => (int) $r['student_id'], 'name' => $r['full_name'],
                'class_name' => (string) $r['class_name'], 'kind' => 'pelanggaran', 'type' => $r['violation_type'],
                'label' => ucfirst(str_replace('_', ' ', (string) $r['violation_type'])), 'detail' => (string) ($r['detail'] ?? ''),
                'ip' => (string) $r['ip_address'],
            ];
        }
        usort($items, fn ($a, $b) => strcmp((string) $b['at'], (string) $a['at']));
        return array_slice($items, 0, $limit);
    }

    // ------------------------------------------------------------------
    // Peserta yang mengerjakan & aktivitasnya
    // ------------------------------------------------------------------
    public function participants(string $id): void
    {
        $user = Auth::requireRole('teacher', 'administrator', 'proctor');
        $exam = $this->examFor((int) $id, $user);
        Scoring::finalizeOverdueSessions();
        $data = $this->participantData($exam);

        $classFilter = (int) ($_GET['class_id'] ?? 0);
        $statusFilter = trim((string) ($_GET['status'] ?? ''));
        $classes = [];
        foreach ($data['students'] as $st) {
            if ($st['class_id']) $classes[$st['class_id']] = $st['class_name'];
        }
        asort($classes);
        $rows = array_values(array_filter($data['students'], function ($st) use ($classFilter, $statusFilter) {
            if ($classFilter && $st['class_id'] !== $classFilter) return false;
            if ($statusFilter !== '' && $st['status'] !== $statusFilter) return false;
            return true;
        }));

        usort($rows, fn ($a, $b) => [mb_strtolower($a['class_name']), mb_strtolower($a['name'])] <=> [mb_strtolower($b['class_name']), mb_strtolower($b['name'])]);

        if (($_GET['format'] ?? '') === 'xlsx') {
            $this->requireReportRole($user);
            $x = new XlsxWriter();
            $this->sheetParticipants($x, $exam, $rows);
            $this->sheetActivity($x, $exam, $data);
            $this->sheetGps($x, $exam, $rows);
            $x->download('peserta-aktivitas-' . $this->fileSlug($exam) . '.xlsx');
        }

        $activity = $this->activityLog($exam, array_map(fn ($s) => $s['user_id'], $data['students']), null, 60);
        View::render('tools/participants', [
            'title' => 'Peserta & Aktivitas', 'exam' => $exam, 'rows' => $rows, 'summary' => $data['summary'],
            'classes' => $classes, 'class_filter' => $classFilter, 'status_filter' => $statusFilter,
            'activity' => $activity, 'can_reset' => $user['role_name'] !== 'proctor',
        ]);
    }

    // ------------------------------------------------------------------
    // Siswa bermasalah: pulihkan / mulai dari awal / reset password
    // ------------------------------------------------------------------
    private const TROUBLE_FLAGS = [
        'locked' => ['Terkunci', 'danger'],
        'violation' => ['Kena batas pelanggaran', 'danger'],
        'empty' => ['Dikumpulkan kosong', 'warning'],
        'offline' => ['Terputus / offline', 'warning'],
        'camera' => ['Kamera bermasalah', 'info'],
        'gps' => ['GPS ditolak', 'secondary'],
    ];

    /** Tandai peserta yang perlu ditangani berdasarkan percobaan terakhirnya. */
    private function troubleFlags(array $exam, array $students): array
    {
        $latestIds = [];
        foreach ($students as $st) {
            if ($st['latest']) $latestIds[] = (int) $st['latest']['id'];
        }
        $camera = [];
        if ($latestIds && (int) $exam['camera_enabled'] === 1) {
            $in = implode(',', $latestIds);
            foreach (Database::all(
                "SELECT DISTINCT session_id FROM violations WHERE session_id IN ({$in})
                 AND violation_type IN ('camera_denied','camera_recording_failed','camera_upload_failed')"
            ) as $r) {
                $camera[(int) $r['session_id']] = true;
            }
        }
        $out = [];
        foreach ($students as $st) {
            $L = $st['latest'];
            $flags = [];
            if ($L) {
                $reason = (string) ($L['lock_reason'] ?? '');
                if ($L['status'] === 'locked') $flags[] = 'locked';
                if (str_starts_with($reason, 'Batas pelanggaran')) $flags[] = 'violation';
                if (str_starts_with($reason, 'Otomatis: dikumpulkan kosong')) $flags[] = 'empty';
                if ($L['status'] === 'in_progress' && !$st['online']) $flags[] = 'offline';
                if (isset($camera[(int) $L['id']])) $flags[] = 'camera';
                if (!empty($L['gps_denied'])) $flags[] = 'gps';
            }
            $out[(int) $st['user_id']] = $flags;
        }
        return $out;
    }

    public function troubleshoot(string $id): void
    {
        $user = Auth::requireRole('teacher', 'administrator', 'proctor');
        $exam = $this->examFor((int) $id, $user);
        Scoring::finalizeOverdueSessions();
        $data = $this->participantData($exam);
        $flags = $this->troubleFlags($exam, $data['students']);

        $classFilter = (int) ($_GET['class_id'] ?? 0);
        $flagFilter = trim((string) ($_GET['flag'] ?? ''));     // '' = bermasalah, 'semua', atau kunci flag
        $q = mb_strtolower(trim((string) ($_GET['q'] ?? '')));
        $classes = [];
        $counts = array_fill_keys(array_keys(self::TROUBLE_FLAGS), 0);
        $troubled = 0;
        foreach ($data['students'] as $st) {
            if ($st['class_id']) $classes[$st['class_id']] = $st['class_name'];
            $f = $flags[$st['user_id']];
            if ($f) $troubled++;
            foreach ($f as $k) $counts[$k]++;
        }
        asort($classes);
        $rows = array_values(array_filter($data['students'], function ($st) use ($classFilter, $flagFilter, $q, $flags) {
            if ($classFilter && $st['class_id'] !== $classFilter) return false;
            $f = $flags[$st['user_id']];
            if ($flagFilter === '' && !$f) return false;
            if ($flagFilter !== '' && $flagFilter !== 'semua' && !in_array($flagFilter, $f, true)) return false;
            if ($q !== '' && !str_contains(mb_strtolower($st['name'] . ' ' . $st['nis']), $q)) return false;
            return true;
        }));

        $batch = $_SESSION['card_batch'] ?? null;
        if ($batch && (empty($batch['rows']) || time() - (int) ($batch['created'] ?? 0) > 3600)) $batch = null;

        View::render('tools/troubleshoot', [
            'title' => 'Siswa Bermasalah', 'exam' => $exam, 'rows' => $rows, 'flags' => $flags, 'flag_defs' => self::TROUBLE_FLAGS,
            'counts' => $counts, 'troubled' => $troubled, 'total' => count($data['students']), 'classes' => $classes,
            'class_filter' => $classFilter, 'flag_filter' => $flagFilter, 'q' => $q,
            'can_restart' => $user['role_name'] !== 'proctor', 'batch' => $batch,
            'max_violations' => (int) $exam['max_violations'],
        ]);
    }

    public function troubleAction(string $id): void
    {
        $user = Auth::requireRole('teacher', 'administrator', 'proctor');
        Csrf::verify();
        @set_time_limit(180);
        $exam = $this->examFor((int) $id, $user);
        $action = trim((string) input('action'));

        // kembali ke halaman yang sama dengan filter yang sedang dipakai
        parse_str((string) input('return_qs'), $rq);
        $keep = array_intersect_key($rq, array_flip(['class_id', 'flag', 'q']));
        $back = '/guru/exams/' . $exam['id'] . '/bermasalah' . ($keep ? '?' . http_build_query($keep) : '');

        $only = (int) input_int('only', 0);
        $ids = $only ? [$only] : array_values(array_unique(array_map('intval', (array) ($_POST['ids'] ?? []))));
        if (!$ids) {
            flash('warning', 'Pilih minimal satu siswa (centang kotak di kiri nama).');
            redirect($back);
        }
        if (!in_array($action, ['resume', 'restart', 'password'], true)) {
            flash('danger', 'Tindakan tidak dikenali.');
            redirect($back);
        }
        if ($action === 'restart' && $user['role_name'] === 'proctor') {
            flash('danger', 'Pengawas/proktor tidak memiliki izin untuk menghapus percobaan ujian. Gunakan "Pulihkan & Lanjutkan" atau minta guru/admin.');
            redirect($back);
        }

        $data = $this->participantData($exam);
        $flags = $this->troubleFlags($exam, $data['students']);
        $byId = [];
        foreach ($data['students'] as $st) $byId[(int) $st['user_id']] = $st;

        $minutes = min(max((int) (input_int('minutes', 15) ?? 15), 1), 240);
        $resetViol = input('reset_violations') === '1';
        $includeSubmitted = input('include_submitted') === '1';
        $now = utcnow();
        $done = [];
        $skipped = [];

        if ($action === 'password') {
            $mode = input('pw_mode') === 'seragam' ? 'seragam' : 'acak';
            $shared = (string) input('shared_password');
            $mustChange = input('must_change') === '1';
            if ($mode === 'seragam' && strlen($shared) < 8) {
                flash('danger', 'Password seragam minimal 8 karakter.');
                redirect($back);
            }
            if (count($ids) > 200) {
                flash('danger', 'Maksimal 200 siswa per reset password.');
                redirect($back);
            }
            $rows = [];
            Database::beginTransaction();
            try {
                foreach ($ids as $uid) {
                    $st = $byId[$uid] ?? null;
                    if (!$st) { $skipped[] = "ID {$uid}: bukan peserta ujian ini"; continue; }
                    $plain = $mode === 'seragam' ? $shared : random_password(8);
                    $un = Database::one('SELECT username FROM users WHERE id = :id', ['id' => $uid])['username'] ?? '';
                    Database::run('UPDATE users SET password_hash = :ph, must_change_password = :mc WHERE id = :id',
                        ['ph' => hash_password_bulk($plain), 'mc' => $mustChange ? 1 : 0, 'id' => $uid]);
                    store_card_password((int) $uid, $plain);
                    $rows[] = ['user_id' => $uid, 'name' => $st['name'], 'nis' => $st['nis'], 'class' => $st['class_name'],
                        'username' => $un, 'password' => $plain, 'role' => 'student', 'status' => 'direset'];
                    $done[] = $st['name'];
                }
                Database::commit();
            } catch (Throwable $e) {
                Database::rollBack();
                flash('danger', 'Reset password dibatalkan: ' . $e->getMessage());
                redirect($back);
            }
            foreach ($rows as $r) {
                log_student_activity((int) $r['user_id'], 'password_reset', 'Password direset oleh ' . $user['full_name'], null, (int) $exam['id']);
            }
            if ($rows) $_SESSION['card_batch'] = ['created' => time(), 'source' => 'trouble', 'rows' => $rows, 'meta' => ['exam_id' => (int) $exam['id']]];
        } else {
            foreach ($ids as $uid) {
                $st = $byId[$uid] ?? null;
                if (!$st) { $skipped[] = "ID {$uid}: bukan peserta ujian ini"; continue; }
                $L = $st['latest'];
                if (!$L) { $skipped[] = $st['name'] . ': belum pernah memulai ujian'; continue; }
                $f = $flags[$uid] ?? [];

                if ($action === 'resume') {
                    $normalFinish = in_array($L['status'], ['submitted', 'auto_submitted'], true)
                        && !array_intersect(['violation', 'empty'], $f);
                    if ($normalFinish && !$includeSubmitted) {
                        $skipped[] = $st['name'] . ': sudah mengumpulkan normal (centang "sertakan yang sudah mengumpulkan" bila memang ingin dibuka lagi)';
                        continue;
                    }
                    $other = false;
                    foreach ($st['sessions'] as $s2) {
                        if ($s2['status'] === 'in_progress' && (int) $s2['id'] !== (int) $L['id']) { $other = true; break; }
                    }
                    if ($other) { $skipped[] = $st['name'] . ': ada percobaan lain yang masih berjalan'; continue; }

                    $deadline = dt_add_minutes(max((string) $L['deadline_at'], $now), $minutes);
                    $set = "status='in_progress', submitted_at=NULL, lock_reason=NULL, deadline_at=:dl, device_token=:dt, last_seen_at=:stale, ip_address=NULL, user_agent=NULL";
                    if ($resetViol) $set .= ', violation_count=0';
                    Database::run("UPDATE student_exam_sessions SET {$set} WHERE id=:id", [
                        'dl' => $deadline, 'dt' => bin2hex(random_bytes(16)), 'id' => $L['id'],
                        'stale' => gmdate('Y-m-d H:i:s', time() - (int) config_val('session_stale_seconds', 60) - 5),
                    ]);
                    if ($resetViol && (int) $L['violation_count'] > 0) {
                        Database::run(
                            'INSERT INTO violations (session_id, violation_type, detail, created_at) VALUES (:sid, "teacher_reset_violations", :d, :now)',
                            ['sid' => $L['id'], 'd' => 'Hitungan pelanggaran (' . (int) $L['violation_count'] . ') dinolkan oleh ' . $user['full_name'], 'now' => $now]
                        );
                    }
                    log_student_activity($uid, 'resume_by_teacher', "Ujian dipulihkan oleh {$user['full_name']}: +{$minutes} menit, jawaban tetap" . ($resetViol ? ', pelanggaran dinolkan' : ''), (int) $L['id'], (int) $exam['id']);
                    $done[] = $st['name'];
                } else { // restart
                    $n = $this->purgeSessions([(int) $L['id']]);
                    log_student_activity($uid, 'reset_by_teacher', "Percobaan ke-{$L['attempt_number']} dihapus oleh {$user['full_name']} (mulai dari awal)", null, (int) $exam['id']);
                    $done[] = $st['name'];
                }
            }
        }

        $verb = ['resume' => 'dipulihkan (jawaban tetap, waktu +' . $minutes . ' menit)', 'restart' => 'direset dari awal', 'password' => 'direset password-nya'][$action];
        if ($done) {
            $names = implode(', ', array_slice($done, 0, 5)) . (count($done) > 5 ? ' dan ' . (count($done) - 5) . ' lainnya' : '');
            flash('success', count($done) . " siswa {$verb}: {$names}.");
        }
        if ($skipped) {
            flash($done ? 'warning' : 'danger', 'Dilewati: ' . implode('; ', array_slice($skipped, 0, 6)) . (count($skipped) > 6 ? '; …' : ''));
        }
        redirect($back);
    }

    /** Riwayat lokasi peserta pada ujian ini (terurut per nama, percobaan, waktu). */
    private function gpsLogs(array $exam, ?int $onlyStudent = null, int $limit = 5000): array
    {
        $limit = max(1, min($limit, 20000));
        $params = ['eid' => (int) $exam['id']];
        $where = 's.exam_id = :eid';
        if ($onlyStudent) {
            $where .= ' AND g.student_id = :only';
            $params['only'] = $onlyStudent;
        }
        return Database::all(
            "SELECT g.student_id, g.lat, g.lng, g.accuracy, g.source, g.created_at, s.attempt_number, u.full_name, sp.nis, c.name AS class_name
             FROM student_gps_logs g
             JOIN student_exam_sessions s ON s.id = g.session_id
             JOIN users u ON u.id = g.student_id
             LEFT JOIN students sp ON sp.user_id = u.id
             LEFT JOIN classes c ON c.id = sp.class_id
             WHERE {$where} ORDER BY u.full_name ASC, s.attempt_number ASC, g.id ASC LIMIT {$limit}",
            $params
        );
    }

    private static function gpsSourceLabel(string $source): string
    {
        return ['login' => 'Login', 'start' => 'Mulai ujian', 'exam' => 'Saat ujian'][$source] ?? $source;
    }

    public function participantDetail(string $id, string $studentId): void
    {
        $user = Auth::requireRole('teacher', 'administrator', 'proctor');
        $exam = $this->examFor((int) $id, $user);
        $data = $this->participantData($exam);
        $student = null;
        foreach ($data['students'] as $st) {
            if ($st['user_id'] === (int) $studentId) { $student = $st; break; }
        }
        if (!$student) { http_response_code(404); exit('Peserta tidak ditemukan pada ujian ini.'); }
        $log = $this->activityLog($exam, [$student['user_id']], $student['user_id'], 300);
        $sessionIds = array_map(fn ($x) => (int) $x['id'], $student['sessions']);
        $faces = [];
        if ($sessionIds) {
            $in = implode(',', $sessionIds);
            $faces = Database::all(
                "SELECT id, session_id, captured_at, face_score FROM student_photos WHERE kind = 'face' AND session_id IN ({$in}) ORDER BY captured_at DESC, id DESC LIMIT 48"
            );
        }
        $gpsLog = $this->gpsLogs($exam, (int) $student['user_id'], 200);
        View::render('tools/participant_detail', [
            'title' => 'Detail Peserta', 'exam' => $exam, 'student' => $student, 'log' => $log,
            'faces' => $faces, 'gps_log' => $gpsLog,
            'can_reset' => $user['role_name'] !== 'proctor',
        ]);
    }

    // ------------------------------------------------------------------
    // Reset peserta ujian
    // ------------------------------------------------------------------
    /** Hapus sesi (jawaban, pelanggaran, rekaman ikut terhapus lewat FK cascade) dan berkas kameranya. */
    private function purgeSessions(array $sessionIds): int
    {
        $sessionIds = array_values(array_unique(array_map('intval', $sessionIds)));
        if (!$sessionIds) return 0;
        $in = implode(',', $sessionIds);
        $photos = Database::all("SELECT filename FROM student_photos WHERE session_id IN ({$in})");
        $recs = Database::all("SELECT filename FROM camera_recordings WHERE session_id IN ({$in})");
        Database::pdo()->exec("DELETE FROM student_exam_sessions WHERE id IN ({$in})");
        foreach ($photos as $p) { @unlink(storage_path('uploads/exam_photos') . '/' . basename((string) $p['filename'])); }
        foreach ($recs as $r) { @unlink(storage_path('recordings') . '/' . basename((string) $r['filename'])); }
        return count($sessionIds);
    }

    public function resetParticipant(string $id): void
    {
        $user = Auth::requireRole('teacher', 'administrator');
        Csrf::verify();
        $exam = $this->examFor((int) $id, $user);
        $studentId = (int) input_int('student_id', 0);
        $back = '/guru/exams/' . $exam['id'] . '/participants';
        $ids = array_map(fn ($r) => (int) $r['id'], Database::all(
            'SELECT id FROM student_exam_sessions WHERE exam_id = :eid AND student_id = :sid',
            ['eid' => $exam['id'], 'sid' => $studentId]
        ));
        if (!$ids) {
            flash('warning', 'Peserta ini belum memiliki percobaan ujian yang bisa direset.');
            redirect($back);
        }
        $count = $this->purgeSessions($ids);
        log_student_activity($studentId, 'reset_by_teacher', "Direset oleh {$user['full_name']}: {$count} percobaan dihapus", null, (int) $exam['id']);
        $name = Database::one('SELECT full_name FROM users WHERE id = :id', ['id' => $studentId])['full_name'] ?? 'Peserta';
        flash('success', "{$name} berhasil direset ({$count} percobaan dihapus). Peserta dapat mengerjakan ujian dari awal.");
        redirect(input('return_to') === 'detail' ? $back . '/' . $studentId : $back);
    }

    public function resetAll(string $id): void
    {
        $user = Auth::requireRole('teacher', 'administrator');
        Csrf::verify();
        $exam = $this->examFor((int) $id, $user);
        $back = '/guru/exams/' . $exam['id'] . '/participants';
        if (trim((string) input('confirm_text')) !== 'RESET') {
            flash('danger', 'Reset dibatalkan: ketik RESET (huruf besar) pada kolom konfirmasi.');
            redirect($back);
        }
        $scope = input('scope', 'unfinished');
        $sql = 'SELECT id, student_id FROM student_exam_sessions WHERE exam_id = :eid';
        if ($scope === 'unfinished') {
            $sql .= " AND (status = 'in_progress' OR status = 'locked')";
        }
        $rows = Database::all($sql, ['eid' => $exam['id']]);
        if (!$rows) {
            flash('info', 'Tidak ada percobaan yang cocok untuk direset.');
            redirect($back);
        }
        $count = $this->purgeSessions(array_map(fn ($r) => (int) $r['id'], $rows));
        $perStudent = [];
        foreach ($rows as $r) { $perStudent[(int) $r['student_id']] = ($perStudent[(int) $r['student_id']] ?? 0) + 1; }
        foreach ($perStudent as $sid => $n) {
            log_student_activity($sid, 'reset_by_teacher', "Direset massal oleh {$user['full_name']}: {$n} percobaan dihapus", null, (int) $exam['id']);
        }
        flash('success', "{$count} percobaan dari " . count($perStudent) . ' peserta berhasil direset.');
        redirect($back);
    }

    // ------------------------------------------------------------------
    // Utilitas laporan / Excel
    // ------------------------------------------------------------------
    private function requireReportRole(array $user): void
    {
        if ($user['role_name'] === 'proctor') {
            http_response_code(403);
            exit('Pengawas tidak memiliki izin untuk ekspor laporan.');
        }
    }

    private function fileSlug(array $exam): string
    {
        $slug = trim((string) preg_replace('/[^A-Za-z0-9]+/', '-', (string) $exam['title']), '-');
        return substr($slug !== '' ? $slug : 'ujian', 0, 40);
    }

    private function fmtNum($v, int $dec = 2): string
    {
        return $v === null ? '-' : number_format((float) $v, $dec, ',', '.');
    }

    /** Kop sekolah sebagai baris teks di atas sheet. Mengembalikan baris berikutnya yang kosong. */
    private function xlsxKop(XlsxWriter $x, int $sheet, int $cols, string $docTitle, array $infoLines = []): void
    {
        foreach (kop_lines() as [$text, $cls]) {
            $r = $x->addRow($sheet, [$text], in_array($cls, ['kop-school', 'kop-l1', 'kop-l2'], true) ? 'title' : 'bold');
            $x->mergeRange($sheet, $r, 1, $r, max(1, $cols));
        }
        $x->addRow($sheet, []);
        $r = $x->addRow($sheet, [$docTitle], 'title');
        $x->mergeRange($sheet, $r, 1, $r, max(1, $cols));
        foreach ($infoLines as $line) {
            $r = $x->addRow($sheet, [$line], 'normal');
            $x->mergeRange($sheet, $r, 1, $r, max(1, $cols));
        }
        $x->addRow($sheet, []);
    }

    private function examInfoLines(array $exam): array
    {
        $subject = $this->subjectOf($exam);
        $lines = [
            'Ujian: ' . $exam['title'],
            'Mata Pelajaran: ' . $subject['name'] . ' | Kategori: ' . $exam['category'] . ' | Semester: ' . $exam['semester'],
        ];
        $classes = $this->classNames($exam);
        if ($classes) $lines[] = 'Kelas: ' . implode(', ', $classes);
        return $lines;
    }

    private function sheetParticipants(XlsxWriter $x, array $exam, array $rows): void
    {
        $s = $x->addSheet('Peserta');
        $headers = ['No', 'NIS', 'Nama', 'Kelas', 'Status', 'Percobaan', 'Soal Terjawab', 'Total Soal', 'Pelanggaran', 'Nilai Resmi', 'IP Terakhir', 'Terakhir Aktif (WIB)', 'Lokasi GPS (Lat, Lng)', 'Akurasi (m)', 'Tautan Peta'];
        $this->xlsxKop($x, $s, count($headers), 'DAFTAR PESERTA & AKTIVITAS UJIAN', $this->examInfoLines($exam));
        $x->addRow($s, $headers, 'header');
        $x->freezeRows($s, $x->nextRow($s) - 1);
        foreach ($rows as $i => $st) {
            $latest = $st['latest'];
            $x->addRow($s, [
                ['v' => $i + 1, 's' => 'int'], $st['nis'], $st['name'], $st['class_name'],
                self::statusLabel($st['status']) . ($st['online'] ? ' (online)' : ''),
                ['v' => $st['attempts'], 's' => 'int'], ['v' => $st['answered'], 's' => 'int'], ['v' => $st['total_q'], 's' => 'int'],
                ['v' => $st['violations'], 's' => 'int'],
                $st['official'] ? ['v' => (float) $st['official']['percentage'], 's' => 'num'] : ['v' => '-', 's' => 'center'],
                $latest ? (string) $latest['ip_address'] : '', $latest ? local_dt($latest['last_seen_at'], 'd-m-Y H:i:s') : '',
                $st['gps'] ? gps_label($st['gps']['lat'], $st['gps']['lng']) : ($st['gps_denied'] ? 'Izin lokasi ditolak' : ''),
                ($st['gps'] && $st['gps']['accuracy'] !== null) ? ['v' => round($st['gps']['accuracy']), 's' => 'int'] : '',
                $st['gps'] ? gps_maps_url($st['gps']['lat'], $st['gps']['lng']) : '',
            ], 'cell');
        }
        $x->setWidths($s, [6, 14, 30, 12, 20, 11, 13, 10, 12, 12, 18, 20, 24, 12, 48]);
    }

    private function sheetActivity(XlsxWriter $x, array $exam, array $data): void
    {
        $s = $x->addSheet('Log Aktivitas');
        $headers = ['No', 'Waktu (WIB)', 'Nama', 'Kelas', 'Jenis', 'Aktivitas', 'Keterangan', 'IP'];
        $this->xlsxKop($x, $s, count($headers), 'LOG AKTIVITAS PESERTA', $this->examInfoLines($exam));
        $x->addRow($s, $headers, 'header');
        $x->freezeRows($s, $x->nextRow($s) - 1);
        $log = $this->activityLog($exam, array_map(fn ($st) => $st['user_id'], $data['students']), null, 2000);
        foreach (array_reverse($log) as $i => $item) {
            $x->addRow($s, [
                ['v' => $i + 1, 's' => 'int'], local_dt($item['at'], 'd-m-Y H:i:s'), $item['name'], $item['class_name'],
                $item['kind'] === 'pelanggaran' ? 'Pelanggaran' : 'Aktivitas', $item['label'], $item['detail'], $item['ip'],
            ], 'cell');
        }
        $x->setWidths($s, [6, 20, 30, 12, 13, 24, 50, 18]);
    }

    private function sheetScores(XlsxWriter $x, array $exam, array $data): void
    {
        $s = $x->addSheet('Rekap Nilai');
        $headers = ['No', 'NIS', 'Nama', 'Kelas', 'Percobaan Resmi', 'Benar', 'Salah', 'Kosong', 'Skor', 'Nilai', 'Keterangan', 'Mulai (WIB)', 'Selesai (WIB)', 'Durasi (menit)', 'Pelanggaran', 'Lokasi GPS (Lat, Lng)', 'Tautan Peta'];
        $this->xlsxKop($x, $s, count($headers), 'REKAPITULASI NILAI UJIAN', array_merge($this->examInfoLines($exam), ['KKM: ' . $this->fmtNum($exam['kkm'], 0)]));
        $x->addRow($s, $headers, 'header');
        $x->freezeRows($s, $x->nextRow($s) - 1);
        $scores = [];
        foreach ($data['students'] as $i => $st) {
            $off = $st['official'];
            if ($off) {
                $pct = (float) $off['percentage'];
                $scores[] = $pct;
                $pass = $pct >= (float) $exam['kkm'];
                $dur = $off['submitted_at'] ? round(dt_diff_seconds((string) $off['started_at'], (string) $off['submitted_at']) / 60, 1) : null;
                $x->addRow($s, [
                    ['v' => $i + 1, 's' => 'int'], $st['nis'], $st['name'], $st['class_name'], ['v' => (int) $off['attempt_number'], 's' => 'int'],
                    ['v' => (int) $off['correct_count'], 's' => 'int'], ['v' => (int) $off['wrong_count'], 's' => 'int'], ['v' => (int) $off['blank_count'], 's' => 'int'],
                    ['v' => (float) $off['score'], 's' => 'num'], ['v' => $pct, 's' => 'num'],
                    ['v' => $pass ? 'Lulus' : 'Belum Lulus', 's' => $pass ? 'pass' : 'fail'],
                    local_dt($off['started_at'], 'd-m-Y H:i'), local_dt($off['submitted_at'], 'd-m-Y H:i'),
                    $dur === null ? '' : ['v' => (float) $dur, 's' => 'num'], ['v' => (int) $off['violation_count'], 's' => 'int'],
                    $st['gps'] ? gps_label($st['gps']['lat'], $st['gps']['lng']) : '', $st['gps'] ? gps_maps_url($st['gps']['lat'], $st['gps']['lng']) : '',
                ], 'cell');
            } else {
                $x->addRow($s, [
                    ['v' => $i + 1, 's' => 'int'], $st['nis'], $st['name'], $st['class_name'], '-', '-', '-', '-', '-', '-',
                    self::statusLabel($st['status']), '', '', '', ['v' => $st['violations'], 's' => 'int'],
                    $st['gps'] ? gps_label($st['gps']['lat'], $st['gps']['lng']) : '', $st['gps'] ? gps_maps_url($st['gps']['lat'], $st['gps']['lng']) : '',
                ], 'cell');
            }
        }
        $x->addRow($s, []);
        $n = count($scores);
        $summary = [
            'Jumlah peserta terdaftar' => (string) count($data['students']),
            'Sudah mengumpulkan' => (string) $n,
            'Rata-rata nilai' => $n ? $this->fmtNum(array_sum($scores) / $n) : '-',
            'Nilai tertinggi' => $n ? $this->fmtNum(max($scores)) : '-',
            'Nilai terendah' => $n ? $this->fmtNum(min($scores)) : '-',
            'Lulus (>= KKM)' => $n ? (string) count(array_filter($scores, fn ($v) => $v >= (float) $exam['kkm'])) : '-',
        ];
        foreach ($summary as $label => $value) {
            $x->addRow($s, ['', '', ['v' => $label, 's' => 'bold'], ['v' => $value, 's' => 'bold']]);
        }
        $x->setWidths($s, [6, 14, 30, 12, 11, 8, 8, 8, 9, 9, 14, 17, 17, 10, 12, 24, 48]);
    }

    /** Nilai setiap percobaan (bukan hanya percobaan resmi). */
    private function sheetAttempts(XlsxWriter $x, array $exam, array $students): void
    {
        $s = $x->addSheet('Semua Percobaan');
        $headers = ['No', 'NIS', 'Nama', 'Kelas', 'Percobaan', 'Status', 'Benar', 'Salah', 'Kosong', 'Skor', 'Nilai', 'Keterangan', 'Mulai (WIB)', 'Selesai (WIB)', 'Durasi (menit)', 'Pelanggaran', 'Resmi'];
        $this->xlsxKop($x, $s, count($headers), 'NILAI SETIAP PERCOBAAN UJIAN', $this->examInfoLines($exam));
        $x->addRow($s, $headers, 'header');
        $x->freezeRows($s, $x->nextRow($s) - 1);
        $n = 0;
        foreach ($students as $st) {
            foreach ($st['sessions'] as $sess) {
                $n++;
                $done = $sess['submitted_at'] !== null;
                $pct = (float) $sess['percentage'];
                $pass = $pct >= (float) $exam['kkm'];
                $dur = $done ? round(dt_diff_seconds((string) $sess['started_at'], (string) $sess['submitted_at']) / 60, 1) : null;
                $isOfficial = $st['official'] && (int) $st['official']['id'] === (int) $sess['id'];
                $x->addRow($s, [
                    ['v' => $n, 's' => 'int'], $st['nis'], $st['name'], $st['class_name'], ['v' => (int) $sess['attempt_number'], 's' => 'int'], (string) $sess['status'],
                    ['v' => (int) $sess['correct_count'], 's' => 'int'], ['v' => (int) $sess['wrong_count'], 's' => 'int'], ['v' => (int) $sess['blank_count'], 's' => 'int'],
                    ['v' => (float) $sess['score'], 's' => 'num'], ['v' => $pct, 's' => 'num'],
                    $done ? ['v' => $pass ? 'Lulus' : 'Belum Lulus', 's' => $pass ? 'pass' : 'fail'] : '',
                    local_dt($sess['started_at'], 'd-m-Y H:i'), $done ? local_dt($sess['submitted_at'], 'd-m-Y H:i') : '',
                    $dur === null ? '' : ['v' => (float) $dur, 's' => 'num'], ['v' => (int) $sess['violation_count'], 's' => 'int'], $isOfficial ? 'Ya' : '',
                ], 'cell');
            }
        }
        $x->setWidths($s, [6, 14, 30, 12, 10, 14, 8, 8, 8, 9, 9, 14, 17, 17, 10, 12, 8]);
    }

    /** Riwayat lokasi GPS peserta selama ujian (login, mulai ujian, dan pembaruan berkala). */
    private function sheetGps(XlsxWriter $x, array $exam, array $students): void
    {
        $s = $x->addSheet('Lokasi GPS');
        $headers = ['No', 'NIS', 'Nama', 'Kelas', 'Percobaan', 'Waktu (WIB)', 'Sumber', 'Latitude', 'Longitude', 'Akurasi (m)', 'Tautan Peta'];
        $this->xlsxKop($x, $s, count($headers), 'RIWAYAT LOKASI GPS PESERTA', $this->examInfoLines($exam));
        $x->addRow($s, $headers, 'header');
        $x->freezeRows($s, $x->nextRow($s) - 1);
        $allowed = array_flip(array_map(fn ($st) => (int) $st['user_id'], $students));
        $n = 0;
        foreach ($this->gpsLogs($exam) as $g) {
            if (!isset($allowed[(int) $g['student_id']])) continue;
            $n++;
            $x->addRow($s, [
                ['v' => $n, 's' => 'int'], (string) $g['nis'], $g['full_name'], (string) $g['class_name'], ['v' => (int) $g['attempt_number'], 's' => 'int'],
                local_dt($g['created_at'], 'd-m-Y H:i:s'), self::gpsSourceLabel((string) $g['source']),
                ['v' => (float) $g['lat'], 's' => 'normal'], ['v' => (float) $g['lng'], 's' => 'normal'],
                $g['accuracy'] !== null ? ['v' => round((float) $g['accuracy']), 's' => 'int'] : '', gps_maps_url($g['lat'], $g['lng']),
            ], 'cell');
        }
        if ($n === 0) $x->addRow($s, ['', '', 'Belum ada lokasi GPS yang tersimpan untuk ujian ini.'], 'note');
        $x->setWidths($s, [6, 14, 30, 12, 10, 20, 14, 13, 13, 12, 48]);
    }

    /** Teks kunci jawaban ringkas untuk sebuah soal (dipakai kisi-kisi, analisis, ekspor). */
    public static function answerKeyText(array $q): string
    {
        $type = (string) $q['question_type'];
        $options = $q['options'] ?? [];
        if (in_array($type, ['single_choice', 'multiple_choice', 'true_false'], true)) {
            $labels = [];
            foreach ($options as $o) {
                if ($o['is_correct']) $labels[] = (string) $o['label'];
            }
            return implode(', ', $labels);
        }
        $key = json_loads($q['answer_key'] ?? null, null);
        if ($type === 'short_answer') {
            return is_array($key) ? implode(' / ', array_map('strval', $key)) : (string) $key;
        }
        if ($type === 'category' && is_array($key)) {
            $parts = [];
            foreach (category_statements($options) as $n => $o) {
                $label = strtoupper((string) $o['label']);
                if (!isset($key[$label])) continue;
                $parts[] = ($n + 1) . ' → ' . $key[$label];
            }
            return implode('; ', $parts);
        }
        if ($type === 'matching' && is_array($key)) {
            $parts = [];
            foreach ($options as $o) {
                $label = strtoupper((string) $o['label']);
                if (trim((string) $o['text']) === '' || !isset($key[$label])) continue;
                $parts[] = $label . ' → ' . $key[$label];
            }
            return implode('; ', $parts);
        }
        return $type === 'essay' ? '(dinilai manual)' : '';
    }

    /** Sebaran jawaban per soal dalam satu teks (Excel & cetak). */
    public static function distributionText(array $q): string
    {
        $st = $q['stats'];
        $type = (string) $q['question_type'];
        $base = max(1, (int) $st['presented']);
        $parts = [];
        if (in_array($type, ['single_choice', 'multiple_choice', 'true_false'], true)) {
            foreach ($q['options'] as $o) {
                $label = strtoupper((string) $o['label']);
                $c = (int) ($st['option_counts'][$label] ?? 0);
                $parts[] = $label . ($o['is_correct'] ? '*' : '') . ': ' . $c . ' (' . round($c / $base * 100) . '%)';
            }
            $parts[] = 'Kosong: ' . (int) $st['blank'];
        } elseif ($type === 'matching' || $type === 'category') {
            foreach ($st['pair_stats'] as $label => $ps) {
                $den = max(1, (int) $st['presented']);
                $parts[] = $label . ': ' . round($ps['correct'] / $den * 100) . '% benar';
            }
        } elseif ($type === 'short_answer') {
            foreach ($st['top_wrong'] as $ans => $c) {
                $parts[] = '"' . $ans . '" x' . $c;
            }
            if (!$parts) $parts[] = 'Tidak ada jawaban salah';
        } elseif ($type === 'essay') {
            $parts[] = 'Rata-rata skor: ' . ($st['avg_score'] === null ? '-' : $st['avg_score']) . ' dari ' . $q['eff_weight'];
        }
        return implode(' | ', $parts);
    }

    private function sheetAnalysis(XlsxWriter $x, array $exam, array $an): void
    {
        $s = $x->addSheet('Analisis Soal');
        $headers = ['No', 'Materi', 'Bentuk', 'Soal', 'Kunci', 'Bobot', 'Disajikan', 'Benar', 'Salah/Sebagian', 'Kosong', 'p (Kesukaran)', 'Kategori', 'D (Daya Pembeda)', 'Kategori', 'Rekomendasi', 'Sebaran Jawaban'];
        $this->xlsxKop($x, $s, count($headers), 'ANALISIS BUTIR SOAL', $this->examInfoLines($exam));
        $sm = $an['summary'];
        foreach ([
            'Jumlah peserta dianalisis: ' . $sm['n'] . ' | Rata-rata nilai: ' . $this->fmtNum($sm['mean']) . ' | Simpangan baku: ' . $this->fmtNum($sm['sd']),
            'Reliabilitas (Cronbach alpha): ' . $this->fmtNum($sm['alpha'], 3) . ' | Rata-rata tingkat kesukaran: ' . $this->fmtNum($sm['avg_p'], 2),
            'Kelompok atas/bawah: ' . $an['group_size'] . ' siswa (27%). p = rata-rata skor/bobot; D = p kelompok atas - p kelompok bawah. * = kunci jawaban.',
        ] as $line) {
            $r = $x->addRow($s, [$line], 'note');
            $x->mergeRange($s, $r, 1, $r, count($headers));
        }
        $x->addRow($s, []);
        $x->addRow($s, $headers, 'header');
        $x->freezeRows($s, $x->nextRow($s) - 1);
        foreach ($an['questions'] as $q) {
            $st = $q['stats'];
            $x->addRow($s, [
                ['v' => (int) $q['number'], 's' => 'int'], (string) $q['material'], question_type_label((string) $q['question_type']),
                mb_strimwidth(trim(preg_replace('/\s+/', ' ', RichText::plain((string) $q['text']))), 0, 160, '...'),
                self::answerKeyText($q), ['v' => (float) $q['eff_weight'], 's' => 'center'],
                ['v' => (int) $st['presented'], 's' => 'int'], ['v' => (int) $st['correct'], 's' => 'int'],
                ['v' => (int) $st['wrong'] + (int) $st['partial'], 's' => 'int'], ['v' => (int) $st['blank'], 's' => 'int'],
                $st['p'] === null ? '-' : ['v' => round($st['p'], 3), 's' => 'num'], $st['p_label'],
                $st['d'] === null ? '-' : ['v' => round($st['d'], 3), 's' => 'num'], $st['d_label'],
                $st['recommendation'], self::distributionText($q),
            ], 'cell');
        }
        $x->setWidths($s, [5, 22, 14, 50, 16, 8, 10, 8, 12, 8, 12, 11, 14, 12, 24, 60]);
    }

    private function sheetMatrix(XlsxWriter $x, array $exam, array $an): void
    {
        $s = $x->addSheet('Matriks Jawaban');
        $headers = ['No', 'NIS', 'Nama', 'Kelas'];
        foreach ($an['questions'] as $q) $headers[] = 'S' . $q['number'];
        $headers[] = 'Jumlah Skor';
        $headers[] = 'Nilai';
        $this->xlsxKop($x, $s, min(count($headers), 12), 'MATRIKS JAWABAN PESERTA (1 = benar, 0 = salah/kosong, - = tidak disajikan)', $this->examInfoLines($exam));
        $x->addRow($s, $headers, 'header');
        $x->freezeRows($s, $x->nextRow($s) - 1);
        $colSum = array_fill(0, count($an['questions']), 0.0);
        foreach ($an['sessions'] as $i => $ses) {
            $sid = (int) $ses['id'];
            $row = [['v' => $i + 1, 's' => 'int'], (string) $ses['nis'], (string) $ses['full_name'], (string) $ses['class_name']];
            $total = 0.0;
            foreach ($an['questions'] as $qi => $q) {
                $ratio = $an['matrix'][$sid][(int) $q['id']] ?? null;
                if ($ratio === null) {
                    $row[] = ['v' => '-', 's' => 'center'];
                } else {
                    $row[] = ['v' => $ratio >= 0.999 ? 1 : ($ratio <= 0 ? 0 : round($ratio, 2)), 's' => 'center'];
                    $total += $ratio;
                    $colSum[$qi] += $ratio;
                }
            }
            $row[] = ['v' => round($total, 2), 's' => 'num'];
            $row[] = ['v' => (float) $ses['percentage'], 's' => 'num'];
            $x->addRow($s, $row, 'cell');
        }
        $foot = ['', '', ['v' => 'Jumlah benar', 's' => 'bold'], ''];
        foreach ($colSum as $v) $foot[] = ['v' => round($v, 2), 's' => 'center'];
        $x->addRow($s, $foot, 'bold');
        $widths = [5, 13, 28, 11];
        foreach ($an['questions'] as $q) $widths[] = 5;
        $widths[] = 12;
        $widths[] = 9;
        $x->setWidths($s, $widths);
    }

    // ------------------------------------------------------------------
    // Analisis soal & jawaban (HTML) + ekspor Excel
    // ------------------------------------------------------------------
    public function analysis(string $id): void
    {
        $user = Auth::requireRole('teacher', 'administrator');
        $exam = $this->examFor((int) $id, $user);
        Scoring::finalizeOverdueSessions();
        $an = Analysis::analyze($exam);
        if (($_GET['format'] ?? '') === 'xlsx') {
            $x = new XlsxWriter();
            $this->sheetAnalysis($x, $exam, $an);
            $this->sheetMatrix($x, $exam, $an);
            $x->download('analisis-soal-' . $this->fileSlug($exam) . '.xlsx');
        }
        View::render('tools/analysis', [
            'title' => 'Analisis Soal', 'exam' => $exam, 'an' => $an, 'subject' => $this->subjectOf($exam),
        ], 'print_layout');
    }

    /** Analisis hasil ujian (sebaran nilai, kelas, materi, peringkat, remedial). */
    public function resultAnalysis(string $id): void
    {
        $user = Auth::requireRole('teacher', 'administrator');
        $exam = $this->examFor((int) $id, $user);
        Scoring::finalizeOverdueSessions();
        $an = Analysis::analyze($exam);
        $rs = Analysis::results($an);
        if (($_GET['format'] ?? '') === 'xlsx') {
            $x = new XlsxWriter();
            $this->sheetResults($x, $exam, $an, $rs);
            $x->download('analisis-hasil-' . $this->fileSlug($exam) . '.xlsx');
        }
        View::render('tools/results', [
            'title' => 'Analisis Hasil', 'exam' => $exam, 'an' => $an, 'rs' => $rs, 'subject' => $this->subjectOf($exam),
        ], 'print_layout');
    }

    private function sheetResults(XlsxWriter $x, array $exam, array $an, array $rs): void
    {
        $sm = $an['summary'];
        $s = $x->addSheet('Ringkasan');
        $this->xlsxKop($x, $s, 8, 'ANALISIS HASIL UJIAN', $this->examInfoLines($exam));
        foreach ([
            ['Peserta', ['v' => (int) $sm['n'], 's' => 'int']], ['Rata-rata', $this->fmtNum($sm['mean'])], ['Median', $this->fmtNum($sm['median'])],
            ['Simpangan baku', $this->fmtNum($sm['sd'])], ['Tertinggi', $this->fmtNum($sm['max'])], ['Terendah', $this->fmtNum($sm['min'])],
            ['KKM', $this->fmtNum($exam['kkm'], 0)], ['Tuntas', (int) $sm['pass_count'] . ' (' . $this->fmtNum($sm['pass_pct'], 0) . '%)'],
            ['Remedial', ['v' => count($rs['remedial']), 's' => 'int']], ['Rata-rata waktu pengerjaan (menit)', $this->fmtNum($rs['avg_minutes'], 0)],
        ] as $row) $x->addRow($s, $row, 'cell');
        $x->addRow($s, []);
        $x->addRow($s, ['Rentang nilai', 'Jumlah'], 'header');
        foreach ($rs['bins'] as $b) $x->addRow($s, [$b['label'], ['v' => (int) $b['count'], 's' => 'int']], 'cell');
        $x->addRow($s, []);
        $x->addRow($s, ['Predikat', 'Jumlah'], 'header');
        foreach ($rs['grades'] as $g => $c) $x->addRow($s, [$g, ['v' => (int) $c, 's' => 'int']], 'cell');
        $x->setWidths($s, [38, 18, 14, 14, 14, 14, 14, 14]);

        $s = $x->addSheet('Per Kelas');
        $x->addRow($s, ['Kelas', 'Peserta', 'Rata-rata', 'Tertinggi', 'Terendah', 'Tuntas', '% Tuntas'], 'header');
        foreach ($rs['classes'] as $c) $x->addRow($s, [$c['name'], ['v' => $c['n'], 's' => 'int'], ['v' => round($c['mean'], 2), 's' => 'num'], ['v' => round($c['max'], 2), 's' => 'num'], ['v' => round($c['min'], 2), 's' => 'num'], ['v' => $c['pass'], 's' => 'int'], ['v' => round($c['pass_pct'], 1), 's' => 'num']], 'cell');
        $x->setWidths($s, [18, 10, 12, 12, 12, 10, 10]);

        $s = $x->addSheet('Capaian');
        $x->addRow($s, ['Kelompok', 'Nama', 'Jumlah Soal', 'Capaian (%)', 'Kategori'], 'header');
        foreach ([['Materi', $rs['by_material']], ['Bagian', $rs['by_section']], ['Level', $rs['by_level']], ['Bentuk', $rs['by_type']]] as [$grp, $rows]) {
            foreach ($rows as $r) {
                $pc = $r['pct'];
                $x->addRow($s, [$grp, $r['label'], ['v' => $r['items'], 's' => 'int'], $pc === null ? '-' : ['v' => round($pc, 1), 's' => 'num'], $pc === null ? '-' : ($pc >= 75 ? 'Kuat' : ($pc >= 50 ? 'Cukup' : 'Perlu penguatan'))], 'cell');
            }
        }
        $x->setWidths($s, [12, 40, 12, 12, 18]);

        $s = $x->addSheet('Peringkat');
        $x->addRow($s, ['Rank', 'NIS', 'Nama', 'Kelas', 'Benar', 'Salah', 'Kosong', 'Waktu (menit)', 'Nilai', 'Status', 'Materi terlemah'], 'header');
        foreach ($rs['ranked'] as $i => $st) {
            $x->addRow($s, [['v' => $i + 1, 's' => 'int'], (string) $st['nis'], $st['name'], (string) $st['class'], ['v' => $st['correct'], 's' => 'int'], ['v' => $st['wrong'], 's' => 'int'], ['v' => $st['blank'], 's' => 'int'],
                $st['minutes'] === null ? '-' : ['v' => round($st['minutes']), 's' => 'int'], ['v' => round($st['score'], 2), 's' => 'num'],
                $st['score'] >= (float) $exam['kkm'] ? 'Tuntas' : 'Remedial',
                $st['weak'] ? implode('; ', array_map(fn ($m, $v) => $m . ' (' . round($v) . '%)', array_keys($st['weak']), $st['weak'])) : '-'], 'cell');
        }
        $x->setWidths($s, [6, 13, 30, 11, 8, 8, 8, 13, 9, 11, 50]);
    }

    public function exportXlsx(string $id): void
    {
        $user = Auth::requireRole('teacher', 'administrator');
        $exam = $this->examFor((int) $id, $user);
        Scoring::finalizeOverdueSessions();
        $what = trim((string) ($_GET['what'] ?? 'semua'));
        $data = $this->participantData($exam);
        // Opsional: ?class_id=ID untuk mengekspor satu kelas saja
        $classFilter = (int) ($_GET['class_id'] ?? 0);
        if ($classFilter > 0) {
            $data['students'] = array_values(array_filter($data['students'], fn ($st) => (int) $st['class_id'] === $classFilter));
        }
        $x = new XlsxWriter();
        if (in_array($what, ['semua', 'nilai'], true)) {
            $this->sheetScores($x, $exam, $data);
            $this->sheetAttempts($x, $exam, $data['students']);
        }
        if (in_array($what, ['semua', 'peserta'], true)) {
            $this->sheetParticipants($x, $exam, $data['students']);
            $this->sheetActivity($x, $exam, $data);
        }
        if (in_array($what, ['semua', 'peserta', 'lokasi'], true)) {
            $this->sheetGps($x, $exam, $data['students']);
        }
        if (in_array($what, ['semua', 'analisis'], true)) {
            $an = Analysis::analyze($exam);
            $this->sheetAnalysis($x, $exam, $an);
            $this->sheetMatrix($x, $exam, $an);
        }
        if (in_array($what, ['semua', 'kisi'], true)) {
            $this->sheetBlueprint($x, $exam);
        }
        $suffix = $what === 'semua' ? 'lengkap' : $what;
        $x->download('laporan-' . $suffix . '-' . $this->fileSlug($exam) . '.xlsx');
    }

    // ------------------------------------------------------------------
    // Kisi-kisi soal
    // ------------------------------------------------------------------
    private function blueprintData(array $exam): array
    {
        $questions = Analysis::examQuestions((int) $exam['id']);
        $groups = [];
        foreach ($questions as $q) {
            $material = trim((string) $q['material']) !== '' ? trim((string) $q['material']) : 'Tanpa materi';
            $indicator = trim((string) ($q['indicator'] ?? ''));
            $auto = false;
            if ($indicator === '') {
                $indicator = 'Peserta didik mampu mengerjakan soal ' . mb_strtolower(question_type_label((string) $q['question_type'])) . ' pada materi ' . $material;
                $auto = true;
            }
            $level = trim((string) ($q['cognitive_level'] ?? ''));
            $type = (string) $q['question_type'];
            $key = mb_strtolower($material . '|' . $indicator . '|' . $level . '|' . $type);
            if (!isset($groups[$key])) {
                $groups[$key] = ['material' => $material, 'indicator' => $indicator, 'auto' => $auto, 'level' => $level, 'type' => $type, 'numbers' => [], 'weight' => 0.0];
            }
            $groups[$key]['numbers'][] = (int) $q['number'];
            $groups[$key]['weight'] += (float) $q['eff_weight'];
        }
        $rows = array_values($groups);
        usort($rows, fn ($a, $b) => [$a['material'], min($a['numbers'])] <=> [$b['material'], min($b['numbers'])]);

        $byType = [];
        $byLevel = [];
        $byDiff = [];
        $totalWeight = 0.0;
        foreach ($questions as $q) {
            $t = question_type_label((string) $q['question_type']);
            $byType[$t] = ($byType[$t] ?? 0) + 1;
            $lv = trim((string) ($q['cognitive_level'] ?? '')) ?: 'Belum diisi';
            $byLevel[$lv] = ($byLevel[$lv] ?? 0) + 1;
            $df = ucfirst((string) $q['difficulty']);
            $byDiff[$df] = ($byDiff[$df] ?? 0) + 1;
            $totalWeight += (float) $q['eff_weight'];
        }
        ksort($byLevel);
        return ['questions' => $questions, 'rows' => $rows, 'by_type' => $byType, 'by_level' => $byLevel, 'by_diff' => $byDiff, 'total_weight' => $totalWeight];
    }

    /** Rentang nomor: [1,2,3,5] => "1-3, 5" */
    public static function numberRanges(array $numbers): string
    {
        sort($numbers);
        $out = [];
        $start = $prev = null;
        foreach ($numbers as $n) {
            if ($start === null) { $start = $prev = $n; continue; }
            if ($n === $prev + 1) { $prev = $n; continue; }
            $out[] = $start === $prev ? (string) $start : $start . '-' . $prev;
            $start = $prev = $n;
        }
        if ($start !== null) $out[] = $start === $prev ? (string) $start : $start . '-' . $prev;
        return implode(', ', $out);
    }

    private function sheetBlueprint(XlsxWriter $x, array $exam): void
    {
        $bp = $this->blueprintData($exam);
        $s = $x->addSheet('Kisi-kisi');
        $headers = ['No', 'Materi / Kompetensi', 'Indikator Soal', 'Level Kognitif', 'Bentuk Soal', 'No. Soal', 'Jumlah Soal', 'Bobot'];
        $this->xlsxKop($x, $s, count($headers), 'KISI-KISI PENULISAN SOAL', $this->examInfoLines($exam));
        $x->addRow($s, $headers, 'header');
        foreach ($bp['rows'] as $i => $row) {
            $x->addRow($s, [
                ['v' => $i + 1, 's' => 'int'], $row['material'], $row['indicator'], $row['level'] ?: '-',
                question_type_label($row['type']), self::numberRanges($row['numbers']), ['v' => count($row['numbers']), 's' => 'int'],
                ['v' => $row['weight'], 's' => 'center'],
            ], 'cell');
        }
        $x->addRow($s, ['', '', '', '', ['v' => 'Total', 's' => 'bold'], '', ['v' => count($bp['questions']), 's' => 'int'], ['v' => $bp['total_weight'], 's' => 'center']], 'bold');
        $x->setWidths($s, [5, 28, 55, 14, 16, 14, 12, 9]);

        $k = $x->addSheet('Kunci Jawaban');
        $this->xlsxKop($x, $k, 4, 'KUNCI JAWABAN', $this->examInfoLines($exam));
        $x->addRow($k, ['No', 'Bentuk Soal', 'Kunci', 'Bobot'], 'header');
        foreach ($bp['questions'] as $q) {
            $x->addRow($k, [['v' => (int) $q['number'], 's' => 'int'], question_type_label((string) $q['question_type']), self::answerKeyText($q), ['v' => (float) $q['eff_weight'], 's' => 'center']], 'cell');
        }
        $x->setWidths($k, [6, 18, 70, 9]);
    }

    public function blueprint(string $id): void
    {
        $user = Auth::requireRole('teacher', 'administrator');
        $exam = $this->examFor((int) $id, $user);
        if (($_GET['format'] ?? '') === 'xlsx') {
            $x = new XlsxWriter();
            $this->sheetBlueprint($x, $exam);
            $x->download('kisi-kisi-' . $this->fileSlug($exam) . '.xlsx');
        }
        $teacher = $this->teacherOf($exam);
        View::render('tools/blueprint', [
            'title' => 'Kisi-kisi Soal', 'exam' => $exam, 'bp' => $this->blueprintData($exam), 'subject' => $this->subjectOf($exam),
            'teacher' => $teacher, 'year' => $this->yearLabel($exam), 'classes' => $this->classNames($exam),
            'show_key' => ($_GET['kunci'] ?? '') === '1', 'settings' => school_settings(),
        ], 'print_layout');
    }

    // ------------------------------------------------------------------
    // Daftar hadir & berita acara
    // ------------------------------------------------------------------
    private function eventDefaults(array $exam, array $user): array
    {
        return [
            'room' => '', 'session_label' => '', 'exam_date' => local_date_ymd($exam['start_at'] ?? null),
            'time_start' => !empty($exam['start_at']) ? local_dt($exam['start_at'], 'H:i') : '',
            'time_end' => !empty($exam['end_at']) ? local_dt($exam['end_at'], 'H:i') : '',
            'proctor1_name' => in_array($user['role_name'], ['proctor', 'teacher'], true) ? (string) $user['full_name'] : '',
            'proctor1_nip' => '', 'proctor2_name' => '', 'proctor2_nip' => '',
            'notes' => 'Ujian berjalan dengan tertib dan lancar.',
        ];
    }

    private function eventReport(array $exam, int $classId, array $user): array
    {
        $row = Database::one('SELECT * FROM exam_event_reports WHERE exam_id = :eid AND class_id = :cid', ['eid' => $exam['id'], 'cid' => $classId]);
        $defaults = $this->eventDefaults($exam, $user);
        if (!$row) {
            return $defaults + ['saved' => false];
        }
        foreach ($defaults as $k => $v) {
            if ($row[$k] === null || $row[$k] === '') {
                if (in_array($k, ['notes'], true)) continue; // catatan kosong disengaja
                $row[$k] = $v;
            }
        }
        $row['saved'] = true;
        return $row;
    }

    private function attendanceGroups(array $exam, array $data, int $classFilter, array $user): array
    {
        $groups = [];
        foreach ($data['students'] as $st) {
            $cid = $st['class_id'];
            if ($classFilter && $cid !== $classFilter) continue;
            if (!isset($groups[$cid])) {
                $groups[$cid] = ['class_id' => $cid, 'class_name' => $st['class_name'] ?: 'Tanpa kelas', 'students' => [], 'report' => $this->eventReport($exam, $cid, $user)];
            }
            $st['attended'] = !empty($st['sessions']);
            $groups[$cid]['students'][] = $st;
        }
        uasort($groups, fn ($a, $b) => strcmp($a['class_name'], $b['class_name']));
        return array_values($groups);
    }

    public function attendance(string $id): void
    {
        $user = Auth::requireRole('teacher', 'administrator', 'proctor');
        $exam = $this->examFor((int) $id, $user);
        Scoring::finalizeOverdueSessions();
        $data = $this->participantData($exam);
        $classFilter = (int) ($_GET['class_id'] ?? 0);
        $auto = ($_GET['auto'] ?? '1') !== '0';
        $groups = $this->attendanceGroups($exam, $data, $classFilter, $user);

        if (($_GET['format'] ?? '') === 'xlsx') {
            $x = new XlsxWriter();
            $s = $x->addSheet('Daftar Hadir');
            $headers = ['No', 'NIS', 'Nama', 'L/P', 'Kelas', 'Kehadiran', 'Tanda Tangan'];
            $this->xlsxKop($x, $s, count($headers), 'DAFTAR HADIR PESERTA UJIAN', $this->examInfoLines($exam));
            $x->addRow($s, $headers, 'header');
            foreach ($groups as $g) {
                $n = 0;
                foreach ($g['students'] as $st) {
                    $n++;
                    $x->addRow($s, [['v' => $n, 's' => 'int'], $st['nis'], $st['name'], $st['gender'] ? strtoupper(substr($st['gender'], 0, 1)) : '', $g['class_name'],
                        $auto ? ($st['attended'] ? 'Hadir' : 'Tidak hadir') : '', ''], 'cell');
                }
            }
            $x->setWidths($s, [5, 14, 32, 6, 12, 14, 24]);
            $x->download('daftar-hadir-' . $this->fileSlug($exam) . '.xlsx');
        }

        $classOptions = [];
        foreach ($data['students'] as $st) {
            if ($st['class_id']) $classOptions[$st['class_id']] = $st['class_name'];
        }
        asort($classOptions);
        View::render('tools/attendance', [
            'title' => 'Daftar Hadir', 'exam' => $exam, 'groups' => $groups, 'subject' => $this->subjectOf($exam),
            'class_options' => $classOptions, 'class_filter' => $classFilter, 'auto' => $auto, 'settings' => school_settings(),
        ], 'print_layout');
    }


    // ------------------------------------------------------------------
    // Administrasi ujian & daftar siswa yang belum ujian
    // ------------------------------------------------------------------
    /** Ujian yang boleh dilihat pengguna, disaring mapel/kelas/ujian. */
    private function visibleExams(array $user, int $subjectId, int $classId, int $examId, int $limit = 60): array
    {
        $where = [];
        $params = [];
        if ($user['role_name'] === 'teacher') { $where[] = 'e.teacher_id = :tid'; $params['tid'] = $user['id']; }
        if ($subjectId > 0) { $where[] = 'e.subject_id = :sid'; $params['sid'] = $subjectId; }
        if ($classId > 0) { $where[] = 'e.id IN (SELECT exam_id FROM exam_classes WHERE class_id = :cid)'; $params['cid'] = $classId; }
        if ($examId > 0) { $where[] = 'e.id = :eid'; $params['eid'] = $examId; }
        return Database::all(
            'SELECT e.*, s.name AS subject_name, (SELECT GROUP_CONCAT(c.name ORDER BY c.name SEPARATOR ", ") FROM exam_classes ec JOIN classes c ON c.id = ec.class_id WHERE ec.exam_id = e.id) AS class_names
             FROM exams e JOIN subjects s ON s.id = e.subject_id' . ($where ? ' WHERE ' . implode(' AND ', $where) : '')
            . ' ORDER BY e.created_at DESC LIMIT ' . (int) $limit,
            $params
        );
    }

    private function filterSources(array $user): array
    {
        $subjects = Database::all('SELECT id, name FROM subjects WHERE active = 1' . ($user['role_name'] === 'teacher' ? ' AND teacher_id = :t' : '') . ' ORDER BY name', $user['role_name'] === 'teacher' ? ['t' => $user['id']] : []);
        $classes = Database::all('SELECT id, name FROM classes WHERE active = 1 ORDER BY name');
        return [$subjects, $classes];
    }

    /** Menu Administrasi Ujian: pintasan Daftar Hadir, Berita Acara, Kartu, dan Belum Ujian untuk tiap ujian. */
    public function administration(): void
    {
        $user = Auth::requireRole('teacher', 'administrator', 'proctor');
        $subjectId = (int) ($_GET['subject_id'] ?? 0);
        $classId = (int) ($_GET['class_id'] ?? 0);
        [$subjects, $classes] = $this->filterSources($user);
        View::render('tools/administration', [
            'title' => 'Administrasi Ujian', 'exams' => $this->visibleExams($user, $subjectId, $classId, 0),
            'subjects' => $subjects, 'classes' => $classes, 'subject_id' => $subjectId, 'class_id' => $classId,
            'is_proctor' => $user['role_name'] === 'proctor',
        ]);
    }

    /** Siswa yang belum mengikuti ujian, per mapel/kelas/ujian, dikelompokkan per kelas. Cetak berkop & Excel. */
    public function notTaken(): void
    {
        $user = Auth::requireRole('teacher', 'administrator', 'proctor');
        Scoring::finalizeOverdueSessions();
        $subjectId = (int) ($_GET['subject_id'] ?? 0);
        $classId = (int) ($_GET['class_id'] ?? 0);
        $examId = (int) ($_GET['exam_id'] ?? 0);
        $scope = ($_GET['scope'] ?? 'belum') === 'belum_selesai' ? 'belum_selesai' : 'belum';
        [$subjects, $classes] = $this->filterSources($user);
        $examList = $this->visibleExams($user, $subjectId, $classId, 0, 100);

        $blocks = [];
        foreach ($this->visibleExams($user, $subjectId, $classId, $examId, $examId ? 1 : 30) as $exam) {
            $data = $this->participantData($exam);
            $registered = 0;
            $done = 0;
            $groups = [];
            foreach ($data['students'] as $st) {
                if ($classId && $st['class_id'] !== $classId) continue;
                $registered++;
                $pending = $scope === 'belum' ? $st['status'] === 'belum' : $st['status'] !== 'selesai';
                if (!$pending) { $done++; continue; }
                $groups[$st['class_name'] !== '' ? $st['class_name'] : 'Tanpa kelas'][] = $st;
            }
            ksort($groups, SORT_NATURAL | SORT_FLAG_CASE);
            $blocks[] = ['exam' => $exam, 'registered' => $registered, 'done' => $done, 'pending' => $registered - $done, 'groups' => $groups];
        }

        if (($_GET['format'] ?? '') === 'xlsx') {
            $x = new XlsxWriter();
            $s = $x->addSheet('Belum Ujian');
            $headers = ['No', 'NIS', 'Nama', 'L/P', 'Kelas', 'Mata Pelajaran', 'Ujian', 'Status', 'Keterangan'];
            $this->xlsxKop($x, $s, count($headers), 'DAFTAR SISWA YANG BELUM MENGIKUTI UJIAN', [
                $scope === 'belum' ? 'Cakupan: belum memulai ujian' : 'Cakupan: belum memulai atau belum menyelesaikan ujian',
                'Dicetak: ' . local_dt(utcnow(), 'd-m-Y H:i') . ' WIB',
            ]);
            $x->addRow($s, $headers, 'header');
            $x->freezeRows($s, $x->nextRow($s) - 1);
            foreach ($blocks as $b) {
                foreach ($b['groups'] as $cn => $list) {
                    $n = 0;
                    foreach ($list as $st) {
                        $n++;
                        $x->addRow($s, [['v' => $n, 's' => 'int'], $st['nis'], $st['name'], $st['gender'] ? strtoupper(substr($st['gender'], 0, 1)) : '', $cn,
                            $this->subjectOf($b['exam'])['name'], $b['exam']['title'], self::statusLabel($st['status']), ''], 'cell');
                    }
                }
            }
            $x->setWidths($s, [5, 14, 32, 6, 12, 24, 34, 14, 24]);
            $x->download('belum-ujian.xlsx');
        }

        View::render('tools/not_taken', [
            'title' => 'Siswa Belum Ujian', 'blocks' => $blocks, 'subjects' => $subjects, 'classes' => $classes, 'exam_list' => $examList,
            'subject_id' => $subjectId, 'class_id' => $classId, 'exam_id' => $examId, 'scope' => $scope, 'settings' => school_settings(),
        ], 'print_layout');
    }

    public function eventReportForm(string $id): void
    {
        $user = Auth::requireRole('teacher', 'administrator', 'proctor');
        $exam = $this->examFor((int) $id, $user);
        Scoring::finalizeOverdueSessions();
        $data = $this->participantData($exam);
        $classFilter = (int) ($_GET['class_id'] ?? 0);

        $classOptions = [];
        foreach ($data['students'] as $st) {
            if ($st['class_id']) $classOptions[$st['class_id']] = $st['class_name'];
        }
        asort($classOptions);
        if ($classFilter && !isset($classOptions[$classFilter])) $classFilter = 0;

        $scope = array_values(array_filter($data['students'], fn ($st) => !$classFilter || $st['class_id'] === $classFilter));
        $present = [];
        $absent = [];
        foreach ($scope as $st) {
            if (!empty($st['sessions'])) $present[] = $st; else $absent[] = $st;
        }
        $submitted = count(array_filter($present, fn ($st) => $st['official'] !== null));
        $report = $this->eventReport($exam, $classFilter, $user);
        if (($_GET['format'] ?? '') === 'xlsx') {
            $x = new XlsxWriter();
            $s = $x->addSheet('Berita Acara');
            $this->xlsxKop($x, $s, 5, 'BERITA ACARA PELAKSANAAN UJIAN', $this->examInfoLines($exam));
            $cn = $classFilter ? $classOptions[$classFilter] : implode(', ', $classOptions);
            foreach ([
                ['Hari / Tanggal', indo_date($report['exam_date'] ?? null)], ['Waktu', trim(($report['time_start'] ?? '') . (($report['time_end'] ?? '') ? ' - ' . $report['time_end'] : ''))],
                ['Ruang / Sesi', trim(($report['room'] ?? '') . ' / ' . ($report['session_label'] ?? ''), ' /')], ['Kelas', $cn],
                ['Peserta terdaftar', ['v' => count($scope), 's' => 'int']], ['Peserta hadir', ['v' => count($present), 's' => 'int']],
                ['Peserta tidak hadir', ['v' => count($absent), 's' => 'int']], ['Sudah mengumpulkan', ['v' => $submitted, 's' => 'int']],
                ['Pengawas 1', trim(($report['proctor1_name'] ?? '') . (!empty($report['proctor1_nip']) ? ' (NIP. ' . $report['proctor1_nip'] . ')' : ''))],
                ['Pengawas 2', trim(($report['proctor2_name'] ?? '') . (!empty($report['proctor2_nip']) ? ' (NIP. ' . $report['proctor2_nip'] . ')' : ''))],
                ['Catatan', (string) ($report['notes'] ?? '')],
            ] as $row) $x->addRow($s, $row, 'cell');
            if ($absent) {
                $x->addRow($s, []);
                $x->addRow($s, ['No', 'NIS', 'Nama', 'Kelas', 'Keterangan'], 'header');
                foreach ($absent as $i => $st) $x->addRow($s, [['v' => $i + 1, 's' => 'int'], $st['nis'], $st['name'], $st['class_name'], ''], 'cell');
            }
            $x->setWidths($s, [26, 16, 36, 14, 24]);
            $x->download('berita-acara-' . $this->fileSlug($exam) . '.xlsx');
        }
        View::render('tools/event_report', [
            'title' => 'Berita Acara', 'exam' => $exam, 'subject' => $this->subjectOf($exam), 'report' => $report,
            'class_options' => $classOptions, 'class_filter' => $classFilter, 'class_name' => $classFilter ? $classOptions[$classFilter] : implode(', ', $classOptions),
            'registered' => count($scope), 'present' => count($present), 'absent' => $absent, 'submitted' => $submitted,
            'settings' => school_settings(),
        ], 'print_layout');
    }

    public function eventReportSave(string $id): void
    {
        $user = Auth::requireRole('teacher', 'administrator', 'proctor');
        Csrf::verify();
        $exam = $this->examFor((int) $id, $user);
        $classId = max(0, (int) input_int('class_id', 0));
        $date = trim((string) input('exam_date'));
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) $date = '';
        $clean = fn (string $k, int $max) => mb_substr(trim((string) input($k)), 0, $max);
        $time = function (string $k): string {
            $v = trim((string) input($k));
            return preg_match('/^\d{1,2}[:.]\d{2}$/', $v) ? str_replace('.', ':', $v) : '';
        };
        Database::run(
            'INSERT INTO exam_event_reports (exam_id, class_id, room, session_label, exam_date, time_start, time_end,
                proctor1_name, proctor1_nip, proctor2_name, proctor2_nip, notes, updated_at)
             VALUES (:eid, :cid, :room, :sess, :dt, :ts, :te, :p1, :p1n, :p2, :p2n, :notes, :now)
             ON DUPLICATE KEY UPDATE room = VALUES(room), session_label = VALUES(session_label), exam_date = VALUES(exam_date),
                time_start = VALUES(time_start), time_end = VALUES(time_end), proctor1_name = VALUES(proctor1_name),
                proctor1_nip = VALUES(proctor1_nip), proctor2_name = VALUES(proctor2_name), proctor2_nip = VALUES(proctor2_nip),
                notes = VALUES(notes), updated_at = VALUES(updated_at)',
            [
                'eid' => $exam['id'], 'cid' => $classId, 'room' => $clean('room', 100), 'sess' => $clean('session_label', 50),
                'dt' => $date !== '' ? $date : null, 'ts' => $time('time_start'), 'te' => $time('time_end'),
                'p1' => $clean('proctor1_name', 150), 'p1n' => $clean('proctor1_nip', 80), 'p2' => $clean('proctor2_name', 150),
                'p2n' => $clean('proctor2_nip', 80), 'notes' => mb_substr(trim((string) input('notes')), 0, 2000), 'now' => utcnow(),
            ]
        );
        flash('success', 'Data berita acara berhasil disimpan.');
        redirect('/guru/exams/' . $exam['id'] . '/berita-acara?class_id=' . $classId);
    }

    // ------------------------------------------------------------------
    // Preview soal (tampilan seperti yang dilihat siswa, kunci bisa ditampilkan)
    // ------------------------------------------------------------------
    public function questionPreview(string $id): void
    {
        $user = Auth::requireRole('teacher', 'administrator');
        $q = $this->questionFor((int) $id, $user);
        $q['options'] = Database::all('SELECT * FROM question_options WHERE question_id = :id ORDER BY position, id', ['id' => $q['id']]);
        $q['number'] = 1;
        $q['eff_weight'] = (float) $q['weight'];
        View::render('tools/preview', [
            'title' => 'Preview Soal', 'heading' => 'Preview Soal', 'exam' => null, 'questions' => [$q],
            'back_url' => url('guru/questions'), 'edit_url' => url('guru/questions/' . $q['id'] . '/edit'),
        ], null);
    }

    public function examPreview(string $id): void
    {
        $user = Auth::requireRole('teacher', 'administrator');
        $exam = $this->examFor((int) $id, $user);
        View::render('tools/preview', [
            'title' => 'Preview Ujian', 'heading' => 'Preview Ujian — ' . $exam['title'], 'exam' => $exam,
            'questions' => Analysis::examQuestions((int) $exam['id']), 'back_url' => url('guru/exams'), 'edit_url' => null,
        ], null);
    }

    // ------------------------------------------------------------------
    // Menu Reset Peserta (satu halaman: pilih ujian → centang peserta → reset)
    // ------------------------------------------------------------------
    public function resetCenter(): void
    {
        $user = Auth::requireRole('teacher', 'administrator');
        $isAdmin = $user['role_name'] === 'administrator';
        $exams = Database::all(
            'SELECT e.id, e.title, s.name AS subject_name FROM exams e LEFT JOIN subjects s ON s.id = e.subject_id'
            . ($isAdmin ? '' : ' WHERE e.teacher_id = :tid') . ' ORDER BY e.id DESC',
            $isAdmin ? [] : ['tid' => $user['id']]
        );
        $examId = (int) ($_GET['exam_id'] ?? 0);
        $exam = null; $rows = []; $classes = [];
        $classFilter = (int) ($_GET['class_id'] ?? 0);
        $statusFilter = trim((string) ($_GET['status'] ?? ''));
        $search = trim((string) ($_GET['q'] ?? ''));
        if ($examId) {
            $exam = $this->examFor($examId, $user);
            Scoring::finalizeOverdueSessions();
            $all = Database::all(
                'SELECT u.id AS user_id, u.full_name, sp.nis, sp.class_id, c.name AS class_name,
                        COUNT(ses.id) AS attempts, MAX(ses.id) AS last_id, MAX(ses.last_seen_at) AS last_seen
                 FROM student_exam_sessions ses
                 JOIN users u ON u.id = ses.student_id
                 LEFT JOIN students sp ON sp.user_id = u.id
                 LEFT JOIN classes c ON c.id = sp.class_id
                 WHERE ses.exam_id = :eid
                 GROUP BY u.id, u.full_name, sp.nis, sp.class_id, c.name',
                ['eid' => $exam['id']]
            );
            $latest = [];
            if ($all) {
                $in = implode(',', array_map(fn ($r) => (int) $r['last_id'], $all));
                foreach (Database::all("SELECT id, status, percentage FROM student_exam_sessions WHERE id IN ({$in})") as $r) $latest[(int) $r['id']] = $r;
            }
            foreach ($all as $r) {
                $ls = $latest[(int) $r['last_id']] ?? ['status' => '', 'percentage' => 0];
                $r['status'] = (string) $ls['status'];
                $r['percentage'] = (float) $ls['percentage'];
                if ($r['class_id']) $classes[(int) $r['class_id']] = (string) $r['class_name'];
                if ($classFilter && (int) $r['class_id'] !== $classFilter) continue;
                if ($statusFilter === 'selesai' ? !in_array($r['status'], ['submitted', 'auto_submitted', 'graded'], true) : ($statusFilter !== '' && $r['status'] !== $statusFilter)) continue;
                if ($search !== '' && mb_stripos((string) $r['full_name'] . ' ' . (string) $r['nis'], $search) === false) continue;
                $rows[] = $r;
            }
            asort($classes);
            usort($rows, fn ($a, $b) => [mb_strtolower((string) $a['class_name']), mb_strtolower((string) $a['full_name'])] <=> [mb_strtolower((string) $b['class_name']), mb_strtolower((string) $b['full_name'])]);
        }
        View::render('tools/reset_center', [
            'title' => 'Reset Peserta Ujian', 'exams' => $exams, 'exam' => $exam, 'rows' => $rows, 'classes' => $classes,
            'class_filter' => $classFilter, 'status_filter' => $statusFilter, 'search' => $search,
        ]);
    }

    public function resetSelected(): void
    {
        $user = Auth::requireRole('teacher', 'administrator');
        Csrf::verify();
        $exam = $this->examFor((int) input_int('exam_id', 0), $user);
        $back = '/guru/reset-peserta?exam_id=' . $exam['id'];
        $students = array_values(array_unique(array_filter(array_map('intval', (array) ($_POST['student_ids'] ?? [])))));
        if (!$students) {
            flash('warning', 'Centang minimal satu peserta yang akan direset.');
            redirect($back);
        }
        $in = implode(',', $students);
        $rows = Database::all("SELECT id, student_id FROM student_exam_sessions WHERE exam_id = :eid AND student_id IN ({$in})", ['eid' => $exam['id']]);
        if (!$rows) {
            flash('info', 'Peserta yang dipilih tidak memiliki percobaan untuk direset.');
            redirect($back);
        }
        $count = $this->purgeSessions(array_map(fn ($r) => (int) $r['id'], $rows));
        $per = [];
        foreach ($rows as $r) $per[(int) $r['student_id']] = ($per[(int) $r['student_id']] ?? 0) + 1;
        foreach ($per as $sid => $n) {
            log_student_activity($sid, 'reset_by_teacher', "Direset oleh {$user['full_name']}: {$n} percobaan dihapus", null, (int) $exam['id']);
        }
        flash('success', count($per) . " peserta berhasil direset ({$count} percobaan dihapus). Mereka dapat mengerjakan ujian dari awal.");
        redirect($back);
    }

    // ------------------------------------------------------------------
    // Preview semua soal dalam satu mapel
    // ------------------------------------------------------------------
    public function subjectPreview(string $id): void
    {
        $user = Auth::requireRole('teacher', 'administrator');
        $subject = Database::one('SELECT * FROM subjects WHERE id = :id', ['id' => (int) $id]);
        if (!$subject) { http_response_code(404); exit('Mapel tidak ditemukan.'); }
        if ($user['role_name'] !== 'administrator' && (int) $subject['teacher_id'] !== (int) $user['id']) {
            http_response_code(403); exit('Bukan mapel Anda.');
        }
        $onlyActive = ($_GET['aktif'] ?? '') === '1';
        $type = trim((string) ($_GET['type'] ?? ''));
        $sql = 'SELECT * FROM questions WHERE subject_id = :sid';
        $params = ['sid' => $subject['id']];
        if ($user['role_name'] !== 'administrator') { $sql .= ' AND teacher_id = :tid'; $params['tid'] = $user['id']; }
        if ($onlyActive) $sql .= ' AND active = 1';
        if ($type !== '') { $sql .= ' AND question_type = :qt'; $params['qt'] = $type; }
        $questions = Database::all($sql . ' ORDER BY id', $params);
        if ($questions) {
            $ids = implode(',', array_map(fn ($q) => (int) $q['id'], $questions));
            $opts = [];
            foreach (Database::all("SELECT * FROM question_options WHERE question_id IN ({$ids}) ORDER BY question_id, position, id") as $o) $opts[(int) $o['question_id']][] = $o;
            foreach ($questions as $i => &$q) {
                $q['number'] = $i + 1;
                $q['options'] = $opts[(int) $q['id']] ?? [];
                $q['eff_weight'] = (float) $q['weight'];
            }
            unset($q);
        }
        View::render('tools/preview', [
            'title' => 'Preview Mapel', 'heading' => 'Preview Mapel — ' . $subject['name'] . ' (' . count($questions) . ' soal)',
            'exam' => null, 'questions' => $questions, 'back_url' => url('guru/subjects'), 'edit_url' => null,
        ], null);
    }
}
