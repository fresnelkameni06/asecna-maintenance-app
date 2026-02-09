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

// Fonction pour vérifier si un document expire dans moins d'un an
function expirationProche($dateExpiration) {
    $aujourdhui = new DateTime();
    $dateExp = new DateTime($dateExpiration);
    $difference = $aujourdhui->diff($dateExp);
    
    // Si la date est déjà passée
    if ($dateExp < $aujourdhui) {
        return 'expiré';
    }
    
    // Si la date est dans moins d'un an
    if ($difference->y < 1) {
        return 'bientôt';
    }
    
    return 'valide';
}

// Fonction pour formater une date
function formatDate($date) {
    return date('d/m/Y', strtotime($date));
}



// Compter le nombre de notifications non lues
$query = "SELECT COUNT(*) AS nb_notifications FROM NOTIFICATION WHERE est_lu = 0 AND id_empl = :user_id";
$stmt = $conn->prepare($query);
$stmt->bindParam(':user_id', $_SESSION['id_empl']);
$stmt->execute();
$result = $stmt->fetch();
$nbNotifications = $result['nb_notifications'];

// Compter les messages non lus
$query = "SELECT COUNT(*) AS nb_messages FROM MESSAGE 
          WHERE id_empl_destinataire = :admin_id 
          AND id_empl_expediteur IN (SELECT id_empl FROM EMPLOYE WHERE type_compte <> 'Admin')
          AND est_lu = 0";
$stmt = $conn->prepare($query);
$stmt->bindParam(':admin_id', $_SESSION['id_empl']);
$stmt->execute();
$result = $stmt->fetch();
$nbMessagesNonLus = $result['nb_messages'];

// Total des notifications non lues (notifications + messages)
$totalNotificationsNonLues = $nbNotifications + $nbMessagesNonLus;

// Récupérer les notifications récentes non lues (limité à 5)
$query = "SELECT n.id_notif, n.message, n.date_creation, n.est_lu, e.prenom_empl, e.nom_empl, n.type_notif
          FROM NOTIFICATION n
          JOIN EMPLOYE e ON n.id_empl = e.id_empl
          WHERE n.id_empl = :user_id
          ORDER BY n.est_lu ASC, n.date_creation DESC
          LIMIT 5";
$stmt = $conn->prepare($query);
$stmt->bindParam(':user_id', $_SESSION['id_empl']);
$stmt->execute();
$recentNotifications = $stmt->fetchAll();

// Récupérer les messages récents non lus (limité à 5)
$query = "SELECT m.id_message, m.contenu, m.date_envoi, m.est_lu, 
          e.prenom_empl as expediteur_prenom, e.nom_empl as expediteur_nom, e.id_empl as expediteur_id
          FROM MESSAGE m
          JOIN EMPLOYE e ON m.id_empl_expediteur = e.id_empl
          WHERE m.id_empl_destinataire = :user_id
          AND e.type_compte <> 'Admin'
          ORDER BY m.est_lu ASC, m.date_envoi DESC
          LIMIT 5";
$stmt = $conn->prepare($query);
$stmt->bindParam(':user_id', $_SESSION['id_empl']);
$stmt->execute();
$recentMessages = $stmt->fetchAll();





// Vérifier les paramètres de sélection
if (!isset($_GET['grade']) || !isset($_GET['id_ville']) || !isset($_GET['id_service'])) {
    header("Location: selection_formation.php");
    exit();
}

$grade = $_GET['grade'];
$id_ville = $_GET['id_ville'];
$nom_ville = $_GET['nom_ville'];
$id_service = $_GET['id_service'];
$nom_service = $_GET['nom_service'];

// Récupération des employés selon grade, ville et service avec matricule
$sql_employes = "SELECT id_empl, matricule, nom_empl, prenom_empl FROM employe 
                WHERE grade = :grade AND id_ville = :id_ville AND id_service = :id_service";
$stmt_employes = $conn->prepare($sql_employes);
$stmt_employes->bindParam(':grade', $grade);
$stmt_employes->bindParam(':id_ville', $id_ville);
$stmt_employes->bindParam(':id_service', $id_service);
$stmt_employes->execute();
$result_employes = $stmt_employes->fetchAll(PDO::FETCH_ASSOC);

// Récupération de toutes les formations disponibles
$sql_formations = "SELECT id_formation, nom_formation FROM formation";
$stmt_formations = $conn->prepare($sql_formations);
$stmt_formations->execute();
$result_formations = $stmt_formations->fetchAll(PDO::FETCH_ASSOC);

