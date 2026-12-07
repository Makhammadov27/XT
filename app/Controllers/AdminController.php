<?php

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Controller;
use App\Core\Validator;
use App\Models\Message;
use App\Models\User;

class AdminController extends Controller
{
    public function users(): void
    {
        $q = mb_substr($this->request->query('q'), 0, 100);
        $role = $this->request->query('role');

        $this->view('admin/users/index', [
            'title' => 'Foydalanuvchilar',
            'noindex' => true,
            'filters' => ['q' => $q, 'role' => $role],
            'result' => (new User())->search($q, $role, $this->request->page()),
        ]);
    }

    public function createUser(): void
    {
        $this->userForm(['role' => 'user', 'daily_goal' => 10, 'is_active' => 1], []);
    }

    public function storeUser(): void
    {
        $data = $this->userInput();
        $v = $this->validateUser($data, 0, true);

        if ($v->fails()) {
            $this->userForm($data, $v->errors(), null, 422);
            return;
        }

        (new User())->create($data);
        flash('success', $data['name'] . ' uchun hisob yaratildi.');
        redirect('/admin/users');
    }

    public function editUser(int $id): void
    {
        $user = (new User())->find($id);
        if (!$user) {
            $this->abort(404);
        }
        $this->userForm($user, [], $user);
    }

    public function updateUser(int $id): void
    {
        $users = new User();
        $existing = $users->find($id);
        if (!$existing) {
            $this->abort(404);
        }

        $data = $this->userInput();
        $v = $this->validateUser($data, $id, false);

        if ($id === Auth::id()) {
            $v->check($data['role'] === 'admin', 'role', 'O‘zingizning administrator rolingizni olib tashlay olmaysiz.')
              ->check($data['is_active'] === 1, 'is_active', 'O‘z hisobingizni bloklay olmaysiz.');
        }

        if ($v->fails()) {
            $this->userForm($data + ['id' => $id], $v->errors(), $existing, 422);
            return;
        }

        $users->updateByAdmin($id, $data);
        flash('success', 'Foydalanuvchi maʼlumotlari yangilandi.');
        redirect('/admin/users');
    }

    public function messages(): void
    {
        $filters = [
            'q' => mb_substr($this->request->query('q'), 0, 100),
            'status' => $this->request->query('status'),
        ];

        $this->view('admin/messages/index', [
            'title' => 'Aloqa xabarlari',
            'noindex' => true,
            'filters' => $filters,
            'result' => (new Message())->search($filters, $this->request->page()),
        ]);
    }

    public function readMessage(int $id): void
    {
        (new Message())->markRead($id);
        $this->back('/admin/messages');
    }

    private function userInput(): array
    {
        $data = $this->request->only(['name', 'email', 'role', 'daily_goal']);
        $data['email'] = mb_strtolower($data['email']);
        $data['is_active'] = $this->request->input('is_active') === '1' ? 1 : 0;
        $data['password'] = is_string($_POST['password'] ?? null) ? $_POST['password'] : '';
        return $data;
    }

    private function validateUser(array $data, int $id, bool $passwordRequired): Validator
    {
        $v = (new Validator($data))
            ->required('name', 'Ismni kiriting.')
            ->length('name', 2, 100, 'Ism 2–100 belgidan iborat bo‘lsin.')
            ->required('email', 'Emailni kiriting.')
            ->email('email', 'Email noto‘g‘ri.')
            ->required('role', 'Rolni tanlang.')
            ->in('role', array_keys(User::ROLES), 'Bunday rol yo‘q.')
            ->required('daily_goal', 'Kunlik maqsadni kiriting.')
            ->integer('daily_goal', 5, 100, 'Kunlik maqsad 5–100 oralig‘ida bo‘lsin.')
            ->length('password', 8, 72, 'Parol 8–72 belgidan iborat bo‘lsin.');

        if ($passwordRequired) {
            $v->required('password', 'Boshlang‘ich parolni kiriting.');
        }
        if (!$v->fails() && (new User())->emailTaken($data['email'], $id)) {
            $v->error('email', 'Bu email band.');
        }
        return $v;
    }

    private function userForm(array $user, array $errors, ?array $existing = null, int $status = 200): void
    {
        $this->view('admin/users/form', [
            'title' => $existing ? 'Foydalanuvchini tahrirlash' : 'Yangi foydalanuvchi',
            'noindex' => true,
            'user' => $user,
            'errors' => $errors,
            'existing' => $existing,
        ], $status);
    }
}
