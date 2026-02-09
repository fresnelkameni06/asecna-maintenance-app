<?php
// Démarrer la session
session_start();

// Vérifier si l'utilisateur est connecté
if(!isset($_SESSION['id_empl'])) {
    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'message' => 'Utilisateur non connecté']);
    exit();
}

// Inclure le fichier de connexion à la base de données
require_once 'config/db_connect.php';

// Vérifier si les données nécessaires sont présentes
if(!isset($_POST['id_empl']) || !isset($_POST['id_formation'])) {
    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'message' => 'Données manquantes']);
    exit();
}

$id_empl = $_POST['id_empl'];
$id_formation = $_POST['id_formation'];

try {
    // Commencer une transaction
    $conn->beginTransaction();
    
    // Récupérer les informations pour créer une notification de suppression
    $query = "SELECT e.nom_empl, e.prenom_empl, f.nom_formation 
              FROM EMPLOYE e 
              JOIN LIGNE_FORMATION lf ON e.id_empl = lf.id_empl 
              JOIN FORMATION f ON lf.id_formation = f.id_formation 
              WHERE lf.id_empl = :id_empl AND lf.id_formation = :id_formation";
    $stmt = $conn->prepare($query);
    $stmt->bindParam(':id_empl', $id_empl);
    $stmt->bindParam(':id_formation', $id_formation);
    $stmt->execute();
    $info = $stmt->fetch();
    
    if ($info) {
        // Créer une notification pour l'administrateur et l'employé
        $message_admin = "La formation \"{$info['nom_formation']}\" pour {$info['prenom_empl']} {$info['nom_empl']} a été supprimée.";
        $message_employe = "Votre formation \"{$info['nom_formation']}\" a été annulée.";
        
        // Notification pour l'administrateur
        $query = "INSERT INTO NOTIFICATION (message, date_creation, est_lu, type_notif, id_empl) 
                  VALUES (:message, NOW(), 0, 'suppression', :admin_id)";
        $stmt = $conn->prepare($query);
        $stmt->bindParam(':message', $message_admin);
        $stmt->bindParam(':admin_id', $_SESSION['id_empl']);
        $stmt->execute();
        
        // Notification pour l'employé
        $query = "INSERT INTO NOTIFICATION (message, date_creation, est_lu, type_notif, id_empl) 
                  VALUES (:message, NOW(), 0, 'suppression', :employe_id)";
        $stmt = $conn->prepare($query);
        $stmt->bindParam(':message', $message_employe);
        $stmt->bindParam(':employe_id', $id_empl);
        $stmt->execute();
    }
    
    // Supprimer l'entrée de LIGNE_FORMATION
    $query = "DELETE FROM LIGNE_FORMATION WHERE id_empl = :id_empl AND id_formation = :id_formation";
    $stmt = $conn->prepare($query);
    $stmt->bindParam(':id_empl', $id_empl);
    $stmt->bindParam(':id_formation', $id_formation);
    $stmt->execute();
    
    // Valider la transaction
    $conn->commit();
    
    header('Content-Type: application/json');
    echo json_encode(['success' => true, 'message' => 'Formation supprimée avec succès']);
    
} catch(PDOException $e) {
    // Annuler la transaction en cas d'erreur
    if ($conn->inTransaction()) {
        $conn->rollBack();
    }
    
    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'message' => 'Erreur: ' . $e->getMessage()]);
}
?>