// Traitement de l'ajout des formations
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['id_empl'], $_POST['formations'])) {
    $id_empl = $_POST['id_empl'];
    $formations = $_POST['formations'];
    $lieu = $_POST['lieu'];
    $date_debut = $_POST['date_debut'];
    $date_deroulement = $_POST['date_deroulement'];
    $numero_formation = $_POST['numero_formation'];
    $statut = $_POST['statut'];
    
    $erreur_messages = [];
    
    foreach ($formations as $id_formation) {
        // Vérifier si l'employé est déjà inscrit à cette formation
        $sql_check = "SELECT COUNT(*) AS count FROM LIGNE_FORMATION 
                     WHERE id_empl = :id_empl AND id_formation = :id_formation";
        $stmt_check = $conn->prepare($sql_check);
        $stmt_check->bindParam(':id_empl', $id_empl);
        $stmt_check->bindParam(':id_formation', $id_formation);
        $stmt_check->execute();
        $result_check = $stmt_check->fetch(PDO::FETCH_ASSOC);
        
        if ($result_check['count'] > 0) {
            // Récupérer le nom de la formation
            $sql_form_name = "SELECT nom_formation FROM formation WHERE id_formation = :id_formation";
            $stmt_form_name = $conn->prepare($sql_form_name);
            $stmt_form_name->bindParam(':id_formation', $id_formation);
            $stmt_form_name->execute();
            $formation_name = $stmt_form_name->fetch(PDO::FETCH_ASSOC)['nom_formation'];
            
            $erreur_messages[] = "L'employé est déjà inscrit à la formation: " . $formation_name;
        } else {
            $sql_insert = "INSERT INTO LIGNE_FORMATION (id_empl, id_formation, lieu, date_debut, date_deroulement, numero_formation, statut) 
                          VALUES (:id_empl, :id_formation, :lieu, :date_debut, :date_deroulement, :numero_formation, :statut)";
            $stmt_insert = $conn->prepare($sql_insert);
            $stmt_insert->bindParam(':id_empl', $id_empl);
            $stmt_insert->bindParam(':id_formation', $id_formation);
            $stmt_insert->bindParam(':lieu', $lieu);
            $stmt_insert->bindParam(':date_debut', $date_debut);
            $stmt_insert->bindParam(':date_deroulement', $date_deroulement);
            $stmt_insert->bindParam(':numero_formation', $numero_formation);
            $stmt_insert->bindParam(':statut', $statut);
            $stmt_insert->execute();
        }
    }
    
    if (empty($erreur_messages)) {
        echo "<p style='color:green;'>Formations ajoutées avec succès !</p>";
    } else {
        echo "<p style='color:red;'>" . implode("<br>", $erreur_messages) . "</p>";
    }
}
?>

<!DOCTYPE html>
<html lang="fr" dir="ltr">
<head>
    <meta charset="UTF-8" />
    <title>Gestion des Documents - ASECNA</title>
    <link rel="stylesheet" href="style.css" />
    <link href="https://unpkg.com/boxicons@2.0.7/css/boxicons.min.css" rel="stylesheet" />
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" rel="stylesheet">
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <style>
      body {
            font-family: Arial, sans-serif;
            background-color: #f4f4f4;
            margin: 0;
           
            color: #333;
        }

        h1 {
            color: rgb(8, 100, 131);
            font-size: 2.5em;
            text-align: center;
            margin-bottom: 20px;
        }

        h2 {
            color: #333;
            font-size: 1.8em;
            text-align: center;
            margin-top: 40px;
        }

        form {
            background-color: #fff;
            padding: 20px;
            margin: 20px auto;
            border-radius: 8px;
            box-shadow: 0 0 10px rgba(0, 0, 0, 0.1);
            max-width: 800px;
            text-align: left;
        }

        label {
            font-size: 1.1em;
            margin-right: 10px;
        }

        select, input {
            font-size: 1em;
            padding: 10px;
            margin: 10px 0;
            width: 100%;
            border: 1px solid #ddd;
            border-radius: 5px;
            box-sizing: border-box;
        }

        button {
            background-color: lightblue;
            color: white;
            font-size: 1.2em;
            padding: 10px 20px;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            transition: background-color 0.3s;
            width: 100%;
        }

        button:hover {
            background-color:  rgb(8, 100, 131);
        }

        table {
            width: 80%;
            margin: 30px auto;
            border-collapse: collapse;
            box-shadow: 0 0 10px rgba(0, 0, 0, 0.1);
        }

        th, td {
            padding: 12px;
            text-align: left;
            border-bottom: 1px solid #ddd;
        }

        th {
            background-color: #f2f2f2;
            font-size: 1.1em;
        }

        td {
            font-size: 1em;
        }

        tr:hover {
            background-color: #f9f9f9;
        }

        select[multiple] {
            height: 150px;
        }
        .btnfiche{
            padding-right: 15px;
        }
        /* Styles supplémentaires */
        /* Styles pour la cloche de notification */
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

