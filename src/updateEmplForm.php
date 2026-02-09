<?php
session_start();
require_once 'db_connection.php'; // Assurez-vous que ce fichier contient la connexion à la BD

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'update') {
    $id_empl = $_POST['id_empl'];
    $id_formation = $_POST['id_formation'];
    $lieu = $_POST['lieu'];
    $date_deroulement = $_POST['date_deroulement'];
    $numero_formation = $_POST['numero_formation'];
    $statut = $_POST['statut'];
    
    $sql = "UPDATE LIGNE_FORMATION 
            SET lieu = ?, date_deroulement = ?, numero_formation = ?, statut = ? 
            WHERE id_empl = ? AND id_formation = ?";
    
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("ssssis", $lieu, $date_deroulement, $numero_formation, $statut, $id_empl, $id_formation);
    
    if ($stmt->execute()) {
        echo json_encode(['success' => true]);
    } else {
        echo json_encode(['success' => false, 'message' => $conn->error]);
    }
    
    $stmt->close();
} else {
    echo json_encode(['success' => false, 'message' => 'Requête invalide']);
}

$conn->close();
?>