[![IPS-Version](https://img.shields.io/badge/Symcon_Version-8.2+-red.svg)](https://www.symcon.de/service/dokumentation/entwicklerbereich/sdk-tools/sdk-php/)
![Code](https://img.shields.io/badge/Code-PHP-blue.svg)
[![License](https://img.shields.io/badge/License-CC%20BY--NC--SA%204.0-green.svg)](https://creativecommons.org/licenses/by-nc-sa/4.0/)

## Dokumentation

**Inhaltsverzeichnis**

1. [Funktionsumfang](#1-funktionsumfang)
2. [Voraussetzungen](#2-voraussetzungen)
3. [Installation](#3-installation)
4. [Funktionsreferenz](#4-funktionsreferenz)
5. [Konfiguration](#5-konfiguration)
6. [Anhang](#6-anhang)
7. [Versions-Historie](#7-versions-historie)

## 1. Funktionsumfang

Steuerung der Klimageräte, die in der Panasonic Comfort Cloud angemeldet sind.

## 2. Voraussetzungen

- Symcon ab Version 8.2
- Account in der Panasonic Comfort Cloud zur Steuerung angemeldeter Klimageräte

Hinweis: Die Statusvariablen werden ausschließlich vom Modul beschrieben; ein `SetValue()` aus eigenen Skripten auf diese Variablen ist nicht möglich (ab Version 4.0).

## 3. Installation

### a. Installation des Moduls

Im [Module Store](https://www.symcon.de/service/dokumentation/komponenten/verwaltungskonsole/module-store/) ist das Modul unter dem Suchbegriff *Panasonic ComfortCloud* zu finden.<br>
Alternativ kann das Modul über [Module Control](https://www.symcon.de/service/dokumentation/modulreferenz/module-control/) unter Angabe der URL `https://github.com/demel42/IPSymconPanasonicComfortCloud.git` installiert werden.

### b. Einrichtung in IPS

#### Panasonic Comfort Cloud I/O
In IP-Symcon nun unterhalb von _I/O Instanzen_ die Funktion _Instanz hinzufügen_ auswählen und als Hersteller _Panasonic_ angeben.
Benutzerkennung und Passwort der PanasonicCloud angeben.

#### Panasonic Comfort Cloud Konfigurator
In IP-Symcon nun unterhalb von _Konfigurator Instanzen_ die Funktion _Instanz hinzufügen_ auswählen und als Hersteller _Panasonic_ angeben.
In dem Konfigurator werden nun alle eingerichteten Gruppen mit den Geräten aufgelistet; eine Anlage der Geräte-Instanz kann entsprechend erfolgen

#### Panasonic Comfort Cloud Gerät
Die Geräte-Instanz wird über dem Konfigurator angelegt. In der _Basis-Konfiguration_ ist Geräte-ID, Modell sowie der Produkt-Typ eingetragen.

## 4. Funktionsreferenz

Alle Funktionen sind auch über _RequestAction_ der jeweiligen Variablen ansteuerbar.

### Panasonic Comfort Cloud Gerät

Die Set-Funktionen liefern `true`, wenn die Cloud den Befehl angenommen hat, sonst `false`.

`PanasonicCloud_SetOperate(int $InstanzID, bool $state)`<br>
Gerät ein- bzw. ausschalten.

`PanasonicCloud_SetOperateMode(int $InstanzID, int $value)`<br>
Betriebsart setzen (Profil _PanasonicCloud.OperationMode_: 0=Automatisch, 1=Trocknen, 2=Kühlen, 3=Heizen, 4=Lüften); nicht vom Gerät unterstützte Betriebsarten werden abgelehnt. Bei Automatisch, Trocknen, Kühlen und Heizen wird die zuletzt in dieser Betriebsart verwendete Soll-Temperatur wieder eingestellt.

`PanasonicCloud_SetEcoMode(int $InstanzID, int $value)`<br>
Eco-Modus setzen (Profil _PanasonicCloud.EcoMode_: 0=Automatisch, 1=Leistungsstark, 2=Ruhig).

`PanasonicCloud_SetTargetTemperature(int $InstanzID, float $value)`<br>
Soll-Temperatur setzen.

`PanasonicCloud_SetFanSpeed(int $InstanzID, int $value)`<br>
Lüfterstufe setzen (Profil _PanasonicCloud.FanSpeed_).

`PanasonicCloud_SetAirflowVertical(int $InstanzID, int $value)`<br>
`PanasonicCloud_SetAirflowHorizontal(int $InstanzID, int $value)`<br>
Vertikale bzw. horizontale Luftstromrichtung setzen (Profile _PanasonicCloud.AirflowVertical_, _PanasonicCloud.AirflowHorizontal_; -1=Automatisch).

`PanasonicCloud_SetNanoeMode(int $InstanzID, int $value)`<br>
nanoe X-Funktion setzen (Profil _PanasonicCloud.NanoeMode_); wird abgelehnt, wenn das Gerät kein nanoe X hat.

`PanasonicCloud_OverwriteUpdateInterval(int $InstanzID, ?int $sec)`<br>
Aktualisierungsintervall (in Sekunden) abweichend von der Konfiguration setzen, z. B. per Ablaufplan; mit `null` gilt wieder das konfigurierte Intervall. Die Einstellung bleibt über einen Neustart erhalten.

## 5. Konfiguration

### Panasonic Comfort Cloud I/O

| Eigenschaft               | Typ      | Standardwert | Beschreibung |
| :------------------------ | :------  | :----------- | :----------- |
| Instanz deaktivieren      | boolean  | false        | Instanz temporär deaktivieren |
|                           |          |              | |
| Benutzerkennung           | string   |              | Kennung der Panaonic Confort Cloud |
| Kennwort                  | string   |              | Passwort der Panasonic Comfort Cloud; verdeckt, mit _einblenden_ lesbar |
|                           |          |              | |
| Daten von API-Aufrufen sammeln | boolean | true     | Statistik der API-Aufrufe in einem Medienobjekt _[1]_ |

_[1]_: Panel _Protokollierung und Debug_: hier stehen auch die Schaltflächen zum Anzeigen bzw. Löschen der API-Aufruf-Statistik (sofern aktiviert) sowie zum befristeten unmaskierten Anzeigen von Zugangsdaten/Token im Debug (Fehlersuche).

#### Aktionen

| Bezeichnung                | Beschreibung |
| :------------------------- | :----------- |
| Zugriff testen             | Test der Zugangsdaten und Ausgabe der in der Cloud vorhandenen Geräte |
| Experten-Bereich           | Token löschen (gespeichertes Token verwerfen, beim nächsten Zugriff erfolgt eine neue Anmeldung) |
| Modul-Informationen, Ressourcenverbrauch | Panel _Protokollierung und Debug_ |

Passwort, Token, Cookies und Anmelde-Codes werden im Debug maskiert ausgegeben; im Panel _Protokollierung und Debug_ kann die unmaskierte Ausgabe für eine begrenzte Dauer eingeschaltet werden.


### Panasonic Comfort Cloud Konfigurator

| Eigenschaft               | Typ     | Standardwert | Beschreibung |
| :------------------------ | :------ | :----------- | :----------- |
| Kategorie                 | integer | 0            | Kategorie zu Anlage von Instanzen _[2]_ |

_[2]_: nur bis IPS-Version 7 vorhanden, danach ist eine Einstellmöglichkeit Bestandteil des Standard-Konfigurators

#### Aktionen

| Bezeichnung                | Beschreibung |
| :------------------------- | :----------- |
| Modul-Informationen, Ressourcenverbrauch | Panel _Protokollierung und Debug_ |

### Panasonic Comfort Cloud Gerät

#### Properties

| Eigenschaft               | Typ     | Standardwert | Beschreibung |
| :------------------------ | :------ | :----------- | :----------- |
| Instanz deaktivieren      | boolean | false        | Instanz temporär deaktivieren |
|                           |         |              | |
| Geräte-ID                 | string  |              | |
| Modell                    | string  |              | |
| Typ                       | integer |              | 1=Klimaanlage (Truhengerät), 3=Klimaanlage (Wandgerät) |
|                           |         |              | |
| Luftstromrichtungswechsel | integer | 0            | Richtung des Wechsels (0=nur vertikal, 1=vertikal und horizontal) |
| hat nanoe X-Technologie   | boolean | false        | Gerät verfügt über die Technik zur Luftreinigung |
| Kombiniere Modus "Lüften" mit nanoe | boolean | false | beim Wechsel in die Betriebsart „Lüften“ wird nanoe X mit eingeschaltet (sofern das Gerät nanoe ohne Klimafunktion beherrscht); im Lüften-Modus kann nanoe dann nicht ausgeschaltet werden |
|                           |         |              | |
| Täglichen Energieverbrauch speichern | boolean | false | legt die Variable „Täglicher Energieverbrauch“ an und protokolliert sie als Zähler |
|                           |         |              | |
| Aktualisierungsintervall  | integer | 60           | in Sekunden |
| Aktualisierung bei kurzer Aktion nach | integer | 3 | Wartezeit in Sekunden bis zum Abruf nach einer Aktion |
| Aktualisierung bei langer Aktion nach | integer | 4 | Wartezeit in Sekunden bis zum Abruf nach dem Ein-/Ausschalten |
|                           |         |              | |
| Darstellungen statt Variablenprofilen verwenden | boolean | _[3]_ | ab Symcon 9.0 _[3]_ |
| Meldung erzeugen wenn der Gateway inaktiv ist | boolean | true | Meldung im Log, wenn der I/O nicht aktiv ist (Panel _Protokollierung und Debug_) |

_[3]_: Darstellungen statt Variablenprofilen<br>
Variablen erhalten statt der Variablenprofile eine Darstellung (Ein/Aus als _Schalter_ mit Klimagerät-Symbol, Solltemperatur als _Schieberegler_ mit Temperatur-Farbverlauf, übrige Einstellungen als _Aufzählung_, sonst _Wertanzeige_), ebenso die Variablen mit Standardprofilen (`~UnixTimestamp`). Ist das Gerät ausgeschaltet, sind die Einstellungen nicht bedienbar und werden als _Wertanzeige_ dargestellt.
Bei Darstellungen legt das Modul keine Variablenprofile an; vorhandene bleiben erhalten und lassen sich im Experten-Bereich mit „Nicht mehr benutzte Variablenprofile löschen“ entfernen (nur Profile, die keine Variable mehr verwendet; Verwendung z. B. in Skripten wird nicht geprüft).
Voreinstellung: bei einer neu angelegten Instanz Darstellungen, bei bestehenden Instanzen weiterhin Variablenprofile. Eine eigene Darstellung bzw. ein eigenes Profil an einer Variable hat Vorrang.

#### Aktionen

| Bezeichnung                | Beschreibung |
| :------------------------- | :----------- |
| Aktualisiere Status        | Datenabruf aus der Panasonic Comfort Cloud |
| Experten-Bereich           | Variablenprofile erneut einrichten bzw. nicht mehr benutzte löschen |
| Modul-Informationen, Ressourcenverbrauch | Panel _Protokollierung und Debug_ |

### Variablenprofile

Es werden folgende Variablenprofile angelegt (nur ohne Darstellungen, s. _[3]_):
* Boolean<br>
PanasonicCloud.Operate

* Integer<br>
PanasonicCloud.AirflowHorizontal,
PanasonicCloud.AirflowVertical,
PanasonicCloud.EcoMode,
PanasonicCloud.FanSpeed,
PanasonicCloud.InsideCleaning,
PanasonicCloud.NanoeMode,
PanasonicCloud.OperationMode

* Float<br>
PanasonicCloud.Energy,
PanasonicCloud.Temperature

## 6. Anhang

### GUIDs
- Modul: `{B2C42DAE-0ECA-62EE-9F56-B037A99A2F41}`
- Instanzen:
  - PanasonicCloudIO: `{FA9B3ACC-2056-06B5-4DA6-0C7D375A89FB}`
  - PanasonicCloudConfig: `{85693205-4AF7-C720-B108-05AD5815060D}`
  - PanasonicCloudDevice: `{A972DA17-4989-9CAD-2680-0CB492645050}`
- Nachrichten:
  - {34871A78-6B14-6BD4-3BE2-192BCB0B150D}: an PanasonicCloudIO
  - {FE8D32D1-6A63-D55B-FC77-8C34A637A5E0}: an PanasonicCloudConfig, PanasonicCloudDevice

### Quellen

## 7. Versions-Historie

Siehe [CHANGELOG.md](CHANGELOG.md).
