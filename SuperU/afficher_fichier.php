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
    die('Document non trouvé dans la base de données');
}

// Vérifier les autorisations
if (!isset($_SESSION['type_compte']) || ($_SESSION['type_compte'] !== 'Admin' && $document['id_empl'] != $_SESSION['id_empl'])) {
    die('Vous n\'avez pas les autorisations nécessaires pour consulter ce document');
}

// Vérifier si le fichier existe
$cheminComplet = $document['chemin'];

// Essayer des variantes si le fichier n'est pas trouvé directement
if (!file_exists($cheminComplet)) {
    $possiblePaths = [
        $document['chemin'],
        $_SERVER['DOCUMENT_ROOT'] . '/' . $document['chemin'],
        dirname($_SERVER['SCRIPT_FILENAME']) . '/' . $document['chemin'],
        // Autres possibilités selon votre structure de serveur
    ];
    
    foreach ($possiblePaths as $path) {
        if (file_exists($path)) {
            $cheminComplet = $path;
            break;
        }
    }
}

if (!file_exists($cheminComplet)) {
    die('Fichier non trouvé sur le serveur');
}

// Déterminer le type de contenu basé sur l'extension
$fileInfo = pathinfo($cheminComplet);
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
} // Ajoutez d'autres types selon vos besoins

// Envoyer les en-têtes HTTP appropriés
header('Content-Type: ' . $contentType);
header('Content-Length: ' . filesize($cheminComplet));
header('Content-Disposition: inline; filename="' . basename($document['nom_doc']) . '"');
header('Cache-Control: public, max-age=86400');

// Lire et afficher le fichier
readfile($cheminComplet);
exit;
?>