<?php
declare(strict_types=1);

class StudentController
{
    private function classId(array $user): ?int
    {
        $profile = Database::one('SELECT class_id FROM students WHERE user_id = :id', ['id' => $user['id']]);
        return $profile ? (int) $profile['class_id'] : null;
    }

    private function excludedStudentIds(int $examId): array
    {
        $rows = Database::all('SELECT student_id FROM exam_excluded_students WHERE exam_id = :id', ['id' => $examId]);
        return array_map(fn ($r) => (int) $r['student_id'], $rows);
    }

    private function accessibleExam(int $examId, array $user): array
    {
        $exam = Database::one('SELECT * FROM exams WHERE id = :id', ['id' => $examId]);
        if (!$exam) {
            http_response_code(404);
            exit('Ujian tidak ditemukan.');
        }
        $classId = $this->classId($user);
        $examClassIds = array_map(fn ($r) => (int) $r['class_id'], Database::all('SELECT class_id FROM exam_classes WHERE exam_id = :id', ['id' => $examId]));
        if ($classId === null || !in_array($classId, $examClassIds, true)) {
            http_response_code(403);
            exit('Anda tidak memiliki akses ke ujian ini.');
        }
        if (in_array($user['id'], $this->excludedStudentIds($examId), true)) {
            http_response_code(403);
            exit('Anda dikecualikan dari ujian ini.');
        }
        return $exam;
    }

    private function studentAttempts(int $examId, int $studentId): array
    {
        return Database::all(
            'SELECT * FROM student_exam_sessions WHERE exam_id = :eid AND student_id = :sid ORDER BY attempt_number ASC, id ASC',
            ['eid' => $examId, 'sid' => $studentId]
        );
    }

    private function officialAttempt(array $exam, array $attempts): ?array
    {
        $completed = array_values(array_filter($attempts, fn ($a) => $a['submitted_at'] !== null));
        return Scoring::selectOfficialAttempt($completed, $exam['attempt_score_mode']);
    }

    public function dashboard(): void
    {
        $user = Auth::requireRole('student');
        Scoring::finalizeOverdueSessions();
        $classId = $this->classId($user);
        $exams = [];
        if ($classId) {
            $exams = Database::all(
                "SELECT e.* FROM exams e JOIN exam_classes ec ON ec.exam_id = e.id
                 WHERE ec.class_id = :cid AND e.status IN ('scheduled','ongoing','finished')
                 ORDER BY e.start_at ASC",
                ['cid' => $classId]
            );
            $exams = array_values(array_filter($exams, fn ($e) => !in_array($user['id'], $this->excludedStudentIds((int) $e['id']), true)));
        }
        $progress = [];
        foreach ($exams as $exam) {
            $attempts = $this->studentAttempts((int) $exam['id'], $user['id']);
            $active = null;
            foreach ($attempts as $a) { if ($a['status'] === 'in_progress') { $active = $a; break; } }
            $latest = $attempts ? end($attempts) : null;
            $official = $this->officialAttempt($exam, $attempts);
            $progress[$exam['id']] = [
                'attempts' => $attempts, 'active' => $active, 'latest' => $latest, 'official' => $official,
                'used' => count($attempts), 'remaining' => max((int) $exam['max_attempts'] - count($attempts), 0),
            ];
        }
        View::render('student/dashboard', ['title' => 'Ujian Saya', 'exams' => $exams, 'progress' => $progress]);
    }

    public function startExamForm(string $examId): void
    {
        $user = Auth::requireRole('student');
        $exam = $this->accessibleExam((int) $examId, $user);
        $this->renderStartForm($exam, $user);
    }

    private function renderStartForm(array $exam, array $user): void
    {
        $attempts = $this->studentAttempts((int) $exam['id'], $user['id']);
        $active = null;
        foreach ($attempts as $a) { if ($a['status'] === 'in_progress') { $active = $a; break; } }
        $latest = $attempts ? end($attempts) : null;
        $official = $this->officialAttempt($exam, $attempts);
        $maxAttempts = max((int) $exam['max_attempts'], 1);
        $attemptsUsed = count($attempts);
        View::render('student/start_exam', [
            'title' => 'Masuk Ujian', 'exam' => $exam, 'session' => $active, 'attempts' => $attempts,
            'official' => $official, 'latest' => $latest, 'attempts_used' => $attemptsUsed,
            'attempts_remaining' => max($maxAttempts - $attemptsUsed, 0),
            'schedule_state' => exam_schedule_state($exam), 'total_questions' => $this->totalQuestions($exam),
        ]);
    }

