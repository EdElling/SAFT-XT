# SAFT XT – Guide utilisateur

[Deutsch](USER_GUIDE.de.md) · [English](USER_GUIDE.md) · **Français** · [Italiano](USER_GUIDE.it.md)

**État :** version 0.1 · **Public cible :** utilisatrices et utilisateurs

**Autres guides :** [Guide d’administration](ADMIN_GUIDE.fr.md) · [Questions fréquentes](FAQ.fr.md) · [Administration système](SYSADMIN_GUIDE.md)

> **À propos des illustrations :** les images sont des captures d’écran de l’application avec les données de
> démonstration. Les chiffres rouges dans les images renvoient aux explications du texte.

---

## Sommaire

- [1. Notions de base](#1-notions-de-base)
- [2. Se connecter et se déconnecter](#2-se-connecter-et-se-déconnecter)
- [3. Interface et tableau de bord](#3-interface-et-tableau-de-bord)
- [4. Travailler avec les données](#4-travailler-avec-les-données)
   - [4.1 La vue tableau](#41-la-vue-tableau)
   - [4.2 Consulter, créer, modifier et supprimer des enregistrements](#42-consulter-créer-modifier-et-supprimer-des-enregistrements)
   - [4.3 Tables liées : la vue maître-détail](#43-tables-liées--la-vue-maître-détail)
   - [4.4 Comment la vue maître-détail décide de ce qu’elle affiche](#44-comment-la-vue-maître-détail-décide-de-ce-quelle-affiche)
   - [4.5 Jeter un coup d’œil à un enregistrement lié (aperçu)](#45-jeter-un-coup-dœil-à-un-enregistrement-lié-aperçu)
   - [4.6 Règles de contrôle à la saisie](#46-règles-de-contrôle-à-la-saisie)
   - [4.7 Exporter des données](#47-exporter-des-données)
   - [4.8 Importer des données](#48-importer-des-données)
   - [4.9 Rapports](#49-rapports)
   - [4.10 Créer des documents](#410-créer-des-documents)
   - [4.11 Modifier plusieurs enregistrements (modification groupée)](#411-modifier-plusieurs-enregistrements-modification-groupée)
   - [4.12 Lancer des traitements](#412-lancer-des-traitements)
   - [4.13 Traitements personnels](#413-traitements-personnels)
   - [4.14 Traitements de l’assistant](#414-traitements-de-lassistant)
   - [4.15 Enregistrer des traitements et les demander pour tous](#415-enregistrer-des-traitements-et-les-demander-pour-tous)
   - [4.16 Construire et modifier des traitements avec l’assistant](#416-construire-et-modifier-des-traitements-avec-lassistant)
   - [4.17 Règles lors de l’enregistrement](#417-règles-lors-de-lenregistrement)
   - [4.18 Boutons des règles](#418-boutons-des-règles)
   - [4.19 Règles personnelles](#419-règles-personnelles)
   - [4.20 Lancer des processus](#420-lancer-des-processus)
   - [4.21 Mes tâches](#421-mes-tâches)
   - [4.22 Processus avec l’assistant](#422-processus-avec-lassistant)
   - [4.23 Workflows sur un enregistrement](#423-workflows-sur-un-enregistrement)
   - [4.24 La page « Automatisation »](#424-la-page--automatisation-)
- [Annexe A – Types de champs](#annexe-a--types-de-champs)
- [Annexe B – Glossaire](#annexe-b--glossaire)

---
## 1. Notions de base

| Notion | Signification |
|---|---|
| **Table** | Un ensemble de données de même nature, p. ex. *Clients* ou *Articles*. Les tables sont créées par les administrateurs dans le **Concepteur de tables**. |
| **Enregistrement** | Une ligne d’une table, p. ex. un client donné. |
| **Champ / colonne** | Une propriété d’un enregistrement, p. ex. *Entreprise* ou *Localité*. |
| **Liaison** | Un champ qui pointe vers un enregistrement d’une autre table, p. ex. le champ *Client* d’une commande. |
| **Détails** | Les enregistrements qui *appartiennent* à un enregistrement via une liaison, p. ex. toutes les commandes d’un client (« 1:n »). |
| **Rôle** | Un groupe de droits attribué aux utilisateurs, p. ex. *Vente*. |
| **Droit (permission)** | L’autorisation d’effectuer une action précise, p. ex. « Données : Clients : modifier ». |

---

## 2. Se connecter et se déconnecter

![Page de connexion](images/fr/01-login.png)

Selon le paramétrage de l’administration, la page de connexion propose :

1. **Des boutons de connexion pour l’authentification unique (SSO)**, p. ex. « Se connecter avec le compte de
   l’entreprise ». Vous êtes redirigé vers votre compte d’entreprise (Microsoft ou un autre portail de connexion) et
   revenez ensuite connecté.
2. **E-mail et mot de passe** : la connexion classique avec un compte de cette application. Les majuscules et
   minuscules de l’adresse e-mail ne jouent aucun rôle.
3. **« Mot de passe oublié ? »** : visible uniquement si l’administration a activé cette fonction. Pour des raisons
   de sécurité, la réponse est toujours la même, même s’il n’existe aucun compte pour cette adresse. La confirmation
   ne signifie donc pas qu’un e-mail a été envoyé.

Les variantes proposées dépendent du **Mode de connexion** (voir [Guide d’administration, chapitre 5](ADMIN_GUIDE.fr.md#5-authentification)) :
mot de passe seul, authentification unique seule ou les deux.

**Langue :** l’icône de langue permet de choisir la langue dès la page de connexion. Sans choix, la page suit la
langue de votre navigateur. Après la connexion, c’est la langue enregistrée dans votre compte qui s’applique (voir
[3](#3-interface-et-tableau-de-bord)) ; après la déconnexion, le navigateur retient la dernière langue choisie.

**Se déconnecter :** via le menu utilisateur en haut à droite. Selon le paramétrage, vous êtes en même temps
déconnecté du compte de l’entreprise.

**Déconnexion après inactivité :** si vous n’utilisez pas l’application pendant un certain temps (par défaut : 4 heures,
réglable par l’administration), vous êtes déconnecté automatiquement, y compris avec l’authentification unique. Les
clics, la saisie au clavier, le défilement et les changements de page comptent comme utilisation ; une fenêtre
ouverte seule ne vous maintient pas connecté. Cinq minutes avant, l’avertissement **Déconnexion pour inactivité**
apparaît avec un compte à rebours ; **Continuer à travailler** (ou un clic quelconque) vous maintient connecté. Les
saisies non enregistrées dans un formulaire sont perdues lors de la déconnexion. Si vous travaillez dans plusieurs
onglets, l’utilisation de chacun d’eux compte.

**« Se souvenir de moi » :** avec cette case sur la page de connexion, la connexion survit à la fermeture du
navigateur, mais au plus 12 heures à partir de la connexion (réglable), et seulement si vous n’avez pas laissé
l’application inutilisée plus longtemps que la limite d’inactivité entre-temps. La case n’apparaît pas si
l’administration l’a désactivée. Ne la cochez pas sur des appareils d’autrui ou partagés.

> **Bon à savoir :** si la connexion par authentification unique vous est refusée (« Aucun accès n’est configuré
> pour votre compte » ou similaire), adressez-vous à l’administration : votre compte n’est alors pas encore activé ou
> n’appartient à aucun groupe autorisé.

---

## 3. Interface et tableau de bord

![Tableau de bord](images/fr/02-dashboard.png)

- **Langue :** l’icône de langue en haut à droite, à côté de la recherche, permet de choisir l’une des langues que
  l’administration a activées (livrées : **Deutsch**, **English**, **Français** et **Italiano**), dès la page de
  connexion. Le choix s’applique immédiatement et est enregistré avec votre compte, donc aussi sur d’autres appareils.
  Si l’administration désactive votre langue, vous voyez la langue par défaut jusqu’à sa réactivation. Tous les textes de l’interface, les messages, les
  dates et les nombres suivent la langue. Les entrées de menu, les noms des tables et des champs ainsi que l’affichage
  des valeurs de sélection peuvent être traduits par l’administration pour chaque langue (voir
  [Guide d’administration, chapitre 3](ADMIN_GUIDE.fr.md#3-menus) et [Guide d’administration, chapitre 4](ADMIN_GUIDE.fr.md#4-concepteur-de-tables)) ; si une traduction manque, le texte s’affiche dans
  la langue par défaut de l’installation. Les enregistrements et les noms de rôles restent tels qu’ils ont été saisis.
- **Mes paramètres :** le menu utilisateur (1, vos initiales en haut à droite) contient **Mes paramètres**. Vous y
  activez ou désactivez le **Contraste élevé** (2) pour votre compte ; le choix vaut alors sur tous les appareils.
  **Automatique** (par défaut) utilise le contraste élevé lorsque le système d’exploitation est réglé sur « Plus de
  contraste ». Le contraste élevé signifie un texte plus foncé (plus clair en mode sombre, au moins 7:1 selon WCAG
  AAA), des bordures marquées, un focus clavier bien visible, des liens soulignés et une ligne sélectionnée encadrée.
  Le mode clair, sombre ou système se choisit dans le même menu ; le choix est enregistré avec votre compte et vaut
  sur tous les appareils – la personne qui se connecte ensuite dans le même navigateur retrouve son propre réglage.
  Également à cet endroit : le **format des nombres** – **Automatique** (par défaut : format suisse si la langue
  préférée du navigateur est réglée sur la Suisse, p. ex. « français (Suisse) »), **Selon la langue** ou **Suisse**
  (1'234.50, en français 1 234,50). Il s’applique aux listes, aux détails, aux rapports et à l’export CSV ; les formules
  écrivent toujours les décimales avec un point.

  ![Mes paramètres](images/fr/17-my-settings.png)

- **Changer le mot de passe :** également dans le menu utilisateur. Saisissez votre mot de passe actuel et deux fois
  le nouveau ; vous restez connecté. L’entrée manque si votre compte est lié par authentification unique (le mot de
  passe est alors géré par votre entreprise) ou si la connexion par mot de passe est désactivée.
  Le nouveau mot de passe compte au moins 12 caractères ; SAFT refuse un mot de passe déjà apparu dans une fuite de
  données connue. Conseil : plusieurs mots que vous seul associez sont longs et faciles à retenir.
- **Authentification à deux facteurs :** dans *Mes paramètres* sous **Authentification à deux facteurs › Configurer**.
  Il vous faut une application d’authentification sur votre téléphone (p. ex. Microsoft Authenticator, Google
  Authenticator ou 2FAS). Scannez le code QR et confirmez avec le code à 6 chiffres de l’application et votre mot de
  passe. SAFT affiche ensuite une seule fois **8 codes de récupération** – imprimez-les ou conservez-les en lieu sûr.
  Dès lors, SAFT demande après le mot de passe le code actuel de l’application. Sans téléphone, connectez-vous avec
  **« Utiliser un code de récupération à la place »** ; chaque code ne vaut qu’une fois. Si l’authentification à deux
  facteurs est obligatoire pour votre compte, SAFT vous mène directement à la configuration après la connexion. Elle ne
  s’applique pas à la connexion par authentification unique – votre entreprise en est responsable. Téléphone et codes
  perdus : l’administration réinitialise le second facteur.
- **Mes travaux :** SAFT effectue les travaux longs – export, import, documents pour de nombreux enregistrements, états
  des données, conception d’app – par étapes. Les petites quantités sont terminées avant que vous ne le remarquiez :
  le fichier arrive comme d’habitude en téléchargement. Si cela dure plus longtemps, SAFT vous conduit à la page du
  travail. Dans le menu utilisateur, **Mes travaux** affiche ce que vous avez démarré, avec le statut et la progression.
  En ouvrant un travail, vous voyez une barre de progression ; pour les travaux à deux phases (import et modification
  groupée : d’abord vérifier, puis importer ou écrire), elle va de 0 à 100 % pour chaque phase. Tant que la page est ouverte, SAFT avance à pleine
  vitesse. Vous pouvez aussi fermer la page : le travail se poursuit en arrière-plan, et la cloche vous indique quand il
  est terminé ou a échoué. **Annuler** l’arrête après l’étape en cours. Si un travail produit un fichier,
  téléchargez-le avec **Télécharger le résultat** – il reste disponible 24 heures, même si vous l’avez déjà téléchargé
  directement.
- **Confirmations :** avant d’exécuter une action qui a des conséquences, comme supprimer, annuler ou approuver, SAFT
  pose une question dans un dialogue, p. ex. « Voulez-vous annuler le traitement ? ». **Oui** l’exécute ; **Non** ferme
  le dialogue et rien ne se passe. Si vous saisissez ou choisissez quelque chose dans le dialogue, ou s’il affiche un
  aperçu, le bouton indique ce qui va se passer, p. ex. **Révoquer 2 enregistrements**, avec **Annuler** à côté.

- **À gauche** se trouve le **menu**. Il n’affiche que les domaines pour lesquels vous avez des droits. Sous
  **Données** se trouvent les tables, sous **Administration** les fonctions de gestion. Les entrées
  avec une flèche **›** à droite sont des sous-menus (p. ex. *Administration › Utilisateurs et accès*) : un clic les déplie et les replie comme les groupes principaux ; ouverte, la flèche pointe vers le bas. Votre
  navigateur mémorise l’état ; le sous-menu avec la page actuelle est ouvert. Si une telle entrée a sa propre page, un
  clic l’ouvre. La flèche **‹** à côté du nom
  de l’application masque entièrement le menu pour laisser plus de place aux tables ; le bouton **☰** au même endroit
  le fait réapparaître. Votre navigateur retient ce choix. Le menu est aussi large que son entrée la plus longue.
- **Documentation** (dans le menu, juste sous le tableau de bord) affiche ce guide et les questions fréquentes dans
  l’application, avec un sommaire et un champ de recherche qui cherche dans tous les guides pendant la frappe. Les
  personnes ayant un droit dans le domaine Administration voient en plus le guide d’administration. Si des plugins
  fournissent leurs propres manuels (p. ex. *Transfert de stock*), ils apparaissent comme onglets supplémentaires lorsque
  vous pouvez utiliser ces fonctions. **À propos de
  SAFT** affiche le logo SAFT et indique la version avec son statut (p. ex. *pre-release*), renvoie
  à la page *Releases* sur GitHub pour les mises à jour et affiche les conditions de licence (avec un lien vers le site
  du PolyForm Project) et les composants tiers avec leurs licences.
- **Assistant d’aide :** s’il est configuré et que vous en avez le droit, le bouton **?** en haut à droite ouvre une
  fenêtre latérale où vous posez des questions sur l’utilisation, p. ex. « Comment exporter cette table ? ». La réponse s’appuie
  sur les manuels que vous pouvez voir et renvoie aux sections correspondantes ; l’assistant sait sur quelle page vous vous trouvez. À l’ouverture, « Décris l’écran actuel » figure déjà dans le
  champ – il suffit d’envoyer, ou d’écrire par-dessus. Avec **Conversations** en haut de la fenêtre, vous rouvrez,
  poursuivez ou supprimez les conversations précédentes. Les conversations que vous ne poursuivez pas pendant longtemps
  sont supprimées par SAFT après un délai fixé par l’administration (180 jours par défaut) ; le délai figure sous la
  liste. Les réponses de l’IA peuvent contenir des erreurs – les manuels font foi.
- **Assistant · Données :** si vous en avez le droit dans l’app actuelle, un bouton séparé avec une **étoile** à côté de
  **?** en haut à droite ouvre la fenêtre latérale **Assistant · Données**. Vous y posez des questions sur les données de l’app, p. ex. « Comment trouver les
  écritures sans justificatif ? ». L’assistant connaît les tables et les champs que vous pouvez voir ainsi que votre
  menu ; il répond par une explication, un guide avec des liens vers les pages correspondantes ou une question avec des
  boutons de réponse ; pour une question sans boutons de réponse, acceptez avec **Oui, faites-le** ou avec **Répondre**
  et un champ vide. Au-dessus de la réponse, vous voyez ce qu’il a consulté. Il compte aussi des enregistrements et
  détermine des indicateurs, p. ex. « Combien de factures ouvertes ont plus de 30 jours ? », et affiche le résultat sous
  forme de **carte** avec le nombre et le bouton **Ouvrir dans la vue des données**, qui ouvre la liste déjà filtrée.
  Il ne voit pas les enregistrements eux-mêmes. Il ne modifie des données que par un **traitement** ou un **processus**
  qu’il vous propose et que vous approuvez ([4.14](#414-traitements-de-lassistant),
  [4.22](#422-processus-avec-lassistant)). Il détermine aussi la somme et la moyenne d’un
  champ numérique, p. ex. « À combien se sont élevés les achats de marchandises en 2026 au total ? » ; la carte en
  indique les valeurs exactes. Pour les tables contenant des données personnelles, il n’indique les petits nombres
  qu’approximativement (« moins de 5 ») et ne donne ni sommes, ni moyennes, ni plus petites ou plus grandes valeurs ;
  les chiffres exacts figurent sur la carte. Vous
  rouvrez les sessions précédentes sous **Sessions** ; elles appartiennent à l’app dans laquelle vous les avez
  commencées. Lorsqu’une session est devenue très longue, l’assistant vous demande de commencer une nouvelle
  conversation. Pour chaque question, l’assistant dispose d’un nombre limité d’étapes de travail ; s’il l’atteint, le
  chat affiche un message et, en dessous, ce qui a été produit jusque-là (p. ex. des cartes). Continuez alors dans la
  même conversation.
- Le **tableau de bord** est la page d’accueil. Les tuiles (widgets) sont disposées sur deux colonnes qui s’allongent
  indépendamment l’une de l’autre ; les tuiles larges suivent en dessous sur toute la largeur. Les tuiles que vous
  voyez sont définies par l’administration via votre rôle ; des tuiles issues de plugins peuvent s’y ajouter, p. ex.
  *Entrepôt : stock minimum* – elles portent en dessous l’étiquette « Plugin : … », comme les pages issues de plugins sous leur titre ; les tuiles d’un plugin n’apparaissent que dans l’app à laquelle il appartient. Vous pouvez les **disposer** vous-même :
  **« Personnaliser le tableau de bord »** (en haut à droite) affiche sur chaque tuile une poignée et **« Masquer »**.
  Avec la poignée, vous déplacez une tuile dans une colonne, vers l’autre colonne ou – rapports uniquement – dans la
  zone large en bas, où elle occupe toute la largeur. Les tuiles masquées figurent en haut dans une liste, d’où vous
  pouvez les réafficher. La disposition est enregistrée immédiatement et vaut aussi sur d’autres appareils ;
  **« Rétablir par défaut »** la réinitialise, **« Terminé »** met fin à la personnalisation.

| Widget | Contenu | Pour qui |
|---|---|---|
| Ma dernière connexion | Date, méthode et IP de votre connexion **précédente**, ainsi que les tentatives de connexion échouées depuis | tous |
| Mes connexions | Vos dernières connexions et déconnexions | tous |
| Mes dernières modifications | Ce que vous avez modifié récemment | tous |
| Mes tâches | tâches ouvertes, l’échéance la plus proche d’abord (10 au plus), nombre dans l’en-tête ; voir [4.21](#421-mes-tâches) | tous |
| Modifications de mon compte | Ce que d’autres ont modifié dans votre compte, p. ex. vos rôles | tous |
| Rapports | une tuile par rapport épinglé (voir [4.9](#49-rapports)) ; graphiques et indicateurs d’abord en demi-largeur, tableaux et frises chronologiques en pleine largeur | tous ceux qui ont le droit « Rapports : afficher » |
| Activité de connexion | Connexions des 7 derniers jours, échecs, utilisateurs connectés | admins |
| Aperçu des utilisateurs | utilisateurs actifs, inactifs, sans rôle, avec SSO | admins |
| État des fournisseurs d’identité | état des connexions d’authentification unique, certificats arrivant à échéance | admins |
| Tâches planifiées | feu tricolore (tout va bien, tâches échouées, le planificateur ne tourne pas, travaux bloqués ou échoués) et les dernières exécutions | admins |
| Dernières modifications (tout le système) | les entrées les plus récentes du journal des modifications | admins |

> **Conseil de sécurité :** si « Ma dernière connexion » indique une date à laquelle vous ne vous êtes pas connecté,
> ou des tentatives échouées, veuillez en informer l’administration.

---

### Changer d’app

Si vous travaillez avec plusieurs **apps** (applications métier, p. ex. « Boutique » et « Entrepôt »), un **sélecteur**
avec le nom de l’app actuelle apparaît à gauche de la recherche. Il liste les apps auxquelles vous avez accès ; un clic
change d’app et ouvre son tableau de bord. Le choix est conservé après la déconnexion.

L’app actuelle détermine ce que vous voyez : les menus de cette app (plus tableau de bord, mes tâches, documentation, rapports et –
selon vos droits – l’administration), la disposition du tableau de bord, les rapports et, sous **Documentation**, le
manuel de l’app s’il en existe un. Si vous ouvrez une table ou un rapport d’une autre app via un lien ou un favori, SAFT
y bascule de lui-même. Avec l’accès à une seule app, aucun sélecteur n’apparaît. Une app désactivée par l’administration n’est pas proposée.

## 4. Travailler avec les données

### 4.1 La vue tableau

Dans le menu, ouvrez une table sous **Données**, p. ex. **Clients**.

![Vue tableau](images/fr/03-data-table.png)

1. **Recherche** : parcourt les champs configurés comme « recherchables ».
2. **Filtres** : chaque colonne dispose d’un filtre adapté :
   - texte : « contient … »
   - nombre et date : une comparaison et sa saisie. Par défaut **« entre »** avec *du* et *au*, bornes comprises ; un
     côté peut rester vide. Il y a aussi *égal à*, *supérieur à*, *au moins*, *inférieur à* et *au plus*, pour les nombres
     également *différent de* (qui inclut les valeurs vides).
   - date, en plus avec des périodes à partir d’aujourd’hui : *aujourd’hui*, *jusqu’à aujourd’hui*, *à partir
     d’aujourd’hui*, *cette semaine*, *la semaine dernière/prochaine* (du lundi au dimanche), le mois, l’année, *N
     derniers/prochains jours*. Elles s’appliquent à nouveau à chaque ouverture, même si SAFT a mémorisé le filtre. Pour
     la date avec heure, c’est toujours la journée entière qui compte.
   - oui/non, listes de sélection et liaisons : choix dans une liste
   - utilisateurs : choix parmi tous les utilisateurs, plus **« (moi) »** pour la personne connectée – aussi pour **Créé par** et **Modifié par**. Un utilisateur supprimé apparaît comme « utilisateur supprimé (#5) ».
   - **Vide ou rempli :** pour le texte, le choix *tous · vides uniquement · remplis uniquement* à côté de la
     saisie, pour les nombres et les dates les comparaisons *est vide* et *n’est pas vide* ; pour les listes de sélection et les liaisons, les entrées « (vide) » et
     « (rempli) » en tête de liste, pour oui/non « (vide) ». Vous trouvez ainsi p. ex. les factures sans numéro. Un
     champ sans valeur est vide, pour le texte aussi un texte vide ; `0` compte comme rempli. Les champs obligatoires
     ne sont jamais vides et n’ont pas ce choix.
   - « Enregistrements supprimés » : uniquement pour les utilisateurs ayant le droit de suppression

   La boîte de dialogue des filtres présente les champs sur deux colonnes, le libellé à gauche de la saisie ; à la fin
   se trouve, repliée, la section **Création et modification**. Chaque filtre défini apparaît comme une étiquette
   au-dessus du tableau (p. ex. « Numéro : vide » ou une comparaison) et peut y être retiré séparément.

3. **Trier** : un clic sur un en-tête de colonne trie par ordre croissant ou décroissant. Toutes les colonnes peuvent
   être triées. Les listes de sélection sont triées selon la valeur enregistrée, non selon le libellé affiché. Les
   valeurs vides figurent à la fin, en ordre croissant comme décroissant, comme dans les rapports.
4. **Modifier, Supprimer, …** : en fin de ligne (voir [4.2](#42-consulter-créer-modifier-et-supprimer-des-enregistrements)) ;
   sur smartphone **Détails**.

En bas, vous choisissez le nombre d’enregistrements par page (10, 25, 50 ou 100) et passez d’une page à l’autre avec
les numéros de page et les flèches (sur les écrans étroits avec « Précédent » et « Suivant »). Les dates et les
nombres suivent la langue choisie : en français p. ex. `01/02/2026 14:30`, en allemand `01.02.2026 14:30` et
`1.234,50`, en anglais `01/02/2026 14:30` et `1,234.50`. Avec le format des nombres **Suisse** (voir
[chapitre 3](#3-interface-et-tableau-de-bord)), les nombres s’affichent sous la forme `1'234.50` (en français
`1 234,50`).

**Données de test :** si « Contient N enregistrements de test de « Concevoir l’app » » apparaît au-dessus du tableau,
quelqu’un a rempli la table d’enregistrements inventés pour essayer rapports, modèles et exécutions. Un tel
enregistrement porte l’indication « Enregistrement de test de « Concevoir l’app » ». Les données de test ne sont pas
des données réelles ; la personne qui conçoit l’app les supprime. Ne faites pas référence à elles depuis des
enregistrements réels.

**Vue restreinte :** si « Vue restreinte (rôle …) » apparaît au-dessus du tableau, vous ne voyez que les
enregistrements que votre rôle peut voir – par exemple seulement vos propres cours ou seulement les clients de votre
région. Ce n’est pas une erreur : nombre, pages, tables de détail, export, rapports et documents montrent la même
sélection. L’indication nomme le rôle dont la condition s’applique ; l’administration définit quels enregistrements en
font partie. S’il vous manque un enregistrement, adressez-vous à elle.
Vous ne pouvez modifier, supprimer et restaurer que les enregistrements que votre rôle peut modifier, et un
enregistrement nouveau ou modifié doit encore en faire partie ensuite : qui ne modifie que les clients de sa région ne
peut pas attribuer une autre région à un client (« Après cette modification, vous ne pourriez plus modifier
l’enregistrement »). De telles remises sont faites par l’administration ou par un rôle sans restriction. Les boutons **Modifier**,
**Supprimer** et **Restaurer** n’apparaissent que sur les enregistrements que vous pouvez modifier ou supprimer ; vous
pouvez consulter les autres. L’administration peut restreindre la modification davantage que la consultation – par
exemple voir tous les cours, mais ne modifier que les cours individuels.

**Largeur :** un tableau est aussi large que ses colonnes. S’il y a peu de colonnes, il reste de la place à droite, et
les boutons de la ligne se trouvent juste à côté de la dernière colonne. Si les colonnes ne tiennent pas dans la fenêtre, le tableau
prend la largeur de la fenêtre et défile horizontalement. Les aperçus et les tableaux de détails de la vue
maître-détail se comportent de la même manière.

> **Quelles colonnes vois-je ?** La présélection est définie par l’entrée de menu par laquelle vous avez ouvert la
> table. Il peut donc exister p. ex. « Commandes » et « Commandes (court) » avec des colonnes différentes. Les
> **champs obligatoires** sont toujours affichés.
>
> L’**icône des colonnes** à droite du filtre permet d’afficher d’autres champs ou de masquer ceux prévus ; confirmez
> avec « Appliquer les colonnes ». SAFT retient votre choix **durablement et pour vous personnellement** – par table et
> par entrée de menu, même après la déconnexion et sur un autre ordinateur. Vous modifiez l’**ordre** dans le même menu en tirant la poignée d’une colonne ; il est également mémorisé.
> « Réinitialiser » rétablit la présélection. L’icône des colonnes et l’ordre existent aussi dans les tables de détail de
> la vue maître-détail, l’icône des colonnes également dans les listes de l’administration.
>
> **Figer des colonnes :** avec **« Figer jusqu’à la colonne »** en bas du menu des colonnes, les une à trois premières
> colonnes restent en place lors du défilement horizontal, par exemple le numéro et la désignation. Choisissez la
> dernière colonne qui doit rester en place et confirmez avec « Appliquer les colonnes ». Le compte se fait depuis la
> gauche ; si vous modifiez l’ordre par la suite, ce sont les nouvelles premières colonnes qui sont figées. Ce choix ne
> vaut lui aussi que pour vous, par table et entrée de menu et par table de détail. Pour laisser assez de place au
> défilement, les colonnes figées occupent au plus environ 60 % de la largeur ; sur smartphone, une seule au maximum
> reste en place. Dans une fenêtre plus large, votre choix complet s’applique de nouveau. L’exportation ne change pas.
>
> **Créé et modifié :** à la fin du menu des colonnes, chaque table propose les colonnes **Créé le**, **Modifié le**,
> **Créé par** et **Modifié par** – masquées au départ. On peut trier selon les deux dates ; les personnes
> apparaissent avec leur nom (non triable). Dans le filtre, vous choisissez pour elles une période ou une personne.
> Les tables connectées n’ont pas ces colonnes.
>
> Dans la boîte de dialogue des filtres, ces quatre filtres se trouvent à la fin, dans la section **Création et
> modification** ; pour les personnes, « (vide) » trouve les enregistrements sans personne, p. ex. issus d’une
> importation. Les évaluations proposent les mêmes informations comme champs (section 4.9).

SAFT mémorise aussi les **filtres, la recherche, le tri et les lignes par page** des vues de données **durablement
et pour vous personnellement** – par table et entrée de menu, même après la déconnexion. Lorsque vous rouvrez une
table, vous la retrouvez telle que vous l’avez quittée. Si la vue diffère de la valeur par défaut, le bouton
**Réinitialiser la vue** apparaît au-dessus de la table : il rétablit les filtres, la recherche, le tri, les lignes par
page, le choix des colonnes et les colonnes figées par défaut. Dans les listes de l’administration, filtres, recherche et tri ne valent que
jusqu’à la déconnexion. Les **nombres** sont alignés à droite dans tous les tableaux.

**Lien avec une sélection :** un lien peut ouvrir une table avec une condition, p. ex. depuis un message ou plus
tard depuis l’assistant – par exemple tous les cours collectifs avec des places libres. La condition est une formule
comme pour les champs calculés, p. ex. `kursart.form = 'Gruppe' and freie_plaetze > 0` ou `offen > 0 and faellig_am <
add_days(today(), -30)`. Au-dessus de la table, l’étiquette « Sélection : … » montre alors la condition. Vous ne voyez
que les enregistrements que vous pouvez voir de toute façon ; les chemins comme `kunde.region` et `exists(…)` ne
comptent eux aussi que les enregistrements visibles pour vous. `notexists(…)` sélectionne les enregistrements sans
enregistrement enfant correspondant, p. ex. `notexists(anmeldungen, status = 'aktiv')` pour les élèves sans inscription
active ; pour un champ de fichier, `isblank(beleg)` sélectionne les enregistrements sans fichier joint. Le texte et les valeurs des listes de choix sont comparés
sans distinguer majuscules et minuscules. Cette vue n’est pas enregistrée : le ✕ de l’étiquette ramène à votre vue
enregistrée. Si la condition ne peut pas être ouverte (p. ex. un champ inconnu), SAFT en indique la raison. Si la
condition calcule avec des champs (p. ex. `preis * 2 > budget`) ou utilise des fonctions comme `days_between()`, elle
ne peut pas être affichée comme filtre ; le message nomme la partie et, s’il y en a une, une écriture qui fonctionne.
Dans les deux cas, vous voyez votre vue enregistrée.

### 4.2 Consulter, créer, modifier et supprimer des enregistrements

Les tableaux servent à la **lecture**. Un clic sur une ligne sélectionne l’enregistrement (voir
[4.3](#43-tables-liées--la-vue-maître-détail)). La modification se fait avec les boutons en fin de ligne – selon la largeur de l’écran :

**Sur ordinateur** (à partir d’environ la largeur d’une tablette), ce sont des icônes ; l’infobulle indique la fonction :

| Icône | Fonction |
|---|---|
| **Afficher** (loupe) | Le formulaire avec tous les champs, verrouillé – champs calculés compris. |
| **Modifier** (crayon) | Ouvre le formulaire de saisie dans une fenêtre ; **Sauvegarder les modifications** ou **Annuler** ramène directement au tableau. |
| **Copier** (deux feuilles) | Ouvre « Nouvel enregistrement » avec toutes les valeurs de l’original ; les champs uniques (p. ex. numéro d’article) restent vides, les champs calculés sont recalculés. Fichiers et images sont créés comme copies distinctes à l’enregistrement. Si des enregistrements en font partie (p. ex. les lignes d’une commande), ils figurent en haut sous **Copier avec**, cochés d’avance – décochez pour les exclure. Nécessite le droit de créer. |
| **Historique** (horloge) | Qui a modifié quoi et quand, une ligne par champ (p. ex. « Statut : Nouveau → Expédié »). La flèche de retour à côté d’une entrée « modifié » annule cette modification (voir ci-dessous). |
| **Supprimer** (corbeille) | Supprime après une question à laquelle vous répondez par **Oui** ou **Non**. |
| **Restaurer** | Pour les enregistrements supprimés, à la place de « Modifier » et « Supprimer ». |
| Icônes de plugins | Fonctions issues de plugins ; l’infobulle nomme aussi le plugin. |

Sans droit de modification, « Modifier » et « Supprimer » manquent.

**Sur smartphone**, ouvrez l’enregistrement via **« Détails »** dans une fenêtre qui glisse depuis la droite :

![Fenêtre Détails](images/fr/05-details-popup.png)

La fenêtre affiche tous les champs de l’enregistrement dans une liste – pour chaque champ, le nom et à côté la valeur
(de même pour l’aperçu des enregistrements liés). « Restaurer » n’apparaît que pour les enregistrements supprimés.
En bas se trouvent (1) :

| Bouton | Fonction |
|---|---|
| **Modifier** | Ouvre le formulaire de saisie. Les modifications sont appliquées dès l’enregistrement. Non disponible pour les enregistrements supprimés. Certaines entrées de menu affichent un formulaire propre avec une partie seulement des champs ; les champs avec un cadenas sont en lecture seule dans cette vue (l’administration le définit dans le menu). |
| **Copier** | Crée un nouvel enregistrement avec les valeurs de celui-ci (comme dans le tableau). |
| **Historique** | Montre qui a modifié quoi et quand : les 25 dernières entrées, les plus récentes en haut, une ligne par champ avec le libellé du champ et les valeurs comme dans l’application (p. ex. « Statut : Nouveau → Expédié », « Client : Müller AG → Meier GmbH », « Montant : 120,00 → 135,50 »). Les enregistrements liés apparaissent avec leur nom actuel, les supprimés avec « (supprimé) ». Les modifications groupées portent la mention « (modification groupée) ». **Annuler :** la flèche de retour à droite d’une entrée « modifié » ouvre une confirmation avec une ligne par champ : *Champ : maintenant → revient à l’ancienne valeur*. Les champs modifiés depuis portent la mention « Modifié depuis » et ne sont pas cochés ; ceux qui ont déjà l’ancienne valeur, ainsi que les champs calculés, les numérotations, les fichiers et les champs en lecture seule, sont grisés. **Annuler la modification** enregistre les champs cochés comme lors de la modification, avec tous les contrôles ; l’historique affiche ensuite « modifié (annulation) », et cette annulation peut elle-même être annulée. Nécessite le droit de modifier. |
| **Supprimer** | Marque l’enregistrement comme supprimé. Il disparaît de la liste, mais reste restaurable. |
| **Restaurer** | Visible uniquement pour les enregistrements supprimés. |
| **Fermer** | Ferme la fenêtre sans modification. |

**Nouvel enregistrement :** bouton **« Nouvel enregistrement »** en haut à droite de la liste concernée.

**Joindre des fichiers :** un champ de type *Fichier* accepte des images, des PDF ou d’autres documents. Glissez les
fichiers dans le champ ou cliquez sur **« parcourir »** ; s’il y a plusieurs fichiers, l’ordre se modifie par
glisser-déposer et le ✕ retire un fichier. Rien n’est enregistré avant **Créer** ou **Enregistrer**. Les types et la
taille autorisés sont définis par l’administration pour chaque champ ; les autres fichiers sont refusés dès le
téléversement. Dans la liste, les images apparaissent en petit aperçu et les autres fichiers avec un trombone (trois
au plus, puis « +2 », etc.) ; les détails les montrent tous. Un clic sur une image ou un PDF – ou sur
« +2 » – affiche le fichier dans une **fenêtre d’aperçu** : les flèches (aussi les touches fléchées) parcourent tous
les fichiers du champ ; en haut se trouvent **Ouvrir dans un nouvel onglet**, **Télécharger** et **Fermer** (aussi
Échap). Les autres fichiers sont téléchargés directement. Seules les personnes autorisées à lire la table voient ses fichiers.
Le filtre **« avec fichiers » / « sans fichiers »** trouve les enregistrements avec ou sans pièce jointe.

Les boutons visibles dépendent de vos droits : avec un simple droit de lecture, « Nouvel enregistrement », « Modifier »
et « Supprimer » manquent.

> **Suppression impossible ?** Un enregistrement ne peut pas être supprimé tant que d’autres enregistrements y font
> référence – p. ex. une commande qui a encore des lignes de commande. Le message indique la raison, p. ex.
> « 1 × Lignes de commande (via « Commande ») ». Supprimez d’abord les enregistrements rattachés.

**Voir les enregistrements supprimés :** avec le droit de suppression, le filtre « Enregistrements supprimés » affiche
aussi les entrées supprimées, que vous pouvez récupérer via **Restaurer** sur la ligne (smartphone : « Détails → Restaurer »). Si un autre enregistrement a
entre-temps la même valeur dans un champ unique, le message « Conflit de données » s’affiche et l’enregistrement reste
supprimé.

> **Modifié ou supprimé entre-temps ?** Si quelqu’un modifie l’enregistrement pendant que vous le modifiez, SAFT
> signale « Modifié entre-temps » avec le nom et l’heure lors de l’enregistrement, et la fenêtre reste ouverte avec vos
> saisies. **Recharger** la ferme et affiche l’état actuel ; **Enregistrer quand même** écrase la modification de l’autre
> personne avec vos saisies (noté dans l’historique comme écrasement délibéré). Si l’enregistrement a été supprimé,
> l’enregistrement des modifications est refusé. Il en va de même pour les formulaires de l’administration (rôles,
> utilisateurs, menus, tables …).

> **L’app est en cours de sauvegarde ?** Pendant une sauvegarde, l’app est en lecture seule pour tous – en général la
> nuit, après « Sauvegarder maintenant » aussi en journée, de quelques secondes à quelques minutes. L’enregistrement
> signale alors « L’app … est en cours de sauvegarde », et la fenêtre reste ouverte avec vos saisies ; enregistrez à
> nouveau dans un instant. La lecture et l’export continuent.

> **« Restauration en cours » ?** Lorsque le super-admin restaure les données d’une app depuis une sauvegarde, l’app
> est verrouillée pour tous : ses tables affichent « Restauration en cours », ses entrées de menu manquent, les rapports
> en indiquent la raison. Ensuite l’app est de retour, à l’état de la sauvegarde ; ressaisissez ce que vous avez saisi
> depuis. L’historique d’un enregistrement indique alors « Restauré depuis la sauvegarde du … », et les entrées plus
> anciennes ne peuvent plus être annulées.

### 4.3 Tables liées : la vue maître-détail

Les tables sont souvent liées entre elles : un **client** a des **commandes**, une commande a des **lignes de
commande**. La vue maître-détail montre ces relations **sur une seule page, les unes sous les autres** :

![Cascade maître-détail](images/fr/04-cascade.png)

Fonctionnement :

1. **Cliquer sur une ligne** : dans la liste (ici *Clients*), cliquez sur un enregistrement. Il est **mis en
   évidence en couleur**.
2. **Aperçu** : en dessous apparaissent les informations du client sélectionné – les champs dont les colonnes sont visibles dans la
   liste (y compris celles affichées par vous-même) et les champs obligatoires –, pour chaque champ le nom
   et à côté la valeur, dans jusqu’à trois blocs côte à côte (nombres alignés à droite, longs textes sur plusieurs
   lignes) …
3. **… et ses détails** : ici le tableau de ses **commandes**. Si vous y cliquez sur une commande, elle est aussi mise
   en évidence …
4. **… et ses propres détails apparaissent en dessous** : ici les **lignes de commande**.
5. Les **valeurs liées** (ici les noms d’articles) sont cliquables et affichent l’enregistrement lié dans un aperçu
   (voir [4.5](#45-jeter-un-coup-dœil-à-un-enregistrement-lié-aperçu)).

Autres règles :

- **Annuler la sélection :** cliquez à nouveau sur la ligne mise en évidence.
- **Choisir une autre ligne :** tout ce qui se trouve en dessous est reconstruit.
- **Supprimer l’enregistrement sélectionné :** la sélection est annulée, l’aperçu et les détails en dessous
  disparaissent immédiatement.
- **Jusqu’à quatre niveaux** sont affichés les uns sous les autres (liste + trois niveaux de détail).
- **Plusieurs tables de détail au même niveau** (p. ex. un client a des *commandes* et des *factures*) apparaissent
  sous forme d’**onglets**. Le libellé indique aussi la liaison, p. ex. « Commandes (via « Client ») ». Deux liaisons
  provenant de la même table restent ainsi distinctes. Le niveau suivant apparaît sous l’onglet dans lequel vous avez
  fait votre sélection. Un autre onglet ne charge sa table qu’à son ouverture ; un indicateur de chargement apparaît
  brièvement. Le clic sur un enregistrement reste ainsi rapide, même s’il a de nombreuses tables de détail.
- **Nouvel enregistrement dans une table de détail :** la liaison est renseignée automatiquement – une nouvelle ligne
  de commande appartient toujours à la commande sélectionnée. Sous un enregistrement supprimé, on ne peut pas créer de
  nouveaux enregistrements ; le bouton y manque.
- **La modification** se fait ici aussi avec les boutons de la ligne concernée (smartphone : **« Détails »**).
- **Signets et liens :** votre sélection figure dans la barre d’adresse du navigateur. Un rechargement ou un lien
  transmis affichent exactement la même vue. Qui quitte la page et revient avec « Retour » retrouve aussi sa
  sélection. « Retour » ne parcourt toutefois pas les clics sur les lignes un à un : la touche mène à la page
  précédente.

### 4.4 Comment la vue maître-détail décide de ce qu’elle affiche

![Logique de la cascade](images/fr/10-cascade-logic.svg)

- **Les détails** qui apparaissent sous une table sont une **propriété de la table** et sont définis dans le
  Concepteur de tables (voir [Guide d’administration, chapitre 4](ADMIN_GUIDE.fr.md#4-concepteur-de-tables)) – via des champs de liaison ou des
  [liaisons de tables](ADMIN_GUIDE.fr.md#11-liaisons-de-tables), y compris vers des tables d’autres bases de données. C’est
  pourquoi vous voyez toujours les mêmes lignes de commande sous une commande – **peu importe** que vous soyez passé
  par « Données → Commandes » ou par « Données → Clients » puis une commande.
- **Les droits s’appliquent par table :** une table de détail n’apparaît que si vous avez le droit d’**afficher**
  cette table. Sans droit de lecture sur les lignes de commande, vous voyez la commande, mais aucune ligne en dessous.
- **Les enregistrements supprimés** n’apparaissent dans la cascade que pour les utilisateurs ayant le droit de
  suppression.
- **Sécurité :** la sélection dans la barre d’adresse est vérifiée à chaque appel. Si une partie ne correspond pas
  (p. ex. une commande qui n’appartient pas au client sélectionné), la sélection est coupée à cet endroit – des
  données étrangères ne sont jamais affichées.

### 4.5 Jeter un coup d’œil à un enregistrement lié (aperçu)

Les valeurs liées – p. ex. l’**article** d’une ligne de commande ou le **client** d’une commande – sont cliquables dans
les tableaux. Un clic ouvre à droite une fenêtre avec toutes les données de l’enregistrement lié, **sans quitter la
page actuelle** :

![Aperçu](images/fr/06-preview.png)

- **Fermer** ramène à la vue inchangée.
- **« Aller à « Articles » »** (1) ouvre la table *Articles* avec cet article sélectionné – y compris ses détails en
  dessous.
- Sans droit de lecture sur la table liée, la valeur n’est pas cliquable.
- Si l’enregistrement lié est supprimé, la fenêtre l’indique clairement.

**Adresses web :** les champs de type *URL* sont eux aussi cliquables dans les listes, les détails, l’aperçu et les
rapports. Ils ouvrent l’adresse dans un nouvel onglet ; SAFT reste ouvert sans changement, ligne sélectionnée comprise.
Lors de la modification, le symbole à droite dans le champ ouvre l’adresse saisie, tant qu’elle est valide.

### 4.6 Règles de contrôle à la saisie

Sous certains champs figure un **texte d’aide** en petits caractères, p. ex. « Date du paiement, pas du
justificatif ». Il indique ce qu’il faut saisir dans le champ ; votre administrateur le définit comme description du champ.

Lors de l’enregistrement, l’application contrôle les saisies selon les réglages du Concepteur de tables. Les erreurs
sont affichées au champ concerné :

| Contrôle | Exemple de message |
|---|---|
| Champ obligatoire | « Le champ Titre est obligatoire. » |
| Longueur / plage de valeurs | nombre maximal de caractères, minimum, maximum |
| E-mail / URL | le format est contrôlé ; un champ de type *URL* n’accepte que des adresses web avec `https://` ou `http://`, pas de chemins vers des lecteurs ou des serveurs |
| Unique | « … est déjà utilisé » (les enregistrements supprimés ne comptent pas) |
| Liste de sélection | uniquement les valeurs prédéfinies |
| Liaison | uniquement des enregistrements existants et non supprimés |
| Utilisateur | uniquement des utilisateurs actifs ayant un rôle dans l’app, ou vous-même ; une autre valeur déjà enregistrée peut rester |
| Fichier | uniquement les types de fichiers autorisés, au plus la taille et le nombre définis |

### 4.7 Exporter des données

**« Exporter »** en haut d’une liste enregistre la vue actuelle dans un fichier sur votre ordinateur : **Excel
(.xlsx)** ou **CSV (.csv)**. Le bouton apparaît si l’export est autorisé pour la table (voir
[Guide d’administration, chapitre 4](ADMIN_GUIDE.fr.md#4-concepteur-de-tables)) et si votre rôle a le droit **Exporter** (voir [Guide d’administration, chapitre 2](ADMIN_GUIDE.fr.md#2-rôles-et-droits)).

Le fichier contient ce que la liste affiche à ce moment :

- **Enregistrements :** tous les résultats sur toutes les pages, avec le filtre, la recherche et le tri actuels. Dans
  une table de détail, il s’agit uniquement des enregistrements de l’entrée sélectionnée.
- **Colonnes :** les colonnes actuellement visibles, y compris votre propre choix de colonnes et les colonnes affichées
  « Créé le/par » et « Modifié le/par » (personnes avec leur nom).
- **Valeurs :** telles qu’affichées, p. ex. le libellé d’une liste de sélection et « Oui » ou « Non ». Les textes
  longs figurent en revanche intégralement dans le fichier.

| Format | Particularités |
|---|---|
| **Excel** | Les nombres et les dates sont de vraies valeurs avec lesquelles vous pouvez calculer. Une cellule Excel contient au plus 32 767 caractères ; les textes plus longs y sont tronqués. Les nombres de plus de 15 chiffres sont enregistrés comme texte pour qu’aucun chiffre ne se perde. |
| **CSV** | Dans la notation de la langue choisie : en français et en italien séparé par des points-virgules (`1234,50`, `01/02/2026`), en allemand par des points-virgules (`1234,50`, `01.02.2026`), en anglais par des virgules (`1234.50`, `01/02/2026`). Ainsi, Excel dans la même langue ouvre directement le fichier en colonnes. Les textes commençant par `=`, `+`, `-` ou `@` reçoivent un `'` initial pour se protéger contre l’injection de formules. |

L’export s’exécute comme **travail** (voir [Mes travaux](#3-interface-et-tableau-de-bord)) : les petites listes
arrivent tout de suite en téléchargement, comme d’habitude. Si cela dure plus de quelques secondes, SAFT vous conduit à
la page du travail avec une barre de progression ; à la fin, le fichier y est prêt sous **Télécharger le résultat** et
reste disponible 24 heures – aussi sous **Mes travaux** si vous avez quitté la page entre-temps. À titre indicatif, SAFT
traite quelques centaines de lignes par seconde. Par défaut, un export comprend au plus 500 000 enregistrements
(l’administration peut modifier ou lever la limite) ; s’il y a plus de résultats, un avertissement s’affiche et aucun
fichier n’est créé – restreignez alors la sélection avec un filtre ou la recherche.

**Uniquement les enregistrements sélectionnés :** cochez les cases en début de ligne (aussi sur toutes les pages
avec **« Sélectionner tout (N) »** ; vous pouvez ensuite en décocher certains) et choisissez
**« Exporter la sélection »** dans la barre au-dessus du tableau. Le fichier ne contient alors que les enregistrements
sélectionnés que le filtre affiche, dans l’ordre de la liste et avec les mêmes colonnes et formats que ci-dessus ; la
même limite s’applique. Cela fonctionne aussi dans les tableaux de détail et pour les tables connectées. Les cases
apparaissent dès que vous avez le droit d’exporter, même sans le droit *Modifier*.

> **Protection des données :** chaque export est consigné dans le journal des modifications. Le fichier exporté
> n’est cependant plus soumis à aucun contrôle des droits. Manipulez-le donc avec soin.

### 4.8 Importer des données

**« Importer »** en haut d’une liste crée de nouveaux enregistrements à partir d’un fichier – par exemple : télécharger
un modèle vide, le remplir en dehors de SAFT et le réimporter. Le bouton apparaît si l’import est autorisé pour la table
(voir [Guide d’administration, chapitre 4](ADMIN_GUIDE.fr.md#4-concepteur-de-tables)) et si votre rôle a les droits
**Créer** et **Importer**.

- **Télécharger le modèle :** un fichier Excel vide avec tous les champs que l’on peut remplir ; les champs obligatoires
  sont marqués d’un `*`. Un export de la table convient aussi comme modèle.
- **Importer un fichier … :** Excel (.xlsx) ou CSV, au plus 20 Mo et 100 000 lignes. La première ligne contient les
  en-têtes de colonnes – le libellé du champ dans l’une des langues actives ou son nom technique. Les colonnes sans champ
  correspondant, p. ex. des champs calculés issus d’un export, sont ignorées et indiquées. Si l’entrée de menu affiche
  un formulaire propre, le modèle ne contient que ses champs modifiables ; les colonnes d’autres champs sont aussi
  ignorées.
- **Contrôle :** SAFT contrôle le fichier comme lors d’une saisie manuelle : champs obligatoires, longueur, plage de
  valeurs, e-mail/URL, valeurs uniques (aussi à l’intérieur du fichier) et règles de la table. Jusqu’à 2 000 lignes,
  cela se fait tout de suite dans la boîte de dialogue : si quelque chose ne va pas, une liste avec ligne, colonne et
  raison s’affiche et **rien** n’est créé ; sinon, la deuxième étape indique le nombre de nouveaux enregistrements. Les
  fichiers plus grands ne sont contrôlés entièrement que lors de l’import ; la deuxième étape le dit. Seul **Importer**
  crée les enregistrements.
- **Comme travail :** l’import s’exécute comme [travail](#3-interface-et-tableau-de-bord) en deux phases – d’abord
  **vérification**, puis **importation** –, la progression nomme les deux. Les petits fichiers sont terminés tout de
  suite, et le message indique le nombre d’enregistrements. Pour les gros, SAFT vous conduit à la page du travail ;
  comptez quelques minutes par dizaine de milliers de lignes, car chaque enregistrement est créé comme à la main. Si le
  contrôle trouve des erreurs, le travail se termine en échec avec la liste des erreurs, et rien n’est créé. **Annuler**
  ou une erreur pendant l’importation retire aussi tous les enregistrements créés jusque-là – c’est toujours tout ou
  rien.
- **Les valeurs** peuvent être écrites comme le fournit l’export : listes de sélection avec libellé ou valeur
  enregistrée, oui/non (aussi Ja/Nein, Yes/No, Sì/No, 1/0), liaisons avec le nom affiché (p. ex. « ACME AG ») ou le
  numéro, dates sous la forme 31.12.2026, 31/12/2026 ou 2026-12-31, nombres sous la forme 1234,50, 1234.50 ou
  1'234.50.
- **Les champs utilisateur** avec l’e-mail ou le nom de la personne (comme dans l’export), sans tenir compte des
  majuscules. Seules les personnes proposées par le formulaire entrent en ligne de compte : utilisateurs actifs avec un
  rôle de l’app, et vous-même. Si un nom correspond à plusieurs personnes, indiquez l’e-mail ; une personne sans rôle
  de l’app est signalée comme erreur avec la ligne. Si le champ est vide et que « Préremplir avec la personne qui crée »
  est activé, SAFT vous y inscrit.
- **Les champs de fichiers** ne figurent pas dans le modèle et restent vides lors de l’import, même s’ils sont
  obligatoires ; la boîte de dialogue le signale.
- **Uniquement de nouveaux enregistrements :** les enregistrements existants ne sont jamais modifiés. Un export
  réimporté sans changement signale donc « déjà utilisé » pour les champs uniques.
- Les valeurs par défaut (numéros successifs, reprise) et les champs calculés sont définis comme lors de la saisie. Le
  journal des modifications contient une entrée « importé » avec le fichier et le nombre.

### 4.9 Rapports

**Rapports** dans le menu principal résume les données des tables du Concepteur de tables et des tables liées (via
leur [instantané](ADMIN_GUIDE.fr.md#états-des-données-pour-les-rapports)) – sous forme de liste, de tableau, de tableau croisé, de
diagramme à barres, linéaire ou circulaire, d’indicateur unique ou de frise chronologique (Gantt). Les droits nécessaires sont **Rapports : afficher**
(consulter) ou **créer** (créer ses propres rapports).

**L’éditeur** (création ou modification) fonctionne comme un tableau croisé dynamique :

| Zone | Signification |
|---|---|
| À gauche : table de base et champs | Choisir la table « la plus fine », p. ex. les lignes plutôt que les commandes. En dessous, ses champs et les champs des tables **parentes**, regroupés par liaison (p. ex. « Commande › Client », jusqu’à trois niveaux) ; avec un champ de recherche. |
| À droite : Colonnes de la liste | Sans valeurs, les **colonnes d’une liste** (un enregistrement par ligne) ; avec des valeurs, les champs selon lesquels on regroupe. Les champs de date peuvent être résumés par jour, semaine, mois, trimestre ou année. |
| À droite : Colonnes du tableau croisé | facultatif : un champ dont les valeurs deviennent des colonnes (**tableau croisé**). |
| À droite : Valeurs | Calculs : somme, moyenne, minimum, maximum (nombres), nombre, nombre distinct ; « Nombre d’enregistrements » sans champ ; **＋ Valeur calculée** avec sa propre formule et **＋ Indicateur à partir des valeurs** (voir ci-dessous). |
| À droite : Filtres | Condition et valeur dans une boîte de dialogue, selon le type de champ ; pour les dates aussi des périodes à partir du jour de l’exécution : « aujourd’hui », « jusqu’à aujourd’hui », « à partir d’aujourd’hui », « cette semaine / la semaine dernière / la semaine prochaine » (lundi à dimanche), « ce mois-ci / le mois dernier / le mois prochain », « cette année / l’année dernière / l’année prochaine », « les N derniers jours », « N prochains jours ». Un rapport enregistré « jusqu’à aujourd’hui » montre demain aussi les dates de demain. |
| À droite : Tri | un ou plusieurs **niveaux de tri**, p. ex. « statut, puis priorité décroissante, puis début » : **＋ Ajouter un niveau de tri** choisit une colonne du rapport, à côté le sens (croissant ou décroissant) ; l’ordre des niveaux se modifie avec la poignée, ✕ retire un niveau. Sans niveau, l’ordre par défaut s’applique (regroupé selon les lignes, une liste dans l’ordre de saisie). Si un champ est retiré ou déplacé dans les lignes ou les valeurs, le tri est supprimé. Les valeurs vides figurent à la fin, en ordre croissant comme décroissant, sur toutes les bases de données. |
| Au centre : Aperçu | recalcule après chaque modification (au plus 100 lignes). Au-dessus, l’affichage (tableau, tableau croisé, barres, lignes, secteurs, indicateur, frise chronologique) ; ceux qui ne conviennent pas sont bloqués, l’info-bulle en donne la raison. Un clic sur un en-tête de colonne trie selon cette colonne (croissant, décroissant, aucun) ; Maj+clic l’ajoute comme niveau de tri supplémentaire. Avec plusieurs niveaux, leur numéro figure à côté de la flèche. |

**Créé et modifié :** à la fin de la liste des champs de chaque table se trouvent **Créé le**, **Modifié le**,
**Créé par** et **Modifié par** (pas pour les tables connectées ni pour les tables d’autres apps). Les deux dates se
comportent comme des champs de date. Les personnes apparaissent avec leur nom ; elles servent de colonne, de
regroupement et de nombre, et une évaluation regroupée est triée par nom. Une liste ne peut pas être triée par
personne. Comme filtres, il y a des personnes précises, *est vide*, *n’est pas vide* et **« c’est moi »** : la
personne qui exécute l’évaluation. Une évaluation partagée « Mes commandes » montre ainsi à chacun les siennes.
**Les champs utilisateur** (p. ex. *Responsable*) se comportent de la même manière.

**Valeurs d’enregistrements enfants :** une liste peut aussi afficher, pour chaque enregistrement, les valeurs des
enregistrements qui pointent vers lui – p. ex. toutes les unités organisationnelles d’une initiative dans une cellule
(« FIN, BAU »). Sous la liste des champs se trouvent pour cela les sections repliées **Listes d’enregistrements
enfants**, une par table enfant, p. ex. « Liste depuis UO des initiatives (via « Initiative ») » ; un clic la déplie, une
recherche ouvre les sections correspondantes. Elles contiennent les champs de la table enfant et de ses tables
parentes (p. ex. « UO des initiatives › Unité organisationnelle › Code »). Un tel champ (signe ≡) ne fonctionne que comme
**colonne d’une liste** – pas dans les valeurs, les colonnes d’un tableau croisé, les filtres, les formules ou la
frise chronologique ; dans un rapport groupé, les sections sont verrouillées. La cellule nomme chaque valeur une seule fois, par
ordre croissant et sans valeurs vides, au maximum 20, puis « … (+n) ». Les enregistrements enfants supprimés et ceux que
vous ne pouvez pas voir sont omis ; les enregistrements sans enfants ont une cellule vide et viennent en dernier lors
d’un tri sur cette colonne. Les tables enfants sont des tables de la même app, pas des tables connectées. Pour filtrer
ou grouper selon des valeurs enfants, choisissez la table enfant comme table de base (une ligne par enregistrement
enfant).

On **fait glisser** les champs de la liste vers une zone ou on les attribue avec **＋** (aussi au clavier) ; ils peuvent
être déplacés à l’intérieur d’une zone et entre les zones, ✎ modifie le libellé ou le filtre, ✕ supprime. Au-dessus de
l’aperçu figure une **phrase qui décrit le rapport**, p. ex. « Somme Montant par mois (date de commande), réparti par
catégorie ; seulement statut différent de « annulé » » – elle apparaît aussi sur la page de résultat et dans la liste.
Les enregistrements supprimés ne sont jamais comptés.

**Valeurs et colonnes calculées :** là où un champ enregistré fait défaut, une **formule** calcule par enregistrement.

- **＋ Valeur calculée** (sous « Valeurs ») résume une formule – comme somme, moyenne, minimum ou maximum, p. ex.
  *volume d’achat* = somme de `[Quantité] × [Article › Prix d’achat]`.
- **＋ Colonne calculée** (sous « Colonnes de la liste », uniquement dans les listes sans valeurs) affiche le résultat
  par enregistrement, p. ex. *marge* = `[Prix de vente] − [Prix d’achat]`. La colonne peut être triée et exportée.
- **Éditeur de formules :** **Éditeur** au-dessus du champ de formule ouvre une boîte de dialogue avec des éléments :
  les champs numériques accessibles – y compris les champs des tables parentes comme « Article › Prix d’achat » –,
  d’abord repliés ; un clic insère `[libellé]` au curseur. S’y ajoutent les opérateurs `+ − × ÷ ( ) ;` et les fonctions `round(x; décimales)`, `roundup(x; décimales)` (arrondir vers le haut), `rounddown(x; décimales)` (arrondir vers le bas), `abs(x)`, `min(a; b)`, `max(a; b)` et
  `coalesce(x; remplacement)`. Au lieu de `×` et `÷`, on peut taper `*` et `/`.
  Quand la souris pointe sur un élément, l’encadré à droite l’explique ; en dessous, le contrôle se fait pendant la
  saisie. **Appliquer** reporte la formule dans le champ. Les champs des tables parentes ne montrent que ce que vous
  pouvez voir : si l’enregistrement parent vous est masqué, la valeur est vide, et le résultat de la formule aussi.
- **Aide IA dans l’éditeur de formules :** avec le droit **« Assistant IA : Formules »** (et une IA configurée et
  activée), chaque éditeur de formules affiche au-dessus de la formule la ligne **« Décrivez ce que la formule doit
  faire »**, également dans la modification groupée, les traitements et les règles. Écrivez avec vos mots, p. ex.
  « prix fois quantité, arrondi à 5 centimes », puis cliquez sur **Proposer** (ou appuyez sur Entrée). L’IA écrit la
  formule dans l’éditeur ; en dessous figurent comme toujours la vérification, dans la modification groupée l’exemple,
  et désormais **« En mots (IA) »**, une phrase qui dit ce que fait la formule. Vous ne voyez que des formules qui
  passent la vérification. Si l’IA ne trouve pas de champ adéquat, elle pose une question et votre formule reste en
  place. **Formule précédente** rétablit la formule d’avant la proposition, **Expliquer la formule** décrit en mots
  une formule existante. L’IA ne connaît que les noms et les descriptions des champs, aucun enregistrement, et elle
  n’enregistre rien : seul **Appliquer** place la formule dans le champ. Lisez la phrase en mots avant d’appliquer.
  Chaque demande compte dans votre limite quotidienne.
- **Dates :** `days_between([Début]; [Fin])` compte les jours civils du début à la fin (négatif si la fin est
  antérieure) ; avec date et heure, seule la date compte. Au lieu d’un champ, on peut utiliser `today()` – la date du
  jour dans le fuseau horaire de l’application, recalculée à chaque ouverture du rapport – ou une date fixe
  `'2026-12-31'`. Les champs date forment un groupe à part dans l’éditeur de formules, avec les fonctions `days_between`,
  `add_days`, `today` et `now`. Exemples : *En retard* = `days_between([Échéance]; today())`, *durée moyenne* = moyenne de
  `days_between([Début]; [Fin])`. **`add_days([Date]; n)`** donne une date n jours plus tard (n peut être négatif),
  p. ex. *Payable jusqu’au* = `add_days([Date de facture]; 30)` ; `now()` est la date et l’heure actuelles. Une colonne
  dont le résultat est une date affiche une date ; comme valeur calculée sur une date, seuls le minimum et le maximum
  sont possibles, p. ex. le dernier délai de paiement.
- **Filtre sur cette colonne :** en bas de la boîte de dialogue d’une colonne calculée, vous choisissez une condition
  (égal à, différent de, supérieur à, au moins, inférieur à, au plus, entre, est vide, n’est pas vide) et la valeur ; la
  liste n’affiche alors que les enregistrements correspondants. La comparaison porte sur la valeur affichée, arrondie.
  L’élément dans la construction indique le filtre, p. ex. « ƒ En retard · Filtre sur cette colonne : supérieur à 0 ».
  On obtient ainsi « en retard » (supérieur à 0) ou « échéance dans 14 jours » (`days_between(today(); [Échéance])`
  entre 0 et 14). Si la colonne donne une date, vous choisissez une date ou une période comme pour un champ date, p. ex.
  *Payable jusqu’au* « jusqu’à aujourd’hui ».
- **Contrôle pendant la saisie :** à droite au-dessus du champ de formule figure « La formule est valide. » ou
  l’erreur, p. ex. « « Nom » n’est pas un nombre ». Vous choisissez aussi le libellé et les **décimales** (2 par
  défaut).
- **Valeurs vides :** si un champ est vide, le résultat est vide – sauf avec `coalesce([champ]; 0)`. Une division par
  0 donne également un résultat vide. Le calcul est exact, dans la base de données.
- Dans la structure, les formules sont marquées par **ƒ** ; ✎ rouvre la boîte de dialogue. Si vous ajoutez des
  valeurs à une liste avec une colonne calculée, la colonne est marquée en rouge : les colonnes calculées n’existent
  que dans les listes.
- **Conseil :** si la valeur existe déjà comme champ enregistré (p. ex. calculé), ce champ est généralement le meilleur
  choix, par exemple *Valeur d’achat* des mouvements de stock : il conserve le prix au moment du mouvement.

La démo Entrepôt montre toutes les possibilités dans **Artikel-Kalkulation** (colonnes calculées),
**Bewegungskennzahlen je Artikelgruppe** (valeurs calculées) et l’indicateur **Lagerwert gesamt**.

**Indicateur à partir des valeurs :** une valeur calculée calcule par enregistrement, *avant* le résumé. Pour les
rapports entre valeurs résumées – p. ex. *budget par publication* = budget du projet ÷ nombre de publications du
projet – il existe **＋ Indicateur à partir des valeurs** (sous « Valeurs », dès qu’il y a une valeur). Il calcule par
ligne du résultat *après* le résumé :

- L’éditeur de formules propose comme éléments les autres **valeurs** (p. ex. « Nombre d’enregistrements ») et les
  **champs numériques regroupés** sous « Colonnes de la liste » (p. ex. « Projet › Budget (CHF) »), qui ont exactement
  une valeur par ligne. Les champs de date avec un niveau et les textes ne sont pas possibles, pas plus qu’un autre
  indicateur à partir des valeurs ; il n’y a pas de fonctions de date ici.
- Opérateurs, fonctions, contrôle pendant la saisie, libellé et décimales comme pour une valeur calculée ; une division
  par 0 donne un résultat vide. Dans la structure, l’indicateur est marqué **Σƒ** ; il peut être trié et exporté et
  fonctionne aussi dans les tableaux croisés et les graphiques.
- **Attention aux champs des tables parentes :** avec la table de base *Publications*, le budget du projet figure sur
  chaque ligne de publication. Regroupez selon ce champ (sous « Colonnes de la liste ») ou résumez-le avec la
  **moyenne** ou le **maximum** – avec la **somme**, un projet avec cinq publications compterait son budget cinq fois.

Exemple dans la démo Recherche : **Budget je Publikation** (table de base Publications, colonnes Projet et Projet ›
Budget (CHF), valeur Nombre d’enregistrements, indicateur `[Budget (CHF)] ÷ [Publikationen]`).

**Assistant IA :** s’il est configuré et que vous en avez le droit, le bouton **Assistant** en haut à droite ouvre un
panneau à côté de l’éditeur (lors de la création, il est déjà ouvert). Décrivez avec vos propres mots ce que vous voulez
voir, p. ex. « Volume d’achat par fournisseur 2026 en barres » ; la proposition remplit l’éditeur à côté et peut être
vérifiée et modifiée comme d’habitude. Rien n’est enregistré avant **Sauvegarder**. Le panneau affiche la conversation
sous forme d’historique : vos demandes, les questions et les propositions appliquées. Une saisie supplémentaire adapte
la proposition (« seulement les entrées », « en lignes ») ; **Annuler** rétablit l’état avant la dernière proposition,
**Recommencer** démarre une nouvelle conversation. Si l’assistant pose une **question**, acceptez avec **Oui,
faites-le** ou avec **Répondre** et un champ vide ; saisissez toute autre réponse. S’il existe plusieurs voies
sensées, il les propose comme **boutons de réponse** sous la question ; un clic est votre réponse, et un champ vide
vaut alors la première réponse (sa proposition). Pour un rapport enregistré, la
conversation est conservée, même après le rechargement de la page. Sur les écrans étroits, le panneau recouvre
l’éditeur et se ferme après une proposition appliquée ; le bouton **Assistant** le rouvre. L’assistant définit le nom du rapport tant que vous
ne le saisissez ou ne le modifiez pas vous-même ; **Recommencer** efface un nom ainsi défini. L’assistant crée aussi des
formules, des indicateurs à partir des valeurs et des filtres de date comme « jusqu’à aujourd’hui » ou « la semaine
prochaine » ; dans les listes aussi un filtre sur une colonne calculée : « factures en retard » donne la colonne `days_between([Échéance]; today())` avec le filtre « supérieur à 0 », « délai de paiement de 30 jours dépassé » la colonne `add_days([Date de facture]; 30)` avec « jusqu’à aujourd’hui ». Si un filtre sur le champ lui-même suffit (p. ex. « échéance avant aujourd’hui »), il pose celui-ci et aucune colonne calculée. Sont transmis
votre description et les noms des tables et champs de l’app actuelle que vous pouvez analyser, ainsi que les champs partagés d’autres apps –
**jamais d’enregistrements**. Le nombre
de demandes par jour est limité ; l’assistant indique combien il en reste aujourd’hui.

**Partager :** un rapport est privé ou **partagé**. Qui le voit et l’exécute dépend toujours des **droits sur les
données de la personne qui l’ouvre** : elle a besoin du droit de lecture sur chaque table concernée, y compris les
tables qui n’apparaissent que dans le filtre. Les rapports partagés portant sur des tables que vous ne pouvez pas lire
n’apparaissent pas dans votre liste ; un appel direct indique la table manquante. Seules les personnes ayant le droit
**Rapports : modifier** peuvent modifier les rapports d’autrui ; **Dupliquer** crée votre propre copie.

**Dans le menu :** les rapports partagés peuvent être placés dans un groupe de menu comme entrée de type **Rapport**
(voir [Guide d’administration, chapitre 3](ADMIN_GUIDE.fr.md#3-menus)).

**Frise chronologique (Gantt) :** une **liste** (sans valeurs ni colonnes de tableau croisé) peut s’afficher comme frise
chronologique, p. ex. projets, cours ou prêts : une barre horizontale par enregistrement, à gauche les colonnes de la
liste dans leur ordre de tri, à droite l’axe du temps. Choisissez **Frise chronologique (Gantt)** au-dessus de l’aperçu ;
la barre **Frise chronologique** en dessous reçoit les champs, qui ne doivent pas forcément être des colonnes de la liste :

| Réglage | Signification |
|---|---|
| Début, Fin | deux champs de date (date ou date/heure, affichés par jour) ; obligatoires. Au changement, les deux premiers champs de date de la liste sont présélectionnés. |
| Repère | facultatif, un troisième champ de date affiché en losange, p. ex. une échéance. Si la barre se termine après lui, elle est **en retard** et entourée de rouge. |
| Couleur selon | facultatif, un champ de sélection, de nombre, oui/non ou de texte. Vous choisissez une couleur de la palette par valeur ; les valeurs sans choix reçoivent la prochaine couleur libre. La légende figure sous le diagramme. Sans champ de couleur, toutes les barres ont une couleur. |
| Échelle (par défaut) | semaine, mois ou trimestre. |
| Colonnes sur le tableau de bord | les colonnes de la liste que la tuile du tableau de bord montre à côté des barres ; sans choix : la première. |

La période va automatiquement de la date la plus ancienne à la plus récente ; une ligne rouge marque **aujourd’hui** et
l’échelle hebdomadaire grise les week-ends. Sur la page de résultat, vous changez l’**Échelle** et choisissez un autre
début avec **À partir du** (**Toute la période** le réinitialise) ; les deux restent dans l’adresse de la page. Lacunes
dans les données : un enregistrement avec seulement un début a une barre ouverte jusqu’à aujourd’hui ; avec seulement
une fin, un repère s’y trouve. Les enregistrements sans début ni fin figurent sous le diagramme dans la liste **Sans
dates**, ceux dont la fin précède le début avec la mention **vérifier les dates**. Un clic sur une barre ouvre
l’enregistrement. L’impression passe par le navigateur ; Excel et CSV contiennent les colonnes de la liste.

**Vers l’enregistrement :** dans une liste, un clic sur une ligne (ou sur le lien de la première colonne) ouvre
l’enregistrement de la table de base – sur la page de résultat et dans la tuile, pas dans l’aperçu de l’éditeur. Les
tableaux groupés et les rapports sur des tables liées n’ont pas ce lien.

**Exporter :** sur la page de résultat, sous **Exporter**, en Excel ou CSV – tel que la page affiche le rapport
(liste, tableau groupé ou tableau croisé), sans la limite de l’aperçu. Dans Excel, les nombres et les dates restent des
nombres et des dates ; le CSV utilise les séparateurs et le signe décimal de la langue. Chaque export figure dans le
journal des modifications.

**Sur mon tableau de bord :** épingle le rapport comme **tuile propre** sur votre tableau de bord personnel (graphiques
et indicateurs en entier, tableaux et frises chronologiques avec les dix premières lignes). Les graphiques et indicateurs se placent d’abord
dans l’une des deux colonnes, les tableaux et frises chronologiques sur toute la largeur ; avec « Personnaliser le tableau de bord », vous
déplacez une tuile dans la zone large ou en sens inverse (voir [chapitre 3](#3-interface-et-tableau-de-bord)). Le même
bouton la retire. Vos droits sur les données s’appliquent là aussi.

**Liste des rapports :** la colonne **Affichage** montre tableau, tableau croisé, barres, lignes, secteurs,
indicateur ou frise chronologique avec une icône. La recherche trouve les noms et les descriptions ; des filtres restreignent par
**Affichage**, **Table de base**, **Créé par**, **Partagé** et **Modifié** (du–au), **Seulement les miens** montre vos
propres rapports.

> **Bon à savoir :** si le modèle de données change (champ désactivé ou supprimé), le rapport indique au lieu d’un
> résultat quel champ manque. Renommer ne pose pas de problème – les rapports font référence au champ lui-même, non à
> son nom.

**Les tables liées** (Connecteur de tables) ne sont pas interrogées en direct, mais via leur **instantané** – une copie
dans la base de données de SAFT (voir [Guide d’administration, chapitre 10](ADMIN_GUIDE.fr.md#états-des-données-pour-les-rapports)).

Le choix de la table de base comporte en haut un **champ de recherche** (libellé, nom technique, connexion) et affiche
une icône par table : base de données = table SAFT, nuage gris = liée sans instantané, nuage vert = liée avec
instantané (avec la date). Si vous choisissez une table liée, SAFT crée immédiatement les instantanés manquants – pour
elle et pour les tables liées accessibles via des liaisons que vous pouvez lire. Le **droit de lecture** sur la table
suffit. Si un instantané a plus d’un jour (`REPORTS_SNAPSHOT_STALE_HOURS`, 24 par défaut), une boîte de dialogue
demande : **Créer un nouvel instantané** ou **Utiliser l’existant**.

Une fois une table de base choisie, seules les tables qui lui sont **reliées par des liaisons** restent sélectionnables
(dans les deux sens, sur un nombre quelconque de niveaux) ; les autres apparaissent grisées sous « Non liée à … ».
Pour une table non liée, choisissez d’abord **Annuler la sélection** (première entrée de la liste). Si le rapport a
déjà des champs, SAFT demande confirmation avant le changement ou l’annulation, car les lignes, colonnes, valeurs et
filtres sont alors vidés.

Le résultat indique sous le tableau l’instantané utilisé, p. ex. « Instantané : Personnes (Recherche) du 04/12/2026
09:30 ». C’est toujours le **plus récent instantané complet** qui s’applique ; s’il est supprimé, le rapport calcule
automatiquement avec le précédent. Les liaisons entre tables liées de la même connexion s’utilisent comme d’habitude.
**Entre sources** – table SAFT et table liée, ou tables de connexions différentes – les
[liaisons de tables](ADMIN_GUIDE.fr.md#11-liaisons-de-tables) font le lien ; leurs champs apparaissent dans l’arborescence des
champs sous le libellé de la liaison, p. ex. « Contacts › Personne (Recherche) › Nom ».

### 4.10 Créer des documents

S’il existe un **modèle de document** pour une table (p. ex. « Facture » pour les justificatifs), l’icône **« Créer un
document »** (flèche vers le bas) apparaît dans la ligne d’un enregistrement ; sur smartphone, elle se trouve dans la
fenêtre de détails. Elle n’apparaît que si votre rôle a le droit *Documents: générer*.

1. Cliquer sur l’icône. S’il y a plusieurs modèles, choisir le **modèle**.
2. **« Déposer dans le champ … »** (présélectionné) dépose en plus le PDF avec l’enregistrement, p. ex. dans les
   fichiers du justificatif. L’interrupteur n’apparaît que si le modèle a un champ de dépôt et que vous pouvez modifier
   l’enregistrement.
3. **Créer** télécharge le PDF.

Le PDF figure sur le papier à lettres de votre organisation, avec champ d’adresse pour enveloppes à fenêtre et numéros
de page. Nombres, dates et valeurs de sélection apparaissent dans la langue du modèle ou de l’enregistrement ; l’administration
définit dans les paramètres globaux (onglet Langues) si les nombres suivent la notation suisse (1'234.50) ou celle de la langue (1 234,50).

Les **documents déposés** sont protégés en écriture : une nouvelle création dépose une **nouvelle version** à côté
(`Rechnung-V-2025-001 (2).pdf`) ; rien n’est jamais écrasé. Seules les personnes autorisées à supprimer les
enregistrements de la table peuvent retirer un tel document du champ de fichiers ; sinon un message apparaît aussitôt
et le fichier reste. Lors de la **copie** d’un enregistrement, les documents créés ne sont pas repris. Chaque document
créé figure dans l’**historique** de l’enregistrement (« document généré », avec modèle, nom de fichier et valeur de
contrôle SHA-256) – même s’il a seulement été téléchargé.

Si le champ de fichiers est plein (nombre maximal de fichiers), le document est seulement téléchargé ; un message le
signale.

**Plusieurs enregistrements à la fois** (p. ex. toutes les factures d’un semestre) :

1. Dans la liste, choisir les enregistrements avec les **cases à cocher** au début de la ligne. La case dans l’en-tête
   du tableau sélectionne toute la page ; SAFT propose ensuite de sélectionner **tous** ceux que le filtre affiche –
   aussi sur les pages suivantes.
2. Cliquer sur **« Créer des documents »** dans l’en-tête du tableau, choisir le modèle et la **sortie** : **un PDF
   avec tous les documents** (pour imprimer ; chacun commence sur une nouvelle première page du papier à lettres) ou
   **ZIP avec un fichier par document**.
3. **« Déposer dans le champ … de chaque enregistrement »** (présélectionné) dépose chaque document auprès de son
   enregistrement, comme ci-dessus.
4. **Créer** télécharge le fichier (p. ex. `Rechnung-2026-11-22.pdf`). Avec de nombreux enregistrements, cela
   s’exécute comme [travail](#3-interface-et-tableau-de-bord) : SAFT vous conduit à sa page, la progression compte les
   documents, et à la fin le fichier y est prêt pendant 24 heures sous **Télécharger le résultat**. **Annuler** arrête le
   passage ; les documents déjà déposés restent auprès de leurs enregistrements.

Le message qui suit indique combien de documents ont été créés et déposés et, par enregistrement, ce qui n’a pas pu
être déposé (p. ex. champ plein) – ces documents figurent tout de même dans le fichier. Il n’y a de limite que si
l’administration en fixe une ; avec de très nombreux documents, le ZIP est la meilleure sortie, car un PDF unique
fusionne toutes les pages d’un coup. L’action groupée ignore les
enregistrements supprimés.

**Envoyer par e-mail :** Si le modèle prévoit un e-mail et que votre rôle a le droit *Documents : envoyer*, le dialogue
affiche l’interrupteur **« Envoyer par e-mail »**. **À**, **objet** et **texte** sont préremplis à partir du modèle
(p. ex. l’adresse du client) et peuvent être modifiés avant l’envoi ; séparez plusieurs adresses par des virgules.
**Copie à moi** vous envoie une copie cachée. Le PDF est joint ; les documents envoyés sont déposés avec
l’enregistrement si possible. L’**historique** indique « document envoyé » avec destinataire et objet. Dans l’action
groupée, **« Envoyer par e-mail pour chaque enregistrement »** envoie à chaque enregistrement son e-mail avec l’objet
et le texte du modèle – chacun dès que les documents d’une étape sont déposés ; le message qui suit indique combien
d’e-mails ont été envoyés et quels enregistrements n’ont pas d’adresse valable.

**QR-facture :** Si le modèle ajoute une QR-facture, la **section paiement avec récépissé** figure en bas de la
dernière page ou sur une page propre – avec montant, référence et votre client comme débiteur. Les clients la paient avec
leur app bancaire (scanner le code QR) ou au guichet postal. S’il manque des informations (p. ex. un IBAN valable dans le
papier à lettres) ou si le montant n’est pas un nombre, un message indique la raison et le document n’est pas créé –
adressez-vous à l’administration.

**En Word :** Si le modèle autorise aussi Word, choisissez dans la boîte de dialogue le **Format** **PDF** ou **Word**. Le
fichier Word (.docx) est destiné à être retravaillé, p. ex. pour adapter une lettre : il a l’en-tête, le champ d’adresse
et les tableaux comme le PDF, mais sans arrière-plan du papier à lettres et sans QR-facture. Il est seulement
téléchargé – c’est toujours le PDF qui est déposé et envoyé par e-mail. Plusieurs enregistrements en Word arrivent dans
un ZIP.

---

### 4.11 Modifier plusieurs enregistrements (modification groupée)

La modification groupée change un champ pour de nombreux enregistrements en une fois, sans les ouvrir un par un – par
exemple toutes les inscriptions de *liste d’attente* à *actif*, remplacer un enseignant dans tous les cours d’un
semestre ou augmenter de 5 % le tarif de tous les cours d’une branche.

1. **Sélectionner :** restreignez la liste par un filtre ou une recherche et cochez les **cases** en début de ligne. La
   case dans l’en-tête du tableau sélectionne les lignes de la page ; la liste propose ensuite **« Sélectionner tout (N) »**
   sur toutes les pages. Seuls les enregistrements que le filtre affiche sont modifiés.
2. **« Modifier … »** dans la barre au-dessus du tableau ouvre la boîte de dialogue. Cochez les champs à modifier et
   choisissez pour chacun comment : **définir** (une valeur pour tous, avec le champ de saisie habituel), **vider**,
   **calculer**, **remplacer** ou **formule** (voir ci-dessous). Tous les autres champs restent inchangés. Si
   l’entrée de menu affiche un formulaire propre, la boîte de dialogue ne propose que ses champs modifiables.
3. L’**aperçu** en dessous montre jusqu’à dix enregistrements qui changent, avec *avant → après*, compte ceux qui
   restent inchangés et donne des remarques, p. ex. sur les plages de numéros. Si un calcul échoue, la raison apparaît
   en rouge dans l’exemple.
4. **« Vérifier seulement »** contrôle tous les enregistrements sélectionnés sans rien modifier ; la boîte de dialogue
   reste ouverte. **« Modifier N enregistrements »** contrôle et modifie.

**Calculer, remplacer, formule :** ces modes calculent la nouvelle valeur de chaque enregistrement à partir de sa valeur
précédente.

- **calculer** pour les nombres : + − × ÷ ou « modifier de % » (aussi négatif, −10 %). L’arrondi est commercial aux
  décimales du champ, au choix à moins de décimales ou à un **multiple** (p. ex. 0,05). Exemple : tarif des cours d’une
  branche plus 5 %, arrondi à 0,05 – 12.34 devient 12.95. Le **type d’arrondi** est *commercial*, *vers le haut*
  (en s’éloignant de 0) ou *vers le bas* (vers 0, c.-à-d. tronquer) ; arrondi vers le haut à 0,05, 12.34 devient
  13.00. Sous le champ des décimales ou du multiple figure le nombre de décimales admis par le champ. Pour les dates : ± jours ou ± mois, p. ex. échéance des
  factures ouvertes + 30 jours. En fin de mois, la date reste dans le mois (31.01 + 1 mois = 28.02) ; une heure reste
  inchangée.
- **remplacer** pour le texte : texte recherché → remplacement dans la valeur, toutes les occurrences. Au choix
  **« Respecter la casse »**, **« Mot entier uniquement »** (ni lettre ni chiffre avant et après) et **« Reprendre la
  casse »** (le remplacement s’écrit en majuscules ou minuscules comme l’occurrence). Exemple : « str. » → « strasse »
  avec « Reprendre la casse » fait de « Bahnhofstr. 3 » « Bahnhofstrasse 3 » et de « Str. des 1. Mai » « Strasse des 1.
  Mai ». C’est toujours un texte recherché par champ et par passage ; il n’y a ni jokers ni expressions régulières.
- **formule** pour les nombres, oui/non et dates : une formule comme pour les champs calculés, calculée pour chaque
  enregistrement. Le nom du champ désigne sa valeur précédente ; les autres champs, les champs calculés et les sommes
  sur les enregistrements de détail sont permis. Exemple : `round(tarif * 1.05 / 0.05, 0) * 0.05`, arrondi vers le haut `roundup(tarif * 1.05 / 0.05) * 0.05`. Avec des dates : `days_between(debut, today())` ou un champ oui/non
  `echeance < today()` ; pour un champ date p. ex. `add_days(delai, 7)` (une semaine plus tard) ou
  `add_days(today(), 14)`, pour date et heure aussi `now()`. `today()` et `now()` sont fixés au démarrage de la
  modification groupée, même si elle dure au-delà de minuit. Si la formule donne un nombre pour un champ date ou
  inversement, le contrôle le signale. Sous la saisie
  s’affiche si la formule est correcte. Une division par 0 est une erreur et empêche la modification groupée.
  Les **champs de l’enregistrement lié** s’écrivent comme pour les champs calculés, `liaison.champ`, p. ex. dans les
  cours `kursart.tarif_semester` (le tarif du type de cours) ou `round(kursart.tarif_semester * 1.05, 2)`. Si la
  liaison est vide, la valeur est vide et l’enregistrement reste inchangé. Seul ce que vous pouvez voir est lu : sans
  droit de lecture sur la table de la liaison, le contrôle refuse la formule, et un enregistrement lié qui vous est
  masqué est lu comme vide. Si une liaison pointe vers la même table (p. ex. `superieur`), la formule ne peut pas lire
  un champ que la même modification groupée modifie – le résultat dépendrait de l’ordre.
  **Éditeur de formules :** **Éditeur** au-dessus du champ de formule ouvre une boîte de dialogue avec les champs de
  cette table, de l’enregistrement lié et des tables de détail (d’abord repliés), les opérateurs et les fonctions ; la
  recherche les trouve, un clic les insère au curseur, et l’explication à droite indique la syntaxe et un exemple au
  survol. Les champs que la même modification groupée changerait via une liaison vers la même table sont omis. Sous la
  formule s’affichent en continu si elle est correcte et le résultat pour le premier enregistrement sélectionné (avant
  → après). **Appliquer** reporte la formule dans la boîte de dialogue « Modifier … ».

Si la valeur précédente est vide, si un texte n’a pas d’occurrence ou si une formule ne donne rien, l’enregistrement
reste inchangé ; l’aperçu et le message le comptent comme « sans valeur ou sans occurrence ». Tous les modes voient les
valeurs d’avant la modification groupée, même si plusieurs champs sont modifiés à la fois. Si un résultat ne tient pas
dans le champ (trop de chiffres, texte trop long), c’est une erreur ; rien n’est tronqué.

SAFT contrôle chaque enregistrement comme lors d’une modification manuelle – champs obligatoires, règles de validation,
règles de la table et plugins (p. ex. un contrôle de conflits). C’est **tout ou rien** : si un enregistrement échoue,
aucun n’est modifié, et le message nomme les enregistrements avec la raison. Désélectionnez-les ou corrigez-les et
réessayez. Le contrôle voit déjà les autres enregistrements sélectionnés avec leurs nouvelles valeurs : un conflit peut aussi exister entre deux enregistrements sélectionnés, p. ex. deux cours du même enseignant à la même nouvelle heure. Les enregistrements qui ont déjà la nouvelle valeur restent inchangés. Avec beaucoup d’enregistrements, la
modification groupée continue comme **travail** ; vous voyez la progression sous *Mes travaux*. Si quelqu’un modifie un
des enregistrements pendant la modification groupée, elle est entièrement annulée.

Ne sont pas proposés les champs dont SAFT détermine la valeur ou qui ne peuvent pas recevoir la même valeur pour tous :
plages de numéros, champs calculés, fichiers et images. Les champs uniques ne peuvent pas être définis (une valeur pour
tous), mais vidés, remplacés ou calculés ; si une valeur apparaissait alors deux fois, le contrôle le signale. Les
champs obligatoires ne peuvent pas être vidés. Dans une table de détail (p. ex. les inscriptions d’un cours), le lien vers la table
principale est fixe. L’**historique** d’un enregistrement indique « (modification groupée) » pour ces modifications. Si
vous modifiez un champ qui décide quand un numéro est attribué, les enregistrements reçoivent leurs numéros dans l’ordre
de leurs clés.

**Supprimer et restaurer :** **« Supprimer la sélection »** supprime les enregistrements sélectionnés ; ceux auxquels
d’autres enregistrements font référence restent et sont comptés dans le message. Avec le filtre « Enregistrements
supprimés », **« Restaurer la sélection »** récupère les enregistrements supprimés.

**Annuler :** Le message de réussite d’une modification groupée propose le lien **« Annuler »**. Plus tard, vous
retrouvez les mêmes modifications groupées sous **« Dernières modifications groupées »** au-dessus de la table : les 20
dernières avec quand, qui, quoi et nombre, y compris « Supprimer la sélection » et « Restaurer la sélection ». Avant
l’annulation, un aperçu indique combien d’enregistrements reviennent et jusqu’à dix exemples avec *maintenant → après*.
Les anciennes valeurs proviennent du journal des modifications. Si un champ modifié a changé de valeur depuis,
l’enregistrement entier reste et le message le nomme ; les modifications d’autres champs ne comptent pas. Les
enregistrements qui ne passent plus un contrôle restent aussi, p. ex. parce que l’ancienne valeur d’un champ unique est
désormais attribuée. Si vous avez modifié plusieurs fois les mêmes enregistrements, annulez d’abord la dernière
modification groupée. Une annulation peut elle-même être annulée. Un champ renommé depuis est annulé sous son nouveau nom ; un champ qui n’existe plus ou qui est inactif reste tel quel, et l’aperçu comme le message le nomment. Les numéros attribués, les effets des plugins et les
e-mails envoyés restent. Vous annulez vos propres modifications groupées avec le droit *Modifier* (ou *Supprimer*),
celles d’autres personnes seulement avec le droit de voir le journal des modifications. Quand le journal des
modifications est raccourci, les modifications groupées plus anciennes disparaissent aussi de la liste.

**Afficher les enregistrements :** le lien **« Afficher les enregistrements »** dans « Dernières modifications
groupées » et dans la confirmation « Annuler » ouvre la liste avec exactement les enregistrements de cette modification
groupée ; les personnes ayant le droit *Supprimer* voient aussi ceux supprimés depuis. Une étiquette au-dessus du
tableau indique « Modification groupée du … ». Vous pouvez y trier, filtrer davantage, exporter la sélection ou la
modifier à nouveau. Cette vue n’est pas enregistrée : le ✕ de l’étiquette, **« Supprimer tous les filtres »** ou
**« Réinitialiser la vue »** vous ramènent à votre vue enregistrée avec vos filtres précédents, tout comme la prochaine
ouverture du tableau depuis le menu.

**Actions groupées des plugins :** des plugins peuvent ajouter d’autres actions pour les enregistrements sélectionnés
dans la barre au-dessus du tableau, p. ex. « Créer les leçons » pour les cours cochés de l’école de musique ; l’infobulle
indique le plugin. Ce qu’elles font est décrit dans le manuel du plugin. Elles n’apparaissent pas dans « Dernières
modifications groupées » et ne peuvent pas y être annulées. La limite par action groupée s’applique aussi ; avec le
filtre de la corbeille, elles ne sont pas proposées.

Vous voyez le bouton « Modifier … » avec le droit *Modifier* si l’administration autorise la modification groupée pour
la table. Au maximum 5 000 enregistrements par modification groupée, sauf réglage contraire de l’administration.

### 4.12 Lancer des traitements

Un **traitement** traite de nombreux enregistrements selon des étapes fixes, par exemple la **relance des factures** de
l’école de musique : il cherche les factures en retard, vous les montre et, après votre confirmation, augmente le
niveau de rappel de chacune. Les traitements sont configurés par l’administration (guide d’administration,
chapitre 17) ; vous les lancez sous **Automatisation › Traitements**. Vous y voyez les traitements que vous pouvez
lancer.

1. **Lancer :** **« Lancer »** sur la ligne du traitement ouvre le dialogue. En haut, **« Ce que fait ce traitement »**
   explique en phrases quels enregistrements il sélectionne, ce qu’il fait de chacun et qui il notifie. En dessous,
   remplissez les **paramètres**, p. ex. la date de référence et les frais de rappel ; les valeurs par défaut sont
   déjà inscrites. Un paramètre comme « Semestre » de la **facturation** est une sélection avec recherche : vous
   choisissez un enregistrement que vous pouvez voir.
2. **Aperçu :** Après le lancement, SAFT cherche les résultats et s’arrête. La page du traitement montre l’**aperçu**
   avec les colonnes prévues par le traitement. Décochez les résultats à ne pas traiter – les résultats désélectionnés
   sont ignorés. Si le traitement touche des enregistrements que vous ne pouvez pas voir, seul leur nombre est
   indiqué ; ils sont traités eux aussi et ne peuvent pas être désélectionnés.
3. **Confirmer :** **« Confirmer et traiter N »** lance le traitement en arrière-plan. Vous pouvez quitter la page ;
   la page du traitement montre la progression et à la fin le résultat (traités, avec erreur, désélectionnés). Si la
   sélection ne trouve rien, elle indique « Terminé : la sélection n’a donné aucun résultat. » **« Annuler »** met fin
   au traitement ; les résultats déjà traités le restent. Si vous avez quitté la page, la cloche vous signale, avec le
   nom du traitement, qu’il attend la confirmation de l’aperçu, qu’il est terminé, qu’il a échoué ou qu’il est
   suspendu ; **« Ouvrir »** mène à la page du traitement.

**La page du traitement (instance) :** Chaque lancement est une **instance** avec un état (*Attend l’aperçu*,
*En cours*, *Suspendu*, *Terminé*, *Échoué*, *Annulé*), des paramètres, des compteurs et un **protocole** par résultat
et par étape. En cas d’erreur, le protocole indique la raison (p. ex. « L’enregistrement a été modifié depuis
l’aperçu. »), mais aucune valeur. Chaque résultat est enregistré séparément : si l’un échoue, les autres restent
traités et le traitement continue avec le suivant. S’il est configuré pour s’arrêter en cas d’erreur, **« Reprendre »**
le poursuit avec le résultat suivant. S’il a atteint une limite (p. ex. au plus tant d’enregistrements modifiés),
annulez-le ; l’administration peut relever la limite.

**Suspendu : approbation invalide :** Si l’approbation d’un traitement n’est plus valable, p. ex. parce que la
personne qui l’a approuvé a perdu un droit, SAFT suspend son instance ouverte. Elle affiche alors *Suspendu :
approbation invalide* ou *En attente (approbation invalide)* ; « Confirmer » et « Reprendre » manquent, « Annuler »
fonctionne. Une fois le traitement approuvé à nouveau par l’administration, confirmez-le ou reprenez-le ; si une
version modifiée a été approuvée, SAFT annule l’instance et vous recevez une notification.

**Documents d’un traitement :** Si un traitement crée des documents, p. ex. la facturation les factures semestrielles,
ils se trouvent selon la configuration dans l’enregistrement (pour la facturation sous « Documents » de la facture) et
à la fin réunis dans un fichier : **« Télécharger … (N documents) »** sur la page du traitement télécharge un PDF avec
tous les documents ou un fichier ZIP. Vous voyez le lien si vous avez lancé le traitement et pouvez voir tous ses
résultats, ou si vous gérez les traitements de l’app. Le fichier est nettoyé au bout d’un certain temps (30 jours par
défaut) ; les documents dans l’enregistrement restent.

**Rapports d’un traitement :** Si un traitement exécute un rapport, p. ex. un rapport hebdomadaire qu’il envoie par
e-mail, la page du traitement en propose le fichier : **« Télécharger … (N lignes) »**, avec les mêmes droits et la même
conservation que les documents. Certains traitements ne comprennent que de telles étapes et ne sélectionnent aucun
enregistrement ; ils n’ont pas d’aperçu et s’exécutent dès le démarrage.

**Exports, imports et autres travaux d’un traitement :** Un traitement peut exporter des données, importer un fichier
ou lancer un autre travail, p. ex. actualiser l’état des données d’une table connectée. S’il en attend la fin, il est
*Attend un travail* avec « Attend le travail … » et le lien **« Vers le travail »** ; une fois le travail terminé, il continue
de lui-même. La page du traitement propose le fichier d’un export au téléchargement, comme celui d’un rapport. La
cloche annonce en outre « … est terminé », comme pour chaque travail.

**Résultats dans la vue des données :** **« Ouvrir les résultats dans la vue des données »** montre exactement les
enregistrements de cette instance dans le tableau habituel, avec une étiquette « Résultats du traitement … du … »
au-dessus. Ce sont les résultats trouvés au lancement, même s’ils ne correspondent plus à la sélection – pour la
relance, les factures qui viennent d’être relancées. Comme pour une modification groupée, le ✕ de l’étiquette ramène à
votre vue enregistrée.

**« Déjà en cours » :** Un traitement a au plus **une instance ouverte** (en attente, en cours ou suspendue). Tant
qu’une est ouverte, « Lancer » est bloqué ; l’infobulle de « Lancer » indique qui l’a lancée, quand et dans quel état
elle se trouve. Qui peut voir l’instance l’ouvre par le badge de la colonne **« Dernière instance »** et la confirme ou
l’annule. Si quelqu’un lance le traitement pendant que votre dialogue de lancement est ouvert, « Lancer » dans le
dialogue signale « Déjà en cours » avec **« Ouvrir l'instance en cours »**. Ainsi, deux personnes ne traitent jamais
les mêmes enregistrements en même temps.

**Délai d’attente :** Une instance qui attend la confirmation de son aperçu, ou qui est suspendue, ne bloque pas le
traitement indéfiniment. Après un délai d’attente (24 heures par défaut, l’administration peut le modifier), elle
**expire** : elle est annulée, le protocole note « Traitement expiré », vous recevez la notification « Le traitement …
a expiré », et le traitement peut être relancé. La page du traitement indique jusqu’à quand elle attend (« Sans
confirmation, l’aperçu expire le … »), de même que l’infobulle de « Lancer ». Dans la liste des traitements, une
instance expirée apparaît comme *Expiré*. Avec un aperçu en attente, rien n’a encore été traité ; avec une instance
suspendue, les résultats déjà traités le restent. Terminez donc un traitement avant une longue absence, ou relancez-le
ensuite.

Vous lancez le traitement avec le droit **« Lancer le traitement : <nom> »**. Il travaille avec les droits fixés par
l’administration lors de l’approbation, pas avec les vôtres : une relance peut fixer le niveau de rappel même si vous
ne pouvez pas modifier les factures autrement.

**Schéma du déroulement :** Au-dessus du protocole, le **« Schéma du déroulement »** montre toutes les étapes du traitement
ou du processus dans leur ordre et où en est l’instance. L’étape actuelle est encadrée et indique l’état, p. ex.
« En attente » ; avant elle figure « Terminé », après elle « Encore ouvert ». Une étape avec « Erreur » est rouge, une
branche non suivie est pâle (« Non exécuté »). Sous « Par résultat », des nombres s’affichent, p. ex. « terminés :
4 · désélectionnés : 1 » ; une condition à l’intérieur n’indique pas d’état. Une répétition indique le passage, et ses
étapes montrent l’état de ce passage. Tant que quelque chose s’exécute, le schéma s’actualise de lui-même.

**Protocole en clair :** Le protocole décrit chaque étape en mots, comme le résumé du traitement, p. ex.
« Sélectionne des enregistrements … », « Résultat terminé » ou « Désélectionné, non traité », avec l’enregistrement en
lien et la commande. **« Masquer les entrées internes »** (activé par défaut) masque les lignes de clôture par résultat ;
le filtre « État » montre p. ex. seulement les erreurs.

**Révoquer :** Une fois un traitement terminé (terminé, échoué ou annulé), **« Révoquer le traitement »** sur sa page
défait ce qu’il a écrit : les enregistrements créés vont à la corbeille, les enregistrements modifiés retrouvent leurs
anciennes valeurs depuis le journal des modifications, les enregistrements supprimés reviennent. La confirmation indique
par table combien d’enregistrements sont concernés. Les enregistrements modifiés entre-temps ou qui ne passent pas les
contrôles restent et sont signalés ; les messages, les e-mails envoyés et les numéros attribués restent ; la confirmation indique le nombre
d’e-mails envoyés. Les documents créés restent dans le fichier groupé ; un document
déposé dans un enregistrement en est retiré. Les fichiers que le traitement a joints à des enregistrements
disparaissent ; ceux qu’il a retirés reviennent. Les enregistrements importés vont dans la corbeille ; les exports et
les autres travaux restent tels quels. Les rapports et entrées de menu créés par le traitement sont supprimés tant
qu’ils n’ont pas été modifiés depuis ; les rapports ou entrées de menu qu’il a modifiés ou supprimés restent ainsi, et
la confirmation les mentionne. Un champ renommé depuis est rétabli sous son nouveau nom ; les champs qui n’existent plus ou sont inactifs restent tels quels, et la confirmation comme le message les nomment. La révocation s’exécute en
arrière-plan ; ensuite le traitement est *Révoqué*, avec date et personne. Si des enregistrements sont restés, elle peut
être répétée. Peut révoquer qui a lancé le traitement ou gère les traitements de l’app ; un traitement personnel,
seulement la personne à qui il appartient. Sans journal des modifications, pas de révocation.

**Selon le planning :** L’administration peut faire démarrer un traitement à heures fixes (manuel d’administration,
chapitre 17). Il démarre avec les valeurs par défaut de ses paramètres et sans personne ; « Lancé par » indique
**Planning**. Un traitement avec un paramètre qu’il faut choisir (p. ex. « Semestre ») ne démarre qu’à la main. S’il
a un aperçu, il attend en général la confirmation, et qui gère les traitements de l’app reçoit le
message « Le traitement … attend la confirmation de l’aperçu » avec un lien vers sa page.

### 4.13 Traitements personnels

Avec le droit **« Processus: automatisations personnelles »** dans une app, vous créez des traitements qui
n’appartiennent qu’à vous, p. ex. un traitement hebdomadaire qui marque vos factures en retard et vous avertit. Un
traitement personnel travaille toujours **avec vos droits et vos droits sur les lignes**, même selon le planning : il ne
voit et ne modifie que ce que vous pouvez voir et modifier vous-même. C’est pourquoi il n’a pas besoin d’approbation.

- **Créer :** **« Nouveau traitement personnel »** sous **Automatisation › Traitements** demande l’app, le nom, la
  description et la définition comme dans le manuel d’administration, chapitre 17, mais sans effet déclaré : dans le
  formulaire **« Déroulement »** (paramètres, sélection, aperçu, étapes par résultat) ou dans le JSON en dessous. Tout
  traitement personnel a besoin d’une **limite** `limits.max_records` (au plus tant d’enregistrements modifiés) et
  n’envoie des messages qu’à la personne qui l’a lancé (`"to": { "starter": true }`). Une version valide s’applique
  aussitôt ; une version invalide est enregistrée, mais la précédente reste en vigueur.
- **Champs d’enregistrements liés :** dans les formules et les textes, vous les lisez avec `liaison.champ`, p. ex.
  `client.nom`. L’éditeur de formules ne propose que les tables que vous pouvez voir. Si un enregistrement lié vous est
  masqué, le traitement saute ce résultat comme erreur (ou s’arrête, selon **« En cas d’erreur »**). Le journal sur la page du
  traitement l’indique par « Un enregistrement lié n’est pas visible ou a été supprimé ».
- **Rapports propres :** sous « D’abord », un traitement personnel crée avec **« Créer un rapport »** une copie d’un
  rapport comme votre propre rapport non partagé, par exemple chaque mois « Mes factures {{param(mois)}} ».
  **« Modifier un rapport »** et **« Supprimer un rapport »** ne touchent que vos propres rapports non partagés. Le
  partage et les entrées de menu n’existent que dans les traitements pour tous.
- **Liste :** Vos traitements portent « Personnel · <votre nom> » dans la colonne **« Portée »** ; le filtre « Portée »
  montre seulement eux ou seulement les traitements pour tous. Les autres ne voient pas vos traitements, sauf qui gère les
  traitements de l’app (pour l’assistance et pour les arrêter).
- **Lancer, aperçu, révoquer** comme en 4.12. Vous seul lancez, modifiez, confirmez et révoquez votre traitement.
- **Planning :** **« Planning »** sur la page du traitement le lance régulièrement : toutes les heures, toutes les
  N heures, tous les jours, les jours ouvrables ou chaque semaine, avec une heure. La vue montre le planning avec le
  prochain démarrage ; **« Supprimer le planning »** dans la même boîte de dialogue y met fin. Si le traitement a un
  aperçu, il attend votre confirmation lorsqu’il démarre selon le planning, et vous recevez un message avec un lien ;
  si son JSON indique `"schedule": { "preview": "skip" }`, il s’exécute sans confirmation. Si votre compte est
  désactivé ou s’il vous manque le droit, il ne démarre pas.
- **Suspendu :** Si votre compte est désactivé ou supprimé ou si vous perdez le droit pendant que le traitement
  travaille, il s’arrête et indique le motif. Dès que votre compte est de nouveau actif et que vous avez le droit,
  reprenez-le sur sa page avec **« Reprendre »**, sauf s’il a expiré. Vos traitements et règles personnels sont conservés
  tant que votre compte peut être restauré.
- **Copier :** **« Copier »** crée une copie inactive comme votre traitement personnel, sans planning ni instances.
- **Désactiver :** Qui gère les traitements de l’app peut **interrompre** et **désactiver** votre traitement, mais pas
  le modifier ni le lancer ; vous recevez alors un message avec le nom de la personne. Un traitement désactivé ne
  démarre pas non plus selon le planning ; son planning est suspendu. Réactivez-le sous « Modifier » avec **« Actif »**
  et réactivez le planning dans la boîte de dialogue **« Planning »**.

**Exécuter une fois, sans enregistrer :** Dans l’éditeur d’un traitement ou d’un processus, **« Exécuter une fois »**
exécute ce qui s’y trouve à cet instant, même non enregistré. Il vous faut pour cela dans l’app le droit **« Processus :
automatisations personnelles »** ; « Processus : gérer » seul ne suffit pas. La boîte de dialogue montre en phrases ce qui
se passe et ce qui ne s’applique pas à l’exécution unique (planification, aperçu, limites), et demande les paramètres.

- **Essai et approbation :** **« Lancer l’essai »** ne modifie rien. Ensuite, l’exécution *Attend l’approbation* ;
  **« Vérifier et approuver »** l’ouvre dans un nouvel onglet, l’éditeur reste ouvert. Vérifier, désélectionner des
  résultats, fixer les limites, approuver et révoquer se font comme décrit en
  [4.14](#414-traitements-de-lassistant), pour les processus comme en [4.22](#422-processus-avec-lassistant). Tout se
  passe avec vos droits.
- **Si ce n’est pas possible,** le bouton manque. La boîte de dialogue marque alors la ligne concernée et indique dessous
  la raison et le remède, p. ex. quand un message va à un rôle : ici, messages et tâches ne vont qu’à vous-même.
- **Retrouver :** dans l’onglet **« Exécution unique »**. Vous pouvez y **« Enregistrer pour moi »** un traitement après
  coup ([4.15](#415-enregistrer-des-traitements-et-les-demander-pour-tous)). Le champ de recherche porte sur le nom, la
  personne et le message.
- **Conservation :** SAFT supprime les traitements et processus uniques un an après leur fin, ceux jamais approuvés après
  30 jours (valeurs par défaut de l’administration). Vos données restent modifiées ; l’exécution ne peut alors plus être
  révoquée. Enregistrez pour vous ce dont vous avez besoin plus longtemps.

### 4.14 Traitements de l’assistant

Dans la fenêtre **Assistant · Données** ([chapitre 3](#3-interface-et-tableau-de-bord)), vous pouvez demander à
l’assistant de modifier de nombreux enregistrements à la fois, p. ex. « Augmente de 1 le niveau de rappel de toutes les
factures ouvertes échues depuis 30 jours ». Il prépare alors un **traitement** et vous le présente comme
**proposition**. Rien n’est modifié tant que vous ne l’avez pas approuvé.

- **Carte dans le chat :** La proposition apparaît sous forme de carte avec son état (*Attend l’approbation*, plus tard p. ex.
  *En cours* ou *Terminé*) et le lien **« Examiner et approuver »**, après l’approbation **« Ouvrir le traitement »**. La
  carte montre toujours l’état actuel, même dans une conversation plus ancienne.
- **Examiner :** La page de la proposition explique en phrases ce que fait le traitement (comme « Ce que fait ce
  traitement » en [4.12](#412-lancer-des-traitements)), le résultat d’un **essai** sur au plus 20 résultats (sans
  erreur, avec erreur et sa raison, enregistrements concernés ; rien n’a été enregistré) et les **résultats**. Décochez
  les résultats à ne pas traiter.
- **Approuver :** La section **« Approbation »** contient **« Modifier au maximum ce nombre d’enregistrements »**,
  proposé d’après l’essai ; une fois ce nombre atteint, le traitement se met en pause. Si le traitement supprime des
  enregistrements ou modifie tous les enregistrements qui remplissent une condition, chacune de ces étapes figure avec
  une case à cocher sous **« Étapes sensibles, à confirmer une par une »** ; s’il en manque une, SAFT refuse
  l’approbation avec un message. **« Approuver et exécuter »** lance le traitement en arrière-plan. Il travaille
  **en votre nom**, avec vos droits et vos droits sur les lignes.
- **Rejeter :** **« Rejeter »** met fin à la proposition après une confirmation ; elle reste dans la liste comme
  *Rejeté*. Si vous demandez une modification à l’assistant dans la même conversation, sa nouvelle proposition remplace
  l’ancienne (*Remplacé*).
- **Expiration :** Sans approbation, une proposition expire après **24 heures** ; la page indique le moment (« Sans
  approbation, la proposition expire le … »). Ensuite, redemandez à l’assistant.
- **Choisir un enregistrement :** Si vous pensez à un enregistrement précis, p. ex. « les factures ouvertes du client
  Müller », l’assistant affiche une **carte de choix** avec jusqu’à 20 enregistrements correspondants, lus avec vos
  droits. Cliquez sur le bon ; la carte indique ensuite « Choisi : … ». S’il y a plus de résultats, la carte vous
  demande de décrire plus précisément celui que vous voulez. L’assistant n’apprend pas quel enregistrement vous avez
  choisi, seulement que vous avez choisi. Dans la proposition, l’enregistrement figure sous **« Paramètres »** avec sa
  désignation, et la sélection s’y restreint par un champ de liaison (les factures de *ce* client) ou, si le traitement
  porte sur cet enregistrement précis (« annuler cette facture »), ne touche que lui. Lors de
  l’approbation, SAFT vérifie que vous pouvez encore le voir. Vous ne pouvez choisir que sur la carte qui termine la
  dernière réponse ; une carte plus ancienne indique « Non choisi ». Si ce dont l’exécution a besoin figure dans
  l’enregistrement choisi (la personne de contact à qui va une facture, enregistrée chez l’élève), l’exécution le prend
  là ; vous ne le choisissez pas une seconde fois.

**Pendant et après le traitement :** La page montre la progression, les compteurs et le protocole comme pour tout
traitement ([4.12](#412-lancer-des-traitements)). **« Mettre en pause »** arrête un traitement en cours avant le
résultat suivant, **« Reprendre »** le poursuit, **« Annuler »** y met fin ; ce qui est traité le reste. La mise en pause
existe pour tout traitement en cours, aussi pour ceux de 4.12. Vous pouvez demander à l’assistant, dans la
conversation, de mettre le traitement en pause ; reprendre, annuler et révoquer, c’est vous qui le faites. « Origine »
indique *Assistant*, « Approuvé » le moment de l’approbation, et l’**historique** d’un enregistrement modifié
« (assistant) ».

**Pas à pas :** Après un traitement terminé, l’assistant peut proposer une étape suivante dans la même conversation,
p. ex. « et maintenant des frais de 5 francs sur les factures relancées ». Elle aussi doit être approuvée, ce qui n’est
possible qu’une fois la précédente terminée. Toutes les étapes forment une **suite** : **« Révoquer le traitement »**
n’existe que sur le premier traitement de la suite et révoque toutes ses étapes ensemble ; un traitement ultérieur
affiche à la place **« Vers le premier traitement de la suite »**.

**Retrouver les traitements de l’assistant :** Sous **Automatisation › Traitements** figurent les onglets
**« Traitements »** et **« Exécution unique »**. Le second apparaît dès qu’il existe pour vous des traitements
exécutés une seule fois – de l’assistant ou avec « Exécuter une fois » ([4.13](#413-traitements-personnels)) – et indique
par un nombre combien attendent votre approbation (p. ex. « 1 attend l’approbation »). La colonne et le filtre
**« Origine »** distinguent les deux. La liste ne
montre alors que des traitements (filtre **« Type »**) ; sans le filtre, elle montre aussi les processus
([4.22](#422-processus-avec-lassistant)), avec la colonne « Type ». Vous y filtrez par app ; un clic sur une ligne
ouvre le traitement, et **« Exécution unique »** sur sa page ramène à la liste. Vous voyez l’entrée de menu « Traitements » même si vous ne pouvez lancer aucun autre traitement, dès que vous
avez vos propres traitements de l’assistant.

Seule la personne à qui l’assistant a proposé le traitement peut l’approuver, le rejeter, le reprendre et le révoquer.
Qui gère les traitements de l’app le voit et peut le mettre en pause ou l’annuler ; en cas d’annulation, vous recevez
un message. Les propositions d’un modèle d’IA peuvent contenir des erreurs : vérifiez le résumé, l’essai et les
résultats avant d’approuver.

### 4.15 Enregistrer des traitements et les demander pour tous

Un traitement de l’assistant s’applique une fois. Pour le réutiliser, enregistrez-le comme **traitement personnel**
([4.13](#413-traitements-personnels)) ; il vous faut pour cela en plus le droit **« Processus: automatisations
personnelles »** dans l’app. Un traitement personnel utile à tous peut être demandé pour tous.

- **Enregistrer pour moi :** Sur la page d’un de vos traitements de l’assistant, avant ou après l’approbation,
  **« Enregistrer pour moi »** ouvre un dialogue avec **Nom**, **Description**, **« Enregistrements écrits au
  maximum »** (par défaut, la limite de ce traitement ; au-delà, le traitement enregistré s’interrompt), **« Montrer les
  résultats avant l’exécution »** (après le démarrage, le traitement montre d’abord les résultats ; vous confirmez ou
  désélectionnez) et **« Demander tout de suite pour tous »**. **« Enregistrer »** ouvre le nouveau traitement personnel
  en modification. Il s’exécute sans l’assistant, avec vos droits ; vous le lancez sous **Automatisation ›
  Traitements** ou lui donnez un planning. Si la proposition avait un enregistrement choisi, le dialogue de démarrage le
  demande à chaque fois.
- **Valeurs fixes comme paramètres :** Si le traitement contient des valeurs fixes, p. ex. un statut, un montant ou une
  date, le dialogue les liste dans la section **« Valeurs fixes comme paramètres »**, chacune avec l’endroit où elle
  figure (p. ex. « Sélection : offen > 500 » ou « Valeur : mahngebuehr = 20 »). Activez **« Comme paramètre »** et la
  boîte de démarrage demande la valeur à chaque démarrage ; vous lui donnez un **Libellé** et une **Valeur par
  défaut** (une formule sans champs, p. ex. `today()`, `add_days(today(), -30)`, `500` ou `'ouvert'`), que la boîte de
  démarrage préremplit et qu’une planification utilise. Une date fixe est déjà activée et SAFT la convertit en écart
  par rapport au jour du traitement : si le traitement date du 9 décembre et la date est le 9 novembre, la valeur par
  défaut est `add_days(today(), -30)`. Ce que vous n’activez pas reste fixe. Un enregistrement choisi reste sans valeur
  par défaut ; le traitement le demande à chaque démarrage et ne démarre donc pas selon une planification.
- **Origine :** La page du traitement de l’assistant indique ensuite **« Enregistré comme »** avec un lien vers le
  traitement personnel ; celui-ci nomme le traitement de l’assistant dans la section **« Origine et demande »** sous
  **« Issu de »**. D’une suite, seule l’étape concernée est enregistrée. Une proposition remplacée ne peut pas être
  enregistrée ; enregistrez la plus récente.
- **Demander pour tous :** Sur la page d’un de vos traitements personnels, choisissez **« Demander pour tous »**, si
  vous le souhaitez avec une **« Note aux gestionnaires »**, puis **« Faire la demande »**. C’est la version en vigueur
  qui est demandée ; si vous modifiez le traitement ensuite, la demande n’est pas concernée. Qui gère les traitements de
  l’app en est informé dans la cloche. Une seule demande par traitement peut être ouverte ; la liste indique alors
  « Demande ouverte » à côté du traitement. Avec **« Retirer la demande »**, vous la retirez tant que personne n’a
  décidé.
- **État de la demande :** La section **« Origine et demande »** montre l’état (*Ouverte*, *Acceptée*, *Refusée*,
  *Retirée*), quand quelle version a été demandée, votre note et qui a décidé quand.
- **Décision :** Si la demande est **acceptée**, les gestionnaires créent une copie comme **traitement pour tous**, y
  complètent l’effet et l’approuvent ; la section la relie sous **« Traitement pour tous »**. Si elle est **refusée**,
  le **motif** figure dans la section. Dans les deux cas, vous recevez un message dans la cloche. Votre traitement
  personnel reste tel quel dans tous les cas.

### 4.16 Construire et modifier des traitements avec l’assistant

Sur les pages d’un traitement – **Créer**, **Nouveau traitement personnel** et **Modifier** – le bouton **« Assistant »**
ouvre un panneau à droite du formulaire. Vous y décrivez avec vos propres mots ce que le traitement doit faire ou ce qui
doit changer, p. ex. « Augmenter d’un le niveau de relance de toutes les factures ouvertes de plus de 30 jours » ou
« Signale-moi aussi la première relance ». Il vous faut dans l’app le droit **« Assistant IA : Automatisation »** et le
droit de la page (« Processus: gérer » pour les traitements pour tous, « Processus: automatisations personnelles » pour
les traitements personnels). Contrairement à l’Assistant · Données ([4.14](#414-traitements-de-lassistant)), rien ne
s’exécute ici : l’assistant écrit la définition, vous l’appliquez au formulaire et l’y enregistrez.

- **Construire et modifier :** L’assistant travaille sur le traitement tel qu’il est dans l’éditeur, y compris vos
  modifications manuelles. Sur un traitement existant, il ne change que ce que vous demandez ; aperçu, paramètres et
  décisions restent. Pendant qu’il travaille, le panneau affiche « L’assistant travaille sur le traitement … ».
- **Expliquer :** Demandez à l’assistant d’expliquer le traitement (« Explique-moi ce traitement ») : il décrit en
  mots quels enregistrements le traitement sélectionne et ce qu’il fait de chacun, et ne modifie rien.
- **Sous la réponse :** **« Vérification »** (sans erreur ou avec combien), **« Concerne actuellement …
  enregistrements »** (compté avec vos droits ; absent si le traitement a des paramètres), le résultat d’un **essai** sur
  les premiers résultats (rien n’est conservé) et le **résumé** en phrases. Vous seul voyez ces chiffres ; l’assistant ne
  reçoit ni nombres ni valeurs.
- **Appliquer :** **« Appliquer »** place le traitement dans l’éditeur. À la création, l’assistant remplit les champs
  nom et description s’ils sont vides. Pour un traitement pour tous, SAFT inscrit l’effet déduit des étapes ; pour un
  traitement personnel, la limite reste. **« Annuler »** rétablit l’éditeur tel qu’il était avant l’application. Rien
  n’est enregistré avant **« Créer »** ou **« Enregistrer »** ; un traitement pour tous a ensuite besoin d’une
  approbation, comme toujours.
- **Enregistrements précis et valeurs changeantes :** Au lieu d’un enregistrement ou d’une date fixe, l’assistant
  définit un **paramètre** que la boîte de lancement demande, p. ex. le semestre ou une date de référence avec la valeur
  par défaut « il y a 30 jours ». Il n’y a pas ici de carte de sélection comme avec l’Assistant · Données. Si un
  paramètre n’a pas de valeur par défaut, il n’y a pas d’essai ; il vient avec le lancement.
- **Conversation :** En modification, la conversation reste liée au traitement, même après un rechargement ; une
  conversation commencée à la création passe au nouveau traitement avec « Créer ». **« Recommencer »** commence une
  nouvelle conversation. Si vous changez d’app pendant la création, recommencez aussi.

Les propositions d’un modèle d’IA peuvent contenir des erreurs : vérifiez le traitement appliqué avant de l’enregistrer.

### 4.17 Règles lors de l’enregistrement

L’administration de votre app peut définir des **règles** qui vérifient ou complètent les enregistrements lors de
l’enregistrement – par exemple « Un cours complet n’accepte plus d’inscription active » ou « La date d’inscription est
celle du jour si elle reste vide ». Vous ne remarquez une règle que lorsqu’elle s’applique :

- **Refus :** au lieu d’enregistrer, SAFT affiche un message avec le nom de la règle entre parenthèses, p. ex. « Le
  cours Guitare est complet. Veuillez utiliser la liste d’attente. (règle « Cours complet ») ». **Rien** n’est alors
  enregistré ; vos saisies restent dans le formulaire. Modifiez ce que le message indique et enregistrez à nouveau.
  Une règle peut aussi empêcher une suppression.
- **Complément :** une règle peut renseigner elle-même des champs. Après l’enregistrement, vous voyez la valeur
  renseignée, par exemple la date du jour.
- **Champ obligatoire sans astérisque :** si une règle remplit elle-même un champ obligatoire à la création, le
  formulaire n’affiche pas d’astérisque ; à côté du champ figure « Rempli par la règle « … » à l’enregistrement ». Vous
  pouvez le laisser vide. S’il reste vide après la règle, SAFT refuse l’enregistrement avec un message, et vous le
  remplissez vous-même.

Les règles s’appliquent à toutes les voies d’enregistrement, y compris l’import et la modification groupée. Si un
message vous semble incompréhensible, adressez-vous à l’administration de l’app ; elle retrouve la règle par son nom.

Une règle peut aussi, **après l’enregistrement**, modifier ou créer d’autres enregistrements et envoyer des
notifications, p. ex. les positions d’une facture annulée. Cela se fait avec votre enregistrement : s’il échoue, votre
modification n’est pas enregistrée non plus. L’**historique** de l’enregistrement modifié indique alors votre nom avec
la mention **« (par la règle « Nom ») »**. Si vous annulez une modification groupée, SAFT reprend aussi les
modifications faites par des règles ; une notification déjà envoyée reste.

### 4.18 Boutons des règles

Certaines règles ne s’exécutent pas lors de l’enregistrement, mais sur un clic : dans le menu d’une ligne ou, après
avoir sélectionné des lignes, au-dessus du tableau figure alors un bouton portant le nom de la règle, p. ex. **« Créer
une confirmation »**. Vous le voyez si votre rôle dispose du droit « Exécuter la règle : … ».

1. Cliquez sur le bouton. Un dialogue indique en mots ce que fait la règle, et pour combien d’enregistrements.
2. Cliquez sur **Oui**. SAFT indique ensuite pour combien d’enregistrements la règle a été exécutée et combien ont été ignorés
   parce que leur condition préalable n’était pas remplie (p. ex. « seulement les inscriptions confirmées »).

Un clic vaut entièrement ou pas du tout : si la règle échoue pour un enregistrement, rien n’est enregistré pour aucun,
et le message nomme la règle. Ce que la règle a modifié figure dans l’historique avec « (par la règle « Nom ») ».

Si la règle n’a été exécutée pour **aucun** des enregistrements choisis, un avis jaune « Règle … non exécutée »
apparaît à la place du message de réussite, avec la raison, par exemple « Uniquement pour les factures envoyées avec un
montant ouvert. » Rien n’est alors enregistré.

### 4.19 Règles personnelles

Avec une **règle personnelle**, vous êtes averti quand quelqu’un d’autre crée ou modifie un enregistrement, p. ex.
« Préviens-moi quand une inscription est confirmée ». Il vous faut pour cela dans l’app le droit *Processus:
automatisations personnelles* ; vous voyez alors le menu **Automatisation › Règles**.

1. Cliquez sur **« Règle personnelle … »**.
2. Sous **Si**, choisissez la table et l’événement (créé, modifié) ; avec « modifié », si vous le souhaitez, les champs
   dont la modification compte.
3. Sous **Et**, saisissez la condition, p. ex. `statut = 'confirmé'`, ou laissez-la vide.
4. Sous **Alors : message à moi** figurent le titre et le texte du message ; `{{nom}}` insère la valeur d’un champ.
5. Enregistrez. La règle s’applique immédiatement, aucune approbation n’est nécessaire.

Le message apparaît dans la cloche avec un lien vers l’enregistrement. **Ne sont pas signalés** vos propres
modifications et les enregistrements que vous ne pouvez pas voir. Si de nombreux enregistrements changent en même
temps, p. ex. lors d’un import, vous recevez cinq messages individuels, puis un message récapitulatif. Une règle
personnelle ne modifie jamais de données. Avec l’interrupteur **Actif**, vous la désactivez ; l’administration de l’app
peut également la désactiver. Pour des rappels selon une date (« une semaine avant le rendez-vous »), un traitement
personnel planifié convient, pas une règle, car une règle n’agit qu’à l’enregistrement.

### 4.20 Lancer des processus

Un **processus** est un déroulement qui peut attendre : il fait quelque chose, attend un moment précis, puis continue
de lui-même. Un exemple est **« Rechnung nachfassen »** (relancer une facture) de l’école de musique : le processus
attend jusqu’à quelques jours après l’échéance d’une facture et avertit l’administration si un montant est encore
ouvert à ce moment-là. Les processus sont mis en place par l’administration (Guide de l’administrateur, chapitre 19) ;
vous les lancez sous **Automatisation › Processus**. Vous y voyez les processus que vous pouvez lancer.

1. **Lancer :** **« Lancer »** dans la ligne du processus ouvre la boîte de dialogue. En haut figure **« Ce que fait
   ce processus »** en phrases ; en dessous, vous remplissez les **paramètres**, p. ex. la facture et le nombre de
   jours. Le même processus peut tourner plusieurs fois en même temps, par exemple une fois par facture ; « Lancer »
   n’est donc jamais verrouillé.
2. **Attendre :** La page de l’instance affiche l’état **« En attente »** et la ligne **« En attente jusqu’au …
   Ensuite, l’instance continue d’elle-même. »** Vous pouvez quitter la page. Une fois le délai écoulé, le processus
   continue en quelques minutes.
3. **Résultat :** Le protocole sur la page de l’instance montre chaque étape, y compris le point d’attente et la
   branche prise par une condition. Si une étape échoue après un délai d’attente, vous recevez une notification dans
   la cloche avec un lien vers l’instance. Si vous avez quitté la page, la cloche vous signale, avec le nom du
   processus, qu’il est terminé, qu’il a échoué ou qu’il est suspendu. Tant qu’il se trouve à un point d’attente, elle
   ne signale rien : il n’est alors pas terminé ; une tâche pour vous s’annonce elle-même. Si le processus vous envoie
   lui-même un message à la fin (par exemple « Rappel : … »), l’avis « est terminé » est omis.

**« Annuler »** met fin à l’instance ; ce qu’elle a fait jusque-là est conservé. Les processus n’ont pas d’aperçu comme
les traitements. Après un délai d’attente, le processus n’agit plus en votre nom,
mais avec les droits que l’administration a approuvés pour lui ; l’historique des enregistrements n’indique alors
aucune personne.

**Répéter l’étape et révoquer :** Si un processus que vous avez lancé a échoué à cause d’une erreur dans une étape, la
page de l’instance affiche **« Répéter l’étape »**. Une fois la cause corrigée (par exemple une valeur manquante dans
l’enregistrement), la partie échouée s’exécute à nouveau ; ce qu’elle avait écrit à la première tentative n’était pas
enregistré. Le bouton n’est pas proposé quand le processus s’est terminé lui-même avec un message. Après la fin,
**« Révoquer le processus »** rétablit les anciennes valeurs comme pour un traitement (section 4.12), y compris ce que
les sous-processus ont modifié ; les messages, documents, numéros attribués et tâches restent. Pour les processus qui
démarrent d’eux-mêmes, c’est l’administration qui répète et révoque.

**Processus qui démarrent d’eux-mêmes :** certains processus s’exécutent **pour un enregistrement** et démarrent
sans que vous fassiez quoi que ce soit : à l’enregistrement (à l’école de musique **« Zahlung überwachen »**, dès
qu’une facture passe à « Envoyée ») ou par le bouton d’une règle (section 4.18). Ces processus n’ont pas de
« Lancer ». Leur instance indique **« Attend un enregistrement »**, et la page précise lequel : **« Attend Factures :
R-2026-014, au plus tard jusqu’au … »**. Dès que l’enregistrement remplit la condition (ici : plus rien d’ouvert) ou
que l’échéance est atteinte, le processus continue de lui-même. Le même processus ne s’exécute qu’une fois par
enregistrement ; si l’enregistrement est supprimé, l’instance se termine comme annulée. Certains de ces
processus se démarrent aussi vous-même sur l’enregistrement, avec **« Démarrer un workflow »** ([4.23](#423-workflows-sur-un-enregistrement)).

**Processus avec sous-processus :** un processus peut lancer d’autres processus. Dans l’école de musique, **« Offene
Rechnungen überwachen »** (surveiller les factures ouvertes) lance le processus « Zahlung überwachen » pour chaque
facture envoyée avec un montant ouvert ; il ignore les factures déjà surveillées. Si une facture est déjà échue depuis
plus de dix jours, le rappel arrive immédiatement, à chaque démarrage. Sa page affiche ensuite **« Par résultat : …
traités · … en erreur »** et, sous **« Sous-processus »**, les instances lancées ; leur page indique sous **« Appelé
par »** le processus qui les a lancées. Si un processus attend un sous-processus, il affiche **« Attend le
sous-processus »** avec un lien **« Ouvrir le sous-processus »** et continue dès que celui-ci se termine. Si vous
l’annulez, le sous-processus qu’il attend est annulé aussi. L’administration peut aussi lancer certains processus à
heures fixes (planification).

**Processus avec tâches :** un processus peut attendre après vous ou vos collègues, par exemple une approbation. Dans
l’école de musique, **« Zahlungsaufschub »** (report de paiement) vous demande d’abord le motif et le nombre de jours,
puis soumet la demande au rôle « Schulleitung » (direction) pour approbation. L’instance affiche **« Attend une tâche »**, et la
page nomme la tâche avec un lien **« Ouvrir la tâche »**. La section suivante explique comment effectuer une tâche.

### 4.21 Mes tâches

**Mes tâches** (dans le menu juste après le tableau de bord) liste les tâches qui vous sont attribuées, à vous ou à
l’un de vos rôles, dans toutes les apps auxquelles vous avez accès. Les tâches naissent dans les processus (approuver,
remplir) et par des règles et des exécutions qui vous confient quelque chose. La cloche annonce une nouvelle tâche
avec **« Nouvelle tâche »** ; le widget **« Mes tâches »** du tableau de bord montre les tâches ouvertes, l’échéance la
plus proche d’abord, et leur nombre dans l’en-tête.

- **Liste :** tâche, app, enregistrement (avec lien si vous pouvez le voir), échéance (en rouge si dépassée), état et
  destinataire. Le filtre affiche les tâches ouvertes ou effectuées ; vous voyez les tâches effectuées si vous les
  avez effectuées vous-même.
- **Page d’une tâche :** un clic l’ouvre avec la description, l’enregistrement et le processus. S’il s’agit d’un
  enregistrement précis, il figure comme lien juste sous la description et s’ouvre dans un nouvel onglet ; la tâche
  reste ouverte, et vous l’effectuez ensuite. Selon le type :
  - **Approbation :** **« Approuver »** ou **« Refuser »**, chacun avec une remarque.
  - **Saisie :** **« Remplir »** ouvre les champs dont le processus a besoin (p. ex. motif et nombre de jours) ;
    **« Envoyer »** les transmet.
  - **À faire :** **« Effectuée »** une fois la tâche accomplie.
  - **Prise de connaissance :** **« Pris connaissance »** avec une remarque ; une telle tâche ne peut pas être
    refusée.
- **Qui effectue :** si une tâche est attribuée à un rôle, toutes les personnes ayant ce rôle la voient ; la première
  qui l’effectue l’effectue pour tous. Le processus continue alors immédiatement. Dans l’historique des
  enregistrements, vous apparaissez comme la personne qui l’a déclenché ; le processus travaille toutefois avec les
  droits que l’administration lui a accordés.
- **Échéance :** une fois l’échéance atteinte, la cloche vous le rappelle une fois avec **« Échéance atteinte »** ; la
  tâche reste ouverte, sauf si le processus prévoit autre chose pour ce cas (elle est alors « Expirée »).
- **Plus ouverte :** si le processus est annulé, la tâche est « Annulée ». Une tâche liée à un enregistrement que vous
  ne pouvez pas voir n’apparaît pas chez vous.

### 4.22 Processus avec l’assistant

Si votre demande porte sur **plus tard**, l’assistant construit un **processus** au lieu d’un traitement, p. ex.
« Rappelle-moi cette facture dans deux semaines et demande-moi alors si je dois relancer », « Préviens-moi dès que la
facture est payée ; si elle est encore ouverte dans trois semaines, crée-moi une tâche ». Si vous pensez à un
enregistrement précis, choisissez-le d’abord sur la carte de choix ([4.14](#414-traitements-de-lassistant)). Comme pour
un traitement, rien n’est modifié avant votre approbation.

- **Ce qu’un tel processus peut faire :** attendre (un certain temps, jusqu’à une date ou jusqu’à ce qu’un
  enregistrement remplisse une condition, avec un délai), vous demander (oui/non ou saisie, dans **Mes tâches**,
  [4.21](#421-mes-tâches)), vous créer une tâche, vous envoyer une notification, modifier des enregistrements et lancer
  un processus que vous pouvez lancer vous-même. Notifications et tâches ne vont qu’à vous.
- **Examiner :** La page montre ce que fait le processus et un **essai** jusqu’au premier point d’attente (« L’essai
  est arrivé jusqu’au premier point d’attente … ») ; rien n’a été enregistré.
- **Approuver :** Dans la section « Approbation », vous choisissez **« S’exécute jusqu’au »**, prérempli à 30 jours à
  partir d’aujourd’hui, au plus 30 jours. Si le processus supprime plus tard des enregistrements ou modifie tous ceux
  qu’une condition désigne, il vous redemande avant ; sans cette question, SAFT n’accepte pas la proposition.
  **« Approuver et exécuter »** le lance.
- **Pendant l’exécution :** Même après chaque attente, le processus agit **en votre nom**, avec vos droits à ce
  moment-là. La page indique ce qu’il attend et **« S’exécute au plus tard jusqu’au … »**. Avec **« Prolonger la
  durée »**, vous fixez une nouvelle fin, de nouveau au plus 30 jours à partir d’aujourd’hui.
- **Suspendu :** Si la durée est écoulée, si votre compte est désactivé ou s’il vous manque le droit *Assistant IA :
  travailler avec les données*, SAFT retient le processus (**« Suspendu : durée ou droit »**) et vous le signale, ainsi qu’à la gestion de
  l’app, dans la cloche. Avec **« Poursuivre »**, vous choisissez une nouvelle fin et il continue ; s’il manque un
  droit, il vous faut d’abord le retrouver. **« Annuler »** est toujours possible.
- **Retrouver :** sous **Automatisation › Processus** dans l’onglet **« Exécution unique »** (filtre « Type » sur
  « Processus »), ainsi que par la carte dans le chat (**« Ouvrir le processus »**). Demandez l’état à l’assistant dans
  la même conversation (« Qu’attend mon processus ? »).

**E-mails, rapports, fichiers et travaux :** Les traitements et processus de l’assistant peuvent aussi agir au-delà
des enregistrements, p. ex. « Envoie-moi le rapport des factures ouvertes sous forme de fichier » ou « Si la facture
est encore ouverte dans 14 jours, demande-moi puis envoie un rappel à la personne de contact ».

- **Ce qui en fait partie :** des e-mails à vous, à des personnes d’un champ ou à l’adresse d’un champ (p. ex. l’adresse
  e-mail de la personne de contact) ; des documents avec envoi ; un rapport sous forme de fichier, en pièce jointe à
  vous ou à un enregistrement ; joindre des fichiers à des enregistrements ou les retirer ; des exports, imports et
  travaux qui ne font que lire ; créer, modifier ou supprimer vos propres rapports (non partagés, sans entrée de menu).
  L’assistant ne saisit jamais lui-même une adresse, n’envoie rien à des rôles, et les pièces jointes ne vont qu’à
  vous.
- **Consulter :** L’essai n’envoie rien, ne lance aucun travail et ne garde aucun fichier. Il indique à combien
  d’adresses des e-mails partiraient (« Rien n’a été envoyé. ») et quels fichiers seraient créés, avec leur nombre de
  lignes. Chaque envoi est une **étape sensible** avec objet et destinataires ; vous la confirmez par la case à cocher.
- **Approuver :** Si la proposition envoie quelque chose, la section « Approbation » affiche **« Envoyer au plus ce
  nombre d’e-mails »** avec **0**. Sans votre indication rien ne sort : fixez le nombre à au moins 1, sinon SAFT
  n’accepte pas l’approbation. Une fois le nombre atteint, le traitement ou le processus s’arrête. Pour approuver, il
  vous faut les droits pour l’envoi (*E-mails : envoyer*, *Documents : envoyer*), l’export, l’import ou le travail.
- **Un droit manque plus tard :** S’il vous manque après une attente le droit pour une étape, p. ex. *E-mails :
  envoyer*, SAFT retient le processus (**« Suspendu : durée ou droit »**) ; la page indique l’étape. Dès que vous avez
  de nouveau le droit, **« Poursuivre »** reprend exactement là.
- **Défaire :** Les e-mails envoyés, les exports créés et les travaux lancés restent ; la question les indique.

Vous ne pouvez pas « enregistrer pour moi » un processus de l’assistant ; ce n’est possible que pour les traitements
([4.15](#415-enregistrer-des-traitements-et-les-demander-pour-tous)). Les propositions d’un modèle d’IA peuvent contenir
des erreurs : vérifiez le résumé et l’essai avant d’approuver.

### 4.23 Workflows sur un enregistrement

Certaines procédures commencent sur un enregistrement précis : faire approuver une facture, obtenir une information sur
un élève. Si l’administration a configuré un tel processus (Guide de l’administrateur, chapitre 19, « Démarrage manuel
depuis un enregistrement »), vous le démarrez directement dans la liste des données.

1. **Démarrer :** dans la ligne de l’enregistrement, l’icône **« Workflows »** (ou le bouton en bas des détails), puis
   **« Démarrer un workflow »** dans le dialogue. Vous voyez ainsi d’abord si quelque chose est déjà en cours. Ensuite
   s’affichent **« Ce que fait ce processus »** et les indications dont le processus a besoin ; s’il y en a plusieurs, vous
   choisissez d’abord sous **« Workflow »**.
   - **Personne :** la sélection avec recherche ne propose que les personnes actives de l’app qui peuvent voir cet
     enregistrement. Ainsi, aucune tâche n’apparaît que personne ne peut ouvrir.
   - **Liste de choix :** là où le processus prévoit des valeurs fixes (par exemple « haute » ou « normale »), vous en
     choisissez une.

   **« Démarrer »** crée l’instance ; la personne choisie trouve sa tâche sous **Mes tâches** ([4.21](#421-mes-tâches)).
2. **Plusieurs enregistrements :** cochez les lignes et choisissez **« Démarrer un workflow »** en haut. Le dialogue
   indique le nombre (au plus 50 à la fois) ; une instance est créée par enregistrement. Là où le même workflow
   s’exécute déjà ou si un enregistrement ne vous est pas visible, SAFT l’ignore et le dit dans le message.
3. **Où en est-on ?** Le même dialogue **« Workflows »** est l’aperçu de l’enregistrement ; après le démarrage, le nouveau
   workflow y figure aussitôt :
   - **En cours :** workflow, état avec « depuis … », **Responsable** (personne ou rôle) avec **« Ouvrir la tâche »**
     si vous pouvez voir la tâche, et qui l’a démarré et quand.
   - **Terminés :** les dix derniers avec leur **Résultat**, pour une approbation « approuvé » ou « refusé » avec la
     remarque.

   Sans le droit de démarrer, le dialogue ne montre que cet état.
4. **Retirer :** si vous avez démarré le workflow, sa ligne montre **« Retirer »**. Après la confirmation, il est
   annulé ; les tâches ouvertes tombent, ce qui a déjà eu lieu reste.

Toutes les personnes qui voient l’enregistrement voient la section « Workflows » ; le nom d’un workflow comme lien vers
l’instance, seulement celles qui peuvent la voir. Vous ne pouvez démarrer que les workflows pour lesquels vous avez le
droit.

**Workflows fréquents :** souvent, l’administration a activé l’un des modèles fournis. Ce que vous indiquez au
lancement et ce que vous recevez ensuite :

- **Demander une approbation :** personne responsable (si demandée), échéance et remarque. La personne reçoit
  « Veuillez approuver : … » ; vous apprenez dans la cloche « Approuvé : … » ou « Refusé : … » avec sa remarque.
- **Demander une information :** personne responsable (si demandée), votre question et échéance. La réponse arrive
  dans la cloche comme « Information reçue : … ».
- **Me le rappeler :** date et remarque. Ce jour-là, la cloche vous le rappelle avec « Rappel : … ».
- **Prise de connaissance :** une remarque. Le rôle confirme avec « Pris connaissance » ; vous en êtes informé avec
  sa remarque.

### 4.24 La page « Automatisation »

Sous **Automatisation › Vue d’ensemble**, vous voyez sur une page tous les traitements et processus de l’application
courante que vous pouvez lancer. La page suit l’application choisie en haut ; sans application choisie, elle vous
demande d’en choisir une.

1. **Onglet « Lancer » :** En haut, **« M’attend »** apparaît quand quelque chose vous attend : tâches ouvertes (lien
   vers **Mes tâches**, [4.21](#421-mes-tâches)) et aperçus de vos traitements pas encore confirmés, avec la date
   d’expiration.
2. **Tuiles par groupe :** Dessous figurent les tuiles, classées selon les groupes créés par l’administration (p. ex.
   « Facturation ») ; ce qui n’appartient à aucun groupe est sous **« Autres »**, vos traitements personnels sous
   **« Mes automatisations »**. Une tuile montre le nom, le type (traitement ou processus), la description, la
   dernière exécution et son résultat (ou « Jamais exécuté »), la prochaine échéance et, pour les processus, combien
   sont en cours et en attente.
3. **Bouton de la tuile :** il dépend de l’état.
   - **« Lancer »** ouvre la même boîte de dialogue que dans la liste ([4.12](#412-lancer-des-traitements),
     [4.20](#420-lancer-des-processus)).
   - **« Ouvrir l’aperçu »** : un aperçu de ce traitement vous attend.
   - **« En cours »** : le traitement est en route ; le bouton l’ouvre.
   - **« Vers la table »** : le processus se démarre sur un enregistrement
     ([4.23](#423-workflows-sur-un-enregistrement)).
   - S’y ajoutent les liens **« Instances »** (processus) ou **« Dernier traitement »**.
4. **Onglet « À traiter » :** seules les personnes qui gèrent ou surveillent les traitements et processus le voient.
   Il montre ce qui demande de l’attention : échecs des 7 derniers jours, instances suspendues, approbations non
   valables, demandes ouvertes et règles en erreur, cinq entrées au plus chacune. **« Tout afficher »** ouvre la liste
   filtrée **Automatisation › Surveillance**, où vous intervenez.

La carte **« Automatisation »** du tableau de bord montre les mêmes tuiles, avec le lien **« Tout afficher »** vers
cette page.

Qui gère ou surveille les traitements et processus ou peut afficher les rôles trouve en haut à droite le bouton
**« Qui peut quoi »** : un tableau indiquant quel rôle de l’application peut lancer quel traitement ou processus
(directement ou par le groupe) et où il est responsable de tâches. Il est en lecture seule. Ce que vous pouvez lancer
vous-même, les tuiles le montrent : vous voyez une tuile si votre rôle peut lancer le traitement ou le processus ou
tout le groupe.

---

## Annexe A – Types de champs

| Type | Exemple | Particularités |
|---|---|---|
| Texte (une ligne) | Entreprise, numéro d’article | longueur maximale réglable ; contrôle facultatif d’e-mail ou d’URL |
| Texte (plusieurs lignes) | Remarque | |
| URL (lien) | Dossier de projet, site web | adresse web complète avec `https://` ou `http://`, contrôlée à l’enregistrement ; s’affiche comme un lien qui s’ouvre dans un nouvel onglet, au besoin avec un texte fixe (p. ex. « Ouvrir le dossier »). Les listes abrègent les longues adresses, l’adresse entière figure dans l’infobulle et dans les détails. La recherche, les filtres, le tri et l’export utilisent l’adresse, pas le texte du lien |
| Nombre entier | Stock, année | minimum/maximum ; désactiver **« Avec séparateur de milliers »** pour les années et les numéros (« 2024 » au lieu de « 2 024 ») – vaut pour les tableaux, les détails, les rapports et l’export. Désactivé automatiquement à l’import et pour les colonnes MySQL de type `YEAR` contenant des années |
| Nombre décimal | Prix | nombre total de chiffres et décimales ; minimum/maximum |
| Oui/Non | Actif | |
| Date | Date de commande | |
| Date et heure | Moment | |
| Liste de sélection | Statut, pays | valeurs fixes avec libellé affiché |
| Liaison | Client d’une commande | table cible et champ affiché ; base des détails et de l’aperçu |
| Utilisateur | Responsable, enseignant | une personne de la gestion des utilisateurs. Choix avec recherche (nom, e-mail) parmi les utilisateurs actifs ayant un rôle dans l’app, plus vous-même ; en option prérempli avec la personne qui crée. Le nom est affiché, un utilisateur supprimé comme « utilisateur supprimé (#5) » ; recherche par nom, non triable, filtre avec « (moi) ». import par e-mail ou nom, dans les évaluations comme *Créé par*, dans les documents avec nom ou e-mail |
| Fichier | Contrat, photo de produit | images, PDF, documents Office, texte/CSV ou fichiers quelconques ; taille maximale et nombre par champ ; aperçu dans la liste et les détails. Pas dans l’import ; l’export ne contient que les noms de fichiers (voir [4.2](#42-consulter-créer-modifier-et-supprimer-des-enregistrements)) |
| Calculé | Montant = quantité × prix unitaire | résultat en nombre entier ou décimal, formule ; calculé à l’enregistrement, non saisi (voir [Champs calculés](ADMIN_GUIDE.fr.md#champs-calculés)) |
| Plage de numéros | Numéro de facture R-2026-0042 | modèle avec année, mois et numéro courant, au besoin avec un compteur propre par type de justificatif (p. ex. V-2026-001 pour les recettes, E-2026-001 pour les dépenses) ; attribué à la création (ou seulement quand une condition est vraie, p. ex. statut *Envoyée* ; jusque-là le formulaire affiche « attribué si … »), unique et non modifiable ensuite (voir [Plages de numéros](ADMIN_GUIDE.fr.md#plages-de-numéros)) |

---

## Annexe B – Glossaire

| Notion | Explication |
|---|---|
| **App** | application métier, p. ex. « Boutique » ou « Entrepôt » : tables, menus, rapports et rôles qui vont ensemble ; changement via le sélecteur en haut |
| **Authentification unique (SSO)** | Connexion via un compte d’entreprise central au lieu d’un mot de passe propre |
| **Fournisseur d’identité (IdP)** | Le service qui effectue la connexion lors de l’authentification unique, p. ex. Microsoft Entra ID |
| **Entra ID** | Le service d’identité de Microsoft (anciennement Azure Active Directory) |
| **SAML** | Une norme répandue pour l’authentification unique |
| **Maître-détail** | Présentation d’un enregistrement (maître) avec les enregistrements qui lui sont rattachés (détails) |
| **Suppression logique (soft delete)** | « Supprimer » sous forme de marquage ; l’enregistrement reste restaurable |
| **Audit / journal des modifications** | Enregistrement complet de toutes les modifications |
| **Langue par défaut** | Allemand ; s’applique si ni le compte ni le navigateur ne définissent une langue proposée, et en remplacement des traductions manquantes |
| **CSV** | Fichier texte avec des valeurs séparées par un séparateur ; lisible par Excel et d’autres programmes |
