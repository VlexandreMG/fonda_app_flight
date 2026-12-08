<?php
namespace app\models;
use PDO;
class Client{
    private $db;
    public function __construct($db){
        $this->db = $db;
    }
    public function getAllClients(){
        $sql = "SELECT * FROM client";
        $stmt = $this->db->prepare($sql);
        $stmt->execute();
        return $stmt->fetchAll();
    }
    public function getClientById($id){
        $sql = "SELECT * FROM client WHERE id = :id";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([':id'=>$id]);
        return $stmt->fetch();
    }
    public function createClient($nom){
        $sql = "INSERT INTO client (nom) VALUES (:nom)";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([':nom'=>$nom]);
        return (int) $this->db->lastInsertId();
    }
}
?>
