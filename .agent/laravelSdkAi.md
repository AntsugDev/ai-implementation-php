# Laravel AI – Human Tool Approval

## 1. Obiettivo

Abbiamo implementato un meccanismo di **Human Tool Approval**, ovvero un sistema nel quale l'esecuzione di determinati tool richiede l'autorizzazione esplicita dell'applicazione o dell'utente.

Nel nostro progetto abbiamo distinto due categorie di operazioni:

- **Operazioni consultive:** recuperano informazioni, verificano disponibilità, elaborano preventivi. Possono essere eseguite senza chiedere autorizzazione.
- **Operazioni mutative:** modificano lo stato dell'applicazione o del database. Richiedono un'approvazione esplicita.

Nel nostro caso, il tool `FinalTool` crea un ordine nel database. Per questo motivo abbiamo deciso di proteggerlo con un'approvazione.

Il principio fondamentale è:

> L'LLM decide quando proporre un'operazione, ma non ha l'autorità di autorizzarne autonomamente l'esecuzione.

L'applicazione mantiene il controllo sulle operazioni che modificano i dati.

---

## 2. I componenti coinvolti

### 2.1 Approvable

L'interfaccia `Approvable` dichiara che un tool può richiedere un'approvazione prima di essere eseguito.

Nel nostro `FinalTool`:

```php
class FinalTool implements Tool, Approvable
{
    use InteractsWithApprovals;

    // ...
}
```

Implementando `Approvable`, il tool comunica al framework che la sua esecuzione è soggetta al meccanismo di approvazione.

### 2.2 InteractsWithApprovals

Il trait `InteractsWithApprovals` mette a disposizione il comportamento necessario per interagire con il sistema di approvazione di Laravel AI.

Non dobbiamo implementare manualmente tutta la gestione delle richieste sospese: è il framework a occuparsi del ciclo di vita dell'approvazione.

### 2.3 Decision

La classe `Decision` rappresenta la scelta effettuata dall'applicazione.

Le due possibilità principali sono:

```php
Decision::approve();
```

Autorizza l'esecuzione del tool.

```php
Decision::reject('Ordine non approvato');
```

Rifiuta l'esecuzione del tool, restituendo al framework il motivo del rifiuto.

Attenzione: creare un oggetto `Decision` non esegue né autorizza materialmente il tool. La decisione deve essere consegnata al framework attraverso il successivo prompt.

### 2.4 Decisions

`Decisions::from()` permette di costruire la struttura delle decisioni da inviare a Laravel AI.

Ogni decisione deve essere associata all'identificativo della relativa tool call.

Esempio:

```php
$decisions = [
    $approval->id => Decision::approve(),
];
```

Possiamo avere più approvazioni pendenti, quindi la struttura è una mappa di ID e decisioni.

---

## 3. Il flusso di esecuzione

Il flusso che abbiamo implementato è il seguente:

1. L'utente invia una richiesta all'agente.
2. L'LLM elabora la richiesta e utilizza i tool necessari.
3. Quando viene richiesta l'esecuzione di `FinalTool`, Laravel AI rileva che il tool richiede un'approvazione.
4. Il framework sospende l'esecuzione e restituisce una risposta contenente le approvazioni pendenti.
5. La nostra applicazione intercetta le approvazioni.
6. L'applicazione mostra all'utente il riepilogo dell'operazione e chiede conferma.
7. L'applicazione costruisce una `Decision` per ogni approvazione.
8. Le decisioni vengono inviate al framework tramite `continue()`.
9. Laravel AI riprende il ciclo di generazione e risolve le tool call.
10. Se l'approvazione è positiva, il framework esegue il metodo `handle()` del tool. Se è negativa, il tool non viene eseguito.

Schema semplificato:

```text
USER
  |
  v
AGENT / LLM
  |
  v
TOOL CALL: FinalTool
  |
  v
Laravel AI verifica Approvable
  |
  v
APPROVAL PENDING
  |
  v
APPLICATION
  |
  v
Richiesta conferma all'utente
  |
  v
Decision::approve() / Decision::reject()
  |
  v
Decisions::from()
  |
  v
continue(conversationId)->prompt(...)
  |
  v
Laravel AI riprende l'esecuzione
  |
  +------ APPROVE ------> FinalTool::handle()
  |                            |
  |                            v
  |                       Creazione ordine
  |
  +------ REJECT -------> Tool non eseguito
```

---

## 4. Intercettare le approvazioni

Nel nostro command `AiTestingChat.php` abbiamo utilizzato:

```php
if ($response->hasPendingApprovals()) {
    // Gestione delle approvazioni
}
```

Questo controllo permette di verificare se la risposta dell'agente contiene operazioni in attesa di autorizzazione.

Le approvazioni sono disponibili attraverso:

```php
$response->pendingApprovals
```

Si tratta di una collection che può contenere una o più richieste.

Ogni approvazione ha un proprio identificativo (`id`), che utilizzeremo per associare la decisione corretta alla relativa operazione.

### Gestione di più approvazioni

La nostra implementazione raccoglie prima tutte le decisioni:

```php
$decisions = [];

foreach ($response->pendingApprovals as $approval) {

    $confirm_question = ReadResponse::conferma_ordine(
        $approval->arguments
    );

    $confirm = $this->confirm($confirm_question, true);

    $decisions[$approval->id] = $confirm
        ? Decision::approve()
        : Decision::reject('Ordine non approvato');
}
```

Successivamente inviamo tutte le decisioni insieme:

```php
$response = $agent
    ->continue($conversationId, as: $user)
    ->prompt(Decisions::from($decisions));
```

