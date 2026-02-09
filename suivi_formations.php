<?php
// Assurez-vous que la session est démarrée
session_start();

// Vérifier si l'utilisateur est connecté
if(!isset($_SESSION['id_empl'])) {
    header("Location: page_connexion.php");
    exit();
}

// Inclure le fichier de connexion à la base de données
require_once 'config/db_connect.php';

// Définir le chemin de la photo de profil (utiliser celle de la session ou l'image par défaut)
$photoProfile = isset($_SESSION['photo_profile']) && !empty($_SESSION['photo_profile']) 
                ? $_SESSION['photo_profile'] 
                : 'assets/img/default.jpg';

// Vérifier si le fichier existe
if (!file_exists($photoProfile)) {
    $photoProfile = 'assets/img/default.jpg';
}

// Récupérer le nom complet de l'utilisateur
$nomUtilisateur = isset($_SESSION['nom_empl']) && isset($_SESSION['prenom_empl']) 
                  ? $_SESSION['nom_empl'] . ' ' . $_SESSION['prenom_empl']
                  : 'Utilisateur';

// Compter le nombre de notifications non lues
$query = "SELECT COUNT(*) AS nb_notifications FROM NOTIFICATION WHERE est_lu = 0";
$stmt = $conn->prepare($query);
$stmt->execute();
$result = $stmt->fetch();
$nbNotifications = $result['nb_notifications'];

// Récupérer toutes les villes
$query = "SELECT id_ville, nom_ville FROM VILLE ORDER BY nom_ville";
$stmt = $conn->prepare($query);
$stmt->execute();
$villes = $stmt->fetchAll();

// Récupérer tous les services
$query = "SELECT id_service, nom_service FROM SERVICE ORDER BY nom_service";
$stmt = $conn->prepare($query);
$stmt->execute();
$services = $stmt->fetchAll();

// Définir les filtres par défaut
$statut_filter = isset($_GET['statut']) ? $_GET['statut'] : '';
$ville_filter = isset($_GET['ville']) ? $_GET['ville'] : '';
$service_filter = isset($_GET['service']) ? $_GET['service'] : '';
$matricule_filter = isset($_GET['matricule']) ? $_GET['matricule'] : '';

// Construire la requête SQL avec les filtres
$sql = "SELECT lf.id_empl, lf.id_formation, lf.date_debut, lf.date_deroulement, lf.lieu, lf.statut, lf.numero_formation,
              e.matricule, e.nom_empl, e.prenom_empl, e.grade, v.nom_ville, s.nom_service, f.nom_formation
       FROM LIGNE_FORMATION lf
       JOIN EMPLOYE e ON lf.id_empl = e.id_empl
       JOIN VILLE v ON e.id_ville = v.id_ville
       JOIN SERVICE s ON e.id_service = s.id_service
       JOIN FORMATION f ON lf.id_formation = f.id_formation
       WHERE 1=1";

// Ajouter les conditions selon les filtres
$params = [];

if (!empty($statut_filter)) {
    $sql .= " AND lf.statut = :statut";
    $params[':statut'] = $statut_filter;
}

if (!empty($ville_filter)) {
    $sql .= " AND v.id_ville = :ville";
    $params[':ville'] = $ville_filter;
}

if (!empty($service_filter)) {
    $sql .= " AND s.id_service = :service";
    $params[':service'] = $service_filter;
}

if (!empty($matricule_filter)) {
    $sql .= " AND e.matricule LIKE :matricule";
    $params[':matricule'] = "%$matricule_filter%";
}

// Ajouter l'ordre
$sql .= " ORDER BY lf.date_deroulement DESC, e.nom_empl, e.prenom_empl";

// Préparer et exécuter la requête
$stmt = $conn->prepare($sql);
foreach ($params as $key => $value) {
    $stmt->bindValue($key, $value);
}
$stmt->execute();
$formations = $stmt->fetchAll();

