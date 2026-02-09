function chargerFormations() {
    $.getJSON("get_formations_employe.php", function(data) {
        var tableBody = $("#formationsTableBody");
        tableBody.empty();
        
        $.each(data, function(index, formation) {
            var newRow = `<tr>
                <td>${formation.nom_empl} ${formation.prenom_empl}</td>
                <td>${formation.nom_formation}</td>
                <td>${formation.lieu}</td>
                <td>${formation.date_deroulement}</td>
                <td>${formation.numero_formation}</td>
                <td>${formation.statut}</td>
            </tr>`;
            tableBody.append(newRow);
        });
    });
}

// Charger les formations au chargement de la page
$(document).ready(function() {
    chargerOptions();
    chargerFormations();

    $("#ajouterFormation").click(function() {
        var id_empl = $("#id_empl").val();
        var id_formation = $("#id_formation").val();
        var lieu = $("#lieu").val();
        var date_deroulement = $("#date_deroulement").val();
        var numero_formation = $("#numero_formation").val();
        var statut = $("#statut").val();

        $.post("ajouter_ligne_formation.php", {
            id_empl: id_empl,
            id_formation: id_formation,
            lieu: lieu,
            date_deroulement: date_deroulement,
            numero_formation: numero_formation,
            statut: statut
        }, function(response) {
            if (response.success) {
                chargerFormations(); // Mettre à jour la liste sans recharger la page
            } else {
                alert(response.message);
            }
        }, "json");
    });
});
