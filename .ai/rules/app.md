---
paths:
  - 'app/**'
---

# App

## Sprachen: Leitplanken bis zur Umsetzung von ARCHITECTURE Nr. 36
Keine neue Sprachliste im Code, immer App\Support\AppLocale bzw. config/locales.php. Keine Konstanten mit Übersetzungen (['de' => …, 'en' => …]), Texte nach lang/. Kein Objekt über eine Bezeichnung finden (where('label->de', …)), sondern über eine Kennung. Neue übersetzbare Werte als {sprache: text} mit HasTranslatedAttributes bzw. App\Support\Translations, keine Spalte und kein Formularfeld je Sprache. Konzept docs/concept/I18N.md, Issue EdElling/SAFT-XT-planung#78.
