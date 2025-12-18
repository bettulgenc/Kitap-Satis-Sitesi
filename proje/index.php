<?php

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

session_start();

// DUYURU
$dosyaYolu = 'duyuru.txt';
$duyuruMetni = "";
if (file_exists($dosyaYolu)) {
    $duyurular = file($dosyaYolu, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    $duyuruMetni = implode(" | ", array_map(function ($duyuru) {
        return htmlspecialchars($duyuru, ENT_QUOTES, 'UTF-8');
    }, $duyurular));
}
//
$servername = "localhost";
$username = "root";
$password = "";
$dbname = "proje";

// ARAMA
$arananKitaplar = [];
if(isset($_POST['aramabutonu'])){
    if(isset($_POST['arananKelime']) && !empty($_POST['arananKelime'])) {
        $arananKelime = strtolower(string: $_POST['arananKelime']);

        $conn = new mysqli($servername, $username, $password, $dbname);
        if ($conn->connect_error) {
            die("Veritabanı bağlantı hatası: " . $conn->connect_error);
        }
        // GÜVENLİK NOTU: SQL Injection zafiyetine karşı PREPARED STATEMENTS kullanın!
        // Örnek olarak şimdilik böyle bırakıyorum ama canlıda kesinlikle düzeltilmeli.
        $stmt = $conn->prepare("SELECT * FROM kitaplar WHERE LOWER(kitapismi) LIKE ? OR LOWER(yazar) LIKE ?");
        $searchTerm = "%" . $arananKelime . "%";
        $stmt->bind_param("ss", $searchTerm, $searchTerm);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($result->num_rows > 0) {
            while($row = $result->fetch_assoc()) {
                $arananKitaplar[] = $row;
            }
        }
        $stmt->close();
        $conn->close();
    }
}
//E-MAİL
use PHPMailer\PHPMailer\PHPMailer; // PHPMailer sınıfını doğru namespace ile kullanın
use PHPMailer\PHPMailer\Exception;

require 'phpmailer/src/PHPMailer.php';
require 'phpmailer/src/Exception.php';
require 'phpmailer/src/SMTP.php';

$geriBildirimMesaji = "";

//POST ile gitti mi
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['email']) && isset($_POST['feedback'])) {

    $email = $_POST['email'] ?? '';
    $feedback = $_POST['feedback'] ?? '';

    if (empty($email) || empty($feedback)) {
       $geriBildirimMesaji = 'E-posta adresi ve geri bildirim alanlarını doldurmalısınız.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $geriBildirimMesaji = 'Geçersiz e-posta adresi formatı.';
    } else {
        $mail = new PHPMailer(true); // true parametresi Exception'ları aktif eder
        try {
            $mail->isSMTP();
            $mail->Host = $_ENV['EMAIL_HOST'] ?? 'smtp.gmail.com';
            $mail->SMTPAuth = true;
            $mail->Username = $_ENV['EMAIL_USERNAME'] ?? 'your_email@example.com';
            $mail->Password = $_ENV['EMAIL_PASSWORD'] ?? 'YOUR_APP_PASSWORD_HERE'; // GERÇEK ŞİFRENİZİ BURAYA YAZMAYIN, uygulama şifresi kullanın!
            $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
            $mail->Port = $_ENV['EMAIL_PORT'] ?? 587;
            $mail->CharSet = 'UTF-8'; // Türkçe karakterler için

            $mail->setFrom($_ENV['EMAIL_USERNAME'] ?? 'your_email@example.com', 'Cosmic Books');
            $mail->addAddress($_ENV['EMAIL_USERNAME'] ?? 'your_email@example.com');  // Bildirimleri kendi adresinize alın
            $mail->addReplyTo($email); // Kullanıcının gönderdiği adrese yanıtla

            $mail->isHTML(true); // E-postayı HTML formatında göndermek isterseniz
            $mail->Subject = 'Yeni Geri Bildirim: Cosmic Books Store';
            $mail->Body    = "<b>Gönderen E-posta:</b> " . htmlspecialchars($email) . "<br><br>" .
                               "<b>Mesaj:</b><br>" . nl2br(htmlspecialchars($feedback));
            $mail->AltBody = "Gönderen E-posta: " . htmlspecialchars($email) . "\n\n" .
                             "Mesaj:\n" . htmlspecialchars($feedback);


            $mail->send();
            $geriBildirimMesaji = 'Geri bildiriminiz başarıyla gönderildi.';
        } catch (Exception $e) {
            $geriBildirimMesaji = "Geri bildiriminiz gönderilemedi. Hata: {$mail->ErrorInfo}";
        }
  }
}
// COOKİES
function trackUserInteraction($event, $data = []) {
    $cookieName = 'user_interactions';
    $interactions = isset($_COOKIE[$cookieName]) ? json_decode($_COOKIE[$cookieName], true) : [];
    if (!is_array($interactions)) { // Eğer decode edilemezse veya array değilse sıfırla
        $interactions = [];
    }
    $interactions[] = ['time' => time(), 'event' => $event, 'data' => $data];

    setcookie($cookieName, json_encode($interactions), time() + (86400 * 30), "/", "", false, true); // HttpOnly true
}

