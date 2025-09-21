<?php
session_start();

// Aktif oturumlar için anahtarın varlığını kontrol et ve yoksa oluştur
if (!isset($_SESSION['active_sessions'])) {
    $_SESSION['active_sessions'] = [];
}

$sunucu = "localhost";
$sunucuadi = "root";
$sunucusifresi = "";
$veritabaniadi = "proje";

$conn = new mysqli($sunucu, $sunucuadi, $sunucusifresi, $veritabaniadi);

if ($conn->connect_error) {
    die("Veritabanı bağlantısı başarısız: " . $conn->connect_error);
}

$basari_mesaji = "";
$hata_mesaji = "";

// OTURUMLAR ARASI GEÇİŞ
if (isset($_POST['oturum_sec'])) {
    $hedef_session_id = $_POST['session_id'];
    $mevcut_session_id = session_id(); // Geçiş yapmadan önceki session ID

    // 1. Mevcut oturumdaki active_sessions listesini alalım (bu ana listemiz).
    $tum_aktif_oturumlar_listesi_kaynaktan = $_SESSION['active_sessions'] ?? [];

    if (isset($tum_aktif_oturumlar_listesi_kaynaktan[$hedef_session_id])) {
        // 2. Hedef oturumdaki kullanıcı adını alalım (sonra kullanmak için).
        $hedef_kullanici_adi = $tum_aktif_oturumlar_listesi_kaynaktan[$hedef_session_id]['kullanici_adi'];

        // 3. Mevcut oturumu kapat (verileri kaydet).
        session_write_close();

        // 4. Hedef session ID'yi ayarla ve o oturumu başlat.
        session_id($hedef_session_id);
        session_start(); // Bu, hedef oturumun $_SESSION verilerini yükler.

        // 5. ÖNEMLİ: Hedef oturuma geçtiğimizde, sakladığımız "ana" active_sessions listesini
        //    yeni (hedef) oturumun $_SESSION['active_sessions']'ına kopyala.
        $_SESSION['active_sessions'] = $tum_aktif_oturumlar_listesi_kaynaktan;

        // 6. Yeni (hedef) oturumun kullanıcı adını global $_SESSION['kullanici_adi']'na ata.
        $_SESSION['kullanici_adi'] = $hedef_kullanici_adi;

        $basari_mesaji = "<p style='color:green; text-align:center;'>Oturum başarıyla '" . htmlspecialchars($hedef_kullanici_adi) . "' kullanıcısına geçirildi!</p>";

        // Tarayıcıya yeni session ID'sini bildirmek ve sayfanın yeni session ile yüklenmesini sağlamak için
        // yönlendirme genellikle en temiz yoldur.
        // header("Location: " . $_SERVER['PHP_SELF']);
        // exit;

    } else {
        $hata_mesaji = "<p style='color:red; text-align:center;'>Seçilen oturum, mevcut aktif oturum listesinde bulunamadı.</p>";
        // Hata durumunda, eğer session_write_close() yapıldıysa, eski session'a dönmek zor olabilir.
        // Bu yüzden session'ı yeniden başlatmak gerekebilir.
        // session_id($mevcut_session_id); // Eski ID'ye geri dön (eğer gerekiyorsa)
        // session_start(); // Ve eski session'ı başlat
        // $_SESSION['active_sessions'] = $tum_aktif_oturumlar_listesi_kaynaktan; // Listeyi geri yükle
    }
}

// OTURUMDAN ÇIKIŞ
if (isset($_POST['oturum_cikis'])) {
    $session_id_to_remove = $_POST['session_id'];
    $mevcut_session_id = session_id();

    if (isset($_SESSION['active_sessions'][$session_id_to_remove])) {
        $kullanici_cikan_adi = $_SESSION['active_sessions'][$session_id_to_remove]['kullanici_adi'];
        unset($_SESSION['active_sessions'][$session_id_to_remove]); // Sadece listeden kaldır

        $basari_mesaji = "<p style='color:green; text-align:center;'>'" . htmlspecialchars($kullanici_cikan_adi) . "' kullanıcısının oturumu (" . substr($session_id_to_remove, 0, 8) . "...) listeden kaldırıldı.</p>";

        if ($mevcut_session_id == $session_id_to_remove) {
            // Eğer çıkılan oturum mevcut aktif oturumsa, tüm oturum verilerini yok et
            session_destroy();
            session_start(); // Yeni, temiz bir oturum başlat
            // Yeni oturumda active_sessions'ı da boşaltmak gerekir, çünkü eski liste artık geçerli değil.
            $_SESSION['active_sessions'] = []; // Bu, diğer oturumları etkilememeli çünkü zaten destroy edildi.
            unset($_SESSION['kullanici_adi']);
            $basari_mesaji .= "<br>Aktif oturumdan çıkış yapıldı. Yeni bir oturum başlatıldı.";
            // header("Location: " . $_SERVER['PHP_SELF']);
            // exit;
        }
        // Eğer çıkarılan oturum mevcut aktif oturum değilse, sadece listeden kaldırmak yeterli.
        // Mevcut oturumun verileri etkilenmez.
        // header("Location: " . $_SERVER['PHP_SELF']);
        // exit;
    } else {
        $hata_mesaji = "<p style='color:red; text-align:center;'>Çıkış yapılacak oturum listede bulunamadı.</p>";
    }
}


