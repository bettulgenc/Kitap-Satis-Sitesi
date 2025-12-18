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
    die("Veritabanı bağlantısı başarısız: " . $conn->connect_error);
}

$kayit_mesaji = "";
$hata_mesajlari = [];

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $isim = $_POST['isim'] ?? '';
    $email = $_POST['email'] ?? '';
    $kullanici = $_POST['kullaniciismi'] ?? '';
    $sifre = $_POST['sifre'] ?? '';

    if (empty($isim)) {
        $hata_mesajlari[] = "İsim-Soyisim alanı boş olamaz.";
    }
    if (empty($email)) {
        $hata_mesajlari[] = "E-Mail alanı boş olamaz.";
    } else if (!strpos($email, '@')) {
          $hata_mesajlari[] = "E-Mail adresi '@' işareti içermelidir.";
    }
    if (empty($kullanici)) {
        $hata_mesajlari[] = "Kullanıcı Adı alanı boş olamaz.";
    }
      if (empty($sifre)) {
          $hata_mesajlari[] = "Şifre alanı boş olamaz.";
      }else if(strlen($sifre) < 6){
          $hata_mesajlari[] = "Şifre en az 6 karakter olmalıdır";
      }

    if (empty($hata_mesajlari)) {
        $sql = "INSERT INTO uyeler (isim, email, kullanici, sifre) VALUES (?, ?, ?, ?)";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("ssss", $isim, $email, $kullanici, $sifre);

        if ($stmt->execute()) {
            $kayit_mesaji = "Kayıt işlemi başarıyla gerçekleşti.";
        } else {
            $kayit_mesaji = "Kayıt işlemi başarısız oldu: " . $stmt->error;
        }
        $stmt->close();
    }
}

$conn->close();
// COOKİES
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
  if(isset($_POST['aramabutonu'])){
   trackUserInteraction('search_performed', ['keyword' => $_POST['arananKelime']]);
  }
  if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['email']) && isset($_POST['feedback'])) {
    trackUserInteraction('feedback_submitted',['email' => $_POST['email']]);
  }
  // Duyuru
  $duyuruDosyasi = 'duyuru.txt';
  
  if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['duyuruMetni'])) {
      $yeniDuyuru = $_POST['duyuruMetni'] ?? '';
       if (!empty($yeniDuyuru)) {
         file_put_contents($duyuruDosyasi, $yeniDuyuru . "\n", FILE_APPEND | LOCK_EX);
       }
  }

?>
<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Cosmic Books Store</title>
    <link rel="stylesheet" href="css/stil.css">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-T3c6CoIi6uLrA9TneNEoa7RxnatzjcDSCmG1MXxSR1GAsXEV/Dwwykc2MPK8M2HN" crossorigin="anonymous">
    <style>
        #apple li a:hover {
            background-color: gray;
        }

        .card:hover {
            box-shadow: 1px 1px 20px paleturquoise;
        }

        .selected-row {
            background-color: #f0f0f0;
        }
         article {
             display: flex;
             flex-direction: column;
             padding: 20px;
         }

       #form1 table{
        width:100%;
       }
        #form1 table td {
            padding: 8px;
        }

        #form1 table tr td input{
            margin-bottom: 10px;
            padding:5px;
        }

        #form1 table tr{
            padding:5px;
        }
    </style>
