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
$query = "SELECT d.*, e.nom_empl, e.prenom_empl 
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

// Vérifier si le fichier existe
if (!file_exists($document['chemin'])) {
    die('Fichier non trouvé');
}

// Déterminer le type de contenu
$fileInfo = pathinfo($document['chemin']);
$extension = strtolower($fileInfo['extension']);

$contentType = 'application/octet-stream'; // Par défaut

if ($extension === 'pdf') {
    $contentType = 'application/pdf';
} elseif (in_array($extension, ['jpg', 'jpeg', 'png', 'gif'])) {
    $contentType = 'image/' . ($extension === 'jpg' ? 'jpeg' : $extension);
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Impression - <?php echo htmlspecialchars($document['nom_doc']); ?></title>
    <style>
        body {
            font-family: Arial, sans-serif;
        }
        .document-info {
            margin-bottom: 20px;
        }
        .document-content {
            width: 100%;
        }
        @media print {
            .no-print {
                display: none;
            }
        }
    </style>
</head>
<body>
    <div class="document-info">
        <h1><?php echo htmlspecialchars($document['nom_doc']); ?></h1>
        <p><strong>Employé:</strong> <?php echo htmlspecialchars($document['prenom_empl'] . ' ' . $document['nom_empl']); ?></p>
        <p><strong>Date de délivrance:</strong> <?php echo date('d/m/Y', strtotime($document['date_delivrance'])); ?></p>
        <p><strong>Date d'expiration:</strong> <?php echo date('d/m/Y', strtotime($document['date_expiration'])); ?></p>
    </div>
    
    <div class="no-print" style="margin-bottom: 20px;">
        <button onclick="window.print()">Imprimer maintenant</button>
        <button onclick="window.close()">Fermer</button>
    </div>
    
    <?php if ($contentType === 'application/pdf'): ?>
    <!-- Affichage PDF -->
    <iframe src="<?php echo $document['chemin']; ?>" style="width: 100%; height: 800px;"></iframe>
    <?php elseif (strpos($contentType, 'image/') === 0): ?>
    <!-- Affichage image -->
    <div style="text-align: center;">
        <img src="<?php echo $document['chemin']; ?>" alt="<?php echo htmlspecialchars($document['nom_doc']); ?>" style="max-width: 100%;">
    </div>
    <?php else: ?>
    <!-- Autres types de fichiers -->
    <div style="padding: 20px; background-color: #f8f9fa; border: 1px solid #ddd;">
        <p>Ce type de document ne peut pas être affiché directement. Veuillez le télécharger pour l'imprimer.</p>
    </div>
    <?php endif; ?>
    
    <script>
        // Démarrer automatiquement l'impression
        window.onload = function() {
            // Attendre un peu pour que le contenu soit chargé
            setTimeout(function() {
                window.print();
            }, 1000);
        };
    </script>
</body>
</html>