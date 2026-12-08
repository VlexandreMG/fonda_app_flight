<?php
namespace app\controllers;

use app\models\TableCommande;
use Flight;

class TableCommandeController
{
    private $tableCommandeModel;

    public function __construct()
    {
        $this->tableCommandeModel = new TableCommande(Flight::db());
    }

    public function index()
    {
        Flight::render('tableCommande/index', [
            'tables' => $this->tableCommandeModel->getAllTableCommandes()
        ]);
    }

    public function showCreate()
    {
        Flight::render('tableCommande/create', ['numero' => '', 'error' => null]);
    }

    public function create()
    {
        $numero = Flight::request()->data->numero ?? null;
        $numeroValide = filter_var($numero, FILTER_VALIDATE_INT);

        if ($numeroValide === false || $numeroValide < 1) {
            Flight::render('tableCommande/create', [
                'numero' => is_scalar($numero) ? (string) $numero : '',
                'error' => 'Le numéro doit être un entier supérieur à zéro.'
            ]);
            return;
        }

        $this->tableCommandeModel->createTableCommande($numeroValide);
        Flight::redirect('/tableCommande');
    }

    public function showEdit($id)
    {
        $table = $this->findTable($id);
        Flight::render('tableCommande/edit', ['table' => $table, 'error' => null]);
    }

    public function update($id)
    {
        $table = $this->findTable($id);
        $numero = Flight::request()->data->numero ?? null;
        $numeroValide = filter_var($numero, FILTER_VALIDATE_INT);

        if ($numeroValide === false || $numeroValide < 1) {
            Flight::render('tableCommande/edit', [
                'table' => array_merge($table, [
                    'numero' => is_scalar($numero) ? (string) $numero : ''
                ]),
                'error' => 'Le numéro doit être un entier supérieur à zéro.'
            ]);
            return;
        }

        $this->tableCommandeModel->updateTableCommande($table['id'], $numeroValide);
        Flight::redirect('/tableCommande');
    }

    public function delete($id)
    {
        $table = $this->findTable($id);
        $this->tableCommandeModel->deleteTableCommande($table['id']);
        Flight::redirect('/tableCommande');
    }

    private function findTable($id)
    {
        $idValide = filter_var($id, FILTER_VALIDATE_INT);
        if ($idValide === false || $idValide < 1) {
            Flight::halt(404, 'Table introuvable.');
        }

        $table = $this->tableCommandeModel->getTableCommandeById($idValide);
        if (!$table) {
            Flight::halt(404, 'Table introuvable.');
        }

        return $table;
    }
}
