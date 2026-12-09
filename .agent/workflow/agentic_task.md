# Creazione di un progetto di agentic ai

Scopo di questo file è di creare le varie fasi per la creazione del nostro modello di agentic AI, il tutto partendo da un
esempio pratico di realizzazione.

## Obiettivo

Lo scopo è quello di creare un ordine denominato **Carello della spesa**, dove l'obiettivo primario è la soddisfazione del cliente; nel dettaglio, il processo dovrebbe creare un ordine partendo da una richiesta 
che contenga prodotti e quantità, rispettando come condizione primaria:

**Che l'ordine rappresenti la miglior soluzione proposta (preventivi), in base ai prodotti presenti in magazzino, le quantità, il prezzo e le possibili combinazioni**

## Stack

Per creare questo progetto, stiamo usando *Laravel* e il plugin relativo all'AI.

## Dettagli

Il progetto si dovrebbe comporre di una serie di passi:

1. definizione di un dataset di dati (già presente)
2. definizione dei campi fondamentali per raggiungere l'obiettivo:
   - prodotto
   - quantità disponibili
   - prezzo
   - marca
3. definizione dei vari stati/workflows che il processo dovrebbe avere
4. definizione delle funzionalità
5. definizione dell'autonomia 
6. definizione e gestione delle eccezioni

### Funzioni

Le funzioni sono 4:

- *FnCheck*, la funzione attraverso cui si verifica se i prodotti e le quantità richieste siano presenti
- *FnPre*, la funzione che crea la lista dei preventivi; dipende dalla funzione precedente, in quanto in caso di assenza di un prodotto o di quantità ridotte, i preventivi possono essere diversi da quelli attesi
- *FnBest*, estrapolazione e/o ordinamento dei/l preventivi/o migliori; dipende dalla funzione precedente
- *FnOrder*: la funzione che creerà l'ordine


### Stati/Workflow

La definizione degli stati parte con la richiesta (*Start*) e termina con il raggiungimento del goal (*End*); di seguito una definizione dei quelli che potrebbe essere gli stati:

In generale, se in uno stato c'è un eccezione vincolante, che non permette d proseguire, si tenta sempre di riprovare (per un massimo di tre volte), anche passando ad uno stato precendente.
Se anche quest'ultimo passagio non porta a esiti positivi, allora il processo dovrebbe terminare e giungere allo stato **End**, mostrando l'eccezione occorsa.


- **Start**: Stato iniziale
- **First LLM**: Richiesta inviata al LLM; da questo stato si può passare a uno di questi stati: **ExceptionOne**; **Fn1**
- **Exception**:Si è verificato un eccezione
- - **Fn1**: Funzione (se presente nella response delle LLM) per verificare se esistono i prodotti e se le quantità richieste siano disponibili; se ci fossero eccezioni (da definire al momento), si può pensare di riprovare prima la funzione e/o ripassare al punto precedente; altrimenti se nessuna soluzione ha portato a risultati si passa direttamente a **End**
- **NextOne**: Se la Fn1 ha risposto positivamente, viene richiamata LLM, che (in linea teorica), dovrebbe poter, nella propria risposta incluso la funzione 2
- **Fn2**: la funzione di creazione dei preventivi; 
- **NextTwo**:Dato il risultato della funzione 2, lo rimando alla LLM, che potrebbe scegliere di includere nella propria risposta la funzione 3
- **Fn3**: la funzione di scelta migliore tra i preventivi sopra
- **NextTree**: Dato il risultato della funzione 3, lo rimando alla LLM, che potrebbe scegliere di includere nella propria risposta la funzione 3
- **Next**: in autonomia, il processo potrebbe decidere che il *goal* non è stato raggiunto e ricominciare il ciclo o parte di esso
- **Approved**: in questo stato prima di creare l'ordine, viene chiesta conferma all'utenza
- **Fn4**: Creazione dell'ordine
- **PreEnd**: il risultato della funzione 4, viene rimandato a LLM per la fase finale
- **End**: stato finale

---

---


### Regola: ricerca e sostituzione dei prodotti equivalenti

In caso di disponibilità insufficiente del prodotto richiesto, l'agente deve cercare autonomamente nel catalogo uno o più prodotti alternativi equivalenti, con l'obiettivo di soddisfare integralmente la quantità richiesta dall'utente.

Un prodotto può essere considerato equivalente esclusivamente se rispetta la categoria merceologica, la tipologia, la composizione e le caratteristiche fondamentali del prodotto originale.

