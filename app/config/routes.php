<?php

use app\controllers\AuthController;
use app\middlewares\AuthMiddleware;
use app\middlewares\SecurityHeadersMiddleware;
use flight\Engine;
use flight\net\Router;

/**
 * @var Router $router
 * @var Engine $app
 */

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
