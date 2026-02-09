<?php
// Démarrer la session
session_start();

// Vérifier si l'utilisateur est connecté
if (!isset($_SESSION['id_empl'])) {
    echo json_encode(['success' => false, 'message' => 'Utilisateur non connecté']);
    exit();
}

// Vérifier si la requête est une requête POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Méthode de requête invalide']);
    exit();
}

// Vérifier si tous les champs requis sont fournis
if (!isset($_POST['document_id']) || !isset($_POST['document_name']) || 
    !isset($_POST['delivery_date']) || !isset($_POST['expiry_date'])) {
    echo json_encode(['success' => false, 'message' => 'Tous les champs requis ne sont pas fournis']);
    exit();
}

// Récupérer les données du formulaire
$documentId = $_POST['document_id'];
$documentName = trim($_POST['document_name']);
$deliveryDate = $_POST['delivery_date'];
$expiryDate = $_POST['expiry_date'];

// Validation des données
if (empty($documentName)) {
    echo json_encode(['success' => false, 'message' => 'Le nom du document ne peut pas être vide']);
    exit();
}

// Vérifier que la date de délivrance n'est pas dans le futur
if (strtotime($deliveryDate) > time()) {
    echo json_encode(['success' => false, 'message' => 'La date de délivrance ne peut pas être dans le futur']);
    exit();
}

// Inclure le fichier de connexion à la base de données
require_once 'config/db_connect.php';

// Vérifier si le document existe
$query = "SELECT * FROM DOCUMENT WHERE id_doc = :id_doc";
$stmt = $conn->prepare($query);
$stmt->bindParam(':id_doc', $documentId);
$stmt->execute();
$document = $stmt->fetch();

if (!$document) {
    echo json_encode(['success' => false, 'message' => 'Document non trouvé']);
    exit();
}

try {
    // Mettre à jour le document dans la base de données
    $query = "UPDATE DOCUMENT SET nom_doc = :nom_doc, date_delivrance = :date_delivrance, date_expiration = :date_expiration 
              WHERE id_doc = :id_doc";
    $stmt = $conn->prepare($query);
    $stmt->bindParam(':nom_doc', $documentName);
    $stmt->bindParam(':date_delivrance', $deliveryDate);
    $stmt->bindParam(':date_expiration', $expiryDate);
    $stmt->bindParam(':id_doc', $documentId);
    $stmt->execute();
    
    // Vérifier si la mise à jour a été effectuée
    if ($stmt->rowCount() > 0) {
        echo json_encode(['success' => true, 'message' => 'Document modifié avec succès']);
    } else {
        echo json_encode(['success' => true, 'message' => 'Aucune modification n\'a été apportée']);
    }
} catch (PDOException $e) {
    echo json_encode(['success' => false, 'message' => 'Erreur lors de la modification du document: ' . $e->getMessage()]);
}
?>