<?php 
namespace app\models;
use PDO;
class Commande{
    private $db;
    public function __construct($db){
        $this->db = $db;
    }
    public function getAllCommandes(){
        $sql = "SELECT * FROM commande";
        $stmt = $this->db->prepare($sql);
        $stmt->execute();
        return $stmt->fetchAll();
    }
    public function getCommandeById($id){
        $sql = "SELECT * FROM commande WHERE id=:id";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([':id'=>$id]);
        return $stmt->fetch();
    }
    public function updateCommande($id, $date, $idClient, $idTable){
        $sql = "UPDATE commande SET date= :date, idClient= :idClient, idTable= :idTable WHERE id=:id";
        $stmt = $this->db->prepare($sql);
        return $stmt->execute([':id'=>$id, ':date'=>$date, ':idClient'=>$idClient, ':idTable'=>$idTable]);

    }
    public function updatePrixTotal($id, $prixTotal){
        $sql = "UPDATE commande SET prixTotal = :prixTotal WHERE id=:id";
        $stmt = $this->db->prepare($sql);
        return $stmt->execute([':id'=>$id, ':prixTotal'=>$prixTotal]);
    }
    public function deleteCommande($id){
        $sql = "DELETE FROM commande WHERE id =:id";
        $stmt = $this->db->prepare($sql);
        return $stmt->execute([':id'=>$id]);
    }
    public function createCommande( $idClient, $idTable){
        $sql = "INSERT INTO commande(date, idClient, idTable, prixTotal) VALUES (date('now'), :idClient, :idTable, 0)";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([':idClient'=>$idClient, ':idTable'=>$idTable]);
        return (int) $this->db->lastInsertId();
    }
    public function createCommandeWithDetails( $idClient, $idTable, array $lignes){
        $commandeDetailModel = new CommandeDetail($this->db);
        $platModel = new Plat($this->db);

        $this->db->beginTransaction();
        try {
            $idCommande = $this->createCommande($idClient, $idTable);
            $prixTotal = 0;
            foreach ($lignes as $ligne) {
                $idPlat = (int) ($ligne['idPlat'] ?? 0);
                $quantite = (int) ($ligne['quantite'] ?? 0);
                if ($idPlat <= 0 || $quantite <= 0) {
                    continue;
                }
                $plat = $platModel->getPlatById($idPlat);
                if (!$plat) {
                    continue;
                }
                $commandeDetailModel->createCommandeDetail($quantite, $idPlat, $idCommande);
                $prixTotal += (float) $plat['prix'] * $quantite;
            }
            $this->updatePrixTotal($idCommande, $prixTotal);
            $this->db->commit();
            return $idCommande;
        } catch (\Throwable $e) {
            $this->db->rollBack();
            throw $e;
        }
    }

}   
?>
