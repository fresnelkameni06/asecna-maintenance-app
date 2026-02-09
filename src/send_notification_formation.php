<?php
// Assurez-vous que la session est démarrée
session_start();

// Vérifier si l'utilisateur est connecté
if(!isset($_SESSION['id_empl'])) {
    header("Content-Type: application/json");
    echo json_encode(['success' => false, 'message' => 'Utilisateur non connecté']);
    exit();
}

// Inclure le fichier de connexion à la base de données
require_once 'config/db_connect.php';

// Vérifier si tous les paramètres nécessaires sont présents
if(empty($_POST['employee_id']) || empty($_POST['formation_id']) || 
   empty($_POST['date_debut']) || empty($_POST['date_deroulement']) || 
   empty($_POST['lieu'])) {
    header("Content-Type: application/json");
    echo json_encode(['success' => false, 'message' => 'Paramètres manquants']);
    exit();
}

// Récupérer les paramètres
$employeeId = $_POST['employee_id'];
$formationId = $_POST['formation_id'];
$dateDebut = $_POST['date_debut'];
$dateDeroulement = $_POST['date_deroulement'];
$lieu = $_POST['lieu'];
$message = !empty($_POST['message']) ? $_POST['message'] : null;

try {
    // Commencer une transaction
    $conn->beginTransaction();
    
    // 1. Mettre à jour la LIGNE_FORMATION avec les nouvelles informations
    $query = "SELECT * FROM LIGNE_FORMATION 
              WHERE id_empl = :employee_id AND id_formation = :formation_id";
    $stmt = $conn->prepare($query);
    $stmt->bindParam(':employee_id', $employeeId);
    $stmt->bindParam(':formation_id', $formationId);
    $stmt->execute();
    
    if ($stmt->rowCount() > 0) {
        // Mise à jour d'une formation existante
        $query = "UPDATE LIGNE_FORMATION 
                  SET date_debut = :date_debut, 
                      date_deroulement = :date_deroulement, 
                      lieu = :lieu, 
                      statut = 'en cours' 
                  WHERE id_empl = :employee_id AND id_formation = :formation_id";
        $stmt = $conn->prepare($query);
    } else {
        // Insertion d'une nouvelle formation
        $query = "INSERT INTO LIGNE_FORMATION (id_empl, id_formation, date_debut, date_deroulement, lieu, statut) 
                  VALUES (:employee_id, :formation_id, :date_debut, :date_deroulement, :lieu, 'en cours')";
        $stmt = $conn->prepare($query);
    }
    
    $stmt->bindParam(':employee_id', $employeeId);
    $stmt->bindParam(':formation_id', $formationId);
    $stmt->bindParam(':date_debut', $dateDebut);
    $stmt->bindParam(':date_deroulement', $dateDeroulement);
    $stmt->bindParam(':lieu', $lieu);
    $stmt->execute();
    
    // 2. Récupérer le nom de la formation pour le message de notification
    $query = "SELECT nom_formation FROM FORMATION WHERE id_formation = :formation_id";
    $stmt = $conn->prepare($query);
    $stmt->bindParam(':formation_id', $formationId);
    $stmt->execute();
    $formationRow = $stmt->fetch();
    $nomFormation = $formationRow['nom_formation'];
    
    // 3. Créer le message de notification s'il n'est pas fourni
    if (empty($message)) {
        // Formater les dates pour l'affichage
        $formattedDateDebut = date('d/m/Y', strtotime($dateDebut));
        $formattedDateFin = date('d/m/Y', strtotime($dateDeroulement));
        
        $message = "Vous êtes inscrit(e) à la formation \"$nomFormation\" qui se déroulera du $formattedDateDebut au $formattedDateFin à $lieu.";
    }
    
    // 4. Insérer une notification pour l'employé
    $query = "INSERT INTO NOTIFICATION (message, date_creation, est_lu, type_notif, id_empl) 
              VALUES (:message, NOW(), 0, 'formation', :employee_id)";
    $stmt = $conn->prepare($query);
    $stmt->bindParam(':message', $message);
    $stmt->bindParam(':employee_id', $employeeId);
    $stmt->execute();
    
    // 5. Récupérer l'ID de la notification
    $notificationId = $conn->lastInsertId();
    
    // 6. Créer le lien entre la notification et un message si nécessaire
    // Envoyer un message à l'employé
    $query = "INSERT INTO MESSAGE (contenu, date_envoi, est_lu, id_empl_expediteur, id_empl_destinataire) 
              VALUES (:contenu, NOW(), 0, :admin_id, :employee_id)";
    $stmt = $conn->prepare($query);
    $stmt->bindParam(':contenu', $message);
    $stmt->bindParam(':admin_id', $_SESSION['id_empl']);
    $stmt->bindParam(':employee_id', $employeeId);
    $stmt->execute();
    
    // Récupérer l'ID du message
    $messageId = $conn->lastInsertId();
    
    // Lier le message à la notification
    $query = "INSERT INTO MESSAGE_NOTIFICATION (id_message, id_notif) 
              VALUES (:message_id, :notification_id)";
    $stmt = $conn->prepare($query);
    $stmt->bindParam(':message_id', $messageId);
    $stmt->bindParam(':notification_id', $notificationId);
    $stmt->execute();
    
    // Valider la transaction
    $conn->commit();
    
    // Retourner un succès
    header("Content-Type: application/json");
    echo json_encode(['success' => true, 'message' => 'Notification envoyée avec succès']);
    
} catch (PDOException $e) {
    // En cas d'erreur, annuler la transaction
    $conn->rollBack();
    
    header("Content-Type: application/json");
    echo json_encode(['success' => false, 'message' => 'Erreur: ' . $e->getMessage()]);
    exit();
}
?>