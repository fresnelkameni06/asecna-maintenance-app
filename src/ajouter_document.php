<?php
// Démarrer la session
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
if (!isset($_POST['employee_id']) || empty($_POST['employee_id']) ||
    !isset($_POST['document_name']) || empty($_POST['document_name']) ||
    !isset($_POST['delivery_date']) || empty($_POST['delivery_date']) ||
    !isset($_POST['expiry_date']) || empty($_POST['expiry_date']) ||
    !isset($_FILES['document_file']) || $_FILES['document_file']['error'] !== UPLOAD_ERR_OK) {
    
    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'message' => 'Données du formulaire incomplètes ou fichier non fourni']);
    exit();
}

$employeeId = $_POST['employee_id'];
$documentName = $_POST['document_name'];
$deliveryDate = $_POST['delivery_date'];
$expiryDate = $_POST['expiry_date'];
$file = $_FILES['document_file'];

// Vérifier la date d'expiration
$today = new DateTime();
$expDate = new DateTime($expiryDate);
if ($expDate < $today) {
    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'message' => 'La date d\'expiration ne peut pas être dans le passé']);
    exit();
}

// Dossier de stockage des documents
$uploadDir = 'uploads/documents/';
if (!is_dir($uploadDir)) {
    mkdir($uploadDir, 0755, true);
}

// Générer un nom de fichier unique
$fileExt = pathinfo($file['name'], PATHINFO_EXTENSION);
$uniqueName = uniqid('doc_') . '.' . $fileExt;
$uploadPath = $uploadDir . $uniqueName;

// Déplacer le fichier téléchargé
if (!move_uploaded_file($file['tmp_name'], $uploadPath)) {
    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'message' => 'Erreur lors du téléchargement du fichier']);
    exit();
}

try {
    // Insérer le document dans la base de données
    $query = "INSERT INTO DOCUMENT (nom_doc, chemin, date_delivrance, date_expiration, date_upload, id_empl) 
              VALUES (:nom_doc, :chemin, :date_delivrance, :date_expiration, NOW(), :id_empl)";
    
    $stmt = $conn->prepare($query);
    $stmt->bindParam(':nom_doc', $documentName);
    $stmt->bindParam(':chemin', $uploadPath);
    $stmt->bindParam(':date_delivrance', $deliveryDate);
    $stmt->bindParam(':date_expiration', $expiryDate);
    $stmt->bindParam(':id_empl', $employeeId);
    
    $stmt->execute();
    $documentId = $conn->lastInsertId();
    
    // Vérifier si le document expire dans un an ou moins
    $oneYearLater = (new DateTime())->modify('+1 year');
    if ($expDate <= $oneYearLater) {
        // Récupérer les informations de l'employé
        $query = "SELECT nom_empl, prenom_empl FROM EMPLOYE WHERE id_empl = :id_empl";
        $stmt = $conn->prepare($query);
        $stmt->bindParam(':id_empl', $employeeId);
        $stmt->execute();
        $employe = $stmt->fetch();
        
        // Créer un message de notification
        $message = "Le document \"" . $documentName . "\" de " . $employe['prenom_empl'] . " " . $employe['nom_empl'] . " expire dans moins d'un an (" . date('d/m/Y', strtotime($expiryDate)) . ").";
        
        // Insérer la notification
        $query = "INSERT INTO NOTIFICATION (message, date_creation, est_lu, type_notif, id_doc, id_empl) 
                  VALUES (:message, NOW(), 0, 'expiration', :id_doc, :id_empl)";
        
        $stmt = $conn->prepare($query);
        $stmt->bindParam(':message', $message);
        $stmt->bindParam(':id_doc', $documentId);
        $stmt->bindParam(':id_empl', $employeeId);
        
        $stmt->execute();
    }
    
    header('Content-Type: application/json');
    echo json_encode(['success' => true, 'message' => 'Document ajouté avec succès', 'document_id' => $documentId]);
    
} catch (PDOException $e) {
    // En cas d'erreur, supprimer le fichier uploadé
    if (file_exists($uploadPath)) {
        unlink($uploadPath);
    }
    
    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'message' => 'Erreur lors de l\'ajout du document: ' . $e->getMessage()]);
}
?>