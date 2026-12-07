<?php

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Controller;
use App\Core\Uploader;
use App\Core\Validator;
use App\Models\Deck;
use App\Models\Media;
use App\Models\Word;

class DeckController extends Controller
{
    private Deck $decks;

    public function __construct($request)
    {
        parent::__construct($request);
        $this->decks = new Deck();
    }

    public function index(): void
    {
        $filters = [
            'q' => mb_substr($this->request->query('q'), 0, 100),
            'language' => $this->request->query('language'),
            'level' => $this->request->query('level'),
            'mine' => $this->request->query('mine'),
            'sort' => $this->request->query('sort', 'created'),
            'dir' => $this->request->query('dir', 'desc'),
        ];

        $this->view('decks/index', [
            'title' => 'To‘plamlar',
            'description' => 'Til va daraja bo‘yicha saralangan so‘z to‘plamlari.',
            'filters' => $filters,
            'result' => $this->decks->search($filters, Auth::user(), $this->request->page()),
        ]);
    }

    public function show(int $id): void
    {
        $deck = $this->decks->find($id);
        $user = Auth::user();

        if (!$deck || !Deck::canView($deck, $user)) {
            $this->abort(404);
        }

        $canEdit = Deck::canEdit($deck, $user);

        $this->view('decks/show', [
            'title' => $deck['title'],
            'description' => mb_substr($deck['description'] ?? $deck['title'], 0, 155),
            'noindex' => $deck['visibility'] !== 'public',
            'deck' => $deck,
            'canEdit' => $canEdit,
            'words' => (new Word())->forDeck($id, $user['id'] ?? null, $canEdit),
            'media' => (new Media())->forDeck($id),
            'progress' => $user ? $this->decks->progressFor($id, (int) $user['id']) : null,
            'uploadTypes' => Uploader::TYPES,
        ]);
    }

    public function create(): void
    {
        $this->form(['language' => 'en', 'level' => 'A1', 'visibility' => 'private'], []);
    }

    public function store(): void
    {
        $user = Auth::user();
        $data = $this->input($user);

        $v = $this->validate($data, (int) $user['id']);
        if ($v->fails()) {
            $this->form($data, $v->errors(), null, 422);
            return;
        }

        $id = $this->decks->create((int) $user['id'], $data);
        flash('success', 'To‘plam yaratildi. Endi unga so‘z qo‘shing.');
        redirect('/decks/' . $id);
    }

    public function edit(int $id): void
    {
        $deck = $this->editable($id);
        $this->form($deck, [], $deck);
    }

    public function update(int $id): void
    {
        $deck = $this->editable($id);
        $data = $this->input(Auth::user());

        $v = $this->validate($data, (int) $deck['owner_id'], $id);
        if ($v->fails()) {
            $this->form($data, $v->errors(), $deck, 422);
            return;
        }

        $this->decks->update($id, $data);
        flash('success', 'To‘plam yangilandi.');
        redirect('/decks/' . $id);
    }

    public function destroy(int $id): void
    {
        $deck = $this->editable($id);

        if ((int) $deck['all_words_count'] > 0) {
            flash('error', 'To‘plamda so‘zlar bor. Avval so‘zlarni o‘chiring yoki boshqa to‘plamga ko‘chiring.');
            redirect('/decks/' . $id);
        }

        $media = new Media();
        foreach ($media->forDeck($id) as $file) {
            $media->delete((int) $file['id']);
            Uploader::remove($file['kind'], $file['stored_name']);
        }

        $this->decks->delete($id);
        flash('success', '“' . $deck['title'] . '” to‘plami o‘chirildi.');
        redirect('/decks');
    }

    private function editable(int $id): array
    {
        $deck = $this->decks->find($id);
        if (!$deck) {
            $this->abort(404);
        }
        if (!Deck::canEdit($deck, Auth::user())) {
            $this->abort(403);
        }
        return $deck;
    }

    private function input(array $user): array
    {
        $data = $this->request->only(['title', 'language', 'level', 'description', 'visibility']);

        if ($user['role'] === 'user') {
            $data['visibility'] = 'private';
        }
        return $data;
    }

    private function validate(array $data, int $ownerId, int $exceptId = 0): Validator
    {
        $v = (new Validator($data))
            ->required('title', 'To‘plam nomini kiriting.')
            ->length('title', 3, 120, 'Nom 3–120 belgidan iborat bo‘lsin.')
            ->required('language', 'Tilni tanlang.')
            ->in('language', array_keys(Deck::LANGUAGES), 'Til ro‘yxatda yo‘q.')
            ->required('level', 'Darajani tanlang.')
            ->in('level', Deck::LEVELS, 'Daraja A1–C2 oralig‘ida bo‘lsin.')
            ->length('description', 0, 1000, 'Tavsif 1000 belgidan oshmasin.')
            ->in('visibility', ['public', 'private'], 'Ko‘rinish turini tanlang.');

        if (!$v->fails() && $this->decks->titleTaken($ownerId, $data['title'], $exceptId)) {
            $v->error('title', 'Sizda shu nomdagi to‘plam allaqachon bor.');
        }
        return $v;
    }

    private function form(array $deck, array $errors, ?array $existing = null, int $status = 200): void
    {
        $this->view('decks/form', [
            'title' => $existing ? 'To‘plamni tahrirlash' : 'Yangi to‘plam',
            'noindex' => true,
            'deck' => $deck,
            'errors' => $errors,
            'existing' => $existing,
            'canPublish' => Auth::is('admin', 'editor'),
        ], $status);
    }
}
