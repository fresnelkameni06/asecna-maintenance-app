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
    <title>Visualisation du document - <?php echo htmlspecialchars($document['nom_doc']); ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" rel="stylesheet">
    <style>
        body {
            padding: 20px;
            background-color: #f8f9fa;
        }
        .document-info {
            background-color: white;
            border-radius: 5px;
            padding: 15px;
            margin-bottom: 20px;
            box-shadow: 0 2px 5px rgba(0,0,0,0.1);
        }
        .document-actions {
            margin-bottom: 20px;
        }
        .document-viewer {
            width: 100%;
            height: 800px;
            border: 1px solid #ddd;
            border-radius: 5px;
            background-color: white;
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="document-info">
            <h1><?php echo htmlspecialchars($document['nom_doc']); ?></h1>
            <p><strong>Employé:</strong> <?php echo htmlspecialchars($document['prenom_empl'] . ' ' . $document['nom_empl']); ?></p>
            <p><strong>Date de délivrance:</strong> <?php echo date('d/m/Y', strtotime($document['date_delivrance'])); ?></p>
            <p><strong>Date d'expiration:</strong> <?php echo date('d/m/Y', strtotime($document['date_expiration'])); ?></p>
            <p><strong>Date d'upload:</strong> <?php echo date('d/m/Y H:i', strtotime($document['date_upload'])); ?></p>
        </div>
        
        <div class="document-actions">
            <a href="telecharger_document.php?id=<?php echo $documentId; ?>" class="btn btn-primary">
                <i class="fas fa-download"></i> Télécharger
            </a>
            <a href="gestion_documents.php" class="btn btn-secondary">
                <i class="fas fa-arrow-left"></i> Retour
            </a>
        </div>
        
        <?php if ($contentType === 'application/pdf'): ?>
        <!-- Affichage PDF -->
        <iframe src="<?php echo $document['chemin']; ?>" class="document-viewer"></iframe>
        <?php elseif (strpos($contentType, 'image/') === 0): ?>
        <!-- Affichage image -->
        <div class="text-center">
            <img src="<?php echo $document['chemin']; ?>" alt="<?php echo htmlspecialchars($document['nom_doc']); ?>" class="img-fluid">
        </div>
        <?php else: ?>
        <!-- Autres types de fichiers -->
        <div class="alert alert-info">
            <p>La prévisualisation n'est pas disponible pour ce type de fichier. Veuillez télécharger le document pour le consulter.</p>
        </div>
        <?php endif; ?>
    </div>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>