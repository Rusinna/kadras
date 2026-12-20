-- MariaDB dump 10.19  Distrib 10.4.32-MariaDB, for Win64 (AMD64)
--
-- Host: localhost    Database: kadras
-- ------------------------------------------------------
-- Server version	10.4.32-MariaDB

/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;
/*!40103 SET @OLD_TIME_ZONE=@@TIME_ZONE */;
/*!40103 SET TIME_ZONE='+00:00' */;
/*!40014 SET @OLD_UNIQUE_CHECKS=@@UNIQUE_CHECKS, UNIQUE_CHECKS=0 */;
/*!40014 SET @OLD_FOREIGN_KEY_CHECKS=@@FOREIGN_KEY_CHECKS, FOREIGN_KEY_CHECKS=0 */;
/*!40101 SET @OLD_SQL_MODE=@@SQL_MODE, SQL_MODE='NO_AUTO_VALUE_ON_ZERO' */;
/*!40111 SET @OLD_SQL_NOTES=@@SQL_NOTES, SQL_NOTES=0 */;

--
-- Table structure for table `atsiliepimai`
--

DROP TABLE IF EXISTS `atsiliepimai`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `atsiliepimai` (
  `atsiliepimo_ID` int(11) NOT NULL AUTO_INCREMENT,
  `rezervacijos_ID` int(11) NOT NULL,
  `ivertinimas` tinyint(4) NOT NULL,
  `komentaras` text NOT NULL,
  `atsiliepimo_data` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`atsiliepimo_ID`),
  UNIQUE KEY `rezervacijos_ID` (`rezervacijos_ID`),
  CONSTRAINT `atsiliepimai_ibfk_1` FOREIGN KEY (`rezervacijos_ID`) REFERENCES `rezervacijos` (`rezervacijos_ID`),
  CONSTRAINT `ck_atsil_ivertinimas` CHECK (`ivertinimas` between 1 and 5)
) ENGINE=InnoDB AUTO_INCREMENT=37 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_lithuanian_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `atsiliepimai`
--

