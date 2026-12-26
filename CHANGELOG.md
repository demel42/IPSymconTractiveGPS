# Versions-Historie

- 2.0.1 @ 26.12.2026 15:49
  - Fix: Abbruch im IO („Return value must be of type string“), wenn eine Abfrage der Cloud scheiterte
  - Neu: Passwort im Formular verdeckt, mit _einblenden_ lesbar
  - Änderung: Konfigurator: Schaltflächen _Modul-Informationen_ und _Ressourcenverbrauch_ im neuen Panel „Protokollierung und Debug“ statt im Experten-Bereich; Liste 5 bis 20 Zeilen hoch
  - Änderung: IO, Gerät: Schaltflächen _Modul-Informationen_ und _Ressourcenverbrauch_ im Panel „Protokollierung und Debug“ statt im Experten-Bereich
  - Fix: Übersetzung „Position“
  - interne Änderungen
    - `curl_close()` entfernt (ohne Wirkung seit PHP 8.0)
    - Übersetzungsdateien: eindeutige Gliederungs-Marker (gültiges JSON)
  - update submodule CommonStubs
    - Panel „Protokollierung und Debug“ mit Modul-Informationen/Ressourcenverbrauch, verdeckte Felder mit _einblenden_, Zuordnung des WebHooks prüfbar, Listen im Formular (Referenzen, Ressourcenverbrauch) 5 bis 20 Zeilen hoch

- 2.0 @ 20.12.2026 13:16
  - Änderung: Umstellung auf die Basisklasse `IPSModuleStrict`
    - die Statusvariablen sind schreibgeschützt, `SetValue()` aus eigenen Skripten ist nicht mehr möglich
    - die übergeordnete Instanz wird beim Anlegen über die Konsole vorgeschlagen
  - Fix: Abbruch der Aktualisierung bei ungültigem Status der Geräte-Instanz
  - Änderung: Mindestversion Symcon 8.2
  - interne Änderungen
  - update submodule CommonStubs
    - Unterstützung von `IPSModuleStrict`
    - Hilfsfunktionen für den Datenfluss (HEX-Kodierung bei `IPSModuleStrict`)
    - Fix: Datenfluss mit sehr großen Datenpaketen; Abbruch beim Empfang ungültiger Daten

- 1.23 @ 19.12.2026 08:50
  - Änderung: Konfigurator ruft Tiere und Tracker in einem Abruf ab statt einzeln je Kombination (weniger Anfragen an Tractive)
  - Änderung: bei „too many requests“ (HTTP 429) pausiert das I/O die Anfragen (gemäß `Retry-After`, sonst 5 Minuten)
  - update submodule CommonStubs
    - Darstellungen: Vorgabe nur noch über `Migrate()`

- 1.22 @ 18.12.2026 15:00
  - Neu: optional Darstellungen statt Variablenprofilen (ab Symcon 9.0; Voreinstellung bei neuen Instanzen); bei Darstellungen werden keine Variablenprofile mehr angelegt, nicht mehr benutzte lassen sich im Experten-Bereich löschen
  - Neu: bei Darstellungen Signalton, Signallicht und Live-Tracking als Schalter, Aktivität und Schlafzeiten als Dauer (min bzw. h)
  - Änderung: Konfigurationsformular: Panel „Protokollierung und Debug“ (Meldung bei inaktivem Gateway, API-Aufruf-Statistik, Geheimnisse im Debug), Modul-Informationen und Ressourcenverbrauch im Experten-Bereich, Version in der Kopfzeile
  - Änderung: Variablenprofile werden erst beim Übernehmen der Konfiguration angelegt
  - Änderung: Mindestversion Symcon 8.0
  - Fix: „Timeout eines Abrufs“ (I/O) wurde nicht verwendet (fest 30 Sekunden)
  - Fix: ohne aktives Gateway wurde die Warnung „Instanz hat keinen aktiven Gateway“ jede Sekunde wiederholt
  - Fix: Dokumentation (fehlendes Variablenprofil, Schaltflächen)
  - Änderung: Voreinstellung „Darstellungen statt Variablenprofilen“ jetzt über `Migrate()`: bestehende Instanzen behalten beim Update verlässlich die Variablenprofile, neue Instanzen erhalten Darstellungen
  - update submodule CommonStubs
    - Darstellungen statt Variablenprofilen
    - Formular: Panel „Protokollierung und Debug“, Modul-Informationen als Dialog und auch im Debug
    - Darstellungen: bei abgeschalteter Aktion Wertanzeige statt Aufzählung/Schalter (AdjustAction)
    - Darstellungen: negative Werte in roter Schrift, Wertanzeige mit Abstufung der Einheit
    - Prüfung von Werten gegen die Profil-Definition auch ohne angelegtes Variablenprofil
    - Darstellungen: DurationPresentation() – Dauer mit Abstufung der Zeiteinheit
    - ApiCallCollect(): wechselnde Zahlen im Fehlertext von curl vereinheitlicht
    - Darstellungen: bei Einheit dBm keine rote Schrift für negative Werte
    - Darstellungen: Hilfsfunktion für eine Datenrate mit Abstufung der Einheit
    - bestehende Instanzen behalten beim Update die Variablenprofile (über `Migrate()`)

