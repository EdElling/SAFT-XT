# Musikschule

## Überblick

Die App **Musikschule** verwaltet den Betrieb einer kleinen Musikschule: Schülerinnen und Schüler mit ihren
Kontaktpersonen, Lehrpersonen, Kurse je Semester, Lektionen mit Präsenzen, Mietinstrumente, Semesterrechnungen mit
Zahlungen sowie Konzerte und Vorspiele. Alle Beträge sind in Franken (CHF).

Sie ist ein Beispiel für eine mittelgrosse Anwendung: 21 Tabellen, entworfen mit dem **KI-App-Designer** und danach
von Hand verfeinert. Die Demo wird aus einer App-Definition installiert – genau wie über **Apps › App installieren**.

| Menü | Tabellen |
|---|---|
| Unterricht | Kurse, Anmeldungen, Lektionen, Präsenzen, Veranstaltungen, Auftritte |
| Personen | Schüler, Kontaktpersonen, Schüler-Kontakte, Lehrpersonen, Unterrichtsfächer der Lehrpersonen |
| Finanzen & Instrumente | Rechnungen, Rechnungspositionen, Zahlungen, Mietinstrumente, Mietverträge |
| Stammdaten | Fächer, Kursarten (mit Semestertarif), Semester, Räume, Ferien |

Die Beispieldaten zeigen ein abgeschlossenes Semester (**HS 2026**) mit Unterricht, Rechnungen und Zahlungen und ein
begonnenes (**FS 2027**) mit den ersten Kursen und Anmeldungen.

## Typische Abläufe

### Kurs anlegen und belegen

1. Unter **Unterricht › Kurse** einen Kurs mit Fach, Kursart, Lehrperson, Raum, Semester, Wochentag und Uhrzeit
   anlegen. Der **Tarif** wird aus der Kursart übernommen und kann beim Kurs angepasst werden.
2. Unter **Anmeldungen** die Teilnehmenden erfassen – Status *aktiv*, *Warteliste* oder *abgemeldet*, bei Bedarf mit
   einem Rabatt in Prozent (z. B. für Geschwister).
3. Beim Kurs zeigen **Anmeldungen**, **freie Plätze** und **Auslastung**, wie voll er ist; gezählt werden nur aktive
   Anmeldungen.

### Lektionen und Präsenzen

Je Unterrichtstermin eine **Lektion** mit Datum, Dauer und Thema erfassen, darunter die **Präsenzen** (anwesend,
entschuldigt, unentschuldigt). Der **Stundensatz** kommt von der Lehrperson; SAFT rechnet **Stunden** und **Honorar**.
Bei der Schülerin oder dem Schüler zeigt die **Präsenzquote**, wie regelmässig sie oder er kommt.

Unter **Stammdaten › Ferien** stehen Schulferien und Feiertage ohne Unterricht (ein einzelner Feiertag: *Von* =
*Bis*). Mit dem Plugin **Musikschule: Planung** erzeugen Sie die Lektionen eines Semesters auf einmal – ohne diese
Tage – und erfassen die Präsenzen einer Lektion auf einer Seite.

### Als Lehrperson arbeiten

Jede Lehrperson hat im Feld **Benutzerkonto** ihren SAFT-Benutzer (Demo: `vorname.nachname@musikschule.example`).
Mit der Rolle **Lehrperson** sieht sie nur ihren eigenen Unterricht: ihre Kurse mit Lektionen, Anmeldungen und
Präsenzen, die Schülerinnen und Schüler dieser Kurse und bei den Lehrpersonen nur sich selbst; dazu die Stammdaten.
Präsenzen kann sie erfassen und ändern, aber nur in ihren eigenen Lektionen. Ist das Plugin **Musikschule: Planung**
installiert, hat sie ab Version 1.8 der App auch den **Stundenplan** und **Präsenz erfassen** – beide mit ihrem
Unterricht und mit ihr bzw. ihrer nächsten Lektion vorgewählt. Rechnungen, Zahlungen, Mietverträge und
Kontaktpersonen sieht sie nicht.

