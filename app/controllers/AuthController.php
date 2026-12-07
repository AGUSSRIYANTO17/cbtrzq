<?php
declare(strict_types=1);

class AuthController
{
    public function index(): void
    {
        if (!Auth::check()) {
            redirect('/login');
        }
        $role = Auth::roleName();
        if ($role === 'administrator') redirect('/admin/dashboard');
        if ($role === 'teacher') redirect('/guru/dashboard');
        if ($role === 'proctor') redirect('/guru/exams');
        redirect('/siswa/dashboard');
    }

    public function loginForm(): void
    {
        if (Auth::check()) {
            redirect('/');
        }
        View::render('auth/login', [
            'title' => 'Login',
            'gps_mode' => gps_mode(),
            'license_notice' => License::allowed() ? '' : 'Lisensi aplikasi tidak aktif. Hanya administrator yang dapat masuk untuk mengaktifkan lisensi.',
        ], null);
    }

    public function loginSubmit(): void
    {
        Csrf::verify();
        $username = trim((string) input('username'));
        $password = (string) input('password');
        $gpsMode = gps_mode();
        $requireGps = $gpsMode === 'required';

        // Mode 'off': data lokasi dari klien diabaikan sepenuhnya.
        $gpsLat = $gpsMode === 'off' ? '' : trim((string) input('gps_lat'));
        $gpsLng = $gpsMode === 'off' ? '' : trim((string) input('gps_lng'));
        $gpsAccuracy = $gpsMode === 'off' ? '' : trim((string) input('gps_accuracy'));
        $gpsDenied = $gpsMode !== 'off' && input('gps_denied') === '1';
        $lat = $lng = $acc = null;
        if ($gpsLat !== '' && $gpsLng !== '') {
            $lat = (float) $gpsLat;
            $lng = (float) $gpsLng;
            $acc = $gpsAccuracy !== '' ? (float) $gpsAccuracy : null;
        }
        $hasGps = $lat !== null && $lng !== null;

        if ($requireGps && !$hasGps && !$gpsDenied) {
            flash('danger', 'Login memerlukan akses lokasi (GPS). Izinkan akses lokasi pada browser Anda, lalu coba login kembali.');
            redirect('/login');
        }
        if ($requireGps && $gpsDenied) {
            flash('danger', 'Login ditolak: akses lokasi (GPS) wajib diizinkan untuk masuk ke sistem.');
            redirect('/login');
        }

        $result = Auth::attempt($username, $password);
        $user = $result['user'];
        $success = $result['success'];

        // Lisensi tidak aktif: hanya administrator yang boleh masuk (untuk mengaktifkan lisensi).
        if ($success && !License::allowed() && $user['role_name'] !== 'administrator') {
            flash('danger', 'Layanan belum aktif karena lisensi aplikasi tidak aktif. Hubungi administrator sekolah.');
            redirect('/login');
        }

        Database::run(
            'INSERT INTO login_logs (user_id, username_attempt, success, ip_address, user_agent, gps_lat, gps_lng, gps_accuracy, gps_denied, created_at)
             VALUES (:uid, :ua, :ok, :ip, :agent, :lat, :lng, :acc, :denied, :now)',
            [
                'uid' => $user['id'] ?? null, 'ua' => $username, 'ok' => (int) $success,
                'ip' => client_ip(), 'agent' => substr((string) ($_SERVER['HTTP_USER_AGENT'] ?? ''), 0, 500),
                'lat' => $lat, 'lng' => $lng, 'acc' => $acc, 'denied' => (int) $gpsDenied, 'now' => utcnow(),
            ]
        );

        if ($success) {
            Database::run('UPDATE users SET last_login_at = :now WHERE id = :id', ['now' => utcnow(), 'id' => $user['id']]);
            if ($user['role_name'] === 'student') {
                if ($hasGps) {
                    record_student_gps((int) $user['id'], null, $lat, $lng, $acc, 'login');
                }
                Database::run(
                    'INSERT INTO student_activities (student_id, activity_type, detail, ip_address, user_agent, created_at)
                     VALUES (:sid, :type, :detail, :ip, :agent, :now)',
                    [
                        'sid' => $user['id'], 'type' => 'login', 'detail' => 'Login berhasil ke RZQ EXAM',
                        'ip' => client_ip(), 'agent' => substr((string) ($_SERVER['HTTP_USER_AGENT'] ?? ''), 0, 500), 'now' => utcnow(),
                    ]
                );
            }
            Auth::login($user);
            flash('success', 'Login berhasil.');
            if ((int) $user['must_change_password'] === 1) {
                flash('warning', 'Demi keamanan, segera ganti password awal Anda.');
            }
            redirect('/');
        }
        flash('danger', 'Username atau password salah, atau akun dinonaktifkan.');
        redirect('/login');
    }

