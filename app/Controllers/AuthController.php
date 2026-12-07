<?php

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Controller;
use App\Core\Session;
use App\Core\Throttle;
use App\Core\Validator;
use App\Models\User;

class AuthController extends Controller
{
    public function loginForm(): void
    {
        $this->view('auth/login', ['title' => 'Kirish', 'noindex' => true, 'email' => '', 'error' => null]);
    }

    public function login(): void
    {
        $email = mb_strtolower($this->request->input('email'));
        $password = $_POST['password'] ?? '';
        $password = is_string($password) ? $password : '';

        $ipKey = 'login:ip:' . $this->request->ip();
        $emailKey = 'login:email:' . $email;
        $max = config('limits.login_attempts');
        $window = config('limits.login_window');

        if (Throttle::tooMany($ipKey, $max * 3, $window) || Throttle::tooMany($emailKey, $max, $window)) {
            $this->view('auth/login', [
                'title' => 'Kirish',
                'noindex' => true,
                'email' => $email,
                'error' => 'Urinishlar soni ko‘payib ketdi. ' . (int) ($window / 60) . ' daqiqadan so‘ng qayta urinib ko‘ring.',
            ], 429);
            return;
        }

        $users = new User();
        $found = $email !== '' ? $users->findForLogin($email) : null;

        if (!$found || !$found['is_active'] || !password_verify($password, $found['password_hash'])) {
            Throttle::hit($ipKey);
            Throttle::hit($emailKey);
            $this->view('auth/login', [
                'title' => 'Kirish',
                'noindex' => true,
                'email' => $email,
                'error' => 'Email yoki parol noto‘g‘ri.',
            ], 422);
            return;
        }

        Throttle::clear($emailKey);
        $users->rehashIfNeeded((int) $found['id'], $found['password_hash'], $password);
        $users->touchLogin((int) $found['id']);
        Auth::login($found);

        $intended = Session::pull('intended');
        flash('success', 'Xush kelibsiz!');
        redirect(is_string($intended) && str_starts_with($intended, '/') ? $intended : '/dashboard');
    }

    public function registerForm(): void
    {
        $this->view('auth/register', ['title' => 'Ro‘yxatdan o‘tish', 'noindex' => true, 'old' => [], 'errors' => []]);
    }

    public function register(): void
    {
        $data = $this->request->only(['name', 'email']);
        $data['email'] = mb_strtolower($data['email']);
        $data['password'] = is_string($_POST['password'] ?? null) ? $_POST['password'] : '';
        $data['password_confirm'] = is_string($_POST['password_confirm'] ?? null) ? $_POST['password_confirm'] : '';

        $users = new User();
        $v = (new Validator($data))
            ->required('name', 'Ismingizni kiriting.')
            ->length('name', 2, 100, 'Ism 2–100 belgidan iborat bo‘lsin.')
            ->pattern('name', "/^[\p{L}\s'ʻʼ‘’-]+$/u", 'Ismda faqat harflar bo‘lishi mumkin.')
            ->required('email', 'Email manzilini kiriting.')
            ->email('email', 'Email manzili noto‘g‘ri.')
            ->length('email', 5, 150, 'Email juda uzun.')
            ->required('password', 'Parol kiriting.')
            ->length('password', 8, 72, 'Parol 8–72 belgidan iborat bo‘lsin.')
            ->pattern('password', '/^(?=.*\p{L})(?=.*\d).+$/u', 'Parolda kamida bitta harf va bitta raqam bo‘lsin.')
            ->check($data['password'] === $data['password_confirm'], 'password_confirm', 'Parollar mos kelmadi.');

        if (!$v->fails() && $users->emailTaken($data['email'])) {
            $v->error('email', 'Bu email bilan hisob allaqachon mavjud.');
        }

        if ($v->fails()) {
            $this->view('auth/register', [
                'title' => 'Ro‘yxatdan o‘tish',
                'noindex' => true,
                'old' => $data,
                'errors' => $v->errors(),
            ], 422);
            return;
        }

        $id = $users->create($data + ['role' => 'user']);
        Auth::login(['id' => $id]);
        flash('success', 'Hisobingiz yaratildi. Birinchi to‘plamni tanlab, mashqni boshlang!');
        redirect('/decks');
    }

    public function logout(): void
    {
        Auth::logout();
        redirect('/');
    }
}
