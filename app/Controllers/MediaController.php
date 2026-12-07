<?php

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Controller;
use App\Core\Uploader;
use App\Core\Validator;
use App\Models\Deck;
use App\Models\Media;
use App\Core\UploadException;
use Throwable;

class MediaController extends Controller
{
    private Media $media;

    public function __construct($request)
    {
        parent::__construct($request);
        $this->media = new Media();
    }

    public function index(): void
    {
        $filters = [
            'q' => mb_substr($this->request->query('q'), 0, 100),
            'kind' => $this->request->query('kind'),
        ];

        $this->view('media/index', [
            'title' => 'Fayllar',
            'description' => 'To‘plamlarga biriktirilgan rasm, PDF qo‘llanma va video darslar.',
            'filters' => $filters,
            'result' => $this->media->search(Auth::user(), $filters, $this->request->page()),
            'types' => Uploader::TYPES,
        ]);
    }

    public function store(int $deckId): void
    {
        $deck = (new Deck())->find($deckId);
        if (!$deck) {
            $this->abort(404);
        }
        if (!Deck::canEdit($deck, Auth::user())) {
            $this->abort(403);
        }

        $title = $this->request->input('title');
        $file = $this->request->file('file');

        $error = $this->validateTitle($title);
        if (!$error && $file === null) {
            $error = 'Yuklash uchun fayl tanlang.';
        }

        if (!$error) {
            try {
                $stored = Uploader::store($file);
                try {
                    $this->media->create($deckId, Auth::id(), $title, $stored);
                } catch (Throwable $e) {
                    Uploader::remove($stored['kind'], $stored['stored_name']);
                    throw $e;
                }
                flash('success', 'Fayl yuklandi: ' . $title);
                redirect('/decks/' . $deckId . '#files');
            } catch (UploadException $e) {
                $error = $e->getMessage();
            }
        }

        flash('error', $error);
        redirect('/decks/' . $deckId . '#files');
    }

    public function show(int $id): void
    {
        $file = $this->media->find($id);
        $deck = $file ? ['visibility' => $file['visibility'], 'owner_id' => $file['deck_owner_id']] : null;

        if (!$file || !Deck::canView($deck, Auth::user())) {
            $this->abort(404);
        }

        $path = Uploader::dir($file['kind']) . '/' . $file['stored_name'];
        if (!is_file($path)) {
            $this->abort(404, 'Fayl diskda topilmadi.');
        }

        $this->stream($path, $file, $this->request->query('download') === '1');
    }

    public function edit(int $id): void
    {
        $file = $this->editable($id);
        $this->view('media/edit', [
            'title' => 'Faylni almashtirish',
            'noindex' => true,
            'file' => $file,
            'error' => null,
            'types' => Uploader::TYPES,
        ]);
    }

    public function update(int $id): void
    {
        $file = $this->editable($id);
        $title = $this->request->input('title');
        $upload = $this->request->file('file');

        $error = $this->validateTitle($title);

        if (!$error) {
            try {
                $stored = $upload ? Uploader::store($upload, $file['kind']) : null;
                try {
                    $this->media->replace($id, $title, $stored);
                } catch (Throwable $e) {
                    if ($stored) {
                        Uploader::remove($stored['kind'], $stored['stored_name']);
                    }
                    throw $e;
                }
                if ($stored) {
                    Uploader::remove($file['kind'], $file['stored_name']);
                }
                flash('success', $stored ? 'Fayl almashtirildi.' : 'Fayl nomi yangilandi.');
                redirect('/decks/' . $file['deck_id'] . '#files');
            } catch (UploadException $e) {
                $error = $e->getMessage();
            }
        }

        $this->view('media/edit', [
            'title' => 'Faylni almashtirish',
            'noindex' => true,
            'file' => ['title' => $title] + $file,
            'error' => $error,
            'types' => Uploader::TYPES,
        ], 422);
    }

    public function destroy(int $id): void
    {
        $file = $this->editable($id);
        $this->media->delete($id);
        Uploader::remove($file['kind'], $file['stored_name']);

        flash('success', '“' . $file['title'] . '” fayli olib tashlandi.');
        redirect('/decks/' . $file['deck_id'] . '#files');
    }

    private function editable(int $id): array
    {
        $file = $this->media->find($id);
        if (!$file) {
            $this->abort(404);
        }
        if (!Deck::canEdit(['owner_id' => $file['deck_owner_id']], Auth::user())) {
            $this->abort(403);
        }
        return $file;
    }

    private function validateTitle(string $title): ?string
    {
        $v = (new Validator(['title' => $title]))
            ->required('title', 'Fayl uchun nom yozing.')
            ->length('title', 3, 150, 'Fayl nomi 3–150 belgidan iborat bo‘lsin.');

        return $v->errors()['title'] ?? null;
    }

    private function stream(string $path, array $file, bool $download): void
    {
        $size = filesize($path);
        $start = 0;
        $end = $size - 1;

        if (isset($_SERVER['HTTP_RANGE']) && preg_match('/^bytes=(\d*)-(\d*)$/', $_SERVER['HTTP_RANGE'], $m)) {
            if ($m[1] === '' && $m[2] !== '') {
                $start = max(0, $size - (int) $m[2]);
            } else {
                $start = (int) $m[1];
                $end = $m[2] !== '' ? min((int) $m[2], $size - 1) : $end;
            }
            if ($start > $end || $start >= $size) {
                http_response_code(416);
                header("Content-Range: bytes */$size");
                return;
            }
            http_response_code(206);
            header("Content-Range: bytes $start-$end/$size");
        }

        $name = $file['original_name'];
        $ascii = preg_replace('/[^A-Za-z0-9._-]/', '_', $name);

        header('Content-Type: ' . $file['mime']);
        header('Content-Length: ' . ($end - $start + 1));
        header('Accept-Ranges: bytes');
        header('X-Content-Type-Options: nosniff');
        header('Cache-Control: ' . ($file['visibility'] === 'public' ? 'public, max-age=86400' : 'private, no-store'));
        header(sprintf(
            'Content-Disposition: %s; filename="%s"; filename*=UTF-8\'\'%s',
            $download ? 'attachment' : 'inline',
            $ascii,
            rawurlencode($name)
        ));

        $fp = fopen($path, 'rb');
        fseek($fp, $start);
        $left = $end - $start + 1;
        while ($left > 0 && !feof($fp)) {
            $chunk = fread($fp, min(8192, $left));
            echo $chunk;
            $left -= strlen($chunk);
        }
        fclose($fp);
    }
}
