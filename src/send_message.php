<?php
// Démarrer la session
session_start();

// Vérifier si l'utilisateur est connecté
if(!isset($_SESSION['id_empl'])) {
    echo json_encode(['success' => false, 'message' => 'Utilisateur non connecté']);
    exit;
}

// Vérifier les données reçues
if (!isset($_POST['recipient_id']) || !isset($_POST['message']) || empty($_POST['message'])) {
    echo json_encode(['success' => false, 'message' => 'Données incomplètes']);
    exit;
}

$sender_id = $_SESSION['id_empl'];
$recipient_id = $_POST['recipient_id'];
$message = trim($_POST['message']);

// Inclure le fichier de connexion à la base de données
require_once 'config/db_connect.php';

try {
    // Insérer le message dans la base de données
    $query = "INSERT INTO MESSAGE (contenu, date_envoi, est_lu, id_empl_expediteur, id_empl_destinataire) 
              VALUES (:contenu, NOW(), 0, :expediteur, :destinataire)";
    $stmt = $conn->prepare($query);
    $stmt->bindParam(':contenu', $message);
    $stmt->bindParam(':expediteur', $sender_id);
    $stmt->bindParam(':destinataire', $recipient_id);
    $stmt->execute();
    
    $message_id = $conn->lastInsertId();
    
    echo json_encode(['success' => true, 'message_id' => $message_id]);
} catch (PDOException $e) {
    echo json_encode(['success' => false, 'message' => 'Erreur: ' . $e->getMessage()]);
}
?>