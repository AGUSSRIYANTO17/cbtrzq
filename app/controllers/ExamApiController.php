<?php
declare(strict_types=1);

class ExamApiController
{
    private function jsonBody(): array
    {
        $raw = file_get_contents('php://input');
        $data = json_decode((string) $raw, true);
        return is_array($data) ? $data : [];
    }

    private function jsonOut(array $data, int $status = 200): void
    {
        http_response_code($status);
        header('Content-Type: application/json; charset=utf-8');
        echo json_dumps($data);
        exit;
    }

    /** Sesi milik siswa saat ini + kepemilikan perangkat/browser (mirror own_session() Flask). */
    private function ownSession(int $sessionId): array
    {
        $user = Auth::requireRole('student');
        $item = Database::one('SELECT * FROM student_exam_sessions WHERE id = :id AND student_id = :sid', ['id' => $sessionId, 'sid' => $user['id']]);
        if (!$item) { http_response_code(404); exit; }
        if (($_SESSION['exam_device_' . $item['exam_id']] ?? null) !== $item['device_token']) {
            http_response_code(403); exit;
        }
        $ip = client_ip();
        Database::run(
            'UPDATE student_exam_sessions SET ip_address=:ip, user_agent=:ua WHERE id=:id',
            ['ip' => $ip !== '-' ? $ip : $item['ip_address'], 'ua' => substr((string) ($_SERVER['HTTP_USER_AGENT'] ?? ''), 0, 500), 'id' => $item['id']]
        );
        $item['ip_address'] = $ip !== '-' ? $ip : $item['ip_address'];
        return $item;
    }

    public function serverTime(): void
    {
        $now = utcnow();
        $this->jsonOut(['utc' => $now . 'Z', 'timestamp' => (int) (strtotime($now . ' UTC') * 1000)]);
    }

    private function finalize(array &$item, string $status = 'submitted', ?string $submitTime = null): void
    {
        if ($item['status'] !== 'in_progress') {
            return;
        }
        $submitTime = $submitTime ?? utcnow();
        Database::run(
            'UPDATE student_exam_sessions SET status=:st, submitted_at=:sub WHERE id=:id',
            ['st' => $status, 'sub' => $submitTime, 'id' => $item['id']]
        );
        Scoring::recalculateSession((int) $item['id']);
        $fresh = Database::one('SELECT * FROM student_exam_sessions WHERE id = :id', ['id' => $item['id']]);
        $label = $status === 'submitted' ? 'Mengumpulkan ujian' : 'Ujian dikumpulkan otomatis';
        Database::run(
            'INSERT INTO student_activities (student_id, session_id, exam_id, activity_type, detail, ip_address, user_agent, created_at)
             VALUES (:sid, :sess, :eid, :type, :detail, :ip, :ua, :now)',
            [
                'sid' => $item['student_id'], 'sess' => $item['id'], 'eid' => $item['exam_id'], 'type' => $status,
                'detail' => sprintf('%s; nilai %.2f; percobaan %d', $label, (float) $fresh['percentage'], (int) $item['attempt_number']),
                'ip' => client_ip(), 'ua' => substr((string) ($_SERVER['HTTP_USER_AGENT'] ?? ''), 0, 500), 'now' => utcnow(),
            ]
        );
        $elapsed = dt_diff_seconds($item['started_at'], $fresh['submitted_at']);
        if ((int) $fresh['blank_count'] && (float) $fresh['max_score'] && (int) $fresh['correct_count'] === 0
            && (int) $fresh['wrong_count'] === 0 && $elapsed < 90 && !$fresh['lock_reason']) {
            Database::run(
                'UPDATE student_exam_sessions SET lock_reason=:r WHERE id=:id',
                ['r' => "Otomatis: dikumpulkan kosong (0 jawaban) hanya {$elapsed} detik setelah mulai - kemungkinan submit tidak sengaja.", 'id' => $item['id']]
            );
        }
        $item = Database::one('SELECT * FROM student_exam_sessions WHERE id = :id', ['id' => $item['id']]);
    }

