DROP DATABASE IF EXISTS kadras;
CREATE DATABASE kadras CHARACTER SET utf8mb4 COLLATE utf8mb4_lithuanian_ci;
USE kadras;

CREATE TABLE Roles (
  roles_ID TINYINT NOT NULL AUTO_INCREMENT PRIMARY KEY,
  pavadinimas VARCHAR(30) NOT NULL UNIQUE
) ENGINE=InnoDB;

CREATE TABLE Vartotojai (
  vartotojo_ID INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
  vardas VARCHAR(50) NOT NULL,
  pavarde VARCHAR(50) NOT NULL,
  el_pastas VARCHAR(100) NOT NULL UNIQUE,
  telefonas VARCHAR(20) NOT NULL,
  adresas VARCHAR(150) NULL,
  slaptazodzio_hash VARCHAR(255) NOT NULL,
  roles_ID TINYINT NOT NULL,
  reg_data DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (roles_ID) REFERENCES Roles(roles_ID)
) ENGINE=InnoDB;

CREATE TABLE Slaptazodzio_atkurimai (
  atkurimo_ID INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
  vartotojo_ID INT NOT NULL,
  zetono_hash CHAR(64) NOT NULL UNIQUE,
  galioja_iki DATETIME NOT NULL,
  panaudotas BOOLEAN NOT NULL DEFAULT FALSE,
  FOREIGN KEY (vartotojo_ID) REFERENCES Vartotojai(vartotojo_ID) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE Kategorijos (
  kat_ID INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
  pavadinimas VARCHAR(50) NOT NULL UNIQUE
) ENGINE=InnoDB;

CREATE TABLE Gamintojai (
  gam_ID INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
  pavadinimas VARCHAR(50) NOT NULL UNIQUE
) ENGINE=InnoDB;

CREATE TABLE Iranga (
  iranga_ID INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
  pavadinimas VARCHAR(100) NOT NULL,
  aprasymas TEXT NOT NULL,
  specifikacijos TEXT NULL,
  dienos_kaina DECIMAL(8,2) NOT NULL,
  paruosimo_trukme_val TINYINT NOT NULL DEFAULT 4,
  savininko_ID INT NOT NULL,
  kat_ID INT NOT NULL,
  gam_ID INT NOT NULL,
  prieinama_nuo DATE NULL,
  prieinama_iki DATE NULL,
  matoma BOOLEAN NOT NULL DEFAULT TRUE,
  pazeista BOOLEAN NOT NULL DEFAULT FALSE,   -- pažymėta pažeista: paslėpta, kol savininkas pažymės „Sutvarkyta“
  pasalinta BOOLEAN NOT NULL DEFAULT FALSE,  -- pašalinta, bet palikta dėl rezervacijų istorijos
  ikelimo_data DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (savininko_ID) REFERENCES Vartotojai(vartotojo_ID),
  FOREIGN KEY (kat_ID) REFERENCES Kategorijos(kat_ID),
  FOREIGN KEY (gam_ID) REFERENCES Gamintojai(gam_ID),
  CONSTRAINT ck_irangos_kaina CHECK (dienos_kaina > 0),
  CONSTRAINT ck_irangos_paruosimas CHECK (paruosimo_trukme_val BETWEEN 0 AND 24),
  CONSTRAINT ck_irangos_laikotarpis CHECK (prieinama_nuo IS NULL OR prieinama_iki IS NULL OR prieinama_nuo <= prieinama_iki)
) ENGINE=InnoDB;

CREATE TABLE Irangos_nuotraukos (
  nuotraukos_ID INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
  iranga_ID INT NOT NULL,
  failo_kelias VARCHAR(255) NOT NULL,
  eiles_nr TINYINT NOT NULL DEFAULT 1,
  FOREIGN KEY (iranga_ID) REFERENCES Iranga(iranga_ID) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE Perdavimo_budai (
  budo_ID TINYINT NOT NULL AUTO_INCREMENT PRIMARY KEY,
  pavadinimas VARCHAR(30) NOT NULL UNIQUE
) ENGINE=InnoDB;

CREATE TABLE Irangos_budai (
  iranga_ID INT NOT NULL,
  budo_ID TINYINT NOT NULL,
  PRIMARY KEY (iranga_ID, budo_ID),
  FOREIGN KEY (iranga_ID) REFERENCES Iranga(iranga_ID) ON DELETE CASCADE,
  FOREIGN KEY (budo_ID) REFERENCES Perdavimo_budai(budo_ID)
) ENGINE=InnoDB;

CREATE TABLE Paskirtys (
  paskirties_ID INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
  pavadinimas VARCHAR(50) NOT NULL UNIQUE
) ENGINE=InnoDB;

CREATE TABLE Komplektai (
  komplekto_ID INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
  pavadinimas VARCHAR(100) NOT NULL,
  aprasymas TEXT NOT NULL,
  dienos_kaina DECIMAL(8,2) NOT NULL,
  savininko_ID INT NOT NULL,
  paskirties_ID INT NOT NULL,
  nuotrauka VARCHAR(255) NULL,
  matomas BOOLEAN NOT NULL DEFAULT TRUE,
  FOREIGN KEY (savininko_ID) REFERENCES Vartotojai(vartotojo_ID),
  FOREIGN KEY (paskirties_ID) REFERENCES Paskirtys(paskirties_ID),
  CONSTRAINT ck_komplekto_kaina CHECK (dienos_kaina > 0)
) ENGINE=InnoDB;

CREATE TABLE Komplekto_iranga (
  komplekto_ID INT NOT NULL,
  iranga_ID INT NOT NULL,
  kiekis TINYINT NOT NULL DEFAULT 1,
  PRIMARY KEY (komplekto_ID, iranga_ID),
  FOREIGN KEY (komplekto_ID) REFERENCES Komplektai(komplekto_ID) ON DELETE CASCADE,
  FOREIGN KEY (iranga_ID) REFERENCES Iranga(iranga_ID),
  CONSTRAINT ck_komplekto_kiekis CHECK (kiekis BETWEEN 1 AND 10)
) ENGINE=InnoDB;

-- Savininko spintelės 24/7. rezervacijos_ID – kuri rezervacija spintelę dabar užima (NULL – laisva)
CREATE TABLE Spinteles (
  spinteles_ID INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
  savininko_ID INT NOT NULL,
  numeris VARCHAR(10) NOT NULL,
  rezervacijos_ID INT NULL UNIQUE,
  UNIQUE KEY uk_spinteles_numeris (savininko_ID, numeris),
  FOREIGN KEY (savininko_ID) REFERENCES Vartotojai(vartotojo_ID) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE Rezervacijos_busenos (
  busenos_ID TINYINT NOT NULL AUTO_INCREMENT PRIMARY KEY,
  pavadinimas VARCHAR(30) NOT NULL UNIQUE
) ENGINE=InnoDB;

CREATE TABLE Rezervacijos (
  rezervacijos_ID INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
  nuomininko_ID INT NOT NULL,
  iranga_ID INT NULL,
  komplekto_ID INT NULL,
  data_nuo DATE NOT NULL,
  data_iki DATE NOT NULL,
  dienos_kaina DECIMAL(8,2) NOT NULL,
  atsiemimo_budo_ID TINYINT NOT NULL,
  grazinimo_budo_ID TINYINT NULL,
  busenos_ID TINYINT NOT NULL,
  atsiemimo_pin CHAR(6) NULL,
  grazinimo_pin CHAR(6) NULL,
  atsiemimo_spinteles_ID INT NULL,
  grazinimo_spinteles_ID INT NULL,
  sukurimo_data DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  paruosimo_data DATETIME NULL,
  atsiemimo_data DATETIME NULL,
  grazinimo_data DATETIME NULL,
  atsaukimo_data DATETIME NULL,
  atsaukimo_priezastis VARCHAR(255) NULL,
  atsaukusio_ID INT NULL,
  siulomos_irangos_ID INT NULL,
  FOREIGN KEY (nuomininko_ID) REFERENCES Vartotojai(vartotojo_ID),
  FOREIGN KEY (iranga_ID) REFERENCES Iranga(iranga_ID),
  FOREIGN KEY (komplekto_ID) REFERENCES Komplektai(komplekto_ID),
  FOREIGN KEY (atsiemimo_budo_ID) REFERENCES Perdavimo_budai(budo_ID),
  FOREIGN KEY (grazinimo_budo_ID) REFERENCES Perdavimo_budai(budo_ID),
  FOREIGN KEY (busenos_ID) REFERENCES Rezervacijos_busenos(busenos_ID),
  FOREIGN KEY (atsaukusio_ID) REFERENCES Vartotojai(vartotojo_ID),
  FOREIGN KEY (siulomos_irangos_ID) REFERENCES Iranga(iranga_ID) ON DELETE SET NULL,
  FOREIGN KEY (atsiemimo_spinteles_ID) REFERENCES Spinteles(spinteles_ID) ON DELETE SET NULL,
  FOREIGN KEY (grazinimo_spinteles_ID) REFERENCES Spinteles(spinteles_ID) ON DELETE SET NULL,
  CONSTRAINT ck_rez_objektas CHECK ((iranga_ID IS NULL) <> (komplekto_ID IS NULL)),
  CONSTRAINT ck_rez_datos CHECK (data_nuo <= data_iki),
  CONSTRAINT ck_rez_kaina CHECK (dienos_kaina > 0)
) ENGINE=InnoDB;

-- Spintelės užimtumas nurodo rezervaciją (lentelė Spinteles sukurta anksčiau, todėl ryšys pridedamas čia)
ALTER TABLE Spinteles ADD CONSTRAINT fk_spinteles_rezervacija FOREIGN KEY (rezervacijos_ID) REFERENCES Rezervacijos(rezervacijos_ID) ON DELETE SET NULL;

CREATE TABLE Uzimtos_dienos (
  iranga_ID INT NOT NULL,
  diena DATE NOT NULL,
  rezervacijos_ID INT NULL,
  priezastis VARCHAR(100) NULL,
  PRIMARY KEY (iranga_ID, diena),
  FOREIGN KEY (iranga_ID) REFERENCES Iranga(iranga_ID) ON DELETE CASCADE,
  FOREIGN KEY (rezervacijos_ID) REFERENCES Rezervacijos(rezervacijos_ID) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE Atsiliepimai (
  atsiliepimo_ID INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
  rezervacijos_ID INT NOT NULL UNIQUE,
  ivertinimas TINYINT NOT NULL,
  komentaras TEXT NOT NULL,
  atsiliepimo_data DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (rezervacijos_ID) REFERENCES Rezervacijos(rezervacijos_ID),
  CONSTRAINT ck_atsil_ivertinimas CHECK (ivertinimas BETWEEN 1 AND 5)
) ENGINE=InnoDB;

CREATE TABLE Mokejimo_busenos (
  busenos_ID TINYINT NOT NULL AUTO_INCREMENT PRIMARY KEY,
  pavadinimas VARCHAR(30) NOT NULL UNIQUE
) ENGINE=InnoDB;

CREATE TABLE Mokejimai (
  mokejimo_ID INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
  rezervacijos_ID INT NOT NULL UNIQUE,
  suma DECIMAL(8,2) NOT NULL,
  busenos_ID TINYINT NOT NULL,
  teikejo_nuoroda VARCHAR(100) NULL UNIQUE,
  sukurimo_data DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  apmokejimo_data DATETIME NULL,
  grazinimo_data DATETIME NULL,
  FOREIGN KEY (rezervacijos_ID) REFERENCES Rezervacijos(rezervacijos_ID),
  FOREIGN KEY (busenos_ID) REFERENCES Mokejimo_busenos(busenos_ID),
  CONSTRAINT ck_mokejimo_suma CHECK (suma > 0)
) ENGINE=InnoDB;

CREATE TABLE El_laisku_tipai (
  tipo_ID TINYINT NOT NULL AUTO_INCREMENT PRIMARY KEY,
  pavadinimas VARCHAR(60) NOT NULL UNIQUE
) ENGINE=InnoDB;

CREATE TABLE El_laiskai (
  laisko_ID INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
  gavejo_ID INT NOT NULL,
  rezervacijos_ID INT NULL,
  tipo_ID TINYINT NOT NULL,
  siuntimo_data DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (gavejo_ID) REFERENCES Vartotojai(vartotojo_ID),
  FOREIGN KEY (rezervacijos_ID) REFERENCES Rezervacijos(rezervacijos_ID) ON DELETE SET NULL,
  FOREIGN KEY (tipo_ID) REFERENCES El_laisku_tipai(tipo_ID)
) ENGINE=InnoDB;

CREATE TABLE Sistemos_ivykiai (
  ivykio_ID INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
  ivykio_laikas DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  lygis VARCHAR(20) NOT NULL,
  pranesimas TEXT NOT NULL,
  CONSTRAINT ck_ivykio_lygis CHECK (lygis IN ('INFO','ISPEJIMAS','KLAIDA'))
) ENGINE=InnoDB;

USE kadras;
INSERT INTO Roles(pavadinimas) VALUES ('Nuomininkas'),('Savininkas');
INSERT INTO Perdavimo_budai(pavadinimas) VALUES ('Spintelė 24/7'),('Gyvai');
INSERT INTO Rezervacijos_busenos(pavadinimas) VALUES ('Laukiama paruošimo'),('Paruošta'),('Atsiimta'),('Grąžinta'),('Atšaukta'),('Reikia sprendimo'),('Laukiama apmokėjimo');
INSERT INTO Mokejimo_busenos(pavadinimas) VALUES ('Laukiama'),('Apmokėta'),('Nepavyko'),('Grąžinta');
INSERT INTO El_laisku_tipai(pavadinimas) VALUES ('Rezervacijos patvirtinimas'),('Nauja rezervacija savininkui'),('Priminimas apie atsiėmimą'),('Priminimas apie grąžinimą'),('Įranga paruošta'),('Rezervacija atšaukta'),('Slaptažodžio atkūrimas'),('Priminimas savininkui (24 val.)'),('Priminimas savininkui (2 val.)'),('Rezervacijos konfliktas'),('Pasiūlyta alternatyva'),('Apmokėjimo patvirtinimas'),('Pinigų grąžinimas');
-- Kategorijos, gamintojai, paskirtys, vartotojai, įranga, komplektai ir rezervacijos
-- įkeliami pavyzdinių duomenų skriptu: svetaine/irankiai/ikelti_duomenis.php
