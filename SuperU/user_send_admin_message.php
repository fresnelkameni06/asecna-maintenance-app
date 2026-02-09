<?php
// user_send_admin_message.php
session_start();

// Vérifier si l'utilisateur est connecté
if (!isset($_SESSION['id_empl'])) {
    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'message' => 'Utilisateur non connecté']);
    exit();
}

// Vérifier si le formulaire a été soumis
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'message' => 'Méthode non autorisée']);
    exit();
}

// Inclure le fichier de connexion à la base de données
require_once 'config/db_connect.php';

// Vérifier les données du formulaire
if (!isset($_POST['admin_id']) || empty($_POST['admin_id']) ||
    !isset($_POST['message_content']) || empty($_POST['message_content'])) {
    
    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'message' => 'Données du formulaire incomplètes']);
    exit();
}

$adminId = $_POST['admin_id'];
$messageContent = $_POST['message_content'];
$messageSubject = isset($_POST['message_subject']) ? $_POST['message_subject'] : '';
$notificationId = isset($_POST['notification_id']) ? $_POST['notification_id'] : null;

// Si un sujet est spécifié, l'ajouter au début du message
if (!empty($messageSubject)) {
    $messageContent = "Sujet: " . $messageSubject . "\n\n" . $messageContent;
}

// ID de l'expéditeur (utilisateur actuel)
$expediteurId = $_SESSION['id_empl'];

try {
    // Commencer une transaction
    $conn->beginTransaction();
    
    // Vérifier que le destinataire est bien un administrateur
    $query = "SELECT * FROM EMPLOYE WHERE id_empl = :id_empl AND type_compte = 'Admin'";
    $stmt = $conn->prepare($query);
    $stmt->bindParam(':id_empl', $adminId);
    $stmt->execute();
    
    if ($stmt->rowCount() === 0) {
        throw new Exception('Le destinataire n\'est pas un administrateur');
    }
    
    // Insérer le message dans la base de données
    $query = "INSERT INTO MESSAGE (contenu, date_envoi, est_lu, id_empl_expediteur, id_empl_destinataire) 
              VALUES (:contenu, NOW(), 0, :id_empl_expediteur, :id_empl_destinataire)";
    
    $stmt = $conn->prepare($query);
    $stmt->bindParam(':contenu', $messageContent);
    $stmt->bindParam(':id_empl_expediteur', $expediteurId);
    $stmt->bindParam(':id_empl_destinataire', $adminId);
    
    $stmt->execute();
    $messageId = $conn->lastInsertId();
    
    // Si une notification est associée, créer le lien
    if ($notificationId) {
        // Vérifier si la table MESSAGE_NOTIFICATION existe, sinon la créer
        $query = "CREATE TABLE IF NOT EXISTS MESSAGE_NOTIFICATION (
                    id INT AUTO_INCREMENT PRIMARY KEY,
                    id_message INT NOT NULL,
                    id_notif INT NOT NULL,
                    FOREIGN KEY (id_message) REFERENCES MESSAGE(id_message) ON DELETE CASCADE,
                    FOREIGN KEY (id_notif) REFERENCES NOTIFICATION(id_notif) ON DELETE CASCADE
                )";
        $conn->exec($query);
        
        // Insérer le lien message-notification
        $query = "INSERT INTO MESSAGE_NOTIFICATION (id_message, id_notif) VALUES (:id_message, :id_notif)";
        $stmt = $conn->prepare($query);
        $stmt->bindParam(':id_message', $messageId);
        $stmt->bindParam(':id_notif', $notificationId);
        $stmt->execute();
    }
    
    // Valider la transaction
    $conn->commit();
    
    header('Content-Type: application/json');
    echo json_encode(['success' => true, 'message' => 'Message envoyé avec succès à l\'administrateur']);
    
} catch (Exception $e) {
    // Annuler la transaction en cas d'erreur
    if ($conn->inTransaction()) {
        $conn->rollBack();
    }
    
    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'message' => 'Erreur lors de l\'envoi du message: ' . $e->getMessage()]);
}
?>