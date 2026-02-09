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

// Récupérer les informations du document avec l'ID de l'employé pour vérifier les permissions
$query = "SELECT d.*, e.id_empl 
          FROM DOCUMENT d 
          JOIN EMPLOYE e ON d.id_empl = e.id_empl 
          WHERE d.id_doc = :id_doc";
$stmt = $conn->prepare($query);
$stmt->bindParam(':id_doc', $documentId);
$stmt->execute();
$document = $stmt->fetch();

if (!$document) {
    die('Document non trouvé');
}

// Vérifier les autorisations
if (!isset($_SESSION['type_compte']) || ($_SESSION['type_compte'] !== 'Admin' && $document['id_empl'] != $_SESSION['id_empl'])) {
    die('Vous n\'avez pas les autorisations nécessaires pour télécharger ce document');
}

// Déterminer le chemin absolu du projet
// On remonte de trois niveaux depuis le script actuel (/Projet/App/user/ → /Projet/)
$projectRoot = dirname(dirname(dirname(__FILE__)));

// Construire le chemin complet vers le fichier
$cheminServeur = $projectRoot . '/' . $document['chemin'];

// Si le fichier n'existe pas, essayer d'autres chemins
if (!file_exists($cheminServeur)) {
    // Essayer différentes variantes de chemins
    $alternatives = [
        $document['chemin'], // Tel que stocké en base
        $_SERVER['DOCUMENT_ROOT'] . '/' . $document['chemin'], // Relatif à la racine web
        $_SERVER['DOCUMENT_ROOT'] . '/Projet/' . $document['chemin'], // Relatif à la racine du projet
        dirname($_SERVER['SCRIPT_FILENAME']) . '/' . $document['chemin'], // Relatif au script
        dirname(dirname($_SERVER['SCRIPT_FILENAME'])) . '/' . $document['chemin'] // Remonter d'un niveau
    ];
    
    foreach ($alternatives as $path) {
        if (file_exists($path)) {
            $cheminServeur = $path;
            break;
        }
    }
    
    if (!file_exists($cheminServeur)) {
        die('Fichier non trouvé. Vérifiez que le fichier existe sur le serveur.');
    }
}

// Pour le débogage (à enlever en production)
if (isset($_GET['debug'])) {
    echo "Chemin en base: " . $document['chemin'] . "<br>";
    echo "Chemin utilisé: " . $cheminServeur . "<br>";
    echo "Fichier existe: " . (file_exists($cheminServeur) ? "OUI" : "NON") . "<br>";
    exit;
}

// Déterminer le type de contenu en fonction de l'extension
$fileInfo = pathinfo($cheminServeur);
$extension = strtolower($fileInfo['extension']);

// Définir les en-têtes pour le téléchargement
header('Content-Description: File Transfer');
header('Content-Type: application/octet-stream');
header('Content-Disposition: attachment; filename="' . basename($document['nom_doc']) . '"');
header('Expires: 0');
header('Cache-Control: must-revalidate');
header('Pragma: public');
header('Content-Length: ' . filesize($cheminServeur));

// Lire le fichier et l'envoyer au client
readfile($cheminServeur);
exit();
?>