# Versions-Historie

- 4.0.1 @ 26.12.2026 16:01
  - Neu: Passwort im Formular verdeckt, mit _einblenden_ lesbar
  - Änderung: Konfigurator: Schaltflächen _Modul-Informationen_ und _Ressourcenverbrauch_ im neuen Panel „Protokollierung und Debug“ statt im Experten-Bereich; Liste 5 bis 20 Zeilen hoch
  - Änderung: IO, Gerät: Schaltflächen _Modul-Informationen_ und _Ressourcenverbrauch_ im Panel „Protokollierung und Debug“ statt im Experten-Bereich
  - Fix: Abbruch im IO („Return value must be of type string“), wenn eine Abfrage der Cloud scheiterte
  - Fix: Übersetzungen: Lüfterstufe „Mittel“ mit eigenem Begriff (vorher doppelt mit der Lamellenstellung „Mitte“), Hinweis beim Abschluss des Updates
  - interne Änderungen
    - `curl_close()` entfernt (ohne Wirkung seit PHP 8.0)
    - Übersetzungsdateien: eindeutige Gliederungs-Marker (gültiges JSON)
  - update submodule CommonStubs
    - Panel „Protokollierung und Debug“ mit Modul-Informationen/Ressourcenverbrauch, verdeckte Felder mit _einblenden_, Zuordnung des WebHooks prüfbar, Listen im Formular (Referenzen, Ressourcenverbrauch) 5 bis 20 Zeilen hoch

- 4.0 @ 20.12.2026 13:16
  - Änderung: Umstellung auf die Basisklasse `IPSModuleStrict`
    - die Statusvariablen sind schreibgeschützt, `SetValue()` aus eigenen Skripten ist nicht mehr möglich
    - die übergeordnete Instanz wird beim Anlegen über die Konsole vorgeschlagen
  - Änderung: Mindestversion Symcon 8.2
  - interne Änderungen
  - update submodule CommonStubs
    - Unterstützung von `IPSModuleStrict`
    - Hilfsfunktionen für den Datenfluss (HEX-Kodierung bei `IPSModuleStrict`)
    - Fix: Datenfluss mit sehr großen Datenpaketen; Abbruch beim Empfang ungültiger Daten

- 3.1 @ 18.12.2026 15:00
  - Neu: optional Darstellungen statt Variablenprofilen (ab Symcon 9.0; Voreinstellung bei neuen Instanzen); bei Darstellungen werden keine Variablenprofile mehr angelegt, nicht mehr benutzte lassen sich im Experten-Bereich löschen
  - Änderung: Konfigurationsformular: Panel „Protokollierung und Debug“ (API-Aufrufe sammeln, Meldung bei inaktivem Gateway, Zugangsdaten unmaskiert anzeigen), Modul-Informationen und Ressourcenverbrauch im Experten-Bereich, Version in der Kopfzeile
  - Änderung: Variablenprofile werden nur noch von der Geräte-Instanz und erst beim Übernehmen der Konfiguration angelegt
  - Änderung: Symbole für Lüftergeschwindigkeit und vertikale Luftstromrichtung (auch je Richtung); bestehende Variablenprofile werden nicht geändert (ggf. im Experten-Bereich erneut einrichten)
  - Änderung: Mindestversion Symcon 8.0
  - Änderung: Voreinstellung „Darstellungen statt Variablenprofilen“ jetzt über `Migrate()`: bestehende Instanzen behalten beim Update verlässlich die Variablenprofile, neue Instanzen erhalten Darstellungen
  - update submodule CommonStubs
    - Darstellungen statt Variablenprofilen
    - Formular: Panel „Protokollierung und Debug“, Modul-Informationen als Dialog und auch im Debug
    - Darstellungen: negative Werte in roter Schrift, Wertanzeige mit Abstufung der Einheit
    - Darstellungen: bei abgeschaltetem Gerät (ohne Aktion) Wertanzeige mit Text statt Aufzählung
    - ApiCallCollect(): wechselnde Zahlen im Fehlertext von curl vereinheitlicht
    - Prüfung von Werten gegen die Profil-Definition auch ohne angelegtes Variablenprofil
    - Darstellungen: Hilfsfunktion für eine Dauer mit Abstufung der Zeiteinheit
    - Darstellungen: bei Einheit dBm keine rote Schrift für negative Werte
    - Darstellungen: Hilfsfunktion für eine Datenrate mit Abstufung der Einheit
    - bestehende Instanzen behalten beim Update die Variablenprofile (über `Migrate()`)