// YENİ OTURUM GİRİŞİ (Kullanıcı Girişi)
if (isset($_POST["giris"])) {
    $kullaniciadi_form = trim($_POST["kullaniciadi"]);
    $sifre_form = $_POST["password"];

    if (empty($kullaniciadi_form) || empty($sifre_form)) {
        $hata_mesaji = "<p style='color:red; text-align:center;'>Lütfen tüm alanları doldurunuz.</p>";
    } else {
        $stmt = $conn->prepare("SELECT kullanici, sifre FROM uyeler WHERE kullanici = ?");
        if (!$stmt) { die("Prepare failed: (" . $conn->errno . ") " . $conn->error); }
        $stmt->bind_param("s", $kullaniciadi_form);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($result->num_rows == 1) {
            $uye = $result->fetch_assoc();

            // GERÇEK UYGULAMADA MUTLAKA password_verify KULLANIN!
            // if (password_verify($sifre_form, $uye['sifre'])) {
            if ($sifre_form === $uye['sifre']) { // Güvensiz yöntem

                // Yeni bir kullanıcı girişi olduğunda yeni bir session ID oluşturmak en iyisidir.
                // Mevcut $_SESSION['active_sessions'] listesini koruyarak yeni ID'ye geçelim.
                $mevcut_active_sessions_listesi_giris_oncesi = $_SESSION['active_sessions'] ?? [];

                // session_regenerate_id(true) mevcut $_SESSION verilerini korur.
                session_regenerate_id(true);
                $yeni_session_id_giris_sonrasi = session_id();

                // Eski listeyi yeni session'a taşı (genellikle regenerate_id bunu yapar ama emin olalım)
                $_SESSION['active_sessions'] = $mevcut_active_sessions_listesi_giris_oncesi;

                // Şimdi yeni oturumu listeye ekle
                $_SESSION['active_sessions'][$yeni_session_id_giris_sonrasi] = [
                    'kullanici_adi' => $uye['kullanici'],
                    'login_time' => time()
                ];
                $_SESSION['kullanici_adi'] = $uye['kullanici']; // Mevcut aktif kullanıcıyı da ayarla

                $basari_mesaji = "<p style='color:green; text-align:center;'>Giriş başarılı! Hoş geldiniz, " . htmlspecialchars($uye['kullanici']) . ". Yeni oturum eklendi ve aktif edildi.</p>";
                // header("Location: " . $_SERVER['PHP_SELF']);
                // exit;
            } else {
                $hata_mesaji = "<p style='color:red; text-align:center;'>Giriş başarısız. Kullanıcı adı veya şifre hatalı.</p>";
            }
        } else {
            $hata_mesaji = "<p style='color:red; text-align:center;'>Giriş başarısız. Kullanıcı adı bulunamadı.</p>";
        }
        $stmt->close();
    }
}
$conn->close();

// ... Cookie kodları ... (bir önceki gibi)

// COOKİES
function trackUserInteraction($event, $data = []) {
    $cookieName = 'user_interactions';
    $interactions = isset($_COOKIE[$cookieName]) ? json_decode($_COOKIE[$cookieName], true) : [];
    if (!is_array($interactions)) { $interactions = []; }
    $interactions[] = ['time' => time(), 'event' => $event, 'data' => $data];
    setcookie($cookieName, json_encode($interactions), time() + (86400 * 30), "/", "", false, true); // HttpOnly
}

if (!isset($_COOKIE['first_visit'])) {
    setcookie('first_visit', 'true', time() + (86400 * 30), "/", "", false, true); // HttpOnly
    if ($_SERVER["REQUEST_METHOD"] !== "POST") {
        trackUserInteraction('page_load', ['page' => $_SERVER['REQUEST_URI']]);
    }
}

