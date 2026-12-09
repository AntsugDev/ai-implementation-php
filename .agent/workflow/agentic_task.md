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



