<?php
declare(strict_types=1);

/** Wacana / stimulus bersama (TKA literasi-numerasi, TOEFL Reading & Listening). */
class PassageController
{
    private function subjectsFor(array $user): array
    {
        $isAdmin = $user['role_name'] === 'administrator';
        return Database::all('SELECT * FROM subjects WHERE active = 1' . ($isAdmin ? '' : ' AND teacher_id = :tid') . ' ORDER BY name', $isAdmin ? [] : ['tid' => $user['id']]);
    }

    private function owned(int $id, array $user): array
    {
        $p = Database::one('SELECT * FROM question_passages WHERE id = :id', ['id' => $id]);
        if (!$p) { http_response_code(404); exit('Wacana tidak ditemukan.'); }
        if ($user['role_name'] !== 'administrator' && (int) $p['teacher_id'] !== (int) $user['id']) {
            http_response_code(403); exit('Bukan wacana Anda.');
        }
        return $p;
    }

    public function index(): void
    {
        $user = Auth::requireRole('teacher', 'administrator');
        $isAdmin = $user['role_name'] === 'administrator';
        $where = [];
        $params = [];
        if (!$isAdmin) { $where[] = 'p.teacher_id = :tid'; $params['tid'] = $user['id']; }
        if ($sid = (int) ($_GET['subject_id'] ?? 0)) { $where[] = 'p.subject_id = :sid'; $params['sid'] = $sid; }
        $rows = Database::all(
            'SELECT p.*, s.name AS subject_name, (SELECT COUNT(*) FROM questions q WHERE q.passage_id = p.id) AS question_count
             FROM question_passages p JOIN subjects s ON s.id = p.subject_id'
            . ($where ? ' WHERE ' . implode(' AND ', $where) : '') . ' ORDER BY p.id DESC',
            $params
        );
        View::render('teacher/passages', ['title' => 'Wacana & Bagian Soal', 'passages' => $rows, 'subjects' => $this->subjectsFor($user)]);
    }

    public function form(): void
    {
        $user = Auth::requireRole('teacher', 'administrator');
        View::render('teacher/passage_form', ['title' => 'Wacana Baru', 'passage' => null, 'subjects' => $this->subjectsFor($user)]);
    }

    public function editForm(string $id): void
    {
        $user = Auth::requireRole('teacher', 'administrator');
        $p = $this->owned((int) $id, $user);
        View::render('teacher/passage_form', ['title' => 'Ubah Wacana', 'passage' => $p, 'subjects' => $this->subjectsFor($user)]);
    }

    public function create(): void
    {
        $user = Auth::requireRole('teacher', 'administrator');
        Csrf::verify();
        try {
            $this->save(null, $user);
            flash('success', 'Wacana disimpan. Pilih wacana ini pada soal yang memakainya.');
            redirect('/guru/passages');
        } catch (Throwable $e) {
            flash('danger', $e->getMessage());
            redirect('/guru/passages/new');
        }
    }

    public function editSubmit(string $id): void
    {
        $user = Auth::requireRole('teacher', 'administrator');
        Csrf::verify();
        $p = $this->owned((int) $id, $user);
        try {
            $this->save((int) $p['id'], $user);
            flash('success', 'Wacana diperbarui.');
            redirect('/guru/passages');
        } catch (Throwable $e) {
            flash('danger', $e->getMessage());
            redirect('/guru/passages/' . $p['id'] . '/edit');
        }
    }

    private function save(?int $id, array $user): void
    {
        $subjectId = (int) input_int('subject_id', 0);
        $subject = Database::one('SELECT * FROM subjects WHERE id = :id', ['id' => $subjectId]);
        if (!$subject || ($user['role_name'] !== 'administrator' && (int) $subject['teacher_id'] !== (int) $user['id'])) {
            throw new InvalidArgumentException('Mata pelajaran tidak valid.');
        }
        $title = trim((string) input('title'));
        if ($title === '') throw new InvalidArgumentException('Judul wacana wajib diisi.');
        $kind = array_key_exists((string) input('kind'), passage_kind_labels()) ? (string) input('kind') : 'reading';
        $content = RichText::sanitize((string) input('content'));
        $maxPlays = max(0, min(20, (int) input_int('audio_max_plays', 0)));

        $image = !empty($_FILES['image']['name']) ? save_uploaded_image($_FILES['image'], 'uploads/passages') : null;
        $audio = !empty($_FILES['audio']['name']) ? save_uploaded_audio($_FILES['audio']) : null;
        $removeAudio = input('remove_audio') === '1';
        $removeImage = input('remove_image') === '1';
        if ($content === '' && !$image && !$audio && $id === null) {
            throw new InvalidArgumentException('Isi wacana, gambar, atau audio minimal salah satu harus diisi.');
        }

        if ($id) {
            $sets = 'subject_id=:sid, teacher_id=:tid, title=:t, kind=:k, content=:c, audio_max_plays=:mp';
            $params = ['sid' => $subject['id'], 'tid' => $subject['teacher_id'], 't' => $title, 'k' => $kind, 'c' => $content, 'mp' => $maxPlays, 'id' => $id];
            if ($image) { $sets .= ', image_filename=:img'; $params['img'] = $image; }
            elseif ($removeImage) { $sets .= ', image_filename=NULL'; }
            if ($audio) { $sets .= ', audio_filename=:aud'; $params['aud'] = $audio; }
            elseif ($removeAudio) { $sets .= ', audio_filename=NULL'; }
            Database::run("UPDATE question_passages SET {$sets} WHERE id=:id", $params);
        } else {
            Database::run(
                'INSERT INTO question_passages (subject_id, teacher_id, title, kind, content, image_filename, audio_filename, audio_max_plays, created_at)
                 VALUES (:sid,:tid,:t,:k,:c,:img,:aud,:mp,:now)',
                ['sid' => $subject['id'], 'tid' => $subject['teacher_id'], 't' => $title, 'k' => $kind, 'c' => $content,
                 'img' => $image, 'aud' => $audio, 'mp' => $maxPlays, 'now' => utcnow()]
            );
        }
    }

    public function delete(string $id): void
    {
        $user = Auth::requireRole('teacher', 'administrator');
        Csrf::verify();
        $p = $this->owned((int) $id, $user);
        Database::run('UPDATE questions SET passage_id = NULL WHERE passage_id = :id', ['id' => $p['id']]);
        Database::run('DELETE FROM question_passages WHERE id = :id', ['id' => $p['id']]);
        flash('success', 'Wacana dihapus. Soal yang memakainya tetap ada tanpa wacana.');
        redirect('/guru/passages');
    }
}