    private function totalQuestions(array $exam): int
    {
        $count = (int) Database::one('SELECT COUNT(*) c FROM exam_questions WHERE exam_id = :id', ['id' => $exam['id']])['c'];
        $limit = (int) $exam['question_limit'];
        return $limit > 0 ? min($count, $limit) : $count;
    }

    public function startExamSubmit(string $examId): void
    {
        Csrf::verify();
        $user = Auth::requireRole('student');
        $exam = $this->accessibleExam((int) $examId, $user);
        $attempts = $this->studentAttempts((int) $exam['id'], $user['id']);
        $active = null;
        foreach ($attempts as $a) { if ($a['status'] === 'in_progress') { $active = $a; break; } }
        $maxAttempts = max((int) $exam['max_attempts'], 1);
        $attemptsUsed = count($attempts);
        $now = utcnow();
        $scheduleState = exam_schedule_state($exam, $now);
        $staleSeconds = (int) config_val('session_stale_seconds', 60);

        if ($active) {
            $deviceToken = input('device_token') ?: bin2hex(random_bytes(16));
            $sameBrowser = ($_SESSION['exam_device_' . $exam['id']] ?? null) === $active['device_token'];
            $takeover = input('takeover') === '1';
            $stale = !$active['last_seen_at'] || dt_diff_seconds($active['last_seen_at'], $now) > $staleSeconds;
            if ($sameBrowser) {
                $_SESSION['exam_device_' . $exam['id']] = $deviceToken;
                redirect('/siswa/session/' . $active['id']);
            }
            if ($stale || $takeover) {
                Database::run(
                    'UPDATE student_exam_sessions SET device_token=:dt, last_seen_at=:now, ip_address=:ip, user_agent=:ua WHERE id=:id',
                    ['dt' => $deviceToken, 'now' => $now, 'ip' => client_ip(), 'ua' => substr((string) ($_SERVER['HTTP_USER_AGENT'] ?? ''), 0, 500), 'id' => $active['id']]
                );
                $_SESSION['exam_device_' . $exam['id']] = $deviceToken;
                flash('success', 'Sesi ujian berhasil dipulihkan di browser ini.');
                redirect('/siswa/session/' . $active['id']);
            }
            flash('warning', 'Ujian masih aktif di browser lain. Tutup browser lama, tunggu sekitar satu menit, atau ambil alih sesi.');
            redirect('/siswa/exam/' . $exam['id'] . '/start');
        }

        if ($attemptsUsed >= $maxAttempts) {
            flash('warning', "Seluruh {$maxAttempts} kesempatan ujian sudah digunakan.");
            $official = $this->officialAttempt($exam, $attempts);
            $target = $official ?: ($attempts ? end($attempts) : null);
            if ($target) redirect('/siswa/session/' . $target['id'] . '/result');
            redirect('/siswa/exam/' . $exam['id'] . '/start');
        }
        if (in_array($scheduleState, ['draft', 'disabled'], true)) {
            flash('danger', 'Ujian belum diaktifkan oleh guru.');
            redirect('/siswa/exam/' . $exam['id'] . '/start');
        }
        if ($scheduleState === 'upcoming') {
            flash('danger', 'Ujian belum dimulai. Periksa kembali waktu mulai yang ditampilkan.');
            redirect('/siswa/exam/' . $exam['id'] . '/start');
        }
        if ($scheduleState === 'expired') {
            flash('danger', 'Jadwal ujian telah berakhir. Hubungi guru bila jadwal seharusnya masih aktif.');
            redirect('/siswa/exam/' . $exam['id'] . '/start');
        }
        if ($scheduleState !== 'open') {
            flash('danger', 'Ujian tidak dapat dibuka: ' . schedule_state_label($scheduleState));
            redirect('/siswa/exam/' . $exam['id'] . '/start');
        }
        if (strtoupper(trim((string) input('token'))) !== current_exam_token($exam)) {
            flash('danger', 'Token ujian tidak sesuai.');
            redirect('/siswa/exam/' . $exam['id'] . '/start');
        }

        $links = Database::all(
            'SELECT eq.question_id, q.id AS qid, q.passage_id, q.section FROM exam_questions eq JOIN questions q ON q.id = eq.question_id
             WHERE eq.exam_id = :id ORDER BY eq.position ASC',
            ['id' => $exam['id']]
        );
        $links = arrange_exam_links($links, $exam);
        if ((int) $exam['question_limit'] > 0) {
            $links = array_slice($links, 0, (int) $exam['question_limit']);
        }
        if (empty($links)) {
            flash('danger', 'Ujian belum memiliki soal.');
            redirect('/siswa/exam/' . $exam['id'] . '/start');
        }

        $questionOrder = array_map(fn ($l) => (int) $l['question_id'], $links);
        $optionOrder = [];
        foreach ($links as $l) {
            $optIds = array_map(fn ($o) => (int) $o['id'], Database::all(
                'SELECT id FROM question_options WHERE question_id = :qid ORDER BY position ASC', ['qid' => $l['question_id']]
            ));
            if ((bool) $exam['random_options']) shuffle($optIds);
            $optionOrder[(string) $l['question_id']] = $optIds;
        }

        $deadline = dt_add_minutes($now, (int) $exam['duration_minutes']);
        if ($exam['end_at'] && strtotime($exam['end_at'] . ' UTC') < strtotime($deadline . ' UTC')) {
            $deadline = $exam['end_at'];
        }
        $attemptNumber = 1;
        foreach ($attempts as $a) { $attemptNumber = max($attemptNumber, (int) $a['attempt_number'] + 1); }
        $deviceToken = input('device_token') ?: bin2hex(random_bytes(16));

        try {
            Database::run(
                'INSERT INTO student_exam_sessions
                 (exam_id, student_id, attempt_number, started_at, deadline_at, last_seen_at, status, device_token,
                  ip_address, user_agent, question_order, option_order)
                 VALUES (:eid, :sid, :an, :started, :dl, :seen, "in_progress", :dt, :ip, :ua, :qo, :oo)',
                [
                    'eid' => $exam['id'], 'sid' => $user['id'], 'an' => $attemptNumber, 'started' => $now, 'dl' => $deadline, 'seen' => $now,
                    'dt' => $deviceToken, 'ip' => client_ip(), 'ua' => substr((string) ($_SERVER['HTTP_USER_AGENT'] ?? ''), 0, 500),
                    'qo' => json_dumps($questionOrder), 'oo' => json_dumps($optionOrder),
                ]
            );
        } catch (PDOException $e) {
            flash('warning', 'Percobaan belum dapat dibuat karena permintaan bersamaan. Silakan coba sekali lagi.');
            redirect('/siswa/exam/' . $exam['id'] . '/start');
        }
        $sessionId = Database::lastInsertId();
        // Lokasi peserta saat menekan tombol Mulai (jika browser mengizinkan)
        $gpsOn = gps_mode() !== 'off';
        $startLat = $gpsOn ? trim((string) input('gps_lat')) : '';
        $startLng = $gpsOn ? trim((string) input('gps_lng')) : '';
        if ($startLat !== '' && $startLng !== '' && gps_valid((float) $startLat, (float) $startLng)) {
            $startAcc = trim((string) input('gps_accuracy'));
            Database::run(
                'UPDATE student_exam_sessions SET gps_lat=:lat, gps_lng=:lng, gps_accuracy=:acc, gps_updated_at=:now, gps_denied=0 WHERE id=:id',
                ['lat' => (float) $startLat, 'lng' => (float) $startLng, 'acc' => is_numeric($startAcc) ? (float) $startAcc : null, 'now' => $now, 'id' => $sessionId]
            );
            record_student_gps((int) $user['id'], (int) $sessionId, $startLat, $startLng, $startAcc, 'start');
        } elseif ($gpsOn && input('gps_denied') === '1') {
            Database::run('UPDATE student_exam_sessions SET gps_denied=1 WHERE id=:id', ['id' => $sessionId]);
        }
        Database::run(
            'INSERT INTO student_activities (student_id, session_id, exam_id, activity_type, detail, ip_address, user_agent, created_at)
             VALUES (:sid, :sess, :eid, "start_exam", :detail, :ip, :ua, :now)',
            [
                'sid' => $user['id'], 'sess' => $sessionId, 'eid' => $exam['id'],
                'detail' => "Memulai ujian {$exam['title']} - percobaan {$attemptNumber}",
                'ip' => client_ip(), 'ua' => substr((string) ($_SERVER['HTTP_USER_AGENT'] ?? ''), 0, 500), 'now' => $now,
            ]
        );
        $_SESSION['exam_device_' . $exam['id']] = $deviceToken;
        redirect('/siswa/session/' . $sessionId);
    }

