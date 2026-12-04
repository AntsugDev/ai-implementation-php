# Fase 1

Scopo di questa parte è quella di realizzare un piccolo FE per essere usato da quanto implementato sull'ai.
Non deve essere nulla di chè, ma semplicemente utile.

# Installazioni e richieste

- usare inertia sia lato larvel, sia lato vue

Se entrambi non sono installati procedere.

Quindi il sistema, non vive su api lato BE chiamate dal Fe, ma usa e sfrutta inertia come se fossero i file blade.

# Direttive

Procedere in autonomia e installare quanto dovuto.
Fai sempre un resoconto sotto ogni task, di quanto fatto.
Non soffermarti tanto sulla bellezza dell'UI, non interessa.
Cerca di rispettare quanto previsto da laravel per la creazione dei controller; nello specifico:
- usa il commando per creare i controller:
> php artisan make:controller ....

- usa *resource* nelle chiamate (index, store, update, show)

Lato Fe, crea componenti Common, in modo tale da usare su tutte le pagine che ti chiedo di creare.
Per quanto riguarda la sicurezza usa la sessione.

A ogni task fai le dovute verifiche e prima di procedere con il successivo, chiedi l'approvazione mia sul corretto funzionamento e sul raggiungimento dell'obiettivo prefissato.
Se ci sono errori o cosa da modificare, sarà io a dirtelo.

**Mi raccomando non toccare quello che è già stato creato, occupati solo di quello richiesto!**

# Task

## Task 1

- Installazione delle dipendenze e delle configurazioni per usare Inertia sia lato Be e sia lato Fe.
- Installazione di vue
- Installazione di vuetify o prime vue

## Task 2

- crea una login lato Fe
- crea il controller per la gestione della login, sia render alla vista, sia **post** per quanto si effettua la login

## Task 3

Devi creare una pagina tipo chat di chatgpt; ti spiego meglio:
- testo per domanda dell'utente
- testo per risposta dell'assistant

Così di continuo.
Fai in modo che ci sia sempre il focus sull'ultimo messaggio scritto dall'assistant (all'inizio).
Tieni conto che le risposte potrebbero essere Markdown, quindi nel testo che si vedrà fai un modo di renderlo leggibile.

Al momento su questa parte fermati così, poi vediamo se aggiungere altro.

## Task 4

Crea una pagina con una lista di dati relativa al modello [DatasetModel](app/Models/DatasetModel.php); devi esporre il dato e per ogni lista o all'inizio o alla fine,devi prevedere un pulsante "+".
Se non trovi dati puoi vedere [Dataset](app/Utility/Dataset.php)

Al click di questo pulsante, dovrai aggiungere in un *div (lista)* non tutta la riga, ma solamente quanto previsto alla colonna *Prodotto*; 
nel riguardo dell'aggiunta devi prevedere:
- un testo per inserire importi numerici(qauntità)
- un pulsante per rimuovere la riga

In fondo al div deve prevedere un pulsante, al cui click:
- verifica che per ogni prodotto inserito sia stata definita una quantità.
- deve essere creata una frase che contiene quanto segue:
> Si richiede l'ordine per: 
> farai una lista del nome prodotto e della quantità
> ecc. 

Una volta creata questa frase, devi ritornare alla pagina del task 3 e avviare in automatico la chat.

## Task 5

Creazione di una lista relativa al modello [Ordini](app/Models/Ordini.php)
Non sono previste azioni esponi solo il dato.
