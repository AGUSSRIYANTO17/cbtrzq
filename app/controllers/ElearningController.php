<?php
declare(strict_types=1);

/**
 * Modul E-Learning: kelas belajar per mapel/kelas, materi (teks, file, video, tautan, tugas, kuis CBT),
 * progres belajar siswa, pengumpulan & penilaian tugas.
 */
class ElearningController
{
    private const ITEM_TYPES = [
        'text' => ['Materi Teks', 'bi-file-text'],
        'file' => ['Berkas (PDF/Office/dll)', 'bi-file-earmark-arrow-down'],
        'video' => ['Video', 'bi-play-circle'],
        'link' => ['Tautan', 'bi-link-45deg'],
        'assignment' => ['Tugas', 'bi-pencil-square'],
        'exam' => ['Kuis / Ujian CBT', 'bi-ui-checks'],
    ];
    private const FILE_EXT = ['pdf', 'doc', 'docx', 'ppt', 'pptx', 'xls', 'xlsx', 'txt', 'zip', 'rar', 'jpg', 'jpeg', 'png', 'gif', 'webp', 'mp4', 'webm', 'mp3', 'ogg'];
    private const SUBMIT_EXT = ['pdf', 'doc', 'docx', 'ppt', 'pptx', 'xls', 'xlsx', 'txt', 'zip', 'jpg', 'jpeg', 'png'];
    private const MIME = [
        'pdf' => 'application/pdf', 'jpg' => 'image/jpeg', 'jpeg' => 'image/jpeg', 'png' => 'image/png', 'gif' => 'image/gif',
        'webp' => 'image/webp', 'mp4' => 'video/mp4', 'webm' => 'video/webm', 'mp3' => 'audio/mpeg', 'ogg' => 'audio/ogg', 'txt' => 'text/plain',
    ];

    // ---------- util ----------
    private function isManager(array $user): bool
    {
        return in_array($user['role_name'], ['administrator', 'teacher'], true);
    }

    private function studentClassId(array $user): ?int
    {
        $p = Database::one('SELECT class_id FROM students WHERE user_id = :id', ['id' => $user['id']]);
        return $p && $p['class_id'] !== null ? (int) $p['class_id'] : null;
    }

    private function actor(): array
    {
        $user = Auth::requireLogin();
        if (!in_array($user['role_name'], ['administrator', 'teacher', 'student'], true)) {
            http_response_code(403);
            View::render('errors/403', []);
            exit;
        }
        return $user;
    }

    private function notFound(): void
    {
        http_response_code(404);
        View::render('errors/404', []);
        exit;
    }

