<?php
namespace app\models;

class TableCommande
{
    private $db;

    public function __construct($db)
    {
        $this->db = $db;
    }

    public function getAllTableCommandes()
    {
        $stmt = $this->db->prepare('SELECT * FROM tableCommande ORDER BY numero');
        $stmt->execute();
        return $stmt->fetchAll();
    }

    public function getTableCommandeById($id)
    {
        $stmt = $this->db->prepare('SELECT * FROM tableCommande WHERE id = :id');
        $stmt->execute([':id' => $id]);
        return $stmt->fetch();
    }

    public function createTableCommande($numero)
    {
        $stmt = $this->db->prepare('INSERT INTO tableCommande (numero) VALUES (:numero)');
        return $stmt->execute([':numero' => $numero]);
    }

    public function updateTableCommande($id, $numero)
    {
        $stmt = $this->db->prepare('UPDATE tableCommande SET numero = :numero WHERE id = :id');
        return $stmt->execute([':id' => $id, ':numero' => $numero]);
    }

    public function deleteTableCommande($id)
    {
        $stmt = $this->db->prepare('DELETE FROM tableCommande WHERE id = :id');
        return $stmt->execute([':id' => $id]);
    }
}
