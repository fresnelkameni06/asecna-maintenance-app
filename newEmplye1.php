<?php
include "functions.php";

// Récupérer les données pour affichage initial
$result = $conn->query("SELECT * FROM EMPLOYE");
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gestion des Données</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha3/dist/css/bootstrap.min.css" rel="stylesheet"> 
    <!-- FontAwesome-->
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" rel="stylesheet">
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
     <!-- Inclusion de Bootstrap CSS -->
   <!--<link rel="stylesheet" href="https://maxcdn.bootstrapcdn.com/bootstrap/4.5.2/css/bootstrap.min.css"> -->
  
  <!-- Inclusion de Popper.js et Bootstrap JS -->
   <script src="https://cdn.jsdelivr.net/npm/popper.js@1.16.1/dist/umd/popper.min.js"></script> 
   <script src="https://maxcdn.bootstrapcdn.com/bootstrap/4.5.2/js/bootstrap.min.js"></script>

    <style>
        body { font-family: Arial, sans-serif; margin: 20px; }
        .form-container { width: 40%; padding: 10px; border: 1px solid #ccc; background: #f9f9f9; border-radius: 5px; }
        input, button { width: 100%; padding: 8px; margin: 5px 0; border: 1px solid #ccc; border-radius: 5px; }
        table { width: 60%; border-collapse: collapse; margin-top: 10px; }
        th, td { border: 1px solid black; padding: 10px; text-align: center; }
        .search-container { display: flex; align-items: center; width: 30%; margin-bottom: 10px; border: 1px solid #ccc; padding: 5px; background: #fff; border-radius: 5px; }
        .search-container i { margin-right: 5px; color: gray; }
        #searchInput { width: 100%; border: none; outline: none; padding: 5px; font-size: 14px; }
        /*.edit-btn i {
        color: blue;
        cursor: pointer;
        margin-right: 10px;
    }
    .save-btn i { 
        color: green;
        cursor: pointer;
        margin-right: 10px;
    }
    .delete-btn i {
        color: red;
        cursor: pointer;
    }
   /*    input {
        width: 100%;
        border: none;
        background: transparent;
        outline: none;
    }*/
   .action-btn {
      border: none;
      background: none;
      cursor: pointer;
      font-size: 18px;
      margin: 0 5px;
    }
    .action-btn.edit { color: blue; }
    .action-btn.delete { color: red; }

    </style>
</head>
<body>

<h2>Ajout de Données</h2>

<div class="col-md-4">
                <!-- Formulaire d'ajout d'employé -->
                <form action="#" method="POST">
                    <div class="form-group">
                        <label for="matricule">Matricule</label>
                        <input type="text" class="form-control" id="matricule" name="matricule" required>
                    </div>
                    <div class="form-group">
                        <label for="nom">Nom</label>
                        <input type="text" class="form-control" id="nom" name="nom_empl" required>
                    </div>
                    
                    <div class="form-group">
                        <label for="prenom">Prénom</label>
                        <input type="text" class="form-control" id="prenom" name="prenom_empl" required>
                    </div>
                    <div class="form-group">
                        <label for="fonction">Fonction</label>
                        <input type="text" class="form-control" id="fonction" name="fonction_empl" required>
                    </div>
                    
                    <div class="form-group">
                        <label for="nationalite">Nationalité</label>
                        <input type="text" class="form-control" id="nationalite" name="nationalite" required>
                    </div>
                    <div class="form-group">
                        <label for="genre">Genre</label>
                        <select class="form-control" id="genre" name="genre_empl" required>
                            <option value="M">Masculin</option>
                            <option value="F">Féminin</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="date_naissance">Date de Naissance</label>
                        <input type="date" class="form-control" id="date_naissance" name="date_naissance" required>
                    </div>
                    <div class="form-group">
                        <label for="date_recrutement">Date de Recrutement</label>
                        <input type="date" class="form-control" id="date_recrutement" name="date_recrutement" required>
                    </div>
                    <?php
                            // Connexion à la base de données
                            $conn = new PDO('mysql:host=localhost;dbname=gestion_qualifs', 'root', '');
                            $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

                            // Récupérer les villes
                            $stmt_villes = $conn->query("SELECT id_ville, nom_ville FROM VILLE");
                            $villes= $stmt_villes->fetchAll(PDO::FETCH_ASSOC);

                            // Récupérer les services
                            $stmt_services = $conn->query("SELECT id_service, nom_service FROM SERVICE");
                            $services = $stmt_services->fetchAll(PDO::FETCH_ASSOC);
                            ?>
                    <div class="form-group">
                        <label for="id_ville">Ville</label>
                        <select class="form-control" id="id_ville" name="id_ville" required>
                            <option value="">Sélectionnez une ville</option>
                            <?php foreach ($villes as $ville): ?>
                                <option value="<?php echo htmlspecialchars($ville['id_ville']); ?>">
                                    <?php echo htmlspecialchars($ville['nom_ville']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="id_service">Service</label>
                        <select class="form-control" id="id_service" name="id_service" required>
                            <option value="">Sélectionnez un service</option>
                            <?php foreach ($services as $service): ?>
                                <option value="<?php echo htmlspecialchars($service['id_service']); ?>">
                                    <?php echo htmlspecialchars($service['nom_service']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="grade">Grade</label>
                        <input type="text" class="form-control" id="grade" name="grade" required>
                    </div>
                    <button type="submit" class="btn btn-primary btn-block" name="action" value="ajouter">Ajouter</button>
                </form>
            </div>

<h2>Tableau des Données</h2>

<div class="search-container">
    <i class="fas fa-search"></i>
    <input type="text" id="searchInput" onkeyup="filtrerTableau()" placeholder="Rechercher...">
</div>

<div class="col-md-8">
                <!-- Liste des employés -->
                <table class="table table-striped">
                    <thead>
                        <tr>
                            <th>Matricule</th>
                            <th>Nom</th>
                            <th>Prénom</th>
                            <th>Fonction</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <?php
                        // Connexion à la base de données
                        $conn = new PDO('mysql:host=localhost;dbname=gestion_qualifs', 'root', '');
                        $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
                        
                       
                        ?>
                    <tbody>
                        <?php 
                         // Récupérer les employés
                         $stmt = $conn->query("SELECT * FROM EMPLOYE");
                         $employes = $stmt->fetchAll(PDO::FETCH_ASSOC);
                        ?>
                        
                        <!-- Les données des employés seront insérées ici dynamiquement -->
                        
                            <?php foreach ($employes as $employe): ?>
                                <tr>
                                <form action="#" method="POST">
                                    <td><?php echo htmlspecialchars($employe['matricule']); ?></td>
                                    <td><?php echo htmlspecialchars($employe['nom_empl']); ?></td>
                                    <td><?php echo htmlspecialchars(string: $employe['prenom_empl']); ?></td>
                                    <td><?php echo htmlspecialchars($employe['fonction_empl']); ?></td>
                                    <td>
                                        
                                    <input type="submit" name="modifier" value="Modifier">&nbsp;&nbsp;
                                    <input type="submit" name="supprimer" class="btn btn-danger btn-sm" onclick="return confirm('Êtes-vous sûr de vouloir supprimer cet employé ?')" value="Supprimer">&nbsp;&nbsp;

                                         
                                    </td>
                                    </form>
                                </tr>
                            <?php endforeach; ?>
                        

                    </tbody>
                    
                </table>
            </div>
<script>
$(document).ready(function() {
    $("#ajoutForm").submit(function(event) {
        event.preventDefault(); // Empêcher le rechargement

        // Récupération des valeurs du formulaire
        let nom = $("#nom").val();
        let valeur = $("#valeur").val();
        let categorie = $("#categorie").val();

        // Envoi des données en AJAX
        $.ajax({
            url: "ajouter.php",
            type: "POST",
            data: { nom: nom, valeur: valeur, categorie: categorie },
            dataType: "json",
            success: function(response) {
                if (response.success) {
                    // Ajout de la nouvelle ligne au tableau
                    let newRow = `<tr>
                        <td>${response.data.id}</td>
                        <td>${response.data.nom}</td>
                        <td>${response.data.valeur}</td>
                        <td>${response.data.categorie}</td>
                    </tr>`;
                    $("#dataTable tbody").append(newRow);

                    // Vider le formulaire après ajout
                    $("#ajoutForm")[0].reset();
                } else {
                    alert("Erreur lors de l'ajout !");
                }
            }
        });
    });
});

// Fonction de recherche dynamique
function filtrerTableau() {
    let filter = document.getElementById("searchInput").value.toUpperCase();
    let table = document.getElementById("dataTable");
    let tr = table.getElementsByTagName("tr");

    for (let i = 1; i < tr.length; i++) {
        let rowVisible = false;
        let td = tr[i].getElementsByTagName("td");

        for (let j = 0; j < td.length; j++) {
            let txtValue = td[j].textContent || td[j].innerText;
            if (txtValue.toUpperCase().indexOf(filter) > -1) {
                rowVisible = true;
                break;
            }
        }

        tr[i].style.display = rowVisible ? "" : "none";
    }
}
</script>
<!-- Modal pour la modification -->
<div class="modal fade" id="editModal" tabindex="-1" role="dialog" aria-labelledby="editModalLabel" aria-hidden="true">
    <div class="modal-dialog" role="document">
      <form id="editForm">
        <div class="modal-content">
          <div class="modal-header">
            <h5 class="modal-title" id="editModalLabel">Modifier la donnée</h5>
            <button type="button" class="close" data-dismiss="modal" aria-label="Fermer">
              <span aria-hidden="true">&times;</span>
            </button>
          </div>
          <div class="modal-body">
            <input type="hidden" id="editId" name="id">
            <div class="form-group">
              <label for="editNom">Nom</label>
              <input type="text" class="form-control" id="editNom" name="nom" required>
            </div>
            <div class="form-group">
              <label for="editValeur">Valeur</label>
              <input type="number" class="form-control" id="editValeur" name="valeur" required>
            </div>
            <div class="form-group">
              <label for="editCategorie">Catégorie</label>
              <input type="text" class="form-control" id="editCategorie" name="categorie" required>
            </div>
          </div>
          <div class="modal-footer">
            <button type="button" class="btn btn-secondary" data-dismiss="modal">Annuler</button>
            <button type="submit" class="btn btn-primary">Enregistrer</button>
          </div>
        </div>
      </form>
    </div>
  </div>
  
  <!-- Modal de confirmation pour la suppression -->
  <div class="modal fade" id="deleteModal" tabindex="-1" role="dialog" aria-labelledby="deleteModalLabel" aria-hidden="true">
    <div class="modal-dialog" role="document">
      <div class="modal-content">
        <div class="modal-header">
          <h5 class="modal-title" id="deleteModalLabel">Confirmation de suppression</h5>
          <button type="button" class="close" data-dismiss="modal" aria-label="Fermer">
            <span aria-hidden="true">&times;</span>
          </button>
        </div>
        <div class="modal-body">
          Voulez-vous vraiment supprimer cette donnée ?
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-secondary" data-dismiss="modal">Annuler</button>
          <button type="button" class="btn btn-danger" id="confirmDelete">Supprimer</button>
        </div>
      </div>
    </div>
  </div>
  
  <!-- Script JavaScript pour gérer les modals et AJAX -->
  <script>
    $(document).ready(function(){
      var deleteId; // Variable pour conserver l'ID à supprimer
      
      // Lors du clic sur le bouton Modifier, ouvrir le modal avec les données pré-remplies
      $(".btnEdit").on("click", function(){
        var row = $(this).closest("tr");
        var id = row.data("id");
        var nom = row.find(".nom").text();
        var valeur = row.find(".valeur").text();
        var categorie = row.find(".categorie").text();
        
        // Remplir le modal
        $("#editId").val(id);
        $("#editNom").val(nom);
        $("#editValeur").val(valeur);
        $("#editCategorie").val(categorie);
        
        // Ouvrir le modal
        $("#editModal").modal("show");
      });
      
      // Lors de la soumission du formulaire de modification
      $("#editForm").on("submit", function(e){
        e.preventDefault();
        var formData = $(this).serialize();
        $.ajax({
          url: "update.php",
          method: "POST",
          data: formData,
          dataType: "json",
          success: function(response){
            if(response.success){
              // Mettre à jour la ligne dans le tableau
              var id = $("#editId").val();
              var row = $('tr[data-id="'+id+'"]');
              row.find(".nom").text($("#editNom").val());
              row.find(".valeur").text($("#editValeur").val());
              row.find(".categorie").text($("#editCategorie").val());
              
              // Fermer le modal
              $("#editModal").modal("hide");
            } else {
              alert("Erreur lors de la mise à jour");
            }
          },
          error: function(){
            alert("Erreur AJAX lors de la mise à jour");
          }
        });
      });
      
      // Lors du clic sur le bouton Supprimer, ouvrir le modal de confirmation
      $(".btnDelete").on("click", function(){
        var row = $(this).closest("tr");
        deleteId = row.data("id");
        $("#deleteModal").modal("show");
      });
      
      // Lorsque l'utilisateur confirme la suppression dans le modal
      $("#confirmDelete").on("click", function(){
        $.ajax({
          url: "delete.php",
          method: "POST",
          data: { id: deleteId },
          dataType: "json",
          success: function(response){
            if(response.success){
              $('tr[data-id="'+deleteId+'"]').remove();
              $("#deleteModal").modal("hide");
            } else {
              alert("Erreur lors de la suppression");
            }
          },
          error: function(){
            alert("Erreur AJAX lors de la suppression");
          }
        });
      });
    });
  </script>
  

</body>
</html>