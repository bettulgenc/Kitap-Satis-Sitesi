# Cosmic Books Store

Bu proje bir çevrimiçi kitap mağazası uygulamasıdır.

## Kurulum

1. Veritabanı dosyasını (`proje.sql`) içe aktarın
2. `.env` dosyasını oluşturun ve gerekli ayarları yapın (örnek için `.env.example` dosyasına bakın)

## Ortam Değişkenleri

Proje, hassas bilgileri saklamak için ortam değişkenlerini kullanır. Uygulamayı çalıştırmadan önce aşağıdaki ortam değişkenlerini ayarlamanız gerekir:

- `EMAIL_HOST`: E-posta sunucusu (örn. smtp.gmail.com)
- `EMAIL_USERNAME`: E-posta kullanıcı adı
- `EMAIL_PASSWORD`: E-posta şifresi (uygulama şifresi önerilir)
- `EMAIL_PORT`: E-posta sunucusu portu (örn. 587)
- `DB_HOST`: Veritabanı sunucusu (örn. localhost)
- `DB_USERNAME`: Veritabanı kullanıcı adı
- `DB_PASSWORD`: Veritabanı şifresi
- `DB_NAME`: Veritabanı adı
- `CONTACT_EMAIL`: İletişim e-posta adresi

## Güvenlik

- Gerçek kimlik bilgilerinizi `.env` dosyasında saklayın
- `.env` dosyasını versiyon kontrol sistemine dahil etmeyin
- Üretim ortamında uygun güvenlik önlemlerini alın

## Katkı

Bu projeye katkıda bulunmadan önce lütfen güvenlikle ilgili bilgileri gözden geçirin.