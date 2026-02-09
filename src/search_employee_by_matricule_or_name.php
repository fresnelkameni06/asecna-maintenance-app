<?php
session_start();
require_once 'config/db_connect.php';

// Vérifier si l'utilisateur est connecté
if(!isset($_SESSION['id_empl'])) {
    echo json_encode(['success' => false, 'message' => 'Non autorisé']);
    exit();
}

$userId = $_SESSION['id_empl'];
$searchTerm = isset($_GET['search_term']) ? trim($_GET['search_term']) : '';

if(empty($searchTerm)) {
    echo json_encode(['success' => false, 'message' => 'Terme de recherche non spécifié']);
    exit();
}

try {
    // Rechercher les employés par matricule OU nom/prénom
    $query = "SELECT id_empl, matricule, nom_empl, prenom_empl 
              FROM EMPLOYE 
              WHERE id_empl != :id_util
              AND (
                  matricule LIKE :search_term 
                  OR nom_empl LIKE :search_term_like
                  OR prenom_empl LIKE :search_term_like
                  OR CONCAT(prenom_empl, ' ', nom_empl) LIKE :search_term_like
              )
              ORDER BY nom_empl, prenom_empl 
              LIMIT 10";
    
    $stmt = $conn->prepare($query);
    $stmt->bindParam(':id_util', $userId);
    $stmt->bindParam(':search_term', $searchTerm);
    $searchTermLike = '%' . $searchTerm . '%';
    $stmt->bindParam(':search_term_like', $searchTermLike);
    $stmt->execute();
    
    $employees = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo json_encode(['success' => true, 'employees' => $employees]);
} catch(PDOException $e) {
    echo json_encode(['success' => false, 'message' => 'Erreur de base de données: ' . $e->getMessage()]);
}
?>