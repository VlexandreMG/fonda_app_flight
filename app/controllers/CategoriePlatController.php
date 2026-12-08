<?php 
namespace app\controllers;
use app\models\CategoriePlat;
use Flight;
class CategoriePlatController{
    private $categoriePlatModel;
    public function __construct(){
        $this->categoriePlatModel = new CategoriePlat(Flight::db());
    }
    public function ViewCreateCategoriePlat(){
        Flight::render('categoriePlat/create');
    }
    public function createCategoriePlat(){
        $request = Flight::request();
       $nomCategorie = $request->data->nomCategorie;
        $this->categoriePlatModel->createCategoriePlat($nomCategorie);
        Flight::redirect('/categoriePlat/create');
    }
}
?>