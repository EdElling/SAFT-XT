---
paths:
  - 'app/**'
---

# App

## Sprachen: Leitplanken bis zur Umsetzung von ARCHITECTURE Nr. 36
Vor jeder neuen Funktion mit Sprachen oder übersetzten Texten die Leitplanken in docs/ARCHITECTURE.de.md Nr. 36 (*Folge*) lesen und einhalten; Konzept docs/concept/I18N.md.
- Übersetzbare Werte speichern (umgesetzt E3): `Translations::clean()` prüft nur die Form des Sprachschlüssels; zusammengeführt wird nur in `HasTranslatedAttributes` (Spalten) und `Translations::merge()` (Teilbäume in JSON). Beim Speichern nie auf verfügbare oder aktive Sprachen filtern, sonst gehen Texte fremder Sprachen verloren.
