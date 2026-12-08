<?php

use app\controllers\AuthController;
use app\middlewares\AuthMiddleware;
use app\middlewares\SecurityHeadersMiddleware;
use flight\Engine;
use flight\net\Router;
use app\controllers\PlatController;
use app\controllers\CategoriePlatController;
/**
 * @var Router $router
 * @var Engine $app
 */
$categoriePlatController = new CategoriePlatController();
$plat = new PlatController();

$auth = new AuthController($app);

$router->group('', function (Router $router) use ($app, $auth) {

	// --- Public ---------------------------------------------------
	$router->get('/login', [$auth, 'showLogin']);
	$router->post('/login', [$auth, 'login']);

	// --- Utilisateur connecté ------------------------------------
	$router->group('', function (Router $router) use ($auth) {
		$router->get('/', function () use ($auth) {
			$auth->render('home', 'Accueil');
		});
		$router->post('/logout', [$auth, 'logout']);
	}, [ new AuthMiddleware($app) ]);

	// --- Admin uniquement ----------------------------------------
	$router->group('', function (Router $router) use ($auth) {
		$router->get('/register', [$auth, 'showRegister']);
		$router->post('/register', [$auth, 'register']);
	}, [ new AuthMiddleware($app, 'admin') ]);

}, [ SecurityHeadersMiddleware::class ]);
// CategoriePlat routes
Flight::route('GET /categoriePlat/create', [$categoriePlatController, 'ViewCreateCategoriePlat']);
Flight::route('POST /categoriePlat/create', [$categoriePlatController, 'createCategoriePlat']);

// Plat routes
Flight::route('GET /plat/create', [$plat, 'ViewCreatePlat']);
Flight::route('POST /plat/create', [$plat, 'createPlat']);