- 1.21 @ 07.12.2026 12:39
  - Änderung: Passwort und Access-Token werden im Debug maskiert; im Panel „Information“ (TractiveGpsIO) lassen sie sich für eine begrenzte Zeit einblenden
  - Fix: Schreibfehler in Dokumentation und Übersetzung
  - interne Änderungen
  - update submodule CommonStubs
    - MaskSecrets(), optional unmaskierte Ausgabe im Panel „Information“
    - GetOAuthState(), CheckOAuthState(), ClearOAuthState(), UnregisterOAuth()
    - Fix UnregisterHook()

- 1.20 @ 01.12.2026 08:47
  - Neu: optionale Übernahme der Track-Historie in das Archiv der Variable 'Position'
  - Fix: Timer bei deaktivierter Instanz nach dem Start von Symcon nicht starten
  - interne Änderungen
    - GitHub-Action (Style-Check) entfernt
  - update submodule CommonStubs
    - Fix: _GetArrayElem()_ liefert den Default, wenn die Daten kein Array sind
    - GitHub-Action und Submodul .style entfernt

- 1.19 @ 25.05.2026 10:38
  - Erweiterung: optionale Übernahme von Gesundheitsdaten

- 1.18 @ 12.05.2026 14:15
  - Fix: Änderung von deprecated php code
  - update submodule CommonStubs

- 1.17 @ 03.09.2025 17:07
  - Fix: verbessertes Semaphore-Handling

- 1.16 @ 13.04.2025 13:42
  - Verbesserung: ein aufgrund Nichterreichbarkeit des Servers fehlgeschlagener HTTP-Aufruf wird mehrfach wiederholt.
    Der Timeout des Abrufs und die Anzahl der Versuche und die Verzögerung zwischen den Versuchen kann nun eingestellt werden.
    Achtung: Hinweis zu diesen Einstellungen im README.md beachten

- 1.15 @ 03.01.2025 14:17
 - update submodule CommonStubs

- 1.14 @ 19.06.2024 08:02
  - Änderung: eigene Tractive-Client-ID für IPS

- 1.13 @ 10.06.2024 15:37
  - Fix: Aktion "Aktualisiere Daten" funktionierte nicht mehr
  - Fxi: Inhalt von "SensorUsed" übersetzt
  - update submodule CommonStubs

- 1.12 @ 07.02.2024 17:50
  - Fix: Absicherung von Zugriffen auf andere Instanzen in Konfiguratoren
  - Änderung: Medien-Objekte haben zur eindeutigen Identifizierung jetzt ebenfalls ein Ident
  - Neu: Schalter, um Daten zu API-Aufrufen zu sammeln
    Die API-Aufruf-Daten stehen nun in einem Medienobjekt zur Verfügung
  - update submodule CommonStubs

- 1.11 @ 10.12.2023 15:09
  - Neu: ab IPS-Version 7 ist im Konfigurator die Angabe einer Import-Kategorie integriert, daher entfällt die bisher vorhandene separate Einstellmöglichkeit

- 1.10 @ 03.11.2023 11:06
  - Neu: Ermittlung von Speicherbedarf und Laufzeit (aktuell und für 31 Tage) und Anzeige im Panel "Information"
  - Fix: die Statistik der ApiCalls wird nicht mehr nach uri sondern nur noch host+cmd differenziert
  - update submodule CommonStubs

