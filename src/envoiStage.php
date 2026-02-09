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

// Fonction pour calculer l'ancienneté
function calculerAnciennete($date_debut) {
    $date_debut = new DateTime($date_debut);
    $date_actuelle = new DateTime();
    $difference = $date_debut->diff($date_actuelle);
    
    $annees = $difference->y;
    $mois = $difference->m;
    
    return "$annees ans et $mois mois";
}

// Récupérer toutes les formations avec leurs services
$query = "SELECT f.id_formation, f.nom_formation, s.nom_service, s.id_service 
          FROM FORMATION f 
          JOIN SERVICE s ON f.id_service = s.id_service 
          ORDER BY f.nom_formation";
$stmt = $conn->prepare($query);
$stmt->execute();
$formations = $stmt->fetchAll();

// Récupérer toutes les villes
$query = "SELECT id_ville, nom_ville FROM VILLE ORDER BY nom_ville";
$stmt = $conn->prepare($query);
$stmt->execute();
$villes = $stmt->fetchAll();

// Compter le nombre de notifications non lues
$query = "SELECT COUNT(*) AS nb_notifications FROM NOTIFICATION WHERE est_lu = 0";
$stmt = $conn->prepare($query);
$stmt->execute();
$result = $stmt->fetch();
$nbNotifications = $result['nb_notifications'];
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gestion des Stages de Formation</title>
    <link href="https://cdn.jsdelivr.net/npm/tailwindcss@2.2.19/dist/tailwind.min.css" rel="stylesheet">
    <link rel="stylesheet" href="style.css" />
    <link href="https://unpkg.com/boxicons@2.0.7/css/boxicons.min.css" rel="stylesheet" />
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" rel="stylesheet">
    <!-- DataTables CSS -->
    <link rel="stylesheet" href="https://cdn.datatables.net/1.13.4/css/jquery.dataTables.min.css">
    <link rel="stylesheet" href="https://cdn.datatables.net/buttons/2.3.6/css/buttons.dataTables.min.css">
    
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <!-- Ajout de SheetJS pour l'export Excel -->
    <script src="https://cdnjs.cloudflare.com/ajax/libs/xlsx/0.18.5/xlsx.full.min.js"></script>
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
        
        /* Styles pour les types de stage */
        .qualification {
            background-color: #fecaca; /* Rouge clair */
            color: #7f1d1d;
            padding: 4px 8px;
            border-radius: 4px;
        }
        
        .recyclage {
            background-color: #bbf7d0; /* Vert clair */
            color: #166534;
            padding: 4px 8px;
            border-radius: 4px;
        }
   
        /* Styles supplémentaires */
        .notification-badge {
            position: absolute;
            top: -5px;
            right: -5px;
            background: #f44336;
            color: white;
            border-radius: 50%;
            width: 20px;
            height: 20px;
            font-size: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        
        .notification-dropdown {
            position: absolute;
            top: 100%;
            right: 0;
            background: white;
            border-radius: 4px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.2);
            width: 320px;
            max-height: 400px;
            overflow-y: auto;
            z-index: 1000;
            display: none;
        }
        
        .notification-dropdown.show {
            display: block;
        }
        
        .notification-item {
            padding: 12px 15px;
            border-bottom: 1px solid #eee;
            cursor: pointer;
        }
        
        .notification-item:hover {
            background-color: #f9f9f9;
        }
        
        .notification-item.unread {
            background-color: #e6f7ff;
        }
        
        .notification-header {
            padding: 12px 15px;
            border-bottom: 1px solid #eee;
            font-weight: 600;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        
        .toast-container {
            position: fixed;
            bottom: 20px;
            right: 20px;
            z-index: 1000;
        }
        
        .custom-toast {
            background: white;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.15);
            border-radius: 4px;
            overflow: hidden;
            margin-bottom: 10px;
            min-width: 300px;
        }
        
        /* Style pour la liste des formations - MODIFICATION 2: Taille réduite */
        .formation-container {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(220px, 1fr));
            gap: 12px;
        }
        .formation-card {
            border: 1px solid #e2e8f0;
            border-radius: 8px;
            padding: 12px;
            transition: all 0.3s ease;
            cursor: pointer;
            /* MODIFICATION 3: Couleur rgb(8, 100, 131) */
            background-color: rgba(8, 100, 131, 0.05);
        }
        .formation-card:hover {
            border-color: rgb(8, 100, 131);
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
            background-color: rgba(8, 100, 131, 0.1);
        }
        .formation-card.selected {
            background-color: rgba(8, 100, 131, 0.2);
            border: 2px solid rgb(8, 100, 131);
        }
        .formation-card h3 {
            color: rgb(8, 100, 131);
            font-size: 0.95rem;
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
            <a href="stageForm.php" class="active">
                <i class="fas fa-certificate"></i>
                <span class="links_name">Stage</span>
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
            <span class="dashboard">Gestion des Stages de Formation</span>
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
            <!-- Menu déroulant de notifications -->
            <div class="notification-dropdown" id="notification-dropdown">
                <div class="notification-header">
                    <span>Notifications</span>
                    <a href="marquer_notifications_lues.php">Tout marquer comme lu</a>
                </div>
                <div id="notification-list">
                    <?php
                    // Récupérer les notifications récentes non lues
                    $query = "SELECT n.id_notif, n.message, n.date_creation, n.est_lu, e.prenom_empl, e.nom_empl 
                              FROM NOTIFICATION n
                              JOIN EMPLOYE e ON n.id_empl = e.id_empl
                              ORDER BY n.est_lu ASC, n.date_creation DESC
                              LIMIT 5";
                    $stmt = $conn->prepare($query);
                    $stmt->execute();
                    $notifications = $stmt->fetchAll();
                    
                    if (count($notifications) > 0) {
                        foreach ($notifications as $notif) {
                            $unreadClass = $notif['est_lu'] ? '' : 'unread';
                            echo '<div class="notification-item ' . $unreadClass . '" data-id="' . $notif['id_notif'] . '">';
                            echo '<div class="d-flex">';
                            echo '<div class="me-3">';
                            echo '<i class="fas fa-exclamation-triangle text-warning"></i>';
                            echo '</div>';
                            echo '<div>';
                            echo '<div class="' . ($notif['est_lu'] ? '' : 'fw-bold') . '">' . $notif['message'] . '</div>';
                            echo '<small class="text-muted">' . date('d/m/Y H:i', strtotime($notif['date_creation'])) . '</small>';
                            echo '</div>';
                            echo '</div>';
                            echo '</div>';
                        }
                    } else {
                        echo '<div class="notification-item">';
                        echo '<span>Aucune notification disponible.</span>';
                        echo '</div>';
                    }
                    ?>
                </div>
            </div>
        </div>
        <div class="profile-details">
            <img src="<?php echo htmlspecialchars($photoProfile); ?>" alt="Photo de profil">
            <span class="admin_name"><?php echo htmlspecialchars($nomUtilisateur); ?></span>
        </div>
    </nav>
    <div class="home-content">
    <div class="container mx-auto px-4 py-8">
        <h1 class="text-3xl font-bold text-center mb-8 primary-text dark:text-blue-400">Maintenanciers éligibles à un stage de formation</h1>
        
        <!-- Section de sélection de formation -->
        <div class="bg-white dark:bg-gray-800 rounded-lg shadow p-6 mb-8">
            <h2 class="text-xl font-semibold mb-4 text-gray-800 dark:text-gray-200">Liste des formations disponibles</h2>
            
            <!-- Barre de recherche pour filtrer les formations -->
            <div class="mb-6">
                <div class="relative">
                    <input type="text" id="formation-search" class="w-full px-4 py-2 pl-10 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500 text-base" placeholder="Rechercher une formation...">
                    <i class="fas fa-search absolute left-3 top-1/2 transform -translate-y-1/2 text-gray-400"></i>
                </div>
            </div>
            
            <!-- Grille des formations disponibles -->
            <div class="formation-container" id="formations-list">
                <?php foreach ($formations as $formation): ?>
                <div class="formation-card" 
                     data-id="<?= htmlspecialchars($formation['id_formation']) ?>" 
                     data-name="<?= htmlspecialchars($formation['nom_formation']) ?>"
                     data-service="<?= htmlspecialchars($formation['id_service']) ?>">
                    <h3 class="font-semibold"><?= htmlspecialchars($formation['nom_formation']) ?></h3>
                    <p class="text-sm text-gray-600 dark:text-gray-400">Service: <?= htmlspecialchars($formation['nom_service']) ?></p>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
        
        <!-- Section du tableau des employés éligibles (initialement caché) -->
        <div id="eligible-employees-section" class="bg-white dark:bg-gray-800 rounded-lg shadow p-6 mb-8 hidden">
            <div class="flex justify-between items-center mb-6">
                <h2 class="text-xl font-semibold text-gray-800 dark:text-gray-200">
                    <span id="selected-formation-name"></span>
                    <span class="text-sm text-gray-500 dark:text-gray-400">(Cliquez sur une autre formation pour changer)</span>
                </h2>
                <div id="loading-indicator" class="loading-spinner hidden"></div>
            </div>
            
            <!-- Légende pour les types de stage -->
            <div class="mb-6 flex flex-wrap gap-3">
                <div class="qualification">
                    <i class="fas fa-certificate mr-1"></i> Qualification
                </div>
                <div class="recyclage">
                    <i class="fas fa-sync-alt mr-1"></i> Recyclage
                </div>
            </div>
            
            <!-- Filtres -->
            <div class="grid grid-cols-1 md:grid-cols-4 gap-4 mb-6">
                <div>
                    <label for="ville_filter" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Filtrer par ville</label>
                    <select id="ville_filter" class="w-full px-4 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500 text-base">
                        <option value="">Toutes les villes</option>
                        <?php foreach ($villes as $ville): ?>
                            <option value="<?= htmlspecialchars($ville['nom_ville']) ?>">
                                <?= htmlspecialchars($ville['nom_ville']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                
                <div>
                    <label for="grade_filter" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Filtrer par grade</label>
                    <input type="text" id="grade_filter" placeholder="Saisir un grade" class="w-full px-4 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500 text-base">
                </div>
                
                <div>
                    <label for="genre_filter" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Filtrer par genre</label>
                    <select id="genre_filter" class="w-full px-4 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500 text-base">
                        <option value="">Tous les genres</option>
                        <option value="M">Masculin</option>
                        <option value="F">Féminin</option>
                    </select>
                </div>
                
                <!-- MODIFICATION 1: Ajout du filtre par type de stage -->
                <div>
                    <label for="type_stage_filter" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Filtrer par type de stage</label>
                    <select id="type_stage_filter" class="w-full px-4 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500 text-base">
                        <option value="">Tous les types</option>
                        <option value="Qualification">Qualification</option>
                        <option value="Recyclage">Recyclage</option>
                    </select>
                </div>
            </div>
            
            <!-- Boutons d'exportation -->
            <div class="flex flex-wrap gap-2 mb-6">
    <button id="pdf_button" class="px-4 py-2 bg-red-600 text-white rounded-md hover:bg-red-700 focus:outline-none focus:ring-2 focus:ring-red-500 transition-colors duration-200 flex items-center">
        <i class="fas fa-file-pdf mr-2"></i> Générer PDF
    </button>
    <button id="excel_button" class="px-4 py-2 bg-green-600 text-white rounded-md hover:bg-green-700 focus:outline-none focus:ring-2 focus:ring-green-500 transition-colors duration-200 flex items-center">
        <i class="fas fa-file-excel mr-2"></i> Générer Excel
    </button>
    <button id="pdf_download_button" class="px-4 py-2 bg-blue-600 text-white rounded-md hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-blue-500 transition-colors duration-200 flex items-center">
        <i class="fas fa-download mr-2"></i> Télécharger PDF
    </button>
    <button id="reset_button" class="px-4 py-2 bg-gray-600 text-white rounded-md hover:bg-gray-700 focus:outline-none focus:ring-2 focus:ring-gray-500 transition-colors duration-200 flex items-center">
        <i class="fas fa-undo mr-2"></i> Réinitialiser
    </button>
</div>
            
            
            <!-- Tableau des employés éligibles -->
            <div class="overflow-x-auto">
                <table id="employees-table" class="w-full bg-white dark:bg-gray-800 border border-gray-200 dark:border-gray-700">
                    <thead>
                        <tr>
                            <th>Nom & Prénom</th>
                            <th>Grade</th>
                            <th>Ville</th>
                            <th>Type de Stage</th>
                            <th>Ancienneté Formation</th>
                            <th>Ancienneté Entreprise</th>
                            <th>Genre</th>
                            <th>Nationalité</th>
                        </tr>
                    </thead>
                    <tbody>
                        <!-- Les données seront chargées dynamiquement par AJAX -->
                    </tbody>
                </table>
            </div>
            
            <div id="no_results" class="py-8 text-center hidden">
                <p class="text-gray-600 dark:text-gray-400">Aucun employé correspondant aux critères de filtrage.</p>
            </div>
            
            <div class="mt-6 text-right">
                <p class="text-sm text-gray-600 dark:text-gray-400" id="count_display">Nombre total d'employés éligibles: 0</p>
            </div>
        </div>
    </div>
    </div>

    <!-- JavaScript pour DataTables -->
    <script src="https://cdn.datatables.net/1.13.4/js/jquery.dataTables.min.js"></script>
    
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
                if(sidebar.classList.contains("active")) {
                    sidebarBtn.classList.replace("bx-menu", "bx-menu-alt-right");
                } else {
                    sidebarBtn.classList.replace("bx-menu-alt-right", "bx-menu");
                }
            }
            
            // Toggle des notifications
            $('.notification-icon').click(function() {
                $('#notification-dropdown').toggleClass('show');
            });
            
            // Fermer les notifications si on clique ailleurs
            $(document).click(function(e) {
                if (!$(e.target).closest('#notification-container').length) {
                    $('#notification-dropdown').removeClass('show');
                }
            });
            
            // Recherche de formations
            $('#formation-search').on('keyup', function() {
                let value = $(this).val().toLowerCase();
                $('.formation-card').filter(function() {
                    $(this).toggle($(this).text().toLowerCase().indexOf(value) > -1);
                });
            });
            
            let dataTable = null;
            let selectedFormationId = null;
            let selectedFormationName = '';
            let selectedServiceId = null;
            
            // Clic sur une formation
            $('.formation-card').click(function() {
                $('.formation-card').removeClass('selected');
                $(this).addClass('selected');
                
                selectedFormationId = $(this).data('id');
                selectedFormationName = $(this).data('name');
                selectedServiceId = $(this).data('service');
                
                $('#selected-formation-name').text(selectedFormationName);
                $('#eligible-employees-section').removeClass('hidden');
                $('#loading-indicator').removeClass('hidden');
                
                // Réinitialiser les filtres
                $('#ville_filter').val('');
                $('#grade_filter').val('');
                $('#genre_filter').val('');
                $('#type_stage_filter').val(''); // Réinitialiser le nouveau filtre
                
                // Détruire la DataTable existante si elle existe
                if (dataTable !== null) {
                    dataTable.destroy();
                    $('#employees-table tbody').empty();
                }
                
                // Charger les employés éligibles via AJAX
                loadEligibleEmployees();
            });
            
            // Fonction pour charger les employés éligibles
            function loadEligibleEmployees() {
                $.ajax({
                    url: 'get_eligible_employees.php',
                    type: 'POST',
                    data: {
                        formation_id: selectedFormationId,
                        service_id: selectedServiceId
                    },
                    success: function(response) {
                        $('#loading-indicator').addClass('hidden');
                        
                        try {
                            const data = JSON.parse(response);
                            
                            // Mettre à jour le compteur
                            $('#count_display').text(`Nombre total d'employés éligibles: ${data.length}`);
                            
                            // Initialiser DataTable avec les données
                            dataTable = $('#employees-table').DataTable({
                                data: data,
                                columns: [
                                    { data: 'nom_complet' },
                                    { data: 'grade' },
                                    { data: 'ville' },
                                    { 
                                        data: 'type_stage',
                                        render: function(data) {
                                            if (data === 'Qualification') {
                                                return '<span class="qualification"><i class="fas fa-certificate mr-1"></i> Qualification</span>';
                                            } else {
                                                return '<span class="recyclage"><i class="fas fa-sync-alt mr-1"></i> Recyclage</span>';
                                            }
                                        }
                                    },
                                    { data: 'anciennete_formation' },
                                    { data: 'anciennete_entreprise' },
                                    { data: 'genre' },
                                    { data: 'nationalite' }
                                ],
                                language: {
                                    url: '//cdn.datatables.net/plug-ins/1.13.4/i18n/fr-FR.json'
                                },
                                responsive: true,
                                pageLength: 10,
                                lengthMenu: [[10, 25, 50, -1], [10, 25, 50, "Tous"]]
                            });
                            
                            // Scroll vers la section des employés
                            $('html, body').animate({
                                scrollTop: $("#eligible-employees-section").offset().top - 20
                            }, 500);
                            
                            // Afficher ou masquer le message "Aucun résultat"
                            if (data.length === 0) {
                                $('#no_results').removeClass('hidden');
                            } else {
                                $('#no_results').addClass('hidden');
                            }
                        } catch (e) {
                            console.error("Erreur lors du parsing JSON:", e);
                            alert("Une erreur est survenue lors du chargement des données.");
                        }
                    },
                    error: function() {
                        $('#loading-indicator').addClass('hidden');
                        alert("Une erreur est survenue lors de la communication avec le serveur.");
                    }
                });
            }
            
            // Filtrage du tableau - MODIFICATION 1: Ajouter type_stage_filter
            $('#ville_filter, #grade_filter, #genre_filter, #type_stage_filter').on('change keyup', function() {
                if (dataTable) {
                    dataTable.draw();
                }
            });
            
            // Fonction de filtrage personnalisé pour DataTables
            $.fn.dataTable.ext.search.push(function(settings, data, dataIndex) {
                const ville = $('#ville_filter').val().toLowerCase();
                const grade = $('#grade_filter').val().toLowerCase();
                const genre = $('#genre_filter').val();
                const typeStage = $('#type_stage_filter').val(); // Nouveau filtre
                
                // Colonnes: 0=Nom, 1=Grade, 2=Ville, 3=Type, 4=Ancienneté Formation, 5=Ancienneté Entreprise, 6=Genre, 7=Nationalité
                const rowVille = data[2].toLowerCase();
                const rowGrade = data[1].toLowerCase();
                const rowGenre = data[6]; // M ou F
                const rowTypeStage = data[3].toLowerCase(); // Type de stage
                
                // Filtrer par ville
                if (ville && rowVille.indexOf(ville) === -1) {
                    return false;
                }
                
                // Filtrer par grade
                if (grade && rowGrade.indexOf(grade) === -1) {
                    return false;
                }
                
                // Filtrer par genre
                if (genre && rowGenre !== genre) {
                    return false;
                }
                
                // Filtrer par type de stage
                if (typeStage && !rowTypeStage.includes(typeStage.toLowerCase())) {
                    return false;
                }
                
                return true;
            });
            
            // Exportation PDF
            $('#pdf_button').click(function() {
                if (!selectedFormationId) {
                    alert("Veuillez d'abord sélectionner une formation");
                    return;
                }
                
                // Construire l'URL pour l'export PDF
                let url = 'export_pdf_formation.php?formation_id=' + selectedFormationId;
                
                // Ajouter les filtres s'ils sont définis
                const ville = $('#ville_filter').val();
                const grade = $('#grade_filter').val();
                const genre = $('#genre_filter').val();
                const typeStage = $('#type_stage_filter').val(); // Nouveau filtre
                
                if (ville) url += '&ville=' + encodeURIComponent(ville);
                if (grade) url += '&grade=' + encodeURIComponent(grade);
                if (genre) url += '&genre=' + encodeURIComponent(genre);
                if (typeStage) url += '&type_stage=' + encodeURIComponent(typeStage); // Ajouter à l'URL
                
                // Ouvrir dans un nouvel onglet
                window.open(url, '_blank');
            });
            
            // MODIFICATION 4: Exportation Excel avec SheetJS
           // Remplacez entièrement la fonction d'exportation Excel actuelle par celle-ci
$('#excel_button').click(function() {
    if (!selectedFormationId) {
        alert("Veuillez d'abord sélectionner une formation");
        return;
    }
    
    // Récupérer les données du tableau exactement comme affichées
    const headers = [];
    $('#employees-table thead th').each(function() {
        headers.push($(this).text().trim());
    });
    
    // Récupérer toutes les lignes visibles du tableau (après filtrage)
    const rows = [];
    $('#employees-table tbody tr:visible').each(function() {
        const row = [];
        $(this).find('td').each(function() {
            // Obtenir le texte sans HTML
            row.push($(this).text().trim());
        });
        rows.push(row);
    });
    
    // Préparer les données Excel avec les en-têtes et les lignes
    const excelData = [headers, ...rows];
    
    // Créer un classeur Excel avec SheetJS
    const wb = XLSX.utils.book_new();
    
    // Ajouter les données à une feuille
    const ws = XLSX.utils.aoa_to_sheet(excelData);
    
    // Configurer les largeurs de colonnes
    const colWidths = [
        { wch: 30 }, // Nom & Prénom
        { wch: 15 }, // Grade
        { wch: 15 }, // Ville
        { wch: 15 }, // Type de Stage
        { wch: 20 }, // Ancienneté Formation
        { wch: 20 }, // Ancienneté Entreprise
        { wch: 10 }, // Genre
        { wch: 15 }  // Nationalité
    ];
    
    // S'assurer qu'il y a assez de colonnes définies
    ws['!cols'] = colWidths.slice(0, headers.length);
    
    // Ajouter la feuille au classeur
    XLSX.utils.book_append_sheet(wb, ws, "Liste des Employés");
    
    // Générer le nom du fichier
    const fileName = `Stage_${selectedFormationName.replace(/[^a-zA-Z0-9]/g, '_')}_${new Date().toISOString().slice(0, 10)}.xlsx`;
    
    // Télécharger le fichier Excel
    XLSX.writeFile(wb, fileName);
});
// Bouton pour télécharger le PDF
$('#pdf_download_button').click(function() {
    if (!selectedFormationId) {
        alert("Veuillez d'abord sélectionner une formation");
        return;
    }
    
    // Construire l'URL pour le téléchargement PDF
    let url = 'download_pdf_formation.php?formation_id=' + selectedFormationId;
    
    // Ajouter les filtres s'ils sont définis
    const ville = $('#ville_filter').val();
    const grade = $('#grade_filter').val();
    const genre = $('#genre_filter').val();
    const typeStage = $('#type_stage_filter').val();
    
    if (ville) url += '&ville=' + encodeURIComponent(ville);
    if (grade) url += '&grade=' + encodeURIComponent(grade);
    if (genre) url += '&genre=' + encodeURIComponent(genre);
    if (typeStage) url += '&type_stage=' + encodeURIComponent(typeStage);
    
    // Rediriger vers l'URL de téléchargement
    window.location.href = url;
});

// Bouton pour réinitialiser le tableau
$('#reset_button').click(function() {
    // Réinitialiser tous les filtres
    $('#ville_filter').val('');
    $('#grade_filter').val('');
    $('#genre_filter').val('');
    $('#type_stage_filter').val('');
    
    // Rafraîchir le tableau
    if (dataTable) {
        dataTable.search('').columns().search('').draw();
    }
    
    // Afficher un message de confirmation
    //alert("Les filtres ont été réinitialisés");
});
        });
        
    </script>
</section>
</body>
</html>