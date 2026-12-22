<?php
$dotenvValues = [];
$dotenvPath = __DIR__ . '/.env';

if (is_file($dotenvPath)) {
    $dotenvLines = file($dotenvPath, FILE_IGNORE_NEW_LINES);
    if ($dotenvLines === false) {
        error_log('Unable to read the .env configuration file.');
        http_response_code(500);
        exit('Impossible de lire la configuration de la base de données.');
    }

    foreach ($dotenvLines as $line) {
        if (preg_match('/^(?:export\s+)?([A-Za-z_][A-Za-z0-9_]*)\s*=\s*(.*)$/', trim($line), $matches) !== 1) {
            continue;
        }

        if (!in_array($matches[1], ['DB_HOST', 'DB_PORT', 'DB_NAME', 'DB_USER', 'DB_PASSWORD'], true)) {
            continue;
        }

        $value = trim($matches[2]);
        $quote = substr($value, 0, 1);
        if (strlen($value) >= 2 && ($quote === '"' || $quote === "'") && substr($value, -1) === $quote) {
            $value = substr($value, 1, -1);
        } else {
            $value = preg_replace('/\s+#.*$/', '', $value);
        }

        $dotenvValues[$matches[1]] = $value;
    }
}

$getDatabaseSetting = static function ($name, $default = null) use ($dotenvValues) {
    $environmentValue = getenv($name);
    return $environmentValue !== false ? $environmentValue : ($dotenvValues[$name] ?? $default);
};

$databaseHost = $getDatabaseSetting('DB_HOST', 'localhost');
$databasePort = $getDatabaseSetting('DB_PORT', '3306');
$databaseName = $getDatabaseSetting('DB_NAME', 'mari_mmorgane');
$databaseUser = $getDatabaseSetting('DB_USER');
$databasePassword = $getDatabaseSetting('DB_PASSWORD');

if ($databaseUser === null || $databasePassword === null) {
    error_log('Database configuration is missing DB_USER or DB_PASSWORD.');
    http_response_code(500);
    exit('La connexion à la base de données n’est pas configurée.');
}

try {
    $pdo = new PDO(
        "mysql:host={$databaseHost};port={$databasePort};dbname={$databaseName};charset=utf8mb4",
        $databaseUser,
        $databasePassword,
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        ]
    );

    $sliderImages = $pdo
        ->query('SELECT id, image_path, alt_text, position FROM slider ORDER BY position')
        ->fetchAll();
    $carImages = $pdo
        ->query('SELECT id, image_path, alt_text, position FROM images_voiture ORDER BY position')
        ->fetchAll();
} catch (PDOException $exception) {
    error_log('Image database query failed: ' . $exception->getMessage());
    http_response_code(500);
    exit('Impossible de charger les images.');
}
?>
<!DOCTYPE html>
<html lang="fr">

<head>
    <title>Mariage en Morgan</title>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <meta name="theme-color" content="#000000" />
    <meta
        name="description"
        content="Location de Morgan pour evenements" />
    <meta name="robots" content="all" />
    <meta name="language" content="fr-FR">

    <meta property="og:site_name" content="Mariage en Morgan" />
    <meta property="og:type" content="website" />
    <meta property="og:url" content="http://www.mariage-en-morgan.fr" />
    <meta property="og:title" content="Mariage en Morgan" />
    <meta property="og:description" content="Offrez-vous un événement d’exception en Morgan." />
    <meta property="og:image" content="<?= htmlspecialchars($carImages[0]['image_path'] ?? '', ENT_QUOTES, 'UTF-8') ?>" />
    <meta property="fb:app_id" content="00001" />
    <meta name="twitter:card" content="summary_large_image" />
    <meta name="twitter:site" content="@monCompteTwitter" />
    <meta name="twitter:title" content="Mariage en Morgan" />
    <meta name="twitter:description" content="Offrez-vous un événement d’exception en Morgan." />
    <meta name="twitter:image" content="<?= htmlspecialchars($carImages[0]['image_path'] ?? '', ENT_QUOTES, 'UTF-8') ?>" />
    <meta name="twitter:url" content="http://www.mariage-en-morgan.fr" />

    <script src="./conponents/smtp.js" defer></script>
    <script src="./conponents/slider.js" defer></script>
    <script src="./conponents/pictures.js" defer></script>
    <script src="./conponents/pictureClick.js" defer></script>
    <script src="./conponents/connect.js" defer></script>
    <script>
        window.siteImages = <?= json_encode(
                                ['slider' => $sliderImages, 'imagesVoiture' => $carImages],
                                JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT
                            ) ?>;
    </script>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Raleway:wght@400;500;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="./style.css">
    <link rel="icon" type="image/png" href="./logos/car.png">
