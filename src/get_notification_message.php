<?php
// Démarrer la session
session_start();

// Vérifier si l'utilisateur est connecté
if (!isset($_SESSION['id_empl'])) {
    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'message' => 'Utilisateur non connecté']);
    exit();
}

// Vérifier si l'ID de la notification est fourni
if (!isset($_GET['notification_id']) || empty($_GET['notification_id'])) {
    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'message' => 'ID de notification non fourni']);
    exit();
}

// Inclure le fichier de connexion à la base de données
require_once 'config/db_connect.php';

$notificationId = $_GET['notification_id'];

try {
    // Récupérer la notification
    $query = "SELECT n.*, d.nom_doc, d.date_expiration, e.prenom_empl, e.nom_empl 
              FROM NOTIFICATION n
              LEFT JOIN DOCUMENT d ON n.id_doc = d.id_doc
              LEFT JOIN EMPLOYE e ON n.id_empl = e.id_empl
              WHERE n.id_notif = :id_notif";
    $stmt = $conn->prepare($query);
    $stmt->bindParam(':id_notif', $notificationId);
    $stmt->execute();
    $notif = $stmt->fetch();
    
    if (!$notif) {
        header('Content-Type: application/json');
        echo json_encode(['success' => false, 'message' => 'Notification non trouvée']);
        exit();
    }
    
    // Construire un message par défaut en fonction du type de notification
    $defaultMessage = '';
    
    if ($notif['type_notif'] === 'expiration' && $notif['nom_doc'] && $notif['date_expiration']) {
        $defaultMessage = "Bonjour,\n\n";
        $defaultMessage .= "Nous vous informons que votre document \"" . $notif['nom_doc'] . "\" expire le " . date('d/m/Y', strtotime($notif['date_expiration'])) . ".\n\n";
        $defaultMessage .= "Veuillez procéder à son renouvellement dans les meilleurs délais.\n\n";
        $defaultMessage .= "Cordialement,\nLe service des ressources humaines";
    }
    
    header('Content-Type: application/json');
    echo json_encode([
        'success' => true, 
        'message' => $defaultMessage
    ]);
    
} catch (PDOException $e) {
    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'message' => 'Erreur: ' . $e->getMessage()]);
}
?>