</head>
<body style="background-color: #fffaf0; color: black;">
<header style="background-color:rgb(16, 64, 84);">
    <div class="container">
        <div class="row">
            <div class="col-4">
                <img src="images/kitap.jpg" alt="..."
                     style="width:150px; margin: 0px; float:unset; padding:0px;">
            </div>
            <div class="col-8">
                <nav class="navbar navbar-expand-lg bg-body-tertiary"
                     style="background-color:rgb(16, 64, 84); margin:25px;">
                    <div class="container-fluid">
                        <a class="navbar-brand" href="index.php">ANASAYFA</a>
                        <button class="navbar-toggler" type="button" data-bs-toggle="collapse"
                                data-bs-target="#navbarSupportedContent" aria-controls="navbarSupportedContent"
                                aria-expanded="false" aria-label="Toggle navigation">
                            <span class="navbar-toggler-icon"></span>
                        </button>
                        <div class="collapse navbar-collapse" id="navbarSupportedContent">
                            <ul class="navbar-nav me-auto mb-2 mb-lg-0">
                                <li class="nav-item">
                                    <a class="nav-link active" aria-current="page"
                                       href="http://localhost:8080/proje/adminpaneli.php">İŞLEMLER</a>
                                </li>
                                <li class="nav-item">
                                    <a class="nav-link" href="kutuphane.php">KÜTÜPHANE</a>
                                </li>
                                <li class="nav-item dropdown">
                                    <a class="nav-link dropdown-toggle" href="#" role="button"
                                       data-bs-toggle="dropdown" aria-expanded="false">
                                        OTURUM
                                    </a>
                                    <ul class="dropdown-menu">
                                        <li><a class="dropdown-item"
                                               href="http://localhost:8080/proje/kayit.php">Kayıt OL</a></li>
                                        <li><a class="dropdown-item"
                                               href="http://localhost:8080/proje/uyegirisi.php">Üye Girişi</a></li>
                                        <li>
                                            <hr class="dropdown-divider">
                                        </li>
                                        <li><a class="dropdown-item" href="yenioturum.php">Oturumlar</a></li>
                                    </ul>
                                </li>
                                <li class="nav-item">
                                    <a class="nav-link disabled" aria-disabled="true">Disabled</a>
                                </li>
                            </ul>
                            <form class="d-flex" role="search">
                                <input class="form-control me-2" type="search" placeholder="arama"
                                       aria-label="Search">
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
                <h2><i>KAYIT OL</i></h2>
                <hr>
            </div>
        </div>
    </div>
    <form id="form1" name="form1" method="post" action="">
  <table width="362" border="1" align="center">
    <tr>
      <td width="136">İsim-Soyisim</td>
      <td width="40">:</td>
      <td width="168"><label for="isim3"></label>
        <input type="text" name="isim" id="isim3" /></td>
    </tr>
    <tr>
      <td>E-Mail</td>
      <td>:</td>
      <td><label for="email"></label>
        <input type="text" name="email" id="email" /></td>
    </tr>
    <tr>
      <td>Kullanıcı Adı</td>
      <td>:</td>
      <td><label for="kullaniciismi"></label>
        <input type="text" name="kullaniciismi" id="kullaniciismi" /></td>
    </tr>
    <tr>
      <td>Şifre</td>
      <td>:</td>
      <td><label for="sifre"></label>
        <input type="text" name="sifre" id="sifre" /></td>
    </tr>
    <tr>
      <td colspan="3"><input type="submit" name="kayitet" id="kayitet" value="Kayıt Ol" />

      <?php if (!empty($hata_mesajlari)) { ?>
        <div style="color: red;">
            <?php foreach ($hata_mesajlari as $hata) { ?>
                <p><?php echo $hata; ?></p>
            <?php } ?>
        </div>
    <?php } ?>
    <?php if (!empty($kayit_mesaji)) { ?>
            <p><?php echo $kayit_mesaji; ?></p>
        <?php } ?>
        
      </td>
    </tr>
  </table>
    <script src="https://cdn.jsdelivr.net/npm/@popperjs/core@2.11.8/dist/umd/popper.min.js" integrity="sha384-I7E8VVD/ismYTF4hNIPjVp/Zjvgyol6VFvRkX/vR+Vc4jQkC+hVqc2pM8ODewa9r" crossorigin="anonymous"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.min.js" integrity="sha384-BBtl+eGJRgqQAUMxJ7pMwbEyER4l1g+O15P+16Ep7Q9Q+zqX6gSbd85u4mG4QzX+" crossorigin="anonymous"></script>
</form>     
</body>
</html>