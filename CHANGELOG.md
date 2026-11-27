# Changelog

Alle wesentlichen Änderungen an diesem Plugin werden in dieser Datei dokumentiert.

Format angelehnt an [Keep a Changelog](https://keepachangelog.com/de/1.1.0/).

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