if (isset($_POST["giris"])) {
    $event_data = ['kullanici' => $kullaniciadi_form ?? 'Bilinmiyor'];
    if (!empty($hata_mesaji)) {
        trackUserInteraction('new_session_login_attempt_failed', array_merge($event_data, ['error' => strip_tags($hata_mesaji)]));
    } else if (!empty($basari_mesaji) && strpos($basari_mesaji, 'Giriş başarılı!') !== false) {
        trackUserInteraction('new_session_login_successful', $event_data);
    }
}
if (isset($_POST['oturum_sec'])) {
    $event_data = ['target_session_id_partial' => substr($_POST['session_id'] ?? '', 0, 8)];
    if (!empty($hata_mesaji)) {
        trackUserInteraction('session_switch_failed', array_merge($event_data, ['error' => strip_tags($hata_mesaji)]));
    } else if (!empty($basari_mesaji)) {
         trackUserInteraction('session_switch_successful', $event_data);
    }
}
if (isset($_POST['oturum_cikis'])) {
    $event_data = ['target_session_id_partial' => substr($_POST['session_id'] ?? '', 0, 8)];
    if (!empty($hata_mesaji)) {
        trackUserInteraction('session_logout_failed', array_merge($event_data, ['error' => strip_tags($hata_mesaji)]));
    } else if (!empty($basari_mesaji)) {
         trackUserInteraction('session_logout_successful', $event_data);
    }
}

?>
<!DOCTYPE html>
<!-- HTML kısmı bir öncekiyle aynı kalabilir -->
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Cosmic Books Store - Oturum Yönetimi</title>
    <link rel="stylesheet" href="css/stil.css">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-T3c6CoIi6uLrA9TneNEoa7RxnatzjcDSCmG1MXxSR1GAsXEV/Dwwykc2MPK8M2HN" crossorigin="anonymous">
    <style>
        body { background-color: #fffaf0; color: black; }
        header { background-color:rgb(16, 64, 84); }
        #apple li a:hover { background-color: gray; }
        .card:hover { box-shadow: 1px 1px 20px paleturquoise; }
        #form1 table { width:100%; max-width: 500px; margin-bottom: 30px; }
        #form1 input[type="text"], #form1 input[type="password"] {
            width: 100%;
            padding: .375rem .75rem;
            border: 1px solid #ced4da;
            border-radius: .25rem;
        }
        #form1 input[type="submit"] {
            padding: .375rem .75rem;
        }
        .table th, .table td { vertical-align: middle; }
    </style>
</head>
<body>
<header>
    <div class="container">
        <div class="row align-items-center">
            <div class="col-auto">
                <img src="images/kitap.jpg" alt="Cosmic Books Logo" style="width:100px; padding:10px 0;">
            </div>
            <div class="col">
                <nav class="navbar navbar-expand-lg" data-bs-theme="dark" style="background-color:rgb(16, 64, 84);">
                    <div class="container-fluid">
                        <a class="navbar-brand" href="index.php">ANASAYFA</a>
                        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarSupportedContent" aria-controls="navbarSupportedContent" aria-expanded="false" aria-label="Toggle navigation">
                            <span class="navbar-toggler-icon"></span>
                        </button>
                        <div class="collapse navbar-collapse" id="navbarSupportedContent">
                            <ul class="navbar-nav me-auto mb-2 mb-lg-0">
                                <li class="nav-item">
                                    <a class="nav-link" href="adminpaneli.php">İŞLEMLER</a>
                                </li>
                                <li class="nav-item">
                                    <a class="nav-link" href="#">SEPET</a>
                                </li>
                                <li class="nav-item dropdown">
                                    <a class="nav-link dropdown-toggle active" href="#" role="button" data-bs-toggle="dropdown" aria-expanded="false">
                                        OTURUM
                                    </a>
                                    <ul class="dropdown-menu">
                                        <li><a class="dropdown-item" href="kayit.php">Kayıt OL</a></li>
                                        <li><a class="dropdown-item" href="uyegirisi.php">Üye Girişi</a></li>
                                        <li><hr class="dropdown-divider"></li>
                                        <li><a class="dropdown-item active" href="yenioturum.php">Oturum Yönetimi</a></li>
                                    </ul>
                                </li>
                            </ul>
                        </div>
                    </div>
                </nav>
            </div>
        </div>
    </div>
