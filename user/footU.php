<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>


<script>
      let sidebar = document.querySelector(".sidebar");
      let sidebarBtn = document.querySelector(".sidebarBtn");
      sidebarBtn.onclick = function () {
        sidebar.classList.toggle("active");
        if (sidebar.classList.contains("active")) {
          sidebarBtn.classList.replace("bx-menu", "bx-menu-alt-right");
        } else sidebarBtn.classList.replace("bx-menu-alt-right", "bx-menu");
      };

// changement de titre lors du clic
      document.addEventListener("DOMContentLoaded", function () {
  const sidebarLinks = document.querySelectorAll(".nav-links li a");
  const dashboardTitle = document.querySelector(".dashboard");

  sidebarLinks.forEach((link) => {
    link.addEventListener("click", function () {
      const linkName = this.querySelector(".links_name").textContent;
      dashboardTitle.textContent = linkName;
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

    
  </body>
</html>