// Vérifier si on a des formations en attente qui doivent être mises à jour
$today = date('Y-m-d');
$update_sql = "UPDATE LIGNE_FORMATION 
              SET statut = 'en attente' 
              WHERE statut = 'en cours' 
              AND date_deroulement <= :today";
$update_stmt = $conn->prepare($update_sql);
$update_stmt->bindValue(':today', $today);
$update_stmt->execute();

// Si des lignes ont été affectées, générer des notifications
$affected_rows = $update_stmt->rowCount();
if ($affected_rows > 0) {
    // Récupérer les employés dont la formation vient de passer en attente
    $notif_sql = "SELECT lf.id_empl, e.nom_empl, e.prenom_empl, f.nom_formation
                 FROM LIGNE_FORMATION lf
                 JOIN EMPLOYE e ON lf.id_empl = e.id_empl
                 JOIN FORMATION f ON lf.id_formation = f.id_formation
                 WHERE lf.statut = 'en attente' 
                 AND lf.date_deroulement = :today";
    $notif_stmt = $conn->prepare($notif_sql);
    $notif_stmt->bindValue(':today', $today);
    $notif_stmt->execute();
    $employees_to_notify = $notif_stmt->fetchAll();
    
    // Générer les notifications
    $date_now = date('Y-m-d H:i:s');
    foreach ($employees_to_notify as $employee) {
        $notif_message = "La formation \"{$employee['nom_formation']}\" est terminée. Veuillez procéder à la validation.";
        $insert_notif = "INSERT INTO NOTIFICATION (message, date_creation, est_lu, type_notif, id_empl)
                         VALUES (:message, :date_creation, 0, 'formation_terminee', :id_empl)";
        $insert_stmt = $conn->prepare($insert_notif);
        $insert_stmt->bindValue(':message', $notif_message);
        $insert_stmt->bindValue(':date_creation', $date_now);
        $insert_stmt->bindValue(':id_empl', $employee['id_empl']);
        $insert_stmt->execute();
    }
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Suivi des Formations - ASECNA</title>
    <link href="https://cdn.jsdelivr.net/npm/tailwindcss@2.2.19/dist/tailwind.min.css" rel="stylesheet">
    <link rel="stylesheet" href="style.css" />
    <link href="https://unpkg.com/boxicons@2.0.7/css/boxicons.min.css" rel="stylesheet" />
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" rel="stylesheet">
    <!-- DataTables CSS -->
    <link rel="stylesheet" href="https://cdn.datatables.net/1.13.4/css/jquery.dataTables.min.css">
    <link rel="stylesheet" href="https://cdn.datatables.net/buttons/2.3.6/css/buttons.dataTables.min.css">
    
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <style>
        :root {
            --primary-color: rgb(8, 100, 131);
        }
        
        .primary-bg {
            background-color: var(--primary-color);
        }
        
        .primary-text {
            color: var(--primary-color);
        }
        
        .dark {
            background-color: #181818;
            color: #e2e2e2;
        }
        .dark select, .dark input {
            background-color: #333333;
            color: #e2e2e2;
            border-color: #555555;
        }
        .dark th {
            background-color: #333333;
        }
        .dark tr:nth-child(even) {
            background-color: #2a2a2a;
        }
        .dark tr:hover {
            background-color: #3a3a3a;
        }
        .dark .bg-white {
            background-color: #222222;
        }
        .dark .border-gray-200 {
            border-color: #444444;
        }
        .dark .text-gray-700 {
            color: #d1d1d1;
        }
        .dark .shadow {
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.3);
        }
        .loading-spinner {
            border: 4px solid rgba(255, 255, 255, 0.3);
            border-radius: 50%;
            border-top: 4px solid var(--primary-color);
            width: 24px;
            height: 24px;
            animation: spin 1s linear infinite;
            margin: 0 auto;
        }
        @keyframes spin {
            0% { transform: rotate(0deg); }
            100% { transform: rotate(360deg); }
        }
        
        /* Styles pour les statuts */
        .status-en-cours {
            background-color: #fef3c7; /* Jaune clair */
            color: #92400e;
            padding: 4px 8px;
            border-radius: 4px;
        }
        
        .status-en-attente {
            background-color: #dbeafe; /* Bleu clair */
            color: #1e40af;
            padding: 4px 8px;
            border-radius: 4px;
        }
        
        .status-termine {
            background-color: #d1fae5; /* Vert clair */
            color: #065f46;
            padding: 4px 8px;
            border-radius: 4px;
        }
        
        /* Styles pour DataTables */
        table.dataTable thead th, table.dataTable thead td {
            padding: 10px;
            border-bottom: 1px solid #ddd;
        }
        .dataTables_wrapper .dataTables_filter input {
            margin-left: 0.5em;
            border: 1px solid #ddd;
            border-radius: 4px;
            padding: 5px;
        }
        .dataTables_wrapper .dataTables_length select {
            border: 1px solid #ddd;
            border-radius: 4px;
            padding: 5px;
        }
        .dataTables_info {
            padding-top: 10px;
        }
    </style>
