## Installation

1. Erweiterung unter **Einstellungen → System → Plugins** hochladen oder per Composer einbinden.
2. Plugin **installieren** und **aktivieren** (Cache, `bundle:dump` und `assets:install` werden dabei angestoßen).
3. Administration **hart neu laden** (Strg+F5 bzw. Cmd+Shift+R).
4. Unter **Einstellungen** das Modul **Sellermax Produkt-Tabs** öffnen und die gewünschten Zusatzfelder aktivieren.

## Hinweise

- Es erscheinen nur **Produkt-Zusatzfelder** aus passenden **Feldsets** (Entity „Produkt“).
- Release-ZIPs enthalten die **gebaute** Administration unter `src/Resources/public/administration/` — kein `build-administration` auf dem Produktionsserver.
