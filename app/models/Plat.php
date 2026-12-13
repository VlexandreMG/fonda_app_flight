<?php 
namespace app\models;
use PDO;
class Plat{
    private $db;
    public function __construct($db){
        $this->db = $db;
    }
    public function getAllPlats(){
        $sql= "SELECT * FROM Plat";
        $stmt = $this->db->prepare($sql);
        $stmt->execute();
        return $stmt->fetchAll();
        
    }
    public function getPlatById($id){
        $sql = "SELECT p.id, p.nom AS nomPlat, p.prix AS prixPlat, c.nom AS nomCategorie, p.idCategorie
                FROM plat p
                JOIN categoriePlat c ON c.id = p.idCategorie
                WHERE p.id = :id";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([':id'=>$id]);
        return $stmt->fetch();
    }
    public function updatePlat($id, $nomPlat, $prixPlat, $catPlat){
        $sql = "UPDATE plat SET nom = :nomPlat, prix = :prixPlat , idCategorie = :catPlat WHERE id = :id";
        $stmt = $this->db->prepare($sql);
        return $stmt->execute([':id'=>$id, ':nomPlat'=>$nomPlat, ':prixPlat'=>$prixPlat, ':catPlat'=>$catPlat]);
    }
    public function deletePlat($id){
        $sql = "DELETE FROM plat WHERE id = :id";
        $stmt = $this->db->prepare($sql);
        return $stmt->execute([':id'=>$id]);
    }
    public function createPlat($nomPlat, $prixPlat, $categorieId){
        $sql = "INSERT INTO plat (nom, prix, idCategorie) VALUES (:nomPlat, :prixPlat, :categorieId)";
        $stmt = $this->db->prepare($sql);
        return $stmt->execute([':nomPlat'=>$nomPlat, ':prixPlat'=>$prixPlat, ':categorieId'=>$categorieId]);
    }

    public function getAllPlatWithCategorie() {

        $sql = "SELECT p.id, p.nom nomPlat , p.prix ,p.idCategorie, c.nom AS categorie
                FROM plat p
                JOIN categoriePlat c ON c.id = p.idCategorie
                ORDER BY p.nom";
        $stmt = $this->db->prepare($sql);
        $stmt->execute();
        return $stmt->fetchAll();
    }
}
?>