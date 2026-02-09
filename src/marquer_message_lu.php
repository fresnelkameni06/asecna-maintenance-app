<?php
// marquer_message_lu.php
session_start();

// Vérifier si l'utilisateur est connecté
if (!isset($_SESSION['id_empl'])) {
    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'message' => 'Utilisateur non connecté']);
    exit();
}

// Vérifier si l'ID du message est fourni
if (!isset($_POST['message_id']) || empty($_POST['message_id'])) {
    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'message' => 'ID de message non fourni']);
    exit();
}

// Inclure le fichier de connexion à la base de données
require_once 'config/db_connect.php';

$messageId = $_POST['message_id'];

try {
    // Marquer le message comme lu
    $query = "UPDATE MESSAGE SET est_lu = 1 WHERE id_message = :id_message AND id_empl_destinataire = :id_empl";
    $stmt = $conn->prepare($query);
    $stmt->bindParam(':id_message', $messageId);
    $stmt->bindParam(':id_empl', $_SESSION['id_empl']);
    $stmt->execute();
    
    header('Content-Type: application/json');
    echo json_encode(['success' => true]);
    
} catch (PDOException $e) {
    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'message' => 'Erreur: ' . $e->getMessage()]);
}
?>