</head>
<body class="bg-gray-100 transition-colors duration-200">

<div class="sidebar">
    <div class="logo-details">
        <img src="asecna-logo.png" alt="Logo" class="sidebar-logo" />
    </div>
    <ul class="nav-links">
        <li>
            <a href="dashboard.php">
                <i class='bx bx-grid-alt'></i>
                <span class="links_name">Dashboard</span>
            </a>
        </li>
        <li>
            <a href="employe.php">
                <i class='bx bx-user'></i>
                <span class="links_name">Employés</span>
            </a>
        </li>
        <li>
            <a href="formationEmpl.php">
                <i class='bx bx-book-alt'></i>
                <span class="links_name">Formations</span>
            </a>
        </li>
        <li>
            <a href="gestion_documents.php">
                <i class='bx bx-file'></i>
                <span class="links_name">Documents</span>
            </a>
        </li>
        <li>
            <a href="gestion_notifications.php">
                <i class='bx bx-bell'></i>
                <span class="links_name">notifications</span>
            </a>
        </li>
        <li>
            <a href="suiviFormation.php">
                <i class='bx bx-line-chart'></i>
                <span class="links_name">Suivi Formation</span>
            </a>
        </li>
        <li>
            <a href="stageForm.php">
                <i class="fas fa-certificate"></i>
                <span class="links_name">Stage</span>
            </a>
        </li>
        <li>
            <a href="suivi_formations.php" class="active">
                <i class="fas fa-tasks"></i>
                <span class="links_name">Suivi des Statuts</span>
            </a>
        </li>
        <li>
            <a href="villeETservice1.php">
                <i class="bx bxs-map"></i>
                <span class="links_name">Villes et unités</span>
            </a>
        </li>
        <li>
            <a href="accountUser.php">
                <i class="bx bx-user"></i>
                <span class="links_name">Utilisateur</span>
            </a>
        </li>
        <li>
            <a href="configurationAdmin.php">
                <i class='bx bx-cog'></i>
                <span class="links_name">Configuration</span>
            </a>
        </li>
        <li class="log_out">
            <a href="logoutAdmin.php">
                <i class="bx bx-log-out"></i>
                <span class="links_name">Déconnexion</span>
            </a>
        </li>
    </ul>
</div>