**Vincoli obbligatori:**
- La categoria e la tipologia del prodotto devono rimanere invariate.
- La composizione e le caratteristiche fondamentali devono essere compatibili con il prodotto richiesto.
- Non sono ammesse sostituzioni che alterino le caratteristiche essenziali del prodotto (ad esempio, pasta integrale al posto di pasta di semola di grano duro).
- La marca può variare liberamente.
- Il prezzo può variare e deve essere considerato nella successiva fase di generazione e confronto dei preventivi.
- Il formato delle confezioni può variare, purché la quantità complessiva richiesta venga rispettata.
- È consentito combinare più marche e prodotti equivalenti per raggiungere la quantità richiesta.

**Autonomia:**

L'agente può effettuare autonomamente la ricerca, la sostituzione e la combinazione dei prodotti equivalenti, senza richiedere preventivamente l'autorizzazione dell'utente.

L'autonomia riguarda esclusivamente la composizione della soluzione e la generazione dei preventivi. La creazione effettiva dell'ordine rimane subordinata all'approvazione esplicita dell'utente.


# System

- Ruolo: agente per la gestione degli acquisti.
- Goal: preparare il miglior ordine possibile in base alla richiesta dell'utente e alla disponibilità del magazzino.
- Regole: ricerca di prodotti equivalenti, mantenimento delle quantità, possibilità di combinare marche.
- Autonomia: ricerca, sostituzione e composizione dei preventivi.
- Limitazioni: non può creare un ordine senza approvazione.

### Regola: completamento del Goal e disponibilità dei preventivi

Il Goal è considerato raggiunto quando l'agente individua almeno una soluzione d'acquisto valida che soddisfi integralmente le richieste dell'utente e tutti i vincoli obbligatori definiti.

Non è necessario generare più preventivi per considerare completata la fase di preparazione dell'acquisto.

**Comportamento previsto:**
- Se vengono individuate più soluzioni valide, l'agente le confronta e seleziona quella migliore secondo i criteri di ottimizzazione definiti.
- Se viene individuata una sola soluzione valida, l'agente la considera sufficiente e procede alla presentazione del preventivo.
- Se non viene individuata alcuna soluzione valida, il Goal non è raggiunto e l'agente deve valutare eventuali strategie alternative consentite dalle regole operative.
- Se nessuna strategia consente di soddisfare i vincoli obbligatori, l'agente deve comunicare all'utente l'impossibilità di completare la richiesta.

Il raggiungimento del Goal nella fase di preparazione non autorizza automaticamente la creazione dell'ordine, che rimane subordinata all'approvazione esplicita dell'utente.

### Regola: ottimizzazione e selezione del miglior preventivo

L'agente deve confrontare i preventivi validi attraverso un sistema di valutazione multi-criterio basato su pesi fissi, definiti preventivamente a livello applicativo.

I criteri iniziali e i relativi pesi sono:

| Criterio | Peso |
|---|---:|
| Prezzo | 50% |
| Marca | 30% |
| Quantità | 20% |
| **Totale** | **100%** |

Ogni preventivo riceve un punteggio da 0 a 100 per ciascun criterio. Il punteggio complessivo viene calcolato mediante una media ponderata.

**Vincoli e modalità operative:**
- La quantità richiesta deve essere sempre soddisfatta integralmente. È un vincolo obbligatorio e non può essere compensato dagli altri punteggi.
- Il criterio quantità valuta la precisione della quantità proposta rispetto a quella richiesta.
- Il criterio marca valuta la corrispondenza alle marche preferite o richieste, nel rispetto delle regole di equivalenza.
- Il criterio prezzo favorisce il preventivo economicamente più conveniente.
- Il preventivo con il punteggio complessivo più alto viene selezionato come soluzione migliore.
- In caso di punteggio equivalente, viene privilegiato il preventivo con il prezzo totale inferiore.

I pesi rimangono fissi nella prima versione del progetto. La possibilità di modificarli dinamicamente in base alle preferenze dell'utente potrà essere introdotta in una successiva evoluzione.


Ciclo operativo
1. Riceve la richiesta e crea l'Agent State.
2. Interpreta la richiesta e definisce il Goal.
3. Crea i task e le relative dipendenze.
4. Esegue i task disponibili.
5. Registra risultati ed eventuali errori.
6. Valuta se il Goal è stato raggiunto.
7. Se necessario, crea nuovi task o modifica il piano.
8. Termina oppure attende un intervento umano.
