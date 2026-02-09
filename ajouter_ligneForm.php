<?php
require 'connexion.php'; // Connexion à la base de données

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id_empl = $_POST['id_empl'];
    $id_formation = $_POST['id_formation'];
    $lieu = $_POST['lieu'];
    $date_deroulement = $_POST['date_deroulement'];
    $numero_formation = $_POST['numero_formation'];
    $statut = $_POST['statut'];

    // Vérifier si l'entrée existe déjà
    $checkQuery = "SELECT * FROM LIGNE_FORMATION WHERE id_empl = ? AND id_formation = ?";
    $stmt = $conn->prepare($checkQuery);
    $stmt->bind_param("ii", $id_empl, $id_formation);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows > 0) {
        echo json_encode(["success" => false, "message" => "Formation déjà enregistrée pour cet employé."]);
        exit;
    }

    // Insérer dans la base de données
    $query = "INSERT INTO LIGNE_FORMATION (id_empl, id_formation, lieu, date_deroulement, numero_formation, statut) VALUES (?, ?, ?, ?, ?, ?)";
    $stmt = $conn->prepare($query);
    $stmt->bind_param("iissss", $id_empl, $id_formation, $lieu, $date_deroulement, $numero_formation, $statut);

    if ($stmt->execute()) {
        echo json_encode(["success" => true]);
    } else {
        echo json_encode(["success" => false, "message" => "Erreur lors de l'ajout."]);
    }
}
?>