LOCK TABLES `atsiliepimai` WRITE;
/*!40000 ALTER TABLE `atsiliepimai` DISABLE KEYS */;
INSERT INTO `atsiliepimai` VALUES (1,1,5,'Viskas veikė puikiai, įranga švari ir pakrauta.','2026-11-09 12:00:00'),(2,2,5,'Labai patogus atsiėmimas, rekomenduoju.','2026-11-07 12:00:00'),(3,3,5,'Įranga kaip nauja, savininkas greitai atsakė.','2026-11-05 12:00:00'),(4,4,4,'Puikiai tiko fotosesijai, nuomosiu dar.','2026-11-03 12:00:00'),(5,5,5,'Gera būklė, aiškios instrukcijos.','2026-11-01 12:00:00'),(6,6,4,'Viskas gerai, tik norėtųsi dar vienos baterijos.','2026-10-30 12:00:00'),(7,7,4,'Greitas paruošimas ir sklandus grąžinimas.','2026-10-28 12:00:00'),(8,8,4,'Tikrai verta savo kainos.','2026-10-26 12:00:00'),(9,9,4,'Viskas veikė puikiai, įranga švari ir pakrauta.','2026-10-24 12:00:00'),(10,10,5,'Labai patogus atsiėmimas, rekomenduoju.','2026-10-22 12:00:00'),(11,11,5,'Įranga kaip nauja, savininkas greitai atsakė.','2026-10-20 12:00:00'),(12,12,5,'Puikiai tiko fotosesijai, nuomosiu dar.','2026-10-18 12:00:00'),(13,13,5,'Gera būklė, aiškios instrukcijos.','2026-10-16 12:00:00'),(14,14,5,'Viskas gerai, tik norėtųsi dar vienos baterijos.','2026-10-14 12:00:00'),(15,15,5,'Greitas paruošimas ir sklandus grąžinimas.','2026-10-12 12:00:00'),(16,16,5,'Tikrai verta savo kainos.','2026-10-10 12:00:00'),(17,17,5,'Viskas veikė puikiai, įranga švari ir pakrauta.','2026-10-08 12:00:00'),(18,18,5,'Labai patogus atsiėmimas, rekomenduoju.','2026-10-06 12:00:00'),(19,19,5,'Įranga kaip nauja, savininkas greitai atsakė.','2026-10-04 12:00:00'),(20,20,5,'Puikiai tiko fotosesijai, nuomosiu dar.','2026-10-02 12:00:00'),(21,21,4,'Gera būklė, aiškios instrukcijos.','2026-09-30 12:00:00'),(22,22,4,'Viskas gerai, tik norėtųsi dar vienos baterijos.','2026-09-28 12:00:00'),(23,23,4,'Greitas paruošimas ir sklandus grąžinimas.','2026-09-26 12:00:00'),(24,24,4,'Tikrai verta savo kainos.','2026-09-24 12:00:00'),(25,25,4,'Viskas veikė puikiai, įranga švari ir pakrauta.','2026-09-22 12:00:00'),(26,26,5,'Labai patogus atsiėmimas, rekomenduoju.','2026-09-20 12:00:00'),(27,27,5,'Įranga kaip nauja, savininkas greitai atsakė.','2026-09-18 12:00:00'),(28,28,4,'Puikiai tiko fotosesijai, nuomosiu dar.','2026-09-16 12:00:00'),(29,29,4,'Gera būklė, aiškios instrukcijos.','2026-09-14 12:00:00'),(30,30,5,'Viskas gerai, tik norėtųsi dar vienos baterijos.','2026-06-05 12:00:00'),(31,31,5,'Greitas paruošimas ir sklandus grąžinimas.','2026-06-02 12:00:00'),(32,32,5,'Tikrai verta savo kainos.','2026-05-30 12:00:00'),(33,33,4,'Viskas veikė puikiai, įranga švari ir pakrauta.','2026-05-27 12:00:00'),(34,34,5,'Labai patogus atsiėmimas, rekomenduoju.','2026-05-24 12:00:00'),(35,35,5,'Įranga kaip nauja, savininkas greitai atsakė.','2026-05-21 12:00:00'),(36,36,4,'Puikiai tiko fotosesijai, nuomosiu dar.','2026-05-18 12:00:00');
/*!40000 ALTER TABLE `atsiliepimai` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `el_laiskai`
--

DROP TABLE IF EXISTS `el_laiskai`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `el_laiskai` (
  `laisko_ID` int(11) NOT NULL AUTO_INCREMENT,
  `gavejo_ID` int(11) NOT NULL,
  `rezervacijos_ID` int(11) DEFAULT NULL,
  `tipo_ID` tinyint(4) NOT NULL,
  `siuntimo_data` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`laisko_ID`),
  KEY `gavejo_ID` (`gavejo_ID`),
  KEY `rezervacijos_ID` (`rezervacijos_ID`),
  KEY `tipo_ID` (`tipo_ID`),
  CONSTRAINT `el_laiskai_ibfk_1` FOREIGN KEY (`gavejo_ID`) REFERENCES `vartotojai` (`vartotojo_ID`),
  CONSTRAINT `el_laiskai_ibfk_2` FOREIGN KEY (`rezervacijos_ID`) REFERENCES `rezervacijos` (`rezervacijos_ID`) ON DELETE SET NULL,
  CONSTRAINT `el_laiskai_ibfk_3` FOREIGN KEY (`tipo_ID`) REFERENCES `el_laisku_tipai` (`tipo_ID`)
) ENGINE=InnoDB AUTO_INCREMENT=76 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_lithuanian_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `el_laiskai`
--

LOCK TABLES `el_laiskai` WRITE;
/*!40000 ALTER TABLE `el_laiskai` DISABLE KEYS */;
INSERT INTO `el_laiskai` VALUES (1,2,38,12,'2026-12-07 22:51:59'),(2,2,38,1,'2026-12-07 22:51:59'),(3,1,38,2,'2026-12-07 22:51:59'),(4,2,39,12,'2026-12-07 22:51:59'),(5,2,39,1,'2026-12-07 22:51:59'),(6,1,39,2,'2026-12-07 22:51:59'),(7,2,40,12,'2026-12-07 22:51:59'),(8,2,40,1,'2026-12-07 22:51:59'),(9,1,40,2,'2026-12-07 22:51:59'),(10,2,41,12,'2026-12-07 22:51:59'),(11,2,41,1,'2026-12-07 22:51:59'),(12,1,41,2,'2026-12-07 22:51:59'),(13,2,42,12,'2026-12-07 22:51:59'),(14,2,42,1,'2026-12-07 22:51:59'),(15,1,42,2,'2026-12-07 22:51:59'),(16,2,43,12,'2026-12-07 22:51:59'),(17,2,43,1,'2026-12-07 22:51:59'),(18,1,43,2,'2026-12-07 22:51:59'),(19,2,44,12,'2026-12-07 22:51:59'),(20,2,44,1,'2026-12-07 22:51:59'),(21,1,44,2,'2026-12-07 22:51:59'),(22,2,45,12,'2026-12-07 22:51:59'),(23,2,45,1,'2026-12-07 22:51:59'),(24,1,45,2,'2026-12-07 22:51:59'),(25,2,46,12,'2026-12-07 22:51:59'),(26,2,46,1,'2026-12-07 22:51:59'),(27,1,46,2,'2026-12-07 22:51:59'),(28,2,47,12,'2026-12-07 22:51:59'),(29,2,47,1,'2026-12-07 22:51:59'),(30,1,47,2,'2026-12-07 22:51:59'),(31,2,48,12,'2026-12-07 22:51:59'),(32,2,48,1,'2026-12-07 22:51:59'),(33,1,48,2,'2026-12-07 22:51:59'),(34,2,49,12,'2026-12-07 22:51:59'),(35,2,49,1,'2026-12-07 22:51:59'),(36,1,49,2,'2026-12-07 22:51:59'),(37,2,50,12,'2026-12-07 22:51:59'),(38,2,50,1,'2026-12-07 22:51:59'),(39,1,50,2,'2026-12-07 22:51:59'),(40,2,51,12,'2026-12-07 22:51:59'),(41,2,51,1,'2026-12-07 22:51:59'),(42,1,51,2,'2026-12-07 22:51:59'),(43,2,52,12,'2026-12-07 22:51:59'),(44,2,52,1,'2026-12-07 22:51:59'),(45,1,52,2,'2026-12-07 22:51:59'),(46,2,53,12,'2026-12-07 22:51:59'),(47,2,53,1,'2026-12-07 22:51:59'),(48,1,53,2,'2026-12-07 22:51:59'),(49,2,54,12,'2026-12-07 22:51:59'),(50,2,54,1,'2026-12-07 22:51:59'),(51,1,54,2,'2026-12-07 22:51:59'),(52,2,42,5,'2026-12-07 22:51:59'),(53,2,43,5,'2026-12-07 22:51:59'),(54,2,44,5,'2026-12-07 22:51:59'),(55,2,45,5,'2026-12-07 22:51:59'),(56,2,46,5,'2026-12-07 22:51:59'),(57,2,47,5,'2026-12-07 22:51:59'),(58,2,48,5,'2026-12-07 22:51:59'),(59,2,49,5,'2026-12-07 22:51:59'),(60,1,50,10,'2026-12-07 22:51:59'),(61,1,51,10,'2026-12-07 22:51:59'),(62,2,50,11,'2026-12-07 22:51:59'),(63,2,52,6,'2026-12-07 22:51:59'),(64,1,52,6,'2026-12-07 22:51:59'),(65,2,52,13,'2026-12-07 22:51:59'),(66,2,53,6,'2026-12-07 22:51:59'),(67,1,53,6,'2026-12-07 22:51:59'),(68,2,53,13,'2026-12-07 22:51:59'),(69,2,54,6,'2026-12-07 22:51:59'),(70,1,54,6,'2026-12-07 22:51:59'),(71,2,54,13,'2026-12-07 22:51:59'),(72,1,41,9,'2026-12-07 22:51:59'),(73,2,43,3,'2026-12-07 22:51:59'),(74,2,44,3,'2026-12-07 22:51:59'),(75,2,45,4,'2026-12-07 22:51:59');
/*!40000 ALTER TABLE `el_laiskai` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `el_laisku_tipai`
--

DROP TABLE IF EXISTS `el_laisku_tipai`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `el_laisku_tipai` (
  `tipo_ID` tinyint(4) NOT NULL AUTO_INCREMENT,
  `pavadinimas` varchar(60) NOT NULL,
  PRIMARY KEY (`tipo_ID`),
  UNIQUE KEY `pavadinimas` (`pavadinimas`)
) ENGINE=InnoDB AUTO_INCREMENT=14 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_lithuanian_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `el_laisku_tipai`
--

LOCK TABLES `el_laisku_tipai` WRITE;
/*!40000 ALTER TABLE `el_laisku_tipai` DISABLE KEYS */;
INSERT INTO `el_laisku_tipai` VALUES (12,'Apmokėjimo patvirtinimas'),(5,'Įranga paruošta'),(2,'Nauja rezervacija savininkui'),(11,'Pasiūlyta alternatyva'),(13,'Pinigų grąžinimas'),(3,'Priminimas apie atsiėmimą'),(4,'Priminimas apie grąžinimą'),(9,'Priminimas savininkui (2 val.)'),(8,'Priminimas savininkui (24 val.)'),(6,'Rezervacija atšaukta'),(10,'Rezervacijos konfliktas'),(1,'Rezervacijos patvirtinimas'),(7,'Slaptažodžio atkūrimas');
/*!40000 ALTER TABLE `el_laisku_tipai` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `gamintojai`
--

DROP TABLE IF EXISTS `gamintojai`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `gamintojai` (
  `gam_ID` int(11) NOT NULL AUTO_INCREMENT,
  `pavadinimas` varchar(50) NOT NULL,
  PRIMARY KEY (`gam_ID`),
  UNIQUE KEY `pavadinimas` (`pavadinimas`)
) ENGINE=InnoDB AUTO_INCREMENT=14 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_lithuanian_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `gamintojai`
--

LOCK TABLES `gamintojai` WRITE;
/*!40000 ALTER TABLE `gamintojai` DISABLE KEYS */;
INSERT INTO `gamintojai` VALUES (8,'Aputure'),(2,'Canon'),(6,'Colorama'),(10,'Fujifilm'),(3,'Godox'),(12,'Lowepro'),(7,'Manfrotto'),(4,'Nanlite'),(5,'Neewer'),(13,'Nikon'),(11,'Peak Design'),(9,'Rode'),(1,'Sony');
/*!40000 ALTER TABLE `gamintojai` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `iranga`
--

DROP TABLE IF EXISTS `iranga`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `iranga` (
  `iranga_ID` int(11) NOT NULL AUTO_INCREMENT,
  `pavadinimas` varchar(100) NOT NULL,
  `aprasymas` text NOT NULL,
  `specifikacijos` text DEFAULT NULL,
  `dienos_kaina` decimal(8,2) NOT NULL,
  `paruosimo_trukme_val` tinyint(4) NOT NULL DEFAULT 4,
  `savininko_ID` int(11) NOT NULL,
  `kat_ID` int(11) NOT NULL,
  `gam_ID` int(11) NOT NULL,
  `prieinama_nuo` date DEFAULT NULL,
  `prieinama_iki` date DEFAULT NULL,
  `matoma` tinyint(1) NOT NULL DEFAULT 1,
  `pazeista` tinyint(1) NOT NULL DEFAULT 0,
  `pasalinta` tinyint(1) NOT NULL DEFAULT 0,
  `ikelimo_data` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`iranga_ID`),
  KEY `savininko_ID` (`savininko_ID`),
  KEY `kat_ID` (`kat_ID`),
  KEY `gam_ID` (`gam_ID`),
  CONSTRAINT `iranga_ibfk_1` FOREIGN KEY (`savininko_ID`) REFERENCES `vartotojai` (`vartotojo_ID`),
  CONSTRAINT `iranga_ibfk_2` FOREIGN KEY (`kat_ID`) REFERENCES `kategorijos` (`kat_ID`),
  CONSTRAINT `iranga_ibfk_3` FOREIGN KEY (`gam_ID`) REFERENCES `gamintojai` (`gam_ID`),
  CONSTRAINT `ck_irangos_kaina` CHECK (`dienos_kaina` > 0),
  CONSTRAINT `ck_irangos_paruosimas` CHECK (`paruosimo_trukme_val` between 0 and 24),
  CONSTRAINT `ck_irangos_laikotarpis` CHECK (`prieinama_nuo` is null or `prieinama_iki` is null or `prieinama_nuo` <= `prieinama_iki`)
) ENGINE=InnoDB AUTO_INCREMENT=31 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_lithuanian_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `iranga`
--

LOCK TABLES `iranga` WRITE;
/*!40000 ALTER TABLE `iranga` DISABLE KEYS */;
INSERT INTO `iranga` VALUES (1,'Sony A7 III','Sony A7 III – patikimas fotoaparatas fotografavimui ir filmavimui. Prieš kiekvieną nuomą patikrinamas, išvalomas ir pakraunamos baterijos.','Jutiklis: Pilno kadro, 24,2 MP\nVaizdo įrašymas: 4K 30p\nKomplekte: 2 baterijos, kroviklis, kortelė 64 GB',29.00,4,1,1,1,NULL,NULL,1,0,0,'2026-12-07 22:51:59'),(2,'Canon EOS R5','Canon EOS R5 – patikimas fotoaparatas fotografavimui ir filmavimui. Prieš kiekvieną nuomą patikrinamas, išvalomas ir pakraunamos baterijos.','Jutiklis: Pilno kadro, 45 MP\nVaizdo įrašymas: 8K 30p\nKomplekte: 2 baterijos, kroviklis, CFexpress 128 GB',60.00,4,1,1,2,NULL,NULL,1,0,0,'2026-12-07 22:51:59'),(3,'Sony FE 24-70 mm f/2.8 GM','Sony FE 24-70 mm f/2.8 GM – objektyvas, patikrintas ir išvalytas prieš kiekvieną nuomą. Nuomojamas su dangteliais ir dėklu.','Tvirtinimas: Sony E\nŽidinio nuotolis: 24–70 mm\nŠviesumas: f/2.8',25.00,4,1,2,1,NULL,NULL,1,0,0,'2026-12-07 22:51:59'),(4,'Godox AD600 Pro','Godox AD600 Pro – apšvietimo įranga studijai ir lauko fotosesijoms. Prieš nuomą patikrinama ir paruošiama naudoti.','Galia: 600 Ws\nValdymas: Godox X sistema (2,4 GHz)\nKomplekte: baterija, kroviklis, reflektorius',22.00,4,1,3,3,NULL,NULL,1,0,0,'2026-12-07 22:51:59'),(5,'Nanlite Forza 720','Nanlite Forza 720 – apšvietimo įranga studijai ir lauko fotosesijoms. Prieš nuomą patikrinama ir paruošiama naudoti.','Galia: 720 W (LED)\nSpalvinė temperatūra: 5600 K\nKomplekte: stovas, valdymo blokas, reflektorius',35.00,4,1,3,4,NULL,NULL,1,0,0,'2026-12-07 22:51:59'),(6,'Godox SL60W šviestuvas','Godox SL60W šviestuvas – apšvietimo įranga studijai ir lauko fotosesijoms. Prieš nuomą patikrinama ir paruošiama naudoti.','Galia: 60 W (LED)\nSpalvinė temperatūra: 5600 K\nKomplekte: stovas, softboksas 60×60 cm',12.00,4,1,3,3,NULL,NULL,1,0,0,'2026-12-07 22:51:59'),(7,'Šviesos kubas 60 cm','Šviesos kubas 60 cm – fotografavimo priedas, patikrintas ir paruoštas naudoti.','Dydis: 60 × 60 × 60 cm\nFonai: baltas, juodas, pilkas\nKomplekte: LED juosta, dėklas',6.00,4,1,5,5,NULL,NULL,1,0,0,'2026-12-07 22:51:59'),(8,'Popierinis fonas, pilkas 2,7 m','Popierinis fonas, pilkas 2,7 m – fotografavimo fonas studijai. Nuomojamas su laikikliu, prieš nuomą patikrinamas.','Plotis: 2,72 m\nIlgis: 11 m\nSpalva: pilka',8.00,4,1,4,6,NULL,NULL,1,0,0,'2026-12-07 22:51:59'),(9,'Atšvaitas 110 cm','Atšvaitas 110 cm – fotografavimo priedas, patikrintas ir paruoštas naudoti.','Skersmuo: 110 cm\nPaviršiai: 5 viename: baltas, sidabrinis, auksinis, juodas, permatomas\nKomplekte: dėklas',5.00,4,1,5,3,NULL,NULL,1,0,0,'2026-12-07 22:51:59'),(10,'Manfrotto trikojis 190','Manfrotto trikojis 190 – fotografavimo priedas, patikrintas ir paruoštas naudoti.','Didžiausias aukštis: 160 cm\nApkrova: iki 7 kg\nGalva: rutulinė',6.00,4,1,5,7,NULL,NULL,1,0,0,'2026-12-07 22:51:59'),(11,'Sony A7 IV','Sony A7 IV – patikimas fotoaparatas fotografavimui ir filmavimui. Prieš kiekvieną nuomą patikrinamas, išvalomas ir pakraunamos baterijos.','Jutiklis: Pilno kadro, 33 MP\nVaizdo įrašymas: 4K 60p\nKomplekte: 2 baterijos, kroviklis',29.00,4,1,1,1,NULL,NULL,0,1,0,'2026-12-07 22:51:59'),(12,'Sony A7S III','Sony A7S III – patikimas fotoaparatas fotografavimui ir filmavimui. Prieš kiekvieną nuomą patikrinamas, išvalomas ir pakraunamos baterijos.','Jutiklis: Pilno kadro, 12,1 MP\nVaizdo įrašymas: 4K 120p\nKomplekte: 3 baterijos, kroviklis, CFexpress 160 GB',45.00,4,1,1,1,NULL,NULL,1,0,0,'2026-12-07 22:51:59'),(13,'Sony ZV-E1','Sony ZV-E1 – patikimas fotoaparatas fotografavimui ir filmavimui. Prieš kiekvieną nuomą patikrinamas, išvalomas ir pakraunamos baterijos.','Jutiklis: Pilno kadro, 12,1 MP\nVaizdo įrašymas: 4K 60p\nKomplekte: 2 baterijos, kroviklis',35.00,4,1,1,1,NULL,NULL,1,0,0,'2026-12-07 22:51:59'),(14,'Sony FE 24-105 mm f/4 G','Sony FE 24-105 mm f/4 G – objektyvas, patikrintas ir išvalytas prieš kiekvieną nuomą. Nuomojamas su dangteliais ir dėklu.','Tvirtinimas: Sony E\nŽidinio nuotolis: 24–105 mm\nŠviesumas: f/4, stabilizacija',20.00,4,1,2,1,NULL,NULL,1,0,0,'2026-12-07 22:51:59'),(15,'Sony FE 85 mm f/1.8','Sony FE 85 mm f/1.8 – objektyvas, patikrintas ir išvalytas prieš kiekvieną nuomą. Nuomojamas su dangteliais ir dėklu.','Tvirtinimas: Sony E\nŽidinio nuotolis: 85 mm\nŠviesumas: f/1.8',12.00,4,1,2,1,NULL,NULL,1,0,0,'2026-12-07 22:51:59'),(16,'Aputure Amaran 200d','Aputure Amaran 200d – apšvietimo įranga studijai ir lauko fotosesijoms. Prieš nuomą patikrinama ir paruošiama naudoti.','Galia: 200 W (LED)\nSpalvinė temperatūra: 5600 K\nKomplekte: stovas, softboksas',18.00,4,1,3,8,NULL,NULL,1,0,0,'2026-12-07 22:51:59'),(17,'Manfrotto 502 vaizdo trikojis','Manfrotto 502 vaizdo trikojis – fotografavimo priedas, patikrintas ir paruoštas naudoti.','Didžiausias aukštis: 150 cm\nApkrova: iki 7 kg\nGalva: vaizdo (sklandaus judesio)',12.00,4,1,5,7,NULL,NULL,1,0,0,'2026-12-07 22:51:59'),(18,'Rode VideoMic NTG','Rode VideoMic NTG – fotografavimo priedas, patikrintas ir paruoštas naudoti.','Tipas: kryptingas mikrofonas\nJungtis: 3,5 mm ir USB-C\nKomplekte: vėjo apsauga, laidai',8.00,4,1,5,9,NULL,NULL,1,0,0,'2026-12-07 22:51:59'),(19,'Fujifilm X-T5','Fujifilm X-T5 – patikimas fotoaparatas fotografavimui ir filmavimui. Prieš kiekvieną nuomą patikrinamas, išvalomas ir pakraunamos baterijos.','Jutiklis: APS-C, 40 MP\nVaizdo įrašymas: 6,2K 30p\nKomplekte: 2 baterijos, kroviklis',32.00,4,1,1,10,NULL,NULL,1,0,0,'2026-12-07 22:51:59'),(20,'Fujinon XF 18-55 mm f/2.8-4','Fujinon XF 18-55 mm f/2.8-4 – objektyvas, patikrintas ir išvalytas prieš kiekvieną nuomą. Nuomojamas su dangteliais ir dėklu.','Tvirtinimas: Fujifilm X\nŽidinio nuotolis: 18–55 mm\nŠviesumas: f/2.8–4, stabilizacija',10.00,4,1,2,10,NULL,NULL,1,0,0,'2026-12-07 22:51:59'),(21,'Peak Design kelioninis trikojis','Peak Design kelioninis trikojis – fotografavimo priedas, patikrintas ir paruoštas naudoti.','Didžiausias aukštis: 152 cm\nSvoris: 1,3 kg\nGalva: rutulinė',8.00,4,1,5,11,NULL,NULL,1,0,0,'2026-12-07 22:51:59'),(22,'Canon EOS R50','Canon EOS R50 – patikimas fotoaparatas fotografavimui ir filmavimui. Prieš kiekvieną nuomą patikrinamas, išvalomas ir pakraunamos baterijos.','Jutiklis: APS-C, 24,2 MP\nVaizdo įrašymas: 4K 30p\nKomplekte: baterija, kroviklis',22.00,4,1,1,2,NULL,NULL,1,0,0,'2026-12-07 22:51:59'),(23,'Canon RF-S 18-45 mm','Canon RF-S 18-45 mm – objektyvas, patikrintas ir išvalytas prieš kiekvieną nuomą. Nuomojamas su dangteliais ir dėklu.','Tvirtinimas: Canon RF\nŽidinio nuotolis: 18–45 mm\nŠviesumas: f/4,5–6,3, stabilizacija',6.00,4,1,2,2,NULL,NULL,1,0,0,'2026-12-07 22:51:59'),(24,'Manfrotto Compact trikojis','Manfrotto Compact trikojis – fotografavimo priedas, patikrintas ir paruoštas naudoti.','Didžiausias aukštis: 155 cm\nApkrova: iki 1,5 kg\nGalva: trijų krypčių',4.00,4,1,5,7,NULL,NULL,1,0,0,'2026-12-07 22:51:59'),(25,'Lowepro fotokrepšys','Lowepro fotokrepšys – fotografavimo priedas, patikrintas ir paruoštas naudoti.','Talpa: kamera ir 2 objektyvai\nMatmenys: 26 × 18 × 34 cm\nYpatybės: atsparus lietui',3.00,4,1,5,12,NULL,NULL,1,0,0,'2026-12-07 22:51:59'),(26,'Nikon Z6 II','Nikon Z6 II – patikimas fotoaparatas fotografavimui ir filmavimui. Prieš kiekvieną nuomą patikrinamas, išvalomas ir pakraunamos baterijos.','Jutiklis: Pilno kadro, 24,5 MP\nVaizdo įrašymas: 4K 60p\nKomplekte: 2 baterijos, kroviklis',40.00,4,1,1,13,NULL,NULL,1,0,0,'2026-12-07 22:51:59'),(27,'Nikon Z 24-70 mm f/4 S','Nikon Z 24-70 mm f/4 S – objektyvas, patikrintas ir išvalytas prieš kiekvieną nuomą. Nuomojamas su dangteliais ir dėklu.','Tvirtinimas: Nikon Z\nŽidinio nuotolis: 24–70 mm\nŠviesumas: f/4',15.00,4,1,2,13,NULL,NULL,1,0,0,'2026-12-07 22:51:59'),(28,'Nikon Z 70-200 mm f/2.8 VR S','Nikon Z 70-200 mm f/2.8 VR S – objektyvas, patikrintas ir išvalytas prieš kiekvieną nuomą. Nuomojamas su dangteliais ir dėklu.','Tvirtinimas: Nikon Z\nŽidinio nuotolis: 70–200 mm\nŠviesumas: f/2.8, stabilizacija',25.00,4,1,2,13,NULL,NULL,1,0,0,'2026-12-07 22:51:59'),(29,'Godox V1 blykstė','Godox V1 blykstė – apšvietimo įranga studijai ir lauko fotosesijoms. Prieš nuomą patikrinama ir paruošiama naudoti.','Galia: 76 Ws\nGalva: apvali\nSuderinamumas: Nikon TTL',8.00,4,1,3,3,NULL,NULL,1,0,0,'2026-12-07 22:51:59'),(30,'Nikon EN-EL15c baterijų rinkinys','Nikon EN-EL15c baterijų rinkinys – fotografavimo priedas, patikrintas ir paruoštas naudoti.','Kiekis: 3 baterijos\nKroviklis: USB-C\nTinka: Nikon Z6 II',4.00,4,1,5,13,NULL,NULL,1,0,0,'2026-12-07 22:51:59');
/*!40000 ALTER TABLE `iranga` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `irangos_budai`
--

DROP TABLE IF EXISTS `irangos_budai`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `irangos_budai` (
  `iranga_ID` int(11) NOT NULL,
  `budo_ID` tinyint(4) NOT NULL,
  PRIMARY KEY (`iranga_ID`,`budo_ID`),
  KEY `budo_ID` (`budo_ID`),
  CONSTRAINT `irangos_budai_ibfk_1` FOREIGN KEY (`iranga_ID`) REFERENCES `iranga` (`iranga_ID`) ON DELETE CASCADE,
  CONSTRAINT `irangos_budai_ibfk_2` FOREIGN KEY (`budo_ID`) REFERENCES `perdavimo_budai` (`budo_ID`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_lithuanian_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `irangos_budai`
--

LOCK TABLES `irangos_budai` WRITE;
/*!40000 ALTER TABLE `irangos_budai` DISABLE KEYS */;
INSERT INTO `irangos_budai` VALUES (1,1),(1,2),(2,1),(3,1),(3,2),(4,1),(4,2),(5,2),(6,1),(6,2),(7,1),(7,2),(8,1),(9,1),(9,2),(10,1),(10,2),(11,1),(11,2),(12,1),(12,2),(13,1),(13,2),(14,1),(14,2),(15,1),(15,2),(16,1),(16,2),(17,1),(17,2),(18,1),(18,2),(19,2),(20,2),(21,2),(22,2),(23,2),(24,2),(25,2),(26,2),(27,2),(28,2),(29,2),(30,2);
/*!40000 ALTER TABLE `irangos_budai` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `irangos_nuotraukos`
--

DROP TABLE IF EXISTS `irangos_nuotraukos`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `irangos_nuotraukos` (
  `nuotraukos_ID` int(11) NOT NULL AUTO_INCREMENT,
  `iranga_ID` int(11) NOT NULL,
  `failo_kelias` varchar(255) NOT NULL,
  `eiles_nr` tinyint(4) NOT NULL DEFAULT 1,
  PRIMARY KEY (`nuotraukos_ID`),
  KEY `iranga_ID` (`iranga_ID`),
  CONSTRAINT `irangos_nuotraukos_ibfk_1` FOREIGN KEY (`iranga_ID`) REFERENCES `iranga` (`iranga_ID`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=31 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_lithuanian_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `irangos_nuotraukos`
--

LOCK TABLES `irangos_nuotraukos` WRITE;
/*!40000 ALTER TABLE `irangos_nuotraukos` DISABLE KEYS */;
INSERT INTO `irangos_nuotraukos` VALUES (1,1,'assets/img/iranga/sony-a7iii.jpg',1),(2,2,'assets/img/iranga/canon-r5.jpg',1),(3,3,'assets/img/iranga/sony-fe2470.jpg',1),(4,4,'assets/img/iranga/godox-ad600.jpg',1),(5,5,'assets/img/iranga/nanlite-720.jpg',1),(6,6,'assets/img/iranga/godox-sl60.jpg',1),(7,7,'assets/img/iranga/sviesos-kubas.jpg',1),(8,8,'assets/img/iranga/fonas-pilkas.jpg',1),(9,9,'assets/img/iranga/atsvaitas-110.jpg',1),(10,10,'assets/img/iranga/manfrotto-190.jpg',1),(11,11,'assets/img/iranga/sony-a7iv.jpg',1),(12,12,'assets/img/iranga/sony-a7s3.jpg',1),(13,13,'assets/img/iranga/sony-zve1.jpg',1),(14,14,'assets/img/iranga/sony-fe24105.jpg',1),(15,15,'assets/img/iranga/sony-fe85.jpg',1),(16,16,'assets/img/iranga/amaran-200d.jpg',1),(17,17,'assets/img/iranga/manfrotto-502.jpg',1),(18,18,'assets/img/iranga/rode-ntg.jpg',1),(19,19,'assets/img/iranga/fuji-xt5.jpg',1),(20,20,'assets/img/iranga/fuji-1855.jpg',1),(21,21,'assets/img/iranga/peak-trikojis.jpg',1),(22,22,'assets/img/iranga/canon-r50.jpg',1),(23,23,'assets/img/iranga/canon-rf1845.jpg',1),(24,24,'assets/img/iranga/manfrotto-compact.jpg',1),(25,25,'assets/img/iranga/lowepro-krepsys.jpg',1),(26,26,'assets/img/iranga/nikon-z6ii.jpg',1),(27,27,'assets/img/iranga/nikon-z2470.jpg',1),(28,28,'assets/img/iranga/nikon-z70200.jpg',1),(29,29,'assets/img/iranga/godox-v1.jpg',1),(30,30,'assets/img/iranga/nikon-enel15.jpg',1);
/*!40000 ALTER TABLE `irangos_nuotraukos` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `kategorijos`
--

DROP TABLE IF EXISTS `kategorijos`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `kategorijos` (
  `kat_ID` int(11) NOT NULL AUTO_INCREMENT,
  `pavadinimas` varchar(50) NOT NULL,
  PRIMARY KEY (`kat_ID`),
  UNIQUE KEY `pavadinimas` (`pavadinimas`)
) ENGINE=InnoDB AUTO_INCREMENT=6 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_lithuanian_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `kategorijos`
--

LOCK TABLES `kategorijos` WRITE;
/*!40000 ALTER TABLE `kategorijos` DISABLE KEYS */;
INSERT INTO `kategorijos` VALUES (3,'Apšvietimas'),(4,'Fonai'),(1,'Kameros'),(2,'Objektyvai'),(5,'Priedai');
/*!40000 ALTER TABLE `kategorijos` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `komplektai`
--

DROP TABLE IF EXISTS `komplektai`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `komplektai` (
  `komplekto_ID` int(11) NOT NULL AUTO_INCREMENT,
  `pavadinimas` varchar(100) NOT NULL,
  `aprasymas` text NOT NULL,
  `dienos_kaina` decimal(8,2) NOT NULL,
  `savininko_ID` int(11) NOT NULL,
  `paskirties_ID` int(11) NOT NULL,
  `nuotrauka` varchar(255) DEFAULT NULL,
  `matomas` tinyint(1) NOT NULL DEFAULT 1,
  PRIMARY KEY (`komplekto_ID`),
  KEY `savininko_ID` (`savininko_ID`),
  KEY `paskirties_ID` (`paskirties_ID`),
  CONSTRAINT `komplektai_ibfk_1` FOREIGN KEY (`savininko_ID`) REFERENCES `vartotojai` (`vartotojo_ID`),
  CONSTRAINT `komplektai_ibfk_2` FOREIGN KEY (`paskirties_ID`) REFERENCES `paskirtys` (`paskirties_ID`),
  CONSTRAINT `ck_komplekto_kaina` CHECK (`dienos_kaina` > 0)
) ENGINE=InnoDB AUTO_INCREMENT=9 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_lithuanian_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `komplektai`
--

LOCK TABLES `komplektai` WRITE;
/*!40000 ALTER TABLE `komplektai` DISABLE KEYS */;
INSERT INTO `komplektai` VALUES (1,'Vestuvių videografijos komplektas','Viskas vestuvių filmavimui: kamera, kuri gerai filmuoja prietemoje, du objektyvai, vaizdo trikojis ir šviestuvas.',95.00,1,1,'assets/img/iranga/sony-a7s3.jpg',1),(2,'Portretų studijos komplektas','Viskas, ko reikia portretų fotosesijai: šviesa, fonas ir atrama.',36.00,1,2,'assets/img/iranga/godox-ad600.jpg',1),(3,'Kelionių fotografo komplektas','Lengva kamera, universalus objektyvas ir sulankstomas trikojis, kurie telpa į kuprinę.',42.00,1,3,'assets/img/iranga/fuji-xt5.jpg',1),(4,'Produktų fotografavimo komplektas','Produktų nuotraukoms el. parduotuvei: šviesos kubas, du vienodi šviestuvai, fonas ir trikojis.',34.00,1,4,'assets/img/iranga/sviesos-kubas.jpg',1),(5,'Vaizdo tinklaraštininko komplektas','Vaizdo tinklaraščiams ir podkastams: kamera, kryptingas mikrofonas, šviestuvas ir vaizdo trikojis.',52.00,1,5,'assets/img/iranga/sony-zve1.jpg',1),(6,'Renginių fotografo komplektas','Renginiams ir koncertams: kamera, du objektyvai, blykstė ir atsarginės baterijos visai dienai.',64.00,1,6,'assets/img/iranga/nikon-z6ii.jpg',1),(7,'Pradedančiojo komplektas','Pirmiesiems žingsniams fotografijoje: paprasta kamera, objektyvas, trikojis ir krepšys.',30.00,1,7,'assets/img/iranga/canon-r50.jpg',1),(8,'Interjero fotografavimo komplektas','Interjero ir nekilnojamojo turto nuotraukoms: kamera, platus objektyvas ir trikojis.',48.00,1,7,'assets/img/iranga/sony-a7iii.jpg',0);
/*!40000 ALTER TABLE `komplektai` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `komplekto_iranga`
--

DROP TABLE IF EXISTS `komplekto_iranga`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `komplekto_iranga` (
  `komplekto_ID` int(11) NOT NULL,
  `iranga_ID` int(11) NOT NULL,
  `kiekis` tinyint(4) NOT NULL DEFAULT 1,
  PRIMARY KEY (`komplekto_ID`,`iranga_ID`),
  KEY `iranga_ID` (`iranga_ID`),
  CONSTRAINT `komplekto_iranga_ibfk_1` FOREIGN KEY (`komplekto_ID`) REFERENCES `komplektai` (`komplekto_ID`) ON DELETE CASCADE,
  CONSTRAINT `komplekto_iranga_ibfk_2` FOREIGN KEY (`iranga_ID`) REFERENCES `iranga` (`iranga_ID`),
  CONSTRAINT `ck_komplekto_kiekis` CHECK (`kiekis` between 1 and 10)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_lithuanian_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `komplekto_iranga`
--

LOCK TABLES `komplekto_iranga` WRITE;
/*!40000 ALTER TABLE `komplekto_iranga` DISABLE KEYS */;
INSERT INTO `komplekto_iranga` VALUES (1,12,1),(1,14,1),(1,15,1),(1,16,1),(1,17,1),(2,4,1),(2,8,1),(2,9,1),(2,10,1),(3,19,1),(3,20,1),(3,21,1),(4,6,2),(4,7,1),(4,8,1),(4,10,1),(5,13,1),(5,16,1),(5,17,1),(5,18,1),(6,26,1),(6,27,1),(6,28,1),(6,29,1),(6,30,1),(7,22,1),(7,23,1),(7,24,1),(7,25,1),(8,1,1),(8,3,1),(8,10,1);
/*!40000 ALTER TABLE `komplekto_iranga` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `mokejimai`
--

DROP TABLE IF EXISTS `mokejimai`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `mokejimai` (
  `mokejimo_ID` int(11) NOT NULL AUTO_INCREMENT,
  `rezervacijos_ID` int(11) NOT NULL,
  `suma` decimal(8,2) NOT NULL,
  `busenos_ID` tinyint(4) NOT NULL,
  `teikejo_nuoroda` varchar(100) DEFAULT NULL,
  `sukurimo_data` datetime NOT NULL DEFAULT current_timestamp(),
  `apmokejimo_data` datetime DEFAULT NULL,
  `grazinimo_data` datetime DEFAULT NULL,
  PRIMARY KEY (`mokejimo_ID`),
  UNIQUE KEY `rezervacijos_ID` (`rezervacijos_ID`),
  UNIQUE KEY `teikejo_nuoroda` (`teikejo_nuoroda`),
  KEY `busenos_ID` (`busenos_ID`),
  CONSTRAINT `mokejimai_ibfk_1` FOREIGN KEY (`rezervacijos_ID`) REFERENCES `rezervacijos` (`rezervacijos_ID`),
  CONSTRAINT `mokejimai_ibfk_2` FOREIGN KEY (`busenos_ID`) REFERENCES `mokejimo_busenos` (`busenos_ID`),
  CONSTRAINT `ck_mokejimo_suma` CHECK (`suma` > 0)
) ENGINE=InnoDB AUTO_INCREMENT=55 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_lithuanian_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `mokejimai`
--

LOCK TABLES `mokejimai` WRITE;
/*!40000 ALTER TABLE `mokejimai` DISABLE KEYS */;
INSERT INTO `mokejimai` VALUES (1,1,58.00,2,'SIM-9D5284F68F','2026-11-01 14:20:00','2026-11-01 14:23:00',NULL),(2,2,120.00,2,'SIM-D87F5C1485','2026-10-30 14:20:00','2026-10-30 14:23:00',NULL),(3,3,50.00,2,'SIM-C142850CD7','2026-10-28 14:20:00','2026-10-28 14:23:00',NULL),(4,4,44.00,2,'SIM-E7A117C82C','2026-10-26 14:20:00','2026-10-26 14:23:00',NULL),(5,5,70.00,2,'SIM-2C0200CAB5','2026-10-24 14:20:00','2026-10-24 14:23:00',NULL),(6,6,24.00,2,'SIM-8658A1F9F8','2026-10-22 14:20:00','2026-10-22 14:23:00',NULL),(7,7,12.00,2,'SIM-78CAB4B827','2026-10-20 14:20:00','2026-10-20 14:23:00',NULL),(8,8,16.00,2,'SIM-326B3B23DE','2026-10-18 14:20:00','2026-10-18 14:23:00',NULL),(9,9,10.00,2,'SIM-EDE991E869','2026-10-16 14:20:00','2026-10-16 14:23:00',NULL),(10,10,12.00,2,'SIM-B4DD4F1364','2026-10-14 14:20:00','2026-10-14 14:23:00',NULL),(11,11,90.00,2,'SIM-0F343FF417','2026-10-12 14:20:00','2026-10-12 14:23:00',NULL),(12,12,70.00,2,'SIM-954740DF19','2026-10-10 14:20:00','2026-10-10 14:23:00',NULL),(13,13,40.00,2,'SIM-0918E40112','2026-10-08 14:20:00','2026-10-08 14:23:00',NULL),(14,14,24.00,2,'SIM-76861604B7','2026-10-06 14:20:00','2026-10-06 14:23:00',NULL),(15,15,36.00,2,'SIM-F901DB8D44','2026-10-04 14:20:00','2026-10-04 14:23:00',NULL),(16,16,24.00,2,'SIM-75E69BB200','2026-10-02 14:20:00','2026-10-02 14:23:00',NULL),(17,17,16.00,2,'SIM-268B6DD70A','2026-09-30 14:20:00','2026-09-30 14:23:00',NULL),(18,18,64.00,2,'SIM-FE98F6F7A2','2026-09-28 14:20:00','2026-09-28 14:23:00',NULL),(19,19,20.00,2,'SIM-6DC90BCA99','2026-09-26 14:20:00','2026-09-26 14:23:00',NULL),(20,20,16.00,2,'SIM-BE6F37B763','2026-09-24 14:20:00','2026-09-24 14:23:00',NULL),(21,21,44.00,2,'SIM-8AB2A12833','2026-09-22 14:20:00','2026-09-22 14:23:00',NULL),(22,22,12.00,2,'SIM-F183AF2C5C','2026-09-20 14:20:00','2026-09-20 14:23:00',NULL),(23,23,8.00,2,'SIM-7D1AAB5BAB','2026-09-18 14:20:00','2026-09-18 14:23:00',NULL),(24,24,6.00,2,'SIM-A39D6990F7','2026-09-16 14:20:00','2026-09-16 14:23:00',NULL),(25,25,80.00,2,'SIM-5DB244BCA1','2026-09-14 14:20:00','2026-09-14 14:23:00',NULL),(26,26,30.00,2,'SIM-E0F89DE209','2026-09-12 14:20:00','2026-09-12 14:23:00',NULL),(27,27,50.00,2,'SIM-628DCD2918','2026-09-10 14:20:00','2026-09-10 14:23:00',NULL),(28,28,16.00,2,'SIM-507C8F8E09','2026-09-08 14:20:00','2026-09-08 14:23:00',NULL),(29,29,8.00,2,'SIM-10CBBED717','2026-09-06 14:20:00','2026-09-06 14:23:00',NULL),(30,30,190.00,2,'SIM-219F31AC88','2026-05-28 14:20:00','2026-05-28 14:23:00',NULL),(31,31,72.00,2,'SIM-0A68FFF4D6','2026-05-25 14:20:00','2026-05-25 14:23:00',NULL),(32,32,84.00,2,'SIM-B0E6F63882','2026-05-22 14:20:00','2026-05-22 14:23:00',NULL),(33,33,68.00,2,'SIM-AE91A6232D','2026-05-19 14:20:00','2026-05-19 14:23:00',NULL),(34,34,104.00,2,'SIM-DE8C34EEE8','2026-05-16 14:20:00','2026-05-16 14:23:00',NULL),(35,35,128.00,2,'SIM-BB08B4FD94','2026-05-13 14:20:00','2026-05-13 14:23:00',NULL),(36,36,60.00,2,'SIM-686E557C63','2026-05-10 14:20:00','2026-05-10 14:23:00',NULL),(37,37,24.00,1,'SIM-4BC8DE6777','2026-12-07 21:51:59',NULL,NULL),(38,38,87.00,2,'SIM-7E1CE614C7','2026-12-07 21:51:59','2026-12-07 21:54:59',NULL),(39,39,44.00,2,'SIM-C4865FB70D','2026-12-07 14:20:00','2026-12-07 14:23:00',NULL),(40,40,72.00,2,'SIM-0A39AAF0A6','2026-12-07 21:51:59','2026-12-07 21:54:59',NULL),(41,41,12.00,2,'SIM-D8A2B64AF4','2026-12-02 14:20:00','2026-12-02 14:23:00',NULL),(42,42,180.00,2,'SIM-DCDFCCAC22','2026-12-04 14:20:00','2026-12-04 14:23:00',NULL),(43,43,18.00,2,'SIM-F765638BF2','2026-12-01 14:20:00','2026-12-01 14:23:00',NULL),(44,44,105.00,2,'SIM-1341811568','2026-12-02 14:20:00','2026-12-02 14:23:00',NULL),(45,45,100.00,2,'SIM-43EF8DC3FE','2026-11-29 14:20:00','2026-11-29 14:23:00',NULL),(46,46,245.00,2,'SIM-420D395094','2026-11-28 14:20:00','2026-11-28 14:23:00',NULL),(47,47,320.00,2,'SIM-DB8C7A0312','2026-11-30 14:20:00','2026-11-30 14:23:00',NULL),(48,48,96.00,2,'SIM-412398696C','2026-11-25 14:20:00','2026-11-25 14:23:00',NULL),(49,49,87.00,2,'SIM-CD491E9BF5','2026-11-26 14:20:00','2026-11-26 14:23:00',NULL),(50,50,58.00,2,'SIM-575B30AE36','2026-12-07 21:51:59','2026-12-07 21:54:59',NULL),(51,51,58.00,2,'SIM-BCC14B7070','2026-12-07 21:51:59','2026-12-07 21:54:59',NULL),(52,52,90.00,4,'SIM-E9F8B55179','2026-12-05 14:20:00','2026-12-05 14:23:00','2026-12-07 22:51:59'),(53,53,16.00,4,'SIM-445DFE4F00','2026-12-07 21:51:59','2026-12-07 21:54:59','2026-12-07 22:51:59'),(54,54,36.00,4,'SIM-3F6FAF5D07','2026-12-01 14:20:00','2026-12-01 14:23:00','2026-12-07 22:51:59');
/*!40000 ALTER TABLE `mokejimai` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `mokejimo_busenos`
--

DROP TABLE IF EXISTS `mokejimo_busenos`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `mokejimo_busenos` (
  `busenos_ID` tinyint(4) NOT NULL AUTO_INCREMENT,
  `pavadinimas` varchar(30) NOT NULL,
  PRIMARY KEY (`busenos_ID`),
  UNIQUE KEY `pavadinimas` (`pavadinimas`)
) ENGINE=InnoDB AUTO_INCREMENT=5 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_lithuanian_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `mokejimo_busenos`
--

LOCK TABLES `mokejimo_busenos` WRITE;
/*!40000 ALTER TABLE `mokejimo_busenos` DISABLE KEYS */;
INSERT INTO `mokejimo_busenos` VALUES (2,'Apmokėta'),(4,'Grąžinta'),(1,'Laukiama'),(3,'Nepavyko');
/*!40000 ALTER TABLE `mokejimo_busenos` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `paskirtys`
--

DROP TABLE IF EXISTS `paskirtys`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `paskirtys` (
  `paskirties_ID` int(11) NOT NULL AUTO_INCREMENT,
  `pavadinimas` varchar(50) NOT NULL,
  PRIMARY KEY (`paskirties_ID`),
  UNIQUE KEY `pavadinimas` (`pavadinimas`)
) ENGINE=InnoDB AUTO_INCREMENT=8 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_lithuanian_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `paskirtys`
--

LOCK TABLES `paskirtys` WRITE;
/*!40000 ALTER TABLE `paskirtys` DISABLE KEYS */;
INSERT INTO `paskirtys` VALUES (3,'Kelionėms'),(7,'Kita'),(2,'Portretams'),(4,'Produktams'),(6,'Renginiams'),(5,'Vaizdo įrašams'),(1,'Vestuvėms');
/*!40000 ALTER TABLE `paskirtys` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `perdavimo_budai`
--

DROP TABLE IF EXISTS `perdavimo_budai`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `perdavimo_budai` (
  `budo_ID` tinyint(4) NOT NULL AUTO_INCREMENT,
  `pavadinimas` varchar(30) NOT NULL,
  PRIMARY KEY (`budo_ID`),
  UNIQUE KEY `pavadinimas` (`pavadinimas`)
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_lithuanian_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `perdavimo_budai`
--

LOCK TABLES `perdavimo_budai` WRITE;
/*!40000 ALTER TABLE `perdavimo_budai` DISABLE KEYS */;
INSERT INTO `perdavimo_budai` VALUES (2,'Gyvai'),(1,'Spintelė 24/7');
/*!40000 ALTER TABLE `perdavimo_budai` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `rezervacijos`
--

DROP TABLE IF EXISTS `rezervacijos`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `rezervacijos` (
  `rezervacijos_ID` int(11) NOT NULL AUTO_INCREMENT,
  `nuomininko_ID` int(11) NOT NULL,
  `iranga_ID` int(11) DEFAULT NULL,
  `komplekto_ID` int(11) DEFAULT NULL,
  `data_nuo` date NOT NULL,
  `data_iki` date NOT NULL,
  `dienos_kaina` decimal(8,2) NOT NULL,
  `atsiemimo_budo_ID` tinyint(4) NOT NULL,
  `grazinimo_budo_ID` tinyint(4) DEFAULT NULL,
  `busenos_ID` tinyint(4) NOT NULL,
  `atsiemimo_pin` char(6) DEFAULT NULL,
  `grazinimo_pin` char(6) DEFAULT NULL,
  `atsiemimo_spinteles_ID` int(11) DEFAULT NULL,
  `grazinimo_spinteles_ID` int(11) DEFAULT NULL,
  `sukurimo_data` datetime NOT NULL DEFAULT current_timestamp(),
  `paruosimo_data` datetime DEFAULT NULL,
  `atsiemimo_data` datetime DEFAULT NULL,
  `grazinimo_data` datetime DEFAULT NULL,
  `atsaukimo_data` datetime DEFAULT NULL,
  `atsaukimo_priezastis` varchar(255) DEFAULT NULL,
  `atsaukusio_ID` int(11) DEFAULT NULL,
  `siulomos_irangos_ID` int(11) DEFAULT NULL,
  PRIMARY KEY (`rezervacijos_ID`),
  KEY `nuomininko_ID` (`nuomininko_ID`),
  KEY `iranga_ID` (`iranga_ID`),
  KEY `komplekto_ID` (`komplekto_ID`),
  KEY `atsiemimo_budo_ID` (`atsiemimo_budo_ID`),
  KEY `grazinimo_budo_ID` (`grazinimo_budo_ID`),
  KEY `busenos_ID` (`busenos_ID`),
  KEY `atsaukusio_ID` (`atsaukusio_ID`),
  KEY `siulomos_irangos_ID` (`siulomos_irangos_ID`),
  KEY `atsiemimo_spinteles_ID` (`atsiemimo_spinteles_ID`),
  KEY `grazinimo_spinteles_ID` (`grazinimo_spinteles_ID`),
  CONSTRAINT `rezervacijos_ibfk_1` FOREIGN KEY (`nuomininko_ID`) REFERENCES `vartotojai` (`vartotojo_ID`),
  CONSTRAINT `rezervacijos_ibfk_10` FOREIGN KEY (`grazinimo_spinteles_ID`) REFERENCES `spinteles` (`spinteles_ID`) ON DELETE SET NULL,
  CONSTRAINT `rezervacijos_ibfk_2` FOREIGN KEY (`iranga_ID`) REFERENCES `iranga` (`iranga_ID`),
  CONSTRAINT `rezervacijos_ibfk_3` FOREIGN KEY (`komplekto_ID`) REFERENCES `komplektai` (`komplekto_ID`),
  CONSTRAINT `rezervacijos_ibfk_4` FOREIGN KEY (`atsiemimo_budo_ID`) REFERENCES `perdavimo_budai` (`budo_ID`),
  CONSTRAINT `rezervacijos_ibfk_5` FOREIGN KEY (`grazinimo_budo_ID`) REFERENCES `perdavimo_budai` (`budo_ID`),
  CONSTRAINT `rezervacijos_ibfk_6` FOREIGN KEY (`busenos_ID`) REFERENCES `rezervacijos_busenos` (`busenos_ID`),
  CONSTRAINT `rezervacijos_ibfk_7` FOREIGN KEY (`atsaukusio_ID`) REFERENCES `vartotojai` (`vartotojo_ID`),
  CONSTRAINT `rezervacijos_ibfk_8` FOREIGN KEY (`siulomos_irangos_ID`) REFERENCES `iranga` (`iranga_ID`) ON DELETE SET NULL,
  CONSTRAINT `rezervacijos_ibfk_9` FOREIGN KEY (`atsiemimo_spinteles_ID`) REFERENCES `spinteles` (`spinteles_ID`) ON DELETE SET NULL,
  CONSTRAINT `ck_rez_objektas` CHECK (`iranga_ID` is null <> (`komplekto_ID` is null)),
  CONSTRAINT `ck_rez_datos` CHECK (`data_nuo` <= `data_iki`),
  CONSTRAINT `ck_rez_kaina` CHECK (`dienos_kaina` > 0)
) ENGINE=InnoDB AUTO_INCREMENT=55 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_lithuanian_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `rezervacijos`
--

LOCK TABLES `rezervacijos` WRITE;
/*!40000 ALTER TABLE `rezervacijos` DISABLE KEYS */;
INSERT INTO `rezervacijos` VALUES (1,2,1,NULL,'2026-11-07','2026-11-08',29.00,1,1,4,NULL,NULL,NULL,NULL,'2026-11-01 14:20:00','2026-11-06 18:00:00','2026-11-07 09:15:00','2026-11-08 17:30:00',NULL,NULL,NULL,NULL),(2,2,2,NULL,'2026-11-05','2026-11-06',60.00,2,2,4,NULL,NULL,NULL,NULL,'2026-10-30 14:20:00','2026-11-04 18:00:00','2026-11-05 09:15:00','2026-11-06 17:30:00',NULL,NULL,NULL,NULL),(3,2,3,NULL,'2026-11-03','2026-11-04',25.00,1,1,4,NULL,NULL,NULL,NULL,'2026-10-28 14:20:00','2026-11-02 18:00:00','2026-11-03 09:15:00','2026-11-04 17:30:00',NULL,NULL,NULL,NULL),(4,2,4,NULL,'2026-11-01','2026-11-02',22.00,2,2,4,NULL,NULL,NULL,NULL,'2026-10-26 14:20:00','2026-10-31 18:00:00','2026-11-01 09:15:00','2026-11-02 17:30:00',NULL,NULL,NULL,NULL),(5,2,5,NULL,'2026-10-30','2026-10-31',35.00,2,2,4,NULL,NULL,NULL,NULL,'2026-10-24 14:20:00','2026-10-29 18:00:00','2026-10-30 09:15:00','2026-10-31 17:30:00',NULL,NULL,NULL,NULL),(6,2,6,NULL,'2026-10-28','2026-10-29',12.00,2,2,4,NULL,NULL,NULL,NULL,'2026-10-22 14:20:00','2026-10-27 18:00:00','2026-10-28 09:15:00','2026-10-29 17:30:00',NULL,NULL,NULL,NULL),(7,2,7,NULL,'2026-10-26','2026-10-27',6.00,1,1,4,NULL,NULL,NULL,NULL,'2026-10-20 14:20:00','2026-10-25 18:00:00','2026-10-26 09:15:00','2026-10-27 17:30:00',NULL,NULL,NULL,NULL),(8,2,8,NULL,'2026-10-24','2026-10-25',8.00,2,2,4,NULL,NULL,NULL,NULL,'2026-10-18 14:20:00','2026-10-23 18:00:00','2026-10-24 09:15:00','2026-10-25 17:30:00',NULL,NULL,NULL,NULL),(9,2,9,NULL,'2026-10-22','2026-10-23',5.00,1,1,4,NULL,NULL,NULL,NULL,'2026-10-16 14:20:00','2026-10-21 18:00:00','2026-10-22 09:15:00','2026-10-23 17:30:00',NULL,NULL,NULL,NULL),(10,2,10,NULL,'2026-10-20','2026-10-21',6.00,2,2,4,NULL,NULL,NULL,NULL,'2026-10-14 14:20:00','2026-10-19 18:00:00','2026-10-20 09:15:00','2026-10-21 17:30:00',NULL,NULL,NULL,NULL),(11,2,12,NULL,'2026-10-18','2026-10-19',45.00,1,1,4,NULL,NULL,NULL,NULL,'2026-10-12 14:20:00','2026-10-17 18:00:00','2026-10-18 09:15:00','2026-10-19 17:30:00',NULL,NULL,NULL,NULL),(12,2,13,NULL,'2026-10-16','2026-10-17',35.00,2,2,4,NULL,NULL,NULL,NULL,'2026-10-10 14:20:00','2026-10-15 18:00:00','2026-10-16 09:15:00','2026-10-17 17:30:00',NULL,NULL,NULL,NULL),(13,2,14,NULL,'2026-10-14','2026-10-15',20.00,1,1,4,NULL,NULL,NULL,NULL,'2026-10-08 14:20:00','2026-10-13 18:00:00','2026-10-14 09:15:00','2026-10-15 17:30:00',NULL,NULL,NULL,NULL),(14,2,15,NULL,'2026-10-12','2026-10-13',12.00,2,2,4,NULL,NULL,NULL,NULL,'2026-10-06 14:20:00','2026-10-11 18:00:00','2026-10-12 09:15:00','2026-10-13 17:30:00',NULL,NULL,NULL,NULL),(15,2,16,NULL,'2026-10-10','2026-10-11',18.00,1,1,4,NULL,NULL,NULL,NULL,'2026-10-04 14:20:00','2026-10-09 18:00:00','2026-10-10 09:15:00','2026-10-11 17:30:00',NULL,NULL,NULL,NULL),(16,2,17,NULL,'2026-10-08','2026-10-09',12.00,2,2,4,NULL,NULL,NULL,NULL,'2026-10-02 14:20:00','2026-10-07 18:00:00','2026-10-08 09:15:00','2026-10-09 17:30:00',NULL,NULL,NULL,NULL),(17,2,18,NULL,'2026-10-06','2026-10-07',8.00,1,1,4,NULL,NULL,NULL,NULL,'2026-09-30 14:20:00','2026-10-05 18:00:00','2026-10-06 09:15:00','2026-10-07 17:30:00',NULL,NULL,NULL,NULL),(18,2,19,NULL,'2026-10-04','2026-10-05',32.00,2,2,4,NULL,NULL,NULL,NULL,'2026-09-28 14:20:00','2026-10-03 18:00:00','2026-10-04 09:15:00','2026-10-05 17:30:00',NULL,NULL,NULL,NULL),(19,2,20,NULL,'2026-10-02','2026-10-03',10.00,2,2,4,NULL,NULL,NULL,NULL,'2026-09-26 14:20:00','2026-10-01 18:00:00','2026-10-02 09:15:00','2026-10-03 17:30:00',NULL,NULL,NULL,NULL),(20,2,21,NULL,'2026-09-30','2026-10-01',8.00,2,2,4,NULL,NULL,NULL,NULL,'2026-09-24 14:20:00','2026-09-29 18:00:00','2026-09-30 09:15:00','2026-10-01 17:30:00',NULL,NULL,NULL,NULL),(21,2,22,NULL,'2026-09-28','2026-09-29',22.00,2,2,4,NULL,NULL,NULL,NULL,'2026-09-22 14:20:00','2026-09-27 18:00:00','2026-09-28 09:15:00','2026-09-29 17:30:00',NULL,NULL,NULL,NULL),(22,2,23,NULL,'2026-09-26','2026-09-27',6.00,2,2,4,NULL,NULL,NULL,NULL,'2026-09-20 14:20:00','2026-09-25 18:00:00','2026-09-26 09:15:00','2026-09-27 17:30:00',NULL,NULL,NULL,NULL),(23,2,24,NULL,'2026-09-24','2026-09-25',4.00,2,2,4,NULL,NULL,NULL,NULL,'2026-09-18 14:20:00','2026-09-23 18:00:00','2026-09-24 09:15:00','2026-09-25 17:30:00',NULL,NULL,NULL,NULL),(24,2,25,NULL,'2026-09-22','2026-09-23',3.00,2,2,4,NULL,NULL,NULL,NULL,'2026-09-16 14:20:00','2026-09-21 18:00:00','2026-09-22 09:15:00','2026-09-23 17:30:00',NULL,NULL,NULL,NULL),(25,2,26,NULL,'2026-09-20','2026-09-21',40.00,2,2,4,NULL,NULL,NULL,NULL,'2026-09-14 14:20:00','2026-09-19 18:00:00','2026-09-20 09:15:00','2026-09-21 17:30:00',NULL,NULL,NULL,NULL),(26,2,27,NULL,'2026-09-18','2026-09-19',15.00,2,2,4,NULL,NULL,NULL,NULL,'2026-09-12 14:20:00','2026-09-17 18:00:00','2026-09-18 09:15:00','2026-09-19 17:30:00',NULL,NULL,NULL,NULL),(27,2,28,NULL,'2026-09-16','2026-09-17',25.00,2,2,4,NULL,NULL,NULL,NULL,'2026-09-10 14:20:00','2026-09-15 18:00:00','2026-09-16 09:15:00','2026-09-17 17:30:00',NULL,NULL,NULL,NULL),(28,2,29,NULL,'2026-09-14','2026-09-15',8.00,2,2,4,NULL,NULL,NULL,NULL,'2026-09-08 14:20:00','2026-09-13 18:00:00','2026-09-14 09:15:00','2026-09-15 17:30:00',NULL,NULL,NULL,NULL),(29,2,30,NULL,'2026-09-12','2026-09-13',4.00,2,2,4,NULL,NULL,NULL,NULL,'2026-09-06 14:20:00','2026-09-11 18:00:00','2026-09-12 09:15:00','2026-09-13 17:30:00',NULL,NULL,NULL,NULL),(30,2,NULL,1,'2026-06-03','2026-06-04',95.00,2,2,4,NULL,NULL,NULL,NULL,'2026-05-28 14:20:00','2026-06-02 18:00:00','2026-06-03 09:15:00','2026-06-04 17:30:00',NULL,NULL,NULL,NULL),(31,2,NULL,2,'2026-05-31','2026-06-01',36.00,2,2,4,NULL,NULL,NULL,NULL,'2026-05-25 14:20:00','2026-05-30 18:00:00','2026-05-31 09:15:00','2026-06-01 17:30:00',NULL,NULL,NULL,NULL),(32,2,NULL,3,'2026-05-28','2026-05-29',42.00,2,2,4,NULL,NULL,NULL,NULL,'2026-05-22 14:20:00','2026-05-27 18:00:00','2026-05-28 09:15:00','2026-05-29 17:30:00',NULL,NULL,NULL,NULL),(33,2,NULL,4,'2026-05-25','2026-05-26',34.00,2,2,4,NULL,NULL,NULL,NULL,'2026-05-19 14:20:00','2026-05-24 18:00:00','2026-05-25 09:15:00','2026-05-26 17:30:00',NULL,NULL,NULL,NULL),(34,2,NULL,5,'2026-05-22','2026-05-23',52.00,2,2,4,NULL,NULL,NULL,NULL,'2026-05-16 14:20:00','2026-05-21 18:00:00','2026-05-22 09:15:00','2026-05-23 17:30:00',NULL,NULL,NULL,NULL),(35,2,NULL,6,'2026-05-19','2026-05-20',64.00,2,2,4,NULL,NULL,NULL,NULL,'2026-05-13 14:20:00','2026-05-18 18:00:00','2026-05-19 09:15:00','2026-05-20 17:30:00',NULL,NULL,NULL,NULL),(36,2,NULL,7,'2026-05-16','2026-05-17',30.00,2,2,4,NULL,NULL,NULL,NULL,'2026-05-10 14:20:00','2026-05-15 18:00:00','2026-05-16 09:15:00','2026-05-17 17:30:00',NULL,NULL,NULL,NULL),(37,2,6,NULL,'2026-12-27','2026-12-28',12.00,1,NULL,7,NULL,NULL,NULL,NULL,'2026-12-07 22:46:59',NULL,NULL,NULL,NULL,NULL,NULL,NULL),(38,2,1,NULL,'2026-12-15','2026-12-17',29.00,1,NULL,1,NULL,NULL,NULL,NULL,'2026-12-07 21:51:59',NULL,NULL,NULL,NULL,NULL,NULL,NULL),(39,2,4,NULL,'2026-12-13','2026-12-14',22.00,2,NULL,1,NULL,NULL,NULL,NULL,'2026-12-07 14:20:00',NULL,NULL,NULL,NULL,NULL,NULL,NULL),(40,2,NULL,2,'2026-12-16','2026-12-17',36.00,2,NULL,1,NULL,NULL,NULL,NULL,'2026-12-07 21:51:59',NULL,NULL,NULL,NULL,NULL,NULL,NULL),(41,2,7,NULL,'2026-12-08','2026-12-09',6.00,1,NULL,1,NULL,NULL,NULL,NULL,'2026-12-02 14:20:00',NULL,NULL,NULL,NULL,NULL,NULL,NULL),(42,2,2,NULL,'2026-12-10','2026-12-12',60.00,1,NULL,2,'490575',NULL,1,NULL,'2026-12-04 14:20:00','2026-12-09 18:00:00',NULL,NULL,NULL,NULL,NULL,NULL),(43,2,10,NULL,'2026-12-07','2026-12-09',6.00,1,NULL,2,'008103',NULL,2,NULL,'2026-12-01 14:20:00','2026-12-06 18:00:00',NULL,NULL,NULL,NULL,NULL,NULL),(44,2,5,NULL,'2026-12-08','2026-12-10',35.00,2,NULL,2,NULL,NULL,NULL,NULL,'2026-12-02 14:20:00','2026-12-07 18:00:00',NULL,NULL,NULL,NULL,NULL,NULL),(45,2,3,NULL,'2026-12-05','2026-12-08',25.00,1,NULL,3,NULL,NULL,NULL,NULL,'2026-11-29 14:20:00','2026-12-04 18:00:00','2026-12-05 09:15:00',NULL,NULL,NULL,NULL,NULL),(46,2,13,NULL,'2026-12-04','2026-12-10',35.00,1,1,3,NULL,'560874',NULL,3,'2026-11-28 14:20:00','2026-12-03 18:00:00','2026-12-04 09:15:00',NULL,NULL,NULL,NULL,NULL),(47,2,26,NULL,'2026-12-06','2026-12-13',40.00,2,NULL,3,NULL,NULL,NULL,NULL,'2026-11-30 14:20:00','2026-12-05 18:00:00','2026-12-06 09:15:00',NULL,NULL,NULL,NULL,NULL),(48,2,19,NULL,'2026-12-01','2026-12-03',32.00,2,2,4,NULL,NULL,NULL,NULL,'2026-11-25 14:20:00','2026-11-30 18:00:00','2026-12-01 09:15:00','2026-12-03 17:30:00',NULL,NULL,NULL,NULL),(49,2,11,NULL,'2026-12-02','2026-12-04',29.00,1,1,4,NULL,NULL,NULL,NULL,'2026-11-26 14:20:00','2026-12-01 18:00:00','2026-12-02 09:15:00','2026-12-04 17:30:00',NULL,NULL,NULL,NULL),(50,2,11,NULL,'2026-12-19','2026-12-20',29.00,1,NULL,6,NULL,NULL,NULL,NULL,'2026-12-07 21:51:59',NULL,NULL,NULL,NULL,'Įranga pažeista',NULL,2),(51,2,11,NULL,'2026-12-22','2026-12-23',29.00,2,NULL,6,NULL,NULL,NULL,NULL,'2026-12-07 21:51:59',NULL,NULL,NULL,NULL,'Įranga pažeista',NULL,NULL),(52,2,12,NULL,'2026-12-11','2026-12-12',45.00,2,NULL,5,NULL,NULL,NULL,NULL,'2026-12-05 14:20:00',NULL,NULL,NULL,'2026-12-07 22:51:59','Pasikeitė fotosesijos data.',2,NULL),(53,2,18,NULL,'2026-12-14','2026-12-15',8.00,1,NULL,5,NULL,NULL,NULL,NULL,'2026-12-07 21:51:59',NULL,NULL,NULL,'2026-12-07 22:51:59','Savininkas atšaukė: Įranga neprieinama šiomis dienomis',1,NULL),(54,2,16,NULL,'2026-12-07','2026-12-08',18.00,2,NULL,5,NULL,NULL,NULL,NULL,'2026-12-01 14:20:00',NULL,NULL,NULL,'2026-12-07 22:51:59','Savininkas laiku nepažymėjo, kad įranga paruošta',NULL,NULL);
/*!40000 ALTER TABLE `rezervacijos` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `rezervacijos_busenos`
--

DROP TABLE IF EXISTS `rezervacijos_busenos`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `rezervacijos_busenos` (
  `busenos_ID` tinyint(4) NOT NULL AUTO_INCREMENT,
  `pavadinimas` varchar(30) NOT NULL,
  PRIMARY KEY (`busenos_ID`),
  UNIQUE KEY `pavadinimas` (`pavadinimas`)
) ENGINE=InnoDB AUTO_INCREMENT=8 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_lithuanian_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `rezervacijos_busenos`
--

LOCK TABLES `rezervacijos_busenos` WRITE;
/*!40000 ALTER TABLE `rezervacijos_busenos` DISABLE KEYS */;
INSERT INTO `rezervacijos_busenos` VALUES (3,'Atsiimta'),(5,'Atšaukta'),(4,'Grąžinta'),(7,'Laukiama apmokėjimo'),(1,'Laukiama paruošimo'),(2,'Paruošta'),(6,'Reikia sprendimo');
/*!40000 ALTER TABLE `rezervacijos_busenos` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `roles`
--

DROP TABLE IF EXISTS `roles`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `roles` (
  `roles_ID` tinyint(4) NOT NULL AUTO_INCREMENT,
  `pavadinimas` varchar(30) NOT NULL,
  PRIMARY KEY (`roles_ID`),
  UNIQUE KEY `pavadinimas` (`pavadinimas`)
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_lithuanian_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `roles`
--

LOCK TABLES `roles` WRITE;
/*!40000 ALTER TABLE `roles` DISABLE KEYS */;
INSERT INTO `roles` VALUES (1,'Nuomininkas'),(2,'Savininkas');
/*!40000 ALTER TABLE `roles` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `sistemos_ivykiai`
--

DROP TABLE IF EXISTS `sistemos_ivykiai`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `sistemos_ivykiai` (
  `ivykio_ID` int(11) NOT NULL AUTO_INCREMENT,
  `ivykio_laikas` datetime NOT NULL DEFAULT current_timestamp(),
  `lygis` varchar(20) NOT NULL,
  `pranesimas` text NOT NULL,
  PRIMARY KEY (`ivykio_ID`),
  CONSTRAINT `ck_ivykio_lygis` CHECK (`lygis` in ('INFO','ISPEJIMAS','KLAIDA'))
) ENGINE=InnoDB AUTO_INCREMENT=7 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_lithuanian_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `sistemos_ivykiai`
--

LOCK TABLES `sistemos_ivykiai` WRITE;
/*!40000 ALTER TABLE `sistemos_ivykiai` DISABLE KEYS */;
INSERT INTO `sistemos_ivykiai` VALUES (1,'2026-12-07 22:51:59','ISPEJIMAS','Įranga #11 pažymėta pažeista, konfliktų: 2'),(2,'2026-12-07 22:51:59','INFO','Rezervacija #KD-1052 atšaukta: Pasikeitė fotosesijos data.'),(3,'2026-12-07 22:51:59','INFO','Rezervacija #KD-1053 atšaukta: Savininkas atšaukė: Įranga neprieinama šiomis dienomis'),(4,'2026-12-07 22:51:59','INFO','Rezervacija #KD-1054 atšaukta: Savininkas laiku nepažymėjo, kad įranga paruošta'),(5,'2026-12-07 22:51:59','INFO','Automatinės užduotys: {\"neapmoketos\":0,\"neparuostos\":1,\"priminimai_9\":1,\"priminimai_8\":0,\"priminimai_3\":2,\"priminimai_4\":1,\"paruosimas\":0,\"atkurimai\":0}'),(6,'2026-12-07 22:51:59','INFO','Įkelti pavyzdiniai duomenys');
/*!40000 ALTER TABLE `sistemos_ivykiai` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `slaptazodzio_atkurimai`
--

DROP TABLE IF EXISTS `slaptazodzio_atkurimai`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `slaptazodzio_atkurimai` (
  `atkurimo_ID` int(11) NOT NULL AUTO_INCREMENT,
  `vartotojo_ID` int(11) NOT NULL,
  `zetono_hash` char(64) NOT NULL,
  `galioja_iki` datetime NOT NULL,
  `panaudotas` tinyint(1) NOT NULL DEFAULT 0,
  PRIMARY KEY (`atkurimo_ID`),
  UNIQUE KEY `zetono_hash` (`zetono_hash`),
  KEY `vartotojo_ID` (`vartotojo_ID`),
  CONSTRAINT `slaptazodzio_atkurimai_ibfk_1` FOREIGN KEY (`vartotojo_ID`) REFERENCES `vartotojai` (`vartotojo_ID`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_lithuanian_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `slaptazodzio_atkurimai`
--

LOCK TABLES `slaptazodzio_atkurimai` WRITE;
/*!40000 ALTER TABLE `slaptazodzio_atkurimai` DISABLE KEYS */;
/*!40000 ALTER TABLE `slaptazodzio_atkurimai` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `spinteles`
--

DROP TABLE IF EXISTS `spinteles`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `spinteles` (
  `spinteles_ID` int(11) NOT NULL AUTO_INCREMENT,
  `savininko_ID` int(11) NOT NULL,
  `numeris` varchar(10) NOT NULL,
  `rezervacijos_ID` int(11) DEFAULT NULL,
  PRIMARY KEY (`spinteles_ID`),
  UNIQUE KEY `uk_spinteles_numeris` (`savininko_ID`,`numeris`),
  UNIQUE KEY `rezervacijos_ID` (`rezervacijos_ID`),
  CONSTRAINT `fk_spinteles_rezervacija` FOREIGN KEY (`rezervacijos_ID`) REFERENCES `rezervacijos` (`rezervacijos_ID`) ON DELETE SET NULL,
  CONSTRAINT `spinteles_ibfk_1` FOREIGN KEY (`savininko_ID`) REFERENCES `vartotojai` (`vartotojo_ID`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=7 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_lithuanian_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `spinteles`
--

LOCK TABLES `spinteles` WRITE;
/*!40000 ALTER TABLE `spinteles` DISABLE KEYS */;
INSERT INTO `spinteles` VALUES (1,1,'1',42),(2,1,'2',43),(3,1,'3',46),(4,1,'4',NULL),(5,1,'5',NULL),(6,1,'6',NULL);
/*!40000 ALTER TABLE `spinteles` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `uzimtos_dienos`
--

DROP TABLE IF EXISTS `uzimtos_dienos`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `uzimtos_dienos` (
  `iranga_ID` int(11) NOT NULL,
  `diena` date NOT NULL,
  `rezervacijos_ID` int(11) DEFAULT NULL,
  `priezastis` varchar(100) DEFAULT NULL,
  PRIMARY KEY (`iranga_ID`,`diena`),
  KEY `rezervacijos_ID` (`rezervacijos_ID`),
  CONSTRAINT `uzimtos_dienos_ibfk_1` FOREIGN KEY (`iranga_ID`) REFERENCES `iranga` (`iranga_ID`) ON DELETE CASCADE,
  CONSTRAINT `uzimtos_dienos_ibfk_2` FOREIGN KEY (`rezervacijos_ID`) REFERENCES `rezervacijos` (`rezervacijos_ID`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_lithuanian_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `uzimtos_dienos`
--

LOCK TABLES `uzimtos_dienos` WRITE;
/*!40000 ALTER TABLE `uzimtos_dienos` DISABLE KEYS */;
INSERT INTO `uzimtos_dienos` VALUES (1,'2026-11-07',1,NULL),(1,'2026-11-08',1,NULL),(1,'2026-12-15',38,NULL),(1,'2026-12-16',38,NULL),(1,'2026-12-17',38,NULL),(2,'2026-11-05',2,NULL),(2,'2026-11-06',2,NULL),(2,'2026-12-10',42,NULL),(2,'2026-12-11',42,NULL),(2,'2026-12-12',42,NULL),(3,'2026-11-03',3,NULL),(3,'2026-11-04',3,NULL),(3,'2026-12-05',45,NULL),(3,'2026-12-06',45,NULL),(3,'2026-12-07',45,NULL),(3,'2026-12-08',45,NULL),(4,'2026-05-31',31,NULL),(4,'2026-06-01',31,NULL),(4,'2026-11-01',4,NULL),(4,'2026-11-02',4,NULL),(4,'2026-12-13',39,NULL),(4,'2026-12-14',39,NULL),(4,'2026-12-16',40,NULL),(4,'2026-12-17',40,NULL),(4,'2027-01-01',NULL,'Nenuomojama'),(4,'2027-01-02',NULL,'Nenuomojama'),(4,'2027-01-03',NULL,'Nenuomojama'),(5,'2026-10-30',5,NULL),(5,'2026-10-31',5,NULL),(5,'2026-12-08',44,NULL),(5,'2026-12-09',44,NULL),(5,'2026-12-10',44,NULL),(6,'2026-05-25',33,NULL),(6,'2026-05-26',33,NULL),(6,'2026-10-28',6,NULL),(6,'2026-10-29',6,NULL),(6,'2026-12-27',37,NULL),(6,'2026-12-28',37,NULL),(7,'2026-05-25',33,NULL),(7,'2026-05-26',33,NULL),(7,'2026-10-26',7,NULL),(7,'2026-10-27',7,NULL),(7,'2026-12-08',41,NULL),(7,'2026-12-09',41,NULL),(8,'2026-05-25',33,NULL),(8,'2026-05-26',33,NULL),(8,'2026-05-31',31,NULL),(8,'2026-06-01',31,NULL),(8,'2026-10-24',8,NULL),(8,'2026-10-25',8,NULL),(8,'2026-12-16',40,NULL),(8,'2026-12-17',40,NULL),(9,'2026-05-31',31,NULL),(9,'2026-06-01',31,NULL),(9,'2026-10-22',9,NULL),(9,'2026-10-23',9,NULL),(9,'2026-12-16',40,NULL),(9,'2026-12-17',40,NULL),(10,'2026-05-25',33,NULL),(10,'2026-05-26',33,NULL),(10,'2026-05-31',31,NULL),(10,'2026-06-01',31,NULL),(10,'2026-10-20',10,NULL),(10,'2026-10-21',10,NULL),(10,'2026-12-07',43,NULL),(10,'2026-12-08',43,NULL),(10,'2026-12-09',43,NULL),(10,'2026-12-16',40,NULL),(10,'2026-12-17',40,NULL),(11,'2026-12-02',49,NULL),(11,'2026-12-03',49,NULL),(11,'2026-12-04',49,NULL),(11,'2026-12-19',50,NULL),(11,'2026-12-20',50,NULL),(11,'2026-12-22',51,NULL),(11,'2026-12-23',51,NULL),(12,'2026-06-03',30,NULL),(12,'2026-06-04',30,NULL),(12,'2026-10-18',11,NULL),(12,'2026-10-19',11,NULL),(13,'2026-05-22',34,NULL),(13,'2026-05-23',34,NULL),(13,'2026-10-16',12,NULL),(13,'2026-10-17',12,NULL),(13,'2026-12-04',46,NULL),(13,'2026-12-05',46,NULL),(13,'2026-12-06',46,NULL),(13,'2026-12-07',46,NULL),(13,'2026-12-08',46,NULL),(13,'2026-12-09',46,NULL),(13,'2026-12-10',46,NULL),(14,'2026-06-03',30,NULL),(14,'2026-06-04',30,NULL),(14,'2026-10-14',13,NULL),(14,'2026-10-15',13,NULL),(15,'2026-06-03',30,NULL),(15,'2026-06-04',30,NULL),(15,'2026-10-12',14,NULL),(15,'2026-10-13',14,NULL),(16,'2026-05-22',34,NULL),(16,'2026-05-23',34,NULL),(16,'2026-06-03',30,NULL),(16,'2026-06-04',30,NULL),(16,'2026-10-10',15,NULL),(16,'2026-10-11',15,NULL),(17,'2026-05-22',34,NULL),(17,'2026-05-23',34,NULL),(17,'2026-06-03',30,NULL),(17,'2026-06-04',30,NULL),(17,'2026-10-08',16,NULL),(17,'2026-10-09',16,NULL),(18,'2026-05-22',34,NULL),(18,'2026-05-23',34,NULL),(18,'2026-10-06',17,NULL),(18,'2026-10-07',17,NULL),(19,'2026-05-28',32,NULL),(19,'2026-05-29',32,NULL),(19,'2026-10-04',18,NULL),(19,'2026-10-05',18,NULL),(19,'2026-12-01',48,NULL),(19,'2026-12-02',48,NULL),(19,'2026-12-03',48,NULL),(20,'2026-05-28',32,NULL),(20,'2026-05-29',32,NULL),(20,'2026-10-02',19,NULL),(20,'2026-10-03',19,NULL),(21,'2026-05-28',32,NULL),(21,'2026-05-29',32,NULL),(21,'2026-09-30',20,NULL),(21,'2026-10-01',20,NULL),(22,'2026-05-16',36,NULL),(22,'2026-05-17',36,NULL),(22,'2026-09-28',21,NULL),(22,'2026-09-29',21,NULL),(23,'2026-05-16',36,NULL),(23,'2026-05-17',36,NULL),(23,'2026-09-26',22,NULL),(23,'2026-09-27',22,NULL),(24,'2026-05-16',36,NULL),(24,'2026-05-17',36,NULL),(24,'2026-09-24',23,NULL),(24,'2026-09-25',23,NULL),(25,'2026-05-16',36,NULL),(25,'2026-05-17',36,NULL),(25,'2026-09-22',24,NULL),(25,'2026-09-23',24,NULL),(26,'2026-05-19',35,NULL),(26,'2026-05-20',35,NULL),(26,'2026-09-20',25,NULL),(26,'2026-09-21',25,NULL),(26,'2026-12-06',47,NULL),(26,'2026-12-07',47,NULL),(26,'2026-12-08',47,NULL),(26,'2026-12-09',47,NULL),(26,'2026-12-10',47,NULL),(26,'2026-12-11',47,NULL),(26,'2026-12-12',47,NULL),(26,'2026-12-13',47,NULL),(27,'2026-05-19',35,NULL),(27,'2026-05-20',35,NULL),(27,'2026-09-18',26,NULL),(27,'2026-09-19',26,NULL),(28,'2026-05-19',35,NULL),(28,'2026-05-20',35,NULL),(28,'2026-09-16',27,NULL),(28,'2026-09-17',27,NULL),(29,'2026-05-19',35,NULL),(29,'2026-05-20',35,NULL),(29,'2026-09-14',28,NULL),(29,'2026-09-15',28,NULL),(30,'2026-05-19',35,NULL),(30,'2026-05-20',35,NULL),(30,'2026-09-12',29,NULL),(30,'2026-09-13',29,NULL);
/*!40000 ALTER TABLE `uzimtos_dienos` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `vartotojai`
--

DROP TABLE IF EXISTS `vartotojai`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `vartotojai` (
  `vartotojo_ID` int(11) NOT NULL AUTO_INCREMENT,
  `vardas` varchar(50) NOT NULL,
  `pavarde` varchar(50) NOT NULL,
  `el_pastas` varchar(100) NOT NULL,
  `telefonas` varchar(20) NOT NULL,
  `adresas` varchar(150) DEFAULT NULL,
  `slaptazodzio_hash` varchar(255) NOT NULL,
  `roles_ID` tinyint(4) NOT NULL,
  `reg_data` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`vartotojo_ID`),
  UNIQUE KEY `el_pastas` (`el_pastas`),
  KEY `roles_ID` (`roles_ID`),
  CONSTRAINT `vartotojai_ibfk_1` FOREIGN KEY (`roles_ID`) REFERENCES `roles` (`roles_ID`)
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_lithuanian_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `vartotojai`
--

LOCK TABLES `vartotojai` WRITE;
/*!40000 ALTER TABLE `vartotojai` DISABLE KEYS */;
INSERT INTO `vartotojai` VALUES (1,'Tomas','Jankauskas','tomas@kadras.test','+37061234501','Žirmūnų g. 68, Vilnius','$2y$10$CQyAo3Zu0PDLQjENxeipguAvRP4hPrvu4CC0x7Z/Wv8UbOfpKXaq6',2,'2026-12-07 22:51:59'),(2,'Ilona','Kairienė','ilona@kadras.test','+37061234567',NULL,'$2y$10$CQyAo3Zu0PDLQjENxeipguAvRP4hPrvu4CC0x7Z/Wv8UbOfpKXaq6',1,'2026-12-07 22:51:59');
/*!40000 ALTER TABLE `vartotojai` ENABLE KEYS */;
UNLOCK TABLES;
/*!40103 SET TIME_ZONE=@OLD_TIME_ZONE */;

/*!40101 SET SQL_MODE=@OLD_SQL_MODE */;
/*!40014 SET FOREIGN_KEY_CHECKS=@OLD_FOREIGN_KEY_CHECKS */;
/*!40014 SET UNIQUE_CHECKS=@OLD_UNIQUE_CHECKS */;
/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
/*!40111 SET SQL_NOTES=@OLD_SQL_NOTES */;

-- Dump completed
