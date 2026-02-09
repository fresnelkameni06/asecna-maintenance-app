<?php
session_start();

// Vérifier si l'utilisateur est connecté
if(!isset($_SESSION['id_empl'])) {
    echo json_encode(['success' => false, 'message' => 'Utilisateur non connecté']);
    exit();
}

// Inclure le fichier de connexion à la base de données
require_once 'config/db_connect.php';

// Vérifier et créer des notifications pour les documents expirant bientôt
function verifierDocumentsExpiration($conn, $idEmpl) {
    // Documents déjà expirés
    $query = "SELECT d.id_doc, d.nom_doc, d.id_empl, d.date_expiration, 
              CONCAT(e.prenom_empl, ' ', e.nom_empl) as nom_complet
              FROM DOCUMENT d
              JOIN EMPLOYE e ON d.id_empl = e.id_empl
              WHERE d.date_expiration < CURDATE()
              AND NOT EXISTS (
                SELECT 1 FROM NOTIFICATION n
                WHERE n.id_doc = d.id_doc
                AND n.type_notif = 'expiration'
                AND n.message LIKE '%expiré%'
              )";
    $stmt = $conn->prepare($query);
    $stmt->execute();
    $documentsExpires = $stmt->fetchAll();
    
    $count = 0;
    
    foreach($documentsExpires as $doc) {
        // Créer une notification pour le document expiré
        $message = "Le document \"" . $doc['nom_doc'] . "\" de " . $doc['nom_complet'] . " a expiré le " . date('d/m/Y', strtotime($doc['date_expiration'])) . ".";
        
        $insertQuery = "INSERT INTO NOTIFICATION (id_empl, id_doc, message, type_notif, date_creation, est_lu) 
                        VALUES (:id_empl, :id_doc, :message, 'expiration', NOW(), 0)";
        $insertStmt = $conn->prepare($insertQuery);
        $insertStmt->bindParam(':id_empl', $idEmpl);
        $insertStmt->bindParam(':id_doc', $doc['id_doc']);
        $insertStmt->bindParam(':message', $message);
        $insertStmt->execute();
        $count++;
    }
    
    // Documents qui expirent bientôt (dans moins de 30 jours)
    $query = "SELECT d.id_doc, d.nom_doc, d.id_empl, d.date_expiration, 
              CONCAT(e.prenom_empl, ' ', e.nom_empl) as nom_complet,
              DATEDIFF(d.date_expiration, CURDATE()) as jours_restants
              FROM DOCUMENT d
              JOIN EMPLOYE e ON d.id_empl = e.id_empl
              WHERE d.date_expiration > CURDATE()
              AND d.date_expiration <= DATE_ADD(CURDATE(), INTERVAL 30 DAY)
              AND NOT EXISTS (
                SELECT 1 FROM NOTIFICATION n
                WHERE n.id_doc = d.id_doc
                AND n.type_notif = 'expiration'
                AND n.message LIKE '%expire bientôt%'
              )";
    $stmt = $conn->prepare($query);
    $stmt->execute();
    $documentsBientotExpires = $stmt->fetchAll();
    
    foreach($documentsBientotExpires as $doc) {
        // Créer une notification pour le document qui expire bientôt
        $message = "Le document \"" . $doc['nom_doc'] . "\" de " . $doc['nom_complet'] . " expire bientôt le " . date('d/m/Y', strtotime($doc['date_expiration'])) . " (dans " . $doc['jours_restants'] . " jours).";
        
        $insertQuery = "INSERT INTO NOTIFICATION (id_empl, id_doc, message, type_notif, date_creation, est_lu) 
                        VALUES (:id_empl, :id_doc, :message, 'expiration', NOW(), 0)";
        $insertStmt = $conn->prepare($insertQuery);
        $insertStmt->bindParam(':id_empl', $idEmpl);
        $insertStmt->bindParam(':id_doc', $doc['id_doc']);
        $insertStmt->bindParam(':message', $message);
        $insertStmt->execute();
        $count++;
    }
    
    return $count;
}

// Exécuter la vérification
$nbNotificationsCreees = verifierDocumentsExpiration($conn, $_SESSION['id_empl']);

// Renvoyer le résultat
echo json_encode(['success' => true, 'notifications_creees' => $nbNotificationsCreees]);
?>