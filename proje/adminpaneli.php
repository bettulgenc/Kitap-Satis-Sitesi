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

$conn = new mysqli($sunucu, $sunucuadi, $sunucusifresi, $veritabaniadi);

if ($conn->connect_error) {
    die("Bağlantı başarısız: " . $conn->connect_error);
}
//arama
$searchResults = []; 
$message = ""; 
$action = isset($_POST['action']) ? $_POST['action'] : '';


if ($action === 'search') {
    $searchTerm = $conn->real_escape_string($_POST['search']);
    if (!empty($searchTerm)) {
        $sql = "SELECT * FROM kitaplar WHERE kitapismi LIKE '%$searchTerm%' OR yazar LIKE '%$searchTerm%'";
    } else {
        $sql = "SELECT * FROM kitaplar";
    }
    $result = $conn->query($sql);
    $searchResults = [];
    if ($result->num_rows > 0) {
        while ($row = $result->fetch_assoc()) {
            $searchResults[] = $row;
        }
    }
//güncelle
} else if ($action === 'update') {
   $updateName = $conn->real_escape_string($_POST['update_name']);
    $updateYazar = $conn->real_escape_string($_POST['update_yazar']);
    $updateFiyat = $conn->real_escape_string($_POST['update_fiyat']);
     $originalKitap = $conn->real_escape_string($_POST['original_kitap']);
    $originalYazar = $conn->real_escape_string($_POST['original_yazar']);
    $originalFiyat = $conn->real_escape_string($_POST['original_fiyat']);

     if (!empty($updateName) && !empty($updateYazar) && !empty($updateFiyat) && !empty($originalKitap) && !empty($originalYazar) && !empty($originalFiyat)) {
           $sql = "UPDATE kitaplar SET kitapismi = '$updateName', yazar = '$updateYazar', fiyat = '$updateFiyat' WHERE kitapismi = '$originalKitap' AND yazar = '$originalYazar' AND fiyat = '$originalFiyat'";
           if ($conn->query($sql) === TRUE) {
               $message = "Kitap güncellendi.";
           } else {
               $message = "Kitap güncellenirken bir hata oluştu: " . $conn->error;
          }
       }
           $sql = "SELECT * FROM kitaplar";
           $result = $conn->query($sql);
           $searchResults = [];
           if ($result->num_rows > 0) {
              while($row = $result->fetch_assoc()) {
                   $searchResults[] = $row;
               }
            }
//sil
} else if ($action === 'delete') {
   $originalKitap = $conn->real_escape_string($_POST['original_kitap']);
    $originalYazar = $conn->real_escape_string($_POST['original_yazar']);
    $originalFiyat = $conn->real_escape_string($_POST['original_fiyat']);
    if (!empty($originalKitap) && !empty($originalYazar) && !empty($originalFiyat)) {
       $sql = "DELETE FROM kitaplar WHERE kitapismi = '$originalKitap' AND yazar = '$originalYazar' AND fiyat = '$originalFiyat'";
        if ($conn->query($sql) === TRUE) {
            $message = "Kitap silindi.";
        } else {
            $message = "Kitap silinirken bir hata oluştu: " . $conn->error;
       }
    }
    $sql = "SELECT * FROM kitaplar";
      $result = $conn->query($sql);
        $searchResults = [];
         if ($result->num_rows > 0) {
            while($row = $result->fetch_assoc()) {
               $searchResults[] = $row;
          }
       }
//kaydet
} else if ($action === 'save') {
    $kitapAdi = $conn->real_escape_string($_POST['kitap_adi']);
    $yazar = $conn->real_escape_string($_POST['yazar']);
    $fiyat = $conn->real_escape_string($_POST['fiyat']);
    if (!empty($kitapAdi) && !empty($yazar) && !empty($fiyat)) {
        $sql = "INSERT INTO kitaplar (kitapismi, yazar, fiyat) VALUES ('$kitapAdi', '$yazar', '$fiyat')";
        if ($conn->query($sql) === TRUE) {
            $message = "Yeni kitap kaydedildi.";
        } else {
            $message = "Kitap kaydedilirken bir hata oluştu: " . $conn->error;
        }
    }
    $sql = "SELECT * FROM kitaplar";
        $result = $conn->query($sql);
         $searchResults = [];
         if ($result->num_rows > 0) {
           while($row = $result->fetch_assoc()) {
               $searchResults[] = $row;
           }
         }

} else {
    $sql = "SELECT * FROM kitaplar";
    $result = $conn->query($sql);
    $searchResults = [];
    if ($result->num_rows > 0) {
        while ($row = $result->fetch_assoc()) {
            $searchResults[] = $row;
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
                                    <a class="nav-link" href="#">SEPET</a>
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
                <h2><i>KİTAPLIK</i></h2>
                <hr>
            </div>
        </div>
    </div>
    <form id="form1" name="form1" method="POST" action="adminpaneli.php">
        <input type="hidden" name="action" id="actionInput">
        <table border="1" align="center">
            <tr>
                <td rowspan="5">

                    <?php
                    if (count($searchResults) > 0) {
                        echo "<table border='1' id='kitap-tablosu'>";
                        echo "<thead><tr><th>Kitap Adı</th><th>Yazar</th><th>Fiyat</th></tr></thead>";
                        echo "<tbody>";
                        foreach ($searchResults as $row) {
                            echo "<tr data-kitap='" . htmlspecialchars($row["kitapismi"]) . "' data-yazar='" . htmlspecialchars($row["yazar"]) . "' data-fiyat='" . htmlspecialchars($row["fiyat"]) . "'>
                                    <td>" . $row["kitapismi"] . "</td>
                                    <td>" . $row["yazar"] . "</td>
                                    <td>" . $row["fiyat"] . "</td>
                                </tr>";
                        }
                        echo "</tbody></table>";
                    } else {
                        echo "Hiç kayıt bulunamadı.";
                    }
                    ?>

                </td>
                <td >
                    <input type="text" class="form-control" aria-label="Sizing example input"
                           aria-describedby="inputGroup-sizing-sm" name="search">
                </td>
                <td >
                    <button type="submit" class="btn btn-secondary" onclick="setAction('search');">ARA</button>
                </td>
                  </tr>
            <tr> 
                <td colspan="2">
                     <input type="text" class="form-control" aria-label="Sizing example input" placeholder="Kitabın Adı"
                           aria-describedby="inputGroup-sizing-sm" id="update_name" name="update_name">
                           <input type="hidden" id="original_kitap" name="original_kitap">
                           <input type="hidden" id="original_yazar" name="original_yazar">
                           <input type="hidden" id="original_fiyat" name="original_fiyat">
                    <input type="text" class="form-control" aria-label="Sizing example input"
                           aria-describedby="inputGroup-sizing-sm" id="update_yazar" name="update_yazar" placeholder="Yazar">
                    <input type="text" class="form-control" aria-label="Sizing example input"
                           aria-describedby="inputGroup-sizing-sm" id="update_fiyat" name="update_fiyat" placeholder="Fiyat">
                      </td>
            </tr>
            <tr>
                 <td colspan="2">
                    <button type="submit" class="btn btn-secondary" name="delete" id="delete-btn"
                             onclick="setAction('delete');">SİL</button>
                    <button type="submit" class="btn btn-secondary" name="update" id="update-btn" onclick="setAction('update');">GÜNCELLE</button>
                 </td>
           </tr>
             <tr>
                <td colspan="2">
                    <input type="text" class="form-control" aria-label="Sizing example input"
                           aria-describedby="inputGroup-sizing-sm" id="kitap_adi" name="kitap_adi"
                           placeholder="Kitap Adı">
                    <input type="text" class="form-control" aria-label="Sizing example input"
                           aria-describedby="inputGroup-sizing-sm" id="yazar" name="yazar"
                           placeholder="Yazar">
                    <input type="text" class="form-control" aria-label="Sizing example input"
                           aria-describedby="inputGroup-sizing-sm" id="fiyat" name="fiyat"
                           placeholder="Fiyat">
                </td>
            </tr>
            <tr>
                <td colspan="2"><button type="submit" class="btn btn-secondary" name="save" id="save-btn"
                                        onclick="setAction('save');">YENİ KAYDET</button></td>
            </tr>
        </table>

        <?php if (!empty($message)): ?>
            <div style="margin-top: 10px;"><?php echo $message; ?></div>
        <?php endif; ?>
        
    </form>
    <style>
        body { font-family: sans-serif; }
        textarea { width: 100%; height: 100px; margin-bottom: 10px; }
        .duyuru { border: 1px solid #ddd; padding: 10px; margin-bottom: 5px; }
        .marquee-container { width: 100%; overflow: hidden; margin-bottom: 20px;}
    </style>
    <h2>Yeni Duyuru Ekle</h2>
    <form method="post">
        <textarea name="duyuruMetni" placeholder="Duyuru metnini buraya yazın"></textarea>
        <button type="submit">Duyuru Yap</button>
    </form>
</article>
<script src="https://cdn.jsdelivr.net/npm/@popperjs/core@2.11.8/dist/umd/popper.min.js"
        integrity="sha384-I7E8VVD/ismYTF4hNIPjVp/Zjvgyol6VFvRkX/vR+Vc4jQkC+hVqc2pM8ODewa9r"
        crossorigin="anonymous"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.min.js"
        integrity="sha384-BBtl+eGJRgqQAUMxJ7pMwbEyER4l1g+O15P+16Ep7Q9Q+zqX6gSbd85u4mG4QzX+"
        crossorigin="anonymous"></script>
<script>
  let selectedRow = null;

    function setAction(action) {
         document.getElementById('actionInput').value = action;
          if(action === 'search' ){
                if (selectedRow) {
                    selectedRow.classList.remove('selected-row');
                    selectedRow = null;
                 }
           }
     }
    document.addEventListener('DOMContentLoaded', function () {
        const table = document.getElementById('kitap-tablosu');
        const updateNameInput = document.getElementById('update_name');
        const updateYazarInput = document.getElementById('update_yazar');
        const updateFiyatInput = document.getElementById('update_fiyat');
          const originalKitapInput = document.getElementById('original_kitap');
          const originalYazarInput = document.getElementById('original_yazar');
         const originalFiyatInput = document.getElementById('original_fiyat');


        if (table) {
            table.addEventListener('click', function (event) {
                const target = event.target.closest('tr');
                 if (target) {
                     if (selectedRow) {
                           selectedRow.classList.remove('selected-row');
                    }
                    selectedRow = target;
                     selectedRow.classList.add('selected-row');

                   updateNameInput.value = target.getAttribute('data-kitap');
                   updateYazarInput.value = target.getAttribute('data-yazar');
                   updateFiyatInput.value = target.getAttribute('data-fiyat');
                      originalKitapInput.value = target.getAttribute('data-kitap');
                      originalYazarInput.value = target.getAttribute('data-yazar');
                     originalFiyatInput.value = target.getAttribute('data-fiyat');

                }

            });
        }
    });

</script>
</form>
</body>
</html>