È importante chiamare `continue()` una sola volta dopo aver raccolto tutte le decisioni, anziché riprendere la conversazione a ogni iterazione del ciclo.

---

## 5. Perché utilizziamo continue()

Quando Laravel AI sospende un'esecuzione in attesa di approvazione, non possiamo semplicemente effettuare una nuova richiesta indipendente.

Dobbiamo riprendere la conversazione nella quale è stata generata la tool call.

Per questo utilizziamo:

```php
$agent->continue($conversationId, as: $user)
```

I due parametri hanno ruoli distinti:

- `$conversationId` identifica la conversazione da riprendere.
- `$user` identifica il partecipante associato alla conversazione.

Successivamente:

```php
->prompt(Decisions::from($decisions));
```

consegna le decisioni al framework, che può così riprendere il ciclo di esecuzione.

**Non stiamo creando una nuova conversazione: stiamo continuando quella precedente, mantenendo il contesto necessario a risolvere le tool call sospese.**

---

## 6. Il problema incontrato: ApprovalMismatchException

Durante i test abbiamo incontrato:

```text
Laravel\Ai\Exceptions\ApprovalMismatchException

Approval decisions do not match the pending tool calls.
```

Inizialmente sembrava un problema relativo all'identificativo dell'approvazione.

Avevamo verificato che:

- l'ID dell'approvazione fosse corretto;
- lo stesso ID fosse presente nell'array `$decisions`;
- la decisione fosse costruita correttamente.

Eppure il framework continuava a generare l'eccezione.

### 6.1 La causa reale

Il problema era nel nostro `BaseAgent`.

Avevamo implementato:

```php
public function messages(): iterable
{
    return [];
}
```

Il nostro agente utilizzava anche il trait:

```php
use RemembersConversations;
```

Questo trait si occupa di recuperare e gestire la cronologia delle conversazioni.

Il metodo `messages()` personalizzato interferiva con questo comportamento, restituendo una cronologia vuota.

Di conseguenza, quando riprendevamo la conversazione attraverso `continue()`, Laravel AI non riusciva a recuperare correttamente le tool call precedentemente sospese.

### 6.2 Perché l'errore era ingannevole

Nel sorgente di Laravel AI, il metodo `validateApproval()` verifica le decisioni confrontandole con le tool call pendenti recuperate dalla cronologia.

In particolare, il framework controlla:

- quali tool call risultano ancora pendenti;
- quali ID sono presenti nelle decisioni;
- se esistono decisioni riferite a chiamate già risolte;
- se mancano decisioni per chiamate che richiedono approvazione.

Quindi avere l'ID corretto nell'array `$decisions` non è sufficiente: quell'ID deve corrispondere a una tool call effettivamente presente nella cronologia utilizzata dal framework.

### 6.3 La soluzione

Abbiamo rimosso completamente il metodo personalizzato:

```php
public function messages(): iterable
{
    return [];
}
```

Lasciando al trait `RemembersConversations` la gestione della cronologia.

Dopo questa modifica, il meccanismo di approvazione ha funzionato correttamente.

**Lezione importante:** quando utilizziamo funzionalità di persistenza e conversazione fornite dal framework, dobbiamo prestare attenzione ai metodi che potrebbero sovrascriverne il comportamento.

---

## 7. Chi fa cosa?

È importante mantenere separate le responsabilità.

| Componente | Responsabilità |
|---|---|
| LLM | Decide quando richiamare un tool |
| Agent | Definisce strumenti e comportamento dell'agente |
| Approvable | Dichiara che un tool può richiedere approvazione |
| InteractsWithApprovals | Integra il tool con il sistema di approvazione |
| Application | Chiede conferma e decide se autorizzare |
| Decision | Rappresenta l'esito della decisione |
| Decisions | Consegna al framework le decisioni associate agli ID |
| Laravel AI | Sospende, riprende e risolve le tool call |
| FinalTool | Esegue materialmente la creazione dell'ordine |

La separazione delle responsabilità è fondamentale:

- L'LLM non autorizza le operazioni.
- Il tool non deve chiedere direttamente conferma all'utente.
- L'applicazione mantiene il controllo sulle autorizzazioni.
- Il framework gestisce la sospensione e la ripresa dell'esecuzione.

---

## 8. Cosa abbiamo imparato

Con questa implementazione abbiamo approfondito alcuni concetti importanti:

1. **Human-in-the-loop:** l'intervento umano può essere inserito nel flusso di esecuzione di un agente.
2. **Tool lifecycle:** un tool non deve necessariamente essere eseguito immediatamente dopo essere stato richiesto dall'LLM.
3. **Conversation persistence:** per riprendere correttamente un'esecuzione sospesa è indispensabile mantenere la cronologia della conversazione.
4. **Tool call ID:** gli identificativi delle chiamate sono fondamentali per associare le decisioni alle operazioni corrette.
5. **Separation of concerns:** l'LLM propone, l'applicazione autorizza, il tool esegue.
6. **Debugging del framework:** quando un comportamento non è chiaro, leggere il sorgente del framework permette di capire quali verifiche vengono effettuate realmente.

---

## 9. Conclusione

Abbiamo implementato il primo meccanismo di autorizzazione esplicita del nostro agente.

Il risultato è un flusso nel quale l'agente può preparare un ordine e proporre la sua creazione, ma non può modificare il database senza che l'applicazione abbia prima raccolto una decisione positiva.

Questo è un passaggio importante nello sviluppo di sistemi agentici: non basta che un agente sappia utilizzare gli strumenti, deve anche operare entro limiti e autorizzazioni definiti dall'applicazione.

**Principio da ricordare:**

> L'autonomia dell'agente non deve coincidere con l'autonomia di autorizzazione delle operazioni che produce.
