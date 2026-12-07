<?php
declare(strict_types=1);

class ReportsController
{
    public function index(): void
    {
        $user = Auth::requireRole('administrator', 'teacher');
        $isAdmin = $user['role_name'] === 'administrator';
        $rows = Database::all(
            'SELECT e.*, s.name AS subject_name FROM exams e JOIN subjects s ON s.id = e.subject_id ' .
            ($isAdmin ? '' : 'WHERE e.teacher_id = :tid') . ' ORDER BY e.created_at DESC',
            $isAdmin ? [] : ['tid' => $user['id']]
        );
        View::render('reports/index', ['title' => 'Laporan', 'exams' => $rows]);
    }

    public function examReport(string $id): void
    {
        $user = Auth::requireRole('administrator', 'teacher');
        $exam = Database::one('SELECT * FROM exams WHERE id = :id', ['id' => $id]);
        if (!$exam) { http_response_code(404); exit('Ujian tidak ditemukan.'); }
        if ($user['role_name'] !== 'administrator' && (int) $exam['teacher_id'] !== (int) $user['id']) {
            http_response_code(403); exit('Bukan ujian Anda.');
        }
        $sessions = Database::all(
            'SELECT s.*, u.full_name, sp.nis, c.name AS class_name
             FROM student_exam_sessions s JOIN users u ON u.id = s.student_id
             LEFT JOIN students sp ON sp.user_id = u.id LEFT JOIN classes c ON c.id = sp.class_id
             WHERE s.exam_id = :id ORDER BY c.name, u.full_name, s.attempt_number',
            ['id' => $exam['id']]
        );
        $byStudent = [];
        foreach ($sessions as $s) {
            $byStudent[$s['student_id']]['name'] = $s['full_name'];
            $byStudent[$s['student_id']]['nis'] = $s['nis'];
            $byStudent[$s['student_id']]['class'] = $s['class_name'];
            $byStudent[$s['student_id']]['attempts'][] = $s;
        }
        foreach ($byStudent as &$entry) {
            $completed = array_values(array_filter($entry['attempts'], fn ($a) => $a['submitted_at'] !== null));
            $entry['official'] = Scoring::selectOfficialAttempt($completed, $exam['attempt_score_mode']);
        }
        unset($entry);
        $classOptions = [];
        // Kelas yang terdaftar di ujian (termasuk yang belum ada peserta yang mulai)
        foreach (Database::all('SELECT c.id, c.name FROM exam_classes ec JOIN classes c ON c.id = ec.class_id WHERE ec.exam_id = :id ORDER BY c.name', ['id' => $exam['id']]) as $c) {
            $classOptions[(int) $c['id']] = $c['name'];
        }
        View::render('reports/exam_report', [
            'title' => 'Laporan Ujian', 'exam' => $exam, 'by_student' => $byStudent, 'classes' => $classOptions ?? [],
        ]);
    }

    public function sessionDetail(string $id): void
    {
        $user = Auth::requireRole('administrator', 'teacher');
        $session = Database::one('SELECT * FROM student_exam_sessions WHERE id = :id', ['id' => $id]);
        if (!$session) { http_response_code(404); exit('Sesi tidak ditemukan.'); }
        $exam = Database::one('SELECT * FROM exams WHERE id = :id', ['id' => $session['exam_id']]);
        if ($user['role_name'] !== 'administrator' && (int) $exam['teacher_id'] !== (int) $user['id']) {
            http_response_code(403); exit('Bukan ujian Anda.');
        }
        $student = Database::one(
            'SELECT u.full_name, sp.nis, c.name AS class_name FROM users u LEFT JOIN students sp ON sp.user_id = u.id
             LEFT JOIN classes c ON c.id = sp.class_id WHERE u.id = :id', ['id' => $session['student_id']]
        );
        $order = json_loads($session['question_order'], []);
        $answers = [];
        foreach (Database::all('SELECT * FROM student_answers WHERE session_id = :sid', ['sid' => $session['id']]) as $a) {
            $answers[(int) $a['question_id']] = $a;
        }
        $questions = [];
        foreach ($order as $qid) {
            $q = Database::one('SELECT * FROM questions WHERE id = :id', ['id' => $qid]);
            if (!$q) continue;
            $q['options'] = Database::all('SELECT * FROM question_options WHERE question_id = :id ORDER BY position', ['id' => $qid]);
            $q['answer'] = $answers[$qid] ?? null;
            $questions[] = $q;
        }
        $violations = Database::all('SELECT * FROM violations WHERE session_id = :sid ORDER BY created_at', ['sid' => $session['id']]);
        View::render('reports/session_detail', [
            'title' => 'Detail Sesi', 'session' => $session, 'exam' => $exam, 'student' => $student,
            'questions' => $questions, 'violations' => $violations,
        ]);
    }
}
