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
    die('Vous n\'avez pas les autorisations nécessaires pour consulter ce document');
}

// Déterminer le chemin absolu du projet
// On remonte de trois niveaux depuis le script actuel (/Projet/App/user/ → /Projet/)
$projectRoot = dirname(dirname(dirname(__FILE__)));

// Construire le chemin complet vers le fichier
$cheminServeur = $projectRoot . '/' . $document['chemin'];

// Vérifier si le fichier existe
if (!file_exists($cheminServeur)) {
    // Si le fichier n'est pas trouvé, essayons quelques autres possibilités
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

// Déterminer le type de contenu
$fileInfo = pathinfo($cheminServeur);
$extension = strtolower($fileInfo['extension']);

$contentType = 'application/octet-stream'; // Par défaut

if ($extension === 'pdf') {
    $contentType = 'application/pdf';
} elseif ($extension === 'jpg' || $extension === 'jpeg') {
    $contentType = 'image/jpeg';
} elseif ($extension === 'png') {
    $contentType = 'image/png';
} elseif ($extension === 'gif') {
    $contentType = 'image/gif';
}

// Envoyer les en-têtes HTTP appropriés
header('Content-Type: ' . $contentType);
header('Content-Length: ' . filesize($cheminServeur));
header('Content-Disposition: inline; filename="' . basename($document['nom_doc']) . '"');
header('Cache-Control: public, max-age=86400');

// Lire et afficher le fichier
readfile($cheminServeur);
exit;
?>