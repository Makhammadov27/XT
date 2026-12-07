<?php

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Controller;
use App\Core\Mailer;
use App\Core\Throttle;
use App\Core\Validator;
use App\Models\Message;
use Throwable;

class ContactController extends Controller
{
    public function show(): void
    {
        $user = Auth::user();
        $this->render(['name' => $user['name'] ?? '', 'email' => $user['email'] ?? '', 'body' => ''], []);
    }

    public function send(): void
    {
        $data = $this->request->only(['name', 'email', 'body']);
        $data['email'] = mb_strtolower($data['email']);

        $v = (new Validator($data))
            ->required('name', 'Ismingizni yozing.')
            ->length('name', 2, 100, 'Ism 2–100 belgidan iborat bo‘lsin.')
            ->required('email', 'Email manzilini yozing.')
            ->email('email', 'Email manzili noto‘g‘ri.')
            ->length('email', 5, 150, 'Email juda uzun.')
            ->required('body', 'Xabar matnini yozing.')
            ->length('body', 10, 3000, 'Xabar 10–3000 belgidan iborat bo‘lsin.');

        if ($v->fails()) {
            $this->render($data, $v->errors(), 422);
            return;
        }

        $key = 'contact:' . $this->request->ip();
        if (Throttle::tooMany($key, config('limits.contact_messages'), config('limits.contact_window'))) {
            $this->render($data, ['body' => 'Juda ko‘p xabar yubordingiz. Birozdan so‘ng qayta urinib ko‘ring.'], 429);
            return;
        }
        Throttle::hit($key);

        $messages = new Message();
        $id = $messages->create(Auth::id(), $data, $this->request->ip());

        try {
            (new Mailer())->send(
                config('mail.to'),
                'Takror: yangi xabar — ' . $data['name'],
                "Ism: {$data['name']}\nEmail: {$data['email']}\n\n{$data['body']}\n",
                $data['email']
            );
            $messages->setMailStatus($id, 'sent');
        } catch (Throwable $e) {
            $messages->setMailStatus($id, 'failed', $e->getMessage());
            @file_put_contents(
                BASE_PATH . '/storage/logs/mail.log',
                sprintf("[%s] message #%d: %s\n", date('Y-m-d H:i:s'), $id, $e->getMessage()),
                FILE_APPEND | LOCK_EX
            );
        }

        flash('success', 'Xabaringiz qabul qilindi. Tez orada javob beramiz.');
        redirect('/contact');
    }

    private function render(array $old, array $errors, int $status = 200): void
    {
        $this->view('contact/index', [
            'title' => 'Aloqa',
            'description' => 'Takror jamoasiga savol yoki taklif yuboring.',
            'old' => $old,
            'errors' => $errors,
        ], $status);
    }
}
