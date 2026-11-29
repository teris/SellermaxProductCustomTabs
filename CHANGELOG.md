# Changelog

Alle wesentlichen Änderungen an diesem Plugin werden in dieser Datei dokumentiert.

Format angelehnt an [Keep a Changelog](https://keepachangelog.com/de/1.1.0/).

## [2.1.1] - 2026-11-29

- Das gespeicherte Raster bleibt bei Erweiterungen erhalten, die Produkt-Tabs ergänzen.
- Eigenschaften sind im Raster verschiebbar. Bewertungen berücksichtigen die Shopware-Einstellung.

## [2.1.0] - 2026-11-28

### Hinzugefügt
- Pro aktiviertem Produkt-Zusatzfeld kann die Darstellung „Dokumentendownload“ eingeschaltet werden.
- Dokumentlinks erscheinen als responsive Karten mit DOC- beziehungsweise PDF-Kennzeichen, Hover- und Tastaturfokus.
- Der vorhandene Sellermax-Downloadsblock erhält in der Ankeransicht automatisch dieselbe Kartendarstellung.

### Behoben
- Shopwares mobiler Offcanvas-Button „Menü schließen“ wird ausschließlich innerhalb der Anker-/Rasteransicht ausgeblendet.

## [2.0.2] - 2026-11-27

### Behoben
- Ältere oder unvollständige Tab-Datensätze ohne `layoutKey` lösen keinen PHP-TypeError mehr aus.
- Anker-Navigation und Grid-Inhalt behandeln ungültige Layout-Schlüssel fehlertolerant und zeigen nicht zugeordnete Inhalte weiterhin an.

## [2.0.1] - 2026-11-27

### Behoben
- Ankerinhalte bleiben auch bei 575 Pixel und darunter sichtbar.
- Der Anker-Inhaltsblock erhält eine eigene Klasse und überschreibt damit direkt Shopwares mobile `display: none`-Regel für klassische Tab-Offcanvas-Inhalte.
- Der Kompatibilitätsselektor berücksichtigt die tatsächliche Shopware-CMS-Struktur mit einer verschachtelten `.card.card-tabs`.

## [2.0.0] - 2026-11-27

### Überarbeitet
- Klassische Tabs und Anker-/Gridansicht besitzen vollständig getrennte Shopware-6-Markups.
- Die Ankeransicht verwendet keine mobil ausgeblendeten Shopware-Tab-/Offcanvas-Container mehr.
- Layout und aktivierte Zusatzfelder werden in einer eigenen Plugin-Konfigurationstabelle atomar gespeichert.
- Fehlt noch ein gespeichertes Raster, wird Beschreibung vollbreit und der übrige Inhalt automatisch in responsive Drei-Spalten-Zeilen gesetzt.
- Konfigurierte Ein-, Zwei- und Drei-Spalten-Zeilen bleiben auf Desktop exakt erhalten und werden mobil einspaltig.

## [1.4.1] - 2026-11-27

### Behoben
- Modus und Raster werden atomar als gemeinsamer Layout-Snapshot gespeichert und im Storefront bevorzugt daraus gelesen.
- Die Administration überträgt eine unveränderliche Kopie der Rasterdaten statt reaktiver Vue-Proxy-Objekte.
- Nach dem Speichern wird geprüft, ob der Server wirklich alle Zeilen übernommen hat; bei Abweichungen erscheint eine Fehlermeldung.

## [1.4.0] - 2026-11-27

### Behoben
- Konfigurierte Zwei- und Drei-Spalten-Zeilen werden im Storefront auf Desktop tatsächlich nebeneinander gerendert.
- Die Zuordnung verwendet keine in Twig-Schleifen verlorenen Statusvariablen mehr.
- Die Anker-Navigation enthält konfigurierte Einträge nicht mehr ein zweites Mal als vermeintlich nicht zugeordnet.
- Leere konfigurierte Zeilen werden ausgeblendet.
- Raster werden zusätzlich als native Shopware-Konfiguration gespeichert; bestehende JSON-Raster werden automatisch weiterverwendet.
- Bereits früh angereicherte Produktdaten werden vor der Ausgabe mit der aktuellen Rasterkonfiguration aktualisiert.

### Geändert
- Das Grid wird bis einschließlich 767 Pixel responsiv auf eine Spalte umgestellt; ab 768 Pixel gilt die konfigurierte Spaltenzahl.

## [1.3.3] - 2026-11-27

### Behoben
- Ein gespeichertes Drag-and-drop-Raster aktiviert die Anker-/Grid-Darstellung jetzt zuverlässig, auch wenn aus Version 1.3.2 noch ein widersprüchlicher interner Schalter vorhanden ist.
- Beim Wechsel zurück auf klassische Tabs wird das versteckte Raster geleert, damit es den bewusst gewählten Tab-Modus nicht erneut aktiviert.
- Die Speicherantwort enthält den tatsächlich übernommenen Darstellungsmodus und das bereinigte Raster.
- Die Storefront-Templates prüfen zusätzlich den kanonischen Anker-Modus und sind damit auch gegen bereits zwischengespeicherte Extension-Daten abgesichert.

## [1.3.2] - 2026-11-27

### Behoben
- Storefront-JavaScript wird in der von Shopware 6.7 erwarteten verschachtelten Struktur ausgeliefert
- Kollisionsfreier, globaler Schalter für die Anker-Ansicht
- Vorhandene Raster aus 1.3.0/1.3.1 aktivieren bei der Aktualisierung automatisch die Anker-Ansicht

## [1.3.1] - 2026-11-27

### Behoben
- Globale Einstellungen aus der Plugin-Seite werden im Storefront nicht mehr von alten Verkaufskanalwerten überschrieben
- Styles des Drag-and-drop-Layout-Designers werden als Administration-Asset kompiliert

## [1.3.0] - 2026-11-27

### Hinzugefügt
- Drag-and-drop-Layout-Designer für die Anker-Ansicht
- Frei kombinierbare Zeilen mit einer, zwei oder drei Spalten
- Beschreibung, Bewertungen, Maße, Eigenschaften und Zusatzfelder als platzierbare Inhalte
- Automatische einspaltige Darstellung des Rasters auf Mobilgeräten

## [1.2.0] - 2026-11-27

### Hinzugefügt
- Einstellbare Darstellung als klassische Tabs oder als Anker-Navigation
- Anker-Navigation mit allen Produktinformationen als direkt sichtbare Abschnitte
- Automatische Hervorhebung des aktuell sichtbaren Abschnitts

### Geändert
- Storefront- und Administration-Assets für die neue Darstellungsoption erweitert

## [1.1.5] - 2026-04-05

### Hinzugefügt
- Vereinheitlichte Tab-Navigation und Content-Partials (`sellermax-pcf`)
- Layout-Optionen für Beschreibung/Bewertungen inkl. Macros
- Twig-Overrides für Produkt-Tabs und CMS Description/Reviews

### Geändert
- `composer.json` auf 1.1.5
- Feinschliff Storefront-Templates am 05.04.2026

## [1.1.0] - 2026-04-03

### Geändert
- Zwischenstand Template-/Config-Anpassungen

## [1.0.0] - 2026-03-24

### Hinzugefügt
- Initiale Plugin-Struktur, Routing und Administration-Entry
- Grundfunktion Zusatzfeld-Tabs auf der Produktseite
