<?php

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Controller;
use App\Models\Deck;
use App\Models\Exercise;
use App\Models\Review;
use DomainException;

class ExerciseController extends Controller
{
    private Exercise $exercises;

    public function __construct($request)
    {
        parent::__construct($request);
        $this->exercises = new Exercise();
    }

    public function index(): void
    {
        $user = Auth::user();
        $filters = [
            'status' => $this->request->query('status'),
            'mode' => $this->request->query('mode'),
        ];

        $this->view('exercises/index', [
            'title' => 'Mashqlar',
            'noindex' => true,
            'filters' => $filters,
            'active' => $this->exercises->active((int) $user['id']),
            'history' => $this->exercises->history((int) $user['id'], $filters, $this->request->page()),
            'decks' => (new Deck())->options($user, false),
            'summary' => (new Review())->summary((int) $user['id']),
            'stats' => $this->exercises->stats((int) $user['id']),
            'selectedDeck' => $this->request->query('deck'),
        ]);
    }

    public function start(): void
    {
        $user = Auth::user();
        $deckValue = $this->request->input('deck');
        $mode = $this->request->input('mode');
        $size = (int) $this->request->input('size', '10');

        if (!isset(Exercise::MODES[$mode]) || !in_array($size, Exercise::SIZES, true)) {
            flash('error', 'Mashq turi yoki so‘zlar soni noto‘g‘ri tanlangan.');
            redirect('/exercises');
        }

        $deckId = null;
        if ($deckValue !== 'due') {
            $deck = (new Deck())->find((int) $deckValue);
            if (!$deck || !Deck::canView($deck, $user)) {
                flash('error', 'To‘plamni ro‘yxatdan tanlang.');
                redirect('/exercises');
            }
            $deckId = (int) $deck['id'];
        }

        try {
            $result = $this->exercises->start($user, $deckId, $mode, $size);
        } catch (DomainException $e) {
            flash('info', $e->getMessage());
            redirect('/exercises');
        }

        if ($result['resumed']) {
            flash('info', 'Sizda tugallanmagan mashq bor. Avval uni yakunlang yoki to‘xtating.');
        }
        redirect('/exercises/' . $result['id']);
    }

    public function show(int $id): void
    {
        $exercise = $this->exercises->find($id, Auth::id());
        if (!$exercise) {
            $this->abort(404);
        }

        if ($exercise['status'] === 'active') {
            $item = $this->exercises->current($id, Auth::id());
            $this->view('exercises/play', [
                'title' => 'Mashq',
                'noindex' => true,
                'exercise' => $exercise,
                'item' => $item,
                'speech' => Deck::SPEECH_CODES[$item['language'] ?? ''] ?? 'en-US',
            ]);
            return;
        }

        $this->view('exercises/result', [
            'title' => 'Mashq natijasi',
            'noindex' => true,
            'exercise' => $exercise,
            'items' => $this->exercises->items($id),
        ]);
    }

    public function answer(int $id): void
    {
        $exercise = $this->exercises->find($id, Auth::id());
        if (!$exercise) {
            $this->abort(404);
        }

        $itemId = (int) $this->request->input('item_id');
        $given = null;
        $quality = 0;

        if ($exercise['mode'] === 'typing') {
            $given = $this->request->input('answer');
            if (mb_strlen($given) > 200) {
                flash('error', 'Javob juda uzun.');
                redirect('/exercises/' . $id);
            }
        } else {
            $quality = (int) $this->request->input('quality');
            if (!isset(Review::QUALITY[$quality])) {
                flash('error', 'Javob bahosini tugmalar orqali tanlang.');
                redirect('/exercises/' . $id);
            }
        }

        try {
            $result = $this->exercises->answer($id, Auth::id(), $itemId, $quality, $given);
        } catch (DomainException $e) {
            flash('error', $e->getMessage());
            redirect('/exercises/' . $id);
        }

        $when = days_label($result['interval']);
        if ($exercise['mode'] === 'typing') {
            if ($result['correct']) {
                flash('success', 'To‘g‘ri! “' . $result['term'] . '” — keyingi takrorlash ' . $when . '.');
            } else {
                flash('error', 'To‘g‘ri javob: “' . $result['term'] . '”. Bu so‘z ' . $when . ' yana so‘raladi.');
            }
        } else {
            flash('success', '“' . $result['term'] . '” — keyingi takrorlash ' . $when . '.');
        }

        redirect('/exercises/' . $id);
    }

    public function abandon(int $id): void
    {
        if (!$this->exercises->abandon($id, Auth::id())) {
            $this->abort(404);
        }
        flash('info', 'Mashq to‘xtatildi. Javob berilgan so‘zlar natijasi saqlab qolindi.');
        redirect('/exercises/' . $id);
    }
}
