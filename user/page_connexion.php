<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <Link rel="stylesheet" href="page_connexion.css">
    <title>Connexion</title>
</head>
 <body>
  
        <header>
            <div id="top">
                <div class="logo">
                    <img src="asecna-logo.png" alt="logo de Universe" class="logo_de_Universe" title="logo de Universe" >
                    <h1 class="titre_site"> Gestion des formations</h1>
                </div>
            </div>
        </header>
        <div class="picture">
    
            <div class="banniere_image">
                    <div class="fond_image">
                            <h1 class="titre_banniere"> ASECNA
                        <div class="slogan">Les routes du ciel notre métier</div>
                           </h1>
                    </div>
            </div>
            <div class="container">

                <form action="traitementAdmin.php" method="POST">
                   
                    
                
                        <div class="form-group">
                            <input type="text" placeholder=" Matricule" id="matricule" name="matricule" required>
                            <label class="form-label"> Matricule</label>
                        </div>
                        <div class="form-group">
                            <input type="password" placeholder="password" name="password" id="password" required>
                            <label class="form-label">password</label>
                        </div>                                                                             
                         
                        <button type="submit" class="valid">Se connecter</a></button>
                    

                </form>
            </div>               
         

            


            <footer class="information" style="border: 2px solid  rgb(13, 102, 132);">

                    <div class="retrouvez_nous">
            
                    <p > <h3 class="infos"> RETROUVEZ NOUS </h3></p>


                    </div>

        </footer>





        </div>



        <script>
            document.querySelector('form').addEventListener('submit', function(event) {
                var matricule = document.getElementById('matricule').value;
                var password = document.getElementById('password').value;
                if (!matricule || !password) {
                    alert('Veuillez remplir tous les champs.');
                    event.preventDefault();
                }
            });
        </script>

 </body>
 </html>