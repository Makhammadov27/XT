<?php

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Controller;
use App\Core\Csv;
use App\Models\Deck;
use App\Models\Review;

class ReviewController extends Controller
{
    private function filters(): array
    {
        return [
            'q' => mb_substr($this->request->query('q'), 0, 100),
            'deck' => $this->request->query('deck'),
            'stage' => $this->request->query('stage'),
            'when' => $this->request->query('when'),
            'sort' => $this->request->query('sort', 'due'),
            'dir' => $this->request->query('dir', 'asc'),
        ];
    }

    public function index(): void
    {
        $user = Auth::user();
        $reviews = new Review();
        $filters = $this->filters();

        $this->view('reviews/index', [
            'title' => 'Takrorlash rejasi',
            'noindex' => true,
            'filters' => $filters,
            'result' => $reviews->plan((int) $user['id'], $filters, $this->request->page()),
            'summary' => $reviews->summary((int) $user['id']),
            'forecast' => $reviews->forecast((int) $user['id']),
            'decks' => (new Deck())->options($user, false),
        ]);
    }

    public function export(): void
    {
        Csv::download(
            'takrorlash-rejasi-' . date('Y-m-d') . '.csv',
            ['So‘z', 'Tarjima', 'To‘plam', 'Bosqich', 'Takrorlar', 'Interval (kun)', 'Osonlik koeffitsiyenti', 'Unutishlar', 'Keyingi sana', 'Oxirgi takrorlash'],
            (new Review())->exportRows(Auth::id(), $this->filters())
        );
    }
}
