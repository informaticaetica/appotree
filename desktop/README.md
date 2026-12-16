# Appotree Desktop 1.3.2

Crea un progetto con + APPO. Inserisci il nome per ottenere Aspirazione, Problema, Progetto con Azioni e Scadenze, Opportunità e Diario dei progressi. Scrivi [[Titolo]] o scegli [[ Link ]]. Apri la destinazione dalla barra sopra il testo. Con più titoli uguali scegli il percorso. Dopo una rinomina aggiorna i riferimenti testuali. Trascina la maniglia ⠿ sul centro di una riga per annidare o sui bordi per riordinare. Azzera la ricerca prima di spostare un ramo.

Windows 11 x64 e macOS 14+. Il quaderno personale funziona offline. Condiviso apre la pagina protetta nel browser. Per trasferire note fra dispositivi usa **Invia backup per email**: il file .appo è compresso, cifrato con la password del quaderno e prende il nome dal primo ramo con data e ora. Su Mac si apre una nuova email di Mail con il file allegato; su Windows il file viene salvato, mostrato in Esplora file e si apre una email da completare con l’allegato. Lo apri su un altro dispositivo con Importa backup. I link nelle note si aprono nel browser. Importare un backup sostituisce il quaderno attuale dopo la conferma.

## Importazione OPML

Scegli **Importa OPML**, apri un file .opml o .xml in UTF-8 e conferma il numero di nodi. I rami vengono aggiunti alla radice del quaderno personale senza sovrascrivere le note. Una seconda importazione crea nuove copie. Il testo proviene da _note, note o description. Gli indirizzi web vengono aggiunti come testo. Il salvataggio mantiene la cifratura del quaderno. Per conservare la formattazione usa il backup JSON.

## Windows

Scarica i pacchetti dalla sezione Artifacts della compilazione Windows in GitHub Actions. Usa il programma di installazione oppure estrai tutto lo ZIP portatile in una cartella scrivibile e avvia Appotree.exe. Serve Microsoft Edge WebView2 Runtime. I pacchetti includono .NET e non sono firmati.

La versione installata salva il quaderno in %LOCALAPPDATA%/Appotree/quaderno.json. Quella portatile usa Dati/quaderno.json accanto al programma. Conserva Dati quando aggiorni la versione portatile. Esporta copie separate del quaderno e attendi la conferma di salvataggio prima di scollegare il disco.

Per compilare da una copia pulita usa PowerShell 7, .NET SDK 10 e Inno Setup 6 con la lingua italiana. Esegui ./build.ps1. Il test di avvio usa un quaderno temporaneo.

## Mac

Apri Package.swift con Xcode oppure esegui zsh ./build.sh. Il quaderno personale rimane in ~/Library/Application Support/Appotree/quaderno.json. La firma è locale.

## Licenza

GPL-3.0-only. Vedi ../COPYING.txt.
