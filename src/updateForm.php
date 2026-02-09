<?php
header("Content-Type: application/json");

try {
    $conn = new PDO("mysql:host=localhost;dbname=gestion_qualifs", "root", "");
    $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    if ($_SERVER["REQUEST_METHOD"] === "POST") {
        $stmt = $conn->prepare("UPDATE formation SET nom_formation=?  WHERE id_formation=?");
        $stmt->execute([
            $_POST["nom_formation"], $_POST["id_formation"]
        ]);

        echo json_encode(["success" => true]);
    }
} catch (Exception $e) {
    echo json_encode(["success" => false, "message" => $e->getMessage()]);
}
?>