# IPSymconTractiveGps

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

Integration der GPS-Tracker von ([Tractive](https://tractive.com/de)). Abruf der verfügbaren Informationen wie Ladezustand, Position etc und auslösen der Funktionen sie LiveTracking etc.

## 2. Voraussetzungen

 - Symcon ab Version 8.2
 - ein Tractive GPS-Ortungsgerät
 - den Benutzer-Account, der bei der Anmeldung der Geräte bei Tractive erzeugt wird (https://my.tractive.com)

Hinweis: Die Statusvariablen werden ausschließlich vom Modul beschrieben; ein `SetValue()` aus eigenen Skripten auf diese Variablen ist nicht möglich (ab Version 2.0).

## 3. Installation

### a. Laden des Moduls

**Installieren über den Module-Store**

Die Webconsole von IP-Symcon mit `http://\<IP-Symcon IP\>:3777/console/` öffnen.

Anschließend oben rechts auf das Symbol für den Modulstore klicken

Im Suchfeld nun Tractive eingeben, das Modul auswählen und auf Installieren drücken.

**Installieren über die Modules-Instanz**

Die Konsole von IP-Symcon öffnen. Im Objektbaum unter Kerninstanzen die Instanz __*Modules*__ durch einen doppelten Mausklick öffnen.

In der _Modules_ Instanz rechts oben auf den Button __*Hinzufügen*__ drücken.

In dem sich öffnenden Fenster folgende URL hinzufügen:

`https://github.com/demel42/IPSymconTractiveGps.git`

und mit _OK_ bestätigen. Ggfs. auf anderen Branch wechseln (Modul-Eintrag editieren, _Zweig_ auswählen).

Anschließend erscheint ein Eintrag für das Modul in der Liste der Instanz _Modules_

### b. Einrichtung in IPS

#### TractiveGpsIO

In dem Konfigurationsdialog die Zugangsdaten eintragen.

#### TractiveGpsConfig

Dann unter _Konfigurator Instanzen_ analog den Konfigurator _Tractive GPS Konfigurator_ hinzufügen.

Hier werden alle Tractive-Ortungsgeräte, die mit dem, in der I/O-Instanz angegebenen, Konto verknüpft sind, angeboten; aus denen wählt man ein Produkt aus.

Mit den Schaltflächen _Erstellen_ bzw. _Alle erstellen_ werden das/die gewählte Produkt anlegt.

Der Aufruf des Konfigurators kann jederzeit wiederholt werden.

Die Produkte werden aufgrund der _Tracker-ID_ identifiziert.

Zu den Geräte-Instanzen werden im Rahmen der Konfiguration Variablen angelegt. Zusätzlich kann man in dem Modultyp-spezifischen Konfigurationsdialog weitere Variablen aktivieren.

Die Instanzen können dann in gewohnter Weise im Objektbaum frei positioniert werden.

## 4. Funktionsreferenz

### TractiveGpsIO

`TractiveGps_UpdateData(int $InstanzID)`
ruft die Daten des Tractive-Ortungsgeräte ab. Wird automatisch zyklisch durch die Instanz durchgeführt im Abstand wie in der Konfiguration angegeben.

## 5. Konfiguration

### TractiveGpsIO

#### Properties

| Eigenschaft                    | Typ     | Standardwert | Beschreibung |
| :----------------------------- | :------ | :----------- | :----------- |
| Zugangsdaten                   | string  |              | Benutzername und Passwort von https://my.tractive.com; Passwort verdeckt, mit _einblenden_ lesbar |
|                                |         |              | |
|                                |         |              | Behandlung von Kommunikationsfehlern _[1]_ |
| Timeout eines Abrufs           | integer | 15           | - Timeout eines HTTP-Aufrufs in Sekunden |
| Anzahl der Versuche            | integer | 3            | - Anzahl der Versuche nach Kommunikationsfehler |
| Verzögerung zwischen Versuchen | float   | 1            | - Verzögerung zwischen den Versuchen in Sekunden |
|                                |         |              | |
| API-Aufrufe sammeln            | boolean | true         | Statistik der API-Aufrufe (Panel _Protokollierung und Debug_) |

_[1]_: als Kommunikationsfehler werden die Abrufe definiert, bei der es keine qualifizierte Reaktion der Gegenseite gibt (also einen HTTP-Code).<br>
Achtung: die maximale Wartezeit in Sekunden berechnet sich wie folgt: ((*Timeout* + *Verzögerung*) * *Anzahl*) + 1 => solange ist der Thread der Instanz maximal blockiert!

Meldet Tractive _zu viele Anfragen_ (HTTP 429), schickt die I/O-Instanz bis zum Ablauf der von Tractive genannten Wartezeit (ohne Angabe 5 Minuten, höchstens 1 Stunde) keine Anfragen mehr; die Abrufe der Geräte-Instanzen fallen in dieser Zeit aus.

#### Schaltflächen

| Bezeichnung    | Beschreibung |
| :------------- | :----------- |
| Zugang prüfen  | Prüfung der Zugangsdaten |
| Experten-Bereich | Token löschen |
| Modul-Informationen, Ressourcenverbrauch | Panel _Protokollierung und Debug_ |

Im Panel _Protokollierung und Debug_ stehen die Schaltflächen zur API-Aufruf-Statistik (sofern aktiviert) sowie _Geheimnisse im Debug anzeigen_: Passwort und Access-Token erscheinen im Debug normalerweise maskiert (`***`); hiermit für eine wählbare Dauer im Klartext.

### TractiveGpsConfig

#### Properties

| Eigenschaft               | Typ     | Standardwert | Beschreibung |
| :------------------------ | :------ | :----------- | :----------- |
| Kategorie                 | integer | 0            | Kategorie im Objektbaum, unter dem die Instanzen angelegt werden _[1]_ |
| Produkte                  | list    |              | Liste der verfügbaren Produkte |

_[1]_: nur bis IPS-Version 7 vorhanden, danach ist eine Einstellmöglichkeit Bestandteil des Standard-Konfigurators

#### Schaltflächen

| Bezeichnung      | Beschreibung |
| :--------------- | :----------- |
| Modul-Informationen, Ressourcenverbrauch | Panel _Protokollierung und Debug_ |

### TractiveGpsDevice

#### Properties

werden vom Konfigurator beim Anlegen der Instanz gesetzt.

| Eigenschaft              | Typ     | Standardwert | Beschreibung |
| :----------------------- | :------ | :----------- | :----------- |
| Tracker-ID               | string  |              | von TractiveGpsConfig vorgegeben |
| Modell                   | string  |              | von TractiveGpsConfig vorgegeben |
| Haustier-ID              | string  |              | von TractiveGpsConfig vorgegeben |
|                          |         |              | |
| Position speichern       | boolean | nein         | Positionsangaben in einer Variable speichern |
| Track-Historie ...       | boolean | nein         | Historie der Positionsangaben abfragen und speichern |
| ... Zeitraum             | integer | 60           | Zeitraum der zyklisch abgefragten Historie in Minuten |
|                          |         |              | |
| Aktualisiere Daten ...   | integer | 5            | Aktualisierungsintervall, Angabe in Minuten |
|                          |         |              | |
| Darstellungen statt Variablenprofilen verwenden | boolean | _[1]_ | ab Symcon 9.0 _[1]_ |
| Meldung bei inaktivem Gateway | boolean | true | Meldung im Log, wenn die I/O-Instanz nicht aktiv ist (Panel _Protokollierung und Debug_) |

_[1]_: Darstellungen statt Variablenprofilen<br>
Variablen erhalten statt der Variablenprofile eine Darstellung (_Wertanzeige_; Signalton, Signallicht und Live-Tracking als bedienbarer _Schalter_, Aktivität und Schlafzeiten als Dauer in min bzw. ab einer Stunde in h), ebenso die Variablen mit Standardprofilen (`~UnixTimestamp` als _Datum/Uhrzeit_). Ist der Tracker nicht betriebsbereit, sind Signalton, Signallicht und Live-Tracking nicht bedienbar und werden als _Wertanzeige_ gezeigt.
Bei Darstellungen legt das Modul keine Variablenprofile an; vorhandene bleiben erhalten und lassen sich im Experten-Bereich mit „Nicht mehr benutzte Variablenprofile löschen“ entfernen (nur Profile, die keine Variable mehr verwendet; Verwendung z. B. in Skripten wird nicht geprüft).
Voreinstellung: bei einer neu angelegten Instanz Darstellungen, bei bestehenden Instanzen weiterhin Variablenprofile. Eine eigene Darstellung bzw. ein eigenes Profil an einer Variable hat Vorrang.

in _Position_ wird die akuelle Positon gespeichert; es werden Longitude und Latitude sowie Altitude als json-encodeded String abgelegt. Wenn die Variable protokolliert wird, können damit längerfristig die Weg des Trackers dargestellt werden.
Beispiel-Script siehe [docs/Position2GoogelMaps.php](docs/Position2GoogelMaps.php).

Mit _Track-Historie_ werden zusätzlich die vom Tracker aufgezeichneten Positionen der Historie mit ihrer Messzeit in das Archiv von _Position_ übernommen (Voraussetzung: _Position speichern_ ist aktiv und die Variable wird protokolliert). Die laufend gesetzte aktuelle Position bleibt dabei mit der Abrufzeit im Archiv erhalten, d.h. diese Positionen sind dort redundant mit leicht versetztem Zeitstempel enthalten.

#### Schaltflächen

| Bezeichnung               | Beschreibung |
| :------------------------ | :----------- |
| Aktualisiere Daten        | führt eine sofortige Aktualisierung durch |
| Experten-Bereich          | Variablenprofile erneut einrichten bzw. nicht mehr benutzte löschen |
| Modul-Informationen, Ressourcenverbrauch | Panel _Protokollierung und Debug_ |

### Variablenprofile

Es werden folgende Variablenprofile angelegt (nur ohne Darstellungen, s. _[1]_ bei TractiveGpsDevice):
* Boolean<br>
TractiveGps.Switch

* Integer<br>
TractiveGps.BatteryLevel,
TractiveGps.Minutes

* Float<br>
TractiveGps.Altitude,
TractiveGps.Course,
TractiveGps.Location,
TractiveGps.Speed,
TractiveGps.Uncertainty

## 6. Anhang

GUIDs
- Modul: `{85B63C47-3DA6-7B2F-6472-537D9CA24360}`
- Instanzen:
  - TractiveGpsIO: `{0661D1B3-4375-1B37-7D59-1592111C8F8D}`
  - TractiveGpsConfig: `{3A82CAAC-44E5-E310-4F90-AD375E2B5627}`
  - TractiveGpsDevice: `{A259E80D-C7B4-F5A9-F82B-B9B05F71B4F3}`
- Nachrichten:
  - `{91C54CDA-594C-1D6F-6BD8-57545408677F}`: an TractiveGpsIO
  - `{94B20D14-415B-1E19-8EA4-839F948B6CBE}`: an TractiveGpsConfig, TractiveGpsDevice

## 7. Versions-Historie

Die Versions-Historie ist im [Changelog](CHANGELOG.md) dokumentiert.
