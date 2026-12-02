<?php
declare(strict_types=1);

require_once APP_PATH . '/Models/User.php';

class AuthController extends Controller
{
    private ?User $userModel = null;

    private function userModel(): User
    {
        if ($this->userModel === null) {
            $this->userModel = new User();
        }
        return $this->userModel;
    }

    public function showLogin(): void
    {
        if ($this->currentUser() !== null) {
            $this->redirect('/');
        }
        $this->view('auth/login', ['error' => null, 'success' => $_SESSION['flash_success'] ?? null]);
        unset($_SESSION['flash_success']);
    }

    public function login(): void
    {
        if (!$this->verifyCsrf()) {
            $this->view('auth/login', ['error' => 'Phiên làm việc hết hạn (CSRF). Vui lòng thử lại.']);
            return;
        }

        $email = trim((string) ($_POST['email'] ?? ''));
        $password = (string) ($_POST['password'] ?? '');

        if ($email === '' || $password === '') {
            $this->view('auth/login', ['error' => 'Vui lòng nhập đầy đủ email và mật khẩu.']);
            return;
        }

        try {
            $user = $this->userModel()->findByEmail($email);
        } catch (PDOException $e) {
            $this->view('auth/login', ['error' => 'Không thể kết nối MySQL. Vui lòng bật MySQL (Laragon/XAMPP) và import database.sql.']);
            return;
        }
        if (!$user || !password_verify($password, $user['password_hash'])) {
            $this->view('auth/login', ['error' => 'Email hoặc mật khẩu không chính xác.']);
            return;
        }

        if (($user['status'] ?? 'active') === 'locked') {
            $this->view('auth/login', ['error' => 'Tài khoản của bạn đã bị khóa bởi quản trị viên.']);
            return;
        }

        session_regenerate_id(true);
        $_SESSION['user'] = [
            'id'        => (int) $user['id'],
            'full_name' => $user['full_name'],
            'email'     => $user['email'],
            'role'      => $user['role'],
        ];

        $this->redirect('/');
    }

    public function showRegister(): void
    {
        if ($this->currentUser() !== null) {
            $this->redirect('/');
        }
        $this->view('auth/register', ['error' => null]);
    }

    public function register(): void
    {
        if (!$this->verifyCsrf()) {
            $this->view('auth/register', ['error' => 'Phiên làm việc hết hạn (CSRF). Vui lòng thử lại.']);
            return;
        }

        $fullName = trim((string) ($_POST['full_name'] ?? ''));
        $email = trim((string) ($_POST['email'] ?? ''));
        $password = (string) ($_POST['password'] ?? '');
        $confirm = (string) ($_POST['password_confirm'] ?? '');

        if ($fullName === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $this->view('auth/register', ['error' => 'Vui lòng nhập họ tên và địa chỉ email hợp lệ.']);
            return;
        }

        if (strlen($password) < 6) {
            $this->view('auth/register', ['error' => 'Mật khẩu phải có ít nhất 6 ký tự.']);
            return;
        }

        if ($password !== $confirm) {
            $this->view('auth/register', ['error' => 'Mật khẩu xác nhận không khớp.']);
            return;
        }

        try {
            if ($this->userModel()->findByEmail($email) !== null) {
                $this->view('auth/register', ['error' => 'Email này đã được đăng ký trước đó.']);
                return;
            }

            $this->userModel()->create($fullName, $email, $password);
        } catch (PDOException $e) {
            $this->view('auth/register', ['error' => 'Không thể kết nối MySQL. Vui lòng bật MySQL (Laragon/XAMPP) và import database.sql.']);
            return;
        }
        $_SESSION['flash_success'] = 'Đăng ký thành công! Hãy đăng nhập để lưu trữ dự án của bạn.';
        $this->redirect('/login');
    }

    public function showChangePassword(): void
    {
        $this->requireAuth(false);
        $this->view('auth/change_password', ['error' => null, 'success' => null]);
    }

    public function changePassword(): void
    {
        $sessionUser = $this->requireAuth(false);
        if (!$this->verifyCsrf()) {
            $this->view('auth/change_password', ['error' => 'Phiên làm việc hết hạn (CSRF). Vui lòng thử lại.']);
            return;
        }

        $currentPass = (string) ($_POST['current_password'] ?? '');
        $newPass = (string) ($_POST['new_password'] ?? '');
        $confirmPass = (string) ($_POST['confirm_password'] ?? '');

        if (strlen($newPass) < 6) {
            $this->view('auth/change_password', ['error' => 'Mật khẩu mới phải có ít nhất 6 ký tự.']);
            return;
        }

        if ($newPass !== $confirmPass) {
            $this->view('auth/change_password', ['error' => 'Mật khẩu xác nhận không khớp.']);
            return;
        }

        try {
            $user = $this->userModel()->findById((int) $sessionUser['id']);
            if (!$user || !password_verify($currentPass, $user['password_hash'])) {
                $this->view('auth/change_password', ['error' => 'Mật khẩu hiện tại không chính xác.']);
                return;
            }
            $this->userModel()->updatePassword((int) $sessionUser['id'], $newPass);
            $this->view('auth/change_password', ['success' => 'Đổi mật khẩu thành công!']);
        } catch (PDOException $e) {
            $this->view('auth/change_password', ['error' => 'Lỗi kết nối cơ sở dữ liệu.']);
        }
    }

    public function logout(): void
    {
        unset($_SESSION['user']);
        session_regenerate_id(true);
        $this->redirect('/');
    }
}
