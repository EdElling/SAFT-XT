---
paths:
  - 'database/migrations/**'
---

# Migrations

## Menüs und Sprachen (ARCHITECTURE Nr. 36, umgesetzt E2)
- Ein neues Systemmenü entsteht nur mit `system_key` (eindeutige Kennung mit Punkten, z. B. `admin.operations.work`) und ohne Texte; der Text kommt in `lang/<sprache>/menus.php` unter `system` in **allen** verfügbaren Sprachen (`tests/Unit/SystemMenusTest.php`).
- Gruppen über `where('system_key', …)` finden, nie über `label->de` (Architekturtest 6). Das Elternmenü „Administration“ und seine Untermenüs heissen `admin`, `admin.access`, `admin.database`, `admin.application`, `admin.operations`.
- Alte Migrationen bleiben unverändert (Nr. 16); Migration 109 ist die einzige, die Texte vergleicht (Literale als Konstanten).
- Weitere Leitplanken zu Sprachen: docs/ARCHITECTURE.de.md Nr. 36 (*Folge*), Konzept docs/concept/I18N.md.
