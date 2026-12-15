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
    public function viewDashboard(){
        $commandes = $this->commandeModel->getViewCommande();
        Flight::render('commande/Dashboard', [
            'commandes' => $commandes
        ]);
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
            'clients' => $client,
            'user' => Flight::get('user'),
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
            'clients' => $this->clientModel->getAllClients(),
            'user' => Flight::get('user'),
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

    public function viewUpdateCommande($id){
        $idValide = filter_var($id, FILTER_VALIDATE_INT);
        if ($idValide === false || $idValide < 1) {
            Flight::halt(404, 'Commande introuvable.');
        }

        $commande = $this->commandeModel->getCommandeById($idValide);
        if (!$commande) {
            Flight::halt(404, 'Commande introuvable.');
        }

        Flight::render('commande/update', [
            'commande' => $commande,
            'commandeDetails' => $this->commandeDetailModel->getCommandeDetailsByCommandeId($idValide),
            'clients' => $this->clientModel->getAllClients(),
            'tables' => $this->tableCommandeModel->getAllTableCommandes(),
            'plats' => $this->platModel->getAllPlats(),
        ]);
    }

    public function updateCommande($id){
        $idValide = filter_var($id, FILTER_VALIDATE_INT);
        if ($idValide === false || $idValide < 1) {
            Flight::halt(404, 'Commande introuvable.');
        }

        if (!$this->commandeModel->getCommandeById($idValide)) {
            Flight::halt(404, 'Commande introuvable.');
        }

        $data = Flight::request()->data->getData();
        $date = $data['date'] ?? '';
        $dateValue = is_string($date) ? \DateTimeImmutable::createFromFormat('!Y-m-d', $date) : false;
        $rawIdClient = $data['idClient'] ?? null;
        $rawIdTable = $data['idTable'] ?? null;
        $idClient = is_scalar($rawIdClient) ? filter_var($rawIdClient, FILTER_VALIDATE_INT) : false;
        $idTable = is_scalar($rawIdTable) ? filter_var($rawIdTable, FILTER_VALIDATE_INT) : false;

        if (
            !$dateValue
            || $dateValue->format('Y-m-d') !== $date
            || $idClient === false
            || $idClient < 1
            || $idTable === false
            || $idTable < 1
            || !$this->clientModel->getClientById($idClient)
            || !$this->tableCommandeModel->getTableCommandeById($idTable)
        ) {
            Flight::halt(400, 'Données invalides pour la mise à jour de la commande.');
        }

        $detailIds = $data['idDetail'] ?? [];
        $platIds = $data['idPlat'] ?? [];
        $quantities = $data['quantite'] ?? [];
        if (!is_array($detailIds) || !is_array($platIds) || !is_array($quantities)) {
            Flight::halt(400, 'Les lignes de commande sont invalides.');
        }

        $detailIds = array_values($detailIds);
        $platIds = array_values($platIds);
        $quantities = array_values($quantities);
        $existingDetails = $this->commandeDetailModel->getCommandeDetailsByCommandeId($idValide);
        if (
            count($detailIds) === 0
            || count($detailIds) !== count($platIds)
            || count($detailIds) !== count($quantities)
            || count($detailIds) !== count($existingDetails)
        ) {
            Flight::halt(400, 'Les lignes de commande sont invalides.');
        }

        $existingDetailIds = [];
        foreach ($existingDetails as $detail) {
            $existingDetailIds[(int) $detail['id']] = true;
        }

        $lignes = [];
        $submittedDetailIds = [];
        $prixTotal = 0;
        foreach ($detailIds as $index => $rawDetailId) {
            $detailId = is_scalar($rawDetailId) ? filter_var($rawDetailId, FILTER_VALIDATE_INT) : false;
            $platId = is_scalar($platIds[$index]) ? filter_var($platIds[$index], FILTER_VALIDATE_INT) : false;
            $quantity = is_scalar($quantities[$index]) ? filter_var($quantities[$index], FILTER_VALIDATE_INT) : false;

            if (
                $detailId === false
                || !isset($existingDetailIds[$detailId])
                || isset($submittedDetailIds[$detailId])
                || $platId === false
                || $platId < 1
                || $quantity === false
                || $quantity < 1
            ) {
                Flight::halt(400, 'Les lignes de commande sont invalides.');
            }

            $plat = $this->platModel->getPlatById($platId);
            if (!$plat) {
                Flight::halt(400, 'Le plat sélectionné est introuvable.');
            }

            $submittedDetailIds[$detailId] = true;
            $prixUnitaire = (float) $plat['prix'];
            $lignes[] = [
                'id' => $detailId,
                'idPlat' => $platId,
                'quantite' => $quantity,
                'prixUnitaire' => $prixUnitaire,
            ];
            $prixTotal += $prixUnitaire * $quantity;
        }

        $db = Flight::db();
        $db->beginTransaction();
        try {
            if (!$this->commandeModel->updateCommande($idValide, $date, $idClient, $idTable)) {
                throw new \RuntimeException('Impossible de modifier la commande.');
            }

            foreach ($lignes as $ligne) {
                if (!$this->commandeDetailModel->updateCommandeDetail(
                    $ligne['id'],
                    $ligne['quantite'],
                    $ligne['idPlat'],
                    $idValide,
                    $ligne['prixUnitaire']
                )) {
                    throw new \RuntimeException('Impossible de modifier les détails de la commande.');
                }
            }

            if (!$this->commandeModel->updatePrixTotal($idValide, $prixTotal)) {
                throw new \RuntimeException('Impossible de recalculer le total de la commande.');
            }

            $db->commit();
        } catch (\Throwable $e) {
            if ($db->inTransaction()) {
                $db->rollBack();
            }
            throw $e;
        }

        Flight::redirect('/commande/' . $idValide);
    }

    public function deleteCommande($id){
        $idValide = filter_var($id, FILTER_VALIDATE_INT);
        if ($idValide === false || $idValide < 1) {
            Flight::halt(404, 'Commande introuvable.');
        }

        if (!$this->commandeModel->getCommandeById($idValide)) {
            Flight::halt(404, 'Commande introuvable.');
        }

        $details = $this->commandeDetailModel->getCommandeDetailsByCommandeId($idValide);
        $db = Flight::db();
        $db->beginTransaction();
        try {
            foreach ($details as $detail) {
                if (!$this->commandeDetailModel->deleteCommandeDetail((int) $detail['id'])) {
                    throw new \RuntimeException('Impossible de supprimer un détail de la commande.');
                }
            }

            if (!$this->commandeModel->deleteCommande($idValide)) {
                throw new \RuntimeException('Impossible de supprimer la commande.');
            }

            $db->commit();
        } catch (\Throwable $e) {
            if ($db->inTransaction()) {
                $db->rollBack();
            }
            throw $e;
        }

        Flight::redirect('/commande');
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
