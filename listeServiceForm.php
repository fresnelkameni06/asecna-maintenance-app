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
                  ? $_SESSION['nom_empl'] 
                  : 'Utilisateur';

                  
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




?>


<!DOCTYPE html>
<html lang="fr" dir="ltr">
  <head>
    <meta charset="UTF-8" />
    <title>titre</title>
    <link rel="stylesheet" href="style.css" />
    <!-- Boxicons CDN Link -->
    <link
      href="https://unpkg.com/boxicons@2.0.7/css/boxicons.min.css"
      rel="stylesheet"
    />
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">

    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" rel="stylesheet">
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>


    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <style>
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
          <a href="formationEmpl.php" class="active">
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
            <a href="formations_statut.php">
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
          <span class="dashboard">Gestion formation</span>
        </div>
        <div class="search-box">
          <input type="text" id="searchInput" onkeyup="filtrerTableau()" placeholder="Recherche..." />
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
          <!-- Image de profil circulaire -->
          <img src="<?php echo htmlspecialchars($photoProfile); ?>" alt="Photo de profil">
          <span class="admin_name"><?php echo htmlspecialchars($nomUtilisateur); ?></span>
          
        </div>

      </nav>
<div class="home-content">
<?php
// Connexion à la base de données
include('db_connection.php');

// Vérifier si l'ID du service a été passé
if (isset($_POST['service'])) {
    $id_service = $_POST['service'];
} else {
    die("Aucun service sélectionné.");
}

// Récupérer le nom du service
$query_service = "SELECT nom_service FROM service WHERE id_service = '$id_service'";
$result_service = mysqli_query($conn, $query_service);
$nom_service = mysqli_fetch_assoc($result_service)['nom_service'];

// Récupérer les formations existantes pour ce service
$query = "SELECT * FROM formation WHERE id_service = '$id_service'";         
$result = mysqli_query($conn, $query);
?>

<div class="container d-flex flex-column justify-content-center align-items-center vh-100">
    <div class="card shadow-lg p-4 border-0" style="max-width: 600px; width: 100%;">
        <div class="card-header text-center text-white" style="background-color: #2c3e50;">
            <h3>Formations du service : <?php echo htmlspecialchars($nom_service); ?></h3>
        </div>
        <div class="card-body">
            <!-- Formulaire pour ajouter une formation -->
            <form id="formationForm">
                <div class="mb-3">
                    <label for="nom_formation" class="form-label fw-bold">Nom de la formation :</label>
                    <input type="text" name="nom_formation" id="nom_formation" class="form-control" required>
                    <input type="hidden" name="id_service" id="id_service" value="<?php echo $id_service; ?>">
                    <div id="error-message" class="text-danger mt-2" style="display: none;"></div>
                </div>
                <div class="text-center">
                    <button type="submit" name="action" class="btn text-white w-100" style="background-color: #8b5e3b;">Ajouter Formation</button>
                </div>
            </form>

            <!-- Tableau des formations existantes -->
            <h4 class="mt-4 text-center">Formations du service</h4>
            <div class="table-responsive">     
                <table id="dataTable" class="table table-bordered table-striped">
                    <thead class="text-white" style="background-color: #2c3e50;">
                        <tr>
                            <th>ID</th>
                            <th>Nom de la formation</th> 
                            <th>Action</th> 
                        </tr>
                    </thead>
                    <tbody>
                        <?php while ($row = mysqli_fetch_assoc($result)) : ?>
                            <tr>
                                <td><?php echo $row['id_formation']; ?></td>
                                <td class="nom_formation"><?php echo htmlspecialchars($row['nom_formation']); ?></td>
                               <td class="actions">
                                    <button class="btn btn-primary btn-sm btnEdit" data-bs-toggle="modal" data-bs-target="#editModal">
                                        <i class="fas fa-edit"></i>
                                    </button>
                                    <button class="btn btn-danger btn-sm btnDelete" data-id="<?= $row['id_formation']; ?>">
                                        <i class="fas fa-trash-alt"></i>
                                    </button>
                              </td>
                            </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>