    public function saveAnswer(string $sessionId): void
    {
        Csrf::verify();
        $item = $this->ownSession((int) $sessionId);
        if ($item['status'] !== 'in_progress') {
            $this->jsonOut(['ok' => false, 'message' => 'Ujian sudah ditutup.'], 409);
        }
        $now = utcnow();
        if (strtotime($now . ' UTC') >= strtotime($item['deadline_at'] . ' UTC')) {
            $this->finalize($item, 'auto_submitted');
            $this->jsonOut(['ok' => false, 'expired' => true], 409);
        }
        $data = $this->jsonBody();
        $questionId = (int) ($data['question_id'] ?? 0);
        $validIds = json_loads($item['question_order'], []);
        if (!in_array($questionId, array_map('intval', $validIds), true)) {
            $this->jsonOut(['ok' => false, 'message' => 'Soal tidak valid.'], 400);
        }
        $value = $data['answer'] ?? null;
        $serialized = is_array($value) ? json_dumps($value) : (string) ($value ?? '');
        $qt = Database::one('SELECT question_type FROM questions WHERE id = :id', ['id' => $questionId])['question_type'] ?? '';
        $maxBytes = $qt === 'essay' ? 300000 : 20000; // uraian panjang (esai) diizinkan hingga ±300 KB
        if (strlen($serialized) > $maxBytes) {
            $this->jsonOut(['ok' => false, 'message' => 'Jawaban terlalu panjang.'], 400);
        }
        $doubtful = !empty($data['doubtful']) ? 1 : 0;

        $existing = Database::one('SELECT id FROM student_answers WHERE session_id = :sid AND question_id = :qid', ['sid' => $item['id'], 'qid' => $questionId]);
        if ($existing) {
            Database::run(
                'UPDATE student_answers SET answer_text=:t, doubtful=:d, saved_at=:now WHERE id=:id',
                ['t' => $serialized, 'd' => $doubtful, 'now' => $now, 'id' => $existing['id']]
            );
        } else {
            try {
                Database::run(
                    'INSERT INTO student_answers (session_id, question_id, answer_text, doubtful, saved_at) VALUES (:sid, :qid, :t, :d, :now)',
                    ['sid' => $item['id'], 'qid' => $questionId, 't' => $serialized, 'd' => $doubtful, 'now' => $now]
                );
            } catch (PDOException $e) {
                // Dua autosave nyaris bersamaan menabrak constraint unik; update baris yang barusan tersimpan.
                Database::run(
                    'UPDATE student_answers SET answer_text=:t, doubtful=:d, saved_at=:now WHERE session_id=:sid AND question_id=:qid',
                    ['t' => $serialized, 'd' => $doubtful, 'now' => $now, 'sid' => $item['id'], 'qid' => $questionId]
                );
            }
        }
        Database::run('UPDATE student_exam_sessions SET last_seen_at=:now WHERE id=:id', ['now' => $now, 'id' => $item['id']]);
        Scoring::recalculateSession((int) $item['id']);
        $this->jsonOut(['ok' => true, 'saved_at' => $now]);
    }

    public function heartbeat(string $sessionId): void
    {
        Csrf::verify();
        $item = $this->ownSession((int) $sessionId);
        $now = utcnow();
        if ($item['status'] === 'in_progress' && strtotime($now . ' UTC') >= strtotime($item['deadline_at'] . ' UTC')) {
            $this->finalize($item, 'auto_submitted');
        }
        $body = $this->jsonBody();
        $gps = $body['gps'] ?? null;
        if (is_array($gps) && gps_mode() !== 'off') {
            if (!empty($gps['denied'])) {
                Database::run('UPDATE student_exam_sessions SET gps_denied=1 WHERE id=:id', ['id' => $item['id']]);
            } else {
                $lat = isset($gps['lat']) && is_numeric($gps['lat']) ? (float) $gps['lat'] : null;
                $lng = isset($gps['lng']) && is_numeric($gps['lng']) ? (float) $gps['lng'] : null;
                if (gps_valid($lat, $lng)) {
                    $acc = is_numeric($gps['accuracy'] ?? null) ? (float) $gps['accuracy'] : null;
                    Database::run(
                        'UPDATE student_exam_sessions SET gps_lat=:lat, gps_lng=:lng, gps_accuracy=:acc, gps_updated_at=:now, gps_denied=0 WHERE id=:id',
                        ['lat' => $lat, 'lng' => $lng, 'acc' => $acc, 'now' => $now, 'id' => $item['id']]
                    );
                    record_student_gps((int) $item['student_id'], (int) $item['id'], $lat, $lng, $acc, 'exam');
                }
            }
        }
        Database::run('UPDATE student_exam_sessions SET last_seen_at=:now WHERE id=:id', ['now' => $now, 'id' => $item['id']]);
        $item = Database::one('SELECT * FROM student_exam_sessions WHERE id = :id', ['id' => $item['id']]);
        $remaining = $item['status'] === 'in_progress' ? max(strtotime($item['deadline_at'] . ' UTC') - time(), 0) : 0;
        $warningRow = Database::one(
            "SELECT detail FROM violations WHERE session_id = :sid AND violation_type = 'teacher_warning' ORDER BY id DESC LIMIT 1",
            ['sid' => $item['id']]
        );
        $this->jsonOut(['ok' => true, 'remaining' => $remaining, 'status' => $item['status'], 'warning' => $warningRow['detail'] ?? null]);
    }

