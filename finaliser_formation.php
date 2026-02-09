<?php
// Démarrer la session
session_start();

// Vérifier si l'utilisateur est connecté
if(!isset($_SESSION['id_empl'])) {
    header("Location: page_connexion.php");
    exit();
}

// Vérifier si les paramètres sont présents
if (!isset($_GET['id_empl']) || !isset($_GET['id_formation'])) {
    header("Location: suivi_formations.php");
    exit();
}

// Récupérer les identifiants
$id_empl = $_GET['id_empl'];
$id_formation = $_GET['id_formation'];

// Connexion à la base de données
require_once 'config/db_connect.php';

// Récupérer les informations de l'employé et de la formation
$query = "SELECT e.id_empl, e.nom_empl, e.prenom_empl, e.grade, e.id_ville, e.id_service, 
                 v.nom_ville, s.nom_service, f.nom_formation, lf.lieu, lf.numero_formation
          FROM LIGNE_FORMATION lf
          JOIN EMPLOYE e ON lf.id_empl = e.id_empl
          JOIN FORMATION f ON lf.id_formation = f.id_formation
          JOIN VILLE v ON e.id_ville = v.id_ville
          JOIN SERVICE s ON e.id_service = s.id_service
          WHERE lf.id_empl = :id_empl AND lf.id_formation = :id_formation";
$stmt = $conn->prepare($query);
$stmt->bindParam(':id_empl', $id_empl);
$stmt->bindParam(':id_formation', $id_formation);
$stmt->execute();
$info = $stmt->fetch();

// Vérifier si les informations existent
if (!$info) {
    $_SESSION['message'] = "Formation introuvable";
    $_SESSION['message_type'] = "danger";
    header("Location: suivi_formations.php");
    exit();
}

// Traiter le formulaire
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Validation sommaire
    if (!isset($_POST['notes']) || trim($_POST['notes']) === '') {
        $error = "Veuillez entrer des notes pour cette formation";
    } else {
        try {
            // Mise à jour du statut
            $query = "UPDATE LIGNE_FORMATION 
                      SET statut = 'termine', notes = :notes 
                      WHERE id_empl = :id_empl AND id_formation = :id_formation";
            $stmt = $conn->prepare($query);
            $stmt->bindParam(':notes', $_POST['notes']);
            $stmt->bindParam(':id_empl', $id_empl);
            $stmt->bindParam(':id_formation', $id_formation);
            $stmt->execute();
            
            // Créer une notification
            $message = "Votre formation \"{$info['nom_formation']}\" a été validée et marquée comme terminée.";
            $date_creation = date('Y-m-d H:i:s');
            
            $query = "INSERT INTO NOTIFICATION (message, date_creation, est_lu, type_notif, id_empl) 
                      VALUES (:message, :date_creation, 0, 'formation_validee', :id_empl)";
            $stmt = $conn->prepare($query);
            $stmt->bindParam(':message', $message);
            $stmt->bindParam(':date_creation', $date_creation);
            $stmt->bindParam(':id_empl', $id_empl);
            $stmt->execute();
            
            $_SESSION['message'] = "Formation validée avec succès";
            $_SESSION['message_type'] = "success";
            header("Location: suivi_formations.php");
            exit();
        } catch (PDOException $e) {
            $error = "Erreur lors de la validation: " . $e->getMessage();
        }
    }
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Finaliser Formation - ASECNA</title>
    <link href="https://cdn.jsdelivr.net/npm/tailwindcss@2.2.19/dist/tailwind.min.css" rel="stylesheet">
    <link rel="stylesheet" href="style.css" />
    <link href="https://unpkg.com/boxicons@2.0.7/css/boxicons.min.css" rel="stylesheet" />
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" rel="stylesheet">
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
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
    </style>
</head>
<body class="bg-gray-100">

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
            <span class="dashboard">Finaliser Formation</span>
        </div>
    </nav>
    
    <div class="home-content">
        <div class="container mx-auto px-4 py-8">
            <div class="max-w-2xl mx-auto bg-white p-8 rounded shadow">
                <h1 class="text-2xl font-bold mb-6 primary-text">Finaliser la Formation</h1>
                
                <?php if (isset($error)): ?>
                    <div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded mb-4">
                        <?= htmlspecialchars($error) ?>
                    </div>
                <?php endif; ?>
                
                <div class="mb-6 p-4 bg-gray-50 rounded">
                    <h2 class="font-semibold text-lg mb-2">Informations</h2>
                    <div class="grid grid-cols-2 gap-4">
                        <div>
                            <p class="text-gray-600">Employé:</p>
                            <p class="font-medium"><?= htmlspecialchars($info['nom_empl'] . ' ' . $info['prenom_empl']) ?></p>
                        </div>
                        <div>
                            <p class="text-gray-600">Formation:</p>
                            <p class="font-medium"><?= htmlspecialchars($info['nom_formation']) ?></p>
                        </div>
                        <div>
                            <p class="text-gray-600">Grade:</p>
                            <p class="font-medium"><?= htmlspecialchars($info['grade']) ?></p>
                        </div>
                        <div>
                            <p class="text-gray-600">Numéro:</p>
                            <p class="font-medium"><?= htmlspecialchars($info['numero_formation']) ?></p>
                        </div>
                        <div>
                            <p class="text-gray-600">Service:</p>
                            <p class="font-medium"><?= htmlspecialchars($info['nom_service']) ?></p>
                        </div>
                        <div>
                            <p class="text-gray-600">Ville:</p>
                            <p class="font-medium"><?= htmlspecialchars($info['nom_ville']) ?></p>
                        </div>
                        <div>
                            <p class="text-gray-600">Lieu:</p>
                            <p class="font-medium"><?= htmlspecialchars($info['lieu']) ?></p>
                        </div>
                    </div>
                </div>
                
                <form method="POST" action="">
                    <div class="mb-4">
                        <label for="notes" class="block text-gray-700 font-medium mb-2">Notes/Évaluation:</label>
                        <textarea id="notes" name="notes" rows="4" class="w-full px-3 py-2 border border-gray-300 rounded focus:outline-none focus:ring-2 focus:ring-blue-500" required></textarea>
                    </div>
                    
                    <div class="flex justify-end">
                        <a href="suivi_formations.php" class="px-4 py-2 bg-gray-500 text-white rounded-md hover:bg-gray-600 mr-2">Annuler</a>
                        <button type="submit" class="px-4 py-2 bg-green-600 text-white rounded-md hover:bg-green-700">
                            <i class="fas fa-check-circle mr-1"></i> Valider et Finaliser
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</section>

<script>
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
</script>
</body>
</html>