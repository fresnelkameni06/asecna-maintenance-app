<?php
// marquer_tous_messages_lus.php
session_start();

// Vérifier si l'utilisateur est connecté
if (!isset($_SESSION['id_empl'])) {
    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'message' => 'Utilisateur non connecté']);
    exit();
}

// Inclure le fichier de connexion à la base de données
require_once 'config/db_connect.php';

try {
    // Pour l'administrateur, marquer tous les messages des utilisateurs comme lus
    if ($_SESSION['type_compte'] === 'Admin') {
        $query = "UPDATE MESSAGE SET est_lu = 1 
                  WHERE id_empl_destinataire = :id_empl 
                  AND id_empl_expediteur IN (SELECT id_empl FROM EMPLOYE WHERE type_compte <> 'Admin')";
    } else {
        // Pour un utilisateur standard, marquer tous ses messages comme lus
        $query = "UPDATE MESSAGE SET est_lu = 1 WHERE id_empl_destinataire = :id_empl";
    }
    
    $stmt = $conn->prepare($query);
    $stmt->bindParam(':id_empl', $_SESSION['id_empl']);
    $stmt->execute();
    
    header('Content-Type: application/json');
    echo json_encode(['success' => true]);
    
} catch (PDOException $e) {
    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'message' => 'Erreur: ' . $e->getMessage()]);
}
?>