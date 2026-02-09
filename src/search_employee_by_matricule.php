<?php
// Inclure le fichier de connexion à la base de données
require_once 'config/db_connect.php';

// Vérifier si un matricule a été fourni
if (!isset($_GET['matricule']) || empty($_GET['matricule'])) {
    echo json_encode(['success' => false, 'message' => 'Veuillez fournir un matricule']);
    exit;
}

$matricule = $_GET['matricule'];

try {
    // Rechercher les employés correspondant au matricule
    $query = "SELECT id_empl, matricule, nom_empl, prenom_empl 
              FROM EMPLOYE 
              WHERE matricule LIKE :matricule 
              ORDER BY nom_empl, prenom_empl 
              LIMIT 10";
    $stmt = $conn->prepare($query);
    $stmt->bindValue(':matricule', '%' . $matricule . '%');
    $stmt->execute();
    $employees = $stmt->fetchAll();
    
    if (count($employees) > 0) {
        echo json_encode(['success' => true, 'employees' => $employees]);
    } else {
        echo json_encode(['success' => false, 'message' => 'Aucun employé trouvé avec ce matricule']);
    }
} catch (PDOException $e) {
    echo json_encode(['success' => false, 'message' => 'Erreur: ' . $e->getMessage()]);
}
?>