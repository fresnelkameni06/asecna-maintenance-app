<!-- Dans votre dashboard.php, ajoutez cette section à la position appropriée -->

<?php
// Requête pour compter les employés soumis à un stage de perfectionnement
$perfectionnement_query = "SELECT COUNT(DISTINCT e.id_empl) as total FROM employe e
                           JOIN LIGNE_FORMATION lf ON e.id_empl = lf.id_empl
                           WHERE DATEDIFF(CURRENT_DATE, lf.date_deroulement) > 3650
                                 AND (YEAR(CURRENT_DATE) - YEAR(e.date_naissance)) < 57";
$perfectionnement_result = $conn->query($perfectionnement_query);
$perfectionnement_row = $perfectionnement_result->fetch_assoc();
$perfectionnement_count = $perfectionnement_row['total'];
?>

<!-- Carte pour les employés soumis à un stage de perfectionnement -->
<div class="col-xl-3 col-md-6 mb-4">
    <div class="card border-left-warning shadow h-100 py-2">
        <div class="card-body">
            <div class="row no-gutters align-items-center">
                <div class="col mr-2">
                    <div class="text-xs font-weight-bold text-warning text-uppercase mb-1">
                        Employés à perfectionner
                    </div>
                    <div class="h5 mb-0 font-weight-bold text-gray-800">
                        <?= $perfectionnement_count ?>
                    </div>
                </div>
                <div class="col-auto">
                    <i class="fas fa-user-graduate fa-2x text-gray-300"></i>
                </div>
            </div>
        </div>
        <a href="perfectionnement.php" class="card-footer text-center" style="text-decoration: none; background-color: rgb(8, 100, 131); color: white;">
            <span>Voir détails</span>
            <i class="fas fa-arrow-right"></i>
        </a>
    </div>
</div>