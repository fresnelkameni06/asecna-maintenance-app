<?php
// Désactiver l'affichage des erreurs dans la sortie
error_reporting(0);

// Inclure le fichier de connexion à la base de données
require_once 'config/db_connect.php';

// Date actuelle
$currentDate = date('Y-m-d');

try {
    // 1. Mettre à jour le statut des formations dont la date de fin est passée
    $query = "UPDATE LIGNE_FORMATION 
              SET statut = 'en attente' 
              WHERE statut = 'en cours' 
              AND date_deroulement < :current_date";
    $stmt = $conn->prepare($query);
    $stmt->bindParam(':current_date', $currentDate);
    $stmt->execute();
    $updatedCount = $stmt->rowCount();
    
    // 2. Créer des notifications pour les formations qui viennent de se terminer (yesterday)
    $yesterday = date('Y-m-d', strtotime('-1 day'));
    
    $query = "SELECT lf.id_empl, lf.id_formation, f.nom_formation, e.nom_empl, e.prenom_empl, lf.date_deroulement, lf.lieu
              FROM LIGNE_FORMATION lf
              JOIN FORMATION f ON lf.id_formation = f.id_formation 
              JOIN EMPLOYE e ON lf.id_empl = e.id_empl
              WHERE lf.statut = 'en attente' 
              AND lf.date_deroulement = :yesterday
              AND NOT EXISTS (
                  SELECT 1 FROM NOTIFICATION n 
                  WHERE n.id_empl = lf.id_empl 
                  AND n.type_notif = 'fin_formation' 
                  AND n.message LIKE CONCAT('%', f.nom_formation, '%', DATE_FORMAT(lf.date_deroulement, '%d/%m/%Y'), '%')
              )";
    $stmt = $conn->prepare($query);
    $stmt->bindParam(':yesterday', $yesterday);
    $stmt->execute();
    $formations_terminees = $stmt->fetchAll();
    
    $notificationsCreated = 0;
    
    // Récupérer l'ID d'un administrateur (par exemple, le premier admin)
    $query = "SELECT id_empl FROM EMPLOYE WHERE type_compte = 'Admin' LIMIT 1";
    $stmt = $conn->prepare($query);
    $stmt->execute();
    $admin = $stmt->fetch();
    $admin_id = $admin ? $admin['id_empl'] : null;
    
    if ($admin_id) {
        // Créer les notifications pour les formations terminées
        foreach ($formations_terminees as $formation) {
            $date_formattee = date('d/m/Y', strtotime($formation['date_deroulement']));
            $message = "La formation \"{$formation['nom_formation']}\" de {$formation['prenom_empl']} {$formation['nom_empl']} s'est terminée le {$date_formattee}. Veuillez valider cette formation.";
            
            // Notification pour l'administrateur
            $query = "INSERT INTO NOTIFICATION (message, date_creation, est_lu, type_notif, id_empl) 
                      VALUES (:message, NOW(), 0, 'fin_formation', :admin_id)";
            $stmt = $conn->prepare($query);
            $stmt->bindParam(':message', $message);
            $stmt->bindParam(':admin_id', $admin_id);
            $stmt->execute();
            
            // Notification pour l'employé
            $message_employe = "Votre formation \"{$formation['nom_formation']}\" est terminée depuis le {$date_formattee}. Elle est en attente de validation.";
            $query = "INSERT INTO NOTIFICATION (message, date_creation, est_lu, type_notif, id_empl) 
                      VALUES (:message, NOW(), 0, 'fin_formation', :employe_id)";
            $stmt = $conn->prepare($query);
            $stmt->bindParam(':message', $message_employe);
            $stmt->bindParam(':employe_id', $formation['id_empl']);
            $stmt->execute();
            
            $notificationsCreated += 2; // Une pour l'admin, une pour l'employé
        }
    }
    
    // Log les résultats (optionnel)
    $log = "Exécuté le " . date('Y-m-d H:i:s') . "\n";
    $log .= "Formations mises à jour: $updatedCount\n";
    $log .= "Notifications créées: $notificationsCreated\n";
    file_put_contents('logs/cron_formations_'.date('Y-m-d').'.log', $log, FILE_APPEND);
    
    echo "Succès: $updatedCount formations mises à jour, $notificationsCreated notifications créées.";
    
} catch(PDOException $e) {
    // Log l'erreur
    $errorLog = "Erreur le " . date('Y-m-d H:i:s') . ": " . $e->getMessage() . "\n";
    file_put_contents('logs/cron_formations_errors.log', $errorLog, FILE_APPEND);
    
    echo "Erreur: " . $e->getMessage();
}
?>