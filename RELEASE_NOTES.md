# [Fraispro] [23.1.0] - Du ticket de caisse à la note de frais, depuis le téléphone

Description : on photographie son reçu, on complète les montants, et le reçu remplit la note de frais du mois, photo jointe.

## Nouvelles fonctionnalités et innovations

### L'application mobile

* On photographie un reçu (ou on choisit une image) : il reçoit sa référence et s'affiche tout de suite dans le fil.
* On ajoute une description, un message vocal et le projet, puis on le passe en traitement.

<img src="https://raw.githubusercontent.com/nicolas-eoxia/fraispro/refs/heads/assets/release-23.1.0/application.png" alt="Application : un reçu photographié, sa description, son projet et ses boutons" width="330">

### Le traitement d'un reçu

* La photo reste sous les yeux pendant la saisie : date, type de frais, projet, totaux, une ligne par taux de TVA. Le « Restant à saisir » montre l'écart entre les lignes et les totaux.
* « Valider et envoyer » remplit la note de frais du mois du reçu, et la crée si besoin. On peut aussi choisir une autre note encore ouverte.

<img src="https://raw.githubusercontent.com/nicolas-eoxia/fraispro/refs/heads/assets/release-23.1.0/traitement.png" alt="Traitement d'un reçu : la photo à gauche, les montants et la TVA à droite" width="800">

### La note de frais remplie

* La ligne arrive avec sa date, son type, sa TVA et sa description, et la photo du reçu est jointe à la note.
* Un reçu envoyé est verrouillé. Si la note de frais est supprimée, ses reçus redeviennent disponibles.

<img src="https://raw.githubusercontent.com/nicolas-eoxia/fraispro/refs/heads/assets/release-23.1.0/note-de-frais.png" alt="Note de frais remplie depuis un reçu, photo jointe à la ligne" width="800">

### L'accueil et les listes

* L'accueil montre les reçus à traiter et les dernières notes de frais modifiées.
* Les reçus ont leur liste et leur fiche, avec fichiers joints, notes et agenda, et une numérotation au choix.

<img src="https://raw.githubusercontent.com/nicolas-eoxia/fraispro/refs/heads/assets/release-23.1.0/accueil.png" alt="Accueil de FraisPro : reçus à traiter et dernières notes de frais" width="800">

### La génération annuelle

* Les notes de frais manquantes de l'année se créent en brouillon, avec les bonnes dates de début et de fin, salarié par salarié.

<img src="https://raw.githubusercontent.com/nicolas-eoxia/fraispro/refs/heads/assets/release-23.1.0/generation-annuelle.png" alt="Génération annuelle : les notes de frais à créer pour chaque salarié" width="800">

### Les droits

* Quatre droits : lire, créer ou modifier, supprimer ses reçus et ceux de ses subordonnés, et étendre ces droits aux reçus de tous les utilisateurs.

<img src="https://raw.githubusercontent.com/nicolas-eoxia/fraispro/refs/heads/assets/release-23.1.0/droits.png" alt="Les quatre droits du module" width="700">

## Améliorations & corrections

### Installation

* Le module crée ses tables à l'activation et demande Saturne 23.18.0 au minimum.
* Il fonctionne aussi quand le dossier des modules ne s'appelle pas `custom`.

### Bon à savoir

* Après l'installation, donner aux utilisateurs les droits de FraisPro et celui de créer leurs notes de frais.
* L'envoi vers une facture fournisseur et le Multi-société ne sont pas encore gérés.

## Comparaison des versions [23.0.0](https://github.com/Eoxia/fraispro/compare/23.0.0...23.1.0) et 23.1.0

