<?php

include "db_connection.php"; // Connexion à la base de données

function ajouterDonnee($table, $donnees) {
    global $conn;

    // Construction dynamique des colonnes et des valeurs
    $colonnes = implode(", ", array_keys($donnees));
    $placeholders = implode(", ", array_fill(0, count($donnees), "?"));
    $valeurs = array_values($donnees);

    // Préparation de la requête
    $sql = "INSERT INTO $table ($colonnes) VALUES ($placeholders)";
    $stmt = $conn->prepare($sql);

    // Création des types pour bind_param (tout en string pour simplifier)
    $types = str_repeat("s", count($donnees));

    // Liaison des valeurs
    $stmt->bind_param($types, ...$valeurs);

    // Exécution de la requête
    if ($stmt->execute()) {
        return $conn->insert_id; // Retourne l'ID de la nouvelle insertion  
    } else {
        return false; // Erreur  
    }

    $stmt->close();
}

// Vérifier si la requête est en POST
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $donnees = [
        "matricule" => $_POST["matricule"],
        "nom" => $_POST["nom_empl"],
        "prenom" => $_POST["prenom_empl"],
        "fonction" => $_POST["fonction_empl"],
        "nationalite" => $_POST["nationalité"],
        "genre" => $_POST["genre_empl"],
        "date_naissance" => $_POST["date_naissance"],
        "date_recrutement" => $_POST["date_recrutement"],
        "grade" => $_POST["grade"],
        "id_ville" => $_POST["id_ville"],
        "id_service" => $_POST["id_service"]
    ];

    $newId = ajouterDonnee("EMPLOYE", $donnees);

    if ($newId) {
        // Récupération de la dernière donnée insérée
        $result = $conn->query("SELECT * FROM EMPLOYE WHERE matricule = '$newId'");
        $newData = $result->fetch_assoc();
        
        echo json_encode(["success" => true, "data" => $newData]);
    } else {
        echo json_encode(["success" => false]);
    }
}
?>