</header>
<main class="container mt-4">
    <div class="row justify-content-center">
        <div class="col-md-10 col-lg-8">
            <h2 class="text-center mb-3"><i>OTURUM YÖNETİMİ</i></h2>
            <hr class="mb-4">

            <?php if (!empty($basari_mesaji)): ?>
                <div class="alert alert-success" role="alert">
                    <?php echo $basari_mesaji; ?>
                </div>
            <?php endif; ?>
            <?php if (!empty($hata_mesaji)): ?>
                <div class="alert alert-danger" role="alert">
                    <?php echo $hata_mesaji; ?>
                </div>
            <?php endif; ?>

            <div class="card mb-4">
                <div class="card-header">
                    Yeni Oturum Aç (Var Olan Hesaba Giriş Yap)
                </div>
                <div class="card-body">
                    <form id="form1" name="form1" method="post" action="<?php echo htmlspecialchars($_SERVER["PHP_SELF"]); ?>">
                        <div class="mb-3 row">
                            <label for="kullaniciadi" class="col-sm-3 col-form-label">Kullanıcı Adı</label>
                            <div class="col-sm-9">
                                <input type="text" class="form-control" name="kullaniciadi" id="kullaniciadi" required>
                            </div>
                        </div>
                        <div class="mb-3 row">
                            <label for="password" class="col-sm-3 col-form-label">Şifre</label>
                            <div class="col-sm-9">
                                <input type="password" class="form-control" name="password" id="password" required>
                            </div>
                        </div>
                        <div class="text-center">
                            <button type="submit" name="giris" id="giris" class="btn btn-primary">Giriş Yap ve Oturum Ekle</button>
                        </div>
                    </form>
                </div>
            </div>

            <div class="card">
                <div class="card-header">
                    Aktif Oturumlar (Bu Tarayıcıda Yönetilenler)
                </div>
                <div class="card-body">
                    <?php
                    if (!empty($_SESSION['active_sessions'])) {
                        echo "<div class='table-responsive'>";
                        echo "<table class='table table-striped table-hover table-sm'>";
                        echo "<thead class='table-dark'><tr><th>Oturum ID (Kısmi)</th><th>Kullanıcı Adı</th><th>Giriş Zamanı</th><th>Durum</th><th>İşlemler</th></tr></thead>";
                        echo "<tbody>";
                        foreach ($_SESSION['active_sessions'] as $sessionId => $sessionData) {
                            echo "<tr>";
                            echo "<td title='" . htmlspecialchars($sessionId) . "'>" . htmlspecialchars(substr($sessionId, 0, 8)) . "...</td>";
                            echo "<td>" . htmlspecialchars($sessionData['kullanici_adi']) . "</td>";
                            echo "<td>" . date('d.m.Y H:i:s', $sessionData['login_time']) . "</td>";
                            echo "<td>";
                            if (session_id() == $sessionId) {
                                echo "<span class='badge bg-success'>Şu Anki Aktif</span>";
                            } else {
                                echo "<span class='badge bg-secondary'>Pasif</span>";
                            }
                            echo "</td>";
                            echo "<td>";
                            if (session_id() != $sessionId) {
                                echo "<form method='post' action='" . htmlspecialchars($_SERVER["PHP_SELF"]) . "' style='display:inline-block; margin-right: 5px;'>
                                        <input type='hidden' name='session_id' value='" . htmlspecialchars($sessionId) . "' />
                                        <button type='submit' name='oturum_sec' class='btn btn-info btn-sm' title='Bu Oturuma Geçiş Yap'>Geçiş Yap</button>
                                    </form>";
                            }
                            echo "<form method='post' action='" . htmlspecialchars($_SERVER["PHP_SELF"]) . "' style='display:inline-block;'>
                                    <input type='hidden' name='session_id' value='" . htmlspecialchars($sessionId) . "' />
                                    <button type='submit' name='oturum_cikis' class='btn btn-danger btn-sm' title='Bu Oturumu Listeden Kaldır" . (session_id() == $sessionId ? " ve Çıkış Yap" : "") . "'>Kaldır</button>
                                </form>
                            </td>";
                            echo "</tr>";
                        }
                        echo "</tbody></table>";
                        echo "</div>";
                        echo "<p class='mt-2'><small>Mevcut Session ID: " . session_id() . "<br>";
                        if(isset($_SESSION['kullanici_adi'])) {
                            echo "Aktif Kullanıcı: " . htmlspecialchars($_SESSION['kullanici_adi']);
                        } else {
                            echo "Aktif Kullanıcı: Yok";
                        }
                        echo "</small></p>";
                    } else {
                        echo "<p class='text-center'>Yönetilecek aktif oturum bulunmamaktadır.</p>";
                        echo "<p class='mt-2'><small>Mevcut Session ID: " . session_id() . "</small></p>";
                    }
                    ?>
                </div>
            </div>
        </div>
    </div>
</main>
<script src="https://cdn.jsdelivr.net/npm/@popperjs/core@2.11.8/dist/umd/popper.min.js" integrity="sha384-I7E8VVD/ismYTF4hNIPjVp/Zjvgyol6VFvRkX/vR+Vc4jQkC+hVqc2pM8ODewa9r" crossorigin="anonymous"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.min.js" integrity="sha384-BBtl+eGJRgqQAUMxJ7pMwbEyER4l1g+O15P+16Ep7Q9Q+zqX6gSbd85u4mG4QzX+" crossorigin="anonymous"></script>
</body>
</html>