.notification-tabs {
    display: flex;
    border-bottom: 1px solid #eee;
}

.notification-tab {
    flex: 1;
    text-align: center;
    padding: 10px;
    font-weight: 500;
    cursor: pointer;
    position: relative;
}

.notification-tab.active {
    color: #5D5CDE;
    border-bottom: 2px solid #5D5CDE;
}

.notification-tab-badge {
    position: absolute;
    top: 5px;
    right: 10px;
    background: #f44336;
    color: white;
    border-radius: 50%;
    width: 16px;
    height: 16px;
    font-size: 10px;
    display: flex;
    align-items: center;
    justify-content: center;
}

.notification-content {
    display: none;
}

.notification-content.active {
    display: block;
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
        
        /* Style pour les suggestions d'autocomplétion */
        .autocomplete-suggestions {
            border: 1px solid #ddd;
            background: #fff;
            overflow: auto;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            max-height: 200px;
            border-radius: 4px;
            z-index: 9999;
        }
        
        .autocomplete-suggestion {
            padding: 8px 12px;
            white-space: nowrap;
            overflow: hidden;
            cursor: pointer;
        }
        
        .autocomplete-selected {
            background: #f0f0f0;
        }
        
        .autocomplete-suggestions strong {
            font-weight: bold;
            color: rgb(8, 100, 131);
        }
    </style>
</head>
<body>
<div class="sidebar">
      <div class="logo-details">
        <img src="asecna-logo.png" alt="Logo" class="sidebar-logo" />
      </div>
      <ul class="nav-links">
        <li>
          <a href="dashboard.php" >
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
          <a href="formationEmpl.php"class="active">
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
            <span class="links_name">Notifications</span>
          </a>
        </li>
        <li>
            <a href="gestion_messages.php" >
                <i class='bx bx-message-square-detail'></i>
                <span class="links_name">Messages</span>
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
            <a href="formations_statut.php" >
                <i class="fas fa-tasks"></i>
                <span class="links_name">Statut</span>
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
                <span class="dashboard">Gestion formations</span>
            </div>
            <div class="search-box">
                <input type="text" id="searchInput" placeholder="Recherche par nom ou matricule..." />
                <i class="bx bx-search" style="background:rgb(8, 100, 131);"></i>
            </div>
            
            <div class="notification position-relative" id="notification-container">
    <i class="bx bx-bell notification-icon"></i>
    <?php if ($totalNotificationsNonLues > 0): ?>
    <span class="notification-badge"><?php echo $totalNotificationsNonLues; ?></span>
    <?php endif; ?>
    <!-- Menu déroulant de notifications -->
    <div class="notification-dropdown" id="notification-dropdown">
        <div class="notification-tabs">
            <div class="notification-tab active" data-tab="notifications">
                Notifications
                <?php if ($nbNotifications > 0): ?>
                <span class="notification-tab-badge"><?php echo $nbNotifications; ?></span>
                <?php endif; ?>
            </div>
            <div class="notification-tab" data-tab="messages">
                Messages
                <?php if ($nbMessagesNonLus > 0): ?>
                <span class="notification-tab-badge"><?php echo $nbMessagesNonLus; ?></span>
                <?php endif; ?>
            </div>
        </div>
        
        <!-- Contenu de l'onglet Notifications -->
        <div class="notification-content active" id="notifications-content">
            <div class="notification-header">
                <span>Notifications récentes</span>
                <a href="marquer_notifications_lues.php">Tout marquer comme lu</a>
            </div>
            <div id="notification-list">
                <?php if (count($recentNotifications) > 0): ?>
                    <?php foreach ($recentNotifications as $notif): ?>
                        <?php $unreadClass = $notif['est_lu'] ? '' : 'unread'; ?>
                        <div class="notification-item <?php echo $unreadClass; ?>" data-id="<?php echo $notif['id_notif']; ?>" data-type="notification">
                            <div class="d-flex">
                                <div class="me-3">
                                    <i class="fas fa-exclamation-triangle text-warning"></i>
                                </div>
                                <div>
                                    <div class="<?php echo $notif['est_lu'] ? '' : 'fw-bold'; ?>"><?php echo $notif['message']; ?></div>
                                    <small class="text-muted"><?php echo date('d/m/Y H:i', strtotime($notif['date_creation'])); ?></small>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <div class="notification-item">
                        <span>Aucune notification disponible.</span>
                    </div>
                <?php endif; ?>
            </div>
        </div>
        
        <!-- Contenu de l'onglet Messages -->
        <div class="notification-content" id="messages-content">
            <div class="notification-header">
                <span>Messages récents</span>
                <a href="marquer_tous_messages_lus.php">Tout marquer comme lu</a>
            </div>
            <div id="messages-list">
                <?php if (count($recentMessages) > 0): ?>
                    <?php foreach ($recentMessages as $message): ?>
                        <?php $unreadClass = $message['est_lu'] ? '' : 'unread'; ?>
                        <div class="notification-item <?php echo $unreadClass; ?>" data-id="<?php echo $message['id_message']; ?>" data-type="message" data-empl="<?php echo $message['expediteur_id']; ?>">
                            <div class="d-flex">
                                <div class="me-3">
                                    <i class="fas fa-envelope text-primary"></i>
                                </div>
                                <div>
                                    <div class="<?php echo $message['est_lu'] ? '' : 'fw-bold'; ?>">
                                        <strong><?php echo $message['expediteur_prenom'] . ' ' . $message['expediteur_nom']; ?></strong>
                                    </div>
                                    <div class="text-truncate" style="max-width: 230px;"><?php echo $message['contenu']; ?></div>
                                    <small class="text-muted"><?php echo date('d/m/Y H:i', strtotime($message['date_envoi'])); ?></small>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <div class="notification-item">
                        <span>Aucun message disponible.</span>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>
            <div class="profile-details">
                <img src="<?php echo htmlspecialchars($photoProfile); ?>" alt="Photo de profil">
                <span class="admin_name"><?php echo htmlspecialchars($nomUtilisateur); ?></span>
            </div>
        </nav>
      <div class="home-content">
    <h1> Formations des - <?php echo "$grade -  $nom_service - $nom_ville"; ?></h1>
    
    <form method="POST" id="formulaireFormation">
    <label>Matricule employé :</label>
    <input type="text" id="matricule_search" placeholder="Entrez le matricule de l'employé" autocomplete="off">
    
    <label>Employé :</label>
    <select name="id_empl" id="id_empl" required>
        <option value="">Sélectionner un employé</option>
        <?php foreach ($result_employes as $row) { ?>
            <option value="<?php echo $row['id_empl']; ?>" data-matricule="<?php echo $row['matricule']; ?>">
                <?php echo $row['nom_empl'] . " " . $row['prenom_empl'] . " (" . $row['matricule'] . ")"; ?>
            </option>
        <?php } ?>
    </select>
    
    <label>Nom de la formation :</label>
    <input type="text" id="formation_search" placeholder="Entrez le nom de la formation" autocomplete="off">
    
    <label>Formations :</label>
    <select name="formations[]" id="id_formation" required>
        <option value="">Sélectionner une formation</option>
        <?php foreach ($result_formations as $row) { ?>
            <option value="<?php echo $row['id_formation']; ?>">
                <?php echo $row['nom_formation']; ?>
            </option>
        <?php } ?>
    </select>
    
    <label>Lieu :</label>
    <input type="text" name="lieu" required>

    <label>Date de début :</label>
    <input type="date" id="date_debut" name="date_debut" max="<?= date('Y-m-d'); ?>" required>
    
    <label>Date de déroulement :</label>
    <input type="date" id="date_deroulement" name="date_deroulement" max="<?= date('Y-m-d'); ?>" required>

    <label>Numéro de Formation :</label>
    <input type="text" name="numero_formation" required>
    
    <label>Statut :</label>
    <select name="statut" required>
        <option value="En cours">En cours</option>
        <option value="Terminée">Terminé</option>
    </select>
    
    <button type="submit">Ajouter Formation</button>
</form>


    
    <h2>Formations Enregistrées</h2>
    <table id="dataTable">
        <tr>
            <th>Matricule</th>
            <th>Nom Employé</th>
            <th>Formation</th>
            <th>Lieu</th>
            <th>Date</th>
            <th>Numéro</th>
            <th>Statut</th>
            <th>Action</th>
        </tr>
        <?php
        $sql_ligne_formations = "SELECT e.id_empl, e.matricule, e.nom_empl, e.prenom_empl, f.nom_formation, f.id_formation, 
                                l.lieu, l.date_deroulement, l.numero_formation, l.statut 
                                FROM LIGNE_FORMATION l
                                JOIN employe e ON l.id_empl = e.id_empl
                                JOIN formation f ON l.id_formation = f.id_formation
                                WHERE e.grade = :grade AND e.id_ville = :id_ville AND e.id_service = :id_service";
        $stmt_ligne_formations = $conn->prepare($sql_ligne_formations);
        $stmt_ligne_formations->bindParam(':grade', $grade);
        $stmt_ligne_formations->bindParam(':id_ville', $id_ville);
        $stmt_ligne_formations->bindParam(':id_service', $id_service);
        $stmt_ligne_formations->execute();
        $result_ligne_formations = $stmt_ligne_formations->fetchAll(PDO::FETCH_ASSOC);
        
        foreach ($result_ligne_formations as $row) { ?>
            <tr data-id="<?php echo $row['id_empl']; ?>" data-formation="<?php echo $row['id_formation']; ?>">
                <td><?php echo $row['matricule']; ?></td>
                <td><?php echo $row['nom_empl'] . " " . $row['prenom_empl']; ?></td>
                <td><?php echo $row['nom_formation']; ?></td>
                <td><?php echo $row['lieu']; ?></td>
                <td><?php echo $row['date_deroulement']; ?></td>
                <td><?php echo $row['numero_formation']; ?></td>
                <td><?php echo $row['statut']; ?></td>
                <td>
                    <!-- Bouton pour créer la fiche -->
                    <a class="btnfiche" href="get_ficheSuivie.php?id_empl=<?=$row['id_empl'] ?>" target="_blank">
                        <i class='fas fa-file-alt'></i> 
                    </a>
                    <a class="btnfiche btn-delete" href="#" data-id="<?=$row['id_empl']?>" data-formation="<?=$row['id_formation']?>" data-nom="<?=$row['nom_empl'] . " " . $row['prenom_empl']?>" data-form="<?=$row['nom_formation']?>">
                        <i class="fas fa-trash-alt"></i>
                    </a>
                    <a href="#" class="btn-edit" data-id="<?=$row['id_empl']?>" data-formation="<?=$row['id_formation']?>" data-lieu="<?=$row['lieu']?>" data-date="<?=$row['date_deroulement']?>" data-numero="<?=$row['numero_formation']?>" data-statut="<?=$row['statut']?>" data-nom="<?=$row['nom_empl'] . " " . $row['prenom_empl']?>" data-form="<?=$row['nom_formation']?>">
                        <i class="fas fa-edit"></i>
                    </a>
                </td>
            </tr>
        <?php } ?>
    </table>
    
  <!-- Modal de modification -->
<div class="modal fade" id="editModal" tabindex="-1" aria-labelledby="editModalLabel" aria-hidden="true">
  <div class="modal-dialog">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title" id="editModalLabel">Modifier la formation</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
      </div>
      <div class="modal-body">
        <form id="editForm">
          <input type="hidden" id="edit_id_empl" name="id_empl">
          <input type="hidden" id="edit_id_formation" name="id_formation">
          
          <div class="mb-3">
            <label for="edit_nom_empl" class="form-label">Employé</label>
            <input type="text" class="form-control" id="edit_nom_empl" disabled>
          </div>
          
          <div class="mb-3">
            <label for="edit_formation" class="form-label">Formation</label>
            <input type="text" class="form-control" id="edit_formation" disabled>
          </div>
          
          <div class="mb-3">
            <label for="edit_lieu" class="form-label">Lieu</label>
            <input type="text" class="form-control" id="edit_lieu" name="lieu" required>
          </div>
          
          <div class="mb-3">
            <label for="edit_date" class="form-label">Date</label>
            <input type="date" class="form-control" id="edit_date" name="date_deroulement"  max="<?= date('Y-m-d'); ?>" required>
          </div>
          
          <div class="mb-3">
            <label for="edit_numero" class="form-label">Numéro de formation</label>
            <input type="text" class="form-control" id="edit_numero" name="numero_formation" required>
          </div>
          
          <div class="mb-3">
            <label for="edit_statut" class="form-label">Statut</label>
            <select class="form-select" id="edit_statut" name="statut" required>
              <option value="Planifiée">Planifiée</option>
              <option value="En cours">En cours</option>
              <option value="Terminée">Terminée</option>
              <option value="Annulée">Annulée</option>
            </select>
          </div>
        </form>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Annuler</button>
        <button type="button" class="btn btn-primary" id="saveChanges">Enregistrer</button>
      </div>
    </div>
  </div>
</div>

<!-- Modal de suppression -->
<div class="modal fade" id="deleteModal" tabindex="-1" aria-labelledby="deleteModalLabel" aria-hidden="true">
  <div class="modal-dialog">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title" id="deleteModalLabel">Confirmation de suppression</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
      </div>
      <div class="modal-body">
        <p>Êtes-vous sûr de vouloir supprimer cette formation pour <span id="delete_nom_empl"></span> ?</p>
        <p>Formation : <span id="delete_formation"></span></p>
        <input type="hidden" id="delete_id_empl">
        <input type="hidden" id="delete_id_formation">
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Annuler</button>
        <button type="button" class="btn btn-danger" id="confirmDelete">Supprimer</button>
      </div>
    </div>
  </div>
</div>

<!-- Toast pour les notifications -->
<div class="position-fixed bottom-0 end-0 p-3" style="z-index: 11">
  <div id="notificationToast" class="toast" role="alert" aria-live="assertive" aria-atomic="true">
    <div class="toast-header">
      <strong class="me-auto">Notification</strong>
      <button type="button" class="btn-close" data-bs-dismiss="toast" aria-label="Close"></button>
    </div>
    <div class="toast-body" id="toastMessage">
      
    </div>
  </div>
</div>
</div>
</section>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/jquery.devbridge-autocomplete/1.4.11/jquery.autocomplete.min.js"></script>

<script>
// Fonction pour la recherche globale dans la barre de recherche
document.getElementById('searchInput').addEventListener('keyup', function() {
    let searchValue = this.value.toLowerCase();
    let tableRows = document.querySelectorAll('#dataTable tr:not(:first-child)');
    
    tableRows.forEach(row => {
        let matricule = row.cells[0].textContent.toLowerCase();
        let nom = row.cells[1].textContent.toLowerCase();
        let formation = row.cells[2].textContent.toLowerCase();
        
        if (matricule.includes(searchValue) || nom.includes(searchValue) || formation.includes(searchValue)) {
            row.style.display = '';
        } else {
            row.style.display = 'none';
        }
    });
});

// Auto-complétion pour le matricule
document.getElementById('matricule_search').addEventListener('input', function() {
    const matricule = this.value;
    const selectEmploye = document.getElementById('id_empl');
    
    if (matricule.trim() === '') {
        return;
    }
    
    // Parcourir les options pour trouver le matricule correspondant
    for (let i = 0; i < selectEmploye.options.length; i++) {
        const option = selectEmploye.options[i];
        const optionMatricule = option.getAttribute('data-matricule');
        
        if (optionMatricule && optionMatricule === matricule) {
            selectEmploye.value = option.value;
            break;
        }
    }
});

// Auto-complétion pour la recherche de formation
document.getElementById('formation_search').addEventListener('input', function() {
    const searchTerm = this.value.toLowerCase();
    const selectFormation = document.getElementById('id_formation');
    
    if (searchTerm.trim() === '') {
        return;
    }
    
    // Parcourir les options pour trouver la formation correspondante
    for (let i = 0; i < selectFormation.options.length; i++) {
        const option = selectFormation.options[i];
        const formationName = option.textContent.toLowerCase();
        
        if (formationName.includes(searchTerm)) {
            selectFormation.value = option.value;
            break;
        }
    }
});

document.addEventListener('DOMContentLoaded', function() {
    // Initialisation des autocomplete
    $('#matricule_search').autocomplete({
        lookup: <?php 
            $matriculeData = [];
            foreach ($result_employes as $empl) {
                $matriculeData[] = ['value' => $empl['matricule'], 'data' => $empl['id_empl']];
            }
            echo json_encode(['suggestions' => $matriculeData]);
        ?>,
        onSelect: function (suggestion) {
            document.getElementById('id_empl').value = suggestion.data;
        }
    });
    
    $('#formation_search').autocomplete({
        lookup: <?php 
            $formationData = [];
            foreach ($result_formations as $form) {
                $formationData[] = ['value' => $form['nom_formation'], 'data' => $form['id_formation']];
            }
            echo json_encode(['suggestions' => $formationData]);
        ?>,
        onSelect: function (suggestion) {
            document.getElementById('id_formation').value = suggestion.data;
        }
    });

    
    });
    
    // Modals
    const editModal = new bootstrap.Modal(document.getElementById('editModal'));
    const deleteModal = new bootstrap.Modal(document.getElementById('deleteModal'));
    const notificationToast = new bootstrap.Toast(document.getElementById('notificationToast'));
    
    // Boutons d'édition
    document.querySelectorAll('.btn-edit').forEach(button => {
        button.addEventListener('click', function(e) {
            e.preventDefault();
            
            // Récupérer les données de la ligne
            const id_empl = this.getAttribute('data-id');
            const id_formation = this.getAttribute('data-formation');
            const lieu = this.getAttribute('data-lieu');
            const date = this.getAttribute('data-date');
            const numero = this.getAttribute('data-numero');
            const statut = this.getAttribute('data-statut');
            const nom = this.getAttribute('data-nom');
            const formation = this.getAttribute('data-form');
            
            // Remplir le formulaire du modal
            document.getElementById('edit_id_empl').value = id_empl;
            document.getElementById('edit_id_formation').value = id_formation;
            document.getElementById('edit_nom_empl').value = nom;
            document.getElementById('edit_formation').value = formation;
            document.getElementById('edit_lieu').value = lieu;
            document.getElementById('edit_date').value = formatDate(date);
            document.getElementById('edit_numero').value = numero;
            document.getElementById('edit_statut').value = statut;
            
            // Afficher le modal
            editModal.show();
        });
    });
    
    // Fonction pour formater la date au format YYYY-MM-DD
    function formatDate(dateStr) {
        // Si la date est au format DD/MM/YYYY
        if (dateStr.includes('/')) {
            const parts = dateStr.split('/');
            return `${parts[2]}-${parts[1]}-${parts[0]}`;
        }
        // Si la date est déjà au format YYYY-MM-DD
        return dateStr;
    }
    
    // Boutons de suppression
    document.querySelectorAll('.btn-delete').forEach(button => {
        button.addEventListener('click', function(e) {
            e.preventDefault();
            
            // Récupérer les données de la ligne
            const id_empl = this.getAttribute('data-id');
            const id_formation = this.getAttribute('data-formation');
            const nom = this.getAttribute('data-nom');
            const formation = this.getAttribute('data-form');
            
            // Remplir le modal de suppression
            document.getElementById('delete_id_empl').value = id_empl;
            document.getElementById('delete_id_formation').value = id_formation;
            document.getElementById('delete_nom_empl').textContent = nom;
            document.getElementById('delete_formation').textContent = formation;
            
            // Afficher le modal
            deleteModal.show();
        });
    });
    
    // Enregistrer les modifications
    document.getElementById('saveChanges').addEventListener('click', function() {
        const form = document.getElementById('editForm');
        
        if (form.checkValidity()) {
            const id_empl = document.getElementById('edit_id_empl').value;
            const id_formation = document.getElementById('edit_id_formation').value;
            const lieu = document.getElementById('edit_lieu').value;
            const date = document.getElementById('edit_date').value;
            const numero = document.getElementById('edit_numero').value;
            const statut = document.getElementById('edit_statut').value;
            
            // Créer l'objet FormData pour l'envoi
            const formData = new FormData();
            formData.append('id_empl', id_empl);
            formData.append('id_formation', id_formation);
            formData.append('lieu', lieu);
            formData.append('date_deroulement', date);
            formData.append('numero_formation', numero);
            formData.append('statut', statut);
            formData.append('action', 'update');
            
            // Envoi de la requête AJAX
            fetch('updateEmplForm.php', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    // Mise à jour de la ligne dans le tableau
                    const row = document.querySelector(`tr[data-id="${id_empl}"][data-formation="${id_formation}"]`);
                    
                    if (row) {
                        row.cells[3].textContent = lieu;
                        row.cells[4].textContent = formatDisplayDate(date);
                        row.cells[5].textContent = numero;
                        row.cells[6].textContent = statut;
                        
                        // Mettre à jour les attributs data pour les boutons
                        const editBtn = row.querySelector('.btn-edit');
                        if (editBtn) {
                            editBtn.setAttribute('data-lieu', lieu);
                            editBtn.setAttribute('data-date', formatDisplayDate(date));
                            editBtn.setAttribute('data-numero', numero);
                            editBtn.setAttribute('data-statut', statut);
                        }
                    }
                    
                    // Fermer le modal
                    editModal.hide();
                    
                    // Afficher la notification
                    document.getElementById('toastMessage').textContent = 'Formation mise à jour avec succès!';
                    document.getElementById('toastMessage').classList.add('text-success');
                    notificationToast.show();
                } else {
                    // Afficher l'erreur
                    document.getElementById('toastMessage').textContent = 'Erreur: ' + (data.message || 'Impossible de mettre à jour la formation');
                    document.getElementById('toastMessage').classList.add('text-danger');
                    notificationToast.show();
                }
            })
            .catch(error => {
                console.error('Erreur:', error);
                document.getElementById('toastMessage').textContent = 'Erreur de communication avec le serveur';
                document.getElementById('toastMessage').classList.add('text-danger');
                notificationToast.show();
            });
        } else {
            // Déclencher la validation du formulaire
            form.reportValidity();
        }
    });
    
    // Formatage de la date pour l'affichage
    function formatDisplayDate(dateStr) {
        const date = new Date(dateStr);
        const day = date.getDate().toString().padStart(2, '0');
        const month = (date.getMonth() + 1).toString().padStart(2, '0');
        const year = date.getFullYear();
        return `${day}/${month}/${year}`;
    }
    
    // Confirmer la suppression
    document.getElementById('confirmDelete').addEventListener('click', function() {
        const id_empl = document.getElementById('delete_id_empl').value;
        const id_formation = document.getElementById('delete_id_formation').value;
        
        // Créer l'objet FormData pour l'envoi
        const formData = new FormData();
        formData.append('id_empl', id_empl);
        formData.append('id_formation', id_formation);
        formData.append('action', 'delete');
        
        // Envoi de la requête AJAX
        fetch('deleteEmplForm.php', {
            method: 'POST',
            body: formData
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                // Supprimer la ligne du tableau
                const row = document.querySelector(`tr[data-id="${id_empl}"][data-formation="${id_formation}"]`);
                if (row) {
                    row.remove();
                }
                
                // Fermer le modal
                deleteModal.hide();
                
                // Afficher la notification
                document.getElementById('toastMessage').textContent = 'Formation supprimée avec succès!';
                document.getElementById('toastMessage').classList.add('text-success');
                notificationToast.show();
            } else {
                // Afficher l'erreur
                document.getElementById('toastMessage').textContent = 'Erreur: ' + (data.message || 'Impossible de supprimer la formation');
                document.getElementById('toastMessage').classList.add('text-danger');
                notificationToast.show();
            }
        })
        .catch(error => {
            console.error('Erreur:', error);
            document.getElementById('toastMessage').textContent = 'Erreur de communication avec le serveur';
            document.getElementById('toastMessage').classList.add('text-danger');
            notificationToast.show();
        });
    });

