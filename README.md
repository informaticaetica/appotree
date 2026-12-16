# Appotree — Portable edition 1.2.0

Select + APPO and name a project to create Aspiration, Problem, Project with Actions and Deadlines, Opportunity and a progress journal. Type [[Title]] or use [[ Link ]], then follow the link above the editor. Choose a path for duplicate titles. Update the text of links after renaming their targets. Clear the search and drag the ⠿ handle onto the middle of a row to nest, or its top or bottom edge to reorder. A branch moves with all its children.

An offline tree-based notebook that runs in your browser. Open [the public demo](https://lucilio.it/appotree/) or [download the portable edition](https://github.com/informaticaetica/appotree/archive/refs/heads/main.zip).

## Run locally

Download and extract the source archive or clone this repository. Open `appotree.html` in a modern browser. Open `manual.html` for the English user manual or `appotree-demo.html` for the interactive APPO scenario. The interface and demo story are in Italian. The HTML files contain the full source and require no build step.

## Features

- Create, nest, move and rename notes using the mouse or keyboard.
- Edit rich text and search titles and note bodies, including collapsed branches.
- Write with Markdown: shortcuts while typing, or a Markdown view of the whole note.
- Import a .md file into the open note, replacing or appending to its text.
- Focus mode hides everything except the note you are writing.
- Always encrypted with your password (AES-256-GCM, key from PBKDF2-HMAC-SHA-256 with 600,000 iterations); the password is required at every opening.
- Encrypted backup to a private GitHub repository, with version history and one-click restore.
- Import OPML trees alongside existing notes in your personal notebook.
- Back up and restore JSON, or export the whole outline to Markdown or OPML 2.0.

Notes are saved in the current browser profile. Use JSON backups to transfer them between devices.

## License

GNU General Public License, version 3 only. See [COPYING.txt](COPYING.txt).