    public function audioPlay(string $sessionId): void
    {
        Csrf::verify();
        $item = $this->ownSession((int) $sessionId);
        if ($item['status'] !== 'in_progress') {
            $this->jsonOut(['ok' => false, 'message' => 'Ujian sudah ditutup.'], 409);
        }
        Database::run('UPDATE student_exam_sessions SET last_seen_at=:now WHERE id=:id', ['now' => utcnow(), 'id' => $item['id']]);
        $this->jsonOut(['ok' => true]);
    }

    public function violation(string $sessionId): void
    {
        Csrf::verify();
        $item = $this->ownSession((int) $sessionId);
        if ($item['status'] !== 'in_progress') {
            $this->jsonOut(['ok' => false, 'closed' => true], 409);
        }
        $data = $this->jsonBody();
        $type = substr((string) ($data['type'] ?? 'unknown'), 0, 80);
        $detail = substr((string) ($data['detail'] ?? ''), 0, 500);
        $exam = Database::one('SELECT * FROM exams WHERE id = :id', ['id' => $item['exam_id']]);
        if (!exam_is_violation_enabled($exam, $type)) {
            $this->jsonOut(['ok' => true, 'ignored' => true, 'count' => (int) $item['violation_count'], 'max' => (int) $exam['max_violations'], 'forced' => false]);
        }
        Database::run(
            'INSERT INTO violations (session_id, violation_type, detail, created_at) VALUES (:sid, :type, :detail, :now)',
            ['sid' => $item['id'], 'type' => $type, 'detail' => $detail, 'now' => utcnow()]
        );
        $newCount = (int) $item['violation_count'] + 1;
        Database::run('UPDATE student_exam_sessions SET violation_count=:c, last_seen_at=:now WHERE id=:id', ['c' => $newCount, 'now' => utcnow(), 'id' => $item['id']]);
        $item['violation_count'] = $newCount;
        $forced = $newCount >= (int) $exam['max_violations'];
        if ($forced) {
            Database::run('UPDATE student_exam_sessions SET lock_reason=:r WHERE id=:id', ['r' => 'Batas pelanggaran tercapai', 'id' => $item['id']]);
            $this->finalize($item, 'auto_submitted');
        }
        $this->jsonOut(['ok' => true, 'count' => $newCount, 'max' => (int) $exam['max_violations'], 'forced' => $forced, 'warning' => "Pelanggaran {$newCount} dari {$exam['max_violations']}."]);
    }

    private function parseIsoToUtc(?string $iso): ?string
    {
        if (!$iso) return null;
        try {
            $dt = new DateTime($iso);
            $dt->setTimezone(new DateTimeZone('UTC'));
            return $dt->format('Y-m-d H:i:s');
        } catch (Exception $e) {
            return null;
        }
    }

    private function cameraEnabledFor(array $item): bool
    {
        $exam = Database::one('SELECT camera_enabled FROM exams WHERE id = :id', ['id' => $item['exam_id']]);
        return (bool) ($exam['camera_enabled'] ?? false) && License::has('camera');
    }

