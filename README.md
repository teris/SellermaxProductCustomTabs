# Sellermax Product Custom Tabs

Zusätzliche Produkt-Detail-Tabs aus Produkt-Zusatzfeldern sowie Steuerung von Maßen, Eigenschaften und Bewertungen.

## Live & Demo

- **Live:** [www.sellermax.de](https://www.sellermax.de)
- **Demo:** Eine Demo kann auf Anfrage bereitgestellt werden.

## Was macht dieses Plugin?

Das Plugin ergänzt die Produktdetailseite um Inhalte aus konfigurierten Produkt-Zusatzfeldern. Wahlweise werden sie als klassische Tabs oder – wie in `sellermax/produkt-cr2032.html` – über eine Anker-Navigation mit allen Inhalten untereinander dargestellt. Optional können Produktmaße und Eigenschaften ergänzt werden. Die Reihenfolge von Beschreibung und Bewertungen ist einstellbar.

## Abhängigkeiten

| Abhängigkeit | Version |
|---|---|
| PHP | `>= 8.1` |
| `shopware/core` | `^6.5` |
| `shopware/storefront` | `^6.5` |

Keine Pflicht-Plugins. Wird von **Sellermax Product Downloads** empfohlen (Downloads-Tab-Integration).

## Installation

```bash
bin/console plugin:refresh
bin/console plugin:install --activate SellermaxProductCustomTabs
bin/console cache:clear
bin/console theme:compile
```

## Konfiguration

Unter **Einstellungen → Erweiterungen → Sellermax Produkt-Tabs (Zusatzfelder)**:

- Leere Tabs ausblenden
- Darstellung als klassische Tabs oder Anker-Navigation mit allen Inhalten
- Drag-and-drop-Layout mit frei kombinierbaren Zeilen aus 1–3 Spalten für die Anker-Ansicht
- Produktmaße / Eigenschaften als eigene Tabs
- Reihenfolge Maße ↔ Eigenschaften
- Layout Beschreibung / Bewertungen
- Welche Zusatzfelder als Tabs erscheinen (Admin-Erweiterungs-UI)
- Pro Zusatzfeld optional „Dokumentendownload“ für grafische DOC-/PDF-Karten

## Copyright

© Orga Consult – in Teamarbeit mit Seller Max GmbH
