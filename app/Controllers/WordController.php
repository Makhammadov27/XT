<?php

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Controller;
use App\Core\Csv;
use App\Core\Validator;
use App\Models\Deck;
use App\Models\Review;
use App\Models\Word;

class WordController extends Controller
{
    private Word $words;

    public function __construct($request)
    {
        parent::__construct($request);
        $this->words = new Word();
    }

    private function filters(): array
    {
        return [
            'q' => mb_substr($this->request->query('q'), 0, 100),
            'deck' => $this->request->query('deck'),
            'language' => $this->request->query('language'),
            'pos' => $this->request->query('pos'),
            'archived' => $this->request->query('archived'),
            'sort' => $this->request->query('sort', 'term'),
            'dir' => $this->request->query('dir', 'asc'),
        ];
    }

    public function index(): void
    {
        $user = Auth::user();
        $filters = $this->filters();

        $this->view('words/index', [
            'title' => 'So‘zlar',
            'description' => 'Xorijiy tillardagi so‘zlar, tarjima, transkripsiya va misollar bilan.',
            'filters' => $filters,
            'result' => $this->words->search($filters, $user, $this->request->page()),
            'decks' => (new Deck())->options($user, false),
        ]);
    }

    public function export(): void
    {
        $filters = $this->filters();
        $name = 'sozlar-' . date('Y-m-d') . '.csv';

        Csv::download(
            $name,
            ['So‘z', 'Transkripsiya', 'Tarjima', 'So‘z turkumi', 'Misol', 'Misol tarjimasi', 'To‘plam', 'Til', 'Keyingi takrorlash'],
            $this->words->exportRows($filters, Auth::user())
        );
    }

    public function suggest(): void
    {
        $q = mb_substr($this->request->query('q'), 0, 50);
        $items = mb_strlen($q) >= 2 ? $this->words->suggestions($q, Auth::user()) : [];
        $this->json(['items' => $items]);
    }

    public function show(int $id): void
    {
        $word = $this->words->find($id);
        $user = Auth::user();

        if (!$word || !Deck::canView($word, $user) || ($word['archived_at'] && !Deck::canEdit($word, $user))) {
            $this->abort(404);
        }

        $this->view('words/show', [
            'title' => $word['term'] . ' — tarjimasi',
            'description' => $word['term'] . ': ' . $word['translation'] . '. ' . ($word['example'] ?? ''),
            'word' => $word,
            'canEdit' => Deck::canEdit($word, $user),
            'review' => $user ? (new Review())->stateFor((int) $user['id'], $id) : null,
        ]);
    }

    public function create(): void
    {
        $user = Auth::user();
        $decks = (new Deck())->options($user);

        if (!$decks) {
            flash('info', 'Avval o‘zingizga to‘plam yarating, so‘ng unga so‘z qo‘shishingiz mumkin.');
            redirect('/decks/create');
        }

        $deckId = (int) $this->request->query('deck');
        $this->form(['deck_id' => $deckId ?: '', 'part_of_speech' => 'noun'], [], $decks);
    }

    public function store(): void
    {
        $user = Auth::user();
        $data = $this->input();
        $deck = (new Deck())->find((int) $data['deck_id']);

        $v = $this->validate($data, $deck, $user);
        if ($v->fails()) {
            $this->form($data, $v->errors(), (new Deck())->options($user), null, 422);
            return;
        }

        $id = $this->words->create((int) $user['id'], $data);
        flash('success', '“' . $data['term'] . '” so‘zi qo‘shildi.');

        if ($this->request->input('next') === 'more') {
            redirect('/words/create', ['deck' => $data['deck_id']]);
        }
        redirect('/words/' . $id);
    }

    public function edit(int $id): void
    {
        $word = $this->editable($id);
        $this->form($word, [], (new Deck())->options(Auth::user()), $word);
    }

