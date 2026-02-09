<?php
session_start();

// Vérifier si l'utilisateur est connecté
if(!isset($_SESSION['id_empl'])) {
    echo json_encode(['success' => false, 'message' => 'Non autorisé']);
    exit();
}

// Vérifier si l'ID du message est fourni
if(!isset($_POST['message_id']) || empty($_POST['message_id'])) {
    echo json_encode(['success' => false, 'message' => 'ID de message non spécifié']);
    exit();
}

// Inclure le fichier de connexion à la base de données
require_once 'config/db_connect.php';

$messageId = $_POST['message_id'];
$userId = $_SESSION['id_empl'];

try {
    // Vérifier que le message appartient à l'utilisateur
    $query = "SELECT id_message FROM MESSAGE 
              WHERE id_message = :id_message 
              AND id_empl_destinataire = :id_empl";
    $stmt = $conn->prepare($query);
    $stmt->bindParam(':id_message', $messageId);
    $stmt->bindParam(':id_empl', $userId);
    $stmt->execute();
    
    if($stmt->rowCount() > 0) {
        // Marquer le message comme lu
        $query = "UPDATE MESSAGE 
                  SET est_lu = 1 
                  WHERE id_message = :id_message";
        $stmt = $conn->prepare($query);
        $stmt->bindParam(':id_message', $messageId);
        $stmt->execute();
        
        echo json_encode(['success' => true]);
    } else {
        echo json_encode(['success' => false, 'message' => 'Message non trouvé ou vous n\'êtes pas autorisé à y accéder']);
    }
} catch(PDOException $e) {
    echo json_encode(['success' => false, 'message' => 'Erreur de base de données: ' . $e->getMessage()]);
}
?>