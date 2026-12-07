<?php
declare(strict_types=1);

class TeacherController
{
    private function ownedSubject(int $id, array $user): array
    {
        $subject = Database::one('SELECT * FROM subjects WHERE id = :id', ['id' => $id]);
        if (!$subject) { http_response_code(404); exit('Mapel tidak ditemukan.'); }
        if ($user['role_name'] !== 'administrator' && (int) $subject['teacher_id'] !== (int) $user['id']) {
            http_response_code(403); exit('Bukan mapel Anda.');
        }
        return $subject;
    }

    private function ownedExam(int $id, array $user): array
    {
        $exam = Database::one('SELECT * FROM exams WHERE id = :id', ['id' => $id]);
        if (!$exam) { http_response_code(404); exit('Ujian tidak ditemukan.'); }
        if ($user['role_name'] === 'proctor') {
            return $exam; // proktor boleh memantau semua ujian
        }
        if ($user['role_name'] !== 'administrator' && (int) $exam['teacher_id'] !== (int) $user['id']) {
            http_response_code(403); exit('Bukan ujian Anda.');
        }
        return $exam;
    }

    private function ownedQuestion(int $id, array $user): array
    {
        $q = Database::one('SELECT * FROM questions WHERE id = :id', ['id' => $id]);
        if (!$q) { http_response_code(404); exit('Soal tidak ditemukan.'); }
        if ($user['role_name'] !== 'administrator' && (int) $q['teacher_id'] !== (int) $user['id']) {
            http_response_code(403); exit('Bukan soal Anda.');
        }
        return $q;
    }

    public function dashboard(): void
    {
        $user = Auth::requireRole('teacher', 'administrator');
        $isAdmin = $user['role_name'] === 'administrator';
        $examFilter = $isAdmin ? '' : 'WHERE teacher_id = :tid';
        $params = $isAdmin ? [] : ['tid' => $user['id']];
        $examIds = array_map(fn ($r) => (int) $r['id'], Database::all("SELECT id FROM exams {$examFilter}", $params));
        $stats = [
            'exams' => count($examIds),
            'questions' => (int) Database::one('SELECT COUNT(*) c FROM questions ' . ($isAdmin ? '' : 'WHERE teacher_id = :tid'), $isAdmin ? [] : ['tid' => $user['id']])['c'],
            'participants' => 0, 'active' => 0, 'upcoming' => 0, 'average' => 0,
        ];
        if ($examIds) {
            $in = implode(',', $examIds);
            $stats['participants'] = (int) Database::one("SELECT COUNT(*) c FROM student_exam_sessions WHERE exam_id IN ({$in})")['c'];
            $stats['active'] = (int) Database::one("SELECT COUNT(*) c FROM exams WHERE id IN ({$in}) AND status IN ('scheduled','ongoing')")['c'];
            $stats['upcoming'] = (int) Database::one("SELECT COUNT(*) c FROM exams WHERE id IN ({$in}) AND start_at > :now", ['now' => utcnow()])['c'];
            $avg = Database::one("SELECT AVG(percentage) a FROM student_exam_sessions WHERE exam_id IN ({$in})")['a'];
            $stats['average'] = $avg !== null ? round((float) $avg, 2) : 0;
        }
        $recentExams = Database::all("SELECT * FROM exams {$examFilter} ORDER BY created_at DESC LIMIT 8", $params);
        View::render('teacher/dashboard', ['title' => 'Dashboard Guru', 'stats' => $stats, 'recent_exams' => $recentExams]);
    }

    // ---------- Mata Pelajaran ----------
    public function subjects(): void
    {
        $user = Auth::requireRole('teacher', 'administrator');
        if ($_SERVER['REQUEST_METHOD'] === 'POST') { $this->subjectsCreate(); return; }
        $isAdmin = $user['role_name'] === 'administrator';
        $rows = Database::all('SELECT * FROM subjects ' . ($isAdmin ? '' : 'WHERE teacher_id = :tid') . ' ORDER BY name', $isAdmin ? [] : ['tid' => $user['id']]);
        View::render('teacher/subjects', ['title' => 'Mata Pelajaran', 'subjects' => $rows, 'subject_groups' => SUBJECT_GROUPS]);
    }

    public function subjectsCreate(): void
    {
        $user = Auth::requireRole('teacher', 'administrator');
        Csrf::verify();
        $code = strtoupper(trim((string) input('code')));
        $name = trim((string) input('name'));
        if (!$code || !$name) {
            flash('danger', 'Kode dan nama mata pelajaran wajib diisi.');
        } elseif (Database::one('SELECT id FROM subjects WHERE code = :c', ['c' => $code])) {
            flash('danger', 'Kode mata pelajaran sudah digunakan.');
        } else {
            $kelompok = array_key_exists((string) input('kelompok'), SUBJECT_GROUPS) ? input('kelompok') : 'A';
            Database::run(
                'INSERT INTO subjects (code, name, description, default_kkm, kelompok, teacher_id, active, created_at)
                 VALUES (:code, :name, :desc, :kkm, :kel, :tid, 1, :now)',
                ['code' => $code, 'name' => $name, 'desc' => input('description'), 'kkm' => input_float('default_kkm', 75.0),
                 'kel' => $kelompok, 'tid' => $user['id'], 'now' => utcnow()]
            );
            flash('success', 'Mata pelajaran berhasil ditambahkan.');
        }
        redirect('/guru/subjects');
    }

    public function subjectToggle(string $id): void
    {
        $user = Auth::requireRole('teacher', 'administrator');
        Csrf::verify();
        $s = $this->ownedSubject((int) $id, $user);
        Database::run('UPDATE subjects SET active = :a WHERE id = :id', ['a' => $s['active'] ? 0 : 1, 'id' => $s['id']]);
        redirect('/guru/subjects');
    }

    public function subjectEditForm(string $id): void
    {
        $user = Auth::requireRole('teacher', 'administrator');
        $s = $this->ownedSubject((int) $id, $user);
        View::render('teacher/subject_form', ['title' => 'Ubah Mapel', 'subject' => $s, 'subject_groups' => SUBJECT_GROUPS]);
    }

    public function subjectEditSubmit(string $id): void
    {
        $user = Auth::requireRole('teacher', 'administrator');
        Csrf::verify();
        $s = $this->ownedSubject((int) $id, $user);
        $code = strtoupper(trim((string) input('code')));
        $name = trim((string) input('name'));
        $dup = Database::one('SELECT id FROM subjects WHERE code = :c AND id != :id', ['c' => $code, 'id' => $s['id']]);
        if (!$code || !$name || $dup) {
            flash('danger', 'Kode/nama tidak valid atau kode sudah digunakan.');
            redirect('/guru/subjects/' . $s['id'] . '/edit');
        }
        $kelompok = array_key_exists((string) input('kelompok'), SUBJECT_GROUPS) ? input('kelompok') : 'A';
        Database::run(
            'UPDATE subjects SET code=:code, name=:name, default_kkm=:kkm, kelompok=:kel, description=:desc WHERE id=:id',
            ['code' => $code, 'name' => $name, 'kkm' => input_float('default_kkm', 75.0), 'kel' => $kelompok, 'desc' => input('description'), 'id' => $s['id']]
        );
        flash('success', 'Mata pelajaran berhasil diperbarui.');
        redirect('/guru/subjects');
    }

    public function subjectDelete(string $id): void
    {
        $user = Auth::requireRole('teacher', 'administrator');
        Csrf::verify();
        $s = $this->ownedSubject((int) $id, $user);
        $used = Database::one('SELECT id FROM questions WHERE subject_id = :id LIMIT 1', ['id' => $s['id']])
            || Database::one('SELECT id FROM exams WHERE subject_id = :id LIMIT 1', ['id' => $s['id']]);
        if ($used) {
            Database::run('UPDATE subjects SET active = 0 WHERE id = :id', ['id' => $s['id']]);
            flash('warning', 'Mapel sudah digunakan pada ujian dan dinonaktifkan agar riwayat tetap aman.');
        } else {
            Database::run('DELETE FROM subjects WHERE id = :id', ['id' => $s['id']]);
            flash('success', 'Mata pelajaran berhasil dihapus.');
        }
        redirect('/guru/subjects');
    }

    /** Hapus semua soal dalam satu mapel (butuh ketik HAPUS). Mode "unused" hanya soal yang belum dipakai ujian. */
    public function subjectQuestionsDelete(string $id): void
    {
        $user = Auth::requireRole('teacher', 'administrator');
        Csrf::verify();
        $s = $this->ownedSubject((int) $id, $user);
        if (strtoupper(trim((string) ($_POST['confirm'] ?? ''))) !== 'HAPUS') {
            flash('danger', 'Penghapusan dibatalkan: ketik HAPUS pada kolom konfirmasi.');
            redirect('/guru/subjects');
        }
        $mode = ($_POST['mode'] ?? 'unused') === 'all' ? 'all' : 'unused';
        $sql = 'SELECT id FROM questions WHERE subject_id = :sid';
        $params = ['sid' => $s['id']];
        if ($user['role_name'] !== 'administrator') { $sql .= ' AND teacher_id = :tid'; $params['tid'] = $user['id']; }
        $ids = array_map(fn ($r) => (int) $r['id'], Database::all($sql, $params));
        if (!$ids) { flash('info', 'Mapel ini tidak memiliki soal.'); redirect('/guru/subjects'); }
        $in = implode(',', $ids);
        $busy = Database::one(
            "SELECT COUNT(*) AS c FROM exam_questions eq JOIN student_exam_sessions ses ON ses.exam_id = eq.exam_id
             WHERE eq.question_id IN ({$in}) AND ses.status = 'in_progress'"
        );
        if ((int) ($busy['c'] ?? 0) > 0) {
            flash('danger', 'Tidak bisa menghapus: ada ujian yang sedang berlangsung memakai soal mapel ini.');
            redirect('/guru/subjects');
        }
        $skipped = 0;
        if ($mode === 'unused') {
            $used = array_map(fn ($r) => (int) $r['question_id'], Database::all(
                "SELECT DISTINCT question_id FROM exam_questions WHERE question_id IN ({$in})
                 UNION SELECT DISTINCT question_id FROM student_answers WHERE question_id IN ({$in})"
            ));
            $skipped = count($used);
            $ids = array_values(array_diff($ids, $used));
            $in = $ids ? implode(',', $ids) : '0';
        }
        $count = count($ids);
        if ($count) {
            Database::beginTransaction();
            try {
                Database::run("DELETE FROM student_answers WHERE question_id IN ({$in})");
                Database::run("DELETE FROM questions WHERE id IN ({$in})"); // opsi & tautan ujian ikut terhapus (CASCADE)
                Database::commit();
            } catch (Throwable $e) {
                Database::rollBack();
                flash('danger', 'Gagal menghapus soal: ' . $e->getMessage());
                redirect('/guru/subjects');
            }
        }
        flash($count ? 'success' : 'info', "{$count} soal pada mapel \"{$s['name']}\" dihapus." . ($skipped ? " {$skipped} soal dilewati karena sudah dipakai ujian." : ''));
        redirect('/guru/subjects');
    }

    // ---------- Bank Soal ----------
    public function questions(): void
    {
        $user = Auth::requireRole('teacher', 'administrator');
        $isAdmin = $user['role_name'] === 'administrator';
        $where = $isAdmin ? [] : ['teacher_id = :tid'];
        $params = $isAdmin ? [] : ['tid' => $user['id']];
        if ($sid = (int) ($_GET['subject_id'] ?? 0)) { $where[] = 'subject_id = :sid'; $params['sid'] = $sid; }
        if ($type = trim((string) ($_GET['type'] ?? ''))) { $where[] = 'question_type = :t'; $params['t'] = $type; }
        if ($q = trim((string) ($_GET['q'] ?? ''))) { $where[] = 'text LIKE :q'; $params['q'] = '%' . $q . '%'; }
        $sql = 'SELECT * FROM questions' . ($where ? ' WHERE ' . implode(' AND ', $where) : '') . ' ORDER BY id DESC';
        $questions = Database::all($sql, $params);
        $subjects = Database::all('SELECT * FROM subjects ' . ($isAdmin ? '' : 'WHERE teacher_id = :tid') . ' ORDER BY name', $isAdmin ? [] : ['tid' => $user['id']]);
        View::render('teacher/questions', ['title' => 'Bank Soal', 'questions' => $questions, 'subjects' => $subjects]);
    }

    // ---------- Impor Soal dari Word (.docx) ----------
    public function questionsImportForm(): void
    {
        $user = Auth::requireRole('teacher', 'administrator');
        $isAdmin = $user['role_name'] === 'administrator';
        $subjects = Database::all('SELECT * FROM subjects WHERE active = 1' . ($isAdmin ? '' : ' AND teacher_id = :tid') . ' ORDER BY name', $isAdmin ? [] : ['tid' => $user['id']]);
        $classes = Database::all('SELECT * FROM classes WHERE active = 1 ORDER BY name');
        View::render('teacher/question_import', ['title' => 'Impor Soal dari Word', 'subjects' => $subjects, 'classes' => $classes, 'result' => null]);
    }

