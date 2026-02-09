<?php
// Connexion à la base de données
include('db_connection.php');

header('Content-Type: application/json'); // Définir le type de réponse JSON

if (isset($_POST['nom_formation']) && isset($_POST['id_service'])) {
    $nom_formation = mysqli_real_escape_string($conn, $_POST['nom_formation']);
    $id_service = (int)$_POST['id_service'];

    // Insérer la formation et récupérer l'ID
    $query = "INSERT INTO formation (nom_formation, id_service) VALUES ('$nom_formation', '$id_service')";
    
    if (mysqli_query($conn, $query)) {
        $id_formation = mysqli_insert_id($conn); // Récupération de l'ID de la nouvelle formation
        echo json_encode(["id" => $id_formation, "nom_formation" => $nom_formation]);
    } else {
        http_response_code(500);
        echo json_encode(["error" => "Erreur lors de l'ajout de la formation"]);
    }
} else {
    http_response_code(400);                         
    echo json_encode(["error" => "Données invalides"]);
}
?>
