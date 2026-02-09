<?php
// Démarrer la session
session_start();

// Vérifier si l'utilisateur est connecté
if (!isset($_SESSION['id_empl'])) {
    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'message' => 'Utilisateur non connecté']);
    exit();
}

// Vérifier si l'ID du document est fourni
if (!isset($_POST['document_id']) || empty($_POST['document_id'])) {
    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'message' => 'ID du document non fourni']);
    exit();
}

// Inclure le fichier de connexion à la base de données
require_once 'config/db_connect.php';

$documentId = $_POST['document_id'];

try {
    // Commencer une transaction
    $conn->beginTransaction();
    
    // Récupérer le chemin du fichier avant de supprimer le document
    $query = "SELECT chemin FROM DOCUMENT WHERE id_doc = :id_doc";
    $stmt = $conn->prepare($query);
    $stmt->bindParam(':id_doc', $documentId);
    $stmt->execute();
    $document = $stmt->fetch();
    
    if (!$document) {
        $conn->rollBack();
        header('Content-Type: application/json');
        echo json_encode(['success' => false, 'message' => 'Document non trouvé']);
        exit();
    }
    
    // Supprimer les notifications liées au document
    $query = "DELETE FROM NOTIFICATION WHERE id_doc = :id_doc";
    $stmt = $conn->prepare($query);
    $stmt->bindParam(':id_doc', $documentId);
    $stmt->execute();
    
    // Supprimer le document de la base de données
    $query = "DELETE FROM DOCUMENT WHERE id_doc = :id_doc";
    $stmt = $conn->prepare($query);
    $stmt->bindParam(':id_doc', $documentId);
    $stmt->execute();
    
    // Valider la transaction
    $conn->commit();
    
    // Supprimer le fichier physique
    if (file_exists($document['chemin'])) {
        unlink($document['chemin']);
    }
    
    header('Content-Type: application/json');
    echo json_encode(['success' => true, 'message' => 'Document supprimé avec succès']);
    
} catch (PDOException $e) {
    // Annuler la transaction en cas d'erreur
    $conn->rollBack();
    
    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'message' => 'Erreur lors de la suppression du document: ' . $e->getMessage()]);
}
?>