# Appotree Web · Registro delle modifiche

Le versioni qui elencate riguardano la webapp. Le edizioni desktop e portatile seguono una numerazione separata.

## 1.4.1 · Appotree web + plugin WordPress · 16 dicembre 2026

- Installazioni anche su digireale.com: l'app usa l'archivio del sito che la ospita.
- Nuovo plugin WordPress "Appotree" (cartella wordpress-plugin/appotree): archivio dei quaderni e shortcode [appotree] per creare un'installazione in una pagina protetta da password, senza WPCode.

## 1.4.0 · Appotree web · 16 dicembre 2026

- Installazioni sul sito: una pagina di marcocostanzo.com protetta da password (per esempio /ae) apre e salva il quaderno nel proprio archivio sul sito. Ogni pagina ha un archivio separato; il quaderno resta cifrato nel browser con la password del quaderno.
- Salvataggio automatico sul sito pochi secondi dopo ogni modifica; se il sito non risponde l'app continua con la copia locale e riprova da sola. Le versioni a meno di 10 minuti l'una dall'altra vengono unite e se ne conservano 60 ("Versioni sul sito" in Altro).
- Modulo sul sito aggiornato: appotree-site-backup.php 1.1.0.

## 1.3.2 · Appotree web e desktop · 16 dicembre 2026

- Tema scuro per scrivere: pulsante ☾ Scuro / ☀ Chiaro in alto accanto a Focus (sul telefono in Altro). La scelta resta salvata sul dispositivo e vale anche in modalità Focus.

## 1.3.1 · Appotree web e desktop · 16 dicembre 2026

- Diventano link anche gli indirizzi scritti senza www, come miglioramento.com o lucilio.it/marco (non gli indirizzi email).
- Barra in alto: Invia backup per email, Schermo intero, Google Drive (solo web), OPML in, OPML out e Altro. Importa backup e Blocca sono ora in Altro.

## 1.3.0 · Appotree Desktop (Mac e Windows) · 16 dicembre 2026

- Stessa grafica blu notte e oro della versione web, con logo APPO incluso nell'app (funziona anche offline).
- **Invia backup per email**: file .appo compresso e cifrato, chiamato come il primo ramo con data e ora. Su Mac si apre una nuova email di Mail con il file allegato; su Windows il file viene salvato, mostrato in Esplora file e si apre una email da completare.
- Importa backup accetta i file .appo (e ancora .json).
- Link cliccabili nelle note: si aprono nel browser predefinito.
- Pulsante Focus e nome della nota aperta sempre in alto; interfaccia compatta quando la finestra è stretta.
- Il backup su Google Drive resta solo nella versione web, perché richiede l'indirizzo del sito.

## 1.3.0 · Appotree portatile (appotree.html) · 16 dicembre 2026

- Grafica più semplice in blu notte con il logo APPO. In alto restano Focus, Invia backup per email, Importa backup e Blocca; le altre funzioni sono nel menu **Altro**.
- In alto è sempre in evidenza il nome della nota aperta, anche nella scheda del browser.
- Pulsante **◎ Focus** sempre visibile nella barra in alto.
- Gli indirizzi web scritti o incollati in una nota (`https://…`, `www.…`) diventano link cliccabili. Alt + clic per modificarne il testo.
- **Invia backup per email**: backup compresso (gzip) e cifrato (AES-256-GCM), con nome del primo ramo seguito da data e ora (`.appo`).
- Password obbligatoria per aprire il quaderno e scheda **Sicurezza** con la cifratura usata.
- Markdown nelle note, importazione di file `.md` e modalità focus.

## 1.2.0

- Scrivi `[[Titolo]]` per collegare una nota. Se il titolo compare più volte, scegli il percorso. Dopo una rinomina correggi i riferimenti nel testo.
- Trascina un ramo dalla maniglia ⠿. Il centro della riga lo inserisce come figlio, i bordi lo spostano prima o dopo. Azzera la ricerca prima di spostare i nodi.
- Con **+ APPO** crea un progetto guidato con azioni, scadenze e diario.
- [Aggiornamento del client Web dalla 1.1.0](Appotree-Web-1.2.0-aggiornamento.zip). Leggi AGGIORNAMENTO.txt prima di aggiornare. Il pacchetto richiede un server 1.1.0 esistente.

## 0.9.6 · 13 dicembre 2026

- Separata l’amministrazione degli account dagli spazi personali. Il pannello `/?admin=1` mostra richieste beta, stato di attivazione e ultimo accesso.
- L’amministratore può registrare un indirizzo e inviare un link monouso valido 48 ore. Il destinatario sceglie la password. Il reinvio sostituisce il link precedente.
- Resta disponibile il codice manuale. La conferma del server di posta indica che ha accettato il messaggio. La consegna in casella va verificata.

## 0.9.5

- Aggiunte anteprima e ripristino di titolo e testo dal menu della nota. Fino a dieci versioni precedenti per nota, secondo la capacità disponibile.
- Inclusa la cronologia nei backup e negli spazi cifrati.

## 0.9.4

- Versione beta in evidenza sulla home e modulo per richiedere l’accesso.
- Elenco delle richieste riservato agli amministratori.

## 0.9.3

- Cestino per ogni spazio con recupero dei rami e delle sottonote entro 30 giorni. Le voci scadute vengono eliminate al salvataggio successivo.

## 0.9.2

- Home pubblica con accesso e istruzioni di installazione per iPhone, iPad, Android e computer.

## 0.9.1

- Riflesso sulla scritta APPO e aggiornamento delle icone installabili.

## 0.9.0

- Nuova grafica blu e oro con i due cigni e il marchio APPO.

## 0.8.2

- Installazione come webapp su smartphone e desktop. Guida all’installazione e consultazione offline della guida pubblica.

## 0.8.1

- Guida illustrata per cellulare e computer e collegamento all’assistenza WhatsApp.

## 0.8.0

- Avviso da accettare, suggerimenti, schema APPO iniziale e backup dello spazio con un pulsante.
- Script per copie giornaliere con verifica SHA-256 e conservazione di sette giorni. Richiede la configurazione di cron.

## 0.7.0

- Sincronizzazione delle modifiche compatibili e copie da confrontare in caso di conflitto.

## 0.6.0

- Spazi personali e condivisi, registro degli accessi e limite di 100.000 caratteri per nota.

## 0.5.0

- Prima versione web multiutente con accesso, inviti e salvataggio online degli spazi.