    public function update(int $id): void
    {
        $word = $this->editable($id);
        $user = Auth::user();
        $data = $this->input();
        $deck = (new Deck())->find((int) $data['deck_id']);

        $v = $this->validate($data, $deck, $user, $id);
        if ($v->fails()) {
            $this->form($data, $v->errors(), (new Deck())->options($user), $word, 422);
            return;
        }

        $this->words->update($id, $data);
        flash('success', 'O‘zgarishlar saqlandi.');
        redirect('/words/' . $id);
    }

    public function destroy(int $id): void
    {
        $word = $this->editable($id);

        if ($this->words->hasHistory($id)) {
            $this->words->archive($id);
            flash('info', '“' . $word['term'] . '” so‘zi bo‘yicha takrorlash tarixi bor, shuning uchun u arxivga olindi.');
        } else {
            $this->words->delete($id);
            flash('success', '“' . $word['term'] . '” so‘zi o‘chirildi.');
        }

        redirect('/decks/' . $word['deck_id']);
    }

    public function restore(int $id): void
    {
        $word = $this->editable($id);
        $this->words->restore($id);
        flash('success', '“' . $word['term'] . '” arxivdan qaytarildi.');
        redirect('/words/' . $id);
    }

    public function resetProgress(int $id): void
    {
        $word = $this->words->find($id);
        if (!$word || !Deck::canView($word, Auth::user())) {
            $this->abort(404);
        }
        (new Review())->resetWord(Auth::id(), $id);
        flash('info', 'So‘z bo‘yicha natija tiklandi, u bugungi takrorlash ro‘yxatiga qo‘shildi.');
        redirect('/words/' . $id);
    }

    private function editable(int $id): array
    {
        $word = $this->words->find($id);
        if (!$word) {
            $this->abort(404);
        }
        if (!Deck::canEdit($word, Auth::user())) {
            $this->abort(403);
        }
        return $word;
    }

    private function input(): array
    {
        return $this->request->only([
            'deck_id', 'term', 'translation', 'transcription', 'part_of_speech', 'example', 'example_translation',
        ]);
    }

    private function validate(array $data, ?array $deck, array $user, int $exceptId = 0): Validator
    {
        $v = (new Validator($data))
            ->required('deck_id', 'To‘plamni tanlang.')
            ->check($deck !== null && Deck::canEdit($deck, $user), 'deck_id', 'Bu to‘plamga so‘z qo‘shish huquqingiz yo‘q.')
            ->required('term', 'So‘zni kiriting.')
            ->length('term', 1, 120, 'So‘z 120 belgidan oshmasin.')
            ->required('translation', 'Tarjimani kiriting.')
            ->length('translation', 1, 200, 'Tarjima 200 belgidan oshmasin.')
            ->length('transcription', 1, 120, 'Transkripsiya 120 belgidan oshmasin.')
            ->in('part_of_speech', array_keys(Word::PARTS), 'So‘z turkumini ro‘yxatdan tanlang.')
            ->required('part_of_speech', 'So‘z turkumini tanlang.')
            ->length('example', 3, 500, 'Misol 3–500 belgi oralig‘ida bo‘lsin.')
            ->length('example_translation', 3, 500, 'Misol tarjimasi 3–500 belgi oralig‘ida bo‘lsin.')
            ->check($data['example_translation'] === '' || $data['example'] !== '', 'example', 'Tarjima berilgan bo‘lsa, misolning o‘zini ham yozing.');

        if (!$v->fails() && $this->words->termTaken((int) $data['deck_id'], $data['term'], $exceptId)) {
            $v->error('term', 'Bu so‘z tanlangan to‘plamda allaqachon bor (arxivda bo‘lishi ham mumkin).');
        }

        return $v;
    }

    private function form(array $word, array $errors, array $decks, ?array $existing = null, int $status = 200): void
    {
        $this->view('words/form', [
            'title' => $existing ? 'So‘zni tahrirlash' : 'Yangi so‘z',
            'noindex' => true,
            'word' => $word,
            'errors' => $errors,
            'decks' => $decks,
            'existing' => $existing,
        ], $status);
    }
}