    public function logout(): void
    {
        Csrf::verify();
        $user = Auth::user();
        if ($user && $user['role_name'] === 'student') {
            Database::run(
                'INSERT INTO student_activities (student_id, activity_type, detail, ip_address, user_agent, created_at)
                 VALUES (:sid, :type, :detail, :ip, :agent, :now)',
                [
                    'sid' => $user['id'], 'type' => 'logout', 'detail' => 'Logout dari RZQ EXAM',
                    'ip' => client_ip(), 'agent' => substr((string) ($_SERVER['HTTP_USER_AGENT'] ?? ''), 0, 500), 'now' => utcnow(),
                ]
            );
        }
        Auth::logout();
        redirect('/login');
    }

    public function changePasswordForm(): void
    {
        Auth::requireLogin();
        View::render('auth/change_password', ['title' => 'Ganti Password']);
    }

    public function changePasswordSubmit(): void
    {
        $user = Auth::requireLogin();
        Csrf::verify();
        $old = (string) input('old_password');
        $new = (string) input('new_password');
        $confirm = (string) input('confirm_password');
        if (!password_verify($old, $user['password_hash'])) {
            flash('danger', 'Password lama tidak sesuai.');
        } elseif (strlen($new) < 8) {
            flash('danger', 'Password baru minimal 8 karakter.');
        } elseif ($new !== $confirm) {
            flash('danger', 'Konfirmasi password tidak sama.');
        } else {
            Database::run(
                'UPDATE users SET password_hash = :p, must_change_password = 0 WHERE id = :id',
                ['p' => password_hash($new, PASSWORD_DEFAULT), 'id' => $user['id']]
            );
            store_card_password((int) $user['id'], null); // password kini rahasia siswa; kartu tidak lagi menampilkannya
            flash('success', 'Password berhasil diubah.');
            redirect('/');
        }
        redirect('/ganti-password');
    }

    public function myProfileForm(): void
    {
        Auth::requireLogin();
        View::render('auth/my_profile', ['title' => 'Profil Saya']);
    }

    public function myProfileSubmit(): void
    {
        $user = Auth::requireLogin();
        Csrf::verify();
        if (input('remove_photo') === '1') {
            if ($user['photo_filename']) {
                @unlink(storage_path('photos') . '/' . $user['photo_filename']);
            }
            Database::run('UPDATE users SET photo_filename = NULL WHERE id = :id', ['id' => $user['id']]);
            flash('success', 'Foto profil berhasil dihapus.');
            redirect('/profil-saya');
        }
        try {
            if (!empty($_FILES['photo']['name'])) {
                $filename = save_uploaded_image($_FILES['photo'], 'photos');
                Database::run('UPDATE users SET photo_filename = :f WHERE id = :id', ['f' => $filename, 'id' => $user['id']]);
                flash('success', 'Foto profil berhasil diperbarui.');
            } else {
                flash('warning', 'Pilih file foto terlebih dahulu.');
            }
        } catch (Throwable $e) {
            flash('danger', $e->getMessage());
        }
        redirect('/profil-saya');
    }
}
