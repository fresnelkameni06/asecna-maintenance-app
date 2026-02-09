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
if (!isset($_POST['notification_id']) || empty($_POST['notification_id'])) {
    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'message' => 'ID de notification non fourni']);
    exit();
}

// Inclure le fichier de connexion à la base de données
require_once 'config/db_connect.php';

$notificationId = $_POST['notification_id'];

try {
    // Marquer la notification comme lue
    $query = "UPDATE NOTIFICATION SET est_lu = 1 WHERE id_notif = :id_notif";
    $stmt = $conn->prepare($query);
    $stmt->bindParam(':id_notif', $notificationId);
    $stmt->execute();
    
    header('Content-Type: application/json');
    echo json_encode(['success' => true]);
    
} catch (PDOException $e) {
    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'message' => 'Erreur: ' . $e->getMessage()]);
}
?>