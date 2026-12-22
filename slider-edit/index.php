<?php
require __DIR__ . '/../includes/session.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: ../acces/index.php');
    exit;
}

header('Cache-Control: no-store, private');
?>
<!DOCTYPE html>
<html lang="fr">
  <head>
    <title>Edition du slider</title>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <meta name="theme-color" content="#000000" />


	<meta name="language" content="fr-FR">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Raleway:wght@400;500;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="../style.css">
    <link rel="stylesheet" href="./style.css">
    <link rel="icon" type="image/png" href="../logos/car.png">
    <script src="../conponents/gallery.js" defer></script>
  </head>

  <body class="sliderEdit">
    <div class="headerSlide">
      <a href="../"><img src="../logos/home.png"></a>
      <h2>Edition du slider</h2>
      <a href="../" class="forFun"><img src="../logos/home.png"></a>
    </div>
    <input type="file" accept="image/png, image/jpeg, image/webp" class="upload">
    <div class="collection">
    </div>

  </body>
</html>
