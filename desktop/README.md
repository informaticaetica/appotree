# Appotree Desktop 0.3.0

Windows 11 x64 e macOS 14+. Il quaderno personale funziona offline. Condiviso apre la pagina protetta nel browser. Per trasferire note fra dispositivi usa Esporta backup e Importa backup. Importare un backup sostituisce il quaderno attuale dopo la conferma.

## Windows

Scarica i pacchetti dalla sezione Artifacts della compilazione Windows in GitHub Actions. Usa il programma di installazione oppure estrai tutto lo ZIP portatile in una cartella scrivibile e avvia Appotree.exe. Serve Microsoft Edge WebView2 Runtime. I pacchetti includono .NET e non sono firmati.

La versione installata salva il quaderno in %LOCALAPPDATA%/Appotree/quaderno.json. Quella portatile usa Dati/quaderno.json accanto al programma. Conserva Dati quando aggiorni la versione portatile. Esporta copie separate del quaderno e attendi la conferma di salvataggio prima di scollegare il disco.

Per compilare da una copia pulita usa PowerShell 7, .NET SDK 10 e Inno Setup 6 con la lingua italiana. Esegui ./build.ps1. Il test di avvio usa un quaderno temporaneo.

## Mac

Apri Package.swift con Xcode oppure esegui ./build.sh. Il quaderno personale rimane in ~/Library/Application Support/Appotree/quaderno.json. La firma è locale.

## Licenza

GPL-3.0-only. Vedi ../COPYING.txt.
