<?php
// Démarrer la session
session_start();

// Vérifier si l'utilisateur est connecté
if (!isset($_SESSION['id_empl'])) {
    header('Location: page_connexion.php');
    exit();
}

// Vérifier si l'ID du document est fourni
if (!isset($_GET['id']) || empty($_GET['id'])) {
    die('ID du document non fourni');
}

// Inclure le fichier de connexion à la base de données
require_once 'config/db_connect.php';

$documentId = $_GET['id'];

// Récupérer les informations du document
$query = "SELECT * FROM DOCUMENT WHERE id_doc = :id_doc";
$stmt = $conn->prepare($query);
$stmt->bindParam(':id_doc', $documentId);
$stmt->execute();
$document = $stmt->fetch();

if (!$document) {
    die('Document non trouvé');
}

// Vérifier si le fichier existe
if (!file_exists($document['chemin'])) {
    die('Fichier non trouvé');
}

// Définir les en-têtes pour le téléchargement
header('Content-Description: File Transfer');
header('Content-Type: application/octet-stream');
header('Content-Disposition: attachment; filename="' . basename($document['nom_doc']) . '"');
header('Expires: 0');
header('Cache-Control: must-revalidate');
header('Pragma: public');
header('Content-Length: ' . filesize($document['chemin']));

// Lire le fichier et l'envoyer au client
readfile($document['chemin']);
exit();
?>