<section class="home-section">
    <nav>
        <div class="sidebar-button">
            <i class="bx bx-menu sidebarBtn"></i>
            <span class="dashboard">Suivi des Formations</span>
        </div>
        <div class="search-box">
            <input type="text" id="searchInput" placeholder="Recherche..." />
            <i class="bx bx-search" style="background:rgb(8, 100, 131);"></i>
        </div>
        
        <div class="notification position-relative" id="notification-container">
            <i class="bx bx-bell notification-icon"></i>
            <?php if ($nbNotifications > 0): ?>
            <span class="notification-badge"><?php echo $nbNotifications; ?></span>
            <?php endif; ?>
        </div>
        <div class="profile-details">
            <img src="<?php echo htmlspecialchars($photoProfile); ?>" alt="Photo de profil">
            <span class="admin_name"><?php echo htmlspecialchars($nomUtilisateur); ?></span>
        </div>
    </nav>
    
    <div class="home-content">
        <div class="container mx-auto px-4 py-8">
            <h1 class="text-3xl font-bold text-center mb-8 primary-text dark:text-blue-400">Suivi des Formations par Statut</h1>
            
            <!-- Section de filtrage -->
            <div class="bg-white dark:bg-gray-800 rounded-lg shadow p-6 mb-8">
                <h2 class="text-xl font-semibold mb-4 text-gray-800 dark:text-gray-200">Filtres</h2>
                
                <form action="suivi_formations.php" method="GET" class="grid grid-cols-1 md:grid-cols-4 gap-4">
                    <div>
                        <label for="statut" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Statut</label>
                        <select name="statut" id="statut" class="w-full px-4 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500 text-base">
                            <option value="">Tous les statuts</option>
                            <option value="en cours" <?php echo $statut_filter === 'en cours' ? 'selected' : ''; ?>>En cours</option>
                            <option value="en attente" <?php echo $statut_filter === 'en attente' ? 'selected' : ''; ?>>En attente</option>
                            <option value="termine" <?php echo $statut_filter === 'termine' ? 'selected' : ''; ?>>Terminé</option>
                        </select>
                    </div>
                    
                    <div>
                        <label for="ville" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Ville</label>
                        <select name="ville" id="ville" class="w-full px-4 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500 text-base">
                            <option value="">Toutes les villes</option>
                            <?php foreach ($villes as $ville): ?>
                                <option value="<?= $ville['id_ville'] ?>" <?php echo $ville_filter == $ville['id_ville'] ? 'selected' : ''; ?>>
                                    <?= htmlspecialchars($ville['nom_ville']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <div>
                        <label for="service" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Service</label>
                        <select name="service" id="service" class="w-full px-4 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500 text-base">
                            <option value="">Tous les services</option>
                            <?php foreach ($services as $service): ?>
                                <option value="<?= $service['id_service'] ?>" <?php echo $service_filter == $service['id_service'] ? 'selected' : ''; ?>>
                                    <?= htmlspecialchars($service['nom_service']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <div>
                        <label for="matricule" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Matricule</label>
                        <input type="text" name="matricule" id="matricule" value="<?= htmlspecialchars($matricule_filter) ?>" placeholder="Rechercher par matricule" class="w-full px-4 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500 text-base">
                    </div>
                    
                    <div class="md:col-span-4 flex justify-center mt-4">
                        <button type="submit" class="px-6 py-2 bg-blue-600 text-white rounded-md hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-blue-500 transition-colors duration-200">
                            <i class="fas fa-filter mr-2"></i> Filtrer
                        </button>
                        <a href="suivi_formations.php" class="ml-4 px-6 py-2 bg-gray-600 text-white rounded-md hover:bg-gray-700 focus:outline-none focus:ring-2 focus:ring-gray-500 transition-colors duration-200">
                            <i class="fas fa-undo mr-2"></i> Réinitialiser
                        </a>
                    </div>
                </form>
            </div>
            
            <!-- Section des résultats -->
            <div class="bg-white dark:bg-gray-800 rounded-lg shadow p-6">
                <h2 class="text-xl font-semibold mb-4 text-gray-800 dark:text-gray-200">
                    Formations
                    <?php if (!empty($statut_filter)): ?>
                        avec statut "<?= htmlspecialchars(ucfirst($statut_filter)) ?>"
                    <?php endif; ?>
                </h2>
                
                <?php if (count($formations) > 0): ?>
                    <div class="overflow-x-auto">
                        <table id="formations-table" class="w-full bg-white dark:bg-gray-800 border border-gray-200 dark:border-gray-700">
                            <thead>
                                <tr>
                                    <th>Matricule</th>
                                    <th>Nom & Prénom</th>
                                    <th>Formation</th>
                                    <th>Date début</th>
                                    <th>Date fin</th>
                                    <th>Lieu</th>
                                    <th>Service</th>
                                    <th>Ville</th>
                                    <th>Statut</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($formations as $formation): ?>
                                    <tr>
                                        <td><?= htmlspecialchars($formation['matricule']) ?></td>
                                        <td><?= htmlspecialchars($formation['nom_empl'] . ' ' . $formation['prenom_empl']) ?></td>
                                        <td><?= htmlspecialchars($formation['nom_formation']) ?></td>
                                        <td><?= htmlspecialchars(date('d/m/Y', strtotime($formation['date_debut']))) ?></td>
                                        <td><?= htmlspecialchars(date('d/m/Y', strtotime($formation['date_deroulement']))) ?></td>
                                        <td><?= htmlspecialchars($formation['lieu']) ?></td>
                                        <td><?= htmlspecialchars($formation['nom_service']) ?></td>
                                        <td><?= htmlspecialchars($formation['nom_ville']) ?></td>
                                        <td>
                                            <span class="status-<?= strtolower(str_replace(' ', '-', $formation['statut'])) ?>">
                                                <?= htmlspecialchars(ucfirst($formation['statut'])) ?>
                                            </span>
                                        </td>
                                        <td>
                                            <?php if ($formation['statut'] === 'en attente'): ?>
                                                <a href="finaliser_formation.php?id_empl=<?= $formation['id_empl'] ?>&id_formation=<?= $formation['id_formation'] ?>" class="text-green-600 hover:text-green-900 mr-2" title="Finaliser">
                                                    <i class="fas fa-check-circle"></i>
                                                </a>
                                            <?php endif; ?>
                                            <a href="#" class="text-red-600 hover:text-red-900" title="Supprimer" onclick="confirmDelete(<?= $formation['id_empl'] ?>, <?= $formation['id_formation'] ?>)">
                                                <i class="fas fa-trash"></i>
                                            </a>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php else: ?>
                    <div class="py-8 text-center">
                        <p class="text-gray-600 dark:text-gray-400">Aucune formation trouvée avec les critères spécifiés.</p>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</section>

<!-- JavaScript pour DataTables -->
<script src="https://cdn.datatables.net/1.13.4/js/jquery.dataTables.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>

<script>
    // Initialisation du mode sombre
    if (window.matchMedia && window.matchMedia('(prefers-color-scheme: dark)').matches) {
        document.documentElement.classList.add('dark');
    }
    
    window.matchMedia('(prefers-color-scheme: dark)').addEventListener('change', event => {
        if (event.matches) {
            document.documentElement.classList.add('dark');
        } else {
            document.documentElement.classList.remove('dark');
        }
    });
    
    $(document).ready(function() {
        // Toggle de la sidebar
        let sidebar = document.querySelector(".sidebar");
        let sidebarBtn = document.querySelector(".sidebarBtn");
        
        sidebarBtn.onclick = function() {
            sidebar.classList.toggle("active");
            if (sidebar.classList.contains("active")) {
                sidebarBtn.classList.replace("bx-menu", "bx-menu-alt-right");
            } else {
                sidebarBtn.classList.replace("bx-menu-alt-right", "bx-menu");
            }
        }
        
        // Initialisation de DataTables
        $('#formations-table').DataTable({
            language: {
                url: '//cdn.datatables.net/plug-ins/1.13.4/i18n/fr-FR.json'
            },
            responsive: true,
            pageLength: 10,
            lengthMenu: [[10, 25, 50, -1], [10, 25, 50, "Tous"]]
        });
    });
    
    // Fonction pour confirmer la suppression
    function confirmDelete(idEmpl, idFormation) {
        if (confirm("Êtes-vous sûr de vouloir supprimer cette formation ?")) {
            window.location.href = `supprimer_formation.php?id_empl=${idEmpl}&id_formation=${idFormation}`;
        }
    }
</script>
</body>
</html>