Ausprobieren ohne Passwort: Als Administrator oben rechts im Benutzermenü **Ansicht als Rolle …** wählen, die Rollen
*benutzer* und *Lehrperson* und als **Person** z. B. *Luca Moretti* – SAFT zeigt dann genau, was er sieht.
**Beenden** im gelben Band kehrt zurück. Eine neue Lehrperson bekommt Zugang, indem Sie einen Benutzer mit den Rollen
*benutzer* und *Lehrperson* anlegen und ihn bei der Lehrperson im Feld **Benutzerkonto** eintragen.

### Als Schulleitung arbeiten

Die Rolle **Schulleitung** (Demo: `schulleitung@musikschule.example`) sieht alle Daten der Musikschule. Sie pflegt die
Unterrichtsplanung – Kurse, Lektionen, Lehrpersonen mit ihren Fächern, Räume, Semester, Ferien und Veranstaltungen –
und sieht Rechnungen, Zahlungen und Mietverträge, ohne sie zu ändern. Beantragt die Verwaltung einen
**Zahlungsaufschub**, erhält die Schulleitung die Aufgabe in **Meine Aufgaben** und gibt frei oder lehnt ab.

### Semesterrechnung

1. Unter **Finanzen & Instrumente › Rechnungen** eine Rechnung an die Kontaktperson (bei Minderjährigen) oder an die
   erwachsene Schülerin bzw. den Schüler anlegen, mit Rechnungsdatum, Semester und Fälligkeit, zuerst mit Status
   *Entwurf*. Ein Entwurf hat noch keine Nummer und zählt weder als offen noch als Einnahme. Die **Rechnungsnummer**
   vergibt SAFT beim ersten Speichern mit Status *Versendet* bzw. *Storniert* (Nummernkreis `R-2026-001`, jedes Jahr neu
   nach dem Rechnungsdatum); sie ist danach nicht mehr änderbar, auch wenn der Status zurückgeht. Verworfene Entwürfe
   hinterlassen so keine Lücken.
2. Darunter je Kurs eine **Rechnungsposition** der Art *Kurs* – den **Einzelpreis** übernimmt SAFT aus dem Tarif des
   Kurses, ein Rabatt wird abgezogen. Mietinstrumente als Position der Art *Miete* mit der Anzahl Monate.
3. Eingänge unter **Zahlungen** erfassen; **bezahlt** und **offen** zeigen den Stand. Eine stornierte Rechnung hat
   nichts mehr offen.

Kopiert man eine Rechnung (z. B. fürs nächste Semester), kommen ihre Positionen mit, die Zahlungen nicht. Den Status
im Kopierdialog auf *Entwurf* stellen – sonst bekommt die Kopie sofort eine Nummer.

Vor dem Dokument die Rechnung auf *Versendet* stellen: Erst dann hat sie eine Nummer und einen offenen Betrag für
die QR-Rechnung. Die Rechnung als PDF auf dem Briefpapier erstellen Sie in der Zeile der Rechnung mit **„Dokument erstellen“** (Vorlage
„Semesterrechnung“) – adressiert an die Kontaktperson, sonst an die Schülerin bzw. den Schüler.
Vorgewählt ist **„Im Feld ‚Dokumente‘ ablegen“**: Das PDF kommt schreibgeschützt ins Feld **Dokumente** der Rechnung
(jede Erstellung als neue Fassung). Ablegen braucht das Recht, Rechnungen zu bearbeiten; die Rolle *Musikschule* hat es. **„Per E-Mail senden“** schickt
die Rechnung an die E-Mail-Adresse der Kontaktperson, sonst der Schülerin bzw. des Schülers – dafür braucht die Rolle
zusätzlich *Dokumente: versenden* (bewusst nicht vorgegeben).
Unten auf der Semesterrechnung steht die **QR-Rechnung** (sonst auf einer eigenen Seite) mit dem offenen Betrag und
der Rechnungsnummer als Referenz, zahlbar durch die Kontaktperson bzw. die Schülerin oder den Schüler. Zahlungsempfänger ist
der Absender des Briefpapiers (Demo: Beispiel-IBAN von SIX, falls noch keine IBAN eingetragen ist).