    public function questionsImportSubmit(): void
    {
        $user = Auth::requireRole('teacher', 'administrator');
        Csrf::verify();
        $isAdmin = $user['role_name'] === 'administrator';
        $subjects = Database::all('SELECT * FROM subjects WHERE active = 1' . ($isAdmin ? '' : ' AND teacher_id = :tid') . ' ORDER BY name', $isAdmin ? [] : ['tid' => $user['id']]);
        $classes = Database::all('SELECT * FROM classes WHERE active = 1 ORDER BY name');

        if (empty($_FILES['docx']['name']) || $_FILES['docx']['error'] !== UPLOAD_ERR_OK) {
            flash('danger', 'Pilih file Word (.docx) atau Excel (.xlsx / .csv) terlebih dahulu.');
            redirect('/guru/questions/import');
        }
        $origName = (string) $_FILES['docx']['name'];
        $fileExt = strtolower(pathinfo($origName, PATHINFO_EXTENSION));
        if (!in_array($fileExt, ['docx', 'xlsx', 'csv'], true)) {
            flash('danger', 'File harus berformat .docx (Word), .xlsx (Excel), atau .csv.');
            redirect('/guru/questions/import');
        }

        $subject = $this->ownedSubject((int) input_int('subject_id', 0), $user);
        $classId = input_int('class_id');
        if ($classId) {
            $cls = Database::one('SELECT id FROM classes WHERE id = :id', ['id' => $classId]);
            if (!$cls) $classId = null;
        }
        $defaultActive = 1;

        try {
            $tmp = $_FILES['docx']['tmp_name'];
            // .xlsx/.csv = tabel; .docx = tabel bila ada tabel ber-judul kolom soal, selain itu format daftar bernomor.
            $asTable = $fileExt !== 'docx' || (input('format', 'auto') !== 'list' && DocxImporter::docxHasQuestionTable($tmp));
            $parsed = $asTable ? DocxImporter::parseTableFile($tmp, $fileExt) : DocxImporter::parseListFormatFull($tmp);
            $rawQuestions = $parsed['questions'];
            $rawPassages = $parsed['passages'];
        } catch (Throwable $e) {
            flash('danger', 'Gagal membaca file: ' . $e->getMessage());
            redirect('/guru/questions/import');
        }

        $failures = [];
        // Wacana bersama (Wacana: ... Akhir Wacana) dibuat lebih dulu; hanya yang dipakai soal.
        $passageIds = [];
        $passageNotes = [];
        $usedPassages = array_unique(array_filter(array_map(fn ($q) => $q['passage'] ?? null, $rawQuestions), fn ($v) => $v !== null));
        foreach ($usedPassages as $pi) {
            $rp = $rawPassages[$pi];
            $imgName = null;
            try {
                if (!empty($rp['images'])) {
                    $img = $rp['images'][0];
                    $imgName = save_image_blob($img['blob'], $img['name'], 'uploads/passages', 'wacana-' . ($pi + 1));
                }
                $kind = $rp['kind'] !== '' ? $rp['kind'] : (Toefl::normalizeSection($rp['section'] ?? null) === 'listening' ? 'listening' : 'reading');
                $title = mb_substr(trim($rp['title']) !== '' ? trim($rp['title']) : 'Wacana ' . ($pi + 1), 0, 200);
                Database::run(
                    'INSERT INTO question_passages (subject_id, teacher_id, title, kind, content, image_filename, audio_filename, audio_max_plays, created_at)
                     VALUES (:sid,:tid,:t,:k,:c,:img,NULL,:mp,:now)',
                    ['sid' => $subject['id'], 'tid' => $subject['teacher_id'], 't' => $title, 'k' => $kind,
                     'c' => RichText::sanitize(passage_html(implode("\n", $rp['lines']))), 'img' => $imgName,
                     'mp' => $kind === 'listening' ? 1 : 0, 'now' => utcnow()]
                );
                $passageIds[$pi] = Database::lastInsertId();
                if ($kind === 'listening') $passageNotes[] = $title;
            } catch (Throwable $e) {
                $failures[] = ['number' => '-', 'text' => 'Wacana: ' . mb_strimwidth((string) $rp['title'], 0, 60, '...'), 'reason' => $e->getMessage()];
            }
        }

        $imported = 0;
        $byType = [];
        foreach ($rawQuestions as $raw) {
            $savedFiles = [];
            try {
                Database::beginTransaction();
                $qtype = $this->inferImportedType($raw);
                $text = RichText::sanitize($raw['text']);
                if (!$text) throw new InvalidArgumentException('teks pertanyaan kosong');
                $weight = is_numeric($raw['weight']) ? (float) $raw['weight'] : 1.0;
                if ($weight <= 0) $weight = 1.0;

                $questionImageName = null;
                if (!empty($raw['question_images'])) {
                    $img = $raw['question_images'][0];
                    $questionImageName = save_image_blob($img['blob'], $img['name'], 'uploads/questions', 'soal-' . $raw['number']);
                    $savedFiles[] = storage_path('uploads/questions') . '/' . $questionImageName;
                }

                $answerKey = null;
                $categoryLabels = null;
                $correctSet = array_filter(array_map('trim', explode(',', strtoupper($raw['answer_raw']))));
                $matchingRows = [];
                if ($qtype === 'short_answer') {
                    $sourceAlts = $raw['answer_text'] !== '' ? $raw['answer_text'] : implode('|', $raw['options']);
                    $alts = array_values(array_filter(array_map('trim', explode('|', $sourceAlts))));
                    if (empty($alts)) throw new InvalidArgumentException('isian singkat memerlukan kunci jawaban (baris answer:)');
                    $answerKey = json_dumps($alts);
                } elseif ($qtype === 'matching') {
                    [$matchingRows, $mapping] = $this->buildMatchingRows($raw);
                    $answerKey = json_dumps($mapping);
                } elseif ($qtype === 'category') {
                    [$matchingRows, $mapping, $categoryList] = $this->buildCategoryRows($raw);
                    $answerKey = json_dumps($mapping);
                    $categoryLabels = json_dumps($categoryList);
                } elseif ($qtype !== 'essay') {
                    $answerKey = implode(',', $correctSet) ?: null;
                }

                $level = strtoupper(trim((string) ($raw['cognitive_level'] ?? '')));
                if ($level !== '' && !preg_match('/^(C[1-6]|L[1-3]|LOTS|MOTS|HOTS)$/', $level)) $level = '';

                Database::run(
                    'INSERT INTO questions (subject_id, class_id, teacher_id, material, question_type, text, image_filename,
                        audio_filename, answer_key, weight, difficulty, explanation, indicator, cognitive_level, active, created_at, category_labels, passage_id, section)
                     VALUES (:sid,:cid,:tid,:mat,:qt,:text,:img,NULL,:ak,:w,:diff,:expl,:ind,:lvl,:act,:now,:cl,:pid,:sec)',
                    [
                        'sid' => $subject['id'], 'cid' => $classId, 'tid' => $subject['teacher_id'],
                        'mat' => trim((string) $raw['material']), 'qt' => $qtype, 'text' => $text, 'img' => $questionImageName,
                        'ak' => $answerKey, 'w' => $weight, 'diff' => 'sedang', 'expl' => trim((string) $raw['explanation']),
                        'ind' => trim((string) ($raw['indicator'] ?? '')) ?: null, 'lvl' => $level ?: null,
                        'act' => $defaultActive, 'now' => utcnow(), 'cl' => $categoryLabels,
                        'pid' => isset($raw['passage'], $passageIds[$raw['passage']]) ? $passageIds[$raw['passage']] : null,
                        'sec' => mb_substr(trim((string) ($raw['section'] ?? '')), 0, 40) ?: null,
                    ]
                );
                $questionId = Database::lastInsertId();

                if ($qtype === 'matching' || $qtype === 'category') {
                    foreach ($matchingRows as $row) {
                        Database::run(
                            'INSERT INTO question_options (question_id, label, text, image_filename, is_correct, position, match_key)
                             VALUES (:qid, :label, :text, NULL, 0, :pos, :mk)',
                            ['qid' => $questionId, 'label' => $row['label'], 'text' => $row['text'], 'pos' => $row['pos'], 'mk' => $row['match_key']]
                        );
                    }
                }

                if (in_array($qtype, ['single_choice', 'multiple_choice', 'true_false'], true)) {
                    $presentLabels = [];
                    $pos = 0;
                    foreach (['A', 'B', 'C', 'D', 'E'] as $label) {
                        $optText = trim((string) ($raw['options'][$label] ?? ''));
                        $optImageName = null;
                        if (!empty($raw['option_images'][$label])) {
                            $img = $raw['option_images'][$label][0];
                            $optImageName = save_image_blob($img['blob'], $img['name'], 'uploads/options', 'opsi-' . $raw['number'] . '-' . strtolower($label));
                            $savedFiles[] = storage_path('uploads/options') . '/' . $optImageName;
                        }
                        if ($optText === '' && !$optImageName) continue;
                        $pos++;
                        $presentLabels[] = $label;
                        Database::run(
                            'INSERT INTO question_options (question_id, label, text, image_filename, is_correct, position, match_key)
                             VALUES (:qid, :label, :text, :img, :ic, :pos, NULL)',
                            ['qid' => $questionId, 'label' => $label, 'text' => $optText, 'img' => $optImageName,
                             'ic' => in_array($label, $correctSet, true) ? 1 : 0, 'pos' => $pos]
                        );
                    }
                    $singleAnswer = count($correctSet) === 1 ? reset($correctSet) : null;
                    if (in_array($qtype, ['single_choice', 'true_false'], true) && (count($presentLabels) < 2 || $singleAnswer === null || !in_array($singleAnswer, $presentLabels, true))) {
                        throw new InvalidArgumentException('pilihan/kunci pilihan ganda tidak valid (minimal 2 opsi, 1 kunci yang cocok)');
                    }
                    if ($qtype === 'multiple_choice' && (count($presentLabels) < 2 || empty($correctSet) || count(array_diff($correctSet, $presentLabels)) > 0)) {
                        throw new InvalidArgumentException('pilihan/kunci PG kompleks tidak valid');
                    }
                }
                Database::commit();
                $imported++;
                $byType[$qtype] = ($byType[$qtype] ?? 0) + 1;
            } catch (Throwable $e) {
                Database::rollBack();
                foreach ($savedFiles as $f) { @unlink($f); }
                $failures[] = ['number' => $raw['number'] ?? '?', 'text' => mb_strimwidth($raw['text'] ?? '', 0, 80, '...'), 'reason' => $e->getMessage()];
            }
        }

