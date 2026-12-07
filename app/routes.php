<?php

use App\Controllers\AdminController;
use App\Controllers\AuthController;
use App\Controllers\ContactController;
use App\Controllers\DashboardController;
use App\Controllers\DeckController;
use App\Controllers\ExerciseController;
use App\Controllers\HomeController;
use App\Controllers\MediaController;
use App\Controllers\ReviewController;
use App\Controllers\WordController;
use App\Core\Router;

$router = new Router();

$router->get('/', [HomeController::class, 'index']);
$router->get('/about', [HomeController::class, 'about']);
$router->get('/contact', [ContactController::class, 'show']);
$router->post('/contact', [ContactController::class, 'send']);

$router->get('/login', [AuthController::class, 'loginForm'], ['guest']);
$router->post('/login', [AuthController::class, 'login'], ['guest']);
$router->get('/register', [AuthController::class, 'registerForm'], ['guest']);
$router->post('/register', [AuthController::class, 'register'], ['guest']);
$router->post('/logout', [AuthController::class, 'logout'], ['auth']);

$router->get('/dashboard', [DashboardController::class, 'index'], ['auth']);
$router->get('/profile', [DashboardController::class, 'profile'], ['auth']);
$router->post('/profile', [DashboardController::class, 'updateProfile'], ['auth']);

$router->get('/words', [WordController::class, 'index']);
$router->get('/words/export', [WordController::class, 'export']);
$router->get('/words/suggest', [WordController::class, 'suggest']);
$router->get('/words/create', [WordController::class, 'create'], ['auth']);
$router->post('/words', [WordController::class, 'store'], ['auth']);
$router->get('/words/{id}', [WordController::class, 'show']);
$router->get('/words/{id}/edit', [WordController::class, 'edit'], ['auth']);
$router->post('/words/{id}/update', [WordController::class, 'update'], ['auth']);
$router->post('/words/{id}/delete', [WordController::class, 'destroy'], ['auth']);
$router->post('/words/{id}/restore', [WordController::class, 'restore'], ['auth']);
$router->post('/words/{id}/reset', [WordController::class, 'resetProgress'], ['auth']);

$router->get('/decks', [DeckController::class, 'index']);
$router->get('/decks/create', [DeckController::class, 'create'], ['auth']);
$router->post('/decks', [DeckController::class, 'store'], ['auth']);
$router->get('/decks/{id}', [DeckController::class, 'show']);
$router->get('/decks/{id}/edit', [DeckController::class, 'edit'], ['auth']);
$router->post('/decks/{id}/update', [DeckController::class, 'update'], ['auth']);
$router->post('/decks/{id}/delete', [DeckController::class, 'destroy'], ['auth']);
$router->post('/decks/{id}/media', [MediaController::class, 'store'], ['auth']);

$router->get('/media', [MediaController::class, 'index']);
$router->get('/media/{id}', [MediaController::class, 'show']);
$router->get('/media/{id}/edit', [MediaController::class, 'edit'], ['auth']);
$router->post('/media/{id}/update', [MediaController::class, 'update'], ['auth']);
$router->post('/media/{id}/delete', [MediaController::class, 'destroy'], ['auth']);

$router->get('/exercises', [ExerciseController::class, 'index'], ['auth']);
$router->post('/exercises', [ExerciseController::class, 'start'], ['auth']);
$router->get('/exercises/{id}', [ExerciseController::class, 'show'], ['auth']);
$router->post('/exercises/{id}/answer', [ExerciseController::class, 'answer'], ['auth']);
$router->post('/exercises/{id}/abandon', [ExerciseController::class, 'abandon'], ['auth']);

$router->get('/reviews', [ReviewController::class, 'index'], ['auth']);
$router->get('/reviews/export', [ReviewController::class, 'export'], ['auth']);

$router->get('/admin/users', [AdminController::class, 'users'], ['role:admin']);
$router->get('/admin/users/create', [AdminController::class, 'createUser'], ['role:admin']);
$router->post('/admin/users', [AdminController::class, 'storeUser'], ['role:admin']);
$router->get('/admin/users/{id}/edit', [AdminController::class, 'editUser'], ['role:admin']);
$router->post('/admin/users/{id}/update', [AdminController::class, 'updateUser'], ['role:admin']);
$router->get('/admin/messages', [AdminController::class, 'messages'], ['role:admin']);
$router->post('/admin/messages/{id}/read', [AdminController::class, 'readMessage'], ['role:admin']);

return $router;
