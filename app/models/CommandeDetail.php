<?php 
namespace app\models;
use app\controllers\PlatController;
use app\models\Plat;
use PDO;
class CommandeDetail{
    private $db;
    public function __construct($db){
        $this->db = $db;
    }
    public function getAllCommandeDetails(){
        $sql = "SELECT * FROM commandeDetail";
        $stmt = $this->db->prepare($sql);
        $stmt->execute();
        return $stmt->fetchAll();
    }
    public function getCommandeDetailById($id){
        $sql = "SELECT * FROM commandeDetail WHERE id=:id";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([':id'=>$id]);
        return $stmt->fetch();
    }
    public function updateCommandeDetail($id, $quantite, $idPlat, $idCommande, $pu){
        $sql = "UPDATE commandeDetail SET quantite = :quantite, idPlat = :idPlat, pu = :pu WHERE id = :id AND idCommande = :idCommande";
        $stmt = $this->db->prepare($sql);
        return $stmt->execute([
            ':id' => $id,
            ':quantite' => $quantite,
            ':idPlat' => $idPlat,
            ':pu' => $pu,
            ':idCommande' => $idCommande,
        ]);

    }
    public function deleteCommandeDetail($id){
        $sql = "DELETE FROM commandeDetail WHERE id =:id";
        $stmt = $this->db->prepare($sql);
        return $stmt->execute([':id'=>$id]);
    }
    public function createCommandeDetail($quantite, $idPlat, $idCommande){
        $sql = "INSERT INTO commandeDetail(quantite, idPlat, idCommande, pu) VALUES (:quantite, :idPlat, :idCommande, :pu)";
        $plat = new Plat($this->db);
        $platInfo = $plat->getPlatById($idPlat);
        $pu = $platInfo['prixPlat'];
        $stmt = $this->db->prepare($sql);
        return $stmt->execute([':quantite'=>$quantite, ':idPlat'=>$idPlat, ':idCommande'=>$idCommande, ':pu'=>$pu]);
    }
    public function getCommandeDetailsByCommandeId($idCommande){
        $sql = "SELECT * FROM commandeDetail WHERE idCommande=:idCommande";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([':idCommande'=>$idCommande]);
        return $stmt->fetchAll();
    }
    public function getCommandeDetailsWithPlats($idCommande){
        $sql = "SELECT cd.*, p.nom AS nomPlat
                FROM commandeDetail cd
                JOIN plat p ON p.id = cd.idPlat
                WHERE cd.idCommande = :idCommande";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([':idCommande'=>$idCommande]);
        return $stmt->fetchAll();
    }
}


?>