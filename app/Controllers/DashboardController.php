<?php

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Controller;
use App\Core\Database;
use App\Core\Validator;
use App\Models\Deck;
use App\Models\Exercise;
use App\Models\Message;
use App\Models\Review;
use App\Models\User;

class DashboardController extends Controller
{
    public function index(): void
    {
        $user = Auth::user();
        $uid = (int) $user['id'];
        $reviews = new Review();

        $data = [
            'title' => 'Kabinet',
            'noindex' => true,
            'user' => $user,
            'summary' => $reviews->summary($uid),
            'forecast' => $reviews->forecast($uid),
            'stats' => (new Exercise())->stats($uid),
            'myDecks' => (new Deck())->search(
                ['q' => '', 'language' => '', 'level' => '', 'mine' => '1', 'sort' => 'created', 'dir' => 'desc'],
                $user,
                1
            )['items'],
        ];

        if ($user['role'] === 'admin') {
            $data['admin'] = Database::pdo()->query(
                'SELECT (SELECT COUNT(*) FROM users) AS users, (SELECT COUNT(*) FROM decks) AS decks,
                    (SELECT COUNT(*) FROM words WHERE archived_at IS NULL) AS words,
                    (SELECT COUNT(*) FROM exercises WHERE DATE(started_at) = CURDATE()) AS today'
            )->fetch();
            $data['unread'] = (new Message())->unreadCount();
        }

        $this->view('dashboard/index', $data);
    }

    public function profile(): void
    {
        $this->view('dashboard/profile', [
            'title' => 'Profil',
            'noindex' => true,
            'old' => Auth::user(),
            'errors' => [],
        ]);
    }

    public function updateProfile(): void
    {
        $user = Auth::user();
        $data = $this->request->only(['name', 'daily_goal']);
        $current = is_string($_POST['current_password'] ?? null) ? $_POST['current_password'] : '';
        $password = is_string($_POST['password'] ?? null) ? $_POST['password'] : '';
        $data['password'] = $password;

        $v = (new Validator($data))
            ->required('name', 'Ismingizni kiriting.')
            ->length('name', 2, 100, 'Ism 2–100 belgidan iborat bo‘lsin.')
            ->required('daily_goal', 'Kunlik maqsadni kiriting.')
            ->integer('daily_goal', 5, 100, 'Kunlik maqsad 5 dan 100 gacha bo‘lsin.')
            ->length('password', 8, 72, 'Yangi parol 8–72 belgidan iborat bo‘lsin.')
            ->pattern('password', '/^(?=.*\p{L})(?=.*\d).+$/u', 'Parolda harf va raqam bo‘lsin.');

        $users = new User();
        if ($password !== '' && !$v->fails()) {
            $login = $users->findForLogin($user['email']);
            if (!$login || !password_verify($current, $login['password_hash'])) {
                $v->error('current_password', 'Joriy parol noto‘g‘ri.');
            }
        }

        if ($v->fails()) {
            $this->view('dashboard/profile', [
                'title' => 'Profil',
                'noindex' => true,
                'old' => $data + $user,
                'errors' => $v->errors(),
            ], 422);
            return;
        }

        $users->updateProfile((int) $user['id'], $data['name'], (int) $data['daily_goal']);
        if ($password !== '') {
            $users->changePassword((int) $user['id'], $password);
            Auth::login($user);
        }

        flash('success', 'Profil saqlandi.');
        redirect('/profile');
    }
}
