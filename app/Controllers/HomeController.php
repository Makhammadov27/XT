<?php

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Database;
use App\Models\Deck;

class HomeController extends Controller
{
    public function index(): void
    {
        $counts = Database::pdo()->query(
            "SELECT
                (SELECT COUNT(*) FROM words w JOIN decks d ON d.id = w.deck_id WHERE d.visibility = 'public' AND w.archived_at IS NULL) AS words,
                (SELECT COUNT(*) FROM decks WHERE visibility = 'public') AS decks,
                (SELECT COUNT(DISTINCT language) FROM decks WHERE visibility = 'public') AS languages,
                (SELECT COUNT(*) FROM exercise_items WHERE answered_at IS NOT NULL) AS answers"
        )->fetch();

        $this->view('home/index', [
            'title' => 'Takror — xorijiy so‘zlarni oraliqli takrorlash orqali yodlang',
            'description' => 'Ingliz, nemis, rus va koreys tillaridagi so‘zlarni to‘plamlar va oraliqli takrorlash usuli bilan o‘rganing.',
            'counts' => $counts,
            'decks' => (new Deck())->popular(3),
        ]);
    }

    public function about(): void
    {
        $this->view('home/about', [
            'title' => 'Biz haqimizda',
            'description' => 'Takror loyihasi va oraliqli takrorlash usuli haqida.',
        ]);
    }
}
