# SAFT XT – Guida all’amministrazione

[Deutsch](ADMIN_GUIDE.de.md) · [English](ADMIN_GUIDE.md) · [Français](ADMIN_GUIDE.fr.md) · **Italiano**

**Stato:** versione 0.1 · **Destinatari:** amministratrici e amministratori in SAFT

**Altre guide:** [Guida utente](USER_GUIDE.it.md) · [Domande frequenti](FAQ.it.md) · [Amministrazione di sistema](SYSADMIN_GUIDE.md)

> **Sulle illustrazioni:** le immagini sono schermate dell’applicazione con i dati dimostrativi.
> I numeri rossi nelle immagini rimandano alle spiegazioni nel testo.

---

## Indice

- [1. Utenti](#1-utenti)
- [2. Ruoli e diritti](#2-ruoli-e-diritti)
- [3. Menu](#3-menu)
- [4. Designer di tabelle](#4-designer-di-tabelle)
- [5. Autenticazione](#5-autenticazione)
- [6. Provider di identità (single sign-on)](#6-provider-di-identità-single-sign-on)
- [7. Impostazioni globali](#7-impostazioni-globali)
- [8. Registro modifiche](#8-registro-modifiche)
- [9. Connessioni ai database](#9-connessioni-ai-database)
- [10. Connettore di tabelle](#10-connettore-di-tabelle)
- [11. Collegamenti tra tabelle](#11-collegamenti-tra-tabelle)
- [12. Attività pianificate](#12-attività-pianificate)
- [13. Funzioni IA](#13-funzioni-ia)
- [14. Plugin](#14-plugin)
- [15. App (applicazioni specialistiche)](#15-app-applicazioni-specialistiche)
- [16. Documenti](#16-documenti)
- [17. Elaborazioni (automazione)](#17-elaborazioni-automazione)
- [18. Regole (automazione)](#18-regole-automazione)
- [19. Processi (automazione)](#19-processi-automazione)
- [Allegato A – Panoramica dei diritti](#allegato-a--panoramica-dei-diritti)

---

Le funzioni seguenti si trovano nel menu sotto **Amministrazione**. Sono visibili solo con i diritti corrispondenti.
Anche qui elenchi e tabelle sono larghi solo quanto le loro colonne (vedere [Guida utente 4.1](USER_GUIDE.it.md#41-la-vista-tabella)).

## 1. Utenti

**Amministrazione → Utenti e accesso → Utenti**

- **Elenco** con nome, e-mail, ruoli, attivo, ultimo accesso. Filtri: attivo, ruolo, **senza ruolo**,
  **collegamento SSO**, utenti eliminati.
- **Creare / modificare:** nome, e-mail, password (obbligatoria alla creazione, tranne in modalità solo SSO), attivo,
  ruoli. Il **ruolo predefinito** (vedere [capitolo 5](#5-autenticazione)) è preselezionato alla creazione.
- **Regola delle password:** le nuove password richiedono almeno 12 caratteri. SAFT rifiuta le password presenti in
  fughe di dati note (verifica senza trasmettere la password). Le password esistenti restano valide finché non vengono
  modificate.
- **Reimpostare i due fattori:** se qualcuno ha perso telefono e codici di recupero, questa azione in alto nel modulo
  elimina l’app di autenticazione configurata. La persona accede poi con la password e configura di nuovo il secondo
  fattore. Configurazione, disattivazione e reimpostazione compaiono nel registro modifiche.
- **Gli utenti inattivi** non possono accedere – né con password né con SSO.
- **Collegamenti SSO:** nell’utente vedete a quali account single sign-on è collegato e potete rimuovere un
  collegamento.
- **Utilizzato in:** la scheda in fondo alla pagina elenca le regole, le elaborazioni e i processi che indicano la
  persona come destinatario sotto [«Persone specifiche»](#modulo-se--e--allora): app, versione, che cosa riceve
  (notifica, e-mail, attività) e se è l’unico destinatario o non riceve più nulla. Le bozze contano, le regole e le
  elaborazioni personali no. Vedete nomi e link solo per le app di cui gestite i processi (elaborazioni e processi anche
  se li monitorate); altrimenti sono indicati l’app e il numero.
- **Avviso prima che una persona venga meno:** se qualcuno è destinatario fisso, SAFT mostra l’avviso **«Destinatario
  fisso»** quando disattivate «Attivo», eliminate l’account o rimuovete la persona da un ruolo dell’app. Se le togliete
  ruoli nel modulo dell’utente, compare come messaggio dopo il salvataggio. Nomina le automazioni interessate e dice se
  non resterà alcun destinatario. Non blocca nulla e i record si possono ancora salvare: senza destinatario i
  messaggi e le e-mail non vengono inviati e i compiti vanno a chi gestisce i processi (vedere
  [capitolo 18](#modulo-se--e--allora)). Indicate prima qualcun altro.
- **Cronologia delle modifiche:** ogni modifica all’utente è ricostruibile in fondo alla pagina.
- **Lingua:** ogni utente sceglie da sé la propria lingua con l’icona della lingua; viene salvata nel suo account e
  vale anche per le e-mail a lui inviate, ad esempio per reimpostare la password.
- **Gli utenti eliminati** si possono mostrare tramite il filtro, ripristinare o eliminare definitivamente. Le loro
  voci nel registro modifiche restano conservate (vedere [capitolo 8](#8-registro-modifiche)).
- **Inattivo, eliminato o eliminato definitivamente?**

  | | Inattivo | Eliminato (cestino) | Eliminato definitivamente |
  |---|---|---|---|
  | Accesso | bloccato | bloccato | – |
  | Nell’elenco | visibile | solo tramite il filtro «Record eliminati» | non esiste più |
  | Annullare | interruttore «Attivo» | «Ripristina» | impossibile |
  | Nome nel registro modifiche | sì | sì, contrassegnato come «eliminato» | no, solo il numero utente |
  | Nuovo accesso SSO | respinto | respinto («Il vostro account utente è stato rimosso») | può creare un **nuovo** account |
  | Regole ed elaborazioni personali | in pausa | in pausa; dopo «Ripristina» valgono di nuovo | eliminate insieme all’account |

  «Inattivo» è adatto ai blocchi temporanei. Un account eliminato resta volutamente bloccato: altrimenti una persona
  che esiste ancora presso il provider di identità riceverebbe subito un nuovo account al successivo accesso grazie
  al provisioning automatico. **Elimina definitivamente** (azione di riga per gli account eliminati, anche come azione
  multipla) è pensato per le cancellazioni richieste dalla protezione dei dati – oppure quando una persona deve
  ricevere volutamente un nuovo account tramite SSO.

  Se la persona ha [regole](#regole-personali) o [elaborazioni](#17-elaborazioni-automazione) personali, le finestre per
  eliminare, ripristinare ed eliminare definitivamente ne indicano il numero, ma né i nomi né il contenuto. Un’istanza in
  corso si ferma finché l’account è inattivo o eliminato; in seguito la persona la riprende da sé, se non è scaduta.
  Con l’eliminazione definitiva SAFT annulla le istanze aperte ed elimina anche le pianificazioni; le richieste aperte
  «per tutti» decadono. Le copie per tutti nate da una richiesta restano, così come il protocollo delle istanze.

Regole di protezione: nessuno può eliminare o disattivare sé stesso. Gli account super-admin possono essere modificati
solo da super-admin, e agli altri utenti il ruolo `super-admin` non viene nemmeno proposto. La
selezione dei ruoli propone solo i ruoli che potete assegnare (diritto «Ruoli: assegnare», per i profili tramite un
profilo), suddivisi in **Profili** e **Ruoli** (con l’app tra parentesi, ad es. «lagerist (Lager)»); gli altri ruoli della persona sono elencati sotto come «Altri ruoli (modificabili solo dall’amministrazione
centrale)» e vengono mantenuti al salvataggio.

## 2. Ruoli e diritti

**Amministrazione → Utenti e accesso → Ruoli**

![Ruoli e diritti sui dati](images/it/07-roles-data-permissions.png)

Un ruolo raggruppa diritti. Gli utenti ricevono diritti esclusivamente tramite ruoli.

Ruoli e profili hanno ciascuno una propria voce sotto *Amministrazione › Utenti e accesso*: **Ruoli** (ruoli di un’app)
e **Profili** (ruoli senza app, vedi sotto). In modifica di un ruolo, il **nome** e l’**app** stanno in alto, i diritti
sotto in schede: **Autorizzazioni**,
**Diritti sulle tabelle**, **Diritti sulle righe**, **Tabelle condivise di altre app** e **Voci di menu**, se
necessario come ultima scheda **Diritti al di fuori di questa app** (con un segno di avvertimento). Le schede senza contenuto mancano; i profili
non hanno la scelta dell’app e hanno solo «Autorizzazioni».

- **Autorizzazioni** – diritti sulle funzioni dell’applicazione, ad es. «Utenti: modificare», «Designer di tabelle:
  visualizzare» o i **widget della dashboard**.
  La scheda li mostra in due gruppi, ciascuno con il proprio campo di ricerca: i **diritti generali** esistono in ogni
  app (ad es. «Report: visualizzare», «E-mail: inviare»); i **diritti di questa app** esistono solo in questa app:
  «Avviare l’elaborazione», «Esegui regola» e «Avviare il processo» per definizione, «Avviare il gruppo» per [gruppo](#diritti-di-avvio-e-chi-può-cosa) e i diritti dei plugin dell’app.
- **Diritti sulle tabelle** (diritti sui dati) – una matrice con tutte le tabelle del Designer di tabelle e le colonne **Visualizzare,
  Creare, Modificare, Eliminare, Esportare, Importare**. Le nuove tabelle vi compaiono automaticamente.
  **Importare** ha effetto solo insieme a **Creare** e se l’importazione è consentita per la tabella. **Esportare** ha effetto
  solo se l’esportazione è consentita per la tabella (vedere [capitolo 4](#4-designer-di-tabelle)) e il ruolo può
  anche visualizzare la tabella. Le tabelle esterne collegate (vedere [capitolo 10](#10-connettore-di-tabelle))
  offrono **Creare, Modificare** ed **Eliminare** solo se ciò è abilitato per la tabella; altrimenti compare «–».
  La matrice ha le schede **Tabelle proprie** (suddivise per gruppo di menu, nome tecnico discretamente accanto) e
  **Tabelle collegate** (per connessione al database). **Tutti** in una riga assegna tutti i diritti della tabella,
  la casella sopra una colonna («intera colonna») assegna il diritto per tutte le tabelle visibili. Il **campo di
  ricerca** filtra le righe per etichetta o nome tecnico.

- **Voci di menu** – tutte le voci di menu dell’app con una propria destinazione, ad es. «Dati › Clienti», un modello
  di dati o un report, anche al livello superiore. Senza segno di spunta
  il ruolo non vede la voce nel menu. Le nuove voci e i nuovi ruoli sono spuntati, quindi visibili. Si tratta solo di
  visualizzazione: se la tabella può essere mostrata lo decidono i diritti sui dati. Una voce nascosta resta
  raggiungibile tramite link, la vista master-detail e l’anteprima. Con più ruoli basta, per le tabelle di dati, un ruolo con diritto di lettura che mostri la voce, per le altre voci un
  ruolo dell’app; `super-admin` vede sempre tutte le voci.
- **Diritti sulle righe** (B-020) – la scheda «Solo i record per cui vale …» con una riga per ogni tabella che ha un
  diritto nella scheda Diritti sulle tabelle (una spunta lì fa comparire subito la riga). Una **condizione** nel linguaggio delle formule limita i record che il ruolo
  vede – elenco, tabelle di dettaglio, esportazione, report e documenti; vuoto significa tutti. Esempi:
  `responsabile = user()` (la persona connessa nel campo utente *Responsabile*), `stato = 'aperto'`,
  `corso.docente.utente = user()` (percorso tramite relazioni), `exists(iscrizioni, partecipante = user())` (esiste un
  record figlio). Sono ammessi campi di selezione, testo, numerazione, numero, data, sì/no, relazione e
  utente nonché le colonne di sistema, i confronti `=`, `<>`, `<`, `<=`, `>`, `>=`, `and`, `or`, parentesi,
  `isblank(campo)`, `user()`, `me()`, `has_role()`, `exists()` e `master()`; nessun testo su più righe. Il **testo** (testo su una riga e
  numerazione) si confronta solo con `=` e `<>`, senza distinguere maiuscole e minuscole, altrimenti esattamente:
  `tipo_corso.denominazione = 'individuale 45'` trova «Individuale 45», ma non «Individuale45» né «Individuale 45»
  seguito da uno spazio; gli accenti contano (é non è e). Sotto una condizione con testo compare l’avviso che i
  confronti di testo non usano indici, e «Nessun record in … ha … – verificare la grafia» quando un valore al
  momento non compare da nessuna parte (solo un avviso; il salvataggio resta possibile). **Editor** sopra l’immissione apre l’editor di formule
  (come per i campi calcolati): i suoi elementi inseriscono con un clic campi, percorsi tramite relazioni, colonne di
  sistema, tabelle figlie, confronti e le funzioni dei diritti sulle righe, e il controllo sotto mostra la condizione a
  parole; la **scelta rapida «come la tabella master»** scrive `master(relazione)`: una tabella di dettaglio (ad es. *Lezioni*) riprende così la restrizione della sua
  tabella master (*Corsi*) – una modifica lì vale per tutte. La condizione viene verificata durante la digitazione
  (errori con posizione), il **riepilogo a parole** sopra l’immissione dice cosa significa («Solo Corsi in cui
  ‹Responsabile› è la persona connessa.»). Il **conteggio di prova** indica per una persona a scelta (membro del
  ruolo, altrimenti una persona attiva dell’app) quanti record sarebbero visibili («Per Anna Muster sarebbero visibili
  12 record su 340 in ‹Corsi›.»). Compaiono avvisi per campi senza indice (un indice accelera la query; «Ordinabile»
  nel Designer di tabelle ne crea uno) e se il ruolo ha anche *Registro modifiche: visualizzare* (il registro mostra
  tutte le voci). Una persona con più ruoli vede ciò che vede uno di essi; un ruolo con il diritto e senza condizione
  vede tutto. La condizione ha effetto solo con il diritto *Visualizzare* sulla tabella. Un campo usato in una
  condizione non si può rimuovere, disattivare o cambiare di tipo; rinominarlo è libero. Volutamente non limitato: le
  somme nel record master contano anche i record figli invisibili, «valore già assegnato» e il blocco di eliminazione
  vedono tutti i record, l’etichetta di un record collegato invisibile viene mostrata (senza link), le tabelle
  condivise sono lette da altre app senza queste condizioni, e il registro modifiche mostra tutto con
  `activity_log.view`. **Scrittura:** modificare, eliminare e
  ripristinare dal cestino funzionano solo per i record che il ruolo vede; un record nuovo o modificato deve
  continuare a soddisfare la condizione («Non puoi creare questo record così», «Dopo questa modifica non potresti più
  modificare il record»). Nessuno sposta così un record fuori dalla propria vista; i passaggi (ad es. a un’altra
  regione) li fa un ruolo senza condizione. Un collegamento modificato deve puntare a un record visibile. Questo vale
  anche per l’importazione (il messaggio indica la riga, tutta l’importazione viene annullata), la modifica multipla
  (il controllo segnala i record interessati), l’annullamento (i record interessati restano e vengono segnalati), la
  copia, i documenti e i plugin. Con più ruoli contano per modificare solo i ruoli con il diritto *Modificare*, per
  eliminare solo quelli con *Eliminare*: chi vede tutti i clienti tramite un ruolo ma può modificare solo tramite un
  altro ruolo con condizione modifica solo i clienti di questa condizione. SAFT aggiorna le somme nel record master
  indipendentemente.

  **Modificare ed eliminare solo se …** – Se il ruolo ha *Creare*, *Modificare* o *Eliminare* sulla tabella, sotto la
  prima compare una seconda condizione. Vale in aggiunta alla prima per creare, modificare, eliminare e ripristinare;
  vuoto significa tutti i record visibili. Esempio per *Corsi*: sopra `docente.utente = user()`, sotto
  `tipo_corso.denominazione = 'Individuale 45'` – il docente vede tutti i propri corsi, ma modifica ed elimina solo i
  corsi individuali. Il riepilogo nomina entrambe («Modificare ed eliminare solo se …»), il conteggio di prova aggiunge
  «Di cui modificabili: …». Ognuna delle due condizioni ha il proprio **Editor**. Nell’elenco, nei dettagli, nella
  tabella di dettaglio e nel cestino **Modifica**, **Elimina** e **Ripristina** compaiono solo sui record che la
  persona può modificare o eliminare (una query per pagina); con più ruoli valgono per ruolo la prima e la seconda
  condizione insieme, e basta un ruolo con il diritto.

  **Tabelle di persone e ruoli** (B-020 Z4) – Le caratteristiche di una persona, come regione, reparto o filiale, si
  gestiscono come normali campi dell’app, p. es. in una tabella *Collaboratori* con un campo utente *Utente*. La
  condizione le legge con **`me('tabella')`**, il proprio record della persona connessa:
  `regione = me('collaboratori').regione` mostra i clienti della propria regione, `assistenza = me('collaboratori')` i
  clienti la cui relazione *Assistenza* indica il proprio record. Dopo `me()` segue al massimo un campo dello stesso
  tipo (relazioni verso la stessa tabella), confrontato solo con `=` e `<>`. La tabella appartiene alla stessa app; se
  ha più campi utente, indicare il campo come secondo valore: `me('collaboratori', 'utente')`. Se la persona non ha un
  proprio record (o se è nel cestino) o il valore è vuoto, questa condizione non mostra nulla; se ne ha più di uno, ne
  basta uno. SAFT legge il proprio record una volta per richiesta, anche se il ruolo non può vedere la tabella
  *Collaboratori* stessa. **`has_role('Nome')`** è vero se la persona ha quel ruolo dell’app, p. es.
  `has_role('Direzione') or responsabile = user()`; rinominare il ruolo è libero, un ruolo eliminato rende la
  condizione non valida (il ruolo allora non vede nulla). Nell’editor il gruppo **«Proprio record»** offre i campi di
  ogni tabella con un campo utente (il record stesso solo se la tabella ha una relazione verso di essa), il gruppo
  **«Ruoli dell’app»** i ruoli. Riepilogo e contatore di prova calcolano entrambi per la persona scelta. I campi usati
  da `me()` non si possono rimuovere, come gli altri.

**Salva** sotto le schede salva tutte le schede insieme; ogni scheda modifica solo i propri diritti. La scheda scelta
resta aperta dopo il salvataggio e figura nell’indirizzo (ad es. `…/edit?tab=data-rights`), così un link o il
ricaricamento della pagina la riapre. Se un dato è errato, si apre la scheda con l’errore; nome e app stanno sopra le
schede.

I diritti modificati valgono subito, anche per gli utenti già connessi. Chi ha perso un diritto riceve «Accesso
negato» al clic successivo; il menu è aggiornato dopo aver ricaricato la pagina.

**Ruoli particolari:**

| Ruolo | Significato |
|---|---|
| `super-admin` | Ha **tutti** i diritti, anche per le funzioni future. Non può essere né eliminato né rinominato e non viene mai assegnato automaticamente tramite SSO. |
| `benutzer` | Ruolo predefinito per i nuovi utenti, senza diritti di amministrazione; vede la dashboard con i widget personali. Un profilo (senza app); finché è impostato come ruolo predefinito, non può essere eliminato. |

**Visualizza come ruolo (verificare i diritti):** i super-admin scelgono nel menu utente in alto a destra
**«Visualizza come ruolo …»** e uno o più ruoli – così come li ha una persona (è preselezionato il ruolo predefinito,
di solito si aggiunge un ruolo specialistico). La scelta ha due blocchi: **Profili** e **Ruoli**, questi ultimi con l’app
tra parentesi e ordinati per app e nome. Vedono poi SAFT esclusivamente con quei diritti – menu, pagine, diritti
sui dati, report e widget –, come un’altra persona con esattamente quei ruoli: i propri report non contano come
propri. Una banda gialla in alto indica il ruolo; **Termina** nella banda ripristina i propri diritti (anche l’uscita
termina la vista). Il database resta invariato, inizio e fine figurano nel registro modifiche. Attenzione: ciò che il
ruolo può fare viene davvero salvato durante la vista – con voi come autore.

**Visualizza come ruolo e persona:** se un ruolo contiene condizioni con `user()`, sotto *Visualizza come ruolo*
nessuno è «la persona connessa» e quei record mancano. Perciò nella pagina si può scegliere in più una **persona**:
nelle condizioni vale come persona connessa, i diritti restano quelli dei ruoli scelti. La banda nomina entrambi
(«Visualizzazione come ruolo «Docente», come Anna Muster»), così anche il registro. I lavori avviati durante la vista
(esportazione, documenti, modifica multipla) vengono eseguiti in background con gli stessi ruoli e la stessa persona.
Se non è scelta alcuna persona e la restrizione di una tabella dipende da `user()` o `me()` – direttamente, in `exists()` o
tramite `master()` –, l’indicazione «Vista limitata» aggiunge una frase gialla: «Senza una persona scelta, «persona
connessa» è vuota». La lista vuota non è quindi un errore; **Termina** nella banda e riavviare la vista con una persona.

**App e copia** (B-107): ogni ruolo appartiene a un’[app](#15-app-applicazioni-specialistiche); il modulo mostra
diritti sui dati, voci di menu e diritti dei plugin solo per quell’app (i diritti generali di SAFT sempre); l’app è
obbligatoria. Se il ruolo ha ancora diritti
**al di fuori** della sua app – su tabelle o plugin di altre app, ad es. dopo un cambio di app o da prima delle app, o
su tabelle eliminate –, compaiono nell’ultima scheda **«Diritti al di fuori di questa app»**: le tabelle come
matrice raggruppata per app, solo con i diritti esistenti (spuntati), i diritti dei plugin e le tabelle eliminate come
elenco. Lì si possono solo rimuovere (togliere la spunta, salvare), non aggiungere. Se cambiate l’app di un ruolo, tutti
i diritti restano finché non li togliete lì. I diritti di lettura sulle **tabelle condivise di altre app** (interfacce,
[capitolo 15](#15-app-applicazioni-specialistiche)) si assegnano nella scheda «Tabelle condivise di altre app» – solo
*Visualizzare*, per aprire la tabella altrui; tutti vedono i campi condivisi nei collegamenti anche senza questo
diritto.

**Profili** (B-186, B-220): un profilo è un ruolo senza app. Vale in tutte le app e contiene solo diritti comuni (ad es.
dashboard, widget, guida) e diritti di sistema – per esempio più profili accanto a *benutzer* per diversi gruppi di
persone. I diritti sulle tabelle, i diritti sulle righe e le voci di menu si assegnano tramite i ruoli delle app. I
profili hanno un proprio elenco (*Utenti e accesso › Profili*) con un modulo senza scelta dell’app; l’elenco *Ruoli*
mostra solo ruoli con app. Solo le persone con i diritti «Ruoli» tramite un profilo (amministrazione centrale) vedono e
modificano i profili. Ruolo e profilo cambiano solo esplicitamente: **Copia come profilo** (in modifica di un ruolo)
crea un nuovo profilo con i diritti comuni del ruolo – senza diritti sulle tabelle, diritti sulle righe, voci di menu
nascoste e membri; il ruolo resta invariato. **Converti in ruolo di un’app** (in modifica di un profilo) rende il
profilo un ruolo dell’app scelta; la finestra di dialogo nomina i diritti di sistema che vengono rimossi. Le persone
mantengono il ruolo, ma in seguito ne hanno i diritti solo in quell’app. I vecchi link a un profilo sotto *Ruoli* (anche
l’ex voce «Sistema» dell’elenco dei ruoli) portano alla pagina del profilo. *super-admin* e *benutzer* sono profili;
sono protetti solo *super-admin* e il ruolo predefinito impostato ([capitolo 5](#5-autenticazione)), e ogni profilo o
ruolo può essere scelto come ruolo predefinito. Le scelte del ruolo predefinito, dell’associazione SSO e del modulo
utente sono suddivise in **Profili** e **Ruoli**; i ruoli portano l’app tra parentesi, ad es. «lagerist (Lager)».
**Copia** (nell’elenco e in
modifica) crea un nuovo ruolo con nome e app di destinazione – con gli stessi diritti (diritti sui dati e condizioni a
livello di riga solo per le tabelle dell’app di destinazione) e le voci di menu nascoste, senza membri; la copia di un
profilo resta un profilo, ad es. come copia di *benutzer*.

**I diritti finiscono all’app** (B-187): i diritti appartengono a tre classi. I **diritti di app** – Table-Designer,
Table-Connector, menu, ruoli, report, collegamenti tra tabelle, documenti, attività pianificate, lavori, «App:
visualizzare/gestire/esportare/aggiornare/salvare», diritti sulle tabelle e diritti dei plugin – in un ruolo con app
valgono solo per le voci di quell’app: un ruolo dell’app *Lager* con «Table-Designer: modificare» modifica solo le
tabelle di *Lager*. Tabelle, menu, collegamenti, attività e lavori di altre app mancano negli elenchi, il loro indirizzo
segnala «Non trovato», e la scelta dell’app sopra gli elenchi e nei moduli offre solo le proprie app. Lo stesso diritto
in un **profilo** vale in tutte le app e per le voci senza app (menu di sistema, attività di sistema, lavori senza app)
– è l’amministrazione centrale. I **diritti di sistema** – utenti, identity provider, impostazioni, connessioni al
database, plugin, «App: installare» e «Assistente IA: Progettista di app», registro di sistema e registro modifiche, i widget su
accessi, utenti, ultime modifiche e attività – si assegnano tramite un profilo. I **diritti personali** (widget
personali, assistente della guida) valgono per la persona. Un ruolo di un’app disattivata non dà diritti di app.
Collegare tabelle richiede inoltre «Connessioni al database: visualizzare» tramite un profilo. Con l’aggiornamento alla
0.15 i diritti di sistema dei ruoli con app passano in un nuovo profilo *<ruolo>-system* con gli stessi membri e le
stesse associazioni SSO; per le persone non cambia nulla. Se ci sono più app, gli altri diritti di amministrazione di un
ruolo valgono poi solo nella sua app (nota nel registro di sistema); chi ha bisogno della portata precedente crea un
profilo con **Copia come profilo**.

**Gestire i ruoli di un’app** (B-187 A2): anche i diritti «Ruoli» finiscono all’app. Chi li ha tramite un ruolo
dell’app *Lager* vede nell’elenco solo i ruoli di *Lager* e crea, copia ed elimina ruoli solo lì; profili (anche la voce
di menu «Profili») e ruoli di altre app mancano, la scelta dell’app nel modulo offre solo le proprie app; «Copia come
profilo» e «Converti in ruolo di un’app» sono riservati all’amministrazione centrale. Si possono assegnare diritti di app e personali, diritti dei plugin dell’app, diritti sulle tabelle
e sulle righe delle tabelle dell’app e «Visualizzare» sulle tabelle condivise di altre app – anche al proprio ruolo: il
limite è l’app, non il singolo diritto. Chi vuole proteggere dati dall’amministrazione di un’app non assegna i diritti
«Ruoli». I **diritti di sistema** non sono offerti in «Autorizzazioni» per un ruolo con app, nemmeno
all’amministrazione centrale. Se si converte un profilo con diritti di sistema in un ruolo, la finestra di dialogo
nomina i diritti di sistema rimossi (al contrario, «Copia come profilo» non riprende diritti sulle tabelle, diritti
sulle righe e voci di menu nascoste); se un ruolo più vecchio ha ancora diritti di sistema, una nota gialla li nomina e
il salvataggio li rimuove. La copia riprende solo i diritti che appartengono all’app di destinazione.
Restano protetti *super-admin* (non modificabile) e il ruolo predefinito dei nuovi utenti: non eliminabile e
modificabile solo con i diritti «Ruoli» tramite un profilo, perché ogni nuovo account lo riceve.

**Membri di un ruolo** (B-187 A3): chi può dare alle persone ruoli dell’app lo stabilisce un diritto proprio **«Ruoli:
assegnare»**, distinto da «Ruoli: modificare» – chi assegna non deve poter cambiare diritti, e viceversa; per aprire i
ruoli serve inoltre «Ruoli: visualizzare». La scheda **Membri** sotto un ruolo con app mostra le sue persone con nome ed
e-mail. **Aggiungi persona** cerca tra tutte le persone attive per nome o e-mail, **Rimuovi** toglie il ruolo; chi
rimuove sé stesso riceve un avviso apposito, perché poi solo l’amministrazione centrale può annullarlo. Assegnazione e
rimozione figurano nel registro delle modifiche della persona con l’autore. Con «Ruoli: assegnare» in un ruolo
dell’app *Magazzino* assegnate solo ruoli di *Magazzino* – mai profili, mai *super-admin*, mai ruoli di altre app; gli
account super-admin li modifica solo un super-admin. Chi può vedere il ruolo ma non modificarlo lo apre con
**Visualizza** e lì gestisce i membri. Se un provider di identità con sincronizzazione dei ruoli assegna il ruolo in base
ai gruppi, un avviso giallo lo segnala: il prossimo accesso della persona riallinea il ruolo ai gruppi. Creare, bloccare
ed eliminare account, password, collegamenti SSO e associazioni SSO restano all’amministrazione centrale; le nuove
persone ricevono il ruolo predefinito, il ruolo dell’app lo assegnate in seguito. Con l’aggiornamento a 0.15 ogni profilo
con «Utenti: modificare» riceve anche «Ruoli: assegnare».

**Persone dell’app:** il pulsante **Persone dell’app** sopra l’elenco dei ruoli mostra chi ha quale ruolo di un’app
(nome, e-mail, ruoli dell’app, attivo) – per gli amministratori di app al posto dell’elenco utenti, solo per le app in
cui hanno «Ruoli: visualizzare». Le modifiche si fanno nella scheda «Membri» del ruolo.

## 3. Menu

**Amministrazione → Applicazione → Menu**

Il menu a sinistra si gestisce qui. Ogni voce ha un **tipo**:

| Tipo | Utilizzo |
|---|---|
| **Gruppo** | titolo per le voci subordinate (ad es. «Dati») |
| **Pagina interna** | una pagina dell’applicazione (ad es. dashboard, utenti) |
| **URL esterno** | un link verso l’esterno; si apre in una nuova scheda |
| **Tabella di dati** | una tabella del Designer di tabelle con una propria scelta di colonne |
| **Modello dati** | vista grafica delle tabelle di dati di questo gruppo e dei loro collegamenti (vedere sotto) |
| **Report** | un report condiviso (vedere [Guida utente 4.9](USER_GUIDE.it.md#49-report)); compare solo per le persone che possono eseguirlo con i loro diritti sui dati |

![Voce di menu Tabella di dati](images/it/08-menu-data-table.png)

**Voce di menu di tipo «Tabella di dati»** (1):

- Scegliete la **tabella di dati** – vengono proposte solo le tabelle attive del Designer di tabelle.
- Scegliete le **altre colonne visualizzate** (2). I **campi obbligatori** vengono sempre mostrati e per questo non
  sono selezionabili.
- Il diritto di lettura necessario viene impostato automaticamente: la voce è visibile solo agli utenti che possono
  visualizzare la tabella.
- Per la stessa tabella si possono creare **più voci** con colonne diverse.
- Se in seguito cambiate il tipo, il diritto di lettura impostato automaticamente viene rimosso.
- Per singoli ruoli la voce si può nascondere senza revocare il diritto di lettura (Ruoli → Voci di menu, vedere
  [capitolo 2](#2-ruoli-e-diritti)).

**Modulo proprio di una vista:** con l’interruttore **Modulo proprio**, il modulo di questa voce mostra solo i campi
scelti, alcuni in **sola lettura**. È una **vista, non un’autorizzazione**.

- **Campi nel modulo:** preimpostati con i campi del modulo del designer di tabelle. I **campi obbligatori** sono
  sempre nel modulo. Un campo creato in seguito entra nel modulo solo quando lo selezionate qui.
- **Di cui in sola lettura:** mostrati ma bloccati (lucchetto con l’indicazione «In sola lettura in questa vista»).
  Un campo obbligatorio che SAFT non compila da sé va inserito alla creazione e poi resta fisso. I campi calcolati e
  le serie di numeri sono comunque in sola lettura e non sono proposti.
- **Anche al salvataggio:** SAFT rifiuta una modifica a un campo non mostrato o in sola lettura in questa vista («Non
  modificabile nella vista …»), anche se non passa dal modulo. Ciò che SAFT imposta da sé (valori predefiniti,
  riprese, numeri, formule, regole, plugin) resta consentito. **Copiare** riprende solo i campi modificabili, **Annulla** nella cronologia ripristina solo
  quelli. Il
  **pulsante di una regola** non è limitato.
- **Chi riceve quale vista:** le voci che una persona vede dipendono dal diritto di lettura e da «nascondere voci di
  menu» dei suoi ruoli. Una vista vale solo per chi vede la sua voce – anche se l’indirizzo contiene `?view=` di
  un’altra vista. Se qualcuno apre la tabella senza vista (link dalla campanella, indirizzo accorciato): la persona
  vede una voce senza modulo proprio → il modulo completo; vede solo voci con modulo proprio → i loro campi insieme;
  non vede alcuna voce → tutto in sola lettura. I **super-amministratori** e chi gestisce la tabella nel designer di
  tabelle hanno sempre il modulo completo.
- **Modifica multipla e importazione nella vista:** «Modifica …» propone solo i campi che la vista mostra come
  modificabili; una modifica multipla che ha impostato un altro campo non vi si può annullare. Il modello di
  importazione contiene solo i campi da inserire alla creazione; le colonne di altri campi in un file sono indicate
  come «ignorate» e restano vuote. Se nella vista tutto è in sola lettura, mancano entrambi. Le tabelle di dettaglio
  sottostanti mostrano il proprio modulo.

**Limiti di una vista:**

- **Nessuna protezione in lettura:** chi può leggere la tabella vede comunque tutti i campi nell’esportazione, nei
  report, nei modelli di documento, nella cronologia e nell’assistente.
- I **dati riservati** (p. es. lo stipendio) vanno quindi in una propria **tabella di dettaglio 1:1** con un proprio
  diritto di tabella: create una tabella «Stipendio» con un campo di collegamento obbligatorio e univoco verso
  «Collaboratori», date `data.stipendio.*` solo alle risorse umane e limitate ulteriormente con i diritti per riga se
  necessario (scheda «Diritti per riga» del ruolo, [capitolo 2](#2-ruoli-e-diritti)). Gli altri ruoli non vedono affatto la tabella.

**Voce di menu di tipo «Modello dati»:** la pagina mostra le tabelle di dati del gruppo in cui si trova la voce –
compresi tutti i sottogruppi – come diagramma con i loro collegamenti. Se la voce si trova al livello superiore, compaiono tutte le tabelle di dati della sua app (senza app: tutte). La pagina è generica: lo stesso tipo si può inserire in più gruppi e, se una voce
viene spostata, mostra automaticamente il nuovo gruppo. Vale quanto segue:

- Vengono mostrate le tabelle con una voce di menu di tipo «Tabella di dati» nel gruppo, e solo quelle che l’utente
  può vedere (diritto di lettura, non nascoste per i suoi ruoli, attive). Le tabelle senza voce di menu mancano.
- Se un utente non vede **nessuna tabella** nel gruppo, la voce «Modello dati» non compare nel suo menu. Se così il
  gruppo restasse vuoto, viene nascosto anche quello.
- Le tabelle collegate **fuori dal gruppo** compaiono come nodi periferici con cornice tratteggiata, solo con il
  nome. I collegamenti a tabelle senza diritto di lettura scompaiono del tutto.
- **Linee:** continue se il collegamento è configurato nel Designer di tabelle come tabella di dettaglio, altrimenti
  tratteggiate. Le estremità mostrano la cardinalità: molti record rimandano a esattamente uno (campo obbligatorio)
  oppure a nessuno o a un record principale.
- **«Mostra campi»** passa senza ricaricare tra la panoramica con i nomi delle tabelle e la vista con tutti i campi
  attivi (tipo, nome tecnico, PK/FK/UK, etichetta, `*` = campo obbligatorio). Il browser ricorda la scelta.
- Le tabelle collegate dal Connettore di tabelle hanno una cornice arancione e indicano la loro connessione.
- **Zoom e schermo intero:** I pulsanti in alto a destra del diagramma lo riducono e lo ingrandiscono; un clic sulla
  percentuale ripristina 100 %, «Adatta alla vista» mostra l’intero diagramma. Ctrl + rotellina sopra il diagramma
  ingrandisce attorno al puntatore, trascinare con il mouse lo sposta. «Schermo intero» mostra diagramma e legenda su
  tutto lo schermo (uscire con la croce o Esc). Il browser ricorda il livello di zoom di ogni vista.
- Come ogni voce, anche questa si può limitare con un **diritto**. Il diagramma si adatta allo schema di colori
  (chiaro/scuro); i diagrammi larghi si possono spostare lateralmente.

**Etichetta per lingua:** l’etichetta ha una scheda per ogni lingua attiva (ad es. **Deutsch**, **English**,
**Français**, **Italiano**); nella lingua predefinita è obbligatoria. Se un campo resta vuoto, in quella lingua compare
l’etichetta della lingua predefinita; lo ricorda un testo grigio nel campo vuoto («Lasciare vuoto per usare Deutsch.»).
Le voci che il Designer di tabelle crea per una tabella riprendono il suo nome visualizzato in tutte le lingue e lo
seguono a ogni modifica.

**Menu di sistema:** le voci fornite (dashboard, documentazione, report, l’amministrazione con i suoi sottomenu e
pagine e, per ogni app, il gruppo «Dati», il «Modello dati» e il sottogruppo «Report») portano un **identificativo**
(ad es. `admin.access.users`); SAFT fornisce i loro testi in tutte le lingue, anche in quelle aggiunte in seguito. Nel
modulo questi campi sono quindi vuoti, il testo fornito compare in grigio come segnaposto («Utenti (fornito)») e sotto
il campo è indicato l’identificativo. Una **denominazione propria** sostituisce il testo fornito solo nella lingua in
cui la inserite; le altre lingue continuano a mostrare il testo fornito. Svuotando il campo vale di nuovo il testo
fornito. La ricerca nella gestione dei menu e la ricerca globale trovano i menu di sistema anche senza denominazione
propria, in ogni lingua attiva. L’identificativo non si può modificare; ripetere l’installazione di base (`php artisan
db:seed --class=MenuSeeder`) ripristina le denominazioni proprie dei menu di sistema. Nell’esportazione di un’app
identificativo e testi viaggiano insieme; un’installazione più vecchia mostra i testi, una attuale riconosce il gruppo
dall’identificativo e riprende solo le denominazioni che differiscono dal testo fornito. Con l’**aggiornamento** un
pacchetto aggiunge l’identificativo anche a un gruppo già installato (riga «menu di sistema – → Report»); solo allora il
comando *Creare una voce di menu* senza gruppo trova il sottomenu «Report».

**Icone:** il pulsante a destra nel campo **Icona** apre una finestra di selezione con tutte le icone disponibili,
suddivise per stile nelle schede **Contorno**, **Pieno**, **Mini** e **Micro**. Il campo di ricerca filtra subito (ad
es. «user»), il numero sulla scheda indica i risultati per stile; un clic riprende il nome nel campo. L’icona attuale
è evidenziata e compare a sinistra nel campo come anteprima. Potete anche inserire il nome a mano, ad es.
`heroicon-o-users`; il modulo accetta solo icone note. La stessa finestra esiste per l’icona della tabella nel
Designer di tabelle. Una voce con sottovoci che non ha un’icona valida riceve il simbolo di una cartella.

**Altre regole:** un menu ha al massimo tre livelli: gruppo (intestazione), voce e sottovoce. Una voce con sottovoci è
un **sottomenu** e compare con una freccia **›**; un clic apre la sua prima pagina e lo espande. Così sono strutturate
l’amministrazione (*Utenti e accesso*, *Database*, *Applicazione*, *Esercizio*) e la demo magazzino (*Gestione del
magazzino*, *Dati di base*, *Report*); le voci si ordinano con il trascinamento. Eliminando una voce
vengono eliminate anche le sue sottovoci.

> I **dettagli** (master-detail) non si impostano nel menu, ma nel Designer di tabelle.

**App:** voci e gruppi di primo livello appartengono a un’[app](#15-app-applicazioni-specialistiche) o – senza
app – al sistema; le voci di un gruppo ne riprendono l’app. Per le voci di dati il modulo offre solo tabelle di
quell’app.

## 4. Designer di tabelle

**Amministrazione → Database → Designer di tabelle**

Qui create tabelle proprie – senza programmazione.

![Designer di tabelle](images/it/09-table-designer.png)

**Multilingue:** nome visualizzato e descrizione di una tabella, l’etichetta di ogni campo e la visualizzazione dei
valori di selezione hanno una scheda per lingua (Deutsch, English, Français, Italiano); nome visualizzato e
descrizione stanno uno sotto l’altro sotto le stesse schede. Lo stesso vale per tutti gli altri testi traducibili
dell’amministrazione (voci di menu, app, collegamenti di tabelle, messaggi delle regole, Connettore di tabelle). Il
tedesco è obbligatorio per il nome visualizzato e l’etichetta, le altre lingue sono facoltative; senza di esse compare
il testo tedesco – lo ricorda il testo grigio nel campo vuoto. Il nome tecnico e i valori di selezione
salvati valgono per tutte le lingue.

**Creare una tabella:**

1. **Nuova tabella** → inserire il nome visualizzato. Il nome tecnico viene proposto (ad es. «Größe in m²» →
   `groesse_in_m2`) e **non può più essere modificato in seguito**. I nomi tecnici sono univoci per tutte le tabelle
   – proprie, importate e collegate. Se il nome è già in uso, SAFT lo segnala già all’uscita dal campo e nomina la
   tabella, ad es. «Il nome «personen» è già in uso: tabella collegata «Personen» (connessione Forschung).» Se
   un’altra tabella porta la stessa **etichetta**, compare solo un avviso – è consentito, ma difficile da distinguere
   nei menu e negli elenchi. Lo stesso vale per l’importazione e il Connettore di tabelle.
2. Facoltativo: creare **campi iniziali** e scegliere sotto **«Voce di menu sotto»** il gruppo nel menu. È
   preselezionato «Dati»; vengono proposti tutti i gruppi, i sottogruppi rientrati con il loro percorso (ad es.
   «Dati › Ricerca»). «Nessuna voce di menu» non ne crea alcuna.
3. Salvare – la tabella è subito utilizzabile. Per essa vengono creati automaticamente i **diritti sui dati**
   (visualizzare/creare/modificare/eliminare) nella gestione dei ruoli.

**Consenti esportazione:** questo interruttore nei dati di base della tabella abilita l’esportazione (vedere
[Guida utente 4.7](USER_GUIDE.it.md#47-esportare-i-dati)). All’inizio è disattivato. Anche i super-admin vedono
«Esporta» solo quando è attivo; tutti gli altri hanno bisogno in più del diritto **Esportare** nel loro ruolo. Chi può esportare vede nell’elenco anche
le caselle di spunta e **«Esporta selezione»** per i record selezionati, anche senza il diritto **Modificare**.

**Consenti importazione:** questo interruttore abilita l’importazione dei dati – nuovi record da un file Excel o CSV,
ad es. da un modello scaricato (vedere [Guida utente 4.8](USER_GUIDE.it.md#48-importare-i-dati)). All’inizio è
disattivato. «Importa» compare poi nell’elenco per i ruoli con i diritti **Creare** e **Importare**. L’importazione non
modifica mai i record esistenti; controlla come nell’inserimento manuale e vale tutto o niente – anche in caso di
annullamento o errore a metà importazione i record creati vengono rimossi. L’importazione viene eseguita come
[lavoro](#lavori) in due fasi (verificare, importare); l’assistente verifica fino a 2’000 righe già nella finestra
(`APP_DATA_IMPORT_CHECK_ROWS`). Al massimo 100’000 righe per file (`APP_DATA_IMPORT_MAX_RECORD_ROWS`, `0` = senza
limite). Per le tabelle collegate del Connettore di tabelle l’importazione non esiste.

**Consenti modifica multipla:** questo interruttore consente la modifica multipla – modificare più record selezionati in
una volta (vedi [Manuale utente 4.11](USER_GUIDE.it.md#411-modificare-più-record-modifica-multipla)). È **attivo** di
default; «Modifica …» appare per i ruoli con il diritto **Modificare**. Disattivatelo per le tabelle i cui record vanno
modificati solo uno alla volta (p. es. fatture inviate). Una modifica multipla controlla ogni record come la modifica
manuale, regole di validazione e plugin compresi, e vale tutto o niente. Viene eseguita come [lavoro](#lavori), al
massimo 5’000 record per modifica multipla (`APP_DATA_BULK_MAX`, `0` = senza limite); la cronologia indica «(modifica
multipla)». Oltre a *impostare* e *svuotare* ci sono *calcolare* (numero, data), *sostituire* (testo) e *formula*
(numero, sì/no, nel linguaggio delle formule dei campi calcolati; una divisione per 0 vi è un errore). Intervalli di
numerazione, campi calcolati e file non sono modificabili; i campi univoci non si possono impostare, ma svuotare,
sostituire o calcolare (il controllo segnala i risultati doppi). Le tabelle collegate non hanno la modifica multipla. **Annullare:** Ogni modifica multipla, anche l’eliminazione e il ripristino multipli, compare in «Ultime modifiche multiple» nella vista dati e si può annullare; i valori precedenti provengono dal registro delle modifiche. Chi ha il diritto *Modificare* (o *Eliminare*) annulla le proprie modifiche multiple, quelle di altre persone solo se può anche vedere il **registro delle modifiche** (`activity_log.view`; il super-admin sempre). L’attività **Accorciare il registro modifiche** rimuove dall’elenco anche le modifiche multiple più vecchie insieme alle voci; in seguito non è più possibile annullarle. Se il registro delle modifiche è disattivato (`ACTIVITYLOG_ENABLED=false`), non c’è nulla da annullare.

**Dati personali:** attivatelo quando i record della tabella descrivono persone (allievi, soci, clienti,
collaboratori: nomi, indirizzi, e-mail, data di nascita). Agisce sugli assistenti IA: per una tabella con dati
personali il modello IA vede i piccoli conteggi solo come «meno di …» e non vede né somma e media né valore minimo o massimo dei suoi campi,
anche se solo la condizione di una domanda legge la tabella (vedi [Assistente · Dati](#assistente--dati)). Una nuova
tabella con un campo di tipo **Utente** lo ha attivato; se aggiungete il primo campo di questo tipo a una tabella
esistente, SAFT lo attiva con un avviso. Potete disattivarlo in qualsiasi momento. Per le tabelle collegate lo stesso
interruttore si trova nel modulo del collegamento.

**Modificare i campi** (area *Campi*, (2)): per ogni campo stabilite:

| Impostazione | Significato |
|---|---|
| Etichetta / nome della colonna | visualizzazione o nome tecnico. **Rinominare conserva i dati.** |
| Descrizione | Facoltativa, per lingua, al massimo 500 caratteri: che cosa significa il campo per l’attività quando l’etichetta da sola non lo dice (ad es. «Data del pagamento, non del giustificativo», l’unità, il significato di uno stato). Appare nel modulo come testo d’aiuto sotto il campo e viene trasmessa agli assistenti IA (aiuto, tabelle, report, designer di app), al contesto di sviluppo e alla definizione dell’app. Senza record è l’unica fonte da cui un assistente attribuisce un termine specialistico al campo giusto. |
| Tipo | vedere [Guida utente, allegato A](USER_GUIDE.it.md#allegato-a--tipi-di-campo) |
| Impostazioni del tipo | lunghezza (testo, URL), testo del link (URL, vedi sotto), cifre (numero decimale), valori (elenco di selezione), tabella di destinazione, campi visualizzati e separatore (collegamento), tipi di file, dimensione massima e numero (file, vedi sotto) |
| Validazione | lunghezza min./max., minimo/massimo, e-mail, URL; **Ulteriori verifiche** dei plugin, p. es. numero AVS o IBAN (compare solo se un plugin offre regole per il tipo di campo; valgono nell’inserimento, nell’importazione e tramite l’interfaccia, i valori vuoti non vengono verificati). Se in seguito il plugin manca o è sospeso, la verifica viene ignorata e indicata come «non disponibile» sul campo |
| Valore proposto alla creazione (numero intero) | **Proponi il numero successivo (valore massimo + 1):** nella finestra «Nuovo record» compare il valore più alto esistente + 1, che resta modificabile; se il campo resta vuoto, SAFT imposta il valore al salvataggio. Con **Conta per** (un collegamento, ad es. *Ordine*) si conta per record master: sotto un ordine con due righe viene proposto 3; nell’elenco la proposta compare appena l’ordine è scelto. I record eliminati non contano. |
| Valore proposto alla creazione (data, data e ora) | **Precompilare con la data odierna** o **Precompilare con data e ora attuali:** nella finestra «Nuovo record» il campo mostra all’apertura la data (o data e ora al minuto) attuale e resta modificabile. In modifica, importazione e tramite l’interfaccia SAFT non imposta nulla. Non insieme a «Riprendi da». |
| Valore predefinito alla creazione (utente) | **Precompila con chi crea il record:** nella finestra «Nuovo record» c’è la persona connessa e resta modificabile. Se il campo resta vuoto, SAFT la inserisce al salvataggio – anche copiando, tramite plugin e l’interfaccia; senza persona connessa (ad es. dati demo) resta vuoto. Modificando, SAFT non imposta nulla. Non insieme a «Riprendi da»; un campo utente può riprendere solo da un altro campo utente (ad es. *Consulente* da **Cliente → Consulente**). |
| Riprendi da | riprendere un valore dal record master, ad es. *Prezzo unitario* da **Articolo → Prezzo**: appena nel modulo è scelto un articolo (o subito sotto un articolo come tabella di dettaglio), il suo prezzo compare nel campo e resta modificabile. Cambiando articolo il valore segue, finché non è stato modificato a mano; SAFT riempie i campi salvati vuoti. È una copia: le modifiche successive all’articolo non cambiano le righe esistenti. Vengono proposti solo campi compatibili (numero ← numero, data ← data, testo ← testo/selezione, sì/no ← sì/no). Un campo di origine non si può eliminare finché un campo ne riprende il valore; la ridenominazione viene seguita. |
| Campo obbligatorio | deve essere compilato; sempre mostrato negli elenchi |
| Univoco | può comparire una sola volta (i record eliminati non contano) |
| Ricercabile | viene considerato dalla ricerca |
| Crea indice | accelera ordinamento e filtri nelle tabelle grandi |
| Mostra nella tabella / nel modulo | preimpostazione per elenchi e moduli |

**Indirizzi web (tipo URL):** il campo accetta solo indirizzi completi con `https://` o `http://` (500 caratteri come
valore predefinito) e li mostra in elenchi, dettagli, anteprima e report come link che si apre in una nuova scheda. Con
**Testo del link** un testo fisso sostituisce l’indirizzo, da inserire per lingua, ad es. «Aprire la cartella»;
ricerca, filtri ed esportazione usano sempre l’indirizzo. Vengono rifiutati i percorsi verso unità e server (`file://`,
`\\server`, `C:\`), che un browser non apre, altri tipi di indirizzi, gli spazi e gli indirizzi con nome utente o
password. Lo stesso controllo vale nell’importazione, nella modifica multipla e per i plugin. Se nella banca dati si
trova comunque un altro valore, appare come testo, mai come link. La verifica **URL** di un campo di testo controlla
solo il formato e non mostra alcun link; per questo impostate il campo sul tipo *URL*.

**Campi visualizzati di un collegamento:** invece del numero salvato, un collegamento mostra campi del record
collegato – uno o più, nell’ordine scelto e uniti da un **separatore** (spazio, virgola, trattino, punto o barra), ad
es. nome e cognome in «Anna Keller» oppure nome e località in «ETH Zürich, Zürich». I campi vuoti vengono saltati.
Questo vale negli elenchi, nei dettagli, nell’anteprima, nei filtri, nell’esportazione e nell’elenco di selezione
durante la modifica; lì l’inserimento cerca in tutti i campi visualizzati. L’ordinamento avviene in base al primo
campo visualizzato. Se rinominate un campo visualizzato, il collegamento segue; finché un campo serve da qualche parte
come campo visualizzato, non può essere eliminato definitivamente.

**Copiare insieme i record figli:** con l’interruttore **«Copiare anche quando si copia il record superiore»** di un
campo di collegamento si stabilisce quali record appartengono al superiore, ad es. per `righe_ordine.ordine_id`: chi
copia un ordine può copiare anche le sue righe – nella finestra di copia come spunta «Copiare insieme» preselezionata,
deselezionabile. Se le righe hanno a loro volta tali figli, vengono copiati anche questi. Il collegamento punta poi alla
copia, gli altri collegamenti restano; i file vengono copiati, i campi univoci svuotati, i campi calcolati ricalcolati. I
collegamenti alla stessa tabella (gerarchia) e a tabelle di altre app non hanno l’interruttore. Se un campo di una
tabella copiata insieme è univoco e obbligatorio, la copia si interrompe con un messaggio; più di 1000 record per copia
non sono possibili (`APP_DATA_COPY_MAX_RECORDS`).

**Campi file:** un campo di tipo **File** accetta allegati. Impostazioni:

- **File consentiti:** immagini (JPEG, PNG, GIF, WebP), PDF, documenti Office (Word, Excel, PowerPoint,
  OpenDocument), testo e CSV, oppure **File qualsiasi**. Viene controllato il contenuto effettivo, non solo l’estensione.
  Spuntare un tipo preciso toglie «File qualsiasi» e viceversa. Le immagini SVG non sono previste (possono contenere
  script).
- **Dimensione massima per file** in MB (predefinito 10, al massimo 200). Se il limite del server (PHP) è più basso,
  il campo lo segnala; vale il valore minore.
- **Numero di file** (predefinito 1, al massimo 50).

I file non sono salvati nella banca dati, ma nello spazio file del server (o in S3, vedi
[Amministrazione di sistema](SYSADMIN_GUIDE.md#1-operations), in inglese); il record contiene solo il loro
identificativo e il nome. I file sostituiti o rimossi vengono eliminati al salvataggio, così come all’eliminazione
definitiva di un record, del campo o della tabella. I record eliminati nel cestino conservano i loro file (visibili
solo con il diritto di eliminazione). I campi file non sono univoci né ordinabili e non hanno indice; non sono
disponibili nell’importazione dei dati, nei rapporti né come origine di «Riprendi da». L’esportazione contiene i nomi
dei file; la cronologia mostra quali file sono stati aggiunti o rimossi.

**Campi utente:** un campo di tipo **Utente** assegna un record a una persona, ad es. *Responsabile* negli ordini o *Utente* in una tabella *Docenti*. A differenza di **Creato da** non dice chi ha scritto il record, ma a chi appartiene; è la base per i futuri diritti a livello di riga. La scelta offre gli utenti attivi con un ruolo nell’app della tabella e la persona connessa; un altro valore già salvato (altra app, inattivo, eliminato) resta visibile con il nome. Se l’app non ha ruoli, la scelta è vuota tranne voi stessi. SAFT salva l’ID dell’utente con un indice; se un utente viene eliminato, l’ID resta e appare come «utente eliminato (#5)» – lo stesso per *Creato da* e *Modificato da*. I campi utente non sono mai univoci né ordinabili, «Ricercabile» cerca per nome; il tipo non si può cambiare. L’esportazione contiene il nome, l’importazione dati abbina tramite e-mail o nome univoco (solo persone con un ruolo dell’app), le analisi li trattano come *Creato da* e nei documenti `{{campo}}` dà il nome, `{{campo.email}}` l’e-mail. Tramite plugin e interfaccia un valore modificato deve essere un utente esistente; il ruolo dell’app lì non è richiesto. Non sono ancora disponibili in formule e regole; seguirà in una versione successiva.

**Regole** (illustrazione sotto, 1): controlli su più campi al salvataggio di un record, ad es. «data di consegna ≥
data d’ordine» o «quantità > 0». Per ogni regola scegliete il **campo**, il **confronto** e se il confronto avviene con
un **altro campo** o con un **valore fisso**:

![Regole](images/it/18-table-rules.png)

- Numeri e date consentono tutti i confronti (=, ≠, <, ≤, >, ≥) – un numero solo con un numero, una data solo con una
  data. Testo, elenchi di selezione e sì/no si possono controllare solo sull’uguaglianza (= e ≠). Collegamenti e testo
  lungo non sono possibili.
- **Verifica solo se entrambi i lati sono compilati** (predefinito): un campo vuoto non viene controllato. Se
  disattivato, un campo vuoto vale come violazione.
- **Messaggio proprio** (facoltativo, per lingua). Altrimenti presso il campo compare il testo standard, ad es. «non
  può essere anteriore a «data d’ordine»».
- La regola vale in tutti i moduli della tabella (elenco, tabelle di dettaglio, Dettagli → Modifica). I record
  esistenti restano invariati; se alcuni violano già una nuova regola, un avviso indica quanti – vengono controllati
  alla modifica successiva.
- Se un campo viene rinominato, le sue regole seguono. Un campo usato da una regola non si può eliminare e il suo tipo
  si può cambiare solo in un tipo che resta compatibile con la regola.

**App e prefisso:** alla creazione scegliete l’[app](#15-app-applicazioni-specialistiche) della tabella
(obbligatoria se ci sono più app). Se l’app ha un prefisso, precede il nome tecnico proposto; cambiare app lo
sostituisce. I collegamenti sono possibili con tabelle della stessa app e con tabelle condivise di altre app
([interfacce](#15-app-applicazioni-specialistiche)).

### Campi calcolati

Un campo di tipo **Calcolato** non viene inserito, ma calcolato al salvataggio da altri campi dello stesso record o
dai record figli associati, ad es. *Importo* da quantità e prezzo unitario oppure *Prezzo totale* come somma degli
importi di tutte le righe di un ordine. Il valore viene salvato e si può quindi ordinare, filtrare, esportare e usare
nelle regole.

- **Risultato:** numero intero o decimale (con cifre e decimali; il risultato viene arrotondato di conseguenza),
  **data** o **data e ora**. Se la formula dà una data, il modulo imposta da sé il risultato su *Data*; se poi scegliete
  un tipo non adatto, il messaggio sotto la formula indica quello giusto. Un campo con risultato data si comporta come un
  campo data in elenchi, filtri, esportazioni e report. Se il tipo di risultato passa da numero a data o viceversa, SAFT
  ricalcola tutti i valori.
- **Formula:** campi numerici della tabella (per nome di colonna), numeri, `+ - * /` e parentesi, oltre alle
  funzioni `round(x, decimali)`, `min(a, b, …)`, `max(a, b, …)`, `abs(x)` e `coalesce(a, sostituto)`. Esempio:
  `round(menge * einzelpreis, 2)`. `round` arrotonda in modo commerciale, `roundup(x, decimali)` per eccesso (lontano
  da 0) e `rounddown(x, decimali)` per difetto (verso 0): `roundup(-2.341, 2)` = −2.35, `rounddown(-2.349, 2)` = −2.34.
  A un multiplo: `roundup(importo / 0.05) * 0.05`. I nomi delle funzioni sono uguali in tutte le lingue. I plugin possono aggiungere
  altre funzioni, p. es. `rappen(importo)` (arrotondamento a 5 centesimi); compaiono nell’editor di formule sotto
  **Funzioni dei plugin**, la descrizione appare passando sull’elemento. Non sono disponibili nelle espressioni delle
  analisi. Se in seguito il plugin manca, il risultato resta vuoto.
- **Campi del record principale:** tramite un collegamento una formula legge campi del record collegato con
  `collegamento.campo`; prima del punto c’è il nome di colonna del campo di collegamento, non il nome della tabella.
  Esempi: nel corso tariffa = `kursart.tarif_semester`, nella riga `round(artikel_id.preis * menge, 2)`. A differenza di
  «Riprendi da» il valore non è una copia: se cambia un campo del record principale letto da una formula, SAFT ricalcola
  i record che puntano a esso – fino a 500 subito (con una voce nel registro delle modifiche), di più in background come
  lavoro **Ricalcolare i campi calcolati**. Se il collegamento è vuoto, il valore è vuoto
  (`coalesce(kursart.tarif_semester, 0)`). C’è un solo livello: per il paese del cliente nella riga d’ordine crei
  nell’ordine un campo calcolato *Paese cliente* = `kunde.land` e legga `auftrag.kundenland` nella riga; l’aggiornamento
  prosegue lungo questa catena. Non sono possibili campi di tabelle collegate, campi che un’altra app non condivide e –
  con un collegamento verso la stessa tabella – campi calcolati. I riferimenti circolari tra tabelle (ad es. nel corso
  `x = kursart.y` e nel tipo di corso `y = sum(kurse.x)`) vengono respinti («Riferimento circolare tra tabelle: …»).
  Nell’editor di formule ogni collegamento ha un proprio gruppo «Dal record principale tramite …». Se il collegamento
  o il campo viene rinominato, la formula si adegua; l’eliminazione e un’altra destinazione del collegamento sono
  bloccate. La formula di
  una modifica multipla legge allo stesso modo, con i diritti sulle righe della persona (vedi il manuale utente); nei
  rapporti scegliete il campo tramite il collegamento (ad es. «Tipo di corso › Tariffa per semestre»). La condizione di
  una sequenza di numeri non conosce questa notazione.
- **Sui record figli** (tabelle che puntano a questa tabella con un collegamento): `sum(tabella.campo)`,
  `avg(tabella.campo)`, `min(tabella.campo)`, `max(tabella.campo)` e `count(tabella)`, ad es. prezzo totale =
  `sum(bestellpositionen.betrag)`, IVA = `round(gesamtpreis * 0.081, 2)`. I record figli eliminati non contano;
  senza record figli somma e numero valgono 0. Se una tabella figlia punta a questa tabella con più collegamenti, quello
  desiderato si indica come secondo valore: `sum(bestellpositionen.betrag, bestellung_id)`.
- **Espressione per record figlio:** invece di un campo, `sum`, `avg`, `min` e `max` accettano anche un calcolo con
  campi della tabella figlia; viene calcolato per ogni record figlio e poi riassunto, ad es.
  `sum(bestellpositionen.einzelpreis * bestellpositionen.menge)` oppure
  `sum(round(bestellpositionen.menge * bestellpositionen.einzelpreis * 0.95, 2))`. L’espressione contiene solo campi
  di quell’unica tabella figlia (nessun campo del record master, nessun riepilogo annidato). Se il risultato per un
  record figlio è vuoto, non viene contato – con `coalesce(…, 0)` lo si può gestire.
- **Condizioni:** `if(condizione, allora, altrimenti)` calcola l’uno o l’altro valore secondo la condizione; senza
  `altrimenti` il risultato è vuoto se la condizione non è soddisfatta. Le condizioni confrontano con `=`, `<>`, `<`,
  `<=`, `>`, `>=` e si combinano con `and` e `or`. Nei confronti sono ammessi anche campi testo, selezione, data e sì/no;
  il testo va tra apici (un apice nel testo si raddoppia). I campi di selezione confrontano il valore salvato, non
  l’etichetta tradotta; una data si scrive `'2026-12-31'`. I campi sì/no valgono 1 o 0 e servono quindi anche direttamente come condizione: `if(pagato, importo, 0)`. Esempi: importo con segno =
  `if(tipo = 'Uscita', -importo, importo)`, costi doganali di un giustificativo =
  `sum(if(righe.genere = 'Dogana', righe.importo, 0))`, numero di righe oltre 10 pezzi = `sum(righe.quantita > 10)`
  (un confronto dà 1 o 0). Se un lato di un confronto è vuoto, non è soddisfatto – anche con `<>`. **Confrontare testo in modo approssimativo:**
  `contains(campo, 'parte')`, `startswith(campo, 'inizio')` e `endswith(campo, 'fine')` verificano, senza distinguere
  maiuscole e minuscole, se il testo contiene la parte o inizia o finisce con essa, e danno anch’essi 1 o 0, ad es.
  `sum(contains(righe.descrizione, 'chitarra'))`. I valori di una
  funzione si possono separare anche con `;`; SAFT li scrive con la virgola. Le espressioni dei report non conoscono
  (ancora) `if()`.
- **Date:** `days_between(a, b)` conta i giorni di calendario da a a b (negativo se b è precedente, 0 lo stesso giorno);
  con data e ora conta solo la data, l’ora legale e solare non hanno alcun ruolo. a e b sono campi data o data e ora
  oppure una data fissa `'2026-12-31'`, ad es. durata = `days_between(inizio, fine) + 1` o giorni d’impiego =
  `sum(days_between(impieghi.dal, impieghi.al) + 1)`. Se una data è vuota, il risultato è vuoto.
  **`add_days(data, n)`** aggiunge n giorni (n può essere negativo, le frazioni vengono arrotondate, l’ora resta), ad es.
  scadenza = `add_days(data_fattura, 30)` con risultato *Data*; `inizio + 5` è un errore che rimanda a `add_days`.
  **`min(tabella.data)`** e **`max(tabella.data)`** danno la prima e l’ultima data dei record figli, ad es. prima
  lezione = `min(lezioni.data)` o durata del corso in giorni = `days_between(min(lezioni.data), max(lezioni.data)) + 1`.
  `min`, `max` e `coalesce` accettano solo numeri o solo date, ad es. `coalesce(fine, '2099-12-31')`. **`today()`** e
  **`now()`** (data e ora attuali) non esistono nei campi calcolati né nella condizione di una numerazione: il valore viene mantenuto al salvataggio e dal giorno dopo non sarebbe più corretto. Per «in ritardo» o
  «in scadenza tra 14 giorni» usate una colonna calcolata di un report ([manuale utente 4.9](USER_GUIDE.it.md#49-report))
  oppure, una volta, la modifica multipla.
- **Editor di formule:** la formula compare in forma compatta nel modulo; **Editor** sopra il campo apre una finestra
  di dialogo spaziosa. A sinistra gli elementi con una ricerca: i campi della tabella (ad es. «Menge (menge)» con il tipo
  di dato), un gruppo per collegamento «Dal record principale tramite …» e per tabella figlia `count(tabella)` con i suoi
  campi (`tabella.campo`) – questi gruppi sono inizialmente chiusi –, sotto, aperti, **Operatori e confronti** e
  **Funzioni**, in fondo le **Funzioni dei plugin**. Un clic inserisce l’elemento alla posizione del cursore. I campi
  numerici servono per calcolare, i campi testo, selezione, data e sì/no per i confronti. Quando il mouse punta su un
  elemento, il riquadro **Spiegazione** a destra indica la sintassi con un esempio o il tipo di dato (per i campi di
  selezione i valori salvati). A destra la formula, sotto il controllo continuo con il tipo di risultato e, chiuso,
  «Aiuto sulle formule» frase per frase. Sono proposte solo le funzioni ammesse qui (ad es. non `today()` e `now()`). Lo stesso editor
  serve per «Assegna se», i diritti sulle righe e i report, ogni volta con gli elementi del punto.
  **Applica** inserisce la formula nel modulo; il tipo di risultato si adatta. Risultato, cifre e decimali sono in alto
  su una riga. Creando una nuova tabella compaiono solo i campi che si trovano più in alto nel modulo.
- **Aiuto IA nell’editor di formule:** con il diritto *Assistente IA: Formule*, sopra la formula compare la riga
  «Descriva che cosa deve fare la formula» con **Proponi**, sotto **Spiega la formula**; vale in ogni editor di
  formule (campo calcolato, «assegna se», diritti sulle righe, report, modifica multipla, elaborazioni, regole).
  Dettagli nel capitolo 13.
- **Controllo:** già durante l’inserimento SAFT segnala gli errori con la posizione (ad es. «Carattere 9: campo
  sconosciuto «preis»») oppure conferma da cosa dipende il risultato. I riferimenti circolari vengono rifiutati; il
  messaggio indica le formule dei campi coinvolti, ad es. «Riferimento circolare: mwst → einkaufspreis → mwst. Le
  formule: mwst = …; einkaufspreis = …».
- **Valori vuoti:** se un campo usato è vuoto, il risultato è vuoto – tranne con `coalesce(campo, 0)`. Anche una
  divisione per 0 dà un risultato vuoto. Il calcolo è esatto (nessun errore di arrotondamento sugli importi).
- **Quando avviene il calcolo:** all’aggiunta di un campo calcolato, per tutti i record esistenti; alla creazione (anche
  tramite importazione) e alla modifica di un record (i nuovi valori figurano nel registro
  modifiche); alla creazione, modifica, eliminazione o ripristino di un record figlio per il suo record master – al
  cambio di ordine per il vecchio e il nuovo – e così via verso l’alto (ad es. fatturato di un cliente come somma dei
  suoi ordini); dopo la modifica di una formula per tutti i record della tabella e di quelle superiori; e con
  `php artisan computed:recompute` se i dati sono stati modificati al di fuori di SAFT.
- Nel modulo un campo calcolato viene solo mostrato («calcolato al salvataggio»). Le regole che controllano un campo
  calcolato si applicano quindi solo alla modifica successiva.
- Se un campo usato viene rinominato (anche in una tabella figlia), la formula segue; l’eliminazione e il passaggio a
  un tipo non numerico sono bloccati finché una formula usa il campo. Una tabella figlia su cui si calcola una somma
  non si può eliminare.
- I dati dimostrativi contengono *Betrag* (righe d’ordine) nonché *Gesamtpreis* e *MWST 8,1 %* (ordini).

**Dettagli (master-detail)** (1): qui scegliete quali tabelle collegate compaiono sotto un record selezionato (vedere
[Guida utente 4.3](USER_GUIDE.it.md#43-tabelle-collegate-la-vista-master-detail)). Vengono proposti tutti i campi di
collegamento di altre tabelle che puntano a questa tabella. Se esistono più collegamenti dalla stessa tabella (ad es.
«Cliente» e «Fatturare a»), si possono scegliere singolarmente.

**Altri pulsanti:** *Apri i dati* (verso la vista dei dati), *Crea voce di menu* e *Attivare un modello*. Il
secondo chiede il gruppo e crea anche una voce aggiuntiva se la tabella deve comparire in un secondo punto del menu; il
terzo trasforma un modello fornito in un workflow per questa tabella (vedi [Modelli forniti](#modelli-forniti)).

**Cosa si può fare – e cosa no:**

| Modifica | Regola |
|---|---|
| Rinominare un campo | in qualsiasi momento, i dati restano; SAFT aggiorna regole, elaborazioni e processi (vedi [Usata in](#usata-in)) |
| Cambiare il tipo | senza perdita di dati in qualsiasi momento (ad es. numero intero → numero decimale, testo → testo su più righe, data → data e ora); testo su più righe → su una riga se tutti i valori stanno nella lunghezza; altrimenti solo se la colonna è vuota |
| Cambiare il tipo verso o da intervallo di numerazione | da testo, testo su più righe, numero intero e scelta anche con valori, se sono univoci; ritorno a testo sempre; altrimenti solo se nessun record ha un valore nel campo (cestino compreso); vedere [Intervalli di numerazione](#intervalli-di-numerazione) |
| Cambiare il tipo in URL | da testo, se tutti i valori sono indirizzi web completi e stanno nella lunghezza; altrimenti il messaggio indica quanti non lo sono e i primi record interessati. Vengono controllati solo i record non eliminati. Ritorno a testo sempre, se la lunghezza basta |
| Cambiare il tipo verso o da utente | mai, nemmeno con la colonna vuota; create un nuovo campo |
| Lunghezza del testo | aumentare in qualsiasi momento, ridurre solo se tutti i valori esistenti stanno nella nuova lunghezza (altrimenti il messaggio indica quanti sono troppo lunghi) |
| Attivare «Univoco» | solo se i dati esistenti non contengono duplicati |
| Rimuovere un valore da un elenco di selezione | in qualsiasi momento; se il valore è in uso, compare un avviso con il numero di record. Questi mantengono il loro valore, ma alla modifica successiva occorre sceglierne uno valido. |
| Eliminare un campo | prima **disattivare**, poi «Elimina definitivamente» inserendo il nome della colonna |
| Eliminare una tabella | prima **disattivare**, poi «Elimina definitivamente» inserendo il nome della tabella; impossibile finché altre tabelle vi fanno riferimento |
| Collegamento | solo verso altre tabelle del Designer di tabelle, mai verso tabelle di sistema |

> **Disattivare invece di eliminare:** un campo o una tabella disattivati sono invisibili agli utenti, ma i dati
> restano completamente conservati. Un campo si recupera con «Attiva», senza conferma. L’eliminazione definitiva non si può annullare.
>
> **Elenco dei campi:** le azioni sono icone con tooltip nella riga – modifica, **cronologia** (orologio: chi ha
> modificato cosa e quando sul campo), mostra/nascondi ed elimina. L’occhio mostra lo stato: aperto per un campo attivo,
> barrato per uno disattivato. Se un plugin ha bisogno del campo o un’altra app lo usa tramite l’interfaccia, l’icona
> è bloccata (pallida); il tooltip ne indica il motivo. Come qui, tutti gli elenchi dell’amministrazione mostrano le
> azioni di riga come icone con tooltip; **Visualizza** è la lente.

Sotto **Tabella fisica** vedete il luogo di archiviazione, il numero di record ed eventuali differenze tra le
impostazioni e il database.

### Intervalli di numerazione

Un campo di tipo **Intervallo di numerazione** riceve il numero da SAFT, p. es. numeri di fattura, d’ordine o di
contratto come `R-2026-0042`. Il numero viene assegnato alla creazione di un record, non compare mai due volte (anche
se più persone creano record contemporaneamente), non viene riassegnato dopo l’eliminazione e in seguito non può più
essere modificato – né nel modulo né tramite importazione, plugin o interfacce.

- **Modello:** testo fisso (lettere, cifre, spazi e `- / . _`) e segnaposto: `{YYYY}` o `{YY}` per l’anno, `{MM}` per
  il mese ed esattamente un numero progressivo, `{0000}` con tante cifre quanti zeri o `{#}` senza zeri iniziali.
  **Inserisci elemento** ne aggiunge uno in fondo. Se il numero progressivo supera le sue cifre, non viene troncato
  (`R-2026-10000`). Al massimo 50 caratteri.
- **Ripartenza:** mai, annuale o mensile. Quella annuale richiede un anno nel modello, quella mensile anno e mese –
  altrimenti i numeri si ripeterebbero.
- **L’esercizio inizia a** (solo annuale): p. es. luglio; marzo 2027 appartiene allora ancora all’esercizio 2026, e
  `{YYYY}` mostra 2026.
- **Data di riferimento:** determina anno e mese del numero e la ripartenza. Vuota vale la data di creazione; si
  possono scegliere i campi data attivi e obbligatori, p. es. la data della fattura. Un tale campo resta poi un campo
  data obbligatorio; una ridenominazione viene seguita.
- **Valore iniziale:** primo numero per periodo (predefinito 1), p. es. 1000.
- Sotto le impostazioni compare il **prossimo numero**, oppure il motivo per cui il modello non è valido.

Un intervallo di numerazione è sempre univoco e mai obbligatorio. Prima del primo salvataggio il modulo mostra
«assegnato al salvataggio». Un salvataggio interrotto non lascia lacune; un record eliminato definitivamente sì (resta
tracciabile nel registro delle modifiche). Una **copia** riceve un nuovo numero (con «Assegna se», solo quando la condizione è vera per la copia). All’**importazione** i numeri mancanti
vengono assegnati; quelli forniti (p. es. da un sistema precedente) vengono ripresi se univoci e, se seguono il
modello, SAFT prosegue da lì. La [definizione dell’app](#15-app-applicazioni-specialistiche) contiene le impostazioni,
non i contatori: una nuova installazione parte dal valore iniziale; un modello modificato durante un aggiornamento è
considerato delicato. «Reimposta i dati dell’app» azzera anche i contatori. Se modificate il modello, la ripartenza o l’esercizio, SAFT alza il
contatore di ogni periodo almeno al numero esistente più alto che segue il nuovo modello; l’anteprima ne tiene già
conto prima del salvataggio.

#### Assegnare solo se una condizione è vera

**Assegna se** accetta una condizione nel linguaggio delle formule, p. es. `status <> 'bozza'` o `definitivo` (un campo
sì/no). Il campo resta allora vuoto alla creazione, e SAFT assegna il numero al **primo salvataggio in cui la condizione
è vera** – anche modificando un record esistente. In seguito il numero è fisso, anche se più tardi la condizione non è
più vera. Così le bozze non ricevono un numero, e le bozze scartate non lasciano lacune. Vuoto significa: assegnare alla
creazione.

- **Editor di formule e verifica** come per un campo calcolato: **Editor** sopra il campo offre i campi (per i campi
  di scelta i valori salvati sono nella spiegazione), gli operatori e le funzioni come elementi; gli errori compaiono
  durante la digitazione, altrimenti «Condizione corretta – dipende da: …». L’**aiuto sulla condizione** nell’editor
  riassume le regole.
- La condizione legge solo campi dello stesso record, **nessun campo calcolato** e **nessuna somma** su altre tabelle:
  viene verificata prima delle formule. Vede già i valori che un plugin imposta al salvataggio.
- La **data di riferimento** è il momento dell’assegnazione o il campo data scelto in quel momento.
- Fino ad allora il modulo mostra «assegnato se …» con la condizione.
- **Numerare ora** assegna numeri solo dove la condizione è vera; gli altri restano vuoti e vengono contati nel risultato.
- All’**importazione** i numeri forniti vengono ripresi senza verificare la condizione; quelli mancanti vengono assegnati
  solo dove è vera. Una **copia** verifica la condizione con i propri valori – uno stato *Inviata* copiato significa
  quindi subito un numero.
- I campi usati dalla condizione restano attivi e non possono diventare un campo file; una ridenominazione viene seguita.

#### Un contatore per gruppo

Se, per esempio, entrate e uscite o fatture e note di credito devono avere ciascuna numeri propri (`V-2026-001`,
`E-2026-001`), scegliete sotto **Gruppo** un campo di selezione della tabella, p. es. il tipo di documento. Ogni scelta
conta allora per sé, e il modello contiene il segnaposto `{GROUP}`, p. es. `{GROUP}-{YYYY}-{000}`.

- **Codici per {GROUP}:** la tabella sottostante indica per ogni scelta il codice che entra nel numero, p. es. `V` per
  *Entrata*. Scegliendo il gruppo, è precompilato con il valore salvato della scelta. Sono ammessi da 1 a 10 caratteri
  tra lettere, cifre e `- / . _`; i valori con accenti o spazi restano vuoti e richiedono un codice. Le scelte con lo
  stesso codice condividono un contatore.
- **Modello:** con un gruppo, `{GROUP}` deve comparire esattamente una volta nel modello; senza gruppo non deve
  comparire – altrimenti i numeri si ripeterebbero. Il **numero successivo** è indicato per codice, p. es. «V-2026-003
  (Entrata) · E-2026-004 (Uscita)».
- **Si possono scegliere** i campi di selezione attivi e obbligatori. Il campo resta tale: non può essere disattivato,
  cambiato di tipo né reso facoltativo; una ridenominazione viene seguita.
- **Le nuove scelte** del campo gruppo ricevono il loro valore come codice. Se il valore non può esserlo (p. es.
  *Rückerstattung*), inserite prima un codice per esso nell’intervallo di numerazione. **Le scelte rimosse** mantengono
  il loro codice, affinché i numeri vecchi siano riconosciuti.
- **Gruppo al momento dell’assegnazione:** se il tipo di un record cambia in seguito, il suo numero resta. Con «Assegna
  se» conta il gruppo al salvataggio che assegna il numero.
- **Cambiare un codice:** i numeri esistenti restano; i nuovi contano sotto il nuovo codice e proseguono dopo i numeri
  esistenti con quel codice. All’aggiornamento di un’app ciò è delicato.
- **Importazione, conversione e Numerare ora** riconoscono il gruppo dal numero: un `E-2026-012` importato alza il
  contatore di `E` per il 2026.

#### Convertire campi esistenti

Un campo di tipo testo, testo su più righe, numero intero o scelta può passare a «Intervallo di numerazione» anche se
contiene valori, p. es. un numero di fattura finora inserito a mano. Modificando il campo, scegliete il tipo
**Intervallo di numerazione** e il modello. Sotto il numero successivo, SAFT mostra cosa succede ai valori esistenti:

- quanti valori ci sono e quanti sono conformi al modello,
- il numero progressivo più alto per periodo: i nuovi numeri proseguono da lì,
- i primi valori non conformi: restano invariati, p. es. un vecchio numero a tre cifre con un modello a quattro.
  Adattate le cifre del modello se i vecchi numeri devono farne parte,
- quanti record non hanno un valore.

I valori esistenti devono essere univoci (i record nel cestino non contano); altrimenti il modello indica i doppioni e
non è possibile salvare. I numeri interi vengono completati secondo il modello se contiene solo il numero progressivo
(`42` diventa `0042` con `{0000}`); altrimenti restano come sono. Valori con più di 60 caratteri impediscono il
cambio.

I record senza valore restano vuoti finché non attivate **Numerare ora i valori vuoti** o scegliete più tardi
**Numerare ora** (icona #) nell’elenco dei campi. SAFT assegna allora i numeri nell’ordine della data di riferimento,
poi della data di creazione; senza data di riferimento, la data di creazione del record determina anche anno e mese. I
record nel cestino e quelli senza data di riferimento restano vuoti. Con molti record, il lavoro prosegue in
background (vedere [Lavori](#lavori)). Ogni assegnazione figura nel registro delle modifiche del record, con un
identificativo comune per l’intera esecuzione.

Il ritorno a testo (su una o più righe) è sempre possibile: i numeri restano testo, i contatori vengono eliminati. Per
numeri di posizione che devono restare modificabili resta disponibile **Proponi il numero successivo** per i numeri
interi.

#### Consultare e impostare il contatore

Modificando un intervallo di numerazione, sotto il numero successivo compaiono i **contatori** per periodo: l’ultimo
numero progressivo assegnato e il più alto esistente. Con **Impostare il contatore** indicate per un periodo (p. es.
`2027`, mensile `2027-01`, senza ripartenza `-`) l’ultimo numero assegnato; il successivo è più alto di uno.

- **Aumentare** è sempre possibile, p. es. «le fatture 2027 iniziano da 1000»: contatore 999.
- **Abbassare** è possibile solo se nessun numero esistente del periodo è più alto (cestino compreso), e solo con
  conferma.

Con un [gruppo](#un-contatore-per-gruppo) i contatori compaiono per codice e periodo (p. es. `E · 2026`), e
**Impostare il contatore** chiede anche il gruppo.

Ogni modifica figura nella cronologia del campo (icona orologio nell’elenco dei campi).

#### Migrare i numeri

Passando da un altro sistema ci sono tre vie:

| Numeri vecchi | Via | Risultato |
|---|---|---|
| seguono il modello | importare direttamente nel campo intervallo di numerazione | i numeri restano, SAFT prosegue dopo il più alto |
| hanno un altro formato | importare anch’essi direttamente | i numeri vecchi restano, i nuovi seguono il modello; di solito giusto per documenti già inviati, perché il numero sulla carta deve essere quello in SAFT |
| inutilizzabili o non univoci | numero vecchio come riferimento in un campo testo separato, lasciare vuoto il campo intervallo di numerazione | numeri nuovi per tutti i record – delicato per documenti già inviati |

Con la terza via l’importazione assegna i numeri subito nell’ordine del file. Se l’ordine deve seguire la data,
ordinate prima il file per data, oppure importate in un campo testo e convertitelo poi in «Intervallo di numerazione»
con **Numerare ora i valori vuoti** (vedi [Convertire campi esistenti](#convertire-campi-esistenti)).

### Usata in

La scheda **Usata in** (accanto a *Campi* e al *Registro modifiche*) mostra dove compare la tabella; il numero sulla
scheda indica quante volte. Serve solo da informazione, p. es. prima di rinominare o eliminare:

| Ambito | Cosa compare |
|---|---|
| Plugin | plugin che richiedono la tabella, ne controllano le modifiche o mostrano pulsanti nella sua vista dei dati |
| Analisi | analisi con la tabella come tabella di base o tramite un collegamento |
| Collegamento (analisi) | collegamenti tra analisi con la tabella come origine o destinazione |
| Menu | voci di menu che aprono la vista dei dati (con il percorso nel menu) |
| Regola, elaborazione, processo | regole, elaborazioni e processi dell’app che nominano la tabella o i suoi campi, con tipo, versione (attuale, bozza più recente, precedente con istanze aperte), «personale» o «inattivo» e i campi usati; inoltre i processi aperti dell’assistente |
| Collegamento | campi di altre tabelle che fanno riferimento a questa tabella |
| Formula | campi calcolati di altre tabelle che riepilogano su questa tabella, p. es. `sum(bestellungen.betrag)` |
| Ripresa | campi di altre tabelle che riprendono un valore da questa tabella |
| Ruolo | ruoli con diritti sui dati della tabella, con i diritti |
| Attività pianificata | attività «Aggiornare lo stato dei dati» per la tabella |

Il nome è un link se potete aprire la pagina relativa; il filtro **Ambito** restringe l’elenco.

**Regole, elaborazioni e processi** nominano i campi per nome. Se rinominate un campo, SAFT scrive il nuovo nome
nelle loro definizioni: nella versione attuale, in una bozza più recente, nelle versioni precedenti con istanze aperte
e nei processi aperti dell’assistente. Non nasce una nuova versione, l’approvazione resta valida e le istanze in attesa
proseguono con il nuovo nome; la modifica compare nel registro modifiche della versione. I campi con lo stesso nome di
altre tabelle e i parametri con lo stesso nome restano invariati. SAFT riscrive le formule; la scrittura può cambiare,
il contenuto no. Se una definizione si rompesse, resta invariata e perde l’approvazione come per altre modifiche al
modello di dati ([capitolo 17](#17-elaborazioni-automazione)).

### Eliminare definitivamente una tabella o un campo

L’eliminazione definitiva rimuove la colonna o la tabella **con i dati** dal database. Perché non avvenga per errore,
si svolge in due passaggi; il pulsante **«Elimina definitivamente»** è visibile fino ad allora, ma bloccato (la
spiegazione compare passando con il mouse):

| | Tabella | Campo |
|---|---|---|
| 1. Disattivare | modificare la tabella, interruttore **«Attivo»** disattivato, **Salva** | nell’elenco dei campi **«Disattiva»** |
| 2. Eliminare | in alto **«Elimina definitivamente»** | nella riga l’**icona del cestino** («Elimina definitivamente») |
| 3. Confermare | inserire il nome tecnico della tabella | inserire il nome della colonna |

Eliminando una tabella, SAFT rimuove anche i suoi diritti sui dati e le sue voci di menu; il registro modifiche resta.
Serve il diritto **Designer di tabelle: eliminare**. Se un’altra tabella fa riferimento alla tabella con un campo di
collegamento, il messaggio nomina quel campo – va rimosso prima. Se la tabella è usata altrove (analisi, menu,
ruoli …), la finestra mostra un avviso con il numero per ambito; l’eliminazione resta possibile, i dettagli sono nella
scheda **Usata in**. Fanno eccezione regole, elaborazioni e processi: se la versione attuale di una definizione per
tutti usa la tabella o il campo, SAFT rifiuta l’eliminazione e la nomina, anche se nel frattempo ha perso
l’approvazione; lo stesso per le versioni con istanze aperte. Se il campo è nominato solo da una bozza, da una
definizione disattivata di proposito o da una definizione personale, la finestra avvisa e l’eliminazione è possibile.
Se la tabella o il campo contiene file (tipo *File*), la finestra ne indica numero e dimensione;
vengono eliminati anch’essi, compresi quelli dei record nel cestino.

### Importare una tabella da un file

**Designer di tabelle → Importa** crea una nuova tabella da un file CSV o Excel e ne riprende i dati. Serve il diritto
**Designer di tabelle: importare**. L’assistente ha quattro passaggi:

1. **File:** CSV (`.csv`, `.txt`, `.tsv`) o Excel (`.xlsx`), al massimo 20 MB o 50’000 righe di dati. Per i file
   Excel con più fogli scegliete il foglio. SAFT controlla il file; se contiene errori, l’assistente si ferma qui e
   mostra **tutti** i problemi trovati con riga e colonna.
2. **Controllo:** riepilogo (righe, colonne, per il CSV separatore e set di caratteri) e avvisi, ad es. su una
   presunta riga dei totali.
3. **Colonne:** per ogni colonna «Riprendi», nome del campo, etichetta e tipo. Sono proposti solo i tipi adatti ai
   dati (il testo è sempre possibile).
4. **Tabella e menu:** etichetta, nome tecnico della tabella e gruppo di menu per la voce della tabella.

**Un elenco importabile** ha i titoli delle colonne nella riga 1 e sotto solo righe di dati:

| Consentito | Causa l’interruzione |
|---|---|
| titoli con spazi e caratteri speciali («N. cliente», «Via») | colonna senza titolo, titoli doppi |
| celle vuote | titolo o riga vuota sopra l’elenco, righe vuote in mezzo all’elenco |
| righe vuote alla fine | valori in colonne senza titolo, righe CSV con un numero di colonne diverso |
| formule (conta il risultato salvato) | celle unite, celle di errore come `#DIV/0!` |

**I nomi dei campi** derivano dai titoli: «Straße & Nr.» → `strasse_nr`, «2024» → `f_2024`. Il titolo stesso diventa
l’etichetta. I nomi di sistema e le parole riservate («ID», «Order») ricevono la desinenza `_import`. Se due titoli
danno lo stesso nome («Kunden Nr» e «Kunden-Nr.»), il controllo nomina entrambe le colonne.

**I tipi** vengono riconosciuti da SAFT solo se **tutti** i valori di una colonna corrispondono:

| Valori | Tipo |
|---|---|
| numeri interi | numero intero |
| numeri con decimali (`1.234,50` o `1,234.50`) | numero decimale |
| `GG.MM.AAAA` o `AAAA-MM-GG`, facoltativamente con l’ora | data o data e ora |
| ja/nein, true/false, wahr/falsch | sì/no |
| numeri con zero iniziale (NPA `01067`) | testo – lo zero viene conservato |
| tutto il resto | testo; oltre 255 caratteri o su più righe: testo lungo |

Nel CSV è il separatore a decidere se `1.234` viene letto come 1234 o come 1,234 (punto e virgola: formato tedesco,
virgola: formato inglese); l’anteprima delle colonne indica il formato scelto. SAFT non indovina le chiavi: ogni
tabella riceve come sempre un proprio numero di record; una colonna «ID» del file viene ripresa come campo normale
`id_import`.

L’importazione avviene per intero o per niente: se un valore non è adatto, non viene creato nulla e il messaggio
nomina la cella. Nel **registro modifiche** figura una voce «importato» con file, numero di righe e di colonne, e non
una voce per ogni record. Al massimo dieci colonne vengono create ordinabili; le altre le abilitate nel Designer di
tabelle.

**Importazione sbagliata?** Aprite la tabella nel Designer di tabelle, disattivate «Attivo» e salvate, poi confermate
«Elimina definitivamente» con il nome della tabella (vedere [Eliminare definitivamente una tabella o un
campo](#eliminare-definitivamente-una-tabella-o-un-campo)). In seguito il file si può importare di nuovo.

## 5. Autenticazione

**Amministrazione → Utenti e accesso → Autenticazione**

| Impostazione | Significato |
|---|---|
| **Modalità di accesso** | **Locale** (solo password), **Single sign-on** (solo provider di identità) o **Ibrido** (entrambi) |
| **Accesso di emergenza per i super amministratori** | consente ai super-admin, in modalità SSO, l’accesso con password tramite `…/admin/login?local=1` – nel caso in cui il provider di identità non funzioni |
| **Offri «Password dimenticata»** | e-mail per reimpostare la password (solo in modalità Locale o Ibrido; richiede l’invio di e-mail configurato) |
| **Ruolo predefinito per i nuovi utenti** | preselezionato alla creazione e assegnato agli utenti SSO creati automaticamente |
| **Autenticazione a due fattori** | **Facoltativa**, **Obbligatoria per l’amministrazione** (predefinito) o **Obbligatoria per tutti**. Vale come amministrazione: super-admin o qualsiasi diritto su utenti, ruoli, menu, provider di identità, impostazioni, designer di tabelle, connessioni ai database, connettore di tabelle, collegamenti tra tabelle, attività pianificate, plugin o app. Chi vi rientra viene portato alla configurazione dopo l’accesso. Sono esclusi gli accessi tramite SSO e gli account senza password (secondo fattore presso il provider di identità) nonché *Vista come ruolo*. |
| **Disconnessione dopo inattività** | Sezione **Sessione**: disconnettere quando nessuno ha usato l’applicazione per questo tempo, da 15 minuti a 24 ore oppure **Mai**; predefinito **4 ore**. Vale per tutte le modalità di accesso, anche il single sign-on |
| **Offrire «Ricordami»** | casella nella pagina di accesso; l’accesso sopravvive allora alla chiusura del browser. Se disattivato, SAFT non accetta più nemmeno le caselle selezionate in precedenza. Predefinito: attivo |
| **«Ricordami» al massimo** | per quanto tempo vale la casella dall’accesso: da 1 a 24 ore, predefinito **12 ore** |

**Che cosa conta come utilizzo:** le visualizzazioni di pagina e i clic, la digitazione, lo scorrimento e i tocchi
nel browser. Il controllo automatico delle notifiche (ogni 30 secondi) e altri aggiornamenti automatici, ad es. lo
stato di avanzamento di un lavoro, non contano: una scheda aperta che nessuno usa non mantiene quindi viva la
sessione. Cinque minuti prima del limite una finestra di dialogo avvisa con un conto alla rovescia e **Continua a
lavorare**. Dopo la disconnessione, la pagina di accesso ne indica il motivo. Nel registro attività la disconnessione
compare con il metodo **Inattività** o **«Ricordami» scaduto**. Con il single sign-on SAFT disconnette solo se stesso:
se la sessione presso il provider di identità esiste ancora, dopo basta un clic sul pulsante di accesso.

**«Ricordami»** vale al massimo la durata impostata dall’accesso, e anche entro questo tempo solo finché l’ultimo
utilizzo non risale a più del limite di inattività. Per l’interazione con la durata della sessione
(`SESSION_LIFETIME`) vedere [Amministrazione di sistema, capitolo 4](SYSADMIN_GUIDE.md#4-scheduled-tasks-and-cron).

Protezione contro il blocco: la modalità **Single sign-on** si può salvare solo se almeno un provider di identità attivo
ha un **test di connessione riuscito**. Per altre vie d’uscita d’emergenza nell’esercizio vedere
[Amministrazione di sistema, capitolo 1](SYSADMIN_GUIDE.md#1-operations).

## 6. Provider di identità (single sign-on)

**Amministrazione → Utenti e accesso → Provider di identità**

![Provider di identità](images/it/11-identity-provider.png)

Sono supportati **Microsoft Entra ID** e **SAML 2.0** (ad es. ADFS, Keycloak). Sono possibili più provider; ognuno
compare come pulsante proprio nella pagina di accesso. Una guida passo per passo per Entra ID con la registrazione
dell’app presso Microsoft e la ricerca degli errori si trova nell’amministrazione di sistema,
[allegato D](SSO_ENTRA.md). Gli indirizzi di un provider SAML devono iniziare con `https://`; un provider raggiungibile
solo via http non può essere integrato.

**Configurazione – procedura:**

1. Creare il provider, scegliere il tipo, assegnare nome visualizzato e identificativo.
2. Inserire presso il provider i **valori per il provider di identità** mostrati (2) – ad es. URI di reindirizzamento
   o URL ACS e URL dei metadati SP. Un clic su un valore copia l’indirizzo.
3. Inserire i dati del provider:
   - **Entra ID:** ID della directory (tenant), ID dell’applicazione (client), segreto client. È ammesso solo il
     proprio tenant (non `common`/`organizations`).
   - **SAML:** URL dei metadati IdP *oppure* Entity ID, URL SSO e certificato. Per le richieste firmate, generare un
     certificato SP con un clic.
4. Salvare e **«Testa connessione»** (1). I segreti vengono salvati cifrati e non vengono mai più mostrati.
5. In *Autenticazione* scegliere la modalità **Ibrido** o **Single sign-on**.

**Assegnazione degli utenti:**

| Impostazione | Effetto |
|---|---|
| Collega gli utenti esistenti tramite e-mail | un utente noto viene associato al primo accesso SSO in base all’e-mail |
| Crea automaticamente gli utenti sconosciuti | le nuove persone ricevono un account (con il ruolo predefinito) |
| Ruolo predefinito per i nuovi utenti | viene assegnato solo alla creazione automatica e poi resta. Vuoto = ruolo predefinito globale del [capitolo 5](#5-autenticazione) (il campo lo mostra); i ruoli assegnati tramite mappatura si aggiungono |
| Domini e-mail consentiti | solo questi domini possono accedere (vuoto = tutti) |

**Mappatura dei ruoli:** i ruoli si possono riprendere dal provider di identità – per Entra dai **ruoli
dell’applicazione** (consigliato) o dai **gruppi**, per SAML da un attributo. Le mappature hanno la forma «valore
esterno → ruolo». A ogni accesso i ruoli mappati vengono assegnati o revocati; gli altri ruoli restano invariati.
`super-admin` non è mai assegnabile. Facoltativo: «Consenti l’accesso solo con una mappatura corrispondente».

**Uscita (single logout):** su richiesta l’uscita da SAFT disconnette anche presso il provider. Con Entra questo
riguarda tutti i servizi Microsoft nel browser (Outlook, Teams …) – per questo è disattivato per impostazione
predefinita.

## 7. Impostazioni globali

**Amministrazione → Applicazione → Impostazioni globali**

La pagina ha cinque schede: **Generale**, **Lingue**, **Assistenti IA**, **E-mail** e **Web cron**. **Salva** sotto le
schede salva tutte le schede insieme. La scheda scelta resta aperta dopo il salvataggio e figura nell’indirizzo (ad es.
`…/app-settings?tab=mail`), così un link o il ricaricamento della pagina la riapre. Se un dato è errato, si apre la
scheda con l’errore.

**Generale:** nome visualizzato, logo, schema di colori e tempo di attesa delle elaborazioni.

| Impostazione | Significato |
|---|---|
| **Nome visualizzato dell’applicazione** | Al massimo 60 caratteri. Compare nell’intestazione, nella scheda del browser, nella pagina di accesso e come mittente delle e-mail |
| **Logo** | Appare accanto al nome nell’intestazione e nella pagina di accesso. PNG, JPG o WebP, al massimo 1 MB, preferibilmente quadrato; SVG non è ammesso (può contenere script). Senza logo proprio SAFT mostra la goccia di succo. Rimuoverlo ripristina la goccia. La pagina «Informazioni su SAFT XT» mostra sempre il logo SAFT |
| **Usare il logo anche come icona nella scheda del browser** | Disattivato per impostazione predefinita: la scheda mantiene la goccia di succo |
| **Schema di colori** | colore principale per tutti: **Indaco** (predefinito), **Rosso (HfH)**, **Verde** o **Grigio**. Colora pulsanti, voci di menu attive, link e la marcatura della riga selezionata; sfondo, carattere e layout restano. Vale subito dopo il salvataggio |
| **Elaborazioni: tempo di attesa in ore** | Predefinito 24, da 1 a 720. Per tanto tempo un’istanza di un’[elaborazione](#17-elaborazioni-automazione) può attendere la conferma della sua anteprima o restare sospesa; poi scade (vedi lì). Un’elaborazione può avere un proprio tempo di attesa con `limits.expire_hours`. Vale per le istanze che entrano in attesa dopo il salvataggio |
| **Elaborazioni: avvisare anche la gestione dell’app** | Disattivato per impostazione predefinita: della scadenza viene avvisata la persona che ha avviato l’elaborazione. Attivato, lo è anche chi gestisce le elaborazioni dell’app. Un’elaborazione pianificata per tutti non ha una persona che l’ha avviata e avvisa sempre la gestione |

![Schema di colori](images/it/16-color-scheme.png)

Nella sezione **Aspetto** (1) ogni schema mostra due esempi: i pulsanti e la marcatura della riga selezionata. Tutti
gli schemi di colori raggiungono WCAG AA (4,5:1) in modalità chiara e scura. **Rosso (HfH)** segue la guida di stile
web della HfH: pulsanti in #BE1925, riga selezionata marcata nel colore di base #E74011 (inadatto come sfondo dei
pulsanti, il testo bianco vi raggiunge solo 4,1:1). Il contrasto elevato è un’impostazione personale (vedere
[Guida utente, capitolo 3](USER_GUIDE.it.md#3-interfaccia-e-dashboard)).

**Lingue:** le lingue offerte da questa installazione.

| Impostazione | Significato |
|---|---|
| **Lingue attive** | Almeno una delle lingue fornite con SAFT (Deutsch, English, Français, Italiano). Solo le lingue attive compaiono nel selettore della lingua e come schede nei moduli per le denominazioni. Una lingua disattivata scompare da lì; chi l’aveva scelta vede la lingua predefinita finché non viene riattivata – la scelta resta salvata nell’account. Le traduzioni esistenti restano. Una nuova lingua fornita con una versione di SAFT viene attivata qui |
| **Lingua predefinita** | Vale quando né l’account né il browser scelgono una lingua attiva; deve essere attiva. In essa le denominazioni sono obbligatorie. Se manca un testo in un’altra lingua, appare nella lingua predefinita, altrimenti in una lingua esistente. Il valore iniziale proviene da `APP_LOCALE` del `.env` all’installazione; in seguito conta solo questa impostazione. Un cambio non modifica i testi salvati |
| **Formato dei numeri nei documenti** | Numeri e date lunghe in PDF e DOCX: **Svizzera** (1'234.50, in francese 1 234,50; predefinito) o **Come la lingua del documento** (1.234,50). La visualizzazione in elenchi e dettagli segue ancora l’impostazione personale di ogni persona ([Guida utente, capitolo 3](USER_GUIDE.it.md#3-interfaccia-e-dashboard)) |

La scheda **Assistenti IA** configura provider, modello e chiave delle funzioni IA (vedere
[capitolo 13](#13-funzioni-ia)).

**E-mail:** server di posta per tutte le e-mail di SAFT – «reimpostare la password» e documenti per e-mail
([capitolo 16](#16-documenti)). Una riga in alto mostra cosa vale (p. es. «Attivo: SMTP mail.example.ch, porta 587 ·
mittente fattura@example.ch · impostato qui»). I campi vuoti riprendono i valori dal `.env`; non appena qui è inserito
un **server SMTP**, vale al posto di `MAIL_MAILER` del `.env`.

| Impostazione | Significato |
|---|---|
| **Server SMTP**, **porta** | vedere presso il provider di hosting o di posta; porta di solito 587 (STARTTLS) o 465 (SSL/TLS) |
| **Cifratura** | Automatica (STARTTLS se offerto), STARTTLS (obbligatorio), SSL/TLS o nessuna |
| **Utente**, **password** | accesso al server. La password viene salvata cifrata e mai più mostrata; lasciare vuoto per mantenerla, «Eliminare la password salvata» la rimuove. Il protocollo delle modifiche la mostra mascherata |
| **Indirizzo mittente** | deve essere adatto al server: molti provider (p. es. GMX, Gmail, Microsoft 365) consentono solo l’indirizzo dell’account o gli alias configurati lì; con un dominio proprio SPF/DKIM devono essere corretti, altrimenti le e-mail finiscono nello spam |
| **Nome mittente** | vuoto: nome visualizzato dell’applicazione. I documenti riportano il nome dell’azienda dalla carta intestata |

**Verificare la connessione** si connette con i valori del modulo (anche non salvati), verifica cifratura, accesso e
indirizzo mittente e poi interrompe – non viene inviato nulla. Il messaggio indica la causa: server non raggiungibile,
cifratura fallita, accesso rifiutato o indirizzo mittente rifiutato, con la risposta del server.

**Web cron:** attività pianificate senza servizio cron sul server – token, indirizzo, budget di tempo e ultima
chiamata (vedere [capitolo 12](#12-attività-pianificate)).

## 8. Registro modifiche

**Amministrazione → Esercizio → Registro modifiche**

Ogni modifica nell’applicazione viene registrata: chi, quando, cosa, con **prima/dopo**. Ne fanno parte record,
utenti, ruoli e diritti, menu, strutture delle tabelle, impostazioni nonché accessi, uscite e tentativi di accesso
falliti. I segreti (password, chiavi) non vengono mai registrati. Il registro cresce finché l’attività di sistema **Accorciare il registro
modifiche** (capitolo 12) non viene attivata; alla consegna è disattivata e la dashboard segnala le voci più vecchie del
periodo impostato.

- **Filtri:** utente, evento, tipo di oggetto, periodo. Gli eventi sono: creato, modificato, eliminato, ripristinato,
  accesso, accesso fallito, uscita, esportato, documento generato (con modello, nome del file e valore di controllo
  SHA-256) e documento inviato (in più con destinatario, oggetto e copia).
- **Esportazioni:** vengono registrati tabella, formato, numero di righe, filtro e ricerca, per «Esporta selezione» anche
  «selezione», mai i dati esportati.
- **Utenti:** «Sistema» compare solo dove davvero non era coinvolto alcun utente. Gli utenti eliminati compaiono con
  il nome e «(eliminato)», quelli eliminati definitivamente come «Utente eliminato #12».
- **Vista di dettaglio:** larga quanto un modulo; per le modifiche una tabella con tutti i campi modificati (prima →
  dopo), per creazione ed eliminazione i campi in forma compatta in blocchi (campo e valore affiancati). I valori
  lunghi vanno a capo. Le etichette in più lingue compaiono con tutte le lingue, ad es.
  `{"de":"Kunden","en":"Customers"}`.
- **Record leggibili:** per i record delle tabelle di dati, l’elenco, la vista di dettaglio e i widget della dashboard
  mostrano le etichette dei campi e i valori come nell’applicazione («Materia: Pianoforte → Batteria», «Giorno:
  giovedì»); i record collegati con il nome attuale, quelli eliminati con «(eliminato)». Sotto, la vista di dettaglio
  ha, chiusa, la sezione **Valori tecnici** con i nomi delle colonne e i valori come salvati – per la ricerca degli
  errori. Il registro stesso resta tecnico. Le voci di una modifica multipla portano la nota «(modifica multipla)»,
  gli annullamenti di una singola modifica dalla cronologia «(annullamento)»; sono modifiche ordinarie con tutti i
  controlli e richiedono il diritto *Modificare*.
- **Gli orari** compaiono nel fuso orario dell’applicazione (vedere [Amministrazione di sistema, capitolo 1](SYSADMIN_GUIDE.md#1-operations)).
- Nel widget **«Le mie ultime modifiche»** un clic su una voce porta direttamente al record modificato – per le
  tabelle del Designer di tabelle nella vista dei dati con il record selezionato.
- Il registro non si può modificare né eliminare – nemmeno dai super-admin.
- **Tutto o niente:** se il salvataggio o l’eliminazione di un record fallisce (regola violata, rifiuto da parte di un
  plugin, errore tecnico), l’intera modifica viene annullata – compresi i totali nei record principali, i file e la voce
  del registro. Ciò che sta nel registro è anche stato salvato.

## 9. Connessioni ai database

**Amministrazione → Database → Connessioni ai database**

Qui configurate le connessioni a database esterni, ad esempio a un ERP o a un sistema di ricerca. Il **Connettore di
tabelle** (vedere [capitolo 10](#10-connettore-di-tabelle)) collega tabelle di questi database in modo che si possano
leggere come le tabelle del Designer di tabelle. Sono supportati **PostgreSQL**, **MySQL** (da 8.0.16), **MariaDB**
(da 10.11) e **Microsoft SQL Server** (da 2019, anche Express), indipendentemente dal database che usa SAFT. Per SQL
Server il server di SAFT ha bisogno dell’estensione PHP `pdo_sqlsrv` e del Microsoft ODBC Driver 18; se mancano, il
tipo è bloccato nella selezione.

![Connessione al database](images/it/12-database-connection.png)

| Impostazione | Significato |
|---|---|
| **Nome** | Con questo nome la connessione viene poi proposta nel Connettore di tabelle. |
| **Tipo di database, server, porta, database** | Dove si trova il database, ad es. `db.example.com`, porta 5432. |
| **Schema predefinito** (2) | Lo schema con le tabelle desiderate; vuoto significa `public` per PostgreSQL, `dbo` per SQL Server, per MySQL e MariaDB il database della connessione (lì gli schemi si chiamano database). Dopo un test riuscito gli schemi esistenti sono selezionabili. |
| **Utente, password** | Accesso al database. La password viene salvata cifrata e non viene mai più mostrata; un campo vuoto la conserva. |
| **Cifratura TLS** | `prefer` cifra se il server lo offre; `verify-full` verifica inoltre certificato e nome host. MySQL, MariaDB e SQL Server: `require` (predefinito) cifra senza verifica del certificato (ad es. con un certificato autofirmato), `verify-full` verifica il certificato, `disable` si connette senza cifratura. |
| **Limiti di tempo** | Per l’apertura della connessione (predefinito 5 secondi) e per ogni interrogazione (predefinito 30 secondi). Così un database lento o non raggiungibile non blocca alcuna pagina. |
| **Sola lettura** | Predefinito per le nuove connessioni. Il database stesso rifiuta allora ogni modifica tramite questa connessione. Disattivare per modificare i dati. SQL Server non può imporlo per connessione; lì SAFT blocca ogni scrittura – si consiglia inoltre un utente con sola lettura (ruolo `db_datareader`). |
| **Attivo** | Le connessioni inattive non sono selezionabili nel Connettore di tabelle. |

**Configurare:**

1. Scegliere **Crea** e inserire i dati. Dopo il salvataggio si apre la modifica.
2. **«Testa connessione»** (1) salva i dati mostrati e li verifica. In caso di successo il messaggio indica la
   versione del server, il numero di tabelle e viste nello schema predefinito e tutti gli schemi esistenti.
3. Se il test fallisce, il messaggio ne indica il motivo, ad es. «Accesso rifiutato», «Il server … non è
   raggiungibile» o «Lo schema … non esiste in questo database».

Se in seguito modificate server, database, utente, password, schema o TLS, la connessione torna a valere come «Non
ancora testato». Ogni modifica figura nella cronologia; per la password solo il fatto che è stata modificata.

> **Sicurezza:** create per SAFT un utente di database proprio, che possa vedere – e se necessario modificare – solo
> gli schemi e le tabelle necessari. Nessuno riceve automaticamente i diritti «Connessioni ai database:
> visualizzare/creare/modificare/eliminare»; chi può creare connessioni può contattare qualsiasi server.

**Eliminare:** se tramite la connessione non sono collegate tabelle, basta la consueta domanda con **Sì** o **No**. Altrimenti la
finestra **«Elimina connessione»** mostra tutte le tabelle interessate (nome in SAFT, etichetta, tabella esterna, tipo)
e chiede cosa succede loro:

- **Mantenere le tabelle collegate (senza connessione, inattive)** – predefinito; diritto «Connettore di tabelle:
  modificare». Tabelle, colonne, diritti, voci di menu e collegamenti restano; le tabelle sono inattive e contrassegnate
  «Connessione mancante» nel Connettore di tabelle. Più tardi assegnarle a una (nuova) connessione con «Assegnare
  connessione …».
- **Eliminare anche le tabelle collegate** – diritto «Connettore di tabelle: eliminare», conferma con il nome della
  connessione. Come con «Rimuovi collegamento» nel Connettore di tabelle: impostazioni, diritti, voci di menu e
  collegamenti di altre tabelle verso di esse vengono rimossi.

Il database esterno resta in ogni caso invariato.

**Collegamento multiplo:** modificando una connessione ci sono due schede: **Connessione** con le impostazioni
consuete e **Collegamento multiplo**, per collegare molte tabelle in una volta. La seconda scheda mostra la sua
tabella solo dopo un test di connessione riuscito; prima compare un avviso.

1. Scegliere lo schema (filtro «Schema», preselezionato con lo schema predefinito). L’elenco mostra tutte le tabelle
   e le viste con tipo, chiave, il nome proposto in SAFT e – se già collegate – il nome esistente. Quelle già
   collegate non si possono scegliere una seconda volta.
2. Spuntare le tabelle desiderate (o «Seleziona tutto») e cliccare su **«Collega selezionate …»**.
3. Nella finestra le impostazioni valgono per tutte le tabelle scelte: **prefisso per i nomi tecnici** (ad es.
   `erp_`), **Attivo**, **Consenti esportazione**, **Consenti creazione/modifica/eliminazione**, **Voce di menu sotto**
   un gruppo (o nessuna voce di menu) e facoltativamente **ruoli** che ricevono il diritto di visualizzazione e i
   diritti abilitati (visibile solo con il diritto di modificare i ruoli). **«Configurare master-dettaglio dalle chiavi
   esterne»** (predefinito: attivo) registra per ogni tabella appena collegata come dettagli le tabelle della stessa
   connessione che vi fanno riferimento – ad es. sotto un’ubicazione le sue giacenze e i suoi movimenti (vedere
   [Guida utente 4.3](USER_GUIDE.it.md#43-tabelle-collegate-la-vista-master-detail)). Al massimo 5 per tabella: se più
   tabelle vi fanno riferimento (tipico delle tabelle di consultazione come «Paesi»), lì non viene configurato nulla e
   il risultato le nomina. Le tabelle con dettagli già scelti restano invariate.
4. Una barra di avanzamento mostra lo stato; le tabelle vengono collegate a blocchi. In seguito il **risultato**
   indica per ogni tabella: collegata, sola lettura (con il motivo), saltata (ad es. nome già in uso) o errore.

Per ogni tabella vale lo stesso che per il collegamento di una singola tabella: chiave, tipi di colonna, regole del
database ed elenchi di valori vengono ripresi. I **collegamenti** tramite chiavi esterne vengono determinati una sola
volta alla fine per tutte le tabelle della connessione, quindi anche tra quelle appena collegate. Il **nome in SAFT**
deriva dal nome della tabella: prefisso, minuscole, CamelCase e caratteri speciali diventano `_` (`tblOrder` →
`tbl_order`); l’etichetta si può poi modificare nel Connettore di tabelle. La scrittura vale solo dove è possibile:
viste, tabelle senza chiave univoca e connessioni in «Sola lettura» restano in sola lettura. I database molto grandi
si collegano con il comando `php artisan table-connector:connect` (vedere
[Amministrazione di sistema, capitolo 1](SYSADMIN_GUIDE.md#1-operations)); anche lì configura i dettagli, con
`--no-details` no.

## 10. Connettore di tabelle

**Amministrazione → Database → Connettore di tabelle**

Il Connettore di tabelle collega tabelle e viste di una connessione al database. In seguito compaiono come le tabelle
del Designer di tabelle sotto **Dati**: con voce di menu, diritti, elenco, ricerca, filtri, ordinamento, «Dettagli» ed
esportazione. Le tabelle collegate sono inizialmente in **sola lettura**; creazione, modifica ed eliminazione si
possono abilitare per tabella (vedere *Scrittura* sotto). Il Connettore di tabelle non modifica mai la struttura del
database esterno.

![Collegare una tabella](images/it/13-table-connector-create.png)

**Collegare una tabella:**

1. Scegliere **«Collega tabella»**, poi la **connessione al database**, lo **schema** e la **tabella o vista** (1).
   Viste e tabelle senza chiave sono contrassegnate nell’elenco.
2. Sotto compare ciò che viene ripreso (2): numero di colonne, la chiave e le colonne che SAFT non può mostrare (ad
   es. dati binari).
3. **Nome visualizzato** e **descrizione** sono preimpostati (descrizione dal commento della tabella, se presente) e
   modificabili per lingua.
4. Il **nome tecnico** (proposta ad es. `forschung_projekte`) determina indirizzo e diritti. È indipendente dal nome
   nel database esterno e non può essere modificato in seguito.
5. Sotto **«Voce di menu sotto»** scegliere il gruppo nel menu («Dati» preselezionato, sottogruppi rientrati) oppure
   «Nessuna voce di menu». In seguito il pulsante **«Crea voce di menu»** aggiunge altre voci.
6. Salvare. La tabella è subito utilizzabile nel menu; i diritti **Visualizzare** ed **Esportare** compaiono nei
   ruoli.

![Colonne di una tabella collegata](images/it/14-table-connector-columns.png)

**Colonne** (1): tipo e tipo originale provengono dal database e sono fissi. Per ogni colonna si scelgono
l’**etichetta** e la **descrizione** (per lingua; testo d’aiuto nel modulo, vedi Designer di tabelle), **Nella tabella** (elenco), **Ricercabile** e **Visibile** (le colonne nascoste non
compaiono da nessuna parte, nemmeno nei dettagli e nell’esportazione); l’ordine si può spostare. Sono contrassegnate
la **chiave** e le colonne **generate** (2), che il database riempie da sé (sequenza, identity, colonna calcolata).

| Tipo di colonna nel database | Rappresentazione in SAFT |
|---|---|
| testo (`varchar`, `char`, `text`, per SQL Server anche `nvarchar`, `nchar`, `ntext`) | testo |
| numero intero, `numeric(p,s)` (per SQL Server anche `money`) | numero o numero decimale |
| `boolean` (SQL Server `bit`), `date`, `timestamp` (SQL Server `datetime2`) | sì/no, data, data e ora |
| `uuid`, `json`, `time`, `interval` e simili (SQL Server `datetimeoffset`, `float`, `xml`; MariaDB `inet4`/`inet6`) | solo come testo; inizialmente non nell’elenco, ma attivabile |
| dati binari, array, geometria (per SQL Server anche `rowversion`, `hierarchyid`) | non proposti |

**Chiave:** tramite la chiave SAFT trova un singolo record. Viene ripresa dalla chiave primaria e può essere composta
da più colonne, ad es. `publikation_id` e `person_id` in una tabella di associazione per relazioni n:m. Con una chiave
sono disponibili dettagli e modifica, con una singola colonna di chiave anche la selezione di una riga (master-detail)
e i collegamenti verso la tabella. Sotto **Chiave** potete scegliere voi stessi una o più colonne, ad es. per le viste.
Senza chiave ci sono solo elenco ed esportazione.

**Collegamenti:** una colonna come `projektleiter_id` può puntare a un’altra tabella collegata **della stessa
connessione al database**. Negli elenchi e nei dettagli compare allora, invece del numero, un campo del record
collegato, ad es. il nome; un clic su di esso apre l’anteprima (vedere [Guida utente 4.5](USER_GUIDE.it.md#45-dare-unocchiata-a-un-record-collegato-anteprima)).

- **Automaticamente:** le chiavi esterne del database vengono riprese come collegamenti appena entrambe le tabelle
  sono collegate – in qualsiasi ordine. Come campo visualizzato viene proposto un campo descrittivo (nome, titolo,
  denominazione …).
- **A mano:** nelle colonne, con *Modifica*, nell’area **Collegamento** scegliere la tabella di destinazione, uno o più
  **campi visualizzati** e, se sono più d’uno, il **separatore** (come nel Designer di tabelle, vedere
  [capitolo 4](#4-designer-di-tabelle)), oppure «Nessun collegamento». Un collegamento rimosso a mano non viene
  reimpostato automaticamente. Possibile per colonne di tipo numero intero o testo, anche UUID.
- Se il collegamento di una tabella di destinazione viene rimosso, le colonne che vi facevano riferimento tornano a
  mostrare il loro valore.

**Dettagli (master-detail):** come nel Designer di tabelle, nella modifica della tabella collegata scegliete quali
tabelle collegate compaiono sotto un record selezionato (vedere
[Guida utente 4.3](USER_GUIDE.it.md#43-tabelle-collegate-la-vista-master-detail)), ad es. sotto un progetto le sue
pubblicazioni e sotto di esse le attribuzioni degli autori. Funziona anche con chiavi UUID; le tabelle senza chiave
singola (ad es. tabelle di associazione) compaiono come tabella di dettaglio con Dettagli e Modifica, ma le loro righe
non sono ulteriormente selezionabili. Non esistono collegamenti tra tabelle del Designer e tabelle collegate.

**Se il database esterno non è raggiungibile** o la connessione è inattiva, la vista dei dati mostra «Dati non
disponibili» al posto dell’elenco.

![Abilitare la scrittura](images/it/15-table-connector-writing.png)

**Scrittura:** nella sezione **Scrittura** (1) della tabella collegata abilitate singolarmente **Creare, Modificare**
ed **Eliminare**. È possibile solo se la connessione al database non è in «Sola lettura», se la tabella è una vera
tabella (non una vista) e se il database garantisce l’univocità della sua chiave (chiave primaria o indice univoco
esattamente su quelle colonne). Una chiave scelta a mano senza questa garanzia basta per la lettura, non per la
scrittura. Il ruolo ha inoltre bisogno dei diritti sui dati.

- **Tabelle di associazione (n:m):** sotto una pubblicazione «Nuovo record» crea un’attribuzione; la pubblicazione è
  preimpostata, la persona la scegliete voi. Le colonne di chiave che il database non riempie da sé sono sempre
  inseribili alla creazione, anche se sono in «Sola lettura». Le colonne di chiave sono poi fisse: per un’altra
  persona eliminare l’attribuzione e crearne una nuova. La modifica cambia solo le altre colonne (ad es. l’ordine). Le
  colonne di collegamento con UUID sono scrivibili tramite la selezione.
- **Modulo:** contiene le colonne scrivibili. Mancano le colonne che il database riempie (sequenza, identity,
  calcolata), le visualizzazioni puramente testuali (uuid, json …; tranne i collegamenti) e le colonne in **«Sola
  lettura»**; «Sola lettura» si imposta per colonna, ad es. quando un trigger scrive il valore, così come **«Mostra nel
  modulo»**.
- **Chiave:** se il database assegna da sé la chiave, SAFT la rilegge dopo il salvataggio. Una chiave naturale (ad es.
  un codice paese) si inserisce alla creazione; poi è fissa.
- **I controlli** provengono dallo schema del database: obbligatorietà (`NOT NULL` senza valore predefinito),
  lunghezza, cifre, valori univoci e collegamenti validi. Se una colonna con valore predefinito resta vuota, il
  database imposta il suo valore predefinito. Regole come condizioni CHECK, trigger e chiavi esterne le controlla il
  database; le violazioni compaiono come messaggio, ad es. «Un valore viola una regola del database.»
- **L’eliminazione è definitiva** – non c’è ripristino; la conferma lo dice espressamente. Se tabelle collegate fanno
  ancora riferimento al record, SAFT blocca l’eliminazione indicandone il motivo.
- **Registro modifiche e cronologia** registrano ogni modifica fatta tramite SAFT. SAFT non vede le modifiche di altri
  programmi al database esterno.
- Se due persone modificano lo stesso record contemporaneamente, vale l’ultima modifica salvata.

**Se la tabella esterna cambia** (ad es. una colonna aggiunta, rimossa o modificata), SAFT se ne accorge: l’elenco
delle tabelle collegate mostra sotto **«Allineamento»** il numero di differenze («aggiornata» se non ce ne sono), la
tabella collegata l’avviso **«La tabella esterna è cambiata»** con l’elenco delle differenze. **«Rileggi»** mostra di
nuovo le differenze e le riprende dopo **«Importa»**:

- **Le nuove colonne** vengono create visibili e contrassegnate come **«nuova»** nell’elenco delle colonne; il
  contrassegno scompare appena modificate la colonna.
- **Le colonne mancanti** vengono nascoste e contrassegnate come **«mancante»**, ma non eliminate: se la colonna
  ritorna, etichetta e impostazioni restano. **«Rimuovi definitivamente»** elimina solo l’impostazione in SAFT. I
  collegamenti che usano una colonna mancante come campo visualizzato vengono adattati.
- **Le colonne modificate** (tipo, lunghezza, obbligatorietà, valore predefinito, univocità, generazione) vengono
  aggiornate; un collegamento non più adatto al nuovo tipo viene rimosso. Se la chiave primaria cambia, viene ripresa;
  se il database non garantisce più l’univocità della chiave, la scrittura viene bloccata. Le nuove chiavi esterne
  diventano collegamenti come al momento del collegamento.
- Una **colonna rinominata** compare come mancante e nuova; impostate di nuovo l’etichetta della nuova colonna.
- **Se manca la tabella stessa**, non viene modificato nulla.

Fino alla ripresa, per le colonne mancanti la vista dei dati mostra «La tabella esterna … è cambiata. Rileggerla nel
Connettore di tabelle.» invece di un errore del database. `php artisan table-connector:verify` controlla tutte le
tabelle collegate (codice di uscita 1 in caso di differenze, ad es. per il monitoraggio); con `--apply` riprende le
differenze come «Rileggi».

**Regole del database (regole CHECK):** SAFT legge le regole CHECK della tabella esterna al collegamento e alla
rilettura. La sezione **Regole del database** della tabella collegata le elenca, ognuna con **controllata in SAFT** o
**solo database**:

| Regola nel database | In SAFT | Esempio |
|---|---|---|
| colonna limitata a un elenco di valori (`IN (…)`) | selezione invece di testo libero, anche come filtro dell’elenco; l’elenco delle colonne mostra «Elenco valori (n)», i valori come tooltip | stato: pianificato, in corso … |
| colonna confrontata con un numero fisso (`>=`, `<=`, `BETWEEN`) | min./max. del campo | anno 1900–2100, budget ≥ 0 |
| due colonne confrontate, anche con «è vuoto oppure» | controllo presso il campo, ad es. «non può essere anteriore a «Inizio»» | fine ≥ inizio |
| tutto il resto (modelli, funzioni, condizioni annidate) | solo il database controlla al salvataggio | il sito web deve iniziare con http(s):// |

Come nel database, i valori vuoti non vengono controllati. Se viene violata una regola che controlla solo il
database, il messaggio nomina campo e regola, ad es. «Un valore in «Sito web» viola la regola del database
«organisationen_webseite_check»». Le regole modificate o soppresse compaiono sotto «Allineamento» come differenze e
vengono riprese con «Rileggi». Le tabelle collegate prima di questa versione mostrano una volta le loro regole come
differenza; «Rileggi» o `php artisan table-connector:verify --apply` le riprende. Le regole vengono tradotte per
PostgreSQL, MySQL, MariaDB e SQL Server. Per MySQL e MariaDB i valori di una colonna `enum` si aggiungono come elenco
di valori; compaiono come regola «<colonna> (enum)». Le colonne JSON di MariaDB (internamente testo con la regola
`json_valid`) compaiono come JSON; questa regola non viene elencata a parte.
SQL Server confronta i testi di solito senza distinguere maiuscole e minuscole (come MySQL); questo vale allora anche
per i valori univoci.

### Stati dei dati per i report

La scheda **Stati dei dati** di una tabella collegata gestisce le copie (istantanee) con cui calcolano i
[report](USER_GUIDE.it.md#49-report):

- **Aggiorna ora** legge per intero la tabella esterna e crea un nuovo stato – come [lavoro](#lavori) a blocchi. Le
  tabelle piccole sono pronte subito; per quelle grandi compare un avviso con link al lavoro, lo stato figura come **in
  corso** nell’elenco (cliccabile: avanzamento, annullare) e diventa completo quando il lavoro termina; l’elenco si
  aggiorna nel frattempo. Finché uno stato è in corso, un secondo «Aggiorna ora» viene rifiutato («in fase di
  aggiornamento»). Se il lavoro fallisce o viene annullato (connessione persa, tabella troppo grande – limite
  `REPORTS_SNAPSHOT_MAX_ROWS`, predefinito 1’000’000 righe, `0` = senza limite), SAFT scarta lo stato a metà e quello
  precedente resta valido; il tentativo fallito figura con il messaggio nell’elenco finché lo stato successivo riesce.
- **Conservazione:** quanti stati restano (predefinito 5) e facoltativamente per quanti giorni al massimo. Lo stato
  più recente resta sempre. Il termine in giorni viene inoltre applicato dall’attività di sistema giornaliera «Pulire
  gli stati dei dati».
- **Pianificazione:** sopra la scheda compare quali [attività pianificate](#12-attività-pianificate) aggiornano la
  tabella – solo per essa o per tutta la sua connessione –, con la prossima scadenza e un link. **Pianifica** crea
  un’attività preimpostata (diritto «Attività pianificate: creare»). Gli stati creati automaticamente mostrano sotto
  «Avviato da» **automatico**. Con una pianificazione l’editor dei report chiede conferma solo quando uno stato ha più
  di due intervalli.
- **Elimina** rimuove uno stato, **Elimina tutti gli stati** tutti; i report che li usano funzionano di nuovo solo
  dopo il prossimo aggiornamento.

Uno stato non cambia mai: modifiche ed eliminazioni nella fonte valgono solo con lo stato successivo. Le nuove colonne
si aggiungono con lo stato successivo (prima «Rileggi»). Aggiornamento ed eliminazione figurano nel registro modifiche
della tabella. La scheda è utilizzabile dai ruoli con «Connettore di tabelle: modificare». Inoltre ogni persona con
diritto di lettura sulla tabella può creare uno stato scegliendola nell’editor dei report; eliminazione e
conservazione restano riservate al Connettore di tabelle.

**«Rimuovi collegamento»** rimuove la tabella da SAFT – impostazioni, diritti, voci di menu e stati dei dati. I dati
nel database esterno restano invariati.

**Senza connessione:** una tabella collegata può esistere senza connessione al database – dopo l’eliminazione della sua
connessione con «Mantenere le tabelle collegate» o da un’app installata la cui connessione qui non esiste (vedi
[capitolo 15](#15-app-applicazioni-specialistiche)). L’elenco mostra allora **«Connessione mancante»**; la tabella è
inattiva. **«Assegnare connessione …»** (nell’elenco e in modifica; diritto «Connettore di tabelle: modificare») sceglie
una connessione attiva e confronta le colonne con la tabella esterna come «Rileggi». Controllate poi le colonne e
attivate la tabella. Se il confronto non riesce (tabella non trovata, connessione non raggiungibile), resta senza
connessione.

> **Diritti:** il Connettore di tabelle lo usano solo i ruoli con «Connettore di tabelle:
> visualizzare/creare/modificare/eliminare», indipendentemente dal Designer di tabelle. Chi può vedere i dati lo
> stabiliscono i diritti sui dati della rispettiva tabella.

## 11. Collegamenti tra tabelle

**Amministrazione › Database › Collegamenti tra tabelle** collega tabelle **senza chiave esterna** – anche dove non può esserci
un campo di collegamento: una tabella SAFT con una tabella collegata, due tabelle collegate di connessioni diverse
oppure due tabelle SAFT la cui relazione sta solo in un numero (ad es. dopo un’importazione). Utilizzabili nei
**report** e come **dettagli nella vista master-detail**. Nei database di origine non viene creato nulla: i report
calcolano nel database di SAFT, le tabelle collegate tramite il loro [stato dei dati](#stati-dei-dati-per-i-report);
la vista master-detail legge in tempo reale.

Un collegamento punta, come un campo di collegamento, da **molti a uno**:

| Dato | Significato |
|---|---|
| Etichetta | compare nell’albero dei campi dell’editor dei report e nel titolo dei dettagli, ad es. «Persona (Ricerca)» (per lingua) |
| Origine: tabella, campo | il campo con il valore cercato – numero intero, testo o selezione |
| Destinazione: tabella, campo univoco | tabella SAFT: `id` o un campo «univoco»; tabella collegata: la sua chiave. Solo così nessuna riga può moltiplicarsi. Sono proposti solo i campi adatti al campo di origine (numero intero con numero intero, testo con testo). |
| Corrispondenze | mostra alla creazione quante righe dell’origine con un valore trovano una destinazione, ad es. «1’840 su 1’900 (97 %)» – un valore basso indica un campo scelto male. Per le tabelle collegate conta lo stato dei dati. |

Nell’editor dei report i campi della tabella di destinazione compaiono sotto l’etichetta del collegamento, fino a tre
livelli e mescolati ai collegamenti ordinari (ad es. «Contatti › Persona (Ricerca) › Datore di lavoro › Paese»). La
scelta della tabella conta il collegamento come connessione; alla scelta gli stati dei dati mancanti vengono creati
come di consueto. I valori senza corrispondenza danno campi di destinazione vuoti. Per il report la persona ha bisogno
come sempre del diritto di lettura su ogni tabella coinvolta. Se un collegamento viene eliminato, ogni report che lo
usa nomina il collegamento mancante; se vengono eliminati tabella o campo di origine o di destinazione, il
collegamento scompare con essi. Le modifiche figurano nel registro modifiche.

**Come dettagli (master-detail):** sotto «Dettagli (master-detail)» della **tabella di destinazione** (Designer di
tabelle o Connettore di tabelle) sono selezionabili i collegamenti tra tabelle, ad es. «Contatti (tramite il
collegamento tra tabelle «Persona (Ricerca)»)». Scegliendo poi un record della tabella di destinazione, sotto
compaiono tutte le righe della tabella di origine con lo stesso valore – in tempo reale, anche tra tabella SAFT e
tabella collegata o tra due connessioni. **Nuovo record** in questa tabella di dettaglio preimposta il campo di origine
con il valore. A differenza dei campi di collegamento, un collegamento tra tabelle **non protegge** il record di
destinazione **dall’eliminazione** (non esiste una chiave esterna). Per le tabelle collegate grandi il campo di origine
dovrebbe avere un indice nel database di origine. Nel [modello dati](#3-menu) i collegamenti tra tabelle compaiono con
«⇄» davanti all’etichetta.

> **Diritti:** «Collegamenti tra tabelle: visualizzare/creare/modificare/eliminare».

## 12. Attività pianificate

**Amministrazione › Esercizio › Attività pianificate** elenca ciò che SAFT esegue da sé secondo una pianificazione. Ogni attività
ha un **tipo**, i relativi **parametri** e una **pianificazione**:

| Tipo | Parametri | Effetto |
|---|---|---|
| Aggiornare lo stato dei dati | tabella collegata | nuovo [stato dei dati](#stati-dei-dati-per-i-report) di questa tabella |
| Aggiornare gli stati di una connessione | connessione al database; «Solo tabelle che hanno già uno stato» (predefinito: attivo) | nuovi stati di tutte le tabelle collegate della connessione (o di quelle già usate), una dopo l’altra. Se una tabella fallisce, le altre continuano; l’esecuzione vale allora come fallita e nomina le tabelle |
| Pulire gli stati dei dati (sistema) | – | applica la conservazione di tutti gli stati dei dati, anche senza nuovo aggiornamento, e ripulisce gli stati «in corso» il cui lavoro non esiste più; predefinito ogni giorno alle 03:15 |
| Pulire il registro delle esecuzioni (sistema) | conservare le esecuzioni (giorni, predefinito 90) | elimina le voci più vecchie del registro delle esecuzioni; predefinito ogni giorno alle 03:30 |
| Ridurre il registro delle regole (sistema) | conservare il registro delle regole (giorni, predefinito 30) | elimina le voci più vecchie delle «Ultime esecuzioni» delle regole; predefinito ogni giorno alle 03:35 |
| Accorciare il registro modifiche (sistema) | conservare il registro modifiche (giorni, predefinito 365); conservare gli accessi (giorni, predefinito 90) | elimina definitivamente le voci più vecchie del registro modifiche (capitolo 8); disattivata alla consegna, la dashboard segnala le voci più vecchie; predefinito ogni giorno alle 03:45 |
| Ripulire le esecuzioni uniche (sistema) | Conservare quelle eseguite (giorni, predefinito 365); Conservare quelle mai approvate (giorni, predefinito 30) | elimina le elaborazioni e i processi unici dopo la loro fine, con registro e file ([capitolo 17](#elaborazioni-dellassistente), «Conservazione»); predefinito ogni giorno alle 03:55 |
| Pulire i lavori (sistema) | conservare i lavori (giorni, predefinito 30) | elimina i file di risultato dei [lavori](#lavori) dopo 24 ore e i lavori terminati dopo il numero di giorni impostato; predefinito ogni ora al minuto 20 |
| Pulire le sessioni (sistema) | – | elimina le sessioni di accesso scadute (più vecchie della durata della sessione, predefinito 120 minuti) dal database o come file; sostituisce la pulizia che Laravel altrimenti fa di passaggio nelle richieste. Con sessioni in Redis o Memcached «saltata», lì scadono da sole; predefinito ogni ora al minuto 40 |
| Annullare le elaborazioni scadute (sistema) | – | annulla le istanze di [elaborazioni](#17-elaborazioni-automazione) che attendono la conferma della loro anteprima, o sono sospese, da più tempo del loro tempo di attesa; riga di protocollo «Elaborazione scaduta», notifica alla persona che l’ha avviata. Il risultato indica le elaborazioni annullate con persona e ora di avvio. Senza cron le annulla il prossimo avvio dell’elaborazione o l’apertura dell’istanza; predefinito ogni ora al minuto 10 |
| Proseguire i processi (sistema) | – | prosegue i [processi](#19-processi-automazione) il cui tempo di attesa è trascorso; il risultato indica il numero di processi proseguiti. Viene eseguita ogni 5 minuti; questo intervallo esiste solo per questa attività. Senza cron, l’apertura dell’elenco dei processi, di un processo o di un’istanza prosegue quelli in scadenza |
| Pulire le conversazioni di aiuto e le sessioni dell’assistente (sistema) | Conservare le conversazioni (giorni, predefinito 180) | elimina le conversazioni con l’[assistente di aiuto](#assistente-di-aiuto) e le sessioni dell’assistente dati non più proseguite né rinominate da così tanto tempo, insieme ai loro messaggi; finché l’attività è attiva, la finestra di aiuto indica il termine sotto l’elenco; predefinito ogni giorno alle 03:50 |
| Eseguire il backup del database (sistema) | salvare anche i file dei campi file (predefinito attivo) | backup come `php artisan db:backup` in `storage/backups`, i file dei campi file come ZIP accanto (solo se si trovano sul server); se non riesce, l’esecuzione ne indica il motivo e la campanella avvisa i super-admin; predefinito ogni giorno alle 02:30 |
| Ripulire i backup (sistema) | conservare i backup (giorni, predefinito 14); conservare almeno (predefinito 3) | elimina i backup più vecchi in `storage/backups` (un backup e il suo ZIP contano come uno), i più recenti restano sempre; predefinito ogni giorno alle 02:45 |
| Backup dell’app | app (vuoto: tutte le app attive); salvare anche i file (predefinito attivo); conservare almeno (predefinito 7); conservare i backup (giorni, predefinito 30) | esegue il backup dei dati di ogni app separatamente in `storage/backups/apps` ([backup per app](#15-app-applicazioni-specialistiche)); durante il backup l’app è solo in lettura; se è bloccata o vi è in corso un’importazione o un altro lavoro di scrittura, viene saltata e salvata alla prossima scadenza; di fabbrica un’attività per tutte le app, ogni giorno alle 02:50, modificabile ed eliminabile |
| Avvia processo | Elaborazione (le elaborazioni per tutti dell’app; le elaborazioni personali le pianifica la proprietaria sull’elaborazione stessa) | avvia l’elaborazione con i valori predefiniti dei suoi parametri, un’elaborazione per tutti senza persona, con la sua approvazione; saltata se l’elaborazione è disattivata, se un’istanza è già aperta o, per un’elaborazione personale, se l’account della proprietaria è disattivato o eliminato o le manca il diritto; appartiene all’app dell’elaborazione ([capitolo 17](#17-elaborazioni-automazione)) |
| Ripulire i file (sistema) | – | elimina i file orfani dei campi file: caricamenti da moduli interrotti, file di record che non esistono più e file senza voce – ogni volta solo dopo 24 ore; l’esecuzione segnala soltanto i file mancanti; predefinito ogni giorno alle 03:00 |
| Reimpostare i dati dell’app (sistema) | app (le app demo installate, con il nome della loro app); eseguire prima il backup (predefinito attivo) | elimina i **dati** delle app scelte e ricarica lo stato di consegna – tabelle, menu, analisi e diritti restano; i file allegati delle tabelle demo vengono eliminati (salvati prima). Per demo pubbliche; consegnata disattivata ed efficace solo se il server lo consente con `DEMO_RESET=true` (altrimenti «saltata»); predefinito ogni giorno alle 04:00 |

L'elenco è ordinato secondo il **nome visualizzato**, nella lingua della persona (lettere accentate come la lettera di
base); l'intestazione della colonna «Nome» permette di invertire l'ordine (secondo clic; il primo ordina esplicitamente
in modo crescente). Il **campo di ricerca** sopra l'elenco trova le attività per nome e per la descrizione sottostante,
senza distinguere maiuscole e minuscole, p. es. «backup» o il nome di una tabella.

I plugin possono aggiungere altri tipi; compaiono in **Nuovo** alla voce «Tipo». Il plugin di esempio *Tabellone delle
giacenze* aggiunge **Magazzino: promemoria inventario** (segnala nel registro le giacenze non contate da un numero di
giorni impostabile) e **Magazzino: segnalare la scorta minima** (notifica nella campanella a tutte le persone con il
diritto *Tabellone delle giacenze: Visualizzare la matrice delle giacenze* quando ci sono articoli sotto la scorta
minima). Le attività di un plugin disattivato o inattivo vengono saltate.

Per la stessa tabella o connessione sono possibili più attività, ad es. nei giorni feriali alle 06:00 e in più la
domenica. Le **attività di sistema** si possono adattare e disattivare, ma non eliminare; se mancano,
`php artisan db:seed` le ricrea.

**Pianificazione:** ogni ora (al minuto …), ogni N ore (2, 3, 4, 6, 8 o 12, a partire da un’ora – ad es. dalle 06:00
ogni 4 ore: 06, 10, 14, 18, 22, 02), ogni giorno, nei giorni feriali (lu–ve) o ogni settimana (giorno e ora), nel fuso
orario dell’applicazione. Al cambio dell’ora vale l’ora dell’orologio; un’ora che non esiste (le 02:30 in marzo) viene
eseguita un’ora dopo. Se il server era spento, una scadenza mancata viene recuperata **una volta**. «Attivo»
disattivato: l’attività non viene più eseguita secondo la pianificazione.

**Esegui ora** (elenco o modifica) avvia subito un’attività, la pianificazione resta. La scheda **Esecuzioni** mostra
ogni esecuzione con ora, avvio (pianificazione, a mano, console), stato, durata e messaggio. Un’attività non viene mai
eseguita due volte in contemporanea: se è ancora in corso, la nuova esecuzione viene «saltata»; lo stesso quando la
stessa tabella viene aggiornata in quel momento a mano.

**Analizzare un errore:** in caso di errore inatteso il messaggio indica solo un **riferimento**, ad es. «L’attività
non è riuscita (riferimento K7Q2M9XA)» – i dettagli tecnici possono contenere percorsi, nomi di tabelle e valori. Chi ha
il diritto *Attività pianificate: vedere i dettagli tecnici* (i super-admin sempre) li apre nell’esecuzione con
**Dettagli**: errore, messaggio, posizione nel programma, cause e svolgimento. Lo stesso errore è descritto più in
dettaglio sotto il riferimento nel file di log sul server (`storage/logs/laravel.log`).

**Registro di sistema:** *Amministrazione › Esercizio › Registro di sistema* (diritto *Registro di sistema: visualizzare*; i
super-admin sempre) mostra le voci più recenti di questo file di log, al massimo 500 e, per file grandi, solo la loro
fine: ora, livello (errore, avviso, info …), messaggio e riferimento. La ricerca (anche di un riferimento) e il filtro
per livello restringono la vista, **Mostra** apre una voce completa, **Scaricare l’estratto** salva la parte letta.
Dai dettagli di un’esecuzione, **Mostra nel registro di sistema** porta direttamente lì. Le voci possono contenere
percorsi, SQL con valori, indirizzi e-mail e IP; ogni consultazione compare nel registro modifiche.

**Notifica:** se un’attività fallisce, **tutti i super-admin** ricevono una notifica (campanella, nella loro lingua) –
al primo errore e di nuovo quando poi riesce per la prima volta; la colonna «Errori consecutivi» conta gli errori
ripetuti nel frattempo. Il widget **Attività pianificate** mostra un semaforo (tutto in ordine, attività fallite, lo
scheduler non è in esecuzione) e le ultime esecuzioni.

**Requisito:** le attività vengono eseguite dallo scheduler tramite una voce cron sul server oppure, se l’hosting non
offre cron, tramite il web cron (vedere
[Amministrazione di sistema](SYSADMIN_GUIDE.md#4-scheduled-tasks-and-cron)). Se mancano entrambi, sopra l’elenco
compare «Le attività pianificate al momento non vengono eseguite».

**Configurare il web cron:** nelle **impostazioni globali**, scheda **Web cron**, **Genera token** crea un token e
attiva il web cron. Il token e l’indirizzo con il token vengono poi mostrati **una sola volta** per essere copiati;
dopo aver lasciato la pagina il token può solo essere rinnovato (quello vecchio non è più valido da subito) o
eliminato. Presso il servizio esterno inserite l’indirizzo e inviate il token nell’intestazione
`Authorization: Bearer <token>` (in cron-job.org sotto «Headers»: chiave `Authorization`, valore `Bearer <token>`;
l’autenticazione HTTP con utente e password resta vuota) oppure aggiungetelo all’indirizzo come `?token=…`. Il
**tempo a disposizione** e l’**intervallo minimo** restano di norma vuoti. La sezione mostra quale token è valido,
quando il web cron è stato chiamato l’ultima volta e con quale risultato (attività, di cui fallite, lavori, durata);
l’ora compare anche sopra l’elenco delle attività pianificate. Se in più è impostato un token nel file `.env` del
server, il web cron resta raggiungibile con esso anche se qui è disattivato – la pagina lo segnala. È necessario il
diritto «Impostazioni globali: modificare».

> **Diritti:** «Attività pianificate: visualizzare/creare/modificare/eliminare»; «Esegui ora» con «modificare». Per il
> widget in più «Widget della dashboard: Attività pianificate (stato)». Le modifiche alle attività figurano nel
> registro modifiche.

**App:** le attività relative a una tabella appartengono alla sua [app](#15-app-applicazioni-specialistiche);
per le altre attività scegliete l’app. Le attività di sistema non appartengono ad alcuna app.


### Lavori

SAFT esegue i lavori lunghi in brevi passi con uno stato intermedio salvato, affinché non falliscano per un limite di
tempo del server web. Tipi: **Esportare** (elenco come Excel o CSV), **Importare dati** (verificare, poi importare; in
caso di errore o annullamento tutto viene rimosso), **Creare documenti** (azione di gruppo, e-mail dopo ogni passo
salvato), **Acquisire stato dei dati** (Connettore di tabelle), **Ricalcolare i campi calcolati** (dopo una modifica di
formula nel progettista di tabelle o `php artisan computed:recompute`, vedi
[Amministrazione di sistema](SYSADMIN_GUIDE.md#4-scheduled-tasks-and-cron)) nonché **Applicare il modello di dati**
(pagina [Progettare l’app](#15-app-applicazioni-specialistiche)). Inoltre **Backup dell’app** (vedi [App](#15-app-applicazioni-specialistiche)). I plugin possono portare tipi propri.

**Avviare e collaborare brevemente:** un’azione come «Esporta» avvia il lavoro e vi collabora per qualche secondo
nella richiesta. Se a quel punto è terminato – il caso normale per quantità piccole –, la persona ottiene il risultato
come sempre (download, messaggio). Altrimenti SAFT la porta alla pagina del lavoro. Limiti come 500’000 righe per
esportazione proteggono ormai solo da sviste, non da limiti di tempo.

**Amministrazione › Esercizio › Lavori** (diritto *Lavori: vedere tutti*) elenca i lavori di tutte le persone, la
scheda **I miei** solo i vostri. Senza questo diritto, ognuno vede i propri lavori tramite **I miei lavori** nel menu
utente. Colonne: tipo con descrizione, avviato da (*Sistema* per i lavori dalla console), app, stato (in attesa, in
corso, terminato, fallito, annullato), avanzamento, avviato, durata e messaggio. Finché qualcosa è in corso, l’elenco si
aggiorna da solo.

**Come procede un lavoro:** finché la persona che l’ha avviato tiene aperta la pagina del lavoro, il suo browser lo fa
avanzare. Se chiude la pagina, dopo 30 secondi subentra lo scheduler, e alla fine la campanella segnala «terminato» o
«fallito». Con un worker della coda (`WORK_DRIVER=queue`, vedi
[Amministrazione di sistema](SYSADMIN_GUIDE.md#4-scheduled-tasks-and-cron)) è questo a far avanzare ogni lavoro subito
dopo l’avvio, e la pagina si limita a mostrare («In esecuzione in background.»). I passi lunghi e indivisibili come una
richiesta all’IA vengono eseguiti dal browser solo se il limite di tempo di PHP può essere alzato; altrimenti subentra
lo scheduler. Se un passo si interrompe (ad es. per il limite di tempo del server), il successivo riprende dallo stato
salvato; se lo stesso passo si interrompe tre volte, il lavoro è considerato fallito. In background un lavoro viene
eseguito con i diritti della persona che l’ha avviato – con *Visualizza come ruolo* con i ruoli scelti e la persona scelta – e nell’app in
cui è stato avviato. Senza scheduler (cron) i lavori proseguono solo con la pagina aperta.

**Annullare:** i propri lavori sempre, quelli altrui con il diritto *Lavori: annullare quelli altrui*. Un lavoro in
attesa termina subito, uno in corso dopo il passo attuale. Ciò che un lavoro di scrittura ha modificato fino ad allora
rimane: ogni passo viene salvato interamente o per niente. Due tipi fanno pulizia dopo un annullamento o un
fallimento: l’**importazione di dati** elimina tutti i record creati (tutto o niente), lo **stato dei dati** scarta la
copia a metà.

**Risultati:** se un lavoro produce un file, questo è disponibile per 24 ore con **Scarica il risultato** – per la
persona che l’ha avviato e con *Lavori: vedere tutti*. L’attività di sistema **Pulire i lavori** elimina poi il file e,
dopo 30 giorni, il lavoro stesso.

**Errore:** come per le attività, il messaggio indica un riferimento; **Dettagli** (diritto *Lavori: vedere i dettagli
tecnici*) mostra errore, posizione e traccia. Il widget **Attività pianificate** della dashboard segnala i lavori senza
avanzamento da oltre 10 minuti (di solito lo scheduler non è in esecuzione) e quelli falliti nelle ultime 24 ore. Avvio,
fine, annullamento ed errore figurano nel registro modifiche.

---

## 13. Funzioni IA

SAFT ha assistenti che trasformano descrizioni formulate con parole proprie. Si limitano a proporre: il
risultato arriva nell’editor o nel modulo, vi viene controllato e diventa effettivo solo con **Salva** o **Crea**.

Gli assistenti per report, tabelle, modelli di documenti ed elaborazioni lavorano in un **pannello a destra dell’editor**, che il
pulsante **Assistente** nell’intestazione della pagina apre e chiude; durante la creazione è aperto. L’editor resta
utilizzabile accanto; sugli schermi stretti il pannello lo copre. Mostra la conversazione come cronologia con richieste,
domande e proposte applicate. **Sì, procedi** oppure **Rispondi** con il campo vuoto conferma una domanda; se offre pulsanti di
risposta, un clic è la risposta e un campo vuoto la prima risposta; **Annulla**
ripristina lo stato prima dell’ultima proposta, **Ricominciare** avvia una nuova conversazione. Per un report, una
tabella o un modello salvato la conversazione della persona rimane, anche dopo aver ricaricato; l’attività di sistema
«Pulire le conversazioni di aiuto e le sessioni dell’assistente» elimina le conversazioni vecchie.

| Assistente | Dove | Diritto | Può |
|---|---|---|---|
| **Report** | editor dei report, pulsante **Assistente** («Descrivere il report») | Assistente IA: Report | scegliere tabella di base, righe, colonne, valori, filtri, ordinamento, numero di righe e visualizzazione, anche una cronologia con inizio, fine, marcatore e campo colore; negli elenchi i valori dei record figli come elenco in una colonna (p. es. tutte le UO per iniziativa); creare valori e colonne calcolati e indicatori dai valori con formule; filtrare una colonna calcolata negli elenchi (p. es. giorni di ritardo maggiori di 0, termine di pagamento fino a oggi); porre domande; modificare una proposta su richiesta |
| **Tabelle** | Designer di tabelle, pulsante **Assistente**: «Descrivere la tabella» alla creazione, «Adattare con l’IA» per le tabelle esistenti | Assistente IA: Designer di tabelle | nuova tabella con app (indicata nel testo, altrimenti quella scelta; se mancano entrambe, chiede), gruppo di menu di quell’app, icona, campi, tipi (anche campi file con tipi, dimensione e numero), opzioni di selezione, collegamenti a tabelle esistenti, campi calcolati con formula (nello stesso record, ad es. `round(quantita * prezzo, 2)`), regole di campo (minimo/massimo, lunghezza, e-mail, URL) ed etichette in tutte e quattro le lingue. Per le tabelle esistenti come conversazione (domande e indicazioni compaiono nella cronologia, un’altra richiesta affina la proposta, **Applica** sulla proposta la esegue; una proposta non ancora applicata resta applicabile anche dopo aver ricaricato): nuovi campi – anche calcolati con condizioni e somme sulle tabelle figlie, ad es. «numero di righe oltre 2 pezzi» = `sum(righe.quantita > 2)`, e con risultato *Data* o *Data e ora*, ad es. «Scadenza» = `add_days(data_fattura, 30)`, «Prima lezione» = `min(lezioni.data)` o «Durata del corso in giorni» = `days_between(inizio, fine) + 1` (nell’anteprima «Calcolato, Data»; non propone `today()` né `now()` per i campi calcolati, «scaduto» va in un’analisi); ogni formula viene verificata prima della proposta come a mano, anche se corrisponde al tipo di risultato –, su richiesta un’altra icona, etichette, obbligatorio/univoco/ricercabile/ordinabile, altre opzioni di selezione, campi visualizzati dei collegamenti, impostare o rimuovere regole di campo e nuove regole di tabella (ad es. «data di consegna non prima della data dell’ordine»). Una regola sugli stessi due campi sostituisce quella esistente; regole contraddittorie o mai soddisfacibili non vengono proposte – l’assistente spiega perché. Cambiare tipo, rinominare, eliminare, modificare o rimuovere regole esistenti e i messaggi propri delle regole restano lavoro manuale. L’assistente propone **descrizioni dei campi** per i nuovi campi la cui etichetta non parla da sé e le aggiunge o le modifica su richiesta per i campi esistenti («Descrivi i campi») – nella lingua in cui scrivete; le altre lingue mostrano questo testo finché non le completate a mano |
| **Modelli di documenti** | Creare o modificare un modello di documento, pulsante **Assistente** («Descrivere il modello») | Assistente IA: Documenti (diritto dell’app) | scrive o, su richiesta, modifica destinatario, contenuto (HTML con segnaposto), nome del file e, se desiderato, l’e-mail, alla creazione anche il nome; usa solo campi della tabella di base, dei suoi collegamenti e delle tabelle figlie e non calcola mai da sé (i totali vengono da campi calcolati); pone domande. Mai la carta intestata (vedi [capitolo 16](#16-documenti)) |
| **Progettare l’app** | pagina **Progettare l’app** (App › «Progettare una nuova app» o azione di riga «Progettare») | Assistente IA: Progettista di app (nuova app) o Assistente IA: progettare l’app (diritto dell’app) | elabora il modello dati di una nuova app tabella per tabella o completa un’app esistente con tabelle e campi, con il concetto funzionale dell’app; verifica dopo ogni passo; la persona crea l’app o applica le aggiunte. Nei passi successivi report, menu, nuovi ruoli (senza membri), copie inattive dei modelli forniti e gruppi di elaborazioni e processi, e modelli di documento inattivi con contenuto scritto dall’assistente dei modelli; nel passo Dati di test record inventati per tabelle vuote. Non vede record ([capitolo 15](#15-app-applicazioni-specialistiche)) |
| **Elaborazioni** | crea elaborazione, nuova elaborazione personale e modifica elaborazione, pulsante **Assistente** | Assistente IA: Automazione (diritto dell’app) | costruisce o modifica l’intera elaborazione nell’editor passo dopo passo (selezione, passi per risultato, decisioni, anteprima, parametri), la verifica dopo ogni passo e fa una prova senza effetto; la persona la applica al modulo e la salva lì. Non vede né conteggi né valori ([capitolo 17](#assistente-per-le-elaborazioni)) |
| **Regole** | crea regola e modifica regola, pulsante **Assistente** | Assistente IA: Automazione (diritto dell’app) | costruisce o modifica una regola a partire da parole (attivazione, condizione, momento, azioni), la verifica dopo ogni passo e la spiega su richiesta; la persona la applica al modulo, la salva e la approva. Non vede alcun record ([capitolo 18](#assistente-per-le-regole)) |
| **Processi** | crea processo e modifica processo, pulsante **Assistente** | Assistente IA: Automazione (diritto dell’app) | costruisce o modifica un processo a partire da parole (parametri, attivazione, attesa, compiti per persone, condizioni, comandi), lo verifica dopo ogni passo, lo prova fino al primo punto di attesa e lo spiega su richiesta; la persona lo applica al modulo, lo salva e lo approva. Non vede alcun record ([capitolo 19](#assistente-per-i-processi)) |
| **Formule** | in ogni editor di formule: riga «Descriva che cosa deve fare la formula» con **Proponi**, oltre a **Spiega la formula** | Assistente IA: Formule (diritto dell’app) | scrive da una descrizione una formula per questo punto preciso (funzioni e notazione del punto, ad es. `[Etichetta]` nei report) e spiega in parole una formula esistente. Viene mostrata solo una formula che supera la verifica del punto (un giro di correzione); altrimenti compare il motivo o una domanda e la formula resta. Il modello vede nomi, etichette, tipi di dati e descrizioni dei campi, i valori di selezione solo con «Trasmettere i valori dei campi di selezione», mai record né l’esempio. L’IA non salva nulla; una richiesta conta per il limite giornaliero ed è nel registro delle modifiche |
| **Aiuto** | pulsante **?** nell’intestazione | Assistente IA: Aiuto | risponde alle domande sull’uso in base ai manuali che la persona può vedere, con rimandi alle sezioni; non propone nulla e non modifica nulla |
| **Assistente · Dati** | pulsante con una **stella** nell’intestazione | Assistente IA: lavorare con i dati (diritto dell’app) | risponde alle domande sui dati dell’app attuale a partire dal modello dei dati e dal menu, verifica condizioni e formule, conta record e determina indicatori, mostra i numeri come schede con un link alla vista dati filtrata, fornisce guide con link alle pagine; propone elaborazioni che modificano qualcosa solo dopo l’approvazione della persona ([capitolo 17](#elaborazioni-dellassistente)); solo la persona vede i record (sezione *Assistente · Dati* sotto) |

### Configurazione

1. **Preparare il provider:** per Anthropic creare una chiave API nella Claude Console (*API Keys*); un abbonamento
   Claude (Pro/Max) da solo non basta, l’API viene fatturata separatamente in base al consumo. In alternativa Amazon
   Bedrock o Google Vertex AI (configurazione vedere [Amministrazione di sistema](SYSADMIN_GUIDE.md#5-ai-functions)).
2. **Amministrazione → Applicazione → Impostazioni globali → scheda Assistenti IA:**

   | Impostazione | Significato |
   |---|---|
   | **Attivare l’assistente IA** | interruttore principale per gli assistenti dei report, delle tabelle, dei modelli di documenti, delle elaborazioni e delle regole, «Progettare l’app» e l’assistente dati |
   | **Provider, modello** | Anthropic, Amazon Bedrock o Google Vertex AI; ID del modello, ad es. `claude-opus-5-5` (con Bedrock con il prefisso `anthropic.`). Senza inserimento vale il file `.env` |
   | **Profondità di ragionamento** | bassa, media (predefinita), alta – più alta è più accurata, ma più lenta e più cara |
   | **Chiave API** | viene salvata cifrata e non viene mai più mostrata; lasciarla vuota la conserva, «Eliminare la chiave salvata» la rimuove. Nel registro modifiche compare mascherata |
   | **Regione di elaborazione** | facoltativo (Anthropic), ad es. `us`; vuoto = impostazione predefinita del workspace |
   | **Richieste per persona al giorno** | valore standard per tutti (predefinito 50) |
   | **Trasmettere i valori dei campi di selezione** | migliora filtri come «solo clienti abituali», ma trasmette al provider le voci degli elenchi di selezione |
   | **Attivare l’assistente di aiuto** | interruttore proprio dell’assistente di aiuto, indipendente dall’interruttore principale sopra |
   | **L’assistente di aiuto conosce il modello dei dati** | trasmette inoltre le tabelle e i campi che la persona può vedere (per domande come «Dove inserisco i fornitori?»); disattivato per impostazione predefinita |
   | **Soglia per piccoli conteggi** (area *Assistente · Dati*) | per le tabelle con dati personali il modello IA vede i conteggi da 1 fino a sotto questo valore solo come «meno di …» e non vede né somma e media né valore minimo o massimo; predefinito 5, 0 = disattivato (vedi [Assistente · Dati](#assistente--dati)) |
   | **Budget di token per conversazione** | al massimo tanti token (input e output) per sessione dell’assistente dati; poi la persona inizia una nuova sessione. Predefinito 200 000, 0 = senza limite |
   | **Modello per assistente** | modello proprio per aiuto, report, tabelle, modelli di documento, designer di app, Assistente · Dati, automazione o formule; vuoto = il modello sopra. Un modello leggero basta spesso per aiuto, report e modelli |

3. **Testare la connessione** verifica chiave e modello tramite l’interrogazione gratuita dei modelli del provider,
   senza salvare.
4. **Assegnare i diritti:** *Assistente IA: Report*, *Assistente IA: Designer di tabelle* o *Assistente IA:
   Documenti* (per app) ai ruoli desiderati.
   Per l’assistente di aiuto: *Assistente IA: Aiuto*. Per l’assistente dati: *Assistente IA: lavorare con i dati*
   tramite un ruolo dell’app (o un profilo per tutte le app).
   Per gli assistenti delle elaborazioni e delle regole: *Assistente IA: Automazione* (per app), oltre a *Processi:
   gestire* o *Processi: automazioni personali*.
   Per «Progettare l’app»: *Assistente IA: progettare l’app* (per app, oltre alla creazione di tabelle); per una
   nuova app *Assistente IA: Progettista di app* tramite un profilo.
   Per l’aiuto IA nell’editor di formule: *Assistente IA: Formule* (per app; il diritto del punto come finora).
5. **Limite per persona** (facoltativo): sotto **Utenti** nel campo **Richieste IA al giorno** – vuoto = valore
   standard, 0 = bloccato. Il limite vale insieme per tutti gli assistenti.

### Cosa viene trasmesso – protezione dei dati

- **Vengono trasmessi** il testo inserito, gli ultimi scambi della conversazione (per precisazioni come «solo 2026») e
  il **modello di dati**: per l’assistente dei report le tabelle e i campi che la persona può analizzare (etichette,
  nomi tecnici, tipi, collegamenti; valori dei campi di selezione solo con l’impostazione sopra), per l’assistente
  delle tabelle la struttura delle tabelle del Designer di tabelle (alla creazione di tutte le app, ognuna con la sua
  app, più le app, i loro gruppi di menu e i nomi delle icone disponibili; nell’adattamento solo l’app della tabella).
- **Progettare l’app:** la descrizione, gli ultimi turni della conversazione, il **concetto funzionale** dell’app, la
  bozza, nome, descrizione e tabelle dell’app con i campi (nomi, tipi, collegamenti, formule), le tabelle condivise di
  altre app e i risultati delle verifiche. Nessun record. Alla creazione o al completamento le nuove etichette vanno al
  provider per la traduzione. Nei passi successivi inoltre i report esistenti, l’albero dei menu dell’app, i ruoli dell’app con i loro diritti e il numero di membri (senza nomi) o i modelli dell’app con la tabella di base. Nel passo Automazione i modelli forniti, le tabelle, i ruoli e i gruppi dell’app e le sue regole, elaborazioni e processi con chiave, nome, tipo, gruppo e stato – senza il loro contenuto – e i diritti di avvio dei ruoli; durante la costruzione di una regola, elaborazione o processo dalle parole anche la sua bozza. Nel passo Dati di test per tabella i campi con obbligo, limiti e valori di scelta, le regole della tabella e la Sua indicazione – nessun record, nemmeno i dati di base a cui SAFT collega.
- **Concetto funzionale nell’assistente dei report:** se la persona ha *Assistente IA: progettare l’app* nell’app
  attuale, il concetto funzionale dell’app viene trasmesso; l’avviso sopra il campo di inserimento lo menziona.
- **Assistente per le elaborazioni:** la richiesta, gli ultimi turni della conversazione, l’elaborazione nell’editor
  (definizione senza record), il concetto funzionale dell’app (se presente), le tabelle e i campi che la persona può vedere (valori dei campi di selezione solo con
  l’impostazione sopra), nonché i risultati della verifica e i codici di errore della prova. Né record né conteggi: SAFT
  mostra le cifre sotto la risposta solo alla persona.
- **Assistente: esaminare la richiesta:** le domande di chi esamina, gli ultimi turni della conversazione, la
  versione richiesta dell’elaborazione (definizione senza record) con nome e descrizione, la nota della richiesta, il
  concetto funzionale dell’app (se presente) e le tabelle e i campi che chi esamina può vedere. Non viene trasmesso
  chi ha presentato la richiesta; nessun record, nessun conteggio, nessuna istanza e nessun protocollo. La nota è
  testo libero della richiedente: ciò che vi scrive viene trasmesso al fornitore.
- **Assistente per le regole:** la richiesta, gli ultimi turni della conversazione, la regola nell’editor (definizione
  senza record), il concetto funzionale dell’app (se presente), le tabelle e i campi che la persona può vedere e i
  risultati della verifica. Né record né conteggi.
- **Assistente per i processi:** la richiesta, gli ultimi turni della conversazione, il processo nel modulo
  (definizione senza record), il concetto funzionale dell’app (se presente), le tabelle e i campi che la persona può
  vedere, i nomi dei ruoli, dei processi, dei report e dei modelli di documento dell’app, nonché i risultati della
  verifica e i codici d’errore della prova. Né record né conteggi.
- **Assistente di aiuto:** la domanda, gli ultimi sei messaggi della conversazione, titolo e indirizzo della pagina in
  cui si trova la persona e i manuali che vede nell’aiuto in linea (guida utente, domande frequenti, con un diritto di
  amministrazione la guida per amministratori), i suoi **ruoli e diritti** (così l’assistente può dire quale diritto
  manca – nella simulazione di ruolo quelli del ruolo simulato) e il suo **menu** (percorsi e indirizzi delle voci che
  vede); con l’interruttore sopra, inoltre il modello dei dati
  come per l’assistente dei report.
- **Assistente · Dati:** la domanda, le ultime dieci domande della sessione con i risultati dei suoi strumenti,
  descrizione e manuale dell’app, su richiesta il modello dei dati dell’app come per l’assistente dei report (con
  descrizioni dei campi), le etichette delle voci del menu della persona, il risultato delle condizioni verificate
  (valida o testo dell’errore) e **conteggi e indicatori** (numero, compilati, valori distinti, valore minimo e massimo
  per numeri e date, somma e media per i numeri, con *Trasmettere i valori dei campi di selezione* anche la distribuzione); per le tabelle con dati
  personali solo attenuati (vedi [Assistente · Dati](#assistente--dati)). Il valore minimo e il valore massimo sono singoli valori
  tratti dai record (p. es. l’importo di fattura più alto); contrassegnate come *Dati personali* le tabelle per cui ciò
  è delicato. Quando propone un’elaborazione, inoltre il
  risultato della verifica della bozza, i numeri del conteggio e della prova e gli errori come codice con campo e
  numero, mai valori. Per una scheda di scelta solo il numero di risultati e, dopo la scelta, un riferimento come
  `r1`, mai il record.
- **Non vengono mai trasmessi** record, risultati dei report, dati degli utenti o dati di accesso.
- Sopra il campo di inserimento le persone vedono a quale provider va la loro descrizione.
- Il contratto con il provider (trattamento per conto terzi, luogo di archiviazione) è di competenza
  dell’organizzazione; la **regione di elaborazione** o la scelta di Bedrock o Vertex in una determinata regione
  aiutano in questo.

### Come nasce una proposta

L’assistente invia al modello tre cose:

1. **Istruzioni fisse** (istruzione di sistema, definita nel codice sorgente). Spiegano la struttura di un report o di
   una tabella, la notazione dei riferimenti ai campi, i filtri, le formule e le visualizzazioni consentiti, nonché
   regole come «usare solo tabelle e campi del modello di dati», «in caso di dubbio porre una breve domanda» o
   «preferire i campi salvati come *Einkaufswert* a una formula».
2. **Il modello di dati** (vedere sopra). Il provider lo conserva in cache per alcuni minuti; le richieste successive
   sono così più rapide ed economiche.
3. **La richiesta** con data, lingua e stato attuale dell’editor – così «a linee» modifica la proposta esistente
   invece di ricominciare.

Il modello risponde secondo uno **schema JSON fisso** (nessuna risposta libera). SAFT controlla la proposta come ogni
inserimento manuale: tabelle e campi esistono, la persona può usarli, filtri, formule e visualizzazione sono adatti?
Gli errori tornano **una volta** al modello per la correzione; se in seguito la proposta è ancora non valida, SAFT
segnala «Nessuna proposta valida» e non cambia nulla. Il modello non può quindi creare nulla che la persona non
potrebbe creare anche a mano.

**Buone descrizioni** dicono cosa viene contato o sommato, in base a cosa raggruppare e filtrare e come deve apparire
il risultato: «volume d’acquisto per fornitore per il 2026, decrescente, a barre». Ai termini ambigui («fatturato» in
un magazzino) l’assistente risponde con una domanda. Non può inventare ciò che manca nel modello di dati – aiuta
allora un campo (calcolato) aggiuntivo nel Designer di tabelle, ad es. *Einkaufswert* = `round(menge * einkaufspreis, 2)`.

### Assistente di aiuto

L’assistente di aiuto risponde alle domande sull’uso, ad es. «Come esporto una tabella in Excel?». Risponde solo in base
ai manuali che la persona vede nell’aiuto in linea, nella lingua dell’interfaccia, e rimanda alle sezioni; un clic apre
la sezione nella documentazione. Per domande come «Dove posso …?» rimanda alla pagina del menu della persona. SAFT
rimuove i rimandi a sezioni o pagine inesistenti o che la persona non vede, come pure i link esterni. Se qualcosa non è nei manuali, lo
dice e rimanda all’amministrazione.

- **Le conversazioni** vengono salvate e possono essere riaperte, proseguite ed eliminate; ogni persona vede solo le
  proprie. Al modello vanno solo gli ultimi sei messaggi, i manuali vengono memorizzati nella cache. L’attività di
  sistema **Pulire le conversazioni di aiuto e le sessioni dell’assistente** elimina le conversazioni dopo 180 giorni senza modifiche (regolabile in
  [Attività pianificate](#12-attività-pianificate)); la finestra di aiuto indica il termine.
- **Diritti:** valgono i diritti della persona – anche nella **simulazione di ruolo**: se il ruolo simulato non ha il
  diritto *Assistente IA: Aiuto*, il pulsante manca; altrimenti l’assistente vede i manuali e le tabelle di quel
  ruolo. Le conversazioni e il limite giornaliero appartengono alla persona reale.
- **Plugin:** l’assistente conosce regole di verifica e campi dei plugin, tramite il modello dei dati, solo per nome,
  non la loro regola esatta.

### Assistente · Dati

L’assistente dati aiuta a lavorare con i record dell’app attuale, p. es. «Come trovo le registrazioni senza
giustificativo?». Ha un proprio pulsante con una **stella** accanto a **?** (aiuto) nell’intestazione quando l’IA è configurata,
l’interruttore principale è attivo e la persona ha il diritto *Assistente IA: lavorare con i dati* nell’app attuale.

- **Cosa sa fare:** legge il modello dei dati dell’app nella misura in cui la persona può vedere le tabelle (con
  descrizioni dei campi) e il suo menu, verifica condizioni e formule come un’immissione manuale, **conta i record** e
  determina **indicatori** (compilati, valori distinti, valore minimo e massimo, somma e media) sui record che la persona può vedere,
  e risponde con una spiegazione, una **guida** a passi con link a pagine del suo menu o una **domanda** con risposte proposte come
  pulsanti. Sopra la risposta sono elencati i passi eseguiti (p. es. «Modello dei dati letto», «Condizione verificata
  (2×)»). SAFT rimuove i link a pagine inesistenti o che la persona non vede e i link esterni.
- **Cosa non sa fare:** non modifica nulla da sé e non vede alcun record (righe, nomi, testi). Gli indicatori esistono
  solo per condizioni che si possono filtrare interamente nel database. La scheda Aiuto risponde alle domande sull’uso
  di SAFT.
- **Proporre elaborazioni:** se la persona gli chiede di modificare molti record, prepara un’elaborazione e la presenta
  come proposta; si modifica qualcosa solo dopo l’approvazione della persona. Può mettere in pausa le elaborazioni in
  corso nate dalla conversazione; tutto il resto lo decide la persona (vedi
  [Elaborazioni dell’assistente](#elaborazioni-dellassistente)).
- **Scheda di scelta:** se la persona intende un record preciso («le fatture del cliente Müller»), le mostra una
  scheda con fino a 20 risultati di una condizione, letti con i suoi diritti; lei sceglie con un clic. Il modello viene
  a sapere solo un riferimento come `r1`, mai il record. SAFT inserisce la chiave solo alla proposta di
  un’elaborazione (parametro «Record»), e l’approvazione verifica di nuovo che la persona lo veda.
- **Schede:** i numeri compaiono nella risposta come scheda con il numero esatto e il pulsante **Apri nella vista
  dati**, che apre l’elenco con la condizione come filtro. Se la condizione non si può aprire come filtro (perché una
  parte viene verificata in PHP) o la persona non può più vedere la tabella, la scheda mostra un avviso invece del
  pulsante. In una sessione vecchia il pulsante segue i diritti di oggi; il numero è quello di allora.
- **Tabelle con dati personali:** se una tabella è contrassegnata come *Dati personali* nel designer di tabelle o la
  condizione ne legge una (p. es. «iscrizioni il cui allievo si chiama Meier»), il modello IA vede i conteggi da 1 fino
  a sotto la **soglia** (predefinita 5) solo come «meno di 5» e non vede né somma e media né valore minimo o massimo; 0 e i conteggi più
  grandi restano esatti. La persona vede il numero esatto sulla scheda. Ciò **riduce** il rischio che il modello venga a
  sapere informazioni su singole persone, **ma non anonimizza**: dalle differenze tra più conteggi si possono ancora
  dedurre singoli valori. Per le tabelle non contrassegnate il modello vede numeri esatti.
- **Budget:** ogni sessione ha il *budget di token per conversazione* delle impostazioni; una volta esaurito, la
  persona inizia una nuova sessione.
- **Svolgimento:** ogni domanda è un turno eseguito come lavoro **L’assistente risponde** (visibile sotto **Lavori**).
  Il modello chiama strumenti; SAFT verifica ogni immissione ed esegue lo strumento con i diritti della persona finché
  c’è una risposta. Un turno fa al massimo 12 richieste al modello e 20 chiamate di strumenti; nell’ultima richiesta il
  modello deve rispondere e non può più chiamare strumenti. Se il turno termina comunque a un limite, la chat mostra un
  messaggio e sotto le schede prodotte fin lì; la persona continua nella stessa conversazione. Il limite giornaliero
  conta un turno come una richiesta.
- **Le sessioni** appartengono alla persona e all’app in cui sono iniziate; si possono riaprire, proseguire ed
  eliminare sotto **Sessioni**. L’attività di sistema **Pulire le conversazioni di aiuto e le sessioni dell’assistente**
  le elimina con lo stesso termine delle conversazioni di aiuto.
- **Diritti:** valgono i diritti della persona nell’app, anche nella **simulazione di ruolo**; per il super-admin non
  c’è una regola particolare oltre ai suoi diritti. L’amministrazione dell’app assegna il diritto *Assistente: lavorare
  con i dati* tramite i suoi ruoli.

### Registro e costi

- Ogni richiesta figura nel **registro modifiche** (evento **Assistente IA**) con persona, testo della richiesta,
  risultato (proposta, domanda, errore), modello e **token** consumati (input, output, dalla cache), per l’assistente
  dati anche con il numero di chiamate di strumenti.
- **I costi** vengono fatturati dal provider in base ai token; i prezzi attuali sono sul suo sito web. La parte
  maggiore dell’input è il modello di dati, che grazie alla cache diventa più economico per le richieste successive. I
  costi si controllano con il modello (anche per assistente), la profondità di ragionamento, il limite giornaliero e il
  budget di token per conversazione; un limite di spesa
  nell’account del provider li limita ulteriormente.

> **Prospettiva:** termini specifici dell’organizzazione (ad es. «da noi il fatturato indica il valore d’acquisto
> delle entrate») potrebbero in futuro essere salvati come **indicazioni per l’assistente IA** nelle impostazioni
> dell’applicazione e inviati insieme alle istruzioni fisse. Nel frattempo aiutano etichette e descrizioni chiare
> delle tabelle e dei campi.

## 14. Plugin

I plugin estendono SAFT con pagine e funzioni proprie, ad es. una maschera di inserimento specializzata. Vengono
installati dall’amministrazione di sistema (vedi [Amministrazione di sistema, capitolo 7](SYSADMIN_GUIDE.md#7-plugins));
come si scrive un plugin è descritto nella [guida per sviluppatori](DEVELOPER_GUIDE.md). I plugin sono codice con pieni
diritti – faccia installare solo plugin di fonte affidabile.

**Riconoscere le parti provenienti da plugin:** le pagine di un plugin portano sotto il titolo l’etichetta **«Plugin:
…»** (con simbolo di puzzle; chi può vedere questa pagina vi arriva con un clic), i riquadri della dashboard la portano
sotto il riquadro. I pulsanti nelle tabelle di dati indicano il plugin nel tooltip, i tipi di attività pianificate
portano l’aggiunta «(plugin …)», le regole sotto *Ulteriori verifiche* mostrano simbolo e plugin, le funzioni
dell’editor di formule indicano il plugin nel tooltip.

La pagina **Amministrazione › Applicazione › Plugin** (diritto *Plugin: visualizzare*) elenca i plugin installati:

| Colonna | Significato |
|---|---|
| **Nome**, **Identificativo** | nome e identificativo univoco; sotto la descrizione, il luogo di installazione (file della classe del plugin, ad es. `plugins/lager-umbuchung/src/LagerUmbuchungPlugin.php`) e il pacchetto Composer. I diritti del plugin iniziano con l’identificativo |
| **Versione** | versione installata |
| **Stato** | *attivo*; *inattivo* se al plugin manca qualcosa di cui ha bisogno (vedi **Dipendenze**); *disattivato* se l’amministrazione lo ha disattivato (vedi sotto) |
| **Compatibile** | *Sì* se il plugin corrisponde all’interfaccia dei plugin (API) di questa installazione (o alla versione di SAFT, se ne richiede una); sotto la sua richiesta, ad es. «API ^1.0»; *No* con indicazione di ciò che richiede e di ciò che è fornito; *non indicato* se il plugin non specifica nulla. La versione dell’API fornita compare anche sotto **Documentazione › Informazioni su SAFT XT** |
| **Diritti** | diritti forniti dal plugin |
| **Estensioni** | su quali tabelle il plugin controlla le modifiche, dove mostra pulsanti nelle viste dei dati, nonché i suoi riquadri per la dashboard, funzioni per formule e regole di verifica |
| **Dipendenze** | se le tabelle e i campi del Designer di tabelle necessari al plugin sono presenti (ad es. «4 tabelle presenti»), altrimenti cosa manca; il pulsante accanto apre l’elenco completo con etichette e stato (presente, mancante, disattivato). Se il plugin richiede un altro plugin (ad es. «Richiede il plugin: Trasferimento di magazzino»), compare anch’esso qui – se quello è disattivato o inattivo, anche questo diventa inattivo |
| **Voci di menu** | quante delle voci proposte sono già nel menu |

**Mettere in funzione un nuovo plugin** (diritto *Plugin: gestire*):

1. **Crea voci di menu** riprende nel menu le proposte del plugin, se necessario con un nuovo gruppo. In seguito sono
   normali voci di menu, che può spostare e rinominare sotto **Menu**.
2. Assegnare i diritti del plugin sotto **Ruoli**; compaiono tra i diritti generali come «<nome del plugin>: <diritto>».
   Se il plugin lavora con tabelle del Designer di tabelle, il ruolo ha bisogno anche dei relativi diritti sui dati –
   quali, lo indica la descrizione del plugin.

**Dipendenze e protezione nel Designer di tabelle:** le tabelle e i campi necessari a un plugin installato non possono
essere eliminati, disattivati né rinominati nel Designer di tabelle; per i campi anche il tipo è fisso. L’elenco dei
campi li segnala con un’icona a forma di puzzle, *Disattiva* ed *Elimina* sono in grigio e l’indicazione nomina il
plugin. Etichette, obbligatorietà, visualizzazione e regole restano modificabili. Se a un plugin manca qualcosa – ad
esempio perché è stato installato prima della demo magazzino –, la pagina segnala **Plugin a riposo**: i pulsanti e i
controlli del plugin non si applicano e le sue pagine mostrano cosa manca.

**Manuali dei plugin:** un plugin può fornire una propria guida utente. Compare in **Documentazione** come scheda
aggiuntiva – per le persone con uno dei diritti indicati dal plugin – ed è conoscenza per l’assistente di aiuto. Se il
plugin è inattivo o disattivato, il manuale scompare. I plugin di esempio *Trasferimento di magazzino*, *Tabellone delle
giacenze* e *Scuola di musica: pianificazione* ne forniscono uno ciascuno in quattro lingue. Le regole di verifica dei plugin indicano inoltre, nel Designer
di tabelle sotto **Ulteriori verifiche**, che cosa richiedono.

**Disattivare plugin** (diritto *Plugin: gestire*): **Disattiva** nella riga del plugin lo ferma senza rimuoverlo –
ad esempio per i test o quando due plugin si sovrappongono nelle funzioni. Il simbolo di accensione mostra lo stato – verde attivo, rosso
disattivato –, il suo tooltip cosa fa un clic. La finestra di dialogo mostra prima cosa
viene meno. Finché un plugin è disattivato,

- le sue pagine non sono raggiungibili (nemmeno tramite un indirizzo salvato), i suoi riquadri spariscono dalla
  dashboard e le sue voci di menu vengono nascoste;
- i suoi controlli delle modifiche, i pulsanti nelle viste dei dati, le regole di verifica e le funzioni per formule non
  si applicano, e le attività pianificate dei suoi tipi vengono saltate;
- i plugin che ne hanno bisogno diventano inattivi (la finestra li indica);
- diritti, voci di menu e dati vengono conservati.

**Attiva** ripristina subito tutto. Attenzione ai plugin che controllano o completano le modifiche (colonna
**Estensioni**, «Controlla le modifiche»): ciò che viene inserito nel frattempo non viene controllato o completato
nemmeno in seguito – con l’esempio *Trasferimento di magazzino*, in questo periodo i movimenti non aggiornano la
giacenza. Ogni disattivazione e attivazione è registrata nel registro delle modifiche. L’amministrazione di sistema può
anche attivare o disattivare i plugin dalla console
([Amministrazione di sistema, capitolo 7](SYSADMIN_GUIDE.md#7-plugins)).

**Cosa fanno i plugin nelle viste dei dati:** un plugin può mostrare pulsanti aggiuntivi sopra una tabella o nelle
sue righe e controllare le modifiche. Se rifiuta una modifica, compare «Azione non possibile» con il motivo indicato dal
plugin e non viene salvato nulla – nella vista dei dati come nell’importazione. Questi controlli non valgono durante il
caricamento dei dati demo.

**Scarica contesto sviluppatore** (diritto *Plugin: gestire*): un file ZIP per sviluppatori esterni o agenti IA che
scrivono un plugin per questa installazione – regole, descrizione dell’interfaccia dei plugin e schema delle tabelle
scelte (campi, tipi, valori di elenco, collegamenti, formule, regole), in inglese. Record, utenti e credenziali non sono
mai inclusi, le tabelle collegate solo con i loro campi. I nomi di tabelle e campi possono comunque rivelare segreti
aziendali – trasmettete il file solo a persone autorizzate. Ogni download viene registrato nel registro modifiche.

**Dopo la rimozione di un plugin** restano le sue voci di menu (nascoste) e i suoi diritti. La pagina li segnala allora
come **Residui di plugin rimossi**; **Pulisci** elimina gli elementi selezionati. Le voci di menu sono preselezionate,
i diritti no: i ruoli perdono definitivamente i diritti eliminati, anche se il plugin viene reinstallato in seguito.
La finestra indica per ogni diritto i ruoli che lo possiedono ancora. Se i plugin mancano solo temporaneamente – ad es.
dopo un aggiornamento senza i pacchetti di sviluppo –, reinstallateli prima invece di fare pulizia.

> **Esempio:** il plugin *Trasferimento di magazzino* (nelle installazioni di sviluppo e demo) estende la demo
> magazzino: i movimenti aggiornano la giacenza dell’ubicazione (uscita sempre negativa, entrata positiva; un inventario
> registra l’ultimo conteggio), le giacenze si modificano solo tramite movimenti, la maschera *Trasferimento* e il
> pulsante «Trasferisci» in *Giacenze* spostano merce tra ubicazioni e, se la giacenza totale di un articolo scende
> sotto la scorta minima, compare un avviso nella campanella. Il riquadro *Magazzino: scorta minima* sulla dashboard
> mostra gli articoli interessati. Il plugin *Tabellone delle giacenze* richiede *Trasferimento di magazzino* e mostra la *Matrice delle giacenze* (giacenza per articolo e ubicazione), il *Tabellone delle giacenze* (trasferire la giacenza trascinandola) e il riquadro *Magazzino: giacenza per ubicazione* nonché due tipi di attività pianificate (vedi [capitolo 12](#12-attività-pianificate)). Il plugin *Verifiche svizzere* aggiunge le regole di verifica numero AVS, IBAN, IDI e
> numero postale nonché la funzione per formule `rappen()`.

## 15. App (applicazioni specialistiche)

Un’**app** raggruppa ciò che va insieme: tabelle, menu, report, collegamenti tra tabelle, ruoli e attività pianificate,
ad es. «Magazzino» o «Personale». Ognuno di questi oggetti appartiene esattamente a un’app; utenti, accesso,
impostazioni globali, collegamento IA, connessioni ai database e il resto dell’amministrazione restano comuni a tutte
le app. Contesto e passi successivi (passare da un’app all’altra, dashboard propria, spostamento, pacchetti):
[concetto](../concept/APPS.md) (in tedesco).

**Amministrazione → Applicazione → App** (diritti *App: visualizzare* e *gestire*) elenca le app con il numero delle
loro tabelle, menu, report, collegamenti, ruoli e attività:

| Impostazione | Significato |
|---|---|
| Nome, descrizione | in tutte le lingue |
| Prefisso delle tabelle | anteposto al nome tecnico delle nuove tabelle, ad es. `hr` → `hr_assenze`. Proposto dal nome alla creazione di un’app; una modifica successiva vale solo per le nuove tabelle |
| Versione | testo libero, ad es. «1.2»; figura nell’esportazione e nel nome del file |
| Icona, ordinamento | visualizzazione negli elenchi |

La colonna **Stato** mostra *Attiva*, *Inattiva*, *Rimozione dalle …* o *Rimozione non riuscita* (il messaggio come
tooltip), **Installata** lo stato di partenza di un’app installata e **Indicazioni** avvisi duraturi come «Plugin
mancante: …» o tabelle collegate senza connessione. Il menu delle azioni (tre puntini) contiene **Modello di dati**, **Interfacce**, **Esporta …**, **Aggiorna …**, disattivare/attivare, rimuovere
e – solo per app vuote – **Elimina**; le app con contenuto vengono disattivate e rimosse (sotto).

**Dove si sceglie l’app – e dove deriva:**

| Oggetto | App |
|---|---|
| Tabella (designer di tabelle, importazione da file, connettore di tabelle) | da scegliere alla creazione; obbligatoria se ci sono più app. Cambiare app sostituisce il prefisso nel nome proposto |
| Voce di menu o gruppo di primo livello | da scegliere; senza app la voce appartiene al sistema (ad es. documentazione) |
| Voce di menu in un gruppo | app del gruppo; le voci di dati l’app della loro tabella |
| Report | app della sua tabella di base |
| Collegamento tra tabelle | app della tabella di origine |
| Ruolo | da scegliere (obbligatorio, vedi [Ruoli](#2-ruoli-e-diritti)); i profili non hanno app e hanno un proprio elenco; *super-admin* e *benutzer* sono profili |
| Attività pianificata | relativa a una tabella: la sua app; altrimenti da scegliere; attività di sistema senza app |

Alla **creazione** la selezione **App** è preimpostata con l’app corrente della barra del titolo (con «Vista come ruolo»
con l’app dei ruoli simulati) e resta modificabile: il nome tecnico proposto porta il suo prefisso, il gruppo di menu è
quello predefinito dell’app, così come il prefisso quando si collegano più tabelle insieme. Alla **modifica** l’oggetto
mantiene la sua app; **Copia** su un ruolo riprende l’app del ruolo copiato.

**Confine tra app:** campi di collegamento, collegamenti tra tabelle per i report, «Riprendi da» e le formule sulle
tabelle figlie esistono all’interno di un’app – oltre il confine solo verso tabelle **condivise** (interfacce, sotto).
Il designer di tabelle offre le tabelle della stessa app e le tabelle condivise di altre app con il loro nome. Alla
creazione l’assistente IA delle tabelle prende l’app dal testo (altrimenti quella scelta) e usa solo gruppi di menu di quell’app; crea collegamenti verso tabelle di quell’app o verso tabelle condivise di altre
app (visualizzando solo campi condivisi); nell’adattamento vede solo l’app della tabella. Gli elenchi dell’amministrazione – Designer di tabelle, Connettore di tabelle, collegamenti tra tabelle, ruoli, menu, modelli di
documenti e attività pianificate – scelgono l’app nella selezione **App** sopra la tabella, larga quanto essa (ordine come
nella pagina «App», con il numero di voci); è preselezionata l’app attuale della barra del titolo. Menu e attività hanno inoltre «Sistema» (voci
senza app), tutti gli elenchi «Tutte» con la colonna «App».

**Interfacce:** un’app può **condividere** singole tabelle con tutte le altre app – in sola lettura. Nel Designer di
tabelle (modificare la tabella, sezione **Interfaccia**) attivate «Condividere con altre app» e scegliete i **campi
condivisi** (proposti: quelli ricercabili; l’ID ne fa sempre parte). Le altre app possono allora:

- riferirsi alla tabella con un **campo di collegamento** (nella scelta «Articolo (Gestione magazzino)»); come campi
  visualizzati ci sono solo campi condivisi,
- riprendere un valore condiviso nella propria tabella con **«Riprendi da»**,
- usare i campi condivisi nei **report** tramite un campo di collegamento o un collegamento tra tabelle – senza diritto
  di lettura sulla tabella altrui; da lì non si prosegue nell’altra app, e non è proposta come tabella di base,
- creare **collegamenti tra tabelle** verso la tabella (campo di destinazione: ID o un campo univoco condiviso; la scelta
  nomina l’app).

Creare, modificare o eliminare nella tabella dell’altra app tramite l’interfaccia non è possibile; non ci sono somme su
tabelle figlie di un’altra app, e «Dettagli» offre solo tabelle della propria app. I campi condivisi sono visibili nei
collegamenti a tutti coloro che vedono il proprio record; aprire la tabella altrui stessa (elenco, anteprima) richiede
il suo diritto di lettura – assegnato nel ruolo, sezione «Tabelle condivise di altre app».

Ciò che un’altra app usa – campi di collegamento, collegamenti tra tabelle, campi nei suoi report – è un
**contratto**: la tabella non si può disattivare, eliminare, spostare in un’altra app né
togliere dalla condivisione; i campi usati non si possono eliminare, rinominare, cambiare di tipo né deselezionare (il
selettore è allora bloccato, i campi usati figurano come «Condivisi in modo fisso» sopra la scelta, la sezione nomina gli
utilizzatori); un’app con interfaccia usata non si può rimuovere. Togliere un campo non usato dalla condivisione aumenta
la **versione** dell’interfaccia dell’app. Se l’app che condivide è **disattivata**, i campi che vi rimandano mostrano
«non disponibile» e la scelta resta vuota, i report segnalano «al momento non disponibile» (il super-admin vede ancora i valori); la conferma alla disattivazione lo
segnala. Nella pagina **App** la colonna **Interfacce** mostra il numero di tabelle condivise e l’azione **Interfacce**
(menu a puntini) cosa condivide l’app, chi lo usa e cosa usa lei stessa di altre app.

**Accesso e app attuale:** ha accesso a un’app chi ha un ruolo di quell’app oppure – tramite un qualsiasi ruolo o
direttamente – diritti sui dati di una sua tabella o diritti di un plugin di quell’app; il super-admin ha tutte le app.
Con più app compare in alto il **selettore** (vedi [guida per gli utenti](USER_GUIDE.it.md#cambiare-app)). L’app
attuale determina:

- **Navigazione:** voci di sistema (dashboard, documentazione, report, amministrazione) e i menu di quell’app.
- **Dashboard:** disposizione per app; riquadri dei report solo nella loro app.
- **Report:** elenco e tabelle di base nell’editor di quell’app. I diritti *Report: visualizzare, creare, modificare,
  eliminare, assistente* valgono per app – tramite un ruolo di quell’app o un profilo (ruolo senza app).
- **Documentazione e assistente di guida:** i manuali generali, il manuale di quell’app e quelli dei suoi plugin; con
  «l’assistente di guida conosce il modello dati» solo le tabelle di quell’app.

**Manuale di un’app:** nella pagina **App**, **«Manuale»** carica un file Markdown per lingua (sostituire o rimuovere);
se manca una lingua, vale il tedesco. I titoli di livello 2 e 3 formano l’indice. La demo «Negozio» porta con sé un
manuale. Per una lingua presente la finestra mostra dimensione e ultima modifica, oltre a **«Visualizza»** (apre la
documentazione sulla scheda di quest’app in quella lingua, anche se non è l’app attuale) e **«Scarica»** (file
`<prefisso>-<lingua>.md` da modificare e ricaricare; registrato nel registro delle modifiche).

**Plugin:** un plugin appartiene all’app che contiene tutte le tabelle di cui ha bisogno (ad es. i plugin di magazzino
all’app con le tabelle di magazzino); i plugin senza tabelle valgono per tutte le app. I loro manuali compaiono solo
nella loro app.

**Spostare in un’altra app:** le tabelle cambiano app insieme alle loro voci di menu, ai report (con quella tabella di
base), ai collegamenti tra tabelle e alle attività; dati, file e nomi tecnici restano invariati. Tre vie portano allo
stesso dialogo:

- **Designer di tabelle:** spuntare le tabelle, azione multipla **«Sposta in un’altra app»**.
- **Menu:** su un gruppo di primo livello **«Sposta il gruppo in un’altra app»** – l’intero gruppo si sposta con tutte
  le sue tabelle.
- **App:** su un’app **«Sposta tabelle …»**, ad es. per suddividere «Dati esistenti».

Nel dialogo scegliete l’app di destinazione. Viene controllato lo stato dopo lo spostamento: i riferimenti all’interno
della selezione vanno bene; se un collegamento, un collegamento tra tabelle o un report superasse il confine dell’app,
il dialogo lo indica e non sposta nulla. **«Aggiungi tabelle collegate»** completa la selezione con tutto ciò che va
insieme. Le voci di menu finiscono in un gruppo dell’app di destinazione (predefinito: nuovo gruppo con il nome di
quello attuale); i gruppi vuoti della vecchia app vengono rimossi. Per ogni ruolo con diritti sulle tabelle scegliete:
**nuovo ruolo nell’app di destinazione** (predefinito, nome con il prefisso dell’app di destinazione, ad es.
`vertrieb-lager`), trasferimento a un ruolo esistente dell’app di destinazione – entrambi con i membri, così nessuno
perde l’accesso – oppure rimozione dei diritti. Lo spostamento compare nel registro modifiche. Lo spostamento richiede «App: gestire» nell’app attuale e in quella di destinazione; come destinazione sono offerte solo le app in cui avete il diritto.

**Modello di dati:** mostra il diagramma di tutte le tabelle dell’app con i loro collegamenti (come la pagina «Modello
di dati» di un gruppo di menu, con «Mostra campi»); compaiono solo le tabelle che potete leggere.

**Progettare l’app:** nella pagina **Progettare l’app** l’assistente in modalità *Progettare* elabora il modello dati di
un’app in una conversazione – per una nuova app o come aggiunta a un’app esistente. Richiede un provider IA
configurato e l’assistente IA attivato (vedi [capitolo 13](#13-funzioni-ia)); senza di essi concetto funzionale e
bozza restano visibili e sopra l’anteprima compare un avviso.

- **Aprire:** **«Progettare una nuova app»** in alto nella pagina App (diritto *Assistente IA: Progettista di app*,
  tramite un profilo) oppure l’azione di riga **«Progettare»** di un’app (diritto dell’app *Assistente IA: progettare
  l’app*, oltre alla creazione di tabelle in quell’app). Dopo l’aggiornamento hanno questo diritto dell’app tutti i
  ruoli di un’app che hanno *Assistente IA: Designer di tabelle*.
- **Struttura:** a sinistra ci sono i **passi** *Modello dati*, *Report*, *Menu*, *Ruoli*, *Automazione*, *Modelli di documento* e *Dati di test* con
  il loro stato (aperto, bozza, proposta pronta, creato; prima della creazione di una nuova app «dopo la creazione»),
  il **concetto funzionale** e, per una nuova app, le **bozze**. A destra c’è l’anteprima del passo
  scelto, accanto la conversazione in un pannello che il pulsante **Assistente** apre e chiude.
- **Concetto funzionale:** **«Aggiungere il concetto funzionale»** o **«Sostituire il concetto funzionale»** accetta
  testo in Markdown o un file (Markdown `.md`, testo `.txt` o Word `.docx`); il file riempie il campo di testo, che può
  adattare prima di salvare. Al massimo 60’000 caratteri (circa 20 pagine); oltre, SAFT rifiuta. Ogni salvataggio è
  una nuova **versione**; la pagina mostra quella valida con data e persona, quelle precedenti sotto «… versioni»; **«Ingrandisci»** sulla scheda
  mostra il concetto a schermo intero. Il
  concetto appartiene all’app: tutti coloro che hanno *Assistente IA: progettare l’app* in quell’app lo vedono e lo
  sostituiscono. Per una nuova app appartiene prima alla bozza e passa all’app quando questa viene creata. Il file
  originale fa parte del backup. Il concetto funzionale va al provider IA con ogni domanda (vedi
  [protezione dei dati](#cosa-viene-trasmesso--protezione-dei-dati)) – non vi inserisca dati personali.
- **Conversazione:** descrive l’app o ciò che manca, p. es. «gestione corsi con corsi, partecipanti e iscrizioni»
  oppure «ai progetti manca un budget». L’assistente costruisce il modello dati **tabella per tabella**: nome, prefisso
  e icona dell’app, tabelle con campi, tipi, valori di selezione, collegamenti (nella bozza, verso tabelle dell’app o
  verso tabelle condivise di altre app), campi file, campi calcolati e regole di tabella. Dopo ogni elemento SAFT
  verifica la bozza come durante un’installazione e restituisce gli errori all’assistente. Quando tutto è valido,
  presenta una **proposta**; sotto la sua risposta compare ciò che verrà creato (p. es. «2 tabelle, 5 campi»). Altri
  desideri modificano la bozza; la proposta vale solo per lo stato che ha verificato. Ogni domanda viene eseguita come
  [lavoro](#lavori) **L’assistente risponde**; può ricaricare o lasciare la pagina.
- **Passo Modello dati:** lavora solo sul modello dati. Se qui chiede report, ruoli, menu o modelli, l’assistente
  rimanda al passo corrispondente e non modifica la bozza a tale scopo. Le nuove tabelle vanno automaticamente nel
  gruppo di menu dell’app.
- **Passi dopo il modello dati:** *Report*, *Menu*, *Ruoli*, *Automazione* e *Modelli di documento* sono disponibili non appena l’app
  esiste – anche per app installate o costruite a mano. Ogni passo ha la propria conversazione (la pagina apre la sua
  ultima per l’app e il passo), conosce il concetto funzionale e lo stato dell’app dal database e realizza solo ciò
  che chiede; se chiede in generale («Di quali ruoli ha bisogno l’app?»), propone prima e la lascia scegliere. Una
  volta verificata la bozza, fa una **proposta**; l’anteprima la mostra con i **passi previsti**, e il pulsante del
  passo la applica come lavoro – con backup prima e come adattamento locale, come per un completamento. Le voci di
  menu nuove e rinominate vengono tradotte nel contempo. Se dopo una modifica dell’app la proposta non è più adatta,
  SAFT non la applica.
- **Report** (in più *Report: creare* nell’app): l’assistente fa costruire ogni report dall’assistente dei report;
  l’anteprima indica tabella di base, righe, valori e rappresentazione. **«Creare i report»** li crea condivisi, con
  una voce nel sottomenu «Report» dell’app. Al massimo cinque per proposta; i report esistenti restano invariati.
- **Menu** (in più *Menu: modificare*, per nuovi gruppi anche *Menu: creare*): nuovi gruppi, spostare, riordinare e
  rinominare le voci dell’app e cambiarne l’icona. L’anteprima mostra l’albero dei menu oggi e dopo l’applicazione,
  con contrassegni (nuovo, spostato, rinominato, riordinato, icona); lo spostamento è contrassegnato come delicato,
  perché le persone trovano poi la voce altrove. I menu di sistema come «Report» si possono solo spostare e
  riordinare. Eliminare, disattivare, cambiare destinazione o diritto e i menu di altre app si fanno nell’editor dei
  menu. I ruoli continuano poi a nascondere le stesse voci. **«Applicare i menu»**.
- **Ruoli** (in più *Ruoli: creare* nell’app): solo **nuovi** ruoli, con diritti per tabella, altri diritti funzionali
  (vedere i report, generare e inviare documenti, automazioni personali, esecuzioni e diritti dei plugin dell’app, I
  miei report, assistenti di aiuto e dei dati), voci di menu nascoste e **diritti sulle righe** per vedere e per
  modificare (p. es. «solo i progetti di cui la persona connessa è responsabile» = `responsabile.utente = user()`).
  Deve avere il diritto di assegnare ogni diritto, come nel modulo dei ruoli; SAFT lo verifica per la proposta e di
  nuovo all’applicazione. I diritti di progettazione e amministrazione e le modifiche a ruoli esistenti si fanno nel
  modulo dei ruoli. Il nome di un nuovo ruolo non deve essere già usato nell’installazione. L’anteprima mostra per
  ruolo tabelle e azioni, altri diritti, voci nascoste e il diritto sulle righe come frase. **«Creare i ruoli»** li
  crea **senza membri**; le persone si assegnano nell’elenco dei membri dell’app.
- **Automazione** (in più *Processi: gestire* nell’app): l’assistente propone **copie dei
  [modelli forniti](#modelli-forniti)** per tabelle dell’app («Chiedere un’approvazione», «Chiedere
  un’informazione», «Ricordamelo», «Presa visione») – con i responsabili (ruolo dell’app, persona scelta all’avvio o persona che avvia), una
  scadenza in giorni, un gruppo e una breve descrizione dello scopo della copia in questa app. Ordina inoltre
  elaborazioni e processi in **[gruppi](#panoramica-e-gruppi)**: nuovi gruppi, rinominare, descrivere e riordinare
  quelli esistenti e spostarvi elaborazioni e processi esistenti; le regole non hanno gruppo. Se chiedete in generale
  («Di quale automazione ha bisogno l’app?»), propone prima modelli per tabella e vi lascia scegliere. L’anteprima
  indica il tipo (elaborazione, processo) in ogni riga, i dati chiave delle copie e, apribile, **«Cosa fa il
  processo»** in frasi. **«Creare l’automazione»** crea le copie **inattive e senza approvazione** e traduce nomi e
  descrizioni; le verificate, approvate e attivate sulla pagina del processo e assegnate i diritti di avvio lì o nel
  modulo del ruolo. Il passo modifica regole, elaborazioni e processi esistenti solo nel loro gruppo, mai nel
  contenuto; non elimina, non disattiva e non approva nulla. Al massimo dodici voci per proposta.
  Dove nessun modello è adatto, l’assistente costruisce **regole, elaborazioni e processi dalle vostre parole**, uno
  dopo l’altro, con gli stessi elementi e la stessa verifica degli assistenti sulle pagine di regole, elaborazioni e
  processi (attivazione o selezione, parametri, passi). Ciò che non supera la verifica non entra nella bozza.
  L’anteprima indica per ogni voce tipo e nome, la descrizione e, apribile, **«Cosa fa la regola / l’elaborazione /
  il processo»**. Responsabile è sempre un ruolo, la persona che avvia o un campo persona, mai una persona fissa; una
  pianificazione non ne fa parte e si imposta dopo l’approvazione. Al massimo tre regole, elaborazioni e processi
  descritti per proposta. SAFT forma la chiave dal nome; se ne indicate una voi, viene ripresa se è valida e ancora
  libera. Altrimenti l’assistente dice perché no e quale chiave vale. Se avete anche *Ruoli: modificare*, l’assistente
  propone anche **diritti di avvio per ruolo**: per un’elaborazione, un processo o una regola con pulsante, anche
  nuovi della stessa proposta, o per un intero gruppo (come [«Possono avviare»](#diritti-di-avvio-e-chi-può-cosa)).
  Aggiunge soltanto diritti, non ne toglie e non crea ruoli; se il ruolo ha già il diritto o non ha ancora membri, la
  riga lo segnala. Un diritto di avvio non approva nulla: l’avvio è possibile solo dopo che avete approvato e attivato
  la definizione.
- **Modelli di documento** (in più *Documenti: gestire* nell’app): l’assistente raccoglie i documenti desiderati e fa
  scrivere ogni modello dall’**assistente dei modelli** – dalla conversazione e dal concetto funzionale: destinatario,
  testo con segnaposto, posizioni da una tabella figlia, nome del file e, se desidera un invio, l’e-mail (a, oggetto,
  testo). Si aggiungono la tabella di base e, se desiderato, il campo di archiviazione (un campo file della tabella di
  base che accetta un PDF). L’anteprima mostra per ogni modello un riepilogo (destinatario, numero di segnaposto,
  posizioni, e-mail), la nota dell’assistente dei modelli e, sotto **«Vedere il contenuto»**, il codice sorgente. Ogni
  modello costa una richiesta all’assistente dei modelli; l’assistente · Progettare vede solo il riepilogo, mai il
  contenuto. **«Creare i modelli»** li crea **inattivi**; li verifica nell’editor dei modelli con un record di esempio
  e li attiva lì.
- **Dati di test** (in più *creare* per tabella): l’assistente riempie tabelle dell’app con record **inventati**, adatti
  al concetto funzionale, per poter provare report, modelli ed esecuzioni. Il passo è un **modulo**, non una
  conversazione: le tabelle compaiono nell’ordine calcolato da SAFT (prima le destinazioni dei collegamenti), con
  casella, dati di test presenti e **numero** (predefinito 10, al massimo 50 per tabella e 300 per passaggio); in più
  un’**indicazione per l’IA** (p. es. «progetti del 2026, la maggior parte in corso»). Si può scegliere solo una tabella
  **senza record** (nemmeno nel cestino) eccetto dati di test – nessuna mescolanza con dati reali. Una tabella bloccata
  indica il motivo: record presenti, diritto mancante, collegamento obbligatorio senza destinazione o collegamenti
  obbligatori in cerchio. **«Creare dati di test»** viene eseguito come lavoro **Creare dati di test**: l’IA inventa solo
  valori, date distribuite sugli ultimi dodici e i prossimi sei mesi, valori di scelta (p. es. uno stato) distribuiti,
  nomi e indirizzi inventati. **I collegamenti li stabilisce SAFT** – a dati di test della tabella di destinazione,
  altrimenti a record esistenti che Lei vede (p. es. i dati di base di una tabella *Stato*); i campi persona ricevono
  Lei, le numerazioni le assegna SAFT. Ogni record viene controllato e salvato come a mano (campi obbligatori, regole
  della tabella, plugin, diritti di riga, protocollo delle modifiche); le righe errate tornano una volta all’IA per la
  correzione, ciò che fallisce ancora viene saltato e citato sotto «… righe saltate». L’elenco di una tabella mostra
  **«Contiene N record di test da «Progettare app»»**, il record «Record di test da «Progettare app»». **«Rimuovere i
  dati di test»** (in più *eliminare* per tabella) elimina tutti i dati di test dell’app **definitivamente**, anche dal
  cestino e anche se modificati; un record di test a cui nel frattempo rimanda un record reale resta e viene segnalato.
  I dati di base collegati restano intatti.
- **Ultima applicazione:** se la bozza di un passo è vuota, l’anteprima mostra l’ultima proposta applicata con «Ultima
  applicazione il …» – per il modello dati le tabelle e i campi creati (per una nuova app con diagramma), per i
  modelli con un link all’editor dei modelli. Il passo Menu mostra invece l’albero dei menu di oggi.
- **Nuova app:** l’anteprima mostra nome e prefisso, il modello dati come diagramma e per ogni tabella i campi con
  tipo, collegamento (`→ tabella`), formula (`= …`) o valori di selezione. **Nel database non viene creato nulla.**
  **«Creare l’app»** chiede nome e prefisso (un altro prefisso rinomina le tabelle), traduce le etichette nelle altre
  lingue e crea l’app: tabelle, tabelle di dettaglio, menu con modello dati e un **ruolo funzionale** con tutti i
  diritti sulle nuove tabelle. L’app è poi **attiva**, Lei vi passa e arriva sulla sua pagina «Progettare l’app». Chi
  non è super-admin riceve il ruolo funzionale. Se la traduzione non riesce, l’app viene creata comunque e un avviso ne
  indica il motivo.
- **Completare un’app esistente:** l’assistente **aggiunge soltanto** – nuove tabelle e nuovi campi in tabelle
  esistenti (p. es. una somma sulla nuova tabella figlia). Modificare, rinominare ed eliminare si fanno nel designer di
  tabelle. L’anteprima mostra solo le novità e i **passi previsti**. **«Applicare le aggiunte»** esegue il backup
  dell’app, traduce solo le nuove etichette e crea tabelle e campi; il messaggio indica cosa è nuovo, p. es. «App
  completata: 2 tabelle, 1 campo.» Le aggiunte valgono come adattamento locale: un aggiornamento successivo dell’app le
  mantiene. Se l’app è cambiata dopo la proposta, SAFT non la applica; chieda allora all’assistente di verificarla di
  nuovo.
- **Applicare** viene eseguito come lavoro **Applicare il modello di dati** (tradurre, poi creare) con avanzamento
  nella pagina. Il pulsante con lo stesso nome sotto la proposta nella conversazione apre la stessa finestra.
- **Bozze:** una sessione è visibile solo alla persona che l’ha iniziata. Per una nuova app le Sue bozze sono a
  sinistra; **Nuova bozza** ricomincia da capo, il cestino elimina conversazione, bozza e concetto funzionale della
  bozza. Per un’app esistente la pagina apre la Sua ultima conversazione su quest’app. Le bozze aperte del precedente
  «Progettare con l’IA» compaiono qui come bozze dopo l’aggiornamento, con un avviso; i loro desideri di report
  decadono.
- **In seguito** modifica l’app come qualsiasi altra – a mano nel designer di tabelle o per tabella con **«Adatta con
  l’IA»**, i report con l’assistente nell’editor dei report. Questo conosce il concetto funzionale dell’app se Lei vi ha
  *Assistente IA: progettare l’app*, e crea un report descritto nel concetto quando lo chiede – uno per richiesta.
- **Protezione dei dati e costi:** l’IA riceve la Sua descrizione, il concetto funzionale, la bozza, i nomi delle
  tabelle e dei campi dell’app e la struttura delle tabelle condivise di altre app – mai record. Concetto funzionale e
  stato dell’app vengono memorizzati in cache, il che rende più economiche le domande successive. Ogni domanda conta
  per il limite giornaliero e figura nel registro delle modifiche.

**Esportare:** scarica l’app come **definizione dell’app** (file `<prefisso>-<versione>.saft-app.json`, formato
`saft-app/1`; diritto *App: esportare*). Sempre inclusi: le tabelle con campi, regole e dettagli, i collegamenti di
tabelle e i menu dell’app; a scelta: report (condivisi e propri), ruoli con diritti, attività pianificate, modelli di documento, regole, elaborazioni e processi e manuale. Mai
inclusi: record, carta intestata, credenziali delle connessioni ai database (tabelle collegate solo come riferimento), menu, ruoli e
attività di sistema. Ogni oggetto porta la sua chiave stabile, affinché un’app installata possa essere aggiornata in
seguito. SAFT controlla la coerenza del file prima del download; l’esportazione è registrata nel registro delle modifiche.
Nelle analisi sono inclusi «creato/modificato il e da»; i filtri su **persone specifiche** – anche su campi utente – non vengono esportati (gli utenti esistono solo in questa installazione), «sono io», «è vuoto» e «non è vuoto» restano. I campi utente sono inclusi come tipo di campo, mai con valori. Se l’app contiene campi utente, il pacchetto indica la versione minima di SAFT (`saft_min`, 0.12.0); un pacchetto per una versione più recente viene rifiutato con un messaggio. **Regole, elaborazioni e processi** sono inclusi con la loro **versione approvata** (da SAFT 0.18.0, `saft_min`); la finestra di dialogo nomina sotto la selezione una definizione senza approvazione e la tralascia, le definizioni personali e le proposte dell’assistente non ne fanno mai parte. **Interfacce:** le condivisioni di tabelle e campi e la versione dell’interfaccia sono incluse. Ciò che l’app usa di
altre app figura sotto `requires` (app, versione, tabelle, campi usati). I ruoli portano con sé delle tabelle di altre
app solo il diritto di lettura sulle tabelle condivise; gli altri diritti fuori dall’app non appartengono alla
definizione.

**Installare:** **«Installa app …»** in alto nella pagina (diritto *App: installare*) carica un tale file e mostra
un’**anteprima**: nome, versione e prefisso, cosa verrà creato, impedimenti (in rosso) – ad es. se l’app o una tabella
con lo stesso nome esiste già –, indicazioni (in giallo) e il diagramma delle tabelle. Si installa come:

- **nuova app (come esportata)** – con le stesse chiavi stabili, affinché possa essere aggiornata in seguito; un’app già
  installata viene rifiutata.
- **copia (nuovo nome e prefisso)** – ad es. una copia di prova sullo stesso sistema: le tabelle ricevono il nuovo
  prefisso (`lager_artikel` → `lager2_artikel`), così come tutti i riferimenti a esse (collegamenti, somme nelle formule,
  report, menu, diritti sui dati dei ruoli, tabella di base e sezioni come `{{#lager_positionen}}` nei modelli di
  documento); tutte le chiavi sono nuove.

L’app viene creata **disattivata** – controllarla, poi attivarla. Regole, elaborazioni e processi vengono creati **inattivi e senza approvazione** – controllarli e approvarli sotto *Automazione*; il risultato nomina gli errori di controllo come indicazioni. I loro diritti di avvio seguono i ruoli; se un ruolo riceve il prefisso, i destinatari negli svolgimenti lo seguono. Se la chiave di una regola, elaborazione o processo (p. es. `mahnlauf`) esiste già in un’altra app, l’installazione è impedita; una copia antepone il nuovo prefisso (`lager2_mahnlauf`), anche nelle chiamate di altri processi e nei diritti di avvio. I diritti di sistema di un ruolo del pacchetto non vengono ripresi (indicazione nell’anteprima, nell’aggiornamento
nel piano delle modifiche). Se un nome di ruolo è già preso, il ruolo riceve il
prefisso dell’app (ad es. `vertrieb-lager2`); i report appartengono a chi installa; i campi file arrivano senza file. I
plugin mancanti non impediscono l’installazione; la colonna **Indicazioni** li nomina finché non sono installati. Le
**tabelle collegate** vengono create inattive: se esiste una connessione con lo stesso nome, vengono assegnate a essa e
confrontate con il database, altrimenti restano senza connessione (vedi [Connettore di tabelle](#10-connettore-di-tabelle),
«Senza connessione»). Se la creazione non riesce a metà, l’app resta disattivata e si può smontare con «Rimuovi …». Lo
stato installato viene salvato come **stato di partenza** (colonna **Installata**, ad es. «Installata: 1.2 il 20.11.2026»)
– base per il futuro aggiornamento. L’installazione è registrata nel registro delle modifiche.

**Interfacce richieste:** se l’app usa tabelle di altre app, l’anteprima le elenca sotto «Usa interfacce di altre app»
(ad es. «Gestione magazzino › lager_artikel (campi: artikelnummer, bezeichnung)»). Se una tale tabella manca o se essa
o un campo usato non è condiviso, l’installazione è impedita – installare o condividere prima l’altra app. Se l’altra
app è disattivata o la sua interfaccia ha un’altra versione (ma i campi ci sono), c’è solo un avviso. Una copia
continua a rimandare alla stessa tabella dell’altra app; riprende le proprie condivisioni, con la versione 1.

**Aggiornare:** con **«Aggiorna …»** (menu delle azioni dell’app, diritto *App: aggiornare*) un’app installata viene
portata allo stato di un file più recente della stessa app. Il principio:

```
Sviluppo (fonte) ──Esporta──▶ file 1.0 ──«Installa app», nuova──▶ Produzione
        │ sviluppare oltre                                          ▲
        └──────────Esporta──▶ file 1.1 ───────«Aggiorna …»───────────┘
```

- SAFT riconosce **la stessa app** dalla **chiave dell’app**, ogni oggetto (tabella, campo, report, menu, ruolo …)
  dalla propria chiave – non dal nome. Un campo rinominato resta così lo stesso campo, i dati restano.
- Si può quindi aggiornare solo un’app **proveniente dalla stessa fonte**: installata come «nuova app (come
  esportata)», con le stesse chiavi. Una **copia** (nuovo nome e prefisso) riceve nuove chiavi ed è poi un’app
  indipendente – si aggiorna solo dai propri export, mai l’originale da una copia o viceversa. Per sviluppare una
  versione di test che poi aggiorni l’originale serve un secondo sistema (test) su cui l’app è installata come nuova app.
- **Non modificare mai le chiavi a mano:** se nel file si sostituisce la chiave dell’app, tutte le tabelle del file
  appaiono come nuove e tutte quelle dell’app installata come «rimosse nel pacchetto» – l’aggiornamento le
  disattiverebbe o (su scelta) le eliminerebbe con i loro dati.

**Il piano delle modifiche** confronta tre stati: lo **stato di riferimento** (ultima installazione o aggiornamento,
colonna «Installata»), lo **stato attuale** in SAFT e il **pacchetto**. Ciò che modifica solo il pacchetto viene
ripreso; ciò che è stato adattato solo in SAFT resta; se entrambi hanno modificato la stessa proprietà in modo diverso, è
un **conflitto** – non preselezionato, senza scelta resta lo stato in SAFT. Tabelle e campi creati in SAFT dallo stato
di riferimento e assenti dal pacchetto figurano sotto «Solo in SAFT, resta invariato» e non vengono mai rimossi. Anche
un’app senza stato di riferimento (creata qui) si può aggiornare; ogni differenza è allora un conflitto.

**Regole, elaborazioni e processi nell’aggiornamento:** se il pacchetto modifica uno svolgimento, nasce una nuova versione come **bozza**; la versione approvata continua finché qualcuno approva la bozza. Se una definizione manca nel pacchetto, viene disattivata (preselezionato); l’eliminazione è un passo a sé, distruttivo, bloccato finché ci sono istanze aperte – istanze e protocollo restano anche allora. Una definizione con la stessa chiave in SAFT viene ripresa come descritto sotto. Le **persone specifiche** come destinatari valgono solo in un’installazione: l’esportazione le omette (il dialogo nomina le definizioni interessate), all’installazione scegliete di nuovo i destinatari, e nell’aggiornamento le persone della vostra installazione restano al loro passo.

**Stesso nome in SAFT:** se il pacchetto porta una tabella, un campo, un ruolo o una voce di menu che in SAFT esiste già
con lo stesso nome (creato a mano, non dal pacchetto), l’oggetto viene **ripreso** (passo «esiste già in SAFT –
riprendere», sicuro, preselezionato): riceve la chiave dell’app, dati e riferimenti (diritti sulle righe, formule,
report) restano. Le altre differenze – ad es. etichetta, obbligatorio, valori di scelta o diritti di un ruolo –
appaiono come conflitto; senza scelta resta lo stato in SAFT. Se un campo con lo stesso nome non è compatibile (altro
tipo, collegamento a un’altra tabella, impostazioni che i dati non sopportano) o una tabella con lo stesso nome
appartiene a un’altra app, l’aggiornamento è **bloccato**: il piano indica il motivo sotto «Non possibile», non viene
eseguito né salvato nulla. Rinominate il campo in SAFT e aggiornate di nuovo. Se il nome di un nuovo ruolo esiste fuori
dall’app, riceve il prefisso dell’app, come all’installazione.

L’**anteprima** indica versioni, impedimenti (ad es. file di un’altra app, interfaccia mancante) e avvisi (ad es. nessuna
versione più recente) ed elenca i passi con la loro classificazione:

| Classificazione | Significato | Esempi |
|---|---|---|
| sicuro (preselezionato) | nessun dato toccato | nuova tabella o nuovo campo, etichetta, proprietà, nuovi valori di scelta, ordine |
| delicato (preselezionato) | dati o processi esistenti toccati, nulla va perso | cambio di tipo con valori, nome tecnico, obbligatorio o univoco con dati esistenti, regole del campo violate da valori esistenti, formula, valori di scelta eliminati, regole della tabella, disattivazione; togliere diritti a un ruolo (con numero di persone), rinominare un ruolo, menu in un altro gruppo, destinazione di un collegamento tra tabelle, attivare la scrittura su una tabella collegata; rimuovere un report, un menu, un collegamento tra tabelle, un’attività o un ruolo senza membri |
| distruttivo (non preselezionato) | si perdono dati o accessi | eliminare un campo o una tabella con dati, rimuovere un ruolo con membri – solo con una conferma aggiuntiva |

Se nel pacchetto manca un campo o una tabella con dati, viene prima solo **disattivato** (i dati restano);
l’eliminazione è un passo a sé. Senza dati viene eliminato direttamente. **Non possibili** (con motivo) sono le
modifiche che il Designer di tabelle rifiuterebbe – ad es. un cambio di tipo che perderebbe valori (ad es. «1 valore
supera 30 caratteri») – e le modifiche a interfacce usate da altre app. Vengono aggiornati anche **collegamenti tra tabelle, report, menu, ruoli, attività, modelli di documento, manuale e tabelle collegate** – per
proprietà (ad es. «Report …: nome A → B», «Menu …: gruppo A → B», «Ruolo …: diritti: + …, − …»):

- **Ruoli:** diritti e menu nascosti cambiano come differenza; i diritti fuori dall’app restano. Un nuovo ruolo il cui
  nome è già usato riceve il prefisso dell’app.
- **Report:** quelli nuovi appartengono alla persona che aggiorna; i report personali di altri restano intatti.
- **Menu:** il gruppo è riconosciuto dalla sua chiave – un gruppo rinominato non sposta le sue voci.
- **Modelli di documento:** contenuto, destinatario, nome del file, archiviazione e attivo, proprietà per proprietà. Un
  modello rimosso nel pacchetto viene eliminato; i documenti già generati restano presso i loro record (nota con il
  numero).
- **Non possibile** è rimuovere un collegamento tra tabelle usato da un report che resta o un gruppo di menu con voci che
  restano, così come un’attività di tipo sconosciuto (ad es. da un plugin mancante) o senza la sua tabella o connessione.
- **Tabelle collegate:** solo il lato SAFT (etichette, proprietà delle colonne, diritti di scrittura, esportazione);
  l’aggiornamento non modifica origine, connessione e chiave (avviso). Se una manca nel pacchetto, viene solo
  disattivata.

Se non c’è nulla da fare, il pulsante si chiama **«Chiudi»** – non si crea alcun salvataggio né un nuovo stato di
riferimento.

**Esecuzione:** prima viene creato un salvataggio; poi i passi scelti passano per le operazioni del Designer di tabelle
con tutte le regole di protezione (tabelle collegate, nuove tabelle e campi, modifiche, condivisioni, collegamenti tra tabelle, report, menu, ruoli,
attività, modelli di documento, manuale, infine rimozione, disattivazione ed eliminazione). Dopo, il pacchetto è il nuovo stato di riferimento e la sua versione la versione dell’app. Se un passo
fallisce, l’aggiornamento si interrompe e indica quanti passi sono già stati eseguiti e dove si trova il salvataggio;
scegliendo di nuovo lo stesso file si vede solo il resto. L’aggiornamento figura nel registro delle modifiche.

**Disattivare e attivare:** nel menu delle azioni (tre puntini) di un’app; diritto *App: gestire*. Un’app disattivata
scompare per tutti tranne il super-admin: non più nel selettore, né menu, report o riquadri, nessun accesso alle sue
tabelle (nemmeno tramite link, report o esportazione); le sue attività pianificate vengono saltate (con annotazione).
Dati, ruoli e diritti restano invariati – attivare ripristina tutto. Il super-admin la vede nel selettore con la
dicitura «(inattiva)», ad es. per costruire una nuova app prima di rilasciarla.

**Rimuovere (con contenuto):** solo il **super-admin** – non esiste un diritto per questo, quindi non si può assegnare a
nessun ruolo – e solo per un’app **disattivata**. **«Rimuovi …»** nel menu delle azioni chiede due volte:

1. **Panoramica:** cosa viene eliminato definitivamente (tabelle con numero di record e i loro file, collegamenti del
   Connettore di tabelle – la tabella esterna resta –, voci di menu, report, collegamenti di tabelle, attività, ruoli
   con numero di persone, manuale), chi non avrà più alcuna app e cosa impedisce la rimozione (ad es. plugin che
   necessitano di tabelle dell’app – vanno prima disinstallati). Spunta «controllato».
2. **Confermare:** digitare il nome dell’app.

La rimozione è allora solo **pianificata**: avviene al più presto **10 minuti** dopo – automaticamente con uno
scheduler, senza cron (ad es. web hosting) tramite **«Rimuovi ora»**, che compare allo scadere del tempo. Fino ad allora
**«Annulla rimozione»** la revoca; l’app si può attivare solo dopo l’annullamento. All’esecuzione SAFT salva prima
database e file (come `db:backup`, nome del backup nel messaggio), poi elimina attività, report, collegamenti, menu,
ruoli, tabelle con dati e file, il manuale e l’app; l’app attuale e la disposizione della dashboard delle persone
vengono ripulite. Se un passo non riesce, la pianificazione resta con il messaggio (stato *Rimozione non riuscita*); un
nuovo tentativo riprende. Pianificazione, annullamento e rimozione sono registrati nel registro delle modifiche.

**Backup per app:** **«Backup»** nel menu delle azioni di un’app (diritto *App: eseguire backup*) elenca i backup dei
dati di questa app: momento, tipo (pianificato, manuale, prima dell’aggiornamento, prima della rimozione, prima del ripristino), record, file,
dimensione, versione di SAFT e chi l’ha eseguito. Un backup contiene tutte le tabelle del progettista di tabelle
dell’app con i loro record (cestino compreso), le schede e i contenuti dei loro file e documenti generati e la struttura
dell’app per confronto – ma non i campi calcolati (vengono ricalcolati), le tabelle collegate, gli stati dei dati, il
registro delle modifiche né le altre app. Formato `saft-appdata/1`, un file ZIP per backup in
`storage/backups/apps/<identificativo dell’app>/`, leggibile solo dal server web.

- **«Esegui backup ora»** avvia il backup come [lavoro](#lavori); le app piccole sono pronte in pochi secondi,
  altrimenti si apre la pagina del lavoro con l’avanzamento.
- **Durante il backup l’app è solo in lettura per tutti:** lettura, report ed esportazione continuano; chi salva riceve
  «L’app è in fase di backup …» e salva di nuovo dopo il backup – i dati restano nel modulo. Nessuno modifica la
  struttura dell’app (tabelle, campi) in questo periodo, importazioni, modifiche di gruppo e altri lavori di scrittura
  dell’app non partono, le sue attività vengono eseguite alla prossima scadenza. Le altre app non sono toccate. Se
  all’avvio è già in corso un lavoro di scrittura dell’app, il backup non inizia.
- **Scaricare** ed **Eliminare** solo per il super-admin: i backup contengono tutti i dati personali dell’app. Entrambi
  restano nel registro delle modifiche.
- **Pianificato** tramite l’attività [Backup dell’app](#12-attività-pianificate) (di fabbrica ogni giorno per tutte le
  app). **Prima dell’aggiornamento e della rimozione** SAFT crea, oltre al backup completo, anche un backup dell’app.
- **Conservazione:** i backup pianificati secondo i valori dell’attività, gli altri per app almeno 5 e altrimenti 90
  giorni.

**Ripristinare** (solo il super-admin) riporta i dati dell’app allo stato di un backup. Il lavoro nelle altre app dopo
il backup resta, così come la struttura dell’app, il registro delle modifiche e i contatori delle numerazioni.

1. **«Ripristina …»** su un backup verifica prima senza modificare nulla (per app grandi sulla pagina del lavoro, da cui
   **«Apri anteprima»** riporta indietro). L’**anteprima** mostra per tabella i record oggi e nel backup e quanti
   saranno modificati, ritornano (eliminati definitivamente nel frattempo) e saranno eliminati (nuovi nel frattempo),
   oltre a note e alle **modifiche dopo il backup** per persona e tabella – questo lavoro andrà perso. Casella
   «controllato».
2. **Conferma:** avviso sul blocco, chi ha scritto nell’app negli ultimi 15 minuti, digitare il nome dell’app.

Svolgimento e regole:

- **Durante il ripristino l’app è bloccata per tutti**, anche per il super-admin: le sue tabelle mostrano «Ripristino
  in corso», le sue voci di menu sono nascoste, report e riquadri sui suoi dati ne indicano il motivo, anche in altre
  app. Se è ancora in corso un’importazione o un altro lavoro di scrittura dell’app, il ripristino lo attende fino a 10
  minuti.
- **Prima viene salvato lo stato attuale** (tipo «prima del ripristino»). Se l’inserimento non riesce o il lavoro viene
  annullato, SAFT reinserisce automaticamente questo stato; il lavoro termina allora con «non riuscito, lo stato
  precedente è stato reinserito». Se non riesce neanche questo, l’app resta bloccata, i super-admin ricevono un
  messaggio e l’amministrazione di sistema ripristina un backup con `app:restore … --recover`.
- **Allineamento invece di sostituzione:** i record vengono modificati, inseriti o eliminati in base al loro numero
  (id); quelli uguali restano intatti. I riferimenti di altre app a record esistenti restano quindi. Se un’altra app (o
  una tabella nuova nel frattempo) rimanda a un record che verrebbe eliminato, il ripristino non è possibile –
  l’anteprima indica il punto. Se il backup rimanda a un record di un’altra app che non esiste più, il riferimento
  viene svuotato e citato nel rapporto.
- **Struttura cambiata nel frattempo:** i campi vengono associati tramite il loro identificativo, quelli rinominati
  ritrovano i loro valori. Campi e tabelle rimossi decadono, i campi nuovi mantengono il loro valore nei record
  esistenti. Sono ostacoli un campo obbligatorio nuovo per record che ritornano, valori che non corrispondono più al
  tipo del campo e doppioni in un campo diventato univoco.
- **Senza regole né notifiche:** è un ripristino, non una modifica di merito. Valori predefiniti, controlli dei plugin,
  e-mail e webhook non vengono eseguiti; i campi calcolati vengono ricalcolati dopo. I nuovi record non ricevono mai un
  numero già assegnato; le numerazioni non tornano indietro.
- **Registro:** per tabella una voce «ripristinata dal backup …» con i numeri, visibile nella cronologia di ogni record
  come riga «Ripristinato dal backup del …». **Annullare** nella cronologia e per le modifiche multiple non è più
  possibile per voci precedenti al ripristino. La pagina del lavoro mostra il rapporto.
- I file ritornano se il backup li contiene; i file senza riferimento vengono rimossi più tardi da *Ripulire i file*.

I backup completi precedenti ai backup per app si possono usare solo a
mano: ripristinarli in un database ausiliario vuoto, farvi puntare SAFT ed eseguirvi il backup dell’app.

**Dopo l’aggiornamento:** le installazioni esistenti ricevono un’app «Dati esistenti» con tutte le tabelle, i menu, i
report, i ruoli e le attività esistenti; menu, ruoli e attività di sistema restano senza app. Le nuove installazioni
iniziano senza app; i dati demo creano ciascuno la propria app (Negozio, Magazzino, Ricerca). «Dati esistenti» si suddivide con «Sposta in un’altra app» (sopra).

**Diritti per riga nella demo Scuola di musica:** la demo *Scuola di musica* (dalla versione 1.7) mostra i diritti per
riga con un esempio completo. La tabella *Docenti* ha il campo utente **Account utente**; il ruolo **Lehrperson**
(docente) vede solo i propri corsi (`lehrperson.benutzer = user()`), le relative lezioni, iscrizioni e presenze
(`master(…)`), gli allievi iscritti (`exists(musikschule_anmeldungen, …)`) e il proprio record di docente; può
registrare le presenze e non vede fatture, pagamenti, contratti di noleggio né persone di contatto. Dalla versione 1.8
il ruolo ha anche i diritti *Orario* e *Registrare le presenze* del plugin *Scuola di musica: pianificazione*; le due
pagine mostrano allora solo il proprio insegnamento. Il seeder della demo crea per ogni docente un utente `nome.cognome@musikschule.example` con i ruoli *benutzer* e *Lehrperson* e lo
inserisce nel record del docente. Dalla versione 1.17 si aggiunge il ruolo *Schulleitung* (direzione) con l’utente
`schulleitung@musikschule.example`: legge tutto, gestisce la pianificazione dell’insegnamento (corsi, lezioni,
docenti, aule, semestri), vede le finanze in sola lettura e decide sulla dilazione di pagamento. La password proviene da `DEMO_USER_PASSWORD` nel `.env`, altrimenti è casuale. Senza
accedere come docente: **Visualizza come ruolo …** con *Lehrperson* e come persona p. es. *Luca Moretti* (vedi *Visualizza come ruolo e persona* nel [capitolo 2](#2-ruoli-e-diritti)).

## 16. Documenti

SAFT genera documenti come fatture e lettere in PDF. Impaginazione e contenuto sono separati:

- **Carta intestata** (**Amministrazione → Applicazione → Carta intestata**): sfondo o intestazione con logo,
  carattere, colori, margini e mittente – una volta per l’installazione, se necessario con differenze per app.
- **Modelli di documenti** (**Amministrazione → Applicazione → Modelli di documenti**): ciò che sta sulla carta
  intestata – destinatario, oggetto, posizioni, totali, testi – con segnaposto per i campi di un record.

I documenti si creano nella riga di un record con l’icona **«Crea documento»** – dalle persone con il diritto
*Documenti: generare* nell’app (vedi [manuale utente, sezione 4.10](USER_GUIDE.it.md#410-creare-documenti)).
Per più record alla volta spuntano le righe e scelgono **«Crea documenti»** nell’intestazione della tabella – un PDF
con tutti i documenti o uno ZIP. Ciò avviene come [lavoro](#lavori) senza limite; l’amministrazione di sistema può
fissarne uno con `DOCUMENTS_BATCH_MAX`.

### Carta intestata

**Per chi vale:** In alto, sotto **Carta intestata per**, scegliete **Tutte le app (installazione)** oppure un’app. La
carta intestata dell’installazione vale per tutte le app. Un’app definisce solo le sue **differenze**: i campi vuoti
riprendono il valore dell’installazione, mostrato in grigio – così la scuola di musica può avere un proprio logo e
riprendere tutto il resto. **Rimuovere le differenze** (solo per un’app) cancella impostazioni e file dell’app; poi vale
di nuovo la carta intestata dell’installazione. Se un’app viene rimossa, anche la sua carta intestata viene cancellata.

**Diritti:** La carta intestata dell’installazione la modifica chi ha *Impostazioni globali: modificare*; quella di
un’app chi ha in quell’app il diritto *Documenti: gestire* (tramite un ruolo dell’app, vedi
[capitolo 15](#15-app-applicazioni-specialistiche)).

| Sezione | Impostazioni |
|---|---|
| **Carta intestata** | **Carta intestata prima pagina (PDF)** e **Carta intestata pagine seguenti (PDF)**; senza PDF, **Logo** e **Altezza del logo** |
| **Carattere e colori** | Carattere aziendale **normale**, **grassetto** e **corsivo** (.ttf); **Colore primario**, **Colore secondario**, **Colore del testo** |
| **Impaginazione** | Margini in mm per **Prima pagina** e **Pagine seguenti**; **Campo indirizzo** a sinistra o a destra; **Riga del mittente** |
| **Mittente** | Ditta, indirizzo, numero IVA, IBAN, contatto – compaiono nell’intestazione e sono disponibili nei modelli come segnaposto. Sotto, **Per la fattura QR**: via, numero civico, NPA, località, paese e QR-IBAN (vedi [Fattura QR](#fattura-qr)) |
| **Archiviazione** | **PDF/A-3b** (attivo per impostazione predefinita); per un’app: *come l’installazione*, *attivo* o *disattivo* |

### Carta intestata come PDF

La carta intestata è più fedele se arriva già impaginata come PDF (p. es. da InDesign, Affinity o Word). SAFT la pone
sotto ogni pagina: la pagina 1 del file sotto la prima pagina, la pagina 2 sotto le pagine seguenti. Un file proprio per
le pagine seguenti sostituisce la pagina 2; senza nessuno dei due, le pagine seguenti restano vuote. Al salvataggio SAFT
verifica il file: un PDF che non si può leggere (p. es. criptato) viene rifiutato; appare una nota se non è in formato A4
o – con PDF/A – se contiene probabilmente trasparenze (ombre, superfici semitrasparenti). Esportare una tale carta
intestata senza trasparenza, p. es. come PDF/X-1a o PDF/A.

I **margini** dell’impaginazione determinano dove sta il testo – sceglierli in modo che non finisca su logo, linee o piè
di pagina della carta intestata. SAFT pone il piè di pagina con **Pagina x / y** in basso a destra.

### Senza carta intestata PDF: intestazione con logo

Senza PDF, SAFT pone sulla prima pagina una semplice **intestazione** con logo e mittente (ditta, indirizzo, contatto) –
sul lato **opposto al campo indirizzo**: campo indirizzo a destra (Svizzera), intestazione a sinistra; campo indirizzo a
sinistra (DIN 5008), intestazione a destra. Se l’intestazione scende più in basso del margine superiore, il contenuto
inizia sotto di essa.

- **Logo:** SVG, PNG o JPEG, al massimo 1 MB. Un SVG viene ripulito al salvataggio (senza script né riferimenti
  esterni); convertire il testo in tracciati, altrimenti appare nel carattere predefinito. Ritagliare prima lo spazio
  vuoto attorno al disegno, altrimenti il logo non è allineato con il mittente. SAFT incorpora le immagini grandi
  ridotte a 1000 pixel di larghezza.
- **Altezza del logo:** da 5 a 40 mm, predefinita 15 mm. La larghezza deriva dalle proporzioni, al massimo 80 mm – un
  logo più largo viene ridotto di conseguenza.
- I logo PNG e GIF richiedono l’estensione PHP **gd**; se manca sul server, una nota lo segnala al salvataggio (vedi
  [Appendix C, section 1](INSTALL_PRODUCTION.md#1-what-the-server-must-offer)).

### Carattere, colori e campo indirizzo

- **Carattere aziendale:** file TrueType (.ttf); la sua licenza deve consentire l’incorporazione nei PDF. SAFT verifica
  al caricamento se il file è utilizzabile. Grassetto e corsivo sono facoltativi – se mancano, appare il carattere
  normale. Senza carattere aziendale: DejaVu Sans.
- **Colori:** Il **colore primario** colora titoli e intestazioni delle tabelle, il **colore secondario** la riga del
  mittente, le linee, il piè di pagina e i testi piccoli, il **colore del testo** il testo corrente.
- **Campo indirizzo:** in una posizione fissa per buste a finestra – **a sinistra** secondo DIN 5008 (20 mm dal bordo
  sinistro, 45 mm dal bordo superiore), **a destra** secondo l’uso svizzero (118 mm e 50 mm). Sopra, in piccolo, la
  **riga del mittente**; se lasciata vuota, SAFT la compone da ditta e indirizzo. Il contenuto inizia sotto il campo
  indirizzo.

### PDF/A e pagina di prova

**PDF/A-3b** è il formato per l’archiviazione a lungo termine: caratteri incorporati, profilo colore incluso, nulla da
Internet. È preimpostato per l’installazione e si può cambiare per app.

**Pagina di prova** (in alto a destra) scarica un PDF dallo stato **salvato** – prima salvare, poi verificare. Mostra
campo indirizzo, carattere, colori, una tabella di posizioni su due pagine (con intestazione della tabella ripetuta) e
testo fittizio, così si vedono la prima pagina e le pagine seguenti.

### Modelli di documenti

Un modello si riferisce a un’**app** e a una **tabella di base**, p. es. «Fattura» a *Giustificativi*. L’elenco mostra
i modelli dell’app scelta nella selezione **App** sopra di esso; **Duplica** crea una copia da adattare. Le app dimostrative portano un modello ciascuna:
**Rechnung** (fattura) nel negozio di chitarre e **Semesterrechnung** (fattura semestrale) nella scuola di musica. Se un’app o la tabella di base viene cancellata, anche i suoi modelli vengono cancellati.

| Campo | Significato |
|---|---|
| **Nome** | univoco per app |
| **App**, **Tabella di base** | Il modello vale per i record di questa tabella; le sue tabelle figlie (p. es. posizioni) vi sono disponibili |
| **Punto di partenza** | solo alla creazione: *Vuoto*, *Lettera*, *Fattura* o *Scheda (tutti i campi)*. SAFT lo costruisce dai campi della tabella di base non appena è scelta – *Fattura* prende la prima tabella figlia come posizioni e gli importi calcolati come totali |
| **Nome del file** | senza `.pdf`, con segnaposto, p. es. `Fattura-{{belegnummer}}`; SAFT sostituisce i caratteri non ammessi dai file system |
| **Lingua da campo** | un campo con `de`, `en`, `fr` o `it` (p. es. lingua di corrispondenza); numeri, date e valori di selezione appaiono allora in questa lingua. Vuoto: la lingua della persona. Il testo fisso del modello resta com’è |
| **Deposito nel campo file** | un campo file della tabella di base che ammette il PDF: alla creazione «Depositare nel campo …» è preselezionato e il documento si aggiunge al record come nuovo file protetto da scrittura (il deposito richiede in più il diritto di modificare il record). Vuoto: solo scaricare |
| **Formati** | **PDF** (predefinito), **Word (DOCX)** o **PDF e Word**. Con entrambi, il formato si sceglie alla creazione |
| **E-mail a** | indirizzo con segnaposto, p. es. `{{kunde_id.email}}` o `{{#kontaktperson}}{{email}}{{/kontaktperson}}{{^kontaktperson}}{{schueler.email}}{{/kontaktperson}}`; più indirizzi separati da virgole. Vuoto: nessun invio |
| **Risposta a** | facoltativo: indirizzo per le risposte (fisso o con segnaposto), altrimenti l’indirizzo mittente |
| **Oggetto**, **testo dell’e-mail** | testo semplice con segnaposto; il PDF viene allegato. L’anteprima mostra l’e-mail per il record di esempio |
| **Attivo**, **Ordine** | per la scelta al momento della creazione |
| **Destinatario (campo indirizzo)** | una riga per ogni riga dell’indirizzo con segnaposto; le righe vuote vengono omesse. SAFT lo pone nel campo indirizzo della carta intestata, il contenuto inizia sotto. Vuoto: nessun campo indirizzo |
| **Contenuto (HTML)** | il testo del documento in HTML con segnaposto, nell’editor di codice con evidenziazione; le righe lunghe vanno a capo. **«Indentare l’HTML»** dispone il contenuto come i punti di partenza (tabelle ed elenchi su più righe, una riga per riga di tabella, paragrafo o titolo, sezioni `{{#…}}` indentate); il documento resta uguale e si salva con «Salva». Le proposte degli assistenti arrivano già indentate così |

**Diritti:** I modelli li modifica chi ha nell’app il diritto *Documenti: gestire*; l’elenco mostra solo queste app. I
segnaposto mostrano solo ciò che la persona può leggere (vedi sotto).

**Versione Word:** Se il modello ammette Word, dallo stesso contenuto nasce un file DOCX da rielaborare: intestazione con
logo e mittente (invece di una carta intestata PDF, che Word non riprende come sfondo), campo indirizzo nello stesso
punto, tabelle con i formati delle classi (`positionen` con intestazione ripetuta, `summe`, colori), numeri di pagina
nel piè di pagina; carattere Arial. Un logo SVG e la fattura QR esistono solo nel PDF. I file Word vengono solo
scaricati – mai depositati né inviati per e-mail: il PDF resta la versione vincolante. Nell’azione multipla arrivano in
uno ZIP. Nella cronologia compare «Documento generato» con formato DOCX.

**Invio per e-mail:** Chi ha in più *Documenti: inviare* nell’app vede alla creazione l’interruttore **«Inviare per
e-mail»** – singolarmente con destinatario, oggetto e testo modificabili e «Copia a me», nell’azione di gruppo per ogni
record all’indirizzo del modello. Dopo l’installazione nessuno tranne il super-admin ha questo diritto; viene assegnato
consapevolmente, perché le e-mail escono dall’organizzazione. I documenti inviati vengono depositati se il modello ha un
campo file e la persona può modificare il record. Se l’indirizzo viene da un collegamento (`kunde_id.email`), la
persona deve poter leggere la tabella collegata – altrimenti resta vuoto. Server di posta:
[capitolo 7](#7-impostazioni-globali).

**Assistente IA:** Con il diritto *Assistente IA: Documenti* nell’app, il pulsante **Assistente** in alto a destra apre
il pannello **«Descrivere il modello»** accanto al modulo (scegliere prima app e tabella di base) – p. es. «Sollecito con posizioni aperte e pagamento a 10 giorni», poi
«aggiungere una colonna sconto». Una proposta sostituisce destinatario, contenuto e nome del file (alla creazione anche
il nome) e, se desidera un invio per e-mail, destinatario, oggetto e testo dell’e-mail; l’anteprima la mostra subito; viene salvata solo con il modello. **Annulla** ripristina lo stato precedente,
**Ricominciare** avvia una nuova conversazione. Nella cronologia l’IA lascia una breve nota, p. es. quando un importo richiesto
manca come campo calcolato nella tabella. Al fornitore vanno solo la descrizione, il modello e i campi della tabella di
base, dei suoi collegamenti e delle tabelle figlie (valori di scelta solo con «Trasmettere i valori dei campi di
selezione») – mai record. Errori della verifica e avvisi PDF (p. es. flexbox) tornano una volta all’IA per la
correzione. Configurazione, limite giornaliero e protocollo come per gli altri assistenti ([capitolo 13](#13-funzioni-ia)).
I nuovi modelli iniziano nell’app scelta nell’elenco.

**Impaginare:** Carattere, colori, intestazione e piè di pagina vengono dalla carta intestata. Il modello usa a tal
fine delle classi: `primaer`, `sekundaer` (colori), `klein` (piccolo), `fett` (grassetto), `rechts` (a destra); una
tabella con la classe `positionen` riceve un’intestazione colorata ripetuta su ogni pagina, una riga con la classe
`summe` una linea sopra. Colonne e impaginazioni si costruiscono con tabelle (larghezze con `width="40%"`); il PDF non
visualizza flexbox, grid, `float` né `position`. Immagini solo incorporate (`data:image/…`), nulla da Internet.

### Segnaposto

Un segnaposto tra doppie parentesi graffe mostra il valore **come in SAFT**: numero con separatore delle migliaia,
data, denominazione del valore di selezione, visualizzazione del collegamento – nella lingua del documento. La
**scelta dei campi** accanto all’anteprima inserisce i segnaposto al cursore con un clic, nel destinatario o nel
contenuto.

| Scrittura | Significato |
|---|---|
| `{{belegnummer}}` | campo della tabella di base |
| `{{verantwortlich}}`, `{{verantwortlich.email}}` | campo utente: nome della persona (utente eliminato come nell’elenco) o la sua e-mail, p. es. come destinatario di un’e-mail |
| `{{kunde_id}}`, `{{kunde_id.ort}}` | visualizzazione del collegamento o campo del record collegato (fino a tre passi, p. es. `{{kunde_id.firma_id.ort}}`) |
| `{{#gitarren_buchungen}} … {{/gitarren_buchungen}}` | ripetere per ogni record figlio (p. es. una riga di tabella per posizione), nell’ordine di registrazione; all’interno i campi della tabella figlia |
| `{{#bemerkung}} … {{/bemerkung}}` | solo se il campo ha un valore (sì/no: se sì) |
| `{{^gitarren_zahlungen}} … {{/gitarren_zahlungen}}` | solo se non ce ne sono o il campo è vuoto |
| `{{absender.firma}}`, `{{absender.iban}}` | mittente dalla carta intestata: `firma`, `adresse`, `mwst`, `iban`, `kontakt` |
| `{{heute}}` | data della generazione |

I **formati** seguono una barra verticale e iniziano con la maiuscola – così SAFT non li confonde mai con un campo:

| Formato | Risultato |
|---|---|
| `{{summe \| CHF}}` | importo con due decimali: 1'234.50 |
| `{{menge \| Zahl}}`, `{{menge \| Zahl:2}}` | numero come salvato o con il numero di decimali |
| `{{datum \| Datum}}`, `{{datum \| DatumLang}}` | 22/11/2026 o 22 novembre 2026 |
| `{{bemerkung \| Zeilen}}` | mantenere gli a capo (testo su più righe, indirizzo) |
| `{{status \| Roh}}` | valore salvato invece della visualizzazione |
| `{{name \| Gross}}` | MAIUSCOLE |

Totali, IVA e simili li calcolano i **campi calcolati** delle tabelle – il modello li mostra soltanto. Così documento e
schermo mostrano gli stessi importi. I numeri di pagina li pone SAFT nel piè di pagina.

**Diritti:** Campi collegati e record figli appaiono solo se la persona che genera il documento può leggerne la
tabella; altrimenti restano vuoti. La visualizzazione di un collegamento (`{{kunde_id}}`) appare sempre.

### Verifica e anteprima

L’**anteprima** a destra mostra il PDF con un **record di esempio** (predefinito: il più recente con i campi del destinatario compilati) e si aggiorna circa
un secondo e mezzo dopo l’ultima immissione – con lo stato non salvato. Gli errori appaiono in rosso al posto
dell’anteprima, con il numero di riga. Se il destinatario resta vuoto per il record scelto (p. es. un giustificativo
senza cliente), ciò è indicato sopra l’anteprima.

Al **salvataggio** SAFT verifica il modello:

- **Errori** – salvataggio impossibile: segnaposto sconosciuti (anche campi di una tabella figlia fuori dalla sua
  sezione), formati sconosciuti, sezioni non chiuse o chiuse male, più di tre passi tramite collegamenti, modelli
  parziali (`{{> …}}`).
- **Note** dopo il salvataggio: flexbox, grid, `float`, `position` e `@media` non hanno effetto nel PDF; le immagini
  esterne non vengono caricate; SAFT rimuove script, frame e fogli di stile esterni.

I segnaposto non eseguono codice; un modello può solo mostrare dati, non modificarli.

### Fattura QR

Un modello può aggiungere in basso la **sezione pagamento con ricevuta** della fattura QR svizzera (sezione **«Fattura
QR»** del modello, interruttore **«Allegare fattura QR»**). SAFT segue le *Swiss Implementation Guidelines fattura QR*
di SIX (versione 2.4): Swiss QR Code di 46 × 46 mm con croce svizzera, carattere Liberation Sans, linee di separazione
con forbici.

| Impostazione | Significato |
|---|---|
| **Sezione pagamento** | **Su un’ultima pagina propria** (senza carta intestata) o **in fondo all’ultima pagina se c’è spazio** – se il contenuto arriva nei 105 mm in basso, va su una pagina propria |
| **Importo** | con segnaposto, p. es. `{{offen \| Roh}}`; «1'234.50» e «1234,50» vengono letti. Vuoto: campo da compilare |
| **Valuta** | CHF o EUR |
| **Riferimento** | p. es. `{{belegnummer}}`. Con un IBAN normale SAFT ne forma un **riferimento RF** (ISO 11649, lettere e cifre), con un **QR-IBAN** un **riferimento QR** dalle cifre (al massimo 26, con cifra di controllo). Vuoto: senza riferimento (solo con IBAN normale) |
| **Comunicazione** | informazione supplementare per chi paga, al massimo 140 caratteri |
| **Debitore** | nome, via, numero civico, NPA, località, paese – di solito tramite il collegamento al cliente. Senza nome, NPA o località: campo da compilare |

Il **beneficiario** è il mittente della carta intestata: ditta, IBAN o **QR-IBAN** e l’indirizzo sotto **«Per la fattura
QR»** (via, numero civico, NPA, località, paese; paese vuoto = CH). Se via, NPA e località lì sono vuoti, SAFT li prende
dal campo **Indirizzo** se l’ultima riga è «NPA località» (p. es. «8610 Uster», anche «CH-8610 Uster»). Il nome deve
corrispondere al titolare del conto presso la banca.

**Numero civico:** Lo standard richiede via e numero civico separati. Se il campo del numero civico è vuoto, SAFT separa
dal nome della via un numero alla fine («Bahnhofstrasse 12a», «Hauptstrasse 3-5») o all’inizio («12, rue du Lac»);
una casella postale resta com’è. Se il nome della via stesso termina con un numero, indicate il numero civico nel suo
campo – per il debitore p. es. con un campo a sé nella tabella dei clienti.

**IBAN e QR-IBAN:** L’IBAN deve essere svizzero o del Liechtenstein (CH/LI); SAFT verifica le cifre di controllo al
salvataggio della carta intestata. Il **QR-IBAN** (posizioni 5–9 tra 30000 e 31999) lo fornisce la banca; con esso i
pagamenti si attribuiscono automaticamente tramite il riferimento QR. Vale **solo per il CHF** – per fatture in EUR SAFT
usa sempre l’IBAN normale con riferimento RF.

Gli **errori** (p. es. «Per la fattura QR mancano nella carta intestata: NPA, Località», IBAN non valido, importo che non
è un numero) compaiono nell’anteprima del modello e nella finestra «Crea documento»; il documento allora non viene
creato. Per verificare, scansionate il PDF sullo schermo con l’app bancaria – non viene pagato nulla.

### Trasmettere con l’app

I modelli di documento fanno parte della **definizione dell’app** (parte «Modelli di documenti» all’esportazione,
preselezionata; vedi [App](#15-app-applicazioni-specialistiche)): accompagnano l’app su un altro sistema e vengono
aggiornati con l’aggiornamento. In una copia dell’app, la tabella di base e le sezioni (`{{#…}}`) ricevono il nuovo
prefisso. La **carta intestata** non è inclusa – appartiene al sistema su cui gira l’app. Se dopo l’installazione un
modello non è più adatto (p. es. manca un campo), viene creato comunque; il messaggio dopo l’installazione o
l’aggiornamento indica gli errori, e il modello si può salvare di nuovo solo dopo averlo adattato.

## 17. Elaborazioni (automazione)

Un’**elaborazione** tratta una selezione di record di un’app secondo passi fissi: chiedere parametri, selezionare
record, mostrare un’anteprima e, dopo la conferma, eseguire gli stessi comandi per ogni risultato – ad esempio i
solleciti di pagamento per le fatture scadute. Come si avvia un’elaborazione è descritto nel
[manuale utente 4.12](USER_GUIDE.it.md#412-avviare-elaborazioni). Le elaborazioni appartengono a un’app e fanno
parte della definizione dell’app con la loro versione approvata (parte «Regole, elaborazioni e processi», vedi *Esportare* per le app); la demo Scuola di musica porta così i suoi solleciti e la sua fatturazione da 1.13.

**Menu:** **Automazione › Elaborazioni** (primo livello). L’elenco mostra per ogni elaborazione nome, app, attiva,
versione approvata e più recente e l’ultima istanza. Chi gestisce vede tutte le elaborazioni delle sue app; chi può
solo avviare vede solo quelle.

### Creare un’elaborazione

**«Nuovo»** chiede l’**app**, la **chiave** (minuscole, cifre e «_»; fissa dopo la creazione), il **nome** e la
**descrizione** nelle lingue dell’applicazione e la **definizione (JSON)** nel formato `saft-process/1`. La
descrizione compare in cima al riepilogo e nel dialogo di avvio: descrivete in una o due frasi cosa fa l’elaborazione
dal punto di vista professionale. Un esempio, i solleciti della scuola di musica (abbreviato):

```json
{
  "format": "saft-process/1",
  "kind": "run",
  "trigger": { "on": "manual" },
  "params": [
    { "name": "stichtag", "type": "date", "default": "today()", "label": { "de": "Stichtag", "en": "Reference date" } },
    { "name": "gebuehr", "type": "number", "default": "10", "label": { "de": "Mahngebühr in CHF" } }
  ],
  "effect": [
    { "command": "record.search", "table": "musikschule_rechnungen" },
    { "command": "record.update", "table": "musikschule_rechnungen" },
    { "command": "notify" }
  ],
  "steps": [
    { "id": "auswahl", "block": "select", "table": "musikschule_rechnungen", "as": "rechnungen", "order": ["faellig_am"],
      "where": "status = 'versendet' and offen > 0 and (isblank(mahnstufe) or mahnstufe < 3) and faellig_am < add_days(param(stichtag), -30)" },
    { "id": "vorschau", "block": "preview", "of": "@rechnungen", "show": ["rechnungsnummer", "faellig_am", "offen", "mahnstufe"] },
    { "id": "je_rechnung", "block": "foreach", "in": "@rechnungen", "do": [
      { "id": "dritte_mahnung", "block": "if", "condition": "coalesce(mahnstufe, 0) = 2", "then": [
        { "id": "melden", "block": "command", "command": "notify", "to": { "starter": true },
          "title": { "de": "Rechnung {{rechnungsnummer}}: dritte Mahnung" } } ] },
      { "id": "mahnen", "block": "command", "command": "record.update",
        "values": { "mahnstufe": "coalesce(mahnstufe, 0) + 1", "gemahnt_am": "param(stichtag)",
                    "mahngebuehr": "coalesce(mahngebuehr, 0) + param(gebuehr)" } } ] }
  ]
}
```

- **`params`:** dati del dialogo di avvio con `name`, `type` (`date`, `number`, `text`, `boolean`, `record`),
  opzionalmente `default` (valore fisso o `today()`), `required` e `label` (etichetta per lingua; senza, compare il
  nome). Nelle formule un parametro si scrive `param(nome)`. Un parametro **`record`** nomina con `table` una tabella
  dell’app e con `display` i campi che la scelta mostra; il dialogo di avvio offre solo i record che la persona che avvia
  vede. Non ha valore predefinito; nelle formule è la chiave del record (`semester = param(semester)`).
  Un parametro **`person`** offre i membri attivi dell’app (con ricerca), per un processo per un record solo quelli che
  possono leggere il record; non ha valore predefinito, nelle formule è l’ID della persona, nel segnaposto
  `{{param(nome)}}` il suo nome, e `to: { "user": "param(nome)" }` la rende destinataria. Un parametro **`text`** può
  avere un **elenco di scelta**: `options` con valori fissi (`["alta", "normale"]` o `{ "value": …, "label": { "it": … } }`)
  oppure `options_of` con `{ "table": …, "field": … }` per le opzioni di un campo di selezione. Il dialogo di avvio
  mostra allora una scelta, un valore predefinito deve essere nell’elenco e ogni altro valore viene rifiutato
  all’avvio.
- **`steps`:** esattamente un **`select`** (tabella dell’app e selezione come condizione di formula come nella modifica
  multipla, più `order`), al massimo un **`preview`** con le colonne in `show`, esattamente un **`foreach`** con i passi
  per risultato: **`command`** (`record.create`, `record.update`, `record.delete`, `record.restore`, `notify`, `task.create`, più i
  comandi su insiemi e documenti della sezione seguente) e **`if`** con `condition`, `then` ed `else`. Ogni blocco ha
  un `id` univoco. I valori in `values` sono formule con i campi del risultato, `param(…)` e `@nome.campo` (un record
  creato con `as`). `as` sul `foreach` nomina il risultato stesso (`@schueler`, `@schueler.rechnung_an`). `on_error`
  sul `foreach` sceglie cosa succede dopo un errore su un risultato: `continue` (predefinito), `pause` o `fail`.
- **`effect`:** l’**effetto dichiarato** – quali comandi servono all’elaborazione su quali tabelle, la lettura come
  `record.search`. L’elaborazione lavora solo con questi diritti (vedi sotto).
- **`limits`:** opzionalmente `max_records` (al massimo tanti record scritti) e `max_notifications`. Raggiunto un
  limite, l’elaborazione si sospende; non accetta più risultati del limite della modifica multipla (predefinito 5000,
  `APP_DATA_BULK_MAX`). `expire_hours` (da 1 a 720) sostituisce, per questa elaborazione, il tempo di attesa delle
  impostazioni dell’app (predefinito 24 ore) dopo il quale un’istanza in attesa o sospesa scade.

Le elaborazioni per tutti leggono i campi di un record collegato (`collegamento.campo`, p. es. `kunde.gebuehr` o
`{{kunde.name}}`) senza i diritti sulle righe della persona; la tabella collegata va nell’effetto con `record.search`,
anche se la legge solo la selezione. Le elaborazioni personali, le esecuzioni singole e le proposte dell’assistente li
leggono **con i diritti della persona**: se non può vedere la tabella collegata, la formula non è valida. Se i suoi
diritti sulle righe nascondono il record collegato, quel risultato fallisce con «Un record collegato non è visibile o è stato eliminato»; nella selezione il campo vale
come vuoto. Un collegamento vuoto non è un errore, il valore è allora vuoto.

Se la selezione di un’elaborazione o di una regola di una versione precedente usa un campo di un record collegato e la
sua tabella manca nell’effetto, il risultato del controllo lo indica. Aggiungete `record.search` e approvate la nuova
versione.

`user()` e `has_role()` non sono possibili nelle elaborazioni. I confronti con un campo vuoto non sono soddisfatti; per
nuovi campi senza valore scrivete `isblank(campo) or …` nella selezione e `coalesce(campo, 0)` nei valori.

### Insiemi e documenti

Tre comandi agiscono per risultato su più record o creano documenti. Un esempio è la **fatturazione** della scuola di
musica: per ogni allievo con iscrizioni aperte di un semestre, una fattura con una posizione per iscrizione, poi la
fattura semestrale (abbreviato):

```json
{ "id": "je_schueler", "block": "foreach", "in": "@schueler", "as": "schueler", "do": [
  { "id": "rechnung", "block": "command", "command": "record.create", "table": "musikschule_rechnungen", "as": "rechnung",
    "values": { "datum": "param(datum)", "status": "'versendet'", "schueler": "id", "kontaktperson": "rechnung_an" } },
  { "id": "positionen", "block": "command", "command": "record.create_each", "children": "musikschule_anmeldungen",
    "where": "status = 'aktiv' and isblank(rechnung) and semester = param(semester)",
    "table": "musikschule_rechnungspositionen",
    "values": { "rechnung": "@rechnung", "kurs": "kurs", "menge": "1", "rabatt_prozent": "rabatt_prozent" },
    "then": { "rechnung": "@rechnung" } },
  { "id": "beleg", "block": "command", "command": "document.generate", "template": "Semesterrechnung",
    "record": "@rechnung", "store": true, "collect": "pdf" } ] }
```

- **`record.create_each`** (solo in `foreach`): per ogni record di `children` che rimanda al risultato (con più
  collegamenti, `via` nomina quello inteso) e soddisfa la condizione `where`, un record in `table`. I valori si
  calcolano con i campi del record figlio; `then` imposta poi valori sul figlio – è il segno che impedisce a una seconda
  elaborazione di fatturarlo di nuovo.
- **`record.update_where`:** imposta `values` in tutti i record di `table` che soddisfano `where` (obbligatorio), ad
  es. `kunde = @kunde and betrag >= 100`.
- **`document.generate`:** crea un documento dal modello `template` (nome nell’app) per il risultato o per il record di
  `record`. `store: true` lo deposita nel campo file del modello; `collect` (`pdf` o `zip`) riunisce alla fine tutti i
  documenti di questo passo in un file, offerto per il download sulla pagina dell’istanza. L’invio per e-mail non
  esiste ancora nelle elaborazioni.

Le condizioni in `where` seguono la selezione: possono anche confrontare un collegamento con una chiave fissa (`semester
= param(semester)`, `kunde = @kunde`). `id = param(fattura)` sceglie esattamente un record se il parametro `record` è
della stessa tabella; una chiave scritta a mano (`id = 5`) non esiste, e in `record.update_where` `id` non è possibile.
`param(schueler).rechnung_an` segue un campo del record scelto, anche attraverso collegamenti
(`param(schueler).rechnung_an.ort.name`), in `where`, `if`, nei valori e nei segnaposto `{{param(x).campo}}`, non nei
valori predefiniti. Un’esecuzione per tutti ha allora bisogno, nel suo effetto, della lettura della tabella del
parametro e di ogni tabella del percorso; quando agisce una persona, SAFT legge con i suoi diritti sulle righe, e un
record che non vede fa fallire l'esecuzione o il risultato. Se un campo lungo il percorso è vuoto, il valore è vuoto e
nessun confronto è soddisfatto. Un passo con `record.create_each` o `record.update_where` prende al massimo 200 record
alla volta (`PROCESS_SET_MAX`, manuale di amministrazione di sistema); di più fa fallire il risultato senza scrivere
nulla – insiemi più grandi vanno in un’elaborazione a sé con selezione e «Per ogni risultato». Ogni record scritto conta
per `max_records`. L’effetto dichiarato richiede per `record.create_each` la lettura della tabella figlia, la creazione
nella tabella di destinazione e, con `then`, la modifica dei figli; per `record.update_where` lettura e modifica; per
`document.generate` il comando stesso e, con deposito, `record.update` sulla tabella del modello. La verifica lo deduce
dalla definizione e nomina ciò che manca.

Il file raccolto si trova sul server nella cartella dell’istanza ed è eliminato con i lavori (attività *Pulire i
lavori*, dopo lo stesso numero di giorni). Può scaricarlo chi gestisce le elaborazioni dell’app, e la persona che ha
avviato l’elaborazione se nessun risultato le era nascosto: i documenti sono creati con i diritti dell’elaborazione e
possono contenere dati che lei non vede.

### Modulo «Svolgimento»

Sopra il JSON si trova il modulo **«Svolgimento»**. Compone la stessa elaborazione a partire da blocchi; ogni modifica
nel modulo riscrive il JSON, e una modifica nel JSON riempie di nuovo il modulo. Viene sempre salvato il JSON. Il
modulo e le sue cinque parti sono compressi; accanto a ogni titolo c’è un’indicazione breve (ad es. «Fatture · con
filtro» o «2 passaggi»), così la struttura dell’elaborazione resta visibile a colpo d’occhio.
Un passaggio compresso nomina ciò che contiene («Condizione: offen > 0 · Allora: Messaggio al ruolo «Contabilità»», con
più passaggi «Allora: 3 passaggi») e, per messaggio, e-mail o compito, il destinatario. L’indicazione conta anche i
passaggi nei passaggi («3 passaggi, di cui 1 annidato»). Vale anche per i processi.

- **Parametri:** nome, tipo (persona, data, numero, testo, sì/no, record), etichetta nella finestra di avvio per lingua, valore
  predefinito come formula e obbligatorio; per «Record» invece la tabella e i campi visualizzati.
  Per «Persona» nessun valore predefinito; per «Testo» l’**elenco di scelta**: valori fissi o i valori di un campo di
  selezione (tabella e campo).
- **Prima:** passaggi eseguiti una volta prima della selezione: *Eseguire un rapporto*, *E-mail a …*, *Messaggio a …*,
  *Compito per …*, *Allegare un file* (a un record da un parametro «Record») e *Condizione*. Caso tipico: un rapporto
  il cui file viene inviato da un’e-mail (vedi [File e rapporti](#file-e-rapporti)). Inoltre *Esportare dati*,
  *Importare dati* e *Avviare un lavoro* (vedi [Esportazioni, importazioni e lavori](#esportazioni-importazioni-e-lavori)),
  nonché *Creare un report*, *Modificare un report*, *Eliminare un report*, *Creare una voce di menu* e *Modificare
  una voce di menu* (vedi [Report e voci di menu](#report-e-voci-di-menu)).
- **Selezione:** l’interruttore **Selezionare record ed elaborare ogni risultato**, poi tabella, **filtro**
  nell’editor di formule (con i campi della tabella e i parametri come `param(nome)`) e ordinamento. Con l’interruttore
  spento, «Anteprima» e «Per risultato» scompaiono e l’elaborazione consiste solo dei passaggi sotto «Prima».
- **Anteprima:** attiva o no, e le colonne.
- **Per risultato:** i passaggi, ciascuno con il proprio modulo: *Modifica record*, *Crea record* (con «Come
  variabile» è disponibile per i passaggi successivi come `@nome`), *Elimina record*, *Messaggio a …* (persona che ha
  avviato l’elaborazione, ruolo, persona da un campo o persone specifiche), *Compito per …* (le stesse indicazioni e una scadenza), *E-mail a …* (in più indirizzi, vedi [E-mail e passi delicati](#e-mail-e-passi-delicati)), *Allegare un file*,
  *Rimuovere un file* e *Condizione* con «Allora» e «Altrimenti», che contengono a
  loro volta tali passaggi. «Quale record» per modifica ed eliminazione è il risultato, il suo record principale
  tramite una relazione o un record creato da un passaggio precedente. Sotto si trovano «In caso di errore» e
  «Risultato come variabile». Passaggi e parametri sono compressi e indicano l’essenziale nel titolo; un nuovo
  passaggio è aperto.

Il modulo inserisce da sé l’**effetto**; il comportamento secondo la pianificazione (`schedule`) e i limiti (`limits`)
restano come sono nel JSON. Se il modulo non può mostrare un singolo passaggio, è bloccato solo quel passaggio: si chiama
**«Solo nel JSON»**, mostra il suo testo, si può spostare ed eliminare e resta com’è nel JSON; tutto il resto si
continua a modificare nel modulo. Vale per i comandi `record.create_each`, `record.update_where` e `record.restore` e
per i passaggi con chiavi sconosciute. *Generare un documento* (`document.generate`: modello, record, archiviare nel
record, file complessivo, inviare per e-mail) e una condizione in una condizione hanno un modulo. L’intero modulo è
bloccato solo se l’elaborazione non ha la forma fissa selezione, anteprima e «Per risultato»; allora si modifica nel
JSON o con l’assistente. L’elaborazione dei solleciti e quella delle fatture della scuola di musica rientrano nel
modulo. Le
elaborazioni personali hanno lo stesso modulo, senza effetto; i loro messaggi vanno solo alla persona che ha avviato
l’elaborazione.

### Risultato della verifica e riepilogo

In modifica la sezione **Definizione (JSON)** è chiusa; il riepilogo e l’esito della verifica mostrano l’elaborazione,
un clic sul titolo apre il JSON. Durante la modifica SAFT verifica continuamente il JSON rispetto al modello di dati dell’app. Gli **errori** (campo
sconosciuto, tabella di un’altra app, comando non dichiarato, formula non valida) impediscono l’approvazione. Gli
**avvisi** no, ad es. «L’elaborazione non modifica alcun campo della sua selezione. Una seconda elaborazione
troverebbe di nuovo gli stessi record.» Contrassegnate quindi i record elaborati con un campo che la selezione esclude
(per i solleciti `mahnstufe` e `gemahnt_am`).

Il **riepilogo** descrive l’elaborazione a parole: descrizione, «Viene avviato a mano.», parametri con valore
predefinito, «Seleziona i record di … secondo una condizione», anteprima, per ogni risultato i comandi con campi e
valori, limiti. Le condizioni non stanno nella frase, ma richiuse sotto come **«Condizione esatta»**: per la
selezione, per «Se la condizione è vera:» e, nei processi, per «Ripete finché la condizione è vera». I valori fissi
sono in chiaro (etichette di campi, parametri e valori di scelta, «oggi»), i valori calcolati come formula. Una
notifica indica il titolo, un compito i dati e la scadenza, un sottoprocesso il record e i parametri. Chi avvia
l’elaborazione vede le stesse frasi sotto «Cosa fa questa elaborazione», senza la frase sull’avvio. Le regole si
leggono come un’unica frase «Quando … allora …», anch’esse con i valori in chiaro («imposta «Data di iscrizione» a
oggi»).

La sezione **«Schema dello svolgimento»** sottostante mostra le stesse frasi come immagine, nella visualizzazione e nella
modifica di elaborazioni e processi: i passaggi uno sotto l’altro, «Sì» e «No» affiancati, ciò che si ripete o si esegue
per ogni risultato in un riquadro. È chiusa e, durante la modifica, segue lo stato dell’editor. Nello schema non si può
modificare nulla. Nella pagina di un’istanza mostra inoltre lo stato di ogni passaggio, sempre con la versione con cui
l’istanza è partita.

### Versioni e approvazione

Il salvataggio crea una **nuova versione** solo se il JSON è cambiato; nome e descrizione non cambiano la versione.
Un’elaborazione parte sempre con la versione **approvata**; una più recente resta bozza finché non è approvata.

**«Approva la versione N»** mostra l’effetto dichiarato come diritti («Modificare record: Fatture»). Può approvare solo
chi ha *Processi: gestire* nell’app **e** possiede personalmente ciascuno di questi diritti; per `document.generate`
sono *Documenti: generare* e il diritto di lettura su ogni tabella che il modello può raggiungere (tabelle collegate e
figlie). L’approvazione attiva l’elaborazione. Da quel momento essa lavora con l’effetto dichiarato, **non** con i diritti di chi la avvia – i
solleciti possono impostare il livello di sollecito anche se la contabilità non può altrimenti modificare le fatture.
L’anteprima mostra comunque a chi avvia solo ciò che può vedere; gli altri risultati compaiono come numero.

SAFT verifica l’approvazione **subito dopo ogni modifica** che può renderla non valida: un diritto o un ruolo
revocato, un ruolo eliminato, un account disattivato o eliminato, l’app disattivata, una tabella o un campo
disattivato, cambiato di tipo o eliminato (SAFT aggiorna un campo rinominato nelle definizioni, vedi [Usata in](#usata-in)). Inoltre SAFT verifica a ogni avvio e prima di ogni parte di
un’istanza in corso. Se l’approvazione non è valida, l’elaborazione diventa inattiva e chi gestisce riceve la notifica
«L’elaborazione … non è più approvata» con il motivo e un link all’elaborazione. L’elenco delle elaborazioni mostra un
segnale di avvertimento nella colonna **«Attiva»** (motivo nel suggerimento), la pagina dell’elaborazione la sezione
**«Approvazione non valida»** in alto. Se il motivo non sussiste più (per esempio perché il diritto è stato restituito o la
tabella è di nuovo attiva), la sezione lo dice: basta allora **«Approva di nuovo la versione N»**; l’elaborazione non
torna attiva da sola.

Le **istanze aperte** vengono sospese fino a una nuova approvazione: un’istanza in corso mostra **«Sospeso:
approvazione non valida»**, una in attesa **«In attesa (approvazione non valida)»**; confermare e riprendere non è
possibile, interrompere sempre. Il protocollo dell’istanza indica la sospensione. Verificate i diritti o il modello di
dati e approvate di nuovo la versione con **«Approva di nuovo la versione N»**; una bozza più recente resta una bozza. Se approvate la **stessa** versione, riprendete poi l’istanza a mano o
confermate l’anteprima; se approvate un’**altra** versione, SAFT annulla le istanze sospese e lo comunica a chi le ha
avviate. Il tempo di attesa dell’istanza continua a scorrere. Le elaborazioni personali non hanno approvazione e non
sono interessate.

### Diritti e istanze

- **Processi: gestire** (diritto dell’app): creare, modificare, approvare ed eliminare le elaborazioni dell’app e
  avviarle tutte; vedere e gestire tutte le istanze dell’app.
- **Avviare l’elaborazione: <nome>** (diritto dell’app, creato con l’elaborazione): avviare questa elaborazione e
  vedere e gestire le proprie istanze. Lo assegnate nel [modulo del ruolo](#2-ruoli-e-diritti), nell’elenco dei
  diritti dell’app, o nel modulo dell’elaborazione, campo «Possono avviare: ruoli»; può avviare anche chi ha il diritto
  del gruppo dell’elaborazione ([Diritti di avvio e «Chi può cosa»](#diritti-di-avvio-e-chi-può-cosa)).

Ogni avvio è un’**istanza** con parametri, risultati congelati, contatori e protocollo; le istanze di un’elaborazione
sono elencate nella sua vista. Un’elaborazione ha al massimo **un’istanza aperta**: finché una è in attesa, in corso o
sospesa, «Avvia» è bloccato e il messaggio indica persona, momento e stato. Un’elaborazione con un’istanza aperta non
si può eliminare. Il protocollo registra per risultato e passo il comando, la durata e, in caso di errore, un codice
con il campo, ma nessun valore.

**Scaduta:** Un’istanza in attesa o sospesa blocca l’elaborazione solo fino alla fine del suo tempo di attesa
(`limits.expire_hours` o il predefinito nelle [impostazioni dell’app](#7-impostazioni-globali), 24 ore). Dopo non conta
più come aperta e negli elenchi appare come *Scaduta*; l’attività di sistema **Annullare le elaborazioni scadute**
([capitolo 12](#12-attività-pianificate)) la annulla, senza cron il prossimo avvio o l’apertura dell’istanza. Il protocollo
annota «Elaborazione scaduta» (codice `processes.preview_expired` o `processes.paused_expired`), la persona che l’ha
avviata riceve la notifica «L’elaborazione … è scaduta», se desiderato anche la gestione. SAFT rifiuta di confermare o
riprendere un’istanza scaduta. La pagina dell’istanza e il suggerimento di «Avvia» indicano il tempo di attesa e la
scadenza.

L’elaborazione viene eseguita come **lavoro «Elaborazione»** (Amministrazione › Esercizio › Lavori): senza worker di
coda, finché la pagina è aperta o lo scheduler gira ([capitolo 12](#12-attività-pianificate)).

### Revoca e protocollo

Un’elaborazione terminata (conclusa, non riuscita, annullata) può essere **revocata** sulla pagina dell’istanza: la
revoca legge i valori precedenti dal registro delle modifiche come per la modifica multipla, sposta i record creati nel
cestino e ripristina quelli eliminati. I record modificati nel frattempo o che non superano i controlli restano e
vengono segnalati; i messaggi inviati e i numeri assegnati restano. I documenti creati restano dove sono (file
raccolto, download); uno depositato in un record ne viene staccato, perché la modifica del campo file viene annullata. I
figli creati con `record.create_each` vanno nel cestino prima del loro record principale, i figli segnati riprendono il
valore precedente. I campi calcolati non contano come modifica. Si svolge come lavoro «Revoca» con gli stessi
diritti dell’elaborazione (effetto dichiarato o la proprietaria) e può essere ripetuta se alcuni record sono rimasti.
Può revocare chi può gestire l’istanza; senza registro delle modifiche (`ACTIVITYLOG_ENABLED=false`) o dopo un
[ripristino](#15-app-applicazioni-specialistiche) di una tabella interessata non è possibile alcuna revoca. Il
**protocollo** dell’istanza mostra ogni passo a parole tratte dal riepilogo, con record e comando; il codice compare in
piccolo sotto.

### Elaborazioni personali

Con il diritto dell’app **Processi: automazioni personali**, gli utenti creano elaborazioni proprie
([manuale d’uso 4.13](USER_GUIDE.it.md#413-elaborazioni-personali)). Un’elaborazione personale appartiene a una persona,
non richiede approvazione né effetto dichiarato, ma lavora sempre con i diritti sulle tabelle e sulle righe di questa
persona, anche secondo la pianificazione. Il verificatore richiede un limite `limits.max_records` e messaggi solo alla
persona che l’ha avviata.

Chi ha **Processi: gestire** vede le elaborazioni personali dell’app (colonna e filtro «Ambito» con «Personale · nome», JSON, istanze e
protocollo), può **interromperle** e **disattivarle** – la proprietaria riceve allora un messaggio – e **copiarle**: come
bozza per tutti (SAFT deduce l’effetto dai passi, richiede l’approvazione) o come propria elaborazione personale. Solo la proprietaria può
modificare, avviare, confermare e revocare. Una copia è inattiva, senza pianificazione né istanze; il registro delle
modifiche ne indica l’origine.

**Esegui una volta:** Lo stesso diritto mostra **«Esegui una volta»** negli editor di elaborazioni e processi; «Processi:
gestire» da solo non basta. Dallo stato nell’editor nasce un’istanza singola senza definizione, senza salvarvi nulla
([manuale utente 4.13](USER_GUIDE.it.md#413-elaborazioni-personali)). Valgono i limiti delle
[elaborazioni dell’assistente](#elaborazioni-dellassistente): prova, approvazione entro 24 ore, lavoro con i diritti della
persona, messaggi e compiti solo a lei, nessun indirizzo e-mail scritto e nessun ruolo o persona specifica come
destinatario. Sono ammessi parametri di ogni tipo; un indirizzo indicato così all’avvio è valido. Il registro delle
modifiche riporta l’identificativo `process:<uuid>`. Se la persona perde il diritto, SAFT trattiene un processo in attesa.
Per l’amministrazione queste istanze stanno nella scheda **«Esecuzione unica»**, origine *A mano dall’editor*.

### Elaborazioni dell’assistente

Con il diritto dell’app **Assistente IA: lavorare con i dati**, l’[Assistente · Dati](#assistente--dati) prepara
elaborazioni nella conversazione ([manuale d’uso 4.14](USER_GUIDE.it.md#414-elaborazioni-dellassistente)). Una tale
elaborazione non ha una definizione nell’elenco delle elaborazioni: è un’istanza singola che porta con sé la propria
definizione e compare in **Automazione › Elaborazioni** nella scheda **«Esecuzione unica»**.

- **Proposta:** l’assistente imposta la definizione passo per passo (selezione, passi per risultato). SAFT verifica ogni
  passo come per un’elaborazione personale (nessun effetto, messaggi solo alla persona) e richiede inoltre: la
  definizione inizia con la selezione e non ha pianificazione, anteprima né limiti – i limiti li fissa SAFT.
  Alla proposta SAFT congela i risultati ed esegue una prova su al massimo 20 risultati, che viene annullata. L’istanza
  è quindi *In attesa di approvazione*.
- **Parametro «Record»:** esistono parametri solo di questo tipo, da una scheda di scelta dell’assistente. Alla
  proposta SAFT inserisce il record scelto (la pagina lo mostra sotto «Parametri») e all’approvazione verifica di nuovo
  che la persona lo veda ancora; altrimenti SAFT rifiuta l’approvazione.
- **Approvazione:** solo la persona può approvare. Il limite `max_records` è obbligatorio, proposto in base alla prova
  ed esteso a tutti i risultati; i risultati deselezionati vengono saltati, l’approvazione sostituisce l’anteprima. I
  comandi `record.delete` e `record.update_where` sono **delicati**; ciascuno di questi passi è confermato
  singolarmente. Poi l’istanza viene eseguita a nome di questa persona, con i suoi diritti sulle tabelle e sulle righe,
  con l’origine *Assistente* e l’identificativo `assistant:<uuid>` nel registro delle modifiche.
- **Stati e scadenza:** senza approvazione una proposta scade dopo 24 ore, indipendentemente dal tempo di attesa
  dell’app e senza messaggio (codice `processes.proposal_expired`). *Rifiutato* significa che la persona l’ha scartata,
  *Sostituito* che l’assistente ne ha presentata una nuova nella stessa conversazione. Nessuna delle due ha avuto
  effetto; restano entrambe come riferimento finché SAFT non le ripulisce (vedere «Conservazione»).
- **Sequenze:** se più elaborazioni della stessa conversazione si basano l’una sull’altra, formano una **sequenza**. Un
  passo successivo dopo un’elaborazione conclusa scrive con l’identificativo della prima elaborazione e si può approvare
  solo quando la precedente è terminata. Si revoca solo l’intera sequenza, sulla prima elaborazione; le successive vi
  rimandano.
- **Conservazione:** le elaborazioni e i processi unici, dell’assistente come dell’editor, vengono eliminati dopo la loro
  fine dall’attività di sistema *Ripulire le esecuzioni uniche* ([capitolo 12](#12-attività-pianificate)): quelli eseguiti
  dopo 365 giorni, quelli mai approvati (rifiutati, sostituiti, scaduti) dopo 30 giorni; entrambi i termini si possono
  impostare. Dopo una revoca il termine decorre dalla revoca. Una sequenza viene eliminata solo per intero: conta la fine
  dell’ultima elaborazione e, se una era stata approvata, vale il termine più lungo. Ciò che è in corso, in attesa, sospeso o
  attende ancora l’approvazione resta. Con l’istanza spariscono registro, compiti e file, e non si può più revocare. Restano i
  dati modificati, il registro delle modifiche, le attività da fare create, i sottoprocessi avviati e un’elaborazione
  personale salvata da essa. SAFT non ripulisce le istanze delle elaborazioni e dei processi salvati.
- **Gestione:** chi ha **Processi: gestire** vede le elaborazioni dell’assistente dell’app, le mette in pausa e le
  interrompe (la persona riceve allora un messaggio). Solo la persona può approvare, scartare, riprendere e revocare.
- **Mettere in pausa** esiste per ogni elaborazione in corso, anche con definizione: si ferma prima del risultato
  successivo e, come ogni istanza sospesa, scade dopo il tempo di attesa.
- **Salva per me:** con il diritto aggiuntivo **Processi: automazioni personali** la persona salva una propria
  elaborazione dell’assistente sulla sua pagina come elaborazione personale
  ([manuale utente 4.15](USER_GUIDE.it.md#415-salvare-elaborazioni-e-richiederle-per-tutti)). Vengono riprese la
  definizione, il limite `max_records` (modificabile) e, se desiderato, un blocco `preview` dopo la selezione. I
  parametri «Record» diventano obbligatori senza valore predefinito e si scelgono quindi nel dialogo di avvio; secondo
  la pianificazione un’elaborazione del genere viene saltata. L’elaborazione personale nomina l’elaborazione
  dell’assistente nella sezione **«Origine e richiesta»**, e il registro delle modifiche lo annota come `saved_from`.

### Assistente per le elaborazioni

Con il diritto dell’app **Assistente IA: Automazione**, il pulsante **Assistente** sulle pagine di un’elaborazione
(creare, creare personale, modificare) apre un pannello accanto al modulo
([manuale utente 4.16](USER_GUIDE.it.md#416-costruire-e-modificare-elaborazioni-con-lassistente)). La persona ha
bisogno anche del diritto della pagina – **Processi: gestire** per le elaborazioni per tutti, **Processi: automazioni
personali** per quelle personali – nonché dell’interruttore principale e di un fornitore configurato
([capitolo 13](#13-funzioni-ia)). Solo la proprietaria modifica un’elaborazione personale; gli altri lì non vedono il
pulsante.

- **Spiegare:** Su richiesta («Spiegami l’elaborazione») l’assistente descrive a parole l’elaborazione così com’è
  nell’editor e non modifica nulla; nulla attende allora «Applica».
- **Bozza:** L’assistente lavora sull’intera elaborazione così com’è nell’editor (anche dopo modifiche manuali) e
  modifica i blocchi tramite il loro identificativo in qualsiasi punto: selezione, passi in «per ogni risultato», rami
  di una decisione, anteprima e parametri di ogni tipo. Dopo ogni passo SAFT verifica come la pagina: personale con
  limite e notifiche solo alla persona, per tutti con l’effetto dedotto dai passi.
- **Prova:** come per le elaborazioni dell’assistente su al massimo 20 risultati, annullata, con i valori predefiniti
  dei parametri. Se un parametro richiede un valore dalla finestra di avvio (ad es. «record»), non c’è prova.
- **Livello di dati 0:** Il modello vede tabelle, campi, formule, l’elaborazione e codici di errore, ma né conteggi né
  valori. SAFT mostra le cifre (risultati ora, prova) solo alla persona sotto la risposta.
- **Applicare:** inserisce la definizione nell’editor, per le elaborazioni per tutti con `effect` uguale all’effetto
  dedotto, per quelle personali senza `effect` e con il limite dell’editor. Nulla viene salvato, avviato o approvato;
  una nuova versione di un’elaborazione per tutti richiede l’approvazione come ogni altra
  ([Versioni e approvazione](#versioni-e-approvazione)).
- **Conversazione:** una sessione in modalità progettazione per persona ed elaborazione, nell’app dell’elaborazione;
  ogni turno si svolge come il lavoro «L’assistente risponde». Non compare in nessun elenco di sessioni e viene pulita
  insieme alle conversazioni di aiuto.
- **Modello:** voce «Automazione» sotto **Modello per assistente** ([Configurazione](#configurazione)), in comune con
  l’[assistente per le regole](#assistente-per-le-regole).

### Richieste per tutti

La proprietaria di un’elaborazione personale può richiedere che valga per tutti
([manuale utente 4.15](USER_GUIDE.it.md#415-salvare-elaborazioni-e-richiederle-per-tutti)), anche direttamente al
salvataggio da un’elaborazione dell’assistente. Viene richiesta la versione valida; resta congelata per la richiesta,
anche se la proprietaria modifica l’elaborazione in seguito. Per ogni elaborazione è aperta al massimo una richiesta.

- **Messaggio:** tutte le persone con **Processi: gestire** nell’app ricevono un messaggio nella campanella con un link
  all’elaborazione. L’elenco mostra «Richiesta aperta» accanto all’elaborazione; il filtro **«Richieste aperte»**
  mostra solo queste elaborazioni.
- **Esaminare:** la sezione **«Origine e richiesta»** sulla pagina dell’elaborazione mostra origine, versione
  richiesta, nota e stato. L’esame avviene a mano – definizione (JSON), riepilogo, istanze e protocollo – oppure in
  una conversazione con l’assistente.
- **Esaminare in una conversazione:** chi può decidere sulla richiesta e ha il diritto dell’app **Assistente IA:
  Automazione** apre con **Assistente** la finestra **«Assistente: esaminare la richiesta»**. **«Spiegare la
  richiesta»** pone la prima domanda; prima non viene trasmesso nulla. L’assistente dice cosa fa l’elaborazione
  richiesta, quale effetto avrebbe come elaborazione per tutti e cosa salta all’occhio (eliminazione, invio, valori
  fissi al posto di parametri, anteprima mancante, limite). Sotto la risposta stanno le righe di SAFT, che il modello
  non vede: verifica come elaborazione per tutti, effetto dedotto, passi delicati, risultati attuali con i **vostri**
  diritti (la richiedente può avere altri diritti di riga), il limite e il riepilogo in frasi. L’assistente non
  modifica l’elaborazione e non decide. Se gli chiedete una motivazione per il rifiuto, compare **«Usare come
  motivazione»**: il pulsante apre «Respingere la richiesta» con il testo, che modificate e confermate voi stessi.
  Dopo la decisione la conversazione resta consultabile; nuove domande non sono più possibili. Ciò che viene
  trasmesso è descritto nel [capitolo 13](#13-funzioni-ia).
- **Accogliere:** **«Accogliere la richiesta»** crea una copia della versione richiesta come **bozza per tutti**,
  inattiva, e la apre. SAFT deduce l’effetto dai passi; verificate la bozza, approvate la versione e attivate
  l’elaborazione; solo allora altri possono avviarla. Un limite dell’elaborazione personale resta nella copia, ma lì
  non è più obbligatorio. L’elaborazione personale collega la copia sotto **«Elaborazione per tutti»**.
- **Respingere:** **«Respingere la richiesta»** richiede un **motivo**; la proprietaria lo vede nel messaggio e nella
  sezione «Origine e richiesta».
- **Proprietaria:** riceve un messaggio per entrambe le decisioni e può ritirare la richiesta fino ad allora. La sua
  elaborazione personale resta invariata. Ogni passo figura nel registro delle modifiche dell’elaborazione.

### Pianificazione

Il tipo di attività **Avvia processo** ([capitolo 12](#12-attività-pianificate)) avvia un’elaborazione a orari fissi,
con i valori predefiniti dei suoi parametri; un parametro obbligatorio senza valore predefinito fa fallire
l’elaborazione, un parametro «record» fa saltare l’avvio (si sceglie solo nel dialogo di avvio). Pianificate un’**elaborazione per tutti** in *Attività pianificate › Nuova* (diritto *Attività
pianificate: creare* nell’app); si avvia senza persona con la sua approvazione, verificata come a ogni avvio. La
proprietaria pianifica un’**elaborazione personale** con **«Pianificazione»** sulla definizione, senza diritti sulle
attività pianificate; l’attività compare anche nell’elenco delle attività pianificate. La vista di un’elaborazione
mostra ogni attività di questo tipo sotto «Pianificazione» con il prossimo avvio.

Se l’elaborazione ha un’anteprima, decide `schedule.preview` nel JSON:

```json
"schedule": { "preview": "wait" }
```

- **`wait`** (predefinito se manca): l’istanza attende; chi gestisce le elaborazioni dell’app, o la proprietaria,
  riceve il messaggio «L’elaborazione … attende la conferma dell’anteprima» (con la data in cui scade) e conferma sulla
  pagina dell’istanza. Se scade, vengono avvisate le stesse persone; la prossima scadenza del piano annulla essa stessa
  un’istanza scaduta e riavvia. Se il tempo di attesa è più lungo dell’intervallo tra le date, la prossima viene
  saltata finché l’istanza attende ancora.
- **`skip`:** l’elaborazione prosegue senza conferma; il protocollo annota «Anteprima saltata».

Un avvio viene saltato (con un motivo nel registro delle esecuzioni dell’attività) se l’elaborazione è disattivata, se
un’istanza è già aperta o, per un’elaborazione personale, se l’account della proprietaria è disattivato o eliminato
o le manca *Processi: automazioni personali*. Per gli stessi motivi un’istanza personale già in corso si ferma; la
proprietaria la riprende quando il motivo è venuto meno. La disattivazione sospende la pianificazione, l’eliminazione dell’elaborazione ne
elimina le attività. Lo scheduler o il web-cron fa avanzare il lavoro di un’elaborazione pianificata alla chiamata
successiva.

## 18. Regole (automazione)

Una **regola** controlla o completa un record **al salvataggio**, senza plugin: «Un corso pieno non accetta più
iscrizioni attive», «La data d’iscrizione è oggi se resta vuota». Vale per ogni persona e per ogni via di salvataggio –
modulo, vista dati, importazione, modifica multipla, elaborazioni e plugin. A differenza di un’[elaborazione](#17-elaborazioni-automazione)
nessuno avvia una regola; non ha istanza né diritto di avvio.

Esistono regole **prima del salvataggio**: rifiutano il salvataggio o l’eliminazione con un messaggio (`reject`) o
impostano campi del record stesso (`set`). Le regole **dopo il salvataggio** creano record in altre tabelle, modificano
il record principale o record figli e inviano messaggi ([Regole dopo il salvataggio](#regole-dopo-il-salvataggio)). Una
regola con l’evento **pulsante** non viene eseguita al salvataggio, ma con un clic per i record selezionati ([Pulsante
nella riga dei dati](#pulsante-nella-riga-dei-dati)). Una **regola personale** la crea da sé ogni persona con *Processi:
automazioni personali*; invia un messaggio solo a lei ([Regole personali](#regole-personali)). Le regole si creano e si
modificano nel [modulo «Se … e … allora»](#modulo-se--e--allora), direttamente nel JSON o con
l’[assistente](#assistente-per-le-regole). Modulo e JSON sono chiusi sulla pagina di una regola; un clic sul titolo li
apre.

**Menu:** **Automazione › Regole**, visibile a chi ha *Processi: gestire* o *Processi: automazioni
personali* in un’app. L’elenco mostra per app nome e
chiave, tabella, ordine, stato attivo e le versioni. Le regole non compaiono nell’elenco delle elaborazioni.

### Creare una regola

**«Crea»** chiede l’**app**, la **chiave** (fissa dopo la creazione), **nome** e **descrizione**, **ordine** e la
**definizione (JSON)** nel formato `saft-process/1` con `"kind": "rule"`. Esempio della scuola di musica:

```json
{
  "format": "saft-process/1",
  "kind": "rule",
  "key": "kurs_voll",
  "trigger": {
    "on": "record",
    "table": "musikschule_anmeldungen",
    "events": ["created", "updated"],
    "fields": ["status", "kurs"],
    "when": "status = 'aktiv' and kurs.freie_plaetze <= 0"
  },
  "phase": "before",
  "effect": [{ "command": "record.search", "table": "musikschule_kurse" }],
  "steps": [
    { "id": "ablehnen", "block": "reject",
      "message": { "de": "Der Kurs {{kurs.bezeichnung}} ist voll. Bitte auf die Warteliste setzen.",
                   "en": "Course {{kurs.bezeichnung}} is full. Please use the waiting list." } }
  ]
}
```

- **`trigger`:** `table` è una tabella del Table-Designer dell’app (le tabelle collegate non hanno regole); `events`
  uno o più tra `created` (creato), `updated` (modificato) e `deleted` (eliminato, anche nel cestino). Con
  **`fields`** la regola si esegue alla modifica solo se cambia uno di questi campi. **`when`** è la condizione; senza,
  la regola si esegue sempre.
- **`phase`:** `before` (prima del salvataggio) o `after` (dopo il salvataggio, vedi sotto).
- **`steps`:** blocchi con un `id` univoco, uno dopo l’altro. **`reject`** impedisce il salvataggio o l’eliminazione;
  il `message` è un testo o un testo per lingua, `{{campo}}` e `{{collegamento.campo}}` inseriscono valori. **`set`**
  imposta con `values` campi di questo record (`"datum": "today()"`); all’eliminazione non c’è `set`.
- **`effect`:** l’effetto dichiarato come per le elaborazioni: `record.update` sulla propria tabella se la regola
  imposta campi, e `record.search` su ogni tabella che legge (per esempio `kurse` per `kurs.freie_plaetze`). Il
  risultato della verifica indica cosa manca.

Sotto l’editor compaiono, come per le elaborazioni, il **risultato della verifica**, il **riepilogo** in frasi («Se in
«Iscrizioni» un record viene creato o modificato … impedisci il salvataggio con il messaggio …») e l’effetto.

### Modulo «Se … e … allora»

Sopra il JSON c’è il modulo **«Se … e … allora»**. Compone la stessa regola come una frase; ogni modifica nel modulo
riscrive il JSON, e una modifica nel JSON compila di nuovo il modulo. Viene sempre salvato il JSON.

**Se**, **E** e **Allora** sono parti chiuse; accanto al titolo c’è un breve riepilogo (tabella, eventi e momento;
la condizione; il numero di azioni) e si apre solo ciò su cui si lavora. Anche le azioni sono inizialmente chiuse e
mostrano l’essenziale, come i campi, il titolo o l’oggetto. Dopo il salvataggio c’è anche *E-mail a …* (vedi
[E-mail e passi delicati](#e-mail-e-passi-delicati)).

- **Se:** **Tabella**, **Momento** (prima o dopo il salvataggio), **Evento** (creato, modificato, eliminato o pulsante)
  e, con «modificato», **Solo se cambiano questi campi**. «pulsante (a mano)» esclude gli altri eventi e imposta il
  momento su «dopo il salvataggio»; la condizione si chiama allora **Condizione preliminare**.
- **E:** la **condizione** nell’editor delle formule, con i campi della tabella, `collegamento.campo`, le tabelle figlie
  e le funzioni delle regole (`changed`, `old`, `isblank`, `user`, `has_role`). Il pulsante **«Modello: il campo passa
  a un valore»** chiede un campo di selezione o sì/no e un valore dalla sua lista e ne ricava
  `changed(stato) and stato = 'confermato'`, gli eventi «creato» e «modificato» e il campo; una condizione esistente
  viene sostituita.
- **Allora:** le **azioni**, ogni tipo con il proprio modulo. Prima del salvataggio: *Impostare campi di questo record*
  e *Impedire il salvataggio* (messaggio per lingua). Dopo il salvataggio: *Creare un record* (tabella, «Solo se non ne
  è ancora collegato nessuno»), *Modificare il record collegato* (collegamento), *Modificare i record figli* (tabella
  figlia, collegamento, «Solo figli dove»), *Messaggio a …* (persona che ha salvato, ruolo, persona da un campo o persone
  specifiche; titolo e testo) e *Compito per …* (le stesse indicazioni e una scadenza). Un messaggio solo a sé stessi è una [regola personale](#regole-personali); lo segnala l’indicazione
  su «Persona che ha salvato». Per creare e modificare, ogni campo della tabella di destinazione riceve una formula.

Le azioni disponibili dipendono dal momento; le indicazioni sotto «Momento» e sotto l’azione nominano le altre. Se si
cambia il momento quando ci sono già azioni, SAFT chiede conferma e le rimuove. Il modulo inserisce da sé
l’**effetto**. Se il modulo non può mostrare un’azione (p. es. per una chiave sconosciuta), è bloccata solo
quell’azione: si chiama **«Solo nel JSON»**, si può spostare ed eliminare e resta com’è nel JSON. L’intero modulo è
bloccato solo se il JSON non è una regola di questa forma. Non esiste una condizione propria per azione: tutte le azioni vengono
eseguite quando attivazione e condizione sono soddisfatte; un’altra condizione richiede una seconda regola. La verifica
rifiuta una chiave come `when` su un’azione.

**Persone specifiche:** in *Messaggio a …*, *E-mail a …* e *Compito per …* – nelle regole, nelle elaborazioni e nei
processi, lì anche in *Compito per persone* – scegliete sotto **«Persone specifiche»** una o più persone con ricerca, al
massimo 20 (nel JSON `"to": {"users": [IDs]}`). Sono proposti i membri attivi dell’app che vedono la tabella su cui
l’azione calcola. La scelta si combina con la persona che ha salvato, un ruolo e una persona da un campo; ogni persona
riceve il messaggio una volta. Per un compito le persone formano un gruppo come un ruolo: una di loro lo svolge.
All’invio SAFT verifica se può vedere il singolo record (paragrafo seguente). Se una persona scelta diventa inattiva,
lascia l’app o perde la visibilità sulla tabella, non riceve più nulla; la regola resta approvata e continua. Il
**risultato della verifica** nomina queste persone in un’avvertenza, e la scelta le mostra come «Nome (non più
selezionabile)» finché non le rimuovete. Se non resta nessuno, vale il paragrafo «Se non c’è alcun destinatario»
più sotto. La scheda **«Utilizzato in»** di una persona mostra dove è indicata (vedere
[capitolo 1](#1-utenti)). Gli assistenti non scelgono persone: mantengono le persone scelte o le rimuovono; le nuove le
scegliete voi nel modulo. Regole ed elaborazioni personali conoscono solo «a me».

**Solo chi può vedere il record:** titolo e testo possono contenere valori di un record. Un messaggio o un’e-mail va
quindi solo alle persone che possono vederlo, secondo il diritto sulla tabella e i diritti sulle righe. Vale per ogni
tipo di destinatario, anche per la persona che ha salvato o avviato, nelle regole, nelle elaborazioni e nei processi.
Contano il record in questione (per ogni risultato, quel risultato) e ogni record che il testo cita con
`{{param(x).campo}}` o `{{@nome.campo}}`. Senza record il messaggio va a tutte le persone scelte. Chi può vedere il
record legge nel testo anche i valori di record collegati e i totali che vi inserite; citate solo ciò che tutti i
destinatari possono sapere. SAFT non può verificare gli indirizzi e-mail liberi.

Il registro di un’elaborazione o di un processo indica il numero delle persone escluse, senza nomi («2 persone escluse:
non possono vedere il record»). Una regola non tiene un tale registro al salvataggio; lì lo mostra la prova. Se nessuno
può vedere il record, il messaggio o l’e-mail viene omesso e il salvataggio riesce comunque. Un compito nasce sempre;
per esso conta solo il record a cui è collegato. La campanella lo segnala alle persone incaricate che lo vedono. Se
nessuna di loro lo vede, chi gestisce i processi riceve il messaggio **«Compito che nessuno vede»**.

**Se non c’è alcun destinatario:** se tutte le persone scelte sono venute meno, il ruolo non ha membri o il campo è
vuoto, il salvataggio riesce comunque, e le elaborazioni e i processi proseguono:

- **Il messaggio o l’e-mail non viene inviato.** Il registro di un’elaborazione o di un processo mostra «Non inviato: non
  c’è alcun destinatario»; per una regola lo mostra la prova. Se la causa sono persone venute meno o un ruolo vuoto, chi
  gestisce i processi riceve il messaggio **«… non ha più destinatari»**, al massimo una volta in 24 ore per azione. SAFT
  non segnala un campo vuoto.
- **Un compito nasce sempre.** Chi gestisce i processi riceve il messaggio **«Compito senza destinatario»** e può
  svolgere il compito personalmente. Chi riceve più tardi un ruolo vuoto vede anche il compito.
- **Un indirizzo non valido resta un errore**, così come, nelle elaborazioni e nei processi, un’e-mail destinata solo a
  un indirizzo vuoto.

### Condizioni e valori

Condizioni e valori sono formule come nei campi calcolati e nella modifica multipla, per il record che si sta
salvando: campi, `collegamento.campo`, aggregati come `count(anmeldungen)`, `if`, confronti, `today()`. Se la tabella
ha regole, SAFT ricalcola prima i campi calcolati, così la condizione vede valori attuali. Le regole hanno inoltre:

| Funzione | Significato |
|---|---|
| `changed(campo)` | Il campo cambia con questo salvataggio; alla creazione: è compilato; all’eliminazione: mai |
| `old(campo)` | valore prima della modifica; vuoto alla creazione |
| `isblank(campo)` | Il campo è vuoto |
| `user()` | la persona che salva; un campo di tipo «Utente» si può confrontare con essa (`responsabile = user()`) |
| `has_role('Direzione')` | La persona che salva ha questo ruolo dell’app; il risultato della verifica segnala un ruolo sconosciuto |

Schemi tipici: «il campo passa a un valore» con `changed(status) and status = 'confermato'`, «niente ritorno» con
`old(status) = 'confermato' and status <> 'confermato'`, «solo la direzione» con `has_role('Direzione') = 0`. Una
regola non legge tabelle di altre app.

### Approvazione e ordine

Il salvataggio crea una nuova **versione** se il JSON è cambiato. Agisce solo la versione **approvata**: **«Approva la
versione N»** verifica la regola, mostra l’effetto come diritti e attiva la regola – può approvare chi ha *Processi:
gestire* nell’app e possiede personalmente i diritti dell’effetto. «Attivo» disattiva una regola senza eliminarla.

SAFT verifica se l’approvazione è ancora valida subito dopo modifiche a ruoli, diritti, account, app e modello dei
dati, e inoltre all’esecuzione. Se la persona che ha approvato è disattivata, le mancano diritti dell’effetto o la
regola non corrisponde più al modello dei dati, la regola diventa inattiva e chi gestisce riceve il messaggio «La
regola … non è più approvata ed è stata disattivata» con un link; il salvataggio prosegue senza. **«Ultime
esecuzioni»** mostra una riga **«Disattivata»** con il motivo, la parte superiore della pagina la sezione
**«Approvazione non valida»**. La regola torna efficace solo dopo una nuova approvazione (**«Approva di nuovo la versione N»**).

Più regole di una tabella si eseguono secondo l’**ordine** (prima il numero più piccolo, a parità secondo la chiave).
Un valore impostato da una regola è visibile alle regole successive. Le regole si eseguono dopo i valori predefiniti,
«Riprendi da» e i numeri, e prima dei plugin e dei campi calcolati.

### Rifiuti e limiti

Se una regola rifiuta, la persona vede il messaggio con il nome della regola, p. es. «Il corso Chitarra è pieno. Usare
la lista d’attesa. (regola «Corso pieno»)», e **nulla** della modifica viene salvato. Se una formula non si può
calcolare al salvataggio, SAFT rifiuta ugualmente («Non è stato possibile applicare la regola …»). SAFT registra
rifiuti ed errori; la regola li mostra sotto [Ultime esecuzioni](#ultime-esecuzioni).

Le regole non si eseguono al caricamento dei dati demo, al ricalcolo dei campi calcolati e all’assegnazione dei
numeri. Importazione e modifica multipla le eseguono; la fase di verifica di una modifica multipla mostra i rifiuti
per record. Per riprendere dati esistenti, la finestra d’importazione offre l’opzione **«Non eseguire le regole»**,
solo per chi ha *Processi: gestire* nell’app e solo se la tabella ha regole. Le regole non viaggiano ancora con la definizione dell’app.

**Campi obbligatori:** se una regola prima del salvataggio imposta un campo obbligatorio alla **creazione** (`set` con
l’evento «creato»), modulo, importazione, elaborazioni e interfaccia non lo richiedono prima; nel modulo il campo
mostra, al posto dell’asterisco, l’indicazione «Impostato dalla regola «…» al salvataggio». SAFT controlla l’obbligo
dopo le regole: se il campo resta vuoto, p. es. perché la condizione non era soddisfatta, SAFT rifiuta («“Data” è
obbligatorio; la regola «…» non ha impostato alcun valore»). In modifica e con «Non eseguire le regole» l’obbligo vale
come sempre. Il risultato della verifica avvisa se una regola con condizione o solo in modifica imposta un campo
obbligatorio.

### Regole dopo il salvataggio

Con `"phase": "after"` una regola si esegue dopo che il record è salvato, ma ancora nella stessa transazione: se
un’azione successiva fallisce, **l’intera modifica** non viene salvata. I suoi blocchi sono comandi
(`"block": "command"`):

| Comando | Effetto | Parametri |
|---|---|---|
| `record.create` | crea un record in una tabella dell’app | `table`, `values`; con `unless_linked: "<collegamento>"` solo se nessun record punta ancora a quello salvato tramite questo collegamento – SAFT imposta da sé il collegamento |
| `record.update` con `record` | modifica il record principale tramite un campo di collegamento | `table`, `record` (il campo di collegamento), `values` |
| `record.update` con `children` | modifica record figli | `children` (tabella figlia), `via` (il suo collegamento a questa tabella), `where` facoltativo, `values` |
| `notify` | notifica nella campanella | `to` con `"starter": true` (chi ha salvato), `role` o `user` (un campo utente), `title`, `text` con `{{campo}}` |
| `task.create` | compito in «I miei compiti», legato al record salvato | come `notify`, più `timeout` (scadenza; una volta raggiunta, SAFT ricorda una volta), vedi [Passaggi per le persone](#passaggi-per-le-persone) |

I valori sono formule per il record salvato, p. es. `"bemerkungen": "'Rechnung storniert'"` o
`"plaetze": "kurs.plaetze + 1"`. Esempio della scuola di musica: quando una fattura viene annullata, le sue posizioni
ricevono uno sconto del 100 %, l’allievo un’osservazione e chi ha salvato una notifica.

```json
{
  "format": "saft-process/1",
  "kind": "rule",
  "key": "rechnung-storniert",
  "trigger": {
    "on": "record",
    "table": "musikschule_rechnungen",
    "events": [
      "updated"
    ],
    "when": "changed(status) and status = 'storniert'"
  },
  "phase": "after",
  "effect": [
    {
      "command": "notify"
    },
    {
      "command": "record.search",
      "table": "musikschule_rechnungspositionen"
    },
    {
      "command": "record.update",
      "table": "musikschule_rechnungspositionen"
    },
    {
      "command": "record.update",
      "table": "musikschule_schueler"
    }
  ],
  "steps": [
    {
      "id": "positionen",
      "block": "command",
      "command": "record.update",
      "children": "musikschule_rechnungspositionen",
      "via": "rechnung",
      "values": {
        "rabatt_prozent": "100"
      }
    },
    {
      "id": "schueler",
      "block": "command",
      "command": "record.update",
      "table": "musikschule_schueler",
      "record": "schueler",
      "values": {
        "bemerkungen": "'Rechnung storniert'"
      }
    },
    {
      "id": "info",
      "block": "command",
      "command": "notify",
      "to": {
        "starter": true
      },
      "title": "Fattura {{rechnungsnummer}} annullata",
      "text": "Posizioni impostate al 100 % di sconto."
    }
  ]
}
```

L’effetto nomina `record.create` o `record.update` per tabella di destinazione, `notify` e `record.search` su ogni
tabella che la regola legge. I comandi si eseguono con i diritti dell’effetto, senza i diritti sulle righe della
persona; campi obbligatori e regole di campo e di tabella della tabella di destinazione valgono sempre. Le notifiche
partono solo quando tutto è salvato. Una regola non può eliminare record; lo fanno le elaborazioni.

### Catene

Ciò che una regola scrive dopo il salvataggio attiva di nuovo regole – una **catena**, p. es. ordine → consegna →
notifica. Una catena ha al massimo **5 livelli**; oltre, SAFT si ferma con «La catena di regole supera 5 livelli in
«…»» e non salva nulla. La stessa regola si esegue una sola volta per record in una catena. Se delle regole possono
attivarsi a vicenda, il risultato della verifica avvisa («Questa regola può riattivarsi tramite altre
regole»); non è vietato.

### Prova

**«Prova»** in alto nell’editor esegue la versione che si trova nell’editor, anche se non è ancora approvata.
Scegliete l’**evento** e un **record** che potete vedere: per «creato» SAFT ne crea una copia, per «modificato»
indicate campo e nuovo valore, per «eliminato» viene eliminato. Tutte le regole della tabella e della catena si
eseguono insieme. Il risultato indica a parole quale regola si è eseguita, se la condizione era soddisfatta e cosa ha
fatto o rifiutato – senza valori dei record; ciò che un’azione attiva è rientrato sotto di essa. Se una modifica
attiva di nuovo una regola, la traccia lo dice: viene eseguita una sola volta per salvataggio e record. Poi tutto
viene annullato: nulla resta salvato, nessuna notifica parte e `rule_runs` non riceve alcuna voce. Può avviare una
prova chi potrebbe approvare la regola.

### Annullamento e cronologia

Le modifiche da parte di una regola compaiono nella cronologia del record modificato con **«(dalla regola «Nome»)»**;
come persona figura chi ha salvato. Se un’elaborazione o una modifica collettiva attiva una regola, le sue conseguenze
ne fanno parte: **«Annulla»** dell’elaborazione o della modifica collettiva le include, e l’annullamento stesso non
esegue regole. «Annulla» nella cronologia di un singolo record è invece un normale salvataggio durante il quale le
regole si eseguono. Le notifiche non si possono annullare; il riepilogo lo indica per ogni notifica.

### Ultime esecuzioni

In fondo alla pagina di una regola, **«Ultime esecuzioni»** elenca quando la regola ha agito: **Ora**, **Esito**
(rifiutata, errore e, con «Registro dettagliato», eseguita e condizione falsa), **Evento**, **Record** (come link alla
vista dati se si vede la tabella), **Persona**, **Catena** (identificativo breve e livello, usabile come filtro: tutte
le esecuzioni dello stesso salvataggio), **Versione**, **Durata** e **Messaggio**. I valori dei record non vi compaiono
mai. L’elenco è visibile a chi può modificare la regola.

Di norma SAFT registra solo rifiuti ed errori. L’opzione **«Registro dettagliato»** (in alto nella sezione «Regola»,
accanto ad «Attivo») aggiunge
ogni esecuzione e ogni condizione non soddisfatta – utile durante la configurazione, ma molte voci in una grande
importazione. L’attività di sistema **«Ridurre il registro delle regole»** elimina ogni giorno alle 03:35 le voci più
vecchie di 30 giorni ([Attività pianificate](#12-attività-pianificate)). Per un pulsante, ogni clic compare sempre
nell’elenco come «eseguita» o «saltata». Le regole personali non hanno l’opzione; per loro compaiono solo gli errori, i
messaggi stessi nella campanella.

### Avviare un processo da una regola

Una regola **dopo il salvataggio** può avviare un [processo](#19-processi-automazione) eseguito per un record
della sua tabella. Nel modulo è l’azione **«Avvia processo»**: scegliete il processo (vengono proposti i processi
approvati dell’app collegati a questa tabella) e indicate per ciascuno dei suoi parametri una formula sul record. In
JSON:

```json
{ "id": "ueberwachen", "block": "command", "command": "process.start", "process": "zahlung_ueberwachen",
  "params": { "hinweis": "'Vom Knopf gestartet'" } }
```

- **Record:** il record che attiva la regola viene passato senza indicazione; il processo lo conosce come `@record`.
- **Dopo il salvataggio:** l’avvio avviene solo a scrittura conclusa. Se il salvataggio fallisce, non parte nulla; la
  prova nomina il processo, ma non lo avvia.
- **Una volta per record:** se per il record è già in esecuzione un’istanza del processo, non ne parte una seconda.
  Un processo disattivato viene saltato, il salvataggio riesce.
- **Effetto e approvazione:** l’effetto della regola indica `{ "command": "process.start", "process": "<chiave>" }`;
  chi approva la regola ha bisogno di *Processi: gestire*. Chi salva non ha bisogno di alcun diritto di avvio.
- **Non possibile:** con l’evento «eliminato» e nelle regole personali. L’assistente per le regole non propone
  questa azione.

### Pulsante nella riga dei dati

Una regola con l’evento **pulsante** (`"events": ["manual"]`) viene eseguita quando qualcuno la attiva nella vista
dati, p. es. «Crea conferma» per le iscrizioni selezionate. Ha il momento «dopo il salvataggio» e le stesse azioni
(creare un record, modificare record, Messaggio a …), ma nessun campo sotto `fields`. La condizione è la **Condizione
preliminare** per record: se non è soddisfatta, il record viene saltato. `changed()` è falso, `old(campo)` è il valore
salvato e `user()` la persona che clicca.

- **Dove:** nel menu di una riga e come azione multipla per le righe selezionate, nella vista dati e nelle tabelle di
  dettaglio, non nel cestino. L’etichetta è il nome della regola.
- **Conferma:** Una finestra mostra il riepilogo della regola e il numero di record. Poi SAFT comunica «eseguita per n,
  saltata per m».
- **Tutto o niente:** Un clic è una transazione su tutti i record selezionati. Se un’azione fallisce per un record, non
  viene salvato nulla e il messaggio nomina la regola. Al massimo tanti record quanti per le azioni multiple
  (`APP_DATA_BULK_MAX`); i record che la persona non vede secondo i suoi diritti sulle righe non vengono inclusi.
- **Diritto:** Con l’approvazione nasce il diritto dell’app **«Esegui regola: nome»**, che si assegna nel modulo dei
  ruoli. Il pulsante lo vedono le persone con questo diritto o con *Processi: gestire*, se possono vedere la tabella.
- **Cronologia e prova:** Le conseguenze compaiono nella cronologia con «(dalla regola «Nome»)». La [prova](#prova)
  conosce l’evento «pulsante» con un record scelto. Un clic non si può ancora annullare nel suo insieme; i singoli
  record si annullano nella cronologia.

Se il pulsante non è stato eseguito per **nessun** record, SAFT mostra, al posto del messaggio di riuscita, un
avviso con il motivo: la **descrizione** della regola e, solo se non ne ha, la condizione alla lettera. Scrivete
quindi nella descrizione di una regola con pulsante una frase che esprima il presupposto a parole, p. es. «Solo per le
fatture inviate con un importo aperto.» Se il pulsante è stato eseguito solo per una parte, la stessa frase completa
il messaggio di riuscita.

### Regole personali

Una **regola personale** invia alla sua proprietaria un messaggio nella campanella quando qualcun altro crea o modifica
un record e la condizione è soddisfatta, p. es. «Avvisami quando un’iscrizione viene confermata». Si crea con
**«Regola personale …»** nell’elenco delle regole, con il diritto dell’app *Processi: automazioni personali* e il
diritto di vedere la tabella.

- **Forma:** tabella, evento «creato» e/o «modificato» (con campi), condizione e come unica azione **«Allora: messaggio
  a me»** con titolo e testo. Condizione e segnaposto conoscono solo i campi di questo record, né record collegati né
  riepiloghi. Nel JSON è un blocco `notify` a `{"owner": true}` senza `effect`.
- **Senza approvazione:** Ogni versione valida vale subito dopo il salvataggio. Al massimo 20 regole personali per
  persona e app.
- **Cosa viene segnalato:** solo i record che la proprietaria può vedere secondo i suoi diritti sulle righe, e solo le
  modifiche di altre persone (anche tramite importazione, elaborazioni e regole), non le proprie. Se molti record sono
  interessati in una volta, arrivano 5 messaggi singoli e poi un messaggio riassuntivo con un link alla tabella. Il
  messaggio rimanda al record. Una regola personale non modifica nulla e non impedisce mai il salvataggio.
- **In pausa:** Senza il diritto, senza accesso alla tabella o con un account inattivo o eliminato la regola è in pausa;
  l’elenco ne indica il motivo. Se l’account viene ripristinato, vale di nuovo. Solo quando l’account viene eliminato
  definitivamente, SAFT elimina le sue regole personali.
- **Elenco:** La proprietaria vede le sue regole personali, l’amministrazione dell’app le vede tutte, con
  «Personale · nome» nella colonna **«Ambito»** e il filtro omonimo. L’amministrazione può consultare e disattivare le regole personali
  altrui (la proprietaria ne viene informata); modificarle può solo la proprietaria. Le regole personali non vengono
  esportate con l’app.
- **Promemoria per data:** Una regola agisce solo al salvataggio. Per «avvisare una settimana prima della data
  prevista» usi un’[elaborazione](#17-elaborazioni-automazione) personale con pianificazione.

### Assistente per le regole

Con il diritto dell’app **Assistente IA: Automazione**, il pulsante **Assistente** su **«Crea»** e **«Modifica»** di una
regola apre un pannello accanto al modulo, come per le [elaborazioni](#assistente-per-le-elaborazioni). La persona ha
bisogno anche di *Processi: gestire* nell’app, dell’interruttore principale e di un fornitore configurato
([capitolo 13](#13-funzioni-ia)). Descriva la regola con parole sue, p. es. «Un progetto può passare a uno stato
concluso solo se è inserita una data di fine», oppure che cosa deve cambiare.

- **Bozza:** L’assistente lavora sulla regola così come è nell’editor (anche dopo modifiche nel modulo o nel JSON).
  Imposta tabella, eventi, campi, condizione e momento e modifica le azioni tramite il loro identificativo; le altre
  restano. Dopo ogni passo SAFT verifica come sulla pagina; corregge un errore una volta e, se ne resta uno, lo nomina.
- **Una regola per pagina:** Se una parte della richiesta richiede un’altra condizione (p. es. «priorità alta per must
  do» accanto a «concluso solo con data di fine»), l’assistente costruisce solo questa regola e descrive la seconda;
  la crea con **«Crea»** nell’elenco, dove l’assistente può costruirla allo stesso modo.
- **Sotto la risposta:** **«Verifica»** (senza errori o quanti), gli avvisi e il **riepilogo** in frasi, senza IA.
  L’assistente non fa prove; la avvia dopo il salvataggio con **«Prova»** su un record a scelta ([Prova](#prova)).
- **Applica:** **«Applica»** inserisce la regola nel JSON, con l’effetto che SAFT deduce; il modulo «Se … e … allora»
  ne segue. Alla creazione l’assistente compila i campi vuoti nome, descrizione e chiave. **«Annulla»** ripristina lo
  stato precedente. Si salva con **«Crea»** o **«Salva»**; la nuova versione è efficace solo con
  l’[approvazione](#approvazione-e-ordine). L’IA non salva e non approva mai.
- **Spiegare:** Su richiesta («Spiegami la regola») l’assistente spiega la regola più in dettaglio e non cambia nulla.
  Il riepilogo sotto l’editor resta senza IA.
- **Livello di dati 0:** Il modello vede tabelle, campi, formule, la regola e gli errori di verifica, né record né
  conteggi. La conversazione è una sessione per persona e regola; alla creazione passa alla nuova regola con «Crea».
- **Modello:** voce «Automazione» sotto **Modello per assistente** ([Configurazione](#configurazione)), in comune con le
  elaborazioni.
- **Ruoli e regole personali:** L’assistente conosce i nomi dei ruoli dell’app e propone solo questi. Se desidera un
  messaggio solo a sé stesso, rimanda a «Regola personale …»; sulle pagine delle regole personali l’assistente non c’è.

## 19. Processi (automazione)

Un **processo** è una sequenza di comandi e condizioni che si ferma ai **punti di attesa** e più tardi prosegue da
sola – per solleciti e scadenze, ad esempio «sollecitare una fattura 10 giorni dopo la scadenza». A differenza di
un’[elaborazione](#17-elaborazioni-automazione), un processo non seleziona un insieme e non ha anteprima: riguarda un
caso, di solito un record che la persona che lo avvia indica come parametro, e può essere in corso più volte in
parallelo. Come le utenti e gli utenti avviano un processo è descritto nella
[Guida dell’utente 4.20](USER_GUIDE.it.md#420-avviare-processi). Un processo attende il **tempo**, un **record** o una
**persona** (approvazione o inserimento in «I miei compiti») o un **sottoprocesso**; può ripetere passaggi, elaborare insiemi e si avvia a mano, al salvataggio, da una regola o
secondo una pianificazione. I
processi appartengono a un’app, ma non viaggiano con la definizione dell’app; la demo della scuola di musica crea
«Rechnung nachfassen» tramite il seeder della demo.

**Menu:** **Automazione › Processi**, visibile a chi ha *Processi: gestire* e a chi può avviare un processo. L’elenco
mostra per ogni processo nome, attivo, versione, **Istanze aperte** (in attesa, in corso, sospese) e l’app.

### Creare un processo

**«Crea processo»** chiede app, chiave, nome, descrizione e la definizione come JSON nel formato `saft-process/1` con
`"kind": "process"`. Sopra si trova il modulo «Svolgimento» (vedi la sezione
Modulo «Svolgimento» di un processo più sotto). Sotto il JSON si trovano, come per un’elaborazione, il **risultato del controllo**, il
**riepilogo** in frasi e l’**effetto**.

```json
{
  "format": "saft-process/1", "kind": "process", "key": "rechnung_nachfassen",
  "trigger": { "on": "manual" },
  "params": [
    { "name": "rechnung", "type": "record", "table": "musikschule_rechnungen", "required": true },
    { "name": "tage", "type": "number", "default": 10 }
  ],
  "effect": [ { "command": "record.search", "table": "musikschule_rechnungen" }, { "command": "notify" } ],
  "steps": [
    { "id": "warten", "block": "wait", "until": "add_days(param(rechnung).faellig_am, param(tage))" },
    { "id": "pruefen", "block": "if", "condition": "param(rechnung).offen > 0",
      "then": [ { "id": "melden", "block": "command", "command": "notify", "to": { "role": "Musikschule" },
                  "title": { "de": "Rechnung {{param(rechnung).rechnungsnummer}} ist noch offen" } } ] }
  ]
}
```

| Blocco | Significato |
|---|---|
| `command` | un comando come in un’elaborazione: `record.create`, `record.update`, `record.update_where`, `record.delete`, `record.restore`, `notify`, `task.create`, `document.generate` per un record; `as` ricorda un record creato come `@name`, anche oltre i punti di attesa |
| `if` | condizione come formula con i rami `then` ed `else`, a qualsiasi profondità |
| `wait` | punto di attesa: `until` con una formula che dà una data o un momento, oppure `for` con `{ "minutes": n }`, `{ "hours": n }` o `{ "days": n }`, oppure `when` con una condizione su un record, più `timeout` e `on_timeout` (vedi «Processo per un record») |
| `human` | passaggio per le persone: approvazione o inserimento, a persone o a un ruolo, con scadenza (vedi «Passaggi per le persone») |
| `repeat` | ripete i suoi passaggi finché vale una condizione (vedi «Ripetere, sottoprocessi e insiemi») |
| `call` | avvia un altro processo come sottoprocesso, con o senza attesa |
| `select`, `foreach` | seleziona un insieme e lo elabora per record, come in un’elaborazione ma senza anteprima |
| `fail` | interrompe con il messaggio sotto `message` (per lingua); l’istanza non è riuscita |
| `end` | termina il processo in anticipo come concluso |

- **Record del processo:** un parametro di tipo `record`; ne leggete i campi con `param(nome).campo`, anche attraverso
  le relazioni. Viene letto lo stato al momento del passaggio, non quello dell’avvio.
- **`wait`:** Una data sotto `until` risveglia alle 00:00. Se il momento è già passato quando si raggiunge il punto di
  attesa, il processo prosegue senza fermarsi; il protocollo lo annota. `today()` e `now()` indicano il momento del
  tratto in corso, non l’avvio.
- **Un tratto, tutto o niente:** I passaggi da un punto di attesa al successivo vengono eseguiti in un’unica
  transazione. Se uno non riesce, l’intero tratto è annullato e l’istanza non è riuscita.
- **Non ancora possibile:** `preview` e i processi personali; il controllo li rifiuta con un’indicazione.
- **A partire da parole:** su richiesta l’[assistente per i processi](#assistente-per-i-processi) costruisce il
  processo.

### Modulo «Svolgimento» di un processo

Sopra il JSON si trova, come per un’elaborazione, il modulo **«Svolgimento»**: modulo e JSON procedono insieme, viene
salvato il JSON, e il modulo inserisce da sé l’effetto. A differenza di un’elaborazione, un processo non ha una forma
fissa. Il modulo ha tre parti, compresse e con un’indicazione breve:

- **Parametri:** come per un’elaborazione.
- **Attivazione:** «A mano, secondo una pianificazione o come sottoprocesso» oppure «Per un record» con la tabella, gli
  eventi (creato, modificato), i campi e la condizione (vedi la sezione Processo per un record più sotto).
  Con «Per un record» c’è anche l’interruttore **«Avviare a mano sul record»**. Per un compito, un messaggio o un’e-mail,
  «Persona dal campo o dal parametro» offre i parametri «Persona» accanto ai campi di tipo persona; le persone fisse
  stanno sotto «Persone specifiche» (vedi [Modulo «Se … e … allora»](#modulo-se--e--allora)).
- **Passaggi:** in ordine libero e annidati: *Attendere* (una durata, fino a un momento preciso o finché un record
  soddisfa una condizione, con una scadenza e i passaggi alla scadenza), *Compito per persone* (approvare o inserire
  indicazioni), *Condizione*, *Ripetere*, *Avviare un sottoprocesso*, *Selezione* e *Per risultato*, *Interrompere con
  un messaggio*, *Terminare il processo* e i comandi delle elaborazioni, compreso *Generare un documento*.

In ogni punto la scelta del tipo offre solo ciò che il processo vi consente: per risultato né attese né compiti, in
una ripetizione nessuna selezione. In ogni punto gli editor di formule conoscono il record, i parametri e i risultati
dei passaggi precedenti. Un passaggio che il modulo non può mostrare appare come **«Solo nel JSON»**: con il suo
testo, spostabile ed eliminabile; vale per i comandi `record.create_each`, `record.update_where` e `record.restore`,
per le chiavi sconosciute e per i passaggi oltre cinque livelli. Un’attivazione o dei parametri che il modulo non
conosce sono bloccati come parte; il resto resta modificabile. I quattro processi della scuola di musica rientrano
interamente nel modulo.

### Processo per un record

Con `"trigger": { "on": "record", "table": … }` un processo viene eseguito **per un record** di una tabella del
designer di tabelle. L’esempio **«Zahlung überwachen»** della scuola di musica si avvia quando una fattura viene
inviata e ne attende il pagamento:

```json
{
  "format": "saft-process/1", "kind": "process", "key": "zahlung_ueberwachen",
  "trigger": { "on": "record", "table": "musikschule_rechnungen", "events": ["updated"], "fields": ["status"],
               "when": "status = 'versendet' and offen > 0" },
  "effect": [ { "command": "record.search", "table": "musikschule_rechnungen" }, { "command": "notify" } ],
  "steps": [
    { "id": "zahlung", "block": "wait", "when": "offen <= 0", "timeout": "add_days(faellig_am, 10)",
      "on_timeout": [
        { "id": "erinnern", "block": "command", "command": "notify", "to": { "role": "Musikschule" },
          "title": { "de": "Rechnung {{rechnungsnummer}} ist zehn Tage nach Fälligkeit noch offen" } },
        { "id": "ende", "block": "end" } ] },
    { "id": "bezahlt", "block": "command", "command": "notify", "to": { "role": "Musikschule" },
      "title": { "de": "Rechnung {{rechnungsnummer}} ist bezahlt" } }
  ]
}
```

- **Avvio al salvataggio:** con `events` (`created`, `updated`), più `fields` e `when` come per le
  [regole](#18-regole-automazione) (`changed()`, `old()`). L’avvio avviene dopo il salvataggio; il primo tratto viene
  eseguito subito. I parametri obbligatori richiedono un valore predefinito, perché nessuno li inserisce. Nessun
  processo si avvia all’eliminazione.
- **Avvio da una regola:** senza `events` il processo viene avviato solo dall’azione «Avvia processo» di una regola
  della stessa tabella (capitolo 18), anche tramite un pulsante. Le due cose si combinano, come nell’esempio.
- **`@record`:** il record è disponibile in formule e segnaposto (`offen`, `@record.status`,
  `{{rechnungsnummer}}`) ed è il bersaglio di `record.update` senza `table`. Ogni tratto legge lo stato attuale.
- **Avvio manuale dal record:** con `"manual": true` (vedi
  [Avvio manuale da un record](#avvio-manuale-da-un-record)).
- **Una volta per record:** al massimo un’istanza aperta per processo e record. Per un processo di questo tipo non
  esiste «Avvia».
- **`wait` con `when`:** una condizione sul record del processo oppure, con `record`, su un altro (`@nome`,
  `param(x)`). Legge solo i campi di quel record, anche quelli calcolati come una somma sui record figli; il controllo
  rifiuta i campi di record collegati, `count()` ed `exists()`. Se la condizione è già soddisfatta, il processo non si
  ferma.
- **`timeout` e `on_timeout`:** la scadenza è una formula (data o momento) o una durata come per `for`. Quando è
  raggiunta, vengono eseguiti i blocchi sotto `on_timeout`; senza `on_timeout` l’istanza non riesce e
  l’amministrazione dell’app riceve una notifica. Senza `timeout` il controllo avverte: l’istanza attenderebbe
  altrimenti a tempo indeterminato.
- **Risveglio:** ogni modifica del record tramite SAFT verifica la condizione subito dopo il salvataggio, anche se
  cambia solo un campo calcolato (p. es. per un nuovo pagamento). La pagina dell’istanza mostra «In attesa di
  Fatture: …, al più tardi fino al …»; **Proseguire ora** continua come se la condizione fosse soddisfatta.
- **Record eliminato:** l’istanza termina come annullata.
- **Tabelle collegate:** per le tabelle del connettore di tabelle non esistono né l’attivatore né `wait` con `when`;
  SAFT non si accorge delle modifiche nel database esterno. Attendete invece il tempo e verificate poi con `if`.
- **Notifiche:** se un’istanza avviata da sola si ferma, lo viene a sapere l’amministrazione dell’app, non la persona
  che ha salvato.
- **Ripristino:** dopo il ripristino dei dati di un’app, le istanze aperte continuano con lo stato ripristinato; SAFT
  verifica di nuovo tutti i punti di attesa e lo comunica all’amministrazione.
- **Catene:** se un processo modifica la tabella a cui è collegato, il controllo avverte. Se processi e regole si
  attivano a vicenda per più di 5 livelli, il salvataggio che li attiva fallisce con un messaggio.

### Avvio manuale da un record

Con `"manual": true` nell’attivazione (nel modulo l’interruttore **«Avviare a mano sul record»**) un processo per un
record si avvia anche a mano, dove si trova l’occasione: **«Avvia workflow»** nel dialogo **«Workflow»** del
record (icona nella riga dell’elenco dei dati) e come azione di gruppo per i record selezionati
([Guida dell’utente 4.23](USER_GUIDE.it.md#423-workflow-su-un-record)). Il dialogo mostra il riepilogo e i parametri del processo. Un modello tipico è
«Chiedere un’approvazione»:

```json
{
  "format": "saft-process/1", "kind": "process", "key": "freigabe_einholen",
  "trigger": { "on": "record", "table": "musikschule_rechnungen", "manual": true },
  "params": [
    { "name": "pruefer", "type": "person", "required": true, "label": { "it": "Chi approva?" } },
    { "name": "prioritaet", "type": "text", "options": ["hoch", "normal"], "default": "'normal'" }
  ],
  "effect": [ { "command": "record.search", "table": "musikschule_rechnungen" }, { "command": "notify" } ],
  "steps": [
    { "id": "freigabe", "block": "human", "kind": "approve", "to": { "user": "param(pruefer)" }, "as": "ok",
      "title": { "it": "Approvare la fattura {{rechnungsnummer}} ({{param(prioritaet)}})" } },
    { "id": "melden", "block": "command", "command": "notify", "to": { "starter": true },
      "title": { "it": "Fattura {{rechnungsnummer}}: {{param(pruefer)}} ha deciso" } }
  ]
}
```

- **Chi può avviare:** chi può avviare il processo (*Avviare il processo*, per processo) e leggere la tabella. Il
  processo deve essere attivo e approvato. Non c’è un nuovo diritto.
- **Con o senza `events`:** senza `events` il processo parte solo a mano o da una regola; con `events` anche al
  salvataggio. I parametri obbligatori hanno allora bisogno di un valore predefinito.
- **Più record:** un’istanza per record, al massimo 50 per clic. I record in cui il processo è già in corso o che la
  persona che avvia non vede vengono saltati; il messaggio ne indica il numero.
- **Parametro «Persona»:** la scelta offre i membri attivi dell’app che possono leggere il record (con più record: tutti
  quelli selezionati), anche secondo i loro diritti sulle righe. SAFT lo verifica a ogni avvio. Una pianificazione
  salta un processo con un parametro «Persona» obbligatorio, perché nessuno lo inserisce.
- **Sezione «Workflow»:** mostra sul record le istanze in corso con stato, responsabili e link al compito, e le ultime
  dieci concluse con il loro esito. Visibile a chi legge il record; i link solo a chi può vedere l’istanza o il
  compito. **«Ritira»** annulla l’istanza (i compiti aperti decadono) e spetta alla persona che ha avviato e a chi
  sorveglia o gestisce i processi.
- **Non incluso:** tabelle collegate e processi personali.

### Modelli forniti

SAFT fornisce quattro workflow frequenti come **modelli**. Attivate un modello per una tabella; SAFT crea allora una
**copia** come processo ordinario per un record, con `"manual": true` e i parametri del modello. In seguito modificate
la copia come ogni altro processo; il modello stesso non cambia.

| Modello | Svolgimento | Responsabile |
|---|---|---|
| **Chiedere un’approvazione** | compito «Si prega di approvare: …» entro la scadenza; la persona che ha avviato riceve «Approvato» o «Respinto» con l’osservazione | una persona, scelta all’avvio, o un ruolo |
| **Chiedere un’informazione** | compito «Si prega di fornire l’informazione: …» con la domanda del dialogo di avvio entro la scadenza; la risposta va alla persona che ha avviato | una persona, scelta all’avvio, o un ruolo |
| **Ricordamelo** | attende fino alla data scelta e ricorda poi il record alla persona che ha avviato nella campanella | – |
| **Presa visione** | compito «Si prega di prendere visione: …», che si può solo confermare (`"kind": "confirm"`); la persona che ha avviato ne è informata con l’osservazione | un ruolo |

I testi indicano il record con il primo campo della visualizzazione e la tabella, per esempio «Si prega di approvare:
R-2026-001 (Rechnungen)», e sono disponibili in tutte le lingue.

**Attivare:** **«Attivare un modello»** si trova in alto in **Automazione › Processi** (lì scegliete prima app e
tabella) e nel **Table-Designer** durante la modifica di una tabella (per questa tabella). Il dialogo chiede:

- **Modello** con la sua descrizione. Se è già attivo per la tabella, un avviso indica le copie esistenti; un’altra
  copia richiede un altro nome.
- **Responsabile:** «Persona scelta all’avvio» (il dialogo di avvio chiede la persona, vedi parametro «Persona») o
  «Ruolo» con un ruolo dell’app.
- **Scadenza in giorni (predefinita):** il dialogo di avvio propone oggi più questo numero di giorni; la persona che
  avvia può cambiare la data.
- **Chiave, nome e descrizione:** precompilati (chiave per esempio `approval_rechnungen`, per un’altra copia
  `approval_rechnungen_2`), nome e descrizione per lingua. La chiave è poi fissa; da essa nasce il diritto
  *Avviare il processo*.
- **Possono avviare:** ruoli dell’app che ricevono il diritto *Avviare il processo*. Sono proposti i ruoli che leggono
  la tabella; sono offerti solo se potete modificare i ruoli dell’app (diritto «Ruoli: modificare»).
- **Approvare e attivare subito** (predefinito attivo): approvate la copia con i vostri diritti come con «Approva la
  versione 1». Senza la spunta, o se l’approvazione non riesce per i vostri diritti, nasce una bozza inattiva; il
  messaggio ne indica il motivo.
- **Svolgimento:** il riepilogo della copia, come lo mostrerà poi il dialogo di avvio.

Chi attiva ha bisogno di *Processi: gestire* nell’app. Il dialogo non offre tabelle collegate né tabelle inattive.

**Origine:** la pagina della copia mostra sotto le indicazioni **«Modello: Chiedere un’approvazione, versione 1»**. Se
un aggiornamento successivo di SAFT porta una versione più recente del modello, lì compare un avviso; la copia non
cambia.

**Nei pacchetti delle app:** una copia è un processo ordinario e viaggia nel pacchetto sotto `automations`, senza
indicazione dell’origine. La scuola di musica fornisce «Chiedere un’approvazione» per le fatture (ruolo «Musikschule») e
«Ricordamelo» per gli allievi.

### Passaggi per le persone

Con il blocco **`human`** un processo attende una persona: un’**approvazione** (`"kind": "approve"`, approvare o
respingere con un’osservazione), un **inserimento** (`"kind": "input"` con `fields`) o una **presa visione**
(`"kind": "confirm"`, solo confermare con un’osservazione, senza respingere). Il compito compare presso i
destinatari sotto **I miei compiti** ([Guida dell’utente 4.21](USER_GUIDE.it.md#421-i-miei-compiti)), nel widget
omonimo e nella campanella; una volta svolto, il processo prosegue subito. L’esempio **«Zahlungsaufschub»**
(dilazione di pagamento) della scuola di musica chiede alla persona che avvia motivo e giorni e sottopone la richiesta
al ruolo «Schulleitung» (l’amministrazione richiede, la direzione decide):

```json
{
  "format": "saft-process/1", "kind": "process", "key": "zahlungsaufschub",
  "trigger": { "on": "manual" },
  "params": [ { "name": "rechnung", "type": "record", "table": "musikschule_rechnungen", "display": ["rechnungsnummer"] } ],
  "effect": [ { "command": "record.search", "table": "musikschule_rechnungen" }, { "command": "notify" } ],
  "steps": [
    { "id": "antrag", "block": "human", "kind": "input", "to": { "starter": true }, "as": "antrag",
      "record": "param(rechnung)",
      "title": { "it": "Motivare la dilazione della fattura {{param(rechnung).rechnungsnummer}}" },
      "fields": [ { "name": "grund", "type": "text", "required": true, "label": { "it": "Motivo" } },
                  { "name": "tage", "type": "number", "default": "30", "required": true, "label": { "it": "Giorni di dilazione" } } ] },
    { "id": "freigabe", "block": "human", "kind": "approve", "to": { "role": "Schulleitung" }, "as": "freigabe",
      "timeout": "add_days(today(), 5)", "record": "param(rechnung)",
      "title": { "it": "Dilazionare la fattura {{param(rechnung).rechnungsnummer}} di {{@antrag.tage}} giorni" },
      "text": { "it": "Motivo: {{@antrag.grund}}" } },
    { "id": "ergebnis", "block": "if", "condition": "@freigabe.approved",
      "then": [ { "id": "freigegeben", "block": "command", "command": "notify", "to": { "starter": true },
                  "title": { "it": "Dilazione approvata" } } ],
      "else": [ { "id": "abgelehnt", "block": "command", "command": "notify", "to": { "starter": true },
                  "title": { "it": "Dilazione respinta" }, "text": "{{@freigabe.comment}}" } ] }
  ]
}
```

- **`to`:** come per `notify`: `"starter": true` (chi ha avviato), `role` (un ruolo dell’app) e `user` (una formula che
  dà una persona, per esempio un campo di tipo «Utente» del record del processo o
  `param(x)` con un parametro «Persona»); più indicazioni si sommano. Un ruolo
  vale in modo continuo: chi lo riceve più tardi vede anche il compito. Se non si trova nessuno che possa svolgere il
  compito, il compito nasce comunque, e chi gestisce i processi riceve il messaggio «Compito senza destinatario».
- **`record`:** il record di cui si tratta nel compito, ad es. `"record": "param(rechnung)"` o `@nome` da un passo
  precedente. «I miei compiti» lo mostra come link, così nessuno deve cercarlo. Senza indicazione il compito è legato
  al record del processo o al risultato; in un processo senza record (avviato a mano) quindi a nessuno. Se il parametro
  è vuoto durante l’esecuzione, il compito nasce senza link. Nel modulo il campo si chiama **«Per quale record»**.
- **Chi lo vede:** i membri attivi dell’app tra i destinatari e, se il compito è legato a un record, solo chi può
  leggere quel record; le persone scelte devono vedere la sua tabella. Anche la campanella lo segnala solo a loro. Chi ha *Processi: gestire* vede e svolge ogni compito aperto dell’app. Chi
  lo svolge per primo lo svolge per tutti.
- **`title` e `text`:** per lingua con segnaposto (`{{campo}}`, `{{param(x).campo}}`, `{{@nome.campo}}`), inseriti alla
  creazione del compito.
- **`fields`** (solo per `input`): la stessa descrizione di `params` (nome, tipo, etichetta per lingua, obbligatorio,
  valore predefinito, per «Record» tabella e campi visualizzati); il modulo del compito è quello della finestra di
  avvio.
- **`as`:** il risultato è poi disponibile come variabile: `@nome.approved` (vero/falso) e `@nome.comment` per
  un’approvazione, `@nome.comment` per una presa visione, `@nome.<campo>` per un inserimento – anche oltre i punti di
  attesa successivi. Una presa visione non vale come approvazione: prima di un comando delicato il controllo continua a
  richiedere un’approvazione (`approve`).
- **`timeout` e `on_timeout`:** come per `wait` con `when`. Con `on_timeout` il compito è «Scaduto» dopo la scadenza e
  i blocchi sottostanti vengono eseguiti. Senza `on_timeout` SAFT ricorda una volta il compito ai destinatari e alla
  gestione nella campanella; il compito resta aperto, l’istanza continua ad attendere.
- **Chi agisce dopo:** il pezzo dopo lo svolgimento lavora con l’effetto del processo; il registro delle modifiche
  indica la persona che ha svolto il compito. Dopo il punto di attesa successivo non indica di nuovo nessuno.
- **Pagina dell’istanza:** stato «In attesa di un compito» con **«In attesa del compito …»** e **«Apri il compito»**;
  il protocollo indica chi ha approvato, respinto, inserito o preso visione, senza i valori. Un passo compare nel
  protocollo solo quando è concluso; se l’istanza attende il suo primo compito, mostra «Ancora nessun passo».
  «Proseguire ora» non esiste per un compito – svolgetelo come gestione. Se l’istanza viene annullata o non riesce, i suoi compiti aperti vengono
  annullati.
- **Non in `foreach`:** `human` e `wait` non stanno mai in un `foreach`; regole ed elaborazioni non conoscono `human`.

**Compiti senza attesa:** il comando **`task.create`** crea un compito **da fare** senza che nessuno lo attenda – nelle
regole dopo il salvataggio, nelle elaborazioni per risultato e nei processi. Indicazioni come per `notify` (`to`,
`title`, `text`), più `timeout` come scadenza: una volta raggiunta, SAFT ricorda una volta. Il compito è legato al
record salvato o al risultato; nelle elaborazioni e nei processi `record` ne indica un altro come per `human` (le regole
non lo conoscono). Nell’effetto `task.create` figura come `notify`; una prova non crea compiti, e il compito
non si può annullare. Elaborazioni e regole personali creano compiti solo per la loro proprietaria. Nei moduli l’azione
si chiama **«Compito per …»**.

### Ripetere, sottoprocessi e insiemi

**Ripetere:** `repeat` esegue i suoi `steps` e poi verifica `until`. Se la condizione non vale, segue il passaggio
successivo, al massimo `max` volte (predefinito 10, al massimo 100). Raggiunto `max`, vengono eseguiti i blocchi sotto
`on_max` e poi il resto del processo; senza `on_max` l’istanza fallisce e l’amministrazione riceve una notifica. Un
passaggio può attendere; il protocollo mostra ogni passaggio separatamente. Dopo ogni comando il processo rilegge i
record che legge tramite `param(x)` o `@name`; così `until` vede ciò che il passaggio ha modificato.

```json
{ "id": "mahnen", "block": "repeat", "until": "offen <= 0 or mahnstufe >= 3", "max": 3,
  "steps": [
    { "id": "erhoehen", "block": "command", "command": "record.update", "values": { "mahnstufe": "mahnstufe + 1" } },
    { "id": "warten", "block": "wait", "for": { "days": 10 } } ],
  "on_max": [ { "id": "melden", "block": "command", "command": "notify", "to": { "role": "Musikschule" },
                "title": { "it": "Fattura {{rechnungsnummer}} ancora aperta dopo tre solleciti" } } ] }
```

**Sottoprocessi:** `call` avvia un altro processo della stessa app, salvato per tutti e approvato. `process` indica la
sua chiave, `params` i suoi parametri come formule. Un processo per un record riceve il record con `record` oppure,
senza indicazione, il record o il risultato del chiamante della stessa tabella.

- **Attendere:** Con `"wait": true` (predefinito) il chiamante attende la fine del sottoprocesso e poi prosegue
  subito. La pagina dell’istanza mostra «Attende il sottoprocesso» con **«Apri il sottoprocesso»**; «Proseguire ora»
  lì non esiste. Con `"wait": false` il chiamante prosegue subito.
- **Risultato:** Con `as` sono disponibili `@name.done` (terminato), `@name.status` (`done`, `failed`, `cancelled`) e
  `@name.started` (avviato). I processi scambiano valori tramite record.
- **Errori:** Se un sottoprocesso atteso non termina come terminato, fallisce anche il chiamante; con
  `"on_error": "continue"` prosegue e può verificare `@name.status`.
- **Già aperto:** Se il processo è già in corso per il record, `call` non ne avvia un secondo; il protocollo annota
  «Non avviato: il processo è già in corso per questo record.», `@name.started` è falso e il chiamante non attende.
- **Interrompere:** Chi interrompe il chiamante interrompe anche il sottoprocesso che esso attende.
- **Effetto e approvazione:** Il sottoprocesso lavora con il proprio effetto e la propria approvazione. L’effetto del
  chiamante riporta «Avvia processo»; può quindi approvarlo solo chi ha *Processi: gestire*. Se un processo richiama sé
  stesso attraverso altri, il controllo lo rifiuta; più di 5 livelli annidati falliscono.
- **Pagina dell’istanza:** Sotto i dati il sottoprocesso mostra **«Chiamato da»**, il chiamante **«Sottoprocessi»**,
  ciascuno con un link.

**Insiemi:** `select` seguito direttamente da `foreach` elaborano un insieme come in un’elaborazione, senza anteprima.
Ogni risultato viene eseguito in una propria transazione; un errore su un risultato lascia intatti gli altri
(`on_error`: `continue`, `pause` o `fail`). La pagina dell’istanza mostra «Per risultato: … elaborati · … con errori».
`do` contiene solo `command`, `if` e `call` senza attesa; per attendere per ogni risultato, chiami un processo per un
record. Una ripetizione non contiene insiemi. L’esempio **«Offene Rechnungen überwachen»** della scuola di musica
avvia «Zahlung überwachen» per ogni fattura inviata con un importo aperto non ancora sorvegliata:

```json
"steps": [
  { "id": "offene", "block": "select", "table": "musikschule_rechnungen", "as": "offene",
    "where": "status = 'versendet' and offen > 0", "order": ["faellig_am"] },
  { "id": "je_rechnung", "block": "foreach", "in": "@offene", "do": [
      { "id": "ueberwachen", "block": "call", "process": "zahlung_ueberwachen", "wait": false } ] }
]
```

**Pianificazione:** Il tipo di attività **Avvia processo** ([capitolo 17](#17-elaborazioni-automazione),
«Pianificazione») avvia anche un processo senza record, con i valori predefiniti dei suoi parametri e senza persona.
Viene saltato finché un’istanza avviata dalla pianificazione è ancora aperta; quelle avviate a mano non contano. La
pagina di un processo mostra le sue pianificazioni. I processi per un record non possono essere pianificati.

### Approvare e avviare

Approvazione, versioni ed effetto dichiarato funzionano come per le elaborazioni
([capitolo 17](#17-elaborazioni-automazione)): un processo lavora con i diritti del suo effetto, indipendentemente
dalla persona che lo avvia, e può approvare solo chi ha *Processi: gestire* nell’app e possiede personalmente questi
diritti.

- **Diritti:** *Processi: gestire* per creare, modificare, approvare, eliminare e avviare; per ogni processo il
  diritto dell’app **Avviare il processo: <nome>**, creato con il processo e assegnato nel modulo dei ruoli. Chi avvia
  vede e gestisce le proprie istanze. *Processi: monitorare* vede e gestisce tutte le istanze, senza modificare né
  avviare processi (vedi «Monitorare, ripetere e revocare»).
- **Più istanze:** «Avvia» non è mai bloccato; un processo è in corso una volta per caso. Indicare due volte lo stesso
  record avvia due istanze.
- **Senza persona dopo il punto di attesa:** Fino al primo punto di attesa nel registro delle modifiche figura la
  persona che ha avviato, poi nessuno. Vale sia che abbia risvegliato l’attività, una
  pagina o «Proseguire ora». Dopo un passaggio per le persone figura, fino al punto di attesa successivo, la persona
  che l’ha svolto.
- **Nuova versione:** Le istanze in attesa terminano con la loro versione; la nuova versione vale per le nuove
  istanze.

### Attendere e proseguire

- **Risveglio:** L’attività di sistema **Proseguire i processi** ([Attività pianificate](#12-attività-pianificate))
  viene eseguita ogni 5 minuti e prosegue ciò che è in scadenza. Senza cron né web cron ciò avviene all’apertura
  dell’elenco dei processi, della pagina di un processo o di un’istanza.
- **Pagina dell’istanza:** stato «In attesa» con **«In attesa fino al …»**, sotto il protocollo per passaggio.
  **Proseguire ora** (solo con *Processi: gestire*) salta, dopo una conferma, il resto del tempo di attesa.
  «Interrompi» termina l’istanza; ciò che ha fatto rimane, e un sottoprocesso che essa attende viene interrotto con
  lei. Ripetere e revocare sono descritti nella sezione successiva.
- **Nessuna scadenza:** Le istanze in attesa e sospese di un processo non scadono; il tempo di attesa delle
  elaborazioni (24 ore) non vale per loro.
- **Notifica:** Se un tratto non riesce dopo un punto di attesa o si ferma a un limite, la persona che ha avviato e
  tutti coloro che hanno *Processi: gestire* o *Processi: monitorare* nell’app ricevono una notifica nella campanella
  con un link all’istanza. Se l’account della persona che ha avviato è disattivato, va solo alla gestione e al
  monitoraggio.
- **Approvazione non valida:** Se un processo perde la sua approvazione (capitolo 17), le istanze in attesa non
  vengono risvegliate. Se approvate di nuovo la stessa versione, proseguono da sole non appena il loro tempo è
  trascorso; se approvate un’altra versione, vengono interrotte.
- **App bloccata:** Durante un backup o un ripristino non viene risvegliato nulla; le istanze vengono trattate al
  passaggio successivo.

### Monitorare, ripetere e revocare

- **Diritto *Processi: monitorare*:** Chi lo ha in un’app vede le istanze di tutte le elaborazioni e di tutti i
  processi per tutti, le sospende, le riprende, le interrompe, ripete un passo e le revoca. Vede le definizioni in
  sola lettura: modificare, approvare e avviare restano a *Processi: gestire* o al diritto per elaborazione o
  processo. Non ne fanno parte «Proseguire ora» a un punto di attesa, lo svolgimento dei compiti altrui e il download
  del file raccolto di un’elaborazione. Le elaborazioni personali e quelle dell’assistente sono viste solo da chi le
  possiede e da chi gestisce l’app.
- **Automazione › Monitoraggio:** le istanze delle app in cui gestite o monitorate, per elaborazioni, processi ed
  elaborazioni dell’assistente. Il filtro «Stato» mostra per impostazione predefinita ciò che è aperto o fallito;
  gli altri filtri sono «Tipo», «Origine» (manualmente, pianificazione, al salvataggio, da una regola, come
  sottoprocesso, assistente), **«Ambito»** e «Persona». Il campo di ricerca cerca nel nome, nella persona e nel messaggio.
  Un clic apre l’istanza.
- **Ambito:** colonna negli elenchi e indicazione su ogni pagina di istanza, indipendente dall’origine: *Unica* (porta con
  sé la propria definizione), *Personale · nome* o *Per tutti*. *Definizione eliminata* significa che l’elaborazione o il
  processo dell’istanza non esiste più; si chiama allora «Esecuzione di una definizione eliminata». Poiché non dipende più da
  una definizione, la trovate solo qui: filtro «Ambito» su *Definizione eliminata*, filtro «Stato» vuoto.
- **Chi ha solo salvato non gestisce:** Se un processo parte al salvataggio, da una regola o come sottoprocesso, la
  persona che lo ha innescato vede l’istanza, ma solo gestione e monitoraggio possono sospenderla e interromperla.
- **Ripeti passo:** Se un processo è fallito per un errore in un passo (un comando, una formula, una regola rifiuta)
  o per un sottoprocesso fallito, la pagina dell’istanza mostra **«Ripeti passo»**. Risolvete prima la causa. Poi la
  parte fallita viene eseguita di nuovo dall’ultimo punto di attesa; ciò che aveva scritto al primo tentativo non era
  stato salvato. In un insieme riparte dal risultato fallito. Il protocollo conserva la riga fallita e segna le nuove
  con «Tentativo 2». Il pulsante non è offerto quando la definizione stessa ha terminato il processo (blocco «fail»,
  scadenza senza «on_timeout», ripetizione senza «on_max»), dopo un’interruzione e dopo una revoca. Se un processo
  chiamante ha atteso l’istanza, ripetete il passo lì (link «Al processo chiamante»); avvia un nuovo sottoprocesso.
- **Revocare:** Un processo terminato, fallito o interrotto può essere revocato come un’elaborazione
  ([capitolo 17](#17-elaborazioni-automazione)) non appena anche tutti i suoi sottoprocessi sono terminati. La revoca
  riprende l’istanza e tutti i sottoprocessi in un solo passaggio; il pulsante («Revoca processo») esiste quindi solo
  all’istanza più alta. La conferma indica il numero di sottoprocessi e ciò che resta: messaggi, documenti, numeri
  assegnati, compiti e processi avviati con «process.start».
- **Eliminare campi e tabelle:** Un campo disattivato o una tabella disattivata non può essere eliminato nel
  designer delle tabelle finché una versione con istanze aperte lo utilizza, anche una versione precedente. Il
  messaggio indica l’elaborazione o il processo, la versione e il numero di istanze. Attendete la loro fine o
  interrompetele. Blocca anche la versione attuale di un processo per tutti che è attivo o ha perso l’approvazione;
  modificate prima il processo o disattivatelo. SAFT aggiorna un campo rinominato nei processi ([Usata in](#usata-in)).

### E-mail e passi delicati

- **Elemento «E-mail a …»:** nelle elaborazioni («Svolgimento», passo per risultato), nelle regole dopo il salvataggio
  («Se … e … allora») e nei processi (JSON, comando `mail`). I destinatari sono la persona che ha avviato o salvato,
  un ruolo dell’app, una persona da un campo di tipo persona e **indirizzi**. Le persone ricevono l’e-mail
  all’indirizzo del loro account e nella loro lingua, gli indirizzi nella lingua predefinita dell’installazione.
  Oggetto e testo si inseriscono per lingua, con segnaposto come `{{nummer}}`; l’indirizzo di risposta è facoltativo.
- **Indirizzo da un campo:** chi non ha un accesso, come clienti o destinatari di fatture, riceve l’e-mail tramite
  «Indirizzo» con un segnaposto, anche tramite un collegamento, ad es. `{{kontaktperson.email}}` per la persona di
  contatto di una fattura. **Indirizzo da campo** propone i campi con un indirizzo e-mail (controllo «E-mail» o
  «mail» nel nome) e inserisce il segnaposto. L’**aiuto sull’invio di e-mail**, espandibile, lo riassume.
- **Quando parte:** solo dopo il salvataggio del passo o del record, mai in una prova. Se il salvataggio viene
  annullato, non parte nulla. Il mittente è l’indirizzo delle impostazioni, il nome viene dalla carta intestata
  dell’app. Ogni indirizzo conta per il limite **E-mail** (`limits.max_mails`); raggiunto il limite, l’elaborazione si
  ferma.
- **Inviare documenti:** `document.generate` con `"send": true` (nel JSON) invia ogni documento all’indirizzo del
  modello, con il suo oggetto e testo. Il modello deve avere un indirizzo; l’effetto indica `document.send`.
- **Diritti:** chi approva un’elaborazione, una regola o un processo con e-mail ha bisogno di **E-mail: inviare**, per i
  documenti di **Documenti: inviare**. Le elaborazioni personali inviano e-mail solo alla proprietaria, le regole
  personali nessuna; le proposte dell’assistente non ne contengono.
- **Delicato:** ciò che esce e non si può annullare è delicato; il riepilogo lo dice («Esce da SAFT, non
  annullabile»). Il controllo avverte in un processo quando nessuno approva prima di un passo delicato (passo per
  persone «Approva»), tranne prima della prima attesa di un processo avviato a mano; per un’elaborazione, quando invia
  senza anteprima o secondo un calendario senza conferma. La campanella e «Creare un compito» non sono delicati; restano
  in SAFT.
- **Errore:** se l’invio non riesce (server di posta), le modifiche salvate restano e nulla viene reinviato. Il
  protocollo dell’istanza segna il passo e la campanella lo segnala una volta alla persona che ha avviato e al
  monitoraggio; per una regola alla persona che ha salvato.
- **Revocare:** e-mail e documenti inviati restano; la conferma ne indica il numero.

### File e rapporti

- **Eseguire un rapporto:** nelle elaborazioni sotto «Prima» e nei processi (JSON, comando `report.run`). Scegliete un
  rapporto salvato dell’app, il formato del file (Excel, CSV o nessuno) e sotto **Come variabile** un nome, ad es.
  `presenza`. Il file corrisponde all’esportazione della pagina dei risultati e resta presso l’istanza; la pagina
  dell’istanza lo offre da scaricare. Con il nome i passaggi successivi dispongono: nei testi di
  `{{@presenza.count}}` (numero di righe) e `{{@presenza.file}}` (nome del file), nelle condizioni di
  `@presenza.count > 0`. I valori delle singole righe non sono variabili; si trovano nel file.
- **Quali rapporti:** un’elaborazione o un processo per tutti esegue solo rapporti **condivisi** dell’app, senza i
  diritti per riga di una persona, e chi lo approva deve poter eseguire il rapporto. Se in seguito viene eliminato o non
  è più condiviso, il passaggio fallisce. Un’elaborazione personale esegue ogni rapporto che la proprietaria vede, con
  i suoi diritti per riga.
- **Come allegato:** nel passaggio *E-mail a …* scegliete sotto **Allegati** i rapporti di «Prima»; in tutto al massimo
  10 MB, altrimenti il passaggio fallisce prima di inviare. Esempio «rapporto settimanale»: pianificazione ogni lunedì,
  interruttore «Selezionare record …» spento, sotto «Prima» il rapporto come `presenza`, poi una *Condizione*
  `@presenza.count > 0` con *E-mail a …* il ruolo direzione, allegato `presenza`.
- **Allegare un file:** a un campo file del risultato o di un altro record. L’origine è il file di un rapporto di
  «Prima» oppure i file di un campo file di un altro record dell’app (ad es. il contratto del cliente collegato),
  a scelta solo quelli con un certo nome; vengono copiati. Senza **Sostituire i file esistenti** si aggiungono a quelli
  presenti fino al massimo del campo; SAFT verifica tipi e dimensione come per un caricamento.
- **Rimuovere un file:** tutti i file caricati di un campo file o solo quelli con un certo nome. I documenti generati
  restano.
- **Diritti:** allegare e rimuovere richiedono gli stessi diritti di *Modifica record*, più la lettura dell’origine;
  destinazione e origine sono nell’app stessa. Nessun nuovo diritto.
- **Annullare:** i file allegati vanno via, quelli rimossi tornano; SAFT non li elimina finché esiste l’istanza. La
  conferma ne indica il numero.
- **Non nelle regole:** le regole non conoscono questi passaggi; usate elaborazioni e processi.

### Esportazioni, importazioni e lavori

- **Dove:** nelle elaborazioni direttamente sotto «Prima» (non in una condizione e non per risultato) e nei processi
  (JSON, comandi `export.start`, `import.start`, `work.start`). Le regole non conoscono questi passaggi.
- **Esportare dati:** una tabella dell’app con l’interruttore **Consenti esportazione** attivo, a scelta con una
  **condizione** (formula, parametri come `param(nome)`) e una scelta di campi, come Excel o CSV. Il file è lo stesso
  dell’esportazione dall’elenco.
- **Importare dati:** in una tabella dell’app con l’interruttore **Consenti importazione** attivo (non una tabella
  collegata). Il file (xlsx o csv) proviene dal campo file di un record, di solito da un parametro «Record»; se il
  campo contiene più file, indicate il nome del file. SAFT abbina le colonne tramite le intestazioni come
  nell’importazione dall’elenco; le regole di verifica valgono sempre. Un’importazione conta per il limite `max_records`
  dell’elaborazione; un file più grande non riesce prima di scrivere qualcosa.
- **Avviare un lavoro:** un lavoro che descrive i suoi parametri, ad es. «Acquisire stato dei dati» per una tabella
  collegata o un lavoro di un plugin. I parametri compaiono secondo il tipo: testo e numero come valore, data e sì/no
  come formula (ad es. `today()` o `@export.count > 0`). Un lavoro che non dice cosa fa vale come «verso l’esterno»;
  la verifica avvisa allora come per un’e-mail (vedi [E-mail e passi delicati](#e-mail-e-passi-delicati)).
- **Attendere la fine:** con l’interruttore l’elaborazione prosegue solo quando il lavoro è finito; fino ad allora
  l’istanza è *Attende un lavoro*. Solo allora esistono il file e il numero. Senza l’interruttore l’elaborazione avvia
  soltanto il lavoro e prosegue. **Se il lavoro non riesce:** interrompere l’esecuzione (predefinito) o continuare.
- **Come variabile:** con un nome, ad es. `export`, i passaggi successivi dispongono di `{{@export.count}}` (righe o
  record), `{{@export.status}}`, `{{@export.file}}` e nelle condizioni di `@export.done`. Il file di un’esportazione va
  sotto **Allegati** di un’*E-mail a …* o con *Allegare un file* in un campo file; la pagina dell’istanza lo offre da
  scaricare.
- **Dove tenere i file:** per i file che le elaborazioni importano o conservano, create una tabella dell’app con un
  campo file, ad es. «File di importazione» o «Esportazioni», con un record per scopo. Un’elaborazione prende il file
  tramite un parametro «Record» o un record fisso; un’esportazione ci arriva con *Allegare un file*. Posizioni fuori da
  SAFT (cartella, SFTP) non esistono ancora.
- **Diritti:** chi avvia ha bisogno degli stessi diritti dell’esportazione o importazione a mano (**Esportare**;
  **Creare** e **Importare**, più la lettura della fonte), con i propri diritti sulle righe. Un’elaborazione o un
  processo per tutti esporta senza diritti sulle righe; chi lo approva ha bisogno di questi diritti o deve poter
  avviare il lavoro con i parametri fissi. Non ci sono nuovi diritti.
- **Revocare:** i record importati finiscono nel cestino. Le esportazioni e gli altri lavori restano; la conferma li
  nomina.

### Report e voci di menu

- **Dove:** nelle elaborazioni direttamente sotto «Prima» e nei processi (JSON, comandi `report.create`,
  `report.update`, `report.delete`, `menu.create`, `menu.update`). Le regole non conoscono questi passi. I modelli di
  documento e i compiti pianificati seguiranno più tardi.
- **Creare un report:** come copia di un report dell’app con un nuovo nome (segnaposto ammessi, p. es.
  `Fatturato {{param(trimestre)}}`) e una descrizione. Una struttura del tutto diversa passa dal JSON (`definition`) o
  dall’assistente. Un’elaborazione per tutti crea un report **condiviso**; appartiene alla persona che approva
  l’elaborazione. Un’elaborazione personale crea un report **proprio, non condiviso**.
- **Modificare un report:** nome e descrizione; le indicazioni vuote restano come sono. Un’elaborazione personale
  modifica solo report propri e non condivisi.
- **Eliminare un report:** l’elaborazione rifiuta finché una voce di menu punta al report o un’altra elaborazione o un
  altro processo attivo lo esegue o lo aggancia a un menu. Le sue schede nella dashboard vengono eliminate con esso.
- **Creare una voce di menu:** denominazione per lingua (segnaposto ammessi), destinazione (un report, anche uno
  appena creato come `@nuovo`, una tabella o nessuna per un gruppo), gruppo (vuoto: il gruppo «Report» dell’app),
  icona e posizione (1 = per prima, vuota: alla fine). Al massimo tre livelli. Solo nelle elaborazioni e nei processi
  per tutti.
- **Modificare una voce di menu:** denominazione, gruppo, icona e posizione; le indicazioni vuote restano come sono.
- **Come variabile:** con un nome, p. es. `nuovo`, sono disponibili `{{@nuovo.title}}` (nome) e `@nuovo.report`
  (chiave), oppure `{{@nuovo.menu}}` per una voce di menu.
- **Diritti:** chi avvia o approva ha bisogno degli stessi diritti che a mano: *Report: creare* e la lettura della
  tabella, il diritto sul report per modificarlo ed eliminarlo, *Menu: creare* o *Menu: modificare*. Non ci sono nuovi
  diritti.
- **Revocare:** i report e le voci di menu creati vengono eliminati finché da allora non sono stati modificati. Le
  modifiche e le eliminazioni non si possono annullare; la verifica lo segnala e il riepilogo lo dice. La conferma
  nomina ciò che resta.

### Assistente per i processi

Con il diritto dell’app **Assistente IA: Automazione**, il pulsante **Assistente** su **«Crea processo»** e
**«Modifica processo»** apre un pannello accanto al modulo, come per le
[elaborazioni](#assistente-per-le-elaborazioni) e le [regole](#assistente-per-le-regole). La persona ha bisogno anche
di *Processi: gestire* nell’app, dell’interruttore principale e di un fornitore configurato
([capitolo 13](#13-funzioni-ia)). Descriva il processo con parole sue: che cosa lo avvia, che cosa attende, chi decide
e che cosa accade poi, p. es. «Promemoria: all’avvio scelgo un allievo e un numero di giorni. Trascorso questo tempo il
ruolo Musikschule deve ricevere un compito per chiamare l’allievo.»

- **Accesso:** «Crea» negli elenchi **Regole**, **Elaborazioni** e **Processi** apre la pagina con il pannello
  dell’assistente quando sono soddisfatte le condizioni del pulsante «Assistente»; gli elenchi non hanno un pulsante
  proprio.
- **Bozza:** l’assistente lavora sul processo così come si trova nel modulo (anche dopo modifiche nel modulo
  «Svolgimento» o nel JSON). Imposta parametri e attivazione («a mano» o «per un record» con tabella, eventi, campi e
  condizione) e modifica i passi tramite il loro identificativo; gli altri restano. Costruisce tutti i passi del
  modulo: attendere, compito per persone, condizione, ripetere, sottoprocesso, selezione e «per ogni risultato»,
  interrompere, terminare e i comandi, compresi e-mail, documenti, report, esportazioni e lavori. Dopo ogni passo SAFT
  verifica come nella pagina; l’assistente corregge un errore una volta e, se rimane, lo segnala.
- **Nuovo processo:** il modello con cui inizia «Crea processo» vale per l’assistente come processo vuoto; il suo
  passo d’esempio non rimane. Se ha già modificato il modello, l’assistente prosegue dal Suo stato.
- **Un processo per pagina:** se la richiesta necessita di un secondo processo, l’assistente costruisce solo questo e
  descrive l’altro. Richiama un processo esistente dell’app come **sottoprocesso**.
- **Sotto la risposta:** **«Verifica»** (senza errori o con quanti), gli avvisi, la **prova** e il **riepilogo** in
  frasi, senza IA. La prova arriva fino al primo punto di attesa o fino alla fine, non salva nulla e non notifica
  nessuno. Non ha luogo se il processo parte per un record o se un parametro obbligatorio non ha un valore
  predefinito; in tal caso mancano il record o il valore.
- **Applica:** **«Applica»** inserisce il processo nel JSON, con l’effetto che SAFT ne deriva; il modulo
  «Svolgimento» ne consegue. Alla creazione l’assistente compila i campi vuoti nome e descrizione. **«Annulla»**
  ripristina lo stato precedente. Si salva con **«Crea»** o **«Salva»**; il processo viene eseguito solo dopo
  l’[approvazione](#approvare-e-avviare). L’IA non salva e non approva mai.
- **Spiegare:** su richiesta («Spiegami questo processo») l’assistente spiega il processo più in dettaglio e non
  modifica nulla.
- **Pianificazione:** la pianificazione non fa parte della definizione. Per «ogni mese» l’assistente costruisce un
  processo avviato a mano e segnala che la pianificazione si imposta dopo l’approvazione.
- **Livello dati 0:** il modello vede tabelle, campi, formule, il processo, gli errori di verifica e i codici d’errore
  della prova, oltre ai nomi dei ruoli, degli altri processi, dei report e dei modelli di documento dell’app. Né record
  né conteggi. La conversazione è una sessione per persona e processo; alla creazione passa al nuovo processo con
  «Crea».
- **Modello:** voce «Automazione» in **Modello per assistente** ([Configurazione](#configurazione)), in comune con
  elaborazioni e regole.

### Processi dell’assistente

Con il diritto dell’app **Assistente IA: lavorare con i dati**, l’[Assistente · Dati](#assistente--dati) propone anche
**processi** quando la richiesta riguarda più tardi («ricordami», «quando è pagata», «chiedimi prima»;
[manuale d’uso 4.22](USER_GUIDE.it.md#422-processi-con-lassistente)). Come le sue elaborazioni, un tale processo è
un’istanza singola senza definizione nell’elenco; compare in **Automazione › Processi** nella scheda
**«Esecuzione unica»** e nel **Monitoraggio** con il tipo *Processo*.

- **Che cosa è permesso:** attendere (tempo, data, record con termine), passi per persone e compiti solo alla persona
  stessa, comandi sui record, notifiche alla persona, condizioni, ripetizioni e l’avvio di un processo per tutti che la
  persona può avviare. Nessun calendario, nessun avvio al salvataggio, nessun effetto dichiarato; inoltre e-mail,
  report, file e lavori (vedi sotto).
- **Punti di arresto obbligatori:** un passo delicato (eliminare, modificare per condizione, tutto ciò che esce e non si
  può annullare) dopo un punto di attesa richiede prima un passo per persone «Approva» alla persona; altrimenti SAFT
  respinge la proposta. Creare compiti e inviare notifiche non sono delicati.
- **Approvazione:** approva solo la persona. **«In esecuzione fino al»** è obbligatorio (colonna `run_until`),
  predefinito e al massimo 30 giorni da oggi. La prova arriva fino al primo punto di attesa.
- **Chi agisce:** dopo ogni punto di attesa il processo agisce a nome di questa persona, con i suoi diritti su tabelle
  e righe al momento del passo, chiunque lo risvegli (compreso «Proseguire ora» della gestione).
- **Trattenuta:** prima di ogni tratto SAFT verifica account, diritto dell’app e durata. Se manca qualcosa, SAFT
  trattiene l’istanza (**«Sospeso: durata o diritto»**, codice `processes.adhoc_held` nel protocollo) e lo segnala alla
  persona e a tutti coloro che hanno **Processi: gestire**, nella campanella. Il tipo di attività «Proseguire i
  processi» trattiene le istanze scadute; senza cron avviene all’apertura della pagina. Solo la persona può proseguire
  o prolungare (al massimo 30 giorni), e solo con un diritto valido; la gestione può sospendere e interrompere.
- **Utilizzi:** un campo o una tabella di cui ha bisogno un processo dell’assistente aperto e approvato non si può
  eliminare finché è in esecuzione; interrompetelo prima.
- **Non salvabile:** «Salva per me» non esiste per i processi dell’assistente.
- **E-mail, report, file e lavori** (elaborazioni e processi dell’assistente): sono ammessi `mail` alla persona, a
  persone di un campo o a indirizzi da segnaposto (nessun ruolo, nessun indirizzo scritto, nessun `reply_to`, allegati
  solo alla persona), documenti con invio, `report.run`, `file.attach`, `file.detach`, esportazione, importazione e
  lavori che si limitano a leggere (`x-effect: read`), report propri non condivisi senza voci di menu. Se una proposta
  invia, porta il limite **«Inviare al massimo questo numero di e-mail»** a **0**; l’approvazione richiede almeno 1 e i
  diritti della persona per invio, esportazione, importazione o lavoro come a mano. La prova non invia nulla, non avvia
  lavori e non conserva file. Se dopo un punto di attesa alla persona manca il diritto di un passo (ad es. *E-mail:
  inviare*), SAFT trattiene l’istanza (motivo nel protocollo: diritto per un passo) invece di lasciarla fallire.
  Un’istanza aperta trattiene i report che cita: non si possono eliminare finché è in corso.

### Panoramica e gruppi

**Automazione › Panoramica** mostra le elaborazioni e i processi dell’app corrente come riquadri
([Manuale utente 4.24](USER_GUIDE.it.md#424-la-pagina-automazione)). La voce di menu è visibile a chi può avviare
un’elaborazione o un processo in un’app, ha *Processi: gestire* o *Processi: monitorare*, o possiede elaborazioni
personali.

- **Gruppi:** il pulsante **«Gruppi»** in alto a destra (solo con *Processi: gestire*) apre la lista dei gruppi con
  schede per app. Un gruppo ha un nome e una descrizione per lingua e un **ordine** (i numeri più piccoli vengono
  prima). Assegnare: nel modulo dell’elaborazione o del processo, il campo **«Gruppo»** nella prima sezione; sono
  proposti solo i gruppi della stessa app, le elaborazioni personali non hanno questo campo. Le liste delle
  elaborazioni e dei processi hanno la colonna e il filtro **«Gruppo»** (anche «senza gruppo»). Le regole non hanno
  gruppo.
- **Eliminare un gruppo:** la conferma indica quante elaborazioni e quanti processi staranno poi sotto **«Altri»**;
  continuano a funzionare senza modifiche. La modifica figura nella cronologia di ogni definizione.
- **Chi vede cosa:** un riquadro compare se la persona può avviare l’elaborazione o il processo, o per le proprie
  elaborazioni personali. Con *Processi: gestire* la pagina mostra anche le definizioni **inattive** e **non ancora
  approvate**, attenuate con **«Modifica»**; la scheda del dashboard mostra solo ciò che si può avviare. I gruppi vuoti
  sono omessi.
- **Scheda «Da gestire»:** per *Processi: gestire* e *Processi: monitorare*: fallimenti degli ultimi 7 giorni, istanze
  sospese (anche «Sospeso: approvazione non valida»), definizioni con approvazione non valida e, solo per la gestione,
  richieste aperte e regole con errori. **«Mostra tutto»** apre il **Monitoraggio** con i filtri corrispondenti; ha il
  nuovo filtro **«Elaborazione o processo»**.
- **Pacchetto dell’app:** i gruppi accompagnano la parte «Regole, elaborazioni e processi», con l’assegnazione (da
  SAFT 0.19.0, `saft_min`). All’aggiornamento il piano delle modifiche crea, modifica ed elimina i gruppi; una copia
  dell’app riceve gruppi propri. La demo Scuola di musica porta «Fatturazione» e «Pagamenti» dalla 1.15.

### Diritti di avvio e «Chi può cosa»

I ruoli dell’app stabiliscono chi può avviare un’elaborazione o un processo. Da SAFT 0.19.0 ci sono due vie che **si
sommano**:

- **Diritto per definizione:** *Avviare l’elaborazione: <nome>* o *Avviare il processo: <nome>*.
- **Diritto per gruppo:** *Avviare il gruppo: <nome>* nasce con il [gruppo](#panoramica-e-gruppi) e vale per ogni
  elaborazione e processo del gruppo, anche per quelli assegnati in seguito. Chi lo ha può avviare, anche senza il
  diritto per definizione; una definizione non può toglierlo. Chi ha *Processi: gestire* può comunque avviare tutto.

Entrambi i diritti si gestiscono da due lati, con lo stesso risultato:

- nel [modulo del ruolo](#2-ruoli-e-diritti), scheda «Autorizzazioni», sotto **«Diritti di questa app»**;
- nel modulo dell’elaborazione, del processo o del gruppo, nel campo **«Possono avviare: ruoli»**. Sono proposti i
  ruoli dell’app; può modificarli solo chi ha *Ruoli: modificare*, altrimenti l’elenco appare come testo.
  Elaborazione e processo indicano sotto quali ruoli possono avviare tramite il gruppo. Le elaborazioni personali non
  hanno il campo.

Rinominare un gruppo non cambia il diritto, solo la sua etichetta. Se il gruppo viene eliminato, il diritto decade; la
conferma nomina i ruoli che lo avevano. Quando cambia il diritto di avvio di un ruolo, SAFT verifica le approvazioni
come con il modulo del ruolo.

**«Chi può cosa»:** il pulsante in **Automazione › Panoramica** apre una matrice dell’app corrente, solo in lettura.
È visibile con *Processi: gestire*, *Processi: monitorare* o *Ruoli: visualizzare*.

- **Righe:** le elaborazioni e i processi per gruppo, poi «Altri», per ultimo **«Pulsanti sui record»** (regole con
  pulsante; le regole non hanno gruppo). Ciò che è inattivo o non approvato è segnalato.
- **Colonne:** i ruoli dell’app. Una cella mostra se il ruolo può avviare – spunta verde: diritto per definizione,
  simbolo di gruppo blu: tramite il gruppo, scudo grigio: tramite *Processi: gestire* – e se è responsabile in un
  compito del flusso.
- **Effetto dichiarato:** ciò che la versione approvata può fare (ad es. «Generare documento: Fatture» o «Avvia
  processo: Zahlung überwachen (process.start)»).

I profili e i diritti assegnati direttamente non compaiono nella matrice; ciò che un ruolo può davvero fare si verifica
con **Vista come ruolo**. Nel pacchetto dell’app il diritto di gruppo viaggia con i diritti dei ruoli; dalla 1.16 la
demo Scuola di musica assegna i diritti di avvio del ruolo «Musikschule» tramite «Fatturazione» e «Pagamenti».

## Allegato A – Panoramica dei diritti

Tutti i diritti, raggruppati per tema, con l’etichetta mostrata modificando un [ruolo](#2-ruoli-e-diritti). Gli utenti
ricevono diritti solo tramite ruoli. Il **super-admin** ha sempre tutti i diritti, anche quelli futuri; alcune azioni gli
sono riservate e non si possono assegnare a nessun ruolo: **Visualizza come ruolo** e **rimuovere app con contenuto**.
«Visualizzare» è sempre il presupposto per gli altri diritti di un ambito (pagina e voce di menu). In un ruolo con app i diritti di app valgono solo in quell’app; i diritti di sistema vanno in un profilo ([capitolo 2](#2-ruoli-e-diritti), «I diritti finiscono all’app»).

**Utenti e accesso**

| Diritto | Effetto |
|---|---|
| Utenti: visualizzare | aprire l’elenco degli utenti (Amministrazione › Utenti e accesso › Utenti) |
| Utenti: creare | creare e invitare nuovi utenti |
| Utenti: modificare | nome, e-mail, ruoli, attivazione, reimpostare il secondo fattore |
| Utenti: eliminare | eliminare utenti |
| Ruoli: visualizzare | aprire gli elenchi «Ruoli» e «Profili»; in un ruolo con app solo i ruoli di quell’app, «Profili» solo tramite un profilo |
| Ruoli: creare | creare e copiare ruoli e profili; «Copia come profilo» solo tramite un profilo |
| Ruoli: modificare | modificare diritti, diritti sui dati e voci di menu di un ruolo; in un ruolo con app solo diritti di quell’app, mai diritti di sistema; il ruolo predefinito e «Converti in ruolo di un’app» solo tramite un profilo |
| Ruoli: eliminare | eliminare ruoli (non *super-admin* né il ruolo predefinito) |
| Ruoli: assegnare | dare ruoli alle persone e toglierli (scheda «Membri», selezione dei ruoli nel modulo utente); in un ruolo con app solo ruoli di quell’app, i profili solo tramite un profilo, mai *super-admin* |
| Provider di identità: visualizzare | vedere i provider per l’accesso tramite SSO |
| Provider di identità: creare / modificare / eliminare | configurare, modificare, rimuovere provider (Entra ID, SAML) |
| Impostazioni di autenticazione: visualizzare / modificare | modalità di accesso (locale, SSO, entrambi), obbligo di due fattori, accesso di emergenza, ruolo predefinito dei nuovi utenti, «Password dimenticata» |
| Registro modifiche: visualizzare | vedere tutte le modifiche registrate (Amministrazione › Esercizio) |

**Applicazione ed esercizio**

| Diritto | Effetto |
|---|---|
| Impostazioni globali: visualizzare / modificare | nome dell’applicazione, logo, schema di colori, assistenti IA (provider, modello, interruttori); carta intestata dell’installazione (Amministrazione › Applicazione › Carta intestata) |
| Documenti: gestire | modificare la carta intestata e i modelli di documenti di un’app (diritto dell’app, vedi [capitolo 16](#16-documenti)) |
| Assistente IA: Documenti | assistente IA nei modelli di documenti di un’app (diritto dell’app, vedi [capitolo 16](#16-documenti)) |
| Assistente IA: lavorare con i dati | Assistente · Dati (pulsante con stella) in un’app (diritto dell’app, vedi [Assistente · Dati](#assistente--dati)) |
| Documenti: inviare | inviare per e-mail i documenti creati (diritto dell’app, in più a *Documenti: generare*; assegnato a nessuno dopo l’installazione) |
| E-mail: inviare | inviare e-mail da elaborazioni, regole e processi (comando «E-mail a …»); chi approva un’elaborazione, una regola o un processo con e-mail ne ha bisogno (diritto dell’app, vedi [capitolo 19](#19-processi-automazione), «E-mail e passi delicati») |
| Documenti: generare | creare e scaricare documenti da modelli (diritto dell’app, più il diritto di lettura sulla tabella; il deposito in un campo file richiede in più il diritto di modifica, la rimozione di documenti creati il diritto di cancellazione) |
| Processi: gestire | creare, modificare, approvare ed eliminare le elaborazioni e le regole di un’app, avviare le elaborazioni e gestirne tutte le istanze (diritto dell’app, vedi [capitolo 17](#17-elaborazioni-automazione) e [capitolo 18](#18-regole-automazione)) |
| Processi: monitorare | vedere, sospendere, riprendere e interrompere le istanze delle elaborazioni e dei processi per tutti di un’app, ripetere un passo e revocarle; definizioni in sola lettura; elenco *Automazione › Monitoraggio* (diritto dell’app, vedi [capitolo 19](#19-processi-automazione), «Monitorare, ripetere e revocare») |
| Processi: automazioni personali | creare, avviare, pianificare e revocare elaborazioni personali nell’app; si svolgono con i propri diritti; regole personali con «Allora: messaggio a me» (diritto dell’app, vedi [capitolo 17](#17-elaborazioni-automazione) e [Regole personali](#regole-personali)) |
| Assistente IA: Automazione | assistente sulle pagine di un’elaborazione, di una regola e di un processo (diritto dell’app, oltre a *Processi: gestire* o *Processi: automazioni personali*; vedi [Assistente per le elaborazioni](#assistente-per-le-elaborazioni), [Assistente per le regole](#assistente-per-le-regole) e [Assistente per i processi](#assistente-per-i-processi)) |
| Assistente IA: Formule | aiuto IA nell’editor di formule: «Proponi» da una descrizione e «Spiega la formula» (diritto dell’app; vale nell’app della tabella, per report e diritti sulle righe nell’app attuale) |
| Avviare l’elaborazione: <nome> | avviare questa elaborazione e gestire le proprie istanze (diritto dell’app, creato con l’elaborazione) |
| Avviare il processo: <nome> | avviare questo [processo](#19-processi-automazione) e gestire le proprie istanze (diritto dell’app, creato con il processo) |
| Avviare il gruppo: <nome> | avviare ogni elaborazione e processo di questo gruppo e gestire le proprie istanze, in aggiunta ai diritti per definizione (diritto dell’app, creato con il gruppo, rimosso con esso; vedi [Diritti di avvio e «Chi può cosa»](#diritti-di-avvio-e-chi-può-cosa)) |
| Esegui regola: <nome> | attivare il pulsante di questa regola nella vista dati (diritto dell’app, creato con l’approvazione di una regola con l’evento pulsante, vedi [Pulsante nella riga dei dati](#pulsante-nella-riga-dei-dati)) |
| Menu: visualizzare / creare / modificare / eliminare | curare l’albero dei menu (gruppi, voci, ordine, diritti delle voci) |
| App: visualizzare | aprire la pagina «App» e il modello di dati per app |
| App: gestire | creare, modificare, attivare e disattivare app, caricare il manuale, spostare tabelle, eliminare app vuote |
| App: esportare | scaricare un’app come file (`saft-app/1`) |
| App: eseguire backup | vedere i backup di un’app ed «Esegui backup ora» (scaricare, eliminare: solo super-admin) |
| App: installare | installare un’app da un tale file, anche come copia |
| App: aggiornare | aggiornare un’app installata da un file più recente della stessa app (piano delle modifiche) |
| Assistente IA: Progettista di app | progettare e creare una nuova app nella pagina «Progettare l’app» (diritto di sistema, tramite un profilo) |
| Assistente IA: progettare l’app | completare un’app con tabelle e campi nella pagina «Progettare l’app» e curarne il concetto funzionale; trasmette il concetto funzionale anche all’assistente dei report (diritto dell’app, oltre alla creazione di tabelle; vedi [App](#15-app-applicazioni-specialistiche)) |
| Plugin: visualizzare | pagina «Plugin» con versione, stato e dipendenze |
| Plugin: gestire | attivare e disattivare plugin, creare le loro voci di menu, ripulire i resti di plugin disinstallati, scaricare il contesto per lo sviluppo |
| Attività pianificate: visualizzare | elenco delle attività e delle loro esecuzioni |
| Attività pianificate: creare / modificare / eliminare | configurare, modificare (anche «Esegui ora»), rimuovere attività |
| Attività pianificate: vedere i dettagli tecnici | dettagli degli errori delle esecuzioni fallite (stack trace) |
| Lavori: vedere tutti | pagina «Lavori» con i lavori di tutte le persone; scaricarne i risultati |
| Lavori: annullare quelli altrui | annullare i lavori di altre persone (ognuno può annullare i propri) |
| Lavori: vedere i dettagli tecnici | dettagli degli errori dei lavori falliti (stack trace) |
| Registro di sistema: visualizzare | leggere il file di log del server (sola lettura) |
| Assistente IA: Aiuto | usare l’assistente IA di aiuto (pulsante «?») |

**Modellare i dati**

| Diritto | Effetto |
|---|---|
| Designer di tabelle: visualizzare | elenco delle tabelle e loro struttura |
| Designer di tabelle: creare | creare nuove tabelle |
| Designer di tabelle: modificare | modificare campi, regole, dettagli, impostazioni di una tabella |
| Designer di tabelle: eliminare | eliminare definitivamente campi e tabelle (dopo la disattivazione) |
| Designer di tabelle: importare | creare una nuova tabella con dati da un file Excel o CSV |
| Assistente IA: Designer di tabelle | usare l’assistente IA delle tabelle (descrivere la tabella, adattare con l’IA) |
| Connessioni ai database: visualizzare / creare / modificare / eliminare | curare e testare le connessioni a database esterni |
| Connettore di tabelle: visualizzare | vedere le tabelle collegate e le loro istantanee di dati |
| Connettore di tabelle: creare | collegare tabelle esterne (anche collegamento in blocco) |
| Connettore di tabelle: modificare | modificare tabelle collegate, rileggere, assegnare una connessione, gestire le istantanee; mantenere le tabelle collegate eliminando una connessione |
| Connettore di tabelle: eliminare | rimuovere tabelle collegate, anche insieme alla loro connessione |
| Collegamenti tra tabelle: visualizzare / creare / modificare / eliminare | collegamenti per i report tra tabelle senza campo di collegamento |

**Report e dashboard** (i diritti sui report valgono per app)

| Diritto | Effetto |
|---|---|
| Report: visualizzare | aprire report condivisi e propri |
| Report: creare | creare report propri |
| Report: modificare / eliminare | modificare o eliminare report – anche quelli di altre persone |
| Assistente IA: Report | usare l’assistente IA dei report |
| Widget della dashboard: Il mio ultimo accesso | riquadro con il proprio accesso prima di quello attuale e i tentativi falliti da allora |
| Widget della dashboard: I miei accessi | riquadro con i propri ultimi accessi |
| Widget della dashboard: Le mie ultime modifiche | riquadro con le proprie ultime modifiche ai dati |
| Widget della dashboard: I miei compiti | riquadro con i propri compiti aperti da processi, regole ed elaborazioni; assegnato tramite migrazione a tutti i ruoli con «Le mie ultime modifiche» |
| Widget della dashboard: Modifiche al mio account | riquadro con le modifiche al proprio account |
| Widget della dashboard: Ultime modifiche (intero sistema) | riquadro con tutte le ultime modifiche; richiede anche *Registro modifiche: visualizzare* |
| Widget della dashboard: I miei report | report fissati come riquadri; richiede anche *Report: visualizzare* |
| Widget della dashboard: Attività pianificate (stato) | riquadro con lo stato delle attività; richiede anche *Attività pianificate: visualizzare* |
| Widget della dashboard: Panoramica utenti | riquadro con il numero di utenti attivi e inattivi, senza ruolo e con SSO; richiede anche *Utenti: visualizzare* |
| Widget della dashboard: Attività di accesso | riquadro con gli accessi di tutti gli utenti; richiede anche *Utenti: visualizzare* |
| Widget della dashboard: Stato dei provider di identità | riquadro con lo stato dei provider SSO; richiede anche *Provider di identità: visualizzare* |

**Dati per tabella (matrice dei diritti sui dati)** – per ogni tabella del designer e per ogni tabella collegata,
assegnati nella matrice del ruolo:

| Diritto | Effetto |
|---|---|
| Visualizzare | leggere i record; presupposto per tutti gli altri diritti sui dati |
| Creare | inserire nuovi record |
| Modificare | modificare record |
| Eliminare | eliminare record (nel cestino) |
| Esportare | scaricare l’elenco come Excel/CSV/PDF – solo se l’esportazione è consentita per la tabella |
| Importare | leggere nuovi record da un file – solo insieme a *Creare* e se l’importazione è consentita |

Per le tabelle esterne collegate *Creare*, *Modificare* ed *Eliminare* esistono solo se la scrittura è abilitata per la
tabella. Le tabelle di un’app disattivata sono utilizzabili solo dal super-admin.

**I diritti dei plugin** compaiono sotto il nome del plugin, ad es.:

| Diritto | Effetto |
|---|---|
| Trasferimento di magazzino: Eseguire trasferimenti | trasferire giacenze tra ubicazioni |
| Tabellone delle giacenze: Visualizzare la matrice delle giacenze | aprire il tabellone delle giacenze (giacenza per articolo e ubicazione) |
| Tabellone delle giacenze: Trasferire sul tabellone delle giacenze | trasferire direttamente sul tabellone |

La pagina **Plugin** mostra quali diritti porta un plugin; se appartiene a un’app, la gestione dei ruoli offre i suoi diritti solo ai ruoli di quell’app. Allo stesso modo i suoi riquadri della
dashboard, regole di controllo, funzioni di formula e tipi di attività sono proposti solo in quell’app; regole, formule
e attività già configurate restano valide. I plugin senza app propria sono disponibili in tutte le app.
