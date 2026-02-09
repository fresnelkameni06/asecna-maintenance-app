<?php
// Démarrer la session
session_start();

// Vérifier si l'utilisateur est connecté
if(!isset($_SESSION['id_empl'])) {
    echo json_encode(['success' => false, 'message' => 'Utilisateur non connecté']);
    exit();
}

// Récupérer l'ID de l'utilisateur connecté (l'expéditeur)
$expediteur_id = $_SESSION['id_empl'];

// Inclure le fichier de connexion à la base de données
require_once 'config/db_connect.php';

// Vérifier si les données nécessaires sont présentes
if(!isset($_POST['formation_id']) || !isset($_POST['employee_ids']) || 
   !isset($_POST['date_debut_formation']) || !isset($_POST['date_fin_formation']) || 
   !isset($_POST['lieu_formation'])) {
    echo json_encode(['success' => false, 'message' => 'Données manquantes']);
    exit();
}

// Récupérer les données du formulaire
$formation_id = $_POST['formation_id'];
$employee_ids = $_POST['employee_ids'];
$date_debut = $_POST['date_debut_formation'];
$date_fin = $_POST['date_fin_formation'];
$lieu_formation = $_POST['lieu_formation'];
$message = isset($_POST['message']) ? $_POST['message'] : '';

// Vérification que la date de fin est postérieure à la date de début
if(strtotime($date_fin) < strtotime($date_debut)) {
    echo json_encode(['success' => false, 'message' => 'La date de fin doit être postérieure à la date de début']);
    exit();
}

// Formater les dates pour l'affichage
$date_debut_formatee = date('d/m/Y', strtotime($date_debut));
$date_fin_formatee = date('d/m/Y', strtotime($date_fin));

// Récupérer le nom de la formation
try {
    $query = "SELECT nom_formation FROM FORMATION WHERE id_formation = :id";
    $stmt = $conn->prepare($query);
    $stmt->bindParam(':id', $formation_id);
    $stmt->execute();
    $formation = $stmt->fetch();
    
    if(!$formation) {
        echo json_encode(['success' => false, 'message' => 'Formation non trouvée']);
        exit();
    }
    
    $nom_formation = $formation['nom_formation'];
} catch(PDOException $e) {
    echo json_encode(['success' => false, 'message' => 'Erreur lors de la récupération de la formation: ' . $e->getMessage()]);
    exit();
}

// Commencer une transaction
$conn->beginTransaction();

try {
    // Compteur de notifications envoyées
    $count = 0;
    
    // Pour chaque employé sélectionné
    foreach($employee_ids as $employee_id) {
        // Ne pas envoyer de message/notification si l'expéditeur et le destinataire sont identiques
        if($employee_id == $expediteur_id) {
            continue; // Passer à l'itération suivante
        }
        
        // 1. Créer le message avec les dates de début et de fin
        $contenu_message = "Vous êtes convié(e) à suivre la formation \"$nom_formation\" qui se déroulera du $date_debut_formatee au $date_fin_formatee à $lieu_formation.";
        if(!empty($message)) {
            $contenu_message .= "\n\nInformations complémentaires: $message";
        }
        
        $query = "INSERT INTO MESSAGE (contenu, date_envoi, est_lu, id_empl_expediteur, id_empl_destinataire) 
                  VALUES (:contenu, NOW(), 0, :expediteur, :destinataire)";
        $stmt = $conn->prepare($query);
        $stmt->bindParam(':contenu', $contenu_message);
        $stmt->bindParam(':expediteur', $expediteur_id);
        $stmt->bindParam(':destinataire', $employee_id);
        $stmt->execute();
        
        $message_id = $conn->lastInsertId();
        
        // 2. Créer la notification pour le destinataire uniquement
        $notification_message = "Vous avez été sélectionné(e) pour la formation \"$nom_formation\" qui se déroulera du $date_debut_formatee au $date_fin_formatee à $lieu_formation.";
        
        $query = "INSERT INTO NOTIFICATION (message, date_creation, est_lu, type_notif, id_empl) 
                  VALUES (:message, NOW(), 0, 'formation', :id_empl)";
        $stmt = $conn->prepare($query);
        $stmt->bindParam(':message', $notification_message);
        $stmt->bindParam(':id_empl', $employee_id);
        $stmt->execute();
        
        $notification_id = $conn->lastInsertId();
        
        // 3. Établir le lien entre message et notification
        $query = "INSERT INTO MESSAGE_NOTIFICATION (id_message, id_notif) 
                  VALUES (:id_message, :id_notif)";
        $stmt = $conn->prepare($query);
        $stmt->bindParam(':id_message', $message_id);
        $stmt->bindParam(':id_notif', $notification_id);
        $stmt->execute();
        
        // 4. Mettre à jour la table LIGNE_FORMATION avec la nouvelle affectation
        $numero_formation = uniqid('FORM-'); // Génère un identifiant unique pour la formation
        
        $query = "INSERT INTO LIGNE_FORMATION (id_empl, id_formation, date_debut, date_deroulement, lieu, numero_formation, statut) 
                  VALUES (:id_empl, :id_formation, :date_debut, :date_deroulement, :lieu, :numero_formation, 'Planifiée')
                  ON DUPLICATE KEY UPDATE 
                  date_debut = VALUES(date_debut),
                  date_deroulement = VALUES(date_deroulement),
                  lieu = VALUES(lieu),
                  numero_formation = VALUES(numero_formation),
                  statut = 'Planifiée'";
        
        $stmt = $conn->prepare($query);
        $stmt->bindParam(':id_empl', $employee_id);
        $stmt->bindParam(':id_formation', $formation_id);
        $stmt->bindParam(':date_debut', $date_debut);
        $stmt->bindParam(':date_deroulement', $date_fin);
        $stmt->bindParam(':lieu', $lieu_formation);
        $stmt->bindParam(':numero_formation', $numero_formation);
        $stmt->execute();
        
        $count++;
    }
    
    // Valider la transaction
    $conn->commit();
    
    echo json_encode(['success' => true, 'count' => $count]);
    
} catch(PDOException $e) {
    // Annuler la transaction en cas d'erreur
    $conn->rollBack();
    echo json_encode(['success' => false, 'message' => 'Erreur: ' . $e->getMessage()]);
}
?>