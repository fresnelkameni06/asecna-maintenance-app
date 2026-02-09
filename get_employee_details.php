<?php
// Assurez-vous que la session est démarrée
session_start();

// Vérifier si l'utilisateur est connecté
if(!isset($_SESSION['id_empl'])) {
    header('Content-Type: application/json');
    echo json_encode(['error' => 'Non autorisé']);
    exit();
}

// Inclure le fichier de connexion à la base de données
require_once 'config/db_connect.php';

// Récupérer l'ID de l'employé
$employeeId = isset($_GET['id']) ? intval($_GET['id']) : 0;

if ($employeeId === 0) {
    echo '<div class="alert alert-danger">ID d\'employé invalide</div>';
    exit();
}

// Fonction pour formater une date
function formatDate($date) {
    if (!$date) return 'N/A';
    return date('d/m/Y', strtotime($date));
}

try {
    // Récupérer les informations de l'employé
    $query = "SELECT 
                e.*,
                v.nom_ville,
                s.nom_service
              FROM 
                EMPLOYE e
              LEFT JOIN 
                VILLE v ON e.id_ville = v.id_ville
              LEFT JOIN 
                SERVICE s ON e.id_service = s.id_service
              WHERE 
                e.id_empl = :id";
    
    $stmt = $conn->prepare($query);
    $stmt->bindParam(':id', $employeeId, PDO::PARAM_INT);
    $stmt->execute();
    $employee = $stmt->fetch();
    
    if (!$employee) {
        echo '<div class="alert alert-danger">Employé non trouvé</div>';
        exit();
    }
    
    // Récupérer les documents de l'employé
    $query = "SELECT 
                id_doc, 
                nom_doc, 
                date_delivrance, 
                date_expiration, 
                date_upload
              FROM 
                DOCUMENT 
              WHERE 
                id_empl = :id 
              ORDER BY 
                date_upload DESC";
    
    $stmt = $conn->prepare($query);
    $stmt->bindParam(':id', $employeeId, PDO::PARAM_INT);
    $stmt->execute();
    $documents = $stmt->fetchAll();
    
    // Récupérer les formations de l'employé
    $query = "SELECT 
                f.nom_formation,
                lf.date_deroulement,
                lf.lieu,
                lf.numero_formation,
                lf.statut
              FROM 
                FORMATION f
              JOIN 
                LIGNE_FORMATION lf ON f.id_formation = lf.id_formation
              WHERE 
                lf.id_empl = :id
              ORDER BY 
                lf.date_deroulement DESC";
    
    $stmt = $conn->prepare($query);
    $stmt->bindParam(':id', $employeeId, PDO::PARAM_INT);
    $stmt->execute();
    $formations = $stmt->fetchAll();
    
    // Afficher les détails de l'employé
    $photoProfile = !empty($employee['photo_profile']) && file_exists($employee['photo_profile']) 
                  ? $employee['photo_profile'] 
                  : 'assets/img/default.jpg';
    
    $initials = substr($employee['prenom_empl'], 0, 1) . substr($employee['nom_empl'], 0, 1);
?>

<div class="row">
    <div class="col-md-4 text-center mb-4">
        <?php if (file_exists($photoProfile)): ?>
            <img src="<?php echo htmlspecialchars($photoProfile); ?>" alt="Photo de profil" class="img-fluid rounded-circle" style="width: 150px; height: 150px; object-fit: cover;">
        <?php else: ?>
            <div style="width: 150px; height: 150px; background-color: rgb(8, 100, 131); color: white; font-size: 48px; font-weight: bold; border-radius: 50%; display: flex; align-items: center; justify-content: center; margin: 0 auto;">
                <?php echo $initials; ?>
            </div>
        <?php endif; ?>
        
        <h3 class="mt-3"><?php echo htmlspecialchars($employee['prenom_empl'] . ' ' . $employee['nom_empl']); ?></h3>
        <p class="text-primary-custom"><?php echo htmlspecialchars($employee['fonction_empl']); ?></p>
    </div>
    
    <div class="col-md-8">
        <h4 class="mb-3 text-primary-custom">Informations personnelles</h4>
        <div class="row">
            <div class="col-md-6 mb-3">
                <div class="card">
                    <div class="card-body">
                        <h6 class="card-subtitle mb-2 text-muted">Matricule</h6>
                        <p class="card-text"><?php echo htmlspecialchars($employee['matricule']); ?></p>
                    </div>
                </div>
            </div>
            <div class="col-md-6 mb-3">
                <div class="card">
                    <div class="card-body">
                        <h6 class="card-subtitle mb-2 text-muted">Grade</h6>
                        <p class="card-text"><?php echo htmlspecialchars($employee['grade']); ?></p>
                    </div>
                </div>
            </div>
            <div class="col-md-6 mb-3">
                <div class="card">
                    <div class="card-body">
                        <h6 class="card-subtitle mb-2 text-muted">Date de recrutement</h6>
                        <p class="card-text"><?php echo formatDate($employee['date_recrutement']); ?></p>
                    </div>
                </div>
            </div>
            <div class="col-md-6 mb-3">
                <div class="card">
                    <div class="card-body">
                        <h6 class="card-subtitle mb-2 text-muted">Date de naissance</h6>
                        <p class="card-text"><?php echo formatDate($employee['date_naissance']); ?></p>
                    </div>
                </div>
            </div>
            <div class="col-md-6 mb-3">
                <div class="card">
                    <div class="card-body">
                        <h6 class="card-subtitle mb-2 text-muted">Ville</h6>
                        <p class="card-text"><?php echo htmlspecialchars($employee['nom_ville'] ?? 'N/A'); ?></p>
                    </div>
                </div>
            </div>
            <div class="col-md-6 mb-3">
                <div class="card">
                    <div class="card-body">
                        <h6 class="card-subtitle mb-2 text-muted">Service</h6>
                        <p class="card-text"><?php echo htmlspecialchars($employee['nom_service'] ?? 'N/A'); ?></p>
                    </div>
                </div>
            </div>
            <div class="col-md-6 mb-3">
                <div class="card">
                    <div class="card-body">
                        <h6 class="card-subtitle mb-2 text-muted">Nationalité</h6>
                        <p class="card-text"><?php echo htmlspecialchars($employee['nationalité']); ?></p>
                    </div>
                </div>
            </div>
            <div class="col-md-6 mb-3">
                <div class="card">
                    <div class="card-body">
                        <h6 class="card-subtitle mb-2 text-muted">Genre</h6>
                        <p class="card-text"><?php echo htmlspecialchars($employee['genre_empl']); ?></p>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="row mt-4">
    <div class="col-md-6">
        <h4 class="mb-3 text-primary-custom">Documents (<?php echo count($documents); ?>)</h4>
        <?php if (count($documents) > 0): ?>
            <div class="table-responsive">
                <table class="table table-hover">
                    <thead class="bg-primary-custom">
                        <tr>
                            <th>Nom</th>
                            <th>Date de délivrance</th>
                            <th>Date d'expiration</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($documents as $doc): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($doc['nom_doc']); ?></td>
                                <td><?php echo formatDate($doc['date_delivrance']); ?></td>
                                <td><?php echo formatDate($doc['date_expiration']); ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php else: ?>
            <div class="alert alert-info">Aucun document disponible</div>
        <?php endif; ?>
    </div>
    
    <div class="col-md-6">
        <h4 class="mb-3 text-primary-custom">Formations (<?php echo count($formations); ?>)</h4>
        <?php if (count($formations) > 0): ?>
            <div class="table-responsive">
                <table class="table table-hover">
                    <thead class="bg-primary-custom">
                        <tr>
                            <th>Formation</th>
                            <th>Date</th>
                            <th>Statut</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($formations as $formation): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($formation['nom_formation']); ?></td>
                                <td><?php echo formatDate($formation['date_deroulement']); ?></td>
                                <td>
                                    <span class="badge bg-<?php echo $formation['statut'] === 'Terminé' ? 'success' : 'warning'; ?>">
                                        <?php echo htmlspecialchars($formation['statut']); ?>
                                    </span>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php else: ?>
            <div class="alert alert-info">Aucune formation disponible</div>
        <?php endif; ?>
    </div>
</div>

<?php
} catch (PDOException $e) {
    echo '<div class="alert alert-danger">Erreur de base de données: ' . $e->getMessage() . '</div>';
}
?>