- 1.9 @ 05.07.2023 11:56
  - Vorbereitung auf IPS 7 / PHP 8.2
  - Neu: Schalter, um die Meldung eines inaktiven Gateway zu steuern
  - update submodule CommonStubs
    - Absicherung bei Zugriff auf Objekte und Inhalte

- 1.8.1 @ 21.12.2022 09:25
  - Fix: "Zugang prüfen" funktioniert wieder
  - update submodule CommonStubs

- 1.8 @ 30.11.2022 17:26
  - Neu: Führen einer Statistik der API-Calls im IO-Modul, Anzeige als Popup im Experten-Bereich
  - Neu: Verwendung der Option 'discoveryInterval' im Konfigurator (ab 6.3) zur Reduzierung der API-Calls: nur noch ein Discovery/Tag
  - update submodule CommonStubs

- 1.7 @ 19.10.2022 09:26
  - Fix: MessageSink() angepasst, um Warnungen aufgrund zu langer Laufzeit von KR_READY zu vermeiden
  - update submodule CommonStubs

- 1.6.3 @ 12.10.2022 14:44
  - Konfigurator betrachtet nun nur noch Geräte, die entweder noch nicht angelegt wurden oder mit dem gleichen I/O verbunden sind
  - update submodule CommonStubs

- 1.6.2 @ 07.10.2022 13:59
  - update submodule CommonStubs
    Fix: Update-Prüfung wieder funktionsfähig

- 1.6.1 @ 16.08.2022 10:10
  - update submodule CommonStubs
    Fix: in den Konfiguratoren war es nicht möglich, eine Instanz direkt unter dem Wurzelverzeichnis "IP-Symcon" zu erzeugen

- 1.6 @ 08.07.2022 10:12
  - einige Funktionen (GetFormElements, GetFormActions) waren fehlerhafterweise "protected" und nicht "private"
  - interne Funktionen sind nun private und ggfs nur noch via IPS_RequestAction() erreichbar
  - Fix: Angabe der Kompatibilität auf 6.2 korrigiert
  - Fix: Übersetzung ergänzt
  - Verbesserung: IPS-Status wird nur noch gesetzt, wenn er sich ändert
  - update submodule CommonStubs
    Fix: Ausgabe des nächsten Timer-Zeitpunkts

- 1.5.4 @ 17.05.2022 15:38
  - update submodule CommonStubs
    Fix: Absicherung gegen fehlende Objekte

- 1.5.3 @ 10.05.2022 15:06
  - update submodule CommonStubs
  - SetLocation() -> GetConfiguratorLocation()
  - weitere Absicherung ungültiger ID's

- 1.5.2 @ 29.04.2022 09:48
  - Überlagerung von Translate und Aufteilung von locale.json in 3 translation.json (Modul, libs und CommonStubs)

- 1.5.1 @ 26.04.2022 12:16
  - Korrektur: self::$IS_DEACTIVATED wieder IS_INACTIVE
  - IPS-Version ist nun minimal 6.0

- 1.5 @ 25.04.2022 16:39
  - Implememtierung einer Update-Logik
  - Übersetzung vervollständigt
  - Aktualisierung von submodule CommonStubs
  - diverse interne Änderungen

- 1.4.2 @ 16.04.2022 12:19
  - potentieller Namenskonflikt behoben (trait CommonStubs)
  - Aktualisierung von submodule CommonStubs

- 1.4.1 @ 12.04.2022 18:00
  - Fix zu 1.4: fehlende Prüfung auf ungültige Konfiguration

- 1.4 @ 11.04.2022 12:22
  - Konfigurator zeigt nun auch Instanzen an, die nicht mehr zu den vorhandenen Geräten passen
  - optionale Speicherung der Position-Angaben in einer Variablen (vereinfacht das Zeichnen von Karten)
  - Ausgabe der Instanz-Timer unter "Referenzen"

- 1.3 @ 16.02.2022 10:57
  - Anpassungen an IPS 6.2 (Prüfung auf ungültige ID's)

- 1.2 @ 14.07.2021 18:27
  - Schalter "Instanz ist deaktiviert" umbenannt in "Instanz deaktivieren"

- 1.1 @ 28.12.2020 11:38
  - IO-Instanz: Funktion zum Löschen des AccessToken
  - PHP_CS_FIXER_IGNORE_ENV=1 in github/workflows/style.yml eingefügt

- 1.0 @ 19.11.2020 15:01
  - Initiale Version
