<?php
namespace app\controllers;
use app\models\Commande;
use app\models\CommandeDetail;
use app\models\Client;
use app\models\Plat;
use app\models\TableCommande;
use Flight;
class CommandeController{
    private $commandeModel;
    private $commandeDetailModel;
    private $platModel;
    private $tableCommandeModel;
    private $clientModel;
    public function __construct(){
        $this->commandeModel = new Commande(Flight::db());
        $this->commandeDetailModel = new CommandeDetail(Flight::db());
        $this->platModel = new Plat(Flight::db());
        $this->tableCommandeModel = new TableCommande(Flight::db());
        $this->clientModel = new Client(Flight::db());
    }
    public function viewListCommande(){
        $parPage = 10;
        $page = filter_var(Flight::request()->query->page ?? 1, FILTER_VALIDATE_INT);
        $page = $page === false || $page < 1 ? 1 : $page;

        $totalCommandes = $this->commandeModel->countAllCommandes();
        $totalPages = max(1, (int) ceil($totalCommandes / $parPage));
        $page = min($page, $totalPages);
        $client = $this->clientModel->getAllClients();
        Flight::render('commande/list', [
            'commandes' => $this->commandeModel->getAllByPage($parPage, $page, null, null, null),
            'page' => $page,
            'totalPages' => $totalPages,
            'clients'=>$client
        ]);
    }
    public function filterCommande(){
        $parPage = 10;
        $page = filter_var(Flight::request()->query->page ?? 1, FILTER_VALIDATE_INT);
        $page = $page === false || $page < 1 ? 1 : $page;

        $dateMin = Flight::request()->query->dateMin ?? null;
        $dateMax = Flight::request()->query->dateMax ?? null;
        $idClient = filter_var(Flight::request()->query->idClient ?? null, FILTER_VALIDATE_INT);

        $totalCommandes = count($this->commandeModel->getAllByPage($parPage, 1, $dateMin, $dateMax, $idClient));
        $totalPages = max(1, (int) ceil($totalCommandes / $parPage));
        $page = min($page, $totalPages);
        Flight::render('commande/list', [
            'commandes' => $this->commandeModel->getAllByPage($parPage, $page, $dateMin, $dateMax, $idClient),
            'page' => $page,
            'totalPages' => $totalPages,
            'dateMin' => $dateMin,
            'dateMax' => $dateMax,
            'idClient' => $idClient,
            'clients'=>$this->clientModel->getAllClients()
        ]);
    }
    public function viewCreateCommande(){
        $tables = $this->tableCommandeModel->getAllTableCommandes();
        $plats = $this->platModel->getAllPlats();
        $clients = $this->clientModel->getAllClients();
        Flight::render('commande/create', [
            'tables' => $tables,
            'plats' => $plats,
            'clients' => $clients,
            'old' => [],
            'error' => null,
        ]);
    }
    public function createCommande(){
        $data = Flight::request()->data->getData();

        
        $idClient = filter_var($data['idClient'] ?? null, FILTER_VALIDATE_INT);
        $idTable = filter_var($data['idTable'] ?? null, FILTER_VALIDATE_INT);
        $idPlats = $data['idPlat'] ?? [];
        $quantites = $data['quantite'] ?? [];

        if ($idClient === false || $idClient < 1 || $idTable === false || $idTable < 1) {
            $this->renderCreateWithError('Veuillez renseigner une date, un client et une table valides.', $data);
            return;
        }

        $lignes = [];
        foreach ((array) $idPlats as $index => $idPlat) {
            $idPlatValide = filter_var($idPlat, FILTER_VALIDATE_INT);
            $quantiteValide = filter_var($quantites[$index] ?? null, FILTER_VALIDATE_INT);
            if ($idPlatValide === false || $idPlatValide < 1 || $quantiteValide === false || $quantiteValide < 1) {
                continue;
            }
            $lignes[] = ['idPlat' => $idPlatValide, 'quantite' => $quantiteValide];
        }

        if (empty($lignes)) {
            $this->renderCreateWithError('Ajoutez au moins un plat avec une quantité supérieure à zéro.', $data);
            return;
        }

        $idCommande = $this->commandeModel->createCommandeWithDetails($idClient, $idTable, $lignes);
        Flight::redirect('/commande/' . $idCommande);
    }

    public function viewCommande($id){
        $idValide = filter_var($id, FILTER_VALIDATE_INT);
        if ($idValide === false || $idValide < 1) {
            Flight::halt(404, 'Commande introuvable.');
        }

        $commande = $this->commandeModel->getCommandeById($idValide);
        if (!$commande) {
            Flight::halt(404, 'Commande introuvable.');
        }

        $details = $this->commandeDetailModel->getCommandeDetailsWithPlats($idValide);
        $client = $this->clientModel->getClientById($commande['idClient']);
        $table = $this->tableCommandeModel->getTableCommandeById($commande['idTable']);
        Flight::render('commande/show', [
            'commande' => $commande,
            'details' => $details,
            'client' => $client,
            'table' => $table,
        ]);
    }

    private function renderCreateWithError($message, array $old){
        Flight::render('commande/create', [
            'tables' => $this->tableCommandeModel->getAllTableCommandes(),
            'plats' => $this->platModel->getAllPlats(),
            'clients' => $this->clientModel->getAllClients(),
            'old' => $old,
            'error' => $message,
        ]);
    }
}
?>
