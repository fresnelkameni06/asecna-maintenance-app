<?php
// Démarrer la session
session_start();

// Vérifier si l'utilisateur est connecté
if(!isset($_SESSION['id_empl'])) {
    header("Location: page_connexion.php");
    exit();
}

// Inclure le fichier de connexion à la base de données
require_once 'config/db_connect.php';

// Initialiser le compteur de notifications créées
$notificationsCreated = 0;

try {
    // 1. Récupérer tous les documents qui arrivent à expiration dans moins d'un an et qui n'ont pas encore généré de notification
    $query = "SELECT d.id_doc, d.nom_doc, d.date_expiration, d.id_empl, 
              e.nom_empl, e.prenom_empl, e.matricule
              FROM DOCUMENT d
              JOIN EMPLOYE e ON d.id_empl = e.id_empl
              WHERE d.date_expiration BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL 1 YEAR)
              AND NOT EXISTS (
                  SELECT 1 FROM NOTIFICATION n 
                  WHERE n.id_doc = d.id_doc 
                  AND n.type_notif = 'expiration_proche'
              )";
    $stmt = $conn->prepare($query);
    $stmt->execute();
    $documentsExpirant = $stmt->fetchAll();
    
    // Créer une notification pour chaque document arrivant à expiration
    foreach ($documentsExpirant as $doc) {
        // Format de la date d'expiration pour l'affichage
        $dateExpiration = date('d/m/Y', strtotime($doc['date_expiration']));
        
        // Message pour l'employé concerné
        $messageEmploye = "Votre document '{$doc['nom_doc']}' arrivera à expiration le {$dateExpiration}. Veuillez prévoir son renouvellement.";
        
        // Créer la notification pour l'employé
        $query = "INSERT INTO NOTIFICATION (message, date_creation, est_lu, type_notif, id_doc, id_empl) 
                  VALUES (:message, NOW(), 0, 'expiration_proche', :id_doc, :id_empl)";
        $stmt = $conn->prepare($query);
        $stmt->bindParam(':message', $messageEmploye);
        $stmt->bindParam(':id_doc', $doc['id_doc']);
        $stmt->bindParam(':id_empl', $doc['id_empl']);
        $stmt->execute();
        $notificationsCreated++;
        
        // Notification pour les admins
        $queryAdmins = "SELECT id_empl FROM EMPLOYE WHERE type_compte = 'Admin'";
        $stmtAdmins = $conn->prepare($queryAdmins);
        $stmtAdmins->execute();
        $admins = $stmtAdmins->fetchAll();
        
        foreach ($admins as $admin) {
            // Éviter de créer une notification en double si l'employé est également admin
            if ($admin['id_empl'] != $doc['id_empl']) {
                // Message pour l'administrateur
                $messageAdmin = "Le document '{$doc['nom_doc']}' de l'employé {$doc['prenom_empl']} {$doc['nom_empl']} (Matricule: {$doc['matricule']}) arrivera à expiration le {$dateExpiration}.";
                
                // Créer la notification pour l'administrateur
                $query = "INSERT INTO NOTIFICATION (message, date_creation, est_lu, type_notif, id_doc, id_empl) 
                          VALUES (:message, NOW(), 0, 'expiration_proche', :id_doc, :id_empl)";
                $stmt = $conn->prepare($query);
                $stmt->bindParam(':message', $messageAdmin);
                $stmt->bindParam(':id_doc', $doc['id_doc']);
                $stmt->bindParam(':id_empl', $admin['id_empl']);
                $stmt->execute();
                $notificationsCreated++;
            }
        }
    }
    
    // 2. Récupérer tous les documents expirés qui n'ont pas encore généré de notification d'expiration
    $query = "SELECT d.id_doc, d.nom_doc, d.date_expiration, d.id_empl, 
              e.nom_empl, e.prenom_empl, e.matricule
              FROM DOCUMENT d
              JOIN EMPLOYE e ON d.id_empl = e.id_empl
              WHERE d.date_expiration < CURDATE()
              AND NOT EXISTS (
                  SELECT 1 FROM NOTIFICATION n 
                  WHERE n.id_doc = d.id_doc 
                  AND n.type_notif = 'expiration'
              )";
    $stmt = $conn->prepare($query);
    $stmt->execute();
    $documentsExpires = $stmt->fetchAll();
    
    // Créer une notification pour chaque document expiré
    foreach ($documentsExpires as $doc) {
        // Format de la date d'expiration pour l'affichage
        $dateExpiration = date('d/m/Y', strtotime($doc['date_expiration']));
        
        // Message pour l'employé concerné
        $messageEmploye = "URGENT: Votre document '{$doc['nom_doc']}' est expiré depuis le {$dateExpiration}. Veuillez le renouveler dès que possible.";
        
        // Créer la notification pour l'employé
        $query = "INSERT INTO NOTIFICATION (message, date_creation, est_lu, type_notif, id_doc, id_empl) 
                  VALUES (:message, NOW(), 0, 'expiration', :id_doc, :id_empl)";
        $stmt = $conn->prepare($query);
        $stmt->bindParam(':message', $messageEmploye);
        $stmt->bindParam(':id_doc', $doc['id_doc']);
        $stmt->bindParam(':id_empl', $doc['id_empl']);
        $stmt->execute();
        $notificationsCreated++;
        
        // Notification pour les admins
        $queryAdmins = "SELECT id_empl FROM EMPLOYE WHERE type_compte = 'Admin'";
        $stmtAdmins = $conn->prepare($queryAdmins);
        $stmtAdmins->execute();
        $admins = $stmtAdmins->fetchAll();
        
        foreach ($admins as $admin) {
            // Éviter de créer une notification en double si l'employé est également admin
            if ($admin['id_empl'] != $doc['id_empl']) {
                // Message pour l'administrateur
                $messageAdmin = "URGENT: Le document '{$doc['nom_doc']}' de l'employé {$doc['prenom_empl']} {$doc['nom_empl']} (Matricule: {$doc['matricule']}) est expiré depuis le {$dateExpiration}.";
                
                // Créer la notification pour l'administrateur
                $query = "INSERT INTO NOTIFICATION (message, date_creation, est_lu, type_notif, id_doc, id_empl) 
                          VALUES (:message, NOW(), 0, 'expiration', :id_doc, :id_empl)";
                $stmt = $conn->prepare($query);
                $stmt->bindParam(':message', $messageAdmin);
                $stmt->bindParam(':id_doc', $doc['id_doc']);
                $stmt->bindParam(':id_empl', $admin['id_empl']);
                $stmt->execute();
                $notificationsCreated++;
            }
        }
    }
    
    // Retourner une réponse JSON positive
    header('Content-Type: application/json');
    echo json_encode([
        'success' => true,
        'notifications_created' => $notificationsCreated,
        'message' => 'Vérification des documents terminée avec succès.'
    ]);
    
} catch (PDOException $e) {
    // En cas d'erreur, retourner une réponse JSON négative
    header('Content-Type: application/json');
    echo json_encode([
        'success' => false,
        'message' => 'Erreur lors de la vérification des documents: ' . $e->getMessage()
    ]);
}
?>