    public function uploadRecording(string $sessionId): void
    {
        Csrf::verify();
        $item = $this->ownSession((int) $sessionId);
        if ($item['status'] !== 'in_progress') {
            $this->jsonOut(['ok' => false, 'message' => 'Ujian sudah ditutup.'], 409);
        }
        if (!$this->cameraEnabledFor($item)) {
            $this->jsonOut(['ok' => false, 'message' => 'Kamera tidak diaktifkan untuk ujian ini.'], 403);
        }
        if (empty($_FILES['video']['name'])) {
            $this->jsonOut(['ok' => false, 'message' => 'File video tidak ditemukan.'], 400);
        }
        $maxBytes = (int) config_val('camera_max_segment_mb', 15) * 1024 * 1024;
        try {
            $filename = save_uploaded_binary($_FILES['video'], 'recordings', 'sesi' . $item['id'], ['webm', 'mp4', 'ogv'], $maxBytes);
        } catch (Throwable $e) {
            $this->jsonOut(['ok' => false, 'message' => $e->getMessage()], 400);
        }
        $clientId = substr((string) ($_POST['client_segment_id'] ?? bin2hex(random_bytes(6))), 0, 80);
        try {
            Database::run(
                'INSERT INTO camera_recordings (session_id, segment_index, client_segment_id, filename, mime_type, has_audio, size_bytes, started_at, ended_at, uploaded_at)
                 VALUES (:sid, :idx, :cid, :fn, :mime, :audio, :size, :started, :ended, :now)',
                [
                    'sid' => $item['id'], 'idx' => (int) ($_POST['segment_index'] ?? 0), 'cid' => $clientId,
                    'fn' => $filename, 'mime' => substr((string) ($_POST['mime_type'] ?? 'video/webm'), 0, 100),
                    'audio' => ($_POST['has_audio'] ?? '0') === '1' ? 1 : 0, 'size' => (int) ($_FILES['video']['size'] ?? 0),
                    'started' => $this->parseIsoToUtc($_POST['started_at'] ?? null) ?? utcnow(),
                    'ended' => $this->parseIsoToUtc($_POST['ended_at'] ?? null) ?? utcnow(), 'now' => utcnow(),
                ]
            );
        } catch (PDOException $e) {
            @unlink(storage_path('recordings') . '/' . $filename); // client_segment_id sudah pernah tersimpan (retry unggah)
        }
        $this->jsonOut(['ok' => true]);
    }

    public function uploadPhoto(string $sessionId): void
    {
        Csrf::verify();
        $item = $this->ownSession((int) $sessionId);
        if ($item['status'] !== 'in_progress') {
            $this->jsonOut(['ok' => false, 'message' => 'Ujian sudah ditutup.'], 409);
        }
        if (!$this->cameraEnabledFor($item)) {
            $this->jsonOut(['ok' => false, 'message' => 'Kamera tidak diaktifkan untuk ujian ini.'], 403);
        }
        if (empty($_FILES['photo']['name'])) {
            $this->jsonOut(['ok' => false, 'message' => 'File foto tidak ditemukan.'], 400);
        }
        $maxBytes = (int) config_val('photo_max_kb', 600) * 1024;
        try {
            $filename = save_uploaded_binary($_FILES['photo'], 'uploads/exam_photos', 'sesi' . $item['id'], ['jpg', 'jpeg', 'png', 'webp'], $maxBytes);
        } catch (Throwable $e) {
            $this->jsonOut(['ok' => false, 'message' => $e->getMessage()], 400);
        }
        $clientId = substr((string) ($_POST['client_photo_id'] ?? bin2hex(random_bytes(6))), 0, 80);
        // 'face' = crop wajah dari browser; 'snapshot' = frame penuh. face_score: kosong = detektor tidak ada, 0 = tidak ada wajah.
        $kind = ($_POST['kind'] ?? 'snapshot') === 'face' ? 'face' : 'snapshot';
        $faceScore = isset($_POST['face_score']) && is_numeric($_POST['face_score']) ? max(0.0, min(1.0, (float) $_POST['face_score'])) : null;
        try {
            Database::run(
                'INSERT INTO student_photos (session_id, client_photo_id, filename, mime_type, size_bytes, kind, face_score, captured_at)
                 VALUES (:sid, :cid, :fn, :mime, :size, :kind, :fs, :now)',
                [
                    'sid' => $item['id'], 'cid' => $clientId, 'fn' => $filename,
                    'mime' => substr((string) ($_FILES['photo']['type'] ?: 'image/jpeg'), 0, 100),
                    'size' => (int) ($_FILES['photo']['size'] ?? 0), 'kind' => $kind, 'fs' => $faceScore, 'now' => utcnow(),
                ]
            );
        } catch (PDOException $e) {
            @unlink(storage_path('uploads/exam_photos') . '/' . $filename); // client_photo_id sudah pernah tersimpan (retry unggah)
        }
        $this->jsonOut(['ok' => true]);
    }

    public function submit(string $sessionId): void
    {
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            Csrf::verify();
        }
        $item = $this->ownSession((int) $sessionId);
        $serverTime = utcnow();
        $status = strtotime($serverTime . ' UTC') < strtotime($item['deadline_at'] . ' UTC') ? 'submitted' : 'auto_submitted';
        $this->finalize($item, $status, $serverTime);
        redirect('/siswa/session/' . $item['id'] . '/result');
    }
}
