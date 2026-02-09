<?php
// Fichier: verifier_nom_document.php
session_start();

// Vérifier si l'utilisateur est connecté
if(!isset($_SESSION['id_empl'])) {
    echo json_encode(['success' => false, 'message' => 'Utilisateur non connecté']);
    exit();
}

// Inclure le fichier de connexion à la base de données
require_once 'config/db_connect.php';

// Récupérer les paramètres
$documentName = isset($_GET['document_name']) ? trim($_GET['document_name']) : '';
$employeeId = isset($_GET['employee_id']) ? intval($_GET['employee_id']) : 0;
$documentId = isset($_GET['document_id']) ? intval($_GET['document_id']) : 0;

if(empty($documentName) || $employeeId <= 0) {
    echo json_encode(['success' => false, 'message' => 'Paramètres invalides']);
    exit();
}

try {
    // Préparer la requête SQL pour vérifier si un document avec ce nom existe déjà pour cet employé
    $sql = "SELECT COUNT(*) AS count FROM DOCUMENT WHERE nom_doc = :nom_doc AND id_empl = :id_empl";
    
    // Si on modifie un document existant, l'exclure de la vérification
    if($documentId > 0) {
        $sql .= " AND id_doc != :id_doc";
    }
    
    $stmt = $conn->prepare($sql);
    $stmt->bindParam(':nom_doc', $documentName);
    $stmt->bindParam(':id_empl', $employeeId);
    
    if($documentId > 0) {
        $stmt->bindParam(':id_doc', $documentId);
    }
    
    $stmt->execute();
    $result = $stmt->fetch();
    
    if($result['count'] > 0) {
        // Un document avec ce nom existe déjà
        echo json_encode([
            'success' => true,
            'exists' => true,
            'message' => 'Un document avec ce nom existe déjà pour cet employé'
        ]);
    } else {
        // Le nom est disponible
        echo json_encode([
            'success' => true,
            'exists' => false
        ]);
    }
    
} catch(PDOException $e) {
    echo json_encode([
        'success' => false,
        'message' => 'Erreur de base de données: ' . $e->getMessage()
    ]);
}
?>