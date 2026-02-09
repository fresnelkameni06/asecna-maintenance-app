<?php
header("Content-Type: application/json");

try {
    $conn = new PDO("mysql:host=localhost;dbname=gestion_qualifs", "root", "");
    $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    if ($_SERVER["REQUEST_METHOD"] === "POST") {
        $stmt = $conn->prepare("UPDATE EMPLOYE SET nom_empl=?, prenom_empl=?, fonction_empl=?, nationalité=?, genre_empl=?, date_naissance=?, date_recrutement=?, grade=?,id_ville=?, id_service=? WHERE id_empl=?");
        $stmt->execute([
            $_POST["nom_empl"], $_POST["prenom_empl"], $_POST["fonction_empl"], $_POST["nationalité"],
            $_POST["genre_empl"], $_POST["date_naissance"], $_POST["date_recrutement"], $_POST["grade"],
            $_POST["id_ville"], $_POST["id_service"], $_POST["id_empl"]
        ]);

        echo json_encode(["success" => true]);
    }
} catch (Exception $e) {
    echo json_encode(["success" => false, "message" => $e->getMessage()]);
}
?>