    public function takeExam(string $sessionId): void
    {
        $user = Auth::requireRole('student');
        $item = Database::one('SELECT * FROM student_exam_sessions WHERE id = :id AND student_id = :sid', ['id' => $sessionId, 'sid' => $user['id']]);
        if (!$item) { http_response_code(404); exit('Sesi tidak ditemukan.'); }
        if (($_SESSION['exam_device_' . $item['exam_id']] ?? null) !== $item['device_token']) {
            http_response_code(403); exit('Sesi ini sedang aktif di perangkat/browser lain.');
        }
        if ($item['status'] !== 'in_progress') {
            redirect('/siswa/session/' . $item['id'] . '/result');
        }
        $now = utcnow();
        if (strtotime($now . ' UTC') >= strtotime($item['deadline_at'] . ' UTC')) {
            redirect('/exam-api/session/' . $item['id'] . '/submit');
        }
        Database::run(
            'UPDATE student_exam_sessions SET ip_address=:ip, user_agent=:ua, last_seen_at=:now WHERE id=:id',
            ['ip' => client_ip(), 'ua' => substr((string) ($_SERVER['HTTP_USER_AGENT'] ?? ''), 0, 500), 'now' => $now, 'id' => $item['id']]
        );
        $exam = Database::one('SELECT * FROM exams WHERE id = :id', ['id' => $item['exam_id']]);
        $order = json_loads($item['question_order'], []);
        $optionOrder = json_loads($item['option_order'], []);

        $questions = [];
        foreach ($order as $qid) {
            $q = Database::one('SELECT * FROM questions WHERE id = :id', ['id' => $qid]);
            if ($q) $questions[$qid] = $q;
        }
        $optionMaps = [];
        foreach ($questions as $qid => $q) {
            $allOptions = Database::all('SELECT * FROM question_options WHERE question_id = :qid', ['qid' => $qid]);
            $byId = [];
            foreach ($allOptions as $o) $byId[(int) $o['id']] = $o;
            $ids = $optionOrder[(string) $qid] ?? array_keys($byId);
            $optionMaps[$qid] = array_values(array_filter(array_map(fn ($id) => $byId[$id] ?? null, $ids)));
        }
        $passages = [];
        $passageIds = array_values(array_unique(array_filter(array_map(fn ($q) => (int) ($q['passage_id'] ?? 0), $questions))));
        if ($passageIds) {
            foreach (Database::all('SELECT * FROM question_passages WHERE id IN (' . implode(',', $passageIds) . ')') as $p) {
                $passages[(int) $p['id']] = $p;
            }
        }
        $answers = [];
        $answerValues = [];
        foreach (Database::all('SELECT * FROM student_answers WHERE session_id = :sid', ['sid' => $item['id']]) as $a) {
            $answers[(int) $a['question_id']] = $a;
            $qtype = $questions[$a['question_id']]['question_type'] ?? null;
            if (in_array($qtype, ['multiple_choice', 'matching', 'category'], true)) {
                $answerValues[(int) $a['question_id']] = json_loads($a['answer_text'], $qtype === 'multiple_choice' ? [] : []);
            } else {
                $answerValues[(int) $a['question_id']] = $a['answer_text'];
            }
        }
        View::render('student/exam', [
            'title' => $exam['title'], 'session' => $item, 'exam' => $exam,
            'questions' => array_values($questions), 'option_maps' => $optionMaps,
            'answers' => $answers, 'answer_values' => $answerValues, 'passages' => $passages,
        ], null);
    }

