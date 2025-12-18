<?php
session_start();

// Load environment variables from .env file
if (file_exists('.env')) {
    $env = file('.env', FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    foreach ($env as $line) {
        if (strpos($line, '=') !== false && strpos($line, '#') !== 0) {
            list($key, $value) = explode('=', $line, 2);
            $_ENV[$key] = $value;
            putenv("$key=$value");
        }
    }
}
$conn = new mysqli($servername, $username, $password, $dbname);

if ($conn->connect_error) {
    die("Bağlantı başarısız: " . $conn->connect_error);
}

$hata_mesaji = "";
$basari_mesaji = "";

// Üye Giriş
if (isset($_POST["giris"])) {
    $kullaniciadi = trim($_POST["kullaniciadi"]);
    $sifre = trim($_POST["password"]);
    if (empty($kullaniciadi) || empty($sifre)) {
        $hata_mesaji = "<p style='color:red; text-align:center;'>Lütfen tüm alanları doldurunuz.</p>";
    } else {
        $kullaniciadi = $conn->real_escape_string($kullaniciadi);
        $sifre = $conn->real_escape_string($sifre);

        $sorgu = "SELECT * FROM uyeler WHERE kullanici = '$kullaniciadi' AND sifre = '$sifre'";

        $sonuc = $conn->query($sorgu);

        if ($sonuc->num_rows == 1) {
            $uye = $sonuc->fetch_assoc();
             
            session_regenerate_id(true);
            
            //Aktif oturum kaydet
            if (!isset($_SESSION['active_sessions'])) {
                $_SESSION['active_sessions'] = [];
            }

            $_SESSION['active_sessions'][session_id()] = [
                'kullanici_adi' => $uye['kullanici'],
                'login_time' => time()
            ];
             $_SESSION['kullanici_adi'] = $uye['kullanici'];
            $basari_mesaji = "<p style='color:green; text-align:center;'>Giriş başarılı! Hoş geldiniz, " . htmlspecialchars($uye['kullanici']) . ".</p>";

            header("Location: index.php");
            exit;
        } else {
            $hata_mesaji = "<p style='color:red; text-align:center;'>Giriş başarısız. Kullanıcı adı veya şifre hatalı.</p>";
        }
    }
}
//COOKİES
function trackUserInteraction($event, $data = []) {
    $cookieName = 'user_interactions';
    $interactions = isset($_COOKIE[$cookieName]) ? json_decode($_COOKIE[$cookieName], true) : [];
    $interactions[] = ['time' => time(), 'event' => $event, 'data' => $data];
   
    setcookie($cookieName, json_encode($interactions), time() + (86400 * 30), "/"); 
}
if (!isset($_COOKIE['first_visit'])) {
  setcookie('first_visit', 'true', time() + (86400 * 30), "/"); 
  trackUserInteraction('page_load', ['page' => $_SERVER['REQUEST_URI']]);
}
 if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['giris'])) {
   trackUserInteraction('login_attempt', ['username' => $_POST['kullaniciadi']]);
}
?>
<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Cosmic Books Store - Üye Girişi</title>
    <link rel="stylesheet" href="css/stil.css">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-T3c6CoIi6uLrA9TneNEoa7RxnatzjcDSCmG1MXxSR1GAsXEV/Dwwykc2MPK8M2HN" crossorigin="anonymous">
    <style>
        #apple li a:hover {
            background-color: gray;
        }
        .card:hover {
            box-shadow: 1px 1px 20px paleturquoise;
        }
    </style>
</head>
<body style="background-color: #fffaf0; color: black;">
  <header style="background-color:rgb(16, 64, 84);">
        <div class="container">
            <div class="row">
              <div class="col-4">
                <img src="images/kitap.jpg"  alt="..." style="width:150px; margin: 0px; float:unset; padding:0%;">
              </div>
              <div class="col-8">
              <nav class="navbar navbar-expand-lg bg-body-tertiary" style="background-color:rgb(16, 64, 84); margin:25px;">
    <div class="container-fluid">
      <a class="navbar-brand" href="http://localhost:8080/proje/index.php">ANASAYFA</a>
      <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarSupportedContent" aria-controls="navbarSupportedContent" aria-expanded="false" aria-label="Toggle navigation">
        <span class="navbar-toggler-icon"></span>
      </button>
      <div class="collapse navbar-collapse" id="navbarSupportedContent">
        <ul class="navbar-nav me-auto mb-2 mb-lg-0">
          <li class="nav-item">
            <a class="nav-link active" aria-current="page" href="http://localhost:8080/proje/adminpaneli.php">İŞLEMLER</a>
          </li>
          <li class="nav-item">
            <a class="nav-link" href="#">SEPET</a>
          </li>
          <li class="nav-item dropdown">
            <a class="nav-link dropdown-toggle" href="#" role="button" data-bs-toggle="dropdown" aria-expanded="false">
              OTURUM
            </a>
            <ul class="dropdown-menu">
              <li><a class="dropdown-item" href="http://localhost:8080/proje/kayit.php">Kayıt OL</a></li>
              <li><a class="dropdown-item" href="http://localhost:8080/proje/uyegirisi.php">Üye Girişi</a></li>
              <li><hr class="dropdown-divider"></li>
              <li><a class="dropdown-item" href="yenioturum.php">Oturumlar</a></li>
            </ul>
          </li>
          <li class="nav-item">
            <a class="nav-link disabled" aria-disabled="true">Disabled</a>
          </li>
        </ul>
        <form class="d-flex" role="search">
          <input class="form-control me-2" type="search" placeholder="arama" aria-label="Search">
          <button class="btn btn-outline-success" type="submit">ARA</button>
        </form>
      </div>
    </div>
  </nav>
              </div>
            </div>
        </div>
        </header>
<article style="margin:50px;">
    <div class="container">
        <div class="row">
            <div class="col-12">
                <h2><i>ÜYE GİRİŞİ</i></h2>
                <hr>
                 <?php if (!empty($basari_mesaji)) echo $basari_mesaji; ?>
                <?php if (!empty($hata_mesaji)) echo $hata_mesaji; ?>
            </div>
        </div>
        <form method="post" action="uyegirisi.php">
            <table width="400" height="252" align="center">
                <tr>
                    <td>Kullanıcı Adı</td>
                    <td>:</td>
                    <td><input type="text" name="kullaniciadi" id="kullaniciadi" /></td>
                </tr>
                <tr>
                    <td>Şifre</td>
                    <td>:</td>
                    <td><input type="password" name="password" id="password" /></td>
                </tr>
                <tr>
                    <td colspan="3"><input type="submit" name="giris" id="giris" value="Giriş Yap" /></td>
                </tr>
            </table>
        </form>
    </div>
</article>
<script src="https://cdn.jsdelivr.net/npm/@popperjs/core@2.11.8/dist/umd/popper.min.js" integrity="sha384-I7E8VVD/ismYTF4hNIPjVp/Zjvgyol6VFvRkX/vR+Vc4jQkC+hVqc2pM8ODewa9r" crossorigin="anonymous"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.min.js" integrity="sha384-BBtl+eGJRgqQAUMxJ7pMwbEyER4l1g+O15P+16Ep7Q9Q+zqX6gSbd85u4mG4QzX+" crossorigin="anonymous"></script>
</body>
</html>