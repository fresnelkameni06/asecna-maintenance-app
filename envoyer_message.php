<?php

session_start();

// Vérifier si l'administrateur est connecté
if (!isset($_SESSION['id_empl']) || $_SESSION['type_compte'] !== 'Admin') {
    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'message' => 'Accès non autorisé']);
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
if (!isset($_POST['employee_id']) || empty($_POST['employee_id']) ||
    !isset($_POST['message_content']) || empty($_POST['message_content'])) {
    
    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'message' => 'Données du formulaire incomplètes']);
    exit();
}

$userId = $_POST['employee_id'];
$messageContent = $_POST['message_content'];

// ID de l'expéditeur (administrateur)
$adminId = $_SESSION['id_empl'];

try {
    // Vérifier que le destinataire est bien un utilisateur (non-administrateur)
    $query = "SELECT * FROM EMPLOYE WHERE id_empl = :id_empl AND type_compte <> 'Admin'";
    $stmt = $conn->prepare($query);
    $stmt->bindParam(':id_empl', $userId);
    $stmt->execute();
    
    if ($stmt->rowCount() === 0) {
        throw new Exception('Le destinataire n\'est pas un utilisateur valide');
    }
    
    // Si l'expéditeur est un admin, ajouter un préfixe pour identifier le message
if ($_SESSION['type_compte'] === 'Admin') {
    $messageContent = "[Message de l'administrateur] " . $messageContent;
}
    // Insérer le message dans la base de données
    $query = "INSERT INTO MESSAGE (contenu, date_envoi, est_lu, id_empl_expediteur, id_empl_destinataire) 
              VALUES (:contenu, NOW(), 0, :id_empl_expediteur, :id_empl_destinataire)";
    
    $stmt = $conn->prepare($query);
    $stmt->bindParam(':contenu', $messageContent);
    $stmt->bindParam(':id_empl_expediteur', $adminId);
    $stmt->bindParam(':id_empl_destinataire', $userId);
    
    $stmt->execute();
    
    header('Content-Type: application/json');
    echo json_encode(['success' => true, 'message' => 'Message envoyé avec succès à l\'utilisateur']);
    
} catch (Exception $e) {
    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'message' => 'Erreur lors de l\'envoi du message: ' . $e->getMessage()]);
}
?>