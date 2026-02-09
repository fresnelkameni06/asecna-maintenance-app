<?php
session_start();

// Vérifier si l'utilisateur est connecté
if(!isset($_SESSION['id_empl'])) {
    header("Location: page_connexion.php");
    exit();
}

// Vérifier si l'ID du message est fourni
if(!isset($_GET['id']) || empty($_GET['id'])) {
    header("Location: user_messages.php");
    exit();
}

require_once 'config/db_connect.php';

$userId = $_SESSION['id_empl'];
$messageId = $_GET['id'];

// Marquer le message comme lu automatiquement
$query = "UPDATE MESSAGE 
          SET est_lu = 1 
          WHERE id_message = :id_message 
          AND id_empl_destinataire = :id_empl 
          AND est_lu = 0";
$stmt = $conn->prepare($query);
$stmt->bindParam(':id_message', $messageId);
$stmt->bindParam(':id_empl', $userId);
$stmt->execute();

// Rediriger vers la messagerie
header("Location: user_messages.php");
exit();