### Rechnungslauf

Der **Rechnungslauf** (ebenfalls unter **Automatisierung › Läufe**, Rolle *Musikschule*) verrechnet ein **Semester**:
Im Startdialog wählen Sie das Semester, das Rechnungsdatum und die Zahlungsfrist. Er nimmt jede Schülerin und jeden
Schüler mit aktiven Anmeldungen dieses Semesters, die noch keine **Rechnung** eingetragen haben, legt eine versendete
Rechnung an – an die Person in **Rechnung an**, sonst an die Schülerin bzw. den Schüler – mit einer Position je
Anmeldung, trägt die Rechnung in den Anmeldungen ein und legt die Semesterrechnung als PDF in ihren **Dokumenten** ab.
Am Ende lädt **„… herunterladen“** auf der Seite des Laufs ein PDF mit allen Rechnungen. Ein zweiter Lauf für dasselbe
Semester verrechnet nur, was seither dazugekommen ist. **„Zurücknehmen“** löscht die Rechnungen samt Positionen und
leert die Rechnung in den Anmeldungen wieder.

### Mahnlauf

Unter **Automatisierung › Läufe** steht der **Mahnlauf** (Rolle *Musikschule*). Er wählt versendete Rechnungen mit
offenem Betrag – auch teilweise bezahlte –, die am **Stichtag** seit mehr als 30 Tagen fällig sind, noch nicht auf
Mahnstufe 3 stehen und in den letzten 30 Tagen nicht gemahnt wurden. In der Vorschau lassen sich einzelne Rechnungen
abwählen; nach dem Bestätigen steigt bei jeder die **Mahnstufe** um 1, **Gemahnt am** wird der Stichtag, und die
**Mahngebühr** (Vorgabe CHF 10) kommt dazu. Vor der dritten Mahnung erhalten Sie eine Mitteilung. Die Mahngebühr ist
nicht im offenen Betrag enthalten; setzen Sie sie bei Bedarf als Rechnungsposition auf die nächste Rechnung.
**„Treffer in der Datenansicht öffnen“** zeigt die eben gemahnten Rechnungen.

### Instrumente vermieten

Unter **Mietinstrumente** jedes Instrument mit Inventarnummer, Zustand und Mietpreis erfassen, unter
**Mietverträge** die Vermietung mit Beginn, Ende, Kaution und Vertrag (PDF).

### Konzerte und Vorspiele

Unter **Veranstaltungen** einen Anlass anlegen und darunter die **Auftritte** mit Stück, Komponist, Instrument und
Reihenfolge – daraus entsteht das Programm.

## Auswertungen

- **Belegung je Kurs** – Anmeldungen, freie Plätze und Auslastung.
- **Einnahmen je Fach und Semester** – Rechnungsbeträge der Kurspositionen.
- **Offene Rechnungen je Kontaktperson** – wer wie viel noch schuldet.
- **Präsenzquote je Schüler** – Präsenzen, davon anwesend, Quote.
- **Unterrichtsstunden und Honorar je Lehrperson** – Grundlage für die Lohnabrechnung.

## Tipps

- Bei der Kontaktperson zeigt **offener Betrag** die Summe ihrer offenen Rechnungen.
- Geschwister teilen sich ihre Kontaktpersonen; das Häkchen **Rechnungsempfänger** bei den Schüler-Kontakten zeigt,
  wer die Rechnung erhält.
- Die Rolle **Musikschule** hat alle Rechte auf diese App – geeignet für die Schulleitung oder das Sekretariat. Die
  Rolle **Lehrperson** sieht nur den eigenen Unterricht (siehe *Als Lehrperson arbeiten*).
- Fragen zur Bedienung beantwortet der **Hilfe-Assistent** (Knopf **?** oben rechts) – auch zu diesem Handbuch.