<!-- Modal de modification -->
<div class="modal fade" id="editModal" tabindex="-1" aria-labelledby="editModalLabel" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="editModalLabel">Modifier Formation</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <form id="editForm">
                    <input type="hidden" id="edit_id" name="id_formation">
                    
                    <div class="mb-3">
                        <label for="edit_formation" class="form-label">Nom formation</label>
                        <input type="text" class="form-control" id="edit_formation" name="nom_formation" required>
                        <div id="edit-error-message" class="text-danger mt-2" style="display: none;"></div>
                    </div>
                    <button type="submit" class="btn btn-primary">Sauvegarder</button>
                </form>
            </div>
        </div>
    </div>
</div>

<!-- Modal de Suppression -->
<div class="modal fade" id="deleteModal" tabindex="-1" aria-labelledby="deleteModalLabel" aria-hidden="true">
  <div class="modal-dialog">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title" id="deleteModalLabel">Confirmer la Suppression</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
      </div>
      <div class="modal-body">
        <p>Voulez-vous vraiment supprimer cette formation ?</p>
        <input type="hidden" id="delete_id">
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Annuler</button>
        <button type="button" class="btn btn-danger" id="confirmDelete">Supprimer</button>
      </div>
    </div>
  </div>
</div>


<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script>
document.addEventListener("DOMContentLoaded", function () {
    // Récupérer tous les noms de formations existants
    function getAllFormationNames() {
        const names = [];
        document.querySelectorAll(".nom_formation").forEach(element => {
            names.push(element.innerText.trim().toLowerCase());
        });
        return names;
    }

    // Vérifier si le nom existe déjà (sans tenir compte de la casse)
    function isFormationNameExists(name, currentId = null) {
        let exists = false;
        const rows = document.querySelectorAll("tbody tr");
        
        rows.forEach(row => {
            const rowId = row.cells[0].innerText.trim();
            const rowName = row.querySelector(".nom_formation").innerText.trim().toLowerCase();
            
            // Si c'est une modification, on ignore la formation actuelle
            if (currentId && rowId === currentId) {
                return;
            }
            
            if (rowName === name.toLowerCase()) {
                exists = true;
                return;
            }
        });
        
        return exists;
    }

    // Gestion de la modification
    document.querySelectorAll(".btnEdit").forEach(button => {
        button.addEventListener("click", function () {
            let row = this.closest("tr");

            document.getElementById("edit_id").value = row.cells[0].innerText;
            document.getElementById("edit_formation").value = row.querySelector(".nom_formation").innerText;
            // Réinitialiser le message d'erreur
            document.getElementById("edit-error-message").style.display = "none";
        });
    });

    document.getElementById("editForm").addEventListener("submit", function (e) {
        e.preventDefault(); // Empêche le rechargement de la page

        const formationId = document.getElementById("edit_id").value;
        const formationName = document.getElementById("edit_formation").value.trim();
        const errorElement = document.getElementById("edit-error-message");
        
        // Vérifier si le nom existe déjà
        if (isFormationNameExists(formationName, formationId)) {
            errorElement.textContent = "Une formation avec ce nom existe déjà pour ce service.";
            errorElement.style.display = "block";
            return;
        }

        let formData = new FormData(this);

        fetch("updateForm.php", {
            method: "POST",
            body: formData
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                let rows = document.querySelectorAll("tbody tr");
                let row = null;

                rows.forEach(r => {
                    if (r.cells[0].innerText.trim() === formData.get("id_formation")) {
                        row = r;
                    }
                });

                if (row) {
                    row.querySelector(".nom_formation").innerText = formData.get("nom_formation");
                }
                alert("Formation mise à jour avec succès");
                // Fermer le modal
                let modal = bootstrap.Modal.getInstance(document.getElementById("editModal"));
                modal.hide();
            } else {
                errorElement.textContent = "Erreur : " + (data.message || "Une erreur est survenue");
                errorElement.style.display = "block";
            }
        })
        .catch(error => {
            console.error("Erreur AJAX :", error);
            errorElement.textContent = "Erreur de connexion. Veuillez réessayer.";
            errorElement.style.display = "block";
        });
    });

    // Gestion de la suppression
    let deleteId = null;

    // Quand on clique sur le bouton supprimer
    document.querySelectorAll(".btnDelete").forEach(button => {
        button.addEventListener("click", function() {
            deleteId = this.dataset.id;
            document.getElementById("delete_id").value = deleteId;
            let modal = new bootstrap.Modal(document.getElementById("deleteModal"));
            modal.show(); // Affiche le modal manuellement si nécessaire
        });
    });

    // Quand on clique sur "Confirmer la suppression"
    document.getElementById("confirmDelete").addEventListener("click", function() {
        if (!deleteId) return;

        fetch("deleteForm.php", {
            method: "POST",
            headers: { "Content-Type": "application/x-www-form-urlencoded" },
            body: `id=${deleteId}`
        })
        .then(response => response.json())
        .then(data => {
            if (data.status === "success") {
                // Supprimer la ligne du tableau en temps réel
                document.querySelector(`button[data-id='${deleteId}']`).closest("tr").remove();
                alert("La formation a été supprimée avec succès !");
                // Fermer le modal
                let modalElement = document.getElementById("deleteModal");
                let modalInstance = bootstrap.Modal.getInstance(modalElement);
                modalInstance.hide();
            } else {
                alert("Erreur lors de la suppression !");
            }
        })
        .catch(error => console.error("Erreur:", error));
    });
});
</script>