- 3.0 @ 07.12.2026 12:50
  - Änderung: Unterstützung der Aquarea-Wärmepumpen (Aquarea Smart Cloud) entfernt – sie hat nie zuverlässig funktioniert.
    Das Modul „PanasonicCloudAquarea“ entfällt; vorhandene Instanzen davon bitte vorher löschen.
    Im I/O entfällt die Einstellung „Inaktivitätsabmeldung von Aquarea-Smart-Cloud“; die Variablenprofile 'PanasonicCloud.*_ASC' werden beim Abschluss des Updates gelöscht.
  - Fix: Zugangsdaten (Passwort, Token, Cookies, Anmelde-Codes) werden im Debug maskiert; Schalter zur unmaskierten Debug-Ausgabe im Panel „Information“ des I/O
  - Fix: Prüfung der Server-Zertifikate bei den Aufrufen der Comfort-Cloud-API
  - Fix: schlug der Abruf des Gerätestatus fehl, wurden die Geräteoptionen überschrieben (Aktionen danach ggf. abgelehnt) und „Letzte Aktualisierung“ trotzdem gesetzt
  - Fix: Prüfung, ob das Gerät nanoe X unterstützt, war wirkungslos
  - Fix: bessere Fehlermeldung, wenn die Anmeldung kein „state“ bzw. keinen „code“ liefert
  - Fix: bei IPS-Neustart wird der Aktualisierungs-Timer für deaktivierte Geräte-Instanzen nicht mehr gesetzt
  - Änderung: Versions-Historie aus dem README in CHANGELOG.md verschoben
  - Fix: Mindestversion im README auf 6.2 korrigiert (wie in library.json)
  - Fix: Schreibfehler in der Dokumentation
  - interne Änderungen
    - GitHub-Action (Style-Check) entfernt
    - Zufallswerte der Anmeldung (PKCE) per random_int()
    - Code-Bereinigung
  - update submodule CommonStubs
    - Neu: MaskSecrets() zum Ausblenden von Geheimnissen im Debug
    - Neu: GetOAuthState(), CheckOAuthState(), ClearOAuthState()
    - Fix: UnregisterHook(); Tippfehler im Funktionsnamen UnregisterOAuth()
    - GitHub-Action und Submodul .style entfernt

- 2.8 @ 09.05.2026 11:36
  - Fix: Änderung von deprecated php code
  - update submodule CommonStubs

- 2.7 @ 28.03.2026 10:13
  - Fix: Anpassung für IPS 9
  - Fix: interne Änderung
  - update submodule CommonStubs

- 2.6 @ 04.08.2025 10:14
  - Fix: neue Version der API (App-Version 3.0.0).
    Die App-Version wird in der API abgeprüft, wird aber häufig geändert, ohne das es funktionelle Änderungen in der API gibt; daher hole ich die App-Version beim Login aus der Seite der Panasonic-App im Google-Store

- 2.5 @ 02.07.2025 10:41
  - Fix: neue Version der API (App-Version 2.2.0)

- 2.4 @ 08.05.2025 15:57
  - Fix: neue Version der API (App-Version 2.1.0)

- 2.3 @ 28.12.2024 06:58
  - Verbesserung: Gerätetyp 1 wird nun unterstützt, vermutlich sind das die "Mini-Standtruhen"

- 2.2.1 @ 27.12.2024 08:29
  - Fix: Fehler im Konfigurator, wenn Daten inkonsistent sind
  - update submodule CommonStubs

- 2.2 @ 08.11.2024 17:50
  - Fix: neue Version der API mit geändertem Zugriffsverfahren

- 2.1 @ 26.07.2024 11:17
  - Fix: neue Version der API
  - update submodule CommonStubs

- 2.0 @ 22.06.2024 17:46
  - Fix: neues Login-Verfahren für die Comfort Cloud implementiert
  - Neu: Aquarea-Wärmepunpen werden nun unterstützt (noch nicht zuende getestet!)
  - Fix: Variablenprofil "PanasonicCloud.Temperature" hatte keine Einheit
  - update submodule CommonStubs

