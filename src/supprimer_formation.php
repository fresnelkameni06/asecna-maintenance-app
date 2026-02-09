<?php
// Démarrer la session
session_start();

// Vérifier si l'utilisateur est connecté
if(!isset($_SESSION['id_empl'])) {
    header("Location: page_connexion.php");
    exit();
}

// Vérifier si les paramètres sont présents
if (!isset($_GET['id_empl']) || !isset($_GET['id_formation'])) {
    $_SESSION['message'] = "Paramètres manquants";
    $_SESSION['message_type'] = "danger";
    header("Location: suivi_formations.php");
    exit();
}

// Récupérer les identifiants
$id_empl = $_GET['id_empl'];
$id_formation = $_GET['id_formation'];

// Connexion à la base de données
require_once 'config/db_connect.php';

try {
    // Supprimer l'entrée de la ligne de formation
    $query = "DELETE FROM LIGNE_FORMATION WHERE id_empl = :id_empl AND id_formation = :id_formation";
    $stmt = $conn->prepare($query);
    $stmt->bindParam(':id_empl', $id_empl);
    $stmt->bindParam(':id_formation', $id_formation);
    $stmt->execute();
    
    $_SESSION['message'] = "Formation supprimée avec succès";
    $_SESSION['message_type'] = "success";
} catch (PDOException $e) {
    $_SESSION['message'] = "Erreur lors de la suppression: " . $e->getMessage();
    $_SESSION['message_type'] = "danger";
}

// Redirection vers la page de suivi
header("Location: suivi_formations.php");
exit();
?>