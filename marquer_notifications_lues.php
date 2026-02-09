<?php
// Démarrer la session
session_start();

// Vérifier si l'utilisateur est connecté
if (!isset($_SESSION['id_empl'])) {
    header('Location: page_connexion.php');
    exit();
}

// Inclure le fichier de connexion à la base de données
require_once 'config/db_connect.php';

try {
    // Marquer toutes les notifications comme lues
    $query = "UPDATE NOTIFICATION SET est_lu = 1";
    $stmt = $conn->prepare($query);
    $stmt->execute();
    
    // Rediriger vers la page précédente
    header('Location: ' . $_SERVER['HTTP_REFERER']);
    
} catch (PDOException $e) {
    die('Erreur: ' . $e->getMessage());
}
?>