- 1.19 @ 07.02.2024 17:52
  - Fix: Absicherung von Zugriffen auf andere Instanzen in Konfiguratoren

- 1.18 @ 29.01.2024 10:50
  - Änderung: Medien-Objekte haben zur eindeutigen Identifizierung jetzt ebenfalls ein Ident
  - update submodule CommonStubs

- 1.17 @ 15.01.2024 17:15
  - Fix: Änderungen in der API der Panasonic Comfort Cloud nachgeführt
  - Neu: Schalter, um Daten zu API-Aufrufen zu sammeln
    Die API-Aufruf-Daten stehen nun in einem Medienobjekt zur Verfügung
  - submodule CommonStubs überarbeitet (Funktionsbereich "ApiCall*", nicht mehr in einem Attribute sondern in einem Medienobjekt)

- 1.16 @ 10.12.2023 11:20
  - Neu: ab IPS-Version 7 ist im Konfigurator die Angabe einer Import-Kategorie integriert, daher entfällt die bisher vorhandene separate Einstellmöglichkeit

- 1.15 @ 05.12.2023 15:32
  - Fix: Wiederanlauf nach HTTP-Fehler verbessert
  - Fix: missverständliche Ausgaben korrigiert

- 1.14.1 @ 29.11.2023 18:25
  - Fix: Schreibfehler korrigiert
  - update submodule CommonStubs

- 1.14 @ 23.10.2023 14:53
  - Neu: Schalter 'Kombiniere Modus "Lüften" mit nanoe' hinzugefügt, um das Verhalten getrennt steuern zu können
  - Neu: Zieltemperatur für jede Betriebsart getrennt merken
  - Fix: Wartezeit bis zum Refresh nach einer Aktion nun getrennt nach lang/kurz einstellbar

- 1.13 @ 15.10.2023 13:51
  - Fix: Änderungen in der API der Panasonic Comfort Cloud nachgeführt
  - Neu: Ermittlung von Speicherbedarf und Laufzeit (aktuell und für 31 Tage) und Anzeige im Panel "Information"
  - Fix: die Statistik der ApiCalls wird nicht mehr nach uri sondern nur noch host+cmd differenziert
  - update submodule CommonStubs

- 1.12 @ 05.07.2023 11:56
  - Fix: Spaltenbreiten im Konfigurator optimiert
  - Neu: Schalter, um die Meldung eines inaktiven Gateway zu steuern
  - Vorbereitung auf IPS 7 / PHP 8.2
  - update submodule CommonStubs
    - Absicherung bei Zugriff auf Objekte und Inhalte

- 1.11 @ 18.01.2023 09:35
  - Neu: Änderung in der Panasonic-Cloud-API nachgezogen, Login war nicht mehr möglich
  - Fix: Absicherung von "Zugriff testen" gegen fehlgeschlagenen Abruf

- 1.10.2 @ 11.01.2023 15:44
  - Fix: Handling des Datencache abgesichert
  - update submodule CommonStubs

- 1.10.1 @ 21.12.2022 09:38
  - Verbesserung: Text zum Datencache verbessert und unter dem Konfigurator positioniert
  - update submodule CommonStubs

- 1.10 @ 29.11.2022 18:23
  - Neu: Führen einer Statistik der API-Calls im IO-Modul, Anzeige als Popup im Experten-Bereich
  - Neu: Verwendung der Option 'discoveryInterval' im Konfigurator (ab 6.3) zur Reduzierung der API-Calls: nur noch ein Discovery/Tag
  - Neu: Daten-Cache für Daten im Konfigurator zur Reduzierung der API-Aufrufe, wird automatisch 1/Tag oder manuell aktualisiert
  - update submodule CommonStubs

- 1.9 @ 24.11.2022 09:02
  - Überarbeitung Nanoe-X-Funktionalität durch @phe
  - update submodule CommonStubs

- 1.8.1 @ 12.10.2022 14:44
  - Konfigurator betrachtet nun nur noch Geräte, die entweder noch nicht angelegt wurden oder mit dem gleichen I/O verbunden sind
  - update submodule CommonStubs

