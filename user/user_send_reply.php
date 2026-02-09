<?php
// user_send_reply.php
session_start();

// Vérifier si l'utilisateur est connecté
if (!isset($_SESSION['id_empl'])) {
    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'message' => 'Utilisateur non connecté']);
    exit();
}

// Vérifier si le formulaire a été soumis
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'message' => 'Méthode non autorisée']);
    exit();
}

// Inclure le fichier de connexion à la base de données
require_once 'config/db_connect.php';

// Vérifier les données du formulaire
if (!isset($_POST['recipient_id']) || empty($_POST['recipient_id']) ||
    !isset($_POST['message_content']) || empty($_POST['message_content'])) {
    
    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'message' => 'Données du formulaire incomplètes']);
    exit();
}

$recipientId = $_POST['recipient_id'];
$messageContent = $_POST['message_content'];

// ID de l'expéditeur (utilisateur actuel)
$expediteurId = $_SESSION['id_empl'];

try {
    // Vérifier si le destinataire est un administrateur
    $query = "SELECT type_compte FROM EMPLOYE WHERE id_empl = :id_empl";
    $stmt = $conn->prepare($query);
    $stmt->bindParam(':id_empl', $recipientId);
    $stmt->execute();
    $recipient = $stmt->fetch();
    
    // Si le destinataire est un administrateur, ajouter un préfixe au message pour l'identifier facilement
    if ($recipient && $recipient['type_compte'] === 'Admin') {
        $messageContent = "[Message à l'administrateur] " . $messageContent;
    }
    
    // Insérer le message dans la base de données
    $query = "INSERT INTO MESSAGE (contenu, date_envoi, est_lu, id_empl_expediteur, id_empl_destinataire) 
              VALUES (:contenu, NOW(), 0, :id_empl_expediteur, :id_empl_destinataire)";
    
    $stmt = $conn->prepare($query);
    $stmt->bindParam(':contenu', $messageContent);
    $stmt->bindParam(':id_empl_expediteur', $expediteurId);
    $stmt->bindParam(':id_empl_destinataire', $recipientId);
    
    $stmt->execute();
    
    header('Content-Type: application/json');
    echo json_encode(['success' => true, 'message' => 'Message envoyé avec succès']);
    
} catch (PDOException $e) {
    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'message' => 'Erreur lors de l\'envoi du message: ' . $e->getMessage()]);
}
?>