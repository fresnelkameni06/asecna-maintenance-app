

<?php
// Définir l'en-tête pour JSON
header('Content-Type: application/json');

// Connexion à la base de données
try {
    $conn = new PDO('mysql:host=localhost;dbname=gestion_qualifs', 'root', '');
    $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    // Récupérer les villes
    $stmt = $conn->query("SELECT id_service, nom_service FROM service");
    $services = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Retourner les données au format JSON
    echo json_encode($services);
} catch (PDOException $e) {
    echo json_encode(['status' => 'error', 'message' => $e->getMessage()]);
}
?>
