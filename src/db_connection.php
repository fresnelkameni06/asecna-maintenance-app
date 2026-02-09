<?php
$servername = "localhost"; // Ou l'adresse de votre serveur
$username = "root"; // Votre nom d'utilisateur de base de données
$password = ""; // Votre mot de passe de base de données
$dbname = "gestion_qualifs"; // Le nom de votre base de données

// Créer la connexion
$conn = new mysqli($servername, $username, $password, $dbname);

// Vérifier la connexion
if ($conn->connect_error) {
    die("La connexion a échoué : " . $conn->connect_error);
}
?>