</script>

<!-- Script de validation -->
<script>
document.getElementById('formulaireFormation').addEventListener('submit', function(e) {
    const debut = new Date(document.getElementById('date_debut').value);
    const deroulement = new Date(document.getElementById('date_deroulement').value);
    
    // Vérifier que la date de début est avant la date de déroulement
    if (debut > deroulement) {
        e.preventDefault();
        alert("La date de début ne peut pas dépasser la date de déroulement.");
        return;
    }
    
    // Vérifier si l'employé est déjà inscrit à la formation sélectionnée
    const id_empl = document.getElementById('id_empl').value;
    const id_formation = document.getElementById('id_formation').value;
    
    // Récupérer toutes les lignes du tableau
    const tableRows = document.querySelectorAll('#dataTable tr:not(:first-child)');
    
    let formationExistante = false;
    
    tableRows.forEach(row => {
        const rowEmplId = row.getAttribute('data-id');
        const rowFormationId = row.getAttribute('data-formation');
        
        if (rowEmplId === id_empl && rowFormationId === id_formation) {
            formationExistante = true;
        }
    });
    
    if (formationExistante) {
        e.preventDefault();
        alert("Cet employé est déjà inscrit à cette formation.");
    }
});
</script>

   

<?php 
       include('foot.php');
    ?>

<?php $conn = null; ?>