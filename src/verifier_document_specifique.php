<?php
// Démarrer la session
session_start();

// Vérifier si l'utilisateur est connecté
if(!isset($_SESSION['id_empl'])) {
    echo json_encode(['success' => false, 'message' => 'Utilisateur non connecté']);
    exit();
}

// Inclure le fichier de connexion à la base de données
require_once 'config/db_connect.php';

// Récupérer l'ID du document à vérifier
$documentId = isset($_GET['document_id']) ? intval($_GET['document_id']) : 0;

if($documentId <= 0) {
    echo json_encode(['success' => false, 'message' => 'ID du document non valide']);
    exit();
}

// Fonction pour vérifier si un document expire dans moins d'un an
function expirationProche($dateExpiration) {
    $aujourdhui = new DateTime();
    $dateExp = new DateTime($dateExpiration);
    $difference = $aujourdhui->diff($dateExp);
    
    // Si la date est déjà passée
    if ($dateExp < $aujourdhui) {
        return 'expiré';
    }
    
    // Si la date est dans moins d'un an
    if ($difference->y < 1) {
        return 'bientôt';
    }
    
    return 'valide';
}

try {
    // Récupérer les informations du document
    $query = "SELECT d.*, e.nom_empl, e.prenom_empl 
              FROM DOCUMENT d 
              JOIN EMPLOYE e ON d.id_empl = e.id_empl 
              WHERE d.id_doc = :document_id";
    $stmt = $conn->prepare($query);
    $stmt->bindParam(':document_id', $documentId);
    $stmt->execute();
    $document = $stmt->fetch();
    
    if(!$document) {
        echo json_encode(['success' => false, 'message' => 'Document non trouvé']);
        exit();
    }
    
    // Vérifier l'expiration du document
    $statutExpiration = expirationProche($document['date_expiration']);
    $notificationCreated = false;
    
    // Créer une notification uniquement si le document expire bientôt ou est expiré
    if($statutExpiration !== 'valide') {
        // Vérifier si une notification similaire existe déjà
        $query = "SELECT COUNT(*) as nb_notifs FROM NOTIFICATION 
                  WHERE id_doc = :document_id AND type_notif LIKE :type_notif";
        $stmt = $conn->prepare($query);
        $stmt->bindParam(':document_id', $documentId);
        $typeNotif = 'document_%'; // Recherche tous les types de notification document_*
        $stmt->bindParam(':type_notif', $typeNotif);
        $stmt->execute();
        $result = $stmt->fetch();
        
        // Si aucune notification n'existe déjà pour ce document
        if($result['nb_notifs'] == 0) {
            // Créer le message approprié
            if($statutExpiration === 'expiré') {
                $message = "Le document \"" . $document['nom_doc'] . "\" est expiré depuis le " . date('d/m/Y', strtotime($document['date_expiration']));
                $typeNotif = 'document_expiré';
            } else {
                $message = "Le document \"" . $document['nom_doc'] . "\" expire le " . date('d/m/Y', strtotime($document['date_expiration']));
                $typeNotif = 'document_expire_bientôt';
            }
            
            // Insérer la notification
            $query = "INSERT INTO NOTIFICATION (message, date_creation, est_lu, type_notif, id_doc, id_empl) 
                      VALUES (:message, NOW(), 0, :type_notif, :id_doc, :id_empl)";
            $stmt = $conn->prepare($query);
            $stmt->bindParam(':message', $message);
            $stmt->bindParam(':type_notif', $typeNotif);
            $stmt->bindParam(':id_doc', $documentId);
            $stmt->bindParam(':id_empl', $_SESSION['id_empl']);
            $stmt->execute();
            
            $notificationCreated = true;
        }
    }
    
    // Retourner le résultat
    echo json_encode([
        'success' => true,
        'notification_created' => $notificationCreated,
        'document_status' => $statutExpiration
    ]);
    
} catch(PDOException $e) {
    echo json_encode([
        'success' => false,
        'message' => 'Erreur de base de données: ' . $e->getMessage()
    ]);
}
?>