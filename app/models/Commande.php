<?php 
namespace app\models;
use PDO;
class Commande{
    private $db;
    public function __construct($db){
        $this->db = $db;
    }
    public function getAllCommandes(){
        $sql = "SELECT co.id ,co.date, cl.nom AS client, tc.numero AS tableCommande, co.prixTotal FROM commande co JOIN client cl ON cl.id =co.idClient JOIN tableCommande tc ON tc.id = co.idTable";
        $stmt = $this->db->prepare($sql);
        $stmt->execute();
        return $stmt->fetchAll();
    }
    public function countAllCommandes(){
        $sql = "SELECT COUNT(*) FROM commande co JOIN client cl ON cl.id = co.idClient JOIN tableCommande tc ON tc.id = co.idTable";
        $stmt = $this->db->query($sql);
        return (int) $stmt->fetchColumn();
    }
    public function getAllByPage($parPage, $page, $dateMin , $dateMax , $idClient){
        $offset = ($page - 1) * $parPage;
        $sql = "SELECT co.id, co.date, cl.nom AS client, tc.numero AS tableCommande, co.prixTotal FROM commande co JOIN client cl ON cl.id = co.idClient JOIN tableCommande tc ON tc.id = co.idTable WHERE 1=1 ";

        $hasDateMin = $dateMin !== null && $dateMin !== '';
        $hasDateMax = $dateMax !== null && $dateMax !== '';
        $hasIdClient = $idClient !== null && $idClient !== false && $idClient !== '';

        if ($hasDateMin) {
            $sql .= " AND co.date >= :dateMin";
        }
        if ($hasDateMax) {
            $sql .= " AND co.date <= :dateMax";
        }
        if ($hasIdClient) {
            $sql .= " AND co.idClient = :idClient";
        }
        if ($parPage > 0) {
            $sql .= " LIMIT :parPage OFFSET :offset";
        }
        $stmt = $this->db->prepare($sql);
        if ($hasDateMin) {
            $stmt->bindValue(':dateMin', $dateMin, PDO::PARAM_STR);
        }
        if ($hasDateMax) {
            $stmt->bindValue(':dateMax', $dateMax, PDO::PARAM_STR);
        }
        if ($hasIdClient) {
            $stmt->bindValue(':idClient', $idClient, PDO::PARAM_INT);
        }
        if ($parPage > 0) {
            $stmt->bindValue(':parPage', $parPage, PDO::PARAM_INT);
            $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
        }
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
                $prixTotal += (float) $plat['prixPlat'] * $quantite;
            }
            $this->updatePrixTotal($idCommande, $prixTotal);
            $this->db->commit();
            return $idCommande;
        } catch (\Throwable $e) {
            $this->db->rollBack();
            throw $e;
        }
    }
    public function getCommandeByPlat($idPlat){
        $sql = "SELECT co.id, co.date, cl.nom AS client, tc.numero AS tableCommande, co.prixTotal
                FROM commande co
                JOIN client cl ON cl.id = co.idClient
                JOIN tableCommande tc ON tc.id = co.idTable
                JOIN commandeDetail cd ON cd.idCommande = co.id
                WHERE cd.idPlat = :idPlat";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([':idPlat'=>$idPlat]);
        return $stmt->fetchAll();
    }
    public function getViewCommande(){
        $sql = "SELECT * FROM PLAT_PLUS_VENDU";
        $stmt = $this->db->prepare($sql);
        $stmt->execute();
        return $stmt->fetchAll();
    }
}   
?>
