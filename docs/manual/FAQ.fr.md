# SAFT XT – Questions fréquentes

[Deutsch](FAQ.de.md) · [English](FAQ.md) · **Français** · [Italiano](FAQ.it.md)

**État :** version 0.1 · **Public cible :** tout le monde

**Autres guides :** [Guide utilisateur](USER_GUIDE.fr.md) · [Guide d’administration](ADMIN_GUIDE.fr.md) · [Administration système](SYSADMIN_GUIDE.md)

---

## Sommaire

- [Connexion et session](#connexion-et-session)
   - [J’ai utilisé « Mot de passe oublié », mais je n’ai reçu aucun e-mail.](#jai-utilisé--mot-de-passe-oublié--mais-je-nai-reçu-aucun-e-mail)
   - [J’ai perdu mon téléphone avec l’application d’authentification.](#jai-perdu-mon-téléphone-avec-lapplication-dauthentification)
   - [Pourquoi ai-je été déconnecté ?](#pourquoi-ai-je-été-déconnecté-)
- [Langue](#langue)
   - [Dans quelle langue l’application s’affiche-t-elle ?](#dans-quelle-langue-lapplication-saffiche-t-elle-)
   - [J’ai choisi le français, mais une entrée de menu ou une table reste en allemand.](#jai-choisi-le-français-mais-une-entrée-de-menu-ou-une-table-reste-en-allemand)
- [Menu, apps et autorisations](#menu-apps-et-autorisations)
   - [Je ne vois pas une table dans le menu.](#je-ne-vois-pas-une-table-dans-le-menu)
   - [Je ne vois pas de bouton « Exporter ».](#je-ne-vois-pas-de-bouton--exporter-)
   - [Pour une table, « Nouvel enregistrement » et « Modifier » manquent.](#pour-une-table--nouvel-enregistrement--et--modifier--manquent)
   - [Une app a disparu du sélecteur.](#une-app-a-disparu-du-sélecteur)
   - [Je ne vois pas l’assistant de données.](#je-ne-vois-pas-lassistant-de-données)
   - [L’assistant a posé une question. Comment l’accepter ?](#lassistant-a-posé-une-question-comment-laccepter-)
   - [La mise à jour d’une app signale qu’un champ existe déjà.](#la-mise-à-jour-dune-app-signale-quun-champ-existe-déjà)
   - [Où est passé « Concevoir avec l’IA » ?](#où-est-passé--concevoir-avec-lia--)
   - [L’assistant de « Concevoir l’app » ne modifie pas un champ existant.](#lassistant-de--concevoir-lapp--ne-modifie-pas-un-champ-existant)
   - [Le nouveau rôle n’a pas de membres, le nouveau modèle est inactif.](#le-nouveau-rôle-na-pas-de-membres-le-nouveau-modèle-est-inactif)
   - [Le processus de l’étape Automatisation ne démarre pas.](#le-processus-de-létape-automatisation-ne-démarre-pas)
   - [L’assistant des rapports ne connaît pas le concept métier.](#lassistant-des-rapports-ne-connaît-pas-le-concept-métier)
   - [Je ne peux cocher aucune table dans les données de test.](#je-ne-peux-cocher-aucune-table-dans-les-données-de-test)
- [Enregistrements et listes](#enregistrements-et-listes)
   - [Aucune ligne n’apparaît sous une commande.](#aucune-ligne-napparaît-sous-une-commande)
   - [Je ne peux pas supprimer un enregistrement.](#je-ne-peux-pas-supprimer-un-enregistrement)
   - [Comment transmettre une vue précise à quelqu’un ?](#comment-transmettre-une-vue-précise-à-quelquun-)
   - [Dans une liste, les cases à cocher pour sélectionner manquent.](#dans-une-liste-les-cases-à-cocher-pour-sélectionner-manquent)
   - [Quand et par qui un enregistrement a-t-il été créé ?](#quand-et-par-qui-un-enregistrement-a-t-il-été-créé-)
   - [Pourquoi moins de colonnes restent-elles en place que je n’en ai figé ?](#pourquoi-moins-de-colonnes-restent-elles-en-place-que-je-nen-ai-figé-)
   - [Comment annuler une seule modification ?](#comment-annuler-une-seule-modification-)
   - [Des enregistrements manquent dans la frise chronologique d’un rapport.](#des-enregistrements-manquent-dans-la-frise-chronologique-dun-rapport)
   - [Comment afficher les valeurs d’une table enfant dans une colonne par enregistrement ?](#comment-afficher-les-valeurs-dune-table-enfant-dans-une-colonne-par-enregistrement-)
- [Champs et fichiers](#champs-et-fichiers)
   - [Je ne peux pas changer le type d’une colonne.](#je-ne-peux-pas-changer-le-type-dune-colonne)
   - [Un chemin de dossier ou une adresse est refusé.](#un-chemin-de-dossier-ou-une-adresse-est-refusé)
   - [Un fichier ne se téléverse pas.](#un-fichier-ne-se-téléverse-pas)
   - [Une table manque dans le choix d’une liaison.](#une-table-manque-dans-le-choix-dune-liaison)
   - [Je ne peux pas retirer un document d’un champ de fichiers.](#je-ne-peux-pas-retirer-un-document-dun-champ-de-fichiers)
- [Formules et filtres](#formules-et-filtres)
   - [Comment trouver les enregistrements dont un champ est vide ?](#comment-trouver-les-enregistrements-dont-un-champ-est-vide-)
   - [Comment afficher les enregistrements dont la date est dépassée ?](#comment-afficher-les-enregistrements-dont-la-date-est-dépassée-)
   - [Comment calculer la durée de la première à la dernière leçon ?](#comment-calculer-la-durée-de-la-première-à-la-dernière-leçon-)
   - [Comment afficher dans un cours le tarif de son type de cours ?](#comment-afficher-dans-un-cours-le-tarif-de-son-type-de-cours-)
- [Modification groupée](#modification-groupée)
   - [Comment modifier de nombreux enregistrements en une fois ?](#comment-modifier-de-nombreux-enregistrements-en-une-fois-)
   - [La modification groupée indique « Rien n’a été modifié ».](#la-modification-groupée-indique--rien-na-été-modifié-)
   - [Lors de la modification groupée, des enregistrements sont restés inchangés.](#lors-de-la-modification-groupée-des-enregistrements-sont-restés-inchangés)
   - [Comment annuler une modification groupée ?](#comment-annuler-une-modification-groupée-)
   - [Quels enregistrements une modification groupée a-t-elle modifiés ?](#quels-enregistrements-une-modification-groupée-a-t-elle-modifiés-)
   - [Comment reprendre le tarif du type de cours pour de nombreux cours ?](#comment-reprendre-le-tarif-du-type-de-cours-pour-de-nombreux-cours-)
- [Export, import et travaux en arrière-plan](#export-import-et-travaux-en-arrière-plan)
   - [Comment exporter seulement certains enregistrements ?](#comment-exporter-seulement-certains-enregistrements-)
   - [À la place du fichier, une page « Travail » avec barre de progression s’affiche.](#à-la-place-du-fichier-une-page--travail--avec-barre-de-progression-saffiche)
   - [L’import d’un gros fichier prend du temps.](#limport-dun-gros-fichier-prend-du-temps)
- [Documents et envoi](#documents-et-envoi)
   - [Un document n’a pas pu être envoyé par e-mail.](#un-document-na-pas-pu-être-envoyé-par-e-mail)
   - [La QR-facture manque ou l’app bancaire ne la lit pas.](#la-qr-facture-manque-ou-lapp-bancaire-ne-la-lit-pas)
   - [Le fichier Word n’a pas le même aspect que le PDF.](#le-fichier-word-na-pas-le-même-aspect-que-le-pdf)
- [Plages de numéros](#plages-de-numéros)
   - [Comment les factures reçoivent-elles un numéro continu ?](#comment-les-factures-reçoivent-elles-un-numéro-continu-)
   - [Comment reprendre des numéros de facture existants dans une plage de numéros ?](#comment-reprendre-des-numéros-de-facture-existants-dans-une-plage-de-numéros-)
   - [Comment une facture reçoit-elle son numéro seulement à l’envoi ?](#comment-une-facture-reçoit-elle-son-numéro-seulement-à-lenvoi-)
   - [Comment les factures et les notes de crédit reçoivent-elles leurs propres numéros ?](#comment-les-factures-et-les-notes-de-crédit-reçoivent-elles-leurs-propres-numéros-)
- [Traitements](#traitements)
   - [Pourquoi ne puis-je pas lancer le traitement ?](#pourquoi-ne-puis-je-pas-lancer-le-traitement-)
   - [Dans l’aperçu d’un traitement, un résultat ne peut pas être désélectionné.](#dans-laperçu-dun-traitement-un-résultat-ne-peut-pas-être-désélectionné)
   - [Un traitement ne touche pas un enregistrement attendu.](#un-traitement-ne-touche-pas-un-enregistrement-attendu)
   - [L’assistant a proposé un traitement. Qu’est-ce qui est déjà modifié ?](#lassistant-a-proposé-un-traitement-quest-ce-qui-est-déjà-modifié-)
   - [Un traitement de l’assistant n’a pas « Révoquer le traitement ».](#un-traitement-de-lassistant-na-pas--révoquer-le-traitement-)
   - [L’assistant indique avoir atteint la limite pour cette question.](#lassistant-indique-avoir-atteint-la-limite-pour-cette-question)
   - [L’enregistrement cherché manque sur la carte de choix de l’assistant.](#lenregistrement-cherché-manque-sur-la-carte-de-choix-de-lassistant)
   - [L’assistant peut-il proposer un traitement pour un seul enregistrement ?](#lassistant-peut-il-proposer-un-traitement-pour-un-seul-enregistrement-)
   - [Un traitement de l’assistant n’a pas « Enregistrer pour moi ».](#un-traitement-de-lassistant-na-pas--enregistrer-pour-moi-)
   - [Puis-je exécuter un traitement ou un processus une fois sans l’enregistrer ?](#puis-je-exécuter-un-traitement-ou-un-processus-une-fois-sans-lenregistrer-)
   - [Une exécution unique a disparu.](#une-exécution-unique-a-disparu)
   - [Qu’advient-il de ma demande « pour tous » ?](#quadvient-il-de-ma-demande--pour-tous--)
   - [Comment démarrer un traitement de l’assistant enregistré avec d’autres valeurs ?](#comment-démarrer-un-traitement-de-lassistant-enregistré-avec-dautres-valeurs-)
   - [Le bouton « Assistant » manque sur la page d’un traitement.](#le-bouton--assistant--manque-sur-la-page-dun-traitement)
   - [L’assistant a modifié le traitement, mais rien n’est enregistré.](#lassistant-a-modifié-le-traitement-mais-rien-nest-enregistré)
- [Sauvegarde et restauration](#sauvegarde-et-restauration)
   - [Lors de l’enregistrement, SAFT indique que l’app est en cours de sauvegarde.](#lors-de-lenregistrement-saft-indique-que-lapp-est-en-cours-de-sauvegarde)
   - [Comment retrouver un état antérieur des données après une erreur ?](#comment-retrouver-un-état-antérieur-des-données-après-une-erreur-)
   - [Une app est verrouillée parce qu’elle est restaurée.](#une-app-est-verrouillée-parce-quelle-est-restaurée)
- [Droits sur les lignes : enregistrements d’une personne](#droits-sur-les-lignes--enregistrements-dune-personne)
   - [Comment attribuer des enregistrements à une personne ?](#comment-attribuer-des-enregistrements-à-une-personne-)
   - [Je ne vois pas tous les enregistrements.](#je-ne-vois-pas-tous-les-enregistrements)
   - [À l’enregistrement, il est écrit « Après cette modification, vous ne pourriez plus modifier l’enregistrement ».](#à-lenregistrement-il-est-écrit--après-cette-modification-vous-ne-pourriez-plus-modifier-lenregistrement-)
   - [Pourquoi « Modifier » ou « Supprimer » manque-t-il sur certains enregistrements ?](#pourquoi--modifier--ou--supprimer--manque-t-il-sur-certains-enregistrements-)
   - [Comment chaque personne ne voit-elle que les clients de sa région ?](#comment-chaque-personne-ne-voit-elle-que-les-clients-de-sa-région-)
- [Rôles et administration d’une app](#rôles-et-administration-dune-app)
   - [Que sont les nouveaux profils comme admin-system ?](#que-sont-les-nouveaux-profils-comme-admin-system-)
   - [Dans l’administration, je ne vois que les entrées d’une app.](#dans-ladministration-je-ne-vois-que-les-entrées-dune-app)
   - [Pourquoi les droits utilisateurs manquent-ils dans un rôle de mon app ?](#pourquoi-les-droits-utilisateurs-manquent-ils-dans-un-rôle-de-mon-app-)
   - [Comment donner un rôle de mon app à des personnes ?](#comment-donner-un-rôle-de-mon-app-à-des-personnes-)

---

## Connexion et session

### J’ai utilisé « Mot de passe oublié », mais je n’ai reçu aucun e-mail.

La confirmation s’affiche toujours, même s’il n’existe aucun compte pour cette adresse. Vérifiez l’orthographe de
l’adresse et votre dossier de courrier indésirable, et patientez un moment avant un nouvel essai, car les demandes
répétées sont bloquées. Si cela ne suffit pas, adressez-vous à l’administration.

### J’ai perdu mon téléphone avec l’application d’authentification.

Connectez-vous avec l’un de vos **codes de récupération** : après le mot de passe, cliquez sur **« Utiliser un code de
récupération à la place »**. Chaque code ne vaut qu’une fois. Configurez ensuite l’application sur le nouveau
téléphone dans *Mes paramètres*. Si vous n’avez plus les codes non plus, l’administration réinitialise le second
facteur ; le mot de passe suffit alors jusqu’à la nouvelle configuration.

### Pourquoi ai-je été déconnecté ?

Après un certain temps sans utilisation, l’application vous déconnecte (par défaut : 4 heures ; l’administration peut
modifier ou désactiver la limite). Une fenêtre ouverte seule ne compte pas comme utilisation, contrairement aux clics,
à la saisie au clavier, au défilement et aux changements de page. Cinq minutes avant, un avertissement apparaît avec
**Continuer à travailler**. Avec « Se souvenir de moi », la connexion survit à la fermeture du navigateur, mais au
plus 12 heures à partir de la connexion. Voir [Guide utilisateur, chapitre 2](USER_GUIDE.fr.md#2-se-connecter-et-se-déconnecter).

## Langue

### Dans quelle langue l’application s’affiche-t-elle ?

L’ordre est le suivant : le choix enregistré dans le compte, le choix fait pendant cette session ou sur cet appareil,
la langue du navigateur, et enfin la langue par défaut de l’installation. Si l’administration a désactivé la langue
enregistrée dans votre compte, la langue par défaut s’applique jusqu’à sa réactivation ; votre choix reste enregistré.

### J’ai choisi le français, mais une entrée de menu ou une table reste en allemand.

Aucune désignation française n’est saisie pour cette entrée ; le texte s’affiche alors dans la langue par défaut de
l’installation (généralement l’allemand). L’administration
peut la compléter sous Menus ou dans le Concepteur de tables. Les données, comme les noms d’entreprises, ne sont jamais
traduites.

## Menu, apps et autorisations

### Je ne vois pas une table dans le menu.

Vous n’avez pas le droit de lecture, il n’existe pas d’entrée de menu, ou votre rôle masque l’entrée. Adressez-vous à
l’administration (Rôles → Droits sur les données ou entrées de menu, ou Menus). Si la table appartient à une autre **app**, passez d’abord à
cette app avec le sélecteur en haut.

### Je ne vois pas de bouton « Exporter ».

Soit l’export n’est pas autorisé pour cette table (Concepteur de tables → Autoriser l’export), soit votre rôle n’a pas
le droit (Rôles → Droits sur les données → Exporter).

### Pour une table, « Nouvel enregistrement » et « Modifier » manquent.

Il s’agit d’une table liée d’une base de données externe (Connecteur de tables) pour laquelle l’écriture n’est pas
activée (Connecteur de tables → Écriture), ou votre rôle n’a pas le droit (Rôles → Droits sur les données).

### Une app a disparu du sélecteur.

L’administration l’a désactivée – p. ex. pour des travaux ou avant de la retirer. Ses données sont conservées ; dès
qu’elle est réactivée, elle réapparaît comme avant. Renseignez-vous auprès de l’administration.

### Je ne vois pas l’assistant de données.

Le bouton avec l’**étoile** (**Assistant · Données**) à côté de **?** en haut à droite n’apparaît que si l’IA est configurée et activée et que vous
avez le droit *Assistant IA : travailler avec les données* dans l’app actuelle. Le droit vaut par app : si vous changez
d’app, le bouton peut manquer. Renseignez-vous auprès de l’administration.

### L’aide dit qu’elle ne peut pas modifier de données ni rien planifier.

L’**aide** (bouton **?**) répond aux questions d’utilisation à partir des manuels ; elle ne lit pas de données et ne
construit ni traitements ni processus. C’est le rôle de l’**Assistant · Données** (bouton avec l’**étoile**) : il
compte, cherche et propose des traitements et des processus, p. ex. « Supprime ce brouillon dans deux semaines s’il est
encore un brouillon ».

### L’assistant écrit « moins de 5 », mais la carte indique un nombre exact.

C’est voulu. Pour les tables contenant des données personnelles (marquées *Données personnelles* dans la configuration),
le modèle IA ne voit les petits nombres qu’approximativement, afin d’apprendre le moins possible sur des personnes
individuelles. SAFT détermine le nombre exact pour vous et l’affiche sur la carte ; avec **Ouvrir dans la vue des
données**, vous voyez les enregistrements eux-mêmes.

### L’assistant n’indique pas de somme, mais la carte l’affiche.

C’est également voulu. Pour les tables contenant des données personnelles – ou si la condition lit une telle table –
le modèle IA n’apprend aucun indicateur sur les valeurs des champs : ni somme et moyenne, ni plus petite ou plus grande valeur, car avec peu
d’enregistrements elles révèlent la valeur d’une seule personne. SAFT vous montre les valeurs exactes sur la carte. Pour
les autres tables, l’assistant indique lui-même la somme et la moyenne, p. ex. « À combien se sont élevés les achats
de marchandises en 2026 au total ? ».

### L’assistant a posé une question. Comment l’accepter ?

Cliquez sous la question sur **Oui, faites-le** ou laissez le champ de saisie vide et cliquez sur **Répondre** –
les deux valent acceptation. Tant qu’une question est ouverte, le bouton s’appelle **Répondre** au lieu d’**Adapter**.
Si vous souhaitez autre chose, saisissez votre réponse. Si l’assistant de données propose des boutons de réponse,
choisissez-en un ; un champ vide n’y vaut pas acceptation, car on ne saurait pas quelle réponse est visée. Les
assistants pour les rapports, les tables, les modèles de documents et les traitements proposent eux aussi des boutons
de réponse lorsqu’il existe plusieurs voies sensées ; un champ vide y vaut la première réponse, la proposition de
l’assistant. **Oui, faites-le** n’apparaît que pour une question sans boutons de réponse. Vous ouvrez
les assistants pour les rapports, les tables et les modèles de documents avec le bouton **Assistant** en haut à droite
de la page ; le panneau se trouve à côté de l’éditeur.

### La mise à jour d’une app signale qu’un champ existe déjà.

Le champ a été créé à la main dans SAFT, et le paquet en apporte un du même nom. S’il convient (même type), le plan de
modifications reprend le champ avec ses données et ses droits sur les lignes – étape « existe déjà dans SAFT –
reprendre ». S’il figure sous « Impossible » (p. ex. autre type), renommez le champ dans le concepteur de tables et
relancez « Mettre à jour … » ; d’ici là, rien n’est modifié (guide de l’administrateur, Apps).

### Où est passé « Concevoir avec l’IA » ?

La page s’appelle désormais **Concevoir l’app** : sur la page **Apps**, le bouton **« Concevoir une nouvelle
app »**, pour une app existante l’action de ligne **« Concevoir »**. Les brouillons ouverts ont été repris et figurent
à gauche sous **Brouillons** ; leurs souhaits de rapports sont abandonnés – créez les rapports avec l’assistant de
l’éditeur de rapports. Si le bouton manque, il vous manque le droit *Assistant IA : Concepteur d’apps* ou, dans l’app,
*Assistant IA : concevoir l’app* (manuel d’administration, Apps).

### L’assistant de « Concevoir l’app » ne modifie pas un champ existant.

Lorsqu’il complète une app existante, l’assistant ne fait qu’ajouter : nouvelles tables et nouveaux champs. Vous
renommez un champ, changez son type ou le supprimez dans le concepteur de tables, au besoin par table avec **« Adapter
avec l’IA »**. Rapports, rôles, menus et modèles de documents ont leurs propres étapes sur la page.

### Le nouveau rôle n’a pas de membres, le nouveau modèle est inactif.

C’est voulu. À l’étape **Rôles**, l’assistant crée uniquement de nouveaux rôles et n’attribue jamais de personnes –
vous le faites dans la liste des membres de l’app. À l’étape **Modèles de documents**, l’assistant de modèles rédige le
texte, le destinataire, les positions et, si souhaité, l’e-mail, mais le modèle est créé **inactif** : vérifiez-le dans
l’éditeur de modèles avec un enregistrement d’exemple, adaptez-le au besoin (avec son assistant) et activez-le (Guide
d’administration, Apps).


### Le processus de l’étape Automatisation ne démarre pas.

Il n’est pas encore approuvé. À l’étape **Automatisation** de « Concevoir l’app », l’assistant crée des copies des
modèles fournis et des règles, traitements et processus à partir de vos mots **inactifs et sans approbation**.
Ouvrez le processus sous **Automatisation › Processus** (traitements et règles dans leurs listes), vérifiez le
déroulement et les responsables, approuvez-le et activez-le ; il faut pour cela *Processus : gérer*. Un droit de
lancement que l’assistant a donné à un rôle n’agit lui aussi qu’ensuite. Qui peut lancer, vous le définissez là ou
dans le formulaire du rôle, aussi pour tout un groupe (Guide d’administration, Apps et Modèles fournis).

### L’assistant des rapports ne connaît pas le concept métier.

Il reçoit le concept métier de l’app actuelle seulement si vous y avez le droit *Assistant IA : concevoir l’app* ;
la remarque au-dessus du champ de saisie le mentionne alors. Vérifiez que la bonne app est sélectionnée et qu’un
concept métier est enregistré sur sa page **Concevoir l’app**. Il ne crée un rapport tiré du concept que si vous le
demandez – un par demande.

### Je ne peux cocher aucune table dans les données de test.

Les données de test ne vont que dans des tables **sans enregistrements** (pas même dans la corbeille), afin de ne pas
se mélanger avec des données réelles ; la raison apparaît en orange dans la ligne. Videz les tables à remplir ou prenez
une app sans données. Les tables avec des données, comme des données de base telles que *Statut*, restent bloquées mais
servent de cible aux liaisons. Une table enfant a besoin de données de test dans sa table principale : choisissez les
deux. Sans le droit *créer* dans la table ou sans IA configurée, cela ne fonctionne pas non plus (Guide
d’administration, Apps).

## Enregistrements et listes

### Aucune ligne n’apparaît sous une commande.

Soit aucun détail n’est configuré pour la table (Concepteur de tables → Détails), soit il vous manque le droit de
lecture sur les lignes.

### Je ne peux pas supprimer un enregistrement.

D’autres enregistrements y font encore référence (voir le message). Supprimez-les d’abord.

### Comment transmettre une vue précise à quelqu’un ?

Copiez l’adresse dans le navigateur : elle contient la table, le choix des colonnes et les enregistrements
sélectionnés. Le destinataire ne voit que ce pour quoi il a des droits.

### Dans une liste, les cases à cocher pour sélectionner manquent.

Les cases à cocher pour sélectionner plusieurs enregistrements n’apparaissent que s’il existe une action groupée que
vous pouvez utiliser : **« Modifier … »** (droit *Modifier*, et l’administration autorise la modification groupée pour la
table ; manuel de l’utilisateur, section 4.11), **« Supprimer la sélection »** (droit *Supprimer*), **« Exporter la sélection »** (droit *Exporter* et export activé pour la table ; section 4.7) ou **« Créer des
documents »** (modèle de document actif et droit *Documents: générer* ; section 4.10). Les tables liées n’ont pas de
modification groupée, mais bien « Exporter la sélection ».

### Quand et par qui un enregistrement a-t-il été créé ?

Dans le menu des colonnes (icône des colonnes à côté du filtre), affichez les colonnes **Créé le**, **Créé par**,
**Modifié le** et **Modifié par** ; elles se trouvent à la fin de la liste. Vous pouvez trier selon les dates, choisir
une période dans le filtre et filtrer par personne. Qui a modifié quoi exactement figure dans l’**historique** d’un
enregistrement. Voir [Manuel d’utilisation 4.1](USER_GUIDE.fr.md#41-la-vue-tableau).

### Pourquoi moins de colonnes restent-elles en place que je n’en ai figé ?

Les colonnes figées occupent au plus environ 60 % de la largeur, afin qu’il reste de la place pour le défilement ; sur
smartphone, une seule au maximum reste en place. Ce qui ne tient pas défile avec le reste. Votre choix reste enregistré et
s’applique de nouveau entièrement dans une fenêtre plus large. Il est utile de placer des colonnes étroites au début dans
le menu des colonnes. Voir [Manuel d’utilisation 4.1](USER_GUIDE.fr.md#41-la-vue-tableau).

### Comment annuler une seule modification ?

Ouvrez l’**historique** de l’enregistrement (icône horloge dans la ligne, sur smartphone sous « Détails ») et cliquez
sur la flèche de retour à côté de l’entrée « modifié ». La confirmation montre pour chaque champ *maintenant → revient
à* ; décochez les champs qui doivent rester et choisissez **Annuler la modification**. Les champs modifiés depuis ne
sont pas cochés – cochez-les si vous voulez quand même les annuler. Si la flèche manque, l’entrée n’est pas une
modification (p. ex. « créé »), tous les champs ont déjà l’ancienne valeur ou vous n’avez pas le droit de modifier.
Les modifications groupées entières s’annulent via « Dernières modifications groupées ». Voir
[Manuel d’utilisation 4.1](USER_GUIDE.fr.md#41-la-vue-tableau).

### Des enregistrements manquent dans la frise chronologique d’un rapport.

La frise chronologique montre tous les enregistrements de la liste, y compris ceux avec des lacunes : sans début ni fin,
ils figurent sous le diagramme dans la liste **Sans dates**, avec une fin avant le début avec la mention **vérifier les
dates** ; avec seulement un début, une barre ouverte va jusqu’à aujourd’hui. Si un enregistrement manque complètement,
vérifiez dans l’éditeur les **filtres** du rapport (p. ex. « Début n’est pas vide ») et vos droits sur les lignes. Si une
barre est hors de la période parce que vous avez choisi un début plus tardif avec **À partir du**, **Toute la période**
le réinitialise. La tuile du tableau de bord ne montre que les dix premières lignes et le nombre sans dates ; **Tout
afficher** montre le reste. Voir [Manuel d’utilisation 4.9](USER_GUIDE.fr.md#49-rapports).

### Comment afficher les valeurs d’une table enfant dans une colonne par enregistrement ?

Choisissez la table parente comme table de base (p. ex. Initiatives) et laissez valeurs et colonnes vides pour obtenir
une liste. Sous la liste des champs, dépliez la table enfant dans **Listes d’enregistrements enfants** (p. ex. « Liste
depuis UO des initiatives (via « Initiative ») ») et glissez le champ voulu dans les colonnes de la liste, p. ex. « UO
des initiatives › Unité organisationnelle › Code ». La cellule affiche alors « FIN, BAU ». Si la section manque, aucune
table de la même app n’a de champ de liaison vers la table de base, ou vous n’avez pas le droit de la lire. Filtrer ou
grouper selon ces valeurs n’est pas possible ; choisissez pour cela la table enfant comme table de base. Voir [Manuel
d’utilisation 4.9](USER_GUIDE.fr.md#49-rapports).

## Champs et fichiers

### Je ne peux pas changer le type d’une colonne.

Le changement modifierait des données existantes. Il n’est possible que si la colonne est vide ou si le changement de
type se fait sans perte (voir [Guide d’administration, chapitre 4](ADMIN_GUIDE.fr.md#4-concepteur-de-tables)).

### Un chemin de dossier ou une adresse est refusé.

Un champ de type *URL* n’accepte que des adresses web complètes commençant par `https://` ou `http://`. Pour des raisons de
sécurité, un navigateur n’ouvre pas les chemins comme `\\serveur\projets` ou `C:\Projets`. Si le dossier se trouve dans
SharePoint ou un stockage semblable, copiez-y le lien. S’il n’existe que le chemin, enregistrez-le dans un champ de texte et
ouvrez-le dans l’explorateur de fichiers. Voir [Guide utilisateur, annexe A](USER_GUIDE.fr.md#annexe-a--types-de-champs).

### Un fichier ne se téléverse pas.

Le champ n’autorise que certains types de fichiers, ainsi qu’une taille et un nombre maximaux (Concepteur de tables →
champ → Fichiers autorisés, Taille maximale par fichier). Le contenu est contrôlé : un fichier renommé avec une mauvaise
extension est refusé. Si même de petits fichiers autorisés échouent, la limite du serveur est trop basse
(administration système : `upload_max_filesize` et `post_max_size`).

### Une table manque dans le choix d’une liaison.

Les liaisons existent entre tables de la même app ; les tables d’une autre app n’apparaissent que si cette app les a
**partagées comme interface** – alors avec le nom de l’app entre parenthèses, et seuls les champs partagés sont proposés
comme champs affichés (guide administrateur, chapitre 15). Si la table manque, demandez à l’administration de la
partager – ou créez la nouvelle table dans cette app.

### Je ne peux pas retirer un document d’un champ de fichiers.

Les documents que SAFT a créés à partir d’un modèle et déposés avec l’enregistrement (p. ex. une facture) sont protégés
en écriture : seules les personnes autorisées à supprimer les enregistrements de la table peuvent les retirer. Ainsi, on
sait toujours quel document a été envoyé. Créez simplement un document corrigé – il apparaît comme nouvelle version à
côté (manuel de l’utilisateur, section 4.10). Si un document doit vraiment disparaître, demandez à une personne ayant
le droit de suppression.

## Formules et filtres

### Comment trouver les enregistrements dont un champ est vide ?

Ouvrez le filtre de la table. Pour les champs texte, choisissez **vides uniquement** (ou **remplis uniquement**) à
côté de la saisie, pour les champs nombre et date la comparaison **est vide** (ou **n’est pas vide**) ; pour les listes de sélection, les liaisons et oui/non, l’entrée **« (vide) »** dans
la liste. Une étiquette telle que « Numéro de facture : vide » apparaît au-dessus du tableau. Vous continuez avec la
liste filtrée : exporter, ou tout sélectionner et modifier ensemble. Les champs obligatoires n’ont pas ce choix, car
ils ne sont jamais vides. Voir [Manuel d’utilisation 4.1](USER_GUIDE.fr.md#41-la-vue-tableau).

### Comment afficher les enregistrements dont la date est dépassée ?

Créez un **rapport** sous forme de liste et ajoutez une **colonne calculée**, p. ex. *En retard* =
`days_between([Échéance]; today())` – les jours de l’échéance à aujourd’hui. Dans le même dialogue, choisissez sous
**Filtre sur cette colonne** « supérieur à » et la valeur 0 ; la liste n’affiche alors que les enregistrements dont la
date est passée, et la colonne peut être triée. « Échéance dans les 14 prochains jours » s’écrit
`days_between(today(); [Échéance])` avec le filtre « entre » 0 et 14. Aujourd’hui est la date dans le fuseau horaire de
l’application, chaque jour à nouveau. `today()` n’est pas possible dans un **champ calculé** : sa valeur est conservée à
l’enregistrement et serait fausse dès le lendemain. Vous y calculez des durées entre deux champs, p. ex.
`days_between(debut, fin) + 1`. Voir [manuel d’utilisation 4.9](USER_GUIDE.fr.md#49-rapports) et [Champs
calculés](ADMIN_GUIDE.fr.md#champs-calculés).

Pour des périodes à partir d’aujourd’hui, aucune formule n’est nécessaire : le filtre d’un champ date propose
**« jusqu’à aujourd’hui »**, **« à partir d’aujourd’hui »**, **« la semaine prochaine »**, **« N prochains jours »** et
d’autres. Ils s’appliquent à nouveau à chaque exécution ; « toutes les leçons de la semaine suivante » est donc le
filtre *la semaine prochaine* sur la date de la leçon. Le filtre de la vue des données offre les mêmes comparaisons ;
pour une liste rapide, *jusqu’à aujourd’hui* sur l’échéance y suffit souvent. Voir
[Manuel d’utilisation 4.1](USER_GUIDE.fr.md#41-la-vue-tableau).

### Comment calculer la durée de la première à la dernière leçon ?

Avec un **champ calculé** dans la table parente, p. ex. dans le cours : *Durée du cours* =
`days_between(min(lecons.date), max(lecons.date)) + 1` avec le résultat *Nombre entier*. `min(lecons.date)` est la date
de la première leçon, `max(…)` celle de la dernière ; le `+ 1` compte le premier jour. Un champ *Première leçon* =
`min(lecons.date)` avec le résultat *Date* affiche la date elle-même. Si une leçon change, SAFT recalcule le cours ;
sans leçons, les champs sont vides. Voir [Champs calculés](ADMIN_GUIDE.fr.md#champs-calculés).

### Comment afficher dans un cours le tarif de son type de cours ?

Avec un **champ calculé** dans le cours qui lit le champ du type de cours par la liaison : *Tarif du type de cours* =
`kursart.tarif_semester` (avant le point, le nom de colonne de la liaison). Contrairement à « Reprendre de », la valeur
suit le type de cours : si vous y modifiez le tarif, SAFT recalcule les cours de ce type, en arrière-plan s’ils sont très
nombreux. Le champ peut être filtré et trié dans la vue des données. Sans type de cours, il est vide. Voir
[Champs calculés](ADMIN_GUIDE.fr.md#champs-calculés).

### L’IA peut-elle m’écrire ou m’expliquer une formule ?

Oui, dans l’**éditeur de formules** (bouton **Éditeur** à chaque formule), si l’IA est configurée et activée et que
vous avez dans l’app le droit **« Assistant IA : Formules »**. Écrivez dans la ligne **« Décrivez ce que la formule
doit faire »** ce dont vous avez besoin, puis cliquez sur **Proposer**. La formule figure ensuite dans l’éditeur, avec
en dessous la vérification et une phrase en mots. **Expliquer la formule** décrit une formule existante. L’IA ne voit
que les noms et les descriptions des champs, aucun enregistrement ; rien n’est enregistré tant que vous n’avez pas
cliqué sur **Appliquer** puis enregistré le formulaire. Si la ligne manque, le droit manque ou l’IA est désactivée.

## Modification groupée

### Comment modifier de nombreux enregistrements en une fois ?

Filtrez la liste, cochez les cases (ou « Sélectionner tout (N) ») et cliquez sur **« Modifier … »**. Cochez les champs,
choisissez le mode (*définir*, *vider*, *calculer*, *remplacer*,
*formule*) et contrôlez l’aperçu ; **« Vérifier seulement »** ne modifie encore rien. Exemple de
l’école de musique : filtrer semestre et enseignant, sélectionner tous les cours, définir *Enseignant* sur le nouveau.
De même : *calculer* le tarif des cours d’une branche « modifier de % » 5, arrondi au multiple 0,05 (avec le type d’arrondi *vers le haut*, toujours vers le haut) ; *remplacer*
« str. » par « strasse » dans les adresses.
Voir [Manuel d’utilisation 4.11](USER_GUIDE.fr.md#411-modifier-plusieurs-enregistrements-modification-groupée).

### La modification groupée indique « Rien n’a été modifié ».

Au moins un enregistrement sélectionné ne passe pas les contrôles – les mêmes que lors d’une modification manuelle (champ
obligatoire, règle de validation, règle de la table, plugin). Le message nomme les enregistrements avec la raison. C’est
tout ou rien : désélectionnez ces enregistrements ou corrigez-les un par un et relancez la modification groupée. S’il est
écrit « modifié entre-temps par quelqu’un d’autre », quelqu’un a enregistré pendant la modification groupée ; elle a été
entièrement annulée et peut simplement être répétée. Avec les calculs et les formules, deux raisons s’ajoutent :
**« Division par 0 »** (la formule divise par une valeur 0 pour cet enregistrement ; `if(champ = 0, …, …)` l’évite) et
**« Le nombre est trop grand pour le champ »** (le résultat a plus de chiffres avant la virgule que le champ ne le
permet). L’aperçu affiche déjà les deux en rouge. Si le message nomme un conflit avec un enregistrement introuvable (p. ex. « enseigne déjà le mercredi à 23:00 … »), il existe entre deux enregistrements sélectionnés : le contrôle voit déjà les autres enregistrements sélectionnés avec leurs nouvelles valeurs.

### Lors de la modification groupée, des enregistrements sont restés inchangés.

C’est voulu lorsque rien ne changerait pour eux : ils avaient déjà la nouvelle valeur (« déjà ainsi »), ou lors d’un
calcul la valeur précédente était vide, lors d’un remplacement le texte recherché n’apparaissait pas, ou la formule ne
donnait rien (« sans valeur ou sans occurrence »). L’aperçu et le message comptent les deux. Pour remplir des valeurs
vides, filtrez sur « vide » et choisissez *définir*. Si *remplacer* trouve moins que prévu, vérifiez les cases
« Respecter la casse » et « Mot entier uniquement » : « Str. » comme mot entier ne correspond pas dans « Bahnhofstr. »,
car une lettre le précède.

### Comment annuler une modification groupée ?

Par le lien **« Annuler »** dans le message de réussite ou plus tard par **« Dernières modifications groupées »**
au-dessus de la table. La confirmation indique au préalable combien d’enregistrements reviennent et des exemples avec
*maintenant → après*. Les enregistrements dont un champ modifié a changé de valeur depuis restent et le message les
nomme. Si le bouton est désactivé (« Aucun enregistrement ne serait annulé »), tous les enregistrements ont été modifiés
depuis, souvent par une modification groupée plus récente : annulez d’abord celle-ci. Les numéros attribués et les
e-mails envoyés restent. Seules les personnes autorisées à voir le journal des modifications annulent les modifications
groupées d’autres personnes. Les actions groupées des plugins (p. ex. « Créer les leçons ») ne figurent pas dans la
liste et ne peuvent pas y être annulées. Voir
[Manuel d’utilisation 4.11](USER_GUIDE.fr.md#411-modifier-plusieurs-enregistrements-modification-groupée).

### Quels enregistrements une modification groupée a-t-elle modifiés ?

Ouvrez **« Dernières modifications groupées »** au-dessus de la table et cliquez sur **« Afficher les enregistrements »**
à côté de la modification groupée (le lien figure aussi dans la confirmation « Annuler »). La liste montre alors
exactement ces enregistrements, avec une étiquette « Modification groupée du … » au-dessus du tableau. Votre vue
enregistrée est conservée : le ✕ de l’étiquette ou « Réinitialiser la vue » rétablit vos filtres précédents. Voir
[Manuel d’utilisation 4.11](USER_GUIDE.fr.md#411-modifier-plusieurs-enregistrements-modification-groupée).

### Comment reprendre le tarif du type de cours pour de nombreux cours ?

Avec une **modification groupée** : sélectionner (ou filtrer) les cours, champ *Tarif*, type **formule**, p. ex.
`kursart.tarif_semester` ou `round(kursart.tarif_semester * 1.05, 2)` pour 5 % de plus. L’aperçu montre des exemples ;
les cours sans type de cours restent inchangés. Contrairement à un champ calculé, c’est une modification unique : le
tarif ne suit plus le type de cours ensuite. Voir [Modification groupée](USER_GUIDE.fr.md#411-modifier-plusieurs-enregistrements-modification-groupée).

## Export, import et travaux en arrière-plan

### Comment exporter seulement certains enregistrements ?

Cochez les enregistrements en début de ligne et choisissez **« Exporter la sélection »** (Excel ou CSV) dans la barre
au-dessus du tableau. Le fichier ne contient que les enregistrements sélectionnés, dans l’ordre de la liste et avec les
colonnes visibles. Pour sélectionner sur toutes les pages, utilisez la case de l’en-tête et **« Sélectionner tout (N) »** ;
vous pouvez ensuite en décocher certains. « Exporter » en haut exporte en revanche tous les résultats du filtre. Voir
[Manuel d’utilisation 4.7](USER_GUIDE.fr.md#47-exporter-des-données).

### À la place du fichier, une page « Travail » avec barre de progression s’affiche.

L’export, l’import, « Créer des documents » pour de nombreux enregistrements et les états des données s’exécutent comme
**travail** par étapes. Les petites quantités sont terminées avant que vous ne le remarquiez, et le fichier arrive comme
d’habitude. Si cela dure plus longtemps, SAFT affiche la page du travail : la laisser ouverte est le plus rapide ; mais
vous pouvez aussi la fermer – le travail se poursuit en arrière-plan, la cloche annonce la fin, et le fichier reste
téléchargeable 24 heures sous **Mes travaux** (menu utilisateur).

### L’import d’un gros fichier prend du temps.

Chaque enregistrement est créé comme à la main – avec valeurs par défaut, champs calculés, sommes dans les
enregistrements parents et règles des plugins. Cela coûte quelques millisecondes par enregistrement ; avec des dizaines
de milliers de lignes, cela fait des minutes. La progression montre d’abord **vérification**, puis **importation**. Vous
pouvez quitter la page ; en cas d’erreur ou d’annulation, rien n’est créé ou tout ce qui a été créé est retiré.

## Documents et envoi

### Un document n’a pas pu être envoyé par e-mail.

- **Pas d’interrupteur « Envoyer par e-mail » :** le modèle ne prévoit pas d’e-mail, ou votre rôle n’a pas le droit
  *Documents : envoyer*.
- **« À » est vide ou « pas d’adresse e-mail valable » :** l’enregistrement ou le client lié n’a pas d’adresse – ou vous
  ne pouvez pas lire la table liée. Saisissez l’adresse à la main.
- **« Le serveur de messagerie refuse l’adresse d’expéditeur … »** ou un autre message du serveur : c’est un paramètre
  de l’administration (paramètres globaux, onglet E-mail). Le document a tout de même été créé et – si prévu –
  déposé.

### La QR-facture manque ou l’app bancaire ne la lit pas.

- **« La QR-facture n’est pas valable » ou « il manque dans le papier à lettres » :** il manque des données du
  bénéficiaire (NPA, localité, IBAN) dans le papier à lettres ou l’IBAN est erroné – l’administration corrige le papier à
  lettres (manuel d’administration, chapitre 16, « QR-facture »).
- **« Le montant de la QR-facture n’est pas un nombre » :** l’enregistrement n’a pas de montant ou ce n’est pas un nombre.
- **L’app bancaire ne reconnaît pas le code :** afficher le PDF en taille réelle à l’écran ou l’imprimer (sans réduction,
  « ajuster à la page » désactivé). Le code doit mesurer 46 × 46 mm.

### Le fichier Word n’a pas le même aspect que le PDF.

La version Word est destinée à être retravaillée, elle ne remplace pas le PDF : un papier à lettres en arrière-plan PDF,
un logo SVG et la QR-facture n’existent que dans le PDF ; Word affiche à la place le logo (PNG/JPEG) et l’expéditeur en
texte dans l’en-tête et utilise la police Arial. Pour l’envoi et le dépôt, SAFT utilise toujours le PDF.

## Plages de numéros

### Comment les factures reçoivent-elles un numéro continu ?

Avec un champ de type **Plage de numéros**, p. ex. avec le modèle `R-{YYYY}-{0000}` et un redémarrage annuel. SAFT
attribue le numéro à la création, jamais deux fois et pas de nouveau après une suppression ; ensuite, il ne peut plus
être modifié. C’est pourquoi le formulaire affiche seulement « attribué à l’enregistrement ». Configuration dans le
concepteur de tables, voir [Manuel d’administration, Plages de numéros](ADMIN_GUIDE.fr.md#plages-de-numéros).

### Comment reprendre des numéros de facture existants dans une plage de numéros ?

Dans le concepteur de tables, faites passer le champ existant (texte, nombre entier ou choix) au type **Plage de
numéros**. Auparavant, SAFT indique combien de valeurs sont conformes au modèle et où les numéros se poursuivent ; les
valeurs non conformes restent inchangées. Les valeurs vides peuvent être remplies tout de suite ou plus tard avec
**Numéroter maintenant**, et avec **Définir le compteur** l’année suivante commence p. ex. à 1000. Voir
[Manuel d’administration, Convertir des champs existants](ADMIN_GUIDE.fr.md#convertir-des-champs-existants).

### Comment une facture reçoit-elle son numéro seulement à l’envoi ?

Saisissez une condition sous **Attribuer si** pour la plage de numéros, p. ex. `status <> 'brouillon'`. Le numéro reste
alors vide pour les brouillons et est attribué au premier enregistrement où la condition est vraie ; ensuite il est fixe.
Les brouillons abandonnés ne laissent ainsi pas de trous. Voir
[Manuel d’administration, Attribuer seulement si une condition est remplie](ADMIN_GUIDE.fr.md#attribuer-seulement-si-une-condition-est-remplie).

### Comment les factures et les notes de crédit reçoivent-elles leurs propres numéros ?

Sous **Groupe** dans la plage de numéros, choisissez le champ de sélection du type de justificatif et placez `{GROUP}`
dans le modèle, p. ex. `{GROUP}-{YYYY}-{000}`. Saisissez un code pour chaque choix, p. ex. `R` pour facture et `G` pour
note de crédit ; chaque type compte alors pour lui-même (`R-2026-001`, `G-2026-001`). Voir
[Manuel d’administration, Un compteur par groupe](ADMIN_GUIDE.fr.md#un-compteur-par-groupe).

## Traitements

### Pourquoi ne puis-je pas lancer le traitement ?

- **« Déjà en cours » :** Un traitement a au plus une instance ouverte ; tant qu’elle est ouverte, « Lancer » est
  bloqué. L’infobulle de « Lancer » indique qui l’a lancée, quand et dans quel état elle se trouve ; qui peut voir
  l’instance l’ouvre par le badge de la colonne « Dernière instance » et la confirme ou l’annule. Une instance en
  attente ou suspendue expire après son délai d’attente (24 heures par défaut, l’infobulle indique la date) ; ensuite,
  le traitement peut être relancé.
- **« Le traitement … n’est pas actif » :** Il n’est pas encore approuvé, il est désactivé, ou son approbation ne vaut
  plus (p. ex. parce qu’un champ a été supprimé). L’administration de l’app le vérifie et l’approuve à nouveau.
- **Pas de bouton « Lancer » ou traitement absent de la liste :** Il vous manque le droit « Lancer le traitement :
  <nom> ».

Voir [guide utilisateur 4.12](USER_GUIDE.fr.md#412-lancer-des-traitements) et [guide d’administration, chapitre 17](ADMIN_GUIDE.fr.md#17-traitements-automatisation).

### Dans l’aperçu d’un traitement, un résultat ne peut pas être désélectionné.

Vous ne pouvez désélectionner que les résultats que vous voyez. Si le traitement touche aussi des enregistrements hors
de vos droits sur les lignes, seul leur nombre figure sous l’aperçu ; ils sont traités avec les droits du traitement.
Si un tel enregistrement ne doit pas être traité, annulez le traitement et demandez à une personne qui le voit de le
lancer.

### Un traitement ne touche pas un enregistrement attendu.

La sélection exclut en général les enregistrements déjà traités – la relance de l’école de musique, par exemple, les
factures relancées dans les 30 derniers jours ou déjà au niveau de rappel 3. Ce que sélectionne un traitement figure
sous « Ce que fait ce traitement » dans le dialogue de lancement, la condition exacte dans le résumé du traitement. Les
résultats sont figés au lancement : un enregistrement modifié ensuite n’est pris qu’au lancement suivant ; si un
résultat a été modifié entre l’aperçu et le traitement, celui-ci ne le traite pas et le protocole indique
« L’enregistrement a été modifié depuis l’aperçu. »

### Mon traitement affiche « Suspendu : approbation invalide ».

L’approbation du traitement n’est plus valable : il manque un droit à la personne qui l’a approuvé, son compte est
désactivé, ou le traitement ne correspond plus au modèle de données. SAFT a donc désactivé le traitement et suspendu
l’instance ouverte ; vous pouvez l’annuler à tout moment. Les gestionnaires de l’app ont été informés. Dès qu’ils
l’approuvent à nouveau, reprenez l’instance ou confirmez l’aperçu. Voir [Guide d’administration, Versions et
approbation](ADMIN_GUIDE.fr.md#versions-et-approbation).

### Comment défaire un traitement ?

Sur la page du traitement terminé, **« Révoquer le traitement »** défait ce qu’il a écrit : les enregistrements créés
vont à la corbeille, les enregistrements modifiés retrouvent leurs anciennes valeurs, les enregistrements supprimés
reviennent. Ce que quelqu’un a modifié entre-temps reste et est signalé ; les messages envoyés et les numéros attribués
restent. S’il est encore en cours, interrompez-le d’abord. Voir [manuel d’utilisation 4.12](USER_GUIDE.fr.md#412-lancer-des-traitements).

### Où trouver les documents d’un traitement, p. ex. les factures ?

Si le traitement les dépose dans l’enregistrement, ils s’y trouvent sous « Documents » (pour la facturation de l’école
de musique dans la facture). Le fichier groupé avec tous les documents se télécharge avec **« Télécharger …
(N documents) »** sur la page du traitement. Si le lien manque, vous ne voyez pas tous les résultats du traitement ou
ne l’avez pas lancé – c’est alors la personne qui gère les traitements de l’app qui le télécharge –, ou le fichier a
déjà été nettoyé (après 30 jours) ; les documents dans l’enregistrement restent. Voir
[guide utilisateur 4.12](USER_GUIDE.fr.md#412-lancer-des-traitements).

### Mon traitement personnel ne démarre plus selon le planning.

- Il est **désactivé** (vous avez reçu un message indiquant qui l’a fait) : remettez « Actif » sous « Modifier » et
  réactivez le planning dans la boîte de dialogue **« Planning »**.
- Il vous manque le droit **« Processus: automatisations personnelles »** ou votre compte était désactivé ou supprimé :
  la tâche est ignorée avec ce motif. Dès que votre compte est de nouveau actif, le traitement démarre à la prochaine
  échéance.
- Une instance est encore **ouverte**, p. ex. elle attend votre confirmation de l’aperçu : confirmez-la ou
  interrompez-la.

Voir [manuel d’utilisation 4.13](USER_GUIDE.fr.md#413-traitements-personnels).

### Mon compte était supprimé et a été restauré. Mes règles et traitements personnels sont-ils encore là ?

Oui. Tant que votre compte était supprimé ou désactivé, ils étaient en pause ; ils s’appliquent maintenant de nouveau,
plannings compris. Un traitement qui aurait travaillé pendant ce temps est « Suspendu » : ouvrez-le et choisissez
**« Reprendre »**. S’il a expiré entre-temps, relancez-le. Les règles et traitements personnels ne sont perdus que
lorsque l’administration supprime un compte **définitivement** ; même alors, les copies pour tous restent. Voir
[manuel d’utilisation 4.13](USER_GUIDE.fr.md#413-traitements-personnels).

### Pourquoi un traitement lancé selon le planning attend-il au lieu de s’exécuter ?

Si un traitement a un aperçu, il attend une confirmation même lorsqu’il démarre selon le planning ; le message « Le
traitement … attend la confirmation de l’aperçu » mène à sa page. Pour qu’il s’exécute sans confirmation, son JSON
indique `"schedule": { "preview": "skip" }`. Voir [manuel d’administration, chapitre 17](ADMIN_GUIDE.fr.md#17-traitements-automatisation).

### L’assistant a proposé un traitement. Qu’est-ce qui est déjà modifié ?

Rien. Une proposition ne modifie quelque chose qu’une fois approuvée sur sa page avec **« Approuver et exécuter »** ;
l’essai qui y figure n’enregistre rien. Vous l’ouvrez avec **« Examiner et approuver »** sur la carte dans le chat ou
sous **Automatisation › Traitements** dans l’onglet **« Exécution unique »**. Sans approbation, elle expire
après 24 heures ; **« Rejeter »** y met fin immédiatement. Voir [guide utilisateur 4.14](USER_GUIDE.fr.md#414-traitements-de-lassistant).

### Un traitement de l’assistant n’a pas « Révoquer le traitement ».

- Le traitement est une **étape ultérieure d’une suite** : seule la suite entière est révoquée, sur le premier
  traitement. La page affiche pour cela **« Vers le premier traitement de la suite »**.
- Le traitement est **encore en cours** ou en pause : annulez-le d’abord.
- Vous n’êtes **pas la personne** à qui l’assistant a proposé le traitement : seule elle peut le révoquer.

Voir [guide utilisateur 4.14](USER_GUIDE.fr.md#414-traitements-de-lassistant).

### L’assistant indique avoir atteint la limite pour cette question.

Pour chaque question, l’assistant ne peut effectuer qu’un certain nombre d’étapes de travail. Ce qui a été produit
jusque-là, p. ex. une carte avec une proposition, figure sous le message. Continuez dans la même conversation, p. ex.
« Continue » ou avec une question plus précise ; l’assistant connaît la conversation jusqu’ici.

### L’enregistrement cherché manque sur la carte de choix de l’assistant.

- La carte ne montre que les enregistrements que **vous pouvez voir**, et au plus 20. Si elle indique « Il y a plus
  de 20 enregistrements », décrivez plus précisément à l’assistant celui que vous voulez, p. ex. par son nom.
- **« Non choisi »** figure sur une carte sur laquelle vous ne pouvez plus choisir, parce que la conversation a
  continué. Demandez à l’assistant de montrer le choix encore une fois.

Voir le [manuel d’utilisation 4.14](USER_GUIDE.fr.md#414-traitements-de-lassistant).

### L’assistant peut-il proposer un traitement pour un seul enregistrement ?

- Oui. Dites par exemple « Annuler cette facture ». L’assistant affiche une **carte de choix** ; le traitement touche
  ensuite exactement l’enregistrement que vous y choisissez, et aucun autre.
- Personne n’écrit de clé ni de numéro dans la condition : elle s’écrit `id = param(facture)`, et SAFT y place votre
  choix. Lors de l’approbation, SAFT vérifie que vous pouvez encore voir l’enregistrement.
- Si vous enregistrez le traitement pour vous, il demande à chaque démarrage quel enregistrement traiter.
- Ce qui figure dans l’enregistrement choisi, le traitement le prend là : pour « la facture à la personne de contact
  de l’élève Meier », vous choisissez l’élève, et le traitement suit `param(schueler).rechnung_an`. Vous ne choisissez
  pas la personne de contact une seconde fois.

Voir [manuel d’utilisation 4.14](USER_GUIDE.fr.md#414-traitements-de-lassistant).

### Un traitement de l’assistant n’a pas « Enregistrer pour moi ».

- Il vous manque dans l’app le droit **« Processus: automatisations personnelles »** ; adressez-vous à
  l’administration.
- Le traitement ne vous a **pas été proposé** : seule la personne concernée peut l’enregistrer.
- La proposition est **remplacée** : enregistrez la plus récente de la même conversation.
- Une **vue en tant que rôle** est active : terminez-la d’abord.

Voir le [manuel d’utilisation 4.15](USER_GUIDE.fr.md#415-enregistrer-des-traitements-et-les-demander-pour-tous).

### Puis-je exécuter un traitement ou un processus une fois sans l’enregistrer ?

Oui, avec **« Exécuter une fois »** dans l’éditeur. SAFT fait d’abord un essai ; rien ne change avant votre approbation.
Rien n’est enregistré dans l’éditeur.

- **Le bouton manque :** il vous manque dans l’app le droit **« Processus : automatisations personnelles »**, ou aucune app
  n’est encore choisie lors de la création.
- **La boîte de dialogue ne propose pas « Lancer l’essai » :** elle marque la ligne en cause, avec la raison et le remède.
  Souvent, un message va à un rôle ; en exécution unique, messages et tâches ne vont qu’à vous-même.

Voir [guide utilisateur 4.13](USER_GUIDE.fr.md#413-traitements-personnels).

### Une exécution unique a disparu.

SAFT nettoie les traitements et processus uniques : ceux qui ont été exécutés un an après leur fin, ceux qui n’ont jamais
été approuvés après 30 jours. L’administration peut modifier les deux délais. Les données modifiées et leur historique
restent ; seule l’exécution ne peut plus être révoquée. Une carte dans le chat affiche alors « Cette exécution n’existe
plus. » Enregistrez auparavant ce dont vous avez besoin plus longtemps avec **« Enregistrer pour moi »**. Voir
[guide utilisateur 4.13](USER_GUIDE.fr.md#413-traitements-personnels).

### Qu’advient-il de ma demande « pour tous » ?

Qui gère les traitements de l’app reçoit un message et examine votre traitement. Si la demande est acceptée, une copie
est créée comme traitement pour tous, d’abord comme brouillon inactif ; elle n’est à disposition de tous qu’une fois que
les gestionnaires l’ont vérifiée et approuvée. Si elle est refusée, le motif figure dans le message et dans
la section **« Origine et demande »**. Votre traitement personnel reste inchangé dans tous les cas. Tant que personne
n’a décidé, vous retirez la demande avec **« Retirer la demande »**. Les gestionnaires peuvent se faire expliquer
votre traitement par un assistant IA : la version demandée et votre note sont alors transmises au fournisseur d’IA,
mais pas l’identité de la personne qui a fait la demande ni aucun enregistrement ; c’est toujours une personne qui
décide. Voir le [manuel d’utilisation 4.15](USER_GUIDE.fr.md#415-enregistrer-des-traitements-et-les-demander-pour-tous).

### Comment démarrer un traitement de l’assistant enregistré avec d’autres valeurs ?

Lors de l’enregistrement, activez dans la section **« Valeurs fixes comme paramètres »** les valeurs que vous voulez
changer, p. ex. le statut, le montant ou la date d’échéance. La boîte de démarrage les demande alors à chaque
démarrage, préremplies avec la **Valeur par défaut** ; une planification utilise la valeur par défaut. SAFT rend une
date fixe relative : la date d’alors devient p. ex. `add_days(today(), -30)`. Si vous avez déjà enregistré le
traitement sans paramètres, enregistrez à nouveau le traitement de l’assistant ou adaptez le JSON du traitement
personnel. Voir [manuel d’utilisation 4.15](USER_GUIDE.fr.md#415-enregistrer-des-traitements-et-les-demander-pour-tous).

### Rien ne peut être modifié dans le formulaire « Déroulement » d’un traitement.

Le traitement n’a alors pas la forme fixe sélection, aperçu et « Par résultat » ; une indication en haut du
formulaire le signale. Le traitement n’est pas erroné pour autant : il se modifie dans la section « Définition (JSON) »
ou avec l’assistant, et le résumé et le résultat de la vérification l’affichent comme d’habitude. Si le formulaire ne
peut pas afficher une seule étape, par exemple « créer par enregistrement enfant », seule cette étape est verrouillée :
elle s’appelle « Uniquement dans le JSON », se déplace et se supprime, et tout le reste se modifie toujours dans le
formulaire. Il en va de même pour les règles et les processus (voir
[manuel d’administration, chapitre 17](ADMIN_GUIDE.fr.md#formulaire--déroulement-)).

### Le bouton « Assistant » manque sur la page d’un traitement.

SAFT affiche le bouton sur « Créer un traitement », « Nouveau traitement personnel » et « Modifier le traitement »
lorsque l’IA est configurée et activée et que vous avez dans l’app le droit **« Assistant IA : Automatisation »**, plus le
droit de la page (« Processus: gérer » ou « Processus: automatisations personnelles »). À la création, c’est l’app
choisie qui compte. Vous ne pouvez pas modifier le traitement personnel d’une autre personne ; le bouton y manque donc
aussi (voir [manuel d’utilisation 4.16](USER_GUIDE.fr.md#416-construire-et-modifier-des-traitements-avec-lassistant)).

### L’assistant a modifié le traitement, mais rien n’est enregistré.

C’est voulu : l’assistant n’écrit qu’un brouillon. **« Appliquer »** le place dans l’éditeur ; il n’est enregistré
qu’avec **« Créer »** ou **« Enregistrer »**. Un traitement pour tous a ensuite besoin de l’approbation de la nouvelle
version ; jusque-là, c’est la version approuvée auparavant qui se lance. **« Annuler »** rétablit l’état d’avant
l’application.

## Règles

### Lors de l’enregistrement, un message avec « (règle …) » apparaît. Que s’est-il passé ?

Une **règle** de l’app a refusé l’enregistrement ; le nom entre parenthèses indique laquelle. Rien n’a été enregistré,
vos saisies sont toujours dans le formulaire. Modifiez ce que le message indique et enregistrez à nouveau (voir
[Manuel utilisateur 4.17](USER_GUIDE.fr.md#417-règles-lors-de-lenregistrement)). Si la règle vous semble erronée,
adressez-vous à l’administration de l’app.

### Après l’enregistrement, un champ a une valeur que je n’ai pas saisie.

Une règle l’a probablement renseignée, par exemple une date vide avec la date du jour. L’administration de l’app voit
quelles règles a une table sous **Automatisation › Règles**. Les valeurs par défaut et « Reprendre de » renseignent
aussi des valeurs lors de l’enregistrement.

### J’ai modifié une règle, mais elle agit comme avant.

C’est toujours la version **approuvée** qui agit. Après avoir enregistré une modification, approuvez la nouvelle
version avec **« Approuver la version N »** (voir
[Manuel de l’administrateur, chapitre 18](ADMIN_GUIDE.fr.md#18-règles-automatisation)). Si une règle n’agit plus du
tout, elle a peut-être été désactivée : si l’approbation devient invalide – par exemple parce que la personne qui a
approuvé a été désactivée –, SAFT désactive la règle et en informe l’administration.

### L’historique indique « (par la règle …) ». Qui a modifié cela ?

Une **règle après l’enregistrement** a modifié l’enregistrement lorsque quelqu’un a enregistré un autre
enregistrement ; la personne indiquée est celle qui a enregistré. Le nom de la règle indique laquelle. Si
l’enregistrement faisait partie d’un traitement ou d’une modification groupée, « Annuler » y annule aussi cette
modification (voir [Guide d’administration, chapitre 18](ADMIN_GUIDE.fr.md#annulation-et-historique)).

### Lors de l’enregistrement, un message indique que la chaîne de règles dépasse 5 niveaux.

Les règles en déclenchent d’autres par leurs modifications de suite. Après 5 niveaux, SAFT s’arrête et n’enregistre
rien, afin que les règles ne se déclenchent pas sans fin. Cela indique des règles qui se relancent en cercle ;
l’administration de l’app les vérifie avec l’**essai** dans l’éditeur de la règle.

### Un champ obligatoire n’a pas d’astérisque, mais l’indication « Rempli par la règle … à l’enregistrement ».

Une règle remplit elle-même le champ à la création ; c’est pourquoi le formulaire ne l’exige pas. Si la condition de la
règle n’est pas remplie, il reste vide et SAFT signale « « … » est obligatoire ; la règle « … » n’a pas fixé de
valeur ». Remplissez-le alors vous-même et enregistrez à nouveau.

### Où voir quand une règle a agi ?

Sur la page de la règle, sous **« Dernières exécutions »**, visible pour toute personne qui peut modifier la règle. Par
défaut, seuls les refus et les erreurs y figurent ; avec **« Journal détaillé »**, aussi chaque exécution et chaque
condition non remplie. La tâche système « Réduire le journal des règles » supprime les entrées de plus de 30 jours
(voir [Manuel d’administration, chapitre 18](ADMIN_GUIDE.fr.md#dernières-exécutions)).

### L’assistant peut-il me construire une règle ?

Oui. Sur **« Créer »** et **« Modifier »** d’une règle, le bouton **« Assistant »** ouvre un panneau lorsque l’IA est
configurée et activée et que vous avez dans l’app **« Assistant IA : Automatisation »** et **« Processus: gérer »**.
Décrivez la règle avec vos mots ; **« Appliquer »** la place dans le formulaire, l’enregistrement se fait avec « Créer »
ou « Enregistrer », et elle ne prend effet qu’après l’approbation. Sur demande, l’assistant explique une règle sans la
modifier. Si une partie de votre demande exige une autre condition, il ne construit qu’une règle et décrit la
deuxième, que vous créez avec « Créer » (voir [Manuel d’administration, chapitre 18](ADMIN_GUIDE.fr.md#assistant-pour-les-règles)).

### Ma règle personnelle ne signale rien. Pourquoi ?

Une règle personnelle ne signale que les modifications d’**autres** personnes ; ce que vous enregistrez vous-même, elle
ne le signale pas. Elle ne signale pas non plus les enregistrements que vous ne pouvez pas voir. Si la liste des règles
indique « en pause », il vous manque le droit *Processus: automatisations personnelles* ou l’accès à la table. Et elle
n’agit qu’à l’enregistrement : une condition comme `soll_termin <= add_days(today(), 7)` ne signale rien d’elle-même
quand la date approche. Pour cela, utilisez un traitement personnel planifié (voir [Manuel d’utilisation,
4.19](USER_GUIDE.fr.md#419-règles-personnelles)).

### Comment envoyer un message à des personnes désignées ?

Dans une règle pour tous, un traitement ou un processus, choisissez sous **« Personnes désignées »** une ou plusieurs
personnes (au plus 20) dans *Message à …*, *E-mail à …*, *Tâche pour …* ou *Tâche pour des personnes*, aussi avec un rôle
ou une personne d’un champ. Sont proposés les membres actifs de l’app qui voient la table. Si une personne choisie
devient inactive ou quitte l’app, elle ne reçoit plus rien ; la règle continue, et le **résultat de la vérification** la
cite dans une remarque. Pour une tâche, l’une des personnes choisies l’accomplit. L’assistant ne choisit pas de
personnes ; vous le faites dans le formulaire. Les personnes ne voyagent pas dans le paquet d’app (voir
[Manuel d’administration, chapitre 18](ADMIN_GUIDE.fr.md#formulaire--si--et--alors-)).

**Quelqu’un ne reçoit pas le message ?** SAFT ne l’envoie qu’aux personnes qui peuvent voir l’enregistrement, selon le
droit sur la table et les droits sur les lignes ; cela vaut aussi pour les rôles et les champs personne. Le journal d’un
traitement indique le nombre de personnes écartées ; pour une règle, l’essai le montre.

### Quelqu’un s’en va. Où cette personne est-elle désignée comme destinataire ?

Ouvrez la personne sous *Utilisateurs*, puis l’onglet **« Utilisé dans »**. Il cite les règles, traitements et processus
qui la nomment sous « Personnes désignées » et indique si elle y est le seul destinataire. Indiquez-y d’abord quelqu’un
d’autre et approuvez la nouvelle version. SAFT le signale aussi quand vous désactivez, supprimez ou retirez la personne
d’un rôle, mais ne bloque rien. S’il ne reste personne, les enregistrements peuvent toujours être sauvegardés : les
messages et e-mails ne sont pas envoyés, la gestion des processus effectue les tâches et la cloche l’en avertit. Si un nombre figure à la place d’un nom, adressez-vous à la gestion des processus de
cette app (voir [Manuel d’administration, chapitre 1](ADMIN_GUIDE.fr.md#1-utilisateurs)).

### Où se trouve le réglage « Journal détaillé » ?

Sur la page d’une règle, pour toutes les règles en haut de la section **« Règle »**, près de l’interrupteur « Actif ».
Les règles personnelles ne l’ont pas ; pour elles, seules les erreurs figurent sous « Dernières exécutions », les
messages eux-mêmes dans la cloche.

### Un bouton d’une règle signale une erreur, et rien n’est enregistré.

Un clic vaut pour tous les enregistrements sélectionnés, entièrement ou pas du tout. Si la règle échoue pour un
enregistrement (p. ex. parce qu’une valeur est déjà attribuée), SAFT annule tout. Le message nomme la règle ;
désélectionnez l’enregistrement ou adressez-vous à l’administration de l’app (voir [Manuel d’administration, chapitre
18](ADMIN_GUIDE.fr.md#bouton-dans-la-ligne-de-données)).

## Processus

### Quelle est la différence entre un traitement et un processus ?

Un **traitement** traite de nombreux enregistrements à la fois, avec aperçu et confirmation. Un **processus** concerne
un cas, le plus souvent un enregistrement, et peut **attendre** : il se repose jusqu’à un moment précis puis continue
de lui-même, par exemple « Rechnung nachfassen » (relancer une facture). Un processus peut tourner plusieurs fois en
même temps et n’a pas d’aperçu (voir [Guide de l’utilisateur 4.20](USER_GUIDE.fr.md#420-lancer-des-processus)).

### Un traitement ou un processus manque dans la vue d’ensemble de l’automatisation.

**Automatisation › Vue d’ensemble** montre les traitements et processus de l’application choisie en haut ; changez
d’application si nécessaire. Une tuile n’apparaît que si vous pouvez lancer le traitement ou le processus et qu’il est
actif et approuvé. Les personnes qui gèrent les traitements et processus voient aussi sur la page ce qui est inactif
ou pas encore approuvé, atténué avec « Modifier » ; la carte du tableau de bord ne montre que ce qui peut être lancé.
Un groupe sans tuile est omis (voir [Guide utilisateur 4.24](USER_GUIDE.fr.md#424-la-page--automatisation-)).

### Quelle est la différence entre « À traiter » et la surveillance ?

L’onglet **« À traiter »** de la page **Automatisation › Vue d’ensemble** est le point d’entrée : il ne montre que ce
qui demande de l’attention (échecs des 7 derniers jours, instances suspendues, approbations invalides, demandes
ouvertes, règles en erreur), cinq entrées au plus chacune. **Automatisation › Surveillance** est la liste complète de
toutes les instances, où vous recherchez, filtrez, suspendez, reprenez et annulez. « Tout afficher » dans l’onglet
mène à la surveillance filtrée en conséquence.

### Pourquoi un rôle peut-il lancer un traitement sans en avoir le droit ?

Les droits de lancement s’additionnent : en plus du droit par traitement ou processus, il existe le droit **« Lancer
le groupe : <nom> »** pour tout un groupe, et *Processus : gérer* permet de toute façon tout. Quel rôle peut lancer et
par quelle voie, le bouton **« Qui peut quoi »** sur **Automatisation › Vue d’ensemble** le montre (voir [Manuel
d’administration, « Droits de lancement et « Qui peut quoi » »](ADMIN_GUIDE.fr.md#droits-de-lancement-et--qui-peut-quoi-)).
Un droit de groupe ne peut pas être retiré pour un seul traitement ; sortez plutôt le traitement du groupe.

### L’assistant peut-il me construire un processus ?

Oui. Sur **« Créer un processus »** et **« Modifier le processus »**, le bouton **« Assistant »** ouvre un panneau
lorsque l’IA est configurée et activée et que vous avez dans l’app **« Assistant IA : Automatisation »** et
**« Processus: gérer »** ; depuis la liste des processus, **« Créer »** y mène. Décrivez ce qui lance le processus, ce qu’il attend, qui décide et ce qui se passe ensuite.
**« Appliquer »** le place dans le formulaire, l’enregistrement se fait avec « Créer » ou « Enregistrer », et il ne
s’exécute qu’après l’approbation. Sur demande, l’assistant explique un processus sans le modifier. Il ne configure pas
de planification ; vous la créez après l’approbation (voir
[Manuel d’administration, chapitre 19](ADMIN_GUIDE.fr.md#assistant-pour-les-processus)).

### Mon processus indique « En attente ». Dois-je faire quelque chose ?

Non. La page de l’instance indique le moment (« En attente jusqu’au … ») ; ensuite, le processus continue de lui-même
en quelques minutes. Vous pouvez fermer la page. Seule l’administration de l’app peut raccourcir le délai, avec
**« Poursuivre maintenant »**.

### Le délai est écoulé, mais le processus ne continue pas.

Les processus sont poursuivis toutes les 5 minutes par la tâche « Poursuivre les processus » ; sans cron configuré,
seulement lorsque quelqu’un ouvre la liste des processus ou l’instance. Si l’instance indique une approbation
invalide, l’administration doit approuver à nouveau le processus ; il continue ensuite de lui-même (voir
[Guide de l’administrateur, chapitre 19](ADMIN_GUIDE.fr.md#19-processus-automatisation)).

### L’historique d’un enregistrement montre une modification sans personne. Qui était-ce ?

Un processus après un point d’attente. Il n’agit alors plus au nom de la personne qui l’a lancé, mais avec les droits
approuvés pour lui. L’administration de l’app trouve l’instance sous **Automatisation › Processus**.

### Un processus a démarré alors que personne ne l’a lancé. Comment est-ce possible ?

Certains processus s’exécutent **pour un enregistrement** et démarrent d’eux-mêmes : à l’enregistrement, lorsque leur
condition s’applique (par exemple « Zahlung überwachen », dès qu’une facture est envoyée), ou depuis une règle. Sur la
page de l’instance, « Détails » indique pour quel enregistrement elle s’exécute et si c’est l’enregistrement ou une
règle qui l’a démarrée. Le même processus ne s’exécute qu’une fois par enregistrement.

### Mon processus indique « Attend un enregistrement ». Quand continue-t-il ?

Dès que l’enregistrement indiqué remplit la condition du processus, par exemple lorsqu’il ne reste plus rien d’ouvert
sur une facture. Cela se produit dès l’enregistrement de la modification, même si seule une valeur calculée change. Si
la page indique une échéance (« au plus tard jusqu’au … »), le processus continue au plus tard à ce moment et fait ce
qui est prévu pour ce cas. Si l’enregistrement est supprimé, l’instance se termine comme annulée.

### Où vois-je ce que je dois faire dans un processus ?

Sous **Mes tâches** dans le menu, juste après le tableau de bord, et dans le widget du même nom. La cloche annonce aussi
une nouvelle tâche. Vous y approuvez, refusez, remplissez ou indiquez « Effectuée » (voir
[Guide de l’utilisateur 4.21](USER_GUIDE.fr.md#421-mes-tâches)).

### Mon processus indique « Attend une tâche ». Qui doit agir ?

La personne ou le rôle à qui la tâche est attribuée ; la page de l’instance les nomme et y mène avec **« Ouvrir la
tâche »**. Dès que quelqu’un effectue la tâche, le processus continue immédiatement. Si elle est restée en suspens, la
gestion de l’app peut l’effectuer elle-même ; « Poursuivre maintenant » n’existe pas pour une tâche.

### Une tâche devrait m’être attribuée, mais je ne la vois pas.

Vous ne voyez une tâche qu’en tant que membre actif de l’app et, si elle concerne un enregistrement, seulement si vous
pouvez voir cet enregistrement. Une tâche déjà effectuée n’apparaît sous « Effectuée » que chez la personne qui l’a
effectuée. Sinon, demandez à la gestion de l’app quels sont vos rôles.

### Mon processus indique « Attend le sous-processus ». Qu’est-ce que cela signifie ?

Le processus a lancé un autre processus et attend qu’il se termine ; la page de l’instance y mène avec **« Ouvrir le
sous-processus »**. Lorsque le sous-processus se termine, le processus continue aussitôt. « Poursuivre maintenant »
n’existe pas ici ; si vous annulez le processus, le sous-processus est annulé aussi.

### Un processus n’a pas lancé de sous-processus pour un enregistrement. Pourquoi ?

Parce que le même processus tourne déjà pour cet enregistrement : un processus ne tourne qu’une fois par
enregistrement. Le protocole de l’instance le note avec « Non démarré : le processus tourne déjà pour cet
enregistrement. » Vous trouvez l’instance en cours dans la liste des instances du processus appelé.

### Mon processus a échoué. Dois-je le relancer ?

En général non. Si une étape a échoué à cause d’une erreur, la page de l’instance affiche **« Répéter l’étape »** :
corrigez la cause, puis la partie échouée s’exécute à nouveau depuis le dernier point d’attente. Rien de la première
tentative n’a été enregistré, rien n’est donc créé en double. Si le bouton manque, le processus s’est terminé
lui-même (message, délai ou nombre maximal de répétitions), ou vous ne l’avez pas lancé vous-même ; l’administration
vous aide alors. Si un sous-processus a échoué, répétez l’étape au processus appelant.

### Comment faire approuver un enregistrement par une personne précise ?

Avec un processus pour un enregistrement que l’on démarre à la main : déclencheur « Pour un enregistrement » avec
l’interrupteur **« Démarrer à la main sur l’enregistrement »**, un paramètre de type **« Personne »** et une tâche
« Approuver ou refuser » adressée à ce paramètre. Dans la liste des données, ouvrez alors **« Workflows »** dans la
ligne, choisissez **« Démarrer un workflow »**, puis la personne. Voir
[Guide de l’administrateur, Démarrage manuel depuis un enregistrement](ADMIN_GUIDE.fr.md#démarrage-manuel-depuis-un-enregistrement).

### Pourquoi une personne manque-t-elle dans la sélection « Personne » ?

Seules les personnes actives ayant accès à l’app et pouvant lire l’enregistrement sont proposées, aussi selon leurs
droits sur les lignes. Avec plusieurs enregistrements cochés, elles doivent pouvoir les lire tous. S’il leur manque le
droit de lecture sur la table ou si une restriction leur cache l’enregistrement, la tâche ne leur apparaîtrait pas ;
c’est pourquoi elles ne sont pas proposées.

### Où vois-je quels workflows s’exécutent sur un enregistrement ?

Avec l’icône **« Workflows »** dans la ligne ou le bouton en bas des détails : ceux en cours avec état et responsables,
puis les dix derniers terminés avec leur résultat. Un workflow que vous avez démarré se retire là avec **« Retirer »**.
Voir [Guide de l’utilisateur 4.23](USER_GUIDE.fr.md#423-workflows-sur-un-enregistrement).

### Existe-t-il des workflows prêts à l’emploi qu’il suffit d’activer ?

Oui, quatre modèles : **Demander une approbation**, **Demander une information**, **Me le rappeler** et **Prise de
connaissance**. **« Activer un modèle »** se trouve en haut de *Automatisation › Processus* et dans le Concepteur de
tables lors de la modification d’une table. Vous choisissez le modèle, les responsables (personne au lancement ou
rôle), l’échéance et les rôles qui peuvent lancer ; SAFT crée une copie comme processus et l’approuve aussitôt. Voir
[Guide d’administration, Modèles fournis](ADMIN_GUIDE.fr.md#modèles-fournis).

### Pourquoi le journal d’un processus affiche-t-il « Pas encore d’étapes » ?

Une étape n’apparaît dans le journal qu’une fois terminée. Si le processus attend sa première tâche ou une échéance,
aucune n’est encore inscrite ; la page indique l’état en haut (« Attend une tâche » avec « Ouvrir la tâche »).

### Puis-je révoquer un processus ?

Oui, dès qu’il est terminé (terminé, échoué ou annulé) et que vous l’avez lancé ou que vous gérez ou surveillez les
processus de l’app. **« Révoquer le processus »** se trouve à l’instance la plus haute et reprend aussi tous les
sous-processus ; tant que l’un d’eux tourne ou attend encore, ce n’est pas possible. Les messages, documents, numéros
attribués et tâches restent.

### Un champ ne peut pas être supprimé parce que des « instances ouvertes » l’utilisent.

Un traitement ou un processus qui tourne ou attend encore a besoin du champ dans la version avec laquelle il a
démarré, même si la version actuelle ne l’utilise plus. Le message le nomme. Attendez la fin des instances ou
annulez-les (**Automatisation › Surveillance**), puis supprimez le champ.

Si le message indique « … la version N de « … » l’utilise », la version actuelle d’une règle, d’un traitement ou d’un
processus a besoin du champ, même si la définition a déjà perdu son approbation. Modifiez la définition pour qu’elle ne
nomme plus le champ et approuvez-la, ou désactivez-la. L’onglet **Utilisée dans** de la table montre quelles
définitions nomment un champ.

### Que deviennent les règles, traitements et processus quand je renomme un champ ?

SAFT écrit le nouveau nom dans leurs définitions, y compris dans les brouillons et les versions d’instances ouvertes.
L’approbation reste valable, les instances en attente continuent et aucune nouvelle version n’est créée. Les champs du
même nom d’autres tables restent inchangés. Voir [Guide d’administration, Utilisée dans](ADMIN_GUIDE.fr.md#utilisée-dans).

### Comment envoyer un e-mail au destinataire de la facture avec un traitement ?

Dans le formulaire « Déroulement », ajoutez sous « Par résultat » l’étape **« E-mail à … »**. Les
destinataires de factures n’ont généralement pas de compte dans SAFT ; « Personne du champ » reste donc vide,
il ne propose que des champs de type personne. Saisissez l’adresse sous **« Adresse »** comme paramètre fictif, aussi
via un lien, p. ex. `{{kontaktperson.email}}` ; **« Adresse depuis un champ »** propose les champs adaptés. Qui
approuve le traitement a besoin du droit « E-mails : envoyer ». L’envoi a lieu après l’enregistrement de chaque
résultat, pas en essai, et un e-mail ne peut pas être annulé. Voir
[Guide d’administration, chapitre 19](ADMIN_GUIDE.fr.md#e-mails-et-étapes-sensibles).

### Le contrôle avertit que personne n’approuve avant un e-mail. Dois-je changer quelque chose ?

Non, c’est un avertissement. Un e-mail sort de SAFT et ne peut pas être annulé. Dans un processus qui attend ou se
lance tout seul, personne ne le regarde avant qu’il parte. Si vous le souhaitez, placez avant lui une étape humaine
« Approuver ». Pour un traitement, l’aperçu est le contrôle ; l’avertissement apparaît quand un traitement envoie sans
aperçu ou selon un calendrier sans confirmation.

### Comment envoyer chaque semaine un rapport par e-mail ?

Avec un traitement sans sélection. Dans le formulaire « Déroulement », sous « Sélection », désactivez **« Sélectionner
des enregistrements et traiter chaque résultat »**. Sous **« D’abord »**, ajoutez l’étape **« Exécuter un rapport »** :
le rapport, le format (Excel ou CSV) et sous « Comme variable » un nom, p. ex. `presence`. Suit **« E-mail à … »** ; sous
**« Pièces jointes »**, choisissez `presence`. La planification (p. ex. chaque lundi) se règle comme pour tout
traitement. Un traitement pour tous ne prend que des rapports partagés de l’app. Voir
[Manuel d’administration, chapitre 19](ADMIN_GUIDE.fr.md#fichiers-et-rapports).

### Comment faire référence au rapport dans l’e-mail ?

Par le nom donné sous **« Comme variable »** dans « Exécuter un rapport », p. ex. `presence`. Dans le texte de l’e-mail,
écrivez-le avec `@` entre doubles accolades : `{{@presence.count}}` insère le nombre de lignes, `{{@presence.file}}` le
nom du fichier. Sous « Pièces jointes », choisissez le nom dans la liste. Les valeurs des lignes, comme le nom et le
taux de présence par élève, ne sont pas des variables ; elles figurent dans le fichier joint. Pour n’envoyer un e-mail
que si le rapport trouve quelque chose, placez-le dans une **Condition** `@presence.count > 0`.

### Comment un traitement exporte-t-il régulièrement des données et envoie-t-il le fichier ?

Dans le formulaire « Déroulement », sous **« D’abord »**, avec l’étape **« Exporter des données »** : table, format,
au choix une condition, **« Attendre la fin »** activé et sous « Comme variable » un nom, p. ex. `export`. Suit
**« E-mail à … »** avec `export` sous **« Pièces jointes »** ; la planification se règle comme pour tout traitement.
La table doit avoir **« Autoriser l’export »** dans ses données de base. Voir
[Manuel d’administration, chapitre 19](ADMIN_GUIDE.fr.md#exports-imports-et-travaux).

### D’où un traitement prend-il le fichier d’un import ?

Du champ fichier d’un enregistrement de l’app. Une table dédiée a fait ses preuves, p. ex. « Fichiers d’import », avec
un champ fichier et un enregistrement par usage (« Liste des fournisseurs »). Téléversez-y le fichier et lancez le
traitement avec cet enregistrement comme paramètre, ou indiquez-le de manière fixe dans l’étape **« Importer des
données »**. Les règles de contrôle de la table s’appliquent ; en cas de révocation, les enregistrements importés vont
dans la corbeille. Un répertoire ou SFTP comme source n’existe pas encore.

### Comment un traitement crée-t-il un rapport et l’accroche-t-il au menu ?

Dans le formulaire « Déroulement » sous **« D’abord »** : **« Créer un rapport »** avec le modèle sous « Comme copie
de », un nom comme `Chiffre d’affaires {{param(trimestre)}}` et sous « Comme variable » p. ex. `nouveau`. En dessous
**« Créer une entrée de menu »** avec le libellé `{{@nouveau.title}}` et la cible `@nouveau` ; sans groupe, l’entrée va
sous « Rapports ». Un traitement pour tous a besoin pour cela de l’approbation ; le rapport est partagé et appartient à
la personne qui approuve. À la révocation, les deux sont supprimés tant qu’ils sont inchangés. Un traitement ne
supprime pas un rapport vers lequel pointe encore une entrée de menu ou un autre traitement actif. Voir
[Guide de l’administrateur, chapitre 19](ADMIN_GUIDE.fr.md#rapports-et-entrées-de-menu).

### L’assistant peut-il me rappeler quelque chose plus tard ?

Oui. Dans **Assistant · Données**, demandez p. ex. « Rappelle-moi cette facture dans deux semaines et demande-moi alors
si je dois relancer ». L’assistant propose un **processus** qui attend, vous demande ensuite et ne modifie quelque chose
qu’après votre oui. Rien n’est modifié avant l’approbation ; en approuvant, vous choisissez **« S’exécute jusqu’au »**,
au plus 30 jours. Voir [guide utilisateur 4.22](USER_GUIDE.fr.md#422-processus-avec-lassistant).

### Mon processus de l’assistant est « Suspendu : durée ou droit ».

SAFT l’a retenu parce que la **durée** est écoulée, que votre compte est désactivé ou qu’il vous manque dans l’app le
droit *Assistant IA : travailler avec les données* ; la page indique la raison. Avec **« Poursuivre »**, vous choisissez
une nouvelle fin (au plus 30 jours à partir d’aujourd’hui) et il continue. S’il manque un droit, demandez d’abord à
l’administration. Annuler est toujours possible. Voir
[guide utilisateur 4.22](USER_GUIDE.fr.md#422-processus-avec-lassistant).

### L’assistant peut-il m’envoyer un rapport ou un rappel par e-mail ?

Oui. Demandez dans **Assistant · Données**, p. ex. « Envoie-moi le rapport des factures ouvertes sous forme de fichier ».
Dans l’essai, la proposition indique à combien d’adresses des e-mails partiraient et quels fichiers seraient créés ;
rien n’est envoyé. À l’approbation, **« Envoyer au plus ce nombre d’e-mails »** est à **0** : fixez le nombre à au
moins 1, sinon rien ne sort. Les e-mails ne vont qu’à vous ou à des adresses tirées de champs des enregistrements, les
pièces jointes qu’à vous. Voir [guide utilisateur 4.22](USER_GUIDE.fr.md#422-processus-avec-lassistant).

### Pourquoi un processus de l’assistant me redemande-t-il avant de supprimer ?

Des jours peuvent séparer l’approbation de la suppression. Un processus de l’assistant doit donc vous redemander avant
chaque étape sensible après une attente (supprimer, modifier tous les enregistrements qu’une condition désigne) ; sans
cette question, SAFT n’accepte pas la proposition. La question figure alors dans **Mes tâches**. Les tâches et
notifications qui vous sont adressées ne sont pas sensibles.

## Sauvegarde et restauration

### Lors de l’enregistrement, SAFT indique que l’app est en cours de sauvegarde.

Pendant la sauvegarde d’une app, celle-ci est en lecture seule pour tous – quelques secondes pour les petites apps,
quelques minutes pour les grandes. Vos saisies restent dans le formulaire : attendez un instant et enregistrez à
nouveau. Lecture, rapports et export continuent pendant la sauvegarde, les autres apps ne sont pas concernées. La
sauvegarde planifiée a lieu en général la nuit. Voir [Manuel d’administration, chapitre 15](ADMIN_GUIDE.fr.md#15-apps-applications-métier).

### Comment retrouver un état antérieur des données après une erreur ?

Par défaut, SAFT sauvegarde chaque nuit les données de chaque app séparément, ainsi qu’avant chaque mise à jour et
suppression d’une app. La liste se trouve dans l’app sous **Sauvegardes** (droit *Apps : sauvegarder*). Vous annulez
une modification isolée dans l’historique de l’enregistrement, une modification groupée sous « Dernières modifications
groupées ». Le super-admin remet toute une app à l’état d’une sauvegarde sous **Sauvegardes → Restaurer …** : l’aperçu montre
d’abord ce qui change et quel travail depuis la sauvegarde est perdu ; les autres apps restent intactes et l’état
actuel est sauvegardé auparavant. Voir [Manuel d’administration, chapitre 15](ADMIN_GUIDE.fr.md#15-apps-applications-métier).

### Une app est verrouillée parce qu’elle est restaurée.

Pendant que le super-admin restaure les données d’une app depuis une sauvegarde, l’app est verrouillée pour tous : ses
tables affichent « Restauration en cours », ses entrées de menu manquent, les rapports et tuiles sur ses données en
indiquent la raison. Cela dure en général quelques minutes ; ensuite tout est de retour, à l’état de la sauvegarde.
Ressaisissez ensuite ce que vous avez saisi depuis la sauvegarde – l’aperçu de la restauration indique à
l’administration qui est concerné. Les autres apps fonctionnent normalement. Voir
[Manuel d’administration, chapitre 15](ADMIN_GUIDE.fr.md#15-apps-applications-métier).

## Droits sur les lignes : enregistrements d’une personne

### Comment attribuer des enregistrements à une personne ?

Créez dans le concepteur de tables un champ de type **Utilisateur**, p. ex. *Responsable*. Dans le formulaire, vous
choisissez la personne parmi les utilisateurs actifs ayant un rôle dans l’app ; avec « Préremplir avec la personne qui
crée », la personne qui crée l’enregistrement y figure automatiquement. Dans la liste, vous trouvez vos propres
enregistrements avec le filtre **« (moi) »**. Contrairement à *Créé par*, le champ peut être modifié, p. ex. quand une
commande est transmise. Une évaluation avec le filtre **« c’est moi »** sur le champ montre à chacun ses propres
enregistrements ; lors d’un import, indiquez l’e-mail ou le nom de la personne. Voir [Manuel d’administration, chapitre 4](ADMIN_GUIDE.fr.md#4-concepteur-de-tables).

### Je ne vois pas tous les enregistrements.

Si **« Vue restreinte (rôle …) »** apparaît au-dessus du tableau, votre rôle ne peut voir que certains
enregistrements – par exemple vos propres cours ou les clients de votre région. Liste, tables de détail, export,
rapports et documents montrent la même sélection, et les liaisons ne proposent que des enregistrements visibles. La
condition est définie par l’administration dans le rôle ; elle peut y vérifier avec le *compteur d’essai* combien
d’enregistrements vous voyez. S’il vous manque un enregistrement, adressez-vous à votre administration. Voir
[Manuel d’administration, chapitre 2](ADMIN_GUIDE.fr.md#2-rôles-et-droits).

### À l’enregistrement, il est écrit « Après cette modification, vous ne pourriez plus modifier l’enregistrement ».

Votre rôle ne peut modifier que certains enregistrements (voir ci-dessus), et après votre modification
l’enregistrement n’en ferait plus partie – p. ex. parce que vous attribuez une autre région à un client. Rien n’a été
enregistré. Les remises à d’autres personnes sont faites par l’administration ou par un rôle sans restriction. Le même
contrôle s’applique à la création (« Vous ne pouvez pas créer cet enregistrement ainsi »), à l’import (le message
nomme la ligne, rien n’est importé), à la modification groupée et à l’annulation. « L’enregistrement lié n’est pas
visible pour vous » signifie : la liaison choisie pointe vers un enregistrement que votre rôle ne voit pas. Voir
[Manuel d’administration, chapitre 2](ADMIN_GUIDE.fr.md#2-rôles-et-droits).

### Pourquoi « Modifier » ou « Supprimer » manque-t-il sur certains enregistrements ?

Votre rôle ne peut modifier ou supprimer que certains enregistrements, même s’il peut en voir davantage – p. ex. voir
tous les cours, mais ne modifier que les cours individuels. **Modifier**, **Supprimer** et **Restaurer** n’apparaissent
alors que sur les enregistrements que vous pouvez modifier, dans la liste, dans les détails et dans les tables de
détail ; vous pouvez consulter tous les enregistrements visibles. La condition est définie par l’administration dans le
rôle (« Modifier et supprimer seulement si … »). Voir
[Manuel d’administration, chapitre 2](ADMIN_GUIDE.fr.md#2-rôles-et-droits).

### Comment chaque personne ne voit-elle que les clients de sa région ?

Gérez la région comme un champ ordinaire de l’app chez la personne, p. ex. dans une table *Collaborateurs* avec un
champ de type **Utilisateur**. Dans le rôle, sous les droits sur les lignes de *Clients*, écrivez
`region = me('collaborateurs').region` : `me()` est l’enregistrement de *Collaborateurs* dont le champ utilisateur
désigne la personne connectée. Qui n’a pas un tel enregistrement ne voit aucun client par cette condition. Les
exceptions pour la direction s’écrivent `has_role('Direction') or …`. Dans l’éditeur, les deux figurent sous
« Enregistrement propre » et « Rôles de l’app ». Voir [Guide administrateur, chapitre 2](ADMIN_GUIDE.fr.md#2-rôles-et-droits).

## Rôles et administration d’une app

### Que sont les nouveaux profils comme admin-system ?

Depuis la version 0.15, les droits système – p. ex. « Utilisateurs : modifier », les paramètres ou les connexions de
base de données – n’agissent plus que par un profil (un rôle sans app). Si un rôle d’une app contenait de tels droits,
la mise à jour les a déplacés dans un nouveau profil se terminant par *-system* (p. ex. *admin-system*) et l’a donné
aux mêmes personnes et groupes SSO. Rien ne change pour les personnes. Les profils se trouvent sous *Utilisateurs et
accès › Profils* ; vous pouvez y renommer le profil ou le fusionner avec un autre profil. Voir [Manuel d’administration, chapitre 2](ADMIN_GUIDE.fr.md#2-rôles-et-droits).

### Dans l’administration, je ne vois que les entrées d’une app.

Vos droits d’administration (p. ex. Table-Designer, menus, tâches planifiées) proviennent d’un rôle d’une app et ne
valent que là : les tables, menus, liaisons, tâches et travaux des autres apps manquent, et le choix de l’app ne
montre que vos apps. Qui doit administrer toutes les apps a besoin des droits par un profil (rôle sans app). Voir [Manuel d’administration, chapitre 2](ADMIN_GUIDE.fr.md#2-rôles-et-droits).

### Pourquoi les droits utilisateurs manquent-ils dans un rôle de mon app ?

Utilisateurs, paramètres, connexions de base de données, plugins et journaux sont des droits système. Ils n’agissent
que par un profil (un rôle sans app) et ne figurent donc pas sous « Autorisations » pour un rôle avec app. Si un profil
a de tels droits et que vous le convertissez en rôle d’une app, ils sont retirés (la boîte de dialogue les nomme). Qui gère les rôles
d’une app n’attribue que des droits de cette app. Voir [Manuel d’administration, chapitre 2](ADMIN_GUIDE.fr.md#2-rôles-et-droits).

### Comment donner un rôle de mon app à des personnes ?

Ouvrez le rôle sous *Rôles* et choisissez « Ajouter une personne » dans l’onglet **Membres** ; la recherche porte sur
toutes les personnes actives, par nom ou e-mail. Il vous faut le droit « Rôles : attribuer » dans cette app (en plus de
« Rôles : afficher »). Seule l’administration centrale peut créer des comptes. **Personnes de l’app** au-dessus de la
liste des rôles montre qui a quel rôle. Voir [Manuel d’administration, chapitre 2](ADMIN_GUIDE.fr.md#2-rôles-et-droits).

### Où trouver dans un rôle le droit de lancer un traitement ?

L’onglet **Autorisations** comporte deux groupes : les **droits généraux**, présents dans chaque app, et les **droits
de cette app** avec « Lancer le traitement », « Exécuter la règle » et « Lancer le processus » par définition ainsi
que les droits des plugins de l’app. Chaque groupe a son propre champ de recherche.