- 1.8 @ 11.10.2022 08:15
  - Änderung in der Panasonic-Cloud-API nachgezogen, Login war nicht mehr möglich
  - update submodule CommonStubs
    Fix: Fehler in SetVariableLogging()

- 1.7.5 @ 07.10.2022 13:59
  - update submodule CommonStubs
    Fix: Update-Prüfung wieder funktionsfähig

- 1.7.4 @ 19.08.2022 16:48
  - Fehlerhafter Text im README korrigiert

- 1.7.3 @ 15.08.2022 13:11
  - Fix: Absicherung des Zugriffs auf ein Datenfeld
  - update submodule CommonStubs
    Fix: in den Konfiguratoren war es nicht möglich, eine Instanz direkt unter dem Wurzelverzeichnis "IP-Symcon" zu erzeugen

- 1.7.2 @ 04.08.2022 10:44
  - Fix: Variablenaktionen "OperateMode", "EcoMode" und "NanoeMode" korrigiert
    Folgefehler aus Version 1.7 (Auswertung Energiedaten)

- 1.7.1 @ 27.07.2022 09:57
  - Fix: Variablenprofil "PanasonicCloud.EcoMode" und "PanasonicCloud.Temperature" korrigiert
  - Fix: Variablenaktion "EcoMode" hat nicht korrekt funktioniert
  - Fix: Variable 'letzte Änderung' entfällt

- 1.7 @ 26.07.2022 10:46
  - Neu: optionale Protokollierung des Energieverbrauchs
  - Neu: Anzeige der letzten Synchronisation des Gerätes mit der Panasonic-Comfort-Cloud

- 1.6.4 @ 25.07.2022 08:39
  - Protokollierung der Timer-Aktivitäten (1.6.3) ist nicht mehr erforderlich, daher wieder entfernt
  - Fix: Soll-Temperatur als float (1.4.1) war nur unvollständig umgesetzt

- 1.6.3 @ 22.07.2022 09:06
  - mehr Debug: LogMessages dazu, um zu ergründen, warum der Timer initial nicht gesetzt ist

- 1.6.2 @ 18.07.2022 14:54
  - Fix: bei IPS-Neustart wurde der Aktualisierungs-Timer nicht gesetzt

- 1.6.1 @ 16.07.2022 15:13
  - Neu: Variable 'AirflowDirection' existiert nicht mehr, Automatic-Modus wird über die Variablen 'AirflowVertical' und/oder 'AirflowHorizontal' eingestellt

- 1.6 @ 16.07.2022 10:06
  - Fix: Ersatz der Variable 'AirflowDirection' durch 'AirflowAutoMode'

- 1.5 @ 15.07.2022 11:54
  - Fix: Änderung der ComfortCloud-API nachgeführt
  - Neu: Funktion "Token löschen" hinzugefügt

- 1.4.2 @ 12.07.2022 17:48
  - Fix: Property "airflow_swing" (Luftstromrichtungswechsel) wurde nicht gesetzt

- 1.4.1 @ 09.07.2022 15:03
  - Fix: Übernahme der Soll-Temperatur als float

- 1.4 @ 09.07.2022 09:51
  - Fix: "Zeitpunkt der letzen Änderung" korrigiert (wird als Millisekunden geliefert)

- 1.3 @ 05.07.2022 15:36
  - Verbesserung: IPS-Status wird nur noch gesetzt, wenn er sich ändert

- 1.2 @ 22.06.2022 10:22
  - Fix: Angabe der Kompatibilität auf 6.2 korrigiert
  - Fix: unbekannter Timer in 'PanasonicCloudConfig'

- 1.1 @ 28.05.2022 12:15
  - update submodule CommonStubs
    Fix: Ausgabe des nächsten Timer-Zeitpunkts
  - einige Funktionen (GetFormElements, GetFormActions) waren fehlerhafterweise "protected" und nicht "private"
  - interne Funktionen sind nun entweder private oder nur noch via IPS_RequestAction() erreichbar

- 1.0.1 @ 17.05.2022 15:38
  - update submodule CommonStubs
    Fix: Absicherung gegen fehlende Objekte

- 1.0 @ 16.05.2022 11:26
  - Initiale Version
