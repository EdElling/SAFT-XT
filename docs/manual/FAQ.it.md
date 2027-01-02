# SAFT XT – Domande frequenti

[Deutsch](FAQ.de.md) · [English](FAQ.md) · [Français](FAQ.fr.md) · **Italiano**

**Stato:** versione 0.1 · **Destinatari:** tutti

**Altre guide:** [Guida utente](USER_GUIDE.it.md) · [Guida all’amministrazione](ADMIN_GUIDE.it.md) · [Amministrazione di sistema](SYSADMIN_GUIDE.md)

---

## Indice

- [Accesso e sessione](#accesso-e-sessione)
   - [Ho usato «Hai smarrito la password?», ma non ho ricevuto alcuna e-mail.](#ho-usato-hai-smarrito-la-password-ma-non-ho-ricevuto-alcuna-e-mail)
   - [Ho perso il telefono con l’app di autenticazione.](#ho-perso-il-telefono-con-lapp-di-autenticazione)
   - [Perché sono stato disconnesso?](#perché-sono-stato-disconnesso)
- [Lingua](#lingua)
   - [In quale lingua compare l’applicazione?](#in-quale-lingua-compare-lapplicazione)
   - [Ho scelto l’italiano, ma una voce di menu o una tabella resta in tedesco.](#ho-scelto-litaliano-ma-una-voce-di-menu-o-una-tabella-resta-in-tedesco)
- [Menu, app e autorizzazioni](#menu-app-e-autorizzazioni)
   - [Non vedo una tabella nel menu.](#non-vedo-una-tabella-nel-menu)
   - [Non vedo il pulsante «Esporta».](#non-vedo-il-pulsante-esporta)
   - [In una tabella mancano «Nuovo record» e «Modifica».](#in-una-tabella-mancano-nuovo-record-e-modifica)
   - [Un’app è scomparsa dal selettore.](#unapp-è-scomparsa-dal-selettore)
   - [Non vedo l’assistente dati.](#non-vedo-lassistente-dati)
   - [L’assistente ha posto una domanda. Come confermo?](#lassistente-ha-posto-una-domanda-come-confermo)
   - [L’aggiornamento di un’app segnala che un campo esiste già.](#laggiornamento-di-unapp-segnala-che-un-campo-esiste-già)
   - [Dov’è finito «Progettare con l’IA»?](#dovè-finito-progettare-con-lia)
   - [L’assistente di «Progettare l’app» non modifica un campo esistente.](#lassistente-di-progettare-lapp-non-modifica-un-campo-esistente)
   - [Il nuovo ruolo non ha membri, il nuovo modello è inattivo.](#il-nuovo-ruolo-non-ha-membri-il-nuovo-modello-è-inattivo)
   - [Il processo del passo Automazione non si avvia.](#il-processo-del-passo-automazione-non-si-avvia)
   - [L’assistente dei report non conosce il concetto funzionale.](#lassistente-dei-report-non-conosce-il-concetto-funzionale)
   - [Non riesco a spuntare nessuna tabella nei dati di test.](#non-riesco-a-spuntare-nessuna-tabella-nei-dati-di-test)
- [Record ed elenchi](#record-ed-elenchi)
   - [Sotto un ordine non compaiono righe.](#sotto-un-ordine-non-compaiono-righe)
   - [Non riesco a eliminare un record.](#non-riesco-a-eliminare-un-record)
   - [Come posso inviare a qualcuno una vista precisa?](#come-posso-inviare-a-qualcuno-una-vista-precisa)
   - [In un elenco mancano le caselle di spunta per selezionare.](#in-un-elenco-mancano-le-caselle-di-spunta-per-selezionare)
   - [Quando e da chi è stato creato un record?](#quando-e-da-chi-è-stato-creato-un-record)
   - [Perché restano ferme meno colonne di quante ne ho bloccate?](#perché-restano-ferme-meno-colonne-di-quante-ne-ho-bloccate)
   - [Come annullo una singola modifica?](#come-annullo-una-singola-modifica)
   - [Nella cronologia di un report mancano dei record.](#nella-cronologia-di-un-report-mancano-dei-record)
   - [Come mostro i valori di una tabella figlia in una colonna per record?](#come-mostro-i-valori-di-una-tabella-figlia-in-una-colonna-per-record)
- [Campi e file](#campi-e-file)
   - [Non riesco a cambiare il tipo di una colonna.](#non-riesco-a-cambiare-il-tipo-di-una-colonna)
   - [Un percorso di cartella o un indirizzo viene rifiutato.](#un-percorso-di-cartella-o-un-indirizzo-viene-rifiutato)
   - [Un file non si riesce a caricare.](#un-file-non-si-riesce-a-caricare)
   - [In un collegamento manca una tabella nella scelta.](#in-un-collegamento-manca-una-tabella-nella-scelta)
   - [Non riesco a rimuovere un documento da un campo file.](#non-riesco-a-rimuovere-un-documento-da-un-campo-file)
- [Formule e filtri](#formule-e-filtri)
   - [Come trovo i record in cui un campo è vuoto?](#come-trovo-i-record-in-cui-un-campo-è-vuoto)
   - [Come mostro i record con una scadenza superata?](#come-mostro-i-record-con-una-scadenza-superata)
   - [Come calcolo la durata dalla prima all’ultima lezione?](#come-calcolo-la-durata-dalla-prima-allultima-lezione)
   - [Come mostro in un corso la tariffa del suo tipo di corso?](#come-mostro-in-un-corso-la-tariffa-del-suo-tipo-di-corso)
- [Modifica multipla](#modifica-multipla)
   - [Come modifico molti record in una volta?](#come-modifico-molti-record-in-una-volta)
   - [La modifica multipla segnala «Nulla modificato».](#la-modifica-multipla-segnala-nulla-modificato)
   - [Nella modifica multipla alcuni record sono rimasti invariati.](#nella-modifica-multipla-alcuni-record-sono-rimasti-invariati)
   - [Come annullo una modifica multipla?](#come-annullo-una-modifica-multipla)
   - [Quali record ha modificato una modifica multipla?](#quali-record-ha-modificato-una-modifica-multipla)
   - [Come imposto per molti corsi la tariffa del loro tipo di corso?](#come-imposto-per-molti-corsi-la-tariffa-del-loro-tipo-di-corso)
- [Esportazione, importazione e lavori in background](#esportazione-importazione-e-lavori-in-background)
   - [Come esporto solo alcuni record?](#come-esporto-solo-alcuni-record)
   - [Al posto del file compare una pagina «Lavoro» con barra di avanzamento.](#al-posto-del-file-compare-una-pagina-lavoro-con-barra-di-avanzamento)
   - [L’importazione di un file grande richiede molto tempo.](#limportazione-di-un-file-grande-richiede-molto-tempo)
- [Documenti e invio](#documenti-e-invio)
   - [Non è stato possibile inviare un documento per e-mail.](#non-è-stato-possibile-inviare-un-documento-per-e-mail)
   - [Manca la fattura QR o l’app bancaria non la legge.](#manca-la-fattura-qr-o-lapp-bancaria-non-la-legge)
   - [Il file Word appare diverso dal PDF.](#il-file-word-appare-diverso-dal-pdf)
- [Intervalli di numerazione](#intervalli-di-numerazione)
   - [Come ricevono le fatture un numero progressivo?](#come-ricevono-le-fatture-un-numero-progressivo)
   - [Come riprendo numeri di fattura esistenti in un intervallo di numerazione?](#come-riprendo-numeri-di-fattura-esistenti-in-un-intervallo-di-numerazione)
   - [Come riceve una fattura il suo numero solo all’invio?](#come-riceve-una-fattura-il-suo-numero-solo-allinvio)
   - [Come ricevono fatture e note di credito numeri propri?](#come-ricevono-fatture-e-note-di-credito-numeri-propri)
- [Elaborazioni](#elaborazioni)
   - [Perché non posso avviare l’elaborazione?](#perché-non-posso-avviare-lelaborazione)
   - [Nell’anteprima di un’elaborazione non posso deselezionare un risultato.](#nellanteprima-di-unelaborazione-non-posso-deselezionare-un-risultato)
   - [Un’elaborazione non trova un record che mi aspettavo.](#unelaborazione-non-trova-un-record-che-mi-aspettavo)
   - [L’assistente ha proposto un’elaborazione. Cosa è già stato modificato?](#lassistente-ha-proposto-unelaborazione-cosa-è-già-stato-modificato)
   - [In un’elaborazione dell’assistente manca «Revoca elaborazione».](#in-unelaborazione-dellassistente-manca-revoca-elaborazione)
   - [L’assistente dice di aver raggiunto il limite per questa domanda.](#lassistente-dice-di-aver-raggiunto-il-limite-per-questa-domanda)
   - [Sulla scheda di scelta dell’assistente manca il record cercato.](#sulla-scheda-di-scelta-dellassistente-manca-il-record-cercato)
   - [L’assistente può proporre un’elaborazione per un solo record?](#lassistente-può-proporre-unelaborazione-per-un-solo-record)
   - [In un’elaborazione dell’assistente manca «Salva per me».](#in-unelaborazione-dellassistente-manca-salva-per-me)
   - [Posso eseguire un’elaborazione o un processo una volta senza salvarlo?](#posso-eseguire-unelaborazione-o-un-processo-una-volta-senza-salvarlo)
   - [Un’esecuzione unica non c’è più.](#unesecuzione-unica-non-cè-più)
   - [Che cosa succede alla mia richiesta «per tutti»?](#che-cosa-succede-alla-mia-richiesta-per-tutti)
   - [Come avvio un’elaborazione dell’assistente salvata con altri valori?](#come-avvio-unelaborazione-dellassistente-salvata-con-altri-valori)
   - [Sulla pagina di un’elaborazione manca il pulsante «Assistente».](#sulla-pagina-di-unelaborazione-manca-il-pulsante-assistente)
   - [L’assistente ha modificato l’elaborazione, ma non è salvato nulla.](#lassistente-ha-modificato-lelaborazione-ma-non-è-salvato-nulla)
- [Backup e ripristino](#backup-e-ripristino)
   - [Al salvataggio SAFT segnala che è in corso il backup dell’app.](#al-salvataggio-saft-segnala-che-è-in-corso-il-backup-dellapp)
   - [Come recupero uno stato precedente dei dati dopo un errore?](#come-recupero-uno-stato-precedente-dei-dati-dopo-un-errore)
   - [Un’app è bloccata perché viene ripristinata.](#unapp-è-bloccata-perché-viene-ripristinata)
- [Diritti sulle righe: record di una persona](#diritti-sulle-righe-record-di-una-persona)
   - [Come assegno i record a una persona?](#come-assegno-i-record-a-una-persona)
   - [Non vedo tutti i record.](#non-vedo-tutti-i-record)
   - [Al salvataggio compare «Dopo questa modifica non potresti più modificare il record».](#al-salvataggio-compare-dopo-questa-modifica-non-potresti-più-modificare-il-record)
   - [Perché in alcuni record mancano «Modifica» o «Elimina»?](#perché-in-alcuni-record-mancano-modifica-o-elimina)
   - [Come vede ogni persona solo i clienti della propria regione?](#come-vede-ogni-persona-solo-i-clienti-della-propria-regione)
- [Ruoli e amministrazione di un’app](#ruoli-e-amministrazione-di-unapp)
   - [Che cosa sono i nuovi profili come admin-system?](#che-cosa-sono-i-nuovi-profili-come-admin-system)
   - [Nell’amministrazione vedo solo le voci di un’app.](#nellamministrazione-vedo-solo-le-voci-di-unapp)
   - [Perché in un ruolo della mia app mancano i diritti sugli utenti?](#perché-in-un-ruolo-della-mia-app-mancano-i-diritti-sugli-utenti)
   - [Come do a delle persone un ruolo della mia app?](#come-do-a-delle-persone-un-ruolo-della-mia-app)

---

## Accesso e sessione

### Ho usato «Hai smarrito la password?», ma non ho ricevuto alcuna e-mail.

La conferma compare sempre, anche se per quell’indirizzo non esiste alcun account. Controllate come è scritto
l’indirizzo e la cartella dello spam, e attendete un momento prima di riprovare, perché le richieste ripetute vengono
bloccate. Se non basta, rivolgetevi all’amministrazione.

### Ho perso il telefono con l’app di autenticazione.

Accedete con uno dei vostri **codici di recupero**: dopo la password cliccate su **«Utilizza un codice di
recupero»**. Ogni codice vale una sola volta. Configurate poi l’app sul nuovo telefono in *Le mie impostazioni*. Se non
avete più nemmeno i codici, l’amministrazione reimposta il secondo fattore; da quel momento basta la password finché
non avrete configurato di nuovo.

### Perché sono stato disconnesso?

Dopo un certo tempo senza utilizzo l’applicazione vi disconnette (predefinito: 4 ore; l’amministrazione può
modificare o disattivare il limite). Una finestra aperta da sola non conta come utilizzo, a differenza di clic,
digitazione, scorrimento e cambi di pagina. Cinque minuti prima appare un avviso con **Continua a lavorare**. Con
«Ricordami» l’accesso sopravvive alla chiusura del browser, ma al massimo per 12 ore dall’accesso. Vedere
[Guida utente, capitolo 2](USER_GUIDE.it.md#2-accedere-e-uscire).

## Lingua

### In quale lingua compare l’applicazione?

Vale quest’ordine: la scelta salvata nell’account, la scelta fatta in questa sessione o su questo dispositivo, la
lingua del browser e infine la lingua predefinita dell’installazione. Se l’amministrazione ha disattivato la lingua
salvata nel vostro account, vale la lingua predefinita finché non viene riattivata; la vostra scelta resta salvata.

### Ho scelto l’italiano, ma una voce di menu o una tabella resta in tedesco.

Per questa voce non è stata inserita una denominazione italiana; compare allora il testo nella lingua predefinita
dell’installazione (di solito il tedesco). L’amministrazione può
aggiungerla in Menu o nel Designer di tabelle. I dati, come i nomi delle aziende, non vengono mai tradotti.

## Menu, app e autorizzazioni

### Non vedo una tabella nel menu.

Non avete il diritto di lettura, non esiste una voce di menu oppure il vostro ruolo nasconde la voce. Rivolgetevi
all’amministrazione (Ruoli → Diritti sui dati o voci di menu, oppure Menu). Se la tabella appartiene a un’altra **app**, passate prima a
quell’app con il selettore in alto.

### Non vedo il pulsante «Esporta».

L’esportazione non è consentita per questa tabella (Designer di tabelle → Consenti esportazione) oppure al vostro
ruolo manca il diritto (Ruoli → Diritti sui dati → Esporta).

### In una tabella mancano «Nuovo record» e «Modifica».

Si tratta di una tabella collegata di un database esterno (Connettore di tabelle) per la quale la scrittura non è
abilitata (Connettore di tabelle → Scrittura), oppure al vostro ruolo manca il diritto (Ruoli → Diritti sui dati).

### Un’app è scomparsa dal selettore.

L’amministrazione l’ha disattivata – ad es. per lavori o prima di rimuoverla. I suoi dati restano; non appena viene
riattivata, ricompare come prima. Chiedete all’amministrazione.

### Non vedo l’assistente dati.

Il pulsante con la **stella** (**Assistente · Dati**) accanto a **?** in alto a destra compare solo se l’IA è configurata e attivata e nell’app
attuale hai il diritto *Assistente IA: lavorare con i dati*. Il diritto vale per app: se cambi app, il pulsante può mancare.
Chiedi all’amministrazione.

### L’aiuto dice che non può modificare dati né pianificare nulla.

L’**aiuto** (pulsante **?**) risponde a domande sull’uso a partire dai manuali; non legge dati e non costruisce
elaborazioni né processi. Per questo c’è l’**Assistente · Dati** (pulsante con la **stella**): conta, cerca e propone
elaborazioni e processi, p. es. «Elimina questa bozza fra due settimane se è ancora una bozza».

### L’assistente scrive «meno di 5», ma la scheda mostra un numero esatto.

È voluto. Per le tabelle con dati personali (contrassegnate come *Dati personali* nella configurazione) il modello IA
vede i piccoli conteggi solo in modo approssimativo, per sapere il meno possibile su singole persone. SAFT determina il
numero esatto per te e lo mostra sulla scheda; con **Apri nella vista dati** vedi i record stessi.

### L’assistente non indica la somma, ma la scheda la mostra.

Anche questo è voluto. Per le tabelle con dati personali – o se la condizione legge una tale tabella – il modello IA
non conosce indicatori sui valori dei campi: né somma e media né valore minimo o massimo, perché con pochi record rivelano il valore di
una singola persona. SAFT ti mostra i valori esatti sulla scheda. Per le altre tabelle l’assistente indica lui stesso
somma e media, p. es. «A quanto sono ammontati gli acquisti di merce nel 2026 in totale?».

### L’assistente ha posto una domanda. Come confermo?

Sotto la domanda clicca su **Sì, procedi** oppure lascia vuoto il campo e clicca su **Rispondi**: entrambi valgono
come conferma. Finché una domanda è aperta, il pulsante si chiama **Rispondi** invece di **Adattare**. Se vuoi altro,
scrivi la tua risposta. Se l’assistente dati offre pulsanti di risposta, scegline uno; lì un campo vuoto non vale come
conferma, perché non sarebbe chiaro quale risposta si intende. Anche gli assistenti per report, tabelle, modelli di documenti
ed elaborazioni offrono pulsanti di risposta quando ci sono più vie sensate; lì un campo vuoto vale come la prima
risposta, la proposta dell’assistente. **Sì, procedi** compare solo per una domanda senza pulsanti di risposta. Gli assistenti per report, tabelle e modelli di
documenti si aprono con il pulsante **Assistente** in alto a destra della pagina; il pannello si trova accanto
all’editor.

### L’aggiornamento di un’app segnala che un campo esiste già.

Il campo è stato creato a mano in SAFT e il pacchetto ne porta uno con lo stesso nome. Se è compatibile (stesso tipo),
il piano delle modifiche riprende il campo con i suoi dati e diritti sulle righe – passo «esiste già in SAFT –
riprendere». Se figura sotto «Non possibile» (ad es. altro tipo), rinominate il campo nel designer di tabelle e
riavviate «Aggiorna …»; fino ad allora non viene modificato nulla (manuale dell’amministratore, App).

### Dov’è finito «Progettare con l’IA»?

La pagina ora si chiama **Progettare l’app**: nella pagina **App** il pulsante **«Progettare una nuova app»**, per
un’app esistente l’azione di riga **«Progettare»**. Le bozze aperte sono state riprese e figurano a sinistra sotto
**Bozze**; i loro desideri di report decadono – crei i report con l’assistente nell’editor dei report. Se il pulsante
manca, Le manca il diritto *Assistente IA: Progettista di app* o, nell’app, *Assistente IA: progettare l’app*
(manuale di amministrazione, App).

### L’assistente di «Progettare l’app» non modifica un campo esistente.

Quando completa un’app esistente, l’assistente aggiunge soltanto: nuove tabelle e nuovi campi. Rinominare un campo,
cambiarne il tipo o eliminarlo si fa nel designer di tabelle, se vuole per tabella con **«Adatta con l’IA»**. Report,
ruoli, menu e modelli di documento hanno propri passi sulla pagina.

### Il nuovo ruolo non ha membri, il nuovo modello è inattivo.

È voluto. Nel passo **Ruoli** l’assistente crea solo nuovi ruoli e non assegna mai persone – lo fa lei nell’elenco dei
membri dell’app. Nel passo **Modelli di documento** l’assistente dei modelli scrive testo, destinatario, posizioni e,
se desiderato, l’e-mail, ma il modello nasce **inattivo**: lo verifichi nell’editor dei modelli con un record di
esempio, lo adatti se necessario (con il suo assistente) e lo attivi (Guida per l’amministrazione, App).


### Il processo del passo Automazione non si avvia.

Non è ancora approvato. Nel passo **Automazione** di «Progettare l’app» l’assistente crea copie dei modelli forniti
e regole, elaborazioni e processi dalle Sue parole **inattivi e senza approvazione**. Apra il processo in
**Automazione › Processi** (elaborazioni e regole nei loro elenchi), verifichi lo svolgimento e i responsabili, lo
approvi e lo attivi; serve *Processi: gestire*. Anche un diritto di avvio che l’assistente ha dato a un ruolo agisce
solo dopo. Chi può avviare lo stabilisce lì o nel modulo del ruolo, anche per un intero gruppo (Guida per
l’amministrazione, App e Modelli forniti).

### L’assistente dei report non conosce il concetto funzionale.

Riceve il concetto funzionale dell’app attuale solo se Lei vi ha il diritto *Assistente IA: progettare l’app*;
l’avviso sopra il campo di inserimento allora lo menziona. Verifichi che sia selezionata l’app giusta e che nella sua
pagina **Progettare l’app** sia salvato un concetto funzionale. Crea un report tratto dal concetto solo se lo
chiede – uno per richiesta.

### Non riesco a spuntare nessuna tabella nei dati di test.

I dati di test vanno solo in tabelle **senza record** (nemmeno nel cestino), per non mescolarsi con dati reali; il
motivo compare in arancione nella riga. Svuoti le tabelle da riempire o usi un’app senza dati. Le tabelle con dati,
come dati di base quali *Stato*, restano bloccate ma servono da destinazione dei collegamenti. Una tabella figlia ha
bisogno di dati di test nella sua tabella principale: scelga entrambe. Senza il diritto *creare* nella tabella o senza
IA configurata non funziona nemmeno (Guida dell’amministratore, App).

## Record ed elenchi

### Sotto un ordine non compaiono righe.

Per la tabella non sono impostati dettagli (Designer di tabelle → Dettagli) oppure vi manca il diritto di lettura sulle
righe.

### Non riesco a eliminare un record.

Altri record vi fanno ancora riferimento (vedere il messaggio). Eliminate prima quelli.

### Come posso inviare a qualcuno una vista precisa?

Copiate l’indirizzo dal browser: contiene la tabella, la scelta delle colonne e i record selezionati. Il destinatario
vede solo ciò per cui ha i diritti.

### In un elenco mancano le caselle di spunta per selezionare.

Le caselle di spunta per selezionare più record appaiono solo se esiste un’azione di gruppo che potete usare:
**«Modifica …»** (diritto *Modificare*, e l’amministrazione consente la modifica multipla per la tabella; manuale utente,
sezione 4.11), **«Elimina selezionati»** (diritto *Eliminare*), **«Esporta selezione»** (diritto *Esportare* ed esportazione abilitata per la tabella; sezione 4.7) o **«Crea documenti»** (modello di documento attivo e
diritto *Documenti: generare*; sezione 4.10). Le tabelle collegate non hanno la modifica multipla, ma hanno «Esporta selezione».

### Quando e da chi è stato creato un record?

Nel menu delle colonne (icona delle colonne accanto al filtro) mostrate le colonne **Creato il**, **Creato da**,
**Modificato il** e **Modificato da**; si trovano alla fine dell’elenco. Potete ordinare per le date, scegliere un
periodo nel filtro e filtrare per persona. Chi ha modificato cosa esattamente lo mostra la **cronologia** di un record.
Vedi [Manuale utente 4.1](USER_GUIDE.it.md#41-la-vista-tabella).

### Perché restano ferme meno colonne di quante ne ho bloccate?

Le colonne bloccate occupano al massimo circa il 60 % della larghezza, perché accanto resti spazio per lo scorrimento;
sullo smartphone ne resta ferma al massimo una. Ciò che non ci sta scorre insieme al resto. La vostra scelta resta salvata
e vale di nuovo per intero in una finestra più larga. Aiuta trascinare le colonne strette all’inizio nel menu delle
colonne. Vedi [Manuale utente 4.1](USER_GUIDE.it.md#41-la-vista-tabella).

### Come annullo una singola modifica?

Aprite la **cronologia** del record (icona orologio nella riga, sullo smartphone sotto «Dettagli») e cliccate sulla
freccia indietro accanto alla voce «modificato». La conferma mostra per ogni campo *ora → torna a*; togliete la spunta
ai campi che devono restare e scegliete **Annulla la modifica**. I campi modificati nel frattempo non sono spuntati –
spuntateli se volete annullarli comunque. Se la freccia manca, la voce non è una modifica (ad es. «creato»), tutti i
campi hanno già il valore precedente oppure vi manca il diritto di modifica. Le modifiche multiple intere si annullano
tramite «Ultime modifiche multiple». Vedi [Manuale utente 4.1](USER_GUIDE.it.md#41-la-vista-tabella).

### Nella cronologia di un report mancano dei record.

La cronologia mostra tutti i record dell’elenco, anche quelli con lacune: senza inizio né fine compaiono sotto il
diagramma nell’elenco **Senza date**, con la fine prima dell’inizio con l’avviso **verificare le date**; con solo un
inizio, una barra aperta arriva fino a oggi. Se un record manca del tutto, controllate nell’editor i **filtri** del report
(ad es. «Inizio non è vuoto») e i vostri diritti sulle righe. Se una barra è fuori dal periodo perché avete scelto un
inizio successivo con **Dal**, **Intero periodo** lo ripristina. Il riquadro della dashboard mostra solo le prime dieci
righe e il numero senza date; **Mostra tutto** mostra il resto. Vedere [Manuale utente 4.9](USER_GUIDE.it.md#49-report).

### Come mostro i valori di una tabella figlia in una colonna per record?

Scelga la tabella superiore come tabella di base (p. es. Iniziative) e lasci vuoti valori e colonne, così che sia un
elenco. Sotto l’elenco dei campi apra la tabella figlia in **Elenchi da record figli** (p. es. «Elenco da UO delle
iniziative (tramite «Iniziativa»)») e trascini il campo desiderato nelle colonne dell’elenco, p. es. «UO delle iniziative
› Unità organizzativa › Sigla». La cella mostra allora «FIN, BAU». Se la sezione manca, nessuna tabella della stessa app
ha un campo di collegamento verso la tabella di base, oppure non ha il diritto di leggerla. Filtrare o raggruppare per
questi valori non è possibile; per farlo scelga la tabella figlia come tabella di base. Vedere [Manuale utente
4.9](USER_GUIDE.it.md#49-report).

## Campi e file

### Non riesco a cambiare il tipo di una colonna.

Il cambio modificherebbe dati esistenti. È possibile solo con la colonna vuota o per cambi di tipo senza perdita di
dati (vedere [Guida all’amministrazione, capitolo 4](ADMIN_GUIDE.it.md#4-designer-di-tabelle)).

### Un percorso di cartella o un indirizzo viene rifiutato.

Un campo di tipo *URL* accetta solo indirizzi web completi che iniziano con `https://` o `http://`. Per motivi di sicurezza un
browser non apre percorsi come `\\server\progetti` o `C:\Progetti`. Se la cartella si trova in SharePoint o in un archivio
simile, copiate lì il link. Se esiste solo il percorso, salvatelo in un campo di testo e apritelo in Esplora file. Vedere
[Guida utente, allegato A](USER_GUIDE.it.md#allegato-a--tipi-di-campo).

### Un file non si riesce a caricare.

Il campo ammette solo determinati tipi di file, una dimensione e un numero massimi (Progettazione tabelle → campo →
File consentiti, Dimensione massima per file). Viene controllato il contenuto: un file rinominato con un’estensione errata
viene rifiutato. Se falliscono anche piccoli file ammessi, il limite del server è troppo basso (amministrazione di
sistema: `upload_max_filesize` e `post_max_size`).

### In un collegamento manca una tabella nella scelta.

I collegamenti esistono tra tabelle della stessa app; le tabelle di un’altra app compaiono solo se quell’app le ha
**condivise come interfaccia** – allora con il nome dell’app tra parentesi, e come campi visualizzati si offrono solo i
campi condivisi (guida per amministratori, capitolo 15). Se la tabella manca, chiedete all’amministrazione di
condividerla – oppure create la nuova tabella in quell’app.

### Non riesco a rimuovere un documento da un campo file.

I documenti che SAFT ha creato da un modello e depositato presso il record (p. es. una fattura) sono protetti da
scrittura: può rimuoverli solo chi può cancellare i record della tabella. Così resta tracciabile quale documento è
stato inviato. Create semplicemente di nuovo un documento corretto – appare come nuova versione accanto (manuale
utente, sezione 4.10). Se un documento deve davvero sparire, chiedete a qualcuno con il diritto di cancellazione.

## Formule e filtri

### Come trovo i record in cui un campo è vuoto?

Aprite il filtro della tabella. Per i campi di testo scegliete **solo vuoti** (oppure **solo compilati**) accanto
all’immissione, per i campi numerici e data il confronto **è vuoto** (oppure **non è vuoto**); per elenchi di selezione, collegamenti e sì/no la voce **«(vuoto)»** nell’elenco.
Sopra la tabella compare un’etichetta come «Numero fattura: vuoto». Con l’elenco filtrato proseguite: esportare, oppure
selezionare tutto e modificare insieme. I campi obbligatori non hanno questa scelta perché non sono mai vuoti. Vedi
[Manuale utente 4.1](USER_GUIDE.it.md#41-la-vista-tabella).

### Come mostro i record con una scadenza superata?

Create un **report** come elenco e aggiungete una **colonna calcolata**, ad es. *In ritardo* =
`days_between([Scadenza]; today())` – i giorni dalla scadenza a oggi. Nello stesso dialogo scegliete in **Filtro su
questa colonna** «maggiore di» e il valore 0; l’elenco mostra allora solo i record la cui data è passata, e la colonna
si può ordinare. «In scadenza nei prossimi 14 giorni» è `days_between(today(); [Scadenza])` con il filtro «tra» 0 e 14.
Oggi è la data nel fuso orario dell’applicazione, ogni giorno di nuovo. In un **campo calcolato** `today()` non è
possibile: il suo valore viene mantenuto al salvataggio e dal giorno dopo non sarebbe più corretto. Lì calcolate durate
tra due campi, ad es. `days_between(inizio, fine) + 1`. Vedi [manuale utente 4.9](USER_GUIDE.it.md#49-report) e [Campi
calcolati](ADMIN_GUIDE.it.md#campi-calcolati).

Per periodi a partire da oggi non serve una formula: il filtro di un campo data offre **«fino a oggi»**, **«da oggi»**,
**«settimana prossima»**, **«prossimi N giorni»** e altri. Valgono di nuovo a ogni esecuzione; «tutte le lezioni della
settimana successiva» è quindi il filtro *settimana prossima* sulla data della lezione. Il filtro della vista dati offre
gli stessi confronti; per un elenco veloce lì basta spesso *fino a oggi* sulla scadenza. Vedi
[Manuale utente 4.1](USER_GUIDE.it.md#41-la-vista-tabella).

### Come calcolo la durata dalla prima all’ultima lezione?

Con un **campo calcolato** nella tabella superiore, ad es. nel corso: *Durata del corso* =
`days_between(min(lezioni.data), max(lezioni.data)) + 1` con il risultato *Numero intero*. `min(lezioni.data)` è la data
della prima lezione, `max(…)` quella dell’ultima; il `+ 1` conta il primo giorno. Un campo *Prima lezione* =
`min(lezioni.data)` con il risultato *Data* mostra la data stessa. Se una lezione cambia, SAFT ricalcola il corso; senza
lezioni i campi sono vuoti. Vedi [Campi calcolati](ADMIN_GUIDE.it.md#campi-calcolati).

### Come mostro in un corso la tariffa del suo tipo di corso?

Con un **campo calcolato** nel corso che legge il campo del tipo di corso tramite il collegamento: *Tariffa del tipo di corso* =
`kursart.tarif_semester` (prima del punto il nome di colonna del collegamento). A differenza di «Riprendi da» il valore
segue il tipo di corso: se lì cambia la tariffa, SAFT ricalcola i corsi di questo tipo, in background se sono moltissimi.
Il campo si può filtrare e ordinare nella vista dati. Senza tipo di corso è vuoto. Vedi
[Campi calcolati](ADMIN_GUIDE.it.md#campi-calcolati).

### L’IA può scrivermi o spiegarmi una formula?

Sì, nell’**editor di formule** (pulsante **Editor** a ogni formula), se l’IA è configurata e attivata e Lei ha
nell’app il diritto **«Assistente IA: Formule»**. Scriva nella riga **«Descriva che cosa deve fare la formula»** ciò
che Le serve e faccia clic su **Proponi**. La formula compare poi nell’editor, con sotto la verifica e una frase in
parole. **Spiega la formula** descrive una formula esistente. L’IA vede solo i nomi e le descrizioni dei campi, nessun
record; nulla viene salvato finché non fa clic su **Applica** e poi salva il modulo. Se la riga manca, manca il diritto
oppure l’IA è disattivata.

## Modifica multipla

### Come modifico molti record in una volta?

Filtrate l’elenco, spuntate le caselle (o «Seleziona tutti N») e cliccate **«Modifica …»**. Spuntate i campi, scegliete
il modo (*impostare*, *svuotare*, *calcolare*, *sostituire*, *formula*) e controllate l’anteprima; **«Solo verificare»** non modifica ancora nulla. Esempio della scuola
di musica: filtrare semestre e docente, selezionare tutti i corsi, impostare *Docente* sul nuovo. Allo stesso modo:
*calcolare* la tariffa dei corsi di una materia «variare di %» 5, arrotondata al multiplo 0,05 (con il tipo di arrotondamento *per eccesso*, sempre verso l’alto); *sostituire* «str.» con
«strasse» negli indirizzi. Vedere
[Manuale utente 4.11](USER_GUIDE.it.md#411-modificare-più-record-modifica-multipla).

### La modifica multipla segnala «Nulla modificato».

Almeno un record selezionato non supera i controlli – gli stessi della modifica manuale (campo obbligatorio, regola di
validazione, regola della tabella, plugin). Il messaggio indica i record con il motivo. Vale tutto o niente:
deselezionate questi record o correggeteli uno per uno e riavviate la modifica multipla. Se è scritto «modificato nel
frattempo da un’altra persona», qualcuno ha salvato durante la modifica multipla; è stata annullata completamente e si
può semplicemente ripetere. Con calcoli e formule si aggiungono due motivi: **«Divisione per 0»** (la formula divide per
un valore 0 per questo record; `if(campo = 0, …, …)` lo evita) e **«Il numero è troppo grande per il campo»** (il
risultato ha più cifre prima della virgola di quante il campo ne consenta). L’anteprima mostra già entrambi in rosso. Se il messaggio indica un conflitto con un record che non trovate (p. es. «insegna già il mercoledì alle 23:00 …»), esiste tra due record selezionati: il controllo vede già gli altri record selezionati con i nuovi valori.

### Nella modifica multipla alcuni record sono rimasti invariati.

È voluto quando per loro non cambierebbe nulla: avevano già il nuovo valore («già così»), oppure nel calcolo il valore
precedente era vuoto, nella sostituzione il testo cercato non compariva o la formula non dava risultato («senza valore o
senza corrispondenza»). Anteprima e messaggio contano entrambi i casi. Per riempire valori vuoti filtrate per «vuoto» e
scegliete *impostare*. Se *sostituire* trova meno del previsto, controllate le caselle «Maiuscole/minuscole» e «Solo
parola intera»: «Str.» come parola intera non corrisponde in «Bahnhofstr.», perché è preceduto da una lettera.

### Come annullo una modifica multipla?

Con il link **«Annulla»** nel messaggio di riuscita o in seguito con **«Ultime modifiche multiple»** sopra la tabella.
La conferma mostra prima quanti record tornano indietro ed esempi con *ora → dopo*. I record in cui un campo modificato
ha nel frattempo un altro valore restano e il messaggio li indica. Se il pulsante è disattivato («Nessun record verrebbe
annullato»), tutti i record sono stati modificati nel frattempo, spesso da una modifica multipla successiva: annullate
prima quella. I numeri assegnati e le e-mail inviate restano. Solo chi può vedere il registro delle modifiche annulla le
modifiche multiple di altre persone. Le azioni di gruppo dei plugin (p. es. «Generare le lezioni») non sono nell’elenco
e non vi si possono annullare. Vedi
[Manuale utente 4.11](USER_GUIDE.it.md#411-modificare-più-record-modifica-multipla).

### Quali record ha modificato una modifica multipla?

Aprite **«Ultime modifiche multiple»** sopra la tabella e cliccate su **«Mostra record»** accanto alla modifica
multipla (il link è anche nella conferma «Annulla»). L’elenco mostra allora esattamente quei record, con un’etichetta
«Modifica multipla del …» sopra la tabella. La vista salvata resta: la ✕ sull’etichetta o «Reimposta vista» riporta i
filtri precedenti. Vedi
[Manuale utente 4.11](USER_GUIDE.it.md#411-modificare-più-record-modifica-multipla).

### Come imposto per molti corsi la tariffa del loro tipo di corso?

Con una **modifica multipla**: selezionare (o filtrare) i corsi, campo *Tariffa*, tipo **formula**, ad es.
`kursart.tarif_semester` o `round(kursart.tarif_semester * 1.05, 2)` per il 5 % in più. L’anteprima mostra esempi; i
corsi senza tipo di corso restano invariati. A differenza di un campo calcolato è una modifica unica: la tariffa poi non
segue più il tipo di corso. Vedi [Modifica multipla](USER_GUIDE.it.md#411-modificare-più-record-modifica-multipla).

## Esportazione, importazione e lavori in background

### Come esporto solo alcuni record?

Selezionate i record all’inizio delle righe e scegliete **«Esporta selezione»** (Excel o CSV) nella barra sopra la
tabella. Il file contiene solo i record selezionati, nell’ordine dell’elenco e con le colonne visibili. Per selezionare
su tutte le pagine usate la casella nell’intestazione e **«Seleziona tutti N»**; poi se ne possono deselezionare
singoli. «Esporta» in alto esporta invece tutti i risultati del filtro. Vedi
[Manuale utente 4.7](USER_GUIDE.it.md#47-esportare-i-dati).

### Al posto del file compare una pagina «Lavoro» con barra di avanzamento.

Esportazione, importazione, «Crea documenti» per molti record e stati dei dati vengono eseguiti come **lavoro** a
passi. Le piccole quantità sono pronte prima che ve ne accorgiate e il file arriva come sempre. Se dura di più, SAFT
mostra la pagina del lavoro: lasciarla aperta è il modo più rapido; potete però anche chiuderla – il lavoro continua in
background, la campanella segnala la fine e il file resta scaricabile per 24 ore sotto **I miei lavori** (menu
utente).

### L’importazione di un file grande richiede molto tempo.

Ogni record viene creato come a mano – con valori predefiniti, campi calcolati, somme nei record superiori e regole dei
plugin. Ciò costa qualche millisecondo per record; con decine di migliaia di righe diventano minuti. L’avanzamento
mostra prima **verifica**, poi **importazione**. Potete lasciare la pagina; in caso di errori o annullamento non viene
creato nulla oppure tutto ciò che è stato creato viene rimosso.

## Documenti e invio

### Non è stato possibile inviare un documento per e-mail.

- **Nessun interruttore «Inviare per e-mail»:** il modello non prevede un’e-mail, o al vostro ruolo manca il diritto
  *Documenti: inviare*.
- **«A» è vuoto o «nessun indirizzo e-mail valido»:** il record o il cliente collegato non ha un indirizzo – oppure non
  potete leggere la tabella collegata. Inserite l’indirizzo a mano.
- **«Il server di posta rifiuta l’indirizzo mittente …»** o un altro messaggio del server: è un’impostazione
  dell’amministrazione (impostazioni globali, scheda E-mail). Il documento è stato comunque creato e – se
  previsto – depositato.

### Manca la fattura QR o l’app bancaria non la legge.

- **«La fattura QR non è valida» o «mancano nella carta intestata»:** nella carta intestata mancano dati del
  beneficiario (NPA, località, IBAN) o l’IBAN è errato – l’amministrazione corregge la carta intestata (manuale
  d’amministrazione, capitolo 16, «Fattura QR»).
- **«L’importo della fattura QR non è un numero»:** il record non ha un importo o non è un numero.
- **L’app bancaria non riconosce il codice:** mostrare il PDF a grandezza originale sullo schermo o stamparlo (senza
  riduzione, «adatta alla pagina» disattivato). Il codice deve misurare 46 × 46 mm.

### Il file Word appare diverso dal PDF.

La versione Word serve per la rielaborazione, non sostituisce il PDF: una carta intestata come sfondo PDF, un logo SVG
e la fattura QR esistono solo nel PDF; Word mostra invece il logo (PNG/JPEG) e il mittente come testo nell’intestazione
e usa il carattere Arial. Per l’invio e il deposito SAFT usa sempre il PDF.

## Intervalli di numerazione

### Come ricevono le fatture un numero progressivo?

Con un campo di tipo **Intervallo di numerazione**, p. es. con il modello `R-{YYYY}-{0000}` e ripartenza annuale. SAFT
assegna il numero alla creazione, mai due volte e non di nuovo dopo l’eliminazione; in seguito non può essere
modificato. Per questo il modulo mostra solo «assegnato al salvataggio». Si configura nel designer di tabelle, vedere
[Manuale dell’amministratore, Intervalli di numerazione](ADMIN_GUIDE.it.md#intervalli-di-numerazione).

### Come riprendo numeri di fattura esistenti in un intervallo di numerazione?

Nel designer di tabelle fate passare il campo esistente (testo, numero intero o scelta) al tipo **Intervallo di
numerazione**. Prima SAFT mostra quanti valori sono conformi al modello e da dove proseguono i numeri; i valori non
conformi restano invariati. I valori vuoti si possono riempire subito o più tardi con **Numerare ora**, e con
**Impostare il contatore** l’anno successivo inizia p. es. da 1000. Vedere
[Manuale dell’amministratore, Convertire campi esistenti](ADMIN_GUIDE.it.md#convertire-campi-esistenti).

### Come riceve una fattura il suo numero solo all’invio?

Inserite una condizione in **Assegna se** per l’intervallo di numerazione, p. es. `status <> 'bozza'`. Il numero resta
allora vuoto per le bozze e viene assegnato al primo salvataggio in cui la condizione è vera; in seguito è fisso. Le
bozze scartate non lasciano così lacune. Vedere
[Manuale di amministrazione, Assegnare solo se una condizione è vera](ADMIN_GUIDE.it.md#assegnare-solo-se-una-condizione-è-vera).

### Come ricevono fatture e note di credito numeri propri?

In **Gruppo** dell’intervallo di numerazione scegliete il campo di selezione con il tipo di documento e inserite
`{GROUP}` nel modello, p. es. `{GROUP}-{YYYY}-{000}`. Per ogni scelta inserite un codice, p. es. `R` per fattura e `G`
per nota di credito; ogni tipo conta allora per sé (`R-2026-001`, `G-2026-001`). Vedere
[Manuale di amministrazione, Un contatore per gruppo](ADMIN_GUIDE.it.md#un-contatore-per-gruppo).

## Elaborazioni

### Perché non posso avviare l’elaborazione?

- **«Già in corso»:** Un’elaborazione ha al massimo un’istanza aperta; finché è aperta, «Avvia» è bloccato. Il
  suggerimento di «Avvia» indica chi l’ha avviata, quando e in quale stato si trova; chi può vedere l’istanza la apre
  tramite il contrassegno nella colonna «Ultima istanza» e la conferma o la interrompe. Un’istanza in attesa o sospesa
  scade dopo il suo tempo di attesa (24 ore come predefinito, il suggerimento indica la data); dopo, l’elaborazione può
  essere riavviata.
- **«L’elaborazione … non è attiva»:** Non è ancora approvata, è disattivata o la sua approvazione non vale più (ad es.
  perché un campo è stato eliminato). L’amministrazione dell’app la verifica e la approva di nuovo.
- **Nessun pulsante «Avvia» o elaborazione assente dall’elenco:** Vi manca il diritto «Avviare l’elaborazione:
  <nome>».

Vedi [manuale utente 4.12](USER_GUIDE.it.md#412-avviare-elaborazioni) e [manuale di amministrazione, capitolo 17](ADMIN_GUIDE.it.md#17-elaborazioni-automazione).

### Nell’anteprima di un’elaborazione non posso deselezionare un risultato.

Potete deselezionare solo i risultati che vedete. Se l’elaborazione trova anche record al di fuori dei vostri diritti
sulle righe, sotto l’anteprima ne è indicato solo il numero; vengono elaborati con i diritti dell’elaborazione. Se un
tale record non deve essere elaborato, interrompete l’elaborazione e chiedete a una persona che lo vede di avviarla.

### Un’elaborazione non trova un record che mi aspettavo.

La selezione esclude di solito i record già elaborati – i solleciti della scuola di musica, ad esempio, le fatture
sollecitate negli ultimi 30 giorni o già al livello di sollecito 3. Cosa seleziona un’elaborazione è indicato sotto
«Cosa fa questa elaborazione» nel dialogo di avvio, la condizione esatta nel riepilogo dell’elaborazione. I risultati
sono congelati all’avvio: un record modificato in seguito entra solo al prossimo avvio; se un risultato è stato
modificato tra anteprima ed elaborazione, questa non lo elabora e il protocollo indica «Il record è stato modificato
dopo l’anteprima.»

### La mia elaborazione mostra «Sospeso: approvazione non valida».

L’approvazione dell’elaborazione non è più valida: alla persona che l’ha approvata manca un diritto, il suo account è
disattivato, oppure l’elaborazione non corrisponde più al modello di dati. SAFT ha quindi disattivato l’elaborazione e
sospeso l’istanza aperta; potete interromperla in qualsiasi momento. Chi gestisce l’app è stato informato. Quando
l’approva di nuovo, riprendete l’istanza o confermate l’anteprima. Vedi [Manuale di amministrazione, Versioni e
approvazione](ADMIN_GUIDE.it.md#versioni-e-approvazione).

### Come annullo gli effetti di un’elaborazione?

Sulla pagina dell’elaborazione terminata, **«Revoca elaborazione»** annulla ciò che ha scritto: i record creati vanno nel
cestino, quelli modificati riprendono i valori precedenti, quelli eliminati tornano. Ciò che qualcuno ha modificato nel
frattempo resta e viene segnalato; i messaggi inviati e i numeri assegnati restano. Se è ancora in corso, interrompetela
prima. Vedere [manuale d’uso 4.12](USER_GUIDE.it.md#412-avviare-elaborazioni).

### Dove trovo i documenti di un’elaborazione, ad es. le fatture?

Se l’elaborazione li deposita nel record, si trovano lì sotto «Documenti» (per la fatturazione della scuola di musica
nella fattura). Il file raccolto con tutti i documenti si scarica con **«Scaricare … (N documenti)»** sulla pagina
dell’elaborazione. Se il link manca, non vedete tutti i risultati dell’elaborazione o non l’avete avviata – allora lo
scarica chi gestisce le elaborazioni dell’app –, oppure il file è già stato eliminato (dopo 30 giorni); i documenti nel
record restano. Vedi [manuale utente 4.12](USER_GUIDE.it.md#412-avviare-elaborazioni).

### La mia elaborazione personale non si avvia più secondo la pianificazione.

- È **disattivata** (avete ricevuto un messaggio con chi l’ha fatto): reimpostate «Attiva» in «Modifica» e riattivate la
  pianificazione nella finestra **«Pianificazione»**.
- Vi manca il diritto **«Processi: automazioni personali»** o il vostro account era disattivato o eliminato:
  l’attività viene saltata con questo motivo. Quando il vostro account è di nuovo attivo, l’elaborazione si avvia alla
  prossima data prevista.
- Un’istanza è ancora **aperta**, ad es. attende la vostra conferma dell’anteprima: confermatela o interrompetela.

Vedere [manuale d’uso 4.13](USER_GUIDE.it.md#413-elaborazioni-personali).

### Il mio account era eliminato ed è stato ripristinato. Le mie regole ed elaborazioni personali ci sono ancora?

Sì. Finché il vostro account era eliminato o disattivato erano in pausa; ora valgono di nuovo, comprese le
pianificazioni. Un’elaborazione che avrebbe lavorato in quel periodo è «Sospeso»: apritela e scegliete **«Riprendi»**.
Se nel frattempo è scaduta, avviatela di nuovo. Le regole e le elaborazioni personali vanno perse solo quando
l’amministrazione elimina un account **definitivamente**; anche allora le copie per tutti restano. Vedere
[manuale d’uso 4.13](USER_GUIDE.it.md#413-elaborazioni-personali).

### Perché un’elaborazione avviata secondo la pianificazione attende invece di proseguire?

Se un’elaborazione ha un’anteprima, attende una conferma anche quando si avvia secondo la pianificazione; il messaggio
«L’elaborazione … attende la conferma dell’anteprima» porta alla sua pagina. Per proseguire senza conferma, il suo JSON
indica `"schedule": { "preview": "skip" }`. Vedere [manuale di amministrazione, capitolo 17](ADMIN_GUIDE.it.md#17-elaborazioni-automazione).

### L’assistente ha proposto un’elaborazione. Cosa è già stato modificato?

Nulla. Una proposta modifica qualcosa solo quando la approvate sulla sua pagina con **«Approva ed esegui»**; la prova
che vi figura non salva nulla. La aprite con **«Esamina e approva»** sulla scheda nella chat oppure in **Automazione ›
Elaborazioni** nella scheda **«Esecuzione unica»**. Se non la approvate, scade dopo 24 ore; **«Scarta»** la
termina subito. Vedere [manuale utente 4.14](USER_GUIDE.it.md#414-elaborazioni-dellassistente).

### In un’elaborazione dell’assistente manca «Revoca elaborazione».

- L’elaborazione è un **passo successivo di una sequenza**: si revoca solo l’intera sequenza, sulla prima
  elaborazione. Per questo la pagina mostra **«Alla prima elaborazione della sequenza»**.
- L’elaborazione è **ancora in corso** o in pausa: interrompetela prima.
- Non siete **la persona** a cui l’assistente ha proposto l’elaborazione: solo lei la revoca.

Vedere [manuale utente 4.14](USER_GUIDE.it.md#414-elaborazioni-dellassistente).

### L’assistente dice di aver raggiunto il limite per questa domanda.

Per ogni domanda l’assistente può fare solo un certo numero di passi di lavoro. Ciò che è stato prodotto fin lì, ad es.
una scheda con una proposta, figura sotto il messaggio. Continuate nella stessa conversazione, ad es. «Continua» o con
una domanda più precisa; l’assistente conosce la conversazione finora.

### Sulla scheda di scelta dell’assistente manca il record cercato.

- La scheda mostra solo i record che **potete vedere**, e al massimo 20. Se sotto c’è scritto «Ci sono più di 20
  record», descrivete all’assistente più precisamente quale intendete, ad es. con il nome.
- **«Non scelto»** figura su una scheda su cui non potete più scegliere, perché la conversazione è andata avanti.
  Chiedete all’assistente di mostrare di nuovo la scelta.

Vedere il [manuale utente 4.14](USER_GUIDE.it.md#414-elaborazioni-dellassistente).

### L’assistente può proporre un’elaborazione per un solo record?

- Sì. Dite per esempio «Annulla questa fattura». L’assistente mostra una **scheda di scelta**; l’elaborazione colpisce
  poi esattamente il record che scegliete lì, e nessun altro.
- Nessuno scrive una chiave o un numero nella condizione: vi si legge `id = param(fattura)`, e SAFT inserisce la vostra
  scelta. All’approvazione SAFT verifica che possiate ancora vedere il record.
- Se salvate l’elaborazione per voi, a ogni avvio chiede quale record elaborare.
- Ciò che è registrato nel record scelto, l’elaborazione lo prende da lì: per «la fattura alla persona di contatto
  dell’allievo Meier» scegliete l’allievo, e l’elaborazione segue `param(schueler).rechnung_an`. Non scegliete la
  persona di contatto una seconda volta.

Vedere il [manuale utente 4.14](USER_GUIDE.it.md#414-elaborazioni-dellassistente).

### In un’elaborazione dell’assistente manca «Salva per me».

- Vi manca nell’app il diritto **«Processi: automazioni personali»**; rivolgetevi all’amministrazione.
- L’elaborazione **non è stata proposta a voi**: può salvarla solo la persona a cui è destinata.
- La proposta è **sostituita**: salvate quella più recente della stessa conversazione.
- È attiva una **vista come ruolo**: terminatela prima.

Vedere il [manuale utente 4.15](USER_GUIDE.it.md#415-salvare-elaborazioni-e-richiederle-per-tutti).

### Posso eseguire un’elaborazione o un processo una volta senza salvarlo?

Sì, con **«Esegui una volta»** nell’editor. SAFT fa prima una prova; nulla cambia finché non approvate. Nell’editor non
viene salvato nulla.

- **Il pulsante manca:** vi manca nell’app il diritto **«Processi: automazioni personali»**, oppure alla creazione non è
  ancora scelta un’app.
- **La finestra non offre «Avvia la prova»:** evidenzia la riga che lo impedisce, con motivo e rimedio. Spesso un messaggio
  va a un ruolo; in un’esecuzione unica messaggi e compiti vanno solo a voi.

Vedere [manuale utente 4.13](USER_GUIDE.it.md#413-elaborazioni-personali).

### Un’esecuzione unica non c’è più.

SAFT ripulisce le elaborazioni e i processi unici: quelli eseguiti un anno dopo la loro fine, quelli mai approvati dopo 30
giorni. L’amministrazione può modificare entrambi i termini. I dati modificati e la loro cronologia restano; solo
l’esecuzione non si può più revocare. Una scheda nella chat mostra allora «Questa esecuzione non esiste più.» Salvate prima
con **«Salva per me»** ciò che vi serve più a lungo. Vedere [manuale utente 4.13](USER_GUIDE.it.md#413-elaborazioni-personali).

### Che cosa succede alla mia richiesta «per tutti»?

Chi gestisce le elaborazioni dell’app riceve un messaggio ed esamina la vostra elaborazione. Se la richiesta viene
accolta, nasce una copia come elaborazione per tutti, dapprima come bozza inattiva; è a disposizione di tutti solo
quando la gestione l’ha verificata e approvata. Se viene respinta, il motivo figura nel messaggio e nella
sezione **«Origine e richiesta»**. La vostra elaborazione personale resta invariata in ogni caso. Finché nessuno ha
deciso, ritirate la richiesta con **«Ritirare la richiesta»**. La gestione può farsi spiegare la vostra elaborazione
da un assistente IA: la versione richiesta e la vostra nota vengono allora trasmesse al fornitore di IA, ma non chi
ha presentato la richiesta e nessun record; a decidere è sempre una persona. Vedere il [manuale utente 4.15](USER_GUIDE.it.md#415-salvare-elaborazioni-e-richiederle-per-tutti).

### Come avvio un’elaborazione dell’assistente salvata con altri valori?

Al salvataggio attivate nella sezione **«Valori fissi come parametri»** i valori che volete cambiare, ad es. lo
stato, l’importo o la data di scadenza. La finestra di avvio li chiede allora a ogni avvio, precompilati con il
**Valore predefinito**; una pianificazione usa il valore predefinito. SAFT rende relativa una data fissa: la data di
allora diventa ad es. `add_days(today(), -30)`. Se avete già salvato l’elaborazione senza parametri, salvate di nuovo
l’elaborazione dell’assistente o adattate il JSON dell’elaborazione personale. Vedi
[manuale utente 4.15](USER_GUIDE.it.md#415-salvare-elaborazioni-e-richiederle-per-tutti).

### Nel modulo «Svolgimento» di un’elaborazione non si può modificare nulla.

Allora l’elaborazione non ha la forma fissa selezione, anteprima e «Per risultato»; un avviso in alto nel modulo lo
segnala. L’elaborazione non è per questo errata: si modifica nella sezione «Definizione (JSON)» o con l’assistente, e
riepilogo e risultato della verifica la mostrano come di consueto. Se il modulo non può mostrare un solo passaggio, ad
esempio «creare per ogni record figlio», è bloccato solo quel passaggio: si chiama «Solo nel JSON», si può spostare ed
eliminare, e tutto il resto si continua a modificare nel modulo. Lo stesso vale per le regole e i processi (vedi
[manuale di amministrazione, capitolo 17](ADMIN_GUIDE.it.md#modulo-svolgimento)).

### Sulla pagina di un’elaborazione manca il pulsante «Assistente».

SAFT mostra il pulsante su «Crea elaborazione», «Nuova elaborazione personale» e «Modifica elaborazione» quando l’IA è
configurata e attivata e lei ha nell’app il diritto **«Assistente IA: Automazione»**, oltre al diritto della pagina
(«Processi: gestire» o «Processi: automazioni personali»). Durante la creazione conta l’app scelta. Non può modificare
l’elaborazione personale di un’altra persona, perciò lì manca anche il pulsante (vedi
[manuale utente 4.16](USER_GUIDE.it.md#416-costruire-e-modificare-elaborazioni-con-lassistente)).

### L’assistente ha modificato l’elaborazione, ma non è salvato nulla.

È voluto: l’assistente scrive solo una bozza. **«Applica»** la inserisce nell’editor; viene salvata solo con **«Crea»**
o **«Salva»**. Un’elaborazione per tutti ha poi bisogno dell’approvazione della nuova versione; fino ad allora si avvia
la versione approvata prima. **«Annulla»** ripristina lo stato prima dell’applicazione.

## Regole

### Al salvataggio compare un messaggio con «(regola …)». Che cosa è successo?

Una **regola** dell’app ha rifiutato il salvataggio; il nome tra parentesi dice quale. Non è stato salvato nulla, i
dati inseriti sono ancora nel modulo. Modificate quanto indicato dal messaggio e salvate di nuovo (vedi
[Manuale utente 4.17](USER_GUIDE.it.md#417-regole-al-salvataggio)). Se ritenete la regola sbagliata, rivolgetevi
all’amministrazione dell’app.

### Dopo il salvataggio un campo ha un valore che non ho inserito.

Probabilmente l’ha impostato una regola, per esempio una data vuota con quella di oggi. L’amministrazione dell’app vede
quali regole ha una tabella in **Automazione › Regole**. Anche i valori predefiniti e «Riprendi da» impostano valori al
salvataggio.

### Ho modificato una regola, ma agisce come prima.

Agisce sempre la versione **approvata**. Dopo aver salvato una modifica, approvate la nuova versione con **«Approva la
versione N»** (vedi [Manuale dell’amministratore, capitolo 18](ADMIN_GUIDE.it.md#18-regole-automazione)). Se una regola
non agisce più del tutto, forse è stata disattivata: se l’approvazione non è più valida – per esempio perché la persona
che ha approvato è stata disattivata – SAFT disattiva la regola e lo comunica all’amministrazione.

### La cronologia indica «(dalla regola …)». Chi l’ha modificato?

Una **regola dopo il salvataggio** ha modificato il record quando qualcuno ha salvato un altro record; come persona
figura chi ha salvato. Il nome della regola indica quale. Se il salvataggio faceva parte di un’elaborazione o di una
modifica collettiva, «Annulla» lì annulla anche questa modifica (vedi
[Guida per l’amministrazione, capitolo 18](ADMIN_GUIDE.it.md#annullamento-e-cronologia)).

### Al salvataggio un messaggio dice che la catena di regole supera 5 livelli.

Le regole ne attivano altre tramite le loro modifiche successive. Dopo 5 livelli SAFT si ferma e non salva nulla,
affinché le regole non si attivino a vicenda senza fine. Ciò indica regole che si riattivano in cerchio;
l’amministrazione dell’app le verifica con la **prova** nell’editor della regola.

### Un campo obbligatorio non ha l’asterisco ma l’indicazione «Impostato dalla regola … al salvataggio».

Una regola compila da sé il campo alla creazione; per questo il modulo non lo richiede. Se la condizione della regola
non è soddisfatta, resta vuoto e SAFT segnala che «…» è obbligatorio e che la regola «…» non ha impostato alcun valore.
Compilatelo allora voi e salvate di nuovo.

### Dove vedo quando una regola ha agito?

Nella pagina della regola sotto **«Ultime esecuzioni»**, visibile a chi può modificare la regola. Di norma vi compaiono
solo rifiuti ed errori; con **«Registro dettagliato»** anche ogni esecuzione e ogni condizione non soddisfatta.
L’attività di sistema «Ridurre il registro delle regole» elimina le voci più vecchie di 30 giorni (vedi
[Manuale di amministrazione, capitolo 18](ADMIN_GUIDE.it.md#ultime-esecuzioni)).

### L’assistente può costruirmi una regola?

Sì. Su **«Crea»** e **«Modifica»** di una regola il pulsante **«Assistente»** apre un pannello quando l’IA è configurata
e attivata e lei ha nell’app **«Assistente IA: Automazione»** e **«Processi: gestire»**. Descriva la regola con parole
sue; **«Applica»** la inserisce nel modulo, si salva con «Crea» o «Salva» ed è efficace solo dopo l’approvazione. Su
richiesta l’assistente spiega una regola senza modificarla. Se una parte della richiesta richiede un’altra condizione,
costruisce una sola regola e descrive la seconda, che lei crea con «Crea» (vedi [Manuale di amministrazione,
capitolo 18](ADMIN_GUIDE.it.md#assistente-per-le-regole)).

### La mia regola personale non segnala nulla. Perché?

Una regola personale segnala solo le modifiche di **altre** persone; ciò che salva lei stessa non lo segnala. Non
segnala neppure i record che lei non può vedere. Se nell’elenco delle regole compare «in pausa», le manca il diritto
*Processi: automazioni personali* o l’accesso alla tabella. E agisce solo al salvataggio: una condizione come
`soll_termin <= add_days(today(), 7)` non segnala nulla da sé quando la data si avvicina. Per questo usi
un’elaborazione personale con pianificazione (vedi [Manuale utente, 4.19](USER_GUIDE.it.md#419-regole-personali)).

### Come invio un messaggio a persone specifiche?

In una regola per tutti, un’elaborazione o un processo, scegliete sotto **«Persone specifiche»** una o più persone (al
massimo 20) in *Messaggio a …*, *E-mail a …*, *Compito per …* o *Compito per persone*, anche insieme a un ruolo o a una
persona da un campo. Sono proposti i membri attivi dell’app che vedono la tabella. Se una persona scelta diventa
inattiva o lascia l’app, non riceve più nulla; la regola continua, e il **risultato della verifica** la nomina in
un’avvertenza. Per un compito, una delle persone scelte lo svolge. L’assistente non sceglie persone; lo fate voi nel
modulo. Le persone non viaggiano nel pacchetto dell’app (vedi [Manuale di amministrazione,
capitolo 18](ADMIN_GUIDE.it.md#modulo-se--e--allora)).

**Qualcuno non riceve il messaggio?** SAFT lo invia solo alle persone che possono vedere il record, secondo il diritto
sulla tabella e i diritti sulle righe; vale anche per ruoli e campi persona. Il registro di un’elaborazione indica il
numero delle persone escluse; per una regola lo mostra la prova.

### Qualcuno se ne va. Dove è indicata questa persona come destinatario?

Aprite la persona in *Utenti* e lì la scheda **«Utilizzato in»**. Elenca le regole, le elaborazioni e i processi che la
indicano sotto «Persone specifiche» e dice se lì è l’unico destinatario. Indicate prima qualcun altro e approvate la
nuova versione. SAFT lo segnala anche quando disattivate, eliminate o rimuovete la persona da un ruolo, ma non blocca
nulla. Se non resta nessuno, i record si possono ancora salvare: i messaggi e le e-mail non vengono inviati, i compiti li
svolge chi gestisce i processi, che riceve un avviso nella campanella. Se al posto di un nome compare solo un numero, rivolgetevi a chi gestisce i processi di quell’app (vedi
[Manuale di amministrazione, capitolo 1](ADMIN_GUIDE.it.md#1-utenti)).

### Dov’è l’opzione «Registro dettagliato»?

Sulla pagina di una regola, per tutte in alto nella sezione **«Regola»**, accanto all’interruttore «Attivo». Le regole
personali non ce l’hanno; per loro sotto «Ultime esecuzioni» compaiono solo gli errori, i messaggi stessi nella
campanella.

### Un pulsante di una regola segnala un errore e non è stato salvato nulla.

Un clic vale per tutti i record selezionati per intero o per niente. Se la regola fallisce per un record (p. es. perché
un valore è già assegnato), SAFT annulla tutto. Il messaggio nomina la regola; deselezioni il record o si rivolga
all’amministrazione dell’app (vedi [Manuale di amministrazione,
capitolo 18](ADMIN_GUIDE.it.md#pulsante-nella-riga-dei-dati)).

## Processi

### Qual è la differenza tra un’elaborazione e un processo?

Un’**elaborazione** tratta molti record in una volta, con anteprima e conferma. Un **processo** riguarda un caso, di
solito un record, e può **attendere**: resta fermo fino a un momento preciso e poi prosegue da solo, ad esempio
«Rechnung nachfassen» (sollecitare una fattura). Un processo può essere in corso più volte contemporaneamente e non ha
anteprima (vedi [Guida dell’utente 4.20](USER_GUIDE.it.md#420-avviare-processi)).

### Un’elaborazione o un processo manca nella panoramica dell’automazione.

**Automazione › Panoramica** mostra le elaborazioni e i processi dell’app scelta in alto; se necessario cambi app. Un
riquadro compare solo se può avviare l’elaborazione o il processo e se è attivo e approvato. Chi gestisce elaborazioni
e processi vede sulla pagina anche ciò che è inattivo o non ancora approvato, attenuato con «Modifica»; la scheda del
dashboard mostra solo ciò che si può avviare. Un gruppo senza riquadri è omesso (vedi
[Manuale utente 4.24](USER_GUIDE.it.md#424-la-pagina-automazione)).

### Qual è la differenza tra «Da gestire» e il monitoraggio?

La scheda **«Da gestire»** della pagina **Automazione › Panoramica** è il punto di partenza: mostra solo ciò che
richiede attenzione (fallimenti degli ultimi 7 giorni, istanze sospese, approvazioni non valide, richieste aperte,
regole con errori), al massimo cinque voci ciascuno. **Automazione › Monitoraggio** è la lista completa di tutte le
istanze, dove si cerca, filtra, sospende, riprende e annulla. «Mostra tutto» nella scheda porta al monitoraggio
filtrato di conseguenza.

### Perché un ruolo può avviare un’elaborazione pur non avendone il diritto?

I diritti di avvio si sommano: oltre al diritto per elaborazione o processo c’è il diritto **«Avviare il gruppo:
<nome>»** per un intero gruppo, e *Processi: gestire* consente comunque tutto. Quale ruolo può avviare e per quale via
lo mostra il pulsante **«Chi può cosa»** in **Automazione › Panoramica** (vedi [Manuale dell’amministratore, «Diritti di
avvio e «Chi può cosa»»](ADMIN_GUIDE.it.md#diritti-di-avvio-e-chi-può-cosa)). Un diritto di gruppo non si può togliere
per una singola elaborazione; togliete piuttosto l’elaborazione dal gruppo.

### L’assistente può costruirmi un processo?

Sì. Su **«Crea processo»** e **«Modifica processo»** il pulsante **«Assistente»** apre un pannello quando l’IA è
configurata e attivata e lei ha nell’app **«Assistente IA: Automazione»** e **«Processi: gestire»**; dall’elenco dei
processi **«Crea»** porta lì. Descriva che cosa avvia il processo,
che cosa attende, chi decide e che cosa accade poi. **«Applica»** lo inserisce nel modulo, si salva con «Crea» o
«Salva» e viene eseguito solo dopo l’approvazione. Su richiesta l’assistente spiega un processo senza modificarlo. Non
imposta una pianificazione; la crea lei dopo l’approvazione (vedi
[Manuale di amministrazione, capitolo 19](ADMIN_GUIDE.it.md#assistente-per-i-processi)).

### Il mio processo indica «In attesa». Devo fare qualcosa?

No. La pagina dell’istanza indica il momento («In attesa fino al …»); poi il processo prosegue da solo entro pochi
minuti. Potete chiudere la pagina. Solo l’amministrazione dell’app può abbreviare l’attesa, con **«Proseguire ora»**.

### Il tempo di attesa è trascorso, ma il processo non prosegue.

I processi vengono proseguiti ogni 5 minuti dall’attività «Proseguire i processi»; senza cron configurato, solo quando
qualcuno apre l’elenco dei processi o l’istanza. Se l’istanza indica un’approvazione non valida, l’amministrazione
deve approvare di nuovo il processo; poi prosegue da solo (vedi
[Guida dell’amministratore, capitolo 19](ADMIN_GUIDE.it.md#19-processi-automazione)).

### La cronologia di un record mostra una modifica senza persona. Chi è stato?

Un processo dopo un punto di attesa. Allora non agisce più a nome della persona che lo ha avviato, ma con i diritti
approvati per esso. L’amministrazione dell’app trova l’istanza sotto **Automazione › Processi**.

### Un processo si è avviato anche se nessuno lo ha avviato. Come mai?

Alcuni processi vengono eseguiti **per un record** e si avviano da soli: al salvataggio, quando la loro condizione è
vera (ad esempio «Zahlung überwachen», non appena una fattura viene inviata), oppure da una regola. Nella pagina
dell’istanza, «Dettagli» indica per quale record viene eseguita e se l’ha avviata il salvataggio o una regola. Lo
stesso processo viene eseguito una sola volta per record.

### Il mio processo indica «In attesa di un record». Quando prosegue?

Non appena il record indicato soddisfa la condizione del processo, ad esempio quando su una fattura non resta più
nulla di aperto. Accade subito al salvataggio della modifica, anche se cambia solo un valore calcolato. Se la pagina
indica una scadenza («al più tardi fino al …»), il processo prosegue al più tardi allora e fa ciò che è previsto per
quel caso. Se il record viene eliminato, l’istanza termina come annullata.

### Dove vedo che cosa devo fare in un processo?

Sotto **I miei compiti** nel menu, subito dopo la dashboard, e nel widget omonimo. Anche la campanella annuncia un
nuovo compito. Lì approvate, respingete, compilate o indicate «Svolto» (vedi
[Guida dell’utente 4.21](USER_GUIDE.it.md#421-i-miei-compiti)).

### Il mio processo indica «In attesa di un compito». Chi deve fare qualcosa?

La persona o il ruolo a cui è assegnato il compito; la pagina dell’istanza li indica e vi porta con **«Apri il
compito»**. Non appena qualcuno svolge il compito, il processo prosegue subito. Se è rimasto in sospeso, la gestione
dell’app può svolgerlo direttamente; «Proseguire ora» non esiste per un compito.

### Un compito dovrebbe essere mio, ma non lo vedo.

Vedete un compito solo come membro attivo dell’app e, se riguarda un record, solo se potete vedere quel record. Un
compito già svolto compare sotto «Svolto» solo presso la persona che l’ha svolto. Altrimenti chiedete alla gestione
dell’app quali sono i vostri ruoli.

### Il mio processo indica «Attende il sottoprocesso». Che cosa significa?

Il processo ha avviato un altro processo e attende che termini; la pagina dell’istanza vi conduce con **«Apri il
sottoprocesso»**. Quando il sottoprocesso termina, il processo prosegue subito. «Proseguire ora» qui non esiste; se
interrompete il processo, viene interrotto anche il sottoprocesso.

### Un processo non ha avviato un sottoprocesso per un record. Perché?

Perché lo stesso processo è già in corso per questo record: un processo è in corso una sola volta per record. Il
protocollo dell’istanza lo annota con «Non avviato: il processo è già in corso per questo record.» L’istanza in corso
si trova nell’elenco delle istanze del processo chiamato.

### Il mio processo è fallito. Devo riavviarlo?

Di solito no. Se un passo è fallito per un errore, la pagina dell’istanza mostra **«Ripeti passo»**: risolvete la
causa, poi la parte fallita viene eseguita di nuovo dall’ultimo punto di attesa. Del primo tentativo non è stato
salvato nulla, quindi nulla viene creato due volte. Se il pulsante manca, il processo si è concluso da solo
(messaggio, scadenza o numero massimo di ripetizioni), oppure non l’avete avviato voi; in tal caso aiuta
l’amministrazione. Se è fallito un sottoprocesso, ripetete il passo nel processo chiamante.

### Come faccio approvare un record da una persona precisa?

Con un processo per un record che si avvia a mano: attivazione «Per un record» con l’interruttore **«Avviare a mano sul
record»**, un parametro di tipo **«Persona»** e un compito «Approvare o respingere» rivolto a questo parametro.
Nell’elenco dei dati aprite allora **«Workflow»** nella riga, scegliete **«Avvia workflow»** e poi la persona. Vedi
[Guida dell’amministratore, Avvio manuale da un record](ADMIN_GUIDE.it.md#avvio-manuale-da-un-record).

### Perché una persona manca nella scelta «Persona»?

Sono offerte solo le persone attive con accesso all’app che possono leggere il record, anche secondo i loro diritti
sulle righe. Con più record selezionati devono poterli leggere tutti. Se manca loro il diritto di lettura sulla tabella
o una restrizione nasconde loro il record, il compito non comparirebbe; perciò non sono proposte.

### Dove vedo quali workflow sono in corso su un record?

Con l’icona **«Workflow»** nella riga o il pulsante in fondo ai dettagli: quelli in corso con stato e responsabili,
sotto gli ultimi dieci conclusi con il loro esito. Un workflow avviato da voi si ritira lì con **«Ritira»**. Vedi
[Guida dell’utente 4.23](USER_GUIDE.it.md#423-workflow-su-un-record).

### Esistono workflow pronti che devo solo attivare?

Sì, quattro modelli: **Chiedere un’approvazione**, **Chiedere un’informazione**, **Ricordamelo** e **Presa visione**.
**«Attivare un modello»** si trova in alto in *Automazione › Processi* e nel Table-Designer durante la modifica di una
tabella. Scegliete modello, responsabili (persona all’avvio o ruolo), scadenza e i ruoli che possono avviare; SAFT crea
una copia come processo e la approva subito. Vedi
[Guida all’amministrazione, Modelli forniti](ADMIN_GUIDE.it.md#modelli-forniti).

### Perché il protocollo di un processo mostra «Ancora nessun passo»?

Un passo compare nel protocollo solo quando è concluso. Se il processo attende il suo primo compito o una scadenza,
non ne è ancora registrato nessuno; lo stato lo mostra la pagina in alto («In attesa di un compito» con «Apri il
compito»).

### Posso revocare un processo?

Sì, quando è terminato (terminato, fallito o interrotto) e l’avete avviato voi oppure gestite o monitorate i processi
dell’app. **«Revoca processo»** si trova all’istanza più alta e riprende anche tutti i sottoprocessi; finché uno di
essi è ancora in corso o in attesa, non è possibile. Messaggi, documenti, numeri assegnati e compiti restano.

### Un campo non può essere eliminato perché «istanze aperte» lo utilizzano.

Un’elaborazione o un processo ancora in corso o in attesa ha bisogno del campo nella versione con cui è partito,
anche se la versione attuale non lo utilizza più. Il messaggio lo indica. Attendete la fine delle istanze o
interrompetele (**Automazione › Monitoraggio**), poi eliminate il campo.

Se il messaggio dice «… la versione N di «…» lo utilizza», la versione attuale di una regola, di un’elaborazione o di
un processo ha bisogno del campo, anche se la definizione ha già perso l’approvazione. Modificate la definizione in
modo che non nomini più il campo e approvatela, oppure disattivatela. La scheda **Usata in** della tabella mostra
quali definizioni nominano un campo.

### Che cosa succede a regole, elaborazioni e processi quando rinomino un campo?

SAFT scrive il nuovo nome nelle loro definizioni, anche nelle bozze e nelle versioni di istanze aperte.
L’approvazione resta valida, le istanze in attesa proseguono e non nasce una nuova versione. I campi con lo stesso
nome di altre tabelle restano invariati. Vedi [Manuale dell’amministratore, Usata in](ADMIN_GUIDE.it.md#usata-in).

### Come invio un’e-mail al destinatario della fattura con un’elaborazione?

Nel modulo «Svolgimento» aggiungete sotto «Per risultato» il passo **«E-mail a …»**. I destinatari delle fatture
di solito non hanno un accesso a SAFT; «Persona dal campo» resta quindi vuoto, propone solo campi di tipo persona.
Inserite l’indirizzo sotto **«Indirizzo»** come segnaposto, anche tramite un collegamento, ad es.
`{{kontaktperson.email}}`; **«Indirizzo da campo»** propone i campi adatti. Chi approva l’elaborazione ha bisogno del
diritto «E-mail: inviare». L’invio avviene dopo il salvataggio di ogni risultato, non in una prova, e un’e-mail non si
può annullare. Vedi [Manuale dell’amministratore, capitolo 19](ADMIN_GUIDE.it.md#e-mail-e-passi-delicati).

### Il controllo avverte che nessuno approva prima di un’e-mail. Devo cambiare qualcosa?

No, è un avvertimento. Un’e-mail esce da SAFT e non si può annullare. In un processo che attende o si avvia da solo,
nessuno la guarda prima che parta. Se lo volete, mettete prima un passo per persone «Approva». Per un’elaborazione
l’anteprima è il controllo; l’avvertimento appare quando un’elaborazione invia senza anteprima o secondo un calendario
senza conferma.

### Come invio ogni settimana un rapporto per e-mail?

Con un’elaborazione senza selezione. Nel modulo «Svolgimento», sotto «Selezione», spegnete **«Selezionare record ed
elaborare ogni risultato»**. Sotto **«Prima»** aggiungete il passaggio **«Eseguire un rapporto»**: il rapporto, il
formato (Excel o CSV) e sotto «Come variabile» un nome, ad es. `presenza`. Segue **«E-mail a …»**; sotto **«Allegati»**
scegliete `presenza`. La pianificazione (ad es. ogni lunedì) si imposta come per ogni elaborazione. Un’elaborazione per
tutti usa solo rapporti condivisi dell’app. Vedi
[Manuale di amministrazione, capitolo 19](ADMIN_GUIDE.it.md#file-e-rapporti).

### Come faccio riferimento al rapporto nell’e-mail?

Con il nome dato sotto **«Come variabile»** in «Eseguire un rapporto», ad es. `presenza`. Nel testo dell’e-mail lo
scrivete con `@` tra doppie parentesi graffe: `{{@presenza.count}}` inserisce il numero di righe, `{{@presenza.file}}` il
nome del file. Sotto «Allegati» scegliete il nome dalla lista. I valori delle singole righe, come nome e tasso di
presenza per allievo, non sono variabili; si trovano nel file allegato. Per inviare un’e-mail solo se il rapporto trova
qualcosa, mettetela in una **Condizione** `@presenza.count > 0`.

### Come esporta regolarmente dati un’elaborazione e invia il file?

Nel modulo «Svolgimento» sotto **«Prima»** con il passaggio **«Esportare dati»**: tabella, formato, a scelta una
condizione, **«Attendere la fine»** attivato e sotto «Come variabile» un nome, ad es. `export`. Segue **«E-mail a …»**
con `export` sotto **«Allegati»**; la pianificazione si imposta come per ogni elaborazione. La tabella deve avere
**«Consenti esportazione»** nei suoi dati di base. Vedi
[Manuale di amministrazione, capitolo 19](ADMIN_GUIDE.it.md#esportazioni-importazioni-e-lavori).

### Da dove prende un’elaborazione il file per un’importazione?

Dal campo file di un record dell’app. Si è rivelata utile una tabella apposita, ad es. «File di importazione», con un
campo file e un record per scopo («Elenco fornitori»). Caricate lì il file e avviate l’elaborazione con questo record
come parametro, oppure indicatelo in modo fisso nel passaggio **«Importare dati»**. Le regole di verifica della
tabella valgono; con la revoca i record importati finiscono nel cestino. Una cartella o SFTP come fonte non esiste
ancora.

### Come crea un’elaborazione un report e lo aggancia al menu?

Nel modulo «Svolgimento» sotto **«Prima»**: **«Creare un report»** con il modello sotto «Come copia di», un nome come
`Fatturato {{param(trimestre)}}` e sotto «Come variabile» p. es. `nuovo`. Sotto **«Creare una voce di menu»** con la
denominazione `{{@nuovo.title}}` e la destinazione `@nuovo`; senza gruppo la voce va sotto «Report». Un’elaborazione
per tutti ha bisogno per questo dell’approvazione; il report è condiviso e appartiene alla persona che approva. Con la
revoca entrambi vengono eliminati finché sono invariati. Un’elaborazione non elimina un report a cui puntano ancora
una voce di menu o un’altra elaborazione attiva. Vedi
[Manuale dell’amministratore, capitolo 19](ADMIN_GUIDE.it.md#report-e-voci-di-menu).

### L’assistente può ricordarmi qualcosa più tardi?

Sì. In **Assistente · Dati** chiedete p. es. «Ricordami questa fattura fra due settimane e chiedimi allora se
sollecitare». L’assistente propone un **processo** che attende, poi vi chiede e modifica qualcosa solo dopo il vostro
sì. Nulla cambia prima dell’approvazione; approvando scegliete **«In esecuzione fino al»**, al massimo 30 giorni.
Vedere [manuale utente 4.22](USER_GUIDE.it.md#422-processi-con-lassistente).

### Il mio processo dell’assistente è «Sospeso: durata o diritto».

SAFT l’ha trattenuto perché la **durata** è scaduta, il vostro account è disattivato o nell’app vi manca il diritto
*Assistente IA: lavorare con i dati*; la pagina indica il motivo. Con **«Prosegui»** scegliete una nuova fine (al
massimo 30 giorni da oggi) e il processo continua. Se manca un diritto, chiedete prima all’amministrazione.
Interrompere è sempre possibile. Vedere [manuale utente 4.22](USER_GUIDE.it.md#422-processi-con-lassistente).

### L’assistente può mandarmi un report o un sollecito per e-mail?

Sì. Chiedete in **Assistente · Dati**, ad es. «Mandami il report delle fatture aperte come file». Nella prova la
proposta mostra a quanti indirizzi andrebbero e-mail e quali file si creerebbero; non viene inviato nulla.
All’approvazione **«Inviare al massimo questo numero di e-mail»** è a **0**: impostate il numero ad almeno 1,
altrimenti non esce nulla. Le e-mail vanno solo a voi o a indirizzi da campi dei record, gli allegati solo a voi.
Vedere [manuale utente 4.22](USER_GUIDE.it.md#422-processi-con-lassistente).

### Perché un processo dell’assistente mi chiede di nuovo prima di eliminare?

Fra l’approvazione e l’eliminazione possono passare giorni. Un processo dell’assistente deve quindi chiedervi di nuovo
prima di ogni passo delicato dopo un’attesa (eliminare, modificare tutti i record che una condizione individua); senza
questa domanda SAFT non accetta la proposta. La domanda compare allora in **I miei compiti**. Compiti e notifiche a voi
non sono delicati.

## Backup e ripristino

### Al salvataggio SAFT segnala che è in corso il backup dell’app.

Durante il backup di un’app, questa è solo in lettura per tutti – pochi secondi per le app piccole, alcuni minuti per
quelle grandi. I dati inseriti restano nel modulo: attenda un momento e salvi di nuovo. Lettura, report ed esportazione
continuano durante il backup, le altre app non sono toccate. Il backup pianificato avviene di solito di notte. Vedi
[Manuale di amministrazione, capitolo 15](ADMIN_GUIDE.it.md#15-app-applicazioni-specialistiche).

### Come recupero uno stato precedente dei dati dopo un errore?

Di fabbrica SAFT esegue ogni notte il backup dei dati di ogni app separatamente, e anche prima di ogni aggiornamento e
rimozione di un’app. L’elenco si trova presso l’app in **Backup** (diritto *App: eseguire backup*). Le singole
modifiche si annullano nella cronologia del record, una modifica multipla in «Ultime modifiche multiple». Il super-admin riporta
un’intera app allo stato di un backup in **Backup → Ripristina …**: l’anteprima mostra prima cosa cambia e quale lavoro
dopo il backup va perso; le altre app restano intatte e lo stato attuale viene salvato prima. Vedi
[Manuale di amministrazione, capitolo 15](ADMIN_GUIDE.it.md#15-app-applicazioni-specialistiche).

### Un’app è bloccata perché viene ripristinata.

Mentre il super-admin ripristina i dati di un’app da un backup, l’app è bloccata per tutti: le sue tabelle mostrano
«Ripristino in corso», le sue voci di menu mancano, report e riquadri sui suoi dati ne indicano il motivo. Di solito
dura alcuni minuti; dopo è tutto di nuovo lì, allo stato del backup. Reinserisca poi quanto registrato dopo il backup
– l’anteprima del ripristino indica all’amministrazione chi è interessato. Le altre app funzionano normalmente. Vedi
[Manuale di amministrazione, capitolo 15](ADMIN_GUIDE.it.md#15-app-applicazioni-specialistiche).

## Diritti sulle righe: record di una persona

### Come assegno i record a una persona?

Nel designer di tabelle create un campo di tipo **Utente**, ad es. *Responsabile*. Nel modulo scegliete la persona fra
gli utenti attivi con un ruolo nell’app; con «Precompila con chi crea il record» vi compare automaticamente chi crea il
record. Nell’elenco trovate i vostri record con il filtro **«(io)»**. A differenza di *Creato da* il campo si può
modificare, ad es. quando un ordine passa ad altri. Un’analisi con il filtro **«sono io»** sul campo mostra a
ciascuno i propri record; nell’importazione indicate l’e-mail o il nome della persona. Vedere
[Manuale di amministrazione, capitolo 4](ADMIN_GUIDE.it.md#4-designer-di-tabelle).

### Non vedo tutti i record.

Se sopra la tabella compare **«Vista limitata (ruolo …)»**, il vostro ruolo può vedere solo determinati record – per
esempio i vostri corsi o i clienti della vostra regione. Elenco, tabelle di dettaglio, esportazione, report e documenti
mostrano la stessa selezione, e le relazioni propongono solo record visibili. La condizione la stabilisce
l’amministrazione nel ruolo; lì può verificare con il *conteggio di prova* quanti record vedete. Se vi manca un record,
rivolgetevi alla vostra amministrazione. Vedere
[Manuale di amministrazione, capitolo 2](ADMIN_GUIDE.it.md#2-ruoli-e-diritti).

### Al salvataggio compare «Dopo questa modifica non potresti più modificare il record».

Il vostro ruolo può modificare solo determinati record (vedi sopra), e dopo la vostra modifica il record non ne farebbe
più parte – ad es. perché assegnate a un cliente un’altra regione. Non è stato salvato nulla. I passaggi ad altri li
fa l’amministrazione o un ruolo senza restrizione. Lo stesso controllo vale alla creazione («Non puoi creare questo
record così»), all’importazione (il messaggio indica la riga, non viene importato nulla), alla modifica multipla e
all’annullamento. «Il record collegato non è visibile per te» significa: il collegamento scelto punta a un record che
il vostro ruolo non vede. Vedere
[Manuale di amministrazione, capitolo 2](ADMIN_GUIDE.it.md#2-ruoli-e-diritti).

### Perché in alcuni record mancano «Modifica» o «Elimina»?

Il vostro ruolo può modificare o eliminare solo determinati record, anche se può vederne di più – per esempio vedere
tutti i corsi, ma modificare solo i corsi individuali. **Modifica**, **Elimina** e **Ripristina** compaiono allora solo
sui record che potete modificare, nell’elenco, nei dettagli e nelle tabelle di dettaglio; potete visualizzare tutti i
record visibili. La condizione la stabilisce l’amministrazione nel ruolo («Modificare ed eliminare solo se …»). Vedere
[Manuale di amministrazione, capitolo 2](ADMIN_GUIDE.it.md#2-ruoli-e-diritti).

### Come vede ogni persona solo i clienti della propria regione?

Gestire la regione come normale campo dell’app presso la persona, p. es. in una tabella *Collaboratori* con un campo
di tipo **Utente**. Nel ruolo, sotto i diritti sulle righe di *Clienti*, scrivere
`regione = me('collaboratori').regione`: `me()` è il record di *Collaboratori* il cui campo utente indica la persona
connessa. Chi non ha un tale record non vede clienti tramite questa condizione. Le eccezioni per la direzione si
scrivono con `has_role('Direzione') or …`. Nell’editor entrambi compaiono sotto «Proprio record» e «Ruoli dell’app».
Vedere [Guida amministratore, capitolo 2](ADMIN_GUIDE.it.md#2-ruoli-e-diritti).

## Ruoli e amministrazione di un’app

### Che cosa sono i nuovi profili come admin-system?

Dalla versione 0.15 i diritti di sistema – ad es. «Utenti: modificare», le impostazioni o le connessioni al database –
valgono solo tramite un profilo (un ruolo senza app). Se un ruolo di un’app conteneva tali diritti, l’aggiornamento li
ha spostati in un nuovo profilo che termina con *-system* (ad es. *admin-system*) e lo ha dato alle stesse persone e
agli stessi gruppi SSO. Per le persone non cambia nulla. I profili si trovano sotto *Utenti e accesso › Profili*; lì
potete rinominare il profilo o unirlo a un altro profilo.
Vedi [Manuale di amministrazione, capitolo 2](ADMIN_GUIDE.it.md#2-ruoli-e-diritti).

### Nell’amministrazione vedo solo le voci di un’app.

I vostri diritti di amministrazione (ad es. Table-Designer, menu, attività pianificate) provengono da un ruolo di
un’app e valgono solo lì: tabelle, menu, collegamenti, attività e lavori di altre app mancano, e la scelta dell’app
mostra solo le vostre app. Chi deve amministrare tutte le app ha bisogno dei diritti tramite un profilo (ruolo senza
app). Vedi [Manuale di amministrazione, capitolo 2](ADMIN_GUIDE.it.md#2-ruoli-e-diritti).

### Perché in un ruolo della mia app mancano i diritti sugli utenti?

Utenti, impostazioni, connessioni al database, plugin e registri sono diritti di sistema. Valgono solo tramite un
profilo (un ruolo senza app) e perciò non compaiono in «Autorizzazioni» per un ruolo con app. Se un profilo ha tali
diritti e lo si converte in un ruolo di un’app, vengono rimossi (la finestra di dialogo li nomina). Chi gestisce i ruoli di un’app assegna solo
diritti di quell’app. Vedi [Manuale di amministrazione, capitolo 2](ADMIN_GUIDE.it.md#2-ruoli-e-diritti).

### Come do a delle persone un ruolo della mia app?

Aprite il ruolo in *Ruoli* e scegliete «Aggiungi persona» nella scheda **Membri**; la ricerca comprende tutte le persone
attive, per nome o e-mail. Vi serve il diritto «Ruoli: assegnare» in questa app (oltre a «Ruoli: visualizzare»). Solo
l’amministrazione centrale può creare account. **Persone dell’app** sopra l’elenco dei ruoli mostra chi ha quale ruolo.
Vedi [Manuale di amministrazione, capitolo 2](ADMIN_GUIDE.it.md#2-ruoli-e-diritti).

### Dove trovo in un ruolo il diritto di avviare un’elaborazione?

La scheda **Autorizzazioni** ha due gruppi: i **diritti generali**, presenti in ogni app, e i **diritti di questa
app** con «Avviare l’elaborazione», «Esegui regola» e «Avviare il processo» per definizione e i diritti dei plugin
dell’app. Ogni gruppo ha il proprio campo di ricerca.
