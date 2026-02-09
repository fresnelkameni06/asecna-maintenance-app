<?php
// user_mark_all_read.php
session_start();

// Vérifier si l'utilisateur est connecté
if (!isset($_SESSION['id_empl'])) {
    header('Location: page_connexion.php');
    exit();
}

// Inclure le fichier de connexion à la base de données
require_once 'config/db_connect.php';

$userId = $_SESSION['id_empl'];

try {
    // Marquer toutes les notifications comme lues
    $query = "UPDATE NOTIFICATION SET est_lu = 1 WHERE id_empl = :id_empl";
    $stmt = $conn->prepare($query);
    $stmt->bindParam(':id_empl', $userId);
    $stmt->execute();
    
    // Marquer tous les messages comme lus
    $query = "UPDATE MESSAGE SET est_lu = 1 WHERE id_empl_destinataire = :id_empl";
    $stmt = $conn->prepare($query);
    $stmt->bindParam(':id_empl', $userId);
    $stmt->execute();
    
    // Rediriger vers la page précédente
    header('Location: ' . $_SERVER['HTTP_REFERER']);
    
} catch (PDOException $e) {
    die('Erreur: ' . $e->getMessage());
}
?>