// ilk girildiğinde
if (!isset($_COOKIE['first_visit'])) {
    setcookie('first_visit', 'true', time() + (86400 * 30), "/", "", false, true); // HttpOnly true
   trackUserInteraction('page_load', ['page' => $_SERVER['REQUEST_URI']]);
}
  //arama cookies
if(isset($_POST['aramabutonu']) && isset($_POST['arananKelime'])){ // arananKelime set edilmiş mi diye kontrol et
   trackUserInteraction('search_performed', ['keyword' => $_POST['arananKelime']]);
}
  //form gönderildiğinde
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['email']) && isset($_POST['feedback'])) {
    if (strpos($geriBildirimMesaji, 'başarıyla gönderildi') !== false) { // Sadece başarılı gönderimde logla
        trackUserInteraction('feedback_submitted',['email' => $_POST['email']]);
    }
}

//MULTİSESSİON
$aktifKullaniciAdi = "";
if (isset($_SESSION['active_sessions']) && !empty($_SESSION['active_sessions'])) {
    $aktifSessionId = session_id();
    if (isset($_SESSION['active_sessions'][$aktifSessionId])) {
        $aktifKullaniciAdi = $_SESSION['active_sessions'][$aktifSessionId]['kullanici_adi'];
    }
}
?>

<!doctype html>
<html lang="tr">
  <head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Cosmic Books Store</title>
    <link rel="stylesheet" href="css/stil.css">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-T3c6CoIi6uLrA9TneNEoa7RxnatzjcDSCmG1MXxSR1GAsXEV/Dwwykc2MPK8M2HN" crossorigin="anonymous">
    <style>
      #apple li a:hover{
        background-color: gray;
      }
      .card:hover{
        box-shadow: 1px 1px 20px paleturquoise;
      }
      .marquee-container {
           background-color: #f0f0f0;
           padding: 10px;
           margin: 25px 0;
       }
       marquee {
            width: 100%;
        }
        .cookie-debug {
            background-color: #f8f9fa;
            border: 1px solid #dee2e6;
            padding: 15px;
            margin-top: 20px;
            margin-bottom: 20px;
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
            <?php
               if (!empty($aktifKullaniciAdi)) {
                    echo "<p class='text-white mt-3'>Hoş geldiniz, " . htmlspecialchars($aktifKullaniciAdi) . "!</p>";
                }
            ?>
            <nav class="navbar navbar-expand-lg" style="background-color:rgb(16, 64, 84); margin:15px 25px 25px 25px;" data-bs-theme="dark">
              <div class="container-fluid">
                <a class="navbar-brand" href="index.php">ANASAYFA</a>
                <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarSupportedContent" aria-controls="navbarSupportedContent" aria-expanded="false" aria-label="Toggle navigation">
                  <span class="navbar-toggler-icon"></span>
                </button>
                <div class="collapse navbar-collapse" id="navbarSupportedContent">
                  <ul class="navbar-nav me-auto mb-2 mb-lg-0">
                    <li class="nav-item">
                      <a class="nav-link active" aria-current="page" href="adminpaneli.php">İŞLEMLER</a>
                    </li>
                    
                    <li class="nav-item">
                      <a class="nav-link" href="kutuphane.php">KÜTÜPHANE</a>
                    </li>
                    
                    <li class="nav-item dropdown">
                      <a class="nav-link dropdown-toggle" href="#" role="button" data-bs-toggle="dropdown" aria-expanded="false">
                        OTURUM
                      </a>
                      <ul class="dropdown-menu">
                        <li><a class="dropdown-item" href="kayit.php">Kayıt OL</a></li>
                        <li><a class="dropdown-item" href="uyegirisi.php">Üye Girişi</a></li>
                        <li><hr class="dropdown-divider"></li>
                        <li><a class="dropdown-item" href="yenioturum.php">Oturumlar</a></li>
                      </ul>
                    </li>
                  </ul>
                  <form class="d-flex" role="search" method="POST" action="index.php">
                    <input class="form-control me-2" type="search" placeholder="Arama" aria-label="Search" id="arananKelime" name="arananKelime" value="<?php echo isset($_POST['arananKelime']) ? htmlspecialchars($_POST['arananKelime']) : ''; ?>">
                    <button class="btn btn-outline-success" type="submit" id="aramabutonu" name="aramabutonu">ARA</button>
                  </form>
                </div>
              </div>
            </nav>
            </div>
          </div>
      </div>
      </header>
      <?php if (!empty($duyuruMetni)) { ?>
        <div class="marquee-container">
          <marquee behavior="scroll" direction="left" scrollamount="5">
            <?php echo $duyuruMetni; ?>
          </marquee>
      </div>
    <?php } ?>

    <div class="container cookie-debug">
        <h4>Mevcut Çerezler (PHP Tarafından Görülenler):</h4>
        <p><small>Not: Bu liste, tarayıcının bu sayfa isteğiyle birlikte sunucuya gönderdiği çerezleri gösterir. Bu sayfada yeni ayarlanan veya güncellenen çerezler, bir sonraki sayfa yüklemesinde burada görünecektir. Tarayıcınızın geliştirici araçları (Genellikle F12 -> Application -> Cookies) her zaman en güncel durumu gösterir.</small></p>
        <?php
        if (isset($_COOKIE) && !empty($_COOKIE)) {
            echo '<table class="table table-sm table-bordered">';
            echo '<thead><tr><th>Çerez Adı</th><th>Değeri</th></tr></thead>';
            echo '<tbody>';
            foreach ($_COOKIE as $name => $value) {
                echo '<tr>';
                echo '<td>' . htmlspecialchars($name) . '</td>';
                echo '<td>';
                if ($name === 'user_interactions') {
                    $decoded_interactions = json_decode($value, true);
                    if (json_last_error() === JSON_ERROR_NONE) {
                        echo '<pre style="white-space: pre-wrap; word-break: break-all;">' . htmlspecialchars(print_r($decoded_interactions, true)) . '</pre>';
                    } else {
                        echo '<i>(JSON decode edilemedi)</i><br><pre style="white-space: pre-wrap; word-break: break-all;">' . htmlspecialchars($value) . '</pre>';
                    }
                } else {
                    echo '<pre style="white-space: pre-wrap; word-break: break-all;">' . htmlspecialchars($value) . '</pre>';
                }
                echo '</td>';
                echo '</tr>';
            }
            echo '</tbody></table>';
        } else {
            echo '<p>Sunucuya gönderilen aktif çerez bulunmuyor.</p>';
        }
        ?>
    </div>

    <article>
        <div class="container">
            <div class="row">
                <div class="col-12"> <!-- Arama sonuçları ve ana içerik için tam genişlik kullandım -->
                    <p><b>Bilimle Geleceği Keşfetmeye Hazır Mısınız?</b></p>
                    <p>Evrenin sırlarını keşfetmek, bilimin ışığında ilerlemek isteyenler için buradayız! Fizikten astronomiye, biyolojiden matematiğe kadar en seçkin bilim kitapları ile bilginin derinliklerine yolculuk yapmaya davetlisiniz.</p>
                    <p>Kendinizi geliştirin, merakınızı besleyin, dünyayı ve ötesini anlamanın keyfini yaşayın. Her yaştan bilim meraklısı için hazırlanmış geniş kitap yelpazemizle, bilimin büyülü dünyasına adım atın.</p>
                    <p><b>En iyi yazarlar, en güncel bilgiler ve bilimi sevdiren eserler burada sizi bekliyor!</b></p>

                <?php if(isset($_POST['aramabutonu']) && !empty($arananKitaplar)){?>
                <h3 class="mt-4">Arama Sonuçları: "<?php echo htmlspecialchars($_POST['arananKelime'] ?? ''); ?>"</h3>
                <div class="row">
                <?php foreach ($arananKitaplar as $kitap){?>
                  <div class="col-md-3 mb-3">
                    <div class="card h-100">
                      <div class="card-body">
                        <h5 class="card-title"><?php echo htmlspecialchars($kitap['kitapismi']); ?></h5>
                        <p class="card-text"><?php echo htmlspecialchars($kitap['yazar']); ?></p>
                        <a href="#" class="btn btn-primary">İncele</a>
                      </div>
                    </div>
                  </div>
                  <?php } ?>
                  </div>
                  <?php } else if(isset($_POST['aramabutonu']) && empty($arananKitaplar)){ ?>
                    <p class="alert alert-warning mt-3">"<?php echo htmlspecialchars($_POST['arananKelime'] ?? ''); ?>" kelimesine uygun kitap bulunamadı.</p>
                  <?php } ?>
            </div>
        </div>
      </div>
<div class="container">
  <div class="row">
    <div class="col-lg-3 col-md-4 col-sm-6 mb-4"><div class="card h-100" style="margin-top: 20px;">
      <img src="images/evrenavucunda.jpeg" class="card-img-top" alt="EVREN AVUCUNDA">
      <div class="card-body d-flex flex-column" style="background-color: #fffaf0; color:black;">
        <h5 class="card-title">EVREN AVUCUNDA</h5>
        <p class="card-text"><b>Cristophe Galfard</b><br>Kitap, bilimin gücünü anlatırken aynı zamanda okuyucuyu kozmik bir yolculuğa çıkarır ve evrenin derinliklerinde bile insan merakının ne kadar önemli olduğunu hatırlatır.</p>
        <a href="#" class="btn btn-danger mt-auto">Kitabı İncele</a>
      </div>
    </div></div>
    <div class="col-lg-3 col-md-4 col-sm-6 mb-4"><div class="card h-100" style="margin-top: 20px;">
      <img src="images/futurehumanity.jpeg" class="card-img-top" alt="THE FUTURE OF HUMANITY">
      <div class="card-body d-flex flex-column" style="background-color: #fffaf0; color:black;">
        <h5 class="card-title">THE FUTURE OF HUMANITY</h5>
        <p class="card-text"><b>Michio Kaku</b><br>İnsanlığın gelecekte Dünya'nın sınırlarını aşarak uzayda nasıl hayatta kalabileceğini ve medeniyetini nasıl genişletebileceğini ele alan bir kitaptır.</p>
        <a href="#" class="btn btn-danger mt-auto">Kitabı İncele</a>
      </div>
    </div></div>
    <div class="col-lg-3 col-md-4 col-sm-6 mb-4"><div class="card h-100" style="margin-top: 20px;">
      <img src="images/geometri.jpeg" class="card-img-top" alt="GEOMETRİ">
      <div class="card-body d-flex flex-column" style="background-color: #fffaf0; color:black;" >
        <h5 class="card-title">GEOMETRİ</h5>
        <p class="card-text"><b>Mustafa Kemal Atatürk</b><br>Kitap, üçgen, açı, kenar gibi temel geometri kavramlarını tanımlayarak modern Türkçede bu terimlerin kullanımını yaygınlaştırmış ve matematik eğitimine önemli bir katkı sağlamıştır.</p>
        <a href="#" class="btn btn-danger mt-auto">Kitabı İncele</a>
      </div>
    </div></div>
    <div class="col-lg-3 col-md-4 col-sm-6 mb-4"><div class="card h-100" style="margin-top: 20px;">
      <img src="images/ıncognito.jpeg" class="card-img-top" alt="INCOGNITO">
      <div class="card-body d-flex flex-column" style="background-color: #fffaf0; color:black;">
        <h5 class="card-title">INCOGNITO</h5>
        <p class="card-text"><b>David Eagleman</b><br>Kitap, farkında olmadan verdiğimiz kararların, davranışlarımızın ve düşüncelerimizin arkasındaki nörolojik mekanizmaları incelerken, bilinçli zihnimizin aslında buzdağının sadece görünen kısmı olduğunu anlatır.</p>
        <a href="#" class="btn btn-danger mt-auto">Kitabı incele</a>
      </div>
    </div></div>
<!-- İkinci satır kartlar -->
    <div class="col-lg-3 col-md-4 col-sm-6 mb-4"><div class="card h-100" style="margin-top: 20px;">
      <img src="images/karadelikler.jpeg" class="card-img-top" alt="KARA DELİKLER">
      <div class="card-body d-flex flex-column" style="background-color: #fffaf0; color:black;">
        <h5 class="card-title">KARA DELİKLER</h5>
        <p class="card-text"><b>Stephen Hawking</b><br>Kara Delikler, ünlü fizikçi Stephen Hawking tarafından yazılmış, kara deliklerin doğası, oluşumu ve evrenin işleyişindeki rolünü herkesin anlayabileceği bir dille anlatan kısa ve etkileyici bir kitaptır.</p>
        <a href="#" class="btn btn-danger mt-auto">Kitabı İncele</a>
      </div>
    </div></div>
    <div class="col-lg-3 col-md-4 col-sm-6 mb-4"><div class="card h-100" style="margin-top: 20px;">
      <img src="images/uzaydapiknik.jpeg" class="card-img-top" alt="UZAYDA PİKNİK">
      <div class="card-body d-flex flex-column" style="background-color: #fffaf0; color:black;">
        <h5 class="card-title">UZAYDA PİKNİK</h5>
        <p class="card-text"><b>Arkadi ve Boris Strugatski</b><br>Arkadi ve Boris Strugatski kardeşler tarafından yazılmış, dünya dışı varlıkların geride bıraktığı gizemli nesneleri ve bu nesnelerin insanlık üzerindeki etkilerini konu alan, derin felsefi sorular barındıran bir bilim kurgu klasiğidir.</p>
        <a href="#" class="btn btn-danger mt-auto">Kitabı İncele</a>
      </div>
      </div></div>
      <div class="col-lg-3 col-md-4 col-sm-6 mb-4"><div class="card h-100" style="margin-top: 20px;">
        <img src="images/zamandakıvrılma.jpeg" class="card-img-top" alt="ZAMANDA KIVRILMA">
        <div class="card-body d-flex flex-column" style="background-color: #fffaf0; color:black;">
          <h5 class="card-title">ZAMANDA KIVRILMA</h5>
          <p class="card-text"><b>Madeleine L'Engle</b><br>Bilim ve fantastik unsurları harmanlayarak genç bir kızın kaybolan babasını bulmak için zaman ve uzayda yolculuk ettiği, dostluk ve cesaret temalarını işleyen bir bilim kurgu romanıdır.</p>
          <a href="#" class="btn btn-danger mt-auto">Kitabı İncele</a>
        </div>
        </div></div>
        <div class="col-lg-3 col-md-4 col-sm-6 mb-4"><div class="card h-100" style="margin-top: 20px;">
          <img src="images/zamanınkısatarihi.jpeg" class="card-img-top" alt="ZAMANIN KISA TARİHİ">
          <div class="card-body d-flex flex-column" style="background-color: #fffaf0; color:black;">
            <h5 class="card-title">ZAMANIN KISA TARİHİ</h5>
            <p class="card-text"><b>Stephen Hawking</b><br>Stephen Hawking tarafından yazılmış, evrenin başlangıcından kara deliklere ve zamanın doğasına kadar modern fiziğin en karmaşık konularını anlaşılır bir dille açıklayan bir bilim kitabıdır.</p>
            <a href="#" class="btn btn-danger mt-auto">Kitabı İncele</a>
          </div>
          </div></div>
  </div>
</div>
  </article>

  <footer class="mt-5 py-4" style="background-color: #f8f9fa;">
    <div class="container">
        <div class="row">
            <div class="col-md-6 mb-3 mb-md-0">
                <h3>İletişim</h3>
                <h6>E-posta</h6>
                <a href="mailto:<?php echo htmlspecialchars($_ENV['CONTACT_EMAIL'] ?? 'contact@example.com'); ?>" class="link-dark link-offset-2 link-underline-opacity-25 link-underline-opacity-100-hover">
                    <?php echo htmlspecialchars($_ENV['CONTACT_EMAIL'] ?? 'contact@example.com'); ?>
                </a>
            </div>
            <div class="col-md-6">
                <h3>Geri Bildirim</h3>
            <?php if(!empty($geriBildirimMesaji)){?>
            <div class="alert <?php echo (strpos($geriBildirimMesaji, 'başarıyla') !== false) ? 'alert-success' : 'alert-danger'; ?>"><?php echo $geriBildirimMesaji;?></div>
              <?php } ?>

            <form method="POST" action="index.php#feedback-form"> <!-- Sayfa yenilendiğinde forma odaklanmak için #feedback-form eklendi -->
              <div class="mb-3">
                <label for="email" class="form-label">Email Adresi</label>
                <input type="email" class="form-control" id="email" name="email" placeholder="Lütfen geçerli bir e-mail giriniz" required>
              </div>
              <div class="mb-3">
                <label for="feedback" class="form-label">Geri Bildirim</label>
                <textarea class="form-control" id="feedback" name="feedback" rows="3" required></textarea>
              </div>
                <input class="btn btn-dark" type="submit" value="Gönder" style="float: right;">
            </form>
        </div>
    </div>
</div>
</footer>

  <script src="https://cdn.jsdelivr.net/npm/@popperjs/core@2.11.8/dist/umd/popper.min.js" integrity="sha384-I7E8VVD/ismYTF4hNIPjVp/Zjvgyol6VFvRkX/vR+Vc4jQkC+hVqc2pM8ODewa9r" crossorigin="anonymous"></script>
  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.min.js" integrity="sha384-BBtl+eGJRgqQAUMxJ7pMwbEyER4l1g+O15P+16Ep7Q9Q+zqX6gSbd85u4mG4QzX+" crossorigin="anonymous"></script>
</body>
</html>