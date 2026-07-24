# Sellermax Product Custom Tabs

Zusätzliche Produkt-Detail-Tabs aus Produkt-Zusatzfeldern sowie Steuerung von Maßen, Eigenschaften und Bewertungen.

## Live & Demo

- **Live:** [www.sellermax.de](https://www.sellermax.de)
- **Demo:** Eine Demo kann auf Anfrage bereitgestellt werden.

## Was macht dieses Plugin?

Das Plugin ergänzt die Produktdetailseite um Tabs aus konfigurierten Produkt-Zusatzfeldern. Optional können Produktmaße und Eigenschaften als eigene Tabs dargestellt werden. Die Reihenfolge von Beschreibung und Bewertungen ist einstellbar (inkl. Bewertungen unter dem Beschreibungstext).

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
- Produktmaße / Eigenschaften als eigene Tabs
- Reihenfolge Maße ↔ Eigenschaften
- Layout Beschreibung / Bewertungen
- Welche Zusatzfelder als Tabs erscheinen (Admin-Erweiterungs-UI)

## Copyright

© Orga Consult – in Teamarbeit mit Seller Max GmbH