        flash($imported > 0 ? 'success' : 'warning', "{$imported} soal berhasil diimpor dari " . count($rawQuestions) . ' soal yang terbaca.');
        View::render('teacher/question_import', [
            'title' => 'Hasil Impor Soal', 'subjects' => $subjects, 'classes' => $classes,
            'result' => ['imported' => $imported, 'total' => count($rawQuestions), 'failures' => $failures, 'by_type' => $byType,
                         'passages' => count($passageIds), 'listening_passages' => $passageNotes],
        ]);
    }

    /**
     * Ubah blok "Kolom A / Kolom B / answer: 1-A,..." hasil parser menjadi baris opsi + kunci.
     * Baris opsi: label A-H (teks kiri, match_key = teks pasangan benar). Item Kolom B yang tidak
     * terpakai menjadi pengecoh: baris tanpa teks kiri, hanya match_key.
     * @return array{0: array<int, array>, 1: array<string,string>}
     */
    private function buildMatchingRows(array $raw): array
    {
        $left = $raw['left'] ?? [];
        $right = $raw['right'] ?? [];
        $pairs = $raw['answer_pairs'] ?? [];
        $labels = ['A', 'B', 'C', 'D', 'E', 'F', 'G', 'H'];
        if (count($left) < 2) throw new InvalidArgumentException('menjodohkan memerlukan minimal 2 pernyataan pada Kolom A');
        if (count($left) > count($labels)) throw new InvalidArgumentException('menjodohkan maksimal ' . count($labels) . ' pernyataan pada Kolom A');
        if (empty($right)) throw new InvalidArgumentException('Kolom B (pasangan) tidak ditemukan');
        if (empty($pairs)) throw new InvalidArgumentException('kunci menjodohkan tidak terbaca (format: answer: 1-A,2-B,3-C)');

        $rows = [];
        $mapping = [];
        $used = [];
        foreach (array_values($left) as $i => $item) {
            $letter = $pairs[$item['number']] ?? null;
            if ($letter === null || !isset($right[$letter])) {
                throw new InvalidArgumentException('kunci untuk pernyataan nomor ' . $item['number'] . ' tidak ada atau hurufnya tidak ada di Kolom B');
            }
            $label = $labels[$i];
            $rows[] = ['label' => $label, 'text' => $item['text'], 'match_key' => $right[$letter], 'pos' => $i + 1];
            $mapping[$label] = $right[$letter];
            $used[$letter] = true;
        }
        $next = count($left);
        foreach ($right as $letter => $text) {
            if (isset($used[$letter])) continue;
            if ($next >= count($labels)) break; // pengecoh berlebih dilewati
            $rows[] = ['label' => $labels[$next], 'text' => '', 'match_key' => $text, 'pos' => $next + 1];
            $next++;
        }
        return [$rows, $mapping];
    }

    /**
     * Ubah blok soal kategori (pernyataan a-h + "answer: a-Benar, b-Salah") menjadi baris opsi + kunci.
     * @return array{0: array<int, array>, 1: array<string,string>, 2: array<int,string>} [baris, kunci, daftar kategori]
     */
    private function buildCategoryRows(array $raw): array
    {
        $labels = ['A', 'B', 'C', 'D', 'E', 'F', 'G', 'H'];
        $statements = [];
        foreach ($labels as $l) {
            $t = trim((string) ($raw['options'][$l] ?? ''));
            if ($t !== '') $statements[$l] = $t;
        }
        if (count($statements) < 2) throw new InvalidArgumentException('soal kategori memerlukan minimal 2 pernyataan (a., b., ...)');
        $pairs = $raw['category_pairs'] ?? [];
        if (empty($pairs)) throw new InvalidArgumentException('kunci soal kategori tidak terbaca (format: answer: a-Benar, b-Salah)');

        $cats = [];
        foreach (preg_split('/[|\/;,]+/', (string) ($raw['categories'] ?? '')) as $c) {
            $c = trim($c);
            if ($c !== '' && !in_array(mb_strtolower($c), array_map('mb_strtolower', $cats), true)) $cats[] = $c;
        }
        $declared = count($cats) >= 2;
        if (!$declared) {
            $cats = [];
            foreach ($pairs as $v) {
                if (!in_array(mb_strtolower($v), array_map('mb_strtolower', $cats), true)) $cats[] = $v;
            }
            if (count($cats) < 2) $cats = ['Benar', 'Salah'];
        }
        if (count($cats) > 4) throw new InvalidArgumentException('soal kategori maksimal 4 kategori jawaban');

        $canon = [];
        foreach ($cats as $c) $canon[mb_strtolower($c)] = $c;
        $rows = [];
        $mapping = [];
        $pos = 0;
        foreach ($statements as $label => $text) {
            $v = mb_strtolower(trim((string) ($pairs[$label] ?? '')));
            if ($v === '') throw new InvalidArgumentException('kunci untuk pernyataan ' . strtolower($label) . ' tidak ada');
            if (!isset($canon[$v])) throw new InvalidArgumentException('kategori "' . $pairs[$label] . '" pada kunci pernyataan ' . strtolower($label) . ' tidak ada di daftar Kategori (' . implode(' | ', $cats) . ')');
            $pos++;
            $rows[] = ['label' => $label, 'text' => $text, 'match_key' => $canon[$v], 'pos' => $pos];
            $mapping[$label] = $canon[$v];
        }
        return [$rows, $mapping, $cats];
    }

    private function inferImportedType(array $raw): string
    {
        if (!empty($raw['left'])) return 'matching';
        $categoryHint = strtolower(trim((string) ($raw['type_hint'] ?? '')));
        // Soal kategori: dinyatakan lewat "Jenis Soal: kategori", atau terdeteksi dari kunci berpola "a-Benar, b-Salah"
        // yang hurufnya cocok dengan pernyataan a., b., ... (isian singkat seperti "answer: 3-4" tidak ikut terbaca).
        $pairKeys = array_keys($raw['category_pairs'] ?? []);
        $looksLikeCategory = count($pairKeys) >= 2 && count($raw['options'] ?? []) >= 2
            && count(array_diff($pairKeys, array_keys($raw['options']))) === 0;
        if ($looksLikeCategory || in_array($categoryHint, ['kategori', 'category', 'pg kategori', 'pg kompleks kategori', 'kompleks kategori', 'tka', 'tka kategori'], true)) {
            return 'category';
        }
        $answer = $raw['answer_raw'] ?? '';
        $hint = strtolower(trim((string) ($raw['type_hint'] ?? '')));
        $aliasMap = [
            'pg' => 'single_choice', 'pilihan ganda' => 'single_choice', 'single_choice' => 'single_choice',
            'pg kompleks' => 'multiple_choice', 'multiple_choice' => 'multiple_choice',
            'benar salah' => 'true_false', 'true_false' => 'true_false',
            'isian' => 'short_answer', 'isian singkat' => 'short_answer', 'short_answer' => 'short_answer',
            'uraian' => 'essay', 'esai' => 'essay', 'essay' => 'essay',
            'menjodohkan' => 'matching', 'jodohkan' => 'matching', 'matching' => 'matching',
        ];
        $declared = $aliasMap[$hint] ?? null;

        if (str_contains($answer, ',')) return 'multiple_choice';
        $optA = strtolower(trim((string) ($raw['options']['A'] ?? '')));
        $optB = strtolower(trim((string) ($raw['options']['B'] ?? '')));
        $others = array_filter([$raw['options']['C'] ?? '', $raw['options']['D'] ?? '', $raw['options']['E'] ?? ''], fn ($v) => trim((string) $v) !== '');
        if (in_array([$optA, $optB], [['benar', 'salah'], ['true', 'false']], true) && empty($others)) {
            return 'true_false';
        }
        if ($declared) return $declared;
        if (empty($raw['options']) && trim((string) ($raw['answer_text'] ?? '')) === '') return 'essay';
        if (empty($raw['options'])) return 'short_answer';
        return 'single_choice';
    }

    public function questionForm(): void
    {
        $user = Auth::requireRole('teacher', 'administrator');
        $isAdmin = $user['role_name'] === 'administrator';
        $subjects = Database::all('SELECT * FROM subjects WHERE active = 1' . ($isAdmin ? '' : ' AND teacher_id = :tid') . ' ORDER BY name', $isAdmin ? [] : ['tid' => $user['id']]);
        $classes = Database::all('SELECT * FROM classes WHERE active = 1 ORDER BY name');
        View::render('teacher/question_form', ['title' => 'Soal Baru', 'question' => null, 'options' => [], 'subjects' => $subjects, 'classes' => $classes]);
    }

    private function populateAndSaveQuestion(?int $questionId, array $user): void
    {
        $subject = $this->ownedSubject((int) input_int('subject_id', 0), $user);
        $qtype = input('question_type', 'single_choice');
        $text = RichText::sanitize((string) input('text'));
        $weight = input_float('weight');
        if ($weight === null || $weight <= 0) {
            throw new InvalidArgumentException('Bobot soal harus berupa angka lebih dari 0.');
        }
        if (!$text) {
            throw new InvalidArgumentException('Pertanyaan wajib diisi.');
        }
        $imageFilename = null;
        if (!empty($_FILES['image']['name'])) {
            $imageFilename = save_uploaded_image($_FILES['image'], 'uploads/questions');
        }
        $audioFilename = null;
        $removeAudio = input('remove_audio') === '1';
        if (!empty($_FILES['audio']['name'])) {
            $audioFilename = save_uploaded_audio($_FILES['audio']);
        }

        $categoryLabels = null;
        if ($qtype === 'category') {
            $cats = array_values(array_unique(array_filter(array_map('trim', explode('|', (string) input('category_labels'))), fn ($c) => $c !== '')));
            if (count($cats) < 2 || count($cats) > 4) {
                throw new InvalidArgumentException('Soal kategori memerlukan 2 sampai 4 kategori jawaban, dipisahkan tanda |. Contoh: Benar|Salah.');
            }
            $categoryLabels = json_dumps($cats);
        }

        $rawKey = trim((string) input('answer_key'));
        if ($qtype === 'short_answer') {
            $answerKey = json_dumps(array_values(array_filter(array_map('trim', explode('|', $rawKey)))));
        } elseif ($qtype === 'matching' || $qtype === 'category') {
            $answerKey = $rawKey !== '' ? json_dumps(json_loads($rawKey, [])) : '{}';
        } else {
            $answerKey = $rawKey !== '' ? $rawKey : null;
        }

        $essayExtra = ['answer_guide' => null, 'essay_keywords' => null, 'rubric' => null, 'essay_min_words' => null, 'essay_max_words' => null];
        if ($qtype === 'essay') {
            $crit = [];
            foreach (preg_split('/\r?\n/', (string) input('essay_rubric')) as $line) {
                $line = trim($line);
                if ($line !== '' && preg_match('/^(.*?)[|;\t]\s*([0-9]+(?:[.,][0-9]+)?)\s*$/u', $line, $m) && trim($m[1]) !== '') {
                    $crit[] = ['name' => trim($m[1]), 'max' => (float) str_replace(',', '.', $m[2])];
                }
            }
            $minW = input_int('essay_min_words') ?: null;
            $maxW = input_int('essay_max_words') ?: null;
            if ($minW && $maxW && $minW > $maxW) {
                throw new InvalidArgumentException('Batas minimal kata tidak boleh lebih besar dari batas maksimal.');
            }
            $guide = trim((string) input('answer_guide'));
            $kw = trim((string) input('essay_keywords'));
            $essayExtra = [
                'answer_guide' => $guide === '' ? null : RichText::sanitize($guide),
                'essay_keywords' => $kw === '' ? null : mb_substr($kw, 0, 2000),
                'rubric' => $crit ? json_dumps($crit) : null,
                'essay_min_words' => $minW, 'essay_max_words' => $maxW,
            ];
        }

        Database::beginTransaction();
        try {
            $level = strtoupper(trim((string) input('cognitive_level')));
            if ($level !== '' && !preg_match('/^(C[1-6]|L[1-3]|LOTS|MOTS|HOTS)$/', $level)) $level = '';
            $indicator = trim((string) input('indicator')) ?: null;
            $section = mb_substr(trim((string) input('section')), 0, 40) ?: null;
            $passageId = input_int('passage_id') ?: null;
            if ($passageId) {
                $okP = Database::one('SELECT id FROM question_passages WHERE id = :id AND subject_id = :sid', ['id' => $passageId, 'sid' => $subject['id']]);
                if (!$okP) throw new InvalidArgumentException('Wacana yang dipilih tidak termasuk mata pelajaran soal ini.');
            }

            if ($questionId) {
                $sets = 'subject_id=:sid, teacher_id=:tid, class_id=:cid, material=:mat, question_type=:qt, text=:text,
                         weight=:w, difficulty=:diff, explanation=:expl, active=:act, answer_key=:ak, indicator=:ind, cognitive_level=:lvl, category_labels=:cl, passage_id=:pid, section=:sec';
                $params = [
                    'sid' => $subject['id'], 'tid' => $subject['teacher_id'], 'cid' => input_int('class_id'),
                    'mat' => trim((string) input('material')), 'qt' => $qtype, 'text' => $text, 'w' => $weight,
                    'diff' => input('difficulty', 'sedang'), 'expl' => trim((string) input('explanation')),
                    'act' => checked_flag('active') || input('active') === '1' ? 1 : 0, 'ak' => $answerKey, 'id' => $questionId,
                    'ind' => $indicator, 'lvl' => $level ?: null, 'cl' => $categoryLabels, 'pid' => $passageId, 'sec' => $section,
                ];
                if ($imageFilename) { $sets .= ', image_filename=:img'; $params['img'] = $imageFilename; }
                if ($audioFilename) { $sets .= ', audio_filename=:aud'; $params['aud'] = $audioFilename; }
                elseif ($removeAudio) { $sets .= ', audio_filename=NULL'; }
                Database::run("UPDATE questions SET {$sets} WHERE id=:id", $params);
            } else {
                Database::run(
                    'INSERT INTO questions (subject_id, class_id, teacher_id, material, question_type, text, image_filename,
                        audio_filename, answer_key, weight, difficulty, explanation, indicator, cognitive_level, active, created_at, category_labels, passage_id, section)
                     VALUES (:sid,:cid,:tid,:mat,:qt,:text,:img,:aud,:ak,:w,:diff,:expl,:ind,:lvl,:act,:now,:cl,:pid,:sec)',
                    [
                        'sid' => $subject['id'], 'cid' => input_int('class_id'), 'tid' => $subject['teacher_id'],
                        'mat' => trim((string) input('material')), 'qt' => $qtype, 'text' => $text, 'img' => $imageFilename,
                        'aud' => $audioFilename, 'ak' => $answerKey, 'w' => $weight, 'diff' => input('difficulty', 'sedang'),
                        'expl' => trim((string) input('explanation')), 'ind' => $indicator, 'lvl' => $level ?: null,
                        'act' => input('active') === '1' ? 1 : 1, 'now' => utcnow(), 'cl' => $categoryLabels, 'pid' => $passageId, 'sec' => $section,
                    ]
                );
                $questionId = Database::lastInsertId();
            }
            Database::run('UPDATE questions SET answer_guide=:g, essay_keywords=:k, rubric=:r, essay_min_words=:mn, essay_max_words=:mx WHERE id=:id', [
                'g' => $essayExtra['answer_guide'], 'k' => $essayExtra['essay_keywords'], 'r' => $essayExtra['rubric'],
                'mn' => $essayExtra['essay_min_words'], 'mx' => $essayExtra['essay_max_words'], 'id' => $questionId,
            ]);
            $this->rebuildOptions($questionId, $qtype, $categoryLabels ? json_loads($categoryLabels, []) : []);
            Database::commit();
        } catch (Throwable $e) {
            Database::rollBack();
            throw $e;
        }
    }

    private function rebuildOptions(int $questionId, string $qtype, array $categories = []): void
    {
        Database::run('DELETE FROM question_options WHERE question_id = :id', ['id' => $questionId]);
        $correctValues = $_POST['correct_options'] ?? [];
        if (in_array($qtype, ['single_choice', 'true_false'], true)) {
            $correctValues = [input('correct_single', '')];
        }
        $presentLabels = [];
        // Menjodohkan boleh sampai 8 baris (A-H), sama dengan batas impor Word; tipe lain tetap A-E.
        $labelList = in_array($qtype, ['matching', 'category'], true) ? ['A', 'B', 'C', 'D', 'E', 'F', 'G', 'H'] : ['A', 'B', 'C', 'D', 'E'];
        foreach ($labelList as $i => $label) {
            $text = auto_math_wrap(trim((string) input("option_{$label}")));
            $imageName = null;
            if (!empty($_FILES["option_image_{$label}"]['name'])) {
                $imageName = save_uploaded_image($_FILES["option_image_{$label}"], 'uploads/options');
            } else {
                $imageName = input("existing_option_image_{$label}") ?: null;
            }
            $matchKey = trim((string) input($qtype === 'category' ? "cat_{$label}" : "match_{$label}")) ?: null;
            // Baris tanpa teks kiri tetapi berisi pasangan = pengecoh (hanya tampil di daftar pilihan siswa).
            $isDecoy = $qtype === 'matching' && $text === '' && $matchKey !== null;
            if ($text !== '' || $imageName || $isDecoy) {
                $presentLabels[] = $label;
                Database::run(
                    'INSERT INTO question_options (question_id, label, text, image_filename, is_correct, position, match_key)
                     VALUES (:qid, :label, :text, :img, :ic, :pos, :mk)',
                    ['qid' => $questionId, 'label' => $label, 'text' => $text, 'img' => $imageName,
                     'ic' => in_array($label, $correctValues, true) ? 1 : 0, 'pos' => $i + 1, 'mk' => $matchKey]
                );
            }
        }
        if (in_array($qtype, ['single_choice', 'true_false'], true)) {
            $selected = $correctValues[0] ?? '';
            if (count($presentLabels) < 2 || !$selected || !in_array($selected, $presentLabels, true)) {
                throw new InvalidArgumentException('Pilihan ganda/benar-salah memerlukan minimal dua pilihan dan satu kunci yang valid.');
            }
        }
        if ($qtype === 'multiple_choice') {
            $validCorrect = array_intersect($correctValues, $presentLabels);
            if (count($presentLabels) < 2 || empty($correctValues) || count($validCorrect) !== count($correctValues)) {
                throw new InvalidArgumentException('PG kompleks memerlukan minimal dua pilihan dan kunci yang valid.');
            }
        }
        if ($qtype === 'short_answer') {
            $key = json_loads(Database::one('SELECT answer_key FROM questions WHERE id = :id', ['id' => $questionId])['answer_key'] ?? null, []);
            if (empty($key)) {
                throw new InvalidArgumentException('Isian singkat memerlukan minimal satu alternatif kunci jawaban.');
            }
        }
        if ($qtype === 'category') {
            $mapping = [];
            $noCategory = [];
            foreach ($labelList as $label) {
                $text = auto_math_wrap(trim((string) input("option_{$label}")));
                $cat = trim((string) input("cat_{$label}"));
                if ($text === '') continue;
                if ($cat === '' || !in_array($cat, $categories, true)) { $noCategory[] = $label; continue; }
                $mapping[$label] = $cat;
            }
            if ($noCategory) {
                throw new InvalidArgumentException('Pernyataan baris ' . implode(', ', $noCategory) . ' belum punya kategori jawaban yang benar.');
            }
            if (count($mapping) < 2) {
                throw new InvalidArgumentException('Soal kategori memerlukan minimal 2 pernyataan beserta kategori jawaban yang benar.');
            }
            Database::run('UPDATE questions SET answer_key = :ak WHERE id = :id', ['ak' => json_dumps($mapping), 'id' => $questionId]);
        }
        if ($qtype === 'matching') {
            $mapping = [];
            $leftWithoutPair = [];
            foreach ($labelList as $label) {
                $text = auto_math_wrap(trim((string) input("option_{$label}")));
                $match = trim((string) input("match_{$label}"));
                if ($text !== '' && $match !== '') $mapping[$label] = $match;
                elseif ($text !== '') $leftWithoutPair[] = $label;
            }
            if (count($mapping) < 2) {
                throw new InvalidArgumentException('Soal menjodohkan memerlukan minimal 2 pernyataan (teks kiri) beserta pasangannya pada kolom Pasangan.');
            }
            if ($leftWithoutPair) {
                throw new InvalidArgumentException('Pernyataan baris ' . implode(', ', $leftWithoutPair) . ' belum punya pasangan. Isi kolom Pasangan atau kosongkan teks kirinya.');
            }
            Database::run('UPDATE questions SET answer_key = :ak WHERE id = :id', ['ak' => json_dumps($mapping), 'id' => $questionId]);
        }
    }

    public function questionCreate(): void
    {
        $user = Auth::requireRole('teacher', 'administrator');
        Csrf::verify();
        try {
            $this->populateAndSaveQuestion(null, $user);
            flash('success', 'Soal berhasil disimpan ke bank soal.');
            redirect('/guru/questions');
        } catch (Throwable $e) {
            flash('danger', $e->getMessage());
            redirect('/guru/questions/new');
        }
    }

    public function questionEditForm(string $id): void
    {
        $user = Auth::requireRole('teacher', 'administrator');
        $q = $this->ownedQuestion((int) $id, $user);
        $options = Database::all('SELECT * FROM question_options WHERE question_id = :id ORDER BY position', ['id' => $q['id']]);
        $isAdmin = $user['role_name'] === 'administrator';
        $subjects = Database::all('SELECT * FROM subjects ' . ($isAdmin ? '' : 'WHERE teacher_id = :tid') . ' ORDER BY name', $isAdmin ? [] : ['tid' => $user['id']]);
        $classes = Database::all('SELECT * FROM classes WHERE active = 1 ORDER BY name');
        View::render('teacher/question_form', ['title' => 'Ubah Soal', 'question' => $q, 'options' => $options, 'subjects' => $subjects, 'classes' => $classes]);
    }

    public function questionEditSubmit(string $id): void
    {
        $user = Auth::requireRole('teacher', 'administrator');
        Csrf::verify();
        $q = $this->ownedQuestion((int) $id, $user);
        try {
            $this->populateAndSaveQuestion($q['id'], $user);
            flash('success', 'Soal berhasil diperbarui.');
            redirect('/guru/questions');
        } catch (Throwable $e) {
            flash('danger', $e->getMessage());
            redirect('/guru/questions/' . $q['id'] . '/edit');
        }
    }

    public function questionToggle(string $id): void
    {
        $user = Auth::requireRole('teacher', 'administrator');
        Csrf::verify();
        $q = $this->ownedQuestion((int) $id, $user);
        Database::run('UPDATE questions SET active = :a WHERE id = :id', ['a' => $q['active'] ? 0 : 1, 'id' => $q['id']]);
        flash('success', 'Status soal berhasil diubah.');
        redirect('/guru/questions');
    }

    public function questionDelete(string $id): void
    {
        $user = Auth::requireRole('teacher', 'administrator');
        Csrf::verify();
        $q = $this->ownedQuestion((int) $id, $user);
        $active = Database::one(
            "SELECT eq.exam_id FROM exam_questions eq JOIN exams e ON e.id = eq.exam_id
             JOIN student_exam_sessions s ON s.exam_id = e.id
             WHERE eq.question_id = :qid AND s.status = 'in_progress' LIMIT 1",
            ['qid' => $q['id']]
        );
        if ($active) {
            flash('danger', 'Soal tidak dapat dihapus saat masih digunakan pada sesi ujian yang berlangsung.');
        } else {
            Database::run('DELETE FROM student_answers WHERE question_id = :id', ['id' => $q['id']]);
            Database::run('DELETE FROM questions WHERE id = :id', ['id' => $q['id']]);
            flash('success', 'Soal dan seluruh data jawaban terkait berhasil dihapus permanen.');
        }
        redirect('/guru/questions');
    }

    // ---------- Ujian ----------
    public function exams(): void
    {
        $user = Auth::requireRole('teacher', 'administrator', 'proctor');
        $seeAll = in_array($user['role_name'], ['administrator', 'proctor'], true);
        $rows = Database::all('SELECT e.*, (SELECT COUNT(DISTINCT q.subject_id) FROM exam_questions eq JOIN questions q ON q.id = eq.question_id WHERE eq.exam_id = e.id) AS bank_count FROM exams e ' . ($seeAll ? '' : 'WHERE e.teacher_id = :tid') . ' ORDER BY e.created_at DESC', $seeAll ? [] : ['tid' => $user['id']]);
        View::render('teacher/exams', ['title' => 'Semua Ujian', 'exams' => $rows, 'is_proctor' => $user['role_name'] === 'proctor']);
    }

    public function examForm(): void
    {
        $user = Auth::requireRole('teacher', 'administrator');
        $isAdmin = $user['role_name'] === 'administrator';
        $subjects = Database::all('SELECT * FROM subjects WHERE active = 1' . ($isAdmin ? '' : ' AND teacher_id = :tid') . ' ORDER BY name', $isAdmin ? [] : ['tid' => $user['id']]);
        $classes = Database::all('SELECT * FROM classes WHERE active = 1 ORDER BY name');
        $years = Database::all('SELECT * FROM academic_years ORDER BY id DESC');
        View::render('teacher/exam_form', [
            'title' => 'Ujian Baru', 'exam' => null, 'subjects' => $subjects, 'classes' => $classes, 'years' => $years,
            'selected_class_ids' => [], 'excluded_ids' => [], 'violation_options' => VIOLATION_GROUP_OPTIONS, 'exam_categories' => EXAM_CATEGORIES,
        ]);
    }

    private function updateExamFromForm(?int $examId, array $user): int
    {
        $subject = $this->ownedSubject((int) input_int('subject_id', 0), $user);
        $title = trim((string) input('title'));
        $duration = input_int('duration_minutes');
        $questionLimit = input_int('question_limit');
        $kkm = input_float('kkm');
        $refreshMinutes = input_int('token_refresh_minutes');
        $maxViolations = input_int('max_violations');
        $maxAttempts = input_int('max_attempts');
        $attemptScoreMode = input('attempt_score_mode', 'highest');
        if (!$title) throw new InvalidArgumentException('Nama ujian wajib diisi.');
        if ($duration === null || $duration < 1) throw new InvalidArgumentException('Durasi ujian harus berupa angka minimal 1 menit.');
        if ($questionLimit === null || $questionLimit < 0) throw new InvalidArgumentException('Jumlah soal tampil tidak valid.');
        if ($kkm === null || $kkm < 0 || $kkm > 100) throw new InvalidArgumentException('KKM harus berada pada rentang 0 sampai 100.');
        if ($refreshMinutes === null || $refreshMinutes < 1) throw new InvalidArgumentException('Interval token otomatis minimal 1 menit.');
        if ($maxViolations === null || $maxViolations < 1) throw new InvalidArgumentException('Batas pelanggaran minimal 1.');
        if ($maxAttempts === null || $maxAttempts < 1 || $maxAttempts > 20) throw new InvalidArgumentException('Jumlah kesempatan ujian harus antara 1 sampai 20.');
        if (!in_array($attemptScoreMode, ['highest', 'latest'], true)) throw new InvalidArgumentException('Mode nilai percobaan tidak valid.');

        $startAt = $this->parseLocalDatetime(input('start_at'));
        $endAt = $this->parseLocalDatetime(input('end_at'));
        if ($endAt && $startAt && strtotime($endAt . ' UTC') <= strtotime($startAt . ' UTC')) {
            throw new InvalidArgumentException('Jam selesai harus setelah jam mulai.');
        }
        $status = input('status', 'draft');
        $classIds = array_values(array_filter(array_map('intval', $_POST['class_ids'] ?? [])));
        if (in_array($status, ['scheduled', 'ongoing'], true)) {
            if (!$classIds) throw new InvalidArgumentException('Ujian aktif/terjadwal harus memiliki minimal satu kelas peserta.');
            if (!$startAt || !$endAt) throw new InvalidArgumentException('Ujian terjadwal/berlangsung wajib memiliki waktu mulai dan selesai.');
            if (strtotime($endAt . ' UTC') <= time()) throw new InvalidArgumentException('Waktu selesai sudah lewat. Perbarui jadwal atau gunakan tombol Buka Sekarang.');
        }
        $category = in_array(input('category'), EXAM_CATEGORIES, true) ? input('category') : 'Ulangan Harian';
        $selectedViolationGroups = $_POST['violation_groups'] ?? [];
        $allowed = default_violation_groups();
        if (array_diff($selectedViolationGroups, $allowed)) throw new InvalidArgumentException('Pengaturan jenis pelanggaran tidak valid.');
        $violationSettings = json_dumps(array_values(array_intersect($allowed, $selectedViolationGroups)));

        $checked = fn ($name) => in_array('1', (array) ($_POST[$name] ?? []), true) || ($_POST[$name] ?? '') === '1';
        $data = [
            'title' => $title, 'subject_id' => $subject['id'], 'teacher_id' => $subject['teacher_id'],
            'academic_year_id' => input_int('academic_year_id'), 'semester' => input('semester', 'Ganjil'), 'category' => $category,
            'start_at' => $startAt, 'end_at' => $endAt, 'duration_minutes' => $duration, 'question_limit' => $questionLimit,
            'kkm' => $kkm, 'token' => strtoupper(input('token') ?: bin2hex(random_bytes(3))), 'token_mode' => input('token_mode', 'fixed'),
            'token_refresh_minutes' => $refreshMinutes, 'status' => $status, 'max_violations' => $maxViolations,
            'violation_settings' => $violationSettings, 'max_attempts' => $maxAttempts, 'attempt_score_mode' => $attemptScoreMode,
            'show_score' => $checked('show_score') ? 1 : 0, 'random_questions' => $checked('random_questions') ? 1 : 0,
            'random_options' => $checked('random_options') ? 1 : 0, 'allow_previous' => $checked('allow_previous') ? 1 : 0,
            'fullscreen_required' => $checked('fullscreen_required') ? 1 : 0, 'camera_enabled' => $checked('camera_enabled') ? 1 : 0,
            'instructions' => trim((string) input('instructions')),
            'score_model' => array_key_exists((string) input('score_model'), score_model_labels()) ? (string) input('score_model') : 'standard',
            'partial_credit' => in_array((string) input('partial_credit'), ['0', '1'], true) ? (int) input('partial_credit') : null,
        ];
        $data['group_sections'] = ($checked('group_sections') || $data['score_model'] === 'toefl_itp') ? 1 : 0;

        if ($examId) {
            $sets = implode(', ', array_map(fn ($k) => "{$k} = :{$k}", array_keys($data)));
            Database::run("UPDATE exams SET {$sets} WHERE id = :id", $data + ['id' => $examId]);
        } else {
            $cols = implode(', ', array_keys($data));
            $vals = implode(', ', array_map(fn ($k) => ":{$k}", array_keys($data)));
            Database::run("INSERT INTO exams ({$cols}, created_at) VALUES ({$vals}, :created_at)", $data + ['created_at' => utcnow()]);
            $examId = Database::lastInsertId();
        }

        Database::run('DELETE FROM exam_classes WHERE exam_id = :id', ['id' => $examId]);
        foreach ($classIds as $cid) {
            Database::run('INSERT INTO exam_classes (exam_id, class_id) VALUES (:eid, :cid)', ['eid' => $examId, 'cid' => $cid]);
        }

        $participantIds = array_map('intval', $_POST['participant_student_ids'] ?? []);
        $validStudentIds = $classIds ? array_map(fn ($r) => (int) $r['user_id'], Database::all(
            'SELECT user_id FROM students WHERE class_id IN (' . implode(',', $classIds) . ')'
        )) : [];
        $targetExcluded = array_diff($validStudentIds, $participantIds);
        Database::run('DELETE FROM exam_excluded_students WHERE exam_id = :id', ['id' => $examId]);
        foreach ($targetExcluded as $sid) {
            Database::run('INSERT INTO exam_excluded_students (exam_id, student_id) VALUES (:eid, :sid)', ['eid' => $examId, 'sid' => $sid]);
        }
        return $examId;
    }

    private function parseLocalDatetime(?string $value): ?string
    {
        $value = trim((string) $value);
        if ($value === '') return null;
        try {
            $tz = new DateTimeZone((string) config_val('timezone', 'Asia/Jakarta'));
            $dt = new DateTime($value, $tz);
            $dt->setTimezone(new DateTimeZone('UTC'));
            return $dt->format('Y-m-d H:i:s');
        } catch (Exception $e) {
            return null;
        }
    }

    public function examCreate(): void
    {
        $user = Auth::requireRole('teacher', 'administrator');
        Csrf::verify();
        try {
            $examId = $this->updateExamFromForm(null, $user);
            flash('success', 'Ujian dibuat. Selanjutnya pilih soal dari bank soal.');
            redirect('/guru/exams/' . $examId . '/questions');
        } catch (Throwable $e) {
            flash('danger', $e->getMessage());
            redirect('/guru/exams/new');
        }
    }

    public function examEditForm(string $id): void
    {
        $user = Auth::requireRole('teacher', 'administrator');
        $exam = $this->ownedExam((int) $id, $user);
        $isAdmin = $user['role_name'] === 'administrator';
        $subjects = Database::all('SELECT * FROM subjects ' . ($isAdmin ? '' : 'WHERE teacher_id = :tid') . ' ORDER BY name', $isAdmin ? [] : ['tid' => $user['id']]);
        $classes = Database::all('SELECT * FROM classes WHERE active = 1 ORDER BY name');
        $years = Database::all('SELECT * FROM academic_years ORDER BY id DESC');
        $selectedClassIds = array_map(fn ($r) => (int) $r['class_id'], Database::all('SELECT class_id FROM exam_classes WHERE exam_id = :id', ['id' => $exam['id']]));
        $excludedIds = array_map(fn ($r) => (int) $r['student_id'], Database::all('SELECT student_id FROM exam_excluded_students WHERE exam_id = :id', ['id' => $exam['id']]));
        View::render('teacher/exam_form', [
            'title' => 'Ubah Ujian', 'exam' => $exam, 'subjects' => $subjects, 'classes' => $classes, 'years' => $years,
            'selected_class_ids' => $selectedClassIds, 'excluded_ids' => $excludedIds,
            'violation_options' => VIOLATION_GROUP_OPTIONS, 'exam_categories' => EXAM_CATEGORIES,
        ]);
    }

    public function examEditSubmit(string $id): void
    {
        $user = Auth::requireRole('teacher', 'administrator');
        Csrf::verify();
        $exam = $this->ownedExam((int) $id, $user);
        try {
            $this->updateExamFromForm($exam['id'], $user);
            flash('success', 'Ujian berhasil diperbarui.');
            redirect('/guru/exams');
        } catch (Throwable $e) {
            flash('danger', $e->getMessage());
            redirect('/guru/exams/' . $exam['id'] . '/edit');
        }
    }

    /**
     * Bank soal yang boleh dipakai untuk ujian: mapel milik guru (administrator: semua mapel).
     * Ujian gabungan = soal dari beberapa bank/mapel dipasang ke satu ujian (mapel ujian tetap jadi bank utama).
     * @return array{banks: array<int,array>, questions: array<int,array>}
     */
    private function examBankPool(array $exam, array $user): array
    {
        $isAdmin = $user['role_name'] === 'administrator';
        $params = [];
        $sql = 'SELECT * FROM subjects WHERE active = 1';
        if (!$isAdmin) { $sql .= ' AND teacher_id = :tid'; $params['tid'] = $user['id']; }
        $banks = Database::all($sql . ' ORDER BY name', $params);
        // Bank utama (mapel ujian) selalu di urutan pertama; sisanya urut nama.
        usort($banks, fn ($x, $y) => ((int) $y['id'] === (int) $exam['subject_id']) <=> ((int) $x['id'] === (int) $exam['subject_id']) ?: strcasecmp($x['name'], $y['name']));
        $ids = array_map(fn ($b) => (int) $b['id'], $banks);
        if (!in_array((int) $exam['subject_id'], $ids, true)) {
            $main = Database::one('SELECT * FROM subjects WHERE id = :id', ['id' => $exam['subject_id']]);
            if ($main) { array_unshift($banks, $main); array_unshift($ids, (int) $main['id']); }
        }
        $questions = [];
        if ($ids) {
            $qp = [];
            $qsql = 'SELECT * FROM questions WHERE active = 1 AND subject_id IN (' . implode(',', $ids) . ')';
            if (!$isAdmin) { $qsql .= ' AND teacher_id = :tid'; $qp['tid'] = $user['id']; }
            $questions = Database::all($qsql . ' ORDER BY id ASC', $qp);
        }
        return ['banks' => $banks, 'questions' => $questions];
    }

    /** Pratinjau server-side teks soal/opsi (sanitizer sama dengan saat tampil ke siswa) untuk Alat Rumus di editor. */
    public function richPreview(): void
    {
        Auth::requireRole('teacher', 'administrator');
        Csrf::verify();
        $items = [];
        foreach ((array) ($_POST['rich'] ?? []) as $label => $text) {
            $items[] = ['label' => e((string) $label), 'html' => RichText::sanitize((string) $text)];
        }
        foreach ((array) ($_POST['plain'] ?? []) as $label => $text) {
            $items[] = ['label' => 'Opsi ' . e(rtrim((string) $label, '.')), 'html' => option_html((string) $text)];
        }
        header('Content-Type: application/json; charset=utf-8');
        echo json_dumps(['items' => $items]);
    }

    /** Tempel dari Microsoft Word: HTML clipboard berisi persamaan Word (OMML) → teks dengan LaTeX. */
    public function ommlPaste(): void
    {
        Auth::requireRole('teacher', 'administrator');
        Csrf::verify();
        $html = (string) ($_POST['html'] ?? '');
        $text = strlen($html) > 2000000 ? '' : OmmlConverter::fromClipboardHtml($html);
        header('Content-Type: application/json; charset=utf-8');
        echo json_dumps(['ok' => $text !== '', 'text' => $text]);
    }

    public function examQuestions(string $id): void
    {
        $user = Auth::requireRole('teacher', 'administrator');
        $exam = $this->ownedExam((int) $id, $user);
        $pool = $this->examBankPool($exam, $user);
        $selected = array_map(fn ($r) => (int) $r['question_id'], Database::all('SELECT question_id FROM exam_questions WHERE exam_id = :id', ['id' => $exam['id']]));
        View::render('teacher/exam_questions', [
            'title' => 'Pilih Soal', 'exam' => $exam, 'banks' => $pool['banks'], 'questions' => $pool['questions'],
            'selected' => $selected, 'actual_count' => count($selected),
        ]);
    }

    public function examQuestionsSave(string $id): void
    {
        $user = Auth::requireRole('teacher', 'administrator');
        Csrf::verify();
        $exam = $this->ownedExam((int) $id, $user);
        $pool = $this->examBankPool($exam, $user);
        $bankRank = [];
        foreach ($pool['banks'] as $i => $b) { $bankRank[(int) $b['id']] = $i; }
        $eligible = [];
        foreach ($pool['questions'] as $q) { $eligible[(int) $q['id']] = (int) $q['subject_id']; }

        if (input('attach_all') === '1') {
            $questionIds = array_keys($eligible);
        } else {
            $questionIds = [];
            foreach ($_POST['question_ids'] ?? [] as $raw) {
                $qid = (int) $raw;
                if (isset($eligible[$qid]) && !in_array($qid, $questionIds, true)) $questionIds[] = $qid;
            }
        }
        // Urut per bank (bank utama dulu), lalu urutan pembuatan/impor; soal sewacana tetap berurutan.
        usort($questionIds, fn ($x, $y) => ($bankRank[$eligible[$x]] ?? 0) <=> ($bankRank[$eligible[$y]] ?? 0) ?: $x <=> $y);
        Database::run('DELETE FROM exam_questions WHERE exam_id = :id', ['id' => $exam['id']]);
        foreach ($questionIds as $i => $qid) {
            Database::run('INSERT INTO exam_questions (exam_id, question_id, position) VALUES (:eid, :qid, :pos)', ['eid' => $exam['id'], 'qid' => $qid, 'pos' => $i + 1]);
        }
        $nBanks = count(array_unique(array_map(fn ($q) => $eligible[$q], $questionIds)));
        flash('success', count($questionIds) . ' soal terpasang' . ($nBanks > 1 ? " dari {$nBanks} bank soal (ujian gabungan)." : '.'));
        redirect('/guru/exams/' . $exam['id'] . '/questions');
    }

    public function examOpenNow(string $id): void
    {
        $user = Auth::requireRole('teacher', 'administrator');
        Csrf::verify();
        $exam = $this->ownedExam((int) $id, $user);
        $count = (int) Database::one('SELECT COUNT(*) c FROM exam_questions WHERE exam_id = :id', ['id' => $exam['id']])['c'];
        if ($count < 1) {
            flash('danger', 'Ujian belum dapat dibuka karena belum memiliki soal terpasang.');
            redirect('/guru/exams/' . $exam['id'] . '/questions');
        }
        $now = utcnow();
        $end = dt_add_minutes($now, max((int) $exam['duration_minutes'], 1));
        Database::run(
            "UPDATE exams SET start_at=:s, end_at=:e, status='ongoing' WHERE id=:id",
            ['s' => dt_add_minutes($now, -1), 'e' => $end, 'id' => $exam['id']]
        );
        flash('success', 'Ujian dibuka sekarang sampai ' . local_dt($end));
        redirect('/guru/exams');
    }

    public function examDelete(string $id): void
    {
        $user = Auth::requireRole('teacher', 'administrator');
        Csrf::verify();
        $exam = $this->ownedExam((int) $id, $user);
        $hasSessions = Database::one('SELECT id FROM student_exam_sessions WHERE exam_id = :id LIMIT 1', ['id' => $exam['id']]);
        if ($user['role_name'] === 'administrator') {
            $active = Database::one("SELECT id FROM student_exam_sessions WHERE exam_id = :id AND status = 'in_progress' LIMIT 1", ['id' => $exam['id']]);
            if ($active) {
                flash('danger', 'Ujian tidak dapat dihapus permanen saat masih ada peserta yang sedang mengerjakan.');
            } else {
                Database::run('DELETE FROM exams WHERE id = :id', ['id' => $exam['id']]); // ON DELETE CASCADE membersihkan turunannya
                flash('success', 'Ujian, hasil, jawaban, dan pelanggarannya berhasil dihapus permanen.');
            }
        } elseif ($hasSessions) {
            Database::run("UPDATE exams SET status = 'disabled' WHERE id = :id", ['id' => $exam['id']]);
            flash('warning', 'Ujian memiliki hasil peserta dan dinonaktifkan agar riwayat tetap aman.');
        } else {
            Database::run('DELETE FROM exams WHERE id = :id', ['id' => $exam['id']]);
            flash('success', 'Ujian berhasil dihapus.');
        }
        redirect('/guru/exams');
    }

    // ---------- Monitoring ----------
    public function monitor(string $id): void
    {
        $user = Auth::requireRole('teacher', 'administrator', 'proctor');
        $exam = $this->ownedExam((int) $id, $user);
        Scoring::finalizeOverdueSessions();
        View::render('teacher/monitor', ['title' => 'Monitoring', 'exam' => $exam]);
    }

    // ---------- Wall Kamera (matriks video/foto pengawasan) ----------

    // ------------------------------------------------------------------
    // Daftar peserta LIVE (semua ujian yang sedang berjalan) + foto / video kamera
    // ------------------------------------------------------------------
    public function livePage(): void
    {
        $user = Auth::requireRole('teacher', 'administrator', 'proctor');
        $exams = $this->liveExamScope($user, 'SELECT e.id, e.title FROM exams e', ' ORDER BY e.title');
        View::render('teacher/live', ['title' => 'Peserta Live Ujian', 'exams' => $exams, 'examId' => (int) ($_GET['exam_id'] ?? 0)]);
    }

    private function liveExamScope(array $user, string $select, string $suffix = '', array $params = []): array
    {
        $where = $user['role_name'] === 'teacher' ? ' WHERE e.teacher_id = :tid' : ' WHERE 1=1';
        if ($user['role_name'] === 'teacher') $params['tid'] = $user['id'];
        return Database::all($select . $where . $suffix, $params);
    }

    public function liveData(): void
    {
        $user = Auth::requireRole('teacher', 'administrator', 'proctor');
        $examId = (int) ($_GET['exam_id'] ?? 0);
        $scope = $user['role_name'] === 'teacher' ? ' AND e.teacher_id = :tid' : '';
        $params = $user['role_name'] === 'teacher' ? ['tid' => $user['id']] : [];
        if ($examId) { $scope .= ' AND e.id = :eid'; $params['eid'] = $examId; }
        // Cache 3 detik: banyak pengawas membuka halaman ini sekaligus (polling 6 detik) -> satu query untuk semuanya.
        $cacheKey = 'live:' . $user['role_name'] . ':' . ($user['role_name'] === 'teacher' ? (int) $user['id'] : 0) . ':' . $examId;
        if (($hit = Cache::get($cacheKey)) !== null) { header('Content-Type: application/json; charset=utf-8'); echo $hit; return; }
        $rows = Database::all(
            "SELECT s.id AS session_id, s.exam_id, s.status, s.violation_count, s.last_seen_at, s.started_at, s.deadline_at, s.attempt_number,
                    s.gps_lat, s.gps_lng, e.title AS exam_title, e.camera_enabled,
                    u.full_name, sp.nis, c.name AS class_name,
                    (SELECT COUNT(*) FROM exam_questions eq WHERE eq.exam_id = e.id) AS total_q
             FROM student_exam_sessions s
             JOIN exams e ON e.id = s.exam_id
             JOIN users u ON u.id = s.student_id
             LEFT JOIN students sp ON sp.user_id = u.id
             LEFT JOIN classes c ON c.id = sp.class_id
             WHERE s.status IN ('in_progress', 'locked'){$scope}
             ORDER BY e.title, c.name, u.full_name",
            $params
        );
        $photo = []; $face = []; $video = []; $answered = [];
        if ($rows) {
            $in = implode(',', array_map(fn ($r) => (int) $r['session_id'], $rows));
            foreach (Database::all("SELECT session_id, MAX(id) AS pid FROM student_photos WHERE kind = 'snapshot' AND session_id IN ({$in}) GROUP BY session_id") as $r) $photo[(int) $r['session_id']] = (int) $r['pid'];
            foreach (Database::all("SELECT session_id, MAX(id) AS pid FROM student_photos WHERE kind = 'face' AND session_id IN ({$in}) GROUP BY session_id") as $r) $face[(int) $r['session_id']] = (int) $r['pid'];
            foreach (Database::all("SELECT session_id, MAX(id) AS rid, COUNT(*) AS n FROM camera_recordings WHERE session_id IN ({$in}) GROUP BY session_id") as $r) $video[(int) $r['session_id']] = ['id' => (int) $r['rid'], 'n' => (int) $r['n']];
            foreach (Database::all("SELECT session_id, COUNT(*) AS c FROM student_answers WHERE session_id IN ({$in}) AND answer_text IS NOT NULL AND answer_text NOT IN ('', '[]', '{}') GROUP BY session_id") as $r) $answered[(int) $r['session_id']] = (int) $r['c'];
        }
        $now = utcnow();
        $out = [];
        foreach ($rows as $r) {
            $sid = (int) $r['session_id'];
            $online = $r['status'] === 'in_progress' && $r['last_seen_at'] && (strtotime($now . ' UTC') - strtotime($r['last_seen_at'] . ' UTC')) <= 30;
            $out[] = [
                'session_id' => $sid, 'exam_id' => (int) $r['exam_id'], 'exam' => $r['exam_title'], 'name' => $r['full_name'], 'nis' => $r['nis'], 'class' => $r['class_name'],
                'status' => $r['status'], 'online' => $online, 'violations' => (int) $r['violation_count'], 'attempt' => (int) $r['attempt_number'],
                'answered' => $answered[$sid] ?? 0, 'total' => (int) $r['total_q'],
                'started_at' => $r['started_at'], 'deadline_at' => $r['deadline_at'], 'last_seen_at' => $r['last_seen_at'],
                'camera' => (bool) $r['camera_enabled'],
                'photo_url' => isset($photo[$sid]) ? url('guru/camera/photo/' . $photo[$sid]) : null,
                'face_url' => isset($face[$sid]) ? url('guru/camera/photo/' . $face[$sid]) : null,
                'video_url' => isset($video[$sid]) ? url('guru/camera/video/' . $video[$sid]['id']) : null,
                'video_count' => $video[$sid]['n'] ?? 0,
                'gps_url' => gps_valid($r['gps_lat'] !== null ? (float) $r['gps_lat'] : null, $r['gps_lng'] !== null ? (float) $r['gps_lng'] : null) ? gps_maps_url($r['gps_lat'], $r['gps_lng']) : null,
            ];
        }
        header('Content-Type: application/json; charset=utf-8');
        $json = json_dumps(['sessions' => $out, 'server_time' => $now]);
        Cache::set($cacheKey, $json, 3);
        echo $json;
    }

    public function cameraWall(string $id): void
    {
        $user = Auth::requireRole('teacher', 'administrator', 'proctor');
        $exam = $this->ownedExam((int) $id, $user);
        View::render('teacher/camera_wall', ['title' => 'Wall Kamera', 'exam' => $exam]);
    }

    public function cameraWallData(string $id): void
    {
        $user = Auth::requireRole('teacher', 'administrator', 'proctor');
        $exam = $this->ownedExam((int) $id, $user);
        $rows = Database::all(
            "SELECT s.id AS session_id, s.status, s.violation_count, s.last_seen_at, s.attempt_number,
                    u.full_name, sp.nis, c.name AS class_name,
                    ph.id AS photo_id, ph.captured_at AS photo_at, ph.face_score AS photo_face_score,
                    s.gps_lat, s.gps_lng, s.gps_denied
             FROM student_exam_sessions s
             JOIN users u ON u.id = s.student_id
             LEFT JOIN students sp ON sp.user_id = u.id
             LEFT JOIN classes c ON c.id = sp.class_id
             LEFT JOIN student_photos ph ON ph.id = (
                SELECT p2.id FROM student_photos p2 WHERE p2.session_id = s.id AND p2.kind = 'snapshot'
                ORDER BY p2.captured_at DESC, p2.id DESC LIMIT 1)
             WHERE s.exam_id = :id AND s.status = 'in_progress'
             ORDER BY u.full_name ASC",
            ['id' => $exam['id']]
        );
        $now = utcnow();
        // Crop wajah terbaru per sesi (satu query untuk semua peserta yang tampil)
        $faceIds = [];
        if ($rows) {
            $in = implode(',', array_map(fn ($r) => (int) $r['session_id'], $rows));
            foreach (Database::all("SELECT session_id, MAX(id) AS fid FROM student_photos WHERE kind = 'face' AND session_id IN ({$in}) GROUP BY session_id") as $f) {
                $faceIds[(int) $f['session_id']] = (int) $f['fid'];
            }
        }
        $data = array_map(function ($r) use ($now, $faceIds) {
            $online = $r['last_seen_at'] && (strtotime($now . ' UTC') - strtotime($r['last_seen_at'] . ' UTC')) <= 30;
            $sid = (int) $r['session_id'];
            return [
                'session_id' => $sid, 'name' => $r['full_name'], 'nis' => $r['nis'], 'class' => $r['class_name'],
                'attempt' => (int) $r['attempt_number'], 'online' => $online, 'violation_count' => (int) $r['violation_count'],
                'photo_url' => $r['photo_id'] ? url('guru/camera/photo/' . $r['photo_id']) : null,
                'photo_at' => $r['photo_at'],
                'face_url' => isset($faceIds[$sid]) ? url('guru/camera/photo/' . $faceIds[$sid]) : null,
                // true hanya bila detektor aktif dan foto terbaru tidak memuat wajah
                'no_face' => $r['photo_id'] && $r['photo_face_score'] !== null && (float) $r['photo_face_score'] <= 0.0,
                'gps_url' => gps_valid($r['gps_lat'] !== null ? (float) $r['gps_lat'] : null, $r['gps_lng'] !== null ? (float) $r['gps_lng'] : null)
                    ? gps_maps_url($r['gps_lat'], $r['gps_lng']) : null,
                'gps_denied' => (bool) $r['gps_denied'],
            ];
        }, $rows);
        header('Content-Type: application/json; charset=utf-8');
        echo json_dumps(['sessions' => $data, 'server_time' => $now]);
    }

    /** Sesi milik ujian yang boleh dipantau oleh guru/admin/proktor ini (dipakai untuk endpoint kamera). */
    private function sessionForCameraAccess(int $sessionId, array $user): array
    {
        $session = Database::one('SELECT * FROM student_exam_sessions WHERE id = :id', ['id' => $sessionId]);
        if (!$session) { http_response_code(404); exit('Sesi tidak ditemukan.'); }
        $this->ownedExam((int) $session['exam_id'], $user); // melempar 403 bila bukan pemilik ujian (kecuali admin/proktor)
        return $session;
    }

    public function sessionCameraLog(string $id): void
    {
        $user = Auth::requireRole('teacher', 'administrator', 'proctor');
        $session = $this->sessionForCameraAccess((int) $id, $user);
        $photos = Database::all(
            "SELECT id, captured_at FROM student_photos WHERE session_id = :sid AND kind = 'snapshot' ORDER BY captured_at DESC, id DESC LIMIT 12",
            ['sid' => $session['id']]
        );
        $faces = Database::all(
            "SELECT id, captured_at, face_score FROM student_photos WHERE session_id = :sid AND kind = 'face' ORDER BY captured_at DESC, id DESC LIMIT 24",
            ['sid' => $session['id']]
        );
        $gps = Database::all(
            'SELECT lat, lng, accuracy, source, created_at FROM student_gps_logs WHERE session_id = :sid ORDER BY id DESC LIMIT 10',
            ['sid' => $session['id']]
        );
        $videos = Database::all(
            'SELECT id, segment_index, mime_type, has_audio, size_bytes, started_at, ended_at FROM camera_recordings
             WHERE session_id = :sid ORDER BY segment_index DESC LIMIT 8',
            ['sid' => $session['id']]
        );
        header('Content-Type: application/json; charset=utf-8');
        echo json_dumps([
            'photos' => array_map(fn ($p) => ['url' => url('guru/camera/photo/' . $p['id']), 'captured_at' => $p['captured_at']], $photos),
            'faces' => array_map(fn ($p) => ['url' => url('guru/camera/photo/' . $p['id']), 'captured_at' => $p['captured_at'], 'score' => $p['face_score'] !== null ? (float) $p['face_score'] : null], $faces),
            'gps' => array_map(fn ($g) => [
                'label' => gps_label($g['lat'], $g['lng']), 'url' => gps_maps_url($g['lat'], $g['lng']),
                'accuracy' => $g['accuracy'] !== null ? round((float) $g['accuracy']) : null, 'source' => $g['source'], 'at' => $g['created_at'],
            ], $gps),
            'videos' => array_map(fn ($v) => [
                'url' => url('guru/camera/video/' . $v['id']), 'segment' => (int) $v['segment_index'],
                'has_audio' => (bool) $v['has_audio'], 'size_kb' => round($v['size_bytes'] / 1024),
                'started_at' => $v['started_at'], 'ended_at' => $v['ended_at'],
            ], $videos),
        ]);
    }

    public function cameraPhotoServe(string $photoId): void
    {
        $user = Auth::requireRole('teacher', 'administrator', 'proctor');
        $photo = Database::one('SELECT * FROM student_photos WHERE id = :id', ['id' => $photoId]);
        if (!$photo) { http_response_code(404); exit; }
        $this->sessionForCameraAccess((int) $photo['session_id'], $user);
        $path = storage_path('uploads/exam_photos') . '/' . $photo['filename'];
        if (!is_file($path)) { http_response_code(404); exit; }
        header('Content-Type: ' . $photo['mime_type']);
        header('Cache-Control: private, max-age=15');
        readfile($path);
    }

    public function cameraVideoServe(string $recordingId): void
    {
        $user = Auth::requireRole('teacher', 'administrator', 'proctor');
        $rec = Database::one('SELECT * FROM camera_recordings WHERE id = :id', ['id' => $recordingId]);
        if (!$rec) { http_response_code(404); exit; }
        $this->sessionForCameraAccess((int) $rec['session_id'], $user);
        $path = storage_path('recordings') . '/' . $rec['filename'];
        if (!is_file($path)) { http_response_code(404); exit; }
        $size = filesize($path);
        $mime = preg_match('#^video/[a-z0-9.+-]+$#i', (string) $rec['mime_type']) ? $rec['mime_type'] : 'video/webm';
        session_write_close(); // jangan menahan sesi login selama video dialirkan

        header('Content-Type: ' . $mime);
        header('Accept-Ranges: bytes');
        header('Cache-Control: private, max-age=3600');
        header('X-Content-Type-Options: nosniff');
        if (($_GET['dl'] ?? '') === '1') {
            $ext = pathinfo($rec['filename'], PATHINFO_EXTENSION) ?: 'webm';
            header('Content-Disposition: attachment; filename="rekaman-sesi' . (int) $rec['session_id'] . '-segmen' . (int) $rec['segment_index'] . '.' . $ext . '"');
        }
        // Dukungan Range supaya video bisa digeser (seek) dan dimulai cepat di semua browser.
        $start = 0;
        $end = $size - 1;
        if (isset($_SERVER['HTTP_RANGE']) && preg_match('/bytes=(\d*)-(\d*)/', (string) $_SERVER['HTTP_RANGE'], $m) && ($m[1] !== '' || $m[2] !== '')) {
            if ($m[1] === '') { $start = max(0, $size - (int) $m[2]); }
            else { $start = (int) $m[1]; if ($m[2] !== '') $end = min($end, (int) $m[2]); }
            if ($start > $end || $start >= $size) {
                http_response_code(416);
                header('Content-Range: bytes */' . $size);
                exit;
            }
            http_response_code(206);
            header('Content-Range: bytes ' . $start . '-' . $end . '/' . $size);
        }
        header('Content-Length: ' . ($end - $start + 1));
        $fh = fopen($path, 'rb');
        fseek($fh, $start);
        $left = $end - $start + 1;
        while ($left > 0 && !feof($fh)) {
            $chunk = fread($fh, min(1048576, $left));
            if ($chunk === false) break;
            echo $chunk;
            $left -= strlen($chunk);
        }
        fclose($fh);
        exit;
    }

    /** Halaman pemutar semua rekaman satu peserta (urut, putar otomatis berurutan, unduh per segmen). */
    public function sessionRecordings(string $id): void
    {
        $user = Auth::requireRole('teacher', 'administrator', 'proctor');
        $session = $this->sessionForCameraAccess((int) $id, $user);
        $exam = Database::one('SELECT * FROM exams WHERE id = :id', ['id' => $session['exam_id']]);
        $student = Database::one('SELECT u.full_name, sp.nis FROM users u LEFT JOIN students sp ON sp.user_id = u.id WHERE u.id = :id', ['id' => $session['student_id']]);
        $videos = Database::all(
            'SELECT id, segment_index, mime_type, has_audio, size_bytes, started_at, ended_at FROM camera_recordings
             WHERE session_id = :sid ORDER BY started_at ASC, segment_index ASC, id ASC',
            ['sid' => $session['id']]
        );
        View::render('teacher/session_recordings', [
            'title' => 'Rekaman Ujian', 'session' => $session, 'exam' => $exam, 'student' => $student ?: ['full_name' => '-', 'nis' => ''], 'videos' => $videos,
        ]);
    }

    public function monitorData(string $id): void
    {
        $user = Auth::requireRole('teacher', 'administrator', 'proctor');
        $exam = $this->ownedExam((int) $id, $user);
        $rows = Database::all(
            'SELECT s.*, u.full_name, sp.nis, c.name AS class_name
             FROM student_exam_sessions s JOIN users u ON u.id = s.student_id
             LEFT JOIN students sp ON sp.user_id = u.id LEFT JOIN classes c ON c.id = sp.class_id
             WHERE s.exam_id = :id ORDER BY u.full_name ASC',
            ['id' => $exam['id']]
        );
        $now = utcnow();
        $data = array_map(function ($r) use ($now) {
            $isOnline = $r['last_seen_at'] && (strtotime($now . ' UTC') - strtotime($r['last_seen_at'] . ' UTC')) <= 30 && $r['status'] === 'in_progress';
            return [
                'id' => (int) $r['id'], 'name' => $r['full_name'], 'nis' => $r['nis'], 'class' => $r['class_name'],
                'attempt' => (int) $r['attempt_number'], 'status' => $r['status'], 'percentage' => (float) $r['percentage'],
                'violation_count' => (int) $r['violation_count'], 'online' => $isOnline, 'last_seen_at' => $r['last_seen_at'],
            ];
        }, $rows);
        header('Content-Type: application/json; charset=utf-8');
        echo json_dumps(['sessions' => $data]);
    }

    private function sessionOwnedByExam(int $sessionId, array $user): array
    {
        $item = Database::one('SELECT * FROM student_exam_sessions WHERE id = :id', ['id' => $sessionId]);
        if (!$item) { http_response_code(404); exit('Sesi tidak ditemukan.'); }
        $this->ownedExam((int) $item['exam_id'], $user);
        return $item;
    }

    public function sessionAction(string $id): void
    {
        $user = Auth::requireRole('teacher', 'administrator', 'proctor');
        Csrf::verify();
        $item = $this->sessionOwnedByExam((int) $id, $user);
        $exam = Database::one('SELECT * FROM exams WHERE id = :id', ['id' => $item['exam_id']]);
        $action = trim((string) input('action'));
        $returnTo = trim((string) input('return_to'));
        $now = utcnow();

        if ($action === 'warn') {
            Database::run(
                'INSERT INTO violations (session_id, violation_type, detail, created_at) VALUES (:sid, "teacher_warning", :d, :now)',
                ['sid' => $item['id'], 'd' => input('detail') ?: 'Peringatan dari guru', 'now' => $now]
            );
        } elseif (in_array($action, ['reopen', 'reset_access'], true)) {
            $otherActive = Database::one(
                "SELECT id FROM student_exam_sessions WHERE exam_id = :eid AND student_id = :sid AND status = 'in_progress' AND id != :id",
                ['eid' => $item['exam_id'], 'sid' => $item['student_id'], 'id' => $item['id']]
            );
            if ($otherActive) {
                flash('danger', 'Tidak dapat memulihkan percobaan; siswa masih aktif pada percobaan lain.');
                redirect($returnTo ?: '/guru/exams/' . $item['exam_id'] . '/monitor');
            }
            $minutes = min(max(input_int('minutes', 10) ?? 10, 1), 240);
            $newDeadline = dt_add_minutes(max($item['deadline_at'], $now), $minutes);
            $set = "status='in_progress', submitted_at=NULL, lock_reason=NULL, deadline_at=:dl";
            $params = ['dl' => $newDeadline, 'id' => $item['id']];
            if ($action === 'reset_access') {
                $set .= ", device_token=:dt, last_seen_at=:stale, ip_address=NULL, user_agent=NULL";
                $params['dt'] = bin2hex(random_bytes(16));
                $params['stale'] = gmdate('Y-m-d H:i:s', time() - (int) config_val('session_stale_seconds', 60) - 5);
                flash('success', "Akses ujian berhasil direset. Jawaban tetap tersimpan dan waktu ditambah {$minutes} menit.");
            }
            Database::run("UPDATE student_exam_sessions SET {$set} WHERE id=:id", $params);
        } elseif ($action === 'add_time') {
            $minutes = min(max(input_int('minutes', 5) ?? 5, 1), 240);
            $newDeadline = dt_add_minutes(max($item['deadline_at'], $now), $minutes);
            Database::run('UPDATE student_exam_sessions SET deadline_at = :dl WHERE id = :id', ['dl' => $newDeadline, 'id' => $item['id']]);
        } elseif ($action === 'lock') {
            Database::run("UPDATE student_exam_sessions SET status='locked', lock_reason='Dikunci oleh guru' WHERE id=:id", ['id' => $item['id']]);
            Scoring::recalculateSession((int) $item['id']);
        } elseif ($action === 'force_submit') {
            Database::run("UPDATE student_exam_sessions SET status='auto_submitted', submitted_at=:now WHERE id=:id", ['now' => $now, 'id' => $item['id']]);
            Scoring::recalculateSession((int) $item['id']);
        } elseif ($action === 'reset_attempt') {
            if ($user['role_name'] === 'proctor') {
                flash('danger', 'Pengawas/proktor tidak memiliki izin untuk menghapus percobaan ujian.');
                redirect($returnTo ?: '/guru/exams/' . $item['exam_id'] . '/monitor');
            }
            Database::run('DELETE FROM student_exam_sessions WHERE id = :id', ['id' => $item['id']]);
            flash('success', 'Percobaan telah direset penuh. Siswa dapat mulai dari awal.');
            redirect('/guru/exams/' . $item['exam_id'] . '/monitor');
        } else {
            flash('danger', 'Tindakan monitoring tidak dikenali.');
            redirect($returnTo ?: '/guru/exams/' . $item['exam_id'] . '/monitor');
        }

        if ($action !== 'reset_access') {
            flash('success', 'Tindakan monitoring berhasil diterapkan.');
        }
        redirect($returnTo ?: '/guru/exams/' . $item['exam_id'] . '/monitor');
    }

    // ------------------------------------------------------------------
    // Koreksi: uraian + override nilai untuk SEMUA tipe soal
    // ------------------------------------------------------------------
    private const TYPE_LABELS = [
        'essay' => 'Uraian', 'short_answer' => 'Isian Singkat', 'single_choice' => 'Pilihan Ganda', 'multiple_choice' => 'PG Kompleks',
        'true_false' => 'Benar/Salah', 'matching' => 'Menjodohkan', 'category' => 'Kategori',
    ];

    /** Soal ujian + bobot efektif + opsi. @return array<int,array> keyed by question id */
    private function examQuestionMap(int $examId): array
    {
        $rows = Database::all(
            'SELECT q.*, eq.weight_override, eq.position AS eq_pos FROM exam_questions eq JOIN questions q ON q.id = eq.question_id WHERE eq.exam_id = :eid ORDER BY eq.position, q.id',
            ['eid' => $examId]
        );
        $map = [];
        foreach ($rows as $r) {
            $r['eff_weight'] = $r['weight_override'] !== null ? (float) $r['weight_override'] : (float) $r['weight'];
            $r['options'] = [];
            $map[(int) $r['id']] = $r;
        }
        if ($map) {
            $in = implode(',', array_keys($map));
            foreach (Database::all("SELECT * FROM question_options WHERE question_id IN ({$in}) ORDER BY question_id, position, id") as $o) $map[(int) $o['question_id']]['options'][] = $o;
        }
        return $map;
    }

    private function finishGrading(array $sessionIds): void
    {
        foreach (array_unique($sessionIds) as $sid) {
            Scoring::recalculateSession((int) $sid);
            $pending = Database::one(
                "SELECT COUNT(*) AS c FROM student_answers sa JOIN questions q ON q.id = sa.question_id
                 WHERE sa.session_id = :s AND q.question_type = 'essay' AND sa.manual_score IS NULL AND sa.answer_text IS NOT NULL AND TRIM(sa.answer_text) <> ''",
                ['s' => $sid]
            );
            if ((int) ($pending['c'] ?? 0) === 0) {
                Database::run("UPDATE student_exam_sessions SET status = 'graded' WHERE id = :id AND status IN ('submitted', 'auto_submitted', 'graded')", ['id' => $sid]);
            }
        }
    }

    /** Skor yang disimpan dari form: kosong = tidak diubah; centang "hapus" = kembali otomatis. Juga rubrik & umpan balik. */
    private function saveScores(array $answerIds, array $maxById, array $rubricByAnswer = []): array
    {
        $touched = [];
        $existing = [];
        if ($answerIds) {
            foreach (Database::all('SELECT id, manual_score, feedback FROM student_answers WHERE id IN (' . implode(',', array_map('intval', array_keys($answerIds))) . ')') as $r) $existing[(int) $r['id']] = $r;
        }
        foreach ($answerIds as $aid => $sessionId) {
            $max = $maxById[$aid] ?? 0.0;
            // umpan balik guru (hanya bila field ikut terkirim dan berubah; tidak memengaruhi nilai)
            if (array_key_exists('fb_' . $aid, $_POST)) {
                $fb = trim((string) $_POST['fb_' . $aid]);
                $fb = $fb === '' ? null : mb_substr($fb, 0, 4000);
                if ($fb !== (($existing[$aid]['feedback'] ?? '') === '' ? null : $existing[$aid]['feedback'])) {
                    Database::run('UPDATE student_answers SET feedback = :f WHERE id = :id', ['f' => $fb, 'id' => $aid]);
                }
            }
            if (!empty($_POST['clear_' . $aid])) {
                Database::run('UPDATE student_answers SET manual_score = NULL, rubric_scores = NULL WHERE id = :id', ['id' => $aid]);
                $touched[] = $sessionId;
                continue;
            }
            $criteria = $rubricByAnswer[$aid] ?? [];
            if ($criteria) { // nilai dari rubrik: jumlah skor kriteria
                $vals = []; $sum = 0.0; $any = false;
                foreach ($criteria as $i => $c) {
                    $raw = $_POST['rub_' . $aid . '_' . $i] ?? null;
                    if ($raw !== null && trim((string) $raw) !== '') $any = true;
                    $v = min(max((float) str_replace(',', '.', (string) ($raw ?? 0)), 0), (float) $c['max']);
                    $vals[] = $v; $sum += $v;
                }
                if ($any) {
                    $sum = min($sum, $max);
                    if (isset($existing[$aid]) && $existing[$aid]['manual_score'] !== null && abs((float) $existing[$aid]['manual_score'] - $sum) < 0.0001) { Database::run('UPDATE student_answers SET rubric_scores = :r WHERE id = :id', ['r' => json_dumps($vals), 'id' => $aid]); continue; }
                    Database::run('UPDATE student_answers SET manual_score = :v, rubric_scores = :r WHERE id = :id', ['v' => $sum, 'r' => json_dumps($vals), 'id' => $aid]);
                    $touched[] = $sessionId;
                    continue;
                }
            }
            $raw = $_POST['score_' . $aid] ?? null;
            if ($raw === null || trim((string) $raw) === '') continue;
            $value = min(max((float) str_replace(',', '.', (string) $raw), 0), $max);
            if (isset($existing[$aid]) && $existing[$aid]['manual_score'] !== null && abs((float) $existing[$aid]['manual_score'] - $value) < 0.0001) continue; // tidak berubah
            Database::run('UPDATE student_answers SET manual_score = :v WHERE id = :id', ['v' => $value, 'id' => $aid]);
            $touched[] = $sessionId;
        }
        return $touched;
    }

    /** @return array<int,array{name:string,max:float}> */
    private function parseRubric(?string $json): array
    {
        $d = json_loads((string) $json, []);
        $out = [];
        foreach ((is_array($d) ? $d : []) as $c) {
            if (isset($c['name'], $c['max']) && (float) $c['max'] > 0) $out[] = ['name' => (string) $c['name'], 'max' => (float) $c['max']];
        }
        return $out;
    }

    public function gradeForm(string $id): void
    {
        $user = Auth::requireRole('teacher', 'administrator');
        $item = $this->sessionOwnedByExam((int) $id, $user);
        $exam = Database::one('SELECT * FROM exams WHERE id = :id', ['id' => $item['exam_id']]);
        $qmap = $this->examQuestionMap((int) $exam['id']);
        $rows = [];
        foreach (Database::all('SELECT * FROM student_answers WHERE session_id = :sid', ['sid' => $item['id']]) as $a) {
            $q = $qmap[(int) $a['question_id']] ?? null;
            if ($q) $rows[] = ['q' => $q, 'a' => $a];
        }
        $onlyEssay = ($_GET['semua'] ?? '') !== '1';
        usort($rows, fn ($x, $y) => [$x['q']['question_type'] === 'essay' ? 0 : 1, $x['q']['eq_pos']] <=> [$y['q']['question_type'] === 'essay' ? 0 : 1, $y['q']['eq_pos']]);
        View::render('teacher/grade_session', [
            'title' => 'Koreksi Jawaban', 'session' => $item, 'exam' => $exam, 'rows' => $rows, 'only_essay' => $onlyEssay,
            'student' => Database::one('SELECT full_name FROM users WHERE id = :id', ['id' => $item['student_id']]),
        ]);
    }

    public function gradeSubmit(string $id): void
    {
        $user = Auth::requireRole('teacher', 'administrator');
        Csrf::verify();
        $item = $this->sessionOwnedByExam((int) $id, $user);
        $qmap = $this->examQuestionMap((int) $item['exam_id']);
        $ids = []; $max = [];
        foreach (Database::all('SELECT id, question_id FROM student_answers WHERE session_id = :sid', ['sid' => $item['id']]) as $a) {
            if (!isset($qmap[(int) $a['question_id']])) continue;
            $ids[(int) $a['id']] = (int) $item['id'];
            $max[(int) $a['id']] = $qmap[(int) $a['question_id']]['eff_weight'];
        }
        $touched = $this->saveScores($ids, $max);
        $this->finishGrading($touched ?: [(int) $item['id']]);
        flash('success', 'Nilai koreksi berhasil disimpan.');
        redirect('/laporan/session/' . $item['id']);
    }

    /** Koreksi per soal: satu soal, semua jawaban peserta (efisien untuk uraian). */
    public function koreksiPage(string $id): void
    {
        $user = Auth::requireRole('teacher', 'administrator');
        $exam = $this->ownedExam((int) $id, $user);
        $qmap = $this->examQuestionMap((int) $exam['id']);
        $typeFilter = trim((string) ($_GET['tipe'] ?? ''));
        $qid = (int) ($_GET['q'] ?? 0);
        $classFilter = (int) ($_GET['class_id'] ?? 0);

        // ringkasan per soal: jumlah jawaban & yang belum dikoreksi (uraian)
        $stat = [];
        foreach (Database::all(
            "SELECT sa.question_id, COUNT(*) AS total,
                    SUM(CASE WHEN sa.manual_score IS NULL THEN 1 ELSE 0 END) AS ungraded,
                    SUM(CASE WHEN sa.manual_score IS NOT NULL THEN 1 ELSE 0 END) AS overridden
             FROM student_answers sa JOIN student_exam_sessions s ON s.id = sa.session_id
             WHERE s.exam_id = :eid AND s.status IN ('submitted', 'auto_submitted', 'graded') AND sa.answer_text IS NOT NULL AND TRIM(sa.answer_text) <> ''
             GROUP BY sa.question_id",
            ['eid' => $exam['id']]
        ) as $r) $stat[(int) $r['question_id']] = $r;
        $list = [];
        $n = 0;
        foreach ($qmap as $q) {
            $n++;
            if ($typeFilter !== '' && $q['question_type'] !== $typeFilter) continue;
            $list[] = $q + ['no' => $n, 'stat' => $stat[(int) $q['id']] ?? ['total' => 0, 'ungraded' => 0, 'overridden' => 0]];
        }
        if (!$qid && $list) {
            foreach ($list as $q) if ($q['question_type'] === 'essay' && (int) $q['stat']['ungraded'] > 0) { $qid = (int) $q['id']; break; }
            if (!$qid) $qid = (int) $list[0]['id'];
        }
        $cur = $qmap[$qid] ?? null;
        $answers = [];
        if ($cur) {
            $answers = Database::all(
                "SELECT sa.*, s.attempt_number, u.full_name, sp.nis, sp.class_id, c.name AS class_name
                 FROM student_answers sa
                 JOIN student_exam_sessions s ON s.id = sa.session_id
                 JOIN users u ON u.id = s.student_id
                 LEFT JOIN students sp ON sp.user_id = u.id LEFT JOIN classes c ON c.id = sp.class_id
                 WHERE s.exam_id = :eid AND sa.question_id = :qid AND s.status IN ('submitted', 'auto_submitted', 'graded')
                   AND sa.answer_text IS NOT NULL AND TRIM(sa.answer_text) <> ''
                 ORDER BY c.name, u.full_name, s.attempt_number",
                ['eid' => $exam['id'], 'qid' => $qid]
            );
            if (($_GET['filter'] ?? '') === 'belum') $answers = array_values(array_filter($answers, fn ($a) => $a['manual_score'] === null));
            if ($classFilter) $answers = array_values(array_filter($answers, fn ($a) => (int) ($a['class_id'] ?? 0) === $classFilter));
        }
        $essayTotal = 0; $essayDone = 0;
        foreach ($list as $lq) if ($lq['question_type'] === 'essay') { $essayTotal += (int) $lq['stat']['total']; $essayDone += (int) $lq['stat']['total'] - (int) $lq['stat']['ungraded']; }
        $classes = Database::all('SELECT DISTINCT c.id, c.name FROM student_exam_sessions s JOIN students sp ON sp.user_id = s.student_id JOIN classes c ON c.id = sp.class_id WHERE s.exam_id = :eid ORDER BY c.name', ['eid' => $exam['id']]);
        $keys = array_keys($qmap); $pos = $cur ? array_search((int) $cur['id'], $keys, true) : false;
        View::render('tools/koreksi', [
            'rubric' => $cur ? $this->parseRubric($cur['rubric'] ?? null) : [], 'classes' => $classes, 'class_filter' => $classFilter,
            'essay_total' => $essayTotal, 'essay_done' => $essayDone,
            'prev_id' => ($pos !== false && $pos > 0) ? $keys[$pos - 1] : null, 'next_id' => ($pos !== false && isset($keys[$pos + 1])) ? $keys[$pos + 1] : null,
            'title' => 'Koreksi Jawaban', 'exam' => $exam, 'list' => $list, 'cur' => $cur, 'answers' => $answers,
            'type_labels' => self::TYPE_LABELS, 'type_filter' => $typeFilter, 'only_pending' => ($_GET['filter'] ?? '') === 'belum',
        ]);
    }

    /** Simpan rubrik (kriteria|skor maks per baris) dan kata kunci untuk satu soal uraian. */
    public function koreksiRubric(string $id): void
    {
        $user = Auth::requireRole('teacher', 'administrator');
        Csrf::verify();
        $exam = $this->ownedExam((int) $id, $user);
        $qid = (int) input_int('question_id', 0);
        $qmap = $this->examQuestionMap((int) $exam['id']);
        if (!isset($qmap[$qid])) { flash('danger', 'Soal tidak ditemukan.'); redirect('/guru/exams/' . $exam['id'] . '/koreksi'); }
        $criteria = [];
        foreach (preg_split('/\r?\n/', (string) ($_POST['rubric'] ?? '')) as $line) {
            $line = trim($line);
            if ($line === '') continue;
            if (preg_match('/^(.*?)[|;\t]\s*([0-9]+(?:[.,][0-9]+)?)\s*$/u', $line, $m) && trim($m[1]) !== '') {
                $criteria[] = ['name' => trim($m[1]), 'max' => (float) str_replace(',', '.', $m[2])];
            }
        }
        $kw = trim((string) ($_POST['keywords'] ?? ''));
        try {
            Database::run('UPDATE questions SET rubric = :r, essay_keywords = :k WHERE id = :id', [
                'r' => $criteria ? json_dumps($criteria) : null, 'k' => $kw === '' ? null : mb_substr($kw, 0, 2000), 'id' => $qid,
            ]);
            $total = array_sum(array_column($criteria, 'max'));
            flash('success', 'Rubrik disimpan' . ($criteria ? " ({$total} poin maksimum; bobot soal " . $qmap[$qid]['eff_weight'] . ' membatasi nilai akhir).' : '.'));
        } catch (Throwable $e) {
            flash('danger', 'Gagal menyimpan rubrik: ' . $e->getMessage());
        }
        redirect('/guru/exams/' . $exam['id'] . '/koreksi?q=' . $qid);
    }

    /** Unduh rekap koreksi (CSV): semua jawaban uraian pada ujian, atau satu soal (?q=). */
    public function koreksiCsv(string $id): void
    {
        $user = Auth::requireRole('teacher', 'administrator');
        $exam = $this->ownedExam((int) $id, $user);
        $qmap = $this->examQuestionMap((int) $exam['id']);
        $only = (int) ($_GET['q'] ?? 0);
        $no = 0; $numbers = [];
        foreach ($qmap as $qid => $q) { $no++; $numbers[$qid] = $no; }
        $rows = Database::all(
            "SELECT sa.question_id, sa.answer_text, sa.manual_score, sa.auto_score, sa.feedback, s.attempt_number, u.full_name, sp.nis, c.name AS class_name
             FROM student_answers sa JOIN student_exam_sessions s ON s.id = sa.session_id JOIN users u ON u.id = s.student_id
             LEFT JOIN students sp ON sp.user_id = u.id LEFT JOIN classes c ON c.id = sp.class_id
             WHERE s.exam_id = :eid AND s.status IN ('submitted', 'auto_submitted', 'graded')
             ORDER BY c.name, u.full_name, sa.question_id",
            ['eid' => $exam['id']]
        );
        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="koreksi-' . preg_replace('/[^A-Za-z0-9_-]+/', '_', (string) $exam['title']) . '.csv"');
        $out = fopen('php://output', 'w');
        fwrite($out, "\xEF\xBB\xBF");
        fputcsv($out, ['Kelas', 'Nama', 'NIS', 'Percobaan', 'No Soal', 'Tipe', 'Jawaban', 'Nilai', 'Bobot', 'Umpan balik']);
        foreach ($rows as $r) {
            $q = $qmap[(int) $r['question_id']] ?? null;
            if (!$q || ($only && (int) $r['question_id'] !== $only) || (!$only && $q['question_type'] !== 'essay')) continue;
            $score = $r['manual_score'] !== null ? $r['manual_score'] : ($q['question_type'] === 'essay' ? '' : $r['auto_score']);
            fputcsv($out, [$r['class_name'], $r['full_name'], $r['nis'], $r['attempt_number'], $numbers[(int) $r['question_id']], self::TYPE_LABELS[$q['question_type']] ?? $q['question_type'],
                RichText::plain((string) $r['answer_text']), $score, $q['eff_weight'], (string) $r['feedback']]);
        }
        fclose($out);
    }

    public function koreksiSave(string $id): void
    {
        $user = Auth::requireRole('teacher', 'administrator');
        Csrf::verify();
        $exam = $this->ownedExam((int) $id, $user);
        $qid = (int) input_int('question_id', 0);
        $qmap = $this->examQuestionMap((int) $exam['id']);
        $q = $qmap[$qid] ?? null;
        if (!$q) { flash('danger', 'Soal tidak ditemukan.'); redirect('/guru/exams/' . $exam['id'] . '/koreksi'); }
        $ids = []; $max = [];
        foreach (Database::all(
            'SELECT sa.id, sa.session_id FROM student_answers sa JOIN student_exam_sessions s ON s.id = sa.session_id WHERE s.exam_id = :eid AND sa.question_id = :qid',
            ['eid' => $exam['id'], 'qid' => $qid]
        ) as $a) { $ids[(int) $a['id']] = (int) $a['session_id']; $max[(int) $a['id']] = $q['eff_weight']; }
        $rub = [];
        $criteria = $this->parseRubric($q['rubric'] ?? null);
        if ($criteria) foreach ($ids as $aid => $_) $rub[$aid] = $criteria;
        $touched = $this->saveScores($ids, $max, $rub);
        $this->finishGrading($touched);
        flash('success', $touched ? count(array_unique($touched)) . ' lembar jawaban diperbarui dan nilai peserta dihitung ulang.' : 'Perubahan disimpan (tidak ada nilai yang berubah).');
        $back = '/guru/exams/' . $exam['id'] . '/koreksi?q=' . $qid;
        if (!empty($_POST['tipe'])) $back .= '&tipe=' . rawurlencode((string) $_POST['tipe']);
        if (!empty($_POST['filter'])) $back .= '&filter=' . rawurlencode((string) $_POST['filter']);
        if (!empty($_POST['next'])) {
            $keys = array_keys($qmap); $pos = array_search($qid, $keys, true);
            if ($pos !== false && isset($keys[$pos + 1])) $back = '/guru/exams/' . $exam['id'] . '/koreksi?q=' . $keys[$pos + 1];
        }
        redirect($back);
    }
}
