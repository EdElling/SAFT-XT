# SAFT XT – Guide d’administration

[Deutsch](ADMIN_GUIDE.de.md) · [English](ADMIN_GUIDE.md) · **Français** · [Italiano](ADMIN_GUIDE.it.md)

**État :** version 0.1 · **Public cible :** administratrices et administrateurs dans SAFT

**Autres guides :** [Guide utilisateur](USER_GUIDE.fr.md) · [Questions fréquentes](FAQ.fr.md) · [Administration système](SYSADMIN_GUIDE.md)

> **À propos des illustrations :** les images sont des captures d’écran de l’application avec les données de
> démonstration. Les chiffres rouges dans les images renvoient aux explications du texte.

---

## Sommaire

- [1. Utilisateurs](#1-utilisateurs)
- [2. Rôles et droits](#2-rôles-et-droits)
- [3. Menus](#3-menus)
- [4. Concepteur de tables](#4-concepteur-de-tables)
- [5. Authentification](#5-authentification)
- [6. Fournisseurs d’identité (authentification unique)](#6-fournisseurs-didentité-authentification-unique)
- [7. Paramètres globaux](#7-paramètres-globaux)
- [8. Journal des modifications](#8-journal-des-modifications)
- [9. Connexions aux bases de données](#9-connexions-aux-bases-de-données)
- [10. Connecteur de tables](#10-connecteur-de-tables)
- [11. Liaisons de tables](#11-liaisons-de-tables)
- [12. Tâches planifiées](#12-tâches-planifiées)
- [13. Fonctions IA](#13-fonctions-ia)
- [14. Plugins](#14-plugins)
- [15. Apps (applications métier)](#15-apps-applications-métier)
- [16. Documents](#16-documents)
- [17. Traitements (automatisation)](#17-traitements-automatisation)
- [18. Règles (automatisation)](#18-règles-automatisation)
- [19. Processus (automatisation)](#19-processus-automatisation)
- [Annexe A – Aperçu des droits](#annexe-a--aperçu-des-droits)

---

Les fonctions suivantes se trouvent dans le menu sous **Administration**. Elles ne sont visibles qu’avec les droits
correspondants. Ici aussi, les listes et les tableaux ne sont aussi larges que leurs colonnes (voir [Guide utilisateur 4.1](USER_GUIDE.fr.md#41-la-vue-tableau)).

## 1. Utilisateurs

**Administration → Utilisateurs et accès → Utilisateurs**

- **Liste** avec nom, e-mail, rôles, actif, dernière connexion. Filtres : actif, rôle, **sans rôle**,
  **liaison SSO**, utilisateurs supprimés.
- **Créer / modifier :** nom, e-mail, mot de passe (obligatoire à la création, sauf en mode SSO pur), actif, rôles.
  Le **rôle par défaut** (voir [chapitre 5](#5-authentification)) est présélectionné à la création.
- **Règle des mots de passe :** les nouveaux mots de passe comptent au moins 12 caractères. SAFT refuse les mots de
  passe issus de fuites de données connues (vérification sans transmettre le mot de passe). Les mots de passe existants
  restent valables jusqu’à leur modification.
- **Réinitialiser les deux facteurs :** si quelqu’un a perdu son téléphone et ses codes de récupération, cette action
  en haut du formulaire supprime l’application d’authentification configurée. La personne se connecte ensuite avec son
  mot de passe et configure à nouveau le second facteur. Configuration, désactivation et réinitialisation figurent
  dans le journal des modifications.
- **Les utilisateurs inactifs** ne peuvent pas se connecter – ni par mot de passe ni par SSO.
- **Liaisons SSO :** dans la fiche de l’utilisateur, vous voyez à quels comptes d’authentification unique il est lié
  et pouvez supprimer une liaison.
- **Utilisé dans :** l’onglet en bas de la page cite les règles, traitements et processus qui désignent la personne comme
  destinataire sous [« Personnes désignées »](#formulaire--si--et--alors-) : app, version, ce qu’elle reçoit
  (notification, e-mail, tâche) et si elle est le seul destinataire ou ne reçoit plus rien. Les brouillons comptent, les
  règles et traitements personnels non. Vous ne voyez les noms et les liens que pour les apps dont vous gérez les
  processus (traitements et processus aussi si vous les surveillez) ; sinon, l’app et le nombre sont indiqués.
- **Remarque avant qu’une personne ne disparaisse :** si quelqu’un est destinataire fixe, SAFT affiche la remarque
  **« Destinataire fixe »** quand vous désactivez « Actif », supprimez le compte ou retirez la personne d’un rôle de
  l’app. Si vous lui retirez des rôles dans le formulaire de l’utilisateur, elle apparaît comme message après
  l’enregistrement. Elle cite les automatisations concernées et indique s’il ne reste aucun destinataire. Elle ne bloque
  rien, et les enregistrements peuvent toujours être sauvegardés : sans destinataire, les messages et e-mails ne sont
  pas envoyés et les tâches vont aux personnes qui gèrent les processus (voir
  [chapitre 18](#formulaire--si--et--alors-)). Indiquez-y d’abord quelqu’un d’autre.
- **Historique des modifications :** chaque modification de l’utilisateur est traçable en bas de la page.
- **Langue :** chaque utilisateur choisit lui-même sa langue via l’icône de langue ; elle est enregistrée dans son
  compte et vaut aussi pour les e-mails qui lui sont adressés, p. ex. pour réinitialiser le mot de passe.
- **Les utilisateurs supprimés** peuvent être affichés via le filtre, restaurés ou supprimés définitivement. Leurs
  entrées dans le journal des modifications sont conservées (voir [chapitre 8](#8-journal-des-modifications)).
- **Inactif, supprimé ou supprimé définitivement ?**

  | | Inactif | Supprimé (corbeille) | Supprimé définitivement |
  |---|---|---|---|
  | Connexion | bloquée | bloquée | – |
  | Dans la liste | visible | uniquement via le filtre « Enregistrements supprimés » | n’existe plus |
  | Annuler | interrupteur « Actif » | « Restaurer » | impossible |
  | Nom dans le journal | oui | oui, marqué « supprimé » | non, seulement le numéro d’utilisateur |
  | Nouvelle connexion SSO | refusée | refusée (« Votre compte utilisateur a été supprimé ») | peut créer un **nouveau** compte |
  | Règles et traitements personnels | en pause | en pause ; ils s’appliquent de nouveau après « Restaurer » | supprimés avec le compte |

  « Inactif » convient aux blocages temporaires. Un compte supprimé reste volontairement bloqué : sinon, une
  personne qui existe toujours chez le fournisseur d’identité obtiendrait immédiatement un nouveau compte à la
  prochaine connexion grâce au provisionnement automatique. **Supprimer définitivement** (action de ligne pour les
  comptes supprimés, aussi en action groupée) est prévu pour les suppressions exigées par la protection des données –
  ou lorsqu’une personne doit volontairement recevoir un nouveau compte via SSO.

  Si la personne a des [règles](#règles-personnelles) ou des [traitements](#17-traitements-automatisation) personnels,
  les boîtes de dialogue de suppression, de restauration et de suppression définitive en indiquent le nombre, mais ni les
  noms ni le contenu. Une instance en cours s’arrête tant que le compte est inactif ou supprimé ; ensuite, la personne
  la reprend elle-même, sauf si elle a expiré. Lors de la suppression définitive, SAFT annule les instances ouvertes et
  supprime aussi les plannings ; les demandes ouvertes « pour tous » deviennent caduques. Les copies pour tous issues
  d’une demande restent, tout comme le protocole des instances.

Règles de protection : personne ne peut se supprimer ni se désactiver soi-même. Les comptes super-admin ne peuvent
être modifiés que par des super-admins, et le rôle `super-admin` n’est même pas proposé aux autres utilisateurs. La
sélection des rôles ne propose que les rôles que vous pouvez attribuer (droit « Rôles : attribuer », pour les profils
par un profil), répartis en **Profils** et **Rôles** (avec l’app entre parenthèses, p. ex. « lagerist (Lager) ») ; les autres rôles de la personne figurent dessous comme « Autres rôles (modifiables uniquement par
l’administration centrale) » et sont conservés à l’enregistrement.

## 2. Rôles et droits

**Administration → Utilisateurs et accès → Rôles**

![Rôles et droits sur les données](images/fr/07-roles-data-permissions.png)

Un rôle regroupe des droits. Les utilisateurs reçoivent leurs droits exclusivement par des rôles.

Rôles et profils ont chacun leur entrée sous *Administration › Utilisateurs et accès* : **Rôles** (rôles d’une app) et
**Profils** (rôles sans app, voir plus bas). En modification d’un rôle, le **nom** et l’**app** figurent en haut, les
droits en dessous dans des onglets :
**Autorisations**, **Droits sur les tables**, **Droits sur les lignes**, **Tables partagées d’autres apps** et
**Entrées de menu**, si besoin en dernier l’onglet **Droits en dehors de cette app** (avec un signe d’avertissement). Les onglets sans contenu sont
omis ; les profils n’ont pas de choix d’app et seulement « Autorisations ».

- **Autorisations** – droits sur les fonctions de l’application, p. ex. « Utilisateurs : modifier »,
  « Concepteur de tables : afficher » ou les **widgets du tableau de bord**.
  L’onglet les présente en deux groupes, chacun avec son champ de recherche : les **droits généraux** existent dans
  chaque app (p. ex. « Rapports : afficher », « E-mails : envoyer ») ; les **droits de cette app** n’existent que
  dans cette app : « Lancer le traitement », « Exécuter la règle » et « Lancer le processus » par définition, « Lancer le groupe » par [groupe](#droits-de-lancement-et--qui-peut-quoi-) ainsi que
  les droits des plugins de l’app.
- **Droits sur les tables** (droits sur les données) – une matrice avec toutes les tables du Concepteur de tables et les colonnes
  **Afficher, Créer, Modifier, Supprimer, Exporter, Importer**. Les nouvelles tables y apparaissent automatiquement.
  **Importer** n’agit qu’avec **Créer** et si l’import est autorisé pour la table.
  **Exporter** n’a d’effet que si l’export est autorisé pour la table (voir [chapitre 4](#4-concepteur-de-tables)) et
  que le rôle peut aussi afficher la table. Les tables externes liées (voir [chapitre 10](#10-connecteur-de-tables))
  ne proposent **Créer, Modifier** et **Supprimer** que si cela est activé pour la table ; sinon, « – » s’affiche.
  La matrice comporte les onglets **Tables propres** (structurées par groupe de menu, nom technique discrètement à
  côté) et **Tables liées** (par connexion à une base de données). **Tous** sur une ligne attribue tous les droits de
  la table, la case au-dessus d’une colonne (« colonne entière ») attribue le droit pour toutes les tables visibles.
  Le **champ de recherche** filtre les lignes par libellé ou nom technique.

- **Entrées de menu** – toutes les entrées de menu de l’app ayant leur propre cible, p. ex. « Données › Clients », un
  modèle de données ou un rapport, aussi au niveau supérieur. Sans
  coche, le rôle ne voit pas l’entrée dans le menu. Les nouvelles entrées et les nouveaux rôles sont cochés, donc
  visibles. Il ne s’agit que d’affichage : les droits sur les données déterminent si la table peut être affichée. Une
  entrée masquée reste accessible via des liens, la vue maître-détail et l’aperçu. Avec plusieurs rôles, il suffit, pour les tables de données, d’un rôle disposant du droit de lecture qui affiche l’entrée, pour les autres
  entrées d’un rôle de l’app ; `super-admin` voit toujours toutes les entrées.
- **Droits sur les lignes** (B-020) – l’onglet « Seulement les enregistrements pour lesquels … » avec une ligne par
  table ayant un droit dans l’onglet Droits sur les tables (une coche là-bas fait apparaître la ligne aussitôt). Une **condition** dans le langage de formules restreint les
  enregistrements que le rôle voit – liste, tables de détail, export, rapports et documents ; vide signifie tous.
  Exemples : `responsable = user()` (la personne connectée dans le champ utilisateur *Responsable*),
  `statut = 'ouvert'`, `cours.enseignant.utilisateur = user()` (chemin via des liaisons),
  `exists(inscriptions, participant = user())` (il existe un enregistrement enfant). Sont permis les champs de choix,
  texte, numérotation, nombre, date, oui/non, liaison et utilisateur ainsi que les colonnes système, les comparaisons
  `=`, `<>`, `<`, `<=`, `>`, `>=`, `and`, `or`, les parenthèses, `isblank(champ)`, `user()`, `me()`, `has_role()`, `exists()` et
  `master()` ; pas de texte multiligne. Le **texte** (texte d’une ligne et numérotation) ne se compare qu’avec `=` et
  `<>`, sans tenir compte des majuscules et minuscules, sinon exactement : `type_cours.libelle = 'individuel 45'`
  trouve « Individuel 45 », mais pas « Individuel45 » ni « Individuel 45 » suivi d’une espace ; les accents comptent
  (é n’est pas e). Sous une condition avec du texte, une indication signale que les comparaisons de texte n’utilisent
  pas d’index, et « Aucun enregistrement de … n’a … – vérifier l’orthographe » apparaît lorsqu’une valeur
  n’existe actuellement nulle part (simple indication ; l’enregistrement reste possible). **Éditeur** au-dessus de la saisie ouvre
  l’éditeur de formules (comme pour les champs calculés) : ses éléments insèrent d’un clic champs, chemins via des
  liaisons, colonnes système, tables enfants, comparaisons et les fonctions des droits sur les lignes, et le contrôle
  en dessous indique la condition en mots ; le **raccourci « comme la table maître »** écrit `master(liaison)` : une table de détail (p.
  ex. *Leçons*) reprend ainsi la restriction de sa table maître (*Cours*) – une modification là-bas agit sur toutes.
  La condition est vérifiée pendant la saisie (erreurs avec position), le **résumé en mots** au-dessus de la saisie
  dit ce qu’elle signifie (« Seulement Cours où ‹ Responsable › est la personne connectée. »). Le **compteur d’essai**
  indique pour une personne à choisir (membre du rôle, sinon une personne active de l’app) combien
  d’enregistrements seraient visibles (« Pour Anna Muster, 12 enregistrements sur 340 dans ‹ Cours › seraient
  visibles. »). Des indications apparaissent pour les champs sans index (un index accélère la requête ; « Triable »
  dans le Concepteur de tables en crée un) et lorsque le rôle a aussi *Journal des modifications : afficher* (le
  journal montre toutes les entrées). Une personne ayant plusieurs rôles voit ce que l’un d’eux voit ; un rôle avec le
  droit et sans condition voit tout. La condition n’agit qu’avec le droit *Afficher* sur la table. Un champ utilisé
  dans une condition ne peut être ni retiré, ni désactivé, ni changé de type ; le renommer est libre. Volontairement
  non restreint : les sommes dans l’enregistrement maître comptent aussi les enregistrements enfants invisibles,
  « valeur déjà attribuée » et le verrou de suppression voient tous les enregistrements, le libellé d’un
  enregistrement lié invisible est affiché (sans lien), les tables partagées sont lues par d’autres apps sans ces
  conditions, et le journal des modifications montre tout avec `activity_log.view`. **Écriture :** Modifier, supprimer et
  restaurer depuis la corbeille ne fonctionnent que pour les enregistrements que le rôle voit ; un enregistrement
  nouveau ou modifié doit encore remplir la condition ensuite (« Vous ne pouvez pas créer cet enregistrement ainsi »,
  « Après cette modification, vous ne pourriez plus modifier l’enregistrement »). Personne ne pousse ainsi un
  enregistrement hors de sa propre vue ; les remises (p. ex. à une autre région) se font par un rôle sans condition.
  Une liaison modifiée doit pointer vers un enregistrement visible. Cela vaut aussi pour l’import (le message nomme la
  ligne, tout l’import est annulé), la modification groupée (le contrôle signale les enregistrements concernés),
  l’annulation (les enregistrements concernés restent et sont signalés), la copie, les documents et les plugins. Avec
  plusieurs rôles, seuls les rôles ayant le droit *Modifier* comptent pour modifier, et seuls ceux ayant *Supprimer*
  pour supprimer : qui voit tous les clients par un rôle mais ne peut modifier que par un autre rôle avec condition ne
  modifie que les clients de cette condition. SAFT met à jour les sommes dans l’enregistrement master indépendamment.

  **Modifier et supprimer seulement si …** – Si le rôle a *Créer*, *Modifier* ou *Supprimer* sur la table, une
  deuxième condition apparaît sous la première. Elle s’applique en plus de la première à la création, à la
  modification, à la suppression et à la restauration ; vide signifie tous les enregistrements visibles. Exemple pour
  *Cours* : en haut `enseignant.utilisateur = user()`, en bas `type_cours.libelle = 'Individuel 45'` – l’enseignant
  voit tous ses cours, mais ne modifie et ne supprime que les cours individuels. Le résumé nomme les deux (« Modifier
  et supprimer seulement si … »), le compteur d’essai ajoute « Dont modifiables : … ». Chacune des deux conditions a
  son propre **Éditeur**. Dans la liste, les détails, la table de détail et la corbeille, **Modifier**,
  **Supprimer** et **Restaurer** n’apparaissent que sur les enregistrements que la personne peut modifier ou
  supprimer (une requête par page) ; avec plusieurs rôles, la première et la deuxième condition s’appliquent ensemble
  par rôle, et un rôle avec le droit suffit.

  **Tables de personnes et rôles** (B-020 Z4) – Vous gérez les caractéristiques d’une personne, comme la région, le
  service ou la succursale, comme des champs ordinaires de l’app, p. ex. dans une table *Collaborateurs* avec un champ
  utilisateur *Utilisateur*. La condition les lit avec **`me('table')`**, l’enregistrement propre de la personne
  connectée : `region = me('collaborateurs').region` affiche les clients de sa propre région,
  `suivi = me('collaborateurs')` les clients dont la relation *Suivi* désigne l’enregistrement propre. Au plus un champ
  du même type suit `me()` (relations vers la même table), comparé uniquement avec `=` et `<>`. La table appartient à
  la même app ; si elle a plusieurs champs utilisateur, indiquez le champ comme deuxième valeur :
  `me('collaborateurs', 'utilisateur')`. Si la personne n’a pas d’enregistrement propre (ou s’il est dans la
  corbeille) ou si la valeur est vide, cette condition n’affiche rien ; s’il y en a plusieurs, un seul suffit. SAFT lit
  l’enregistrement propre une fois par requête, même si le rôle ne peut pas voir la table *Collaborateurs* elle-même.
  **`has_role('Nom')`** est vrai si la personne a ce rôle de l’app, p. ex. `has_role('Direction') or
  responsable = user()` ; renommer le rôle est libre, un rôle supprimé rend la condition invalide (le rôle ne voit
  alors rien). Dans l’éditeur, le groupe **« Enregistrement propre »** propose les champs de chaque table avec un champ
  utilisateur (l’enregistrement lui-même seulement si la table a une relation vers elle), le groupe **« Rôles de
  l’app »** les rôles. Le résumé et le compteur d’essai calculent les deux pour la personne choisie. Les champs utilisés
  par `me()` ne peuvent pas être supprimés, comme les autres.

**Sauvegarder les modifications** sous les onglets enregistre tous les onglets ensemble ; chaque onglet ne modifie que ses propres
droits. L’onglet choisi reste ouvert après l’enregistrement et figure dans l’adresse (p. ex. `…/edit?tab=data-rights`),
de sorte qu’un lien ou le rechargement de la page le rouvre. Si une saisie est erronée, l’onglet contenant l’erreur
s’ouvre ; le nom et l’app se trouvent au-dessus des onglets.

Les droits modifiés s’appliquent immédiatement, y compris aux utilisateurs déjà connectés. Qui a perdu un droit
reçoit « Accès refusé » au prochain clic ; le menu est à jour après le rechargement de la page.

**Rôles particuliers :**

| Rôle | Signification |
|---|---|
| `super-admin` | A **tous** les droits, y compris pour les fonctions futures. Ne peut être ni supprimé ni renommé et n’est jamais attribué automatiquement via SSO. |
| `benutzer` | Rôle par défaut des nouveaux utilisateurs, sans droits d’administration ; voit le tableau de bord avec les widgets personnels. Un profil (sans app) ; tant qu’il est défini comme rôle par défaut, il ne peut pas être supprimé. |

**Afficher en tant que rôle (vérifier les droits) :** les super-admins choisissent dans le menu utilisateur en haut à
droite **« Afficher en tant que rôle … »** et un ou plusieurs rôles – tels qu’une personne les possède (le rôle par
défaut est présélectionné, en général un rôle métier s’y ajoute). Le choix a deux blocs : **Profils** et **Rôles**, ces
derniers avec l’app entre parenthèses et triés par app et nom. Ils voient alors SAFT exclusivement avec ces
droits – menu, pages, droits sur les données, rapports et widgets –, comme une autre personne ayant exactement ces
rôles : leurs propres rapports ne comptent alors pas comme les leurs. Une bande jaune en haut indique le rôle ;
**Terminer** dans la bande rétablit vos propres droits (la déconnexion met aussi fin à la vue). La base de données
reste inchangée, le début et la fin figurent dans le journal des modifications. Attention : ce que le rôle peut faire
est réellement enregistré pendant la vue – avec vous comme auteur.

**Afficher en tant que rôle et personne :** si un rôle contient des conditions avec `user()`, personne n’est « la
personne connectée » sous *Afficher en tant que rôle*, et ces enregistrements manquent. C’est pourquoi on peut
choisir en plus une **personne** sur la page : elle compte comme personne connectée dans les conditions, les droits
restent ceux des rôles choisis. La bande nomme les deux (« Affichage en tant que rôle « Enseignant », en tant que Anna
Muster »), le journal aussi. Les travaux démarrés pendant l’affichage (export, documents, modification groupée)
s’exécutent en arrière-plan avec les mêmes rôles et la même personne. Si aucune personne n’est choisie et que la
restriction d’une table dépend de `user()` ou `me()` – directement, dans `exists()` ou via `master()` –, l’indication « Vue
restreinte » ajoute une phrase jaune : « Sans personne choisie, « personne connectée » est vide ». La liste vide n’est
alors pas une erreur ; **Terminer** dans la bande et relancer l’affichage avec une personne.

**App et copie** (B-107) : chaque rôle appartient à une [app](#15-apps-applications-métier) ; le formulaire n’affiche
les droits sur les données, les entrées de menu et les droits des plugins que pour cette app (les droits généraux de
SAFT toujours) ; l’app est obligatoire.
Si le rôle a encore des droits **en dehors** de son app – sur des tables ou plugins d’autres apps, p. ex. après un
changement d’app ou d’avant les apps, ou sur des tables supprimées –, ils figurent dans le dernier onglet **« Droits en
dehors de cette app »** : les tables sous forme de matrice regroupée par app, uniquement avec les droits existants
(cochés), les droits de plugins et les tables supprimées sous forme de liste. On peut seulement les y retirer (décocher,
enregistrer), pas en ajouter. Si vous changez l’app d’un rôle, tous les droits sont conservés jusqu’à ce que vous les y
décochiez. Les droits de lecture sur les **tables partagées d’autres apps**
(interfaces, [chapitre 15](#15-apps-applications-métier)) s’attribuent dans l’onglet « Tables partagées d’autres apps » –
seulement *Afficher*, pour ouvrir la table étrangère ; tous voient les champs partagés dans les liaisons même sans ce
droit.

**Profils** (B-186, B-220) : un profil est un rôle sans app. Il s’applique dans toutes les apps et ne contient que des
droits communs (p. ex. tableau de bord, widgets, aide) et des droits système – par exemple plusieurs profils à côté de
*benutzer* pour différents groupes de personnes. Les droits sur les tables, les droits sur les lignes et les entrées de
menu s’attribuent via les rôles des apps. Les profils ont leur propre liste (*Utilisateurs et accès › Profils*) avec un
formulaire sans choix d’app ; la liste *Rôles* ne montre que les rôles avec app. Seules les personnes ayant les droits
« Rôles » par un profil (administration centrale) voient et modifient les profils. Rôle et profil ne changent
qu’explicitement : **Copier comme profil** (en modification d’un rôle) crée un nouveau profil avec les droits communs du
rôle – sans droits sur les tables, droits sur les lignes, entrées de menu masquées ni membres ; le rôle reste inchangé.
**Convertir en rôle d’une app** (en modification d’un profil) fait du profil un rôle de l’app choisie ; la boîte de
dialogue nomme les droits système retirés. Les personnes gardent le rôle, mais n’ont ensuite ses droits que dans cette
app. Les anciens liens vers un profil sous *Rôles* (aussi l’ancienne entrée « Système » de la liste des rôles) mènent à
la page du profil. *super-admin* et *benutzer* sont des profils ; seuls *super-admin* et le rôle par défaut configuré
([chapitre 5](#5-authentification)) sont protégés, et tout profil ou rôle peut être choisi comme rôle par défaut. Les
choix du rôle par défaut, de l’association SSO et du formulaire utilisateur sont répartis en **Profils** et **Rôles** ;
les rôles portent l’app entre parenthèses, p. ex. « lagerist (Lager) ». **Copier** (dans la liste et en modification) crée un
nouveau rôle avec un nom et une app cible – avec les mêmes droits (droits sur les données et conditions au niveau des lignes seulement pour les tables de l’app cible) et les entrées de menu masquées, sans membres ; la copie d’un profil reste un profil, p. ex. comme copie de *benutzer*.

**Les droits s’arrêtent à l’app** (B-187) : les droits appartiennent à trois classes. Les **droits d’app** –
Table-Designer, Table-Connector, menus, rôles, rapports, liaisons de tables, documents, tâches planifiées, travaux,
« Apps : afficher/gérer/exporter/mettre à jour/sauvegarder », droits sur les tables et droits des plugins – n’agissent
dans un rôle avec app que pour les entrées de cette app : un rôle de l’app *Lager* avec « Table-Designer : modifier » ne
modifie que les tables de *Lager*. Les tables, menus, liaisons, tâches et travaux des autres apps manquent dans les
listes, leur adresse affiche « Introuvable », et le choix de l’app au-dessus des listes et dans les formulaires ne
propose que vos apps. Le même droit dans un **profil** vaut dans toutes les apps et pour les entrées sans app (menus
système, tâches système, travaux sans app) – c’est l’administration centrale. Les **droits système** – utilisateurs,
fournisseurs d’identité, paramètres, connexions de base de données, plugins, « Apps : installer » et « Assistant IA :
Concepteur d’apps », journal système et journal des modifications, widgets des connexions, utilisateurs, dernières modifications et
tâches – s’attribuent par un profil. Les **droits personnels** (widgets personnels, assistant d’aide) valent pour la
personne. Un rôle d’une app désactivée ne donne aucun droit d’app. Connecter des tables exige en plus « Connexions de
base de données : afficher » par un profil. Lors de la mise à jour vers 0.15, les droits système des rôles avec app
passent dans un nouveau profil *<rôle>-system* avec les mêmes membres et attributions SSO ; rien ne change pour les
personnes. S’il y a plusieurs apps, les autres droits d’administration d’un rôle ne valent ensuite que dans son app
(remarque dans le journal système) ; qui a besoin de la portée antérieure crée un profil avec **Copier comme profil**.

**Gérer les rôles d’une app** (B-187 A2) : les droits « Rôles » s’arrêtent eux aussi à l’app. Qui les détient par un
rôle de l’app *Lager* ne voit dans la liste que les rôles de *Lager* et ne crée, copie et supprime des rôles que là ; les
profils (aussi l’entrée de menu « Profils ») et les rôles des autres apps manquent, le choix de l’app dans le formulaire
ne propose que vos apps ; « Copier comme profil » et « Convertir en rôle d’une app » sont réservés à l’administration
centrale. On peut attribuer les droits d’app et les droits
personnels, les droits des plugins de l’app, les droits sur les tables et sur les lignes des tables de l’app et
« Afficher » sur les tables partagées d’autres apps – aussi à son propre rôle : la limite est l’app, pas le droit
individuel. Qui veut protéger des données de l’administration d’une app n’attribue pas les droits « Rôles ». Les
**droits système** ne sont pas proposés sous « Autorisations » pour un rôle avec app, pas même à l’administration
centrale. Si vous convertissez un profil avec des droits système en rôle, la boîte de dialogue nomme les droits système
retirés (à l’inverse, « Copier comme profil » ne reprend ni droits sur les tables, ni droits sur les lignes, ni entrées
de menu masquées) ; si un rôle plus ancien a encore des droits système, une remarque jaune les nomme et l’enregistrement
les supprime. La copie ne reprend que les droits qui appartiennent à l’app cible. Restent
protégés *super-admin* (non modifiable) et le rôle par défaut des nouveaux utilisateurs : impossible à supprimer et
modifiable seulement avec les droits « Rôles » par un profil, car chaque nouveau compte le reçoit.

**Membres d’un rôle** (B-187 A3) : qui peut donner aux personnes des rôles de l’app dépend d’un droit propre **« Rôles :
attribuer »**, distinct de « Rôles : modifier » – qui attribue n’a pas besoin de pouvoir changer des droits, et
inversement ; pour ouvrir les rôles, il faut en plus « Rôles : afficher ». L’onglet **Membres** sous un rôle avec app
montre ses personnes avec nom et e-mail. **Ajouter une personne** cherche parmi toutes les personnes actives par nom ou
e-mail, **Retirer** retire le rôle ; qui se retire lui-même reçoit un avertissement particulier, car seule
l’administration centrale peut ensuite l’annuler. L’attribution et le retrait figurent dans le journal des
modifications de la personne avec l’auteur. Avec « Rôles : attribuer » dans un rôle de l’app *Entrepôt*, vous
n’attribuez que des rôles d’*Entrepôt* – jamais de profils, jamais *super-admin*, jamais de rôles d’autres apps ; seuls
les super-admins modifient les comptes super-admin. Qui peut voir le rôle sans le modifier l’ouvre par **Afficher** et
y gère les membres. Si un fournisseur d’identité avec synchronisation des rôles attribue le rôle à partir de groupes,
un avis jaune le signale : la prochaine connexion de la personne réaligne le rôle sur les groupes. Créer, bloquer et
supprimer des comptes, les mots de passe, les liaisons SSO et les correspondances SSO restent à l’administration
centrale ; les nouvelles personnes reçoivent le rôle par défaut, vous attribuez ensuite le rôle de l’app. Lors de la
mise à jour vers 0.15, chaque profil avec « Utilisateurs : modifier » reçoit aussi « Rôles : attribuer ».

**Personnes de l’app :** le bouton **Personnes de l’app** au-dessus de la liste des rôles montre qui a quel rôle d’une
app (nom, e-mail, rôles de l’app, actif) – pour les administrateurs d’app à la place de la liste des utilisateurs,
seulement pour les apps où ils ont « Rôles : afficher ». Les modifications se font dans l’onglet « Membres » du rôle.

## 3. Menus

**Administration → Application → Menus**

Le menu de gauche est géré ici. Chaque entrée a un **type** :

| Type | Utilisation |
|---|---|
| **Groupe** | titre pour des entrées subordonnées (p. ex. « Données ») |
| **Page interne** | une page de l’application (p. ex. tableau de bord, utilisateurs) |
| **URL externe** | un lien vers l’extérieur ; s’ouvre dans un nouvel onglet |
| **Table de données** | une table du Concepteur de tables avec son propre choix de colonnes |
| **Modèle de données** | vue graphique des tables de données de ce groupe et de leurs liaisons (voir ci-dessous) |
| **Rapport** | un rapport partagé (voir [Guide utilisateur 4.9](USER_GUIDE.fr.md#49-rapports)) ; n’apparaît que pour les personnes qui peuvent l’exécuter avec leurs droits sur les données |

![Entrée de menu Table de données](images/fr/08-menu-data-table.png)

**Entrée de menu de type « Table de données »** (1) :

- Choisissez la **table de données** – seules les tables actives du Concepteur de tables sont proposées.
- Choisissez les **autres colonnes affichées** (2). Les **champs obligatoires** sont toujours affichés et ne sont
  donc pas proposés.
- Le droit de lecture nécessaire est défini automatiquement : l’entrée n’est visible que pour les utilisateurs qui
  peuvent afficher la table.
- Pour la même table, **plusieurs entrées** avec des colonnes différentes peuvent être créées.
- Si vous changez de type plus tard, le droit de lecture défini automatiquement est supprimé.
- Pour certains rôles, l’entrée peut être masquée sans retirer le droit de lecture (Rôles → Entrées de menu, voir
  [chapitre 2](#2-rôles-et-droits)).

**Formulaire propre d’une vue :** avec le commutateur **Formulaire propre**, le formulaire de cette entrée n’affiche
que les champs choisis, certains en **lecture seule**. C’est une **vue, pas une autorisation**.

- **Champs du formulaire :** préremplis avec les champs de formulaire du concepteur de tables. Les **champs
  obligatoires** sont toujours dans le formulaire. Un champ créé plus tard n’apparaît dans le formulaire qu’une fois
  sélectionné ici.
- **Dont en lecture seule :** affichés mais verrouillés (cadenas avec l’indication « En lecture seule dans cette
  vue »). Un champ obligatoire que SAFT ne remplit pas lui-même se saisit à la création, puis reste fixe. Les champs
  calculés et les séries de numéros sont de toute façon en lecture seule et ne sont pas proposés.
- **Aussi à l’enregistrement :** SAFT refuse une modification d’un champ non affiché ou en lecture seule dans cette
  vue (« Non modifiable dans la vue … »), même si elle ne passe pas par le formulaire. Ce que SAFT renseigne
  lui-même (valeurs par défaut, reprises, numéros, formules, règles, plugins) reste permis. **Copier** ne reprend que
  les champs modifiables, **Annuler** dans l’historique ne rétablit qu’eux. Le **bouton d’une règle** n’est pas restreint.
- **Qui reçoit quelle vue :** les entrées qu’une personne voit dépendent du droit de lecture et de « masquer des
  entrées de menu » de ses rôles. Une vue ne vaut que pour les personnes qui voient son entrée – même si l’adresse
  contient `?view=` d’une autre vue. Si quelqu’un ouvre la table sans vue (lien depuis la cloche, adresse
  raccourcie) : la personne voit une entrée sans formulaire propre → le formulaire complet ; elle ne voit que des
  entrées avec formulaire propre → leurs champs réunis ; elle ne voit aucune entrée → tout est en lecture seule. Les
  **super-administrateurs** et qui gère la table dans le concepteur de tables ont toujours le formulaire complet.
- **Modification groupée et import dans la vue :** « Modifier … » ne propose que les champs que la vue affiche
  comme modifiables ; une modification groupée qui a fixé un autre champ ne peut pas y être annulée. Le modèle
  d’import ne contient que les champs à saisir à la création ; les colonnes d’autres champs dans un fichier sont
  indiquées comme « ignorées » et restent vides. Si tout est en lecture seule dans la vue, les deux manquent. Les
  tables de détail en dessous affichent leur propre formulaire.

**Limites d’une vue :**

- **Aucune protection en lecture :** qui peut lire la table voit toujours tous les champs dans l’export, les
  rapports, les modèles de documents, l’historique et l’assistant.
- Les **données confidentielles** (p. ex. le salaire) vont donc dans une **table de détail 1:1** avec son propre
  droit de table : créez une table « Salaire » avec un champ de liaison obligatoire et unique vers « Collaborateurs »,
  donnez `data.salaire.*` aux seules RH et restreignez au besoin avec des droits par ligne (onglet « Droits par ligne » du
  rôle, [chapitre 2](#2-rôles-et-droits)). Les autres rôles ne voient pas du tout la table.

**Entrée de menu de type « Modèle de données » :** la page montre les tables de données du groupe dans lequel se
trouve l’entrée – y compris tous les sous-groupes – sous forme de diagramme avec leurs liaisons. Si l’entrée se trouve au niveau supérieur, toutes les tables de données de son app apparaissent (sans app : toutes). La page est générique : le même type peut être placé
dans plusieurs groupes, et si une entrée est déplacée, elle montre automatiquement le nouveau groupe. Règles :

- Sont affichées les tables qui ont une entrée de menu de type « Table de données » dans le groupe, et seulement
  celles que l’utilisateur peut voir (droit de lecture, non masquées pour ses rôles, actives). Les tables sans entrée
  de menu manquent.
- Si un utilisateur ne voit **aucune table** dans le groupe, l’entrée « Modèle de données » n’apparaît pas dans son
  menu. Si le groupe devient vide de ce fait, il est également masqué.
- Les tables liées **hors du groupe** apparaissent comme nœuds périphériques avec un cadre en pointillés,
  uniquement avec leur nom. Les liaisons vers des tables sans droit de lecture disparaissent entièrement.
- **Lignes :** continues si la liaison est configurée comme table de détail dans le Concepteur de tables, sinon en
  pointillés. Les extrémités montrent la cardinalité : plusieurs enregistrements renvoient à exactement un (champ
  obligatoire) ou à aucun ou un enregistrement principal.
- **« Afficher les champs »** bascule sans rechargement entre la vue d’ensemble avec les noms de tables et la vue avec
  tous les champs actifs (type, nom technique, PK/FK/UK, libellé, `*` = champ obligatoire). Le navigateur retient le
  choix.
- Les tables liées du Connecteur de tables ont un cadre orange et indiquent leur connexion.
- **Zoom et plein écran :** Les boutons en haut à droite du diagramme le réduisent et l’agrandissent ; un clic sur
  le pourcentage rétablit 100 %, « Ajuster à la vue » montre le diagramme entier. Ctrl + molette au-dessus du
  diagramme zoome autour du pointeur, faire glisser avec la souris le déplace. « Plein écran » affiche le diagramme et
  la légende sur tout l’écran (quitter avec la croix ou Échap). Le navigateur retient le niveau de zoom de chaque vue.
- Comme toute entrée, celle-ci peut être restreinte par un **droit**. Le diagramme s’adapte au thème de couleurs
  (clair/sombre) ; les diagrammes larges peuvent être déplacés latéralement.

**Libellé par langue :** le libellé a un onglet par langue active (p. ex. **Deutsch**, **English**, **Français**,
**Italiano**) ; il est obligatoire dans la langue par défaut. Si un champ reste vide, le libellé de la langue par
défaut s’affiche dans cette langue ; un texte gris dans le champ vide le rappelle (« Laisser vide pour utiliser
Deutsch. »). Les entrées que le Concepteur de tables crée pour une table reprennent son nom affiché dans toutes les
langues et le suivent à chaque modification.

**Menus système :** les entrées fournies (tableau de bord, documentation, rapports, l’administration avec ses
sous-menus et pages, et par app le groupe « Données », le « Modèle de données » et le sous-groupe « Rapports »)
portent un **identifiant** (p. ex. `admin.access.users`) ; SAFT fournit leurs textes dans toutes les langues, y
compris celles ajoutées plus tard. Dans le formulaire, ces champs sont donc vides, le texte fourni apparaît en gris
comme texte indicatif (« Utilisateurs (fourni) ») et l’identifiant figure sous le champ. Un **libellé personnel** ne
remplace le texte fourni que dans la langue où vous le saisissez ; les autres langues continuent d’afficher le texte
fourni. Videz le champ et le texte fourni s’applique de nouveau. La recherche de la gestion des menus et la recherche
globale trouvent les menus système même sans libellé personnel, dans chaque langue active. L’identifiant ne se modifie
pas ; relancer l’installation de base (`php artisan db:seed --class=MenuSeeder`) réinitialise les libellés personnels
des menus système. À l’export d’une app, identifiant et textes voyagent avec elle ; une installation plus ancienne
affiche les textes, une installation actuelle reconnaît le groupe à son identifiant et ne reprend que les libellés qui
diffèrent du texte fourni. Lors d’une **mise à jour**, un paquet ajoute aussi l’identifiant à un groupe déjà installé
(ligne « menu système – → Rapports ») ; ce n’est qu’alors que la commande *Créer une entrée de menu* sans groupe trouve
le sous-menu « Rapports ».

**Icônes :** le bouton à droite du champ **Icône** ouvre une boîte de dialogue avec toutes les icônes disponibles,
réparties par style dans les onglets **Contour**, **Plein**, **Mini** et **Micro**. Le champ de recherche filtre
immédiatement (p. ex. « user »), le nombre sur l’onglet indique les résultats par style ; un clic reprend le nom dans
le champ. L’icône actuelle est mise en évidence et apparaît à gauche du champ en aperçu. Vous pouvez aussi saisir le
nom à la main, p. ex. `heroicon-o-users` ; le formulaire n’accepte que des icônes connues. La même boîte de dialogue
existe pour l’icône de table dans le Concepteur de tables. Une entrée avec des sous-entrées sans icône valide reçoit
un symbole de dossier.

**Autres règles :** un menu a au plus trois niveaux : groupe (titre), entrée et sous-entrée. Une entrée avec des
sous-entrées est un **sous-menu** et apparaît avec une flèche **›** ; un clic ouvre sa première page et le déplie.
Ainsi sont structurées l’administration (*Utilisateurs et accès*, *Base de données*, *Application*, *Exploitation*) et
la démo entrepôt (*Gestion de l’entrepôt*, *Données de base*, *Rapports*) ; les entrées se trient par glisser-déposer. La suppression d’une
entrée supprime aussi ses sous-entrées.

> Les **détails** (maître-détail) ne se configurent pas dans le menu, mais dans le Concepteur de tables.

**App :** les entrées et groupes de premier niveau appartiennent à une [app](#15-apps-applications-métier) ou –
sans app – au système ; les entrées d’un groupe reprennent son app. Pour les entrées de données, le formulaire ne
propose que les tables de cette app.

## 4. Concepteur de tables

**Administration → Base de données → Concepteur de tables**

Vous créez ici vos propres tables – sans programmation.

![Concepteur de tables](images/fr/09-table-designer.png)

**Multilingue :** le nom affiché et la description d’une table, le libellé de chaque champ et l’affichage des valeurs
de sélection ont un onglet par langue (Deutsch, English, Français, Italiano) ; nom affiché et description figurent
l’un sous l’autre sous les mêmes onglets. Il en va de même pour tous les autres textes traduisibles de
l’administration (entrées de menu, apps, liaisons de tables, messages de règles, Connecteur de tables). L’allemand est
obligatoire pour le nom affiché et le libellé, les autres langues sont facultatives ; sans elles, le texte allemand
s’affiche – le texte gris dans le champ vide le rappelle. Le nom technique et les valeurs de sélection enregistrées
valent pour toutes les langues.

**Créer une table :**

1. **Nouvelle table** → saisir le nom affiché. Le nom technique est proposé (p. ex. « Größe in m² » →
   `groesse_in_m2`) et **ne peut plus être modifié ensuite**. Les noms techniques sont uniques pour toutes les
   tables – propres, importées et liées. Si le nom est déjà pris, SAFT le signale dès la sortie du champ et nomme la
   table, p. ex. « Le nom « personen » est déjà utilisé : table liée « Personen » (connexion Forschung). » Si une
   autre table porte le même **libellé**, seul un avertissement apparaît – c’est permis, mais difficile à distinguer
   dans les menus et les listes. Il en va de même pour l’import et le Connecteur de tables.
2. Facultatif : créer des **champs initiaux** et choisir sous **« Entrée de menu sous »** le groupe du menu.
   « Données » est présélectionné ; tous les groupes sont proposés, les sous-groupes en retrait avec leur chemin
   (p. ex. « Données › Recherche »). « Pas d’entrée de menu » n’en crée aucune.
3. Sauvegarder – la table est immédiatement utilisable. Les **droits sur les données**
   (afficher/créer/modifier/supprimer) sont créés automatiquement dans la gestion des rôles.

**Autoriser l’export :** cet interrupteur dans les données de base de la table autorise l’export (voir
[Guide utilisateur 4.7](USER_GUIDE.fr.md#47-exporter-des-données)). Il est d’abord désactivé. Même les super-admins ne
voient « Exporter » que lorsqu’il est activé ; toutes les autres personnes ont besoin en plus du droit **Exporter**
dans leur rôle. Qui peut exporter voit aussi dans la liste les cases à cocher et **« Exporter la sélection »**
pour les enregistrements sélectionnés, même sans le droit **Modifier**.

**Autoriser l’import :** cet interrupteur autorise l’import de données – de nouveaux enregistrements à partir d’un
fichier Excel ou CSV, p. ex. d’un modèle téléchargé (voir [Guide utilisateur 4.8](USER_GUIDE.fr.md#48-importer-des-données)).
Il est d’abord désactivé. « Importer » apparaît alors dans la liste pour les rôles ayant les droits **Créer** et
**Importer**. L’import ne modifie jamais les enregistrements existants ; il contrôle comme lors d’une saisie manuelle,
et c’est tout ou rien – même en cas d’annulation ou d’erreur en pleine importation, les enregistrements créés sont
retirés. L’import s’exécute comme [travail](#travaux) en deux phases (vérifier, importer) ; l’assistant vérifie jusqu’à
2 000 lignes déjà dans la boîte de dialogue (`APP_DATA_IMPORT_CHECK_ROWS`). Au plus 100 000 lignes par fichier
(`APP_DATA_IMPORT_MAX_RECORD_ROWS`, `0` = sans limite). Les tables liées du Connecteur de tables ne peuvent pas être
importées.

**Autoriser la modification groupée :** ce commutateur autorise la modification groupée – modifier plusieurs
enregistrements sélectionnés en une fois (voir [Manuel d’utilisation 4.11](USER_GUIDE.fr.md#411-modifier-plusieurs-enregistrements-modification-groupée)).
Il est **activé** par défaut ; « Modifier … » apparaît pour les rôles ayant le droit **Modifier**. Désactivez-le pour les
tables dont les enregistrements ne doivent être modifiés qu’un par un (p. ex. factures envoyées). Une modification
groupée contrôle chaque enregistrement comme la modification manuelle, règles de validation et plugins compris, et c’est
tout ou rien. Elle s’exécute comme [travail](#travaux), au maximum 5 000 enregistrements par modification groupée
(`APP_DATA_BULK_MAX`, `0` = sans limite) ; l’historique indique « (modification groupée) ». Les plages de numéros, les
champs calculés et les fichiers ne sont pas modifiables ; les champs uniques ne peuvent pas être définis, mais vidés,
remplacés ou calculés (le contrôle signale les résultats en double). Outre *définir* et *vider*, il y a *calculer*
(nombre, date), *remplacer* (texte) et *formule* (nombre, oui/non, dans le langage de formules des champs calculés ; une
division par 0 y est une erreur). Les tables liées n’ont pas de modification groupée. **Annuler :** Chaque modification groupée, y compris la suppression et la restauration groupées, figure sous « Dernières modifications groupées » dans la vue des données et peut être annulée ; les anciennes valeurs proviennent du journal des modifications. Les personnes ayant le droit *Modifier* (ou *Supprimer*) annulent leurs propres modifications groupées, celles d’autres personnes seulement si elles peuvent aussi voir le **journal des modifications** (`activity_log.view` ; le super-administrateur toujours). La tâche **Raccourcir le journal des modifications** retire aussi de la liste les modifications groupées plus anciennes avec les entrées ; ensuite, aucune annulation n’est possible. Si le journal des modifications est désactivé (`ACTIVITYLOG_ENABLED=false`), il n’y a rien à annuler.

**Données personnelles :** activez-le lorsque les enregistrements de la table décrivent des personnes (élèves, membres,
clients, collaborateurs : noms, adresses, e-mail, date de naissance). Il agit sur les assistants IA : pour une table de
données personnelles, le modèle IA ne voit les petits nombres que comme « moins de … » et ne voit ni somme ni moyenne, ni valeur minimale ou
maximale de ses champs, même si seule la condition d’une question lit la table (voir
[Assistant · Données](#assistant--données)). Une nouvelle table avec un champ de type **Utilisateur** l’a activé ; si
vous ajoutez le premier champ de ce type à une table existante, SAFT l’active avec un avis. Vous pouvez le désactiver à
tout moment. Pour les tables connectées, le même interrupteur se trouve dans le formulaire de la connexion.

**Modifier les champs** (zone *Champs*, (2)) : pour chaque champ, vous définissez :

| Réglage | Signification |
|---|---|
| Libellé / nom de colonne | affichage ou nom technique. **Renommer conserve les données.** |
| Description | Facultative, par langue, 500 caractères au plus : ce que le champ signifie pour le métier lorsque le libellé seul ne le dit pas (p. ex. « Date du paiement, pas du justificatif », l’unité, la signification d’un statut). Elle s’affiche dans le formulaire comme texte d’aide sous le champ et est transmise aux assistants IA (aide, tables, rapports, concepteur d’apps), au contexte de développement et à la définition d’app. Sans enregistrements, c’est la seule source qui permet à un assistant d’attribuer un terme métier au bon champ. |
| Type | voir [Guide utilisateur, annexe A](USER_GUIDE.fr.md#annexe-a--types-de-champs) |
| Réglages du type | longueur (texte, URL), texte du lien (URL, voir ci-dessous), chiffres (nombre décimal), valeurs (liste de sélection), table cible, champs affichés et séparateur (liaison), types de fichiers, taille maximale et nombre (fichier, voir ci-dessous) |
| Validation | longueur min./max., minimum/maximum, e-mail, URL ; **Contrôles supplémentaires** issus de plugins, p. ex. numéro AVS ou IBAN (affiché seulement si un plugin propose des règles pour le type de champ ; ils s’appliquent à la saisie, à l’importation et via l’interface, les valeurs vides ne sont pas contrôlées). Si le plugin manque ensuite ou est en veille, le contrôle est ignoré et indiqué « non disponible » sur le champ |
| Valeur proposée à la création (nombre entier) | **Proposer le numéro suivant (valeur maximale + 1) :** dans la boîte « Nouvel enregistrement » figure la plus grande valeur existante + 1, qui reste modifiable ; si le champ reste vide, SAFT définit la valeur à l’enregistrement. Avec **Compter par** (une liaison, p. ex. *Commande*), le comptage se fait par enregistrement maître : sous une commande avec deux lignes, 3 est proposé ; dans la liste, la proposition apparaît dès que la commande est choisie. Les enregistrements supprimés ne comptent pas. |
| Valeur proposée à la création (date, date et heure) | **Préremplir avec la date du jour** ou **Préremplir avec la date et l’heure actuelles :** dans la boîte de dialogue « Nouvel enregistrement », le champ affiche à l’ouverture la date (ou la date et l’heure à la minute) actuelle et reste modifiable. Lors de la modification, de l’import et via l’interface, SAFT ne remplit rien. Pas en même temps que « Reprendre de ». |
| Valeur par défaut à la création (utilisateur) | **Préremplir avec la personne qui crée :** dans la boîte de dialogue « Nouvel enregistrement », la personne connectée figure dans le champ et reste modifiable. Si le champ reste vide, SAFT l’insère à l’enregistrement – aussi lors d’une copie, par les plugins et l’interface ; sans personne connectée (p. ex. données de démonstration), il reste vide. Lors d’une modification, SAFT ne remplit rien. Pas avec « Reprendre de » ; un champ utilisateur ne peut reprendre que d’un autre champ utilisateur (p. ex. *Conseiller* depuis **Client → Conseiller**). |
| Reprendre de | reprendre une valeur de l’enregistrement maître, p. ex. *Prix unitaire* depuis **Article → Prix** : dès qu’un article est choisi dans le formulaire (ou immédiatement sous un article comme table de détail), son prix figure dans le champ et reste modifiable. Si l’article change, la valeur suit tant qu’elle n’a pas été modifiée à la main ; SAFT remplit les champs enregistrés vides. Il s’agit d’une copie : les modifications ultérieures de l’article ne changent pas les lignes existantes. Seuls les champs compatibles sont proposés (nombre ← nombre, date ← date, texte ← texte/sélection, oui/non ← oui/non). Un champ source ne peut pas être supprimé tant qu’un champ en reprend la valeur ; un renommage est suivi. |
| Champ obligatoire | doit être rempli ; toujours affiché dans les listes |
| Unique | ne peut apparaître qu’une fois (les enregistrements supprimés ne comptent pas) |
| Consultable par la recherche | pris en compte par la recherche |
| Créer un index | accélère le tri et le filtrage des grandes tables |
| Afficher dans la table / dans le formulaire | présélection pour les listes et les formulaires |

**Adresses web (type URL) :** le champ n’accepte que des adresses complètes avec `https://` ou `http://` (500
caractères par défaut) et les affiche dans les listes, les détails, l’aperçu et les rapports comme un lien qui s’ouvre
dans un nouvel onglet. Avec **Texte du lien**, un texte fixe remplace l’adresse, à saisir par langue, p. ex. « Ouvrir
le dossier » ; la recherche, les filtres et l’export utilisent toujours l’adresse. Sont refusés les chemins vers des
lecteurs et des serveurs (`file://`, `\\serveur`, `C:\`), qu’un navigateur n’ouvre pas, les autres types d’adresses,
les espaces et les adresses contenant un nom d’utilisateur ou un mot de passe. Le même contrôle vaut à l’import, dans
la modification groupée et pour les plugins. Si la base de données contient malgré tout une autre valeur, elle
s’affiche comme texte, jamais comme lien. Le contrôle **URL** d’un champ texte ne vérifie que le format et n’affiche
pas de lien ; passez pour cela le champ au type *URL*.

**Champs affichés d’une liaison :** au lieu du numéro enregistré, une liaison affiche des champs de l’enregistrement
lié – un ou plusieurs, dans l’ordre choisi et reliés par un **séparateur** (espace, virgule, tiret, point ou barre
oblique), p. ex. prénom et nom en « Anna Keller » ou nom et lieu en « ETH Zürich, Zürich ». Les champs vides sont
ignorés. Cela vaut dans les listes, les détails, l’aperçu, les filtres, l’export et dans la liste de sélection lors
de la modification ; la saisie y cherche dans tous les champs affichés. Le tri se fait selon le premier champ
affiché. Si vous renommez un champ affiché, la liaison suit ; tant qu’un champ sert quelque part de champ affiché, il
ne peut pas être supprimé définitivement.

**Copier les enregistrements enfants :** avec l’interrupteur **« Copier aussi lors de la copie de l’enregistrement
parent »** d’un champ de liaison, vous définissez quels enregistrements appartiennent au parent, p. ex. pour
`lignes_commande.commande_id` : qui copie une commande peut copier ses lignes avec – dans le dialogue de copie sous forme
de case « Copier avec » cochée d’avance, décochable. Si les lignes ont elles-mêmes de tels enfants, ils sont copiés
aussi. La liaison pointe ensuite vers la copie, les autres liaisons restent ; les fichiers sont copiés, les champs
uniques vidés, les champs calculés recalculés. Les liaisons vers la même table (hiérarchie) et vers des tables d’autres
apps n’ont pas cet interrupteur. Si un champ d’une table copiée avec est unique et obligatoire, la copie s’arrête avec un
message ; plus de 1000 enregistrements par copie ne sont pas possibles (`APP_DATA_COPY_MAX_RECORDS`).

**Champs de fichiers :** un champ de type **Fichier** accepte des pièces jointes. Réglages :

- **Fichiers autorisés :** images (JPEG, PNG, GIF, WebP), PDF, documents Office (Word, Excel, PowerPoint,
  OpenDocument), texte et CSV, ou **Fichiers quelconques**. C’est le contenu réel qui est contrôlé, pas seulement l’extension.
  Cocher un type précis retire « Fichiers quelconques » et inversement. Les images SVG ne sont pas prévues (elles peuvent
  contenir des scripts).
- **Taille maximale par fichier** en Mo (10 par défaut, 200 au plus). Si la limite du serveur (PHP) est plus basse,
  le champ l’indique ; la plus petite valeur s’applique.
- **Nombre de fichiers** (1 par défaut, 50 au plus).

Les fichiers ne sont pas stockés dans la base de données, mais dans l’espace de fichiers du serveur (ou dans S3, voir
[Administration système](SYSADMIN_GUIDE.md#1-operations), en anglais) ; l’enregistrement ne contient que leur
identifiant et leur nom. Les fichiers remplacés ou retirés sont supprimés à l’enregistrement, de même lors de la
suppression définitive d’un enregistrement, du champ ou de la table. Les enregistrements supprimés dans la corbeille
gardent leurs fichiers (visibles seulement avec le droit de suppression). Les champs de fichiers ne sont ni uniques ni
triables et n’ont pas d’index ; ils ne sont disponibles ni dans l’import de données, ni dans les rapports, ni comme
source de « Reprendre de ». L’export contient les noms de fichiers ; l’historique montre quels fichiers ont été
ajoutés ou retirés.

**Champs utilisateur :** un champ de type **Utilisateur** attribue un enregistrement à une personne, p. ex. *Responsable* dans les commandes ou *Utilisateur* dans une table *Enseignants*. Contrairement à **Créé par**, il n’indique pas qui a écrit l’enregistrement, mais à qui il appartient ; il sert de base aux futurs droits au niveau des lignes. Le choix propose les utilisateurs actifs ayant un rôle dans l’app de la table ainsi que la personne connectée ; une autre valeur déjà enregistrée (autre app, inactif, supprimé) reste visible avec son nom. Si l’app n’a pas de rôles, le choix est vide hormis vous-même. SAFT enregistre l’ID de l’utilisateur avec un index ; si un utilisateur est supprimé, l’ID reste et apparaît comme « utilisateur supprimé (#5) » – de même pour *Créé par* et *Modifié par*. Les champs utilisateur ne sont jamais uniques ni triables, « Recherchable » cherche par le nom ; le type ne peut pas être changé. L’export contient le nom, l’import de données associe par e-mail ou par nom unique (seulement les personnes avec un rôle de l’app), les évaluations les traitent comme *Créé par*, et dans les documents `{{champ}}` donne le nom, `{{champ.email}}` l’e-mail. Via les plugins et l’interface, une valeur modifiée doit être un utilisateur existant ; le rôle de l’app n’y est pas exigé. Ils ne sont pas encore disponibles dans les formules et règles ; cela suivra dans une version ultérieure.

**Règles** (illustration ci-dessous, 1) : contrôles portant sur plusieurs champs lors de l’enregistrement d’un
enregistrement, p. ex. « date de livraison ≥ date de commande » ou « quantité > 0 ». Pour chaque règle, choisissez le
**champ**, la **comparaison** et si la comparaison se fait avec un **autre champ** ou une **valeur fixe** :

![Règles](images/fr/18-table-rules.png)

- Les nombres et les dates permettent toutes les comparaisons (=, ≠, <, ≤, >, ≥) – un nombre uniquement avec un
  nombre, une date uniquement avec une date. Le texte, les listes de sélection et oui/non ne peuvent être contrôlés
  que sur l’égalité (= et ≠). Les liaisons et le texte long ne sont pas possibles.
- **Ne vérifier que si les deux côtés sont remplis** (par défaut) : un champ vide n’est pas contrôlé. Désactivé, un
  champ vide compte comme une violation.
- **Message propre** (facultatif, par langue). Sinon, le texte standard apparaît au champ, p. ex. « ne doit pas
  être antérieur à « date de commande » ».
- La règle vaut dans tous les formulaires de la table (liste, tables de détail, Détails → Modifier). Les
  enregistrements existants restent inchangés ; si certains violent déjà une nouvelle règle, un avertissement indique
  combien – ils sont contrôlés à la prochaine modification.
- Si un champ est renommé, ses règles suivent. Un champ utilisé par une règle ne peut pas être supprimé, et son type
  ne peut être changé que vers un type qui reste compatible avec la règle.

**App et préfixe :** lors de la création, vous choisissez l’[app](#15-apps-applications-métier) de la table
(obligatoire s’il y a plusieurs apps). Si l’app a un préfixe, il précède le nom technique proposé ; changer d’app le
remplace. Les liaisons sont possibles avec des tables de la même app et avec des tables partagées d’autres apps
([interfaces](#15-apps-applications-métier)).

### Champs calculés

Un champ de type **Calculé** n’est pas saisi, mais calculé à l’enregistrement à partir d’autres champs du même
enregistrement ou des enregistrements enfants associés, p. ex. *Montant* à partir de la quantité et du prix unitaire
ou *Prix total* comme somme des montants de toutes les lignes d’une commande. La valeur est enregistrée et peut donc
être triée, filtrée, exportée et utilisée dans des règles.

- **Résultat :** nombre entier ou décimal (avec chiffres et décimales ; le résultat est arrondi en conséquence),
  **date** ou **date et heure**. Si la formule donne une date, le formulaire règle lui-même le résultat sur *Date* ; si
  vous choisissez ensuite un type inadapté, le message sous la formule indique le bon. Un champ avec un résultat date se
  comporte comme un champ date dans les listes, filtres, exports et rapports. Si le type de résultat passe de nombre à
  date ou inversement, SAFT recalcule toutes les valeurs.
- **Formule :** champs numériques de la table (par nom de colonne), nombres, `+ - * /` et parenthèses ainsi que les
  fonctions `round(x, décimales)`, `min(a, b, …)`, `max(a, b, …)`, `abs(x)` et `coalesce(a, remplacement)`.
  Exemple : `round(menge * einzelpreis, 2)`. `round` arrondit de façon commerciale, `roundup(x, décimales)` vers le
  haut (en s’éloignant de 0) et `rounddown(x, décimales)` vers le bas (vers 0) : `roundup(-2.341, 2)` = −2.35,
  `rounddown(-2.349, 2)` = −2.34. À un multiple : `roundup(montant / 0.05) * 0.05`. Les noms de fonctions sont identiques dans toutes les langues. Des plugins
  peuvent apporter d’autres fonctions, p. ex. `rappen(montant)` (arrondi à 5 centimes) ; elles figurent dans l’éditeur
  de formules sous **Fonctions issues de plugins**, la description s’affiche au survol de l’élément. Elles ne sont pas
  disponibles dans les expressions des analyses. Si le plugin manque ensuite, le résultat reste vide.
- **Champs de l’enregistrement principal :** par une liaison, une formule lit des champs de l’enregistrement lié avec
  `liaison.champ` ; avant le point figure le nom de colonne du champ de liaison, pas le nom de la table. Exemples : dans
  le cours tarif = `kursart.tarif_semester`, dans la ligne `round(artikel_id.preis * menge, 2)`. Contrairement à
  « Reprendre de », la valeur n’est pas une copie : si un champ de l’enregistrement principal lu par une formule change,
  SAFT recalcule les enregistrements qui pointent vers lui – jusqu’à 500 immédiatement (avec une entrée dans le journal
  des modifications), au-delà en arrière-plan comme travail **Recalculer les champs calculés**. Si la liaison est vide,
  la valeur est vide (`coalesce(kursart.tarif_semester, 0)`). Il n’y a qu’un niveau : pour le pays du client dans la
  ligne de commande, créez dans la commande un champ calculé *Pays du client* = `kunde.land` et lisez
  `auftrag.kundenland` dans la ligne ; la mise à jour se poursuit le long de cette chaîne. Ne sont pas possibles les
  champs des tables connectées, les champs qu’une autre app ne partage pas et – avec une liaison vers la même table – les
  champs calculés. Les références circulaires entre tables (p. ex. dans le cours `x = kursart.y` et dans le type de cours
  `y = sum(kurse.x)`) sont refusées (« Référence circulaire entre tables : … »). Dans l’éditeur de formules, chaque liaison a
  son propre groupe « De l’enregistrement principal via … ». Si la liaison ou le champ est renommé, la formule suit ; la
  suppression et une autre cible de la liaison sont bloquées. La formule
  d’une modification groupée lit de la même manière, avec les droits sur les lignes de la personne (voir le manuel
  utilisateur) ; dans les rapports, vous choisissez le champ via la liaison (p. ex. « Type de cours › Tarif par
  semestre »). La condition d’une séquence de numéros ne connaît pas cette notation.
- **Sur les enregistrements enfants** (tables qui pointent vers cette table par une liaison) : `sum(table.champ)`,
  `avg(table.champ)`, `min(table.champ)`, `max(table.champ)` et `count(table)`, p. ex. prix total =
  `sum(bestellpositionen.betrag)`, TVA = `round(gesamtpreis * 0.081, 2)`. Les enregistrements enfants supprimés ne
  comptent pas ; sans enregistrements enfants, la somme et le nombre valent 0. Si une table enfant pointe vers cette
  table par plusieurs liaisons, la liaison voulue est indiquée en deuxième valeur :
  `sum(bestellpositionen.betrag, bestellung_id)`.
- **Expression par enregistrement enfant :** au lieu d’un champ, `sum`, `avg`, `min` et `max` acceptent aussi un
  calcul avec des champs de la table enfant ; il est calculé pour chaque enregistrement enfant puis résumé, p. ex.
  `sum(bestellpositionen.einzelpreis * bestellpositionen.menge)` ou
  `sum(round(bestellpositionen.menge * bestellpositionen.einzelpreis * 0.95, 2))`. L’expression ne contient que des
  champs de cette seule table enfant (pas de champs de l’enregistrement maître, pas de résumés imbriqués). Si le
  résultat est vide pour un enregistrement enfant, il ne compte pas – `coalesce(…, 0)` permet de le gérer.
- **Conditions :** `if(condition, alors, sinon)` calcule l’une ou l’autre valeur selon la condition ; sans `sinon`, le
  résultat est vide si la condition n’est pas remplie. Les conditions comparent avec `=`, `<>`, `<`, `<=`, `>`, `>=` et
  se combinent avec `and` et `or`. Dans les comparaisons, les champs texte, liste de choix, date et oui/non sont aussi
  admis ; le texte s’écrit entre apostrophes (une apostrophe dans le texte est doublée). Les listes de choix comparent
  la valeur enregistrée, pas le libellé traduit ; une date s’écrit `'2026-12-31'`. Les champs oui/non valent 1 ou 0 et servent donc aussi directement de condition : `if(paye, montant, 0)`. Exemples : montant signé =
  `if(type = 'Dépense', -montant, montant)`, frais de douane d’un justificatif =
  `sum(if(lignes.genre = 'Douane', lignes.montant, 0))`, nombre de lignes au-delà de 10 pièces =
  `sum(lignes.quantite > 10)` (une comparaison donne 1 ou 0). Si un côté d’une comparaison est vide, elle n’est pas
  remplie – même avec `<>`. **Comparer du texte de façon approximative :** `contains(champ, 'partie')`,
  `startswith(champ, 'début')` et `endswith(champ, 'fin')` vérifient, sans tenir compte de la casse, si le texte contient
  la partie ou commence ou finit par elle, et donnent aussi 1 ou 0, p. ex. `sum(contains(lignes.designation, 'guitare'))`.
  Les valeurs d’une fonction peuvent aussi être séparées par `;` ; SAFT les écrit avec une
  virgule. Les expressions des rapports ne connaissent pas (encore) `if()`.
- **Dates :** `days_between(a, b)` compte les jours civils de a à b (négatif si b est antérieur, 0 le même jour) ;
  avec date et heure, seule la date compte, l’heure d’été et d’hiver ne joue aucun rôle. a et b sont des champs date
  ou date et heure ou une date fixe `'2026-12-31'`, p. ex. durée = `days_between(debut, fin) + 1` ou jours
  d’intervention = `sum(days_between(interventions.du, interventions.au) + 1)`. Si une date est vide, le résultat est
  vide. **`add_days(date, n)`** ajoute n jours (n peut être négatif, les fractions sont arrondies, l’heure est
  conservée), p. ex. échéance = `add_days(date_facture, 30)` avec le résultat *Date* ; `debut + 5` est une erreur qui
  renvoie à `add_days`. **`min(table.date)`** et **`max(table.date)`** donnent la première et la dernière date des
  enregistrements enfants, p. ex. première leçon = `min(lecons.date)` ou durée du cours en jours =
  `days_between(min(lecons.date), max(lecons.date)) + 1`. `min`, `max` et `coalesce` prennent uniquement des nombres ou
  uniquement des dates, p. ex. `coalesce(fin, '2099-12-31')`. **`today()`** et **`now()`** (date et heure actuelles)
  n’existent pas dans les champs calculés ni dans la condition d’une numérotation : la valeur est conservée à l’enregistrement et serait fausse
  dès le lendemain. Pour « en retard » ou « échéance dans 14 jours », utilisez une colonne calculée d’un rapport
  ([manuel d’utilisation 4.9](USER_GUIDE.fr.md#49-rapports)) ou, une fois, la modification groupée.
- **Éditeur de formules :** la formule figure de façon compacte dans le formulaire ; **Éditeur** au-dessus du champ
  ouvre une boîte de dialogue spacieuse. À gauche, les éléments avec une recherche : les champs de la table (p. ex.
  « Menge (menge) » avec le type de données), un groupe par liaison « De l’enregistrement principal via … » et par
  table enfant `count(table)` avec ses champs (`table.champ`) – ces groupes sont d’abord repliés –, en dessous, ouverts,
  **Opérateurs et comparaisons** et **Fonctions**, tout en bas les **Fonctions issues de plugins**. Un clic insère l’élément au
  curseur. Les champs numériques servent au calcul, les champs texte, liste de choix, date et oui/non aux comparaisons.
  Quand la souris pointe sur un élément, l’encadré **Explication** à droite indique la syntaxe avec un exemple ou le type
  de données (pour les listes de choix, les valeurs enregistrées). À droite figure la formule, en dessous le contrôle en
  continu avec le type de résultat et, replié, « Aide sur les formules » phrase par phrase. Seules les fonctions permises
  ici sont proposées (pas `today()` ni `now()`, p. ex.). Le même éditeur sert pour « Attribuer si », les droits sur
  les lignes et les rapports, chaque fois avec les éléments de l’endroit. **Appliquer** reporte la formule dans le formulaire ; le type de
  résultat s’adapte. Résultat, chiffres et décimales figurent en haut sur une ligne. Lors de la création d’une nouvelle
  table, seuls les champs placés plus haut dans le formulaire apparaissent.
- **Aide IA dans l’éditeur de formules :** avec le droit *Assistant IA : Formules*, la ligne « Décrivez ce que la
  formule doit faire » avec **Proposer** figure au-dessus de la formule, et **Expliquer la formule** en dessous ; elle
  vaut dans chaque éditeur de formules (champ calculé, « attribuer si », droits sur les lignes, rapports, modification
  groupée, traitements, règles). Détails au chapitre 13.
- **Contrôle :** dès la saisie, SAFT signale les erreurs avec leur position (p. ex. « Caractère 9 : champ inconnu
  « preis » ») ou confirme de quoi dépend le résultat. Les références circulaires sont refusées ; le message indique
  les formules des champs concernés, p. ex. « Référence circulaire : mwst → einkaufspreis → mwst. Les formules : mwst
  = … ; einkaufspreis = … ».
- **Valeurs vides :** si un champ utilisé est vide, le résultat est vide – sauf avec `coalesce(champ, 0)`. Une
  division par 0 donne également un résultat vide. Le calcul est exact (pas d’erreurs d’arrondi sur les montants).
- **Quand le calcul a lieu :** à l’ajout d’un champ calculé, pour tous les enregistrements existants ; à la création
  (aussi par import) et à la modification d’un enregistrement (les nouvelles valeurs figurent
  dans le journal des modifications) ; à la création, la modification, la suppression ou la restauration d’un
  enregistrement enfant pour son enregistrement maître – lors d’un changement de commande pour l’ancienne et la
  nouvelle – et ainsi de suite vers le haut (p. ex. chiffre d’affaires d’un client comme somme de ses commandes) ;
  après la modification d’une formule pour tous les enregistrements de la table et des tables supérieures ; et avec
  `php artisan computed:recompute` si des données ont été modifiées en dehors de SAFT.
- Dans le formulaire, un champ calculé est seulement affiché (« calculé à l’enregistrement »). Les règles qui
  contrôlent un champ calculé ne s’appliquent donc qu’à la modification suivante.
- Si un champ utilisé est renommé (y compris dans une table enfant), la formule suit ; la suppression et le passage à
  un type non numérique sont bloqués tant qu’une formule utilise le champ. Une table enfant sur laquelle une somme est
  calculée ne peut pas être supprimée.
- Les données de démonstration contiennent *Betrag* (lignes de commande) ainsi que *Gesamtpreis* et *MWST 8,1 %*
  (commandes).

**Détails (maître-détail)** (1) : vous choisissez ici quelles tables liées apparaissent sous un enregistrement
sélectionné (voir [Guide utilisateur 4.3](USER_GUIDE.fr.md#43-tables-liées--la-vue-maître-détail)). Sont proposés tous les
champs de liaison d’autres tables qui pointent vers cette table. S’il existe plusieurs liaisons provenant de la même
table (p. ex. « Client » et « Facturer à »), elles peuvent être choisies séparément.

**Autres boutons :** *Ouvrir les données* (vers la vue des données), *Créer une entrée de menu* et *Activer un
modèle*. Le deuxième demande le groupe et crée aussi une entrée supplémentaire si la table doit apparaître à un
deuxième endroit du menu ; le troisième fait d’un modèle fourni un workflow pour cette table (voir
[Modèles fournis](#modèles-fournis)).

**Ce qui est possible – et ce qui ne l’est pas :**

| Modification | Règle |
|---|---|
| Renommer un champ | à tout moment, les données sont conservées ; SAFT met à jour les règles, traitements et processus (voir [Utilisée dans](#utilisée-dans)) |
| Changer le type | sans perte à tout moment (p. ex. nombre entier → nombre décimal, texte → texte sur plusieurs lignes, date → date et heure) ; texte sur plusieurs lignes → sur une ligne si toutes les valeurs tiennent dans la longueur ; sinon uniquement si la colonne est vide |
| Changer le type vers ou depuis une plage de numéros | depuis texte, texte multiligne, nombre entier et choix même avec des valeurs, si elles sont uniques ; retour au texte toujours ; sinon uniquement si aucun enregistrement n’a de valeur dans le champ (corbeille comprise) ; voir [Plages de numéros](#plages-de-numéros) |
| Changer le type vers URL | depuis texte, si toutes les valeurs sont des adresses web complètes et tiennent dans la longueur ; sinon le message indique leur nombre et les premiers enregistrements concernés. Seuls les enregistrements non supprimés sont contrôlés. Retour au texte toujours, si la longueur suffit |
| Changer le type vers ou depuis utilisateur | jamais, même avec une colonne vide ; créez un nouveau champ |
| Longueur du texte | augmenter à tout moment, réduire uniquement si toutes les valeurs existantes tiennent dans la nouvelle longueur (sinon le message indique combien sont trop longues) |
| Activer « Unique » | uniquement si les données existantes ne contiennent pas de doublons |
| Retirer une valeur d’une liste de sélection | à tout moment ; si la valeur est utilisée, un avertissement indique le nombre d’enregistrements. Ils conservent leur valeur, mais une valeur valide doit être choisie à la prochaine modification. |
| Supprimer un champ | d’abord **désactiver**, puis « Supprimer définitivement » en saisissant le nom de la colonne |
| Supprimer une table | d’abord **désactiver**, puis « Supprimer définitivement » en saisissant le nom de la table ; impossible tant que d’autres tables y font référence |
| Liaison | uniquement vers d’autres tables du Concepteur de tables, jamais vers des tables système |

> **Désactiver plutôt que supprimer :** un champ ou une table désactivé est invisible pour les utilisateurs, mais les
> données sont entièrement conservées. Vous récupérez un champ avec « Activer », sans confirmation. La suppression définitive ne peut pas être annulée.
>
> **Liste des champs :** les actions sont des icônes avec infobulle sur la ligne – modifier, **historique** (horloge :
> qui a modifié quoi et quand sur le champ), afficher/masquer et supprimer. L’œil montre l’état : ouvert pour un champ
> actif, barré pour un champ désactivé. Si un plugin a besoin du champ ou qu’une autre app l’utilise via l’interface,
> l’icône est verrouillée (pâle) ; l’infobulle en donne la raison. Comme ici, toutes les listes de l’administration
> affichent leurs actions de ligne sous forme d’icônes avec infobulle ; **Afficher** est la loupe.

Sous **Table physique**, vous voyez l’emplacement de stockage, le nombre d’enregistrements et d’éventuels écarts
entre les réglages et la base de données.

### Plages de numéros

Un champ de type **Plage de numéros** reçoit son numéro de SAFT, p. ex. des numéros de facture, de commande ou de
contrat comme `R-2026-0042`. Le numéro est attribué à la création d’un enregistrement, n’apparaît jamais deux fois
(même si plusieurs personnes créent en même temps), n’est pas réattribué après une suppression et ne peut plus être
modifié ensuite – ni dans le formulaire, ni par import, plugins ou interfaces.

- **Modèle :** texte fixe (lettres, chiffres, espaces et `- / . _`) et espaces réservés : `{YYYY}` ou `{YY}` pour
  l’année, `{MM}` pour le mois et exactement un numéro courant, `{0000}` avec autant de chiffres que de zéros ou `{#}`
  sans zéros en tête. **Insérer un élément** en ajoute un à la fin. Si le numéro courant dépasse ses chiffres, il n’est
  pas tronqué (`R-2026-10000`). 50 caractères au plus.
- **Redémarrage :** jamais, annuel ou mensuel. L’annuel exige une année dans le modèle, le mensuel l’année et le mois –
  sinon des numéros se répéteraient.
- **L’exercice commence en** (annuel uniquement) : p. ex. juillet ; mars 2027 appartient alors encore à l’exercice
  2026, et `{YYYY}` affiche 2026.
- **Date de référence :** détermine l’année et le mois du numéro ainsi que le redémarrage. Vide, c’est la date de
  création ; les champs date actifs et obligatoires peuvent être choisis, p. ex. la date de facture. Un tel champ reste
  alors un champ date obligatoire ; un renommage est suivi.
- **Valeur de départ :** premier numéro par période (par défaut 1), p. ex. 1000.
- Sous les réglages figure le **prochain numéro**, ou la raison pour laquelle le modèle n’est pas valable.

Une plage de numéros est toujours unique et jamais obligatoire. Avant le premier enregistrement, le formulaire affiche
« attribué à l’enregistrement ». Un enregistrement interrompu ne laisse pas de trou ; un enregistrement supprimé
définitivement, si (il reste traçable dans le journal des modifications). Une **copie** reçoit un nouveau numéro (avec « Attribuer si », seulement quand la condition est vraie pour la copie). À
l’**import**, les numéros manquants sont attribués ; les numéros fournis (p. ex. d’un ancien système) sont repris s’ils
sont uniques, et s’ils suivent le modèle, SAFT continue à partir d’eux. La [définition d’app](#15-apps-applications-métier)
contient les réglages, pas les compteurs : une nouvelle installation commence à la valeur de départ ; un modèle modifié
lors d’une mise à jour est considéré comme délicat. « Réinitialiser les données d’app » remet aussi les compteurs à
zéro. Si vous modifiez le modèle, le redémarrage ou l’exercice, SAFT relève le compteur de chaque période au moins au
numéro existant le plus élevé qui suit le nouveau modèle ; l’aperçu en tient déjà compte avant l’enregistrement.

#### Attribuer seulement si une condition est remplie

**Attribuer si** reçoit une condition dans le langage des formules, p. ex. `status <> 'brouillon'` ou `definitif` (un
champ oui/non). Le champ reste alors vide à la création, et SAFT attribue le numéro au **premier enregistrement où la
condition est vraie** – aussi en modifiant un enregistrement existant. Ensuite le numéro est fixe, même si la condition
n’est plus vraie plus tard. Ainsi les brouillons ne reçoivent pas de numéro, et les brouillons abandonnés ne laissent
pas de trous. Vide signifie : attribuer à la création.

- **Éditeur de formules et vérification** comme pour un champ calculé : **Éditeur** au-dessus du champ propose les
  champs (pour les champs de choix, les valeurs enregistrées figurent dans l’explication), les opérateurs et les
  fonctions comme éléments ; les erreurs apparaissent pendant la saisie, sinon « Condition correcte – dépend de : … ».
  L’**aide sur la condition** dans l’éditeur résume les règles.
- La condition ne lit que les champs du même enregistrement, **pas de champs calculés** ni de **sommes** sur d’autres
  tables : elle est vérifiée avant les formules. Elle voit déjà les valeurs qu’un plugin définit à l’enregistrement.
- La **date de référence** est le moment de l’attribution ou le champ date choisi à ce moment.
- Jusque-là, le formulaire affiche « attribué si … » avec la condition.
- **Numéroter maintenant** n’attribue des numéros que là où la condition est vraie ; les autres restent vides et sont
  comptés dans le résultat.
- À l’**import**, les numéros fournis sont repris sans vérifier la condition ; les manquants ne sont attribués que là où
  elle est vraie. Une **copie** vérifie la condition avec ses propres valeurs – un statut *Envoyée* copié signifie donc
  tout de suite un numéro.
- Les champs utilisés par la condition restent actifs et ne peuvent pas devenir un champ fichier ; un renommage est
  suivi.

#### Un compteur par groupe

Si, par exemple, les recettes et les dépenses ou les factures et les notes de crédit doivent avoir chacune leurs propres
numéros (`V-2026-001`, `E-2026-001`), choisissez sous **Groupe** un champ de sélection de la table, p. ex. le type de
justificatif. Chaque choix compte alors pour lui-même, et le modèle contient l’espace réservé `{GROUP}`, p. ex.
`{GROUP}-{YYYY}-{000}`.

- **Codes pour {GROUP} :** le tableau en dessous indique pour chaque choix le code qui entre dans le numéro, p. ex. `V`
  pour *Recette*. En choisissant le groupe, il est prérempli avec la valeur enregistrée du choix. 1 à 10 caractères
  parmi lettres, chiffres et `- / . _` sont permis ; les valeurs avec accents ou espaces restent vides et nécessitent un
  code. Les choix ayant le même code partagent un compteur.
- **Modèle :** avec un groupe, `{GROUP}` doit figurer exactement une fois dans le modèle ; sans groupe, il ne doit pas
  figurer – sinon des numéros se répéteraient. Le **numéro suivant** est indiqué par code, p. ex. « V-2026-003
  (Recette) · E-2026-004 (Dépense) ».
- **Peuvent être choisis** les champs de sélection actifs et obligatoires. Le champ le reste alors : il ne peut être ni
  désactivé, ni changé de type, ni rendu facultatif ; un renommage est suivi.
- **Les nouveaux choix** du champ de groupe reçoivent leur valeur comme code. Si la valeur ne peut pas en être un
  (p. ex. *Rückerstattung*), saisissez d’abord un code pour elle dans la plage de numéros. **Les choix supprimés**
  gardent leur code, afin que les anciens numéros soient reconnus.
- **Groupe au moment de l’attribution :** si le type d’un enregistrement change ensuite, son numéro reste. Avec
  « Attribuer si », c’est le groupe lors de l’enregistrement qui attribue le numéro qui compte.
- **Changer un code :** les numéros existants restent ; les nouveaux comptent sous le nouveau code et continuent après
  les numéros existants portant ce code. Lors de la mise à jour d’une app, c’est délicat.
- **Import, conversion et Numéroter maintenant** reconnaissent le groupe au numéro : un `E-2026-012` importé relève le
  compteur de `E` pour 2026.

#### Convertir des champs existants

Un champ de type texte, texte multiligne, nombre entier ou choix peut passer à « Plage de numéros » même s’il contient
des valeurs, p. ex. un numéro de facture saisi jusqu’ici à la main. En modifiant le champ, choisissez le type **Plage de
numéros** et le modèle. Sous le numéro suivant, SAFT indique ce qu’il advient des valeurs existantes :

- combien de valeurs il y a et combien sont conformes au modèle,
- le numéro courant le plus élevé par période : les nouveaux numéros font suite,
- les premières valeurs non conformes : elles restent inchangées, p. ex. un ancien numéro à trois chiffres pour un
  modèle à quatre. Adaptez les chiffres du modèle si les anciens numéros doivent en faire partie,
- combien d’enregistrements n’ont pas de valeur.

Les valeurs existantes doivent être uniques (les enregistrements de la corbeille ne comptent pas) ; sinon le modèle
nomme les doublons et l’enregistrement est impossible. Les nombres entiers sont complétés selon le modèle s’il ne
contient que le numéro courant (`42` devient `0042` avec `{0000}`) ; sinon ils restent tels quels. Des valeurs de plus
de 60 caractères empêchent le changement.

Les enregistrements sans valeur restent vides jusqu’à ce que vous activiez **Numéroter maintenant les valeurs vides** ou
choisissiez plus tard **Numéroter maintenant** (icône #) dans la liste des champs. SAFT attribue alors les numéros dans
l’ordre de la date de référence, puis de la date de création ; sans date de référence, la date de création de
l’enregistrement détermine aussi l’année et le mois. Les enregistrements de la corbeille et ceux sans date de référence
restent vides. Avec beaucoup d’enregistrements, cela se poursuit en arrière-plan comme travail (voir
[Travaux](#travaux)). Chaque attribution figure dans le journal des modifications de l’enregistrement, avec un
identifiant commun pour toute l’exécution.

Le retour au texte (simple ou multiligne) est toujours possible : les numéros restent du texte, les compteurs sont
supprimés. Pour des numéros de position qui doivent rester modifiables, **Proposer le numéro suivant** reste disponible
pour les nombres entiers.

#### Consulter et définir le compteur

En modifiant une plage de numéros, les **compteurs** par période apparaissent sous le numéro suivant : le dernier numéro
courant attribué et le plus élevé existant. Avec **Définir le compteur**, vous indiquez pour une période (p. ex. `2027`,
mensuel `2027-01`, sans redémarrage `-`) le dernier numéro attribué ; le suivant est supérieur d’un.

- **Augmenter** est toujours possible, p. ex. « les factures 2027 commencent à 1000 » : compteur 999.
- **Baisser** n’est possible que si aucun numéro existant de la période n’est plus élevé (corbeille comprise), et
  seulement avec confirmation.

Avec un [groupe](#un-compteur-par-groupe), les compteurs apparaissent par code et période (p. ex. `E · 2026`), et
**Définir le compteur** demande aussi le groupe.

Chaque modification figure dans l’historique du champ (icône horloge dans la liste des champs).

#### Migrer des numéros

En venant d’un autre système, il y a trois voies :

| Anciens numéros | Voie | Résultat |
|---|---|---|
| suivent le modèle | importer directement dans le champ plage de numéros | les numéros restent, SAFT continue après le plus élevé |
| ont un autre format | importer aussi directement | les anciens numéros restent, les nouveaux suivent le modèle ; en général juste pour des pièces déjà envoyées, car le numéro sur papier doit être celui dans SAFT |
| inutilisables ou pas uniques | ancien numéro comme référence dans un champ texte séparé, laisser vide le champ plage de numéros | nouveaux numéros pour tous les enregistrements – délicat pour des pièces déjà envoyées |

Avec la troisième voie, l’import attribue les numéros tout de suite dans l’ordre du fichier. Si l’ordre doit suivre la
date, triez d’abord le fichier par date, ou importez dans un champ texte et convertissez-le ensuite en « Plage de
numéros » avec **Numéroter maintenant les valeurs vides** (voir [Convertir des champs existants](#convertir-des-champs-existants)).

### Utilisée dans

L’onglet **Utilisée dans** (à côté de *Champs* et du *Journal des modifications*) montre où la table apparaît ; le
nombre sur l’onglet indique combien de fois. Il sert uniquement d’information, p. ex. avant de renommer ou de
supprimer :

| Domaine | Ce qui apparaît |
|---|---|
| Plugin | plugins qui ont besoin de la table, contrôlent ses modifications ou affichent des boutons dans sa vue des données |
| Analyse | analyses avec la table comme table de base ou via une liaison |
| Lien (analyse) | liens entre analyses avec la table comme source ou cible |
| Menu | entrées de menu qui ouvrent la vue des données (avec le chemin dans le menu) |
| Règle, traitement, processus | règles, traitements et processus de l’app qui nomment la table ou ses champs, avec le type, la version (actuelle, brouillon plus récent, plus ancienne avec des instances ouvertes), « personnel » ou « inactif » et les champs utilisés ; en outre les processus ouverts de l’assistant |
| Liaison | champs d’autres tables qui font référence à cette table |
| Formule | champs calculés d’autres tables qui agrègent sur cette table, p. ex. `sum(bestellungen.betrag)` |
| Reprise | champs d’autres tables qui reprennent une valeur de cette table |
| Rôle | rôles ayant des droits sur les données de la table, avec ces droits |
| Tâche planifiée | tâches « Actualiser l’état des données » pour la table |

Le nom est un lien si vous pouvez ouvrir la page correspondante ; le filtre **Domaine** restreint la liste.

**Les règles, traitements et processus** nomment les champs par leur nom. Si vous renommez un champ, SAFT écrit le
nouveau nom dans leurs définitions : dans la version actuelle, dans un brouillon plus récent, dans les versions plus
anciennes ayant des instances ouvertes et dans les processus ouverts de l’assistant. Aucune nouvelle version n’est
créée, l’approbation reste valable et les instances en attente continuent avec le nouveau nom ; la modification figure
dans le journal des modifications de la version. Les champs du même nom d’autres tables et les paramètres du même nom
restent inchangés. SAFT réécrit alors les formules ; l’écriture peut changer, le contenu non. Si une définition devait
en être cassée, elle reste inchangée et perd son approbation comme lors d’autres modifications du modèle de données
([chapitre 17](#17-traitements-automatisation)).

### Supprimer définitivement une table ou un champ

La suppression définitive retire la colonne ou la table **avec ses données** de la base de données. Pour que cela
n’arrive pas par erreur, elle se fait en deux étapes ; le bouton **« Supprimer définitivement »** est visible
jusque-là, mais bloqué (l’explication apparaît au survol) :

| | Table | Champ |
|---|---|---|
| 1. Désactiver | modifier la table, interrupteur **« Actif »** désactivé, **Sauvegarder** | dans la liste des champs **« Désactiver »** |
| 2. Supprimer | en haut **« Supprimer définitivement »** | sur la ligne, l’**icône de corbeille** (« Supprimer définitivement ») |
| 3. Confirmer | saisir le nom technique de la table | saisir le nom de la colonne |

Lors de la suppression d’une table, SAFT supprime aussi ses droits sur les données et ses entrées de menu ; le
journal des modifications est conservé. Le droit **Concepteur de tables : supprimer** est nécessaire. Si une autre
table fait référence à la table par un champ de liaison, le message nomme ce champ – il doit d’abord être retiré. Si
la table est utilisée ailleurs (analyses, menus, rôles …), la boîte de dialogue affiche un avertissement avec le nombre
par domaine ; la suppression reste possible, les détails figurent dans l’onglet **Utilisée dans**. Les règles,
traitements et processus font exception : si la version actuelle d’une définition pour tous utilise la table ou le
champ, SAFT refuse la suppression et la nomme, même si elle a entre-temps perdu son approbation ; de même pour les
versions ayant des instances ouvertes. Si seuls un brouillon, une définition désactivée volontairement ou une
définition personnelle nomment le champ, la boîte de dialogue avertit et la suppression est possible.
Si la table ou le champ contient des fichiers (type *Fichier*), la boîte de dialogue indique leur nombre et leur
taille ; ils sont également supprimés, y compris ceux des enregistrements dans la corbeille.

### Importer une table depuis un fichier

**Concepteur de tables → Importer** crée une nouvelle table à partir d’un fichier CSV ou Excel et reprend les
données. Le droit **Concepteur de tables : importer** est nécessaire. L’assistant comporte quatre étapes :

1. **Fichier :** CSV (`.csv`, `.txt`, `.tsv`) ou Excel (`.xlsx`), au plus 20 Mo ou 50 000 lignes de données. Pour
   les fichiers Excel à plusieurs feuilles, choisissez la feuille. SAFT contrôle le fichier ; s’il contient des
   erreurs, l’assistant s’arrête ici et affiche **tous** les problèmes trouvés avec ligne et colonne.
2. **Contrôle :** résumé (lignes, colonnes, pour le CSV séparateur et jeu de caractères) et remarques, p. ex. sur une
   ligne de total supposée.
3. **Colonnes :** pour chaque colonne « Reprendre », nom du champ, libellé et type. Seuls les types compatibles avec
   les données sont proposés (le texte est toujours possible).
4. **Table et menu :** libellé, nom technique de la table et groupe de menu pour l’entrée de la table.

**Une liste importable** a les titres de colonnes en ligne 1 et en dessous uniquement des lignes de données :

| Permis | Entraîne l’abandon |
|---|---|
| titres avec espaces et caractères spéciaux (« N° client », « Rue ») | colonne sans titre, titres en double |
| cellules vides | titre ou ligne vide au-dessus de la liste, lignes vides au milieu de la liste |
| lignes vides à la fin | valeurs dans des colonnes sans titre, lignes CSV avec un nombre de colonnes différent |
| formules (le résultat enregistré compte) | cellules fusionnées, cellules d’erreur comme `#DIV/0!` |

**Les noms de champs** sont dérivés des titres : « Straße & Nr. » → `strasse_nr`, « 2024 » → `f_2024`. Le titre
lui-même devient le libellé. Les noms système et les mots réservés (« ID », « Order ») reçoivent la terminaison
`_import`. Si deux titres donnent le même nom (« Kunden Nr » et « Kunden-Nr. »), le contrôle nomme les deux colonnes.

**Les types** ne sont reconnus par SAFT que si **toutes** les valeurs d’une colonne correspondent :

| Valeurs | Type |
|---|---|
| nombres entiers | nombre entier |
| nombres avec décimales (`1.234,50` ou `1,234.50`) | nombre décimal |
| `JJ.MM.AAAA` ou `AAAA-MM-JJ`, avec heure en option | date ou date et heure |
| ja/nein, true/false, wahr/falsch | oui/non |
| nombres avec zéro initial (NPA `01067`) | texte – le zéro est conservé |
| tout le reste | texte ; au-delà de 255 caractères ou sur plusieurs lignes : texte long |

Pour le CSV, le séparateur décide si `1.234` est lu comme 1234 ou 1,234 (point-virgule : format allemand, virgule :
format anglais) ; l’aperçu des colonnes indique le format retenu. SAFT ne devine pas les clés : chaque table reçoit
comme toujours son propre numéro d’enregistrement ; une colonne « ID » du fichier est reprise comme champ normal
`id_import`.

L’import se fait entièrement ou pas du tout : si une valeur ne convient pas, rien n’est créé, et le message nomme la
cellule. Le **journal des modifications** contient une entrée « importé » avec le fichier, le nombre de lignes et de
colonnes, et non une entrée par enregistrement. Au plus dix colonnes sont créées triables ; vous activez les autres
dans le Concepteur de tables.

**Mauvais import ?** Ouvrez la table dans le Concepteur de tables, désactivez « Actif » et sauvegardez, puis
confirmez « Supprimer définitivement » avec le nom de la table (voir [Supprimer définitivement une table ou un
champ](#supprimer-définitivement-une-table-ou-un-champ)). Le fichier peut ensuite être réimporté.

## 5. Authentification

**Administration → Utilisateurs et accès → Authentification**

| Réglage | Signification |
|---|---|
| **Mode de connexion** | **Local** (mot de passe seul), **Authentification unique (SSO)** (fournisseur d’identité seul) ou **Hybride** (les deux) |
| **Connexion d’urgence pour les super-administrateurs** | Permet aux super-admins, en mode SSO, de se connecter par mot de passe via `…/admin/login?local=1` – au cas où le fournisseur d’identité serait en panne |
| **Proposer « Mot de passe oublié »** | e-mail pour réinitialiser le mot de passe (uniquement en mode Local ou Hybride ; nécessite un envoi d’e-mails configuré) |
| **Rôle par défaut des nouveaux utilisateurs** | présélectionné à la création et attribué aux utilisateurs SSO créés automatiquement |
| **Authentification à deux facteurs** | **Facultative**, **Obligatoire pour l’administration** (par défaut) ou **Obligatoire pour tous**. Est considéré comme administration : super-admin ou tout droit sur les utilisateurs, rôles, menus, fournisseurs d’identité, paramètres, concepteur de tables, connexions aux bases de données, connecteur de tables, liaisons de tables, tâches planifiées, plugins ou apps. Les personnes concernées sont conduites à la configuration après la connexion. Sont exemptées les connexions par SSO et les comptes sans mot de passe (second facteur chez le fournisseur d’identité) ainsi que *Vue en tant que rôle*. |
| **Déconnexion après inactivité** | Section **Session** : déconnecter lorsque personne n’a utilisé l’application pendant cette durée, de 15 minutes à 24 heures ou **Jamais** ; par défaut **4 heures**. S’applique à tous les modes de connexion, y compris l’authentification unique |
| **Proposer « Se souvenir de moi »** | case à cocher sur la page de connexion ; la connexion survit alors à la fermeture du navigateur. Désactivé, SAFT n’accepte plus non plus les cases cochées auparavant. Par défaut : activé |
| **« Se souvenir de moi » au plus** | durée de validité de la case à partir de la connexion : 1 à 24 heures, par défaut **12 heures** |

**Ce qui compte comme utilisation :** les affichages de page ainsi que les clics, la saisie au clavier, le défilement
et les touchers dans le navigateur. La vérification automatique des notifications (toutes les 30 secondes) et les
autres mises à jour automatiques, p. ex. la progression d’un travail, ne comptent pas : un onglet ouvert que personne
n’utilise ne maintient donc pas la session. Cinq minutes avant la limite, une boîte de dialogue avertit avec un compte
à rebours et **Continuer à travailler**. Après la déconnexion, la page de connexion en indique la raison. Dans le
journal d’activité, la déconnexion apparaît avec la méthode **Inactivité** ou **« Se souvenir de moi » expiré**. Avec
l’authentification unique, SAFT ne se déconnecte que lui-même : si la session auprès du fournisseur d’identité existe
encore, un clic sur le bouton de connexion suffit ensuite.

**« Se souvenir de moi »** vaut au plus la durée réglée à partir de la connexion, et même pendant cette durée
seulement tant que la dernière utilisation ne remonte pas plus loin que la limite d’inactivité. Pour l’interaction
avec la durée de vie de la session (`SESSION_LIFETIME`), voir [Administration système, chapitre 4](SYSADMIN_GUIDE.md#4-scheduled-tasks-and-cron).

Protection contre le verrouillage : le mode **Authentification unique** ne peut être enregistré que si au moins un
fournisseur d’identité actif a un **test de connexion réussi**. Pour d’autres issues de secours en exploitation, voir
[Administration système, chapitre 1](SYSADMIN_GUIDE.md#1-operations).

## 6. Fournisseurs d’identité (authentification unique)

**Administration → Utilisateurs et accès → Fournisseurs d’identité**

![Fournisseur d’identité](images/fr/11-identity-provider.png)

**Microsoft Entra ID** et **SAML 2.0** (p. ex. ADFS, Keycloak) sont pris en charge. Plusieurs fournisseurs sont
possibles ; chacun apparaît comme bouton distinct sur la page de connexion. Un guide pas à pas pour Entra ID avec
l’enregistrement de l’application chez Microsoft et la recherche d’erreurs se trouve dans l’administration système,
[annexe D](SSO_ENTRA.md). Les adresses d’un fournisseur SAML doivent commencer par `https://` ; un fournisseur
accessible uniquement en http ne peut pas être intégré.

**Configuration – déroulement :**

1. Créer le fournisseur, choisir le type, attribuer un nom affiché et un identifiant.
2. Saisir chez le fournisseur les **valeurs pour le fournisseur d’identité** affichées (2) – p. ex. URI de
   redirection ou URL ACS et URL des métadonnées SP. Un clic sur une valeur copie l’adresse.
3. Saisir les données du fournisseur :
   - **Entra ID :** ID d’annuaire (tenant), ID d’application (client), secret client. Seul votre propre locataire
     est autorisé (pas `common`/`organizations`).
   - **SAML :** URL des métadonnées IdP *ou* Entity ID, URL SSO et certificat. Pour les requêtes signées, générer
     un certificat SP d’un clic.
4. Sauvegarder et **« Tester la connexion »** (1). Les secrets sont enregistrés chiffrés et ne sont plus jamais
   affichés.
5. Sous *Authentification*, choisir le mode **Hybride** ou **Authentification unique**.

**Attribution des utilisateurs :**

| Réglage | Effet |
|---|---|
| Associer les utilisateurs existants par e-mail | un utilisateur connu est associé à sa première connexion SSO via l’e-mail |
| Créer automatiquement les utilisateurs inconnus | les nouvelles personnes reçoivent un compte (avec le rôle par défaut) |
| Rôle par défaut des nouveaux utilisateurs | attribué uniquement lors de la création automatique et conservé ensuite. Vide = rôle par défaut global du [chapitre 5](#5-authentification) (le champ l’affiche) ; les rôles attribués par correspondance s’y ajoutent |
| Domaines e-mail autorisés | seuls ces domaines peuvent se connecter (vide = tous) |

**Correspondance des rôles :** les rôles peuvent être repris du fournisseur d’identité – pour Entra depuis les
**rôles d’application** (recommandé) ou les **groupes**, pour SAML depuis un attribut. Les correspondances ont la
forme « valeur externe → rôle ». À chaque connexion, les rôles correspondants sont attribués ou retirés ; les autres
rôles restent inchangés. `super-admin` ne peut jamais être attribué ainsi. En option : « N’autoriser la connexion
qu’avec une correspondance applicable ».

**Déconnexion (single logout) :** sur demande, la déconnexion de SAFT déconnecte aussi chez le fournisseur. Pour
Entra, cela concerne tous les services Microsoft du navigateur (Outlook, Teams …) – c’est pourquoi l’option est
désactivée par défaut.

## 7. Paramètres globaux

**Administration → Application → Paramètres globaux**

La page comporte cinq onglets : **Général**, **Langues**, **Assistants IA**, **E-mail** et **Cron web**.
**Sauvegarder les modifications** sous les onglets enregistre tous les onglets ensemble. L’onglet choisi reste ouvert
après l’enregistrement et figure dans l’adresse (p. ex. `…/app-settings?tab=mail`), de sorte qu’un lien ou le
rechargement de la page le rouvre. Si une saisie est erronée, l’onglet contenant l’erreur s’ouvre.

**Général :** nom affiché, logo, jeu de couleurs et délai d’attente des traitements.

| Réglage | Signification |
|---|---|
| **Nom affiché de l’application** | 60 caractères au plus. Apparaît dans l’en-tête, dans l’onglet du navigateur, sur la page de connexion et comme expéditeur des e-mails |
| **Logo** | Affiché à côté du nom dans l’en-tête et sur la page de connexion. PNG, JPG ou WebP, 1 Mo au plus, idéalement carré ; SVG n’est pas admis (peut contenir des scripts). Sans logo propre, SAFT affiche la goutte de jus. Le supprimer rétablit la goutte de jus. La page « À propos de SAFT XT » montre toujours le logo SAFT |
| **Utiliser aussi le logo comme icône dans l’onglet du navigateur** | Désactivé par défaut : l’onglet garde la goutte de jus |
| **Jeu de couleurs** | couleur principale pour tous : **Indigo** (par défaut), **Rouge (HfH)**, **Vert** ou **Gris**. Colore les boutons, les entrées de menu actives, les liens et le marquage de la ligne sélectionnée ; le fond, la police et la mise en page restent. S’applique dès l’enregistrement |
| **Traitements : délai d’attente en heures** | 24 par défaut, de 1 à 720. Une instance d’un [traitement](#17-traitements-automatisation) peut attendre la confirmation de son aperçu ou rester suspendue aussi longtemps ; ensuite, elle expire (voir là). Un traitement peut avoir son propre délai avec `limits.expire_hours`. S’applique aux instances qui se mettent en attente après l’enregistrement |
| **Traitements : avertir aussi la gestion de l’app** | Désactivé par défaut : la personne qui a lancé le traitement est avertie de l’expiration. Activé, qui gère les traitements de l’app l’est aussi. Un traitement planifié pour tous n’a pas de personne qui l’a lancé et avertit toujours la gestion |

![Jeu de couleurs](images/fr/16-color-scheme.png)

Dans la section **Apparence** (1), chaque jeu montre deux exemples : les boutons et le marquage de la ligne
sélectionnée. Tous les jeux de couleurs atteignent WCAG AA (4,5:1) en mode clair et sombre. **Rouge (HfH)** suit la
charte web de la HfH : boutons en #BE1925, ligne sélectionnée marquée dans la couleur de base #E74011 (inadaptée comme
fond de bouton, le texte blanc n’y atteint que 4,1:1). Le contraste élevé est un réglage personnel (voir
[Guide utilisateur, chapitre 3](USER_GUIDE.fr.md#3-interface-et-tableau-de-bord)).

**Langues :** les langues que cette installation propose.

| Réglage | Signification |
|---|---|
| **Langues actives** | Au moins une des langues livrées avec SAFT (Deutsch, English, Français, Italiano). Seules les langues actives apparaissent dans le sélecteur de langue et comme onglets dans les formulaires de libellés. Une langue désactivée en disparaît ; les personnes qui l’avaient choisie voient la langue par défaut jusqu’à sa réactivation – le choix reste enregistré dans le compte. Les traductions existantes sont conservées. Une nouvelle langue livrée avec une version de SAFT est activée ici |
| **Langue par défaut** | S’applique lorsque ni le compte ni le navigateur ne choisissent une langue active ; doit être active. Les libellés y sont obligatoires. Si un texte manque dans une autre langue, il apparaît dans la langue par défaut, sinon dans une langue existante. La valeur initiale provient de `APP_LOCALE` du `.env` à l’installation ; ensuite seul ce réglage compte. Un changement ne modifie aucun texte enregistré |
| **Format des nombres dans les documents** | Nombres et dates longues dans les PDF et DOCX : **Suisse** (1'234.50, en français 1 234,50 ; par défaut) ou **Comme la langue du document** (1 234,50). L’affichage dans les listes et les détails suit toujours le réglage personnel de chaque personne ([Guide utilisateur, chapitre 3](USER_GUIDE.fr.md#3-interface-et-tableau-de-bord)) |

L’onglet **Assistants IA** configure le fournisseur, le modèle et la clé des fonctions IA (voir
[chapitre 13](#13-fonctions-ia)).

**E-mail :** serveur de messagerie pour tous les e-mails de SAFT – « réinitialiser le mot de passe » et
documents par e-mail ([chapitre 16](#16-documents)). Une ligne en haut indique ce qui s’applique (p. ex. « Actif : SMTP
mail.example.ch, port 587 · expéditeur facture@example.ch · défini ici »). Les champs vides reprennent les valeurs du
`.env` ; dès qu’un **serveur SMTP** est saisi ici, il s’applique à la place de `MAIL_MAILER` du `.env`.

| Paramètre | Signification |
|---|---|
| **Serveur SMTP**, **port** | voir chez l’hébergeur ou le fournisseur de messagerie ; port en général 587 (STARTTLS) ou 465 (SSL/TLS) |
| **Chiffrement** | Automatique (STARTTLS si proposé), STARTTLS (obligatoire), SSL/TLS ou aucun |
| **Utilisateur**, **mot de passe** | connexion au serveur. Le mot de passe est enregistré chiffré et jamais réaffiché ; laisser vide pour le conserver, « Supprimer le mot de passe enregistré » le retire. Le journal des modifications le montre masqué |
| **Adresse d’expéditeur** | doit convenir au serveur : de nombreux fournisseurs (p. ex. GMX, Gmail, Microsoft 365) n’autorisent que l’adresse du compte ou les alias qui y sont configurés ; avec un domaine propre, SPF/DKIM doivent être corrects, sinon les e-mails finissent en spam |
| **Nom d’expéditeur** | vide : nom d’affichage de l’application. Les documents portent le nom de l’entreprise du papier à lettres |

**Vérifier la connexion** se connecte avec les valeurs du formulaire (même non enregistrées), vérifie chiffrement,
connexion et adresse d’expéditeur puis interrompt – rien n’est envoyé. Le message indique la cause : serveur
injoignable, chiffrement échoué, connexion refusée ou adresse d’expéditeur refusée, avec la réponse du serveur.

**Cron web :** tâches planifiées sans service cron sur le serveur – jeton, adresse, budget de temps et dernier appel
(voir [chapitre 12](#12-tâches-planifiées)).

## 8. Journal des modifications

**Administration → Exploitation → Journal des modifications**

Chaque modification dans l’application est consignée : qui, quand, quoi, avec **avant/après**. Cela comprend les
enregistrements, les utilisateurs, les rôles et les droits, les menus, les structures de tables, les paramètres ainsi
que les connexions, les déconnexions et les tentatives de connexion échouées. Les secrets (mots de passe, clés) ne
sont jamais consignés. Le journal grandit jusqu’à ce que la tâche système **Raccourcir le journal des modifications**
(chapitre 12) soit activée ; elle est désactivée à la livraison, et le tableau de bord signale les entrées plus anciennes que
le délai configuré.

- **Filtres :** utilisateur, événement, type d’objet, période. Les événements sont : créé, modifié, supprimé,
  restauré, connexion, échec de connexion, déconnexion, exporté, document généré (avec modèle, nom de fichier et
  valeur de contrôle SHA-256) et document envoyé (en plus avec destinataire, objet et copie).
- **Exports :** sont consignés la table, le format, le nombre de lignes, le filtre et la recherche, pour
  « Exporter la sélection » en plus « sélection », jamais les
  données exportées.
- **Utilisateurs :** « Système » n’apparaît que là où aucun utilisateur n’était réellement impliqué. Les utilisateurs
  supprimés apparaissent avec leur nom et « (supprimé) », ceux supprimés définitivement comme « Utilisateur supprimé
  #12 ».
- **Vue détaillée :** à la largeur d’un formulaire ; pour les modifications, un tableau avec tous les champs modifiés
  (avant → après), pour la création et la suppression les champs de façon compacte en blocs (champ et valeur côte à
  côte). Les valeurs longues passent à la ligne. Les libellés en plusieurs langues apparaissent avec toutes les
  langues, p. ex. `{"de":"Kunden","en":"Customers"}`.
- **Enregistrements lisibles :** pour les enregistrements des tables de données, la liste, la vue détaillée et les
  widgets du tableau de bord affichent les libellés des champs et les valeurs comme dans l’application (« Branche :
  Piano → Batterie », « Jour : jeudi ») ; les enregistrements liés avec leur nom actuel, les supprimés avec
  « (supprimé) ». En dessous, la vue détaillée contient, repliée, la section **Valeurs techniques** avec les noms de
  colonnes et les valeurs telles qu’enregistrées – pour le dépannage. Le journal lui-même reste technique. Les entrées
  d’une modification groupée portent la mention « (modification groupée) », les annulations d’une seule modification
  depuis l’historique « (annulation) » ; ce sont des modifications ordinaires avec tous les contrôles, qui demandent le
  droit *Modifier*.
- **Les heures** apparaissent dans le fuseau horaire de l’application (voir [Administration système, chapitre 1](SYSADMIN_GUIDE.md#1-operations)).
- Dans le widget **« Mes dernières modifications »**, un clic sur une entrée mène directement à l’enregistrement
  modifié – pour les tables du Concepteur de tables dans la vue des données avec l’enregistrement sélectionné.
- Le journal ne peut être ni modifié ni supprimé – pas même par les super-admins.
- **Tout ou rien :** si l’enregistrement ou la suppression d’un enregistrement échoue (règle violée, refus par un
  plugin, erreur technique), toute la modification est annulée – y compris les totaux dans les enregistrements maîtres,
  les fichiers et l’entrée du journal. Ce qui figure dans le journal a bien été enregistré.

## 9. Connexions aux bases de données

**Administration → Base de données → Connexions aux bases de données**

Vous configurez ici des connexions à des bases de données externes, p. ex. à un ERP ou à un système de recherche. Le
**Connecteur de tables** (voir [chapitre 10](#10-connecteur-de-tables)) lie des tables de ces bases de données de
sorte qu’elles puissent être lues comme les tables du Concepteur de tables. Sont pris en charge **PostgreSQL**,
**MySQL** (à partir de 8.0.16), **MariaDB** (à partir de 10.11) et **Microsoft SQL Server** (à partir de 2019, y
compris Express), indépendamment de la base de données qu’utilise SAFT. Pour SQL Server, le serveur de SAFT a besoin
de l’extension PHP `pdo_sqlsrv` et du Microsoft ODBC Driver 18 ; s’ils manquent, le type est bloqué dans la sélection.

![Connexion à une base de données](images/fr/12-database-connection.png)

| Réglage | Signification |
|---|---|
| **Nom** | La connexion est ensuite proposée sous ce nom dans le Connecteur de tables. |
| **Type de base de données, serveur, port, base de données** | Où se trouve la base de données, p. ex. `db.example.com`, port 5432. |
| **Schéma par défaut** (2) | Le schéma contenant les tables souhaitées ; vide signifie `public` pour PostgreSQL, `dbo` pour SQL Server, et pour MySQL et MariaDB la base de données de la connexion (les schémas s’y appellent bases de données). Après un test réussi, les schémas existants sont proposés. |
| **Utilisateur, mot de passe** | Connexion à la base de données. Le mot de passe est enregistré chiffré et n’est plus jamais affiché ; un champ vide le conserve. |
| **Chiffrement TLS** | `prefer` chiffre si le serveur le propose ; `verify-full` vérifie en plus le certificat et le nom d’hôte. MySQL, MariaDB et SQL Server : `require` (par défaut) chiffre sans vérification du certificat (p. ex. pour un certificat auto-signé), `verify-full` vérifie le certificat, `disable` se connecte sans chiffrement. |
| **Délais** | Pour l’établissement de la connexion (5 secondes par défaut) et par requête (30 secondes par défaut). Ainsi, une base lente ou injoignable ne bloque aucune page. |
| **Lecture seule** | Par défaut pour les nouvelles connexions. La base de données refuse alors elle-même toute modification via cette connexion. Désactiver pour modifier des données. SQL Server ne peut pas l’imposer par connexion ; SAFT y bloque toute écriture – un utilisateur en lecture seule est en outre recommandé (rôle `db_datareader`). |
| **Actif** | Les connexions inactives ne sont pas proposées dans le Connecteur de tables. |

**Configurer :**

1. Choisir **Créer** et saisir les données. Après l’enregistrement, la modification s’ouvre.
2. **« Tester la connexion »** (1) enregistre les données affichées et les vérifie. En cas de succès, le message
   indique la version du serveur, le nombre de tables et de vues dans le schéma par défaut et tous les schémas
   existants.
3. Si le test échoue, le message en donne la raison, p. ex. « Connexion refusée », « Le serveur … n’est pas
   joignable » ou « Le schéma … n’existe pas dans cette base de données ».

Si vous modifiez ensuite le serveur, la base de données, l’utilisateur, le mot de passe, le schéma ou le TLS, la
connexion est de nouveau considérée comme « Pas encore testé ». Chaque modification figure dans l’historique ; pour le
mot de passe, seulement le fait qu’il a été modifié.

> **Sécurité :** créez pour SAFT un utilisateur de base de données propre, qui ne peut voir – et si nécessaire
> modifier – que les schémas et tables nécessaires. Personne ne reçoit automatiquement les droits « Connexions aux
> bases de données : afficher/créer/modifier/supprimer » ; qui peut créer des connexions peut s’adresser à n’importe
> quel serveur.

**Supprimer :** si aucune table n’est liée via la connexion, la question habituelle avec **Oui** ou **Non** suffit. Sinon, la boîte de
dialogue **« Supprimer la connexion »** affiche toutes les tables concernées (nom dans SAFT, libellé, table externe,
type) et demande ce qu’elles deviennent :

- **Conserver les tables liées (sans connexion, inactives)** – par défaut ; droit « Connecteur de tables : modifier ».
  Tables, colonnes, droits, entrées de menu et liaisons restent ; les tables sont inactives et marquées « Connexion
  manquante » dans le Connecteur de tables. Plus tard, les attribuer à une (nouvelle) connexion avec « Attribuer une
  connexion … ».
- **Supprimer aussi les tables liées** – droit « Connecteur de tables : supprimer », confirmation avec le nom de la
  connexion. Comme avec « Supprimer la connexion » dans le Connecteur de tables : réglages, droits, entrées de menu et
  liaisons d’autres tables vers elles sont retirés.

La base de données externe reste inchangée dans les deux cas.

**Liaison groupée :** lors de la modification d’une connexion, il y a deux onglets : **Connexion** avec les réglages
habituels et **Liaison groupée** pour lier de nombreuses tables en une fois. Le deuxième onglet n’affiche sa table
qu’après un test de connexion réussi ; avant, un avertissement y figure.

1. Choisir le schéma (filtre « Schéma », présélectionné avec le schéma par défaut). La liste montre toutes les tables
   et vues avec leur type, leur clé, le nom proposé dans SAFT et – si elles sont déjà liées – le nom existant. Les
   tables déjà liées ne peuvent pas être choisies une seconde fois.
2. Cocher les tables souhaitées (ou « Tout sélectionner ») et cliquer sur **« Lier la sélection … »**.
3. Dans la boîte de dialogue, les réglages valent pour toutes les tables choisies : **préfixe** pour les noms
   techniques (p. ex. `erp_`), **Actif**, **Autoriser l’export**, **Autoriser création/modification/suppression**,
   **Entrée de menu sous** un groupe (ou pas d’entrée de menu) et en option des **rôles** qui reçoivent le droit
   d’affichage et les droits activés (visible uniquement avec le droit de modifier les rôles). **« Configurer
   maître-détail à partir des clés étrangères »** (activé par défaut) inscrit pour chaque table nouvellement liée les
   tables de la même connexion qui y font référence comme détails – p. ex. sous un emplacement ses stocks et ses
   mouvements (voir [Guide utilisateur 4.3](USER_GUIDE.fr.md#43-tables-liées--la-vue-maître-détail)). Au plus 5 par
   table : si davantage de tables y font référence (typique des tables de référence comme « Pays »), rien n’y est
   configuré et le résultat les nomme. Les tables ayant déjà des détails choisis restent inchangées.
4. Une barre de progression montre l’avancement ; les tables sont liées par portions. Ensuite, le **résultat**
   indique pour chaque table : liée, lecture seule (avec la raison), ignorée (p. ex. nom déjà utilisé) ou erreur.

Pour chaque table, il en va comme pour la liaison d’une table individuelle : clé, types de colonnes, règles de la base
de données et listes de valeurs sont repris. Les **liaisons** via des clés étrangères sont déterminées une seule fois
à la fin pour toutes les tables de la connexion, donc aussi entre les tables nouvellement liées. Le **nom dans SAFT**
est dérivé du nom de la table : préfixe, minuscules, CamelCase et caractères spéciaux deviennent `_` (`tblOrder` →
`tbl_order`) ; le libellé peut ensuite être modifié dans le Connecteur de tables. L’écriture ne vaut que là où elle est
possible : les vues, les tables sans clé unique et les connexions en « Lecture seule » restent en lecture seule. Les
très grandes bases de données se lient avec la commande `php artisan table-connector:connect` (voir
[Administration système, chapitre 1](SYSADMIN_GUIDE.md#1-operations)) ; elle y configure aussi les détails, sauf avec
`--no-details`.

## 10. Connecteur de tables

**Administration → Base de données → Connecteur de tables**

Le Connecteur de tables lie des tables et des vues d’une connexion à une base de données. Elles apparaissent ensuite
comme les tables du Concepteur de tables sous **Données** : avec entrée de menu, droits, liste, recherche, filtres,
tri, « Détails » et export. Les tables liées sont d’abord en **lecture seule** ; la création, la modification et la
suppression peuvent être activées par table (voir *Écriture* ci-dessous). Le Connecteur de tables ne modifie jamais
la structure de la base de données externe.

![Connecter une table](images/fr/13-table-connector-create.png)

**Connecter une table :**

1. Choisir **« Connecter une table »**, puis la **connexion à une base de données**, le **schéma** et la **table ou
   vue** (1). Les vues et les tables sans clé sont signalées dans la liste.
2. En dessous figure ce qui est repris (2) : nombre de colonnes, la clé et les colonnes que SAFT ne peut pas afficher
   (p. ex. données binaires).
3. Le **nom affiché** et la **description** sont présélectionnés (description tirée du commentaire de la table, s’il
   existe) et modifiables par langue.
4. Le **nom technique** (proposition p. ex. `forschung_projekte`) détermine l’adresse et les droits. Il est
   indépendant du nom dans la base de données externe et ne peut plus être modifié ensuite.
5. Sous **« Entrée de menu sous »**, choisir le groupe du menu (« Données » présélectionné, sous-groupes en retrait)
   ou « Pas d’entrée de menu ». Plus tard, le bouton **« Créer une entrée de menu »** ajoute d’autres entrées.
6. Sauvegarder. La table est immédiatement utilisable dans le menu ; les droits **Afficher** et **Exporter**
   apparaissent dans les rôles.

![Colonnes d’une table liée](images/fr/14-table-connector-columns.png)

**Colonnes** (1) : le type et le type d’origine proviennent de la base de données et sont fixes. Pour chaque colonne,
on choisit le **libellé** et la **description** (par langue ; texte d’aide dans le formulaire, voir Concepteur de tables), **Dans la table** (liste), **Consultable par la recherche** et **Visible** (les
colonnes masquées n’apparaissent nulle part, ni dans les détails ni dans l’export) ; l’ordre peut être modifié. Sont
signalées la **clé** et les colonnes **générées** (2), que la base de données remplit elle-même (séquence, identity,
colonne calculée).

| Type de colonne dans la base de données | Représentation dans SAFT |
|---|---|
| texte (`varchar`, `char`, `text`, pour SQL Server aussi `nvarchar`, `nchar`, `ntext`) | texte |
| nombre entier, `numeric(p,s)` (pour SQL Server aussi `money`) | nombre ou nombre décimal |
| `boolean` (SQL Server `bit`), `date`, `timestamp` (SQL Server `datetime2`) | oui/non, date, date et heure |
| `uuid`, `json`, `time`, `interval` et similaires (SQL Server `datetimeoffset`, `float`, `xml` ; MariaDB `inet4`/`inet6`) | uniquement comme texte ; d’abord absent de la liste, mais affichable |
| données binaires, tableaux, géométrie (pour SQL Server aussi `rowversion`, `hierarchyid`) | non proposés |

**Clé :** grâce à la clé, SAFT trouve un enregistrement précis. Elle est reprise de la clé primaire et peut se
composer de plusieurs colonnes, p. ex. `publikation_id` et `person_id` dans une table d’association pour des relations
n:m. Avec une clé, les détails et la modification sont disponibles ; avec une seule colonne de clé, aussi la sélection
d’une ligne (maître-détail) et les liaisons vers la table. Sous **Clé**, vous pouvez choisir vous-même une ou
plusieurs colonnes, p. ex. pour les vues. Sans clé, il n’y a que la liste et l’export.

**Liaisons :** une colonne comme `projektleiter_id` peut pointer vers une autre table liée **de la même connexion à
une base de données**. Au lieu du nombre, un champ de l’enregistrement lié apparaît alors dans les listes et les
détails, p. ex. le nom ; un clic dessus ouvre l’aperçu (voir [Guide utilisateur 4.5](USER_GUIDE.fr.md#45-jeter-un-coup-dœil-à-un-enregistrement-lié-aperçu)).

- **Automatiquement :** les clés étrangères de la base de données sont reprises comme liaisons dès que les deux
  tables sont liées – dans n’importe quel ordre. Un champ descriptif est proposé comme champ affiché (nom, titre,
  désignation …).
- **À la main :** dans les colonnes, via *Modifier*, dans la zone **Liaison**, choisir la table cible, un ou
  plusieurs **champs affichés** et, s’il y en a plusieurs, le **séparateur** (comme dans le Concepteur de tables,
  voir [chapitre 4](#4-concepteur-de-tables)), ou « Aucune liaison ». Une liaison retirée à la main n’est pas
  redéfinie automatiquement. Possible pour les colonnes de type nombre entier ou texte, y compris UUID.
- Si la liaison d’une table cible est supprimée, les colonnes qui y faisaient référence affichent de nouveau leur
  valeur.

**Détails (maître-détail) :** comme dans le Concepteur de tables, vous choisissez dans la modification de la table
liée quelles tables liées apparaissent sous un enregistrement sélectionné (voir
[Guide utilisateur 4.3](USER_GUIDE.fr.md#43-tables-liées--la-vue-maître-détail)), p. ex. sous un projet ses
publications et en dessous leurs attributions d’auteurs. Cela fonctionne aussi avec des clés UUID ; les tables sans
clé unique (p. ex. tables d’association) apparaissent comme table de détail avec Détails et Modifier, mais leurs
lignes ne sont pas sélectionnables plus loin. Il n’existe pas de liaisons entre tables du Concepteur et tables liées.

**Si la base de données externe est injoignable** ou la connexion inactive, la vue des données affiche « Données non
disponibles » au lieu de la liste.

![Activer l’écriture](images/fr/15-table-connector-writing.png)

**Écriture :** dans la section **Écriture** (1) de la table liée, vous activez **Créer, Modifier** et **Supprimer**
séparément. C’est possible uniquement si la connexion n’est pas en « Lecture seule », si la table est une vraie table
(pas une vue) et si la base de données garantit l’unicité de sa clé (clé primaire ou index unique exactement sur ces
colonnes). Une clé choisie à la main sans cette garantie suffit pour la lecture, pas pour l’écriture. Le rôle a en
outre besoin des droits sur les données.

- **Tables d’association (n:m) :** sous une publication, « Nouvel enregistrement » crée une attribution ; la
  publication est présélectionnée, vous choisissez la personne. Les colonnes de clé que la base de données ne remplit
  pas elle-même sont toujours saisissables à la création, même si elles sont en « Lecture seule ». Les colonnes de
  clé sont ensuite fixes : pour une autre personne, supprimer l’attribution et la recréer. La modification ne change
  que les autres colonnes (p. ex. l’ordre). Les colonnes de liaison en UUID sont modifiables via la sélection.
- **Formulaire :** il contient les colonnes modifiables. Les colonnes que la base de données remplit (séquence,
  identity, calculée), les affichages purement textuels (uuid, json … ; sauf les liaisons) et les colonnes en
  **« Lecture seule »** manquent ; vous définissez « Lecture seule » par colonne, p. ex. lorsqu’un trigger écrit la
  valeur, de même que **« Afficher dans le formulaire »**.
- **Clé :** si la base de données attribue elle-même la clé, SAFT la relit après l’enregistrement. Une clé naturelle
  (p. ex. un code pays) se saisit à la création ; elle est ensuite fixe.
- **Les contrôles** proviennent du schéma de la base de données : obligatoire (`NOT NULL` sans valeur par défaut),
  longueur, chiffres, valeurs uniques et liaisons valides. Si une colonne avec valeur par défaut reste vide, la base de
  données applique sa valeur par défaut. Les règles comme les conditions CHECK, les triggers et les clés étrangères
  sont contrôlées par la base de données ; les violations apparaissent sous forme de message, p. ex. « Une valeur
  enfreint une règle de la base de données. »
- **La suppression est définitive** – il n’y a pas de restauration ; la confirmation le dit expressément. Si des
  tables liées font encore référence à l’enregistrement, SAFT bloque la suppression en donnant la raison.
- **Le journal des modifications et l’historique** consignent chaque modification faite via SAFT. SAFT ne voit pas
  les modifications d’autres programmes dans la base de données externe.
- Si deux personnes modifient le même enregistrement en même temps, la dernière modification enregistrée l’emporte.

**Si la table externe change** (p. ex. une colonne ajoutée, supprimée ou modifiée), SAFT le remarque : la liste des
tables liées indique sous **« Synchro »** le nombre d’écarts (« à jour » s’il n’y en a pas), la table liée l’avertissement
**« La table externe a changé »** avec la liste des écarts. **« Relire »** affiche de nouveau les écarts et les
reprend après **« Reprendre »** :

- **Les nouvelles colonnes** sont créées visibles et marquées **« nouvelle »** dans la liste des colonnes ; la marque
  disparaît dès que vous modifiez la colonne.
- **Les colonnes manquantes** sont masquées et marquées **« manquante »**, mais pas supprimées : si la colonne revient,
  le libellé et les réglages sont conservés. **« Supprimer définitivement »** ne supprime que le réglage dans SAFT.
  Les liaisons qui utilisent une colonne manquante comme champ affiché sont adaptées.
- **Les colonnes modifiées** (type, longueur, obligatoire, valeur par défaut, unique, générée) sont mises à jour ; une
  liaison qui ne convient plus au nouveau type est supprimée. Si la clé primaire change, elle est reprise ; si la base
  de données ne garantit plus l’unicité de la clé, l’écriture est bloquée. Les nouvelles clés étrangères deviennent des
  liaisons comme lors de la connexion.
- Une **colonne renommée** apparaît comme manquante et nouvelle ; veuillez redéfinir le libellé de la nouvelle colonne.
- **Si la table elle-même manque**, rien n’est modifié.

Jusqu’à la reprise, la vue des données affiche pour les colonnes manquantes « La table externe … a changé. Veuillez la
relire dans le Connecteur de tables. » au lieu d’une erreur de base de données. `php artisan table-connector:verify`
contrôle toutes les tables liées (code de sortie 1 en cas d’écarts, p. ex. pour la surveillance) ; avec `--apply`, il
reprend les écarts comme « Relire ».

**Règles de la base de données (règles CHECK) :** SAFT lit les règles CHECK de la table externe lors de la connexion et
de la relecture. La section **Règles de la base de données** de la table liée les liste, chacune avec **contrôlée dans
SAFT** ou **base seulement** :

| Règle dans la base de données | Dans SAFT | Exemple |
|---|---|---|
| colonne limitée à une liste de valeurs (`IN (…)`) | sélection au lieu de texte libre, aussi comme filtre de la liste ; la liste des colonnes affiche « Liste de valeurs (n) », les valeurs en info-bulle | statut : planifié, en cours … |
| colonne comparée à un nombre fixe (`>=`, `<=`, `BETWEEN`) | min./max. du champ | année 1900–2100, budget ≥ 0 |
| deux colonnes comparées, aussi avec « est vide ou » | contrôle au champ, p. ex. « ne doit pas être antérieur à « Début » » | fin ≥ début |
| tout le reste (motifs, fonctions, conditions imbriquées) | seule la base de données contrôle à l’enregistrement | le site web doit commencer par http(s):// |

Comme dans la base de données, les valeurs vides ne sont pas contrôlées. Si une règle que seule la base de données
contrôle est violée, le message nomme le champ et la règle, p. ex. « Une valeur dans « Site web » enfreint la règle de
la base de données « organisationen_webseite_check » ». Les règles modifiées ou supprimées apparaissent sous
« Synchro » comme écarts et sont reprises avec « Relire ». Les tables liées avant cette version affichent une fois
leurs règles comme écart ; « Relire » ou `php artisan table-connector:verify --apply` les reprend. Les règles sont
traduites pour PostgreSQL, MySQL, MariaDB et SQL Server. Pour MySQL et MariaDB, les valeurs d’une colonne `enum`
s’ajoutent comme liste de valeurs ; elles apparaissent comme règle « <colonne> (enum) ». Les colonnes JSON de MariaDB
(en interne du texte avec la règle `json_valid`) apparaissent comme JSON ; cette règle n’est pas listée à part.
SQL Server compare les textes généralement sans distinguer majuscules et minuscules (comme MySQL) ; cela vaut alors
aussi pour les valeurs uniques.

### États des données pour les rapports

L’onglet **États des données** d’une table liée gère les copies (instantanés) avec lesquelles calculent les
[rapports](USER_GUIDE.fr.md#49-rapports) :

- **Actualiser maintenant** lit entièrement la table externe et crée un nouvel état – comme [travail](#travaux) par
  blocs. Les petites tables sont terminées tout de suite ; pour les grandes, une remarque avec lien vers le travail
  s’affiche, l’état figure comme **en cours** dans la liste (cliquable : progression, annuler) et devient complet quand
  le travail se termine ; la liste se met à jour entre-temps. Tant qu’un état est en cours, un second « Actualiser
  maintenant » est refusé (« en cours d’actualisation »). Si le travail échoue ou est annulé (connexion perdue, table
  trop grande – limite `REPORTS_SNAPSHOT_MAX_ROWS`, 1 000 000 lignes par défaut, `0` = sans limite), SAFT rejette
  l’état à moitié copié et l’état précédent reste valable ; l’échec figure avec son message dans la liste jusqu’à ce que
  l’état suivant réussisse.
- **Conservation :** combien d’états sont conservés (5 par défaut) et facultativement pendant combien de jours au
  plus. L’état le plus récent est toujours conservé. Le délai en jours est en outre appliqué par la tâche système
  quotidienne « Nettoyer les états des données ».
- **Planning :** au-dessus de l’onglet figure quelles [tâches planifiées](#12-tâches-planifiées) actualisent la
  table – pour elle seule ou pour toute sa connexion –, avec la prochaine échéance et un lien. **Planifier** crée une
  tâche présélectionnée (droit « Tâches planifiées : créer »). Les états créés automatiquement affichent sous
  « Déclenché par » **automatique**. Avec un planning, l’éditeur de rapports ne demande confirmation que lorsqu’un état
  a plus de deux intervalles.
- **Supprimer** retire un état, **Supprimer tous les états** tous ; les rapports qui s’en servent ne fonctionnent alors
  de nouveau qu’après la prochaine actualisation.

Un état ne change jamais : les modifications et suppressions dans la source ne s’appliquent qu’avec l’état suivant.
Les nouvelles colonnes s’ajoutent à l’état suivant (après une « Relire »). L’actualisation et la suppression figurent
dans le journal des modifications de la table. L’onglet est utilisable par les rôles ayant « Connecteur de tables :
modifier ». Toute personne ayant le droit de lecture sur la table peut en outre créer un état en la choisissant dans
l’éditeur de rapports ; la suppression et la conservation restent réservées au Connecteur de tables.

**« Supprimer la connexion »** retire la table de SAFT – réglages, droits, entrées de menu et états des données. Les
données de la base de données externe restent inchangées.

**Sans connexion :** une table connectée peut exister sans connexion de base de données – après la suppression de sa
connexion avec « Conserver les tables liées » ou issue d’une app installée dont la connexion n’existe pas ici (voir
[chapitre 15](#15-apps-applications-métier)). La liste affiche alors **« Connexion manquante »** ; la table est
inactive. **« Attribuer une connexion … »** (dans la liste et en modification ; droit « Connecteur de tables :
modifier ») choisit une connexion active et compare les colonnes avec la table externe comme « Relire ». Vérifiez
ensuite les colonnes et activez la table. Si la comparaison échoue (table introuvable, connexion injoignable), elle
reste sans connexion.

> **Droits :** seuls les rôles ayant « Connecteur de tables : afficher/créer/modifier/supprimer » utilisent le
> Connecteur de tables, indépendamment du Concepteur de tables. Les droits sur les données de chaque table déterminent
> qui peut voir les données.

## 11. Liaisons de tables

**Administration › Base de données › Liaisons de tables** relie des tables **sans clé étrangère** – aussi là où il ne peut pas y avoir
de champ de liaison : une table SAFT avec une table liée, deux tables liées de connexions différentes ou deux tables
SAFT dont la relation ne réside que dans un numéro (p. ex. après un import). Utilisables dans les **rapports** et
comme **détails dans la vue maître-détail**. Rien n’est créé dans les bases de données sources : les rapports
calculent dans la base de données de SAFT, les tables liées via leur [état des données](#états-des-données-pour-les-rapports) ;
la vue maître-détail lit en direct.

Une liaison pointe, comme un champ de liaison, de **plusieurs vers un** :

| Donnée | Signification |
|---|---|
| Libellé | apparaît dans l’arborescence des champs de l’éditeur de rapports et dans le titre des détails, p. ex. « Personne (Recherche) » (par langue) |
| Source : table, champ | le champ contenant la valeur recherchée – nombre entier, texte ou sélection |
| Cible : table, champ unique | table SAFT : `id` ou un champ « unique » ; table liée : sa clé. C’est la seule façon d’éviter qu’une ligne ne se multiplie. Seuls les champs compatibles avec le champ source sont proposés (nombre entier avec nombre entier, texte avec texte). |
| Correspondances | indique à la création combien de lignes de la source ayant une valeur trouvent une cible, p. ex. « 1 840 sur 1 900 (97 %) » – une valeur basse indique un champ mal choisi. Pour les tables liées, c’est l’état des données qui compte. |

Dans l’éditeur de rapports, les champs de la table cible apparaissent sous le libellé de la liaison, jusqu’à trois
niveaux et mêlés aux liaisons ordinaires (p. ex. « Contacts › Personne (Recherche) › Employeur › Pays »). Le choix de
la table compte la liaison comme connexion ; lors du choix, les états des données manquants sont créés comme
d’habitude. Les valeurs sans correspondance donnent des champs cibles vides. Pour le rapport, la personne a besoin
comme toujours du droit de lecture sur chaque table concernée. Si une liaison est supprimée, chaque rapport qui
l’utilise nomme la liaison manquante ; si la table ou le champ source ou cible est supprimé, la liaison disparaît
avec. Les modifications figurent dans le journal des modifications.

**Comme détails (maître-détail) :** sous « Détails (maître-détail) » de la **table cible** (Concepteur de tables ou
Connecteur de tables), les liaisons de tables sont proposées, p. ex. « Contacts (via la liaison de tables « Personne
(Recherche) ») ». Si l’on choisit alors un enregistrement de la table cible, toutes les lignes de la table source ayant
la même valeur apparaissent en dessous – en direct, aussi entre une table SAFT et une table liée ou entre deux
connexions. **Nouvel enregistrement** dans cette table de détail présélectionne le champ source avec la valeur.
Contrairement aux champs de liaison, une liaison de tables ne protège **pas** l’enregistrement cible **contre la
suppression** (il n’y a pas de clé étrangère). Pour les grandes tables liées, le champ source devrait avoir un index
dans la base de données source. Dans le [modèle de données](#3-menus), les liaisons de tables apparaissent avec « ⇄ »
devant le libellé.

> **Droits :** « Liaisons de tables : afficher/créer/modifier/supprimer ».

## 12. Tâches planifiées

**Administration › Exploitation › Tâches planifiées** liste ce que SAFT exécute lui-même selon un planning. Chaque tâche a un
**type**, ses **paramètres** et un **planning** :

| Type | Paramètres | Effet |
|---|---|---|
| Actualiser l’état des données | table liée | nouvel [état des données](#états-des-données-pour-les-rapports) de cette table |
| Actualiser les états d’une connexion | connexion à une base de données ; « Uniquement les tables qui ont déjà un état » (activé par défaut) | nouveaux états de toutes les tables liées de la connexion (ou de celles déjà utilisées), l’une après l’autre. Si une table échoue, les autres continuent ; l’exécution est alors considérée comme échouée et nomme les tables |
| Nettoyer les états des données (système) | – | applique la conservation de tous les états des données, même sans nouvelle actualisation, et nettoie les états « en cours » dont le travail n’existe plus ; par défaut tous les jours à 03:15 |
| Nettoyer le journal des exécutions (système) | conserver les exécutions (jours, 90 par défaut) | supprime les entrées plus anciennes du journal des exécutions ; par défaut tous les jours à 03:30 |
| Réduire le journal des règles (système) | conserver le journal des règles (jours, 30 par défaut) | supprime les entrées plus anciennes des « Dernières exécutions » des règles ; par défaut tous les jours à 03:35 |
| Raccourcir le journal des modifications (système) | conserver le journal des modifications (jours, 365 par défaut) ; conserver les connexions (jours, 90 par défaut) | supprime définitivement les entrées plus anciennes du journal des modifications (chapitre 8) ; désactivée à la livraison, le tableau de bord signale les entrées plus anciennes ; par défaut tous les jours à 03:45 |
| Nettoyer les exécutions uniques (système) | Conserver les exécutions effectuées (jours, 365 par défaut) ; Conserver celles jamais approuvées (jours, 30 par défaut) | supprime les traitements et processus uniques après leur fin, avec leur journal et leurs fichiers ([chapitre 17](#traitements-de-lassistant), « Conservation ») ; par défaut tous les jours à 03:55 |
| Nettoyer les travaux (système) | conserver les travaux (jours, 30 par défaut) | supprime les fichiers de résultat des [travaux](#travaux) après 24 heures et les travaux terminés après le nombre de jours réglé ; par défaut toutes les heures à la minute 20 |
| Nettoyer les sessions (système) | – | supprime les sessions de connexion expirées (plus anciennes que la durée de session, 120 minutes par défaut) de la base de données ou sous forme de fichiers ; remplace le nettoyage que Laravel fait sinon au passage dans les requêtes. Avec des sessions dans Redis ou Memcached « ignorée », elles y expirent d’elles-mêmes ; par défaut toutes les heures à la minute 40 |
| Annuler les traitements expirés (système) | – | annule les instances de [traitements](#17-traitements-automatisation) qui attendent la confirmation de leur aperçu, ou sont suspendues, depuis plus longtemps que leur délai d’attente ; ligne de protocole « Traitement expiré », notification à la personne qui a lancé le traitement. Le résultat nomme les traitements annulés avec la personne et l’heure de lancement. Sans cron, le prochain lancement du traitement ou l’ouverture de l’instance l’annule ; par défaut toutes les heures à la minute 10 |
| Poursuivre les processus (système) | – | poursuit les [processus](#19-processus-automatisation) dont le délai d’attente est écoulé ; le résultat indique le nombre de processus poursuivis. S’exécute toutes les 5 minutes ; cet intervalle n’existe que pour cette tâche. Sans cron, l’ouverture de la liste des processus, d’un processus ou d’une instance poursuit ceux qui sont échus |
| Nettoyer les conversations d’aide et les sessions de l’assistant (système) | Conserver les conversations (jours, 180 par défaut) | supprime les conversations avec l’[assistant d’aide](#assistant-daide) et les sessions de l’assistant de données qui n’ont plus été poursuivies ni renommées depuis aussi longtemps, avec leurs messages ; tant que la tâche est active, la fenêtre d’aide indique le délai sous la liste ; par défaut chaque jour à 03:50 |
| Sauvegarder la base de données (système) | sauvegarder aussi les fichiers des champs de fichiers (activé par défaut) | sauvegarde comme `php artisan db:backup` vers `storage/backups`, les fichiers des champs de fichiers en ZIP à côté (seulement s’ils se trouvent sur le serveur) ; en cas d’échec, l’exécution en indique la raison et la cloche avertit les super-admins ; par défaut tous les jours à 02:30 |
| Nettoyer les sauvegardes (système) | conserver les sauvegardes (jours, 14 par défaut) ; conserver au moins (3 par défaut) | supprime les sauvegardes plus anciennes dans `storage/backups` (une sauvegarde et son ZIP comptent pour une), les plus récentes restent toujours ; par défaut tous les jours à 02:45 |
| Sauvegarder l’app | app (vide : toutes les apps actives) ; sauvegarder aussi les fichiers (activé par défaut) ; conserver au moins (7 par défaut) ; conserver les sauvegardes (jours, 30 par défaut) | sauvegarde les données de chaque app séparément vers `storage/backups/apps` ([sauvegardes par app](#15-apps-applications-métier)) ; pendant la sauvegarde, l’app est en lecture seule ; si elle est verrouillée ou si un import ou un autre travail d’écriture y est en cours, elle est ignorée et sauvegardée à la prochaine échéance ; par défaut une tâche pour toutes les apps, tous les jours à 02:50, modifiable et supprimable |
| Lancer un processus | Traitement (les traitements pour tous de l’app ; les traitements personnels sont planifiés par leur propriétaire sur le traitement lui-même) | lance le traitement avec les valeurs par défaut de ses paramètres, un traitement pour tous sans personne, avec son approbation ; ignoré si le traitement est désactivé, si une instance est déjà ouverte ou, pour un traitement personnel, si le compte de la propriétaire est désactivé ou supprimé ou s’il lui manque le droit ; appartient à l’app du traitement ([chapitre 17](#17-traitements-automatisation)) |
| Nettoyer les fichiers (système) | – | supprime les fichiers orphelins des champs de fichiers : téléversements de formulaires interrompus, fichiers d’enregistrements qui n’existent plus et fichiers sans entrée – chaque fois seulement après 24 heures ; l’exécution ne fait que signaler les fichiers manquants ; par défaut tous les jours à 03:00 |
| Réinitialiser les données d’app (système) | apps (les apps de démo installées, avec le nom de leur app) ; sauvegarder auparavant (activé par défaut) | supprime les **données** des apps choisies et recharge l’état livré – tables, menus, analyses et droits restent ; les fichiers joints des tables de démo sont supprimés (sauvegardés auparavant). Pour les démos publiques ; livrée désactivée et effective seulement si le serveur l’autorise avec `DEMO_RESET=true` (sinon « ignorée ») ; par défaut tous les jours à 04:00 |

La liste est triée selon le **nom affiché**, dans la langue de la personne (lettres accentuées comme leur lettre de
base) ; l'en-tête de colonne « Nom » permet d'inverser l'ordre (deuxième clic ; le premier trie explicitement par ordre
croissant). Le **champ de recherche** au-dessus de la liste trouve les tâches par leur nom et la description en dessous,
sans tenir compte des majuscules, p. ex. « sauvegarder » ou le nom d'une table.

Les plugins peuvent apporter d’autres types ; ils apparaissent sous **Nouveau** dans « Type ». Le plugin d’exemple
*Tableau des stocks* apporte **Entrepôt : rappel d’inventaire** (signale dans le journal les stocks non comptés depuis
un nombre de jours réglable) et **Entrepôt : signaler le stock minimum** (notification dans la cloche à toutes les
personnes ayant le droit *Tableau des stocks : Afficher la matrice des stocks* lorsque des articles sont sous le stock
minimum). Les tâches d’un plugin désactivé ou en veille sont ignorées.

Plusieurs tâches sont possibles pour la même table ou connexion, p. ex. les jours ouvrables à 06:00 et en plus le
dimanche. Les **tâches système** peuvent être adaptées et désactivées, mais pas supprimées ; si elles manquent,
`php artisan db:seed` les recrée.

**Planning :** toutes les heures (à la minute …), toutes les N heures (2, 3, 4, 6, 8 ou 12, à partir d’une heure –
p. ex. à partir de 06:00 toutes les 4 heures : 06, 10, 14, 18, 22, 02 h), tous les jours, les jours ouvrables (lu–ve)
ou chaque semaine (jour et heure), dans le fuseau horaire de l’application. Lors du changement d’heure, c’est l’heure
de l’horloge qui compte ; une heure qui n’existe pas (02:30 en mars) s’exécute une heure plus tard. Si le serveur était
arrêté, une échéance manquée est rattrapée **une fois**. « Actif » désactivé : la tâche ne s’exécute plus selon le
planning.

**Exécuter maintenant** (liste ou modification) lance immédiatement une tâche, le planning reste. L’onglet
**Exécutions** montre chaque exécution avec l’heure, le déclencheur (planning, à la main, console), le statut, la
durée et le message. Une tâche ne s’exécute jamais deux fois en même temps : si elle tourne encore, la nouvelle
exécution est « ignorée » ; de même lorsque la même table est en cours d’actualisation manuelle.

**Analyser un échec :** en cas d’erreur inattendue, le message ne donne qu’une **référence**, p. ex. « La tâche a
échoué (référence K7Q2M9XA) » – les détails techniques peuvent contenir des chemins, des noms de tables et des valeurs.
Qui a le droit *Tâches planifiées : voir les détails techniques* (les super-admins toujours) les ouvre à l’exécution
avec **Détails** : erreur, message, emplacement dans le programme, causes et déroulement. La même erreur est décrite
plus en détail sous la référence dans le fichier journal sur le serveur (`storage/logs/laravel.log`).

**Journal système :** *Administration › Exploitation › Journal système* (droit *Journal système : afficher* ; les super-admins
toujours) affiche les entrées les plus récentes de ce fichier journal, au plus 500 et, pour les gros fichiers, seulement
leur fin : heure, niveau (erreur, avertissement, info …), message et référence. La recherche (aussi d’une référence) et
le filtre par niveau restreignent l’affichage, **Afficher** ouvre une entrée complète, **Télécharger l’extrait**
enregistre la partie lue. Depuis les détails d’une exécution, **Afficher dans le journal système** y mène directement.
Les entrées peuvent contenir des chemins, du SQL avec des valeurs, des adresses e-mail et IP ; chaque consultation
figure dans le journal des modifications.

**Notification :** si une tâche échoue, **tous les super-admins** reçoivent une notification (cloche, dans leur
langue) – au premier échec et de nouveau lorsqu’elle réussit ensuite pour la première fois ; la colonne « Échecs
consécutifs » compte les échecs répétés entre-temps. Le widget **Tâches planifiées** montre un feu tricolore (tout va
bien, tâches échouées, le planificateur ne tourne pas) et les dernières exécutions.

**Prérequis :** les tâches sont exécutées par le planificateur (scheduler) via une entrée cron sur le serveur ou, si
l’hébergement n’offre pas de cron, via le cron web (voir
[Administration système](SYSADMIN_GUIDE.md#4-scheduled-tasks-and-cron)). Si les deux manquent, « Les tâches
planifiées ne sont pas exécutées actuellement » figure au-dessus de la liste.

**Configurer le cron web :** dans les **paramètres globaux**, onglet **Cron web**, **Générer un jeton** crée un
jeton et active le cron web. Le jeton et l’adresse avec le jeton sont ensuite affichés **une seule fois** pour être
copiés ; après avoir quitté la page, le jeton ne peut plus qu’être renouvelé (l’ancien cesse aussitôt d’être valable)
ou supprimé. Auprès du service externe, saisissez l’adresse et transmettez le jeton dans l’en-tête
`Authorization: Bearer <jeton>` (chez cron-job.org sous « Headers » : clé `Authorization`, valeur `Bearer <jeton>` ;
l’authentification HTTP avec utilisateur et mot de passe reste vide) ou ajoutez-le à l’adresse sous la forme
`?token=…`. Le **budget de temps** et l’**intervalle minimal** restent en général vides. La section indique quel
jeton est valable, quand le cron web a été appelé pour la dernière fois et avec quel résultat (tâches, dont
échouées, travaux, durée) ; l’heure figure aussi au-dessus de la liste des tâches planifiées. Si un jeton est en
plus défini dans le fichier `.env` du serveur, le cron web reste accessible avec celui-ci même s’il est désactivé
ici – la page le signale. Le droit « Paramètres globaux : modifier » est nécessaire.

> **Droits :** « Tâches planifiées : afficher/créer/modifier/supprimer » ; « Exécuter maintenant » avec
> « modifier ». Pour le widget, en plus « Widget du tableau de bord : Tâches planifiées (état) ». Les modifications des
> tâches figurent dans le journal des modifications.

**App :** les tâches liées à une table appartiennent à son [app](#15-apps-applications-métier) ; pour les autres
tâches, vous choisissez l’app. Les tâches système n’appartiennent à aucune app.


### Travaux

SAFT effectue les travaux longs en courtes étapes avec un état intermédiaire enregistré, afin qu’ils n’échouent pas sur
une limite de temps du serveur web. Types : **Exporter** (liste en Excel ou CSV), **Importer des données** (vérifier,
puis importer ; en cas d’erreur ou d’annulation, tout est retiré), **Créer des documents** (action groupée, e-mails après
chaque étape enregistrée), **Prendre un état des données** (Connecteur de tables), **Recalculer les champs calculés**
(après une modification de formule dans le concepteur de tables ou `php artisan computed:recompute`, voir
[Administration système](SYSADMIN_GUIDE.md#4-scheduled-tasks-and-cron)) ainsi que **Appliquer le modèle de
données** (page [Concevoir l’app](#15-apps-applications-métier)). En plus **Sauvegarder l’app** (voir [Apps](#15-apps-applications-métier)). Les plugins peuvent apporter leurs propres types.

**Démarrer et aider brièvement :** une action comme « Exporter » démarre le travail et y participe quelques secondes
dans la requête. S’il est alors terminé – le cas normal pour de petites quantités –, la personne obtient le résultat
comme d’habitude (téléchargement, message). Sinon, SAFT la conduit à la page du travail. Les limites comme 500 000
lignes par export ne protègent plus que contre les erreurs de manipulation, pas contre les limites de temps.

**Administration › Exploitation › Travaux** (droit *Travaux : voir tous*) liste les travaux de toutes les personnes,
l’onglet **Les miens** uniquement les vôtres. Sans ce droit, chacun voit ses propres travaux via **Mes travaux** dans le
menu utilisateur. Colonnes : type avec description, démarré par (*Système* pour les travaux lancés depuis la console),
app, statut (en attente, en cours, terminé, échoué, annulé), progression, démarré, durée et message. Tant que quelque
chose est en cours, la liste se met à jour d’elle-même.

**Déroulement :** tant que la personne qui a démarré le travail garde sa page ouverte, son navigateur le fait avancer.
Si elle ferme la page, le planificateur prend le relais après 30 secondes, et la cloche annonce « terminé » ou
« échoué » à la fin. Avec un worker de file d’attente (`WORK_DRIVER=queue`, voir
[Administration système](SYSADMIN_GUIDE.md#4-scheduled-tasks-and-cron)), celui-ci fait avancer chaque travail dès son
démarrage, et la page ne fait plus qu’afficher (« S’exécute en arrière-plan. »). Les étapes longues et indivisibles
comme une requête IA ne sont exécutées par le navigateur que si la limite de temps de PHP peut être relevée ; sinon, le
planificateur prend le relais. Si une étape est interrompue (p. ex. par la limite de temps du serveur), la suivante reprend à
l’état enregistré ; si la même étape est interrompue trois fois, le travail est considéré comme échoué. En arrière-plan,
un travail s’exécute avec les droits de la personne qui l’a démarré – sous *Afficher en tant que rôle* avec les rôles choisis et la personne choisie – et dans l’app où il a été démarré. Sans planificateur (cron), les travaux ne progressent que page ouverte.

**Annuler :** vos propres travaux toujours, ceux des autres avec le droit *Travaux : annuler ceux des autres*. Un
travail en attente s’arrête immédiatement, un travail en cours après l’étape actuelle. Ce qu’un travail d’écriture a
modifié jusque-là reste : chaque étape est enregistrée entièrement ou pas du tout. Deux types nettoient après une
annulation ou un échec : l’**import de données** supprime tous les enregistrements créés (tout ou rien), l’**état des
données** rejette la copie à moitié faite.

**Résultats :** si un travail produit un fichier, celui-ci est disponible pendant 24 heures sous **Télécharger le
résultat** – pour la personne qui l’a démarré et avec *Travaux : voir tous*. La tâche système **Nettoyer les travaux**
supprime ensuite le fichier et, après 30 jours, le travail lui-même.

**Échec :** comme pour les tâches, le message indique une référence ; **Détails** (droit *Travaux : voir les détails
techniques*) montre l’erreur, l’emplacement et la trace. Le widget **Tâches planifiées** du tableau de bord signale les
travaux sans progression depuis plus de 10 minutes (le planificateur ne tourne généralement pas) et les travaux échoués
au cours des dernières 24 heures. Démarrage, fin, annulation et échec figurent dans le journal des modifications.

---

## 13. Fonctions IA

SAFT a des assistants qui transforment des descriptions formulées avec vos propres mots. Ils ne font que
proposer : le résultat arrive dans l’éditeur ou le formulaire, y est contrôlé et ne prend effet qu’avec
**Sauvegarder** ou **Créer**.

Les assistants pour les rapports, les tables, les modèles de documents et les traitements travaillent dans un **panneau à droite de
l’éditeur**, que le bouton **Assistant** dans l’en-tête de la page ouvre et ferme ; à la création, il est ouvert.
L’éditeur reste utilisable à côté ; sur les écrans étroits, le panneau le recouvre. Il affiche la conversation sous
forme d’historique avec les demandes, les questions et les propositions appliquées. **Oui, faites-le** ou **Répondre**
avec un champ vide confirme une question ; si elle propose des boutons de réponse, un clic est la réponse et un champ
vide la première réponse ; **Annuler** rétablit l’état avant la dernière proposition, **Recommencer**
démarre une nouvelle conversation. Pour un rapport, une table ou un modèle enregistré, la conversation de la personne
est conservée, même après le rechargement ; la tâche système « Nettoyer les conversations d’aide et les sessions de
l’assistant » supprime les anciennes conversations.

| Assistant | Où | Droit | Peut |
|---|---|---|---|
| **Rapports** | éditeur de rapports, bouton **Assistant** (« Décrire le rapport ») | Assistant IA : Rapports | choisir la table de base, les lignes, colonnes, valeurs, filtres, le tri, le nombre de lignes et l’affichage, aussi une frise chronologique avec début, fin, repère et champ de couleur ; dans les listes, les valeurs d’enregistrements enfants en liste dans une colonne (p. ex. toutes les UO par initiative) ; créer des valeurs et colonnes calculées ainsi que des indicateurs à partir des valeurs avec des formules ; filtrer une colonne calculée dans les listes (p. ex. jours de retard supérieurs à 0, échéance de paiement jusqu’à aujourd’hui) ; poser des questions ; modifier une proposition sur demande |
| **Tables** | Concepteur de tables, bouton **Assistant** : « Décrire la table » à la création, « Adapter avec l’IA » pour les tables existantes | Assistant IA : Concepteur de tables | nouvelle table avec app (nommée dans le texte, sinon celle choisie ; si les deux manquent, il demande), groupe de menu de cette app, icône, champs, types (y compris champs de fichiers avec types, taille et nombre), options de sélection, liaisons vers des tables existantes, champs calculés avec formule (dans le même enregistrement, p. ex. `round(quantite * prix, 2)`), règles de champ (minimum/maximum, longueur, e-mail, URL) et libellés dans les quatre langues. Pour les tables existantes sous forme de conversation (questions et remarques apparaissent dans l’historique, un autre souhait affine la proposition, **Appliquer** sur la proposition l’exécute ; une proposition pas encore appliquée reste applicable après le rechargement) : nouveaux champs – aussi calculés avec conditions et sommes sur les tables enfants, p. ex. « nombre de lignes au-delà de 2 pièces » = `sum(lignes.quantite > 2)`, et avec le résultat *Date* ou *Date et heure*, p. ex. « Échéance » = `add_days(date_facture, 30)`, « Première leçon » = `min(lecons.date)` ou « Durée du cours en jours » = `days_between(debut, fin) + 1` (dans l’aperçu « Calculé, Date » ; il ne propose pas `today()` ni `now()` pour les champs calculés, « en retard » relève d’une analyse) ; chaque formule est vérifiée comme à la main avant d’être proposée, y compris sa concordance avec le type de résultat –, une autre icône sur demande, libellés, obligatoire/unique/recherchable/triable, options de sélection supplémentaires, champs affichés des liaisons, définir ou supprimer des règles de champ et nouvelles règles de table (p. ex. « date de livraison pas avant la date de commande »). Une règle sur les deux mêmes champs remplace l’existante ; les règles contradictoires ou jamais remplissables ne sont pas proposées – l’assistant explique pourquoi. Changer de type, renommer, supprimer, modifier ou supprimer des règles existantes et les messages de règles propres restent manuels. L’assistant propose des **descriptions de champs** pour les nouveaux champs dont le libellé ne parle pas de lui-même, et les ajoute ou les modifie sur demande pour les champs existants (« Décris les champs ») – dans la langue dans laquelle vous écrivez ; les autres langues affichent ce texte jusqu’à ce que vous les complétiez à la main |
| **Modèles de documents** | Créer ou modifier un modèle de document, bouton **Assistant** (« Décrire le modèle ») | Assistant IA : Documents (droit d’app) | écrit ou, sur demande, modifie destinataire, contenu (HTML avec espaces réservés), nom de fichier et, si souhaité, l’e-mail, à la création aussi le nom ; n’utilise que les champs de la table de base, de ses liaisons et tables enfants et ne calcule jamais lui-même (les totaux viennent de champs calculés) ; pose des questions. Jamais le papier à lettres (voir [chapitre 16](#16-documents)) |
| **Concevoir l’app** | page **Concevoir l’app** (Apps › « Concevoir une nouvelle app » ou action de ligne « Concevoir ») | Assistant IA : Concepteur d’apps (nouvelle app) ou Assistant IA : concevoir l’app (droit d’app) | élabore le modèle de données d’une nouvelle app table par table ou complète une app existante par des tables et des champs, avec le concept métier de l’app ; vérifie après chaque étape ; la personne crée l’app ou applique les ajouts. Dans les étapes suivantes, rapports, menus, nouveaux rôles (sans membres), copies inactives des modèles fournis et groupes des traitements et processus, et modèles de documents inactifs avec un contenu rédigé par l’assistant de modèles ; à l’étape Données de test, des enregistrements inventés pour des tables vides. Ne voit aucun enregistrement ([chapitre 15](#15-apps-applications-métier)) |
| **Traitements** | créer un traitement, nouveau traitement personnel et modifier un traitement, bouton **Assistant** | Assistant IA : Automatisation (droit d’app) | construit ou modifie tout le traitement dans l’éditeur étape par étape (sélection, étapes par résultat, décisions, aperçu, paramètres), le vérifie après chaque étape et fait un essai sans effet ; la personne l’applique au formulaire et l’y enregistre. Ne voit ni nombres ni valeurs ([chapitre 17](#assistant-pour-les-traitements)) |
| **Règles** | créer une règle et modifier une règle, bouton **Assistant** | Assistant IA : Automatisation (droit d’app) | construit ou modifie une règle à partir de mots (déclencheur, condition, moment, actions), la vérifie après chaque étape et l’explique sur demande ; la personne l’applique au formulaire, l’enregistre et l’approuve. Ne voit aucun enregistrement ([chapitre 18](#assistant-pour-les-règles)) |
| **Processus** | créer un processus et modifier un processus, bouton **Assistant** | Assistant IA : Automatisation (droit d’app) | construit ou modifie un processus à partir de mots (paramètres, déclencheur, attente, tâches pour des personnes, conditions, commandes), le vérifie après chaque étape, l’essaie jusqu’au premier point d’attente et l’explique sur demande ; la personne l’applique au formulaire, l’enregistre et l’approuve. Ne voit aucun enregistrement ([chapitre 19](#assistant-pour-les-processus)) |
| **Formules** | dans chaque éditeur de formules : ligne « Décrivez ce que la formule doit faire » avec **Proposer**, ainsi que **Expliquer la formule** | Assistant IA : Formules (droit d’app) | écrit à partir d’une description une formule pour cet endroit précis (fonctions et notation de l’endroit, p. ex. `[Libellé]` dans les rapports) et explique en mots une formule existante. Seule une formule qui passe la vérification de l’endroit est affichée (un tour de correction) ; sinon la raison ou une question apparaît et la formule reste. Le modèle voit les noms, libellés, types de données et descriptions des champs, les valeurs de sélection uniquement avec « Transmettre les valeurs des champs de sélection », jamais d’enregistrements ni l’exemple. L’IA n’enregistre rien ; une demande compte dans la limite quotidienne et figure dans le journal des modifications |
| **Aide** | bouton **?** dans l’en-tête | Assistant IA : Aide | répond aux questions sur l’utilisation à partir des manuels que la personne peut voir, avec renvois aux sections ; ne propose rien et ne modifie rien |
| **Assistant · Données** | bouton avec une **étoile** dans l’en-tête | Assistant IA : travailler avec les données (droit d’app) | répond aux questions sur les données de l’app actuelle à partir du modèle de données et du menu, vérifie des conditions et des formules, compte des enregistrements et détermine des indicateurs, affiche les nombres sous forme de cartes avec un lien vers la vue de données filtrée, donne des guides avec liens vers les pages ; propose des traitements qui ne modifient quelque chose qu’après l’approbation de la personne ([chapitre 17](#traitements-de-lassistant)) ; seule la personne voit les enregistrements (section *Assistant · Données* ci-dessous) |

### Configuration

1. **Préparer le fournisseur :** pour Anthropic, créer une clé API dans la Claude Console (*API Keys*) ; un
   abonnement Claude (Pro/Max) seul ne suffit pas, l’API est facturée séparément selon la consommation. Sinon Amazon
   Bedrock ou Google Vertex AI (configuration voir [Administration système](SYSADMIN_GUIDE.md#5-ai-functions)).
2. **Administration → Application → Paramètres globaux → onglet Assistants IA :**

   | Réglage | Signification |
   |---|---|
   | **Activer l’assistant IA** | interrupteur principal pour les assistants de rapports, de tables, de modèles de documents, de traitements et de règles, « Concevoir l’app » et l’assistant de données |
   | **Fournisseur, modèle** | Anthropic, Amazon Bedrock ou Google Vertex AI ; ID du modèle, p. ex. `claude-opus-5-5` (pour Bedrock avec le préfixe `anthropic.`). Sans saisie, le fichier `.env` s’applique |
   | **Profondeur de réflexion** | faible, moyenne (par défaut), élevée – plus élevée est plus approfondie, mais plus lente et plus chère |
   | **Clé API** | enregistrée chiffrée et plus jamais affichée ; la laisser vide la conserve, « Supprimer la clé enregistrée » la retire. Elle apparaît masquée dans le journal des modifications |
   | **Région de traitement** | facultatif (Anthropic), p. ex. `us` ; vide = valeur par défaut de l’espace de travail |
   | **Demandes par personne et par jour** | valeur standard pour tous (50 par défaut) |
   | **Transmettre les valeurs des champs de sélection** | améliore des filtres comme « seulement les clients réguliers », mais transmet les entrées des listes de sélection au fournisseur |
   | **Activer l’assistant d’aide** | interrupteur propre à l’assistant d’aide, indépendant de l’interrupteur principal ci-dessus |
   | **L’assistant d’aide connaît le modèle de données** | transmet en plus les tables et champs que la personne peut voir (pour des questions comme « Où saisir les fournisseurs ? ») ; désactivé par défaut |
   | **Seuil pour les petits nombres** (zone *Assistant · Données*) | pour les tables de données personnelles, le modèle IA ne voit les nombres de 1 jusqu’à cette valeur exclue que comme « moins de … » et ne voit ni somme ni moyenne, ni valeur minimale ou maximale ; par défaut 5, 0 = désactivé (voir [Assistant · Données](#assistant--données)) |
   | **Budget de jetons par conversation** | au plus autant de tokens (entrée et sortie) par session de l’assistant de données ; ensuite, la personne commence une nouvelle session. Par défaut 200 000, 0 = sans limite |
   | **Modèle par assistant** | modèle propre pour l’aide, les rapports, les tables, les modèles de documents, le concepteur d’apps, l’Assistant · Données, l’automatisation ou les formules ; vide = le modèle ci-dessus. Un modèle léger suffit souvent pour l’aide, les rapports et les modèles |

3. **Tester la connexion** vérifie la clé et le modèle via la requête gratuite des modèles du fournisseur, sans
   enregistrer.
4. **Attribuer les droits :** *Assistant IA : Rapports*, *Assistant IA : Concepteur de tables* ou
   *Assistant IA : Documents* (par app) aux rôles souhaités.
   Pour l’assistant d’aide : *Assistant IA : Aide*. Pour l’assistant de données : *Assistant : travailler avec
   les données* via un rôle de l’app (ou un profil pour toutes les apps).
   Pour les assistants des traitements et des règles : *Assistant IA : Automatisation* (par app), en plus de
   *Processus: gérer* ou *Processus: automatisations personnelles*.
   Pour « Concevoir l’app » : *Assistant IA : concevoir l’app* (par app, plus la création de tables) ; pour une
   nouvelle app *Assistant IA : Concepteur d’apps* via un profil.
   Pour l’aide IA dans l’éditeur de formules : *Assistant IA : Formules* (par app ; le droit de l’endroit comme
   jusqu’ici).
5. **Limite par personne** (facultatif) : sous **Utilisateurs**, dans le champ **Demandes IA par jour** – vide =
   valeur standard, 0 = bloqué. La limite vaut pour tous les assistants ensemble.

### Ce qui est transmis – protection des données

- **Sont transmis** le texte saisi, les derniers échanges de la conversation (pour des précisions comme
  « seulement 2026 ») et le **modèle de données** : pour l’assistant des rapports, les tables et champs que la personne
  peut analyser (libellés, noms techniques, types, liaisons ; valeurs des champs de sélection uniquement avec le
  réglage ci-dessus), pour l’assistant des tables, la structure des tables du Concepteur de tables (à la création, de toutes les
  apps, chacune avec son app, plus les apps, leurs groupes de menu et les noms des icônes disponibles ; à l’adaptation,
  seulement l’app de la table).
- **Concevoir l’app :** la description, les derniers tours de la conversation, le **concept métier** de l’app, le
  brouillon, le nom, la description et les tables de l’app avec leurs champs (noms, types, liaisons, formules), les
  tables partagées d’autres apps et les résultats de vérification. Aucun enregistrement. Lors de la création ou du
  complément, les nouveaux libellés partent chez le fournisseur pour être traduits. Dans les étapes suivantes en plus les rapports existants, l’arborescence des menus de l’app, les rôles de l’app avec leurs droits et le nombre de membres (sans noms) ou les modèles de l’app avec leur table de base. À l’étape Automatisation les modèles fournis, les tables, rôles et groupes de l’app et ses règles, traitements et processus avec clé, nom, type, groupe et état – sans leur contenu – et les droits de lancement des rôles ; lors de la construction d’une règle, d’un traitement ou d’un processus à partir de mots, aussi son brouillon. À l’étape Données de test, par table les champs avec obligation, limites et valeurs de choix, les règles de la table et votre indication – aucun enregistrement, pas même les données de base vers lesquelles SAFT crée des liaisons.
- **Concept métier dans l’assistant des rapports :** si la personne a *Assistant IA : concevoir l’app* dans l’app
  actuelle, le concept métier de l’app est transmis ; la remarque au-dessus du champ de saisie le mentionne.
- **Assistant pour les traitements :** la demande, les derniers tours de la conversation, le traitement dans l’éditeur
  (définition sans enregistrements), le concept métier de l’app (s’il existe), les tables et champs que la personne peut voir (valeurs des champs de sélection
  seulement avec le réglage ci-dessus), ainsi que les résultats de vérification et les codes d’erreur de l’essai. Ni
  enregistrements ni nombres : SAFT n’affiche les chiffres sous la réponse qu’à la personne.
- **Assistant : examiner la demande :** les questions de la personne qui examine, les derniers tours de la
  conversation, la version demandée du traitement (définition sans enregistrements) avec nom et description, la note
  de la demande, le concept métier de l’app (s’il existe) ainsi que les tables et les champs que la personne qui
  examine peut voir. L’identité de la personne qui a fait la demande n’est pas transmise ; aucun enregistrement, aucun
  nombre, aucune instance et aucun protocole. La note est un texte libre de la demandeuse : ce qu’elle y écrit est
  transmis au fournisseur.
- **Assistant pour les règles :** la demande, les derniers tours de la conversation, la règle dans l’éditeur
  (définition sans enregistrements), le concept métier de l’app (s’il existe), les tables et champs que la personne
  peut voir, et les résultats de vérification. Ni enregistrements ni nombres.
- **Assistant pour les processus :** la demande, les derniers tours de la conversation, le processus dans le
  formulaire (définition sans enregistrements), le concept métier de l’app (s’il existe), les tables et champs que la
  personne peut voir, les noms des rôles, processus, rapports et modèles de documents de l’app, ainsi que les
  résultats de vérification et les codes d’erreur de l’essai. Ni enregistrements ni nombres.
- **Assistant d’aide :** la question, les six derniers messages de la conversation, le titre et l’adresse de la page
  où se trouve la personne et les manuels qu’elle voit dans l’aide en ligne (guide utilisateur, questions fréquentes,
  avec un droit d’administration le guide d’administration), ses **propres rôles et droits** (pour que l’assistant puisse
  dire quel droit manque – dans la simulation de rôle ceux du rôle simulé) et son **menu** (chemins et adresses des
  entrées qu’elle voit) ; avec l’interrupteur ci-dessus, en plus le
  modèle de données comme pour l’assistant de rapports.
- **Assistant · Données :** la question, les dix dernières questions de la session avec les résultats de ses outils,
  la description et le manuel de l’app, sur demande le modèle de données de l’app comme pour l’assistant de rapports
  (avec descriptions des champs), les libellés des entrées du menu de la personne, le résultat des conditions
  vérifiées (valide ou texte d’erreur) ainsi que des **nombres et indicateurs** (nombre, remplis, valeurs distinctes,
  valeur minimale et maximale pour les nombres et les dates, somme et moyenne pour les nombres, avec *Transmettre les valeurs des champs de sélection*
  aussi la répartition) ; pour les tables de données personnelles, seulement atténués (voir
  [Assistant · Données](#assistant--données)). La valeur minimale et la valeur maximale sont des valeurs
  individuelles issues des enregistrements (p. ex. le montant de facture le plus élevé) ; marquez comme *Données
  personnelles* les tables pour lesquelles cela est délicat. Lors de la proposition d’un traitement, en plus le résultat de la
  vérification du brouillon, les nombres issus du comptage et de l’essai, et les erreurs sous forme de code avec champ
  et nombre, jamais de valeurs. Pour une carte de choix, seulement le nombre de résultats et, après le choix, une
  référence comme `r1`, jamais l’enregistrement.
- **Ne sont jamais transmis** les enregistrements, les résultats des rapports, les données des utilisateurs ni les
  données d’accès.
- Au-dessus du champ de saisie, les personnes voient à quel fournisseur leur description est envoyée.
- Le contrat avec le fournisseur (sous-traitance, lieu de stockage) relève de l’organisation ; la **région de
  traitement** ou le choix de Bedrock ou Vertex dans une région donnée y contribuent.

### Comment naît une proposition

L’assistant envoie trois choses au modèle :

1. **Des instructions fixes** (instruction système, définie dans le code source). Elles expliquent la structure d’un
   rapport ou d’une table, la notation des références de champs, les filtres, formules et affichages autorisés ainsi
   que des règles comme « n’utiliser que des tables et des champs du modèle de données », « en cas de doute, poser une
   brève question » ou « préférer les champs enregistrés comme *Einkaufswert* à une formule ».
2. **Le modèle de données** (voir ci-dessus). Le fournisseur le met en cache quelques minutes ; les demandes
   suivantes sont ainsi plus rapides et moins chères.
3. **La demande** avec la date, la langue et l’état actuel de l’éditeur – ainsi, « en lignes » modifie la
   proposition existante au lieu de recommencer.

Le modèle répond selon un **schéma JSON fixe** (pas de réponse libre). SAFT contrôle la proposition comme toute saisie
manuelle : les tables et champs existent-ils, la personne peut-elle les utiliser, les filtres, formules et l’affichage
conviennent-ils ? Les erreurs sont renvoyées **une fois** au modèle pour correction ; si la proposition reste ensuite
invalide, SAFT signale « Aucune proposition valide » et ne change rien. Le modèle ne peut donc rien créer que la
personne ne pourrait pas aussi créer à la main.

**De bonnes descriptions** disent ce qui est compté ou additionné, selon quoi regrouper et filtrer et à quoi le
résultat doit ressembler : « volume d’achat par fournisseur pour 2026, décroissant, en barres ». L’assistant répond
aux termes ambigus (« chiffre d’affaires » dans un entrepôt) par une question. Il ne peut pas inventer ce qui manque
dans le modèle de données – un champ (calculé) supplémentaire dans le Concepteur de tables aide alors, p. ex.
*Einkaufswert* = `round(menge * einkaufspreis, 2)`.

### Assistant d’aide

L’assistant d’aide répond aux questions sur l’utilisation, p. ex. « Comment exporter une table vers Excel ? ». Il
répond uniquement à partir des manuels que la personne voit dans l’aide en ligne, dans la langue de l’interface, et
renvoie aux sections ; un clic ouvre la section dans la documentation. Pour des questions comme « Où puis-je … ? », il
renvoie à la page du menu de la personne. SAFT supprime les renvois vers des sections ou pages inexistantes ou que la
personne ne voit pas, ainsi que les liens externes. Si quelque chose ne figure pas dans les manuels, il le dit et renvoie à l’administration.

- **Les conversations** sont enregistrées et peuvent être rouvertes, poursuivies et supprimées ; chaque personne ne voit
  que les siennes. Seuls les six derniers messages sont envoyés au modèle, les manuels sont mis en cache. La tâche
  système **Nettoyer les conversations d’aide et les sessions de l’assistant** supprime les conversations après 180 jours sans modification (réglable
  sous [Tâches planifiées](#12-tâches-planifiées)) ; la fenêtre d’aide indique le délai.
- **Droits :** les droits de la personne s’appliquent – aussi dans la **simulation de rôle** : si le rôle simulé n’a pas
  le droit *Assistant IA : Aide*, le bouton manque ; sinon l’assistant voit les manuels et les tables de ce
  rôle. Les conversations et la limite journalière appartiennent à la personne réelle.
- **Plugins :** l’assistant ne connaît les règles de validation et champs des plugins, via le modèle de données, que
  par leur nom, pas leur règle exacte.

### Assistant · Données

L’assistant de données aide à travailler avec les enregistrements de l’app actuelle, p. ex. « Comment trouver les
écritures sans justificatif ? ». Il a son propre bouton avec une **étoile** à côté de **?** (aide) dans l’en-tête lorsque
l’IA est configurée, que l’interrupteur principal est activé et que la personne a le droit *Assistant : travailler avec
les données* dans l’app actuelle.

- **Ce qu’il sait faire :** il lit le modèle de données de l’app dans la mesure où la personne peut voir les tables
  (avec descriptions des champs) ainsi que son menu, vérifie des conditions et des formules comme une saisie manuelle,
  **compte des enregistrements** et détermine des **indicateurs** (remplis, valeurs distinctes, valeur minimale et
  maximale, somme et moyenne) sur les enregistrements que la personne peut voir, et répond par une explication, un **guide** en étapes avec liens vers des pages de son menu ou une **question** avec des
  réponses proposées sous forme de boutons. Au-dessus de la réponse figurent les étapes effectuées (p. ex. « Modèle de
  données lu », « Condition vérifiée (2×) »). SAFT retire les liens vers des pages inexistantes ou que la personne ne
  voit pas ainsi que les liens externes.
- **Ce qu’il ne sait pas faire :** il ne modifie rien lui-même et ne voit aucun enregistrement (lignes, noms, textes).
  Les indicateurs n’existent que pour des conditions qui peuvent être filtrées entièrement dans la base de données.
  L’onglet Aide répond aux questions sur l’utilisation de SAFT.
- **Proposer des traitements :** si la personne lui demande de modifier de nombreux enregistrements, il prépare un
  traitement et le présente comme proposition ; rien n’est modifié avant l’approbation de la personne. Il peut mettre en
  pause les traitements en cours issus de la conversation ; tout le reste est décidé par la personne (voir
  [Traitements de l’assistant](#traitements-de-lassistant)).
- **Carte de choix :** si la personne pense à un enregistrement précis (« les factures du client Müller »), il lui
  montre une carte avec jusqu’à 20 résultats d’une condition, lus avec ses droits ; elle choisit d’un clic. Le modèle
  n’apprend qu’une référence comme `r1`, jamais l’enregistrement. SAFT n’insère la clé qu’à la proposition d’un
  traitement (paramètre « Enregistrement »), et l’approbation vérifie à nouveau que la personne le voit.
- **Cartes :** les nombres apparaissent dans la réponse sous forme de carte avec le nombre exact et le bouton **Ouvrir
  dans la vue des données**, qui ouvre la liste avec la condition comme filtre. Si la condition ne peut pas être ouverte
  comme filtre (parce qu’une partie est vérifiée en PHP) ou si la personne ne peut plus voir la table, la carte affiche
  une remarque au lieu du bouton. Dans une ancienne session, le bouton suit les droits actuels ; le nombre est celui de
  l’époque.
- **Tables de données personnelles :** si une table est marquée *Données personnelles* dans le concepteur de tables ou
  si la condition en lit une (p. ex. « inscriptions dont l’élève s’appelle Meier »), le modèle IA ne voit les nombres
  de 1 jusqu’au **seuil** exclu (par défaut 5) que comme « moins de 5 » et ne voit ni somme ni moyenne, ni valeur minimale ou maximale ; 0 et
  les nombres plus grands restent exacts. La personne voit le nombre exact sur la carte. Cela **réduit** le risque que
  le modèle apprenne des informations sur des personnes individuelles, **mais n’anonymise pas** : des différences entre
  plusieurs comptages peuvent toujours révéler des valeurs individuelles. Pour les tables non marquées, le modèle voit
  les nombres exacts.
- **Budget :** chaque session a le *budget de jetons par conversation* des paramètres ; une fois épuisé, la personne
  commence une nouvelle session.
- **Déroulement :** chaque question est un tour exécuté comme travail **L’assistant répond** (visible sous
  **Travaux**). Le modèle appelle des outils ; SAFT vérifie chaque saisie et exécute l’outil avec les droits de la
  personne jusqu’à obtenir une réponse. Un tour comprend au plus 12 requêtes au modèle et 20 appels d’outils ; lors de
  la dernière requête, le modèle doit répondre et ne peut plus appeler d’outil. Si le tour se termine malgré tout à une
  limite, le chat affiche un message et, en dessous, les cartes produites jusque-là ; la personne continue dans la même
  conversation. La limite journalière compte un tour comme une requête.
- **Les sessions** appartiennent à la personne et à l’app dans laquelle elles ont commencé ; elles peuvent être
  rouvertes, poursuivies et supprimées sous **Sessions**. La tâche système **Nettoyer les conversations d’aide et les
  sessions de l’assistant** les supprime avec le même délai que les conversations d’aide.
- **Droits :** les droits de la personne dans l’app s’appliquent, aussi dans la **simulation de rôle** ; il n’existe
  pas de règle particulière pour le super-admin au-delà de ses droits. L’administration de l’app attribue le droit
  *Assistant IA : travailler avec les données* via ses rôles.

### Journal et coûts

- Chaque demande figure dans le **journal des modifications** (événement **Assistant IA**) avec la personne, le texte
  de la demande, le résultat (proposition, question, erreur), le modèle et les **tokens** consommés (entrée, sortie,
  depuis le cache), pour l’assistant de données aussi avec le nombre d’appels d’outils.
- **Les coûts** sont facturés par le fournisseur selon les tokens ; les prix actuels figurent sur son site web. La
  plus grande partie de l’entrée est le modèle de données, qui devient moins cher pour les demandes suivantes grâce au
  cache. Les coûts se pilotent par le modèle (aussi par assistant), la profondeur de réflexion, la limite quotidienne et le
  budget de jetons par conversation ; une limite de
  dépenses dans le compte du fournisseur les plafonne en plus.

> **Perspective :** des termes propres à l’organisation (p. ex. « chez nous, le chiffre d’affaires désigne la valeur
> d’achat des entrées ») pourraient à l’avenir être enregistrés comme **indications pour l’assistant IA** dans les
> paramètres globaux et envoyés avec les instructions fixes. En attendant, des libellés et descriptions
> parlants des tables et des champs aident.

## 14. Plugins

Les plugins étendent SAFT avec leurs propres pages et fonctions, p. ex. un masque de saisie spécialisé. Ils sont
installés par l’administration système (voir [Administration système, chapitre 7](SYSADMIN_GUIDE.md#7-plugins)) ; la
façon d’écrire un plugin est décrite dans le [guide du développeur](DEVELOPER_GUIDE.md). Les plugins sont du code avec
tous les droits – ne faites installer que des plugins de source fiable.

**Reconnaître les éléments issus de plugins :** les pages d’un plugin portent sous le titre l’étiquette **« Plugin :
… »** (avec un symbole de puzzle ; qui peut voir cette page y accède d’un clic), les tuiles du tableau de bord la
portent en dessous. Les boutons des tables de données nomment le plugin dans leur info-bulle, les types de tâches
planifiées portent l’ajout « (plugin …) », les règles sous *Contrôles supplémentaires* affichent symbole et plugin, les
fonctions de l’éditeur de formules nomment le plugin dans leur info-bulle.

La page **Administration › Application › Plugins** (droit *Plugins : afficher*) liste les plugins installés :

| Colonne | Signification |
|---|---|
| **Nom**, **Identifiant** | nom et identifiant unique ; en dessous la description, l’emplacement d’installation (fichier de la classe du plugin, p. ex. `plugins/lager-umbuchung/src/LagerUmbuchungPlugin.php`) et le paquet Composer. Les droits du plugin commencent par l’identifiant |
| **Version** | version installée |
| **Statut** | *actif* ; *en veille* s’il manque au plugin quelque chose dont il a besoin (voir **Dépendances**) ; *désactivé* si l’administration l’a désactivé (voir ci-dessous) |
| **Compatible** | *Oui* si le plugin correspond à l’interface des plugins (API) de cette installation (ou à la version de SAFT, s’il en exige une) ; en dessous son exigence, p. ex. « API ^1.0 » ; *Non* avec indication de ce qu’il exige et de ce qui est fourni ; *non indiqué* si le plugin ne précise rien. La version de l’API fournie figure aussi sous **Documentation › À propos de SAFT XT** |
| **Droits** | droits apportés par le plugin |
| **Extensions** | tables dont le plugin contrôle les modifications, où il affiche des boutons dans les vues de données, ainsi que ses tuiles du tableau de bord, fonctions de formule et règles de validation |
| **Dépendances** | si les tables et champs du concepteur de tables nécessaires au plugin sont présents (p. ex. « 4 tables présentes »), sinon ce qui manque ; le bouton à côté ouvre la liste complète avec libellés et état (présent, manquant, désactivé). Si le plugin nécessite un autre plugin (p. ex. « Nécessite le plugin : Transfert de stock »), celui-ci figure aussi ici – s’il est désactivé ou en veille, celui-ci passe aussi en veille |
| **Entrées de menu** | combien des entrées proposées figurent déjà dans le menu |

**Mettre en service un nouveau plugin** (droit *Plugins : gérer*) :

1. **Créer les entrées de menu** reprend les propositions du plugin dans le menu, au besoin avec un nouveau groupe.
   Ce sont ensuite des entrées de menu ordinaires, que vous pouvez déplacer et renommer sous **Menus**.
2. Attribuer les droits du plugin sous **Rôles** ; ils figurent parmi les droits généraux sous la forme
   « <nom du plugin> : <droit> ». Si le plugin travaille avec des tables du concepteur de tables, le rôle a aussi
   besoin des droits sur les données correspondants – la description du plugin indique lesquels.

**Dépendances et protection dans le concepteur de tables :** les tables et champs nécessaires à un plugin installé ne
peuvent être ni supprimés, ni désactivés, ni renommés dans le concepteur de tables ; pour les champs, le type est
également fixe. La liste des champs les signale par une icône de puzzle, *Désactiver* et *Supprimer* sont grisés, et
l’indication nomme le plugin. Libellés, obligation, affichage et règles restent modifiables. S’il manque quelque chose
à un plugin – par exemple parce qu’il a été installé avant la démo entrepôt –, la page signale **Plugins en veille** :
les boutons et contrôles du plugin ne s’appliquent pas, et ses pages indiquent ce qui manque.

**Manuels des plugins :** un plugin peut fournir son propre guide utilisateur. Il apparaît sous **Documentation** comme
onglet supplémentaire – pour les personnes ayant l’un des droits que le plugin indique – et sert de connaissance à
l’assistant d’aide. Si le plugin est en veille ou désactivé, le manuel disparaît. Les plugins d’exemple *Transfert de
stock*, *Tableau des stocks* et *École de musique : planification* en fournissent chacun un en quatre langues. Les règles de validation des plugins
indiquent en plus, dans le concepteur de tables sous **Contrôles supplémentaires**, ce qu’elles exigent.

**Désactiver des plugins** (droit *Plugins : gérer*) : **Désactiver** dans la ligne du plugin le met à l’arrêt sans
le supprimer – par exemple pour des tests ou lorsque deux plugins se recoupent. Le symbole marche/arrêt indique l’état – vert activé, rouge désactivé –,
son infobulle ce que fait un clic. La boîte de dialogue indique d’abord ce
qui disparaît. Tant qu’un plugin est désactivé,

- ses pages ne sont pas accessibles (pas même par une adresse enregistrée), ses tuiles disparaissent du tableau de bord
  et ses entrées de menu sont masquées ;
- ses contrôles des modifications, ses boutons dans les vues de données, ses règles de validation et ses fonctions de
  formule ne s’appliquent pas, et les tâches planifiées de ses types sont ignorées ;
- les plugins qui en ont besoin passent en veille (la boîte de dialogue les nomme) ;
- les droits, les entrées de menu et les données sont conservés.

**Activer** rétablit tout immédiatement. Prudence avec les plugins qui contrôlent ou complètent des modifications
(colonne **Extensions**, « Contrôle les modifications ») : ce qui est saisi entre-temps n’est pas non plus contrôlé ou
complété plus tard – avec l’exemple *Transfert de stock*, les mouvements de stock ne mettent pas à jour le stock
pendant ce temps. Chaque désactivation et activation figure dans le journal des modifications. L’administration système
peut aussi activer ou désactiver des plugins en console
([Administration système, chapitre 7](SYSADMIN_GUIDE.md#7-plugins)).

**Ce que les plugins font dans les vues de données :** un plugin peut afficher des boutons supplémentaires au-dessus
d’une table ou dans ses lignes et contrôler les modifications. S’il refuse une modification, « Action impossible »
apparaît avec la raison donnée par le plugin, et rien n’est enregistré – dans la vue de données comme lors d’un
import. Ces contrôles ne s’appliquent pas au chargement des données de démonstration.

**Télécharger le contexte développeur** (droit *Plugins : gérer*) : un fichier ZIP pour les développeurs externes ou
les agents IA qui écrivent un plugin pour cette installation – règles, description de l’interface des plugins et schéma
des tables choisies (champs, types, valeurs de liste, liaisons, formules, règles), en anglais. Les enregistrements, les
utilisateurs et les identifiants n’y figurent jamais, les tables connectées seulement avec leurs champs. Les noms de
tables et de champs peuvent toutefois révéler des secrets d’affaires – ne transmettez le fichier qu’aux personnes
autorisées. Chaque téléchargement est consigné dans le journal des modifications.

**Après la suppression d’un plugin**, ses entrées de menu (masquées) et ses droits subsistent. La page les signale
alors comme **Restes de plugins supprimés** ; **Nettoyer** supprime les éléments sélectionnés. Les entrées de menu sont
présélectionnées, les droits non : les rôles perdent définitivement les droits supprimés, même si le plugin est
réinstallé plus tard. La boîte de dialogue indique pour chaque droit les rôles qui le possèdent encore. Si des plugins
ne manquent que temporairement – p. ex. après une mise à jour sans les paquets de développement –, réinstallez-les
d’abord au lieu de nettoyer.

> **Exemple :** le plugin *Transfert de stock* (dans les installations de développement et de démonstration) étend la
> démo entrepôt : les mouvements de stock mettent à jour le stock de l’emplacement (sortie toujours négative, entrée
> positive ; un inventaire enregistre le dernier comptage), les stocks ne se modifient plus que par des mouvements, le
> masque *Transfert* et le bouton « Transférer » dans *Stocks* déplacent des marchandises entre emplacements, et si le
> stock total d’un article passe sous son stock minimum, une notification apparaît dans la cloche. La tuile
> *Entrepôt : stock minimum* du tableau de bord affiche les articles concernés. Le plugin *Tableau des stocks* nécessite *Transfert de stock* et affiche la *Matrice des stocks* (stock par article et emplacement), le *Tableau des stocks* (transférer le stock en le faisant glisser) et la tuile *Entrepôt : stock par emplacement* ainsi que deux types de tâches planifiées (voir [chapitre 12](#12-tâches-planifiées)). Le plugin *Contrôles suisses* apporte
> les règles de validation numéro AVS, IBAN, IDE et numéro postal ainsi que la fonction de formule `rappen()`.

## 15. Apps (applications métier)

Une **app** regroupe ce qui va ensemble sur le plan métier : tables, menus, rapports, liaisons de tables, rôles et
tâches planifiées, p. ex. « Entrepôt » ou « Personnel ». Chacun de ces objets appartient à exactement une app ; les
utilisateurs, la connexion, les paramètres globaux, la connexion IA, les connexions aux bases de données et le reste de
l’administration restent communs à toutes les apps. Contexte et étapes suivantes (basculer entre apps, tableau de bord
propre, déplacement, paquets) : [concept](../concept/APPS.md) (en allemand).

**Administration → Application → Apps** (droits *Apps : afficher* et *gérer*) liste les apps avec le nombre de leurs
tables, menus, rapports, liaisons, rôles et tâches :

| Réglage | Signification |
|---|---|
| Nom, description | dans toutes les langues |
| Préfixe des tables | placé devant le nom technique des nouvelles tables, p. ex. `hr` → `hr_absences`. Proposé à partir du nom lors de la création d’une app ; une modification ultérieure ne vaut que pour les nouvelles tables |
| Version | texte libre, p. ex. « 1.2 » ; figure dans l’export et dans le nom du fichier |
| Icône, tri | affichage dans les listes |

La colonne **Statut** indique *Active*, *Inactive*, *Retrait dès …* ou *Échec du retrait* (le message en info-bulle),
**Installée** l’état de référence d’une app installée et **Remarques** des avertissements durables comme « Plugin
manquant : … » ou des tables connectées sans connexion.
Le menu d’actions (trois points) contient **Modèle de données**, **Interfaces**, **Exporter …**, **Mettre à jour …**, désactiver/activer, retirer et –
uniquement pour les apps vides – **Supprimer** ; les apps avec contenu sont désactivées puis retirées (ci-dessous).

**Où l’app se choisit – et où elle découle :**

| Objet | App |
|---|---|
| Table (concepteur de tables, import depuis un fichier, connecteur de tables) | à choisir lors de la création ; obligatoire s’il y a plusieurs apps. Changer d’app remplace le préfixe dans le nom proposé |
| Entrée de menu ou groupe de premier niveau | à choisir ; sans app, l’entrée appartient au système (p. ex. documentation) |
| Entrée de menu dans un groupe | app du groupe ; les entrées de données l’app de leur table |
| Rapport | app de sa table de base |
| Liaison de tables | app de la table source |
| Rôle | à choisir (obligatoire, voir [Rôles](#2-rôles-et-droits)) ; les profils n’ont pas d’app et ont leur propre liste ; *super-admin* et *benutzer* sont des profils |
| Tâche planifiée | liée à une table : son app ; sinon à choisir ; tâches système sans app |

Lors de la **création**, la sélection **App** est préremplie avec l’app courante de la barre de titre (sous « Vue en tant
que rôle », avec l’app des rôles simulés) et reste modifiable : le nom technique proposé porte son préfixe, le groupe de
menu est celui par défaut de l’app, de même que le préfixe lors de la connexion de plusieurs tables à la fois. Lors de la
**modification**, l’objet garde son app ; **Copier** sur un rôle reprend l’app du rôle copié.

**Frontière entre apps :** les champs de liaison, les liaisons de tables pour les rapports, « Reprendre de » et les
formules sur les tables enfants existent au sein d’une app – au-delà de la frontière seulement vers des tables
**partagées** (interfaces, ci-dessous). Le Concepteur de tables propose les tables de la même app et les tables partagées
d’autres apps avec leur nom. À la création, l’assistant IA des tables reprend l’app du texte (sinon celle choisie) et
n’utilise que les groupes de menu de cette app ; il crée les liaisons vers des tables de cette app ou vers des tables
partagées d’autres apps (affichage uniquement de champs partagés) ; à l’adaptation, il ne voit que l’app de la table. Les listes de l’administration – Concepteur de tables, Connecteur de tables, liaisons de tables, rôles, menus, modèles de
documents et tâches planifiées – choisissent l’app dans la liste **App** au-dessus de la table, aussi large qu’elle (ordre
comme sur la page « Apps », avec le nombre d’entrées) ; l’app actuelle de la barre de titre est présélectionnée. Menus et tâches ont en plus
« Système » (entrées sans app), toutes les listes « Toutes » avec la colonne « App ».

**Interfaces :** une app peut **partager** des tables avec toutes les autres apps – en lecture seule. Dans le Concepteur
de tables (modifier la table, section **Interface**), activez « Partager avec d’autres apps » et choisissez les **champs
partagés** (proposés : ceux qui sont recherchables ; l’ID en fait toujours partie). Les autres apps peuvent alors :

- référencer la table par un **champ de liaison** (dans le choix « Article (Gestion de stock) ») ; seuls les champs
  partagés sont disponibles comme champs affichés,
- reprendre une valeur partagée dans leur propre table avec **« Reprendre de »**,
- utiliser les champs partagés dans des **rapports** via un champ de liaison ou une liaison de tables – sans droit de
  lecture sur la table étrangère ; de là, on ne va pas plus loin dans l’autre app, et elle n’est pas proposée comme table
  de base,
- créer des **liaisons de tables** vers la table (champ cible : ID ou un champ unique partagé ; le choix nomme l’app).

Créer, modifier ou supprimer dans la table de l’autre app n’est pas possible via l’interface ; il n’y a pas de sommes
sur les tables enfants d’une autre app, et « Détails » ne propose que les tables de sa propre app. Les champs partagés
sont visibles dans les liaisons pour tous ceux qui voient leur propre enregistrement ; ouvrir la table étrangère
elle-même (liste, aperçu) nécessite son droit de lecture – attribué dans le rôle, section « Tables partagées d’autres
apps ».

Ce qu’une autre app utilise – champs de liaison, liaisons de tables, champs dans ses rapports – est un **contrat** : la table ne peut être ni désactivée, ni supprimée, ni déplacée dans une
autre app, ni retirée du partage ; les champs utilisés ne peuvent être ni supprimés, ni renommés, ni changés de type, ni
désélectionnés (l’interrupteur est alors verrouillé, les champs utilisés figurent comme « Partagés de façon fixe »
au-dessus du choix, la section nomme les utilisateurs) ; une app dont l’interface est utilisée ne peut pas être retirée.
Retirer un champ non utilisé du partage augmente la **version** de l’interface de l’app. Si l’app qui partage est
**désactivée**, les champs qui y renvoient affichent « non disponible » et le choix reste vide, les rapports signalent « actuellement non disponible » (le super-admin voit toujours les
valeurs) ; la confirmation lors de la désactivation le signale. Sur la page **Apps**, la colonne
**Interfaces** indique le nombre de tables partagées et l’action **Interfaces** (menu à points) ce que l’app partage,
qui l’utilise et ce qu’elle utilise elle-même d’autres apps.

**Accès et app actuelle :** a accès à une app la personne qui a un rôle de cette app ou – par n’importe quel rôle ou
directement – des droits sur les données d’une de ses tables ou des droits d’un plugin de cette app ; le super-admin a
toutes les apps. Avec plusieurs apps, le **sélecteur** apparaît en haut (voir [guide utilisateur](USER_GUIDE.fr.md#changer-dapp)).
L’app actuelle détermine :

- **Navigation :** entrées système (tableau de bord, documentation, rapports, administration) et menus de cette app.
- **Tableau de bord :** disposition par app ; tuiles de rapports seulement dans leur app.
- **Rapports :** liste et tables de base de l’éditeur de cette app. Les droits *Rapports : afficher, créer, modifier,
  supprimer, assistant* valent par app – via un rôle de cette app ou un profil (rôle sans app).
- **Documentation et assistant d’aide :** les manuels généraux, le manuel de cette app et ceux de ses plugins ; avec
  « l’assistant d’aide connaît le modèle de données », seulement les tables de cette app.

**Manuel d’une app :** sur la page **Apps**, **« Manuel »** téléverse un fichier Markdown par langue (remplacer ou
supprimer) ; si une langue manque, l’allemand s’applique. Les titres de niveaux 2 et 3 forment la table des matières. La
démo « Boutique » apporte un manuel. Pour une langue présente, la boîte de dialogue indique la taille et la dernière
modification, ainsi que **« Afficher »** (ouvre la documentation sur l’onglet de cette app dans cette langue, même si ce
n’est pas l’app actuelle) et **« Télécharger »** (fichier `<préfixe>-<langue>.md` à modifier et téléverser à nouveau ;
consigné dans le journal des modifications).

**Plugins :** un plugin appartient à l’app qui contient toutes les tables dont il a besoin (p. ex. les plugins
d’entrepôt à l’app des tables d’entrepôt) ; les plugins sans tables valent pour toutes les apps. Leurs manuels
n’apparaissent que dans leur app.

**Déplacer vers une autre app :** les tables changent d’app avec leurs entrées de menu, rapports (avec cette table de
base), liaisons de tables et tâches ; données, fichiers et noms techniques restent inchangés. Trois chemins mènent au
même dialogue :

- **Concepteur de tables :** cocher les tables, action groupée **« Déplacer vers une autre app »**.
- **Menus :** sur un groupe de premier niveau **« Déplacer le groupe vers une autre app »** – tout le groupe déménage
  avec toutes ses tables.
- **Apps :** sur une app **« Déplacer des tables … »**, p. ex. pour répartir « Données existantes ».

Dans le dialogue, vous choisissez l’app cible. L’état après le déplacement est contrôlé : les références au sein de la
sélection sont en ordre ; si une liaison, une liaison de tables ou un rapport dépassait la frontière de l’app, le
dialogue le signale et ne déplace rien. **« Ajouter les tables liées »** complète la sélection avec tout ce qui va
ensemble. Les entrées de menu vont dans un groupe de l’app cible (par défaut : nouveau groupe avec le nom de l’actuel) ;
les groupes vides de l’ancienne app sont supprimés. Pour chaque rôle ayant des droits sur les tables, vous choisissez :
**nouveau rôle dans l’app cible** (par défaut, nom avec le préfixe de l’app cible, p. ex. `vertrieb-lager`), transfert
à un rôle existant de l’app cible – les deux avec les membres, pour que personne ne perde l’accès – ou retrait des
droits. Le déplacement figure dans le journal des modifications. Le déplacement exige « Apps : gérer » dans l’app actuelle et dans l’app cible ; seules les apps où vous avez ce droit sont proposées comme cible.

**Modèle de données :** affiche le diagramme de toutes les tables de l’app avec leurs liaisons (comme la page « Modèle
de données » d’un groupe de menu, avec « Afficher les champs ») ; seules les tables que vous pouvez lire apparaissent.

**Concevoir l’app :** sur la page **Concevoir l’app**, l’assistant en mode *Concevoir* élabore le modèle de données
d’une app au fil d’une conversation – pour une nouvelle app ou en complément d’une app existante. Il nécessite un
fournisseur d’IA configuré et l’assistant IA activé (voir [chapitre 13](#13-fonctions-ia)) ; sans cela, le concept
métier et le brouillon restent visibles et une remarque figure au-dessus de l’aperçu.

- **Ouvrir :** **« Concevoir une nouvelle app »** en haut de la page Apps (droit *Assistant IA : Concepteur d’apps*,
  via un profil) ou l’action de ligne **« Concevoir »** d’une app (droit d’app *Assistant IA : concevoir l’app*, plus
  la création de tables dans cette app). Après la mise à jour, tous les rôles d’une app qui ont *Assistant IA :
  Concepteur de tables* ont ce droit d’app.
- **Disposition :** à gauche figurent les **étapes** *Modèle de données*, *Rapports*, *Menus*, *Rôles*, *Automatisation*,
  *Modèles de documents* et *Données de test* avec leur état (ouvert, brouillon, proposition prête, créé ; avant la création d’une nouvelle app « après
  la création »), le **concept métier** et, pour une nouvelle app, les **brouillons**. À droite se
  trouve l’aperçu de l’étape choisie, à côté la conversation dans un panneau que le bouton **Assistant** ouvre et
  ferme.
- **Concept métier :** **« Ajouter un concept métier »** ou **« Remplacer le concept métier »** accepte du texte en
  Markdown ou un fichier (Markdown `.md`, texte `.txt` ou Word `.docx`) ; le fichier remplit le champ de texte, que vous
  pouvez adapter avant d’enregistrer. 60 000 caractères au plus (environ 20 pages) ; au-delà, SAFT refuse. Chaque
  enregistrement est une nouvelle **version** ; la page montre la version en vigueur avec date et personne, les
  anciennes sous « … versions » ; **« Agrandir »** sur la carte affiche le concept en plein écran. Le concept appartient à l’app : toutes les personnes ayant *Assistant IA : concevoir
  l’app* dans cette app le voient et le remplacent. Pour une nouvelle app, il appartient d’abord au brouillon et passe
  à l’app lors de sa création. Le fichier d’origine fait partie de la sauvegarde. Le concept métier part chez le
  fournisseur d’IA avec chaque question (voir [protection des données](#ce-qui-est-transmis--protection-des-données)) –
  n’y mettez pas de données personnelles.
- **Conversation :** vous décrivez l’app ou ce qui manque, p. ex. « gestion de cours avec cours, participants et
  inscriptions » ou « il manque un budget aux projets ». L’assistant construit le modèle de données **table par
  table** : nom, préfixe et icône de l’app, tables avec champs, types, valeurs de sélection, liaisons (dans le
  brouillon, vers des tables de l’app ou vers des tables partagées d’autres apps), champs de fichier, champs calculés
  et règles de table. Après chaque élément, SAFT vérifie le brouillon comme lors d’une installation et renvoie les
  erreurs à l’assistant. Quand tout est valable, il présente une **proposition** ; sous sa réponse figure ce qui sera
  créé (p. ex. « 2 tables, 5 champs »). D’autres souhaits modifient le brouillon ; la proposition ne vaut que pour
  l’état qu’elle a vérifié. Chaque question s’exécute comme [travail](#travaux) **L’assistant répond** ; vous pouvez
  recharger ou quitter la page.
- **Étape Modèle de données :** elle ne travaille que sur le modèle de données. Si vous demandez ici des rapports,
  rôles, menus ou modèles, l’assistant renvoie à l’étape correspondante et ne modifie pas le brouillon pour cela. Les
  nouvelles tables vont automatiquement dans le groupe de menu de l’app.
- **Étapes après le modèle de données :** *Rapports*, *Menus*, *Rôles*, *Automatisation* et *Modèles de documents* sont disponibles dès
  que l’app existe – aussi pour des apps installées ou construites à la main. Chaque étape a sa propre conversation
  (la page ouvre votre dernière pour l’app et l’étape), connaît le concept métier et l’état de l’app tiré de la base
  de données et ne réalise que ce que vous demandez ; si vous demandez en général (« De quels rôles l’app a-t-elle
  besoin ? »), elle propose d’abord et vous laisse choisir. Une fois le brouillon vérifié, l’assistant fait une
  **proposition** ; l’aperçu la montre avec les **étapes prévues**, et le bouton de l’étape l’applique comme travail –
  avec sauvegarde préalable et comme adaptation locale, comme pour un complément. Les entrées de menu nouvelles et
  renommées sont traduites au passage. Si la proposition ne convient plus après une modification de l’app, SAFT ne
  l’applique pas.
- **Rapports** (en plus *Rapports : créer* dans l’app) : l’assistant fait construire chaque rapport par l’assistant
  des rapports ; l’aperçu indique table de base, lignes, valeurs et représentation. **« Créer les rapports »** les
  crée partagés, avec une entrée dans le sous-menu « Rapports » de l’app. Au plus cinq par proposition ; les rapports
  existants restent inchangés.
- **Menus** (en plus *Menus : modifier*, pour de nouveaux groupes aussi *Menus : créer*) : nouveaux groupes, déplacer,
  réordonner et renommer les entrées de l’app et changer leur icône. L’aperçu montre l’arborescence aujourd’hui et
  après application, avec des marques (nouveau, déplacé, renommé, réordonné, icône) ; un déplacement est marqué comme
  délicat, car les personnes trouvent alors l’entrée ailleurs. Les menus système comme « Rapports » peuvent seulement
  être déplacés et réordonnés. Supprimer, désactiver, changer la cible ou le droit et les menus d’autres apps se font
  dans l’éditeur de menus. Les rôles masquent ensuite toujours les mêmes entrées. **« Appliquer les menus »**.
- **Rôles** (en plus *Rôles : créer* dans l’app) : uniquement de **nouveaux** rôles, avec des droits par table,
  d’autres droits métier (voir les rapports, générer et envoyer des documents, automatisations personnelles,
  traitements et droits de plugins de l’app, Mes rapports, assistants d’aide et de données), des entrées de menu
  masquées et des **droits sur les lignes** pour voir et pour modifier (p. ex. « seulement les projets dont la
  personne connectée est responsable » = `responsable.utilisateur = user()`). Vous devez avoir le droit d’accorder
  chaque droit, comme dans le formulaire des rôles ; SAFT le vérifie pour la proposition et une nouvelle fois à
  l’application. Les droits de conception et d’administration ainsi que les modifications de rôles existants se font
  dans le formulaire des rôles. Le nom d’un nouveau rôle ne doit être pris nulle part dans l’installation. L’aperçu
  montre par rôle les tables et actions, les autres droits, les entrées masquées et le droit sur les lignes sous forme
  de phrase. **« Créer les rôles »** les crée **sans membres** ; vous attribuez les personnes dans la liste des
  membres de l’app.
- **Automatisation** (en plus *Processus : gérer* dans l’app) : l’assistant propose des **copies des
  [modèles fournis](#modèles-fournis)** pour des tables de l’app (« Demander une approbation », « Demander une
  information », « Me le rappeler », « Prise de connaissance ») – avec les responsables (rôle de l’app, personne choisie au lancement ou personne qui
  lance), un délai en jours, un groupe et une courte description de ce à quoi sert la copie dans cette app. Il range
  aussi les traitements et processus dans des **[groupes](#vue-densemble-et-groupes)** : nouveaux groupes, renommer,
  décrire et réordonner les groupes existants et y placer des traitements et processus existants ; les règles n’ont pas
  de groupe. Si vous demandez de manière générale (« De quelle automatisation l’app a-t-elle besoin ? »), il propose
  d’abord des modèles par table et vous laisse choisir. L’aperçu indique le type (traitement, processus) sur chaque
  ligne, les données clés des copies et, dépliable, **« Ce que fait le processus »** en phrases. **« Créer
  l’automatisation »** crée les copies **inactives et sans approbation** et traduit noms et descriptions ; vous les
  vérifiez, approuvez et activez sur la page du processus et attribuez les droits de lancement là ou dans le
  formulaire du rôle. L’étape ne modifie les règles, traitements et processus existants que dans leur groupe, jamais
  dans leur contenu ; elle ne supprime, ne désactive et n’approuve rien. Au plus douze entrées par proposition.
  Là où aucun modèle ne convient, l’assistant construit des **règles, traitements et processus à partir de vos mots**,
  l’un après l’autre, avec les mêmes éléments et la même vérification que les assistants des pages des règles,
  traitements et processus (déclencheur ou sélection, paramètres, étapes). Ce qui ne passe pas la vérification n’entre
  pas dans le brouillon. L’aperçu indique pour chaque entrée le type et le nom, la description et, dépliable, **« Ce
  que fait la règle / le traitement / le processus »**. Le responsable est toujours un rôle, la personne qui lance ou
  un champ de personne, jamais une personne fixe ; une planification n’en fait pas partie, elle se règle après
  l’approbation. Au plus trois règles, traitements et processus décrits par proposition. SAFT forme la clé à partir du
  nom ; si vous en indiquez une vous-même, elle est reprise si elle est valide et encore libre. Sinon, l’assistant dit
  pourquoi et quelle clé s’applique. Si vous avez aussi *Rôles : modifier*, l’assistant propose aussi des **droits de
  lancement par rôle** : pour un traitement, un processus ou une règle avec bouton, même nouveau dans la même
  proposition, ou pour tout un groupe (comme [« Peuvent lancer »](#droits-de-lancement-et--qui-peut-quoi-)). Il ne
  fait qu’ajouter des droits, n’en retire aucun et ne crée pas de rôle ; si le rôle a déjà le droit ou n’a pas encore
  de membres, la ligne le signale. Un droit de lancement n’approuve rien : le lancement n’est possible qu’une fois la
  définition approuvée et activée.
- **Modèles de documents** (en plus *Documents : gérer* dans l’app) : l’assistant recueille les documents souhaités et
  fait rédiger chaque modèle par l’**assistant de modèles** – à partir de la conversation et du concept métier :
  destinataire, texte avec espaces réservés, positions d’une table enfant, nom de fichier et, si vous souhaitez un envoi,
  l’e-mail (à, objet, texte). S’y ajoutent la table de base et, au besoin, le champ de classement (un champ fichier de
  la table de base qui accepte un PDF). L’aperçu montre pour chaque modèle un résumé (destinataire, nombre d’espaces
  réservés, positions, e-mail), la note de l’assistant de modèles et, sous **« Voir le contenu »**, le code source.
  Chaque modèle coûte une requête de l’assistant de modèles ; l’assistant · Concevoir ne voit que le résumé, jamais le
  contenu. **« Créer les modèles »** les crée **inactifs** ; vous les vérifiez dans l’éditeur de modèles avec un
  enregistrement d’exemple et y activez le modèle.
- **Données de test** (en plus *créer* par table) : l’assistant remplit des tables de l’app avec des enregistrements
  **inventés**, adaptés au concept métier, pour pouvoir essayer rapports, modèles et exécutions. L’étape est un
  **formulaire**, pas une conversation : les tables apparaissent dans l’ordre calculé par SAFT (cibles des liaisons
  d’abord), avec case à cocher, données de test existantes et **nombre** (par défaut 10, au plus 50 par table et 300
  par passage) ; en plus une **indication pour l’IA** (p. ex. « projets de 2026, la plupart en cours »). Seule une
  table **sans enregistrements** (pas même dans la corbeille) hormis des données de test est sélectionnable – pas de
  mélange avec des données réelles. Une table bloquée indique la raison : enregistrements présents, droit manquant,
  liaison obligatoire sans cible ou liaisons obligatoires en cercle. **« Créer des données de test »** s’exécute comme
  travail **Créer des données de test** : l’IA invente seulement des valeurs, dates réparties sur les douze derniers et
  les six prochains mois, valeurs de choix (p. ex. un statut) réparties, noms et adresses inventés. **SAFT fixe les
  liaisons** – vers des données de test de la table cible, sinon vers des enregistrements existants que vous voyez
  (p. ex. les données de base d’une table *Statut*) ; les champs de personne vous reçoivent, SAFT attribue les
  numérotations. Chaque enregistrement est contrôlé et enregistré comme à la main (champs obligatoires, règles de table,
  plugins, droits de ligne, journal des modifications) ; les lignes erronées retournent une fois à l’IA pour correction,
  ce qui échoue encore est ignoré et cité sous « … lignes ignorées ». La liste d’une table affiche **« Contient N
  enregistrements de test de « Concevoir l’app » »**, l’enregistrement « Enregistrement de test de « Concevoir l’app » ».
  **« Supprimer les données de test »** (en plus *supprimer* par table) supprime toutes les données de test de l’app
  **définitivement**, aussi de la corbeille et même modifiées ; un enregistrement de test vers lequel pointe entre-temps
  un enregistrement réel est conservé et signalé. Les données de base liées restent intactes.
- **Dernière application :** si le brouillon d’une étape est vide, l’aperçu montre la dernière proposition appliquée
  avec « Dernière application le … » – pour le modèle de données les tables et champs créés (pour une nouvelle app
  avec diagramme), pour les modèles avec un lien vers l’éditeur de modèles. L’étape Menus montre à la place
  l’arborescence actuelle.
- **Nouvelle app :** l’aperçu montre le nom et le préfixe, le modèle de données sous forme de diagramme et, par table,
  les champs avec type, liaison (`→ table`), formule (`= …`) ou valeurs de sélection. **Rien n’est créé dans la base de
  données.** **« Créer l’app »** demande le nom et le préfixe (un autre préfixe renomme les tables), traduit les
  libellés dans les autres langues et crée l’app : tables, tables de détail, menu avec modèle de données et un **rôle
  métier** avec tous les droits sur les nouvelles tables. L’app est ensuite **active**, vous y basculez et arrivez sur
  sa page « Concevoir l’app ». Qui n’est pas super-admin reçoit le rôle métier. Si la traduction échoue, l’app est
  créée quand même et une remarque en indique la raison.
- **Compléter une app existante :** l’assistant **ne fait qu’ajouter** – nouvelles tables et nouveaux champs dans des
  tables existantes (p. ex. une somme sur la nouvelle table enfant). Modifier, renommer et supprimer se font dans le
  concepteur de tables. L’aperçu ne montre que les nouveautés et les **étapes prévues**. **« Appliquer les ajouts »**
  sauvegarde l’app, traduit uniquement les nouveaux libellés et crée tables et champs ; le message indique ce qui est
  nouveau, p. ex. « App complétée : 2 tables, 1 champ. » Les ajouts comptent comme adaptation locale : une mise à jour
  ultérieure de l’app les conserve. Si l’app a changé depuis la proposition, SAFT ne l’applique pas ; demandez alors à
  l’assistant de la vérifier à nouveau.
- **Appliquer** s’exécute comme travail **Appliquer le modèle de données** (traduire, puis créer) avec progression sur
  la page. Le bouton du même nom sous la proposition dans la conversation ouvre le même dialogue.
- **Brouillons :** une session n’est visible que pour la personne qui l’a commencée. Pour une nouvelle app, vos
  brouillons figurent à gauche ; **Nouveau brouillon** recommence, la corbeille supprime la conversation, le brouillon
  et le concept métier du brouillon. Pour une app existante, la page ouvre votre dernière conversation sur cette app.
  Les brouillons ouverts de l’ancien « Concevoir avec l’IA » figurent ici comme brouillons après la mise à jour, avec
  une remarque ; leurs souhaits de rapports sont abandonnés.
- **Ensuite**, vous modifiez l’app comme toute autre – à la main dans le concepteur de tables ou par table avec
  **« Adapter avec l’IA »**, les rapports avec l’assistant de l’éditeur de rapports. Celui-ci connaît le concept métier
  de l’app si vous y avez *Assistant IA : concevoir l’app*, et crée un rapport qui y est décrit quand vous le
  demandez – un par demande.
- **Protection des données et coûts :** l’IA reçoit votre description, le concept métier, le brouillon, les noms des
  tables et champs de l’app et la structure des tables partagées d’autres apps – jamais d’enregistrements. Le concept
  métier et l’état de l’app sont mis en cache, ce qui rend les questions suivantes moins chères. Chaque question
  compte dans la limite journalière et figure dans le journal des modifications.

**Exporter :** télécharge l’app sous forme de **définition d’app** (fichier `<préfixe>-<version>.saft-app.json`, format
`saft-app/1` ; droit *Apps : exporter*). Toujours inclus : les tables avec champs, règles et détails, les liaisons de
tables et les menus de l’app ; au choix : rapports (partagés et propres), rôles avec droits, tâches planifiées, modèles de
documents, règles, traitements et processus et manuel. Jamais inclus : enregistrements, papier à lettres, identifiants des connexions de base de données (tables connectées seulement
comme référence), menus, rôles et tâches système. Chaque objet porte sa clé stable afin qu’une app installée puisse être
mise à jour plus tard. SAFT vérifie la cohérence du fichier avant le téléchargement ; l’export figure dans le journal des modifications.
Dans les évaluations, « créé/modifié le et par » sont inclus ; les filtres sur des **personnes précises** – aussi sur des champs utilisateur – ne sont pas exportés (les utilisateurs n’existent que dans cette installation), « c’est moi », « est vide » et « n’est pas vide » restent. Les champs utilisateur sont inclus comme type de champ, jamais avec des valeurs. Si l’app contient des champs utilisateur, le paquet indique la version minimale de SAFT (`saft_min`, 0.12.0) ; un paquet pour une version plus récente est refusé avec un message. Les **règles, traitements et processus** sont inclus avec leur **version approuvée** (à partir de SAFT 0.18.0, `saft_min`) ; la boîte de dialogue nomme sous la sélection une définition sans approbation et la laisse de côté, les définitions personnelles et les propositions de l’assistant n’en font jamais partie. **Interfaces :** les partages de tables et de champs et la version de l’interface sont inclus. Ce que l’app utilise
d’autres apps figure sous `requires` (app, version, tables, champs utilisés). Les rôles n’emportent des tables d’autres
apps que le droit de lecture sur les tables partagées ; les autres droits hors de l’app n’appartiennent pas à la
définition.

**Installer :** **« Installer une app … »** en haut de la page (droit *Apps : installer*) téléverse un tel fichier et
affiche un **aperçu** : nom, version et préfixe, ce qui sera créé, obstacles (en rouge) – p. ex. si l’app ou une table de
même nom existe déjà –, remarques (en jaune) et le diagramme des tables. L’installation se fait comme :

- **nouvelle app (telle qu’exportée)** – avec les mêmes clés stables afin qu’elle puisse être mise à jour plus tard ;
  une app déjà installée est refusée.
- **copie (nouveau nom et préfixe)** – p. ex. une copie de test sur le même système : les tables reçoivent le nouveau
  préfixe (`lager_artikel` → `lager2_artikel`), de même que toutes les références à elles (liaisons, sommes dans les
  formules, rapports, menus, droits sur les données des rôles, table de base et sections comme `{{#lager_positionen}}`
  dans les modèles de documents) ; toutes les clés sont nouvelles.

L’app est créée **désactivée** – la vérifier, puis l’activer. Les règles, traitements et processus sont créés **inactifs et sans approbation** – les vérifier et les approuver sous *Automatisation* ; le résultat nomme les erreurs de contrôle comme remarques. Leurs droits de démarrage suivent les rôles ; si un rôle reçoit le préfixe, les destinataires dans les déroulements le suivent. Si la clé d’une règle, d’un traitement ou d’un processus (p. ex. `mahnlauf`) existe déjà dans une autre app, l’installation est empêchée ; une copie ajoute le nouveau préfixe devant (`lager2_mahnlauf`), aussi dans les appels d’autres processus et les droits de démarrage. Les droits système d’un rôle du paquet ne sont pas repris (remarque dans l’aperçu, lors de la mise à jour dans
le plan de modifications). Si un nom de rôle est déjà pris, le rôle reçoit le préfixe
de l’app (p. ex. `vertrieb-lager2`) ; les rapports appartiennent à la personne qui installe ; les champs de fichiers
arrivent sans fichiers. Des plugins manquants n’empêchent pas l’installation ; la colonne **Remarques** les nomme jusqu’à
leur installation. Les **tables connectées** sont créées inactives : s’il existe une connexion de même nom, elles lui
sont attribuées et comparées avec la base de données, sinon elles restent sans connexion (voir
[Connecteur de tables](#10-connecteur-de-tables), « Sans connexion »). Si la création échoue en cours de route, l’app
reste désactivée et peut être retirée avec « Retirer … ». L’état installé est enregistré comme **état de référence**
(colonne **Installée**, p. ex. « Installée : 1.2 le 20.11.2026 ») – base de la future mise à jour. L’installation figure dans le journal des modifications.

**Interfaces requises :** si l’app utilise des tables d’autres apps, l’aperçu les liste sous « Utilise des interfaces
d’autres apps » (p. ex. « Gestion de stock › lager_artikel (champs : artikelnummer, bezeichnung) »). Si une telle table
manque ou si elle ou un champ utilisé n’est pas partagé, l’installation est empêchée – installer ou partager d’abord
l’autre app. Si l’autre app est désactivée ou si son interface a une autre version (mais les champs sont là), il n’y a
qu’une remarque. Une copie continue de renvoyer à la même table de l’autre app ; elle reprend ses propres partages,
avec la version 1.

**Mettre à jour :** **« Mettre à jour … »** (menu d’actions de l’app, droit *Apps : mettre à jour*) amène une app
installée à l’état d’un fichier plus récent de la même app. Le principe :

```
Développement (source) ──Exporter──▶ fichier 1.0 ──« Installer une app », nouvelle──▶ Production
        │ continuer à développer                                                    ▲
        └──────────────Exporter──▶ fichier 1.1 ────────« Mettre à jour … »────────────┘
```

- SAFT reconnaît **la même app** à sa **clé d’app**, chaque objet (table, champ, rapport, menu, rôle …) à sa propre clé
  – pas à son nom. Un champ renommé reste ainsi le même champ, les données restent.
- Seule une app **issue de la même source** peut donc être mise à jour : installée comme « nouvelle app (telle
  qu’exportée) », avec les mêmes clés. Une **copie** (nouveau nom et préfixe) reçoit de nouvelles clés et devient une
  app indépendante – elle ne se met à jour qu’à partir de ses propres exports, jamais l’original à partir d’une copie ou
  l’inverse. Développer une version de test qui mettra ensuite à jour l’original demande un second système (test) sur
  lequel l’app est installée comme nouvelle app.
- **Ne jamais modifier les clés à la main :** si l’on remplace la clé d’app dans le fichier, toutes les tables du
  fichier apparaissent comme nouvelles et toutes celles de l’app installée comme « supprimées dans le paquet » – la mise à
  jour les désactiverait ou (sur choix) les supprimerait avec leurs données.

**Le plan de modifications** compare trois états : l’**état de référence** (dernière installation ou mise à jour,
colonne « Installée »), l’**état actuel** dans SAFT et le **paquet**. Ce que seul le paquet modifie est repris ; ce qui
n’a été adapté que dans SAFT reste ; si les deux ont modifié la même propriété différemment, c’est un **conflit** – non
présélectionné, sans choix l’état dans SAFT reste. Les tables et champs créés dans SAFT depuis l’état de référence et
absents du paquet figurent sous « Seulement dans SAFT, reste inchangé » et ne sont jamais retirés. Une app sans état de
référence (créée ici) peut aussi être mise à jour ; chaque écart est alors un conflit.

**Règles, traitements et processus lors de la mise à jour :** si le paquet modifie un déroulement, une nouvelle version est créée comme **brouillon** ; la version approuvée continue jusqu’à ce que quelqu’un approuve le brouillon. Si une définition manque dans le paquet, elle est désactivée (présélectionné) ; la suppression est une étape distincte et destructive, bloquée tant que des instances sont ouvertes – les instances et le journal restent même alors. Une définition avec la même clé dans SAFT est reprise comme décrit ci-dessous. Les **personnes désignées** comme destinataires ne valent que dans une installation : l’export les omet (la boîte de dialogue cite les définitions concernées), à l’installation vous choisissez à nouveau les destinataires, et lors de la mise à jour les personnes de votre installation restent à leur étape.

**Même nom dans SAFT :** si le paquet apporte une table, un champ, un rôle ou une entrée de menu qui existe déjà dans SAFT
sous le même nom (créé à la main, pas issu du paquet), l’objet est **repris** (étape « existe déjà dans SAFT –
reprendre », sûre, présélectionnée) : il reçoit la clé de l’app, les données et les références (droits sur les lignes,
formules, rapports) restent. Les autres écarts – p. ex. libellé, obligatoire, valeurs de choix ou droits d’un rôle –
apparaissent comme conflit ; sans choix, l’état dans SAFT reste. Si un champ du même nom ne convient pas (autre type,
lien vers une autre table, réglages que les données ne supportent pas) ou si une table du même nom appartient à une
autre app, la mise à jour est **bloquée** : le plan indique la raison sous « Impossible », rien n’est exécuté ni
sauvegardé. Renommez le champ dans SAFT et mettez à jour à nouveau. Si le nom d’un nouveau rôle existe hors de l’app, il
reçoit le préfixe de l’app, comme lors de l’installation.

L’**aperçu** indique les versions, les empêchements (p. ex. fichier d’une autre app, interface manquante) et les
remarques (p. ex. pas de version plus récente) et liste les étapes avec leur classement :

| Classement | Signification | Exemples |
|---|---|---|
| sûr (présélectionné) | aucune donnée touchée | nouvelle table ou nouveau champ, libellé, propriétés, nouvelles valeurs de choix, ordre |
| délicat (présélectionné) | données ou processus existants touchés, rien n’est perdu | changement de type avec valeurs, nom technique, obligatoire ou unique avec données existantes, règles du champ enfreintes par des valeurs existantes, formule, valeurs de choix supprimées, règles de table, désactivation ; retirer des droits d’un rôle (avec nombre de personnes), renommer un rôle, menu dans un autre groupe, cible d’une liaison de tables, activer l’écriture sur une table connectée ; retirer un rapport, un menu, une liaison de tables, une tâche ou un rôle sans membres |
| destructif (non présélectionné) | des données ou des accès sont perdus | supprimer un champ ou une table avec données, retirer un rôle avec membres – seulement avec une confirmation supplémentaire |

Si un champ ou une table avec données manque dans le paquet, il est d’abord seulement **désactivé** (les données
restent) ; la suppression est une étape à part. Sans données, il est supprimé directement. **Impossibles** (avec motif)
sont les modifications que le Concepteur de tables refuserait – p. ex. un changement de type qui perdrait des valeurs
(p. ex. « 1 valeur dépasse 30 caractères ») – et les modifications d’interfaces utilisées par d’autres apps. Sont aussi mis à jour les **liaisons de tables, rapports, menus, rôles, tâches, modèles de documents, le manuel et les tables connectées** –
par propriété (p. ex. « Rapport … : nom A → B », « Menu … : groupe A → B », « Rôle … : droits : + …, − … ») :

- **Rôles :** les droits et menus masqués changent par différence ; les droits hors de l’app restent. Un nouveau rôle
  dont le nom est déjà pris reçoit le préfixe de l’app.
- **Rapports :** les nouveaux appartiennent à la personne qui met à jour ; les rapports personnels d’autres restent
  intacts.
- **Menus :** le groupe est reconnu à sa clé – un groupe renommé ne déplace pas ses entrées.
- **Modèles de documents :** contenu, destinataire, nom de fichier, classement et actif, propriété par propriété. Un
  modèle retiré du paquet est supprimé ; les documents déjà générés restent auprès de leurs enregistrements (remarque
  avec le nombre).
- **Impossible :** retirer une liaison de tables qu’utilise un rapport qui reste ou un groupe de menu avec des entrées
  qui restent, de même qu’une tâche de type inconnu (p. ex. d’un plugin manquant) ou sans sa table ou connexion.
- **Tables connectées :** seulement le côté SAFT (libellés, propriétés des colonnes, droits d’écriture, export) ; la
  mise à jour ne modifie pas source, connexion et clé (remarque). Si l’une manque dans le paquet, elle est seulement
  désactivée.

S’il n’y a rien à faire, le bouton s’appelle **« Fermer »** – rien n’est sauvegardé et aucun nouvel état de référence
n’est enregistré.

**Exécution :** une sauvegarde est faite d’abord ; puis les étapes choisies passent par les opérations du Concepteur de
tables avec toutes les règles de protection (tables connectées, nouvelles tables et champs, modifications, partages, liaisons de tables, rapports, menus, rôles,
tâches, modèles de documents, manuel, enfin retrait, désactivation et suppression). Ensuite le paquet est le nouvel état de référence et sa version la version de l’app. Si une étape échoue,
la mise à jour s’arrête et indique combien d’étapes ont déjà été exécutées et où se trouve la sauvegarde ; choisir à
nouveau le même fichier ne montre que le reste. La mise à jour figure dans le journal des modifications.

**Désactiver et activer :** dans le menu d’actions (trois points) d’une app ; droit *Apps : gérer*. Une app désactivée
disparaît pour tous sauf le super-admin : plus dans le sélecteur, ni menus, analyses ou tuiles, aucun accès à ses tables
(ni par des liens, analyses ou exports) ; ses tâches planifiées sont ignorées (avec mention). Données, rôles et droits
restent inchangés – activer rétablit tout. Le super-admin la voit dans le sélecteur avec la mention « (inactive) »,
p. ex. pour construire une nouvelle app avant de la publier.

**Retirer (avec contenu) :** uniquement le **super-admin** – il n’existe pas de droit pour cela, il ne peut donc être
attribué à aucun rôle – et uniquement pour une app **désactivée**. **« Retirer … »** dans le menu d’actions demande deux
fois :

1. **Aperçu :** ce qui est définitivement supprimé (tables avec nombre d’enregistrements et leurs fichiers, connexions
   du Connecteur de tables – la table externe reste –, entrées de menu, analyses, liaisons de tables, tâches, rôles avec
   nombre de personnes, manuel), qui n’aura ensuite plus aucune app et ce qui empêche le retrait (p. ex. des plugins qui
   ont besoin de tables de l’app – ils doivent d’abord être désinstallés). Case « vérifié ».
2. **Confirmer :** saisir le nom de l’app.

Le retrait est alors seulement **planifié** : il s’exécute au plus tôt **10 minutes** plus tard – automatiquement avec un
planificateur, sans cron (p. ex. hébergement web) via **« Retirer maintenant »**, qui apparaît une fois le délai écoulé.
D’ici là, **« Annuler le retrait »** revient en arrière ; l’app ne peut être activée qu’après l’annulation. À
l’exécution, SAFT sauvegarde d’abord la base de données et les fichiers (comme `db:backup`, nom de la sauvegarde dans le
message), puis supprime tâches, analyses, liaisons, menus, rôles, tables avec données et fichiers, le manuel et l’app ;
l’app actuelle et la disposition du tableau de bord des personnes sont nettoyées. Si une étape échoue, la planification
reste avec le message (statut *Échec du retrait*) ; une nouvelle tentative reprend. Planification, annulation et retrait
figurent dans le journal des modifications.

**Sauvegardes par app :** **« Sauvegardes »** dans le menu d’actions d’une app (droit *Apps : sauvegarder*) liste les
sauvegardes des données de cette app : moment, type (planifiée, manuelle, avant mise à jour, avant suppression, avant restauration),
enregistrements, fichiers, taille, version de SAFT et auteur. Une sauvegarde contient toutes les tables du concepteur de
tables de l’app avec leurs enregistrements (corbeille comprise), les fiches et contenus de leurs fichiers et documents
générés ainsi que la structure de l’app pour comparaison – mais pas les champs calculés (ils sont recalculés), les
tables connectées, les états des données, le journal des modifications ni les autres apps. Format `saft-appdata/1`, un
fichier ZIP par sauvegarde sous `storage/backups/apps/<identifiant de l’app>/`, lisible uniquement par le serveur web.

- **« Sauvegarder maintenant »** lance la sauvegarde comme [travail](#travaux) ; les petites apps sont prêtes en
  quelques secondes, sinon la page du travail s’ouvre avec l’avancement.
- **Pendant la sauvegarde, l’app est en lecture seule pour tous :** lecture, rapports et export continuent ; qui
  enregistre reçoit « L’app est en cours de sauvegarde … » et enregistre à nouveau après la sauvegarde – les saisies
  restent dans le formulaire. Personne ne modifie la structure de l’app (tables, champs) pendant ce temps, les imports,
  modifications groupées et autres travaux d’écriture de l’app ne démarrent pas, ses tâches s’exécutent à la prochaine
  échéance. Les autres apps ne sont pas concernées. Si un travail d’écriture de l’app est déjà en cours au départ, la
  sauvegarde ne commence pas.
- **Télécharger** et **Supprimer** uniquement pour le super-admin : les sauvegardes contiennent toutes les données
  personnelles de l’app. Les deux sont consignés dans le journal des modifications.
- **Planifiée** via la tâche [Sauvegarder l’app](#12-tâches-planifiées) (par défaut tous les jours pour toutes les
  apps). **Avant la mise à jour et la suppression**, SAFT crée en plus de la sauvegarde complète une sauvegarde de l’app.
- **Conservation :** les sauvegardes planifiées selon les valeurs de la tâche, les autres par app au moins 5 et sinon
  90 jours.

**Restaurer** (super-admin uniquement) ramène les données de l’app à l’état d’une sauvegarde. Le travail dans les
autres apps depuis la sauvegarde est conservé, de même que la structure de l’app, le journal des modifications et les
compteurs des séries de numéros.

1. **« Restaurer … »** sur une sauvegarde vérifie d’abord sans rien modifier (pour les grandes apps sur la page du
   travail, d’où **« Ouvrir l’aperçu »** ramène). L’**aperçu** montre par table les enregistrements aujourd’hui et dans
   la sauvegarde et combien seront modifiés, reviennent (supprimés définitivement depuis) et seront supprimés (nouveaux
   depuis), ainsi que des remarques et les **modifications depuis la sauvegarde** par personne et table – ce travail
   sera perdu. Case « vérifié ».
2. **Confirmer :** remarque sur le verrou, qui a écrit dans l’app ces 15 dernières minutes, saisir le nom de l’app.

Déroulement et règles :

- **L’app est verrouillée pour tous pendant la restauration**, y compris pour le super-admin : ses tables affichent
  « Restauration en cours », ses entrées de menu sont masquées, les rapports et tuiles sur ses données en indiquent la
  raison, aussi dans d’autres apps. Si un import ou un autre travail d’écriture de l’app est encore en cours, la
  restauration l’attend jusqu’à 10 minutes.
- **L’état actuel est d’abord sauvegardé** (type « avant restauration »). Si l’import échoue ou si le travail est
  annulé, SAFT réimporte automatiquement cet état ; le travail se termine alors par « échoué, l’état précédent a été
  réimporté ». Si cela échoue aussi, l’app reste verrouillée, les super-admins reçoivent un message et
  l’administration système réimporte une sauvegarde avec `app:restore … --recover`.
- **Rapprochement plutôt que remplacement :** les enregistrements sont modifiés, insérés ou supprimés selon leur numéro
  (id) ; les identiques restent intacts. Les références d’autres apps vers des enregistrements existants sont donc
  conservées. Si une autre app (ou une table nouvelle depuis) renvoie à un enregistrement qui serait supprimé, la
  restauration n’est pas possible – l’aperçu indique l’endroit. Si la sauvegarde renvoie à un enregistrement d’une autre
  app qui n’existe plus, la référence est vidée et citée dans le rapport.
- **Structure modifiée depuis :** les champs sont associés par leur identifiant, les champs renommés retrouvent leurs
  valeurs. Les champs et tables supprimés sont abandonnés, les nouveaux champs gardent leur valeur dans les
  enregistrements existants. Sont des obstacles : un champ obligatoire nouveau depuis pour des enregistrements qui
  reviennent, des valeurs qui ne correspondent plus au type du champ et des doublons dans un champ devenu unique.
- **Sans règles ni notifications :** c’est une restauration, pas une modification métier. Valeurs par défaut,
  contrôles des plugins, e-mails et webhooks ne s’exécutent pas ; les champs calculés sont recalculés ensuite. Les
  nouveaux enregistrements ne reçoivent jamais un numéro déjà attribué ; les séries de numéros ne reculent pas.
- **Journal :** par table une entrée « restaurée depuis la sauvegarde … » avec les chiffres, visible dans l’historique
  de chaque enregistrement comme ligne « Restauré depuis la sauvegarde du … ». **Annuler** dans l’historique et pour les
  modifications multiples n’est plus possible pour les entrées antérieures à la restauration. La page du travail
  affiche le rapport.
- Les fichiers reviennent si la sauvegarde les contient ; les fichiers sans référence sont supprimés plus tard par
  *Nettoyer les fichiers*.

Les sauvegardes complètes antérieures aux sauvegardes par app ne
s’exploitent qu’à la main : les restaurer dans une base auxiliaire vide, y faire pointer SAFT et y sauvegarder l’app.

**Après la mise à jour :** les installations existantes reçoivent une app « Données existantes » avec toutes les
tables, menus, rapports, rôles et tâches existants ; les menus, rôles et tâches système restent sans app. Les nouvelles
installations commencent sans app ; les données de démo créent chacune leur propre app (Boutique, Entrepôt, Recherche). « Données existantes » se répartit avec « Déplacer vers une autre
app » (ci-dessus).

**Droits par ligne dans la démo École de musique :** la démo *École de musique* (à partir de la version 1.7) montre
les droits par ligne sur un exemple complet. La table *Enseignants* a le champ utilisateur **Compte utilisateur** ; le
rôle **Lehrperson** (enseignant) ne voit que ses propres cours (`lehrperson.benutzer = user()`), leurs leçons,
inscriptions et présences (`master(…)`), les élèves inscrits (`exists(musikschule_anmeldungen, …)`) et sa propre fiche
d'enseignant ; il peut saisir les présences et ne voit ni factures, ni paiements, ni contrats de location, ni personnes
de contact. Dès la version 1.8, le rôle a aussi les droits *Horaire* et *Saisir les présences* du plugin *École de
musique : planification* ; les deux pages ne montrent alors que son propre enseignement. Le seeder de la démo crée pour chaque enseignant un utilisateur `prenom.nom@musikschule.example` avec les
rôles *benutzer* et *Lehrperson* et l'inscrit dans la fiche de l'enseignant. Dès la version 1.17 s’y ajoute le rôle
*Schulleitung* (direction) avec l’utilisateur `schulleitung@musikschule.example` : il lit tout, gère la planification
de l’enseignement (cours, leçons, enseignants, salles, semestres), voit les finances en lecture seule et décide du
report de paiement. Le mot de passe vient de
`DEMO_USER_PASSWORD` dans le `.env`, sinon il est aléatoire. Sans se connecter comme enseignant : **Afficher en tant que
rôle …** avec *Lehrperson* et comme personne p. ex. *Luca Moretti* (voir *Afficher en tant que rôle et personne* au [chapitre 2](#2-rôles-et-droits)).

## 16. Documents

SAFT génère des documents tels que factures et lettres en PDF. Mise en forme et contenu sont séparés :

- **Papier à lettres** (**Administration → Application → Papier à lettres**) : arrière-plan ou en-tête avec logo,
  police, couleurs, marges et expéditeur – une fois pour l’installation, au besoin avec des écarts par app.
- **Modèles de documents** (**Administration → Application → Modèles de documents**) : ce qui figure sur le papier à
  lettres – destinataire, objet, positions, totaux, textes – avec des espaces réservés pour les champs d’un
  enregistrement.

Les documents se créent dans la ligne d’un enregistrement avec l’icône **« Créer un document »** – par les personnes
ayant le droit *Documents: générer* dans l’app (voir [manuel de l’utilisateur, section 4.10](USER_GUIDE.fr.md#410-créer-des-documents)).
Pour plusieurs enregistrements à la fois, elles cochent les lignes et choisissent **« Créer des documents »** dans
l’en-tête du tableau – un PDF avec tous les documents ou un ZIP. Cela s’exécute comme [travail](#travaux) sans
limite ; l’administration système peut en fixer une avec `DOCUMENTS_BATCH_MAX`.

### Papier à lettres

**Pour qui il s’applique :** En haut, sous **Papier à lettres pour**, choisissez **Toutes les apps (installation)** ou
une app. Le papier à lettres de l’installation s’applique à toutes les apps. Une app ne définit que ses **écarts** :
les champs vides reprennent la valeur de l’installation, affichée en gris – l’école de musique peut ainsi avoir son
propre logo et reprendre tout le reste. **Supprimer les écarts** (seulement pour une app) efface les paramètres et
fichiers de l’app ; le papier à lettres de l’installation s’applique alors de nouveau. Si une app est supprimée, son
papier à lettres l’est aussi.

**Droits :** Le papier à lettres de l’installation est modifié par qui a *Paramètres globaux: modifier* ; celui d’une
app par qui a, dans cette app, le droit *Documents: gérer* (par un rôle de l’app, voir
[chapitre 15](#15-apps-applications-métier)).

| Section | Paramètres |
|---|---|
| **Papier à lettres** | **Papier à lettres première page (PDF)** et **Papier à lettres pages suivantes (PDF)** ; sans PDF, **Logo** et **Hauteur du logo** |
| **Police et couleurs** | Police maison **normale**, **grasse** et **italique** (.ttf) ; **Couleur primaire**, **Couleur secondaire**, **Couleur du texte** |
| **Mise en page** | Marges en mm pour **Première page** et **Pages suivantes** ; **Champ d’adresse** à gauche ou à droite ; **Ligne d’expéditeur** |
| **Expéditeur** | Entreprise, adresse, numéro TVA, IBAN, contact – figurent dans l’en-tête et sont disponibles comme espaces réservés dans les modèles. En dessous, **Pour la QR-facture** : rue, numéro, NPA, localité, pays et QR-IBAN (voir [QR-facture](#qr-facture)) |
| **Archivage** | **PDF/A-3b** (activé par défaut) ; pour une app : *comme l’installation*, *activé* ou *désactivé* |

### Papier à lettres en PDF

Le papier à lettres est le plus fidèle lorsqu’il est fourni déjà mis en page en PDF (p. ex. depuis InDesign, Affinity
ou Word). SAFT le place sous chaque page : la page 1 du fichier sous la première page, la page 2 sous les pages
suivantes. Un fichier propre aux pages suivantes remplace la page 2 ; sans l’un ni l’autre, les pages suivantes restent
vierges. À l’enregistrement, SAFT vérifie le fichier : un PDF illisible (p. ex. chiffré) est refusé ; une remarque
apparaît s’il n’est pas au format A4 ou – avec PDF/A – s’il contient probablement des transparences (ombres, surfaces
semi-transparentes). Exporter un tel papier à lettres sans transparence, p. ex. en PDF/X-1a ou PDF/A.

Les **marges** de la mise en page déterminent où se trouve le texte – les choisir de sorte qu’il ne déborde pas sur le
logo, les lignes ou le pied de page du papier à lettres. SAFT place le pied de page avec **Page x / y** en bas à droite.

### Sans papier à lettres PDF : en-tête avec logo

Sans PDF, SAFT place sur la première page un **en-tête** simple avec logo et expéditeur (entreprise, adresse, contact) –
du côté **opposé au champ d’adresse** : champ d’adresse à droite (Suisse), en-tête à gauche ; champ d’adresse à gauche
(DIN 5008), en-tête à droite. Si l’en-tête descend plus bas que la marge supérieure, le contenu commence en dessous.

- **Logo :** SVG, PNG ou JPEG, 1 Mo au plus. Un SVG est nettoyé à l’enregistrement (sans scripts ni références
  externes) ; convertir son texte en tracés, sinon il apparaît dans la police par défaut. Supprimer d’abord l’espace
  vide autour du dessin, sinon le logo n’est pas aligné sur l’expéditeur. SAFT intègre les grandes images réduites à
  1000 pixels de large.
- **Hauteur du logo :** 5 à 40 mm, 15 mm par défaut. La largeur découle des proportions, au plus 80 mm – un logo plus
  large est réduit en conséquence.
- Les logos PNG et GIF nécessitent l’extension PHP **gd** ; si elle manque sur le serveur, une remarque l’indique à
  l’enregistrement (voir [Appendix C, section 1](INSTALL_PRODUCTION.md#1-what-the-server-must-offer)).

### Police, couleurs et champ d’adresse

- **Police maison :** fichier TrueType (.ttf) ; sa licence doit autoriser l’intégration dans des PDF. SAFT vérifie au
  téléversement si le fichier est utilisable. Gras et italique sont facultatifs – s’ils manquent, la police normale
  apparaît. Sans police maison : DejaVu Sans.
- **Couleurs :** La **couleur primaire** colore les titres et en-têtes de tableau, la **couleur secondaire** la ligne
  d’expéditeur, les lignes, le pied de page et les petits textes, la **couleur du texte** le texte courant.
- **Champ d’adresse :** à un emplacement fixe pour enveloppes à fenêtre – **à gauche** selon DIN 5008 (20 mm du bord
  gauche, 45 mm du bord supérieur), **à droite** selon l’usage suisse (118 mm et 50 mm). Au-dessus figure en petit la
  **ligne d’expéditeur** ; laissée vide, SAFT la compose à partir de l’entreprise et de l’adresse. Le contenu commence
  sous le champ d’adresse.

### PDF/A et page d’essai

**PDF/A-3b** est le format d’archivage à long terme : polices intégrées, profil de couleur inclus, rien depuis
Internet. Il est préréglé pour l’installation et peut être modifié par app.

**Page d’essai** (en haut à droite) télécharge un PDF de l’état **enregistré** – d’abord enregistrer, puis vérifier.
Il montre le champ d’adresse, la police, les couleurs, un tableau de positions sur deux pages (avec en-tête de tableau
répété) et du texte factice, afin que la première page et les pages suivantes soient visibles.

### Modèles de documents

Un modèle se rapporte à une **app** et à une **table de base**, p. ex. « Facture » à *Justificatifs*. La liste affiche
les modèles de l’app choisie dans la liste **App** au-dessus ; **Dupliquer** crée une copie à adapter. Les apps de démonstration apportent chacune un modèle :
**Rechnung** (facture) dans le magasin de guitares et **Semesterrechnung** (facture semestrielle) à l’école de musique. Si une app ou la table de base est supprimée, ses modèles le sont aussi.

| Champ | Signification |
|---|---|
| **Nom** | unique par app |
| **App**, **Table de base** | Le modèle s’applique aux enregistrements de cette table ; ses tables enfants (p. ex. positions) y sont disponibles |
| **Point de départ** | seulement à la création : *Vide*, *Lettre*, *Facture* ou *Fiche (tous les champs)*. SAFT le construit à partir des champs de la table de base dès qu’elle est choisie – *Facture* prend la première table enfant comme positions et les montants calculés comme totaux |
| **Nom de fichier** | sans `.pdf`, avec espaces réservés, p. ex. `Facture-{{belegnummer}}` ; SAFT remplace les caractères interdits par les systèmes de fichiers |
| **Langue depuis le champ** | un champ contenant `de`, `en`, `fr` ou `it` (p. ex. langue de correspondance) ; nombres, dates et valeurs de sélection apparaissent alors dans cette langue. Vide : la langue de la personne. Le texte fixe du modèle reste tel quel |
| **Dépôt dans le champ de fichiers** | un champ de fichiers de la table de base qui autorise le PDF : à la création, « Déposer dans le champ … » est présélectionné et le document s’ajoute à l’enregistrement comme nouveau fichier protégé en écriture (le dépôt requiert en plus le droit de modifier l’enregistrement). Vide : seulement télécharger |
| **Formats** | **PDF** (par défaut), **Word (DOCX)** ou **PDF et Word**. Avec les deux, on choisit le format à la création |
| **E-mail à** | adresse avec espaces réservés, p. ex. `{{kunde_id.email}}` ou `{{#kontaktperson}}{{email}}{{/kontaktperson}}{{^kontaktperson}}{{schueler.email}}{{/kontaktperson}}` ; plusieurs séparées par des virgules. Vide : pas d’envoi |
| **Réponse à** | facultatif : adresse pour les réponses (fixe ou avec espaces réservés), sinon l’adresse d’expéditeur |
| **Objet**, **texte de l’e-mail** | texte simple avec espaces réservés ; le PDF est joint. L’aperçu montre l’e-mail pour l’enregistrement d’exemple |
| **Actif**, **Ordre** | pour le choix lors de la création |
| **Destinataire (champ d’adresse)** | une ligne par ligne d’adresse avec espaces réservés ; les lignes vides sont omises. SAFT la place dans le champ d’adresse du papier à lettres, le contenu commence en dessous. Vide : pas de champ d’adresse |
| **Contenu (HTML)** | le texte du document en HTML avec espaces réservés, dans l’éditeur de code avec coloration ; les longues lignes sont renvoyées à la ligne. **« Indenter le HTML »** dispose le contenu comme les points de départ (tableaux et listes sur plusieurs lignes, une ligne par rangée, paragraphe ou titre, sections `{{#…}}` indentées) ; le document reste identique, il est enregistré avec « Enregistrer ». Les propositions des assistants arrivent déjà indentées ainsi |

**Droits :** Les modèles peuvent être modifiés par qui a, dans l’app, le droit *Documents: gérer* ; la liste n’affiche
que ces apps. Les espaces réservés n’affichent que ce que la personne peut lire (voir plus bas).

**Version Word :** Si le modèle autorise Word, un fichier DOCX à retravailler est créé à partir du même contenu : en-tête
avec logo et expéditeur (au lieu d’un papier à lettres PDF, que Word ne reprend pas en arrière-plan), champ d’adresse au
même endroit, tableaux avec les formats des classes (`positionen` avec en-tête répété, `summe`, couleurs), numéros de
page dans le pied de page ; police Arial. Un logo SVG et la QR-facture n’existent que dans le PDF. Les fichiers Word sont
seulement téléchargés – jamais déposés ni envoyés par e-mail : le PDF reste la version qui fait foi. Dans l’action
groupée, ils arrivent dans un ZIP. L’historique indique « Document généré » avec le format DOCX.

**Envoi par e-mail :** Qui a en plus *Documents : envoyer* dans l’app voit à la création l’interrupteur **« Envoyer par
e-mail »** – individuellement avec destinataire, objet et texte modifiables et « Copie à moi », dans l’action groupée
pour chaque enregistrement à l’adresse du modèle. Après l’installation, personne sauf le super-admin n’a ce droit ; il
est attribué délibérément, car les e-mails quittent l’organisation. Les documents envoyés sont déposés si le modèle a un
champ de fichiers et que la personne peut modifier l’enregistrement. Si l’adresse vient d’une liaison
(`kunde_id.email`), la personne doit pouvoir lire la table liée – sinon elle reste vide. Serveur de messagerie :
[chapitre 7](#7-paramètres-globaux).

**Assistant IA :** Avec le droit *Assistant IA : Documents* dans l’app, le bouton **Assistant** en haut à droite ouvre
le panneau **« Décrire le modèle »** à côté du formulaire (choisir d’abord l’app et la table de base) – p. ex. « Rappel avec positions ouvertes et paiement à 10
jours », puis « ajouter une colonne rabais ». Une proposition remplace destinataire, contenu et nom de fichier (à la
création aussi le nom) et, si vous souhaitez un envoi par e-mail, le destinataire, l’objet et le texte de l’e-mail ; l’aperçu l’affiche aussitôt ; elle n’est enregistrée qu’avec le modèle. **Annuler** rétablit
l’état d’avant, **Recommencer** démarre une nouvelle conversation. Dans l’historique, l’IA laisse une courte note, p. ex. quand un
montant demandé manque comme champ calculé dans la table. Seuls la description, le modèle et les champs de la table de
base, de ses liaisons et tables enfants sont transmis au fournisseur (valeurs de choix seulement avec « Transmettre les
valeurs des champs de sélection ») – jamais d’enregistrements. Les erreurs de vérification et les remarques PDF
(p. ex. flexbox) retournent une fois à l’IA pour correction. Configuration, limite journalière et journal comme pour
les autres assistants ([chapitre 13](#13-fonctions-ia)). Les nouveaux modèles commencent dans l’app choisie
dans la liste.

**Mise en forme :** Police, couleurs, en-tête et pied de page viennent du papier à lettres. Le modèle utilise pour
cela des classes : `primaer`, `sekundaer` (couleurs), `klein` (petit), `fett` (gras), `rechts` (à droite) ; un tableau
avec la classe `positionen` reçoit un en-tête coloré répété sur chaque page, une ligne avec la classe `summe` un trait
au-dessus. Colonnes et mises en page se construisent avec des tableaux (largeurs avec `width="40%"`) ; le PDF
n’affiche pas flexbox, grid, `float` ni `position`. Images seulement intégrées (`data:image/…`), rien depuis Internet.

### Espaces réservés

Un espace réservé entre doubles accolades affiche la valeur **comme dans SAFT** : nombre avec séparateur de milliers,
date, libellé de la valeur de sélection, affichage de la liaison – dans la langue du document. Le **choix des
champs** à côté de l’aperçu insère les espaces réservés au curseur d’un clic, dans le destinataire ou dans le contenu.

| Écriture | Signification |
|---|---|
| `{{belegnummer}}` | champ de la table de base |
| `{{verantwortlich}}`, `{{verantwortlich.email}}` | champ utilisateur : nom de la personne (utilisateur supprimé comme dans la liste) ou son e-mail, p. ex. comme destinataire d’un e-mail |
| `{{kunde_id}}`, `{{kunde_id.ort}}` | affichage de la liaison ou champ de l’enregistrement lié (jusqu’à trois étapes, p. ex. `{{kunde_id.firma_id.ort}}`) |
| `{{#gitarren_buchungen}} … {{/gitarren_buchungen}}` | répéter pour chaque enregistrement enfant (p. ex. une ligne de tableau par position), dans l’ordre de saisie ; à l’intérieur, les champs de la table enfant |
| `{{#bemerkung}} … {{/bemerkung}}` | seulement si le champ a une valeur (oui/non : si oui) |
| `{{^gitarren_zahlungen}} … {{/gitarren_zahlungen}}` | seulement s’il n’y en a pas ou si le champ est vide |
| `{{absender.firma}}`, `{{absender.iban}}` | expéditeur du papier à lettres : `firma`, `adresse`, `mwst`, `iban`, `kontakt` |
| `{{heute}}` | date de génération |

Les **formats** suivent une barre verticale et commencent par une majuscule – ainsi SAFT ne les confond jamais avec un
champ :

| Format | Résultat |
|---|---|
| `{{summe \| CHF}}` | montant à deux décimales : 1 234,50 |
| `{{menge \| Zahl}}`, `{{menge \| Zahl:2}}` | nombre tel qu’enregistré ou avec le nombre de décimales |
| `{{datum \| Datum}}`, `{{datum \| DatumLang}}` | 22/11/2026 ou 22 novembre 2026 |
| `{{bemerkung \| Zeilen}}` | conserver les sauts de ligne (texte sur plusieurs lignes, adresse) |
| `{{status \| Roh}}` | valeur enregistrée au lieu de l’affichage |
| `{{name \| Gross}}` | MAJUSCULES |

Totaux, TVA et autres sont calculés par les **champs calculés** des tables – le modèle ne fait que les afficher. Ainsi
le document et l’écran montrent les mêmes montants. SAFT place lui-même les numéros de page dans le pied de page.

**Droits :** Les champs liés et les enregistrements enfants n’apparaissent que si la personne qui génère le document
peut lire leur table ; sinon ils restent vides. L’affichage d’une liaison (`{{kunde_id}}`) apparaît toujours.

### Vérification et aperçu

L’**aperçu** à droite montre le PDF avec un **enregistrement d’exemple** (par défaut : le plus récent dont les champs du destinataire sont remplis) et se met à
jour environ une seconde et demie après la dernière saisie – avec l’état non enregistré. Les erreurs apparaissent en
rouge à la place de l’aperçu, avec le numéro de ligne. Si le destinataire reste vide pour l’enregistrement choisi (p. ex. un
justificatif sans client), c’est indiqué au-dessus de l’aperçu.

À l’**enregistrement**, SAFT vérifie le modèle :

- **Erreurs** – enregistrement impossible : espaces réservés inconnus (aussi les champs d’une table enfant hors de sa
  section), formats inconnus, sections non ou mal fermées, plus de trois étapes via des liaisons, modèles partiels
  (`{{> …}}`).
- **Remarques** après l’enregistrement : flexbox, grid, `float`, `position` et `@media` sont sans effet dans le PDF ;
  les images externes ne sont pas chargées ; SAFT supprime scripts, cadres et feuilles de style externes.

Les espaces réservés n’exécutent pas de code ; un modèle peut seulement afficher des données, pas les modifier.

### QR-facture

Un modèle peut ajouter en bas la **section paiement avec récépissé** de la QR-facture suisse (section **« QR-facture »**
du modèle, interrupteur **« Joindre une QR-facture »**). SAFT suit les *Swiss Implementation Guidelines QR-facture* de
SIX (version 2.4) : Swiss QR Code de 46 × 46 mm avec croix suisse, police Liberation Sans, lignes de séparation avec
ciseaux.

| Réglage | Signification |
|---|---|
| **Section paiement** | **Sur une dernière page propre** (sans papier à lettres) ou **en bas de la dernière page s’il y a la place** – si le contenu atteint les 105 mm du bas, elle va sur une page propre |
| **Montant** | avec espaces réservés, p. ex. `{{offen \| Roh}}` ; « 1'234.50 » et « 1234,50 » sont lus. Vide : champ à remplir |
| **Monnaie** | CHF ou EUR |
| **Référence** | p. ex. `{{belegnummer}}`. Avec un IBAN ordinaire, SAFT en forme une **référence RF** (ISO 11649, lettres et chiffres), avec un **QR-IBAN** une **référence QR** à partir des chiffres (26 au plus, avec chiffre de contrôle). Vide : sans référence (IBAN ordinaire uniquement) |
| **Communication** | information supplémentaire pour le payeur, 140 caractères au plus |
| **Débiteur** | nom, rue, numéro, NPA, localité, pays – en général via le lien vers le client. Sans nom, NPA ou localité : champ à remplir |

Le **bénéficiaire** est l’expéditeur du papier à lettres : entreprise, IBAN ou **QR-IBAN** et l’adresse sous **« Pour la
QR-facture »** (rue, numéro, NPA, localité, pays ; pays vide = CH). Si rue, NPA et localité y sont vides, SAFT les
reprend du champ **Adresse** si sa dernière ligne est « NPA localité » (p. ex. « 8610 Uster », aussi « CH-8610 Uster »).
Le nom doit correspondre au titulaire du compte auprès de la banque.

**Numéro :** La norme exige la rue et le numéro séparément. Si le champ du numéro est vide, SAFT sépare du nom de rue un
numéro en fin (« Bahnhofstrasse 12a », « Hauptstrasse 3-5 ») ou en début (« 12, rue du Lac ») ; une case postale reste
telle quelle. Si le nom de rue se termine lui-même par un nombre, indiquez le numéro dans son propre champ – pour le
débiteur p. ex. avec un champ à part dans la table des clients.

**IBAN et QR-IBAN :** L’IBAN doit être suisse ou liechtensteinois (CH/LI) ; SAFT vérifie les chiffres de contrôle à
l’enregistrement du papier à lettres. Le **QR-IBAN** (positions 5 à 9 entre 30000 et 31999) vous est fourni par la
banque ; il permet d’attribuer automatiquement les paiements via la référence QR. Il ne vaut **que pour le CHF** – pour
les factures en EUR, SAFT utilise toujours l’IBAN ordinaire avec une référence RF.

Les **erreurs** (p. ex. « Pour la QR-facture, il manque dans le papier à lettres : NPA, Localité », IBAN non valable,
montant qui n’est pas un nombre) s’affichent dans l’aperçu du modèle et dans la boîte de dialogue « Créer un document » ;
le document n’est alors pas créé. Pour vérifier, scannez le PDF à l’écran avec votre app bancaire – rien n’est payé.

### Transmettre avec l’app

Les modèles de documents font partie de la **définition de l’app** (partie « Modèles de documents » à l’export,
présélectionnée ; voir [Apps](#15-apps-applications-métier)) : ils accompagnent l’app sur un autre système et sont
mis à jour lors de la mise à jour. Dans une copie de l’app, la table de base et les sections (`{{#…}}`) reçoivent le
nouveau préfixe. Le **papier à lettres** n’est pas inclus – il appartient au système sur lequel l’app tourne. Si un
modèle ne convient plus après l’installation (p. ex. un champ manque), il est quand même créé ; le message après
l’installation ou la mise à jour nomme les erreurs, et le modèle ne peut être enregistré à nouveau qu’une fois adapté.

## 17. Traitements (automatisation)

Un **traitement** traite une sélection d’enregistrements d’une app selon des étapes fixes : demander des paramètres,
sélectionner des enregistrements, montrer un aperçu et, après confirmation, exécuter les mêmes commandes pour chaque
résultat – par exemple une relance qui rappelle les factures en retard. La façon de lancer un traitement est décrite
dans le [guide utilisateur 4.12](USER_GUIDE.fr.md#412-lancer-des-traitements). Les traitements appartiennent à une app
et font partie de la définition d’app avec leur version approuvée (partie « Règles, traitements et processus », voir *Exporter* pour les apps) ; la démo École de musique apporte ainsi sa relance et sa facturation à partir de 1.13.

**Menu :** **Automatisation › Traitements** (premier niveau). La liste montre pour chaque traitement le nom, l’app,
actif, la version approuvée et la plus récente ainsi que la dernière instance. Qui gère voit tous les traitements de
ses apps ; qui peut seulement lancer ne voit que ceux-ci.

### Créer un traitement

**« Créer »** demande l’**app**, la **clé** (minuscules, chiffres et « _ » ; fixe après la création), le **nom** et
la **description** dans les langues de l’application ainsi que la **définition (JSON)** au format `saft-process/1`. La
description figure en tête du résumé et dans le dialogue de lancement : décrivez en une ou deux phrases ce que fait le
traitement sur le plan métier. Un exemple, la relance de l’école de musique (abrégée) :

```json
{
  "format": "saft-process/1",
  "kind": "run",
  "trigger": { "on": "manual" },
  "params": [
    { "name": "stichtag", "type": "date", "default": "today()", "label": { "de": "Stichtag", "en": "Reference date" } },
    { "name": "gebuehr", "type": "number", "default": "10", "label": { "de": "Mahngebühr in CHF" } }
  ],
  "effect": [
    { "command": "record.search", "table": "musikschule_rechnungen" },
    { "command": "record.update", "table": "musikschule_rechnungen" },
    { "command": "notify" }
  ],
  "steps": [
    { "id": "auswahl", "block": "select", "table": "musikschule_rechnungen", "as": "rechnungen", "order": ["faellig_am"],
      "where": "status = 'versendet' and offen > 0 and (isblank(mahnstufe) or mahnstufe < 3) and faellig_am < add_days(param(stichtag), -30)" },
    { "id": "vorschau", "block": "preview", "of": "@rechnungen", "show": ["rechnungsnummer", "faellig_am", "offen", "mahnstufe"] },
    { "id": "je_rechnung", "block": "foreach", "in": "@rechnungen", "do": [
      { "id": "dritte_mahnung", "block": "if", "condition": "coalesce(mahnstufe, 0) = 2", "then": [
        { "id": "melden", "block": "command", "command": "notify", "to": { "starter": true },
          "title": { "de": "Rechnung {{rechnungsnummer}}: dritte Mahnung" } } ] },
      { "id": "mahnen", "block": "command", "command": "record.update",
        "values": { "mahnstufe": "coalesce(mahnstufe, 0) + 1", "gemahnt_am": "param(stichtag)",
                    "mahngebuehr": "coalesce(mahngebuehr, 0) + param(gebuehr)" } } ] }
  ]
}
```

- **`params` :** saisies du dialogue de lancement avec `name`, `type` (`date`, `number`, `text`, `boolean`, `record`),
  en option `default` (valeur fixe ou `today()`), `required` et `label` (libellé par langue ; sans lui, le nom
  s’affiche). Dans les formules, un paramètre s’écrit `param(nom)`. Un paramètre **`record`** (enregistrement) nomme
  avec `table` une table de l’app et avec `display` les champs que la sélection montre ; le dialogue de lancement ne
  propose que les enregistrements que la personne qui lance voit. Il n’a pas de valeur par défaut ; dans les formules,
  c’est la clé de l’enregistrement (`semester = param(semester)`).
  Un paramètre **`person`** propose les membres actifs de l’app (avec recherche), pour un processus pour un
  enregistrement seulement ceux qui peuvent lire l’enregistrement ; il n’a pas de valeur par défaut, dans les formules
  c’est l’ID de la personne, dans le marqueur `{{param(nom)}}` son nom, et `to: { "user": "param(nom)" }` en fait la
  destinataire. Un paramètre **`text`** peut porter une **liste de choix** : `options` avec des valeurs fixes
  (`["haute", "normale"]` ou `{ "value": …, "label": { "fr": … } }`) ou `options_of` avec `{ "table": …, "field": … }`
  pour les options d’un champ de sélection. Le dialogue de lancement montre alors une sélection, une valeur par défaut
  doit figurer dans la liste et toute autre valeur est refusée au lancement.
- **`steps` :** exactement un **`select`** (table de l’app et sélection en condition de formule comme dans la
  modification groupée, plus `order`), au plus un **`preview`** avec les colonnes dans `show`, exactement un
  **`foreach`** avec les étapes par résultat : **`command`** (`record.create`, `record.update`, `record.delete`,
  `record.restore`, `notify`, `task.create`, plus les commandes sur des ensembles et des documents de la section suivante) et
  **`if`** avec `condition`, `then` et `else`. Chaque bloc a un `id` unique. Les valeurs de `values` sont des formules
  avec les champs du résultat, `param(…)` et `@nom.champ` (un enregistrement créé avec `as`). `as` sur le `foreach`
  nomme le résultat lui-même (`@schueler`, `@schueler.rechnung_an`). `on_error` sur le `foreach` choisit ce qui se
  passe après une erreur sur un résultat : `continue` (par défaut), `pause` ou `fail`.
- **`effect` :** l’**effet déclaré** – les commandes dont le traitement a besoin sur quelles tables, la lecture comme
  `record.search`. Le traitement ne travaille qu’avec ces droits (voir ci-dessous).
- **`limits` :** en option `max_records` (au plus tant d’enregistrements écrits) et `max_notifications`. Une limite
  atteinte suspend le traitement ; il n’accepte pas plus de résultats que la limite de la modification groupée (par
  défaut 5 000, `APP_DATA_BULK_MAX`). `expire_hours` (1 à 720) remplace, pour ce traitement, le délai d’attente des
  réglages de l’app (24 heures par défaut) après lequel une instance en attente ou suspendue expire.

Les traitements pour tous lisent les champs d’un enregistrement lié (`liaison.champ`, p. ex. `kunde.gebuehr` ou
`{{kunde.name}}`) sans les droits sur les lignes de la personne ; la table liée figure dans l’effet avec
`record.search`, même si seule la sélection la lit. Les traitements personnels, les exécutions uniques et les
propositions de l’assistant les lisent **avec les droits de la personne** : si elle ne peut pas voir la table liée, la
formule n’est pas valable. Si ses droits sur les lignes masquent l’enregistrement lié, ce résultat échoue avec
« Un enregistrement lié n’est pas visible ou a été supprimé » ; dans la sélection, le champ est considéré comme vide. Une liaison vide n’est pas une erreur, la valeur est
alors vide.

Si la sélection d’un traitement ou d’une règle d’une version antérieure utilise un champ d’un enregistrement lié et que
sa table manque dans l’effet, le résultat du contrôle l’indique. Ajoutez `record.search` et approuvez la nouvelle
version.

`user()` et `has_role()` ne sont pas possibles dans les traitements. Les comparaisons avec un champ vide ne sont pas
remplies ; pour de nouveaux champs sans valeur, écrivez `isblank(champ) or …` dans la sélection et `coalesce(champ, 0)`
dans les valeurs.

### Ensembles et documents

Trois commandes agissent par résultat sur plusieurs enregistrements ou créent des documents. Un exemple est la
**facturation** de l’école de musique : pour chaque élève ayant des inscriptions ouvertes d’un semestre, une facture
avec une position par inscription, puis la facture semestrielle (abrégée) :

```json
{ "id": "je_schueler", "block": "foreach", "in": "@schueler", "as": "schueler", "do": [
  { "id": "rechnung", "block": "command", "command": "record.create", "table": "musikschule_rechnungen", "as": "rechnung",
    "values": { "datum": "param(datum)", "status": "'versendet'", "schueler": "id", "kontaktperson": "rechnung_an" } },
  { "id": "positionen", "block": "command", "command": "record.create_each", "children": "musikschule_anmeldungen",
    "where": "status = 'aktiv' and isblank(rechnung) and semester = param(semester)",
    "table": "musikschule_rechnungspositionen",
    "values": { "rechnung": "@rechnung", "kurs": "kurs", "menge": "1", "rabatt_prozent": "rabatt_prozent" },
    "then": { "rechnung": "@rechnung" } },
  { "id": "beleg", "block": "command", "command": "document.generate", "template": "Semesterrechnung",
    "record": "@rechnung", "store": true, "collect": "pdf" } ] }
```

- **`record.create_each`** (seulement dans `foreach`) : pour chaque enregistrement de `children` qui renvoie au
  résultat (avec plusieurs liaisons, `via` nomme celle visée) et remplit la condition `where`, un enregistrement dans
  `table`. Les valeurs se calculent avec les champs de l’enregistrement enfant ; `then` fixe ensuite des valeurs sur
  l’enfant – c’est la marque qui empêche un deuxième traitement de le facturer à nouveau.
- **`record.update_where` :** fixe `values` dans tous les enregistrements de `table` qui remplissent `where`
  (obligatoire), p. ex. `kunde = @kunde and betrag >= 100`.
- **`document.generate` :** crée un document à partir du modèle `template` (nom dans l’app) pour le résultat ou pour
  l’enregistrement de `record`. `store: true` le dépose dans le champ de fichier du modèle ; `collect` (`pdf` ou `zip`)
  réunit à la fin tous les documents de cette étape en un fichier, proposé au téléchargement sur la page de l’instance.
  L’envoi par e-mail n’existe pas encore dans les traitements.

Les conditions de `where` suivent la sélection : elles peuvent aussi comparer une liaison avec une clé fixe (`semester =
param(semester)`, `kunde = @kunde`). `id = param(facture)` choisit exactement un enregistrement si le paramètre `record`
est de la même table ; une clé saisie à la main (`id = 5`) n’existe pas, et `id` n’est pas possible dans
`record.update_where`. `param(schueler).rechnung_an` suit un champ de l’enregistrement choisi, aussi à travers des liens
(`param(schueler).rechnung_an.ort.name`), dans `where`, `if`, les valeurs et les espaces réservés `{{param(x).champ}}`,
pas dans les valeurs par défaut. Une exécution pour tous a alors besoin, dans son effet, de la lecture de la table du
paramètre et de chaque table du chemin ; quand une personne agit, SAFT lit avec ses droits sur les lignes, et un
enregistrement qu’elle ne voit pas fait échouer l’exécution ou le résultat. Si un champ du chemin est vide, la valeur
est vide et aucune comparaison n’est remplie. Une étape avec `record.create_each` ou `record.update_where` prend au plus
200 enregistrements à la fois (`PROCESS_SET_MAX`, manuel d’administration système) ; davantage fait échouer le résultat
sans rien écrire – les ensembles plus grands vont dans un traitement à part avec sélection et « Pour chaque résultat ».
Chaque enregistrement écrit compte pour `max_records`. L’effet déclaré requiert pour `record.create_each` la lecture de
la table enfant, la création dans la table cible et, avec `then`, la modification des enfants ; pour
`record.update_where` lecture et modification ; pour `document.generate` la commande elle-même et, avec dépôt,
`record.update` sur la table du modèle. Le vérificateur le déduit de la définition et nomme ce qui manque.

Le fichier groupé se trouve sur le serveur dans le dossier de l’instance et est nettoyé avec les travaux (tâche
*Nettoyer les travaux*, après le même nombre de jours). Peut le télécharger qui gère les traitements de l’app, et la
personne qui a lancé le traitement si aucun résultat ne lui était caché : les documents sont créés avec les droits du
traitement et peuvent contenir des données qu’elle ne voit pas.

### Formulaire « Déroulement »

Au-dessus du JSON se trouve le formulaire **« Déroulement »**. Il compose le même traitement à partir de blocs ; chaque
modification dans le formulaire réécrit le JSON, et une modification du JSON remplit à nouveau le formulaire. C’est
toujours le JSON qui est enregistré. Le formulaire et ses cinq parties sont repliés ; à côté de chaque titre figure
une indication brève (p. ex. « Factures · avec filtre » ou « 2 étapes »), de sorte que la structure du traitement reste
visible d’un coup d’œil.
Une étape repliée nomme ce qu’elle contient (« Condition : offen > 0 · Alors : Message au rôle « Comptabilité » », à
plusieurs « Alors : 3 étapes ») et, pour un message, un e-mail ou une tâche, le destinataire. L’indication compte aussi
les étapes dans les étapes (« 3 étapes, dont 1 imbriquée »). Cela vaut aussi pour les processus.

- **Paramètres :** nom, type (personne, date, nombre, texte, oui/non, enregistrement), libellé dans le dialogue de démarrage par
  langue, valeur par défaut sous forme de formule et obligatoire ; pour « Enregistrement », la table et les champs
  affichés à la place.
  Pour « Personne », pas de valeur par défaut ; pour « Texte », la **liste de choix** : valeurs fixes ou valeurs d’un
  champ de sélection (table et champ).
- **D’abord :** étapes exécutées une fois avant la sélection : *Exécuter un rapport*, *E-mail à …*, *Message à …*,
  *Tâche pour …*, *Joindre un fichier* (à un enregistrement d’un paramètre « Enregistrement ») et *Condition*. Cas
  typique : un rapport dont un e-mail envoie le fichier (voir [Fichiers et rapports](#fichiers-et-rapports)). En
  outre *Exporter des données*, *Importer des données* et *Lancer un travail* (voir
  [Exports, imports et travaux](#exports-imports-et-travaux)), ainsi que *Créer un rapport*, *Modifier un rapport*,
  *Supprimer un rapport*, *Créer une entrée de menu* et *Modifier une entrée de menu* (voir
  [Rapports et entrées de menu](#rapports-et-entrées-de-menu)).
- **Sélection :** l’interrupteur **Sélectionner des enregistrements et traiter chaque résultat**, puis table,
  **filtre** dans l’éditeur de formules (avec les champs de la table et les paramètres sous la forme `param(nom)`) et
  tri. Interrupteur désactivé, « Aperçu » et « Par résultat » disparaissent, et le traitement ne comprend que les étapes
  sous « D’abord ».
- **Aperçu :** activé ou non, et les colonnes.
- **Par résultat :** les étapes, chacune avec son propre formulaire : *Modifier l’enregistrement*, *Créer un
  enregistrement* (avec « Comme variable », il est disponible pour les étapes suivantes sous `@nom`), *Supprimer
  l’enregistrement*, *Message à …* (personne qui a démarré le traitement, rôle, personne d’un champ ou personnes désignées), *Tâche pour …* (les mêmes
  indications et une échéance), *E-mail à …* (en plus des adresses, voir [E-mails et étapes sensibles](#e-mails-et-étapes-sensibles)), *Joindre un fichier*, *Retirer un fichier* et *Condition*
  avec « Alors » et « Sinon », qui contiennent à leur tour de telles étapes. « Quel enregistrement » pour modifier et
  supprimer est le résultat, son enregistrement principal via une relation ou un enregistrement créé par une étape
  précédente. En dessous figurent « En cas d’erreur » et « Résultat comme variable ». Les étapes et les paramètres sont
  repliés et indiquent l’essentiel dans leur titre ; une nouvelle étape est ouverte.

Le formulaire inscrit lui-même l’**effet** ; le comportement selon la planification (`schedule`) et les limites
(`limits`) restent tels qu’ils figurent dans le JSON. Si le formulaire ne peut pas afficher une étape, seule cette étape est
verrouillée : elle s’appelle **« Uniquement dans le JSON »**, montre son libellé exact, se déplace et se supprime et
reste telle qu’elle figure dans le JSON ; tout le reste se modifie toujours dans le formulaire. Cela vaut pour les
commandes `record.create_each`, `record.update_where` et `record.restore` et pour les étapes avec des clés inconnues.
*Générer un document* (`document.generate` : modèle, enregistrement, déposer dans l’enregistrement, fichier collectif,
envoyer par e-mail) et une condition dans une condition ont un formulaire. Le formulaire entier n’est verrouillé que
si le traitement n’a pas la forme fixe sélection, aperçu et « Par résultat » ; il se modifie alors dans le JSON ou
avec l’assistant. Le traitement de rappel et le traitement de facturation de l’école de musique tiennent dans le
formulaire. Les traitements personnels ont le même formulaire, sans effet ; leurs
messages ne vont qu’à la personne qui a démarré le traitement.

### Résultat de la vérification et résumé

À l’édition, la section **Définition (JSON)** est repliée ; le résumé et le résultat de la vérification montrent le
traitement, un clic sur le titre ouvre le JSON. Pendant l’édition, SAFT vérifie en continu le JSON par rapport au modèle de données de l’app. Les **erreurs** (champ
inconnu, table d’une autre app, commande non déclarée, formule invalide) empêchent l’approbation. Les
**avertissements** ne l’empêchent pas, p. ex. « Le traitement ne modifie aucun champ de sa sélection. Un deuxième
traitement toucherait à nouveau les mêmes enregistrements. » Marquez donc les enregistrements traités avec un champ que
la sélection exclut (pour la relance `mahnstufe` et `gemahnt_am`).

Le **résumé** décrit le traitement en phrases : description, « Est démarré à la main. », paramètres avec valeur par
défaut, « Sélectionne des enregistrements de … selon une condition », aperçu, pour chaque résultat les commandes avec
champs et valeurs, limites. Les conditions ne figurent pas dans la phrase, mais repliées en dessous comme
**« Condition exacte »** : pour la sélection, pour « Si la condition s’applique : » et, dans les processus, pour
« Répète jusqu’à ce que la condition soit vraie ». Les valeurs fixes sont en clair (libellés des champs, des paramètres
et des valeurs de liste, « aujourd'hui »), les valeurs calculées sous forme de formule. Une notification indique son
titre, une tâche ses données et son échéance, un sous-processus son enregistrement et ses paramètres. La personne qui
lance le traitement voit les mêmes phrases sous « Ce que fait ce traitement », sans la phrase sur le démarrage. Les
règles se lisent comme une seule phrase « Quand … alors … », elles aussi avec les valeurs en clair (« mettre « Date
d’inscription » à aujourd'hui »).

La section **« Schéma du déroulement »** en dessous montre les mêmes phrases sous forme d’image, à l’affichage et à
l’édition des traitements et des processus : les étapes les unes sous les autres, « Oui » et « Non » côte à côte, ce qui se
répète ou s’exécute pour chaque résultat dans un cadre. Elle est repliée et suit, pendant l’édition, l’état de l’éditeur.
Rien ne se modifie dans le schéma. Sur la page d’une instance, il montre en plus l’état de chaque étape, toujours avec la
version avec laquelle l’instance a démarré.

### Versions et approbation

L’enregistrement ne crée une **nouvelle version** que si le JSON a changé ; le nom et la description ne changent pas
la version. Un traitement démarre toujours avec la version **approuvée** ; une plus récente reste un brouillon jusqu’à
son approbation.

**« Approuver la version N »** montre l’effet déclaré sous forme de droits (« Modifier des enregistrements :
Factures »). Seule une personne qui a *Processus: gérer* dans l’app **et** possède elle-même chacun de ces droits peut
approuver ; pour `document.generate`, ce sont *Documents : générer* et le droit de lecture sur chaque table que le
modèle peut atteindre (tables liées et enfants). L’approbation active le traitement. Dès lors, il travaille avec l’effet déclaré, **pas** avec les droits de
la personne qui le lance – une relance peut fixer le niveau de rappel même si la comptabilité ne peut pas modifier les
factures autrement. L’aperçu ne montre toutefois à la personne qui lance que ce qu’elle peut voir ; les autres
résultats apparaissent comme un nombre.

SAFT vérifie l’approbation **juste après chaque modification** qui peut la rendre invalide : un droit ou un rôle
retiré, un rôle supprimé, un compte désactivé ou supprimé, l’app désactivée, une table ou un champ désactivé,
changé de type ou supprimé (SAFT met à jour un champ renommé dans les définitions, voir [Utilisée dans](#utilisée-dans)). En outre, SAFT vérifie à chaque lancement et avant chaque étape d’une instance en cours.
Si l’approbation est invalide, le traitement devient inactif et les gestionnaires reçoivent la notification « Le
traitement … n’est plus approuvé » avec le motif et un lien vers le traitement. La liste des traitements affiche un
signe d’avertissement dans la colonne **« Actif »** (motif dans l’infobulle), la page du traitement la section
**« Approbation invalide »** en haut. Si le motif n’existe plus (par exemple parce que le droit a été rendu ou que la table
est de nouveau active), la section le dit : **« Approuver à nouveau la version N »** suffit alors ; le traitement ne
redevient pas actif de lui-même.

Les **instances ouvertes** sont suspendues jusqu’à une nouvelle approbation : une instance en cours affiche
**« Suspendu : approbation invalide »**, une instance en attente **« En attente (approbation invalide) »** ; confirmer
et reprendre ne sont pas possibles, annuler l’est toujours. Le journal de l’instance mentionne la suspension. Vérifiez
les droits ou le modèle de données et approuvez à nouveau la version avec **« Approuver à nouveau la version N »** ; un brouillon plus récent reste un brouillon. Si vous approuvez la **même** version, reprenez
ensuite l’instance à la main ou confirmez l’aperçu ; si vous approuvez une **autre** version, SAFT annule les instances
suspendues et en informe la personne qui les a lancées. Le délai d’attente de l’instance continue de courir. Les
traitements personnels n’ont pas d’approbation et ne sont pas concernés.

### Droits et instances

- **Processus: gérer** (droit d’app) : créer, modifier, approuver et supprimer les traitements de l’app et lancer
  chacun d’eux ; voir et piloter toutes les instances de l’app.
- **Lancer le traitement : <nom>** (droit d’app, créé avec le traitement) : lancer ce traitement et voir et piloter
  ses propres instances. Attribuez-le dans le [formulaire de rôle](#2-rôles-et-droits), dans la liste des droits de
  l’app, ou dans le formulaire du traitement, champ « Peuvent lancer : rôles » ; qui a le droit du groupe du traitement
  peut aussi lancer ([Droits de lancement et « Qui peut quoi »](#droits-de-lancement-et--qui-peut-quoi-)).

Chaque lancement est une **instance** avec paramètres, résultats figés, compteurs et protocole ; les instances d’un
traitement figurent dans sa vue. Un traitement a au plus **une instance ouverte** : tant qu’une attend, est en cours
ou suspendue, « Lancer » est bloqué et le message nomme personne, moment et état. Un traitement avec une instance
ouverte ne peut pas être supprimé. Le protocole enregistre par résultat et par étape la commande, la durée et, en cas
d’erreur, un code avec le champ, mais aucune valeur.

**Expiré :** Une instance en attente ou suspendue ne bloque le traitement que jusqu’à la fin de son délai d’attente
(`limits.expire_hours` ou la valeur par défaut des [réglages de l’app](#7-paramètres-globaux), 24 heures). Ensuite, elle ne
compte plus comme ouverte et apparaît comme *Expiré* dans les listes ; la tâche système **Annuler les traitements
expirés** ([chapitre 12](#12-tâches-planifiées)) l’annule, sans cron le prochain lancement ou l’ouverture de l’instance.
Le protocole note « Traitement expiré » (code `processes.preview_expired` ou `processes.paused_expired`), la personne
qui l’a lancé reçoit la notification « Le traitement … a expiré », la gestion aussi si souhaité. SAFT refuse de
confirmer ou de reprendre une instance expirée. La page de l’instance et l’infobulle de « Lancer » indiquent le délai
et l’expiration.

Le traitement s’exécute comme **travail « Traitement »** (Administration › Exploitation › Travaux) : sans worker de
file d’attente, tant que la page est ouverte ou que le planificateur tourne ([chapitre 12](#12-tâches-planifiées)).

### Révocation et protocole

Un traitement terminé (terminé, échoué, annulé) peut être **révoqué** sur la page de l’instance : la révocation lit les
anciennes valeurs dans le journal des modifications comme pour la modification groupée, met les enregistrements créés
à la corbeille et restaure les enregistrements supprimés. Les enregistrements modifiés entre-temps ou qui ne passent
pas les contrôles restent et sont signalés ; les messages envoyés et les numéros attribués restent. Les documents créés
restent où ils sont (fichier groupé, téléchargement) ; un document déposé dans un enregistrement en est détaché, car la
modification du champ de fichier est annulée. Les enfants créés avec `record.create_each` vont à la corbeille avant leur
enregistrement principal, les enfants marqués retrouvent leur ancienne valeur. Les champs calculés ne comptent pas
comme modification. Elle s’exécute
comme travail « Révocation » avec les mêmes droits que le traitement (effet déclaré ou la propriétaire) et peut être
répétée si des enregistrements sont restés. Peut révoquer qui peut piloter l’instance ; sans journal des modifications
(`ACTIVITYLOG_ENABLED=false`) ou après une [restauration](#15-apps-applications-métier) d’une table concernée, aucune
révocation n’est possible. Le **protocole** de l’instance montre chaque étape en mots tirés du résumé, avec
l’enregistrement et la commande ; le code figure en petit dessous.

### Traitements personnels

Avec le droit d’app **Processus: automatisations personnelles**, les utilisateurs créent leurs propres traitements
([manuel d’utilisation 4.13](USER_GUIDE.fr.md#413-traitements-personnels)). Un traitement personnel appartient à une
personne, n’a besoin ni d’approbation ni d’effet déclaré, mais travaille toujours avec les droits sur les tables et sur
les lignes de cette personne, même selon le planning. Le vérificateur exige une limite `limits.max_records` et des
messages seulement à la personne qui l’a lancé.

Qui a **Processus: gérer** voit les traitements personnels de l’app (colonne et filtre « Portée » avec « Personnel · nom », JSON, instances et
protocole), peut les **interrompre** et les **désactiver** – la propriétaire reçoit alors un message – et les
**copier** : comme brouillon pour tous (SAFT déduit l’effet des étapes, il requiert l’approbation) ou comme son propre traitement personnel. Seule
la propriétaire peut modifier, lancer, confirmer et révoquer. Une copie est inactive, sans planning ni instances ; le
journal des modifications en nomme l’origine.

**Exécuter une fois :** Le même droit affiche **« Exécuter une fois »** dans les éditeurs des traitements et des
processus ; « Processus : gérer » seul ne suffit pas. Une instance unique sans définition est créée à partir de l’état dans
l’éditeur, sans rien y enregistrer ([guide utilisateur 4.13](USER_GUIDE.fr.md#413-traitements-personnels)). Les limites
des [traitements de l’assistant](#traitements-de-lassistant) s’appliquent : essai, approbation dans les 24 heures, travail
avec les droits de la personne, messages et tâches uniquement pour elle, pas d’adresse e-mail écrite, ni rôle ni personne
désignée comme destinataire. Les paramètres de tout type sont autorisés ; une adresse saisie ainsi au démarrage est
valable. Le journal des modifications indique l’identifiant `process:<uuid>`. Si la personne perd le droit, SAFT retient un
processus en attente. Pour l’administration, ces instances figurent dans l’onglet **« Exécution unique »**, origine *À la main depuis l’éditeur*.

### Traitements de l’assistant

Avec le droit d’app **Assistant IA : travailler avec les données**, l’[Assistant · Données](#assistant--données)
prépare des traitements dans la conversation ([manuel d’utilisation 4.14](USER_GUIDE.fr.md#414-traitements-de-lassistant)).
Un tel traitement n’a pas de définition dans la liste des traitements : c’est une instance unique qui porte elle-même sa
définition, et elle figure sous **Automatisation › Traitements** dans l’onglet **« Exécution unique »**.

- **Proposition :** l’assistant pose la définition étape par étape (sélection, étapes par résultat). SAFT vérifie
  chaque étape comme pour un traitement personnel (pas d’effet, messages seulement à la personne) et exige en outre : la
  définition commence par la sélection et n’a ni planning, ni aperçu, ni limites – les limites sont
  fixées par SAFT. Lors de la proposition, SAFT fige les résultats et fait un essai sur au plus 20 résultats, qui est
  annulé. L’instance *Attend l’approbation*.
- **Paramètre « Enregistrement » :** il n’existe de paramètres que de ce type, issus d’une carte de choix de
  l’assistant. À la proposition, SAFT insère l’enregistrement choisi (la page l’affiche sous « Paramètres ») et vérifie
  à l’approbation que la personne le voit encore ; sinon SAFT refuse l’approbation.
- **Approbation :** seule la personne peut approuver. La limite `max_records` est obligatoire, proposée d’après l’essai
  et extrapolée à tous les résultats ; les résultats désélectionnés sont ignorés, l’approbation remplace l’aperçu. Les
  commandes `record.delete` et `record.update_where` sont **sensibles** ; chacune de ces étapes est confirmée
  séparément. Ensuite l’instance s’exécute au nom de cette personne, avec ses droits sur les tables et sur les lignes,
  avec l’origine *Assistant* et l’identifiant `assistant:<uuid>` dans le journal des modifications.
- **États et expiration :** sans approbation, une proposition expire après 24 heures, indépendamment du délai
  d’attente de l’app et sans message (code `processes.proposal_expired`). *Rejeté* signifie que la personne l’a rejetée,
  *Remplacé* que l’assistant en a présenté une nouvelle dans la même conversation. Aucune des deux n’a eu d’effet ; les
  deux restent pour mémoire jusqu’à leur nettoyage (voir « Conservation »).
- **Suites :** si plusieurs traitements de la même conversation s’enchaînent, ils forment une **suite**. Une étape
  suivante après un traitement terminé écrit sous l’identifiant du premier traitement et ne peut être approuvée qu’une
  fois la précédente terminée. Seule la suite entière est révoquée, sur le premier traitement ; les suivants y renvoient.
- **Conservation :** les traitements et processus uniques, de l’assistant comme de l’éditeur, sont supprimés après leur fin
  par la tâche système *Nettoyer les exécutions uniques* ([chapitre 12](#12-tâches-planifiées)) : ceux qui ont été
  exécutés après 365 jours, ceux qui n’ont jamais été approuvés (rejetés, remplacés, expirés) après 30 jours ; les deux
  délais sont réglables. Après une révocation, le délai court dès celle-ci. Une suite ne part qu’en entier : la fin du
  dernier traitement compte, et dès que l’un d’eux a été approuvé, le délai le plus long s’applique. Ce qui est en cours, en
  attente, suspendu ou attend encore l’approbation est conservé. Le journal, les tâches et les fichiers de l’instance
  disparaissent avec elle, et elle ne peut plus être révoquée. Restent les données modifiées, le journal des modifications,
  les tâches à faire créées, les sous-processus démarrés et un traitement personnel enregistré à partir d’elle. SAFT ne
  nettoie pas les instances des traitements et processus enregistrés.
- **Gestion :** qui a **Processus: gérer** voit les traitements de l’assistant de l’app, les met en pause et les
  interrompt (la personne reçoit alors un message). Seule la personne peut approuver, rejeter, reprendre et révoquer.
- **Mettre en pause** existe pour tout traitement en cours, aussi avec définition : il s’arrête avant le résultat
  suivant et, comme toute instance suspendue, expire après le délai d’attente.
- **Enregistrer pour moi :** avec le droit supplémentaire **Processus: automatisations personnelles**, la personne
  enregistre un de ses traitements de l’assistant sur sa page comme traitement personnel
  ([manuel d’utilisation 4.15](USER_GUIDE.fr.md#415-enregistrer-des-traitements-et-les-demander-pour-tous)). Sont
  repris la définition, la limite `max_records` (modifiable) et, si souhaité, un bloc `preview` après la sélection. Les
  paramètres « Enregistrement » deviennent obligatoires sans valeur par défaut et se choisissent donc dans le dialogue
  de démarrage ; selon le planning, un tel traitement est sauté. Le traitement personnel nomme le traitement de
  l’assistant dans la section **« Origine et demande »**, et le journal des modifications le consigne comme
  `saved_from`.

### Assistant pour les traitements

Avec le droit d’app **Assistant IA : Automatisation**, le bouton **Assistant** sur les pages d’un traitement (créer, créer
un traitement personnel, modifier) ouvre un panneau à côté du formulaire
([manuel d’utilisation 4.16](USER_GUIDE.fr.md#416-construire-et-modifier-des-traitements-avec-lassistant)). La personne
a aussi besoin du droit de la page – **Processus: gérer** pour les traitements pour tous, **Processus: automatisations
personnelles** pour les traitements personnels – ainsi que de l’interrupteur principal et d’un fournisseur configuré
([chapitre 13](#13-fonctions-ia)). Seule sa propriétaire modifie un traitement personnel ; les autres n’y voient pas le
bouton.

- **Expliquer :** Sur demande (« Explique-moi le traitement »), l’assistant décrit en mots le traitement tel qu’il
  est dans l’éditeur et ne modifie rien ; rien n’attend alors « Appliquer ».
- **Brouillon :** L’assistant travaille sur tout le traitement tel qu’il est dans l’éditeur (aussi après des
  modifications manuelles) et modifie les blocs par leur identifiant à n’importe quel endroit : sélection, étapes dans
  « pour chaque résultat », branches d’une décision, aperçu et paramètres de tous types. Après chaque étape, SAFT vérifie
  comme la page : personnel avec limite et notifications seulement à la personne, pour tous avec l’effet déduit des
  étapes.
- **Essai :** comme pour les traitements de l’assistant sur au plus 20 résultats, annulé ensuite, avec les valeurs par
  défaut des paramètres. Si un paramètre a besoin d’une valeur de la boîte de lancement (p. ex. « enregistrement »), il
  n’y a pas d’essai.
- **Niveau de données 0 :** Le modèle voit les tables, les champs, les formules, le traitement et les codes d’erreur,
  mais ni nombres ni valeurs. SAFT n’affiche les chiffres (résultats actuels, essai) qu’à la personne sous la réponse.
- **Appliquer :** place la définition dans l’éditeur, pour les traitements pour tous avec `effect` égal à l’effet
  déduit, pour les traitements personnels sans `effect` et avec la limite de l’éditeur. Rien n’est enregistré, lancé ni
  approuvé ; une nouvelle version d’un traitement pour tous a besoin d’une approbation comme toute autre
  ([Versions et approbation](#versions-et-approbation)).
- **Conversation :** une session en mode conception par personne et par traitement, dans l’app du traitement ; chaque
  tour s’exécute comme le travail « L’assistant répond ». Elle n’apparaît dans aucune liste de sessions et est nettoyée
  avec les conversations d’aide.
- **Modèle :** entrée « Automatisation » sous **Modèle par assistant** ([Configuration](#configuration)), commune avec
  l’[assistant pour les règles](#assistant-pour-les-règles).

### Demandes pour tous

La propriétaire d’un traitement personnel peut demander qu’il s’applique à tous
([manuel d’utilisation 4.15](USER_GUIDE.fr.md#415-enregistrer-des-traitements-et-les-demander-pour-tous)), aussi
directement en l’enregistrant depuis un traitement de l’assistant. C’est la version en vigueur qui est demandée ; elle
reste figée pour la demande, même si la propriétaire modifie le traitement ensuite. Une seule demande par traitement
peut être ouverte.

- **Message :** toutes les personnes ayant **Processus: gérer** dans l’app reçoivent un message dans la cloche avec un
  lien vers le traitement. La liste indique « Demande ouverte » à côté du traitement ; le filtre **« Demandes
  ouvertes »** ne montre que ces traitements.
- **Examiner :** la section **« Origine et demande »** sur la page du traitement montre l’origine, la version demandée,
  la note et l’état. L’examen se fait à la main – définition (JSON), résumé, instances et protocole – ou dans une
  conversation avec l’assistant.
- **Examiner dans une conversation :** qui peut décider de la demande et possède le droit d’app **Assistant IA :
  Automatisation** ouvre avec **Assistant** la fenêtre **« Assistant : examiner la demande »**. **« Expliquer la
  demande »** pose la première question ; rien n’est transmis avant. L’assistant dit ce que fait le traitement
  demandé, quel effet il aurait comme traitement pour tous et ce qui attire l’attention (suppression, envoi, valeurs
  fixes au lieu de paramètres, aperçu manquant, limite). Sous la réponse figurent les lignes de SAFT, que le modèle ne
  voit pas : vérification comme traitement pour tous, effet déduit, étapes sensibles, résultats actuels avec **vos**
  droits (la demandeuse peut avoir d’autres droits de ligne), la limite et le résumé en phrases. L’assistant ne
  modifie pas le traitement et ne décide pas. Si vous lui demandez un motif de refus, **« Utiliser comme motif »**
  apparaît : le bouton ouvre « Refuser la demande » avec le texte, que vous modifiez et confirmez vous-même. Après la
  décision, la conversation reste consultable ; de nouvelles questions ne sont plus possibles. Ce qui est transmis
  est décrit au [chapitre 13](#13-fonctions-ia).
- **Accepter :** **« Accepter la demande »** crée une copie de la version demandée comme **brouillon pour tous**,
  inactive, et l’ouvre. SAFT déduit l’effet des étapes ; vérifiez le brouillon, approuvez la version et activez le
  traitement ; ce n’est qu’ensuite que d’autres peuvent le lancer. Une limite du traitement personnel reste dans la
  copie, mais n’y est plus obligatoire. Le traitement personnel relie la copie sous **« Traitement pour tous »**.
- **Refuser :** **« Refuser la demande »** exige un **motif** ; la propriétaire le voit dans le message et dans la
  section « Origine et demande ».
- **Propriétaire :** elle reçoit un message pour les deux décisions et peut retirer la demande jusque-là. Son
  traitement personnel reste inchangé. Chaque étape figure dans le journal des modifications du traitement.

### Planning

Le type de tâche **Lancer un processus** ([chapitre 12](#12-tâches-planifiées)) lance un traitement à heures fixes,
avec les valeurs par défaut de ses paramètres ; un paramètre obligatoire sans valeur par défaut fait échouer le
traitement, un paramètre « enregistrement » fait ignorer le lancement (il ne se choisit que dans le dialogue de
lancement). Vous planifiez un **traitement pour tous** sous *Tâches planifiées › Nouveau* (droit *Tâches planifiées:
créer* dans l’app) ; il démarre sans personne avec son approbation, vérifiée comme à chaque lancement. Sa propriétaire
planifie un **traitement personnel** avec **« Planning »** sur la définition, sans droits sur les tâches planifiées ; la
tâche apparaît aussi dans la liste des tâches planifiées. La vue d’un traitement montre chaque tâche de ce type sous
« Planning » avec le prochain démarrage.

Si le traitement a un aperçu, `schedule.preview` dans le JSON décide :

```json
"schedule": { "preview": "wait" }
```

- **`wait`** (par défaut s’il manque) : l’instance attend ; qui gère les traitements de l’app, ou la propriétaire,
  reçoit le message « Le traitement … attend la confirmation de l’aperçu » (avec la date à laquelle il expire) et
  confirme sur la page de l’instance. S’il expire, les mêmes personnes sont averties ; la prochaine échéance annule
  elle-même une instance expirée et relance le traitement. Si le délai d’attente est plus long que l’intervalle entre
  les échéances, la prochaine est ignorée tant que l’instance attend encore.
- **`skip` :** le traitement s’exécute sans confirmation ; le protocole note « Aperçu ignoré ».

Un lancement est ignoré (avec un motif dans le journal d’exécution de la tâche) si le traitement est désactivé, si une
instance est déjà ouverte ou, pour un traitement personnel, si le compte de la propriétaire est désactivé ou
supprimé ou s’il lui manque *Processus: automatisations personnelles*. Pour les mêmes raisons, une instance personnelle
déjà en cours s’arrête ; la propriétaire la reprend dès que le motif a disparu. La désactivation suspend le planning, la suppression du traitement
supprime ses tâches. Le planificateur ou le web-cron fait avancer le travail d’un traitement planifié à son prochain
appel.

## 18. Règles (automatisation)

Une **règle** vérifie ou complète un enregistrement **lors de l’enregistrement**, sans plugin : « Un cours complet
n’accepte plus d’inscription active », « La date d’inscription est celle du jour si elle reste vide ». Elle s’applique
à chaque personne et à chaque voie d’enregistrement – formulaire, vue des données, import, modification groupée,
traitements et plugins. Contrairement à un [traitement](#17-traitements-automatisation), personne ne lance une règle ;
elle n’a ni instance ni droit de lancement.

Il existe des règles **avant l’enregistrement** : elles refusent l’enregistrement ou la suppression avec un message
(`reject`) ou renseignent des champs de l’enregistrement lui-même (`set`). Les règles **après l’enregistrement** créent
des enregistrements dans d’autres tables, modifient l’enregistrement principal ou des enregistrements enfants et
envoient des messages ([Règles après l’enregistrement](#règles-après-lenregistrement)). Une règle avec l’événement
**bouton** ne s’exécute pas lors de l’enregistrement, mais sur un clic pour les enregistrements sélectionnés ([Bouton
dans la ligne de données](#bouton-dans-la-ligne-de-données)). Une **règle personnelle** est créée par chaque personne
disposant de *Processus: automatisations personnelles* elle-même ; elle n’envoie un message qu’à cette personne
([Règles personnelles](#règles-personnelles)). Les règles se créent et se modifient dans le
[formulaire « Si … et … alors »](#formulaire--si--et--alors-), directement dans le JSON ou avec
l’[assistant](#assistant-pour-les-règles). Le formulaire et le JSON sont repliés sur la page d’une règle ; un clic sur le
titre les ouvre.

**Menu :** **Automatisation › Règles**, visible pour toute personne disposant de *Processus: gérer* ou de *Processus:
automatisations personnelles* dans une app. La
liste montre par app le nom et la clé, la table, l’ordre, l’état actif et les versions. Les règles ne figurent pas
dans la liste des traitements.

### Créer une règle

**« Créer »** demande l’**app**, la **clé** (fixe après la création), le **nom** et la **description**, l’**ordre** et
la **définition (JSON)** au format `saft-process/1` avec `"kind": "rule"`. Exemple de l’école de musique :

```json
{
  "format": "saft-process/1",
  "kind": "rule",
  "key": "kurs_voll",
  "trigger": {
    "on": "record",
    "table": "musikschule_anmeldungen",
    "events": ["created", "updated"],
    "fields": ["status", "kurs"],
    "when": "status = 'aktiv' and kurs.freie_plaetze <= 0"
  },
  "phase": "before",
  "effect": [{ "command": "record.search", "table": "musikschule_kurse" }],
  "steps": [
    { "id": "ablehnen", "block": "reject",
      "message": { "de": "Der Kurs {{kurs.bezeichnung}} ist voll. Bitte auf die Warteliste setzen.",
                   "en": "Course {{kurs.bezeichnung}} is full. Please use the waiting list." } }
  ]
}
```

- **`trigger` :** `table` est une table du Table-Designer de l’app (les tables connectées n’ont pas de règles) ;
  `events` un ou plusieurs parmi `created` (créé), `updated` (modifié) et `deleted` (supprimé, aussi vers la
  corbeille). Avec **`fields`**, la règle ne s’exécute lors d’une modification que si l’un de ces champs change.
  **`when`** est la condition ; sans elle, la règle s’exécute toujours.
- **`phase` :** `before` (avant l’enregistrement) ou `after` (après l’enregistrement, voir plus bas).
- **`steps` :** blocs avec un `id` unique, l’un après l’autre. **`reject`** empêche l’enregistrement ou la
  suppression ; le `message` est un texte ou un texte par langue, `{{champ}}` et `{{liaison.champ}}` insèrent des
  valeurs. **`set`** renseigne avec `values` des champs de cet enregistrement (`"datum": "today()"`) ; il n’y a pas de
  `set` lors d’une suppression.
- **`effect` :** l’effet déclaré comme pour les traitements : `record.update` sur la propre table si la règle
  renseigne des champs, et `record.search` sur chaque table qu’elle lit (par exemple `kurse` pour
  `kurs.freie_plaetze`). Le résultat de la vérification indique ce qui manque.

Sous l’éditeur figurent, comme pour les traitements, le **résultat de la vérification**, le **résumé** en phrases
(« Si un enregistrement de « Inscriptions » est créé ou modifié … empêcher l’enregistrement avec le message … ») et
l’effet.

### Formulaire « Si … et … alors »

Au-dessus du JSON se trouve le formulaire **« Si … et … alors »**. Il compose la même règle comme une phrase ; chaque
modification dans le formulaire réécrit le JSON, et une modification du JSON remplit à nouveau le formulaire. C’est
toujours le JSON qui est enregistré.

**Si**, **Et** et **Alors** sont des parties repliées ; à côté du titre figure un bref résumé (table, événements et
moment ; la condition ; le nombre d’actions), et vous n’ouvrez que ce sur quoi vous travaillez. Les actions sont
d’abord repliées elles aussi et montrent l’essentiel, comme les champs, le titre ou l’objet. Après l’enregistrement,
il existe en plus *E-mail à …* (voir [E-mails et étapes sensibles](#e-mails-et-étapes-sensibles)).

- **Si :** **Table**, **Moment** (avant ou après l’enregistrement), **Événement** (créé, modifié, supprimé ou bouton)
  et, avec « modifié », **Seulement si ces champs changent**. « bouton (manuel) » exclut les autres événements et règle
  le moment sur « après l’enregistrement » ; la condition s’appelle alors **Condition préalable**.
- **Et :** la **condition** dans l’éditeur de formules, avec les champs de la table, `lien.champ`, les tables enfants
  et les fonctions des règles (`changed`, `old`, `isblank`, `user`, `has_role`). Le bouton **« Modèle : le champ passe
  à une valeur »** demande un champ de sélection ou oui/non et une valeur de sa liste et en tire
  `changed(statut) and statut = 'confirmé'`, les événements « créé » et « modifié » et le champ ; une condition
  existante est remplacée.
- **Alors :** les **actions**, chaque type avec son propre formulaire. Avant l’enregistrement : *Remplir des champs de
  cet enregistrement* et *Empêcher l’enregistrement* (message par langue). Après l’enregistrement : *Créer un
  enregistrement* (table, « Seulement si aucun n’est encore lié »), *Modifier l’enregistrement lié* (lien), *Modifier
  les enregistrements enfants* (table enfant, lien, « Seulement les enfants où »), *Message à …* (personne qui a
  enregistré, rôle, personne d’un champ ou personnes désignées ; titre et texte) et *Tâche pour …* (les mêmes indications et une échéance). Un message uniquement à soi-même est une [règle
  personnelle](#règles-personnelles) ; l’indication sous « Personne qui a enregistré » le signale. Pour créer et
  modifier, chaque champ de la table cible reçoit une formule.

Les actions disponibles dépendent du moment ; les indications sous « Moment » et sous l’action nomment les autres. Si
vous changez de moment alors que des actions existent, SAFT demande confirmation et les supprime. Le formulaire
renseigne lui-même l’**effet**. Si le formulaire ne peut pas afficher une action (p. ex. à cause d’une
clé inconnue), seule cette action est verrouillée : elle s’appelle **« Uniquement dans le JSON »**, se déplace et se
supprime et reste telle qu’elle figure dans le JSON. Le formulaire entier n’est verrouillé que si le JSON n’est pas
une règle de cette forme. Il n’y a pas de condition propre
à une action : toutes les actions s’exécutent quand le déclencheur et la condition s’appliquent ; une autre condition
demande une deuxième règle. La vérification refuse une clé comme `when` sur une action.

**Personnes désignées :** dans *Message à …*, *E-mail à …* et *Tâche pour …* – dans les règles, les traitements et les
processus, là aussi dans *Tâche pour des personnes* – choisissez sous **« Personnes désignées »** une ou plusieurs
personnes avec recherche, au plus 20 (dans le JSON `"to": {"users": [IDs]}`). Sont proposés les membres actifs de l’app
qui voient la table sur laquelle l’action calcule. Le choix se combine avec la personne qui a enregistré, un rôle et une
personne d’un champ ; chaque personne reçoit le message une fois. Pour une tâche, les personnes forment un groupe comme
un rôle : l’une d’elles l’accomplit. SAFT vérifie à l’envoi si elle peut voir l’enregistrement (paragraphe suivant). Si
une personne choisie devient inactive, quitte l’app ou perd l’accès à la table, elle ne reçoit plus rien ; la règle
reste approuvée et continue. Le **résultat de la vérification** cite ces personnes dans une remarque, et le choix les
affiche comme « Nom (plus sélectionnable) » jusqu’à ce que vous les retiriez. S’il ne reste personne, le
paragraphe « S’il n’y a aucun destinataire » ci-dessous s’applique. L’onglet **« Utilisé dans »** d’une personne montre où elle
est désignée (voir [chapitre 1](#1-utilisateurs)). Les assistants ne choisissent pas de personnes : ils gardent
les personnes choisies ou les retirent ; vous choisissez les nouvelles dans le formulaire. Les règles et traitements
personnels ne connaissent que « à moi ».

**Seulement qui peut voir l’enregistrement :** le titre et le texte peuvent contenir des valeurs d’un enregistrement. Un
message ou un e-mail ne va donc qu’aux personnes qui peuvent le voir, selon le droit sur la table et les droits sur les
lignes. Cela vaut pour chaque type de destinataire, aussi pour la personne qui a enregistré ou démarré, dans les règles,
les traitements et les processus. Comptent l’enregistrement concerné (pour chaque résultat, ce résultat) et tout
enregistrement que le texte cite par `{{param(x).champ}}` ou `{{@nom.champ}}`. Sans enregistrement, le message va à
toutes les personnes choisies. Qui peut voir l’enregistrement lit aussi dans le texte les valeurs d’enregistrements liés
et les totaux que vous y placez ; ne citez que ce que tous les destinataires peuvent savoir. SAFT ne peut pas vérifier
les adresses e-mail libres.

Le journal d’un traitement ou d’un processus indique le nombre de personnes écartées, sans noms (« 2 personnes écartées
: elles n’ont pas le droit de voir l’enregistrement »). Une règle ne tient pas un tel journal à l’enregistrement ; là,
c’est l’essai qui le montre. Si personne ne peut voir l’enregistrement, le message ou l’e-mail est abandonné et
l’enregistrement réussit quand même. Une tâche est toujours créée ; pour elle, seul compte l’enregistrement auquel elle
est rattachée. La cloche l’annonce aux personnes désignées qui le voient. Si aucune ne le voit, la gestion des processus
reçoit le message **« Tâche que personne ne voit »**.

**S’il n’y a aucun destinataire :** si toutes les personnes choisies ont disparu, si le rôle n’a aucun membre ou si le
champ est vide, l’enregistrement réussit quand même, et les traitements et processus continuent :

- **Le message ou l’e-mail n’est pas envoyé.** Le journal d’un traitement ou d’un processus affiche « Non envoyé : il
  n’y a aucun destinataire » ; pour une règle, c’est l’essai qui le montre. Si la cause est la disparition des personnes
  ou un rôle vide, la gestion des processus reçoit le message **« … n’a plus de destinataire »**, au plus une fois en 24
  heures par action. SAFT ne signale pas un champ vide.
- **Une tâche est toujours créée.** La gestion des processus reçoit le message **« Tâche sans destinataire »** et peut
  effectuer la tâche elle-même. Qui reçoit plus tard un rôle vide voit aussi la tâche.
- **Une adresse non valide reste une erreur**, de même que, dans les traitements et processus, un e-mail destiné
  uniquement à une adresse vide.

### Conditions et valeurs

Les conditions et les valeurs sont des formules comme dans les champs calculés et la modification groupée, pour
l’enregistrement en cours : champs, `liaison.champ`, agrégats comme `count(anmeldungen)`, `if`, comparaisons,
`today()`. Si la table a des règles, SAFT recalcule d’abord les champs calculés afin que la condition voie des valeurs
actuelles. Les règles disposent en plus de :

| Fonction | Signification |
|---|---|
| `changed(champ)` | Le champ change avec cet enregistrement ; à la création : il est rempli ; à la suppression : jamais |
| `old(champ)` | valeur avant la modification ; vide à la création |
| `isblank(champ)` | Le champ est vide |
| `user()` | la personne qui enregistre ; un champ de type « Utilisateur » peut lui être comparé (`responsable = user()`) |
| `has_role('Direction')` | La personne qui enregistre a ce rôle de l’app ; le résultat de la vérification signale un rôle inconnu |

Modèles typiques : « le champ passe à une valeur » avec `changed(status) and status = 'confirmé'`, « pas de retour en
arrière » avec `old(status) = 'confirmé' and status <> 'confirmé'`, « seulement la direction » avec
`has_role('Direction') = 0`. Une règle ne lit pas de tables d’autres apps.

### Approbation et ordre

L’enregistrement crée une nouvelle **version** si le JSON a changé. Seule la version **approuvée** agit :
**« Approuver la version N »** vérifie la règle, montre l’effet sous forme de droits et active la règle – peut
approuver qui a *Processus: gérer* dans l’app et possède soi-même les droits de l’effet. « Actif » désactive une règle
sans la supprimer.

SAFT vérifie si l’approbation est toujours valable juste après des modifications des rôles, des droits, des comptes,
de l’app et du modèle de données, et en outre lors de l’exécution. Si la personne qui a approuvé est désactivée, s’il
lui manque des droits de l’effet ou si la règle ne correspond plus au modèle de données, la règle devient inactive et
les gestionnaires reçoivent le message « La règle … n’est plus approuvée et a été désactivée » avec un lien ;
l’enregistrement se poursuit sans elle. **« Dernières exécutions »** affiche une ligne **« Désactivée »** avec le
motif, le haut de la page la section **« Approbation invalide »**. La règle ne reprend effet qu’après une nouvelle
approbation (**« Approuver à nouveau la version N »**).

Plusieurs règles d’une table s’exécutent selon l’**ordre** (le plus petit nombre d’abord, à égalité selon la clé). Les
règles suivantes voient une valeur renseignée par une règle. Les règles s’exécutent après les valeurs par défaut,
« Reprendre de » et les numéros, et avant les plugins et les champs calculés.

### Refus et limites

Si une règle refuse, la personne voit le message avec le nom de la règle, p. ex. « Le cours Guitare est complet.
Veuillez utiliser la liste d’attente. (règle « Cours complet ») », et **rien** de la modification n’est enregistré. Si
une formule ne peut pas être calculée lors de l’enregistrement, SAFT refuse également (« La règle … n’a pas pu être
appliquée »). SAFT consigne les refus et les erreurs ; la règle les montre sous
[Dernières exécutions](#dernières-exécutions).

Les règles ne s’exécutent pas lors du chargement des données de démonstration, du recalcul des champs calculés ni de
l’attribution des numéros. L’import et la modification groupée les exécutent ; la phase de vérification d’une
modification groupée montre les refus par enregistrement. Pour la reprise d’anciennes données, la boîte de dialogue
d’import propose le réglage **« Ne pas exécuter les règles »**, seulement pour les personnes disposant de *Processus:
gérer* dans l’app et seulement si la table a des règles. Les règles ne sont pas encore transmises avec la définition
de l’app.

**Champs obligatoires :** si une règle avant l’enregistrement remplit un champ obligatoire à la **création** (`set`
avec l’événement « créé »), le formulaire, l’import, les traitements et l’interface ne l’exigent pas d’avance ; dans le
formulaire, le champ porte, au lieu de l’astérisque, l’indication « Rempli par la règle « … » à l’enregistrement ».
SAFT vérifie l’obligation après les règles : si le champ reste vide, p. ex. parce que la condition n’était pas
remplie, SAFT refuse (« « Date » est obligatoire ; la règle « … » n’a pas fixé de valeur »). Lors d’une modification et
avec « Ne pas exécuter les règles », l’obligation s’applique comme d’habitude. Le résultat de la vérification avertit
si une règle avec condition ou seulement à la modification remplit un champ obligatoire.

### Règles après l’enregistrement

Avec `"phase": "after"`, une règle s’exécute une fois l’enregistrement sauvegardé, mais toujours dans la même
transaction : si une action de suite échoue, **toute la modification** n’est pas enregistrée. Ses blocs sont des
commandes (`"block": "command"`) :

| Commande | Effet | Paramètres |
|---|---|---|
| `record.create` | crée un enregistrement dans une table de l’app | `table`, `values` ; avec `unless_linked: "<liaison>"` seulement si aucun enregistrement ne pointe encore vers celui enregistré par cette liaison – SAFT renseigne lui-même la liaison |
| `record.update` avec `record` | modifie l’enregistrement principal via un champ de liaison | `table`, `record` (le champ de liaison), `values` |
| `record.update` avec `children` | modifie des enregistrements enfants | `children` (table enfant), `via` (sa liaison vers cette table), `where` facultatif, `values` |
| `notify` | notification dans la cloche | `to` avec `"starter": true` (la personne qui a enregistré), `role` ou `user` (un champ utilisateur), `title`, `text` avec `{{champ}}` |
| `task.create` | tâche dans « Mes tâches », liée à l’enregistrement enregistré | comme `notify`, plus `timeout` (échéance ; une fois atteinte, SAFT rappelle une fois), voir [Étapes pour des personnes](#étapes-pour-des-personnes) |

Les valeurs sont des formules pour l’enregistrement sauvegardé, p. ex. `"bemerkungen": "'Rechnung storniert'"` ou
`"plaetze": "kurs.plaetze + 1"`. Exemple de l’école de musique : quand une facture est annulée, ses positions reçoivent
un rabais de 100 %, l’élève une remarque et la personne qui a enregistré une notification.

```json
{
  "format": "saft-process/1",
  "kind": "rule",
  "key": "rechnung-storniert",
  "trigger": {
    "on": "record",
    "table": "musikschule_rechnungen",
    "events": [
      "updated"
    ],
    "when": "changed(status) and status = 'storniert'"
  },
  "phase": "after",
  "effect": [
    {
      "command": "notify"
    },
    {
      "command": "record.search",
      "table": "musikschule_rechnungspositionen"
    },
    {
      "command": "record.update",
      "table": "musikschule_rechnungspositionen"
    },
    {
      "command": "record.update",
      "table": "musikschule_schueler"
    }
  ],
  "steps": [
    {
      "id": "positionen",
      "block": "command",
      "command": "record.update",
      "children": "musikschule_rechnungspositionen",
      "via": "rechnung",
      "values": {
        "rabatt_prozent": "100"
      }
    },
    {
      "id": "schueler",
      "block": "command",
      "command": "record.update",
      "table": "musikschule_schueler",
      "record": "schueler",
      "values": {
        "bemerkungen": "'Rechnung storniert'"
      }
    },
    {
      "id": "info",
      "block": "command",
      "command": "notify",
      "to": {
        "starter": true
      },
      "title": "Facture {{rechnungsnummer}} annulée",
      "text": "Positions mises à 100 % de rabais."
    }
  ]
}
```

L’effet nomme `record.create` ou `record.update` par table cible, `notify` et `record.search` sur chaque table que la
règle lit. Les commandes s’exécutent avec les droits de l’effet, sans les droits sur les lignes de la personne ; les
champs obligatoires et les règles de champ et de table de la table cible s’appliquent toujours. Les notifications ne
partent qu’une fois tout enregistré. Une règle ne peut pas supprimer d’enregistrements ; les traitements le font.

### Chaînes

Ce qu’une règle écrit après l’enregistrement déclenche à nouveau des règles – une **chaîne**, p. ex. commande →
livraison → notification. Une chaîne compte au plus **5 niveaux** ; au-delà, SAFT s’arrête avec « La chaîne de règles
dépasse 5 niveaux à « … » » et n’enregistre rien. La même règle ne s’exécute qu’une fois par enregistrement dans une
chaîne. Si des règles peuvent se déclencher mutuellement, le résultat de la vérification avertit (« Cette règle peut se
redéclencher par d’autres règles ») ; ce n’est pas interdit.

### Essai

**« Essai »** en haut de l’éditeur exécute la version qui se trouve dans l’éditeur, même si elle n’est pas encore
approuvée. Vous choisissez l’**événement** et un **enregistrement** que vous pouvez voir : pour « créé », SAFT en crée
une copie, pour « modifié » vous indiquez le champ et la nouvelle valeur, pour « supprimé » il est supprimé. Toutes
les règles de la table et de la chaîne s’exécutent aussi. Le résultat indique en mots quelle règle s’est exécutée, si
la condition était remplie et ce qu’elle a fait ou refusé – sans valeurs d’enregistrements ; ce qu’une action
déclenche figure en retrait en dessous. Si une modification déclenche à nouveau une règle, la trace le dit : elle ne
s’exécute qu’une fois par sauvegarde et par enregistrement. Ensuite tout est annulé : rien ne reste enregistré, aucune
notification ne part et `rule_runs` ne reçoit aucune entrée. Peut lancer un essai quiconque pourrait approuver la
règle.

### Annulation et historique

Les modifications par une règle figurent dans l’historique de l’enregistrement modifié avec **« (par la règle « Nom ») »** ;
la personne indiquée est celle qui a enregistré. Si un traitement ou une modification groupée déclenche une règle, ses
suites en font partie : **« Annuler »** le traitement ou la modification groupée les reprend, et l’annulation elle-même
n’exécute aucune règle. « Annuler » dans l’historique d’un seul enregistrement est en revanche un enregistrement
ordinaire pendant lequel les règles s’exécutent. Les notifications ne peuvent pas être annulées ; le résumé l’indique
pour chaque notification.

### Dernières exécutions

En bas de la page d’une règle, **« Dernières exécutions »** indique quand la règle a agi : **Heure**, **Résultat**
(refusée, erreur et, avec « Journal détaillé », exécutée et condition fausse), **Déclencheur**, **Enregistrement** (lien
vers la vue des données si vous voyez la table), **Personne**, **Chaîne** (identifiant court et niveau, utilisable
comme filtre : toutes les exécutions du même enregistrement), **Version**, **Durée** et **Message**. Les valeurs des
enregistrements n’y figurent jamais. La liste est visible pour toute personne qui peut modifier la règle.

Par défaut, SAFT ne consigne que les refus et les erreurs. Le réglage **« Journal détaillé »** (en haut de la section «
Règle », près de « Actif ») ajoute chaque exécution et chaque condition non remplie – pratique pendant la mise en place,
mais nombreuses entrées lors d’un gros import. La tâche système **« Réduire le journal des règles »** supprime chaque
jour à 03:35 les entrées de plus de 30 jours ([Tâches planifiées](#12-tâches-planifiées)). Pour un bouton, chaque clic
figure toujours dans la liste comme « exécutée » ou « ignorée ». Les règles personnelles n’ont pas ce réglage ; pour
elles, seules les erreurs y figurent, les messages eux-mêmes dans la cloche.

### Démarrer un processus depuis une règle

Une règle **après l’enregistrement** peut démarrer un [processus](#19-processus-automatisation) qui s’exécute pour
un enregistrement de sa table. Dans le formulaire, c’est l’action **« Démarrer un processus »** : vous choisissez le
processus (sont proposés les processus validés de l’app rattachés à cette table) et indiquez pour chacun de ses
paramètres une formule sur l’enregistrement. En JSON :

```json
{ "id": "ueberwachen", "block": "command", "command": "process.start", "process": "zahlung_ueberwachen",
  "params": { "hinweis": "'Vom Knopf gestartet'" } }
```

- **Enregistrement :** l’enregistrement déclencheur est transmis sans indication ; le processus le connaît sous
  `@record`.
- **Après l’enregistrement :** le démarrage n’a lieu qu’une fois l’écriture terminée. Si l’enregistrement échoue, rien
  ne démarre ; l’essai nomme le processus, mais ne le démarre pas.
- **Une fois par enregistrement :** si une instance du processus s’exécute déjà pour l’enregistrement, aucune seconde
  ne démarre. Un processus désactivé est ignoré, l’enregistrement réussit.
- **Effet et validation :** l’effet de la règle indique `{ "command": "process.start", "process": "<clé>" }` ; la
  personne qui valide la règle a besoin de *Processus : gérer*. La personne qui enregistre n’a besoin d’aucun droit de
  lancement.
- **Impossible :** avec l’événement « supprimé » et dans les règles personnelles. L’assistant des règles ne propose
  pas cette action.

### Bouton dans la ligne de données

Une règle avec l’événement **bouton** (`"events": ["manual"]`) s’exécute quand quelqu’un la déclenche dans la vue des
données, p. ex. « Créer une confirmation » pour des inscriptions sélectionnées. Elle a le moment « après
l’enregistrement » et les mêmes actions (créer un enregistrement, modifier des enregistrements, Message à …), mais pas
de champs sous `fields`. La condition est la **Condition préalable** par enregistrement : si elle ne s’applique pas,
l’enregistrement est ignoré. `changed()` y est faux, `old(champ)` la valeur enregistrée et `user()` la personne qui
clique.

- **Où :** dans le menu d’une ligne et comme action groupée pour les lignes sélectionnées, dans la vue des données et
  dans les tables de détail, pas dans la corbeille. Le libellé est le nom de la règle.
- **Confirmation :** Un dialogue indique le résumé de la règle et le nombre d’enregistrements. Ensuite SAFT annonce
  « exécutée pour n, ignorée pour m ».
- **Tout ou rien :** Un clic est une transaction sur tous les enregistrements sélectionnés. Si une action échoue pour
  un enregistrement, rien n’est enregistré, et le message nomme la règle. Au plus autant d’enregistrements que pour les
  actions groupées (`APP_DATA_BULK_MAX`) ; les enregistrements que la personne ne voit pas selon ses droits sur les
  lignes ne sont pas traités.
- **Droit :** L’approbation crée le droit d’app **« Exécuter la règle : nom »**, que vous attribuez dans le formulaire
  des rôles. Le bouton est visible pour les personnes disposant de ce droit ou de *Processus: gérer*, si elles peuvent
  voir la table.
- **Historique et essai :** Les suites figurent dans l’historique avec « (par la règle « Nom ») ». L’[essai](#essai)
  connaît l’événement « bouton » avec un enregistrement choisi. Un clic ne peut pas encore être annulé dans son
  ensemble ; vous annulez les enregistrements un par un dans l’historique.

Si le bouton n’a été exécuté pour **aucun** enregistrement, SAFT affiche, à la place du message de réussite, un
avis avec la raison : la **description** de la règle et, seulement si elle n’en a pas, la condition telle quelle.
Rédigez donc dans la description d’une règle à bouton une phrase qui énonce la condition préalable, p. ex.
« Uniquement pour les factures envoyées avec un montant ouvert. » Si le bouton n’a été exécuté que pour une partie, la
même phrase complète le message de réussite.

### Règles personnelles

Une **règle personnelle** envoie à sa propriétaire un message dans la cloche quand quelqu’un d’autre crée ou modifie un
enregistrement et que la condition s’applique, p. ex. « Préviens-moi quand une inscription est confirmée ». Elle se
crée avec **« Règle personnelle … »** dans la liste des règles, avec le droit d’app *Processus: automatisations
personnelles* et le droit de voir la table.

- **Forme :** table, événement « créé » et/ou « modifié » (avec des champs), condition et comme seule action **« Alors :
  message à moi »** avec titre et texte. La condition et les espaces réservés ne connaissent que les champs de cet
  enregistrement, ni enregistrements liés ni résumés. Dans le JSON, c’est un bloc `notify` à `{"owner": true}` sans
  `effect`.
- **Sans approbation :** Chaque version valide s’applique dès l’enregistrement. Au plus 20 règles personnelles par
  personne et par app.
- **Ce qui est signalé :** seulement les enregistrements que la propriétaire peut voir selon ses droits sur les lignes,
  et seulement les modifications d’autres personnes (aussi par import, traitements et règles), pas les siennes. Si de
  nombreux enregistrements s’appliquent en même temps, 5 messages individuels arrivent, puis un message récapitulatif
  avec un lien vers la table. Le message renvoie à l’enregistrement. Une règle personnelle ne modifie rien et
  n’empêche jamais l’enregistrement.
- **En pause :** Sans le droit, sans accès à la table ou avec un compte inactif ou supprimé, la règle est en pause ; la
  liste en indique la raison. Si le compte est restauré, elle s’applique de nouveau. SAFT ne supprime les règles
  personnelles d’un compte que lorsque celui-ci est supprimé définitivement.
- **Liste :** La propriétaire voit ses règles personnelles, l’administration de l’app les voit toutes, avec
  « Personnel · nom » dans la colonne **« Portée »** et le filtre du même nom. L’administration peut consulter et désactiver les règles
  personnelles d’autrui (la propriétaire en est informée) ; seule la propriétaire peut les modifier. Les règles
  personnelles ne sont pas exportées avec l’app.
- **Rappel selon une date :** Une règle n’agit qu’à l’enregistrement. Pour « signaler une semaine avant la date
  prévue », utilisez un [traitement](#17-traitements-automatisation) personnel avec planification.

### Assistant pour les règles

Avec le droit d’app **Assistant IA : Automatisation**, le bouton **Assistant** sur **« Créer »** et **« Modifier »**
d’une règle ouvre un panneau à côté du formulaire, comme pour les [traitements](#assistant-pour-les-traitements). La
personne a aussi besoin de *Processus: gérer* dans l’app, de l’interrupteur principal et d’un fournisseur configuré
([chapitre 13](#13-fonctions-ia)). Décrivez la règle avec vos mots, p. ex. « Un projet ne peut passer à un statut
terminé que si une date de fin est saisie », ou ce qui doit y changer.

- **Brouillon :** L’assistant travaille sur la règle telle qu’elle figure dans l’éditeur (aussi après des modifications
  dans le formulaire ou le JSON). Il définit table, événements, champs, condition et moment et modifie les actions par
  leur identifiant ; les autres restent. Après chaque étape, SAFT vérifie comme sur la page ; il corrige une erreur une
  fois, et s’il en reste une, il la nomme.
- **Une règle par page :** Si une partie de la demande exige une autre condition (p. ex. « priorité haute pour must
  do » à côté de « terminé seulement avec date de fin »), l’assistant ne construit que cette règle et décrit la
  deuxième ; vous la créez avec **« Créer »** dans la liste, où l’assistant peut aussi la construire.
- **Sous la réponse :** **« Vérification »** (sans erreur ou combien), les avertissements et le **résumé** en phrases,
  sans IA. L’assistant ne fait pas d’essai ; vous le lancez après l’enregistrement avec **« Essai »** sur un
  enregistrement de votre choix ([Essai](#essai)).
- **Appliquer :** **« Appliquer »** place la règle dans le JSON, avec l’effet que SAFT déduit ; le formulaire « Si … et
  … alors » en découle. À la création, l’assistant remplit les champs vides nom, description et clé. **« Annuler »**
  rétablit l’état d’avant. L’enregistrement se fait avec **« Créer »** ou **« Enregistrer »** ; la nouvelle version ne
  prend effet qu’avec l’[approbation](#approbation-et-ordre). L’IA n’enregistre ni n’approuve jamais.
- **Expliquer :** Sur demande (« Explique-moi la règle »), l’assistant explique la règle plus en détail et ne change
  rien. Le résumé sous l’éditeur reste sans IA.
- **Niveau de données 0 :** Le modèle voit tables, champs, formules, la règle et les erreurs de vérification, ni
  enregistrements ni nombres. La conversation est une session par personne et par règle ; à la création, elle passe à
  la nouvelle règle avec « Créer ».
- **Modèle :** entrée « Automatisation » sous **Modèle par assistant** ([Configuration](#configuration)), commune avec
  les traitements.
- **Rôles et règles personnelles :** L’assistant connaît les noms des rôles de l’app et ne propose que ceux-ci. Si vous
  souhaitez un message uniquement à vous-même, il renvoie à « Règle personnelle … » ; les pages des règles personnelles
  n’ont pas d’assistant.

## 19. Processus (automatisation)

Un **processus** est un déroulement de commandes et de conditions qui s’arrête à des **points d’attente** et continue
plus tard de lui-même – pour les relances et les délais, par exemple « relancer une facture 10 jours après
l’échéance ». Contrairement à un [traitement](#17-traitements-automatisation), un processus ne sélectionne pas
d’ensemble et n’a pas d’aperçu : il concerne un cas, le plus souvent un enregistrement que la personne qui le lance
indique comme paramètre, et peut tourner plusieurs fois en parallèle. La façon dont les utilisatrices et utilisateurs
lancent un processus est décrite dans le [Guide de l’utilisateur 4.20](USER_GUIDE.fr.md#420-lancer-des-processus).
Un processus attend le **temps**, un **enregistrement** ou une **personne** (approbation ou saisie dans « Mes tâches »)
ou un **sous-processus** ; il peut répéter des étapes, traiter des ensembles et démarre à la main, à
l’enregistrement, depuis une règle ou selon une planification. Les processus appartiennent à une app, mais
ne voyagent pas avec la définition de l’app ; la démo de l’école de musique crée « Rechnung nachfassen » par le seeder
de démo.

**Menu :** **Automatisation › Processus**, visible pour toutes les personnes ayant *Processus: gérer* et pour celles
qui peuvent lancer un processus. La liste montre par processus le nom, actif, la version, les **Instances ouvertes**
(en attente, en cours, suspendues) et l’app.

### Créer un processus

**« Créer processus »** demande l’app, la clé, le nom, la description et la définition en JSON au format
`saft-process/1` avec `"kind": "process"`. Au-dessus figure le formulaire « Déroulement » (voir la section
Formulaire « Déroulement » d’un processus ci-dessous). Sous le JSON figurent, comme pour un traitement, le
**résultat du contrôle**, le **résumé** en phrases et l’**effet**.

```json
{
  "format": "saft-process/1", "kind": "process", "key": "rechnung_nachfassen",
  "trigger": { "on": "manual" },
  "params": [
    { "name": "rechnung", "type": "record", "table": "musikschule_rechnungen", "required": true },
    { "name": "tage", "type": "number", "default": 10 }
  ],
  "effect": [ { "command": "record.search", "table": "musikschule_rechnungen" }, { "command": "notify" } ],
  "steps": [
    { "id": "warten", "block": "wait", "until": "add_days(param(rechnung).faellig_am, param(tage))" },
    { "id": "pruefen", "block": "if", "condition": "param(rechnung).offen > 0",
      "then": [ { "id": "melden", "block": "command", "command": "notify", "to": { "role": "Musikschule" },
                  "title": { "de": "Rechnung {{param(rechnung).rechnungsnummer}} ist noch offen" } } ] }
  ]
}
```

| Bloc | Signification |
|---|---|
| `command` | une commande comme dans un traitement : `record.create`, `record.update`, `record.update_where`, `record.delete`, `record.restore`, `notify`, `task.create`, `document.generate` pour un enregistrement ; `as` retient un enregistrement créé sous `@name`, également au-delà des points d’attente |
| `if` | condition sous forme de formule avec les branches `then` et `else`, à n’importe quelle profondeur |
| `wait` | point d’attente : `until` avec une formule donnant une date ou un instant, ou `for` avec `{ "minutes": n }`, `{ "hours": n }` ou `{ "days": n }`, ou `when` avec une condition sur un enregistrement, plus `timeout` et `on_timeout` (voir « Processus pour un enregistrement ») |
| `human` | étape pour des personnes : approbation ou saisie, à des personnes ou à un rôle, avec échéance (voir « Étapes pour des personnes ») |
| `repeat` | répète ses étapes jusqu’à ce qu’une condition soit remplie (voir « Répéter, sous-processus et ensembles ») |
| `call` | lance un autre processus comme sous-processus, avec ou sans attente |
| `select`, `foreach` | sélectionne un ensemble et le traite par enregistrement, comme dans un traitement mais sans aperçu |
| `fail` | arrête avec le message sous `message` (par langue) ; l’instance a échoué |
| `end` | termine le processus prématurément comme terminé |

- **Enregistrement du processus :** un paramètre de type `record` ; vous lisez ses champs avec `param(nom).champ`, y
  compris à travers les relations. C’est l’état au moment de l’étape qui est lu, pas celui du lancement.
- **`wait` :** Une date sous `until` réveille à 00:00. Si le moment est déjà passé lorsque le point d’attente est
  atteint, le processus continue sans s’arrêter ; le protocole le note. `today()` et `now()` désignent le moment du
  tronçon concerné, pas le lancement.
- **Un tronçon, tout ou rien :** Les étapes d’un point d’attente au suivant s’exécutent dans une seule transaction. Si
  l’une échoue, tout le tronçon est annulé et l’instance a échoué.
- **Pas encore possible :** `preview` et les processus personnels ; le contrôle les refuse avec une indication.
- **À partir de mots :** sur demande, l’[assistant pour les processus](#assistant-pour-les-processus) construit le
  processus.

### Formulaire « Déroulement » d’un processus

Au-dessus du JSON figure, comme pour un traitement, le formulaire **« Déroulement »** : formulaire et JSON avancent
ensemble, c’est le JSON qui est enregistré, et le formulaire inscrit lui-même l’effet. Contrairement à un traitement,
un processus n’a pas de forme fixe. Le formulaire a trois parties, repliées et avec une indication brève :

- **Paramètres :** comme pour un traitement.
- **Déclencheur :** « À la main, selon un horaire ou comme sous-processus » ou « Pour un enregistrement » avec la
  table, les événements (créé, modifié), les champs et la condition (voir la section Processus pour un enregistrement
  ci-dessous).
  Avec « Pour un enregistrement », il y a aussi l’interrupteur **« Démarrer à la main sur l’enregistrement »**. Pour
  une tâche, un message ou un e-mail, « Personne du champ ou du paramètre » propose les paramètres « Personne » à côté
  des champs de type personne ; les personnes fixes se trouvent sous « Personnes désignées » (voir
  [Formulaire « Si … et … alors »](#formulaire--si--et--alors-)).
- **Étapes :** dans un ordre libre et imbriquées : *Attendre* (une durée, jusqu’à un moment précis ou jusqu’à ce
  qu’un enregistrement remplisse une condition, avec un délai et les étapes à l’expiration du délai), *Tâche pour des
  personnes* (valider ou saisir des indications), *Condition*, *Répéter*, *Démarrer un sous-processus*, *Sélection* et
  *Par résultat*, *Interrompre avec un message*, *Terminer le processus* et les commandes des traitements, y compris
  *Générer un document*.

À chaque endroit, le choix du type ne propose que ce que le processus y autorise : par résultat, ni attente ni tâche ;
dans une répétition, pas de sélection. À chaque endroit, les éditeurs de formules connaissent l’enregistrement, les
paramètres et les résultats des étapes précédentes. Une étape que le formulaire ne peut pas afficher apparaît comme
**« Uniquement dans le JSON »** : avec son libellé exact, déplaçable et supprimable ; cela vaut pour les commandes
`record.create_each`, `record.update_where` et `record.restore`, pour les clés inconnues et pour les étapes à plus de
cinq niveaux. Un déclencheur ou des paramètres que le formulaire ne connaît pas sont verrouillés en tant que partie ;
le reste demeure modifiable. Les quatre processus de l’école de musique tiennent entièrement dans le formulaire.

### Processus pour un enregistrement

Avec `"trigger": { "on": "record", "table": … }`, un processus s’exécute **pour un enregistrement** d’une table du
concepteur de tables. L’exemple **« Zahlung überwachen »** de l’école de musique démarre lorsqu’une facture est envoyée
et attend son paiement :

```json
{
  "format": "saft-process/1", "kind": "process", "key": "zahlung_ueberwachen",
  "trigger": { "on": "record", "table": "musikschule_rechnungen", "events": ["updated"], "fields": ["status"],
               "when": "status = 'versendet' and offen > 0" },
  "effect": [ { "command": "record.search", "table": "musikschule_rechnungen" }, { "command": "notify" } ],
  "steps": [
    { "id": "zahlung", "block": "wait", "when": "offen <= 0", "timeout": "add_days(faellig_am, 10)",
      "on_timeout": [
        { "id": "erinnern", "block": "command", "command": "notify", "to": { "role": "Musikschule" },
          "title": { "de": "Rechnung {{rechnungsnummer}} ist zehn Tage nach Fälligkeit noch offen" } },
        { "id": "ende", "block": "end" } ] },
    { "id": "bezahlt", "block": "command", "command": "notify", "to": { "role": "Musikschule" },
      "title": { "de": "Rechnung {{rechnungsnummer}} ist bezahlt" } }
  ]
}
```

- **Démarrage à l’enregistrement :** avec `events` (`created`, `updated`), plus `fields` et `when` comme pour les
  [règles](#18-règles-automatisation) (`changed()`, `old()`). Le démarrage a lieu après l’enregistrement ; le premier
  tronçon s’exécute aussitôt. Les paramètres obligatoires ont besoin d’une valeur par défaut, car personne ne les
  saisit. Aucun processus ne démarre à la suppression.
- **Démarrage depuis une règle :** sans `events`, seule l’action « Démarrer un processus » d’une règle de la même
  table démarre le processus (chapitre 18), y compris par un bouton. Les deux se combinent, comme dans l’exemple.
- **`@record` :** l’enregistrement est disponible dans les formules et les espaces réservés (`offen`,
  `@record.status`, `{{rechnungsnummer}}`) et il est la cible de `record.update` sans `table`. Chaque tronçon lit
  l’état actuel.
- **Démarrage manuel depuis l’enregistrement :** avec `"manual": true` (voir
  [Démarrage manuel depuis un enregistrement](#démarrage-manuel-depuis-un-enregistrement)).
- **Une fois par enregistrement :** une instance ouverte au plus par processus et enregistrement. Un tel processus
  n’a pas de « Lancer ».
- **`wait` avec `when` :** une condition sur l’enregistrement du processus ou, avec `record`, sur un autre (`@nom`,
  `param(x)`). Elle ne lit que les champs de cet enregistrement, y compris les champs calculés comme une somme sur des
  enregistrements enfants ; le contrôle refuse les champs d’enregistrements liés, `count()` et `exists()`. Si la
  condition est déjà remplie, le processus ne s’arrête pas.
- **`timeout` et `on_timeout` :** l’échéance est une formule (date ou moment) ou une durée comme pour `for`. Lorsqu’elle
  est atteinte, les blocs sous `on_timeout` s’exécutent ; sans `on_timeout`, l’instance échoue et l’administration de
  l’app reçoit une notification. Sans `timeout`, le contrôle avertit : l’instance attendrait sinon indéfiniment.
- **Réveil :** chaque modification de l’enregistrement par SAFT vérifie la condition juste après l’enregistrement,
  même si seul un champ calculé change (p. ex. par un nouveau paiement). La page de l’instance indique « Attend
  Factures : …, au plus tard jusqu’au … » ; **Poursuivre maintenant** continue comme si la condition était remplie.
- **Enregistrement supprimé :** l’instance se termine comme annulée.
- **Tables connectées :** pour les tables du connecteur de tables, ni le déclencheur ni `wait` avec `when` n’existent ;
  SAFT ne remarque pas les modifications dans la base de données externe. Attendez plutôt le temps et vérifiez ensuite
  avec `if`.
- **Notifications :** si une instance démarrée d’elle-même s’arrête, c’est l’administration de l’app qui l’apprend,
  pas la personne qui a enregistré.
- **Restauration :** après la restauration des données d’une app, les instances ouvertes continuent avec l’état
  restauré ; SAFT vérifie à nouveau tous les points d’attente et en informe l’administration.
- **Chaînes :** si un processus modifie la table à laquelle il est rattaché, le contrôle avertit. Si processus et
  règles se déclenchent sur plus de 5 niveaux, l’enregistrement déclencheur échoue avec un message.

### Démarrage manuel depuis un enregistrement

Avec `"manual": true` dans le déclencheur (dans le formulaire, l’interrupteur **« Démarrer à la main sur
l’enregistrement »**), un processus pour un enregistrement se démarre aussi à la main, là où se trouve l’occasion :
**« Démarrer un workflow »** dans le dialogue **« Workflows »** de l’enregistrement (icône dans la ligne de la liste des
données) et comme action groupée pour les enregistrements cochés ([Guide de l’utilisateur 4.23](USER_GUIDE.fr.md#423-workflows-sur-un-enregistrement)). Le
dialogue montre le résumé et les paramètres du processus. Un modèle typique est « Demander une approbation » :

```json
{
  "format": "saft-process/1", "kind": "process", "key": "freigabe_einholen",
  "trigger": { "on": "record", "table": "musikschule_rechnungen", "manual": true },
  "params": [
    { "name": "pruefer", "type": "person", "required": true, "label": { "fr": "Qui approuve ?" } },
    { "name": "prioritaet", "type": "text", "options": ["hoch", "normal"], "default": "'normal'" }
  ],
  "effect": [ { "command": "record.search", "table": "musikschule_rechnungen" }, { "command": "notify" } ],
  "steps": [
    { "id": "freigabe", "block": "human", "kind": "approve", "to": { "user": "param(pruefer)" }, "as": "ok",
      "title": { "fr": "Approuver la facture {{rechnungsnummer}} ({{param(prioritaet)}})" } },
    { "id": "melden", "block": "command", "command": "notify", "to": { "starter": true },
      "title": { "fr": "Facture {{rechnungsnummer}} : {{param(pruefer)}} a décidé" } }
  ]
}
```

- **Qui peut démarrer :** qui peut lancer le processus (*Lancer le processus*, par processus) et lire la table. Le
  processus doit être actif et approuvé. Il n’y a pas de nouveau droit.
- **Avec ou sans `events` :** sans `events`, le processus ne démarre qu’à la main ou depuis une règle ; avec `events`,
  aussi à l’enregistrement. Les paramètres obligatoires ont alors besoin d’une valeur par défaut.
- **Plusieurs enregistrements :** une instance par enregistrement, au plus 50 par clic. Les enregistrements où le
  processus s’exécute déjà ou que la personne ne voit pas sont ignorés ; le message en donne le nombre.
- **Paramètre « Personne » :** la sélection propose les membres actifs de l’app qui peuvent lire l’enregistrement (s’il
  y en a plusieurs : tous ceux cochés), aussi selon leurs droits sur les lignes. SAFT le vérifie à chaque lancement.
  Un horaire ignore un processus avec un paramètre « Personne » obligatoire, car personne ne le saisit.
- **Section « Workflows » :** montre sur l’enregistrement les instances en cours avec état, responsables et lien vers
  la tâche, et les dix dernières terminées avec leur résultat. Visible pour toutes les personnes qui lisent
  l’enregistrement ; les liens seulement pour celles qui peuvent voir l’instance ou la tâche. **« Retirer »** annule
  l’instance (les tâches ouvertes tombent) et revient à la personne qui a démarré et à la surveillance ou la gestion
  des processus.
- **Pas inclus :** tables connectées et processus personnels.

### Modèles fournis

SAFT fournit quatre workflows fréquents comme **modèles**. Vous activez un modèle pour une table ; SAFT crée alors une
**copie** sous forme de processus ordinaire pour un enregistrement, avec `"manual": true` et les paramètres du modèle.
Vous modifiez ensuite la copie comme tout autre processus ; le modèle lui-même n’en change pas.

| Modèle | Déroulement | Responsable |
|---|---|---|
| **Demander une approbation** | tâche « Veuillez approuver : … » jusqu’à l’échéance ; la personne qui a lancé apprend « Approuvé » ou « Refusé » avec la remarque | une personne choisie au lancement, ou un rôle |
| **Demander une information** | tâche « Veuillez fournir l’information : … » avec la question du dialogue de lancement jusqu’à l’échéance ; la réponse va à la personne qui a lancé | une personne choisie au lancement, ou un rôle |
| **Me le rappeler** | attend jusqu’à la date choisie, puis rappelle l’enregistrement à la personne qui a lancé dans la cloche | – |
| **Prise de connaissance** | tâche « Veuillez prendre connaissance : … », qui peut seulement être confirmée (`"kind": "confirm"`) ; la personne qui a lancé en est informée avec la remarque | un rôle |

Les textes nomment l’enregistrement avec le premier champ affiché et la table, p. ex. « Veuillez approuver :
R-2026-001 (Rechnungen) », et existent dans toutes les langues.

**Activer :** **« Activer un modèle »** se trouve en haut de **Automatisation › Processus** (vous y choisissez d’abord
l’app et la table) et dans le **Concepteur de tables** lors de la modification d’une table (pour cette table). Le
dialogue demande :

- **Modèle** avec sa description. S’il est déjà activé pour la table, une remarque nomme les copies existantes ; une
  autre copie doit avoir un autre nom.
- **Responsable :** « Personne choisie au lancement » (le dialogue de lancement demande la personne, voir le paramètre
  « Personne ») ou « Rôle » avec un rôle de l’app.
- **Échéance en jours (par défaut) :** le dialogue de lancement propose aujourd’hui plus ce nombre de jours ; la
  personne qui lance peut changer la date.
- **Clé, nom et description :** préremplis (clé p. ex. `approval_rechnungen`, pour une autre copie
  `approval_rechnungen_2`), nom et description par langue. La clé est ensuite fixe ; elle donne le droit
  *Lancer le processus*.
- **Peuvent lancer :** rôles de l’app qui reçoivent le droit *Lancer le processus*. Sont proposés les rôles qui lisent
  la table ; ils ne sont offerts que si vous pouvez modifier les rôles de l’app (droit « Rôles : modifier »).
- **Approuver et activer tout de suite** (coché par défaut) : vous approuvez la copie avec vos droits, comme avec
  « Approuver la version 1 ». Sans la coche, ou si l’approbation échoue faute de droits, un brouillon inactif est créé ;
  le message en donne la raison.
- **Déroulement :** le résumé de la copie, tel que le dialogue de lancement le montrera.

Qui active a besoin de *Processus : gérer* dans l’app. Le dialogue ne propose ni tables connectées ni tables inactives.

**Origine :** la page de la copie indique sous les informations **« Modèle : Demander une approbation, version 1 »**.
Si une mise à jour ultérieure de SAFT apporte une version plus récente du modèle, une remarque l’indique ; la copie
n’en change pas.

**Dans les paquets d’app :** une copie est un processus ordinaire et voyage dans le paquet sous `automations`, sans
mention de l’origine. L’école de musique fournit « Demander une approbation » pour les factures (rôle « Musikschule »)
et « Me le rappeler » pour les élèves.

### Étapes pour des personnes

Avec le bloc **`human`**, un processus attend une personne : une **approbation** (`"kind": "approve"`, approuver ou
refuser avec une remarque), une **saisie** (`"kind": "input"` avec `fields`) ou une **prise de connaissance**
(`"kind": "confirm"`, seulement confirmer avec une remarque, pas de refus). La tâche apparaît chez les
destinataires sous **Mes tâches** ([Guide de l’utilisateur 4.21](USER_GUIDE.fr.md#421-mes-tâches)), dans le widget du
même nom et dans la cloche ; une fois effectuée, le processus continue immédiatement. L’exemple **« Zahlungsaufschub »**
(report de paiement) de l’école de musique demande à la personne qui lance le motif et le nombre de jours et soumet la
demande au rôle « Schulleitung » (l’administration demande, la direction décide) :

```json
{
  "format": "saft-process/1", "kind": "process", "key": "zahlungsaufschub",
  "trigger": { "on": "manual" },
  "params": [ { "name": "rechnung", "type": "record", "table": "musikschule_rechnungen", "display": ["rechnungsnummer"] } ],
  "effect": [ { "command": "record.search", "table": "musikschule_rechnungen" }, { "command": "notify" } ],
  "steps": [
    { "id": "antrag", "block": "human", "kind": "input", "to": { "starter": true }, "as": "antrag",
      "record": "param(rechnung)",
      "title": { "fr": "Motiver le report de la facture {{param(rechnung).rechnungsnummer}}" },
      "fields": [ { "name": "grund", "type": "text", "required": true, "label": { "fr": "Motif" } },
                  { "name": "tage", "type": "number", "default": "30", "required": true, "label": { "fr": "Jours de report" } } ] },
    { "id": "freigabe", "block": "human", "kind": "approve", "to": { "role": "Schulleitung" }, "as": "freigabe",
      "timeout": "add_days(today(), 5)", "record": "param(rechnung)",
      "title": { "fr": "Reporter la facture {{param(rechnung).rechnungsnummer}} de {{@antrag.tage}} jours" },
      "text": { "fr": "Motif : {{@antrag.grund}}" } },
    { "id": "ergebnis", "block": "if", "condition": "@freigabe.approved",
      "then": [ { "id": "freigegeben", "block": "command", "command": "notify", "to": { "starter": true },
                  "title": { "fr": "Report approuvé" } } ],
      "else": [ { "id": "abgelehnt", "block": "command", "command": "notify", "to": { "starter": true },
                  "title": { "fr": "Report refusé" }, "text": "{{@freigabe.comment}}" } ] }
  ]
}
```

- **`to` :** comme pour `notify` : `"starter": true` (la personne qui a lancé), `role` (un rôle de l’app) et `user`
  (une formule qui donne une personne, par exemple un champ de type « Utilisateur » de l’enregistrement du processus, ou
  `param(x)` avec un paramètre « Personne ») ;
  plusieurs indications s’additionnent. Un rôle s’applique en continu : qui le reçoit plus tard voit aussi la tâche.
  Si personne ne peut effectuer la tâche, elle est créée quand même, et la gestion des processus reçoit le message
  « Tâche sans destinataire ».
- **`record` :** l’enregistrement dont il s’agit dans la tâche, p. ex. `"record": "param(rechnung)"` ou `@nom` d’une
  étape précédente. « Mes tâches » l’affiche comme lien, pour que personne ne doive le chercher. Sans indication, la
  tâche est liée à l’enregistrement du processus ou au résultat ; dans un processus sans enregistrement (lancé à la
  main), donc à aucun. Si le paramètre est vide à l’exécution, la tâche est créée sans lien. Dans le formulaire, le
  champ s’appelle **« Pour quel enregistrement »**.
- **Qui la voit :** les membres actifs de l’app parmi les destinataires et, si la tâche est liée à un enregistrement,
  seulement ceux qui peuvent lire cet enregistrement ; les personnes choisies doivent voir sa table. La cloche aussi ne l’annonce qu’à elles. Qui a *Processus: gérer* voit
  et effectue toute tâche ouverte de l’app. La première personne qui effectue la tâche l’effectue pour tous.
- **`title` et `text` :** par langue avec des espaces réservés (`{{champ}}`, `{{param(x).champ}}`, `{{@nom.champ}}`),
  insérés à la création de la tâche.
- **`fields`** (seulement pour `input`) : la même description que `params` (nom, type, libellé par langue,
  obligatoire, valeur par défaut, pour « Enregistrement » table et champs affichés) ; le formulaire de la tâche est
  celui de la boîte de lancement.
- **`as` :** le résultat est ensuite disponible comme variable : `@nom.approved` (vrai/faux) et `@nom.comment` pour une
  approbation, `@nom.comment` pour une prise de connaissance, `@nom.<champ>` pour une saisie – aussi au-delà des
  points d’attente suivants. Une prise de connaissance ne vaut pas approbation : avant une commande délicate, le
  contrôle exige toujours une approbation (`approve`).
- **`timeout` et `on_timeout` :** comme pour `wait` avec `when`. Avec `on_timeout`, la tâche est « Expirée » après
  l’échéance et les blocs en dessous s’exécutent. Sans `on_timeout`, SAFT rappelle une fois la tâche aux destinataires
  et à la gestion dans la cloche ; la tâche reste ouverte, l’instance continue d’attendre.
- **Qui agit ensuite :** le morceau après l’exécution travaille avec l’effet du processus ; le journal des
  modifications indique la personne qui a effectué la tâche. Après le point d’attente suivant, il n’indique de nouveau
  personne.
- **Page de l’instance :** état « Attend une tâche » avec **« Attend la tâche … »** et **« Ouvrir la tâche »** ; le
  journal nomme qui a approuvé, refusé, saisi ou pris connaissance, sans les valeurs. Une étape n’apparaît dans le
  journal qu’une fois terminée ; si l’instance attend sa première tâche, il affiche « Pas encore d’étapes ».
  « Poursuivre maintenant » n’existe pas pour une tâche – effectuez-la en tant que gestion. Si l’instance est annulée
  ou échoue, ses tâches ouvertes sont annulées.
- **Pas dans `foreach` :** `human` et `wait` ne figurent jamais dans un `foreach` ; les règles et les traitements ne
  connaissent pas `human`.

**Tâches sans attente :** la commande **`task.create`** crée une tâche **à faire** sans que personne ne l’attende – dans
les règles après l’enregistrement, dans les traitements par résultat et dans les processus. Indications comme pour
`notify` (`to`, `title`, `text`), plus `timeout` comme échéance : une fois atteinte, SAFT rappelle une fois. La tâche est
liée à l’enregistrement enregistré ou au résultat ; dans les traitements et les processus, `record` en désigne un autre
comme pour `human` (les règles ne le connaissent pas). Dans l’effet, `task.create` figure comme `notify` ; un essai ne crée
pas de tâche, et elle ne peut pas être annulée. Les traitements et règles personnels ne créent des tâches que pour leur
propriétaire. Dans les formulaires, l’action s’appelle **« Tâche pour … »**.

### Répéter, sous-processus et ensembles

**Répéter :** `repeat` exécute ses `steps` puis vérifie `until`. Si la condition n’est pas remplie, le passage suivant
suit, au plus `max` fois (10 par défaut, au plus 100). Lorsque `max` est atteint, les blocs sous `on_max` s’exécutent,
puis le reste du processus ; sans `on_max`, l’instance échoue et l’administration reçoit une notification. Un passage
peut attendre ; le protocole montre chaque passage séparément. Après chaque commande, le processus relit les
enregistrements qu’il lit par `param(x)` ou `@name` ; `until` voit ainsi ce que le passage a modifié.

```json
{ "id": "mahnen", "block": "repeat", "until": "offen <= 0 or mahnstufe >= 3", "max": 3,
  "steps": [
    { "id": "erhoehen", "block": "command", "command": "record.update", "values": { "mahnstufe": "mahnstufe + 1" } },
    { "id": "warten", "block": "wait", "for": { "days": 10 } } ],
  "on_max": [ { "id": "melden", "block": "command", "command": "notify", "to": { "role": "Musikschule" },
                "title": { "fr": "Facture {{rechnungsnummer}} encore ouverte après trois rappels" } } ] }
```

**Sous-processus :** `call` lance un autre processus de la même app, enregistré pour tous et approuvé. `process`
indique sa clé, `params` ses paramètres sous forme de formules. Un processus pour un enregistrement reçoit
l’enregistrement avec `record` ou, sans indication, l’enregistrement ou le résultat de l’appelant de la même table.

- **Attendre :** Avec `"wait": true` (par défaut), l’appelant attend la fin du sous-processus puis continue aussitôt.
  La page de l’instance montre « Attend le sous-processus » avec **« Ouvrir le sous-processus »** ; « Poursuivre
  maintenant » n’y existe pas. Avec `"wait": false`, l’appelant continue immédiatement.
- **Résultat :** Avec `as`, `@name.done` (terminé), `@name.status` (`done`, `failed`, `cancelled`) et `@name.started`
  (lancé) sont disponibles. Les processus échangent des valeurs par des enregistrements.
- **Erreurs :** Si un sous-processus attendu ne se termine pas comme terminé, l’appelant échoue aussi ; avec
  `"on_error": "continue"`, il continue et peut vérifier `@name.status`.
- **Déjà ouvert :** Si le processus tourne déjà pour l’enregistrement, `call` n’en lance pas un deuxième ; le
  protocole note « Non démarré : le processus tourne déjà pour cet enregistrement. », `@name.started` est faux et
  l’appelant n’attend pas.
- **Annuler :** Annuler l’appelant annule aussi le sous-processus qu’il attend.
- **Effet et approbation :** Le sous-processus travaille avec son propre effet et sa propre approbation. L’effet de
  l’appelant mentionne « Lancer un processus » ; seule une personne ayant *Processus: gérer* peut donc l’approuver. Si
  un processus s’appelle lui-même à travers d’autres, le contrôle le refuse ; plus de 5 niveaux imbriqués échouent.
- **Page de l’instance :** Sous les informations, le sous-processus indique **« Appelé par »**, l’appelant
  **« Sous-processus »**, chacun avec un lien.

**Ensembles :** `select` suivi directement de `foreach` traitent un ensemble comme dans un traitement, sans aperçu.
Chaque résultat s’exécute dans sa propre transaction ; une erreur sur un résultat laisse les autres intacts
(`on_error` : `continue`, `pause` ou `fail`). La page de l’instance affiche « Par résultat : … traités · … en erreur ».
`do` ne contient que `command`, `if` et `call` sans attente ; pour attendre par résultat, appelez un processus pour un
enregistrement. Une répétition ne contient pas d’ensemble. L’exemple **« Offene Rechnungen überwachen »** de l’école de
musique lance « Zahlung überwachen » pour chaque facture envoyée avec un montant ouvert qui n’est pas encore
surveillée :

```json
"steps": [
  { "id": "offene", "block": "select", "table": "musikschule_rechnungen", "as": "offene",
    "where": "status = 'versendet' and offen > 0", "order": ["faellig_am"] },
  { "id": "je_rechnung", "block": "foreach", "in": "@offene", "do": [
      { "id": "ueberwachen", "block": "call", "process": "zahlung_ueberwachen", "wait": false } ] }
]
```

**Planification :** Le type de tâche **Lancer un processus** ([chapitre 17](#17-traitements-automatisation),
« Planning ») lance aussi un processus sans enregistrement, avec les valeurs par défaut de ses paramètres et sans
personne. Il est ignoré tant qu’une instance lancée par la planification est encore ouverte ; celles lancées à la main
ne comptent pas. La page d’un processus montre ses planifications. Les processus pour un enregistrement ne peuvent pas
être planifiés.

### Approuver et lancer

L’approbation, les versions et l’effet déclaré fonctionnent comme pour les traitements
([chapitre 17](#17-traitements-automatisation)) : un processus travaille avec les droits de son effet, indépendamment
de la personne qui le lance, et seule une personne ayant *Processus: gérer* dans l’app et possédant elle-même ces
droits peut approuver.

- **Droits :** *Processus: gérer* pour créer, modifier, approuver, supprimer et lancer ; par processus le droit d’app
  **Lancer le processus : <nom>**, créé avec le processus et attribué dans le formulaire des rôles. La personne qui
  lance voit et pilote ses propres instances. *Processus: surveiller* voit et pilote toutes les instances, sans
  modifier ni lancer de processus (voir « Surveiller, répéter et révoquer »).
- **Plusieurs instances :** « Lancer » n’est jamais verrouillé ; un processus tourne une fois par cas. Indiquer deux
  fois le même enregistrement lance deux instances.
- **Sans personne après le point d’attente :** Jusqu’au premier point d’attente, la personne qui a lancé figure dans
  le journal des modifications, ensuite personne. Cela vaut que la tâche, une page ou
  « Poursuivre maintenant » ait réveillé l’instance. Après une étape pour des personnes, la personne qui l’a effectuée
  figure jusqu’au point d’attente suivant.
- **Nouvelle version :** Les instances en attente se terminent avec leur version ; la nouvelle version s’applique aux
  nouvelles instances.

### Attendre et poursuivre

- **Réveil :** La tâche système **Poursuivre les processus** ([Tâches planifiées](#12-tâches-planifiées)) s’exécute
  toutes les 5 minutes et poursuit ce qui est échu. Sans cron ni cron web, cela se produit à l’ouverture de la liste
  des processus, de la page d’un processus ou d’une instance.
- **Page de l’instance :** état « En attente » avec **« En attente jusqu’au … »**, en dessous le protocole par étape.
  **Poursuivre maintenant** (uniquement avec *Processus: gérer*) ignore, après confirmation, le reste du délai.
  « Annuler » met fin à l’instance ; ce qu’elle a fait est conservé, et un sous-processus qu’elle attend est annulé
  avec elle. Répéter et révoquer sont décrits dans la
  section suivante.
- **Pas d’expiration :** Les instances en attente et suspendues d’un processus n’expirent pas ; le délai d’attente des
  traitements (24 heures) ne s’applique pas à elles.
- **Notification :** Si un tronçon échoue après un point d’attente ou s’arrête à une limite, la personne qui a lancé
  et toutes celles ayant *Processus: gérer* ou *Processus: surveiller* dans l’app reçoivent une notification dans la
  cloche avec un lien vers l’instance. Si le compte de la personne qui a lancé est désactivé, elle ne va qu’à la
  gestion et à la surveillance.
- **Approbation invalide :** Si un processus perd son approbation (chapitre 17), les instances en attente ne sont pas
  réveillées. Si vous approuvez à nouveau la même version, elles continuent d’elles-mêmes dès que leur délai est
  écoulé ; si vous approuvez une autre version, elles sont annulées.
- **App verrouillée :** Pendant une sauvegarde ou une restauration, rien n’est réveillé ; les instances passent au
  prochain passage.

### Surveiller, répéter et révoquer

- **Droit *Processus: surveiller* :** Qui l’a dans une app voit les instances de tous les traitements et processus
  pour tous, les suspend, les reprend, les annule, répète une étape et les révoque. Il voit les définitions en
  lecture seule : modifier, approuver et lancer restent à *Processus: gérer* ou au droit par traitement ou processus.
  N’en font pas partie « Poursuivre maintenant » à un point d’attente, le traitement des tâches d’autrui et le
  téléchargement du fichier groupé d’un traitement. Les traitements personnels et ceux de l’assistant ne sont vus que
  par leur propriétaire et par qui gère l’app.
- **Automatisation › Surveillance :** les instances des apps dans lesquelles vous gérez ou surveillez, pour les
  traitements, les processus et les traitements de l’assistant. Le filtre « État » montre par défaut ce qui est
  ouvert ou échoué ; les autres filtres sont « Type », « Origine » (manuellement, planification, à l’enregistrement,
  depuis une règle, comme sous-processus, assistant), **« Portée »** et « Personne ». Le champ de recherche
  porte sur le nom, la personne et le message. Un clic ouvre l’instance.
- **Portée :** colonne dans les listes et indication sur chaque page d’instance, indépendante de l’origine : *Unique*
  (porte elle-même sa définition), *Personnel · nom* ou *Pour tous*. *Définition supprimée* signifie que le traitement ou le
  processus de l’instance n’existe plus ; elle s’appelle alors « Exécution d’une définition supprimée ». Comme elle ne dépend
  plus d’aucune définition, vous ne la trouvez qu’ici : filtre « Portée » sur *Définition supprimée*, filtre « État » vidé.
- **Qui a seulement enregistré ne pilote pas :** Si un processus démarre à l’enregistrement, depuis une règle ou
  comme sous-processus, la personne déclenchante voit l’instance, mais seules la gestion et la surveillance peuvent
  la suspendre et l’annuler.
- **Répéter l’étape :** Si un processus a échoué à cause d’une erreur dans une étape (une commande, une formule, une
  règle refuse) ou d’un sous-processus échoué, la page de l’instance affiche **« Répéter l’étape »**. Corrigez
  d’abord la cause. Ensuite, la partie échouée s’exécute à nouveau depuis le dernier point d’attente ; ce qu’elle
  avait écrit à la première tentative n’était pas enregistré. Dans un ensemble, elle reprend au résultat échoué. Le
  protocole conserve la ligne échouée et marque les nouvelles par « Tentative 2 ». Le bouton n’est pas proposé quand
  la définition a elle-même terminé le processus (bloc « fail », délai sans « on_timeout », répétition sans
  « on_max »), après une annulation et après une révocation. Si un processus appelant a attendu l’instance, répétez
  l’étape là-bas (lien « Vers le processus appelant ») ; il démarre un nouveau sous-processus.
- **Révoquer :** Un processus terminé, échoué ou annulé peut être révoqué comme un traitement
  ([chapitre 17](#17-traitements-automatisation)) dès que tous ses sous-processus sont eux aussi terminés. La
  révocation reprend l’instance et tous les sous-processus en un seul passage ; le bouton n’existe donc qu’à
  l’instance la plus haute. La confirmation indique le nombre de sous-processus et ce qui reste : messages,
  documents, numéros attribués, tâches et processus démarrés par « process.start ».
- **Supprimer des champs et des tables :** Un champ désactivé ou une table désactivée ne peut pas être supprimé dans
  le concepteur de tables tant qu’une version ayant des instances ouvertes l’utilise, même une version plus
  ancienne. Le message indique le traitement ou le processus, la version et le nombre d’instances. Attendez leur fin
  ou annulez-les. La version actuelle d’un processus pour tous qui est actif ou a perdu son approbation bloque
  également ; modifiez d’abord le processus ou désactivez-le. SAFT met à jour un champ renommé dans les processus
  ([Utilisée dans](#utilisée-dans)).


### E-mails et étapes sensibles

- **Élément « E-mail à … » :** dans les traitements (« Déroulement », étape par résultat), dans les règles après
  l’enregistrement (« Si … et … alors ») et dans les processus (JSON, commande `mail`). Les destinataires sont la
  personne qui a lancé ou enregistré, un rôle de l’app, une personne tirée d’un champ de type personne et des
  **adresses**. Les personnes reçoivent l’e-mail à l’adresse de leur compte et dans leur langue, les adresses dans la
  langue par défaut de l’installation. L’objet et le texte se saisissent par langue, avec des paramètres fictifs
  comme `{{nummer}}` ; l’adresse de réponse est facultative.
- **Adresse depuis un champ :** les personnes sans compte, comme des clientes ou des destinataires de factures,
  reçoivent l’e-mail via « Adresse » avec un paramètre fictif, aussi via un lien, p. ex. `{{kontaktperson.email}}`
  pour la personne de contact d’une facture. **Adresse depuis un champ** propose les champs contenant une adresse
  e-mail (contrôle « E-mail » ou « mail » dans le nom) et insère le paramètre fictif. L’**aide sur l’envoi
  d’e-mails**, dépliable, résume cela.
- **Moment de l’envoi :** seulement après l’enregistrement de l’étape ou de l’enregistrement, jamais en essai. Si
  l’enregistrement est annulé, rien ne part. L’expéditeur est l’adresse des paramètres, le nom vient du papier à
  en-tête de l’app. Chaque adresse compte dans la limite **E-mails** (`limits.max_mails`) ; une fois atteinte,
  le traitement s’interrompt.
- **Envoyer des documents :** `document.generate` avec `"send": true` (dans le JSON) envoie chaque document à
  l’adresse du modèle, avec son objet et son texte. Le modèle doit avoir une adresse ; l’effet nomme `document.send`.
- **Droits :** qui approuve un traitement, une règle ou un processus avec des e-mails a besoin de **E-mails :
  envoyer**, pour les documents de **Documents : envoyer**. Les traitements personnels n’envoient des e-mails qu’à
  leur propriétaire, les règles personnelles aucun ; les propositions de l’assistant n’en contiennent pas.
- **Sensible :** ce qui sort et ne peut pas être annulé est sensible ; le résumé l’indique (« Sort de SAFT,
  irréversible »). Le contrôle avertit dans un processus quand personne n’approuve avant une étape sensible (étape
  humaine « Approuver »), sauf avant la première attente d’un processus lancé à la main ; pour un traitement, quand
  elle envoie sans aperçu ou selon un calendrier sans confirmation. La cloche et « Créer une tâche » ne sont pas
  sensibles ; elles restent dans SAFT.
- **Échec :** si l’envoi échoue (serveur de messagerie), les modifications enregistrées restent et rien n’est
  renvoyé. Le journal de l’instance marque l’étape, et la cloche le signale une fois à la personne qui a lancé et à
  la surveillance ; pour une règle, à la personne qui a enregistré.
- **Révoquer :** les e-mails et documents envoyés restent ; la confirmation indique leur nombre.

### Fichiers et rapports

- **Exécuter un rapport :** dans les traitements sous « D’abord » et dans les processus (JSON, commande `report.run`).
  Choisissez un rapport enregistré de l’app, le format du fichier (Excel, CSV ou aucun) et sous **Comme variable** un
  nom, p. ex. `presence`. Le fichier correspond à l’export de la page de résultat et reste auprès de l’instance ; la
  page de l’instance le propose au téléchargement. Avec ce nom, les étapes suivantes disposent : dans les textes de
  `{{@presence.count}}` (nombre de lignes) et `{{@presence.file}}` (nom du fichier), dans les conditions de
  `@presence.count > 0`. Les valeurs des lignes ne sont pas des variables ; elles figurent dans le fichier.
- **Quels rapports :** un traitement ou un processus pour tous n’exécute que des rapports **partagés** de l’app, sans
  les droits par ligne d’une personne, et la personne qui l’approuve doit pouvoir exécuter le rapport elle-même. S’il
  est supprimé ou n’est plus partagé, l’étape échoue. Un traitement personnel exécute tout rapport que sa
  propriétaire voit, avec ses droits par ligne.
- **En pièce jointe :** dans l’étape *E-mail à …*, choisissez sous **Pièces jointes** les rapports de « D’abord » ;
  10 Mo au plus en tout, sinon l’étape échoue avant tout envoi. Exemple « rapport hebdomadaire » : planification
  chaque lundi, interrupteur « Sélectionner des enregistrements … » désactivé, sous « D’abord » le rapport comme
  `presence`, puis une *Condition* `@presence.count > 0` avec *E-mail à …* le rôle direction, pièce jointe `presence`.
- **Joindre un fichier :** à un champ fichier du résultat ou d’un autre enregistrement. La source est soit le fichier
  d’un rapport de « D’abord », soit les fichiers d’un champ fichier d’un autre enregistrement de l’app (p. ex. le
  contrat du client lié), au choix seulement ceux d’un nom donné ; ils sont copiés. Sans **Remplacer les fichiers
  existants**, ils s’ajoutent aux fichiers présents jusqu’au maximum du champ ; SAFT vérifie types et taille comme
  lors d’un téléversement.
- **Retirer un fichier :** tous les fichiers téléversés d’un champ fichier ou seulement ceux d’un nom donné. Les
  documents générés restent.
- **Droits :** joindre et retirer demandent les mêmes droits que *Modifier l’enregistrement*, et la lecture pour la
  source ; cible et source sont dans l’app. Pas de nouveaux droits.
- **Annuler :** les fichiers joints disparaissent, les fichiers retirés reviennent ; SAFT ne les supprime pas tant
  que l’instance existe. La confirmation en indique le nombre.
- **Pas dans les règles :** les règles ne connaissent pas ces étapes ; utilisez des traitements ou des processus.

### Exports, imports et travaux

- **Où :** dans les traitements directement sous « D’abord » (pas dans une condition ni par résultat) et dans les
  processus (JSON, commandes `export.start`, `import.start`, `work.start`). Les règles ne connaissent pas ces étapes.
- **Exporter des données :** une table de l’app dont l’interrupteur **Autoriser l’export** est activé, au choix avec
  une **condition** (formule, paramètres comme `param(nom)`) et un choix de champs, en Excel ou CSV. Le fichier est le
  même que pour un export depuis la liste.
- **Importer des données :** dans une table de l’app dont l’interrupteur **Autoriser l’import** est activé (pas une
  table connectée). Le fichier (xlsx ou csv) provient du champ fichier d’un enregistrement, le plus souvent d’un
  paramètre « Enregistrement » ; si le champ contient plusieurs fichiers, indiquez le nom du fichier. SAFT associe les
  colonnes par leurs en-têtes comme pour un import depuis la liste ; les règles de contrôle s’appliquent toujours. Un
  import compte dans la limite `max_records` du traitement ; un fichier plus grand échoue avant toute écriture.
- **Lancer un travail :** un travail qui décrit ses paramètres, p. ex. « Prendre un état des données » pour une table
  connectée ou un travail d’un plugin. Les paramètres apparaissent selon leur type : texte et nombre comme valeur, date
  et oui/non comme formule (p. ex. `today()` ou `@export.count > 0`). Un travail qui ne dit pas ce qu’il fait compte
  comme « vers l’extérieur » ; le contrôle avertit alors comme pour un e-mail (voir
  [E-mails et étapes sensibles](#e-mails-et-étapes-sensibles)).
- **Attendre la fin :** avec l’interrupteur, le traitement ne continue qu’une fois le travail terminé ; jusque-là,
  l’instance est *Attend un travail*. Ce n’est qu’alors que le fichier et le nombre existent. Sans l’interrupteur, le
  traitement lance seulement le travail et continue. **Si le travail échoue :** interrompre l’exécution (par défaut) ou
  continuer.
- **Comme variable :** avec un nom, p. ex. `export`, les étapes suivantes disposent de `{{@export.count}}` (lignes ou
  enregistrements), `{{@export.status}}`, `{{@export.file}}` et, dans les conditions, de `@export.done`. Le fichier
  d’un export va sous **Pièces jointes** d’un *E-mail à …* ou, avec *Joindre un fichier*, dans un champ fichier ; la
  page de l’instance le propose au téléchargement.
- **Où ranger les fichiers :** pour les fichiers que des traitements importent ou conservent, créez une table de l’app
  avec un champ fichier, p. ex. « Fichiers d’import » ou « Exports », avec un enregistrement par usage. Un traitement
  prend le fichier via un paramètre « Enregistrement » ou un enregistrement fixe ; un export y arrive avec *Joindre un
  fichier*. Des emplacements hors de SAFT (répertoire, SFTP) n’existent pas encore.
- **Droits :** qui lance a besoin des mêmes droits que pour un export ou un import à la main (**Exporter** ;
  **Créer** et **Importer**, plus la lecture de la source), avec ses propres droits par ligne. Un traitement ou
  processus pour tous exporte sans droits par ligne ; qui l’approuve a besoin de ces droits lui-même ou doit pouvoir
  lancer le travail avec les paramètres fixes. Il n’y a pas de nouveaux droits.
- **Révoquer :** les enregistrements importés vont dans la corbeille. Les exports et les autres travaux restent ; la
  confirmation les mentionne.

### Rapports et entrées de menu

- **Où :** dans les traitements directement sous « D’abord » et dans les processus (JSON, commandes `report.create`,
  `report.update`, `report.delete`, `menu.create`, `menu.update`). Les règles ne connaissent pas ces étapes. Les
  modèles de documents et les tâches planifiées suivront plus tard.
- **Créer un rapport :** comme copie d’un rapport de l’app avec un nouveau nom (espaces réservés permis, p. ex.
  `Chiffre d’affaires {{param(trimestre)}}`) et une description. Une structure entièrement différente passe par le
  JSON (`definition`) ou l’assistant. Un traitement pour tous crée un rapport **partagé** ; il appartient à la
  personne qui approuve le traitement. Un traitement personnel crée un rapport **propre, non partagé**.
- **Modifier un rapport :** nom et description ; les indications vides restent telles quelles. Un traitement
  personnel ne modifie que des rapports propres et non partagés.
- **Supprimer un rapport :** le traitement refuse tant qu’une entrée de menu pointe vers le rapport ou qu’un autre
  traitement ou processus actif l’exécute ou l’accroche à un menu. Ses cartes du tableau de bord disparaissent
  avec lui.
- **Créer une entrée de menu :** libellé par langue (espaces réservés permis), cible (un rapport, aussi un rapport
  qui vient d’être créé comme `@nouveau`, une table ou aucune pour un groupe), groupe (vide : le groupe « Rapports »
  de l’app), icône et position (1 = en premier, vide : à la fin). Trois niveaux au plus. Seulement dans les
  traitements et processus pour tous.
- **Modifier une entrée de menu :** libellé, groupe, icône et position ; les indications vides restent telles
  quelles.
- **Comme variable :** avec un nom, p. ex. `nouveau`, `{{@nouveau.title}}` (nom) et `@nouveau.report` (clé), ou
  `{{@nouveau.menu}}` pour une entrée de menu, sont disponibles.
- **Droits :** qui lance ou approuve a besoin des mêmes droits qu’à la main : *Rapports : créer* et la lecture de la
  table, le droit sur le rapport pour le modifier et le supprimer, *Menus : créer* ou *Menus : modifier*. Il n’y a pas
  de nouveaux droits.
- **Révoquer :** les rapports et entrées de menu créés sont supprimés tant qu’ils n’ont pas été modifiés depuis. Les
  modifications et suppressions ne peuvent pas être annulées ; la vérification en avertit et le résumé le dit. La
  confirmation mentionne ce qui reste.

### Assistant pour les processus

Avec le droit d’app **Assistant IA : Automatisation**, le bouton **Assistant** sur **« Créer un processus »** et
**« Modifier le processus »** ouvre un panneau à côté du formulaire, comme pour les
[traitements](#assistant-pour-les-traitements) et les [règles](#assistant-pour-les-règles). La personne a aussi besoin
de *Processus: gérer* dans l’app, de l’interrupteur principal et d’un fournisseur configuré
([chapitre 13](#13-fonctions-ia)). Décrivez le processus avec vos mots : ce qui le lance, ce qu’il attend, qui décide
et ce qui se passe ensuite, p. ex. « Relance : au lancement, je choisis un élève et un nombre de jours. Passé ce délai,
le rôle Musikschule doit recevoir une tâche pour appeler l’élève. »

- **Accès :** « Créer » dans les listes **Règles**, **Traitements** et **Processus** ouvre la page avec le panneau de
  l’assistant lorsque les conditions du bouton « Assistant » sont remplies ; les listes n’ont pas de bouton propre.
- **Brouillon :** l’assistant travaille sur le processus tel qu’il figure dans le formulaire (aussi après des
  modifications dans le formulaire « Déroulement » ou dans le JSON). Il définit les paramètres et le déclencheur
  (« à la main » ou « pour un enregistrement » avec table, événements, champs et condition) et modifie les étapes par
  leur identifiant ; les autres restent. Il construit toutes les étapes du formulaire : attendre, tâche pour des
  personnes, condition, répéter, sous-processus, sélection et « pour chaque résultat », interrompre, terminer, et les
  commandes, y compris e-mails, documents, rapports, exports et travaux. Après chaque étape, SAFT vérifie comme sur la
  page ; l’assistant corrige une erreur une fois, et la signale si elle demeure.
- **Nouveau processus :** le modèle avec lequel commence « Créer un processus » compte pour l’assistant comme un
  processus vide ; son étape d’exemple ne reste pas. Si vous avez déjà modifié le modèle, il poursuit à partir de
  votre état.
- **Un processus par page :** si la demande nécessite un second processus, l’assistant ne construit que celui-ci et
  décrit l’autre. Il appelle un processus existant de l’app comme **sous-processus**.
- **Sous la réponse :** **« Vérification »** (sans erreur ou avec combien), les avertissements, l’**essai** et le
  **résumé** en phrases, sans IA. L’essai va jusqu’au premier point d’attente ou jusqu’à la fin, n’enregistre rien et
  ne notifie personne. Il n’a pas lieu lorsque le processus démarre pour un enregistrement ou qu’un paramètre
  obligatoire n’a pas de valeur par défaut ; il lui manque alors l’enregistrement ou la valeur.
- **Appliquer :** **« Appliquer »** place le processus dans le JSON, avec l’effet que SAFT en déduit ; le formulaire
  « Déroulement » en découle. À la création, l’assistant remplit les champs vides nom et description.
  **« Annuler »** rétablit l’état d’avant. L’enregistrement se fait avec **« Créer »** ou **« Enregistrer »** ; le
  processus ne s’exécute qu’après l’[approbation](#approuver-et-lancer). L’IA n’enregistre et n’approuve jamais.
- **Expliquer :** sur demande (« Explique-moi ce processus »), l’assistant explique le processus plus en détail et ne
  modifie rien.
- **Planification :** la planification ne fait pas partie de la définition. Pour « chaque mois », l’assistant
  construit un processus lancé à la main et signale que la planification se configure après l’approbation.
- **Niveau de données 0 :** le modèle voit les tables, les champs, les formules, le processus, les erreurs de
  vérification et les codes d’erreur de l’essai, ainsi que les noms des rôles, des autres processus, des rapports et
  des modèles de documents de l’app. Ni enregistrements ni nombres. La conversation est une session par personne et
  par processus ; à la création, elle passe au nouveau processus avec « Créer ».
- **Modèle :** entrée « Automatisation » sous **Modèle par assistant** ([Configuration](#configuration)), commune
  aux traitements et aux règles.

### Processus de l’assistant

Avec le droit d’app **Assistant IA : travailler avec les données**, l’[Assistant · Données](#assistant--données)
propose aussi des **processus** lorsque la demande porte sur plus tard (« rappelle-moi », « quand c’est payé »,
« demande-moi avant » ; [manuel d’utilisation 4.22](USER_GUIDE.fr.md#422-processus-avec-lassistant)). Comme ses
traitements, un tel processus est une instance unique sans définition dans la liste ; il figure sous
**Automatisation › Processus** dans l’onglet **« Exécution unique »** et dans la **Surveillance** avec le type
*Processus*.

- **Ce qui est permis :** attendre (durée, date, enregistrement avec délai), étapes humaines et tâches uniquement pour
  la personne elle-même, commandes sur des enregistrements, notifications à la personne, conditions, répétitions et le
  lancement d’un processus pour tous que la personne peut lancer. Pas de calendrier, pas de déclenchement à
  l’enregistrement, pas d’effet déclaré ; en plus e-mails, rapports, fichiers et travaux (voir ci-dessous).
- **Points d’arrêt obligatoires :** une étape sensible (supprimer, modifier par condition, tout ce qui sort et ne peut
  être annulé) après un point d’attente exige avant elle une étape humaine « Approuver » adressée à la personne ; sinon
  SAFT refuse la proposition. Créer des tâches et envoyer des notifications ne sont pas sensibles.
- **Approbation :** seule la personne approuve. **« S’exécute jusqu’au »** est obligatoire (colonne `run_until`), par
  défaut et au plus 30 jours à partir d’aujourd’hui. L’essai va jusqu’au premier point d’attente.
- **Qui agit :** après chaque point d’attente, le processus agit au nom de cette personne, avec ses droits sur les
  tables et les lignes au moment de l’étape, quelle que soit la personne qui le réveille (y compris « Poursuivre
  maintenant » de la gestion).
- **Retenue :** avant chaque tranche, SAFT vérifie le compte, le droit d’app et la durée. S’il manque quelque chose, SAFT
  retient l’instance (**« Suspendu : durée ou droit »**, code `processes.adhoc_held` dans le journal) et le signale à
  la personne et à toutes celles qui ont **Processus : gérer**, dans la cloche. Le type de tâche « Poursuivre les
  processus » retient les instances expirées ; sans cron, cela se fait à l’ouverture de la page. Seule la personne peut
  poursuivre ou prolonger (au plus 30 jours), et seulement avec un droit valable ; la gestion peut suspendre et annuler.
- **Utilisations :** un champ ou une table dont a besoin un processus de l’assistant ouvert et approuvé ne peut pas être
  supprimé tant qu’il s’exécute ; annulez-le d’abord.
- **Non enregistrable :** « Enregistrer pour moi » n’existe pas pour les processus de l’assistant.
- **E-mails, rapports, fichiers et travaux** (traitements et processus de l’assistant) : sont permis `mail` à la
  personne, à des personnes d’un champ ou à des adresses tirées de marqueurs (pas de rôles, pas d’adresses écrites, pas
  de `reply_to`, pièces jointes seulement à la personne), les documents avec envoi, `report.run`, `file.attach`,
  `file.detach`, l’export, l’import et les travaux qui ne font que lire (`x-effect: read`), les propres rapports non
  partagés sans entrées de menu. Si une proposition envoie, elle porte la limite **« Envoyer au plus ce nombre
  d’e-mails »** à **0** ; l’approbation exige au moins 1 et les droits de la personne pour l’envoi, l’export, l’import
  ou le travail comme à la main. L’essai n’envoie rien, ne lance aucun travail et ne garde aucun fichier. S’il manque à
  la personne après un point d’attente le droit d’une étape (p. ex. *E-mails : envoyer*), SAFT retient l’instance
  (motif dans le journal : droit pour une étape) au lieu de la laisser échouer. Une instance ouverte retient les
  rapports qu’elle cite : ils ne peuvent pas être supprimés tant qu’elle tourne.

### Vue d’ensemble et groupes

**Automatisation › Vue d’ensemble** montre les traitements et processus de l’application courante sous forme de tuiles
([Guide utilisateur 4.24](USER_GUIDE.fr.md#424-la-page--automatisation-)). L’entrée de menu est visible pour qui peut
lancer un traitement ou un processus dans une application, a *Processus: gérer* ou *Processus: surveiller*, ou possède
des traitements personnels.

- **Groupes :** le bouton **« Groupes »** en haut à droite (seulement avec *Processus: gérer*) ouvre la liste des
  groupes avec des onglets par application. Un groupe a un nom et une description par langue et un **ordre** (les
  petits nombres viennent en premier). Attribuer : dans le formulaire du traitement ou du processus, le champ
  **« Groupe »** dans la première section ; seuls les groupes de la même application sont proposés, les traitements
  personnels n’ont pas ce champ. Les listes des traitements et processus ont la colonne et le filtre **« Groupe »**
  (aussi « sans groupe »). Les règles n’ont pas de groupe.
- **Supprimer un groupe :** la confirmation indique combien de traitements et processus seront ensuite sous
  **« Autres »** ; ils continuent de fonctionner sans changement. La modification figure dans l’historique de chaque
  définition.
- **Qui voit quoi :** une tuile apparaît si la personne peut lancer le traitement ou le processus, ou pour ses propres
  traitements personnels. Avec *Processus: gérer*, la page montre aussi les définitions **inactives** et **pas encore
  approuvées**, atténuées avec **« Modifier »** ; la carte du tableau de bord ne montre que ce qui peut être lancé. Les
  groupes vides sont omis.
- **Onglet « À traiter » :** pour *Processus: gérer* et *Processus: surveiller* : échecs des 7 derniers jours,
  instances suspendues (y compris « Suspendu : approbation invalide »), définitions dont l’approbation n’est pas
  valable et, pour la gestion seulement, demandes ouvertes et règles en erreur. **« Tout afficher »** ouvre la
  **Surveillance** avec les filtres correspondants ; elle a le nouveau filtre **« Traitement ou processus »**.
- **Paquet d’application :** les groupes accompagnent la partie « Règles, traitements et processus », avec
  l’attribution (à partir de SAFT 0.19.0, `saft_min`). Lors d’une mise à jour, le plan de modifications crée, modifie
  et supprime les groupes ; une copie de l’application reçoit ses propres groupes. La démo École de musique apporte
  « Facturation » et « Paiements » à partir de 1.15.

### Droits de lancement et « Qui peut quoi »

Les rôles de l’application déterminent qui peut lancer un traitement ou un processus. À partir de SAFT 0.19.0, il y a
deux voies qui **s’additionnent** :

- **Droit par définition :** *Lancer le traitement : <nom>* ou *Lancer le processus : <nom>*.
- **Droit par groupe :** *Lancer le groupe : <nom>* est créé avec le [groupe](#vue-densemble-et-groupes) et vaut pour
  chaque traitement et processus du groupe – y compris ceux attribués plus tard. Qui l’a peut lancer, même sans droit
  par définition ; une définition ne peut pas le retirer. Qui a *Processus : gérer* peut de toute façon tout lancer.

Les deux droits se gèrent de deux côtés, avec le même résultat :

- dans le [formulaire du rôle](#2-rôles-et-droits), onglet « Autorisations », sous **« Droits de cette app »** ;
- dans le formulaire du traitement, du processus ou du groupe, dans le champ **« Peuvent lancer : rôles »**. Les rôles
  de l’application sont proposés ; seules les personnes ayant *Rôles : modifier* peuvent les changer, sinon la liste
  s’affiche en texte. Traitement et processus indiquent en dessous quels rôles peuvent lancer par le groupe. Les
  traitements personnels n’ont pas ce champ.

Renommer un groupe ne change pas le droit, seulement son libellé. Si le groupe est supprimé, le droit disparaît ; la
confirmation nomme les rôles qui l’avaient. Quand le droit de lancement d’un rôle change, SAFT vérifie les
approbations comme avec le formulaire du rôle.

**« Qui peut quoi » :** le bouton sur **Automatisation › Vue d’ensemble** ouvre une matrice de l’application
courante, en lecture seule. Il est visible avec *Processus : gérer*, *Processus : surveiller* ou *Rôles : afficher*.

- **Lignes :** les traitements et processus par groupe, puis « Autres », en dernier **« Boutons sur les
  enregistrements »** (règles avec bouton ; les règles n’ont pas de groupe). Ce qui est inactif ou non approuvé est
  signalé.
- **Colonnes :** les rôles de l’application. Une cellule montre si le rôle peut lancer – coche verte : droit par
  définition, symbole de groupe bleu : par le groupe, bouclier gris : par *Processus : gérer* – et s’il est responsable
  d’une tâche du déroulement.
- **Effet déclaré :** ce que la version approuvée peut faire (p. ex. « Générer un document : Factures » ou « Démarrer
  un processus : Zahlung überwachen (process.start) »).

Les profils et les droits attribués directement ne figurent pas dans la matrice ; ce qu’un rôle peut réellement faire
se vérifie avec **Vue en tant que rôle**. Dans le paquet d’application, le droit de groupe accompagne les droits des
rôles ; à partir de 1.16, la démo École de musique attribue les droits de lancement du rôle « Musikschule » par
« Facturation » et « Paiements ».

## Annexe A – Aperçu des droits

Tous les droits, regroupés par thème, avec le libellé affiché lors de la modification d’un [rôle](#2-rôles-et-droits).
Les utilisateurs reçoivent des droits uniquement par des rôles. Le **super-admin** a toujours tous les droits, y compris
les futurs ; certaines actions lui sont réservées et ne peuvent être attribuées à aucun rôle : **Afficher en tant que rôle**
et **retirer des apps avec contenu**. « Afficher » est chaque fois la condition des autres droits d’un domaine (page et
entrée de menu). Dans un rôle avec app, les droits d’app n’agissent que dans cette app ; les droits système vont dans un profil ([chapitre 2](#2-rôles-et-droits), « Les droits s’arrêtent à l’app »).

**Utilisateurs et accès**

| Droit | Effet |
|---|---|
| Utilisateurs: afficher | ouvrir la liste des utilisateurs (Administration › Utilisateurs et accès › Utilisateurs) |
| Utilisateurs: créer | créer et inviter de nouveaux utilisateurs |
| Utilisateurs: modifier | nom, e-mail, rôles, activation, réinitialiser le second facteur |
| Utilisateurs: supprimer | supprimer des utilisateurs |
| Rôles: afficher | ouvrir les listes « Rôles » et « Profils » ; dans un rôle avec app seulement les rôles de cette app, « Profils » seulement par un profil |
| Rôles: créer | créer et copier des rôles et des profils ; « Copier comme profil » seulement par un profil |
| Rôles: modifier | modifier les droits, droits sur les données et entrées de menu d’un rôle ; dans un rôle avec app seulement les droits de cette app, jamais de droits système ; le rôle par défaut et « Convertir en rôle d’une app » seulement par un profil |
| Rôles: supprimer | supprimer des rôles (pas *super-admin* ni le rôle par défaut) |
| Rôles: attribuer | donner des rôles aux personnes et les retirer (onglet « Membres », sélection des rôles dans le formulaire utilisateur) ; dans un rôle avec app seulement les rôles de cette app, les profils seulement par un profil, jamais *super-admin* |
| Fournisseurs d’identité: afficher | voir les fournisseurs pour la connexion par SSO |
| Fournisseurs d’identité: créer / modifier / supprimer | configurer, modifier, retirer des fournisseurs (Entra ID, SAML) |
| Paramètres d’authentification: afficher / modifier | mode de connexion (local, SSO, les deux), obligation à deux facteurs, connexion d’urgence, rôle par défaut des nouveaux utilisateurs, « Mot de passe oublié » |
| Journal des modifications: afficher | voir toutes les modifications enregistrées (Administration › Exploitation) |

**Application et exploitation**

| Droit | Effet |
|---|---|
| Paramètres globaux: afficher / modifier | nom de l’application, logo, palette de couleurs, assistants IA (fournisseur, modèle, interrupteurs) ; papier à lettres de l’installation (Administration › Application › Papier à lettres) |
| Documents: gérer | modifier le papier à lettres et les modèles de documents d’une app (droit d’app, voir [chapitre 16](#16-documents)) |
| Assistant IA : Documents | assistant IA dans les modèles de documents d’une app (droit d’app, voir [chapitre 16](#16-documents)) |
| Assistant IA : travailler avec les données | Assistant · Données (bouton avec étoile) dans une app (droit d’app, voir [Assistant · Données](#assistant--données)) |
| Documents: envoyer | envoyer par e-mail les documents créés (droit d’app, en plus de *Documents : générer* ; attribué à personne après l’installation) |
| E-mails : envoyer | envoyer des e-mails depuis des traitements, des règles et des processus (commande « E-mail à … ») ; qui approuve un traitement, une règle ou un processus avec des e-mails en a besoin (droit d’app, voir [chapitre 19](#19-processus-automatisation), « E-mails et étapes sensibles ») |
| Documents: générer | créer et télécharger des documents à partir de modèles (droit d’app, plus le droit de lecture sur la table ; le dépôt dans un champ de fichiers requiert en plus le droit de modification, le retrait de documents créés le droit de suppression) |
| Processus: gérer | créer, modifier, approuver et supprimer les traitements et les règles d’une app, lancer les traitements et piloter toutes leurs instances (droit d’app, voir [chapitre 17](#17-traitements-automatisation) et [chapitre 18](#18-règles-automatisation)) |
| Processus: surveiller | voir, suspendre, reprendre et annuler les instances des traitements et processus pour tous d’une app, répéter une étape et les révoquer ; définitions en lecture seule ; liste *Automatisation › Surveillance* (droit d’app, voir [chapitre 19](#19-processus-automatisation), « Surveiller, répéter et révoquer ») |
| Processus: automatisations personnelles | créer, lancer, planifier et révoquer des traitements personnels dans l’app ; ils s’exécutent avec ses propres droits ; règles personnelles avec « Alors : message à moi » (droit d’app, voir [chapitre 17](#17-traitements-automatisation) et [Règles personnelles](#règles-personnelles)) |
| Assistant IA : Automatisation | assistant sur les pages d’un traitement, d’une règle et d’un processus (droit d’app, en plus de *Processus: gérer* ou *Processus: automatisations personnelles* ; voir [Assistant pour les traitements](#assistant-pour-les-traitements), [Assistant pour les règles](#assistant-pour-les-règles) et [Assistant pour les processus](#assistant-pour-les-processus)) |
| Assistant IA : Formules | aide IA dans l’éditeur de formules : « Proposer » à partir d’une description et « Expliquer la formule » (droit d’app ; vaut dans l’app de la table, pour les rapports et les droits sur les lignes dans l’app actuelle) |
| Lancer le traitement : <nom> | lancer ce traitement et piloter ses propres instances (droit d’app, créé avec le traitement) |
| Lancer le processus : <nom> | lancer ce [processus](#19-processus-automatisation) et piloter ses propres instances (droit d’app, créé avec le processus) |
| Lancer le groupe : <nom> | lancer chaque traitement et processus de ce groupe et piloter ses propres instances, en plus des droits par définition (droit d’app, créé avec le groupe, supprimé avec lui ; voir [Droits de lancement et « Qui peut quoi »](#droits-de-lancement-et--qui-peut-quoi-)) |
| Exécuter la règle : <nom> | déclencher le bouton de cette règle dans la vue des données (droit d’app, créé avec l’approbation d’une règle avec l’événement bouton, voir [Bouton dans la ligne de données](#bouton-dans-la-ligne-de-données)) |
| Menus: afficher / créer / modifier / supprimer | gérer l’arborescence des menus (groupes, entrées, ordre, droits des entrées) |
| Apps: afficher | ouvrir la page « Apps » et le modèle de données par app |
| Apps: gérer | créer, modifier, activer et désactiver des apps, téléverser le manuel, déplacer des tables, supprimer les apps vides |
| Apps: exporter | télécharger une app sous forme de fichier (`saft-app/1`) |
| Apps : sauvegarder | voir les sauvegardes d’une app et « Sauvegarder maintenant » (télécharger, supprimer : super-admin uniquement) |
| Apps: installer | installer une app à partir d’un tel fichier, aussi comme copie |
| Apps: mettre à jour | mettre à jour une app installée à partir d’un fichier plus récent de la même app (plan de modifications) |
| Assistant IA : Concepteur d’apps | concevoir et créer une nouvelle app sur la page « Concevoir l’app » (droit système, via un profil) |
| Assistant IA : concevoir l’app | compléter une app par des tables et des champs sur la page « Concevoir l’app » et tenir à jour son concept métier ; transmet aussi le concept métier à l’assistant des rapports (droit d’app, plus la création de tables ; voir [Apps](#15-apps-applications-métier)) |
| Plugins: afficher | page « Plugins » avec version, état et dépendances |
| Plugins: gérer | activer et désactiver des plugins, créer leurs entrées de menu, nettoyer les restes de plugins désinstallés, télécharger le contexte de développement |
| Tâches planifiées: afficher | liste des tâches et de leurs exécutions |
| Tâches planifiées: créer / modifier / supprimer | configurer, modifier (aussi « Exécuter maintenant »), retirer des tâches |
| Tâches planifiées: voir les détails techniques | détails des erreurs des exécutions échouées (trace) |
| Travaux: voir tous | page « Travaux » avec les travaux de toutes les personnes ; télécharger leurs résultats |
| Travaux: annuler ceux des autres | annuler les travaux d’autres personnes (chacun peut annuler les siens) |
| Travaux: voir les détails techniques | détails des erreurs des travaux échoués (trace) |
| Journal système: afficher | lire le fichier journal du serveur (lecture seule) |
| Assistant IA : Aide | utiliser l’assistant d’aide IA (bouton « ? ») |

**Modéliser les données**

| Droit | Effet |
|---|---|
| Concepteur de tables: afficher | liste des tables et leur structure |
| Concepteur de tables: créer | créer de nouvelles tables |
| Concepteur de tables: modifier | modifier les champs, règles, détails, paramètres d’une table |
| Concepteur de tables: supprimer | supprimer définitivement des champs et des tables (après désactivation) |
| Concepteur de tables: importer | créer une nouvelle table avec des données à partir d’un fichier Excel ou CSV |
| Assistant IA : Concepteur de tables | utiliser l’assistant IA des tables (décrire la table, adapter avec l’IA) |
| Connexions aux bases de données: afficher / créer / modifier / supprimer | gérer et tester les connexions aux bases de données externes |
| Connecteur de tables: afficher | voir les tables connectées et leurs instantanés de données |
| Connecteur de tables: créer | connecter des tables externes (aussi liaison en masse) |
| Connecteur de tables: modifier | modifier les tables connectées, relire, attribuer une connexion, gérer les instantanés ; conserver les tables liées lors de la suppression d’une connexion |
| Connecteur de tables: supprimer | retirer des tables liées, aussi avec leur connexion |
| Liaisons de tables: afficher / créer / modifier / supprimer | liaisons pour les rapports entre tables sans champ de liaison |

**Rapports et tableau de bord** (les droits sur les rapports valent par app)

| Droit | Effet |
|---|---|
| Rapports: afficher | ouvrir les rapports partagés et propres |
| Rapports: créer | créer ses propres rapports |
| Rapports: modifier / supprimer | modifier ou supprimer des rapports – aussi ceux d’autres personnes |
| Assistant IA : Rapports | utiliser l’assistant IA des rapports |
| Widget du tableau de bord: Ma dernière connexion | tuile avec sa propre connexion avant l’actuelle et les tentatives échouées depuis |
| Widget du tableau de bord: Mes connexions | tuile avec ses dernières connexions |
| Widget du tableau de bord: Mes dernières modifications | tuile avec ses dernières modifications de données |
| Widget du tableau de bord: Mes tâches | tuile avec ses tâches ouvertes issues des processus, règles et traitements ; attribué par migration à tous les rôles ayant « Mes dernières modifications » |
| Widget du tableau de bord: Modifications de mon compte | tuile avec les modifications de son propre compte |
| Widget du tableau de bord: Dernières modifications (tout le système) | tuile avec toutes les dernières modifications ; nécessite aussi *Journal des modifications: afficher* |
| Widget du tableau de bord: Mes rapports | rapports épinglés comme tuiles ; nécessite aussi *Rapports: afficher* |
| Widget du tableau de bord: Tâches planifiées (état) | tuile avec l’état des tâches ; nécessite aussi *Tâches planifiées: afficher* |
| Widget du tableau de bord: Aperçu des utilisateurs | tuile avec le nombre d’utilisateurs actifs et inactifs, sans rôle et avec SSO ; nécessite aussi *Utilisateurs: afficher* |
| Widget du tableau de bord: Activité de connexion | tuile avec les connexions de tous les utilisateurs ; nécessite aussi *Utilisateurs: afficher* |
| Widget du tableau de bord: État des fournisseurs d’identité | tuile avec l’état des fournisseurs SSO ; nécessite aussi *Fournisseurs d’identité: afficher* |

**Données par table (matrice des droits sur les données)** – par table du Concepteur de tables et par table connectée,
attribués dans la matrice du rôle :

| Droit | Effet |
|---|---|
| Afficher | lire les enregistrements ; condition de tous les autres droits sur les données |
| Créer | saisir de nouveaux enregistrements |
| Modifier | modifier des enregistrements |
| Supprimer | supprimer des enregistrements (dans la corbeille) |
| Exporter | télécharger la liste en Excel/CSV/PDF – seulement si l’export est autorisé pour la table |
| Importer | lire de nouveaux enregistrements depuis un fichier – seulement avec *Créer* et si l’import est autorisé |

Pour les tables externes connectées, *Créer*, *Modifier* et *Supprimer* n’existent que si l’écriture est activée pour la
table. Les tables d’une app désactivée ne sont utilisables que par le super-admin.

**Les droits des plugins** figurent sous le nom du plugin, p. ex. :

| Droit | Effet |
|---|---|
| Transfert de stock: Effectuer des transferts | transférer du stock entre emplacements |
| Tableau des stocks: Afficher la matrice des stocks | ouvrir le tableau des stocks (stock par article et emplacement) |
| Tableau des stocks: Transférer sur le tableau des stocks | transférer directement sur le tableau des stocks |

La page **Plugins** indique les droits qu’apporte un plugin ; s’il appartient à une app, la gestion des rôles ne propose ses droits qu’aux rôles de cette app. De même, ses tuiles du tableau de bord, règles de
validation, fonctions de formule et types de tâches ne sont proposés que dans cette app ; les règles, formules et tâches
déjà configurées restent valables. Les plugins sans app propre sont disponibles dans toutes les apps.
