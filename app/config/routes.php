<?php

use app\middlewares\SecurityHeadersMiddleware;
use flight\Engine;
use flight\net\Router;

/**
 * @var Router $router
 * @var Engine $app
 */

$router->group('', function (Router $router) use ($app) {

	$router->get('/', function () use ($app) {
		echo '<h1>Flight fonctionne !</h1>';
	});

}, [ SecurityHeadersMiddleware::class ]);
