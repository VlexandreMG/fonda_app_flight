<?php 
namespace app\models;
use PDO;
class CategoriePlat{
    private $db;

    public function __construct($db) {
        $this->db = $db;
    }
    public function getAllCategoriePlat(){
        $sql= "SELECT * FROM categoriePlat";
        $stmt = $this->db->prepare($sql);
        $stmt->execute();
        return $stmt->fetchAll();
        
    }

    public function getCategoriePlatById($id){
        $sql = "SELECT * FROM categoriePlat WHERE id =: id";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([':id'=>$id]);
        return $stmt->fetch();
    }
    public function updateCategorie($id, $nomCategorie){
        $sql = "UPDATE categoriePlat SET nom = :nomCategorie WHERE id = :id";
        $stmt = $this->db->prepare($sql);
        return $stmt->execute([':id'=>$id, ':nomCategorie'=>$nomCategorie]);
    }
    public function deleteCategorie($id){
        $sql = "DELETE FROM categoriePlat WHERE id = :id";
        $stmt = $this->db->prepare($sql);
        return $stmt->execute([':id'=>$id]);
    }
    public function createCategoriePlat($nomCategorie){
        $sql = "INSERT INTO categoriePlat (nom) VALUES (:nomCategorie)";
        $stmt = $this->db->prepare($sql);
        return $stmt->execute([':nomCategorie'=>$nomCategorie]);
    }

}

?>