<?php

use app\controllers\AuthController;
use app\middlewares\AuthMiddleware;
use app\middlewares\SecurityHeadersMiddleware;
use flight\Engine;
use flight\net\Router;
use app\controllers\PlatController;
use app\controllers\CategoriePlatController;
use app\controllers\TableCommandeController;
use app\controllers\CommandeController;
/**
 * @var Router $router
 * @var Engine $app
 */


$auth = new AuthController($app);
$categoriePlatController = new CategoriePlatController();
$plat = new PlatController();
$tableCommandeController = new TableCommandeController();

$router->group('', function (Router $router) use ($app, $auth) {

	// --- Public ---------------------------------------------------
	$router->get('/login', [$auth, 'showLogin']);
	$router->post('/login', [$auth, 'login']);

	// --- Utilisateur connecté ------------------------------------
	$router->group('', function (Router $router) use ($auth) {
		$router->get('/', function () use ($auth) {
			$auth->render('home', 'Accueil');
		});
		$router->get('/commande/create', [new CommandeController(), 'viewCreateCommande']);
		$router->post('/commande/create', [new CommandeController(), 'createCommande']);
		$router->get('/commande/filter', [new CommandeController(), 'filterCommande']);
		$router->get('/commande/@id', [new CommandeController(), 'viewCommande']);
		$router->get('/commande', [new CommandeController(), 'viewListCommande']);
		
		
		$router->post('/logout', [$auth, 'logout']);
	}, [ new AuthMiddleware($app) ]);

	// Admin et client 
	$router->group('', function (Router $router) {
		$router->get('/plat', [new PlatController(), 'index']);
		$router->get('/plat/@id', [new PlatController(), 'viewPlat']);
	}, [ new AuthMiddleware($app, ['admin', 'client']) ]);

	// --- Admin uniquement ----------------------------------------
	$router->group('', function (Router $router) use ($auth) {
		$router->get('/register', [$auth, 'showRegister']);
		$router->post('/register', [$auth, 'register']);
		$router->get('/categoriePlat/create', [new CategoriePlatController(), 'ViewCreateCategoriePlat']);
		$router->post('/categoriePlat/create', [new CategoriePlatController(), 'createCategoriePlat']);
		$router->get('/plat/create', [new PlatController(), 'ViewCreatePlat']);
		$router->post('/plat/create', [new PlatController(), 'createPlat']);
		$router->get('/plat/@id/edit', [new PlatController(), 'edit']);
		$router->post('/plat/@id/edit', [new PlatController(), 'update']);
		$router->get('/tableCommande', [new TableCommandeController(), 'index']);
		$router->get('/tableCommande/create', [new TableCommandeController(), 'showCreate']);
		$router->post('/tableCommande/create', [new TableCommandeController(), 'create']);
		$router->get('/tableCommande/@id/edit', [new TableCommandeController(), 'showEdit']);
		$router->post('/tableCommande/@id/edit', [new TableCommandeController(), 'update']);
		$router->post('/tableCommande/@id/delete', [new TableCommandeController(), 'delete']);
		$router->get('/commande/update/@id', [new CommandeController(), 'viewUpdateCommande']);
		$router->post('/commande/update/@id', [new CommandeController(), 'updateCommande']);
		$router->post('/commande/@id/delete', [new CommandeController(), 'deleteCommande']);
		$router->post('/plat/@id/delete', [new PlatController(), 'delete']);
		$router->get('/dashboard', [new CommandeController(), 'viewDashboard']);
	}, [ new AuthMiddleware($app, ['admin']) ]);

}, [ SecurityHeadersMiddleware::class ]);