<script>
$(document).ready(function() {
    $("#formationForm").submit(function(event) {
        event.preventDefault(); // Empêcher le rechargement de la page

        var nomFormation = $("#nom_formation").val().trim();
        var idService = $("#id_service").val();
        var errorMsgElement = $("#error-message");
        
        // Vérifier si le champ est vide
        if (nomFormation === "") {
            errorMsgElement.text("Le nom de la formation est requis").show();
            return;
        }
        
        // Vérifier si le nom existe déjà dans le tableau
        var existingNames = [];
        $(".nom_formation").each(function() {
            existingNames.push($(this).text().trim().toLowerCase());
        });
        
        if (existingNames.includes(nomFormation.toLowerCase())) {
            errorMsgElement.text("Une formation avec ce nom existe déjà pour ce service.").show();
            return;
        }
        
        // Si tout est OK, cacher le message d'erreur
        errorMsgElement.hide();

        $.ajax({
            url: "listeTraitForm.php",
            type: "POST",
            data: { nom_formation: nomFormation, id_service: idService },
            dataType: "json",
            success: function(response) {
                if (response.status === "error") {
                    errorMsgElement.text(response.message || "Une erreur est survenue").show();
                } else if (response.id) {
                    // Ajout réussi
                    var newRow = '<tr>' +
                                 '<td>' + response.id + '</td>' +
                                 '<td class="nom_formation">' + response.nom_formation + '</td>' +
                                 '<td class="actions">' +
                                 '<button class="btn btn-primary btn-sm btnEdit" data-bs-toggle="modal" data-bs-target="#editModal">' +
                                 '<i class="fas fa-edit"></i></button> ' +
                                 '<button class="btn btn-danger btn-sm btnDelete" data-id="' + response.id + '">' +
                                 '<i class="fas fa-trash-alt"></i></button>' +
                                 '</td>' +
                                 '</tr>';
                    
                    $("#dataTable tbody").append(newRow);
                    $("#nom_formation").val(""); // Réinitialiser le champ
                    
                    // Réattribuer les gestionnaires d'événements aux nouveaux boutons
                    attachEventListeners();
                    
                    // Animation de succès
                    $("#dataTable tbody tr:last-child").addClass("table-success");
                    setTimeout(function() {
                        $("#dataTable tbody tr:last-child").removeClass("table-success");
                    }, 2000);
                } else {
                    errorMsgElement.text("Erreur : Réponse du serveur invalide.").show();
                }
            },
            error: function(xhr, status, error) {
                console.error(xhr.responseText);
                errorMsgElement.text("Erreur lors de l'ajout de la formation. Veuillez réessayer.").show();
            }
        });
    });
    
    // Fonction pour attacher les gestionnaires d'événements aux nouveaux boutons
    function attachEventListeners() {
        // Pour les boutons d'édition
        $(".btnEdit").off("click").on("click", function() {
            var row = $(this).closest("tr");
            $("#edit_id").val(row.find("td:first").text());
            $("#edit_formation").val(row.find(".nom_formation").text());
            $("#edit-error-message").hide();
        });
        
        // Pour les boutons de suppression
        $(".btnDelete").off("click").on("click", function() {
            var deleteId = $(this).data("id");
            $("#delete_id").val(deleteId);
            var deleteModal = new bootstrap.Modal(document.getElementById("deleteModal"));
            deleteModal.show();
        });
    }
    
    // Initialiser les gestionnaires d'événements
    attachEventListeners();
});
</script>

</div>
    </section>
<?php 
include('foot.php');
?>