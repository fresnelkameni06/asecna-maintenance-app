<?php
// user_send_message.php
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
if (!isset($_POST['message_content']) || empty($_POST['message_content'])) {
    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'message' => 'Le contenu du message est requis']);
    exit();
}

$messageContent = $_POST['message_content'];
$notificationId = isset($_POST['notification_id']) ? $_POST['notification_id'] : null;

// ID de l'expéditeur (utilisateur actuel)
$expediteurId = $_SESSION['id_empl'];

try {
    // Si c'est une réponse à une notification, récupérer l'administrateur qui l'a créée
    if ($notificationId) {
        // Rechercher un message précédent lié à cette notification
        $query = "SELECT m.id_empl_expediteur 
                  FROM MESSAGE m 
                  JOIN MESSAGE_NOTIFICATION mn ON m.id_message = mn.id_message
                  WHERE mn.id_notif = :id_notif 
                  AND m.id_empl_destinataire = :id_empl
                  ORDER BY m.date_envoi DESC
                  LIMIT 1";
        $stmt = $conn->prepare($query);
        $stmt->bindParam(':id_notif', $notificationId);
        $stmt->bindParam(':id_empl', $expediteurId);
        $stmt->execute();
        $prevMessage = $stmt->fetch();
        
        if ($prevMessage) {
            $destinataireId = $prevMessage['id_empl_expediteur'];
        } else {
            // Si pas de message précédent, envoyer à un administrateur par défaut
            // Pour simplifier, on suppose que l'ID 1 est un administrateur
            $destinataireId = 1;
        }
        
        // Ajouter la référence à la notification dans le message
        $messageContent .= "\n\n[En réponse à la notification #" . $notificationId . "]";
    } else {
        header('Content-Type: application/json');
        echo json_encode(['success' => false, 'message' => 'Destinataire non spécifié']);
        exit();
    }
    
    // Insérer le message dans la base de données
    $conn->beginTransaction();
    
    $query = "INSERT INTO MESSAGE (contenu, date_envoi, est_lu, id_empl_expediteur, id_empl_destinataire) 
              VALUES (:contenu, NOW(), 0, :id_empl_expediteur, :id_empl_destinataire)";
    
    $stmt = $conn->prepare($query);
    $stmt->bindParam(':contenu', $messageContent);
    $stmt->bindParam(':id_empl_expediteur', $expediteurId);
    $stmt->bindParam(':id_empl_destinataire', $destinataireId);
    
    $stmt->execute();
    $messageId = $conn->lastInsertId();
    
    // Si c'est une réponse à une notification, enregistrer la relation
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
        
        $query = "INSERT INTO MESSAGE_NOTIFICATION (id_message, id_notif) VALUES (:id_message, :id_notif)";
        $stmt = $conn->prepare($query);
        $stmt->bindParam(':id_message', $messageId);
        $stmt->bindParam(':id_notif', $notificationId);
        $stmt->execute();
    }
    
    $conn->commit();
    
    header('Content-Type: application/json');
    echo json_encode(['success' => true, 'message' => 'Message envoyé avec succès']);
    
} catch (PDOException $e) {
    if ($conn->inTransaction()) {
        $conn->rollBack();
    }
    
    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'message' => 'Erreur lors de l\'envoi du message: ' . $e->getMessage()]);
}
?>