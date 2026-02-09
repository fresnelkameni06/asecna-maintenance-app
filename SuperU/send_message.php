<?php
// send_message.php
session_start();

// Vérifier si l'utilisateur est connecté
if(!isset($_SESSION['id_empl'])) {
    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'message' => 'Utilisateur non connecté']);
    exit();
}

// Vérifier si les données nécessaires sont présentes
if(!isset($_POST['recipient_id']) || !isset($_POST['message']) || empty($_POST['message'])) {
    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'message' => 'Données manquantes']);
    exit();
}

// Inclure le fichier de connexion à la base de données
require_once 'config/db_connect.php';

try {
    // Récupérer les données du formulaire
    $senderId = $_SESSION['id_empl'];
    $recipientId = intval($_POST['recipient_id']);
    $message = trim($_POST['message']);
    
    // Vérifier si le destinataire existe
    $query = "SELECT id_empl FROM EMPLOYE WHERE id_empl = :recipient_id";
    $stmt = $conn->prepare($query);
    $stmt->bindParam(':recipient_id', $recipientId);
    $stmt->execute();
    
    if($stmt->rowCount() == 0) {
        header('Content-Type: application/json');
        echo json_encode(['success' => false, 'message' => 'Destinataire introuvable']);
        exit();
    }
    
    // Insérer le message dans la base de données
    $query = "INSERT INTO MESSAGE (contenu, date_envoi, est_lu, id_empl_expediteur, id_empl_destinataire) 
              VALUES (:contenu, NOW(), 0, :expediteur, :destinataire)";
    $stmt = $conn->prepare($query);
    $stmt->bindParam(':contenu', $message);
    $stmt->bindParam(':expediteur', $senderId);
    $stmt->bindParam(':destinataire', $recipientId);
    $stmt->execute();
    
    // Vérifier si l'insertion a réussi
    if($stmt->rowCount() > 0) {
        header('Content-Type: application/json');
        echo json_encode(['success' => true]);
    } else {
        header('Content-Type: application/json');
        echo json_encode(['success' => false, 'message' => 'Échec de l\'envoi du message']);
    }
} catch(PDOException $e) {
    // Journaliser l'erreur
    error_log('Erreur dans send_message.php: ' . $e->getMessage());
    
    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'message' => 'Erreur de base de données: ' . $e->getMessage()]);
}
?>