* [#68] [Reçus] fix: reconnaître un SVG quelle que soit la version de PHP [`58db0c03`](https://github.com/Eoxia/fraispro/commit/58db0c03)
* [#66] [Accueil] fix: page d'accueil vide, reçus à traiter et dernières notes de frais [`042e1593`](https://github.com/Eoxia/fraispro/commit/042e1593)
* [#64] [Reçus] fix: totaux des lignes arrondis au centime [`e1a627e3`](https://github.com/Eoxia/fraispro/commit/e1a627e3)
* [#64] [Reçus] fix: lignes non lues sur la fiche, photos gardées après suppression [`7a2e6847`](https://github.com/Eoxia/fraispro/commit/7a2e6847)
* [#62] [Reçus] add: envoi d'un reçu dans une note de frais [`bbd92220`](https://github.com/Eoxia/fraispro/commit/bbd92220)
* [#57] [Droits] feat: déclarer les droits des reçus et les appliquer aux pages [`7dc0145b`](https://github.com/Eoxia/fraispro/commit/7dc0145b)
* [#58] [Reçus] fix: envoyer la première photo et garder la date du reçu [`99367e42`](https://github.com/Eoxia/fraispro/commit/99367e42)
* [#55] [CI] ci: actions GitHub en Node 24 (checkout@v7, cache@v6) [`283a2d9a`](https://github.com/Eoxia/fraispro/commit/283a2d9a)
* [#53] [CI] ci: contrôle « API Saturne publiée » dans la CI qualité [`a43828bb`](https://github.com/Eoxia/fraispro/commit/a43828bb)
* [#51] [CI] ci: retrait du workflow Generate Auto Changelog [`eff707f4`](https://github.com/Eoxia/fraispro/commit/eff707f4)
* [#48] [Depot] chore: retirer node_modules/ et package-lock.json de l'index [`62e2ca86`](https://github.com/Eoxia/fraispro/commit/62e2ca86)
* [#47] [Module] fix: ne plus ecrire /custom/ en dur dans les chemins [`b6a1050c`](https://github.com/Eoxia/fraispro/commit/b6a1050c)
* [#44] [Module] fix: declarer Saturne en dependance [`342b66ba`](https://github.com/Eoxia/fraispro/commit/342b66ba)
* [#43] [SQL] fix: supprimer les scripts de dev et charger le SQL du module [`36f52a75`](https://github.com/Eoxia/fraispro/commit/36f52a75)
* [#41] [CI] feat: PHPStan, lint PHP et parite des langues [`f40b6adf`](https://github.com/Eoxia/fraispro/commit/f40b6adf)
* chore: remove stray test files and scripts [`0e43886e`](https://github.com/Eoxia/fraispro/commit/0e43886e)
* feat(fraispro): fix PHP 8 compat and add delete button in processing view [`b578891d`](https://github.com/Eoxia/fraispro/commit/b578891d)
* chore: move datasets to external repository [`e180b134`](https://github.com/Eoxia/fraispro/commit/e180b134)
* feat: #33 add employee table with missing reports tracking [`914e6198`](https://github.com/Eoxia/fraispro/commit/914e6198)
* feat: #33 add yearly expense report generator [`7a35d970`](https://github.com/Eoxia/fraispro/commit/7a35d970)
* feat: custom expense lines and calculations for FraisproReceipt [`d9c4bd54`](https://github.com/Eoxia/fraispro/commit/d9c4bd54)
* fix: undefined variable fk_element in card view [`e402ee4c`](https://github.com/Eoxia/fraispro/commit/e402ee4c)
* fix: uncomment properly table_element_line and others [`6fa7cb2a`](https://github.com/Eoxia/fraispro/commit/6fa7cb2a)
* feat: ajout de la traduction pour FraisproReceipt [`c741bec7`](https://github.com/Eoxia/fraispro/commit/c741bec7)
* feat: enable lines subtable in FraisproReceipt card [`79e16c38`](https://github.com/Eoxia/fraispro/commit/79e16c38)
* fix: remaining syntax errors in fraisproreceipt_card.php [`11d099da`](https://github.com/Eoxia/fraispro/commit/11d099da)
* fix: syntax error in fraisproreceipt_card.php [`45b5ea29`](https://github.com/Eoxia/fraispro/commit/45b5ea29)
* feat: ajout des blocs et onglets agenda et fichiers joints pour FraisproReceipt [`e3ed8226`](https://github.com/Eoxia/fraispro/commit/e3ed8226)
* fix: generate lib file for fraisproreceiptPrepareHead function [`bafa50f8`](https://github.com/Eoxia/fraispro/commit/bafa50f8)
* fix: correct getNomUrl to use fraisproreceipt_card.php [`c3057be2`](https://github.com/Eoxia/fraispro/commit/c3057be2)
* feat: ajout des vues standards Reçu/Facture et menu [`38003d8a`](https://github.com/Eoxia/fraispro/commit/38003d8a)
* fix(ajax): restore missing escape character in JS comment within PHP block [`6b190ef9`](https://github.com/Eoxia/fraispro/commit/6b190ef9)
* fix(ajax): correct auto-reload trigger for multi-upload batches [`6c1e9783`](https://github.com/Eoxia/fraispro/commit/6c1e9783)
* fix(fraispro): fix auto-reload interrupting Saturne sequential multi-upload [`440d1cb7`](https://github.com/Eoxia/fraispro/commit/440d1cb7)
* fix(fraispro): protect fast capture DOM from being destroyed by Saturne refreshGallery so multi-upload arrows stay visible [`0cff67cf`](https://github.com/Eoxia/fraispro/commit/0cff67cf)
* fix(fraispro): remove confirm popup on delete and improve success message [`590d9ca0`](https://github.com/Eoxia/fraispro/commit/590d9ca0)
* feat(fraispro): auto-reload only when Saturne modal is closed after fast capture [`cd000ccc`](https://github.com/Eoxia/fraispro/commit/cd000ccc)
* fix(fraispro): return valid HTML for fast capture to prevent DOM destruction which broke Saturne editor arrows [`98ae0c9e`](https://github.com/Eoxia/fraispro/commit/98ae0c9e)
* fix(fraispro): remove auto-reload on fast capture which interrupted multi-file upload [`6036c0d5`](https://github.com/Eoxia/fraispro/commit/6036c0d5)
* fix(fraispro): preserve all gallery images in data-json after an image edit [`c02d6deb`](https://github.com/Eoxia/fraispro/commit/c02d6deb)
* fix(fraispro): fix responsive overflow of textarea and select2 in feed list [`ab85b5e3`](https://github.com/Eoxia/fraispro/commit/ab85b5e3)
* fix(fraispro): properly handle fast capture uploads without breaking UI before reload [`04cee4db`](https://github.com/Eoxia/fraispro/commit/04cee4db)
* fix(fraispro): fix broken image url in ajax response caused by array conversion of filename [`5dccad75`](https://github.com/Eoxia/fraispro/commit/5dccad75)
* fix(fraispro): remove double HTML encoding of URLs JSON array that broke the Saturne gallery click event [`a3dcc38d`](https://github.com/Eoxia/fraispro/commit/a3dcc38d)
* chore: add scratch/ directory to .gitignore for temporary scripts [`e649c85d`](https://github.com/Eoxia/fraispro/commit/e649c85d)
* fix(fraispro): return HTML block on uploadPhoto to enable immediate saturne gallery refresh in UI [`af942b90`](https://github.com/Eoxia/fraispro/commit/af942b90)
* fix(fraispro): properly configure saturne gallery wrapper with linked-medias and fast-upload-options for correct image upload path [`b6173e84`](https://github.com/Eoxia/fraispro/commit/b6173e84)
* fix(fraispro): add data-module and data-subdir to saturne media gallery wrappers for saving edited images [`406749ac`](https://github.com/Eoxia/fraispro/commit/406749ac)
* fix(fraispro): allow image overwrite for saturne editor and add missing endpoint to traitement.php [`d274f6e2`](https://github.com/Eoxia/fraispro/commit/d274f6e2)
* fix(fraispro): add missing saturne-media-gallery wrapper class for thumbnails [`aa6c4903`](https://github.com/Eoxia/fraispro/commit/aa6c4903)
* feat(fraispro): make receipt thumbnails clickable to open saturne gallery [`8569d927`](https://github.com/Eoxia/fraispro/commit/8569d927)
* fix(fraispro): sort receipts by reference in frontend views [`c1fb4f1c`](https://github.com/Eoxia/fraispro/commit/c1fb4f1c)
* fix(fraispro): display description and update titles in traitement.php [`ba7e8e6a`](https://github.com/Eoxia/fraispro/commit/ba7e8e6a)
* fix(fraispro): include refs in bulk transfer success toast [`737f93d4`](https://github.com/Eoxia/fraispro/commit/737f93d4)
* feat(fraispro): add description and fk_project to receipt, support bulk transfer via ajax [`109723d5`](https://github.com/Eoxia/fraispro/commit/109723d5)
* fix(fraispro): change save icon to transfer icon in app.php [`33d53dfd`](https://github.com/Eoxia/fraispro/commit/33d53dfd)
* refactor(fraispro): rename drafts tab to traitement and update toast message [`53cff00c`](https://github.com/Eoxia/fraispro/commit/53cff00c)
* feat(fraispro): display photo filename instead of audio filename in receipt title [`d5645d45`](https://github.com/Eoxia/fraispro/commit/d5645d45)
* fix(fraispro): fix project select duplicate IDs and hide tooltip in feed [`af31dd1f`](https://github.com/Eoxia/fraispro/commit/af31dd1f)
* style(fraispro): fix flex layout overflow on long filenames in feed [`3b99ba8c`](https://github.com/Eoxia/fraispro/commit/3b99ba8c)
* style(fraispro): add box-sizing border-box to fix fields overflow in feed [`893936b5`](https://github.com/Eoxia/fraispro/commit/893936b5)
* fix(fraispro): add audio handling actions to app.php for Saturne media block [`70433081`](https://github.com/Eoxia/fraispro/commit/70433081)
* feat(fraispro): enable standard numbering module for receipts [`b689737a`](https://github.com/Eoxia/fraispro/commit/b689737a)
* fix(fraispro): assign definitive number to drafts instead of validating at upload [`5981e500`](https://github.com/Eoxia/fraispro/commit/5981e500)
* style(fraispro): display standard Dolibarr reference for drafts and validated receipts [`d50bd8ae`](https://github.com/Eoxia/fraispro/commit/d50bd8ae)
* fix(fraispro): properly convert DB datetime to UTC timestamp before formatting [`7687ab39`](https://github.com/Eoxia/fraispro/commit/7687ab39)
* fix(fraispro): display receipt creation date in user timezone instead of UTC [`f718ce41`](https://github.com/Eoxia/fraispro/commit/f718ce41)
* fix(fraispro): display real receipt reference and fix bold styling on title [`976cf9d5`](https://github.com/Eoxia/fraispro/commit/976cf9d5)
* fix(fraispro): resolve case mismatch for FraisproReceipt in setup.php causing crash and hack attempt errors [`9a4ee02c`](https://github.com/Eoxia/fraispro/commit/9a4ee02c)
* fix(fraispro): display correct file size in toast message [`f1e39e90`](https://github.com/Eoxia/fraispro/commit/f1e39e90)
* feat(fraispro): add custom numbering models (Standard & Advanced) and frontend UI fixes [`0bcdea75`](https://github.com/Eoxia/fraispro/commit/0bcdea75)
* UI: Renommage du titre Lignes de note de frais en Refacturez vos NDF [`b848b00f`](https://github.com/Eoxia/fraispro/commit/b848b00f)
