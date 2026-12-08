<?php 
namespace app\models;
class CategoriePlat{
    private $db;
    public function __construct(){
        $this->db = $db;
    }
    public function getAllCategoriePlat(){
        $sql= "SELECT * FROM CategoriePlat";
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
        $sql = "UPDATE categoriePlat SET nomCategorie = :nomCategorie WHERE id = :id";
        $stmt = $this->db->prepare($sql);
        return $stmt->execute([':id'=>$id, ':nomCategorie'=>$nomCategorie]);
    }
    public function deleteCategorie($id){
        $sql = "DELETE FROM categoriePlat WHERE id = :id";
        $stmt = $this->db->prepare($sql);
        return $stmt->execute([':id'=>$id]);
    }

}

?>