</head>

<div class="hidden">
    <div itemscope="" itemtype="https://schema.org/LocalBusiness">
        <span itemprop="name"><a href="http://www.mariage-en-morgan.fr" itemprop="Url" title="Mariage en Morgan">Offrez-vous un événement d’exception en Morgan.</a></span>
        <span itemprop="description">Offrez-vous un événement d’exception en Morgan.</span>
    </div>
    <div itemprop="address" itemscope="" itemtype="https://schema.org/PostalAddress">
        <span itemprop="postalCode">60700</span>
        <span itemprop="addressLocality">Pont Ste Maxence</span>
    </div>
    <div itemprop="geo" itemscope="" itemtype="https://schema.org/GeoCoordinates">
        <meta itemprop="latitude" content="49.3097" />
        <meta itemprop="longitude" content="2.6029" />
    </div>
</div>

<body>
    <div class="modale hidden">
        <img class="cross" src="./logos/Cross.png">
        <img class="photoModal" src="./photos_voiture/acceuil/pic1.jpg">
    </div>
    <div class="body">
        <div class="main-container" id="Home">
            <div id="banner" class="slider">

                <img src="./logos/arrow_left.png" class="arrow_left arrow" alt="logo arrow left">
                <img src="./logos/arrow_right.png" class="arrow_right arrow" alt="logo arrow right">
                <button><img src="./logos/plume.png" class="plume sliderEdit hidden" alt="logo plume"></button>
                <div class="dots">
                </div>
            </div>

            <div class="All">
                <aside class="liens">
                    <nav>
                        <a class="navlogo" href="#Home"><img title="Home" class="img" src="./logos/home.png" alt="logo home"></a>
                        <a class="navlogo" href="#voiture"><img title="Morgan" class="img" src="./logos/car.png" alt="logo car"></a>
                        <a class="navlogo" href="#photo"><img title="Photo" class="img" src="./logos/camera.png" alt="logo camera"></a>
                        <a class="navlogo" href="#video"><img title="video" class="img" src="./logos/video.png" alt="logo video"></a>
                        <a class="navlogo" href="#contact"><img title="Contact" class="img" src="./logos/telephone(1).png" alt="logo phone"></a>
                        <a class="navlogo" href="https://www.facebook.com/MORGAN02022020" target="_blank"><img class="logoFacebook" title="Facebook" src="./logos/logo-facebook-noir.png" alt="logo facebook"></a>
                        <a class="navlogo" href="https://www.mariages.net/voiture-mariage/antoine-aubree--e299370" target="_blank"><img class="logoFacebook" src="./logos/logo-website-file-globe-icon-svg-wikimedia-commons-21.png" alt="logo website"></a>
                        <button class="navlogo logOut hidden"><img class="logoLogOut" src="./logos/logout.png" alt="logo log out"></button>
                    </nav>
                </aside>
                <div class="main">
                    <div class="slider">
                        <h1>Offrez-vous un événement d’exception .</h1>
                        <p class="intro"> En organisant votre mariage, vous vous attendez certainement à rendre ce jour prestigieux et plein d'originalité : il est fondamental de penser aux moindres détails. Soignez le moment de votre arrivée : c'est la meilleure manière d'éblouir vos invités et de leur laisser un souvenir mémorable. Avec la splendide voiture de collection et de prestige proposée par Antoine Aubree, vous allez vous démarquer .
                        </p>
                        <div class="moustaches">
                            <img class="enTete" src="./logos/frise.png" id="voiture" alt="decoration">
                        </div>
                    </div>
                    <h2>Location de voiture avec chauffeur</h1>
                        <div class="corp">
                            <section class="texte">
                                <p class="paragraphe">Services proposés Antoine Aubree vous accompagnera au volant de cette magnifique décapotable modèle 1936 Morgan Plus4 Tourer 4 places, dont vous garderez un souvenir inoubliable par un reportage photo.</p>
                                <p>C’est un cabriolet atypique en parfait état donnant une note particulière d’élégance à votre cérémonie.</p>
                                <p>Il est très apprécié lors des Mariages à forte image de rêve en vous laissant ainsi qu'à votre entourage un souvenir inoubliable.</p>
                                <p>Le véhicule est mis à votre disposition pour un forfait de 120 kilomètres et de 5 heures dans le sud de l'Oise et alentours (dans la Somme, l'Aisne, le Val-d'Oise et sur Paris) à partir de <strong>480 €</strong> y compris un reportage photo spécifique personnalisé par mes soins étant photographe averti.</p>
                                <p>Antoine reste à votre disposition pour plus de détails en vous proposant une prestation à la carte (décoration, fleurissement et tenue du chauffeur ...) .</p>
                                <p>Une variante possible en plus du reportage photo je peux vous conduire en tenue écossaise (kilt, Glengarry...) et vous réaliser une aubade (Amazing Grace) à la cornemuse écossaise.</p>
                            </section>
                            <section class="photo">
                                <div class="unePhoto">
                                    <img class="photoVoiture photo0" src="" alt="car picture 1">
                                    <button class="btn0"><img src="./logos/plume.png" class="plume firstEdit0 hidden" alt="logo plume"></button>
                                </div>
                                <div class="unePhoto">
                                    <img class="photoVoiture photo1" src="" alt="car picture 2">
                                    <button class="btn1"><img src="./logos/plume.png" class="plume firstEdit1 hidden" alt="logo plume"></button>
                                </div>
                                <div class="unePhoto">
                                    <img class="photoVoiture photo2" src="" alt="car picture 3">
                                    <button class="btn2"><img src="./logos/plume.png" class="plume firstEdit2 hidden" alt="logo plume"></button>
                                </div>
                                <div class="unePhoto">
                                    <img class="photoVoiture photo3" src="" alt="car picture 4">
                                    <button class="btn3"><img src="./logos/plume.png" class="plume firstEdit3 hidden" alt="logo plume"></button>
                                </div>

                            </section>
                        </div>
                        <div class="corp__photo" id="photo">
                            <section class="texte__photo">
                                <div class="moustaches">
                                    <img class="enTete" src="./logos/frise.png" alt="decoration">
                                </div>
                                <h3>Un look de sportives d’antan .</h1>
                                    <p class="paragraphe">le 27 décembre 1936 Morgan présentait sa première voiture à 4 roues le "4/4". Le nom venait de 4 roues et 4 cylindres La production 4/4 s'est étendue sur 82 ans ce qui en fait la plus longue série de voitures de tourisme de l'histoire.</p>
                                    <p class="historiqueStrong"></p>
                                    <p>C’est une voiture qui comprend une structure en bois de frêne et des panneaux de carrosserie en alu comportant des châssis en alu ou en acier pour être plus solide La voiture Morgan est fabriquée à la main Morgan Motor Company continue de produire ses véhicules d'exception dans la pure tradition britannique. </p>
                                    <p>Morgan continue de façonner des voitures de sport et de prestige .</p>
                                    <div class="pictureContainer">
                                        <img src="" class="firstPic photo4" alt="car big picture">
                                        <button class="btn4"><img src="./logos/plume.png" class="plume firstEdit4 hidden" alt="logo  plume hidden"></button>
                                        <input type="file" class="uploadFullPic">
                                    </div>
                            </section>
                            <section class="photo__photo">
                                <div class="unePhoto2">
                                    <img class="photoVoiture2 photo5" src="" alt="car picture 5">
                                    <button class="btn5"><img src="./logos/plume.png" class="plume firstEdit5 hidden" alt="logo plume"></button>
                                </div>
                                <div class="unePhoto2">
                                    <img class="photoVoiture2 photo6" src="" alt="car picture 6">
                                    <button class="btn6"><img src="./logos/plume.png" class="plume firstEdit6 hidden" alt="logo plume"></button>
                                </div>
                                <div class="unePhoto2">
                                    <img class="photoVoiture2 photo7" src="" alt="car picture 7">
                                    <button class="btn7"><img src="./logos/plume.png" class="plume firstEdit7 hidden" alt="logo plume"></button>
                                </div>
                            </section>
                            <section class="photo__photo">
                                <div class="unePhoto2">
                                    <img class="photoVoiture2 photo8" src="" alt="car picture 8">
                                    <button class="btn8"><img src="./logos/plume.png" class="plume firstEdit8 hidden" alt="logo plume"></button>
                                </div>
                                <div class="unePhoto2">
                                    <img class="photoVoiture2 photo9" src="" alt="car picture 9">
                                    <button class="btn9"><img src="./logos/plume.png" class="plume firstEdit9 hidden" alt="logo plume"></button>
                                </div>
                                <div class="unePhoto2">
                                    <img class="photoVoiture2 photo10" src="" alt="car picture 10">
                                    <button class="btn10"><img src="./logos/plume.png" class="plume firstEdit10 hidden" alt="logo plume"></button>
                                </div>
                            </section>
                            <section class="photo__photo">
                                <div class="unePhoto2">
                                    <img class="photoVoiture2 photo11" src="" alt="car picture 11">
                                    <button class="btn11"><img src="./logos/plume.png" class="plume firstEdit11 hidden" alt="logo plume"></button>
                                </div>
                                <div class="unePhoto2">
                                    <img class="photoVoiture2 photo12" src="" alt="car picture 12">
                                    <button class="btn12"><img src="./logos/plume.png" class="plume firstEdit12 hidden" alt="logo plume"></button>
                                </div>
                                <div class="unePhoto2">
                                    <img class="photoVoiture2 photo13" src="" alt="car picture 13">
                                    <button class="btn13"><img src="./logos/plume.png" class="plume firstEdit13 hidden" alt="logo plume"></button>
                                </div>
                            </section>
                        </div>
                        <div id="video">
                            <div class="moustaches">
                                <img class="enTete" src="./logos/frise.png" alt="decoration">
                            </div>
                            <h4>En vidéo</h1>
                                <iframe class="video" width="560" height="315" src="https://www.youtube.com/embed/videoseries?si=z8iFcIirnas-GcaF&amp;list=PLYtT-ykUo7Ze9K09pS_hsnGk0DOswJvAw" title="YouTube video player" frameborder="0" allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture; web-share" referrerpolicy="strict-origin-when-cross-origin" allowfullscreen></iframe>
                        </div>
                        <div class="contact" id="contact">
                            <div class="moustaches">
                                <img class="enTete" src="./logos/frise.png" alt="decoration">
                            </div>
                            <form>
                                <h1>Contact</h1>

                                <div class="telAndMail">
                                    <input type="email" class="email" placeholder="e-mail">
                                    <input type="tel" class="tel" placeholder="telephone">
                                </div>
                                <div>
                                    <textarea class="message" placeholder="Contactez moi et n'oubliez pas de me laisser votre nom et e-mail (ou telephone) afin que je puisse vous repondre ."></textarea>
                                </div>
                                <p class="error"></p>
                                <div class="input">
                                    <input type="submit" class="send" value="Envoyer le formulaire">
                                </div>
                            </form>
                        </div>
                        <footer>
                            <a href="https://pierre-le-developpeur.com/" target="_blank" class="lienFooter">
                                <p>© : L'araignée</p>
                            </a>
                        </footer>
                </div>
            </div>
        </div>
    </div>
</body>

</html>