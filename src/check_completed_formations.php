<?php
// Assurez-vous que la session est démarrée
session_start();

// Inclure le fichier de connexion à la base de données
require_once 'config/db_connect.php';

// Fonction pour envoyer une notification
function sendNotification($conn, $employeeId, $formationId, $message) {
    try {
        // 1. Insérer une notification
        $query = "INSERT INTO NOTIFICATION (message, date_creation, est_lu, type_notif, id_empl) 
                  VALUES (:message, NOW(), 0, 'formation_fin', :employee_id)";
        $stmt = $conn->prepare($query);
        $stmt->bindParam(':message', $message);
        $stmt->bindParam(':employee_id', $employeeId);
        $stmt->execute();
        
        // 2. Récupérer l'ID de la notification
        $notificationId = $conn->lastInsertId();
        
        // 3. Envoyer également une notification à l'administrateur
        $adminIds = getAdminIds($conn);
        foreach ($adminIds as $adminId) {
            $query = "INSERT INTO NOTIFICATION (message, date_creation, est_lu, type_notif, id_empl) 
                      VALUES (:message, NOW(), 0, 'formation_fin_admin', :admin_id)";
            $stmt = $conn->prepare($query);
            $stmt->bindParam(':message', $message);
            $stmt->bindParam(':admin_id', $adminId);
            $stmt->execute();
        }
        
        return true;
    } catch (PDOException $e) {
        error_log('Erreur lors de l\'envoi de notification: ' . $e->getMessage());
        return false;
    }
}

// Fonction pour récupérer les IDs des administrateurs
function getAdminIds($conn) {
    try {
        $query = "SELECT id_empl FROM EMPLOYE WHERE type_compte = 'Admin'";
        $stmt = $conn->prepare($query);
        $stmt->execute();
        
        $adminIds = [];
        while ($row = $stmt->fetch()) {
            $adminIds[] = $row['id_empl'];
        }
        
        return $adminIds;
    } catch (PDOException $e) {
        error_log('Erreur lors de la récupération des administrateurs: ' . $e->getMessage());
        return [];
    }
}

try {
    // 1. Rechercher les formations en cours dont la date de déroulement est passée
    $query = "SELECT lf.id_empl, lf.id_formation, e.nom_empl, e.prenom_empl, f.nom_formation  
              FROM LIGNE_FORMATION lf
              JOIN EMPLOYE e ON lf.id_empl = e.id_empl
              JOIN FORMATION f ON lf.id_formation = f.id_formation
              WHERE lf.statut = 'en cours' 
              AND lf.date_deroulement < CURDATE()";
    $stmt = $conn->prepare($query);
    $stmt->execute();
    
    $updatedCount = 0;
    $formations = $stmt->fetchAll();
    
    // 2. Pour chaque formation trouvée, mettre à jour le statut et envoyer une notification
    foreach ($formations as $formation) {
        // Mettre à jour le statut en "en attente"
        $query = "UPDATE LIGNE_FORMATION 
                  SET statut = 'en attente' 
                  WHERE id_empl = :employee_id 
                  AND id_formation = :formation_id";
        $stmt = $conn->prepare($query);
        $stmt->bindParam(':employee_id', $formation['id_empl']);
        $stmt->bindParam(':formation_id', $formation['id_formation']);
        
        if ($stmt->execute()) {
            // Créer le message de notification
            $nomComplet = $formation['prenom_empl'] . ' ' . $formation['nom_empl'];
            $nomFormation = $formation['nom_formation'];
            
            $messageToEmployee = "Votre formation \"$nomFormation\" est maintenant terminée. La validation de votre formation est en attente.";
            $messageToAdmin = "La formation \"$nomFormation\" de $nomComplet est terminée et en attente de validation.";
            
            // Envoyer une notification à l'employé
            sendNotification($conn, $formation['id_empl'], $formation['id_formation'], $messageToEmployee);
            
            // Envoyer une notification aux administrateurs
            $adminIds = getAdminIds($conn);
            foreach ($adminIds as $adminId) {
                sendNotification($conn, $adminId, $formation['id_formation'], $messageToAdmin);
            }
            
            $updatedCount++;
        }
    }
    
    // 3. Retourner le résultat
    header("Content-Type: application/json");
    echo json_encode([
        'success' => true,
        'updated' => $updatedCount,
        'message' => "$updatedCount formation(s) mise(s) à jour en statut 'en attente'"
    ]);
    
} catch (PDOException $e) {
    header("Content-Type: application/json");
    echo json_encode([
        'success' => false,
        'message' => 'Erreur: ' . $e->getMessage()
    ]);
}
?>