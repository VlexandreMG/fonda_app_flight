<?php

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

$router->group('', function (Router $router) use ($app) {

	$router->get('/', function () use ($app) {
		echo '<h1>Flight fonctionne !</h1>';
	});

}, [ SecurityHeadersMiddleware::class ]);
// CategoriePlat routes
Flight::route('GET /categoriePlat/create', [$categoriePlatController, 'ViewCreateCategoriePlat']);
Flight::route('POST /categoriePlat/create', [$categoriePlatController, 'createCategoriePlat']);

// Plat routes
Flight::route('GET /plat/create', [$plat, 'ViewCreatePlat']);
Flight::route('POST /plat/create', [$plat, 'createPlat']);
