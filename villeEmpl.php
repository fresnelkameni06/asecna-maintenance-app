<?php
// Connexion à la base de données
$conn = new PDO('mysql:host=localhost;dbname=gestion_qualifs', 'root', '');
$conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

// Récupérer toutes les villes
$villesQuery = "SELECT * FROM VILLE";
$villesStmt = $conn->query($villesQuery);
$villes = $villesStmt->fetchAll(PDO::FETCH_ASSOC);

// Récupérer tous les services
$servicesQuery = "SELECT * FROM SERVICE";
$servicesStmt = $conn->query($servicesQuery);
$services = $servicesStmt->fetchAll(PDO::FETCH_ASSOC);

// Retourner les villes et services en JSON
$response = [
    'villes' => $villes,
    'services' => $services
];

echo json_encode($response);
?>