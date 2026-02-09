<?php
// get_notification_count.php

// Si ce fichier est appelé directement, vérifier que l'utilisateur est connecté
if (basename($_SERVER['SCRIPT_NAME']) == basename(__FILE__)) {
    session_start();
    
    if(!isset($_SESSION['id_empl'])) {
        header('Content-Type: application/json');
        echo json_encode(['error' => 'Utilisateur non connecté']);
        exit();
    }
}

// Si la variable $conn n'existe pas, inclure le fichier de connexion
if (!isset($conn)) {
    require_once 'config/db_connect.php';
}

// Si la variable $userId n'existe pas, la récupérer de la session
if (!isset($userId)) {
    $userId = $_SESSION['id_empl'];
}

// Compter le nombre de notifications non lues
$query = "SELECT COUNT(*) AS nb_notifications FROM NOTIFICATION 
          WHERE id_empl = :id_empl AND est_lu = 0";
$stmt = $conn->prepare($query);
$stmt->bindParam(':id_empl', $userId);
$stmt->execute();
$result = $stmt->fetch();
$nbNotifications = $result['nb_notifications'];

// Compter les messages non lus
$query = "SELECT COUNT(*) AS nb_messages FROM MESSAGE 
          WHERE id_empl_destinataire = :id_empl AND est_lu = 0";
$stmt = $conn->prepare($query);
$stmt->bindParam(':id_empl', $userId);
$stmt->execute();
$result = $stmt->fetch();
$nbMessages = $result['nb_messages'];

// Nombre total de notifications
$totalNotifications = $nbNotifications + $nbMessages;

// Si ce fichier est appelé directement, retourner les données au format JSON
if (basename($_SERVER['SCRIPT_NAME']) == basename(__FILE__)) {
    header('Content-Type: application/json');
    echo json_encode([
        'notifications' => $nbNotifications,
        'messages' => $nbMessages,
        'total' => $totalNotifications
    ]);
}
?>