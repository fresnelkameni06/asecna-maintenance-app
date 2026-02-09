<?php
// Ce script doit être exécuté quotidiennement via un cron job

// Connexion à la base de données
require_once 'config/db_connect.php';

// Date actuelle
$today = date('Y-m-d');

try {
    // 1. Mettre à jour les formations dont la date de fin est arrivée
    $query = "UPDATE LIGNE_FORMATION 
              SET statut = 'en attente' 
              WHERE statut = 'en cours' 
              AND date_deroulement <= :today";
    $stmt = $conn->prepare($query);
    $stmt->bindParam(':today', $today);
    $stmt->execute();
    
    $affected_rows = $stmt->rowCount();
    echo "Formations mises à jour: $affected_rows\n";
    
    // 2. Générer des notifications pour ces formations
    $query = "SELECT lf.id_empl, e.nom_empl, e.prenom_empl, f.nom_formation
              FROM LIGNE_FORMATION lf
              JOIN EMPLOYE e ON lf.id_empl = e.id_empl
              JOIN FORMATION f ON lf.id_formation = f.id_formation
              WHERE lf.statut = 'en attente' 
              AND lf.date_deroulement = :today";
    $stmt = $conn->prepare($query);
    $stmt->bindParam(':today', $today);
    $stmt->execute();
    $formations = $stmt->fetchAll();
    
    $date_now = date('Y-m-d H:i:s');
    $notifications_sent = 0;
    
    foreach ($formations as $formation) {
        $message = "La formation \"{$formation['nom_formation']}\" est terminée. Veuillez procéder à la validation.";
        
        $query = "INSERT INTO NOTIFICATION (message, date_creation, est_lu, type_notif, id_empl)
                  VALUES (:message, :date_creation, 0, 'formation_terminee', :id_empl)";
        $stmt = $conn->prepare($query);
        $stmt->bindParam(':message', $message);
        $stmt->bindParam(':date_creation', $date_now);
        $stmt->bindParam(':id_empl', $formation['id_empl']);
        $stmt->execute();
        
        $notifications_sent++;
    }
    
    echo "Notifications envoyées: $notifications_sent\n";
    
} catch (PDOException $e) {
    echo "Erreur: " . $e->getMessage() . "\n";
}
?>