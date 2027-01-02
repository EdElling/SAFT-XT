# SAFT XT – Guida utente

[Deutsch](USER_GUIDE.de.md) · [English](USER_GUIDE.md) · [Français](USER_GUIDE.fr.md) · **Italiano**

**Stato:** versione 0.1 · **Destinatari:** utenti

**Altre guide:** [Guida all’amministrazione](ADMIN_GUIDE.it.md) · [Domande frequenti](FAQ.it.md) · [Amministrazione di sistema](SYSADMIN_GUIDE.md)

> **Sulle illustrazioni:** le immagini sono schermate dell’applicazione con i dati dimostrativi.
> I numeri rossi nelle immagini rimandano alle spiegazioni nel testo.

---

## Indice

- [1. Concetti di base](#1-concetti-di-base)
- [2. Accedere e uscire](#2-accedere-e-uscire)
- [3. Interfaccia e dashboard](#3-interfaccia-e-dashboard)
- [4. Lavorare con i dati](#4-lavorare-con-i-dati)
   - [4.1 La vista tabella](#41-la-vista-tabella)
   - [4.2 Visualizzare, creare, modificare ed eliminare record](#42-visualizzare-creare-modificare-ed-eliminare-record)
   - [4.3 Tabelle collegate: la vista master-detail](#43-tabelle-collegate-la-vista-master-detail)
   - [4.4 Come la vista master-detail decide cosa mostrare](#44-come-la-vista-master-detail-decide-cosa-mostrare)
   - [4.5 Dare un’occhiata a un record collegato (anteprima)](#45-dare-unocchiata-a-un-record-collegato-anteprima)
   - [4.6 Regole di controllo all’inserimento](#46-regole-di-controllo-allinserimento)
   - [4.7 Esportare i dati](#47-esportare-i-dati)
   - [4.8 Importare i dati](#48-importare-i-dati)
   - [4.9 Report](#49-report)
   - [4.10 Creare documenti](#410-creare-documenti)
   - [4.11 Modificare più record (modifica multipla)](#411-modificare-più-record-modifica-multipla)
   - [4.12 Avviare elaborazioni](#412-avviare-elaborazioni)
   - [4.13 Elaborazioni personali](#413-elaborazioni-personali)
   - [4.14 Elaborazioni dell’assistente](#414-elaborazioni-dellassistente)
   - [4.15 Salvare elaborazioni e richiederle per tutti](#415-salvare-elaborazioni-e-richiederle-per-tutti)
   - [4.16 Costruire e modificare elaborazioni con l’assistente](#416-costruire-e-modificare-elaborazioni-con-lassistente)
   - [4.17 Regole al salvataggio](#417-regole-al-salvataggio)
   - [4.18 Pulsanti delle regole](#418-pulsanti-delle-regole)
   - [4.19 Regole personali](#419-regole-personali)
   - [4.20 Avviare processi](#420-avviare-processi)
   - [4.21 I miei compiti](#421-i-miei-compiti)
   - [4.22 Processi con l’assistente](#422-processi-con-lassistente)
   - [4.23 Workflow su un record](#423-workflow-su-un-record)
   - [4.24 La pagina «Automazione»](#424-la-pagina-automazione)
- [Allegato A – Tipi di campo](#allegato-a--tipi-di-campo)
- [Allegato B – Glossario](#allegato-b--glossario)

---
## 1. Concetti di base

| Concetto | Significato |
|---|---|
| **Tabella** | Un insieme di dati dello stesso tipo, ad es. *Clienti* o *Articoli*. Le tabelle vengono create dagli amministratori nel **Designer di tabelle**. |
| **Record** | Una riga di una tabella, ad es. un singolo cliente. |
| **Campo / colonna** | Una proprietà di un record, ad es. *Ditta* o *Località*. |
| **Collegamento** | Un campo che punta a un record di un’altra tabella, ad es. il campo *Cliente* in un ordine. |
| **Dettagli** | I record che *appartengono* a un record tramite un collegamento, ad es. tutti gli ordini di un cliente («1:n»). |
| **Ruolo** | Un gruppo di diritti assegnato agli utenti, ad es. *Vendite*. |
| **Diritto (permission)** | Il permesso per un’azione precisa, ad es. «Dati: Clienti: modificare». |

---

## 2. Accedere e uscire

![Pagina di accesso](images/it/01-login.png)

A seconda delle impostazioni dell’amministrazione, nella pagina di accesso trovate:

1. **Pulsanti di accesso per il single sign-on**, ad es. «Accedi con l’account aziendale». Venite reindirizzati al
   vostro account aziendale (Microsoft o un altro portale di accesso) e tornate poi già connessi.
2. **E-mail e password**: l’accesso classico con un account di questa applicazione. Maiuscole e minuscole
   dell’indirizzo e-mail non contano.
3. **«Hai smarrito la password?»**: visibile solo se l’amministrazione ha abilitato questa funzione. Per motivi di
   sicurezza la risposta è sempre la stessa, anche se per l’indirizzo non esiste alcun account. La conferma quindi non
   significa che sia stata inviata un’e-mail.

Le varianti offerte dipendono dalla **Modalità di accesso** (vedere [Guida all’amministrazione, capitolo 5](ADMIN_GUIDE.it.md#5-autenticazione)):
solo password, solo single sign-on oppure entrambi.

**Lingua:** con l’icona della lingua potete scegliere la lingua già nella pagina di accesso. Senza una scelta, la
pagina segue la lingua del browser. Dopo l’accesso vale la lingua salvata nel vostro account (vedere
[3](#3-interfaccia-e-dashboard)); dopo l’uscita il browser ricorda l’ultima scelta.

**Uscire:** dal menu utente in alto a destra. A seconda delle impostazioni, uscite contemporaneamente anche
dall’account aziendale.

**Disconnessione dopo inattività:** se non usate l’applicazione per un certo tempo (predefinito: 4 ore, impostabile
dall’amministrazione), venite disconnessi automaticamente, anche con il single sign-on. Contano come utilizzo clic,
digitazione, scorrimento e cambi di pagina; una finestra aperta da sola non vi mantiene connessi. Cinque minuti prima
appare l’avviso **Disconnessione per inattività** con un conto alla rovescia; con **Continua a lavorare** (o un clic
qualsiasi) restate connessi. I dati non salvati in un modulo vanno persi con la disconnessione. Se lavorate in più
schede, conta l’utilizzo in ciascuna di esse.

**«Ricordami»:** con questa casella nella pagina di accesso, l’accesso sopravvive alla chiusura del browser, ma al
massimo per 12 ore dall’accesso (impostabile) e solo se nel frattempo non avete lasciato l’applicazione inutilizzata
più a lungo del limite di inattività. La casella manca se l’amministrazione l’ha disattivata. Non selezionatela su
dispositivi altrui o condivisi.

> **Buono a sapersi:** se l’accesso tramite single sign-on vi viene negato («Per il vostro account non è configurato
> alcun accesso» o simile), rivolgetevi all’amministrazione: il vostro account non è ancora abilitato o non è
> assegnato a nessun gruppo autorizzato.

---

## 3. Interfaccia e dashboard

![Dashboard](images/it/02-dashboard.png)

- **Lingua:** con l’icona della lingua in alto a destra, accanto alla ricerca, scegliete una delle lingue che
  l’amministrazione ha attivato (fornite: **Deutsch**, **English**, **Français** e **Italiano**), già nella pagina di
  accesso. La scelta vale subito e viene salvata con il vostro account, quindi anche su altri dispositivi.
  Se l’amministrazione disattiva la vostra lingua, vedete la lingua predefinita finché non viene riattivata. Tutti i testi dell’interfaccia, i messaggi, le date e i numeri seguono la
  lingua. Le voci di menu, i nomi delle tabelle e dei campi e la visualizzazione dei valori di selezione possono essere
  tradotti dall’amministrazione per ogni lingua (vedere [Guida all’amministrazione, capitolo 3](ADMIN_GUIDE.it.md#3-menu)
  e [Guida all’amministrazione, capitolo 4](ADMIN_GUIDE.it.md#4-designer-di-tabelle)); se manca una traduzione, il testo compare
  nella lingua predefinita dell’installazione. I record e i nomi dei ruoli restano come sono stati inseriti.
- **Le mie impostazioni:** nel menu utente (1, le vostre iniziali in alto a destra) trovate **Le mie impostazioni**.
  Lì attivate o disattivate il **Contrasto elevato** (2) per il vostro account; la scelta vale poi su tutti i
  dispositivi. **Automatico** (predefinito) usa il contrasto elevato quando nel sistema operativo è impostato «Aumenta
  contrasto». Contrasto elevato significa testo più scuro (più chiaro in modalità scura, almeno 7:1 secondo WCAG AAA),
  bordi marcati, un focus da tastiera ben visibile, link sottolineati e una riga selezionata incorniciata. Chiaro,
  scuro o sistema si scelgono nello stesso menu; la scelta viene salvata con il vostro account e vale su tutti i
  dispositivi – chi accede poi nello stesso browser ottiene la propria impostazione. Sempre lì: il **formato dei
  numeri** – **Automatico** (predefinito: formato svizzero se la lingua preferita del browser è impostata sulla
  Svizzera, ad es. «italiano (Svizzera)»), **Come la lingua** o **Svizzera** (1'234.50, in francese 1 234,50). Vale per
  elenchi, dettagli, report ed esportazione CSV; le formule scrivono sempre i decimali con il punto.

  ![Le mie impostazioni](images/it/17-my-settings.png)

- **Cambia password:** sempre nel menu utente. Inserite la password attuale e due volte quella nuova; restate
  connessi. La voce manca se il vostro account è collegato tramite single sign-on (la password è allora gestita
  dalla vostra azienda) o se l’accesso con password è disattivato.
  La nuova password richiede almeno 12 caratteri; SAFT non accetta una password già comparsa in una fuga di dati
  nota. Consiglio: più parole che solo voi mettereste insieme sono lunghe e facili da ricordare.
- **Autenticazione a due fattori:** in *Le mie impostazioni* sotto **Autenticazione a due fattori › Configurazione**.
  Vi serve un’app di autenticazione sul telefono (ad es. Microsoft Authenticator, Google Authenticator o 2FAS).
  Scansionate il codice QR e confermate con il codice a 6 cifre dell’app e la vostra password. SAFT mostra poi una sola
  volta **8 codici di recupero** – stampateli o conservateli in un luogo sicuro. Da quel momento SAFT chiede dopo la
  password il codice attuale dell’app. Senza telefono accedete con **«Utilizza un codice di recupero»**; ogni codice
  vale una sola volta. Se l’autenticazione a due fattori è obbligatoria per il vostro account, SAFT vi porta
  direttamente alla configurazione dopo l’accesso. Non vale per l’accesso tramite single sign-on – lì è responsabile la
  vostra azienda. Telefono e codici persi: l’amministrazione reimposta il secondo fattore.
- **I miei lavori:** SAFT esegue i lavori lunghi – esportazione, importazione, documenti per molti record, stati dei
  dati, progettazione di app – a passi. Le piccole quantità sono pronte prima che ve ne accorgiate: il file arriva come
  sempre in download. Se dura di più, SAFT vi porta alla pagina del lavoro. Nel menu utente, **I miei lavori** mostra
  ciò che avete avviato, con stato e avanzamento. Aprendo un lavoro vedete una barra di avanzamento; per i lavori con due fasi (importazione e modifica
  multipla: prima verificare, poi importare o scrivere) va da 0 a 100 % per ogni fase. Finché la pagina è
  aperta, SAFT procede a piena velocità. Potete anche chiudere la pagina: il lavoro continua in background e la
  campanella vi avvisa quando è terminato o non è riuscito. **Annulla** lo termina dopo il passo in corso. Se un lavoro
  produce un file, scaricatelo con **Scarica il risultato** – resta disponibile 24 ore, anche se l’avete già scaricato
  direttamente.
- **Conferme:** prima di eseguire qualcosa che ha conseguenze, come eliminare, annullare o approvare, SAFT pone una
  domanda in una finestra, ad es. «Vuole interrompere l’elaborazione?». **Sì** lo esegue; **No** chiude la finestra e non
  succede nulla. Se nella finestra inserite o scegliete qualcosa, o se mostra un’anteprima, il pulsante indica che cosa
  succede, ad es. **Revoca 2 record**; accanto c’è **Annulla**.

- **A sinistra** si trova il **menu**. Mostra solo le aree per le quali avete diritti. Sotto **Dati** trovate le
  tabelle, sotto **Amministrazione** le funzioni di gestione. Le voci con una freccia
  **›** a destra sono sottomenu (ad es. *Amministrazione › Utenti e accesso*): un clic li apre e li chiude come i gruppi principali; aperta, la freccia punta verso il basso. Il browser ricorda lo
  stato; il sottomenu con la pagina attuale è aperto. Se una tale voce ha una propria pagina, un clic la apre. Con la freccia **‹** accanto al nome dell’applicazione
  nascondete del tutto il menu per avere più spazio per le tabelle; il pulsante **☰** nello stesso punto lo fa
  ricomparire. Il browser ricorda la scelta. Il menu è largo quanto la sua voce più lunga.
- **Documentazione** (nel menu, subito sotto la dashboard) mostra questa guida e le domande frequenti
  nell’applicazione, con indice e un campo di ricerca che cerca in tutte le guide durante la digitazione. Chi ha un
  diritto nell’area Amministrazione vede anche la guida all’amministrazione. Se dei plugin forniscono propri manuali (ad
  es. *Trasferimento di magazzino*), compaiono come schede aggiuntive quando puoi usare quelle funzioni. **Informazioni su SAFT XT** mostra il logo SAFT e indica la
  versione con il suo stato (ad es. *pre-release*), rimanda alla pagina *Releases* su GitHub per gli aggiornamenti e
  mostra le condizioni di licenza (con un link al sito del PolyForm Project) e i componenti di terze parti con le relative licenze.
- **Assistente di aiuto:** se è configurato e hai il diritto, il pulsante **?** in alto a destra apre una finestra
  laterale in cui fai domande sull’uso, ad es. «Come esporto questa tabella?». La risposta si basa sui manuali che puoi vedere e
  rimanda alle sezioni corrispondenti; l’assistente sa in quale pagina ti trovi. All’apertura nel campo c’è già «Descrivi la schermata attuale» – basta
  inviare, oppure scriverci sopra. Con **Conversazioni** in alto nella
  finestra riapri, prosegui o elimini le conversazioni precedenti. Le
  conversazioni che non prosegui per molto tempo vengono eliminate da SAFT dopo un termine fissato
  dall’amministrazione (predefinito 180 giorni); il termine è indicato sotto l’elenco. Le risposte dell’IA possono
  contenere errori – fanno fede i manuali.
- **Assistente · Dati:** se nell’app attuale ne hai il diritto, un pulsante separato con una **stella** accanto a **?**
  in alto a destra apre la finestra laterale **Assistente · Dati**. Lì fai domande sui dati dell’app, p. es. «Come trovo le registrazioni senza giustificativo?».
  L’assistente conosce le tabelle e i campi che puoi vedere e il tuo menu; risponde con una spiegazione, una guida con
  link alle pagine corrispondenti o una domanda con pulsanti di risposta; per una domanda senza pulsanti di risposta
  confermi con **Sì, procedi** oppure con **Rispondi** e il campo vuoto. Sopra la risposta vedi che cosa ha consultato.
  Conta anche i record e determina indicatori, p. es. «Quante fatture aperte hanno più di 30 giorni?», e mostra il
  risultato come **scheda** con il numero e il pulsante **Apri nella vista dati**, che apre l’elenco già filtrato. Non
  vede i record stessi. Modifica dati solo tramite un’**elaborazione** o un **processo** che ti propone
  e che approvi ([4.14](#414-elaborazioni-dellassistente), [4.22](#422-processi-con-lassistente)). Determina anche la somma e la media di un campo
  numerico, p. es. «A quanto sono ammontati gli acquisti di merce nel 2026 in totale?»; la scheda ne mostra i valori
  esatti. Per le tabelle con dati personali indica i piccoli conteggi solo in modo approssimativo («meno di 5») e non
  indica somme, medie, valori minimi o massimi; i numeri esatti sono sulla scheda. Le sessioni precedenti si riaprono sotto **Sessioni**;
  appartengono all’app in cui le hai iniziate. Se una sessione è diventata molto lunga, l’assistente ti chiede di
  iniziare una nuova conversazione. Per ogni domanda l’assistente ha un limite di passi di lavoro; se lo raggiunge, la
  chat mostra un messaggio e sotto ciò che è stato prodotto fin lì (p. es. schede). Continua allora nella stessa
  conversazione.
- La **dashboard** è la pagina iniziale. I riquadri (widget) sono disposti su due colonne che crescono verso il basso
  in modo indipendente; i riquadri larghi seguono sotto, a tutta larghezza. Quali riquadri vedete lo stabilisce
  l’amministrazione tramite il vostro ruolo; possono aggiungersi riquadri dei plugin, p. es. *Magazzino: scorta minima* – portano sotto l’etichetta «Plugin: …», come le pagine dei plugin sotto il titolo; i riquadri di un plugin compaiono solo nell’app a cui appartiene. Potete **disporli** voi stessi: **«Personalizza dashboard»** (in alto a
  destra) mostra su ogni riquadro una maniglia e **«Nascondi»**. Con la maniglia trascinate un riquadro all’interno di
  una colonna, nell’altra colonna o – solo i report – nell’area larga in basso, dove occupa tutta la larghezza. I
  riquadri nascosti compaiono in alto in un elenco, da cui si possono rendere di nuovo visibili. La disposizione viene
  salvata subito e vale anche su altri dispositivi; **«Ripristina predefinito»** la reimposta, **«Fatto»** conclude la
  personalizzazione.

| Widget | Contenuto | Per chi |
|---|---|---|
| Il mio ultimo accesso | Momento, metodo e IP del vostro accesso **precedente**, oltre ai tentativi di accesso falliti da allora | tutti |
| I miei accessi | I vostri ultimi accessi e uscite | tutti |
| Le mie ultime modifiche | Ciò che avete modificato di recente | tutti |
| I miei compiti | compiti aperti, la scadenza più vicina per prima (al massimo 10), numero nell’intestazione; vedi [4.21](#421-i-miei-compiti) | tutti |
| Modifiche al mio account | Ciò che altri hanno modificato nel vostro account, ad es. i vostri ruoli | tutti |
| Report | un riquadro per ogni report fissato (vedere [4.9](#49-report)); grafici e indicatori inizialmente a mezza larghezza, tabelle e cronologie a tutta larghezza | tutti con il diritto «Report: visualizzare» |
| Attività di accesso | Accessi degli ultimi 7 giorni, tentativi falliti, utenti connessi | admin |
| Panoramica utenti | utenti attivi, inattivi, senza ruolo, con SSO | admin |
| Stato dei provider di identità | stato delle connessioni single sign-on, certificati in scadenza | admin |
| Attività pianificate | semaforo (tutto in ordine, attività fallite, lo scheduler non è in esecuzione, lavori bloccati o falliti) e le ultime esecuzioni | admin |
| Ultime modifiche (intero sistema) | le voci più recenti del registro modifiche | admin |

> **Consiglio di sicurezza:** se «Il mio ultimo accesso» mostra un momento in cui non avete effettuato l’accesso, o
> tentativi falliti, informate l’amministrazione.

---

### Cambiare app

Se lavorate con più **app** (applicazioni specialistiche, ad es. «Negozio» e «Magazzino»), a sinistra della ricerca
compare un **selettore** con il nome dell’app attuale. Elenca le app a cui avete accesso; un clic cambia app e ne apre
la dashboard. La scelta resta anche dopo la disconnessione.

L’app attuale determina ciò che vedete: i menu di quell’app (più dashboard, i miei compiti, documentazione, report e – secondo i
diritti – l’amministrazione), la disposizione della dashboard, i report e, sotto **Documentazione**, il manuale
dell’app se esiste. Se aprite una tabella o un report di un’altra app tramite un link o un segnalibro, SAFT vi passa da
sé. Con accesso a una sola app il selettore non compare. Un’app disattivata dall’amministrazione non viene proposta.

## 4. Lavorare con i dati

### 4.1 La vista tabella

Nel menu aprite una tabella sotto **Dati**, ad es. **Clienti**.

![Vista tabella](images/it/03-data-table.png)

1. **Ricerca**: cerca nei campi configurati come «ricercabili».
2. **Filtri**: per ogni colonna esiste un filtro adatto:
   - testo: «contiene …»
   - numero e data: un confronto e la relativa immissione. Predefinito è **«tra»** con *da* e *a*, estremi compresi; un
     lato può restare vuoto. Ci sono anche *uguale a*, *maggiore di*, *almeno*, *minore di* e *al massimo*, per i numeri
     anche *diverso da* (che comprende i valori vuoti).
   - data, inoltre con periodi a partire da oggi: *oggi*, *fino a oggi*, *da oggi*, *questa settimana*, *settimana
     scorsa/prossima* (da lunedì a domenica), mese, anno, *ultimi/prossimi N giorni*. Valgono di nuovo a ogni apertura,
     anche se SAFT ha memorizzato il filtro. Per data e ora conta sempre l’intera giornata.
   - sì/no, elenchi di selezione e collegamenti: scelta da un elenco
   - utenti: scelta fra tutti gli utenti, più **«(io)»** per la persona connessa – anche per **Creato da** e **Modificato da**. Un utente eliminato appare come «utente eliminato (#5)».
   - **Vuoto o compilato:** per il testo la scelta *tutti · solo vuoti · solo compilati* accanto all’immissione,
     per numeri e date i confronti *è vuoto* e *non è vuoto*; per elenchi di selezione e collegamenti le voci «(vuoto)» e «(compilato)» in cima all’elenco, per
     sì/no «(vuoto)». Così trovate ad es. le fatture senza numero. Un campo senza valore è vuoto, per il testo anche
     un testo vuoto; `0` vale come compilato. I campi obbligatori non sono mai vuoti e non hanno questa scelta.
   - «Record eliminati»: solo per gli utenti con diritto di eliminazione

   La finestra dei filtri mostra i campi su due colonne, con l’etichetta a sinistra dell’immissione; alla fine si
   trova, chiusa, la sezione **Creazione e modifica**. Ogni filtro impostato compare come etichetta sopra la tabella
   (ad es. «Numero: vuoto» o un confronto) e lì si può rimuovere singolarmente.

3. **Ordinare**: un clic sull’intestazione di una colonna ordina in modo crescente o decrescente. Ogni colonna è
   ordinabile. Gli elenchi di selezione vengono ordinati secondo il valore salvato, non secondo l’etichetta mostrata.
   I valori vuoti stanno alla fine, sia in ordine crescente sia decrescente, come nei report.
4. **Modifica, Elimina, …**: alla fine della riga (vedere [4.2](#42-visualizzare-creare-modificare-ed-eliminare-record));
   sullo smartphone **Dettagli**.

In basso scegliete quanti record mostrare per pagina (10, 25, 50 o 100) e passate da una pagina all’altra con i
numeri di pagina e le frecce (sugli schermi stretti con «Precedente» e «Successivo»). Date e numeri seguono la lingua
scelta: in italiano ad es. `01/02/2026 14:30`, in tedesco `01.02.2026 14:30` e `1.234,50`, in inglese
`01/02/2026 14:30` e `1,234.50`. Con il formato dei numeri **Svizzera** (vedere [capitolo 3](#3-interfaccia-e-dashboard))
i numeri compaiono come `1'234.50`.

**Dati di test:** se sopra la tabella compare «Contiene N record di test da «Progettare app»», qualcuno ha riempito la
tabella con record inventati per provare report, modelli ed esecuzioni. Un record di questo tipo porta l’avviso
«Record di test da «Progettare app»». I dati di test non sono dati reali; chi progetta l’app li rimuove. Non
rimandate a loro da record reali.

**Vista limitata:** se sopra la tabella compare «Vista limitata (ruolo …)», vedete solo i record che il vostro ruolo
può vedere – per esempio solo i vostri corsi o solo i clienti della vostra regione. Non è un errore: conteggio, pagine,
tabelle di dettaglio, esportazione, report e documenti mostrano la stessa selezione. L’avviso nomina il ruolo la cui
condizione vale; quali record ne fanno parte lo stabilisce l’amministrazione. Se vi manca un record, rivolgetevi a lei.
Potete modificare, eliminare e ripristinare solo i record che il vostro ruolo può modificare, e un record nuovo o
modificato deve continuare a farne parte: chi modifica solo i clienti della propria regione non può assegnare a un
cliente un’altra regione («Dopo questa modifica non potresti più modificare il record»). Questi passaggi li fa
l’amministrazione o un ruolo senza restrizione. I pulsanti **Modifica**, **Elimina** e **Ripristina** compaiono solo
sui record che potete modificare o eliminare; gli altri potete visualizzarli. L’amministrazione può limitare la modifica
più della visualizzazione – per esempio vedere tutti i corsi, ma modificare solo i corsi individuali.

**Larghezza:** una tabella è larga quanto le sue colonne. Con poche colonne resta spazio libero a destra, e
i pulsanti della riga si trovano subito accanto all’ultima colonna. Se le colonne non entrano nella finestra, la tabella è larga
quanto la finestra e si può scorrere orizzontalmente. Le anteprime brevi e le tabelle di dettaglio della vista
master-detail si comportano allo stesso modo.

> **Quali colonne vedo?** La preimpostazione è stabilita dalla voce di menu con cui avete aperto la tabella. Possono
> quindi esistere ad es. «Ordini» e «Ordini (breve)» con colonne diverse. I **campi obbligatori** vengono sempre
> mostrati.
>
> Con l’**icona delle colonne** a destra del filtro mostrate altri campi o nascondete quelli previsti e confermate con
> «Applica colonne». SAFT ricorda la vostra scelta **in modo permanente e personale** – per tabella e voce di menu,
> anche dopo l’uscita e su un altro computer. L’**ordine** si cambia nello stesso menu trascinando la maniglia di una colonna; anch’esso viene ricordato.
> «Reimposta» ripristina la preimpostazione. Icona delle colonne e ordine esistono anche nelle tabelle di dettaglio della
> vista master-detail, l’icona delle colonne anche negli elenchi dell’amministrazione.
>
> **Bloccare le colonne:** con **«Blocca fino alla colonna»** in fondo al menu delle colonne, le prime colonne (da una a
> tre) restano ferme durante lo scorrimento orizzontale, ad esempio numero e denominazione. Scegliete l’ultima colonna
> che deve restare ferma e confermate con «Applica colonne». Si conta da sinistra; se in seguito cambiate l’ordine,
> restano ferme le nuove prime colonne. Anche questa scelta vale solo per voi, per tabella e voce di menu e per tabella
> di dettaglio. Per lasciare spazio allo scorrimento, le colonne bloccate occupano al massimo circa il 60 % della
> larghezza; sullo smartphone ne resta ferma al massimo una. In una finestra più larga vale di nuovo la vostra scelta
> completa. L’esportazione non cambia.
>
> **Creato e modificato:** alla fine del menu delle colonne ogni tabella offre le colonne **Creato il**, **Modificato
> il**, **Creato da** e **Modificato da** – inizialmente nascoste. Si può ordinare per le due date; le persone compaiono
> con il nome (non ordinabile). Nel filtro scegliete per esse un periodo o una persona. Le tabelle collegate non hanno
> queste colonne.
>
> Nella finestra dei filtri questi quattro filtri si trovano alla fine, nella sezione **Creazione e modifica**; per
> le persone, «(vuoto)» trova i record senza persona, ad es. da un’importazione. Le analisi offrono le stesse
> informazioni come campi (sezione 4.9).

SAFT memorizza anche **filtri, ricerca, ordinamento e righe per pagina** delle viste dati **in modo permanente e
personale** – per tabella e voce di menu, anche dopo la disconnessione. Riaprendo una tabella la ritrovate come l’avete
lasciata. Se la vista differisce dal predefinito, sopra la tabella compare il pulsante **Reimposta vista**: riporta
filtri, ricerca, ordinamento, righe per pagina, scelta delle colonne e colonne bloccate ai valori predefiniti. Negli elenchi
dell’amministrazione filtri, ricerca e ordinamento valgono solo fino alla disconnessione. I **numeri** sono allineati a
destra in tutte le tabelle.

**Link con una selezione:** un link può aprire una tabella con una condizione, p. es. da un messaggio o più avanti
dall’assistente – ad esempio tutti i corsi di gruppo con posti liberi. La condizione è una formula come nei campi
calcolati, p. es. `kursart.form = 'Gruppe' and freie_plaetze > 0` oppure `offen > 0 and faellig_am < add_days(today(),
-30)`. Sopra la tabella l’etichetta «Selezione: …» mostra allora la condizione. Vede solo i record che può vedere
comunque; anche i percorsi come `kunde.region` ed `exists(…)` contano solo i record visibili per Lei. `notexists(…)`
seleziona i record senza un record figlio corrispondente, p. es. `notexists(anmeldungen, status = 'aktiv')` per gli
allievi senza iscrizione attiva; per un campo file, `isblank(beleg)` seleziona i record senza file allegato. Il testo e i
valori degli elenchi di scelta sono confrontati senza distinguere maiuscole e minuscole. Questa vista non viene salvata:
la ✕ sull’etichetta riporta alla Sua vista salvata. Se la condizione non può essere aperta (p. es. un campo
sconosciuto), SAFT ne indica il motivo. Se la condizione calcola con dei campi (p. es. `preis * 2 > budget`) o usa
funzioni come `days_between()`, non può essere mostrata come filtro; il messaggio indica la parte e, se esiste, una
scrittura che funziona. In entrambi i casi vede la Sua vista salvata.

### 4.2 Visualizzare, creare, modificare ed eliminare record

Le tabelle servono alla **lettura**. Un clic su una riga seleziona il record (vedere
[4.3](#43-tabelle-collegate-la-vista-master-detail)). La modifica avviene con i pulsanti alla fine della riga – a seconda della larghezza dello schermo:

**Sul desktop** (da circa la larghezza di un tablet) ci sono icone; il tooltip indica la funzione:

| Icona | Funzione |
|---|---|
| **Visualizza** (lente) | Il modulo con tutti i campi, bloccato – anche i campi calcolati. |
| **Modifica** (matita) | Apre il modulo di inserimento in una finestra; **Salva** o **Annulla** riporta direttamente alla tabella. |
| **Copia** (due fogli) | Apre «Nuovo record» con tutti i valori dell’originale; i campi univoci (ad es. codice articolo) restano vuoti, quelli calcolati vengono ricalcolati. File e immagini vengono creati come copie proprie al salvataggio. Se ne fanno parte altri record (ad es. le righe di un ordine), compaiono in alto sotto **Copiare insieme** con una spunta preselezionata – toglierla per escluderli. Richiede il diritto di creare. |
| **Cronologia** (orologio) | Chi ha modificato cosa e quando, una riga per campo (ad es. «Stato: Nuovo → Spedito»). La freccia indietro accanto a una voce «modificato» annulla quella modifica (vedi sotto). |
| **Elimina** (cestino) | Elimina dopo una domanda a cui rispondete **Sì** o **No**. |
| **Ripristina** | Per i record eliminati al posto di «Modifica» ed «Elimina». |
| Icone dei plugin | Funzioni dei plugin; il tooltip nomina anche il plugin. |

Senza diritto di modifica mancano «Modifica» ed «Elimina».

**Sullo smartphone** aprite il record con **«Dettagli»** in una finestra che scorre da destra:

![Finestra Dettagli](images/it/05-details-popup.png)

La finestra mostra tutti i campi del record in un elenco – per ogni campo il nome e accanto il valore (lo stesso vale
per l’anteprima dei record collegati). «Ripristina» compare solo per i record eliminati. In basso trovate (1):

| Pulsante | Funzione |
|---|---|
| **Modifica** | Apre il modulo di inserimento. Le modifiche vengono applicate subito dopo il salvataggio. Non disponibile per i record eliminati. Alcune voci di menu mostrano un modulo proprio con solo una parte dei campi; i campi con un lucchetto sono in sola lettura in questa vista (lo stabilisce l’amministrazione nel menu). |
| **Copia** | Crea un nuovo record con i valori di questo record (come nella tabella). |
| **Cronologia** | Mostra chi ha modificato cosa e quando: le ultime 25 voci, le più recenti in alto, una riga per campo con l’etichetta del campo e i valori come nell’applicazione (ad es. «Stato: Nuovo → Spedito», «Cliente: Müller AG → Meier GmbH», «Importo: 120,00 → 135,50»). I record collegati compaiono con il nome attuale, quelli eliminati con «(eliminato)». Le modifiche multiple portano la nota «(modifica multipla)». **Annulla:** la freccia indietro a destra di una voce «modificato» apre una conferma con una riga per campo: *Campo: ora → torna al valore precedente*. I campi modificati nel frattempo portano la nota «Modificato nel frattempo» e non sono spuntati; quelli che hanno già il valore precedente, come pure i campi calcolati, le numerazioni, i file e i campi di sola lettura, sono in grigio. **Annulla la modifica** salva i campi spuntati come durante la modifica, con tutti i controlli; la cronologia mostra poi «modificato (annullamento)», e anche questo annullamento si può annullare. Richiede il diritto di modifica. |
| **Elimina** | Contrassegna il record come eliminato. Scompare dall’elenco, ma resta ripristinabile. |
| **Ripristina** | Visibile solo per i record eliminati. |
| **Chiudi** | Chiude la finestra senza modifiche. |

**Nuovo record:** pulsante **«Nuovo record»** in alto a destra nell’elenco.

**Allegare file:** un campo di tipo *File* accetta immagini, PDF o altri documenti. Trascinate i file nel campo o
cliccate su **«sfoglia»**; con più file l’ordine si cambia trascinando, la ✕ rimuove un file. Nulla viene salvato
prima di **Crea** o **Salva**. Quali tipi e quali dimensioni sono ammessi lo stabilisce l’amministrazione per ogni
campo; gli altri file vengono rifiutati già al caricamento. Nell’elenco le immagini appaiono come piccola anteprima e
gli altri file con una graffetta (al massimo tre, poi «+2» ecc.); nei dettagli compaiono tutti. Un clic su un’immagine o un PDF – o su
«+2» – mostra il file in una **finestra di anteprima**: le frecce (anche i tasti freccia) scorrono tutti i file del
campo; in alto si trovano **Apri in una nuova scheda**, **Scarica** e **Chiudi** (anche Esc). Gli altri file vengono
scaricati direttamente. Vede i file solo chi può leggere la tabella. Il filtro
**«con file» / «senza file»** trova i record con o senza allegati.

I pulsanti visibili dipendono dai vostri diritti: con il solo diritto di lettura mancano «Nuovo record», «Modifica» ed
«Elimina».

> **Eliminazione impossibile?** Un record non può essere eliminato finché altri record vi fanno riferimento – ad es.
> un ordine per il quale esistono ancora righe d’ordine. Il messaggio indica il motivo, ad es. «1 × Righe d’ordine
> (tramite «Ordine»)». Eliminate prima i record collegati.

**Vedere i record eliminati:** con il diritto di eliminazione, il filtro «Record eliminati» mostra anche le voci
eliminate, che potete recuperare con **Ripristina** nella riga (smartphone: «Dettagli → Ripristina»). Se nel frattempo un altro record ha lo stesso valore in
un campo univoco, compare il messaggio «Conflitto di dati» e il record resta eliminato.

> **Modificato o eliminato nel frattempo?** Se qualcuno modifica il record mentre lo state modificando, al salvataggio
> SAFT segnala «Modificato nel frattempo» con nome e ora, e la finestra resta aperta con i vostri dati. **Ricarica** la
> chiude e mostra lo stato attuale; **Salva comunque** sovrascrive la modifica altrui con i vostri dati (annotato nella
> cronologia come sovrascrittura voluta). Se il record è stato eliminato, il salvataggio viene rifiutato. Lo stesso vale
> per i moduli dell’amministrazione (ruoli, utenti, menu, tabelle …).

> **È in corso il backup dell’app?** Durante un backup l’app è solo in lettura per tutti – di solito di notte, dopo
> «Esegui backup ora» anche di giorno, da pochi secondi ad alcuni minuti. Il salvataggio segnala allora «L’app … è in
> fase di backup», e la finestra resta aperta con i vostri dati; salvate di nuovo tra un momento. Lettura ed
> esportazione continuano.

> **«Ripristino in corso»?** Quando il super-admin ripristina i dati di un’app da un backup, l’app è bloccata per
> tutti: le sue tabelle mostrano «Ripristino in corso», le sue voci di menu mancano, i report ne indicano il motivo.
> Dopo l’app è di nuovo lì, allo stato del backup; reinserite quanto registrato nel frattempo. La cronologia di un
> record mostra allora «Ripristinato dal backup del …», e le voci più vecchie non si possono più annullare.

### 4.3 Tabelle collegate: la vista master-detail

Le tabelle sono spesso collegate tra loro: un **cliente** ha **ordini**, un ordine ha **righe d’ordine**. La vista
master-detail mostra queste relazioni **su un’unica pagina, una sotto l’altra**:

![Cascata master-detail](images/it/04-cascade.png)

Funziona così:

1. **Cliccare su una riga**: nell’elenco (qui *Clienti*) cliccate su un record. Viene **evidenziato a colori**.
2. **Anteprima breve**: sotto compaiono i dati del cliente selezionato – i campi le cui colonne sono visibili nell’elenco (anche quelle
   mostrate da voi) e i campi obbligatori –, per ogni campo il nome e accanto il
   valore, in fino a tre blocchi affiancati (numeri allineati a destra, testi lunghi a capo) …
3. **… e i suoi dettagli**: qui la tabella dei suoi **ordini**. Se lì cliccate su un ordine, viene evidenziato anche
   quello …
4. **… e sotto compaiono i suoi dettagli**: qui le **righe d’ordine**.
5. I **valori collegati** (qui i nomi degli articoli) sono cliccabili e mostrano il record collegato in un’anteprima
   (vedere [4.5](#45-dare-unocchiata-a-un-record-collegato-anteprima)).

Altre regole:

- **Annullare la selezione:** cliccate di nuovo sulla riga evidenziata.
- **Scegliere un’altra riga:** tutto ciò che sta sotto viene ricostruito.
- **Eliminare il record selezionato:** la selezione viene annullata, l’anteprima breve e i dettagli sottostanti
  scompaiono subito.
- **Fino a quattro livelli** vengono mostrati uno sotto l’altro (elenco + tre livelli di dettaglio).
- **Più tabelle di dettaglio sullo stesso livello** (ad es. un cliente ha *Ordini* e *Fatture*) compaiono come
  **schede**. L’etichetta indica anche il collegamento, ad es. «Ordini (tramite «Cliente»)». Così anche due
  collegamenti dalla stessa tabella restano distinguibili. Il livello successivo compare sotto la scheda in cui avete
  fatto la selezione. Un’altra scheda carica la sua tabella solo quando la aprite; compare brevemente un indicatore di
  caricamento. Così il clic su un record resta rapido, anche se ha molte tabelle di dettaglio.
- **Nuovo record in una tabella di dettaglio:** il collegamento viene impostato automaticamente – una nuova riga
  d’ordine appartiene sempre all’ordine selezionato. Sotto un record eliminato non si possono creare nuovi record; il
  pulsante lì manca.
- **La modifica** avviene anche qui con i pulsanti della riga interessata (smartphone: **«Dettagli»**).
- **Segnalibri e link:** la vostra selezione compare nella barra degli indirizzi del browser. Ricaricare la pagina o
  un link inoltrato mostrano esattamente la stessa vista. Anche chi lascia la pagina e torna con «Indietro» ritrova la
  propria selezione. «Indietro» non ripercorre però i singoli clic sulle righe: il tasto porta alla pagina
  precedente.

### 4.4 Come la vista master-detail decide cosa mostrare

![Logica della cascata](images/it/10-cascade-logic.svg)

- **Quali dettagli** compaiono sotto una tabella è una **proprietà della tabella** e viene stabilito nel Designer di
  tabelle (vedere [Guida all’amministrazione, capitolo 4](ADMIN_GUIDE.it.md#4-designer-di-tabelle)) – tramite campi di
  collegamento o [collegamenti tra tabelle](ADMIN_GUIDE.it.md#11-collegamenti-tra-tabelle), anche verso tabelle di altri database.
  Per questo sotto un ordine vedete sempre le stesse righe d’ordine – **indipendentemente** dal fatto che siate
  arrivati da «Dati → Ordini» o da «Dati → Clienti» e poi da un ordine.
- **I diritti valgono per tabella:** una tabella di dettaglio compare solo se avete il diritto di **visualizzare**
  quella tabella. Senza diritto di lettura sulle righe d’ordine vedete l’ordine, ma nessuna riga sotto.
- **I record eliminati** compaiono nella cascata solo per gli utenti con diritto di eliminazione.
- **Sicurezza:** la selezione nella barra degli indirizzi viene verificata a ogni richiamo. Se una parte non
  corrisponde (ad es. un ordine che non appartiene al cliente selezionato), la selezione viene interrotta in quel
  punto – non vengono mai mostrati dati estranei.

### 4.5 Dare un’occhiata a un record collegato (anteprima)

I valori collegati – ad es. l’**articolo** in una riga d’ordine o il **cliente** in un ordine – sono cliccabili nelle
tabelle. Un clic apre a destra una finestra con tutti i dati del record collegato, **senza lasciare la pagina
attuale**:

![Anteprima](images/it/06-preview.png)

- **Chiudi** riporta alla vista invariata.
- **«Vai a «Articoli»»** (1) apre la tabella *Articoli* con questo articolo selezionato – compresi i suoi dettagli
  sottostanti.
- Senza diritto di lettura sulla tabella collegata, il valore non è cliccabile.
- Se il record collegato è eliminato, la finestra lo indica chiaramente.

**Indirizzi web:** anche i campi di tipo *URL* sono cliccabili in elenchi, dettagli, anteprima e report. Aprono
l’indirizzo in una nuova scheda; SAFT resta aperto senza modifiche, compresa la riga selezionata. In modifica, il simbolo
a destra nel campo apre l’indirizzo inserito, finché è valido.

### 4.6 Regole di controllo all’inserimento

Sotto alcuni campi c’è un **testo d’aiuto** in caratteri piccoli, ad es. «Data del pagamento, non del
giustificativo». Indica che cosa va inserito nel campo; il vostro amministratore lo definisce come descrizione del campo.

Al salvataggio l’applicazione controlla i dati inseriti in base alle impostazioni del Designer di tabelle. Gli errori
vengono mostrati presso il campo interessato:

| Controllo | Esempio di messaggio |
|---|---|
| Campo obbligatorio | «Il campo Titolo è obbligatorio.» |
| Lunghezza / intervallo di valori | numero massimo di caratteri, minimo, massimo |
| E-mail / URL | il formato viene controllato; un campo di tipo *URL* accetta solo indirizzi web con `https://` o `http://`, non percorsi verso unità e server |
| Univoco | «… è già in uso» (i record eliminati non contano) |
| Elenco di selezione | solo i valori predefiniti |
| Collegamento | solo record esistenti e non eliminati |
| Utente | solo utenti attivi con un ruolo nell’app, oppure voi stessi; un altro valore già salvato può restare |
| File | solo i tipi di file ammessi, al massimo la dimensione e il numero impostati |

### 4.7 Esportare i dati

Con **«Esporta»** in alto in un elenco salvate la vista attuale in un file sul vostro computer: **Excel (.xlsx)** o
**CSV (.csv)**. Il pulsante compare se l’esportazione è consentita per la tabella (vedere
[Guida all’amministrazione, capitolo 4](ADMIN_GUIDE.it.md#4-designer-di-tabelle)) e il vostro ruolo ha il diritto **Esporta**
(vedere [Guida all’amministrazione, capitolo 2](ADMIN_GUIDE.it.md#2-ruoli-e-diritti)).

Il file contiene ciò che l’elenco mostra in quel momento:

- **Record:** tutti i risultati su tutte le pagine, con filtro, ricerca e ordinamento attuali. In una tabella di
  dettaglio sono solo i record della voce selezionata.
- **Colonne:** le colonne attualmente visibili, quindi anche la vostra scelta personale di colonne e le colonne
  mostrate «Creato il/da» e «Modificato il/da» (persone con il nome).
- **Valori:** come mostrati, ad es. l’etichetta di un elenco di selezione e «Sì» o «No». I testi lunghi compaiono
  invece per intero nel file.

| Formato | Particolarità |
|---|---|
| **Excel** | Numeri e date sono valori veri e propri con cui potete calcolare. Una cella Excel contiene al massimo 32’767 caratteri; i testi più lunghi vengono troncati. I numeri con più di 15 cifre vengono salvati come testo, così nessuna cifra va persa. |
| **CSV** | Nella notazione della lingua scelta: in italiano e francese separati da punto e virgola (`1234,50`, `01/02/2026`), in tedesco da punto e virgola (`1234,50`, `01.02.2026`), in inglese da virgola (`1234.50`, `01/02/2026`). Così Excel nella stessa lingua apre il file direttamente in colonne. I testi che iniziano con `=`, `+`, `-` o `@` ricevono un `'` iniziale come protezione contro formule inserite di nascosto. |

L’esportazione viene eseguita come **lavoro** (vedere [I miei lavori](#3-interfaccia-e-dashboard)): gli elenchi
piccoli arrivano subito in download, come sempre. Se dura più di qualche secondo, SAFT vi porta alla pagina del lavoro
con la barra di avanzamento; alla fine il file è pronto lì sotto **Scarica il risultato** e resta disponibile 24 ore –
anche sotto **I miei lavori**, se nel frattempo avete lasciato la pagina. Come riferimento, SAFT elabora qualche
centinaio di righe al secondo. Per ogni esportazione sono possibili di norma al massimo 500’000 record
(l’amministrazione può modificare o togliere il limite); con più risultati compare un avviso e non viene creato alcun
file – restringete allora la selezione con filtro o ricerca.

**Solo i record selezionati:** selezionare le caselle all’inizio delle righe (anche su tutte le pagine con
**«Seleziona tutti N»**; poi se ne possono deselezionare singoli) e scegliere **«Esporta selezione»** nella
barra sopra la tabella. Il file contiene allora solo i record selezionati mostrati dal filtro, nell’ordine
dell’elenco e con le stesse colonne e gli stessi formati indicati sopra; vale lo stesso limite. Funziona anche nelle
tabelle di dettaglio e per le tabelle collegate. Le caselle compaiono non appena si ha il diritto di esportare, anche
senza il diritto *Modificare*.

> **Protezione dei dati:** ogni esportazione viene registrata nel registro modifiche. Il file esportato però non è
> più soggetto ad alcun controllo dei diritti. Trattatelo quindi con cura.

### 4.8 Importare i dati

Con **«Importa»** in alto in un elenco create nuovi record da un file – ad esempio: scaricare un modello vuoto,
compilarlo al di fuori di SAFT e reimportarlo. Il pulsante compare se l’importazione è consentita per la tabella (vedere
[Guida all’amministrazione, capitolo 4](ADMIN_GUIDE.it.md#4-designer-di-tabelle)) e il vostro ruolo ha i diritti
**Creare** e **Importare**.

- **Scarica modello:** un file Excel vuoto con tutti i campi compilabili; i campi obbligatori sono contrassegnati con
  `*`. Anche un’esportazione della tabella è adatta come modello.
- **Importa file …:** Excel (.xlsx) o CSV, al massimo 20 MB e 100’000 righe. La prima riga contiene le intestazioni
  delle colonne – l’etichetta del campo in una delle lingue attive o il suo nome tecnico. Le colonne senza campo
  corrispondente, ad es. campi calcolati di un’esportazione, vengono ignorate e indicate. Se la voce di menu mostra un
  modulo proprio, il modello contiene solo i suoi campi modificabili; anche le colonne di altri campi vengono ignorate.
- **Controllo:** SAFT controlla il file come nell’inserimento manuale: campi obbligatori, lunghezza, intervallo di
  valori, e-mail/URL, valori univoci (anche all’interno del file) e regole della tabella. Fino a 2’000 righe avviene
  subito nella finestra: se qualcosa non va, compare un elenco con riga, colonna e motivo e **non** viene creato nulla;
  altrimenti il secondo passaggio indica il numero di nuovi record. I file più grandi vengono controllati
  completamente solo durante l’importazione; il secondo passaggio lo dice. Solo **Importa** crea i record.
- **Come lavoro:** l’importazione viene eseguita come [lavoro](#3-interfaccia-e-dashboard) in due fasi – prima
  **verifica**, poi **importazione** –, l’avanzamento le nomina entrambe. I file piccoli sono pronti subito e il
  messaggio indica il numero di record. Per quelli grandi SAFT vi porta alla pagina del lavoro; contate qualche minuto
  per diecimila righe, perché ogni record viene creato come a mano. Se il controllo trova errori, il lavoro termina
  come fallito con l’elenco degli errori e non viene creato nulla. Anche **Annulla** o un errore durante
  l’importazione rimuovono tutti i record creati fino a quel momento – vale sempre tutto o niente.
- **I valori** possono essere scritti come li fornisce l’esportazione: elenchi di selezione con etichetta o valore
  salvato, sì/no (anche Ja/Nein, Yes/No, Oui/Non, 1/0), collegamenti con il nome visualizzato (ad es. «ACME AG») o il
  numero, date come 31.12.2026, 31/12/2026 o 2026-12-31, numeri come 1234,50, 1234.50 o 1'234.50.
- **I campi utente** con l’e-mail o il nome della persona (come nell’esportazione), maiuscole e minuscole indifferenti.
  Entrano in considerazione solo le persone offerte dal modulo: utenti attivi con un ruolo dell’app e voi stessi. Se un
  nome corrisponde a più persone, indicate l’e-mail; una persona senza ruolo dell’app viene segnalata come errore con
  la riga. Se il campo è vuoto e «Precompila con chi crea il record» è attivo, SAFT inserisce voi.
- **I campi file** non sono nel modello e restano vuoti all’importazione, anche se obbligatori; la finestra lo
  segnala.
- **Solo nuovi record:** i record esistenti non vengono mai modificati. Un’esportazione reimportata senza modifiche
  segnala quindi «già in uso» per i campi univoci.
- I valori predefiniti (numeri successivi, ripresa) e i campi calcolati vengono impostati come nell’inserimento. Nel
  registro modifiche figura una voce «importato» con file e numero.

### 4.9 Report

**Report** nel menu principale riassume i dati delle tabelle del Designer di tabelle e delle tabelle collegate
(tramite la loro [istantanea](ADMIN_GUIDE.it.md#stati-dei-dati-per-i-report)) – come elenco, tabella, tabella
incrociata, grafico a barre, a linee o a torta, come singolo indicatore oppure come cronologia (Gantt). Servono i diritti **Report:
visualizzare** (consultare) o **creare** (crearne di propri).

**L’editor** (creazione o modifica) funziona come una tabella pivot:

| Area | Significato |
|---|---|
| A sinistra: tabella di base e campi | Scegliere la tabella «più fine», ad es. le righe invece degli ordini. Sotto, i suoi campi e quelli delle tabelle **superiori**, raggruppati per collegamento (ad es. «Ordine › Cliente», fino a tre livelli); con campo di ricerca. |
| A destra: Colonne dell’elenco | Senza valori le **colonne di un elenco** (un record per riga); con valori i campi in base ai quali si raggruppa. I campi data si possono riassumere per giorno, settimana, mese, trimestre o anno. |
| A destra: Colonne della tabella pivot | facoltativo: un campo i cui valori diventano colonne (**tabella incrociata**). |
| A destra: Valori | Calcoli: somma, media, minimo, massimo (numeri), numero, numero distinti; «Numero di record» senza campo; **＋ Valore calcolato** con una formula propria e **＋ Indicatore dai valori** (vedere sotto). |
| A destra: Filtri | Condizione e valore in una finestra di dialogo, secondo il tipo di campo; per le date anche periodi a partire dal giorno dell’esecuzione: «oggi», «fino a oggi», «da oggi», «questa settimana / settimana scorsa / settimana prossima» (da lunedì a domenica), «questo mese / mese scorso / mese prossimo», «quest’anno / anno scorso / anno prossimo», «ultimi N giorni», «prossimi N giorni». Un report salvato «fino a oggi» domani mostra anche le date di domani. |
| A destra: Ordinamento | uno o più **livelli di ordinamento**, ad es. «stato, poi priorità decrescente, poi inizio»: **＋ Aggiungi livello di ordinamento** sceglie una colonna del report, accanto la direzione (crescente o decrescente); l’ordine dei livelli si modifica con la maniglia, ✕ rimuove un livello. Senza livelli vale l’ordine predefinito (raggruppato secondo le righe, un elenco nell’ordine di inserimento). Se un campo viene rimosso o spostato nelle righe o nei valori, l’ordinamento decade. I valori vuoti stanno alla fine, sia in ordine crescente sia decrescente, su ogni database. |
| Al centro: Anteprima | ricalcola dopo ogni modifica (al massimo 100 righe). Sopra, la visualizzazione (tabella, tabella incrociata, barre, linee, torta, indicatore, cronologia); quelle non adatte sono bloccate, il tooltip ne indica il motivo. Un clic sull’intestazione di una colonna ordina per quella colonna (crescente, decrescente, nessuno); Maiusc+clic la aggiunge come ulteriore livello di ordinamento. Con più livelli, il loro numero compare accanto alla freccia. |

**Creato e modificato:** alla fine dell’elenco dei campi di ogni tabella si trovano **Creato il**, **Modificato
il**, **Creato da** e **Modificato da** (non per le tabelle collegate né per le tabelle di altre app). Le due date si
comportano come campi data. Le persone compaiono con il nome; si usano come colonna, per raggruppare e come conteggio,
e un’analisi raggruppata è ordinata per nome. Un elenco non può essere ordinato per persona. Come filtri ci sono
persone specifiche, *è vuoto*, *non è vuoto* e **«sono io»**: la persona che esegue l’analisi. Un’analisi condivisa
«I miei ordini» mostra così a ciascuno i propri. **I campi utente** (ad es. *Responsabile*) si comportano allo stesso
modo.

**Valori dei record figli:** un elenco può mostrare per ogni record anche i valori dei record che puntano a esso – p. es.
tutte le unità organizzative di un’iniziativa in una cella («FIN, BAU»). Sotto l’elenco dei campi ci sono a tale scopo
le sezioni chiuse **Elenchi da record figli**, una per tabella figlia, p. es. «Elenco da UO delle iniziative (tramite
«Iniziativa»)»; un clic la apre, una ricerca apre le sezioni corrispondenti. Contengono i campi della tabella figlia e
delle sue tabelle superiori (p. es. «UO delle iniziative › Unità organizzativa › Sigla»). Un tale campo (segno ≡)
funziona solo come **colonna di un elenco** – non nei valori, nelle colonne di una tabella pivot, nei filtri, nelle
formule o nella cronologia; in un report raggruppato le sezioni sono bloccate. La cella nomina ogni valore una sola
volta, in ordine crescente e senza valori vuoti, al massimo 20, poi «… (+n)». I record figli eliminati e quelli che non
può vedere mancano; i record senza figli hanno una cella vuota e finiscono in fondo nell’ordinamento per questa colonna.
Le tabelle figlie sono tabelle della stessa app, non tabelle collegate. Per filtrare o raggruppare per valori figli,
scelga la tabella figlia come tabella di base (una riga per record figlio).

I campi si **trascinano** dall’elenco in un’area o si assegnano con **＋** (anche da tastiera); si possono spostare
all’interno di un’area e tra le aree, ✎ modifica l’etichetta o il filtro, ✕ rimuove. Sopra l’anteprima compare una
**frase che descrive il report**, ad es. «Somma Importo per mese (data d’ordine), suddivisa per categoria; solo stato
diverso da «annullato»» – compare anche nella pagina dei risultati e nell’elenco. I record eliminati non vengono mai
contati.

**Valori e colonne calcolati:** dove manca un campo salvato, una **formula** calcola per ogni record.

- **＋ Valore calcolato** (sotto «Valori») riassume una formula – come somma, media, minimo o massimo, ad es.
  *volume d’acquisto* = somma di `[Quantità] × [Articolo › Prezzo d’acquisto]`.
- **＋ Colonna calcolata** (sotto «Colonne dell’elenco», solo negli elenchi senza valori) mostra il risultato per ogni
  record, ad es. *margine* = `[Prezzo di vendita] − [Prezzo d’acquisto]`. La colonna si può ordinare ed esportare.
- **Editor di formule:** **Editor** sopra il campo della formula apre una finestra di dialogo con elementi: i campi
  numerici raggiungibili – anche i campi delle tabelle superiori come «Articolo › Prezzo d’acquisto» –, inizialmente
  chiusi; un clic inserisce `[etichetta]` alla posizione del cursore. Ci sono inoltre gli operatori `+ − × ÷ ( ) ;` e
  le funzioni `round(x; decimali)`, `roundup(x; decimali)` (per eccesso), `rounddown(x; decimali)` (per difetto), `abs(x)`, `min(a; b)`, `max(a; b)` e
  `coalesce(x; sostituto)`. Invece di `×` e `÷` si possono digitare `*` e `/`.
  Quando il mouse punta su un elemento, il riquadro a destra lo spiega; sotto, il controllo avviene durante la
  digitazione. **Applica** inserisce la formula nel campo. I campi delle tabelle superiori mostrano solo ciò che potete
  vedere: se il record superiore vi è nascosto, il valore è vuoto e quindi anche il risultato della formula.
- **Aiuto IA nell’editor di formule:** con il diritto **«Assistente IA: Formule»** (e un’IA configurata e attivata),
  ogni editor di formule mostra sopra la formula la riga **«Descriva che cosa deve fare la formula»**, anche nella
  modifica multipla, nelle elaborazioni e nelle regole. Scriva con parole sue, ad es. «prezzo per quantità,
  arrotondato a 5 centesimi», e faccia clic su **Proponi** (o prema Invio). L’IA scrive la formula nell’editor; sotto
  compaiono come sempre la verifica, nella modifica multipla l’esempio, e ora **«In parole (IA)»**, una frase che dice
  che cosa fa la formula. Vede soltanto formule che superano la verifica. Se l’IA non trova un campo adatto, pone una
  domanda e la Sua formula resta. **Formula precedente** ripristina la formula prima della proposta, **Spiega la
  formula** descrive in parole una formula esistente. L’IA conosce solo i nomi e le descrizioni dei campi, nessun
  record, e non salva nulla: solo **Applica** inserisce la formula nel campo. Legga la frase in parole prima di
  applicare. Ogni richiesta conta per il Suo limite giornaliero.
- **Date:** `days_between([Inizio]; [Fine])` conta i giorni di calendario dall’inizio alla fine (negativo se la fine è
  precedente); con data e ora conta solo la data. Invece di un campo si può usare `today()` – la data di oggi nel fuso
  orario dell’applicazione, ricalcolata a ogni apertura del report – oppure una data fissa `'2026-12-31'`. I campi data
  formano un gruppo a sé nell’editor di formule, con le funzioni `days_between`, `add_days`, `today` e `now`. Esempi: *In ritardo* =
  `days_between([Scadenza]; today())`, *durata media* = media di `days_between([Inizio]; [Fine])`.
  **`add_days([Data]; n)`** dà una data n giorni dopo (n può essere negativo), ad es. *Pagabile entro* =
  `add_days([Data fattura]; 30)`; `now()` è la data e l’ora attuali. Una colonna con risultato data mostra una data;
  come valore calcolato su una data sono possibili solo minimo e massimo, ad es. l’ultimo termine di pagamento.
- **Filtro su questa colonna:** in fondo alla finestra di dialogo di una colonna calcolata scegliete una condizione
  (uguale a, diverso da, maggiore di, almeno, minore di, al massimo, tra, è vuoto, non è vuoto) e il valore; l’elenco
  mostra allora solo i record corrispondenti. Il confronto usa il valore visualizzato, arrotondato. L’elemento nella
  struttura indica il filtro, ad es. «ƒ In ritardo · Filtro su questa colonna: maggiore di 0». Si ottengono così «in
  ritardo» (maggiore di 0) o «in scadenza tra 14 giorni» (`days_between(today(); [Scadenza])` tra 0 e 14). Se la
  colonna dà una data, scegliete una data o un periodo come per un campo data, ad es. *Pagabile entro* «fino a oggi».
- **Controllo durante l’inserimento:** a destra sopra il campo della formula compare «La formula è valida.» oppure
  l’errore, ad es. ««Nome» non è un numero». Scegliete inoltre l’etichetta e i **decimali** (predefinito 2).
- **Valori vuoti:** se un campo è vuoto, il risultato è vuoto – tranne con `coalesce([campo]; 0)`. Anche una
  divisione per 0 dà un risultato vuoto. Il calcolo è esatto, nel database.
- Nella struttura le formule sono contrassegnate da **ƒ**; ✎ riapre la finestra di dialogo. Se aggiungete valori a un
  elenco con una colonna calcolata, la colonna viene segnata in rosso: le colonne calcolate esistono solo negli
  elenchi.
- **Consiglio:** se il valore esiste già come campo salvato (ad es. calcolato), quel campo è di solito la scelta
  migliore, ad esempio *Valore d’acquisto* dei movimenti di magazzino: conserva il prezzo al momento del movimento.

La demo Magazzino mostra tutte le possibilità in **Artikel-Kalkulation** (colonne calcolate),
**Bewegungskennzahlen je Artikelgruppe** (valori calcolati) e nell’indicatore **Lagerwert gesamt**.

**Indicatore dai valori:** un valore calcolato calcola per record, *prima* del riepilogo. Per i rapporti tra valori
riassunti – ad es. *budget per pubblicazione* = budget del progetto ÷ numero di pubblicazioni del progetto – esiste
**＋ Indicatore dai valori** (sotto «Valori», appena c’è un valore). Calcola per riga del risultato *dopo* il
riepilogo:

- L’editor di formule offre come elementi gli altri **valori** (ad es. «Numero di record») e i **campi numerici
  raggruppati** sotto «Colonne dell’elenco» (ad es. «Progetto › Budget (CHF)»), che hanno esattamente un valore per
  riga. Non sono possibili i campi data con un livello e i testi, né un altro indicatore dai valori; qui non ci sono funzioni di data.
- Operatori, funzioni, controllo durante l’inserimento, etichetta e decimali come per un valore calcolato; una divisione
  per 0 dà un risultato vuoto. Nella struttura l’indicatore è contrassegnato da **Σƒ**; si può ordinare ed esportare e
  funziona anche in tabelle incrociate e grafici.
- **Attenzione ai campi delle tabelle superiori:** con la tabella di base *Pubblicazioni* il budget del progetto compare
  in ogni riga di pubblicazione. Raggruppate in base a esso (sotto «Colonne dell’elenco») oppure riassumetelo con la
  **media** o il **massimo** – con la **somma** un progetto con cinque pubblicazioni conterebbe il suo budget cinque volte.

Esempio nella demo Ricerca: **Budget je Publikation** (tabella di base Pubblicazioni, colonne Progetto e Progetto ›
Budget (CHF), valore Numero di record, indicatore `[Budget (CHF)] ÷ [Publikationen]`).

**Assistente IA:** se è configurato e ne avete il diritto, il pulsante **Assistente** in alto a destra apre un
pannello accanto all’editor (durante la creazione è già aperto). Descrivete con parole vostre cosa volete vedere, ad es.
«Volume d’acquisto per fornitore 2026 a barre»; la proposta riempie l’editor accanto e si può verificare e modificare
come di consueto. Si salva solo con **Salva**. Il pannello mostra la conversazione come cronologia: le vostre
richieste, le domande e le proposte applicate. Con un ulteriore inserimento adattate la proposta («solo entrate», «a
linee»); **Annulla** ripristina lo stato prima dell’ultima proposta, **Ricominciare** avvia una nuova conversazione. Se
l’assistente pone una **domanda**, confermate con **Sì, procedi** oppure con **Rispondi** e il campo vuoto; ogni altra
risposta la digitate. Se ci sono più vie sensate, le offre come **pulsanti di risposta** sotto la domanda; un clic è
la vostra risposta, e un campo vuoto vale allora come la prima risposta (la sua proposta). Per un report salvato la conversazione rimane, anche dopo aver ricaricato la pagina. Sugli
schermi stretti il pannello copre l’editor e si chiude dopo una proposta applicata; il pulsante **Assistente** lo
riapre. L’assistente imposta il nome del report finché non lo inserite o modificate voi; **Ricominciare** cancella
un nome impostato così. L’assistente crea anche formule, indicatori dai valori e filtri di data come «fino a oggi» o «settimana prossima»; negli elenchi anche un filtro su una colonna calcolata: «fatture in ritardo» dà la colonna `days_between([Scadenza]; today())` con il filtro «maggiore di 0», «termine di pagamento di 30 giorni superato» la colonna `add_days([Data fattura]; 30)` con «fino a oggi». Se basta un filtro sul campo stesso (p. es. «scadenza prima di oggi»), imposta quello e nessuna colonna calcolata. Vengono trasmessi la vostra descrizione e i nomi delle tabelle e dei campi dell’app attuale che potete analizzare, più i campi condivisi di altre app – **mai
record**. Il numero di richieste al giorno è limitato; l’assistente indica quante
ne restano oggi.

**Condividere:** un report è privato o **condiviso**. Chi lo vede e lo esegue lo decidono sempre i **diritti sui dati
della persona che lo apre**: le serve il diritto di lettura su ogni tabella coinvolta, anche sulle tabelle che
compaiono solo nel filtro. I report condivisi su tabelle che non potete leggere non compaiono nel vostro elenco; un
richiamo diretto indica la tabella mancante. Solo le persone con il diritto **Report: modificare** possono modificare
i report altrui; **Duplica** crea una vostra copia.

**Nel menu:** i report condivisi si possono inserire in un gruppo di menu come voce di tipo **Report** (vedere
[Guida all’amministrazione, capitolo 3](ADMIN_GUIDE.it.md#3-menu)).

**Cronologia (Gantt):** un **elenco** (senza valori né colonne della tabella incrociata) può essere mostrato come
cronologia, ad es. progetti, corsi o prestiti: una barra orizzontale per record, a sinistra le colonne dell’elenco nel
loro ordinamento, a destra l’asse del tempo. Scegliete **Cronologia (Gantt)** sopra l’anteprima; la barra **Cronologia**
sotto accoglie i campi, che non devono essere per forza colonne dell’elenco:

| Impostazione | Significato |
|---|---|
| Inizio, Fine | due campi data (data o data/ora, mostrati per giorno); obbligatori. Al cambio sono preselezionati i primi due campi data dell’elenco. |
| Marcatore | facoltativo, un terzo campo data mostrato come rombo, ad es. una scadenza. Se la barra finisce dopo, è **in ritardo** e bordata di rosso. |
| Colore secondo | facoltativo, un campo di selezione, numero, sì/no o testo. Per ogni valore scegliete un colore della tavolozza; i valori senza scelta ricevono il prossimo colore libero. La legenda è sotto il diagramma. Senza campo colore tutte le barre hanno un colore. |
| Scala (predefinita) | settimana, mese o trimestre. |
| Colonne nella dashboard | quali colonne dell’elenco il riquadro della dashboard mostra accanto alle barre; senza scelta la prima. |

Il periodo va automaticamente dalla data più vecchia alla più recente; una linea rossa segna **oggi**, nella scala
settimanale il fine settimana è ombreggiato. Nella pagina dei risultati cambiate la **Scala** e scegliete un altro
inizio con **Dal** (**Intero periodo** lo ripristina); entrambi restano nell’indirizzo della pagina. Lacune nei dati: se
un record ha solo un inizio, la sua barra resta aperta fino a oggi; se ha solo una fine, lì compare un marcatore. I
record senza inizio né fine sono elencati sotto il diagramma in **Senza date**, quelli con la fine prima dell’inizio con
l’avviso **verificare le date**. Un clic su una barra apre il record. Si stampa tramite il browser; Excel e CSV
contengono le colonne dell’elenco.

**Al record:** in un elenco, un clic su una riga (o sul link nella prima colonna) apre il record della tabella di base –
nella pagina dei risultati e nel riquadro, non nell’anteprima dell’editor. Le tabelle raggruppate e i report su tabelle
collegate non hanno questo link.

**Esportare:** nella pagina dei risultati, sotto **Esporta**, come Excel o CSV – così come la pagina mostra il report
(elenco, tabella raggruppata o tabella incrociata), senza il limite dell’anteprima. In Excel numeri e date restano
numeri e date; il CSV usa i separatori e il segno decimale della lingua. Ogni esportazione figura nel registro
modifiche.

**Sulla mia dashboard:** fissa il report come **riquadro proprio** sulla vostra dashboard personale (grafici e
indicatori completi, tabelle e cronologie con le prime dieci righe). Grafici e indicatori compaiono inizialmente in una delle due
colonne, le tabelle e le cronologie a tutta larghezza; con «Personalizza dashboard» trascinate un riquadro nell’area larga o indietro
(vedere [capitolo 3](#3-interfaccia-e-dashboard)). Lo stesso pulsante lo rimuove. Anche lì valgono i vostri diritti
sui dati.

**Elenco dei report:** la colonna **Visualizzazione** mostra tabella, tabella incrociata, barre, linee, torta,
indicatore o cronologia con un’icona. La ricerca trova nomi e descrizioni; i filtri restringono per **Visualizzazione**, **Tabella
di base**, **Creato da**, **Condiviso** e **Modificato** (dal–al), **Solo i miei** mostra i propri.

> **Buono a sapersi:** se il modello di dati cambia (campo disattivato o eliminato), invece di un risultato il report
> indica quale campo manca. Rinominare non crea problemi – i report fanno riferimento al campo stesso, non al suo nome.

**Le tabelle collegate** (Connettore di tabelle) non vengono interrogate in tempo reale, ma tramite la loro
**istantanea** – una copia nel database di SAFT (vedere [Guida all’amministrazione, capitolo 10](ADMIN_GUIDE.it.md#stati-dei-dati-per-i-report)).

La scelta della tabella di base ha in alto un **campo di ricerca** (etichetta, nome tecnico, connessione) e mostra per
ogni tabella un’icona: database = tabella SAFT, nuvola grigia = collegata senza istantanea, nuvola verde = collegata
con istantanea (con data). Se scegliete una tabella collegata, SAFT crea subito le istantanee mancanti – per essa e per
le tabelle collegate raggiungibili tramite collegamenti che potete leggere. Basta il **diritto di lettura** sulla
tabella. Se un’istantanea ha più di un giorno (`REPORTS_SNAPSHOT_STALE_HOURS`, predefinito 24), una finestra di
dialogo chiede: **Crea nuova istantanea** oppure **Usa quella esistente**.

Una volta scelta una tabella di base, restano selezionabili solo le tabelle **collegate a essa tramite collegamenti**
(in entrambe le direzioni, su un numero qualsiasi di livelli); le altre compaiono in grigio sotto «Non collegata a …».
Per una tabella non collegata scegliete prima **Annulla selezione** (prima voce dell’elenco). Se il report ha già dei
campi, SAFT chiede conferma prima del cambio o dell’annullamento, perché righe, colonne, valori e filtri vengono
svuotati.

Il risultato indica sotto la tabella l’istantanea usata, ad es. «Istantanea: Persone (Ricerca) del 04/12/2026 09:30».
Vale sempre l’**istantanea completa più recente**; se viene eliminata, il report calcola automaticamente con quella
precedente. I collegamenti tra tabelle collegate della stessa connessione si usano come di consueto. **Tra fonti
diverse** – tabella SAFT con tabella collegata, oppure tabelle di connessioni diverse – fanno da ponte i
[collegamenti tra tabelle](ADMIN_GUIDE.it.md#11-collegamenti-tra-tabelle); i loro campi compaiono nell’albero dei campi sotto
l’etichetta del collegamento, ad es. «Contatti › Persona (Ricerca) › Cognome».

### 4.10 Creare documenti

Se per una tabella esiste un **modello di documento** (p. es. «Fattura» per i giustificativi), nella riga di un record
appare l’icona **«Crea documento»** (freccia in giù); sullo smartphone si trova nella finestra dei dettagli. Appare solo
se il vostro ruolo ha il diritto *Documenti: generare*.

1. Cliccare sull’icona. Se ci sono più modelli, scegliere il **modello**.
2. **«Depositare nel campo …»** (preselezionato) deposita il PDF anche presso il record, p. es. nei file del
   giustificativo. L’interruttore appare solo se il modello ha un campo di deposito e potete modificare il record.
3. **Crea** scarica il PDF.

Il PDF sta sulla carta intestata della vostra organizzazione, con campo indirizzo per buste a finestra e numeri di
pagina. Numeri, date e valori di selezione appaiono nella lingua del modello o del record; l’amministrazione stabilisce nelle
impostazioni globali (scheda Lingue) se i numeri seguono la notazione svizzera (1'234.50) o quella della lingua (1.234,50).

I **documenti depositati** sono protetti da scrittura: una nuova creazione deposita una **nuova versione** accanto
(`Rechnung-V-2025-001 (2).pdf`); nulla viene mai sovrascritto. Può rimuovere un tale documento dal campo file solo chi
può cancellare i record della tabella; altrimenti appare subito un messaggio e il file resta. Quando si **copia** un
record, i documenti creati non vengono ripresi. Ogni documento creato figura nella **cronologia** del record
(«documento generato», con modello, nome del file e valore di controllo SHA-256) – anche se è stato solo scaricato.

Se il campo file è pieno (numero massimo di file), il documento viene solo scaricato; un messaggio lo segnala.

**Più record alla volta** (p. es. tutte le fatture di un semestre):

1. Nell’elenco scegliere i record con le **caselle di spunta** all’inizio della riga. La casella nell’intestazione
   della tabella seleziona l’intera pagina; SAFT propone poi di selezionare **tutti** quelli che il filtro mostra –
   anche nelle pagine successive.
2. Cliccare su **«Crea documenti»** nell’intestazione della tabella, scegliere il modello e l’**output**: **un PDF con
   tutti i documenti** (per stampare; ognuno inizia su una nuova prima pagina della carta intestata) o **ZIP con un
   file per documento**.
3. **«Depositare nel campo … di ogni record»** (preselezionato) deposita ogni documento presso il suo record, come
   sopra.
4. **Crea** scarica il file (p. es. `Rechnung-2026-11-22.pdf`). Con molti record ciò avviene come
   [lavoro](#3-interfaccia-e-dashboard): SAFT vi porta alla sua pagina, l’avanzamento conta i documenti e alla fine il
   file è pronto lì per 24 ore sotto **Scarica il risultato**. **Annulla** termina il passaggio; i documenti già
   depositati restano presso i loro record.

Il messaggio successivo indica quanti documenti sono stati creati e depositati e, per record, cosa non si è potuto
depositare (p. es. campo pieno) – questi documenti sono comunque nel file. Un limite esiste solo se l’amministrazione ne
fissa uno; con moltissimi documenti lo ZIP è l’uscita migliore, perché un unico PDF unisce tutte le pagine in una volta.
L’azione di gruppo ignora i record eliminati.

**Inviare per e-mail:** Se il modello prevede un’e-mail e il vostro ruolo ha il diritto *Documenti: inviare*, il
dialogo mostra l’interruttore **«Inviare per e-mail»**. **A**, **oggetto** e **testo** sono precompilati dal modello
(p. es. l’indirizzo del cliente) e si possono modificare prima dell’invio; separate più indirizzi con virgole. **Copia
a me** vi invia una copia nascosta. Il PDF viene allegato; i documenti inviati vengono depositati presso il record se
possibile. La **cronologia** mostra «documento inviato» con destinatario e oggetto. Nell’azione di gruppo, **«Inviare
per e-mail per ogni record»** invia a ogni record la sua e-mail con oggetto e testo del modello – ciascuna appena i
documenti di un passo sono depositati; il messaggio successivo indica quante e-mail sono state inviate e quali record
non hanno un indirizzo valido.

**Fattura QR:** Se il modello aggiunge una fattura QR, la **sezione pagamento con ricevuta** compare in fondo
all’ultima pagina o su una pagina propria – con importo, riferimento e il vostro cliente come debitore. I clienti la
pagano con l’app bancaria (scansionando il codice QR) o allo sportello postale. Se mancano dati (p. es. un IBAN valido
nella carta intestata) o l’importo non è un numero, un messaggio indica il motivo e il documento non viene creato –
rivolgetevi all’amministrazione.

**In Word:** Se il modello ammette anche Word, scegliete nella finestra il **Formato** **PDF** o **Word**. Il file Word
(.docx) serve per la rielaborazione, p. es. per adattare una lettera: ha intestazione, campo indirizzo e tabelle come il
PDF, ma senza sfondo della carta intestata e senza fattura QR. Viene solo scaricato – depositato e inviato per e-mail è
sempre il PDF. Più record in Word arrivano in uno ZIP.

---

### 4.11 Modificare più record (modifica multipla)

Con la modifica multipla cambiate un campo per molti record in una volta, senza aprirli uno per uno – per esempio tutte
le iscrizioni da *lista d’attesa* ad *attivo*, sostituire un docente in tutti i corsi di un semestre o aumentare del 5 %
la tariffa di tutti i corsi di una materia.

1. **Selezionare:** restringete l’elenco con un filtro o una ricerca e spuntate le **caselle** all’inizio delle righe.
   La casella nell’intestazione seleziona le righe della pagina; l’elenco offre poi **«Seleziona tutti N»** su tutte le
   pagine. Vengono modificati solo i record che il filtro mostra.
2. **«Modifica …»** nella barra sopra la tabella apre la finestra. Spuntate i campi da modificare e scegliete per ognuno
   come: **impostare** (un valore per tutti, con il solito campo di inserimento), **svuotare**, **calcolare**,
   **sostituire** o **formula** (vedi sotto). Tutti gli altri campi restano invariati. Se la
   voce di menu mostra un modulo proprio, la finestra propone solo i suoi campi modificabili.
3. L’**anteprima** sotto mostra fino a dieci record che cambiano, con *prima → dopo*, conta quelli invariati e dà
   avvisi, p. es. sugli intervalli di numerazione. Se un calcolo non riesce, il motivo appare in rosso nell’esempio.
4. **«Solo verificare»** controlla tutti i record selezionati senza modificare nulla; la finestra resta aperta.
   **«Modifica N record»** controlla e modifica.

**Calcolare, sostituire, formula:** questi modi calcolano il nuovo valore di ogni record dal suo valore precedente.

- **calcolare** per i numeri: + − × ÷ o «variare di %» (anche negativo, −10 %). L’arrotondamento è commerciale ai
  decimali del campo, a scelta a meno decimali o a un **multiplo** (p. es. 0,05). Esempio: tariffa dei corsi di una
  materia più 5 %, arrotondata a 0,05 – 12.34 diventa 12.95. Il **tipo di arrotondamento** è *commerciale*, *per
  eccesso* (lontano da 0) o *per difetto* (verso 0, cioè troncare); arrotondata per eccesso a 0,05, 12.34 diventa
  13.00. Sotto il campo dei decimali o del multiplo è indicato quanti decimali ammette il campo. Per le date: ± giorni o ± mesi, p. es. scadenza delle
  fatture aperte + 30 giorni. A fine mese la data resta nel mese (31.01 + 1 mese = 28.02); un’ora resta invariata.
- **sostituire** per il testo: testo cercato → sostituzione nel valore, tutte le corrispondenze. A scelta
  **«Maiuscole/minuscole»**, **«Solo parola intera»** (né lettera né cifra prima e dopo) e **«Mantenere
  maiuscole/minuscole»** (la sostituzione si scrive in maiuscolo o minuscolo come la corrispondenza). Esempio: «str.» →
  «strasse» con «Mantenere maiuscole/minuscole» trasforma «Bahnhofstr. 3» in «Bahnhofstrasse 3» e «Str. des 1. Mai» in
  «Strasse des 1. Mai». È sempre un testo cercato per campo e per passaggio; non ci sono caratteri jolly né espressioni
  regolari.
- **formula** per numeri, sì/no e date: una formula come per i campi calcolati, calcolata per ogni record. Il nome del campo
  indica il suo valore precedente; altri campi, campi calcolati e somme sui record di dettaglio sono ammessi. Esempio:
  `round(tarif * 1.05 / 0.05, 0) * 0.05`, per eccesso `roundup(tarif * 1.05 / 0.05) * 0.05`. Con date: `days_between(inizio, today())` o un campo sì/no
  `scadenza < today()`; per un campo data ad es. `add_days(termine, 7)` (una settimana dopo) o `add_days(today(), 14)`,
  per data e ora anche `now()`. `today()` e `now()` sono fissati all’avvio della modifica multipla, anche se prosegue
  oltre mezzanotte. Se la formula dà un numero per un campo data o viceversa, il controllo lo segnala. Sotto il campo si vede se la formula è corretta. Una divisione per 0 è un
  errore e impedisce la modifica multipla.
  I **campi del record collegato** si scrivono come nei campi calcolati, `collegamento.campo`, ad es. nei corsi
  `kursart.tarif_semester` (la tariffa del tipo di corso) o `round(kursart.tarif_semester * 1.05, 2)`. Se il
  collegamento è vuoto, il valore è vuoto e il record resta invariato. Si legge solo ciò che potete vedere: senza
  diritto di lettura sulla tabella del collegamento il controllo rifiuta la formula, e un record collegato a voi
  nascosto viene letto come vuoto. Se un collegamento punta alla stessa tabella (ad es. `superiore`), la formula non può
  leggere un campo che la stessa modifica multipla cambia: il risultato dipenderebbe dall’ordine.
  **Editor di formule:** **Editor** sopra il campo della formula apre una finestra di dialogo con i campi di questa
  tabella, del record collegato e delle tabelle di dettaglio (inizialmente chiusi), gli operatori e le funzioni; la
  ricerca li trova, un clic li inserisce alla posizione del cursore e la spiegazione a destra mostra sintassi ed esempio
  quando ci si passa sopra col mouse. Mancano i campi che la stessa modifica multipla cambierebbe tramite un collegamento
  alla stessa tabella. Sotto la formula compare subito se è corretta e il risultato per il primo record selezionato
  (prima → dopo). **Applica** inserisce la formula nella finestra «Modifica …».

Se il valore precedente è vuoto, un testo non ha corrispondenze o una formula non dà risultato, il record resta
invariato; anteprima e messaggio lo contano come «senza valore o senza corrispondenza». Tutti i modi vedono i valori di
prima della modifica multipla, anche se si cambiano più campi insieme. Se un risultato non entra nel campo (troppe
cifre, testo troppo lungo), è un errore; nulla viene troncato.

SAFT controlla ogni record come nella modifica manuale – campi obbligatori, regole di validazione, regole della tabella e
plugin (p. es. un controllo dei conflitti). Vale **tutto o niente**: se un record non supera i controlli, nessuno viene
modificato, e il messaggio indica i record con il motivo. Deselezionateli o correggeteli e riprovate. Il controllo vede già gli altri record selezionati con i nuovi valori: un conflitto può esistere anche tra due record selezionati, p. es. due corsi dello stesso docente alla stessa nuova ora. I record che hanno
già il nuovo valore restano invariati. Con molti record la modifica multipla continua come **lavoro**; il progresso è
visibile in *I miei lavori*. Se qualcuno modifica uno dei record durante la modifica multipla, questa viene annullata
completamente.

Non vengono proposti i campi il cui valore è stabilito da SAFT o che non possono avere lo stesso valore per tutti:
intervalli di numerazione, campi calcolati, file e immagini. I campi univoci non si possono impostare (un valore per
tutti), ma svuotare, sostituire o calcolare; se un valore risultasse doppio, il controllo lo segnala. I campi
obbligatori non si possono svuotare. In una tabella di dettaglio (p. es. le iscrizioni di un corso) il collegamento alla tabella
principale è fisso. La **cronologia** di un record indica «(modifica multipla)» per queste modifiche. Se modificate un
campo che decide quando viene assegnato un numero, i record ricevono i loro numeri nell’ordine delle chiavi.

**Eliminare e ripristinare:** **«Elimina selezionati»** elimina i record selezionati; quelli a cui fanno riferimento altri
record restano e vengono contati nel messaggio. Con il filtro «Record eliminati», **«Ripristina selezionati»** recupera
i record eliminati.

**Annullare:** Il messaggio di riuscita di una modifica multipla offre il link **«Annulla»**. In seguito trovate le
stesse modifiche multiple in **«Ultime modifiche multiple»** sopra la tabella: le ultime 20 con quando, chi, cosa e
numero, anche «Elimina selezionati» e «Ripristina selezionati». Prima dell’annullamento un’anteprima mostra quanti
record tornano indietro e fino a dieci esempi con *ora → dopo*. I valori precedenti provengono dal registro delle
modifiche. Se un campo modificato ha nel frattempo un altro valore, l’intero record resta e il messaggio lo indica; le
modifiche ad altri campi non contano. Restano anche i record che non superano più un controllo, p. es. perché il valore
precedente di un campo univoco è ormai assegnato. Se avete modificato più volte gli stessi record, annullate prima
l’ultima modifica multipla. Anche un annullamento si può annullare. Un campo rinominato nel frattempo viene annullato con il suo nuovo nome; un campo che non esiste più o è inattivo resta com’è, e l’anteprima e il messaggio lo indicano. I numeri assegnati, gli effetti dei plugin e le
e-mail inviate restano. Annullate le vostre modifiche multiple con il diritto *Modificare* (o *Eliminare*), quelle di
altre persone solo con il diritto di vedere il registro delle modifiche. Quando il registro delle modifiche viene
ridotto, le modifiche multiple più vecchie scompaiono anche dall’elenco.

**Mostrare i record:** il link **«Mostra record»** in «Ultime modifiche multiple» e nella conferma «Annulla» apre
l’elenco con esattamente i record di quella modifica multipla; chi ha il diritto *Eliminare* vede anche quelli eliminati
nel frattempo. Un’etichetta sopra la tabella indica «Modifica multipla del …». Si può ordinare, filtrare ancora,
esportare la selezione o modificarla di nuovo. Questa vista non viene salvata: la ✕ sull’etichetta, **«Rimuovi tutti i
filtri»** o **«Reimposta vista»** riportano alla vista salvata con i filtri precedenti, così come la prossima apertura
della tabella dal menu.

**Azioni di gruppo dei plugin:** i plugin possono aggiungere altre azioni per i record selezionati nella barra sopra la
tabella, p. es. «Generare le lezioni» per i corsi selezionati della scuola di musica; il tooltip indica il plugin. Cosa
fanno è descritto nel manuale del plugin. Non compaiono in «Ultime modifiche multiple» e non vi si possono annullare.
Vale anche per loro il limite per azione di gruppo; con il filtro del cestino non vengono offerte.

Il pulsante «Modifica …» è visibile con il diritto *Modificare* se l’amministrazione consente la modifica multipla per
la tabella. Al massimo 5’000 record per modifica multipla, salvo diversa impostazione dell’amministrazione.

### 4.12 Avviare elaborazioni

Un’**elaborazione** tratta molti record secondo passi fissi, ad esempio i **solleciti di pagamento** della scuola di
musica: cerca le fatture scadute, ve le mostra e, dopo la vostra conferma, aumenta il livello di sollecito di ciascuna.
Le elaborazioni sono configurate dall’amministrazione (manuale di amministrazione, capitolo 17); le avviate sotto
**Automazione › Elaborazioni**. Lì vedete le elaborazioni che potete avviare.

1. **Avviare:** **«Avvia»** nella riga dell’elaborazione apre il dialogo. In alto, **«Cosa fa questa elaborazione»**
   spiega a parole quali record seleziona, cosa fa con ciascuno e chi avvisa. Sotto compilate i **parametri**, ad es.
   la data di riferimento e le spese di sollecito; i valori predefiniti sono già inseriti. Un parametro come
   «Semestre» della **fatturazione** è una scelta con ricerca: scegliete un record che potete vedere.
2. **Anteprima:** Dopo l’avvio SAFT cerca i risultati e si ferma. La pagina dell’elaborazione mostra l’**anteprima**
   con le colonne previste. Togliete la spunta ai risultati da non elaborare – i risultati deselezionati vengono
   saltati. Se l’elaborazione trova record che non potete vedere, ne è indicato solo il numero; vengono elaborati
   anch’essi e non si possono deselezionare.
3. **Confermare:** **«Conferma ed elabora N»** avvia l’elaborazione in background. Potete lasciare la pagina; la
   pagina dell’elaborazione mostra l’avanzamento e alla fine il risultato (elaborati, con errore, deselezionati). Se
   la selezione non trova nulla, vi si legge «Concluso: la selezione non ha dato risultati.» **«Interrompi»** termina
   l’elaborazione; i risultati già elaborati restano elaborati. Se avete lasciato la pagina, la campanella segnala,
   con il nome dell’elaborazione, che attende la conferma dell’anteprima, che è terminata, che non è riuscita o che è
   sospesa; **«Apri»** porta alla pagina dell’elaborazione.

**La pagina dell’elaborazione (istanza):** Ogni avvio è un’**istanza** con uno stato (*In attesa dell’anteprima*,
*In corso*, *Sospeso*, *Concluso*, *Non riuscito*, *Annullato*), parametri, contatori e un **protocollo** per risultato
e passo. In caso di errore il protocollo indica il motivo (ad es. «Il record è stato modificato dopo l’anteprima.»), ma
nessun valore. Ogni risultato è salvato a sé: se uno fallisce, gli altri restano elaborati e l’elaborazione prosegue
con il successivo. Se è configurata per fermarsi in caso di errore, **«Riprendi»** la continua con il risultato
successivo. Se ha raggiunto un limite (ad es. al massimo tanti record modificati), interrompetela; l’amministrazione
può aumentare il limite.

**Sospeso: approvazione non valida:** Se l’approvazione di un’elaborazione non è più valida, ad es. perché alla persona
che l’ha approvata è stato revocato un diritto, SAFT sospende la sua istanza aperta. Questa mostra allora *Sospeso:
approvazione non valida* o *In attesa (approvazione non valida)*; «Conferma» e «Riprendi» mancano, «Annulla» funziona.
Quando l’amministrazione ha approvato di nuovo l’elaborazione, confermatela o riprendetela; se è stata approvata una
versione modificata, SAFT annulla l’istanza e ricevete una notifica.

**Documenti di un’elaborazione:** Se un’elaborazione crea documenti, ad es. la fatturazione le fatture semestrali,
questi si trovano secondo la configurazione nel record (per la fatturazione sotto «Documenti» della fattura) e alla fine
riuniti in un file: **«Scaricare … (N documenti)»** sulla pagina dell’elaborazione scarica un PDF con tutti i documenti
o un file ZIP. Vedete il link se avete avviato l’elaborazione e potete vedere tutti i suoi risultati, oppure se gestite
le elaborazioni dell’app. Il file viene eliminato dopo un certo tempo (predefinito 30 giorni); i documenti nel record
restano.

**Rapporti di un’elaborazione:** Se un’elaborazione esegue un rapporto, ad es. un rapporto settimanale che invia per
e-mail, la pagina dell’elaborazione ne offre il file: **«Scaricare … (N righe)»**, con gli stessi diritti e la stessa
conservazione dei documenti. Alcune elaborazioni consistono solo di tali passaggi e non selezionano record; non hanno
anteprima e partono subito dopo l’avvio.

**Esportazioni, importazioni e altri lavori di un’elaborazione:** Un’elaborazione può esportare dati, importare un
file o avviare un altro lavoro, ad es. aggiornare lo stato dei dati di una tabella collegata. Se ne attende la fine, è
*Attende un lavoro* con «Attende il lavoro …» e il link **«Al lavoro»**; quando il lavoro è finito, prosegue da sola. La pagina
dell’elaborazione offre il file di un’esportazione da scaricare, come quello di un rapporto. La campanella segnala
inoltre «… è terminato», come per ogni lavoro.

**Risultati nella vista dati:** **«Apri i risultati nella vista dati»** mostra esattamente i record di questa istanza
nella solita tabella, con un’etichetta «Risultati dell’elaborazione … del …» sopra la tabella. Sono i risultati trovati
all’avvio, anche se non corrispondono più alla selezione – per i solleciti, le fatture appena sollecitate. Come per una
modifica multipla, la ✕ dell’etichetta riporta alla vostra vista salvata.

**«Già in corso»:** Un’elaborazione ha al massimo **un’istanza aperta** (in attesa, in corso o sospesa). Finché ce n’è
una aperta, «Avvia» è bloccato; il suggerimento di «Avvia» indica chi l’ha avviata, quando e in quale stato si trova.
Chi può vedere l’istanza la apre tramite il contrassegno nella colonna **«Ultima istanza»** e la conferma o la
interrompe. Se qualcuno avvia l’elaborazione mentre il vostro dialogo di avvio è aperto, «Avvia» nel dialogo segnala
«Già in corso» con **«Apri l'istanza in corso»**. Così due persone non elaborano mai contemporaneamente gli stessi
record.

**Tempo di attesa:** Un’istanza in attesa della conferma della sua anteprima, o sospesa, non blocca l’elaborazione
all’infinito. Dopo un tempo di attesa (24 ore come predefinito, l’amministrazione può modificarlo) **scade**: viene
annullata, il protocollo annota «Elaborazione scaduta», ricevete la notifica «L’elaborazione … è scaduta» e
l’elaborazione può essere riavviata. Fino a quando attende è indicato nella pagina dell’elaborazione («Senza conferma
l’anteprima scade il …») e nel suggerimento di «Avvia». Nell’elenco delle elaborazioni un’istanza scaduta appare come
*Scaduta*. Con un’anteprima in attesa non è ancora stato elaborato nulla; con un’istanza sospesa i risultati già
elaborati restano tali. Concludete quindi un’elaborazione prima di un’assenza lunga, oppure riavviatela in seguito.

Avviate l’elaborazione con il diritto **«Avviare l’elaborazione: <nome>»**. Essa lavora con i diritti fissati
dall’amministrazione all’approvazione, non con i vostri: i solleciti possono impostare il livello di sollecito anche se
altrimenti non potete modificare le fatture.

**Schema dello svolgimento:** Sopra il protocollo, lo **«Schema dello svolgimento»** mostra tutti i passaggi
dell’elaborazione o del processo nel loro ordine e a che punto è l’istanza. Il passaggio attuale è contornato e indica lo
stato, ad es. «In attesa»; prima di esso si legge «Completato», dopo «Ancora aperto». Un passaggio con «Errore» è rosso, un
ramo non seguito è sbiadito («Non eseguito»). Sotto «Per risultato» ci sono dei numeri, ad es. «completati: 4 ·
deselezionati: 1»; una condizione al suo interno non mostra alcuno stato. Una ripetizione indica la passata, e i suoi
passaggi mostrano lo stato di quella passata. Finché qualcosa è in corso, lo schema si aggiorna da solo.

**Protocollo in chiaro:** Il protocollo descrive ogni passo a parole, come il riepilogo dell’elaborazione, ad es.
«Seleziona record …», «Risultato concluso» o «Deselezionato, non elaborato», con il record come link e il comando.
**«Nascondi le voci interne»** (attivo per impostazione predefinita) nasconde le righe di chiusura per risultato; il
filtro «Stato» mostra ad es. solo gli errori.

**Revocare:** Quando un’elaborazione è terminata (conclusa, non riuscita o annullata), **«Revoca elaborazione»** sulla
sua pagina annulla ciò che ha scritto: i record creati vanno nel cestino, quelli modificati riprendono i valori
precedenti dal registro delle modifiche, quelli eliminati tornano. La conferma indica per tabella quanti record sono
interessati. I record modificati nel frattempo o che non superano i controlli restano e vengono segnalati; i messaggi,
le e-mail inviate e i numeri assegnati restano; la conferma indica il numero di e-mail inviate. I documenti creati restano nel file raccolto; uno depositato in un record ne
viene tolto. I file che l’elaborazione ha allegato ai record vanno via; quelli che ha rimosso tornano. I record importati finiscono nel cestino; le esportazioni e gli altri lavori restano come
sono. I report e le voci di menu creati dall’elaborazione vengono eliminati finché da allora non sono stati
modificati; i report o le voci di menu che ha modificato o eliminato restano così, e la conferma li nomina. Un campo rinominato nel frattempo torna indietro con il suo nuovo nome; i campi che non esistono più o sono inattivi restano come sono, e la conferma e il messaggio li indicano. La revoca si svolge in background; poi l’elaborazione è *Revocato*, con data e
persona. Se alcuni record sono rimasti, può essere ripetuta. Può revocare chi ha avviato l’elaborazione o gestisce le
elaborazioni dell’app; un’elaborazione personale solo la persona a cui appartiene. Senza registro delle modifiche non c’è
revoca.

**Secondo la pianificazione:** L’amministrazione può far avviare un’elaborazione a orari fissi (manuale di
amministrazione, capitolo 17). Si avvia con i valori predefiniti dei suoi parametri e senza persona; «Avviata da»
indica **Pianificazione**. Un’elaborazione con un parametro da scegliere (ad es. «Semestre») si avvia solo a mano. Se
ha un’anteprima, di regola attende la conferma, e chi gestisce le elaborazioni dell’app
riceve il messaggio «L’elaborazione … attende la conferma dell’anteprima» con un link alla sua pagina.

### 4.13 Elaborazioni personali

Con il diritto **«Processi: automazioni personali»** in un’app create elaborazioni che appartengono solo a voi, ad es.
un’elaborazione settimanale che contrassegna le vostre fatture scadute e vi avvisa. Un’elaborazione personale lavora
sempre **con i vostri diritti e i vostri diritti sulle righe**, anche secondo la pianificazione: vede e modifica solo
ciò che potete vedere e modificare voi stessi. Per questo non richiede approvazione.

- **Creare:** **«Nuova elaborazione personale»** in **Automazione › Elaborazioni** chiede app, nome, descrizione e la
  definizione come nel manuale di amministrazione, capitolo 17, ma senza effetto dichiarato: nel modulo
  **«Svolgimento»** (parametri, selezione, anteprima, passaggi per risultato) o nel JSON sottostante. Ogni elaborazione
  personale richiede un **limite** `limits.max_records` (al massimo tanti record modificati) e invia messaggi solo alla
  persona che l’ha avviata (`"to": { "starter": true }`). Una versione valida vale subito; una non valida viene salvata,
  ma resta in vigore la precedente.
- **Campi di record collegati:** nelle formule e nei testi li leggete con `collegamento.campo`, ad es. `cliente.nome`.
  L’editor di formule propone solo le tabelle che potete vedere. Se un record collegato vi è nascosto, l’elaborazione
  salta quel risultato come errore (o si ferma, secondo **«In caso di errore»**). Il protocollo sulla pagina dell’elaborazione lo
  indica con «Un record collegato non è visibile o è stato eliminato».
- **Report propri:** sotto «Prima», un’elaborazione personale crea con **«Creare un report»** una copia di un report
  come vostro report proprio, non condiviso, per esempio ogni mese «Le mie fatture {{param(mese)}}». **«Modificare
  un report»** e **«Eliminare un report»** toccano solo i vostri report propri e non condivisi. La condivisione e le
  voci di menu esistono solo nelle elaborazioni per tutti.
- **Elenco:** Le vostre elaborazioni portano «Personale · <vostro nome>» nella colonna **«Ambito»**; il filtro «Ambito»
  mostra solo queste o solo le elaborazioni per tutti. Gli altri non vedono le vostre elaborazioni, tranne chi gestisce le
  elaborazioni dell’app (per l’assistenza e per fermarle).
- **Avviare, anteprima, revocare** come in 4.12. Solo voi avviate, modificate, confermate e revocate la vostra
  elaborazione.
- **Pianificazione:** **«Pianificazione»** sulla pagina dell’elaborazione la avvia regolarmente: ogni ora, ogni N ore,
  ogni giorno, nei giorni feriali o ogni settimana, con un orario. La vista mostra la pianificazione con il prossimo
  avvio; **«Rimuovi pianificazione»** nella stessa finestra la termina. Se l’elaborazione ha un’anteprima, secondo la
  pianificazione attende la vostra conferma, e ricevete un messaggio con un link; se il suo JSON indica
  `"schedule": { "preview": "skip" }`, prosegue senza conferma. Se il vostro account è disattivato o vi manca il
  diritto, non si avvia.
- **Sospesa:** Se il vostro account viene disattivato o eliminato o perdete il diritto mentre l’elaborazione lavora,
  questa si ferma e ne indica il motivo. Quando il vostro account è di nuovo attivo e avete il diritto, riprendetela
  sulla sua pagina con **«Riprendi»**, se non è scaduta. Le vostre elaborazioni e regole personali sono conservate finché
  il vostro account può essere ripristinato.
- **Copiare:** **«Copia»** crea una copia inattiva come vostra elaborazione personale, senza pianificazione né istanze.
- **Disattivare:** Chi gestisce le elaborazioni dell’app può **interrompere** e **disattivare** la vostra elaborazione,
  ma non modificarla né avviarla; ricevete allora un messaggio con il nome della persona. Un’elaborazione disattivata
  non si avvia nemmeno secondo la pianificazione; la sua pianificazione è sospesa. Riattivatela in «Modifica» con
  **«Attiva»** e riattivate la pianificazione nella finestra **«Pianificazione»**.

**Eseguire una volta, senza salvare:** Nell’editor di un’elaborazione o di un processo, **«Esegui una volta»** esegue ciò
che vi si trova in quel momento, anche non salvato. Vi serve nell’app il diritto **«Processi: automazioni personali»**;
«Processi: gestire» da solo non basta. La finestra mostra in frasi che cosa accade e che cosa non vale per l’esecuzione
unica (pianificazione, anteprima, limiti) e chiede i parametri.

- **Prova e approvazione:** **«Avvia la prova»** non modifica nulla. Poi l’esecuzione è *In attesa di approvazione*;
  **«Controllare e approvare»** la apre in una nuova scheda, l’editor resta aperto. Controllare, deselezionare risultati,
  fissare i limiti, approvare e revocare funzionano come descritto in [4.14](#414-elaborazioni-dellassistente), i processi
  come in [4.22](#422-processi-con-lassistente). Tutto avviene con i vostri diritti.
- **Se così non è possibile,** il pulsante manca. La finestra evidenzia allora la riga interessata e indica sotto il motivo
  e il rimedio, ad es. quando un messaggio va a un ruolo: qui messaggi e compiti vanno solo a voi.
- **Ritrovarla:** nella scheda **«Esecuzione unica»**. Lì potete anche in seguito **«Salva per me»** un’elaborazione
  ([4.15](#415-salvare-elaborazioni-e-richiederle-per-tutti)). Il campo di ricerca cerca nel nome, nella persona e nel
  messaggio.
- **Conservazione:** SAFT elimina le elaborazioni e i processi unici un anno dopo la loro fine, quelli mai approvati dopo 30
  giorni (valori predefiniti dell’amministrazione). I vostri dati restano modificati; l’esecuzione allora non si può più
  revocare. Salvate per voi ciò che vi serve più a lungo.

### 4.14 Elaborazioni dell’assistente

Nella finestra **Assistente · Dati** ([capitolo 3](#3-interfaccia-e-dashboard)) potete chiedere all’assistente di
modificare molti record in una volta, ad es. «Aumenta di 1 il livello di sollecito di tutte le fatture aperte scadute
da 30 giorni». Prepara allora un’**elaborazione** e ve la presenta come **proposta**. Finché non la approvate, nulla è
modificato.

- **Scheda nella chat:** La proposta appare come scheda con il suo stato (*In attesa di approvazione*, più tardi ad es. *In corso* o
  *Concluso*) e il link **«Esamina e approva»**, dopo l’approvazione **«Apri elaborazione»**. La scheda mostra sempre lo
  stato attuale, anche in una conversazione meno recente.
- **Esaminare:** La pagina della proposta spiega a parole cosa fa l’elaborazione (come «Cosa fa questa elaborazione»
  in [4.12](#412-avviare-elaborazioni)), il risultato di una **prova** con al massimo 20 risultati (senza errore, con
  errore e relativo motivo, record interessati; non è stato salvato nulla) e i **risultati**. Togliete la spunta ai
  risultati da non elaborare.
- **Approvare:** La sezione **«Approvazione»** contiene **«Modificare al massimo questo numero di record»**, proposto in
  base alla prova; raggiunto il numero, l’elaborazione si mette in pausa. Se l’elaborazione elimina record o modifica
  tutti i record che soddisfano una condizione, ciascuno di questi passi compare con una casella sotto **«Passi
  delicati, confermarli uno per uno»**; se ne manca una, SAFT rifiuta l’approvazione con un messaggio. **«Approva ed
  esegui»** avvia l’elaborazione in background. Lavora **a vostro nome**, con i vostri diritti e diritti sulle righe.
- **Scartare:** **«Scarta»** termina la proposta dopo una conferma; resta nell’elenco come *Rifiutato*. Se chiedete
  all’assistente una modifica nella stessa conversazione, la sua nuova proposta sostituisce la vecchia (*Sostituito*).
- **Scadenza:** Senza approvazione una proposta scade dopo **24 ore**; la pagina indica il momento («Senza approvazione
  la proposta scade il …»). Dopo, chiedete di nuovo all’assistente.
- **Scegliere un record:** Se intendete un record preciso, ad es. «le fatture aperte del cliente Müller», l’assistente
  mostra una **scheda di scelta** con fino a 20 record corrispondenti, letti con i vostri diritti. Cliccate su quello
  giusto; la scheda mostra poi «Scelto: …». Se i risultati sono di più, la scheda chiede di descrivere più
  precisamente quale intendete. L’assistente non viene a sapere quale record avete scelto, solo che avete scelto. Nella
  proposta il record figura sotto **«Parametri»** con la sua denominazione, e la selezione vi si restringe tramite un
  campo di collegamento (le fatture di *questo* cliente) o, se l’elaborazione riguarda proprio quel record
  («annulla questa fattura»), colpisce solo lui. All’approvazione SAFT verifica che possiate ancora vederlo.
  Potete scegliere solo sulla scheda con cui è terminata l’ultima risposta; una più vecchia mostra «Non scelto».
  Se ciò che serve all’elaborazione si trova nel record scelto (la persona di contatto a cui va una fattura, registrata
  presso l’allievo), l’elaborazione lo prende da lì; non lo scegliete una seconda volta.

**Durante e dopo l’elaborazione:** La pagina mostra avanzamento, contatori e protocollo come per ogni elaborazione
([4.12](#412-avviare-elaborazioni)). **«Metti in pausa»** ferma un’elaborazione in corso prima del risultato
successivo, **«Riprendi»** la continua, **«Interrompi»** la termina; ciò che è elaborato resta elaborato. La pausa
esiste per ogni elaborazione in corso, anche per quelle di 4.12. Nella conversazione potete chiedere all’assistente di
mettere in pausa l’elaborazione; riprendere, interrompere e revocare spetta a voi. «Origine» indica *Assistente*,
«Approvata» il momento dell’approvazione, e la **cronologia** di un record modificato «(assistente)».

**Passo dopo passo:** Dopo un’elaborazione conclusa l’assistente può proporre un passo successivo nella stessa
conversazione, ad es. «e ora una tassa di 5 franchi sulle fatture sollecitate». Anch’esso richiede la vostra
approvazione, possibile solo quando il precedente è terminato. Tutti i passi formano una **sequenza**: **«Revoca
elaborazione»** esiste solo sulla prima elaborazione della sequenza e revoca tutti i suoi passi insieme;
un’elaborazione successiva mostra invece **«Alla prima elaborazione della sequenza»**.

**Trovare le elaborazioni dell’assistente:** In **Automazione › Elaborazioni** ci sono le schede **«Elaborazioni»** e
**«Esecuzione unica»**. La seconda appare non appena esistono per voi elaborazioni eseguite una sola volta – dell’assistente
o con «Esegui una volta» ([4.13](#413-elaborazioni-personali)) – e indica con un numero quante attendono la vostra
approvazione (ad es. «1 in attesa di approvazione»). La colonna e il filtro **«Origine»** distinguono le due. L’elenco mostra allora solo
elaborazioni (filtro **«Tipo»**); senza il filtro mostra anche i processi ([4.22](#422-processi-con-lassistente)), con
la colonna «Tipo». Lì filtrate per app; un clic su una riga apre l’elaborazione, e **«Esecuzione unica»** sulla sua
pagina riporta all’elenco. Vedete la voce
di menu «Elaborazioni» anche se non potete avviare altre elaborazioni, purché abbiate elaborazioni dell’assistente
vostre.

Solo la persona a cui l’assistente ha proposto l’elaborazione può approvarla, scartarla, riprenderla e revocarla. Chi
gestisce le elaborazioni dell’app la vede e può metterla in pausa o interromperla; in caso di interruzione ricevete un
messaggio. Le proposte di un modello di IA possono contenere errori: verificate riepilogo, prova e risultati prima di
approvare.

### 4.15 Salvare elaborazioni e richiederle per tutti

Un’elaborazione dell’assistente vale una volta. Per riutilizzarla, salvatela come **elaborazione personale**
([4.13](#413-elaborazioni-personali)); per questo vi serve in più il diritto **«Processi: automazioni personali»**
nell’app. Un’elaborazione personale utile a tutti si può richiedere per tutti.

- **Salva per me:** Sulla pagina di una vostra elaborazione dell’assistente, prima o dopo l’approvazione, **«Salva per
  me»** apre un dialogo con **Nome**, **Descrizione**, **«Record scritti al massimo»** (predefinito è il limite di
  questa elaborazione; oltre, l’elaborazione salvata si ferma), **«Mostrare i risultati prima dell’esecuzione»** (dopo
  l’avvio l’elaborazione mostra prima i risultati; confermate o deselezionate) e **«Richiedere subito per tutti»**.
  **«Salva»** apre la nuova elaborazione personale in modifica. Viene eseguita senza l’assistente, con i vostri
  diritti; la avviate in **Automazione › Elaborazioni** o le date una pianificazione. Se la proposta aveva un record
  scelto, il dialogo di avvio lo chiede ogni volta.
- **Valori fissi come parametri:** Se l’elaborazione contiene valori fissi, ad es. uno stato, un importo o una data, il
  dialogo li elenca nella sezione **«Valori fissi come parametri»**, ciascuno con il punto in cui si trova (ad es.
  «Selezione: offen > 500» o «Valore: mahngebuehr = 20»). Attivate **«Come parametro»** e la finestra di avvio chiede
  il valore a ogni avvio; gli date un’**Etichetta** e un **Valore predefinito** (una formula senza campi, ad es.
  `today()`, `add_days(today(), -30)`, `500` o `'aperto'`), che la finestra di avvio precompila e che una
  pianificazione usa. Una data fissa è già attivata e SAFT la converte in una distanza dal giorno dell’elaborazione:
  se l’elaborazione era del 9 dicembre e la data è il 9 novembre, il valore predefinito è `add_days(today(), -30)`.
  Ciò che non attivate resta fisso. Un record scelto resta senza valore predefinito; l’elaborazione lo chiede a ogni
  avvio e per questo non parte secondo una pianificazione.
- **Origine:** La pagina dell’elaborazione dell’assistente indica poi **«Salvata come»** con un link all’elaborazione
  personale; questa nomina l’elaborazione dell’assistente nella sezione **«Origine e richiesta»** sotto **«Nata da»**.
  Di una sequenza viene salvato solo il passo in questione. Una proposta sostituita non si può salvare; salvate quella
  più recente.
- **Richiedere per tutti:** Sulla pagina di una vostra elaborazione personale scegliete **«Richiedere per tutti»**, se
  volete con una **«Nota per la gestione»**, e **«Fare la richiesta»**. Viene richiesta la versione valida; se
  modificate l’elaborazione in seguito, la richiesta non ne è toccata. Chi gestisce le elaborazioni dell’app ne viene
  informato nella campanella. Per ogni elaborazione è aperta al massimo una richiesta; l’elenco mostra allora
  «Richiesta aperta» accanto all’elaborazione. Con **«Ritirare la richiesta»** la ritirate finché nessuno ha deciso.
- **Stato della richiesta:** La sezione **«Origine e richiesta»** mostra lo stato (*Aperta*, *Accolta*, *Respinta*,
  *Ritirata*), quando è stata richiesta quale versione, la vostra nota e chi ha deciso quando.
- **Decisione:** Se la richiesta viene **accolta**, la gestione crea una copia come **elaborazione per tutti**, vi
  completa l’effetto e la approva; la sezione la collega sotto **«Elaborazione per tutti»**. Se viene **respinta**, il
  **motivo** figura nella sezione. In entrambi i casi ricevete un messaggio nella campanella. La vostra elaborazione
  personale resta com’è in ogni caso.

### 4.16 Costruire e modificare elaborazioni con l’assistente

Sulle pagine di un’elaborazione – **Crea**, **Nuova elaborazione personale** e **Modifica** – il pulsante
**«Assistente»** apre un pannello a destra del modulo. Lì descrive con parole sue cosa deve fare l’elaborazione o cosa
deve cambiare, ad es. «Aumentare di uno il livello di sollecito di tutte le fatture aperte più vecchie di 30 giorni» o
«Segnalami anche il primo sollecito». Le servono nell’app il diritto **«Assistente IA: Automazione»** e il diritto
della pagina («Processi: gestire» per le elaborazioni per tutti, «Processi: automazioni personali» per quelle
personali). A differenza dell’Assistente · Dati ([4.14](#414-elaborazioni-dellassistente)), qui non si esegue nulla:
l’assistente scrive la definizione, lei la applica al modulo e la salva lì.

- **Costruire e modificare:** L’assistente lavora sull’elaborazione così com’è ora nell’editor, comprese le sue
  modifiche manuali. In un’elaborazione esistente cambia solo ciò che lei chiede; anteprima, parametri e decisioni
  restano. Mentre lavora, il pannello mostra «L’assistente sta lavorando all’elaborazione …».
- **Spiegare:** Chieda all’assistente di spiegare l’elaborazione («Spiegami questa elaborazione»): descrive a parole
  quali record l’elaborazione seleziona e cosa fa con ciascuno, e non modifica nulla.
- **Sotto la risposta:** **«Verifica»** (senza errori o con quanti), **«Riguarda ora … record»** (contati con i suoi
  diritti; manca se l’elaborazione ha parametri), il risultato di una **prova** sui primi risultati (nulla viene salvato)
  e il **riepilogo** in frasi. Solo lei vede queste cifre; l’assistente non riceve né conteggi né valori.
- **Applicare:** **«Applica»** inserisce l’elaborazione nell’editor. Durante la creazione l’assistente compila i campi
  nome e descrizione se sono vuoti. Per un’elaborazione per tutti SAFT inserisce l’effetto dedotto dai passi; per una
  personale il limite resta. **«Annulla»** ripristina l’editor com’era prima dell’applicazione. Nulla viene salvato
  prima di **«Crea»** o **«Salva»**; un’elaborazione per tutti ha poi bisogno dell’approvazione, come sempre.
- **Record precisi e valori variabili:** Invece di un record o di una data fissi, l’assistente imposta un
  **parametro** che la finestra di avvio chiede, ad es. il semestre o una data di riferimento con il valore predefinito
  «30 giorni fa». Qui non c’è una scheda di selezione come con l’Assistente · Dati. Se un parametro non ha valore
  predefinito, non c’è prova; arriva con l’avvio.
- **Conversazione:** In modifica la conversazione resta legata all’elaborazione, anche dopo il ricaricamento; una
  conversazione iniziata durante la creazione passa alla nuova elaborazione con «Crea». **«Ricominciare»** inizia una
  nuova conversazione. Se durante la creazione cambia app, ricominci anche lei.

Le proposte di un modello di IA possono contenere errori: verifichi l’elaborazione applicata prima di salvarla.

### 4.17 Regole al salvataggio

L’amministrazione della vostra app può definire **regole** che controllano o completano i record al salvataggio – per
esempio «Un corso pieno non accetta più iscrizioni attive» o «La data d’iscrizione è oggi se resta vuota». Una regola
si nota solo quando interviene:

- **Rifiuto:** invece di salvare, SAFT mostra un messaggio con il nome della regola tra parentesi, p. es. «Il corso
  Chitarra è pieno. Usare la lista d’attesa. (regola «Corso pieno»)». In tal caso **nulla** viene salvato; i dati
  inseriti restano nel modulo. Modificate quanto indicato dal messaggio e salvate di nuovo. Una regola può anche
  impedire un’eliminazione.
- **Completamento:** una regola può impostare campi da sé. Dopo il salvataggio vedete il valore impostato, per esempio
  la data di oggi.
- **Campo obbligatorio senza asterisco:** se una regola imposta da sé un campo obbligatorio alla creazione, il modulo
  non mostra l’asterisco; accanto al campo compare invece «Impostato dalla regola «…» al salvataggio». Potete lasciarlo
  vuoto. Se resta vuoto anche dopo la regola, SAFT rifiuta il salvataggio con un messaggio, e lo compilate voi.

Le regole valgono per tutte le vie di salvataggio, anche per importazione e modifica multipla. Se compare un messaggio
che non riuscite a capire, rivolgetevi all’amministrazione dell’app; ritrova la regola dal suo nome.

Una regola può anche, **dopo il salvataggio**, modificare o creare altri record e inviare notifiche, p. es. le
posizioni di una fattura annullata. Ciò avviene insieme al vostro salvataggio: se fallisce, nemmeno la vostra modifica
viene salvata. La **cronologia** del record modificato mostra allora il vostro nome con l’aggiunta **«(dalla regola
«Nome»)»**. Se annullate una modifica collettiva, SAFT include anche le modifiche fatte da regole; una notifica già
inviata resta.

### 4.18 Pulsanti delle regole

Alcune regole non vengono eseguite al salvataggio, ma con un clic: nel menu di una riga o, dopo aver selezionato delle
righe, sopra la tabella c’è allora un pulsante con il nome della regola, p. es. **«Crea conferma»**. Lo vedete se il
vostro ruolo ha il diritto «Esegui regola: …».

1. Cliccate sul pulsante. Una finestra dice a parole che cosa fa la regola e per quanti record.
2. Cliccate su **Sì**. SAFT comunica poi per quanti record la regola è stata eseguita e quanti sono stati saltati perché la
   loro condizione preliminare non era soddisfatta (p. es. «solo iscrizioni confermate»).

Un clic vale per intero o per niente: se la regola fallisce per un record, non viene salvato nulla per nessuno, e il
messaggio nomina la regola. Ciò che la regola ha modificato compare nella cronologia con «(dalla regola «Nome»)».

Se la regola non è stata eseguita per **nessuno** dei record scelti, al posto del messaggio di riuscita compare un
avviso giallo «Regola … non eseguita» con il motivo, ad esempio «Solo per le fatture inviate con un importo aperto.»
In tal caso non viene salvato nulla.

### 4.19 Regole personali

Con una **regola personale** vi fate avvisare quando qualcun altro crea o modifica un record, p. es. «Avvisami quando
un’iscrizione viene confermata». Vi serve a questo scopo nell’app il diritto *Processi: automazioni personali*; vedete
allora il menu **Automazione › Regole**.

1. Cliccate su **«Regola personale …»**.
2. In **Se** scegliete la tabella e l’evento (creato, modificato); con «modificato», se volete, i campi la cui modifica
   conta.
3. In **E** inserite la condizione, p. es. `stato = 'confermato'`, oppure lasciatela vuota.
4. In **Allora: messaggio a me** ci sono titolo e testo del messaggio; `{{nome}}` inserisce il valore di un campo.
5. Salvate. La regola vale subito, non serve un’approvazione.

Il messaggio compare nella campanella con un link al record. **Non vengono segnalati** le vostre modifiche e i record
che non potete vedere. Se cambiano molti record in una volta, p. es. durante un’importazione, ricevete cinque messaggi
singoli e poi un messaggio riassuntivo. Una regola personale non modifica mai dati. Con l’interruttore **Attivo** la
disattivate; anche l’amministrazione dell’app può disattivarla. Per promemoria in base a una data («una settimana prima
dell’appuntamento») è adatta un’elaborazione personale con pianificazione, non una regola, perché una regola agisce
solo al salvataggio.

### 4.20 Avviare processi

Un **processo** è una sequenza che può attendere: fa qualcosa, attende un momento preciso e poi prosegue da sola. Un
esempio è **«Rechnung nachfassen»** (sollecitare una fattura) della scuola di musica: il processo attende fino ad
alcuni giorni dopo la scadenza di una fattura e avvisa l’amministrazione se a quel punto un importo è ancora aperto. I
processi sono predisposti dall’amministrazione (Guida dell’amministratore, capitolo 19); li avviate sotto
**Automazione › Processi**. Lì vedete i processi che potete avviare.

1. **Avviare:** **«Avvia»** nella riga del processo apre la finestra di dialogo. In alto c’è **«Cosa fa questo
   processo»** in frasi; sotto compilate i **parametri**, p. es. la fattura e il numero di giorni. Lo stesso processo
   può essere in corso più volte contemporaneamente, ad esempio una volta per fattura; «Avvia» non è quindi mai
   bloccato.
2. **Attendere:** La pagina dell’istanza mostra lo stato **«In attesa»** e la riga **«In attesa fino al … Poi
   l’istanza prosegue da sola.»** Potete lasciare la pagina. Trascorso il tempo, il processo prosegue entro pochi
   minuti.
3. **Risultato:** Il protocollo nella pagina dell’istanza mostra ogni passaggio, compreso il punto di attesa e il ramo
   preso da una condizione. Se un passaggio non riesce dopo un tempo di attesa, ricevete una notifica nella campanella
   con un link all’istanza. Se avete lasciato la pagina, la campanella segnala, con il nome del processo, che è
   terminato, che non è riuscito o che è sospeso. Finché si trova a un punto di attesa non segnala nulla: non è ancora
   terminato; un compito per voi si annuncia da sé. Se alla fine il processo vi invia lui stesso un messaggio (ad
   esempio «Promemoria: …»), l’avviso «è terminato» non compare.

**«Interrompi»** termina l’istanza; ciò che ha fatto finora rimane. I processi non hanno un’anteprima come le
elaborazioni. Dopo un tempo di attesa il processo non agisce più a vostro nome, ma con i diritti
che l’amministrazione ha approvato per esso; la cronologia dei record non indica allora alcuna persona.

**Ripetere il passo e revocare:** Se un processo che avete avviato è fallito per un errore in un passo, la pagina
dell’istanza mostra **«Ripeti passo»**. Risolta la causa (ad esempio un valore mancante nel record), la parte fallita
viene eseguita di nuovo; ciò che aveva scritto al primo tentativo non era stato salvato. Il pulsante non è offerto
quando il processo si è concluso da solo con un messaggio. Dopo la fine, **«Revoca processo»** ripristina i vecchi
valori come per un’elaborazione (sezione 4.12), compreso ciò che hanno modificato i sottoprocessi; messaggi,
documenti, numeri assegnati e compiti restano. Per i processi che si avviano da soli, ripete e revoca
l’amministrazione.

**Processi che si avviano da soli:** alcuni processi vengono eseguiti **per un record** e si avviano senza che
facciate nulla: al salvataggio (nella scuola di musica **«Zahlung überwachen»**, non appena una fattura passa a
«Inviata») oppure tramite il pulsante di una regola (sezione 4.18). Questi processi non hanno «Avvia». La loro istanza
indica **«In attesa di un record»**, e la pagina dice di quale: **«In attesa di Fatture: R-2026-014, al più tardi fino
al …»**. Non appena il record soddisfa la condizione (qui: più nulla di aperto) o la scadenza è raggiunta, il processo
prosegue da solo. Lo stesso processo viene eseguito una sola volta per record; se il record viene eliminato,
l’istanza termina come annullata. Alcuni di questi processi si avviano anche
personalmente sul record, con **«Avvia workflow»** ([4.23](#423-workflow-su-un-record)).

**Processi con sottoprocessi:** un processo può avviare altri processi. Nella scuola di musica **«Offene Rechnungen
überwachen»** (sorvegliare le fatture aperte) avvia il processo «Zahlung überwachen» per ogni fattura inviata con un
importo aperto; salta le fatture già sorvegliate. Se una fattura è già scaduta da più di dieci giorni, il promemoria
arriva subito, a ogni avvio. La sua pagina mostra poi **«Per risultato: … elaborati · … con errori»** e sotto
**«Sottoprocessi»** le istanze avviate; la loro pagina indica sotto **«Chiamato da»** il processo che le ha avviate.
Se un processo attende un sottoprocesso, mostra **«Attende il sottoprocesso»** con un link **«Apri il sottoprocesso»**
e prosegue appena questo termina. Se lo interrompete, viene interrotto anche il sottoprocesso che attende.
L’amministrazione può anche avviare alcuni processi a orari fissi (pianificazione).

**Processi con compiti:** un processo può attendere voi o i vostri colleghi, per esempio un’approvazione. Nella scuola
di musica **«Zahlungsaufschub»** (dilazione di pagamento) chiede prima a voi il motivo e il numero di giorni e poi
sottopone la richiesta al ruolo «Schulleitung» (direzione) per l’approvazione. L’istanza mostra **«In attesa di un compito»**, e la
pagina nomina il compito con un link **«Apri il compito»**. Come svolgere un compito è spiegato nella sezione
seguente.

### 4.21 I miei compiti

**I miei compiti** (nel menu subito dopo la dashboard) elenca i compiti assegnati a voi o a uno dei vostri ruoli, da
tutte le app a cui avete accesso. I compiti nascono nei processi (approvare, compilare) e da regole ed esecuzioni che vi
affidano qualcosa da fare. La campanella annuncia un nuovo compito con **«Nuovo compito»**; il widget **«I miei
compiti»** della dashboard mostra quelli aperti, la scadenza più vicina per prima, e nell’intestazione il loro numero.

- **Elenco:** compito, app, record (con link se potete vederlo), scadenza (in rosso se superata), stato e a chi è
  assegnato. Il filtro mostra i compiti aperti o svolti; vedete i compiti svolti se li avete svolti voi.
- **Pagina di un compito:** un clic la apre con descrizione, record e processo. Se riguarda un record preciso, questo
  compare come link subito sotto la descrizione e si apre in una nuova scheda; il compito resta aperto, e lo svolgete
  dopo. A seconda del tipo:
  - **Approvazione:** **«Approva»** o **«Respingi»**, ciascuno con un’osservazione.
  - **Inserimento:** **«Compila»** apre i campi di cui il processo ha bisogno (p. es. motivo e numero di giorni);
    **«Invia»** li trasmette.
  - **Da fare:** **«Svolto»** quando avete eseguito il compito.
  - **Presa visione:** **«Preso visione»** con un’osservazione; un compito di questo tipo non si può respingere.
- **Chi svolge:** se un compito va a un ruolo, lo vedono tutti coloro che hanno quel ruolo; chi lo svolge per primo lo
  svolge per tutti. Il processo prosegue subito. Nella cronologia dei record comparite come persona che l’ha
  avviato; il processo lavora però con i diritti che l’amministrazione gli ha approvato.
- **Scadenza:** raggiunta la scadenza, la campanella ve lo ricorda una volta con **«Scadenza raggiunta»**; il compito
  resta aperto, a meno che il processo preveda altro per questo caso (allora è «Scaduto»).
- **Non più aperto:** se il processo viene annullato, il compito è «Annullato». Un compito per un record che non
  potete vedere non vi compare.

### 4.22 Processi con l’assistente

Se la vostra richiesta riguarda **più tardi**, l’assistente costruisce un **processo** invece di un’elaborazione, ad es.
«Ricordami questa fattura fra due settimane e chiedimi allora se sollecitare», «Avvisami appena la fattura è pagata; se
fra tre settimane è ancora aperta, creami un compito». Se intendete un record preciso, sceglietelo prima sulla scheda di
scelta ([4.14](#414-elaborazioni-dellassistente)). Come per un’elaborazione, nulla cambia prima della vostra
approvazione.

- **Che cosa può fare un tale processo:** attendere (per un certo tempo, fino a una data o finché un record soddisfa
  una condizione, con un termine), chiedervi (sì/no o inserimento, in **I miei compiti**, [4.21](#421-i-miei-compiti)),
  crearvi un compito, inviarvi una notifica, modificare record e avviare un processo che potete avviare voi stessi.
  Notifiche e compiti vanno solo a voi.
- **Esaminare:** La pagina mostra che cosa fa il processo e una **prova** fino al primo punto di attesa («La prova è
  arrivata fino al primo punto di attesa …»); non è stato salvato nulla.
- **Approvare:** Nella sezione «Approvazione» scegliete **«In esecuzione fino al»**, preimpostato a 30 giorni da oggi,
  al massimo 30 giorni. Se il processo in seguito elimina record o modifica tutti quelli che una condizione individua,
  ve lo chiede di nuovo prima; senza questa domanda SAFT non accetta la proposta. **«Approva ed esegui»** lo avvia.
- **Durante l’esecuzione:** Anche dopo ogni attesa il processo agisce **a nome vostro**, con i vostri diritti in quel
  momento. La pagina indica che cosa attende e **«In esecuzione al più tardi fino al …»**. Con **«Prolunga la
  durata»** fissate una nuova fine, di nuovo al massimo 30 giorni da oggi.
- **Sospeso:** Se la durata è scaduta, il vostro account è disattivato o vi manca il diritto *Assistente IA: lavorare con i dati*, SAFT
  trattiene il processo (**«Sospeso: durata o diritto»**) e lo segnala a voi e alla gestione dell’app nella campanella.
  Con **«Prosegui»** scegliete una nuova fine e il processo continua; se manca un diritto, dovete prima riottenerlo.
  **«Interrompi»** è sempre possibile.
- **Trovare:** in **Automazione › Processi** nella scheda **«Esecuzione unica»** (filtro «Tipo» su «Processo»), e
  tramite la scheda nella chat (**«Apri processo»**). Chiedete lo stato all’assistente nella stessa conversazione
  («Che cosa attende il mio processo?»).

**E-mail, report, file e lavori:** Le elaborazioni e i processi dell’assistente possono agire anche oltre i record,
ad es. «Mandami il report delle fatture aperte come file» oppure «Se fra 14 giorni la fattura è ancora aperta,
chiedimelo e poi manda un sollecito alla persona di contatto».

- **Che cosa ne fa parte:** e-mail a voi, a persone di un campo o all’indirizzo di un campo (ad es. l’indirizzo e-mail
  della persona di contatto); documenti con invio; un report come file, in allegato a voi o a un record; allegare file
  ai record o toglierli; esportazioni, importazioni e lavori che si limitano a leggere; creare, modificare o eliminare i
  vostri report (non condivisi, senza voce di menu). L’assistente non digita mai da sé un indirizzo, non invia nulla a
  ruoli, e gli allegati vanno solo a voi.
- **Visualizzare:** La prova non invia nulla, non avvia lavori e non conserva file. Mostra a quanti indirizzi
  andrebbero e-mail («Non è stato inviato nulla.») e quali file si creerebbero, con il numero di righe. Ogni invio è un
  **passo delicato** con oggetto e destinatari; lo confermate con la casella.
- **Approvare:** Se la proposta invia qualcosa, la sezione «Approvazione» mostra **«Inviare al massimo questo numero
  di e-mail»** con **0**. Senza la vostra indicazione non esce nulla: impostate il numero ad almeno 1, altrimenti SAFT
  non accetta l’approvazione. Raggiunto il numero, l’elaborazione o il processo si ferma. Per approvare vi servono i
  diritti per l’invio (*E-mail: inviare*, *Documenti: inviare*), l’esportazione, l’importazione o il lavoro.
- **Più tardi manca un diritto:** Se dopo un’attesa vi manca il diritto per un passo, ad es. *E-mail: inviare*, SAFT
  trattiene il processo (**«Sospeso: durata o diritto»**); la pagina indica il passo. Appena avete di nuovo il
  diritto, **«Prosegui»** riprende esattamente lì.
- **Annullare:** Le e-mail inviate, le esportazioni create e i lavori avviati restano; la domanda li indica.

Un processo dell’assistente non si può «salvare per me»; è possibile solo per le elaborazioni
([4.15](#415-salvare-elaborazioni-e-richiederle-per-tutti)). Le proposte di un modello di IA possono contenere errori:
verificate il riepilogo e la prova prima di approvare.

### 4.23 Workflow su un record

Alcune procedure iniziano da un record preciso: far approvare una fattura, ottenere un’informazione su un allievo. Se
l’amministrazione ha configurato un processo di questo tipo (Guida dell’amministratore, capitolo 19, «Avvio manuale da
un record»), lo avviate direttamente nell’elenco dei dati.

1. **Avviare:** nella riga del record l’icona **«Workflow»** (o il pulsante in fondo ai dettagli), poi **«Avvia workflow»**
   nel dialogo. Così vedete prima se c’è già qualcosa in corso. Compaiono poi **«Cosa fa questo processo»** e i dati di cui il processo ha bisogno; se ce ne sono diversi, scegliete prima in **«Workflow»**.
   - **Persona:** la scelta con ricerca offre solo le persone attive dell’app che possono vedere questo record. Così non
     nasce un compito che nessuno può aprire.
   - **Elenco di scelta:** dove il processo prevede valori fissi (per esempio «alta» o «normale»), ne scegliete uno.

   **«Avvia»** crea l’istanza; la persona scelta trova il suo compito in **I miei compiti** ([4.21](#421-i-miei-compiti)).
2. **Più record:** selezionate le righe e scegliete **«Avvia workflow»** in alto. Il dialogo indica il numero (al
   massimo 50 alla volta); si crea un’istanza per record. Dove lo stesso workflow è già in corso o un record non vi è
   visibile, SAFT lo salta e lo dice nel messaggio.
3. **A che punto è?** Lo stesso dialogo **«Workflow»** è la panoramica del record; dopo l’avvio il nuovo workflow vi compare
   subito:
   - **In corso:** workflow, stato con «da …», **Responsabile** (persona o ruolo) con **«Apri attività»** se potete
     vedere il compito, e chi l’ha avviato e quando.
   - **Conclusi:** gli ultimi dieci con il loro **Esito**, per un’approvazione «approvato» o «respinto» con
     l’osservazione.

   Senza il diritto di avviare, il dialogo mostra solo questo stato.
4. **Ritirare:** se avete avviato voi il workflow, la sua riga mostra **«Ritira»**. Dopo la conferma viene annullato; i
   compiti aperti decadono, ciò che è già avvenuto resta.

Chi vede il record vede la sezione «Workflow»; il nome di un workflow come link all’istanza solo chi può vederla. Potete
avviare solo i workflow per cui avete il diritto.

**Workflow frequenti:** spesso l’amministrazione ha attivato uno dei modelli forniti. Che cosa indicate all’avvio e che
cosa ricevete dopo:

- **Chiedere un’approvazione:** persona responsabile (se richiesta), scadenza e osservazione. La persona riceve «Si
  prega di approvare: …»; nella campanella vi viene comunicato «Approvato: …» o «Respinto: …» con la sua osservazione.
- **Chiedere un’informazione:** persona responsabile (se richiesta), la vostra domanda e scadenza. La risposta arriva
  nella campanella come «Informazione ricevuta: …».
- **Ricordamelo:** data e osservazione. In quel giorno la campanella vi ricorda il record con «Promemoria: …».
- **Presa visione:** un’osservazione. Il ruolo conferma con «Preso visione»; ne siete informati con la sua
  osservazione.

### 4.24 La pagina «Automazione»

In **Automazione › Panoramica** vede su una pagina tutte le elaborazioni e i processi dell’app corrente che può
avviare. La pagina segue l’app scelta in alto; senza app scelta chiede di sceglierne una.

1. **Scheda «Avviare»:** In alto compare **«Mi riguarda»** quando qualcosa la attende: compiti aperti (link a **I miei
   compiti**, [4.21](#421-i-miei-compiti)) e anteprime delle sue elaborazioni non ancora confermate, con la data di
   scadenza.
2. **Riquadri per gruppo:** Sotto si trovano i riquadri, ordinati secondo i gruppi creati dall’amministrazione (ad es.
   «Fatturazione»); ciò che non appartiene a nessun gruppo sta sotto **«Altri»**, le sue elaborazioni personali sotto
   **«Le mie automazioni»**. Un riquadro mostra nome, tipo (elaborazione o processo), descrizione, l’ultima esecuzione
   con il risultato (o «Mai eseguita»), la prossima scadenza e, per i processi, quanti sono in corso e in attesa.
3. **Pulsante del riquadro:** dipende dallo stato.
   - **«Avvia»** apre la stessa finestra della lista ([4.12](#412-avviare-elaborazioni),
     [4.20](#420-avviare-processi)).
   - **«Apri anteprima»**: un’anteprima di questa elaborazione la attende.
   - **«In corso»**: l’elaborazione è in corso; il pulsante la apre.
   - **«Alla tabella»**: il processo si avvia su un record ([4.23](#423-workflow-su-un-record)).
   - Inoltre i link **«Istanze»** (processi) o **«Ultima elaborazione»**.
4. **Scheda «Da gestire»:** la vede solo chi gestisce o monitora elaborazioni e processi. Mostra ciò che richiede
   attenzione: fallimenti degli ultimi 7 giorni, istanze sospese, approvazioni non valide, richieste aperte e regole
   con errori, al massimo cinque voci ciascuno. **«Mostra tutto»** apre la lista filtrata **Automazione ›
   Monitoraggio**, dove si interviene.

La scheda **«Automazione»** del dashboard mostra gli stessi riquadri, con il link **«Mostra tutto»** a questa pagina.

Chi gestisce o monitora elaborazioni e processi o può visualizzare i ruoli trova in alto a destra il pulsante **«Chi
può cosa»**: una tabella che indica quale ruolo dell’app può avviare quale elaborazione o processo (direttamente o
tramite il gruppo) e dove è responsabile di compiti. È solo in lettura. Se potete avviare qualcosa voi stessi lo
mostrano i riquadri: vedete un riquadro se il vostro ruolo può avviare l’elaborazione o il processo oppure l’intero
gruppo.

---

## Allegato A – Tipi di campo

| Tipo | Esempio | Particolarità |
|---|---|---|
| Testo (una riga) | Ditta, numero d’articolo | lunghezza massima impostabile; controllo facoltativo di e-mail o URL |
| Testo (più righe) | Osservazione | |
| URL (link) | Cartella del progetto, sito web | indirizzo web completo con `https://` o `http://`, controllato al salvataggio; appare come link che si apre in una nuova scheda, a richiesta con un testo fisso (ad es. «Aprire la cartella»). Gli elenchi abbreviano gli indirizzi lunghi, quello intero si trova nel suggerimento e nei dettagli. Ricerca, filtri, ordinamento ed esportazione usano l’indirizzo, non il testo del link |
| Numero intero | Giacenza, anno | minimo/massimo; disattivare **«Con separatore delle migliaia»** per anni e numeri identificativi («2024» invece di «2’024») – vale per tabelle, dettagli, report ed esportazione. Disattivato automaticamente all’importazione e per le colonne MySQL di tipo `YEAR` con anni |
| Numero decimale | Prezzo | cifre totali e decimali; minimo/massimo |
| Sì/No | Attivo | |
| Data | Data d’ordine | |
| Data e ora | Momento | |
| Elenco di selezione | Stato, paese | valori fissi con etichetta visualizzata |
| Collegamento | Cliente di un ordine | tabella di destinazione e campo visualizzato; base per dettagli e anteprima |
| Utente | Responsabile, docente | una persona della gestione utenti. Scelta con ricerca (nome, e-mail) fra gli utenti attivi con un ruolo nell’app, più voi stessi; opzionalmente precompilato con chi crea il record. Viene mostrato il nome, un utente eliminato come «utente eliminato (#5)»; ricerca per nome, non ordinabile, filtro con «(io)». importazione tramite e-mail o nome, nelle analisi come *Creato da*, nei documenti con nome o e-mail |
| File | Contratto, foto del prodotto | immagini, PDF, documenti Office, testo/CSV o file qualsiasi; dimensione massima e numero per campo; anteprima nell’elenco e nei dettagli. Non nell’importazione; l’esportazione contiene solo i nomi dei file (vedi [4.2](#42-visualizzare-creare-modificare-ed-eliminare-record)) |
| Calcolato | Importo = quantità × prezzo unitario | risultato come numero intero o decimale, formula; calcolato al salvataggio, non inserito (vedere [Campi calcolati](ADMIN_GUIDE.it.md#campi-calcolati)) |
| Intervallo di numerazione | Numero di fattura R-2026-0042 | modello con anno, mese e numero progressivo, a richiesta con un contatore proprio per tipo di documento (p. es. V-2026-001 per le entrate, E-2026-001 per le uscite); assegnato alla creazione (o solo quando una condizione è vera, p. es. stato *Inviata*; fino ad allora il modulo mostra «assegnato se …»), univoco e poi non modificabile (vedere [Intervalli di numerazione](ADMIN_GUIDE.it.md#intervalli-di-numerazione)) |

---

## Allegato B – Glossario

| Concetto | Spiegazione |
|---|---|
| **App** | applicazione specialistica, ad es. «Negozio» o «Magazzino»: tabelle, menu, report e ruoli che vanno insieme; si cambia con il selettore in alto |
| **Single sign-on (SSO)** | Accesso tramite un account aziendale centrale invece di una password propria |
| **Provider di identità (IdP)** | Il servizio che esegue l’accesso con il single sign-on, ad es. Microsoft Entra ID |
| **Entra ID** | Il servizio di identità di Microsoft (in precedenza Azure Active Directory) |
| **SAML** | Uno standard diffuso per il single sign-on |
| **Master-detail** | Presentazione di un record (master) con i record a esso associati (dettagli) |
| **Eliminazione logica (soft delete)** | «Eliminare» come contrassegno; il record resta ripristinabile |
| **Audit / registro modifiche** | Registrazione completa di tutte le modifiche |
| **Lingua predefinita** | Tedesco; vale se né l’account né il browser stabiliscono una lingua offerta, e come sostituto per le traduzioni mancanti |
| **CSV** | File di testo con valori separati da un separatore; leggibile da Excel e da altri programmi |