    public function result(string $sessionId): void
    {
        $user = Auth::requireRole('student');
        $item = Database::one('SELECT * FROM student_exam_sessions WHERE id = :id AND student_id = :sid', ['id' => $sessionId, 'sid' => $user['id']]);
        if (!$item) { http_response_code(404); exit('Sesi tidak ditemukan.'); }
        $exam = Database::one('SELECT * FROM exams WHERE id = :id', ['id' => $item['exam_id']]);
        $attempts = $this->studentAttempts((int) $exam['id'], $user['id']);
        $official = $this->officialAttempt($exam, $attempts);
        $active = null;
        foreach ($attempts as $a) { if ($a['status'] === 'in_progress') { $active = $a; break; } }
        $canRetry = $active === null
            && count($attempts) < max((int) $exam['max_attempts'], 1)
            && exam_schedule_state($exam) === 'open';
        $showScore = (bool) $exam['show_score'] && $item['submitted_at'] !== null;
        $feedbacks = [];
        if ($showScore) {
            try {
                $feedbacks = Database::all(
                    "SELECT sa.feedback, sa.manual_score, q.text AS question_text, q.question_type
                     FROM student_answers sa JOIN questions q ON q.id = sa.question_id
                     WHERE sa.session_id = :sid AND sa.feedback IS NOT NULL AND TRIM(sa.feedback) <> '' ORDER BY sa.id",
                    ['sid' => $item['id']]
                );
            } catch (Throwable $e) { $feedbacks = []; }
        }
        View::render('student/result', [
            'feedbacks' => $feedbacks,
            'title' => 'Hasil Ujian', 'session' => $item, 'exam' => $exam, 'show_score' => $showScore,
            'attempts' => $attempts, 'official' => $official, 'can_retry' => $canRetry,
        ]);
    }
}
