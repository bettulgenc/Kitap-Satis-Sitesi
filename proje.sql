-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Anamakine: 127.0.0.1
-- Üretim Zamanı: 28 Oca 2025, 14:34:10
-- Sunucu sürümü: 10.4.32-MariaDB
-- PHP Sürümü: 8.2.12

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Veritabanı: `proje`
--

-- --------------------------------------------------------

--
-- Tablo için tablo yapısı `kitaplar`
--

CREATE TABLE `kitaplar` (
  `kitapismi` varchar(50) NOT NULL,
  `yazar` varchar(50) NOT NULL,
  `fiyat` int(20) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8 COLLATE=utf8_turkish_ci;

--
-- Tablo döküm verisi `kitaplar`
--

INSERT INTO `kitaplar` (`kitapismi`, `yazar`, `fiyat`) VALUES
('Hayvan Çiftliği', 'George Orwell', 15),
('Evren Avucunda', 'Cristophe Galfard', 120),
('Uzayda Piknik', 'Arkadi ve Boris Stru', 89),
('Göğe bakma durağı', 'Turgut Uyar', 56),
('Beyaz zambaklar ülkesinde ', 'Grigori Petrov', 39),
('Katalonya\'ya Selam', 'George Orwell', 78),
('Geometri', 'Mustafa Kemal Atatürk', 50),
('1984', 'George Orwell', 50),
('Veronika ölmek istiyor', 'Paulo Coelho', 60),
('Nutuk ', 'Mustafa Kemal Atatürk', 100),
('Sapiens: İnsan Türünün Kısa Bir Tarihi', 'Yuval Noah Harari', 150),
('Evrenin Yapısı', 'Stephen Hawking', 130);

-- --------------------------------------------------------

--
-- Tablo için tablo yapısı `uyeler`
--

CREATE TABLE `uyeler` (
  `isim` varchar(20) NOT NULL,
  `email` varchar(20) NOT NULL,
  `kullanici` varchar(20) NOT NULL,
  `sifre` varchar(20) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8 COLLATE=utf8_turkish_ci;

--
-- Tablo döküm verisi `uyeler`
--

INSERT INTO `uyeler` (`isim`, `email`, `kullanici`, `sifre`) VALUES
('Süleyman Çakır ', 'Süleyman67@gmail.com', 'suleymancakir ', 'Canpolat123'),
('Beyza Diken', 'beyza123@gmail.com', 'beyzadkn', 'beyza123'),
('harun kılıç', 'harun67@gmail.com', 'kilicharun', '456harun'),
('Yusuf Dikeç', 'yusufdikec@gmail.com', 'dikecyusuf', 'dünyaşampionluğu123'),
('Ali Efe Polat Alemda', 'alemdar101@gmail.com', 'polatalemdar', 'elifim'),
('Cüneyd Güneş', 'cüneyd@gmail.com', 'murşithazretleri', 'mürşitlik'),
('Zeynep Tezel', 'zeynep@gmail.com', 'zynptzl', 'kızlarokuycak!!!!!'),
('betül', 'betül', 'betül', 'betül');
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
