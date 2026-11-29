---
paths:
  - 'database/migrations/**'
---

# Migrations

## Sprachen in Migrationen bis Etappe E2 (ARCHITECTURE Nr. 36)
Neue Menüs bekommen ihre Texte weiter in allen verfügbaren Sprachen (config/locales.php), bis E2 (EdElling/SAFT-XT-planung#80) die Systemmenüs auf menus.system_key mit Texten aus lang/ umstellt. Keine neue Suche über where('label->de', …) ausser zum Finden bestehender Systemmenüs, die noch keine Kennung haben. Keine Spalte je Sprache; übersetzbare Werte als JSON {sprache: text}.