    /** Ambil kelas belajar sesuai hak akses. $manage=true: hanya pemilik/admin. */
    private function course(int $id, array $user, bool $manage = false): array
    {
        $c = Database::one('SELECT c.*, s.name AS subject_name, u.full_name AS teacher_name
            FROM elearning_courses c JOIN subjects s ON s.id = c.subject_id JOIN users u ON u.id = c.teacher_id WHERE c.id = :id', ['id' => $id]);
        if (!$c) $this->notFound();
        if ($this->isManager($user)) {
            if ($user['role_name'] === 'teacher' && (int) $c['teacher_id'] !== (int) $user['id']) {
                http_response_code(403); View::render('errors/403', []); exit;
            }
            return $c;
        }
        if ($manage) { http_response_code(403); View::render('errors/403', []); exit; }
        $cid = $this->studentClassId($user);
        $ok = $cid && $c['status'] === 'published' && Database::one('SELECT 1 FROM elearning_course_classes WHERE course_id = :c AND class_id = :k', ['c' => $id, 'k' => $cid]);
        if (!$ok) { http_response_code(403); View::render('errors/403', []); exit; }
        return $c;
    }

    private function item(int $id, array $user, bool $manage = false): array
    {
        $it = Database::one('SELECT * FROM elearning_items WHERE id = :id', ['id' => $id]);
        if (!$it) $this->notFound();
        $course = $this->course((int) $it['course_id'], $user, $manage);
        if (!$this->isManager($user) && !(int) $it['published']) $this->notFound();
        $it['_course'] = $course;
        return $it;
    }

    private function localToUtc(?string $value): ?string
    {
        $value = trim((string) $value);
        if ($value === '') return null;
        $tz = new DateTimeZone((string) config_val('timezone', 'Asia/Jakarta'));
        $dt = DateTime::createFromFormat('Y-m-d\TH:i', $value, $tz);
        if (!$dt) throw new InvalidArgumentException('Format tanggal/jam tidak valid.');
        return $dt->setTimezone(new DateTimeZone('UTC'))->format('Y-m-d H:i:s');
    }

    private function utcToInput(?string $value): string
    {
        if (!$value) return '';
        $dt = new DateTime($value, new DateTimeZone('UTC'));
        return $dt->setTimezone(new DateTimeZone((string) config_val('timezone', 'Asia/Jakarta')))->format('Y-m-d\TH:i');
    }

    private function saveUpload(string $field, string $folder, array $allowed, int $maxMb): ?array
    {
        $f = $_FILES[$field] ?? null;
        if (!$f || ($f['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) return null;
        if ($f['error'] !== UPLOAD_ERR_OK) throw new InvalidArgumentException('Unggah berkas gagal (kode ' . (int) $f['error'] . '). Periksa batas upload_max_filesize di server.');
        if ($f['size'] > $maxMb * 1024 * 1024) throw new InvalidArgumentException("Ukuran berkas melebihi {$maxMb} MB.");
        $orig = basename((string) $f['name']);
        $ext = strtolower(pathinfo($orig, PATHINFO_EXTENSION));
        if (!in_array($ext, $allowed, true)) throw new InvalidArgumentException('Jenis berkas .' . $ext . ' tidak diizinkan. Diizinkan: ' . implode(', ', $allowed) . '.');
        $dir = storage_path('uploads/' . $folder);
        if (!is_dir($dir) && !@mkdir($dir, 0775, true)) throw new RuntimeException('Folder penyimpanan tidak dapat dibuat.');
        $stored = bin2hex(random_bytes(16)) . '.' . $ext;
        if (!move_uploaded_file($f['tmp_name'], $dir . '/' . $stored)) throw new RuntimeException('Berkas gagal disimpan.');
        return ['stored' => $stored, 'original' => mb_substr(preg_replace('/[^\w\s.\-()]/u', '_', $orig), 0, 200)];
    }

    private function deleteFile(string $folder, ?string $name): void
    {
        if ($name && preg_match('/^[a-f0-9]{32}\.[a-z0-9]+$/', $name)) @unlink(storage_path('uploads/' . $folder . '/' . $name));
    }

    private function sendFile(string $path, string $original, string $ext, bool $inline): void
    {
        if (!is_file($path)) $this->notFound();
        $size = filesize($path);
        $mime = self::MIME[$ext] ?? 'application/octet-stream';
        $start = 0; $end = $size - 1;
        if (!empty($_SERVER['HTTP_RANGE']) && preg_match('/bytes=(\d*)-(\d*)/', $_SERVER['HTTP_RANGE'], $m)) {
            if ($m[1] !== '') { $start = (int) $m[1]; if ($m[2] !== '') $end = min((int) $m[2], $size - 1); }
            elseif ($m[2] !== '') { $start = max(0, $size - (int) $m[2]); }
            if ($start > $end || $start >= $size) { http_response_code(416); header("Content-Range: bytes */$size"); exit; }
            http_response_code(206);
            header("Content-Range: bytes $start-$end/$size");
        }
        while (ob_get_level()) ob_end_clean();
        header('Content-Type: ' . $mime);
        header('Accept-Ranges: bytes');
        header('Content-Length: ' . ($end - $start + 1));
        header('X-Content-Type-Options: nosniff');
        header('Content-Disposition: ' . ($inline && isset(self::MIME[$ext]) ? 'inline' : 'attachment') . '; filename="' . str_replace('"', '', $original) . '"');
        $fh = fopen($path, 'rb');
        fseek($fh, $start);
        $left = $end - $start + 1;
        while ($left > 0 && !feof($fh)) { $chunk = fread($fh, min(8192, $left)); echo $chunk; $left -= strlen($chunk); }
        fclose($fh);
        exit;
    }

    private function in(array $ids): string
    {
        return implode(',', array_map('intval', $ids)) ?: '0';
    }

    /** Status selesai per materi untuk satu siswa: [item_id => bool] */
    private function doneMap(array $items, int $studentId): array
    {
        if (!$items) return [];
        $ids = $this->in(array_column($items, 'id'));
        $done = [];
        foreach ($items as $it) $done[(int) $it['id']] = false;
        $manualTypes = [];
        foreach ($items as $it) if (!in_array($it['item_type'], ['assignment', 'exam'], true)) $manualTypes[(int) $it['id']] = true;
        foreach (Database::all("SELECT item_id FROM elearning_progress WHERE student_id = :s AND completed_at IS NOT NULL AND item_id IN ($ids)", ['s' => $studentId]) as $r) {
            if (isset($manualTypes[(int) $r['item_id']])) $done[(int) $r['item_id']] = true;
        }
        foreach (Database::all("SELECT item_id FROM elearning_submissions WHERE student_id = :s AND item_id IN ($ids)", ['s' => $studentId]) as $r) $done[(int) $r['item_id']] = true;
        $examItems = array_filter($items, fn ($i) => $i['item_type'] === 'exam' && $i['exam_id']);
        if ($examItems) {
            $exIds = $this->in(array_column($examItems, 'exam_id'));
            $submitted = array_column(Database::all("SELECT DISTINCT exam_id FROM student_exam_sessions WHERE student_id = :s AND submitted_at IS NOT NULL AND exam_id IN ($exIds)", ['s' => $studentId]), 'exam_id');
            foreach ($examItems as $it) $done[(int) $it['id']] = in_array((string) $it['exam_id'], array_map('strval', $submitted), true);
        }
        return $done;
    }

    private function courseItems(int $courseId, bool $onlyPublished): array
    {
        return Database::all('SELECT * FROM elearning_items WHERE course_id = :c' . ($onlyPublished ? ' AND published = 1' : '') . ' ORDER BY position, id', ['c' => $courseId]);
    }

    private function swap(string $table, string $where, array $params, int $id, string $dir): void
    {
        $rows = Database::all("SELECT id FROM $table WHERE $where ORDER BY position, id", $params);
        $ids = array_map(fn ($r) => (int) $r['id'], $rows);
        $i = array_search($id, $ids, true);
        if ($i === false) return;
        $j = $dir === 'up' ? $i - 1 : $i + 1;
        if ($j < 0 || $j >= count($ids)) return;
        [$ids[$i], $ids[$j]] = [$ids[$j], $ids[$i]];
        foreach ($ids as $pos => $rid) Database::run("UPDATE $table SET position = :p WHERE id = :id", ['p' => $pos + 1, 'id' => $rid]);
    }

    // ---------- kelas belajar ----------
    public function index(): void
    {
        $user = $this->actor();
        if ($this->isManager($user)) {
            $sql = 'SELECT c.*, s.name AS subject_name,
                (SELECT COUNT(*) FROM elearning_items i WHERE i.course_id = c.id) AS item_count,
                (SELECT GROUP_CONCAT(k.name ORDER BY k.name SEPARATOR ", ") FROM elearning_course_classes cc JOIN classes k ON k.id = cc.class_id WHERE cc.course_id = c.id) AS class_names,
                u.full_name AS teacher_name
                FROM elearning_courses c JOIN subjects s ON s.id = c.subject_id JOIN users u ON u.id = c.teacher_id';
            $params = [];
            if ($user['role_name'] === 'teacher') { $sql .= ' WHERE c.teacher_id = :t'; $params['t'] = $user['id']; }
            $courses = Database::all($sql . ' ORDER BY c.created_at DESC', $params);
            View::render('elearning/index', ['title' => 'E-Learning', 'courses' => $courses, 'manage' => true, 'progress' => []]);
            return;
        }
        $cid = $this->studentClassId($user);
        $courses = $cid ? Database::all('SELECT c.*, s.name AS subject_name, u.full_name AS teacher_name,
                (SELECT COUNT(*) FROM elearning_items i WHERE i.course_id = c.id AND i.published = 1) AS item_count
            FROM elearning_courses c JOIN subjects s ON s.id = c.subject_id JOIN users u ON u.id = c.teacher_id
            JOIN elearning_course_classes cc ON cc.course_id = c.id
            WHERE c.status = \'published\' AND cc.class_id = :k ORDER BY s.name, c.title', ['k' => $cid]) : [];
        $progress = [];
        foreach ($courses as $c) {
            $items = $this->courseItems((int) $c['id'], true);
            $done = array_filter($this->doneMap($items, (int) $user['id']));
            $progress[$c['id']] = ['done' => count($done), 'total' => count($items)];
        }
        View::render('elearning/index', ['title' => 'E-Learning', 'courses' => $courses, 'manage' => false, 'progress' => $progress]);
    }

    private function subjectsFor(array $user): array
    {
        return $user['role_name'] === 'administrator'
            ? Database::all('SELECT * FROM subjects ORDER BY name')
            : Database::all('SELECT * FROM subjects WHERE teacher_id = :t ORDER BY name', ['t' => $user['id']]);
    }

    public function courseForm(): void
    {
        $user = Auth::requireRole('administrator', 'teacher');
        View::render('elearning/course_form', ['title' => 'Kelas Belajar Baru', 'course' => null, 'subjects' => $this->subjectsFor($user),
            'classes' => Database::all('SELECT * FROM classes WHERE active = 1 ORDER BY name'), 'selected' => []]);
    }

    private function saveCourse(?int $id, array $user): int
    {
        $title = trim((string) input('title'));
        $subjectId = input_int('subject_id');
        $classIds = array_map('intval', (array) ($_POST['class_ids'] ?? []));
        $status = input('status') === 'published' ? 'published' : 'draft';
        if ($title === '') throw new InvalidArgumentException('Judul kelas belajar wajib diisi.');
        $subject = $subjectId ? Database::one('SELECT * FROM subjects WHERE id = :id', ['id' => $subjectId]) : null;
        if (!$subject || ($user['role_name'] === 'teacher' && (int) $subject['teacher_id'] !== (int) $user['id'])) throw new InvalidArgumentException('Mata pelajaran tidak valid.');
        if (!$classIds) throw new InvalidArgumentException('Pilih minimal satu kelas.');
        $desc = trim((string) input('description')) ?: null;
        Database::beginTransaction();
        try {
            if ($id) {
                Database::run('UPDATE elearning_courses SET title=:t, subject_id=:s, description=:d, status=:st WHERE id=:id', ['t' => $title, 's' => $subjectId, 'd' => $desc, 'st' => $status, 'id' => $id]);
                Database::run('DELETE FROM elearning_course_classes WHERE course_id = :c', ['c' => $id]);
            } else {
                $owner = $user['role_name'] === 'teacher' ? (int) $user['id'] : (int) ($subject['teacher_id'] ?: $user['id']);
                Database::run('INSERT INTO elearning_courses (subject_id, teacher_id, title, description, status, created_at) VALUES (:s,:o,:t,:d,:st,:now)',
                    ['s' => $subjectId, 'o' => $owner, 't' => $title, 'd' => $desc, 'st' => $status, 'now' => utcnow()]);
                $id = Database::lastInsertId();
            }
            foreach (array_unique($classIds) as $k) {
                if (Database::one('SELECT 1 FROM classes WHERE id = :k', ['k' => $k])) Database::run('INSERT INTO elearning_course_classes (course_id, class_id) VALUES (:c,:k)', ['c' => $id, 'k' => $k]);
            }
            Database::commit();
        } catch (Throwable $e) { Database::rollBack(); throw $e; }
        return $id;
    }

    public function courseCreate(): void
    {
        $user = Auth::requireRole('administrator', 'teacher');
        Csrf::verify();
        try {
            $id = $this->saveCourse(null, $user);
            flash('success', 'Kelas belajar dibuat. Tambahkan topik dan materi.');
            redirect('elearning/' . $id);
        } catch (InvalidArgumentException $e) {
            flash('danger', $e->getMessage());
            redirect('elearning/new');
        }
    }

    public function courseEditForm(string $id): void
    {
        $user = Auth::requireRole('administrator', 'teacher');
        $c = $this->course((int) $id, $user, true);
        $sel = array_map('intval', array_column(Database::all('SELECT class_id FROM elearning_course_classes WHERE course_id = :c', ['c' => $c['id']]), 'class_id'));
        View::render('elearning/course_form', ['title' => 'Ubah Kelas Belajar', 'course' => $c, 'subjects' => $this->subjectsFor($user),
            'classes' => Database::all('SELECT * FROM classes WHERE active = 1 ORDER BY name'), 'selected' => $sel]);
    }

    public function courseEditSubmit(string $id): void
    {
        $user = Auth::requireRole('administrator', 'teacher');
        Csrf::verify();
        $c = $this->course((int) $id, $user, true);
        try {
            $this->saveCourse((int) $c['id'], $user);
            flash('success', 'Kelas belajar diperbarui.');
            redirect('elearning/' . $c['id']);
        } catch (InvalidArgumentException $e) {
            flash('danger', $e->getMessage());
            redirect('elearning/' . $c['id'] . '/edit');
        }
    }

    public function courseDelete(string $id): void
    {
        $user = Auth::requireRole('administrator', 'teacher');
        Csrf::verify();
        $c = $this->course((int) $id, $user, true);
        foreach (Database::all('SELECT file_filename FROM elearning_items WHERE course_id = :c', ['c' => $c['id']]) as $r) $this->deleteFile('elearning', $r['file_filename']);
        foreach (Database::all('SELECT s.file_filename FROM elearning_submissions s JOIN elearning_items i ON i.id = s.item_id WHERE i.course_id = :c', ['c' => $c['id']]) as $r) $this->deleteFile('elearning_submissions', $r['file_filename']);
        Database::run('DELETE FROM elearning_courses WHERE id = :id', ['id' => $c['id']]);
        flash('success', 'Kelas belajar dihapus.');
        redirect('elearning');
    }

    public function coursePublish(string $id): void
    {
        $user = Auth::requireRole('administrator', 'teacher');
        Csrf::verify();
        $c = $this->course((int) $id, $user, true);
        Database::run('UPDATE elearning_courses SET status = :s WHERE id = :id', ['s' => $c['status'] === 'published' ? 'draft' : 'published', 'id' => $c['id']]);
        flash('success', $c['status'] === 'published' ? 'Kelas belajar disembunyikan dari siswa (draf).' : 'Kelas belajar diterbitkan untuk siswa.');
        redirect('elearning/' . $c['id']);
    }


    public function show(string $id): void
    {
        $user = $this->actor();
        $manage = $this->isManager($user);
        $c = $this->course((int) $id, $user);
        $topics = Database::all('SELECT * FROM elearning_topics WHERE course_id = :c ORDER BY position, id', ['c' => $c['id']]);
        $items = $this->courseItems((int) $c['id'], !$manage);
        $done = $manage ? [] : $this->doneMap($items, (int) $user['id']);
        $classNames = Database::all('SELECT k.name FROM elearning_course_classes cc JOIN classes k ON k.id = cc.class_id WHERE cc.course_id = :c ORDER BY k.name', ['c' => $c['id']]);
        $announcements = Database::all('SELECT a.*, u.full_name FROM elearning_announcements a JOIN users u ON u.id = a.author_id WHERE a.course_id = :c ORDER BY a.pinned DESC, a.created_at DESC LIMIT 20', ['c' => $c['id']]);
        View::render('elearning/course', ['announcements' => $announcements, 'title' => $c['title'], 'course' => $c, 'topics' => $topics, 'items' => $items, 'done' => $done,
            'manage' => $manage, 'types' => self::ITEM_TYPES, 'class_names' => array_column($classNames, 'name')]);
    }

    // ---------- topik ----------
    public function topicCreate(string $id): void
    {
        $user = Auth::requireRole('administrator', 'teacher');
        Csrf::verify();
        $c = $this->course((int) $id, $user, true);
        $title = trim((string) input('title'));
        if ($title === '') { flash('danger', 'Nama topik wajib diisi.'); redirect('elearning/' . $c['id']); }
        $pos = (int) Database::one('SELECT COALESCE(MAX(position),0)+1 p FROM elearning_topics WHERE course_id = :c', ['c' => $c['id']])['p'];
        Database::run('INSERT INTO elearning_topics (course_id, title, position) VALUES (:c,:t,:p)', ['c' => $c['id'], 't' => mb_substr($title, 0, 200), 'p' => $pos]);
        flash('success', 'Topik ditambahkan.');
        redirect('elearning/' . $c['id']);
    }

    private function topic(int $id, array $user): array
    {
        $t = Database::one('SELECT * FROM elearning_topics WHERE id = :id', ['id' => $id]);
        if (!$t) $this->notFound();
        $this->course((int) $t['course_id'], $user, true);
        return $t;
    }

    public function topicEdit(string $id): void
    {
        $user = Auth::requireRole('administrator', 'teacher');
        Csrf::verify();
        $t = $this->topic((int) $id, $user);
        $title = trim((string) input('title'));
        if ($title !== '') Database::run('UPDATE elearning_topics SET title = :t WHERE id = :id', ['t' => mb_substr($title, 0, 200), 'id' => $t['id']]);
        redirect('elearning/' . $t['course_id']);
    }

    public function topicDelete(string $id): void
    {
        $user = Auth::requireRole('administrator', 'teacher');
        Csrf::verify();
        $t = $this->topic((int) $id, $user);
        Database::run('DELETE FROM elearning_topics WHERE id = :id', ['id' => $t['id']]); // materi tetap ada (topic_id -> NULL)
        flash('success', 'Topik dihapus. Materi di dalamnya dipindahkan ke "Umum".');
        redirect('elearning/' . $t['course_id']);
    }

    public function topicMove(string $id): void
    {
        $user = Auth::requireRole('administrator', 'teacher');
        Csrf::verify();
        $t = $this->topic((int) $id, $user);
        $this->swap('elearning_topics', 'course_id = :c', ['c' => $t['course_id']], (int) $t['id'], input('dir') === 'up' ? 'up' : 'down');
        redirect('elearning/' . $t['course_id']);
    }

    // ---------- materi ----------
    public function itemForm(string $id): void
    {
        $user = Auth::requireRole('administrator', 'teacher');
        $c = $this->course((int) $id, $user, true);
        $this->renderItemForm($c, null);
    }

    private function renderItemForm(array $c, ?array $item): void
    {
        $topics = Database::all('SELECT * FROM elearning_topics WHERE course_id = :c ORDER BY position, id', ['c' => $c['id']]);
        $exams = Database::all('SELECT id, title FROM exams WHERE subject_id = :s ORDER BY created_at DESC', ['s' => $c['subject_id']]);
        View::render('elearning/item_form', ['title' => $item ? 'Ubah Materi' : 'Materi Baru', 'course' => $c, 'item' => $item, 'topics' => $topics, 'exams' => $exams,
            'types' => self::ITEM_TYPES, 'due_input' => $item ? $this->utcToInput($item['due_at']) : '', 'avail_input' => $item ? $this->utcToInput($item['available_from'] ?? null) : '', 'preset_topic' => (int) ($_GET['topic'] ?? 0)]);
    }

    private function saveItem(array $course, ?array $old): int
    {
        $type = (string) input('item_type', 'text');
        if (!isset(self::ITEM_TYPES[$type])) throw new InvalidArgumentException('Jenis materi tidak valid.');
        if ($old) $type = $old['item_type'];
        $title = trim((string) input('title'));
        if ($title === '') throw new InvalidArgumentException('Judul materi wajib diisi.');
        $topicId = input_int('topic_id');
        if ($topicId && !Database::one('SELECT 1 FROM elearning_topics WHERE id = :t AND course_id = :c', ['t' => $topicId, 'c' => $course['id']])) $topicId = null;
        $content = trim((string) input('content')) ?: null;
        $url = trim((string) input('url')) ?: null;
        $examId = input_int('exam_id');
        $due = $type === 'assignment' ? $this->localToUtc((string) input('due_at')) : null;
        $availFrom = $this->localToUtc((string) input('available_from'));
        $allowLate = $type === 'assignment' && input('allow_late') !== '1' ? 0 : 1;
        $max = max(1.0, (float) (input_float('max_score', 100.0) ?? 100.0));
        $published = input('published') === '1' ? 1 : 0;

        if ($url !== null && !preg_match('#^https?://#i', $url)) throw new InvalidArgumentException('Tautan harus diawali http:// atau https://');
        if ($type === 'exam') {
            if (!$examId || !Database::one('SELECT 1 FROM exams WHERE id = :e AND subject_id = :s', ['e' => $examId, 's' => $course['subject_id']])) throw new InvalidArgumentException('Pilih ujian dari mata pelajaran ini.');
        } else { $examId = null; }
        if ($type === 'link' && !$url) throw new InvalidArgumentException('Tautan wajib diisi.');
        if ($type !== 'video' && $type !== 'link') $url = null;

        $upload = null;
        if (in_array($type, ['file', 'video'], true)) {
            $upload = $this->saveUpload('file', 'elearning', $type === 'video' ? ['mp4', 'webm'] : self::FILE_EXT, (int) config_val('elearning_max_mb', 50));
            $hasFile = $upload || ($old && $old['file_filename']);
            if ($type === 'file' && !$hasFile) throw new InvalidArgumentException('Unggah berkas materi.');
            if ($type === 'video' && !$hasFile && !$url) throw new InvalidArgumentException('Isi tautan video (YouTube/Vimeo) atau unggah berkas mp4/webm.');
        }
        $p = ['t' => mb_substr($title, 0, 200), 'tp' => $topicId, 'c' => $content, 'u' => $url, 'e' => $examId, 'd' => $due, 'm' => $max, 'pub' => $published, 'af' => $availFrom, 'al' => $allowLate];
        if ($old) {
            $sql = 'UPDATE elearning_items SET title=:t, topic_id=:tp, content=:c, url=:u, exam_id=:e, due_at=:d, max_score=:m, published=:pub, available_from=:af, allow_late=:al';
            if ($upload) {
                $sql .= ', file_filename=:ff, file_original=:fo';
                $p['ff'] = $upload['stored']; $p['fo'] = $upload['original'];
                $this->deleteFile('elearning', $old['file_filename']);
            }
            Database::run($sql . ' WHERE id=:id', $p + ['id' => $old['id']]);
            return (int) $old['id'];
        }
        $pos = (int) Database::one('SELECT COALESCE(MAX(position),0)+1 p FROM elearning_items WHERE course_id = :c', ['c' => $course['id']])['p'];
        Database::run('INSERT INTO elearning_items (course_id, topic_id, item_type, title, content, file_filename, file_original, url, exam_id, due_at, max_score, position, published, created_at, available_from, allow_late)
            VALUES (:cid,:tp,:ty,:t,:c,:ff,:fo,:u,:e,:d,:m,:pos,:pub,:now,:af,:al)',
            ['cid' => $course['id'], 'tp' => $topicId, 'ty' => $type, 't' => $p['t'], 'c' => $content, 'ff' => $upload['stored'] ?? null, 'fo' => $upload['original'] ?? null,
             'u' => $url, 'e' => $examId, 'd' => $due, 'm' => $max, 'pos' => $pos, 'pub' => $published, 'now' => utcnow(), 'af' => $availFrom, 'al' => $allowLate]);
        return Database::lastInsertId();
    }

    public function itemCreate(string $id): void
    {
        $user = Auth::requireRole('administrator', 'teacher');
        Csrf::verify();
        $c = $this->course((int) $id, $user, true);
        try {
            $this->saveItem($c, null);
            flash('success', 'Materi ditambahkan.');
            redirect('elearning/' . $c['id']);
        } catch (InvalidArgumentException $e) {
            flash('danger', $e->getMessage());
            redirect('elearning/' . $c['id'] . '/items/new');
        }
    }

    public function itemEditForm(string $id): void
    {
        $user = Auth::requireRole('administrator', 'teacher');
        $it = $this->item((int) $id, $user, true);
        $this->renderItemForm($it['_course'], $it);
    }

    public function itemEditSubmit(string $id): void
    {
        $user = Auth::requireRole('administrator', 'teacher');
        Csrf::verify();
        $it = $this->item((int) $id, $user, true);
        try {
            $this->saveItem($it['_course'], $it);
            flash('success', 'Materi diperbarui.');
            redirect('elearning/' . $it['course_id']);
        } catch (InvalidArgumentException $e) {
            flash('danger', $e->getMessage());
            redirect('elearning/items/' . $it['id'] . '/edit');
        }
    }

    public function itemDelete(string $id): void
    {
        $user = Auth::requireRole('administrator', 'teacher');
        Csrf::verify();
        $it = $this->item((int) $id, $user, true);
        $this->deleteFile('elearning', $it['file_filename']);
        foreach (Database::all('SELECT file_filename FROM elearning_submissions WHERE item_id = :i', ['i' => $it['id']]) as $r) $this->deleteFile('elearning_submissions', $r['file_filename']);
        Database::run('DELETE FROM elearning_items WHERE id = :id', ['id' => $it['id']]);
        flash('success', 'Materi dihapus.');
        redirect('elearning/' . $it['course_id']);
    }

    public function itemToggle(string $id): void
    {
        $user = Auth::requireRole('administrator', 'teacher');
        Csrf::verify();
        $it = $this->item((int) $id, $user, true);
        Database::run('UPDATE elearning_items SET published = 1 - published WHERE id = :id', ['id' => $it['id']]);
        redirect('elearning/' . $it['course_id']);
    }

    public function itemMove(string $id): void
    {
        $user = Auth::requireRole('administrator', 'teacher');
        Csrf::verify();
        $it = $this->item((int) $id, $user, true);
        if ($it['topic_id']) $this->swap('elearning_items', 'course_id = :c AND topic_id = :t', ['c' => $it['course_id'], 't' => $it['topic_id']], (int) $it['id'], input('dir') === 'up' ? 'up' : 'down');
        else $this->swap('elearning_items', 'course_id = :c AND topic_id IS NULL', ['c' => $it['course_id']], (int) $it['id'], input('dir') === 'up' ? 'up' : 'down');
        redirect('elearning/' . $it['course_id']);
    }

    // ---------- tampilan materi ----------
    public function itemShow(string $id): void
    {
        $user = $this->actor();
        $manage = $this->isManager($user);
        $it = $this->item((int) $id, $user);
        $course = $it['_course'];
        if (!$manage && !empty($it['available_from']) && $it['available_from'] > utcnow()) {
            flash('warning', 'Materi "' . $it['title'] . '" baru dibuka pada ' . local_dt($it['available_from']) . '.');
            redirect('elearning/' . $course['id']);
        }
        $submission = null; $done = false; $exam = null; $examSessions = [];
        if (!$manage) {
            Database::run('INSERT INTO elearning_progress (item_id, student_id, first_viewed_at, last_viewed_at) VALUES (:i,:s,:n,:n2)
                ON DUPLICATE KEY UPDATE last_viewed_at = VALUES(last_viewed_at)', ['i' => $it['id'], 's' => $user['id'], 'n' => utcnow(), 'n2' => utcnow()]);
            $done = $this->doneMap([$it], (int) $user['id'])[(int) $it['id']] ?? false;
            if ($it['item_type'] === 'assignment') $submission = Database::one('SELECT * FROM elearning_submissions WHERE item_id = :i AND student_id = :s', ['i' => $it['id'], 's' => $user['id']]);
        }
        if ($it['item_type'] === 'exam' && $it['exam_id']) $exam = Database::one('SELECT * FROM exams WHERE id = :id', ['id' => $it['exam_id']]);
        // navigasi sebelumnya / berikutnya
        $siblings = $this->courseItems((int) $course['id'], !$manage);
        $ids = array_map(fn ($r) => (int) $r['id'], $siblings);
        $idx = array_search((int) $it['id'], $ids, true);
        $comments = Database::all('SELECT c.*, u.full_name, r.name AS role_name FROM elearning_comments c JOIN users u ON u.id = c.user_id JOIN roles r ON r.id = u.role_id
            WHERE c.item_id = :i ORDER BY c.created_at ASC, c.id ASC', ['i' => $it['id']]);
        View::render('elearning/item', ['comments' => $comments, 'me' => $user, 'title' => $it['title'], 'item' => $it, 'course' => $course, 'manage' => $manage, 'submission' => $submission, 'done' => $done,
            'exam' => $exam, 'types' => self::ITEM_TYPES, 'embed' => $this->embedUrl((string) $it['url']),
            'prev' => ($idx !== false && $idx > 0) ? $siblings[$idx - 1] : null, 'next' => ($idx !== false && $idx < count($siblings) - 1) ? $siblings[$idx + 1] : null]);
    }

    private function embedUrl(string $url): ?string
    {
        if (preg_match('#(?:youtube\.com/watch\?(?:[^\#]*&)?v=|youtu\.be/|youtube\.com/embed/|youtube\.com/shorts/)([A-Za-z0-9_-]{11})#', $url, $m)) return 'https://www.youtube.com/embed/' . $m[1];
        if (preg_match('#vimeo\.com/(?:video/)?(\d+)#', $url, $m)) return 'https://player.vimeo.com/video/' . $m[1];
        return null;
    }

    public function itemComplete(string $id): void
    {
        $user = Auth::requireRole('student');
        Csrf::verify();
        $it = $this->item((int) $id, $user);
        if (!in_array($it['item_type'], ['assignment', 'exam'], true)) {
            $undo = input('undo') === '1';
            Database::run('INSERT INTO elearning_progress (item_id, student_id, first_viewed_at, last_viewed_at, completed_at) VALUES (:i,:s,:n,:n,:c)
                ON DUPLICATE KEY UPDATE completed_at = :c2', ['i' => $it['id'], 's' => $user['id'], 'n' => utcnow(), 'c' => $undo ? null : utcnow(), 'c2' => $undo ? null : utcnow()]);
        }
        redirect('elearning/items/' . $it['id']);
    }

    // ---------- berkas ----------
    public function itemFile(string $id): void
    {
        $user = $this->actor();
        $it = $this->item((int) $id, $user);
        if (!$it['file_filename']) $this->notFound();
        $ext = strtolower(pathinfo((string) $it['file_filename'], PATHINFO_EXTENSION));
        $this->sendFile(storage_path('uploads/elearning/' . $it['file_filename']), (string) ($it['file_original'] ?: $it['file_filename']), $ext, isset($_GET['dl']) ? false : true);
    }

    public function submissionFile(string $id): void
    {
        $user = $this->actor();
        $s = Database::one('SELECT * FROM elearning_submissions WHERE id = :id', ['id' => $id]);
        if (!$s || !$s['file_filename']) $this->notFound();
        if ($user['role_name'] === 'student') {
            if ((int) $s['student_id'] !== (int) $user['id']) { http_response_code(403); View::render('errors/403', []); exit; }
        } else {
            $this->item((int) $s['item_id'], $user, true);
        }
        $ext = strtolower(pathinfo((string) $s['file_filename'], PATHINFO_EXTENSION));
        $this->sendFile(storage_path('uploads/elearning_submissions/' . $s['file_filename']), (string) $s['file_original'], $ext, false);
    }

    // ---------- tugas ----------
    public function submit(string $id): void
    {
        $user = Auth::requireRole('student');
        Csrf::verify();
        $it = $this->item((int) $id, $user);
        if ($it['item_type'] !== 'assignment') $this->notFound();
        $old = Database::one('SELECT * FROM elearning_submissions WHERE item_id = :i AND student_id = :s', ['i' => $it['id'], 's' => $user['id']]);
        try {
            if ($old && $old['graded_at']) throw new InvalidArgumentException('Tugas sudah dinilai dan tidak dapat diubah.');
            if (!empty($it['available_from']) && $it['available_from'] > utcnow()) throw new InvalidArgumentException('Tugas belum dibuka.');
            if (!(int) ($it['allow_late'] ?? 1) && $it['due_at'] && $it['due_at'] < utcnow()) throw new InvalidArgumentException('Batas pengumpulan sudah lewat dan pengumpulan terlambat tidak diterima.');
            $text = trim((string) input('text_answer')) ?: null;
            $upload = $this->saveUpload('file', 'elearning_submissions', self::SUBMIT_EXT, (int) config_val('elearning_submit_max_mb', 10));
            if (!$text && !$upload && !($old && $old['file_filename'])) throw new InvalidArgumentException('Isi jawaban atau unggah berkas tugas.');
            if ($old) {
                $sql = 'UPDATE elearning_submissions SET text_answer=:t, submitted_at=:n';
                $p = ['t' => $text, 'n' => utcnow(), 'id' => $old['id']];
                if ($upload) { $sql .= ', file_filename=:ff, file_original=:fo'; $p['ff'] = $upload['stored']; $p['fo'] = $upload['original']; $this->deleteFile('elearning_submissions', $old['file_filename']); }
                Database::run($sql . ' WHERE id=:id', $p);
            } else {
                Database::run('INSERT INTO elearning_submissions (item_id, student_id, text_answer, file_filename, file_original, submitted_at) VALUES (:i,:s,:t,:ff,:fo,:n)',
                    ['i' => $it['id'], 's' => $user['id'], 't' => $text, 'ff' => $upload['stored'] ?? null, 'fo' => $upload['original'] ?? null, 'n' => utcnow()]);
            }
            flash('success', 'Tugas berhasil dikumpulkan.');
        } catch (InvalidArgumentException $e) {
            flash('danger', $e->getMessage());
        }
        redirect('elearning/items/' . $it['id']);
    }

    public function submissions(string $id): void
    {
        $user = Auth::requireRole('administrator', 'teacher');
        $it = $this->item((int) $id, $user, true);
        if ($it['item_type'] !== 'assignment') $this->notFound();
        $rows = Database::all('SELECT s.*, u.full_name, st.nis, k.name AS class_name FROM elearning_submissions s JOIN users u ON u.id = s.student_id
            LEFT JOIN students st ON st.user_id = u.id LEFT JOIN classes k ON k.id = st.class_id WHERE s.item_id = :i ORDER BY k.name, u.full_name', ['i' => $it['id']]);
        $students = Database::all('SELECT u.id, u.full_name, st.nis, k.name AS class_name FROM students st JOIN users u ON u.id = st.user_id JOIN classes k ON k.id = st.class_id
            WHERE u.active = 1 AND st.class_id IN (SELECT class_id FROM elearning_course_classes WHERE course_id = :c) ORDER BY k.name, u.full_name', ['c' => $it['course_id']]);
        $submitted = array_column($rows, 'student_id');
        $missing = array_values(array_filter($students, fn ($s) => !in_array($s['id'], $submitted)));
        View::render('elearning/submissions', ['title' => 'Pengumpulan Tugas', 'item' => $it, 'course' => $it['_course'], 'rows' => $rows, 'missing' => $missing]);
    }

    public function grade(string $id): void
    {
        $user = Auth::requireRole('administrator', 'teacher');
        Csrf::verify();
        $s = Database::one('SELECT * FROM elearning_submissions WHERE id = :id', ['id' => $id]);
        if (!$s) $this->notFound();
        $it = $this->item((int) $s['item_id'], $user, true);
        $raw = trim((string) input('score'));
        if ($raw === '') {
            Database::run('UPDATE elearning_submissions SET score = NULL, graded_at = NULL, feedback = :f WHERE id = :id', ['f' => trim((string) input('feedback')) ?: null, 'id' => $s['id']]);
        } else {
            $score = (float) str_replace(',', '.', $raw);
            if ($score < 0 || $score > (float) $it['max_score']) { flash('danger', 'Nilai harus 0 sampai ' . $it['max_score'] . '.'); redirect('elearning/items/' . $it['id'] . '/submissions'); }
            Database::run('UPDATE elearning_submissions SET score = :sc, feedback = :f, graded_at = :n WHERE id = :id', ['sc' => $score, 'f' => trim((string) input('feedback')) ?: null, 'n' => utcnow(), 'id' => $s['id']]);
        }
        flash('success', 'Nilai tersimpan.');
        redirect('elearning/items/' . $it['id'] . '/submissions');
    }

    // ---------- paket materi siap pakai ----------
    private function packageList(): array
    {
        $out = [];
        foreach (glob(BASE_DIR . '/database/packages/*.php') ?: [] as $file) {
            $pkg = require $file;
            if (is_array($pkg) && !empty($pkg['key'])) { $pkg['_file'] = $file; $out[$pkg['key']] = $pkg; }
        }
        return $out;
    }

    public function packages(): void
    {
        $user = Auth::requireRole('administrator', 'teacher');
        $list = $this->packageList();
        View::render('elearning/packages', ['title' => 'Paket Materi Siap Pakai', 'packages' => $list, 'subjects' => $this->subjectsFor($user),
            'classes' => Database::all('SELECT * FROM classes WHERE active = 1 ORDER BY name')]);
    }

    public function packageInstall(): void
    {
        $user = Auth::requireRole('administrator', 'teacher');
        Csrf::verify();
        $list = $this->packageList();
        $pkg = $list[(string) input('package')] ?? null;
        try {
            if (!$pkg) throw new InvalidArgumentException('Paket tidak ditemukan.');
            $subjectId = input_int('subject_id');
            $classIds = array_values(array_unique(array_map('intval', (array) ($_POST['class_ids'] ?? []))));
            $subject = $subjectId ? Database::one('SELECT * FROM subjects WHERE id = :id', ['id' => $subjectId]) : null;
            if (!$subject || ($user['role_name'] === 'teacher' && (int) $subject['teacher_id'] !== (int) $user['id'])) throw new InvalidArgumentException('Pilih mata pelajaran Anda.');
            if (!$classIds) throw new InvalidArgumentException('Pilih minimal satu kelas.');
            $withExam = input('with_exam') === '1' && !empty($pkg['questions']);
            $courseId = $this->installPackage($pkg, $subject, $classIds, $withExam, $user);
            flash('success', 'Paket "' . $pkg['title'] . '" berhasil dipasang sebagai Draf. Periksa materinya, lalu terbitkan.' . ($withExam ? ' Kuis CBT dibuat berstatus draf: atur jadwalnya di menu Ujian.' : ''));
            redirect('elearning/' . $courseId);
        } catch (InvalidArgumentException $e) {
            flash('danger', $e->getMessage());
            redirect('elearning/paket');
        }
    }

    private function installPackage(array $pkg, array $subject, array $classIds, bool $withExam, array $user): int
    {
        $owner = (int) $subject['teacher_id'];
        $now = utcnow();
        Database::beginTransaction();
        try {
            Database::run('INSERT INTO elearning_courses (subject_id, teacher_id, title, description, status, created_at) VALUES (:s,:o,:t,:d,\'draft\',:n)',
                ['s' => $subject['id'], 'o' => $owner, 't' => $pkg['title'], 'd' => $pkg['description'] ?? null, 'n' => $now]);
            $courseId = Database::lastInsertId();
            foreach ($classIds as $k) {
                if (Database::one('SELECT 1 FROM classes WHERE id = :k', ['k' => $k])) Database::run('INSERT INTO elearning_course_classes (course_id, class_id) VALUES (:c,:k)', ['c' => $courseId, 'k' => $k]);
            }
            $topicIds = [];
            foreach ($pkg['topics'] as $i => $name) {
                Database::run('INSERT INTO elearning_topics (course_id, title, position) VALUES (:c,:t,:p)', ['c' => $courseId, 't' => $name, 'p' => $i + 1]);
                $topicIds[$i] = Database::lastInsertId();
            }
            $examId = null;
            if ($withExam) $examId = $this->installPackageExam($pkg, $subject, $classIds, $owner, $now);
            $pos = 0;
            foreach ($pkg['items'] as $it) {
                if ($it['type'] === 'exam' && !$examId) continue;
                Database::run('INSERT INTO elearning_items (course_id, topic_id, item_type, title, content, exam_id, max_score, position, published, created_at)
                    VALUES (:c,:t,:ty,:ti,:co,:e,:m,:p,:pub,:n)',
                    ['c' => $courseId, 't' => $topicIds[$it['topic']] ?? null, 'ty' => $it['type'], 'ti' => $it['title'], 'co' => $it['content'] ?? null,
                     'e' => $it['type'] === 'exam' ? $examId : null, 'm' => $it['max'] ?? 100, 'p' => ++$pos, 'pub' => (int) ($it['published'] ?? 1), 'n' => $now]);
            }
            Database::commit();
            return $courseId;
        } catch (Throwable $e) { Database::rollBack(); throw $e; }
    }

    private function installPackageExam(array $pkg, array $subject, array $classIds, int $owner, string $now): int
    {
        $year = Database::one('SELECT id, semester FROM academic_years WHERE active = 1 ORDER BY id DESC LIMIT 1');
        $ex = $pkg['exam'];
        Database::run('INSERT INTO exams (title, subject_id, teacher_id, academic_year_id, semester, category, start_at, end_at, duration_minutes, question_limit, kkm, token, token_mode,
                token_refresh_minutes, status, max_violations, violation_settings, max_attempts, attempt_score_mode, show_score, random_questions, random_options, allow_previous,
                fullscreen_required, camera_enabled, instructions, created_at)
            VALUES (:t,:s,:o,:y,:sem,\'Ulangan Harian\',NULL,NULL,:d,0,:kkm,:tok,\'fixed\',10,\'draft\',3,:vs,:ma,\'highest\',1,1,1,1,0,0,:ins,:n)',
            ['t' => $ex['title'], 's' => $subject['id'], 'o' => $owner, 'y' => $year['id'] ?? null, 'sem' => $year['semester'] ?? 'Ganjil', 'd' => $ex['duration'], 'kkm' => $ex['kkm'],
             'tok' => strtoupper(bin2hex(random_bytes(3))), 'vs' => json_dumps([]), 'ma' => $ex['max_attempts'], 'ins' => $ex['instructions'] ?? null, 'n' => $now]);
        $examId = Database::lastInsertId();
        foreach ($classIds as $k) {
            if (Database::one('SELECT 1 FROM classes WHERE id = :k', ['k' => $k])) Database::run('INSERT INTO exam_classes (exam_id, class_id) VALUES (:e,:k)', ['e' => $examId, 'k' => $k]);
        }
        $labels = ['A', 'B', 'C', 'D', 'E', 'F', 'G', 'H'];
        foreach ($pkg['questions'] as $n => $q) {
            $type = $q['type'];
            $key = null; $cats = null; $rows = [];
            if ($type === 'single_choice' || $type === 'multiple_choice') {
                $key = $q['key'];
                $correct = array_map('trim', explode(',', $key));
                foreach ($q['options'] as $i => $text) $rows[] = ['label' => $labels[$i], 'text' => $text, 'ok' => in_array($labels[$i], $correct, true) ? 1 : 0, 'match' => null];
            } elseif ($type === 'category') {
                $cats = json_dumps($q['categories']); $map = [];
                foreach ($q['statements'] as $i => [$text, $cat]) { $rows[] = ['label' => $labels[$i], 'text' => $text, 'ok' => 0, 'match' => $cat]; $map[$labels[$i]] = $cat; }
                $key = json_dumps($map);
            } elseif ($type === 'matching') {
                $map = [];
                foreach ($q['pairs'] as $i => [$left, $right]) { $rows[] = ['label' => $labels[$i], 'text' => $left, 'ok' => 0, 'match' => $right]; $map[$labels[$i]] = $right; }
                $i = count($q['pairs']);
                foreach ($q['decoys'] ?? [] as $d) { $rows[] = ['label' => $labels[$i++], 'text' => '', 'ok' => 0, 'match' => $d]; }
                $key = json_dumps($map);
            } elseif ($type === 'short_answer') {
                $key = json_dumps($q['answers']);
            }
            Database::run('INSERT INTO questions (subject_id, class_id, teacher_id, material, question_type, text, answer_key, weight, difficulty, explanation, indicator, cognitive_level, active, created_at, category_labels)
                VALUES (:s,NULL,:o,:m,:ty,:tx,:k,:w,:df,:ex,:ind,:lv,1,:n,:cl)',
                ['s' => $subject['id'], 'o' => $owner, 'm' => $pkg['material'] ?? null, 'ty' => $type, 'tx' => $q['text'], 'k' => $key, 'w' => $q['weight'], 'df' => $q['diff'],
                 'ex' => $q['explanation'] ?? null, 'ind' => $q['indicator'] ?? null, 'lv' => $q['level'] ?? null, 'n' => $now, 'cl' => $cats]);
            $qid = Database::lastInsertId();
            foreach ($rows as $pos => $r) {
                Database::run('INSERT INTO question_options (question_id, label, text, is_correct, position, match_key) VALUES (:q,:l,:t,:ok,:p,:m)',
                    ['q' => $qid, 'l' => $r['label'], 't' => $r['text'], 'ok' => $r['ok'], 'p' => $pos + 1, 'm' => $r['match']]);
            }
            Database::run('INSERT INTO exam_questions (exam_id, question_id, position) VALUES (:e,:q,:p)', ['e' => $examId, 'q' => $qid, 'p' => $n + 1]);
        }
        return $examId;
    }

    // ---------- progres ----------
    public function progress(string $id): void
    {
        $user = Auth::requireRole('administrator', 'teacher');
        $c = $this->course((int) $id, $user, true);
        $items = $this->courseItems((int) $c['id'], true);
        $students = Database::all('SELECT u.id, u.full_name, st.nis, k.name AS class_name FROM students st JOIN users u ON u.id = st.user_id JOIN classes k ON k.id = st.class_id
            WHERE u.active = 1 AND st.class_id IN (SELECT class_id FROM elearning_course_classes WHERE course_id = :c) ORDER BY k.name, u.full_name', ['c' => $c['id']]);
        $matrix = []; $itemDone = [];
        foreach ($students as $s) {
            $m = $this->doneMap($items, (int) $s['id']);
            $matrix[$s['id']] = $m;
            foreach ($m as $iid => $d) $itemDone[$iid] = ($itemDone[$iid] ?? 0) + ($d ? 1 : 0);
        }
        View::render('elearning/progress', ['title' => 'Progres Belajar', 'course' => $c, 'items' => $items, 'students' => $students, 'matrix' => $matrix, 'item_done' => $itemDone, 'types' => self::ITEM_TYPES]);
    }

    // ================= v8: pengumuman, diskusi, presensi, rekap nilai =================

    public function announcementCreate(string $id): void
    {
        $user = Auth::requireRole('administrator', 'teacher');
        Csrf::verify();
        $c = $this->course((int) $id, $user, true);
        $title = trim((string) input('title'));
        $body = trim((string) input('body'));
        if ($title === '') {
            flash('danger', 'Judul pengumuman wajib diisi.');
        } else {
            Database::run('INSERT INTO elearning_announcements (course_id, author_id, title, body, pinned, created_at) VALUES (:c,:a,:t,:b,:p,:n)',
                ['c' => $c['id'], 'a' => $user['id'], 't' => mb_substr($title, 0, 200), 'b' => mb_substr($body, 0, 5000) ?: null, 'p' => input('pinned') === '1' ? 1 : 0, 'n' => utcnow()]);
            flash('success', 'Pengumuman diterbitkan.');
        }
        redirect('elearning/' . $c['id']);
    }

    public function announcementDelete(string $id): void
    {
        $user = Auth::requireRole('administrator', 'teacher');
        Csrf::verify();
        $a = Database::one('SELECT * FROM elearning_announcements WHERE id = :id', ['id' => $id]);
        if (!$a) $this->notFound();
        $c = $this->course((int) $a['course_id'], $user, true);
        Database::run('DELETE FROM elearning_announcements WHERE id = :id', ['id' => $a['id']]);
        flash('success', 'Pengumuman dihapus.');
        redirect('elearning/' . $c['id']);
    }

    public function commentCreate(string $id): void
    {
        $user = $this->actor();
        Csrf::verify();
        $it = $this->item((int) $id, $user);
        $body = trim((string) input('body'));
        $parent = input_int('parent_id');
        if ($parent && !Database::one('SELECT 1 FROM elearning_comments WHERE id = :p AND item_id = :i', ['p' => $parent, 'i' => $it['id']])) $parent = null;
        if ($body === '') {
            flash('danger', 'Isi komentar tidak boleh kosong.');
        } else {
            Database::run('INSERT INTO elearning_comments (item_id, user_id, parent_id, body, created_at) VALUES (:i,:u,:p,:b,:n)',
                ['i' => $it['id'], 'u' => $user['id'], 'p' => $parent, 'b' => mb_substr($body, 0, 3000), 'n' => utcnow()]);
        }
        redirect('elearning/items/' . $it['id'] . '#diskusi');
    }

    public function commentDelete(string $id): void
    {
        $user = $this->actor();
        Csrf::verify();
        $cm = Database::one('SELECT * FROM elearning_comments WHERE id = :id', ['id' => $id]);
        if (!$cm) $this->notFound();
        $it = $this->item((int) $cm['item_id'], $user);
        if (!$this->isManager($user) && (int) $cm['user_id'] !== (int) $user['id']) { http_response_code(403); View::render('errors/403', []); exit; }
        Database::run('DELETE FROM elearning_comments WHERE id = :id OR parent_id = :id2', ['id' => $cm['id'], 'id2' => $cm['id']]);
        redirect('elearning/items/' . $it['id'] . '#diskusi');
    }

    /** Siswa peserta kelas belajar (kelas yang dipilih, siswa aktif). */
    private function courseStudents(int $courseId): array
    {
        return Database::all('SELECT u.id, u.full_name, st.nis, k.name AS class_name FROM students st JOIN users u ON u.id = st.user_id JOIN classes k ON k.id = st.class_id
            WHERE u.active = 1 AND st.class_id IN (SELECT class_id FROM elearning_course_classes WHERE course_id = :c) ORDER BY k.name, u.full_name', ['c' => $courseId]);
    }

    public function attendance(string $id): void
    {
        $user = $this->actor();
        $manage = $this->isManager($user);
        $c = $this->course((int) $id, $user);
        $sessions = Database::all('SELECT * FROM elearning_attendance_sessions WHERE course_id = :c ORDER BY meeting_date DESC, id DESC', ['c' => $c['id']]);
        $recap = [];
        if ($manage) {
            foreach (Database::all('SELECT session_id, status, COUNT(*) n FROM elearning_attendance WHERE session_id IN (' . $this->in(array_column($sessions, 'id')) . ') GROUP BY session_id, status') as $r) {
                $recap[(int) $r['session_id']][$r['status']] = (int) $r['n'];
            }
        }
        $mine = [];
        if (!$manage) {
            foreach (Database::all('SELECT session_id, status, note FROM elearning_attendance WHERE student_id = :s AND session_id IN (' . $this->in(array_column($sessions, 'id')) . ')', ['s' => $user['id']]) as $r) $mine[(int) $r['session_id']] = $r;
        }
        View::render('elearning/attendance', ['title' => 'Presensi', 'course' => $c, 'sessions' => $sessions, 'recap' => $recap, 'mine' => $mine, 'manage' => $manage]);
    }

    public function attendanceCreate(string $id): void
    {
        $user = Auth::requireRole('administrator', 'teacher');
        Csrf::verify();
        $c = $this->course((int) $id, $user, true);
        $title = trim((string) input('title'));
        $date = trim((string) input('meeting_date'));
        if ($title === '' || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
            flash('danger', 'Judul pertemuan dan tanggal wajib diisi.');
            redirect('elearning/' . $c['id'] . '/attendance');
        }
        Database::run('INSERT INTO elearning_attendance_sessions (course_id, title, meeting_date, created_at) VALUES (:c,:t,:d,:n)', ['c' => $c['id'], 't' => mb_substr($title, 0, 200), 'd' => $date, 'n' => utcnow()]);
        redirect('elearning/attendance/' . Database::lastInsertId());
    }

    private function attendanceSession(int $id, array $user): array
    {
        $s = Database::one('SELECT * FROM elearning_attendance_sessions WHERE id = :id', ['id' => $id]);
        if (!$s) $this->notFound();
        $this->course((int) $s['course_id'], $user, true);
        return $s;
    }

    public function attendanceSheet(string $id): void
    {
        $user = Auth::requireRole('administrator', 'teacher');
        $s = $this->attendanceSession((int) $id, $user);
        $c = $this->course((int) $s['course_id'], $user, true);
        $students = $this->courseStudents((int) $c['id']);
        $existing = [];
        foreach (Database::all('SELECT * FROM elearning_attendance WHERE session_id = :s', ['s' => $s['id']]) as $r) $existing[(int) $r['student_id']] = $r;
        View::render('elearning/attendance_sheet', ['title' => 'Lembar Presensi', 'course' => $c, 'session' => $s, 'students' => $students, 'existing' => $existing]);
    }

    public function attendanceSave(string $id): void
    {
        $user = Auth::requireRole('administrator', 'teacher');
        Csrf::verify();
        $s = $this->attendanceSession((int) $id, $user);
        $valid = array_column($this->courseStudents((int) $s['course_id']), 'id');
        $status = (array) ($_POST['status'] ?? []);
        $notes = (array) ($_POST['note'] ?? []);
        foreach ($valid as $sid) {
            $st = strtoupper((string) ($status[$sid] ?? 'H'));
            if (!in_array($st, ['H', 'S', 'I', 'A'], true)) $st = 'H';
            Database::run('INSERT INTO elearning_attendance (session_id, student_id, status, note) VALUES (:s,:st,:x,:n)
                ON DUPLICATE KEY UPDATE status = VALUES(status), note = VALUES(note)',
                ['s' => $s['id'], 'st' => $sid, 'x' => $st, 'n' => mb_substr(trim((string) ($notes[$sid] ?? '')), 0, 200) ?: null]);
        }
        flash('success', 'Presensi tersimpan.');
        redirect('elearning/' . $s['course_id'] . '/attendance');
    }

    public function attendanceDelete(string $id): void
    {
        $user = Auth::requireRole('administrator', 'teacher');
        Csrf::verify();
        $s = $this->attendanceSession((int) $id, $user);
        Database::run('DELETE FROM elearning_attendance_sessions WHERE id = :id', ['id' => $s['id']]);
        flash('success', 'Pertemuan dihapus.');
        redirect('elearning/' . $s['course_id'] . '/attendance');
    }

    /** Rekap nilai: tugas (nilai/maks), kuis CBT (persentase terbaik), kehadiran, dan rata-rata. Siswa hanya melihat barisnya sendiri. */
    public function grades(string $id): void
    {
        $user = $this->actor();
        $manage = $this->isManager($user);
        $c = $this->course((int) $id, $user);
        $items = array_values(array_filter($this->courseItems((int) $c['id'], !$manage), fn ($i) => in_array($i['item_type'], ['assignment', 'exam'], true)));
        $students = $manage ? $this->courseStudents((int) $c['id'])
            : [['id' => $user['id'], 'full_name' => $user['full_name'] ?? '', 'nis' => '', 'class_name' => '']];
        $subs = [];
        $aIds = array_column(array_filter($items, fn ($i) => $i['item_type'] === 'assignment'), 'id');
        if ($aIds) foreach (Database::all('SELECT item_id, student_id, score FROM elearning_submissions WHERE item_id IN (' . $this->in($aIds) . ')') as $r) $subs[(int) $r['item_id']][(int) $r['student_id']] = $r['score'];
        $exam = [];
        $eIds = array_filter(array_column(array_filter($items, fn ($i) => $i['item_type'] === 'exam'), 'exam_id'));
        if ($eIds) foreach (Database::all('SELECT exam_id, student_id, MAX(percentage) pct FROM student_exam_sessions WHERE submitted_at IS NOT NULL AND exam_id IN (' . $this->in($eIds) . ') GROUP BY exam_id, student_id') as $r) $exam[(int) $r['exam_id']][(int) $r['student_id']] = (float) $r['pct'];
        $att = [];
        $sessIds = array_column(Database::all('SELECT id FROM elearning_attendance_sessions WHERE course_id = :c', ['c' => $c['id']]), 'id');
        $sessTotal = count($sessIds);
        if ($sessIds) foreach (Database::all('SELECT student_id, SUM(status = \'H\') h FROM elearning_attendance WHERE session_id IN (' . $this->in($sessIds) . ') GROUP BY student_id') as $r) $att[(int) $r['student_id']] = (int) $r['h'];

        $rows = [];
        foreach ($students as $s) {
            $sid = (int) $s['id'];
            $cells = []; $sum = 0.0; $n = 0;
            foreach ($items as $it) {
                $pct = null;
                if ($it['item_type'] === 'assignment') {
                    $sc = $subs[(int) $it['id']][$sid] ?? null;
                    if ($sc !== null && $sc !== '') $pct = (float) $sc * 100 / max(1e-9, (float) $it['max_score']);
                } elseif ($it['exam_id']) {
                    $pct = $exam[(int) $it['exam_id']][$sid] ?? null;
                }
                $cells[(int) $it['id']] = $pct;
                if ($pct !== null) { $sum += $pct; $n++; }
            }
            $rows[] = ['s' => $s, 'cells' => $cells, 'avg' => $n ? $sum / $n : null, 'hadir' => $att[$sid] ?? 0];
        }
        if ($manage && ($_GET['format'] ?? '') === 'csv') {
            while (ob_get_level()) ob_end_clean();
            header('Content-Type: text/csv; charset=utf-8');
            header('Content-Disposition: attachment; filename="rekap-nilai-' . (int) $c['id'] . '.csv"');
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, array_merge(['Nama', 'NIS', 'Kelas'], array_map(fn ($i) => $i['title'] . ' (%)', $items), ['Rata-rata (%)', 'Hadir', 'Pertemuan']), ';', '"', '');
            foreach ($rows as $r) {
                fputcsv($out, array_merge([$r['s']['full_name'], $r['s']['nis'], $r['s']['class_name']],
                    array_map(fn ($i) => $r['cells'][(int) $i['id']] === null ? '' : number_format($r['cells'][(int) $i['id']], 1, ',', ''), $items),
                    [$r['avg'] === null ? '' : number_format($r['avg'], 1, ',', ''), $r['hadir'], $sessTotal]), ';', '"', '');
            }
            fclose($out);
            exit;
        }
        View::render('elearning/grades', ['title' => 'Rekap Nilai', 'course' => $c, 'items' => $items, 'rows' => $rows, 'manage' => $manage, 'sess_total' => $sessTotal]);
    }
}
