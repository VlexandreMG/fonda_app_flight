<?php 
namespace app\controllers;
use app\models\CategoriePlat;
use app\models\Plat;
use app\models\Commande;
use app\models\CommandeDetail;
use Flight;
class PlatController{
    private $platModel;
    private $categoriePlatModel;
    private $commandeModel;
    private $commandeDetailModel;
    public function __construct(){
        $this->platModel = new Plat(Flight::db());
        $this->categoriePlatModel = new CategoriePlat(Flight::db());
        $this->commandeDetailModel = new CommandeDetail(Flight::db());
        $this->commandeModel = new Commande(Flight::db());
    }
    public function ViewCreatePlat(){
        $categories = $this->categoriePlatModel->getAllCategoriePlat();
        Flight::render('plat/create', ['categories' => $categories]);
    }
    public function createPlat(){
        $request = Flight::request();
        $nomPlat = $request->data->nomPlat;
        $prixPlat = $request->data->prixPlat;
        $categorieId = $request->data->categorieId;
        $this->platModel->createPlat($nomPlat, $prixPlat, $categorieId);
        Flight::redirect('plat/create');
    }

    public function index() {
        $plats = $this->platModel->getAllPlatWithCategorie();
        Flight::render('plat/index', ['plats' => $plats]);
    }
    public function edit($id) {
        $plat = $this->platModel->getPlatById($id);
        $categorie = $this->categoriePlatModel->getAllCategoriePlat();
        
        if (!$plat) {
            Flight ::halt(404,'Plat introuvable');
        }

        Flight::render('plat/edit', [
            'plat' => $plat,
            'categorie' => $categorie,
        ]);
    }

    public function update($id) {
        $request = Flight::request();

        $nomPlat = $request->data->nomPlat;
        $prixPlat = $request->data->prixPlat;
        $catPlat = $request->data->catPlat;

        $plat = $this->platModel->updatePlat($id, $nomPlat, $prixPlat, $catPlat);

        Flight::redirect('/plat');
    }
    public function viewPlat($id) {
        $plat = $this->platModel->getPlatById($id);
        if (!$plat) {
            Flight::halt(404, 'Plat not found');
        }
        Flight::render('plat/view', ['plat' => $plat]);

    }
    public function delete($id) {
        
        $commandes = $this->commandeModel->getCommandeByPlat($id);
        foreach($commandes as $commande) {
            $commandeDetails = $this->commandeDetailModel->getCommandeDetailsByCommandeId($commande['id']);
            foreach($commandeDetails as $commandeDetail) {
                $this->commandeDetailModel->deleteCommandeDetail($commandeDetail['id']);    
            }
            $this->commandeModel->deleteCommande($commande['id']);
        }
        $this->platModel->deletePlat($id);

        Flight::redirect('/plat');
    }
}
?>