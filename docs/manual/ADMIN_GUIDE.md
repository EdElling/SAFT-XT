# SAFT XT – Administrator Guide

[Deutsch](ADMIN_GUIDE.de.md) · **English** · [Français](ADMIN_GUIDE.fr.md) · [Italiano](ADMIN_GUIDE.it.md)

**Version:** 0.1 · **Audience:** administrators within SAFT

**Other guides:** [User guide](USER_GUIDE.md) · [Frequently asked questions](FAQ.md) · [System administration](SYSADMIN_GUIDE.md)

> **About the figures:** The figures are screenshots of the application with the demo data. The red numbers in the
> figures refer to the explanations in the text.

---

## Contents

- [1. Users](#1-users)
- [2. Roles and permissions](#2-roles-and-permissions)
- [3. Menus](#3-menus)
- [4. Table designer](#4-table-designer)
- [5. Authentication](#5-authentication)
- [6. Identity providers (single sign-on)](#6-identity-providers-single-sign-on)
- [7. Global settings](#7-global-settings)
- [8. Activity log](#8-activity-log)
- [9. Database connections](#9-database-connections)
- [10. Table connector](#10-table-connector)
- [11. Table links](#11-table-links)
- [12. Scheduled tasks](#12-scheduled-tasks)
- [13. AI functions](#13-ai-functions)
- [14. Plugins](#14-plugins)
- [15. Apps (business applications)](#15-apps-business-applications)
- [16. Documents](#16-documents)
- [17. Runs (automation)](#17-runs-automation)
- [18. Rules (automation)](#18-rules-automation)
- [19. Processes (automation)](#19-processes-automation)
- [Appendix A – Permissions at a glance](#appendix-a--permissions-at-a-glance)

---

You find the following functions in the menu under **Administration**. They are only visible with the corresponding
permissions. Here, too, lists and tables are only as wide as their columns (see [User guide 4.1](USER_GUIDE.md#41-the-table-view)).

## 1. Users

**Administration → Users and access → Users**

- **List** with name, email, roles, active and last sign-in. Filters: active, role, **without role**,
  **SSO link**, deleted users.
- **Create / edit:** name, email, password (required when creating, except in pure SSO mode), active, roles. The
  **default role** (see [chapter 5](#5-authentication)) is preselected when creating.
- **Password rule:** new passwords need at least 12 characters. SAFT rejects passwords from known data leaks (checked
  without sending the password). Existing passwords stay valid until they are changed.
- **Reset two-factor:** if someone has lost their phone and recovery codes, this action at the top of the edit form
  deletes the authenticator app that was set up. The person then signs in with the password and sets up the second
  factor again. Setting up, switching off and resetting appear in the activity log.
- **Inactive users** cannot sign in, neither with a password nor with SSO.
- **SSO links:** in the user you see which single sign-on accounts they are linked to, and you can remove a link.
- **Used in:** the tab at the bottom of the page lists the rules, runs and processes that name the person as a recipient
  under ["Specific people"](#when--and--then-form): app, version, what they receive (notification, email, task) and
  whether they are the only recipient or no longer receive anything. Drafts count, personal rules and runs do not. You
  only see names and links for apps whose processes you manage (runs and processes also if you monitor them); otherwise
  the app and the number are shown.
- **Note before a person drops out:** if someone is a fixed recipient, SAFT shows the note **"Fixed recipient"** when
  you switch off "Active", delete the account or remove the person from a role of the app. If you take roles away in the
  user form, it appears as a message after saving. It names the automations concerned and says whether no recipient will
  be left. It blocks nothing, and records can still be saved: without a recipient, messages and emails are dropped
  and tasks go to those who manage the processes (see [chapter 18](#when--and--then-form)). Enter someone else there
  first.
- **Change history:** every change to the user can be traced at the bottom of the page.
- **Language:** every user chooses their language with the language icon; it is stored with their account and also
  applies to emails sent to them, e.g. for resetting the password.
- **Deleted users** can be shown with the filter, restored or deleted permanently. Their entries in the activity log
  are kept (see [chapter 8](#8-activity-log)).
- **Inactive, deleted or permanently deleted?**

  | | Inactive | Deleted (trash) | Permanently deleted |
  |---|---|---|---|
  | Sign-in | blocked | blocked | – |
  | In the list | visible | only with the filter "Deleted records" | gone |
  | Undo | "Active" switch | "Restore" | not possible |
  | Name in the activity log | yes | yes, marked as deleted | no, only the user number |
  | New SSO sign-in | refused | refused ("Your account has been removed") | may create a **new** account |
  | Personal rules and runs | paused | paused; they apply again after "Restore" | deleted as well |

  "Inactive" is meant for temporary blocks. A deleted account deliberately stays blocked: otherwise a person who still
  exists at the identity provider would get a new account right away at the next sign-in through auto-provisioning.
  **Delete permanently** (row action for deleted accounts, also as bulk action) is meant for data-protection
  deletions – or when a person should deliberately get a new account via SSO.

  If the person has personal [rules](#personal-rules) or [runs](#17-runs-automation), the dialogs for deleting,
  restoring and deleting permanently state how many, but no names or contents. An instance that is currently running
  pauses while the account is inactive or deleted; afterwards the person resumes it themselves, unless it has expired.
  When an account is deleted permanently, SAFT cancels open instances and deletes the schedules too; open requests
  “for everyone” lapse. Copies for everyone that came from a request remain, as does the log of the instances.

Protection rules: nobody can delete or deactivate themselves. Super-admin accounts can only be edited by super
admins, and other users are not even offered the `super-admin` role. The role selection only offers roles you may assign
(permission “Roles: assign”, for profiles through a profile), grouped into **Profiles** and **Roles** (with the app in
brackets, e.g. “lagerist (Lager)”); the person’s other roles are listed below it as “Other
roles (can only be changed centrally)” and are kept when saving.

## 2. Roles and permissions

**Administration → Users and access → Roles**

![Roles and data permissions](images/en/07-roles-data-permissions.png)

A role bundles permissions. Users receive permissions exclusively through roles.

Roles and profiles each have their own entry under *Administration › Users and access*: **Roles** (roles of an app)
and **Profiles** (roles without an app, see below). When editing a role, its **Name** and **App** are at the top, the
permissions below in tabs: **Permissions**,
**Table permissions**, **Row permissions**, **Shared tables of other apps** and **Menu entries**, if needed as the
last tab **Permissions outside this app** (with a warning sign). Tabs without content are left out; profiles have no
app selection and only “Permissions”.

- **Permissions**: permissions for functions of the application, e.g. "Users: edit", "Table designer: view" or
  **dashboard widgets**.
  The tab shows them in two groups, each with its own search field: **General permissions** exist in every app
  (e.g. "Reports: view", "Emails: send"); **Permissions of this app** exist only in this app: "Start run", "Run rule"
  and "Start process" per definition, "Start group" per [group](#start-permissions-and-who-may-do-what) and permissions of the app's plugins.
- **Table permissions** (data permissions): a matrix with all tables of the table designer and the columns **View, Create, Edit,
  Delete, Export, Import**. New tables appear here automatically. **Import** only works together with **Create** and
  if import is allowed for the table. **Export** only takes effect if export is allowed for the
  table (see [chapter 4](#4-table-designer)) and the role may also view the table. Linked external tables (see [chapter 10](#10-table-connector))
  offer **Create, Edit** and **Delete** only if this is enabled for the table; otherwise "–" is shown.
  The matrix has the tabs **Own tables** (grouped by menu group, technical name shown discreetly next to it) and
  **Connected tables** (grouped by database connection). **All** in a row sets all permissions of the table, the box
  above a column ("whole column") sets the permission for all visible tables. The **search field** filters the rows
  by label or technical name.

- **Menu entries**: all menu entries of the app with a target of their own, e.g. "Data › Customers", a data model or a
  report, also on the top level. Without a tick the role does not
  see the entry in the menu. New entries and new roles are ticked, i.e. visible. This is display only: whether the
  table may be viewed is set by the data permissions. A hidden entry can still be reached through links, the
  master-detail view and the preview. With several roles, for data tables one role with read permission that shows the entry is enough, for other entries
  one role of the app; `super-admin` always sees all entries.
- **Row permissions** (B-020): the tab “Only records where …” with a row per table that has a permission in the
  Table permissions tab (a tick there makes the row appear immediately). A **condition** in the formula language restricts which records the role sees – in the list,
  detail tables, export, reports and documents; empty means all. Examples: `responsible = user()` (the signed-in
  person in the user field *Responsible*), `status = 'open'`, `course.teacher.user = user()` (path via relations),
  `exists(registrations, participant = user())` (there is a child record). Allowed are choice, text, number
  sequence, number, date, yes/no, relation and user fields and the system columns, the comparisons `=`, `<>`, `<`,
  `<=`, `>`, `>=`, `and`, `or`, brackets, `isblank(field)`, `user()`, `me()`, `has_role()`, `exists()` and `master()`; no multi-line text.
  **Text** (single-line text and number sequence) only compares with `=` and `<>`, ignoring upper and lower case,
  otherwise exactly: `course_type.label = 'single 45'` matches “Single 45” but not “Single45” or “Single 45 ”; accents
  count (é is not e). Below a condition with text, a hint says that text comparisons use no index, and “No record in
  … has … – check the spelling” appears when a value currently occurs nowhere (only a hint; saving still works). **Editor** above the
  input opens the formula editor (as for computed fields): its building blocks insert fields, paths via relations,
  system columns, child tables, comparisons and the row-access functions with a click, and the check below shows the
  condition in words; the **shortcut “like the master table”** writes `master(relation)`: a detail table (e.g. *Lessons*) thereby takes over the
  restriction of its master table (*Courses*) – a change there applies to all. The condition is checked while typing
  (errors with position), the **summary in words** above the input says what it means (“Only Courses where
  ‘Responsible’ is the signed-in person.”). The **test count** tells for a selectable person (member of the role,
  otherwise an active person of the app) how many records would be visible (“For Anna Muster, 12 of 340 records in
  ‘Courses’ would be visible.”). Hints appear for fields without an index (an index speeds up the query; “Sortable” in
  the table designer creates one) and when the role also has *Activity log: view* (the log shows all entries). A
  person with several roles sees what any of them sees; a role with the permission and without a condition sees
  everything. The condition only takes effect together with the permission *View* on the table. A field used in a
  condition cannot be removed, deactivated or changed in type; renaming is free. Deliberately not restricted: sums in
  the master record also count invisible child records, “value already taken” and the delete guard see all records,
  the label of an invisible related record is shown (not linked), shared tables are read by other apps without these
  conditions, and the activity log shows everything with `activity_log.view`. **Writing:** Editing, deleting and restoring from
  the recycle bin only work for records the role sees; a new or changed record must still meet the condition
  afterwards (“You may not create this record like this”, “After this change you would no longer be allowed to edit
  the record”). Nobody can push a record out of their own view this way; handovers (e.g. to another region) are done by
  a role without condition. A changed link must point to a visible record. This also applies to import (the message
  names the row, the whole import is rolled back), bulk edit (the check reports the records concerned), undo (records
  concerned stay and are reported), copying, documents and plugins. With several roles, only the roles with the *Edit*
  permission count for editing and only those with *Delete* for deleting: someone who sees all customers through one
  role but may edit only through another role with a condition edits only the customers of that condition. SAFT keeps
  totals in the master record up to date regardless.

  **Change and delete only if …** – If the role has *Create*, *Edit* or *Delete* on the table, a second condition
  appears below the first. It applies in addition to the first for creating, changing, deleting and restoring; empty
  means all visible records. Example for *Courses*: above `teacher.user = user()`, below
  `course_type.label = 'Single 45'` – the teacher sees all own courses but changes and deletes only individual
  lessons. The summary names both (“Change and delete only if …”), the test count adds “Of these, changeable: …”.
  Each of the two conditions has its own **Editor**. In the list, details, detail table and recycle bin, **Edit**,
  **Delete** and **Restore** only appear on records the person may change or delete (one query per page); with
  several roles, first and second condition apply together per role, and one role with the permission is enough.

  **Person tables and roles** (B-020 Z4) – You maintain characteristics of a person such as region, department or
  branch as ordinary fields of the app, e.g. in a table *Employees* with a user field *User*. The condition reads them
  with **`me('table')`**, the own record of the signed-in person: `region = me('employees').region` shows the customers
  of the own region, `account_manager = me('employees')` the customers whose relation *Account manager* points to the
  own record. At most one field of the same kind follows `me()` (relations to the same table), compared only with `=`
  and `<>`. The table belongs to the same app; if it has several user fields, give the field as the second value:
  `me('employees', 'user')`. If the person has no own record (or it is in the recycle bin) or the value is empty, this
  condition shows nothing; if there are several, one of them is enough. SAFT reads the own record once per request,
  even if the role may not see the table *Employees* itself. **`has_role('Name')`** is true if the person has that
  role of the app, e.g. `has_role('Management') or responsible = user()`; renaming the role is free, a deleted role
  makes the condition invalid (the role then sees nothing). In the editor, the group **“Own record”** offers the
  fields of every table with a user field (the record itself only if the table has a relation to it), the group
  **“Roles of the app”** the roles. Summary and test count compute both for the chosen person. Fields used by `me()`
  cannot be removed, like the others.

**Save** below the tabs saves all tabs together; each tab only changes its own permissions. The chosen tab stays
open after saving and is part of the address (e.g. `…/edit?tab=data-rights`), so a link or reloading the page opens
it again. If an entry is invalid, the tab with the error opens; name and app are above the tabs.

Changed permissions apply immediately, also for users who are already signed in. Anyone who has lost a permission
gets "Forbidden" on the next click; the menu is up to date after reloading the page.

**Special roles:**

| Role | Meaning |
|---|---|
| `super-admin` | Has **all** permissions, also for future functions. Can neither be deleted nor renamed, and is never assigned automatically through SSO. |
| `benutzer` | Default role for new users, without admin permissions; sees the dashboard with the personal widgets. A profile (without an app); as long as it is set as the default role, it cannot be deleted. |

**View as role (check permissions):** Super admins choose **"View as role …"** in the user menu at the top right and
one or more roles – as a person has them (the default role is preselected, usually a functional role is added). The
choice has two blocks: **Profiles** and **Roles**, the latter with the app in brackets and sorted by app and name.
Afterwards they see SAFT exclusively with their permissions – menu, pages, data permissions, reports and widgets –
like another person with exactly these roles: their own reports do not count as their own. A yellow bar at the top names the role; **End** in the bar restores your own
permissions (signing out also ends the view). The database stays unchanged; start and end are recorded in the
activity log. Note: what the role is allowed to do is really saved during the view – with you as the causer.

**View as role and person:** If a role has conditions with `user()`, nobody is “the signed-in person” under *View as
role*, and such records are missing. Therefore a **person** can be chosen on the page as well: they count as the
signed-in person in the conditions, the permissions remain those of the chosen roles. The bar names both (“Viewing as
role “Teacher”, as Anna Muster”), the log as well. Jobs started during the view (export, documents, bulk edit) run in
the background with the same roles and the same person. If no person is chosen and a table's restriction depends on
`user()` or `me()` – directly, in `exists()` or via `master()` –, the hint “Restricted view” adds a yellow sentence: “Without a
chosen person, “signed-in person” is empty”. The empty list is then not an error; **End** in the bar and start the
view again with a person.

**App and copy** (B-107): each role belongs to an [app](#15-apps-business-applications); the form shows data
permissions, menu entries and plugin permissions only for that app (the general SAFT permissions always); the app is
required. If the role still has permissions
**outside** its app – on tables or plugins of other apps, e.g. after changing the app or from before apps existed, or on
deleted tables – they are listed in the last tab **“Permissions outside this app”**: tables as a matrix
grouped by app, with only the existing permissions (ticked), plugin permissions and deleted tables as a list. There they
can only be removed (untick, save), not added. If you change the app of a role, all permissions are kept until you
untick them there. Read permissions on **shared tables of other apps** (interfaces,
[chapter 15](#15-apps-business-applications)) are granted in the separate tab “Shared tables of other apps” – only
*View*, for opening the other table; everyone sees the shared fields in relations even without this permission.

**Profiles** (B-186, B-220): a profile is a role without an app. It applies in all apps and contains only app-wide
permissions (e.g. dashboard, widgets, help) and system permissions – for instance several profiles next to *benutzer*
for different groups of people. Table permissions, row permissions and menu entries are granted through the roles of
the apps. Profiles have their own list (*Users and access › Profiles*) with their own form without an app selection;
the *Roles* list shows only roles with an app. Only people with the “Roles” permissions through a profile (central
administration) see and edit profiles. Role and profile change only explicitly: **Copy as profile** (when editing a
role) creates a new profile with the app-wide permissions of the role – without table permissions, row permissions,
hidden menu entries and members; the role stays unchanged. **Convert into a role of an app** (when editing a profile)
makes the profile a role of the chosen app; the dialog names the system permissions that are removed. People keep the
role, but afterwards have its permissions only in this app. Old links to a profile under *Roles* (also the former
“System” entry of the role list) lead to the profile page. *super-admin* and *benutzer* are profiles; only
*super-admin* and the configured default role ([chapter 5](#5-authentication)) are protected, and any profile or role
can be chosen as the default role. The choices for the default role, the SSO mapping and the user form are grouped
into **Profiles** and **Roles**; roles carry the app in brackets, e.g. “lagerist (Lager)”.
**Copy** (in the list and when editing) creates a new role with a name and target app – with the same permissions (data permissions and row-level conditions only for tables of the target app) and hidden menu entries, without members; the copy of a profile stays a profile, e.g. as a copy of *benutzer*.

**Permissions end at the app** (B-187): permissions belong to three classes. **App permissions** – table designer,
table connector, menus, roles, reports, table links, documents, scheduled tasks, work, “Apps: view/manage/export/
update/back up”, table permissions and plugin permissions – take effect in a role with an app only for entries of
that app: a role of the app *Lager* with “Table designer: edit” changes only tables of *Lager*. Tables, menus, links,
tasks and work of other apps are missing from the lists, their address reports “Not found”, and the app selection
above the lists and in the forms offers only your own apps. The same permission in a **profile** applies in all apps
and to entries without an app (system menus, system tasks, work without an app) – that is central administration.
**System permissions** – users, identity providers, settings, database connections, plugins, “Apps: install” and
“AI assistant: App designer”, system and activity log, the widgets on sign-ins, users, recent changes and tasks – are granted
through a profile. **Personal permissions** (own widgets, help assistant) apply to the person. A role of a deactivated
app grants no app permissions. Connecting tables additionally requires “Database connections: view” through a profile.
On the update to 0.15, system permissions in roles with an app move into a new profile *<role>-system* with the same
members and SSO mappings; nothing changes for the people. With several apps, the remaining administration permissions
of a role then apply only in its app (note in the system log); whoever needs the previous reach creates a profile with
**Copy as profile**.

**Managing the roles of an app** (B-187 A2): the “Roles” permissions also end at the app. Whoever has them through a
role of the app *Lager* sees only roles of *Lager* in the list and creates, copies and deletes roles only there; profiles
(also the “Profiles” menu entry) and roles of other apps are missing, the app selection in the form offers only your own
apps; “Copy as profile” and “Convert into a role of an app” are for central administration only. You can grant app and personal permissions, permissions of plugins of the app,
table and row permissions on tables of the app and “View” on shared tables of other apps – also to your own role: the
boundary is the app, not the single permission. Whoever wants to protect data from the administration of an app does
not grant the “Roles” permissions. **System permissions** are not offered under “Permissions” for a role with an app,
not even to central administration. If you convert a profile with system permissions into a role, the dialog names the
system permissions that are removed (conversely, “Copy as profile” does not take over table permissions, row
permissions and hidden menu entries); if an older role still has system permissions, a yellow note names them and
saving removes them. Copying takes over only permissions that belong to the target app. *super-admin* stays
protected (unchangeable), as does the default role of new users: it cannot be deleted and can only be edited with the
“Roles” permissions through a profile, because every new account receives it.

**Members of a role** (B-187 A3): who may give people roles of the app is governed by a separate permission **“Roles:
assign”**, independent of “Roles: edit” – whoever assigns need not be able to change permissions, and vice versa;
opening roles additionally requires “Roles: view”. The **Members** tab below a role with an app shows its people with
name and e-mail. **Add person** searches all active people by name or e-mail, **Remove** takes the role away; removing
yourself shows a separate warning, because afterwards only central administration can undo it. Assigning and removing
are recorded in the person’s audit log together with who did it. With “Roles: assign” in a role of the app *Warehouse*
you only assign roles of *Warehouse* – never profiles, never *super-admin*, never roles of other apps; super-admin
accounts are changed only by a super admin. Whoever may view the role but not edit it opens it via **View** and
maintains the members there. If an identity provider with role sync assigns the role from groups, a yellow notice
says so: the person’s next sign-in brings the role back in line with the groups. Creating, locking and deleting
accounts, passwords, SSO links and SSO mappings stay with central administration; new people get the default role, and
you assign the app role afterwards. When updating to 0.15, every profile with “Users: edit” also receives “Roles:
assign”.

**People of the app:** the **People of the app** button above the role list shows who has which role of an app (name,
e-mail, roles of the app, active) – for app administrators instead of the user list, only for apps in which they have
“Roles: view”. Changes are made in the role’s “Members” tab.

## 3. Menus

**Administration → Application → Menus**

This is where the menu on the left is maintained. Every entry has a **type**:

| Type | Use |
|---|---|
| **Group** | Heading for child entries (e.g. "Data") |
| **Internal page** | A page of the application (e.g. Dashboard, Users) |
| **External URL** | A link to an outside address; opens in a new tab |
| **Data table** | A table of the table designer with its own column selection |
| **Data model** | Graphical overview of the data tables of this group and their relations (see below) |
| **Report** | A shared report (see [User guide 4.9](USER_GUIDE.md#49-reports)); appears only for people allowed to run it with their data permissions |

![Menu entry of type data table](images/en/08-menu-data-table.png)

**Menu entry of type "Data table"** (1):

- Choose the **data table**; only active tables of the table designer are offered.
- Choose the **further displayed columns** (2). **Required fields** are always shown and are therefore not
  offered.
- The necessary read permission is set automatically: the entry is only visible to users who may view the table.
- **Several entries** with different columns can be created for the same table.
- If you change the type later, the automatically set read permission is removed again.
- The entry can be hidden for individual roles without removing the read permission (Roles → Menu entries, see
  [chapter 2](#2-roles-and-permissions)).

**Own form of a view:** with the switch **Own form**, the form of this entry shows only the selected fields, some of
them **read-only**. This is a **view, not a permission**.

- **Fields in the form:** preset with the form fields of the table designer. **Required fields** are always in the
  form. A field created later only enters the form once you select it here.
- **Of these, read-only:** shown but locked (lock with the hint "Read-only in this view"). A required field that
  SAFT does not fill itself must be entered when creating a record and is fixed afterwards. Calculated fields and
  number sequences are read-only anyway and cannot be selected.
- **Also when saving:** SAFT rejects a change to a field not shown or read-only in this view ("Not editable in the
  view …"), even if it does not come through the form. What SAFT sets itself (defaults, copies, numbers, formulas,
  rules, plugins) stays allowed. **Copy** takes over only the editable fields, **undo** in the history only reverts
  them. A **rule button** is not restricted.
- **Who gets which view:** which entries a person sees is determined by the read permission and "hide menu entries"
  of their roles. A view only applies to people who see its entry – even if the address contains `?view=` of another
  view. If someone opens the table without a view (link from the bell, shortened address): if the person sees an
  entry without its own form, the full form; if they only see entries with their own form, their fields combined; if
  they see no entry, everything is read-only. **Super admins** and whoever manages the table in the table designer
  always get the full form.
- **Bulk edit and import in the view:** "Change …" only offers the fields the view shows as editable; a bulk edit
  that set another field cannot be undone there. The import template only contains the fields entered when creating;
  columns of other fields in a file are listed as "skipped" and stay empty. If everything is read-only in the view,
  both are missing. Detail tables below show their own form.

**Limits of a view:**

- **No protection against reading:** anyone allowed to read the table still sees all fields in exports, reports,
  document templates, history and the assistant.
- **Confidential data** (e.g. salary) therefore belongs in its own **1:1 detail table** with its own table
  permission: create a table "Salary" with a unique required link field to "Employees", give only HR `data.salary.*`
  and restrict further with row permissions if needed (the role's "Row permissions" tab, [chapter 2](#2-roles-and-permissions)). The other roles do not see the
  table at all.

**Menu entry of type "Data model":** The page shows the data tables of the group the entry is in – including all
subgroups – as a diagram with their relations. If the entry is on the top level, all data tables of its app appear (without an app: all). The page is
generic: the same type can be placed in several groups, and when an entry is moved it automatically shows the new
group. The following applies:

- Shown are tables with a menu entry of type "Data table" in the group, and only those the user may see (read
  permission, not hidden for their roles, active). Tables without a menu entry are missing.
- If a user sees **no table at all** in the group, the "Data model" entry does not appear in their menu. If the group
  would then be empty, it is hidden as well.
- Related tables **outside the group** appear as border nodes with a dashed frame, with their name only. Relations
  to tables without read permission are left out completely.
- **Lines:** solid if the relation is set up as a detail table in the table designer, otherwise dashed. The ends
  show the cardinality: many records refer to exactly one (required field) or to no or one master record.
- **"Show fields"** switches without reloading between the overview with table names and the view with all active
  fields (type, technical name, PK/FK/UK, label, `*` = required field). The browser remembers the choice.
- Linked tables from the table connector have an orange frame and name their connection.
- **Zoom and full screen:** The buttons at the top right of the diagram zoom out and in; a click on the percentage
  restores 100 %, “Fit to view” shows the whole diagram. Ctrl + mouse wheel over the diagram zooms around the mouse
  pointer, dragging with the mouse moves it. “Full screen” lays diagram and legend over the whole screen (exit with the
  cross or Esc). The browser remembers the zoom level for each view.
- Like every entry, this one can be restricted by a **permission**. The diagram follows the colour scheme
  (light/dark); wide diagrams can be scrolled sideways.

**Label per language:** The label has one tab per active language (e.g. **Deutsch**, **English**, **Français**,
**Italiano**); it is required in the default language. If a field stays empty, the label of the default language
appears in that language; a grey placeholder in the empty field points this out (“Leave empty to use Deutsch.”).
Entries that the table designer creates for a table take over its display name in all languages and follow it
whenever it changes.

**System menus:** The entries supplied with the application (dashboard, documentation, reports, the administration
with its submenus and pages, and per app the group “Data”, the “Data model” and the subgroup “Reports”) carry a
**key** (e.g. `admin.access.users`); SAFT supplies their texts in every language, including languages added later. In
the form these fields are therefore empty, the supplied text appears as a grey placeholder (“Users (supplied)”), and
the key is shown below the field. A **label of your own** replaces the supplied text only in the language you enter
it in; the other languages keep showing the supplied text. Clear the field and the supplied text applies again. The
search of the menu administration and the global search find system menus even without a label of their own, in every
active language. The key cannot be changed; re-running the basic setup (`php artisan db:seed --class=MenuSeeder`)
resets own labels of system menus. When an app is exported, key and texts travel with it; an older installation shows
the texts, a current one recognises the group by its key and keeps only labels that differ from the supplied text.
An **update** also adds the key to a group that is already installed (line “system menu – → Reports”); only then does
the command *Create menu entry* without a group find the “Reports” submenu.

**Icons:** The button on the right of the **Icon** field opens a dialog with all available icons, sorted by style on
the tabs **Outline**, **Solid**, **Mini** and **Micro**. The search field filters immediately (e.g. "user"), the
number on each tab shows the matches per style; a click takes the name into the field. The current icon is
highlighted and appears as a preview on the left of the field. You can also type the name, e.g. `heroicon-o-users`;
the form only accepts known icons. The same dialog is available for the table icon in the table designer. An entry
with child entries that has no valid icon gets a folder icon.

**Further rules:** A menu has at most three levels: group (heading), entry and sub-entry. An entry with sub-entries is
a **submenu** and appears with an arrow **›**; a click opens its first page and expands it. This is how the
administration is structured (*Users and access*, *Database*, *Application*, *Operations*) and the warehouse demo
(*Warehouse operations*, *Master data*, *Reports*); entries can be sorted by drag and drop. When an entry is deleted,
its child entries are deleted as well.

> The **details** (master-detail) are not set in the menu but in the table designer.

**App:** top-level entries and groups belong to an [app](#15-apps-business-applications) or – without one – to the
system; entries inside a group take its app. For data entries the form only offers tables of that app.

## 4. Table designer

**Administration → Database → Table designer**

This is where you create your own tables, without programming.

![Table designer](images/en/09-table-designer.png)

**Multilingual:** The display name and description of a table, the label of every field and the display of
selection values have one tab per language (Deutsch, English, Français, Italiano); display name and description are
listed one below the other under the same tabs. This also applies to all other translatable texts of the
administration (menu entries, apps, table links, rule messages, table connector). German is required for the display
name and the label; the other languages are optional, and without them the German text appears – the grey placeholder
in the empty field is a reminder. The technical name and the stored selection
values apply to all languages.

**Creating a table:**

1. **New table** → enter the display name. The technical name is suggested
   (e.g. "Größe in m²" → `groesse_in_m2`) and **cannot be changed later**. Technical names are unique across all
   tables – own, imported and connected. If the name is taken, SAFT says so as soon as you leave the field and names
   the table, e.g. "The name “personen” is already taken: connected table “Personen” (connection Forschung)." If
   another table has the same **label**, only a note appears – allowed, but hard to tell apart in menus and
   selection lists. The same applies to import and the table connector.
2. Optionally create **start fields** and choose the menu group under **"Menu entry under"**. "Data" is preselected;
   all groups are offered, subgroups indented with their path (e.g. "Data › Research"). "No menu entry" creates
   none.
3. Save; the table can be used immediately. Its **data permissions** (View/Create/Edit/Delete) are created
   automatically in role management.

**Allow export:** This switch in the master data of the table allows export (see [User guide 4.7](USER_GUIDE.md#47-exporting-data)). It is
initially off. Even super admins only see "Export" once it is on; everyone else also needs the **Export**
permission in their role. Whoever may export also sees the checkboxes for selecting in the list and **“Export
selection”** for the selected records, even without the **Edit** permission.

**Allow import:** This switch allows data import – new records from an Excel or CSV file, e.g. from a downloaded
template (see [User guide 4.8](USER_GUIDE.md#48-importing-data)). It is initially off. Then "Import" appears in the
list for roles with the permissions **Create** and **Import**. The import never changes existing records; it checks as
when entering data by hand, and it is all or nothing – even on cancel or error in the middle of importing, created
records are removed again. The import runs as a [job](#jobs) in two phases (check, import); the wizard checks up to
2,000 rows in the dialog already (`APP_DATA_IMPORT_CHECK_ROWS`). At most 100,000 rows per file
(`APP_DATA_IMPORT_MAX_RECORD_ROWS`, `0` = no limit). Linked tables of the table connector cannot be imported into.

**Allow bulk edit:** This switch allows bulk edits – changing several selected records at once (see
[User guide 4.11](USER_GUIDE.md#411-changing-several-records-bulk-edit)). It is **on** by default; “Change …” appears
for roles with the **Edit** permission. Switch it off for tables whose records should only be changed one at a time
(e.g. sent invoices). A bulk edit checks every record like editing by hand, including validation rules and plugins, and
it is all or nothing. It runs as a [job](#jobs), at most 5,000 records per bulk edit (`APP_DATA_BULK_MAX`, `0` = no
limit); the history shows “(bulk edit)”. Besides *set* and *clear* there are *calculate* (number, date), *replace* (text)
and *formula* (number, yes/no, in the formula language of computed fields; a division by 0 is an error there). Number
sequences, computed fields and files cannot be changed; unique fields cannot be set but can be cleared, replaced or
calculated (the check reports duplicate results). Linked tables have no bulk edit. **Undo:** Every bulk edit, including bulk delete and restore, appears under “Recent bulk edits” in the data view and can be undone; the old values come from the activity log. People with the *Edit* (or *Delete*) permission undo their own bulk edits, other people's only if they may also view the **activity log** (`activity_log.view`; the super admin always). The task **Trim activity log** also removes older bulk edits from the list together with the entries; after that no undo is possible. If the activity log is switched off (`ACTIVITYLOG_ENABLED=false`), there is nothing to undo.

**Personal data:** Switch it on when the records of the table describe people (students, members, customers,
employees: names, addresses, e-mail, date of birth). It affects the AI assistants: for a personal-data table the AI
model sees small counts only as “fewer than …” and neither total and average nor smallest or largest values of its fields, also when only the
condition of a question reads the table (see [Assistant · Data](#assistant--data)). A new table with a field of type
**User** has it switched on; when you add the first such field to an existing table, SAFT switches it on with a notice.
You can switch it off at any time. For connected tables the same switch is in the form of the connection.

**Editing fields** (area *Fields*, (2)): for every field you set:

| Setting | Meaning |
|---|---|
| Label / column name | Display name and technical name. **Renaming keeps the data.** |
| Description | Optional, per language, at most 500 characters: what the field means in the business when the label alone does not say it (e.g. "Date of payment, not of the receipt", the unit, the meaning of a status). It is shown in the form as help text below the field and goes to the AI assistants (help, tables, reports, app designer), to the developer context and into the app definition. Without records it is the only source from which an assistant maps a business term to the right field. |
| Type | see [User guide, Appendix A](USER_GUIDE.md#appendix-a--field-types) |
| Type settings | Length (text, URL), link text (URL, see below), digits (decimal), values (selection list), related table, display fields and separator (relation), file kinds, maximum size and number (file, see below) |
| Validation | Minimum/maximum length, minimum/maximum, email, URL; **Further checks** from plugins, e.g. AHV number or IBAN (only shown when a plugin offers validation rules for the field type; they apply when entering data, when importing and through the interface, empty values are not checked). If the plugin is later missing or resting, the check is skipped and shown as “not available” on the field |
| Required | must be filled in; always shown in lists |
| Unique | may only occur once (deleted records do not count) |
| Default when creating (integer) | **Suggest next number:** in the "New record" dialog the highest existing value + 1 is filled in and can be changed; if the field stays empty, SAFT sets the value when saving. With **Count per** (a relation, e.g. *Order*) it counts per master record: below an order with two lines, 3 is suggested; in the list the suggestion appears as soon as the order is chosen. Deleted records do not count. |
| Default when creating (date, date and time) | **Prefill with today's date** or **Prefill with the current date and time:** in the "New record" dialog the field shows the current date (or date and time to the minute) when it opens and stays editable. When editing, importing and through the API SAFT sets nothing. Not together with "Copy from". |
| Default when creating (user) | **Prefill with the creating user:** in the "New record" dialog the signed-in user is filled in and can be changed. If the field is left empty, SAFT fills it in on save – also when copying, through plugins and the API; without a signed-in person (e.g. demo data) it stays empty. When editing, SAFT sets nothing. Not together with "Copy from"; a user field can only copy from another user field (e.g. *advisor* from **Customer → Advisor**). |
| Copy from | Take the value from the master record, e.g. *unit price* from **Item → Price**: as soon as an item is chosen in the form (or immediately below an item as detail table), its price is filled in and can be changed. When the item changes, the value follows as long as it was not changed by hand; fields saved empty are filled by SAFT. A copy: later changes to the item do not change existing lines. Only fitting fields are offered (number ← number, date ← date, text ← text/selection, yes/no ← yes/no). A source field cannot be deleted while a field copies from it; renaming is carried over. |
| Searchable | is included in the search |
| Create index | speeds up sorting and filtering in large tables |
| Show in table / Show in form | Default for lists and forms |

**Web addresses (type URL):** The field only accepts complete addresses with `https://` or `http://` (500 characters by
default) and shows them in lists, details, preview and reports as a link that opens in a new tab. With **Link text** a
fixed text replaces the address, entered per language, e.g. "Open folder"; search, filters and export always use the
address. Paths to drives and servers (`file://`, `\\server`, `C:\`), which a browser does not open, other kinds of
addresses, spaces and addresses with a user name or password are rejected. The same check applies to imports, bulk edit
and plugins. If the database contains another value all the same, it is shown as text, never as a link. The **URL**
check of a text field only checks the format and shows no link; change such a field to the type *URL* for that.

**Display fields of a relation:** Instead of the stored number, a relation shows fields of the related record – one
or several, in the chosen order and joined with a **separator** (space, comma, dash, dot or slash), e.g. first and
last name to "Anna Keller" or name and city to "ETH Zürich, Zürich". Empty fields are skipped. This applies in lists,
details, preview, filters, export and in the selection list when editing; there, typing searches all display fields.
Sorting uses the first display field. If you rename a display field, the relation follows; as long as a field serves
as display field anywhere, it cannot be deleted permanently.

**Copying child records along:** With the switch **"Copy along when the parent record is copied"** on a relation
field you define which records belong to the parent, e.g. on `order_lines.order_id`: whoever copies an order can copy its
lines along – in the copy dialog as a preselected tick "Copy along" that can be removed. If the lines have such children
themselves, they come along too. The link then points to the copy, other links stay; files are copied, unique fields
emptied, computed fields recalculated. Relations to the same table (hierarchy) and to tables of other apps do not have
the switch. If a field of a table copied along is unique and required, the copy stops with a message; more than 1000
records per copy are not possible (`APP_DATA_COPY_MAX_RECORDS`).

**File fields:** A field of type **File** takes attachments. Settings:

- **Allowed files:** images (JPEG, PNG, GIF, WebP), PDF, Office documents (Word, Excel, PowerPoint, OpenDocument),
  text and CSV, or **Any files**. The actual content is checked, not just the extension. Ticking a specific kind removes
  "Any files" and vice versa. SVG images are not supported (they can contain scripts).
- **Maximum size per file** in MB (default 10, at most 200). If the server's (PHP) limit is lower, the field shows a
  note; the smaller value applies.
- **Number of files** (default 1, at most 50).

The files are not stored in the database but in the server's file storage (or in S3, see
[System administration](SYSADMIN_GUIDE.md#1-operations)); the record only stores their ID and name. Replaced or
removed files are deleted on saving, as well as when a record is deleted permanently or the field or table is deleted.
Deleted records in the trash keep their files (visible only with delete permission). File fields are not unique, not
sortable and have no index; they are not available in the data import, in reports or as a source for "Copy from".
The export contains the file names; the history shows which files were added or removed.

**User fields:** A field of type **User** assigns a record to a person, e.g. *Responsible* in orders or *User* in a *Teachers* table. Unlike **Created by** it does not say who wrote the record but whom it belongs to; it is the basis for row-level permissions later on. The choice offers the active users with a role in the table's app and the signed-in person; a different value already saved (other app, inactive, deleted) stays visible with its name. If the app has no roles, the choice is empty apart from yourself. SAFT stores the user ID with an index; if a user is deleted, the ID remains and appears as "deleted user (#5)" – also for *Created by* and *Changed by*. User fields are never unique and not sortable, "Searchable" searches by name; the type cannot be changed. The export contains the name, the data import matches by e-mail or unique name (only people with a role in the app), reports treat them like *Created by*, and in documents `{{field}}` gives the name, `{{field.email}}` the e-mail. Through plugins and the interface a changed value must be an existing user; the role in the app is not required there. They are not yet available in formulas and rules; this follows in a later version.

**Rules** (figure below, 1): Checks across fields when saving a record, e.g. "Delivery date ≥ Order date" or "Quantity > 0".
For every rule you choose the **field**, the **comparison** and whether it is compared with **another field** or a
**fixed value**:

![Rules](images/en/18-table-rules.png)

- Numbers and dates allow all comparisons (=, ≠, <, ≤, >, ≥) – a number only with a number, a date only with a date.
  Text, selection lists and yes/no can only be checked for equality (= and ≠). Relations and long text cannot be
  used.
- **Only check if both sides are filled** (default): an empty field is not checked. If switched off, an empty field
  counts as a violation.
- **Own message** (optional, per language). Otherwise the standard text appears at the field, e.g. "must not be
  before “Order date”".
- The rule applies in every form of the table (list, detail tables, details → edit). Existing records stay
  unchanged; if some already violate a new rule, a note shows how many – they are checked the next time they are
  edited.
- Renaming a field updates its rules. A field used in a rule cannot be deleted, and its type can only be changed to
  a type that still fits the rule.

**App and prefix:** when creating a table you choose its [app](#15-apps-business-applications) (required if there
are several apps). If the app has a prefix, it is put in front of the suggested technical name; changing the app
replaces it. Relations are possible to tables of the same app and to shared tables of other apps
([interfaces](#15-apps-business-applications)).

### Computed fields

A field of type **Computed** is not entered but calculated when saving from other fields of the same record or from
its child records, e.g. *amount* from quantity and unit price, or *total* as the sum of the amounts of all lines of an
order. The value is stored and can therefore be sorted, filtered, exported and used in
rules.

- **Result:** integer or decimal (with digits and decimal places; the result is rounded to it), **date** or **date and
  time**. When the formula results in a date, the form sets the result type to *Date* by itself; if you then choose an
  unsuitable one, the message below the formula names the right one. A field with a date result behaves like a date
  field in lists, filters, exports and reports. When the result type changes between number and date, SAFT recalculates
  all values.
- **Formula:** number fields of the table (by column name), numbers, `+ - * /` and brackets as well as the functions
  `round(x, digits)`, `min(a, b, …)`, `max(a, b, …)`, `abs(x)` and `coalesce(a, fallback)`. Example:
  `round(quantity * unit_price, 2)`. `round` rounds commercially, `roundup(x, digits)` up (away from 0) and
  `rounddown(x, digits)` down (towards 0): `roundup(-2.341, 2)` = −2.35, `rounddown(-2.349, 2)` = −2.34. To a multiple:
  `roundup(amount / 0.05) * 0.05`. The function names are the same in all languages. Plugins can bring further
  functions, e.g. `rappen(amount)` (rounding to 5 centimes); they are listed in the formula editor under **Functions from
  plugins**, and the description appears when pointing at the block. They are not available in report expressions.
  If the plugin is later missing, the result stays empty.
- **Fields of the master record:** Through a relation a formula reads fields of the linked record with
  `relation.field`; before the dot comes the column name of the relation field, not the name of the table. Examples: in
  the course fee = `kursart.tarif_semester`, in the order line `round(artikel_id.preis * menge, 2)`. Unlike “Copy from”
  the value is not a copy: when a field of the master record that a formula reads changes, SAFT recalculates the records
  pointing to it – up to 500 immediately (with an entry in the activity log), more in the background as the work
  **Recompute computed fields**. If the relation is empty, the value is empty (`coalesce(kursart.tarif_semester, 0)`).
  There is only one level: for the customer's country in the order line, add a computed field *customer country* =
  `kunde.land` to the order and read `auftrag.kundenland` in the line; the update continues along this chain. Not
  possible are fields of connected tables, fields another app does not share and – with a relation to the same table –
  computed fields. Circular references across tables (e.g. in the course `x = kursart.y` and in the course type
  `y = sum(kurse.x)`) are rejected (“Circular reference across tables: …”). In the formula editor each relation has its own
  group “From the master record via …”. If the relation or the field is renamed, the formula changes along; deleting
  them and another target of the relation are blocked. The formula of a bulk edit
  reads the same way, there with the person's row access (see the user guide); in reports you pick the field via the
  relation (e.g. “Course type › Rate per semester”). The condition of a number sequence does not support the notation.
- **Over child records** (tables pointing to this table with a relation): `sum(table.field)`, `avg(table.field)`,
  `min(table.field)`, `max(table.field)` and `count(table)`, e.g. total = `sum(bestellpositionen.betrag)`, VAT =
  `round(gesamtpreis * 0.081, 2)`. Deleted child records do not count; without child records sum and count are 0. If a
  child table points to this table with several relations, name the one you want as second value:
  `sum(bestellpositionen.betrag, bestellung_id)`.
- **Expression per child record:** Instead of a field, `sum`, `avg`, `min` and `max` may also contain a calculation with
  fields of the child table; it is calculated for every child record and then summarised, e.g.
  `sum(bestellpositionen.einzelpreis * bestellpositionen.menge)` or
  `sum(round(bestellpositionen.menge * bestellpositionen.einzelpreis * 0.95, 2))`. The expression only contains fields of
  this one child table (no fields of the master record, no nested summaries). If the result for a child record is
  empty, it does not count – use `coalesce(…, 0)` to control this.
- **Conditions:** `if(condition, then, else)` calculates one value or the other depending on the condition; without
  `else` the result is empty if the condition is not fulfilled. Conditions compare with `=`, `<>`, `<`, `<=`, `>`, `>=`
  and can be combined with `and` and `or`. In comparisons text, select, date and yes/no fields are allowed too; text is
  written in single quotes (a quote inside the text is doubled). Select fields compare the stored value, not the
  translated label; a date is written `'2026-12-31'`. Yes/no fields count as 1 or 0, so they also work directly as a condition: `if(paid, amount, 0)`. Examples: signed amount = `if(type = 'Expense', -amount, amount)`,
  customs costs of a receipt = `sum(if(lines.kind = 'Customs', lines.amount, 0))`, number of lines above 10 pieces =
  `sum(lines.quantity > 10)` (a comparison gives 1 or 0). If one side of a comparison is empty, it is not fulfilled –
  also with `<>`. **Fuzzy text comparisons:** `contains(field, 'part')`, `startswith(field, 'start')` and
  `endswith(field, 'end')` check, ignoring case, whether the text contains the part or starts or ends with it, and also
  give 1 or 0, e.g. `sum(contains(lines.description, 'guitar'))`. Values in functions may also be separated by `;`; SAFT writes them with a comma. The expressions of
  reports do not (yet) have `if()`.
- **Dates:** `days_between(a, b)` counts the calendar days from a to b (negative if b is earlier, 0 on the same day);
  with date and time only the date counts, daylight saving time plays no role. a and b are date or date-and-time
  fields or a fixed date `'2026-12-31'`, e.g. duration = `days_between(start, end) + 1` or days deployed =
  `sum(days_between(assignments.from, assignments.to) + 1)`. If a date is empty, the result is empty.
  **`add_days(date, n)`** adds n days (n may be negative, fractions are rounded, a time of day is kept), e.g. due on =
  `add_days(invoice_date, 30)` with result *Date*; `start + 5` is an error that points to `add_days`.
  **`min(table.date)`** and **`max(table.date)`** give the first and last date of the child records, e.g. first lesson =
  `min(lessons.date)` or course length in days = `days_between(min(lessons.date), max(lessons.date)) + 1`. `min`, `max`
  and `coalesce` take only numbers or only dates, e.g. `coalesce(end, '2099-12-31')`. **`today()`** and **`now()`** (date
  and time now) are not available in computed fields or in the condition of a number sequence: the value is kept when saving and would be wrong from the next day. For “overdue” or “due in 14
  days” use a calculated column of a report ([user guide 4.9](USER_GUIDE.md#49-reports)) or, once, a bulk edit.
- **Formula editor:** The formula sits compactly in the form; **Editor** above the field opens a dialog with room.
  On the left are the building blocks with a search: the fields of the table (e.g. "Quantity (quantity)" with data
  type), one group per link "From the master record via …" and per child table `count(table)` with its fields
  (`table.field`) – these groups start collapsed –, below them, open, **Operators and comparisons** and **Functions**,
  and at the very bottom the **Functions from plugins**. A click inserts the block at the cursor. Number fields are for
  calculating, text, select, date and yes/no fields for comparisons. When the mouse points at a block, the
  **Explanation** box on the right shows its syntax with an example or its data type (for select fields the stored
  values). On the right is the formula, below it the running check with the result type and, collapsed, "Help on
  formulas" sentence by sentence. Only functions allowed here are offered (not `today()` and `now()`, for example).
  The same editor is used for "Assign when", row permissions and reports, each with the building blocks of that place.
  **Apply** puts the formula into the form; the result type adapts. Result, digits and decimal places are in one row at
  the top. When creating a new table only the fields further up in the form are listed.
- **AI help in the formula editor:** With the permission *AI assistant: Formulas*, the line “Describe what the
  formula should do” with **Suggest** appears above the formula, and **Explain formula** below it; it applies in every
  formula editor (computed field, “assign when”, row restrictions, reports, bulk edit, runs, rules). Details in
  [AI functions](#13-ai-functions).
- **Check:** While you type, SAFT reports errors with their position (e.g. "Character 9: Unknown field “price”") or
  confirms what the result depends on. Circular references are rejected; the message names the formulas of the
  fields involved, e.g. "Circular reference: mwst → einkaufspreis → mwst. The formulas: mwst = …; einkaufspreis = …".
- **Empty values:** If a field used is empty, the result is empty – except with `coalesce(field, 0)`. Division by 0 also
  gives an empty result. Calculations are exact (no rounding errors with amounts of money).
- **When it is calculated:** when a computed field is added, for all existing records; when a record is created (also
  by import) or changed (the new values appear in the activity log); when a
  child record is created, changed, deleted or restored for its master record – when the order changes for the old
  and the new one – and further up (e.g. a customer's turnover as the sum of their orders); for all records of the table
  and the ones above after a formula has been changed; and with `php artisan computed:recompute` if data was changed
  outside SAFT.
- In the form a computed field is only shown ("calculated when saving"). Rules that check a computed field therefore
  take effect the next time the record is edited.
- If a field used is renamed (also in a child table), the formula changes along; deleting it and changing it to a
  non-number type are blocked while a formula uses it. A child table that is summed cannot be deleted.
- The demo data contains *amount* (order lines) as well as *total* and *VAT 8.1 %* (orders).

**Details (master-detail)** (1): Here you choose which related tables appear below a selected record (see
[User guide 4.3](USER_GUIDE.md#43-related-tables-the-master-detail-view)). All relation fields of other tables that point to this table are
offered. If there are several relations from the same table (e.g. "Customer" and "Invoice to"), they can be chosen
individually.

**Further buttons:** *Open data* (to the data view), *Create menu entry* and *Enable pattern*. The second asks for the
group and also creates a further entry if the table should appear in a second place in the menu; the third turns a
supplied pattern into a workflow for this table (see [Supplied patterns](#supplied-patterns)).

**What is possible – and what is not:**

| Change | Rule |
|---|---|
| Rename a field | at any time, data is kept; SAFT updates rules, runs and processes (see [Used in](#used-in)) |
| Change the type | at any time if lossless (e.g. integer → decimal, text → multi-line text, date → date and time); multi-line → single-line text if all values fit the length; otherwise only if the column is empty |
| Change the type to or from number sequence | from text, multi-line text, integer and choice also with values, if they are unique; back to text always; otherwise only if no record has a value in the field (including the recycle bin); see [Number sequences](#number-sequences) |
| Change the type to URL | from text, if all values are complete web addresses and fit the length; otherwise the message gives the number and the first records affected. Only records that are not deleted are checked. Back to text always, if the length is sufficient |
| Change the type to or from user | never, not even with an empty column; create a new field instead |
| Text length | increase at any time, reduce only if all existing values fit the new length (otherwise the message says how many are too long) |
| Switch on "Unique" | only if the existing data contains no duplicates |
| Remove a value from a selection list | at any time; if the value is in use, a warning shows the number of records. They keep their value, but a valid one must be chosen when they are next edited. |
| Delete a field | first **deactivate**, then "Delete permanently" by entering the column name |
| Delete a table | first **deactivate**, then "Delete permanently" by entering the table name; not possible while other tables refer to it |
| Relation | only to other tables of the table designer, never to system tables |

> **Deactivate instead of delete:** A deactivated field or table is invisible to users, but the data is kept in
> full. You bring a field back with "Activate" without confirmation. Deleting permanently cannot be undone.
>
> **Field list:** the actions are icons with a tooltip in the row – edit, **history** (clock: who changed what on the
> field when), show/hide and delete. The eye shows the state: open for an active field, crossed out for a deactivated
> one. If a plugin needs the field or another app uses it through the interface, the icon is locked (pale); the
> tooltip names the reason. Like here, all lists of the administration show their row actions as icons with a tooltip;
> **View** is the magnifying glass.

Under **Physical table** you see the storage location, the number of records and any mismatch between the settings
and the database.

### Number sequences

A field of type **Number sequence** gets its number from SAFT, e.g. invoice, order or contract numbers such as
`R-2026-0042`. The number is assigned when a record is created, never occurs twice (even when several people create
records at the same time), is not reused after deletion and cannot be changed afterwards – neither in the form nor via
import, plugins or interfaces.

- **Pattern:** fixed text (letters, digits, spaces and `- / . _`) and placeholders: `{YYYY}` or `{YY}` for the year,
  `{MM}` for the month and exactly one running number, `{0000}` with as many digits as zeros or `{#}` without leading
  zeros. **Insert placeholder** appends one. If the running number outgrows its digits, it is not cut off
  (`R-2026-10000`). At most 50 characters.
- **Restart:** never, yearly or monthly. Yearly needs a year in the pattern, monthly year and month – otherwise numbers
  would repeat.
- **Financial year starts in** (yearly only): e.g. July; March 2027 then still belongs to financial year 2026, and
  `{YYYY}` shows 2026.
- **Reference date:** determines year and month in the number and the restart. Empty means the creation date; active
  required date fields can be chosen, e.g. the invoice date. Such a field then stays a required date field; renaming
  is followed.
- **Start value:** first number per period (default 1), e.g. 1000.
- Below the settings the **next number** is shown, or why the pattern is invalid.

A number sequence is always unique and never required. Before the first save the form shows "assigned when saving".
A cancelled save leaves no gap; a permanently deleted record does (it can be traced in the change log). A **copy**
gets a new number (with "Assign when" only once the condition is true for the copy). On **import** missing numbers are assigned; numbers brought along (e.g. from a legacy system) are
kept if unique, and if they match the pattern SAFT continues after them. The [app definition](#15-apps-business-applications)
contains the settings, not the counters: a new installation starts at the start value; a changed pattern on update is
considered risky. "Reset app data" also resets the counters. If you change the pattern, restart or fiscal year, SAFT raises the
counter of each period at least to the highest existing number that matches the new pattern; the preview already takes
this into account before saving.

#### Assigning only when a condition holds

**Assign when** takes a condition in the formula language, e.g. `status <> 'draft'` or `final` (a yes/no field). The
field then stays empty on creation, and SAFT assigns the number on the **first save on which the condition is true** –
also when editing an existing record. After that the number is fixed, even if the condition is no longer true later.
This way drafts get no number, and discarded drafts leave no gaps. Empty means: assign on creation.

- **Formula editor and checking** as for a computed field: **Editor** above the field offers the fields (for choice
  fields the stored values appear in the explanation), operators and functions as building blocks; errors appear while
  typing, otherwise "Condition OK – depends on: …". **Help on the condition** in the editor sums up the rules.
- The condition only reads fields of the same record, **no computed fields** and **no sums** over other tables: it is
  checked before the formulas. It already sees values a plugin sets when saving.
- The **reference date** is the time of assignment or the chosen date field at that moment.
- Until then the form shows "assigned when …" with the condition.
- **Number now** only assigns numbers where the condition is true; the others stay empty and are counted in the result.
- On **import**, numbers brought along are kept without checking the condition; missing ones are only assigned where it
  is true. A **copy** checks the condition with its own values – a copied status *Sent* therefore means a number right
  away.
- Fields used by the condition stay active and cannot be changed into a file field; renaming is followed.

#### A counter per group

If, for example, income and expenses or invoices and credit notes should each get their own numbers (`V-2026-001`,
`E-2026-001`), choose a select field of the table under **Group**, e.g. the document type. Each choice then counts on
its own, and the pattern contains the placeholder `{GROUP}`, e.g. `{GROUP}-{YYYY}-{000}`.

- **Codes for {GROUP}:** The table below lists for each choice the code that goes into the number, e.g. `V` for
  *Income*. When you choose the group it is prefilled with the stored value of the choice. 1 to 10 characters from
  letters, digits and `- / . _` are allowed; values with accents or spaces stay empty and need a code. Choices with the
  same code share a counter.
- **Pattern:** With a group, `{GROUP}` must appear exactly once in the pattern; without a group it must not appear –
  otherwise numbers would repeat. The **next number** is shown per code, e.g. "V-2026-003 (Income) · E-2026-004
  (Expense)".
- **Available** are active, required select fields. The field then stays one: it cannot be deactivated, changed to
  another type or made optional; renaming is followed.
- **New choices** in the group field get their value as code. If the value cannot be one (e.g. *Rückerstattung*), first
  enter a code for it in the number sequence. **Removed choices** keep their code so that old numbers are recognised.
- **Group at the time of assignment:** If a record's document type changes later, its number stays. With "Assign when"
  the group counts at the save that assigns the number.
- **Changing a code:** Existing numbers stay; new ones count under the new code and continue after existing numbers
  with that code. When updating an app this is risky.
- **Import, conversion and Number now** recognise the group from the number: an imported `E-2026-012` raises the
  counter of `E` for 2026.

#### Converting existing fields

A field of type text, multi-line text, integer or choice can be changed to "Number sequence" even when it has values,
e.g. an invoice number that was entered by hand so far. When editing the field, choose the type **Number sequence** and
the pattern. Below the next number, SAFT shows what happens to the existing values:

- how many values there are and how many match the pattern,
- the highest running number per period: new numbers continue from it,
- the first values that do not match: they stay unchanged, e.g. an old number with three digits for a pattern with
  four. Adjust the digits in the pattern if the old numbers should belong to it,
- how many records have no value.

The existing values must be unique (records in the recycle bin do not count); otherwise the pattern names the
duplicates and saving is not possible. Integers are padded according to the pattern if it consists only of the running
number (`42` becomes `0042` with `{0000}`); otherwise they stay as they are. Values longer than 60 characters prevent
the change.

Records without a value keep it empty until you switch on **Number empty values now** or later choose **Number now**
(# icon) in the field list. SAFT then assigns the numbers in the order of the reference date, then the creation date;
without a reference date, the record's creation date also determines year and month. Records in the recycle bin and
records without a reference date stay empty. With many records, this continues in the background as a job (see
[Jobs](#jobs)). Each assignment appears in the record's change log, with a common identifier for the whole run.

Back to text (single or multi-line) is always possible: the numbers stay as text, the counters are dropped. For item
numbers that should stay editable, **Suggest next number** for integers remains available.

#### Viewing and setting the counter

When editing a number sequence, the **counters** per period appear below the next number: the last assigned running
number and the highest existing one. With **Set counter** you enter the last assigned number for a period (e.g.
`2027`, monthly `2027-01`, without restart `-`); the next one is one higher.

- **Raising** is always possible, e.g. "invoices 2027 start at 1000": counter 999.
- **Lowering** is only possible if no existing number of the period is higher (including the recycle bin), and only
  with confirmation.

With a [group](#a-counter-per-group) the counters appear per code and period (e.g. `E · 2026`), and **Set
counter** also asks for the group.

Each change appears in the field's history (clock icon in the field list).

#### Migrating numbers

When moving from another system there are three ways:

| Old numbers | Way | Result |
|---|---|---|
| match the pattern | import directly into the number sequence field | numbers stay, SAFT continues after the highest |
| have a different format | also import directly | old numbers stay, new ones follow the pattern; usually right for documents already sent, since the number on paper must be the one in SAFT |
| are unusable or not unique | old number as a reference in a separate text field, leave the number sequence field empty | new numbers for all records – risky for documents already sent |

With the third way the import assigns the numbers immediately in the order of the file. If the order should follow the
date, sort the file by date beforehand, or import into a text field and convert it to "Number sequence" afterwards with
**Number empty values now** (see [Converting existing fields](#converting-existing-fields)).

### Used in

The tab **Used in** (next to *Fields* and *Activity log*) shows where the table appears; the number on the tab gives
the count. It is for information only, e.g. before renaming or deleting:

| Area | What appears |
|---|---|
| Plugin | plugins that require the table, check changes to it or show buttons in its data view |
| Report | reports with the table as base table or through a relation |
| Link (report) | links between reports with the table as source or target |
| Menu | menu entries opening the data view (with the path in the menu) |
| Rule, run, process | rules, runs and processes of the app naming the table or its fields, with kind, version (current, newer draft, older with open instances), “personal” or “inactive” and the fields used; also open processes of the assistant |
| Relation | fields of other tables referring to this table |
| Formula | computed fields of other tables summarising over this table, e.g. `sum(orders.amount)` |
| Copy | fields of other tables copying a value from this table |
| Role | roles with data permissions on the table, with the permissions |
| Scheduled task | "Refresh snapshot" tasks for the table |

The name is a link if you may open its page; the filter **Area** narrows the list.

**Rules, runs and processes** name fields by their name. If you rename a field, SAFT writes the new name into their
definitions: in the current version, in a newer draft, in older versions with open instances and in open processes of
the assistant. No new version is created, the approval stays valid, and waiting instances continue with the new name;
the change appears in the activity log of the version. Fields of the same name in other tables and parameters with
the same name stay untouched. SAFT rewrites formulas in the process; the notation may change, the content does not.
If a definition would break, it stays unchanged and, as with other changes to the data model, loses its approval
([chapter 17](#17-runs-automation)).

### Delete a table or field permanently

Deleting permanently removes the column or table **including its data** from the database. To prevent this from
happening by accident, it takes two steps; until then the **"Delete permanently"** button is visible but locked
(the hint appears when you hover over it):

| | Table | Field |
|---|---|---|
| 1. Deactivate | edit the table, switch **"Active"** off, **Save** | in the field list **"Deactivate"** |
| 2. Delete | **"Delete permanently"** at the top | the **trash icon** in the row ("Delete permanently") |
| 3. Confirm | enter the technical table name | enter the column name |

When a table is deleted, SAFT also removes its data permissions and menu entries; the activity log is kept. The
permission **Table designer: delete** is required. If another table refers to it through a relation field, the
message names that field – it must be removed first. If the table is used elsewhere (reports, menus, roles …), the
dialog shows a warning with the count per area; deleting remains possible, details are in the **Used in** tab. Rules,
runs and processes are the exception: if the current version of a definition for everyone uses the table or field,
SAFT refuses the deletion and names it, even if it has lost its approval in the meantime; likewise for versions with
open instances. If only a draft, a deliberately deactivated or a personal definition names the field, the dialog warns
and deleting is possible. If the table or field
contains files (type *File*), the dialog names their number and size; they are deleted too, including those of records
in the trash.

### Import a table from a file

**Table designer → Import** creates a new table from a CSV or Excel file and takes over the data. It requires the
permission **Table designer: import**. The wizard has four steps:

1. **File:** CSV (`.csv`, `.txt`, `.tsv`) or Excel (`.xlsx`), at most 20 MB or 50,000 data rows. For Excel files
   with several sheets you choose the sheet. SAFT checks the file; if it has errors, the wizard stays here and
   lists **all** problems found with row and column.
2. **Check:** summary (rows, columns, for CSV delimiter and character set) and notes, e.g. about a suspected total
   row.
3. **Columns:** per column "Import", field name, label and type. Only types that fit the data are offered (text is
   always possible).
4. **Table and menu:** label, technical table name and the menu group for the table's entry.

**An importable list** has the column titles in row 1 and only data rows below:

| Allowed | Leads to cancellation |
|---|---|
| titles with spaces and special characters ("Customer no.", "Street") | column without title, duplicate titles |
| empty cells | title or blank row above the list, blank rows within the list |
| blank rows at the end | values in columns without title, CSV rows with a different number of columns |
| formulas (the stored result counts) | merged cells, error cells such as `#DIV/0!` |

**Field names** are derived from the titles: "Straße & Nr." → `strasse_nr`, "2024" → `f_2024`. The title itself
becomes the label. System names and reserved words ("ID", "Order") get the suffix `_import`. If two titles result
in the same name ("Customer No" and "Customer-No."), the check names both columns.

**Types** are only detected if **all** values of a column fit:

| Values | Type |
|---|---|
| whole numbers | Integer |
| numbers with decimals (`1,234.50` or `1.234,50`) | Decimal |
| `DD.MM.YYYY` or `YYYY-MM-DD`, optionally with time | Date or date and time |
| yes/no, true/false, ja/nein | Yes/No |
| numbers with a leading zero (postcode `01067`) | Text – the zero is kept |
| everything else | Text; over 255 characters or multi-line: long text |

Whether `1.234` is read as 1234 or as 1.234 is decided for CSV by the delimiter (semicolon: German format, comma:
English); the column preview names the chosen format. SAFT does not guess keys: every table gets its own record number as always; an
"ID" column of the file is imported as a normal field `id_import`.

The import is all or nothing: if a value does not fit, nothing is created and the message names the cell. The
**activity log** contains one entry "imported" with file, row and column count, not one entry per record. At most
ten columns are created as sortable; you enable more in the table designer.

**Imported by mistake?** Open the table in the table designer, switch "Active" off and save, then confirm "Delete
permanently" with the table name (see [Delete a table or field permanently](#delete-a-table-or-field-permanently)).
Afterwards the file can be imported again.

## 5. Authentication

**Administration → Users and access → Authentication**

| Setting | Meaning |
|---|---|
| **Sign-in mode** | **Local** (password only), **Single sign-on** (identity provider only) or **Hybrid** (both) |
| **Emergency sign-in for super admins** | Allows super admins in SSO mode to sign in with a password via `…/admin/login?local=1`, in case the identity provider fails |
| **Offer "Forgot password"** | Email for resetting the password (only in Local or Hybrid mode; requires configured email delivery) |
| **Default role for new users** | Preselected when creating users and assigned to SSO users created automatically |
| **Two-factor authentication** | **Optional**, **Required for administration** (default) or **Required for everyone**. Administration means: super admin or any permission on users, roles, menus, identity providers, settings, table designer, database connections, table connector, table links, scheduled tasks, plugins or apps. Anyone covered is taken to the setup after signing in. Exempt are sign-ins via SSO and accounts without a password (second factor at the identity provider) as well as *View as role*. |
| **Sign out after inactivity** | Section **Session**: sign out when nobody has used the application for this long, 15 minutes to 24 hours or **Never**; default **4 hours**. Applies to all sign-in methods, including single sign-on |
| **Offer "Remember me"** | Checkbox on the sign-in page; the sign-in then survives closing the browser. When switched off, SAFT no longer accepts checkboxes ticked earlier either. Default: on |
| **"Remember me" at most** | How long the checkbox lasts from sign-in: 1 to 24 hours, default **12 hours** |

**What counts as use:** page views as well as clicks, typing, scrolling and touches in the browser. The automatic
check for notifications (every 30 seconds) and other automatic updates, e.g. the progress of a work item, do not
count, so an open tab that nobody uses does not keep the session alive. Five minutes before the limit, a dialog warns
with a countdown and **Continue working**. After signing out, the sign-in page shows the reason. In the activity log,
the sign-out appears with the method **Inactivity** or **"Remember me" expired**. With single sign-on, SAFT only signs
out of itself: if the session at the identity provider still exists, one click on the sign-in button is enough
afterwards.

**"Remember me"** lasts at most the configured time from sign-in, and even within that time only while the last use
lies no further back than the inactivity limit. For the interplay with the session lifetime (`SESSION_LIFETIME`) see
[System administration, chapter 4](SYSADMIN_GUIDE.md#4-scheduled-tasks-and-cron).

Protection against lock-out: the **Single sign-on** mode can only be saved if at least one active identity provider
has a **successful connection test**. For additional emergency exits in operations see
[System administration, chapter 1](SYSADMIN_GUIDE.md#1-operations).

## 6. Identity providers (single sign-on)

**Administration → Users and access → Identity providers**

![Identity provider](images/en/11-identity-provider.png)

**Microsoft Entra ID** and **SAML 2.0** (e.g. ADFS, Keycloak) are supported. Several providers are possible; each
appears as its own button on the sign-in page. A step-by-step guide for Entra ID with the app registration at
Microsoft and troubleshooting is given in System administration, [Appendix D](SSO_ENTRA.md). The addresses of a SAML provider must start with `https://`; a
provider that can only be reached via http cannot be connected.

**Setting up – procedure:**

1. Create the provider, choose the type, assign a display name and an identifier.
2. Enter the displayed **values for the identity provider** (2), e.g. the redirect URI or the ACS URL and the SP
   metadata URL, at the provider. Clicking a value copies the address.
3. Enter the provider's data:
   - **Entra ID:** directory ID (tenant), application ID (client), client secret. Only your own tenant is
     allowed (not `common`/`organizations`).
   - **SAML:** IdP metadata URL *or* entity ID, SSO URL and certificate. For signed requests, generate an SP
     certificate with one click.
4. Save and **"Test connection"** (1). Secrets are stored encrypted and never shown again.
5. Under *Authentication*, choose the **Hybrid** or **Single sign-on** mode.

**User matching:**

| Setting | Effect |
|---|---|
| Link existing users by email | A known user is matched by email at the first SSO sign-in |
| Create unknown users automatically | New people get an account (with the default role) |
| Default role for new users | Granted only when the account is created automatically and kept afterwards. Empty = global default role from [chapter 5](#5-authentication) (the field shows it); mapped roles are granted in addition |
| Allowed email domains | Only these domains may sign in (empty = all) |

**Role mapping:** Roles can be taken from the identity provider: with Entra from **app roles** (recommended) or
**groups**, with SAML from an attribute. Mappings read "external value → role". At every sign-in the mapped roles are
granted or revoked; other roles remain untouched. `super-admin` can never be mapped. Optional: "Only allow sign-in
with a matching mapping".

**Sign-out (single logout):** On request, signing out of SAFT also signs out at the provider. With Entra this
affects all Microsoft services in the browser (Outlook, Teams …), so it is off by default.

## 7. Global settings

**Administration → Application → Global settings**

The page has five tabs: **General**, **Languages**, **AI assistants**, **Email** and **Web cron**. **Save changes**
below the tabs saves all tabs together. The chosen tab stays open after saving and is part of the address (e.g.
`…/app-settings?tab=mail`), so a link or reloading the page opens it again. If an entry is invalid, the tab with the
error opens.

**General:** display name, logo, colour scheme and waiting time of runs.

| Setting | Meaning |
|---|---|
| **Display name of the application** | At most 60 characters. Appears in the header, in the browser tab, on the sign-in page and as the sender of emails |
| **Logo** | Shown next to the name in the header and on the login page. PNG, JPG or WebP, at most 1 MB, ideally square; SVG is not allowed (it can contain scripts). Without an own logo SAFT shows the juice drop. Removing it restores the juice drop. The page “About SAFT XT” always shows the SAFT logo |
| **Also use the logo as the icon in the browser tab** | Off by default: the tab keeps the juice drop |
| **Colour scheme** | Main colour for everyone: **Indigo** (default), **Red (HfH)**, **Green** or **Grey**. It colours buttons, active menu entries, links and the marker of the selected row; background, text and layout stay unchanged. Applies immediately after saving |
| **Runs: waiting time in hours** | Default 24, 1 to 720. This long an instance of a [run](#17-runs-automation) may wait for its preview to be confirmed or stay paused; after that it expires (see there). A run can set its own waiting time with `limits.expire_hours`. Applies to instances that start waiting after saving |
| **Runs: also notify the app's managers** | Off by default: the person who started the run is told when it expires. Switched on, whoever manages the app's runs is told as well. A scheduled run for everyone has no starting person and always tells the managers |

![Colour scheme](images/en/16-color-scheme.png)

In the **Appearance** section (1), each scheme shows two samples: buttons and the marker of the selected row.
All colour schemes meet WCAG AA (4.5:1) in light and dark mode. **Red (HfH)** follows the web style guide of the
HfH: buttons in #BE1925, the selected row marked in the corporate colour #E74011 (it is not used as a button
background because white text on it only reaches 4.1:1). High contrast is a personal setting (see
[User guide, chapter 3](USER_GUIDE.md#3-interface-and-dashboard)).

**Languages:** Which languages this installation offers.

| Setting | Meaning |
|---|---|
| **Active languages** | At least one of the languages SAFT ships with (Deutsch, English, Français, Italiano). Only active languages appear in the language switcher and as tabs in the forms for labels. A language that is switched off disappears there; people who had chosen it see the default language until it is switched on again – the choice in the account stays stored. Existing translations are kept. A new language shipped with a SAFT release is switched on here |
| **Default language** | Applies when neither the account nor the browser selects an active language; must be active. Labels are mandatory in it. If a text is missing in another language, it appears in the default language, otherwise in any existing one. The initial value comes from `APP_LOCALE` in `.env` at installation; afterwards only this setting counts. Changing it does not alter stored texts |
| **Number format in documents** | Numbers and long dates in PDF and DOCX: **Switzerland** (1'234.50, in French 1 234,50; default) or **As the language of the document** (1,234.50). The display in lists and details still follows the personal setting of each person ([User guide, chapter 3](USER_GUIDE.md#3-interface-and-dashboard)) |

The **AI assistants** tab sets up provider, model and key of the AI functions (see
[chapter 13](#13-ai-functions)).

**Email:** mail server for all emails from SAFT – “reset password” and documents by email
([chapter 16](#16-documents)). A line at the top shows what currently applies (e.g. “Active: SMTP mail.example.com,
port 587 · sender invoice@example.com · set here”). Empty fields take the values from `.env`; as soon as an **SMTP
server** is entered here, it applies instead of `MAIL_MAILER` in `.env`.

| Setting | Meaning |
|---|---|
| **SMTP server**, **port** | see your hosting or mail provider; port usually 587 (STARTTLS) or 465 (SSL/TLS) |
| **Encryption** | Automatic (STARTTLS if offered), STARTTLS (required), SSL/TLS or none |
| **User**, **password** | login at the server. The password is stored encrypted and never shown again; leave empty to keep it, “Delete the stored password” removes it. The change log shows it masked |
| **Sender address** | must suit the mail server: many providers (e.g. GMX, Gmail, Microsoft 365) only allow the account’s address or aliases set up there; with your own domain, SPF/DKIM must be right, otherwise emails end up as spam |
| **Sender name** | empty: display name of the application. Documents carry the company name from the letterhead |

**Check connection** connects with the values in the form (also unsaved), checks encryption, login and sender address
and then aborts – nothing is sent. The message names the cause: server not reachable, encryption failed, login
rejected or sender address rejected, with the server’s answer below.

**Web cron:** scheduled tasks without a cron service on the server – token, address, time budget and last call (see
[chapter 12](#12-scheduled-tasks)).

## 8. Activity log

**Administration → Operations → Activity log**

Every change in the application is logged: who, when, what, with **before/after**. This includes records, users,
roles and permissions, menus, table structures, settings as well as sign-ins, sign-outs and failed sign-in attempts.
Secrets (passwords, keys) are never logged. The log grows until the system task **Trim activity log** (chapter 12) is
switched on; it ships switched off, and the dashboard points out entries older than the configured period.

- **Filters:** user, event, object type, period. The events are: created, updated, deleted, restored, sign-in,
  sign-in failed, sign-out, exported, document generated (with template, file name and checksum SHA-256) and document
  sent (also with recipient, subject and copy).
- **Exports:** table, format, number of rows, filter and search are recorded, for “Export selection” also
  “selection”, never the exported data.
- **User:** "System" only appears where really no user was involved. Deleted users appear with their name and
  "(deleted)", permanently deleted ones as "Deleted user #12".
- **Detail view:** in form width; for changes a table with all changed fields (before → after), for creation and
  deletion the fields compactly in blocks (field and value side by side). Long values wrap. Labels in several
  languages appear with all languages, e.g. `{"de":"Kunden","en":"Customers"}`.
- **Records readable:** for records of data tables, the list, the detail view and the dashboard widgets show field
  labels and values as in the application (“Subject: Piano → Drums”, “Weekday: Thursday”); linked records with their
  current name, deleted ones with “(deleted)”. Below, the detail view has a collapsed section **Technical values** with
  column names and the values as stored – for troubleshooting. The log itself stays technical. Entries of a bulk edit
  carry the note “(bulk edit)”, undos of a single change from the history “(undo)”; these are ordinary changes with
  all checks and require the right *Edit*.
- **Times** are shown in the time zone of the application (see [System administration, chapter 1](SYSADMIN_GUIDE.md#1-operations)).
- In the dashboard widget **"My recent changes"**, clicking an entry leads directly to the changed record; for tables
  of the table designer into the data view with the record selected.
- The log cannot be edited or deleted, not even by super admins.
- **All or nothing:** if saving or deleting a record fails (rule violation, rejection by a plugin, technical error), the
  whole change is rolled back – including totals in master records, files and the log entry. What is in the log has
  been saved.

## 9. Database connections

**Administration → Database → Database connections**

This is where you set up connections to external databases, such as an ERP or research system. The **table
connector** (see [chapter 10](#10-table-connector)) links tables of these databases so that they can be read like the
tables of the table designer. **PostgreSQL**, **MySQL** (8.0.16 or newer), **MariaDB** (10.11 or newer) and **Microsoft
SQL Server** (2019 or newer, Express as well) are supported, regardless of which database SAFT itself uses. For SQL Server the SAFT server needs the
PHP extension `pdo_sqlsrv` and the Microsoft ODBC Driver 18; without them the type is disabled in the selection.

![Database connection](images/en/12-database-connection.png)

| Setting | Meaning |
|---|---|
| **Name** | The connection is later offered under this name in the table connector. |
| **Database type, server, port, database** | Where the database is located, e.g. `db.example.com`, port 5432. |
| **Default schema** (2) | The schema with the tables you want; empty means `public` for PostgreSQL, `dbo` for SQL Server and the connection's database for MySQL and MariaDB (where schemas are called databases). After a successful test the existing schemas are offered for selection. |
| **User, password** | Sign-in to the database. The password is stored encrypted and never shown again; an empty field keeps it. |
| **TLS encryption** | `prefer` encrypts if the server offers it; `verify-full` also checks the certificate and host name. MySQL, MariaDB and SQL Server: `require` (default) encrypts without checking the certificate (e.g. with a self-signed certificate), `verify-full` checks the certificate, `disable` connects unencrypted. |
| **Timeouts** | For establishing the connection (default 5 seconds) and per query (default 30 seconds). This way a slow or unreachable database does not block pages. |
| **Read only** | Default for new connections. The database itself then rejects every change through this connection. Switch off to edit data. SQL Server cannot enforce this per connection; there SAFT blocks every write – in addition, a user that may only read (role `db_datareader`) is recommended. |
| **Active** | Inactive connections are not offered in the table connector. |

**Setting up:**

1. Choose **Create** and enter the data. After saving, the edit page opens.
2. **"Test connection"** (1) saves the data shown and checks it. If successful, the message names the server
   version, the number of tables and views in the default schema and all existing schemas.
3. If the test fails, the message names the reason, e.g. "Sign-in rejected", "The server … cannot be reached" or
   "The schema … does not exist in this database".

If you later change server, database, user, password, schema or TLS, the connection counts as "not tested yet"
again. Every change is recorded in the change history; for the password only the fact that it was changed.

> **Security:** Create a dedicated database user for SAFT that may only see and, if necessary, change the required
> schemas and tables. Nobody receives the permissions "Database connections: view/create/edit/delete"
> automatically; anyone allowed to create connections can address any server.

**Deleting:** If no tables are linked through the connection, the usual question with **Yes** or **No** is enough. Otherwise the dialog
**"Delete connection"** lists all affected tables (name in SAFT, label, external table, kind) and asks what happens to
them:

- **Keep linked tables (without connection, inactive)** – default; permission "Table connector: edit". Tables, columns,
  permissions, menu entries and relations stay; the tables are inactive and marked "Connection missing" in the table
  connector. Later assign them to a (new) connection with "Assign connection …".
- **Delete linked tables too** – permission "Table connector: delete", confirmation with the name of the connection. As
  with "Remove link" in the table connector: settings, permissions, menu entries and relations of other tables to them
  are removed.

The external database stays unchanged in both cases.

**Bulk link:** When editing a connection there are two tabs: **Connection** with the previous settings and **Bulk
link** to link many tables at once. The second tab shows its table only after a successful connection test; before
that, it shows a hint.

1. Choose the schema (filter "Schema", preset with the default schema). The list shows all tables and views with
   type, key, the proposed name in SAFT and – if already linked – the existing name. Tables already linked cannot be
   selected again.
2. Tick the tables you want (or "Select all") and click **"Link selected …"**.
3. In the dialog the settings apply to all selected tables: **prefix** for the technical names (e.g. `erp_`),
   **active**, **allow export**, **allow create/edit/delete**, **menu entry under** a group (or no menu entry) and
   optionally **roles** that receive the view permission and the enabled permissions (only visible with the
   permission to edit roles). **"Set up master-detail from foreign keys"** (default: on) enters, for each newly
   linked table, the tables of the same connection that refer to it as details – e.g. below a storage location its
   stock and movements (see [User guide 4.3](USER_GUIDE.md#43-related-tables-the-master-detail-view)). At most 5 per table: if more tables
   refer to it (typical for lookup tables such as "countries"), nothing is set up there and the result names it.
   Tables with details chosen already stay unchanged.
4. A progress bar shows the state; the tables are linked in portions. Afterwards the **result** lists per table:
   linked, read-only (with reason), skipped (e.g. name already taken) or error.

For each table the same applies as when linking a single table: keys, column types, database rules and value lists
are taken over. **Relations** via foreign keys are determined once at the end for all tables of the connection,
including between the newly linked ones. The **name in SAFT** is derived from the table name: prefix, lower case,
camel case and special characters become `_` (`tblOrder` → `tbl_order`); the label can be changed afterwards in the
table connector. Writing applies only where possible: views, tables without a unique key and connections set to
"read only" stay read-only. Very large databases are linked with the command `php artisan table-connector:connect`
(see [System administration, chapter 1](SYSADMIN_GUIDE.md#1-operations)); it sets up the details as well, with `--no-details` it does not.

## 10. Table connector

**Administration → Database → Table connector**

The table connector links tables and views of a database connection. They then appear under **Data** like the
tables of the table designer: with menu entry, permissions, list, search, filters, sorting, "Details" and export.
Linked tables are initially **read only**; create, edit and delete can be enabled per table (see *Writing* below).
The table connector never changes the structure of the external database.

![Link table](images/en/13-table-connector-create.png)

**Linking a table:**

1. Choose **"Link table"**, then **database connection**, **schema** and **table or view** (1). Views and tables
   without a key are marked in the list.
2. Below, you see what will be taken over (2): number of columns, the key and columns SAFT cannot display (e.g.
   binary data).
3. **Display name** and **description** are prefilled (description from the table comment, if any) and can be
   changed per language.
4. The **technical name** (suggested e.g. `forschung_projekte`) determines address and permissions. It is
   independent of the name in the external database and cannot be changed later.
5. Under **"Menu entry under"** choose the menu group (preselected "Data", subgroups indented) or "No menu entry".
   Later, the **"Create menu entry"** button adds further entries.
6. Save. The table can be used in the menu right away; the permissions **View** and **Export** appear in the
   roles.

![Columns of a linked table](images/en/14-table-connector-columns.png)

**Columns** (1): type and original type come from the database and are fixed. Per column you can choose the
**label** and the **description** (per language; help text in the form, see table designer), **In table** (list), **Searchable** and **Visible** (hidden columns appear nowhere, not even
in details and export); the order can be changed. The **key** and **generated** columns (2) that the database fills
itself (sequence, identity, computed column) are marked.

| Column type in the database | Display in SAFT |
|---|---|
| Text (`varchar`, `char`, `text`, SQL Server also `nvarchar`, `nchar`, `ntext`) | Text |
| Integer, `numeric(p,s)` (SQL Server also `money`) | Number or decimal |
| `boolean` (SQL Server `bit`), `date`, `timestamp` (SQL Server `datetime2`) | Yes/No, date, date and time |
| `uuid`, `json`, `time`, `interval` and similar (SQL Server `datetimeoffset`, `float`, `xml`; MariaDB `inet4`/`inet6`) | as text only; initially not in the list, but can be shown |
| Binary data, arrays, geometry (SQL Server also `rowversion`, `hierarchyid`) | not offered |

**Key:** SAFT uses the key to find a single record. It is taken over from the primary key and may consist of several
columns, e.g. `publikation_id` and `person_id` in an assignment table for many-to-many relations. With a key there are
details and editing; with a single key column also selecting a row (master-detail) and relations to the table. Under
**Key** you can choose one or more columns yourself, e.g. for views. Without a key there are only list and export.

**Relations:** A column such as `projektleiter_id` can point to another linked table of the **same database
connection**. Lists and details then show a field of the related record instead of the number, e.g. the name;
clicking it opens the preview (see [User guide 4.5](USER_GUIDE.md#45-taking-a-quick-look-at-a-related-record-preview)).

- **Automatic:** foreign keys of the database are taken over as relations as soon as both tables are linked, in any
  order. A naming field (name, title, label …) is suggested as display field.
- **Manual:** in the columns, via *Edit*, choose related table, one or several **display fields** and, for several,
  the **separator** in the **Relation** area (as in the table designer, see [chapter 4](#4-table-designer)), or "No
  relation". A relation removed by hand is not set again automatically. Possible for integer or text columns,
  including UUID.
- If the link of a related table is removed, columns pointing to it show their value again.

**Details (master-detail):** As in the table designer, choose in the edit page of the linked table which related
tables appear below a selected record (see [User guide 4.3](USER_GUIDE.md#43-related-tables-the-master-detail-view)), e.g. below a project its
publications and below those their author assignments. This also works with UUID keys; tables without a single key
(e.g. assignment tables) appear as detail tables with details and editing, but their rows cannot be selected further. There are no relations between designer tables
and linked tables.

**If the external database cannot be reached** or the connection is inactive, the data view shows "Data not
available" instead of the list.

![Enable writing](images/en/15-table-connector-writing.png)

**Writing:** In the **Writing** section (1) of the linked table you enable **Create, Edit** and **Delete** individually.
This is only possible if the database connection is not set to "Read only", the table is a real table (not a view)
and the database guarantees that its key is unique (primary key or unique index on exactly these columns). A key
chosen by hand without this guarantee is enough for reading, not for writing. The role also needs the data
permissions.

- **Assignment tables (many-to-many):** Below a publication, "New record" creates an assignment; the publication is
  preset and you choose the person. Key columns that the database does not fill itself are always offered when
  creating, even if they are set to "Read only". The key columns are fixed afterwards: to assign another person, delete the
  assignment and create a new one. Editing changes only the remaining columns (e.g. the order). Relation columns with
  a UUID are writable through the selection.

- **Form:** It contains the writable columns. Columns filled by the database (sequence, identity, computed),
  text-only values (uuid, json …; except relations) and columns marked **"Read only"** are left out; you set "Read only" per column,
  e.g. if a trigger writes the value, as well as **"Show in form"**.
- **Key:** If the database assigns the key itself, SAFT reads it back after saving. A natural key (e.g. a country
  code) is entered when creating; afterwards it is fixed.
- **Validation** comes from the database schema: required (`NOT NULL` without default), length, digits, unique values
  and valid relations. If a column with a default stays empty, the database sets its default. Rules such as CHECK
  constraints, triggers and foreign keys are checked by the database; violations appear as a message, e.g. "A value
  violates a database rule."
- **Deleting is permanent** – there is no restore; the confirmation says so explicitly. If linked tables still refer
  to the record, SAFT blocks the deletion and names the reason.
- **Activity log and history** record every change made through SAFT. SAFT does not see changes made to the external
  database by other programs.
- If two people edit the same record at the same time, the last saved change wins.

**When the external table changes** (e.g. a column was added, removed or changed by its owner), SAFT notices it:
the list of linked tables shows the number of differences under **"Sync"** ("up to date" if there are none), and the
linked table shows the note **"The external table has changed"** with the list of differences. **"Re-read"** shows
the differences again and applies them after **"Apply"**:

- **New columns** are added visible and marked **"new"** in the column list; the marker disappears as soon as you edit
  the column.
- **Missing columns** are hidden and marked **"missing"**; they are not deleted, so labels and settings are kept if
  the column comes back. **"Remove permanently"** deletes only the setting in SAFT. Relations that used a missing
  column as display field are adjusted.
- **Changed columns** (type, length, required, default value, unique, generated) are updated; a relation that no
  longer fits the new type is removed. If the primary key changes, it is taken over; if the database no longer
  guarantees that the key is unique, writing is disabled. New foreign keys become relations as when linking.
- A **renamed column** appears as missing plus new; set the label of the new column again.
- If the **table itself is missing**, nothing is changed.

Until the changes are applied, the data view shows "The external table … has changed. Please re-read it in the Table
Connector." instead of a database error if columns are missing. `php artisan table-connector:verify` checks all
linked tables (exit code 1 for differences, e.g. for monitoring); with `--apply` it applies the differences like
"Re-read".

**Database rules (CHECK constraints):** SAFT reads the CHECK constraints of the external table when linking and when
re-reading. The section **Database rules** of the linked table lists them, each marked **checked in SAFT** or
**database only**:

| Rule in the database | In SAFT | Example |
|---|---|---|
| Column limited to a list of values (`IN (…)`) | Selection instead of free text, also as list filter; the column list shows "Value list (n)", the values as tooltip | Status: planned, running … |
| Column compared with a fixed number (`>=`, `<=`, `BETWEEN`) | Min./max. of the field | Year 1900–2100, budget ≥ 0 |
| Two columns compared, also with "is empty or" | Check at the field, e.g. "must not be before “Start”" | End ≥ start |
| Anything else (patterns, functions, nested conditions) | only the database checks when saving | Website must start with http(s):// |

As in the database, empty values are not checked. If a rule that only the database checks is violated, the message
names the field and the rule, e.g. "A value in “Website” violates the database rule “organisationen_webseite_check”".
Changed or removed rules appear under "Sync" as differences and are applied with "Re-read". Tables linked before
this version show their rules as differences once; "Re-read" or `php artisan table-connector:verify --apply` applies
them. Rules are translated for PostgreSQL, MySQL, MariaDB and SQL Server. With MySQL and MariaDB, the values of an
`enum` column are added as a list of values; they appear as the rule "<column> (enum)". JSON columns of MariaDB
(internally text with the rule `json_valid`) appear as JSON; this rule is not listed separately. SQL Server usually compares text without distinguishing
upper and lower case (like MySQL); this then also applies to unique values.

### Data snapshots for reports

The **Data snapshots** tab of a connected table manages the copies that [reports](USER_GUIDE.md#49-reports) work with:

- **Refresh now** reads the whole external table and creates a new snapshot – as a [job](#jobs) in blocks. Small
  tables are done at once; for large ones a notice with a link to the job appears, the snapshot is listed as
  **running** (clickable: progress, cancel) and becomes complete when the job ends; the list refreshes meanwhile. While
  a snapshot is running, a second "Refresh now" is refused ("is being refreshed"). If the job fails or is cancelled
  (connection lost, table too large – limit `REPORTS_SNAPSHOT_MAX_ROWS`, default 1,000,000 rows, `0` = none), SAFT
  discards the half snapshot and the previous one stays valid; the failed attempt is listed with its message until the
  next snapshot succeeds.
- **Retention:** how many snapshots are kept (default 5) and optionally for at most how many days. The newest snapshot
  is always kept. The limit in days is also enforced by the daily system task "Clean up snapshots".
- **Schedule:** above the tab you see which [scheduled tasks](#12-scheduled-tasks) refresh the table – on its own or
  for its whole connection – with the next date and a link. **Set up schedule** creates a prefilled task (permission
  "Scheduled tasks: create"). Snapshots taken automatically show **automatic** under "Triggered by". With a schedule,
  the report editor only asks once a snapshot is older than two intervals.
- **Delete** removes one snapshot, **Delete all snapshots** all of them; reports on the table only run again after the
  next refresh.

A snapshot never changes: changes and deletions in the source take effect with the next snapshot. New columns are
added with the next snapshot ("Re-read" first). Refreshing and deleting are recorded in the table's change log. Roles
with "Table connector: edit" use this tab. In addition, anyone with read permission on the table can create a
snapshot by choosing it in the report editor; deleting and retention remain with the table connector.

**"Remove link"** removes the table from SAFT – settings, permissions, menu entries and data snapshots. The data in the
external database remains unchanged.

**Without connection:** A connected table can exist without a database connection – after deleting its connection
with "Keep linked tables" or from an installed app whose connection does not exist here (see
[chapter 15](#15-apps-business-applications)). The list then shows **"Connection missing"**; the table is inactive.
**"Assign connection …"** (in the list and when editing; permission "Table connector: edit") chooses an active
connection and compares the columns with the external table like "Re-read". Then check the columns and activate the
table. If the comparison fails (table not found, connection not reachable), it stays without connection.

> **Permissions:** Only roles with "Table connector: view/create/edit/delete" can use the table connector,
> independently of the table designer. Who may see the data is set by the data permissions of the respective table.

## 11. Table links

**Administration › Database › Table links** joins tables **without foreign keys** – also where no relation field is possible: a
SAFT table with a connected table, two connected tables of different connections, or two SAFT tables related only by a
number (e.g. after an import). Usable in **reports** and as **details in the master-detail view**. Nothing is created
in the source databases: reports are computed in SAFT's database, connected tables through their
[data snapshot](#data-snapshots-for-reports); the master-detail view reads live.

Like a relation field, a link points from **many to one**:

| Setting | Meaning |
|---|---|
| Label | shown in the field tree of the report editor and in the heading of the details, e.g. "Person (Research)" (per language) |
| Source: table, field | the field holding the value to look up – integer, text or selection |
| Target: table, unique field | SAFT table: `id` or a field marked "unique"; connected table: its key. This ensures no row is multiplied. Only fields matching the source field are offered (integer to integer, text to text). |
| Matches | shows while creating how many source rows with a value find a target, e.g. "1,840 of 1,900 (97 %)" – a low value hints at a wrongly chosen field. For connected tables the data snapshot counts. |

In the report editor, the target table's fields appear under the link's label, up to three levels deep and mixed with
ordinary relations (e.g. "Contacts › Person (Research) › Employer › Country"). The base table selection counts the
link as a connection; missing snapshots are created on selection as usual. Values without a match give empty target
fields. As always, the report requires read permission on every table involved. If a link is deleted, every report
using it names the missing link; if the source or target table or field is deleted, the link is removed too. Changes
are recorded in the activity log.

**As details (master-detail):** under "Details (master-detail)" of the **target table** (table designer or table
connector) the table links can be chosen, e.g. "Contacts (via table link "Person (Research)")". Selecting a record of
the target table then shows all rows of the source table with the same value below it – live, also between a SAFT
table and a connected table or two connections. **New record** in this detail table prefills the source field with
the value. Unlike relation fields, a table link does **not protect** the target record **from deletion** (there is no
foreign key). For large connected tables the source field should have an index in the source database. In the
[data model](#3-menus) table links appear with "⇄" before their label.

> **Permissions:** "Table links: view/create/edit/delete".

## 12. Scheduled tasks

**Administration › Operations › Scheduled tasks** lists what SAFT runs by itself on a schedule. Each task has a **type**, its
**parameters** and a **schedule**:

| Type | Parameters | Effect |
|---|---|---|
| Refresh snapshot | connected table | new [data snapshot](#data-snapshots-for-reports) of this table |
| Refresh snapshots of a connection | database connection; "Only tables that already have a snapshot" (on by default) | new snapshots of all (or the already used) connected tables of the connection, one after another. If a table fails, the others continue; the run then counts as failed and names the tables |
| Clean up snapshots (system) | – | enforces the retention of all snapshots, also without a new refresh, and cleans up "running" snapshots whose job no longer exists; default daily 03:15 |
| Clean up run log (system) | keep runs (days, default 90) | deletes older entries in the run log; default daily 03:30 |
| Prune rule log (system) | keep rule log (days, default 30) | deletes older entries under the rules' "Recent runs"; default daily 03:35 |
| Trim activity log (system) | keep activity log (days, default 365); keep sign-ins (days, default 90) | permanently deletes older entries in the activity log (chapter 8); shipped switched off, the dashboard points out older entries; default daily 03:45 |
| Clean up one-time executions (system) | Keep executed ones (days, default 365); Keep never approved ones (days, default 30) | deletes one-time runs and processes after they end, with their log and files ([chapter 17](#assistant-runs), “Retention”); default daily 03:55 |
| Clean up jobs (system) | keep jobs (days, default 30) | deletes result files of [jobs](#jobs) after 24 hours and finished jobs after the set number of days; default hourly at minute 20 |
| Clean up sessions (system) | – | deletes expired login sessions (older than the session lifetime, default 120 minutes) from the database or as files; replaces the cleanup Laravel otherwise does on the side in requests. With sessions in Redis or Memcached “skipped”, they expire there on their own; default hourly at minute 40 |
| Cancel expired runs (system) | – | cancels instances of [runs](#17-runs-automation) that have been waiting for their preview to be confirmed, or paused, for longer than their waiting time; log line “Run expired”, notification to the person who started the run. The result names the cancelled runs with person and start time. Without cron the next start of the run or opening the instance cancels it; default hourly at minute 10 |
| Continue processes (system) | – | continues [processes](#19-processes-automation) whose waiting time is over; the result gives the number of processes continued. Runs every 5 minutes; this interval exists for this task only. Without cron, opening the list of processes, a process or an instance continues those that are due |
| Clean up help conversations and assistant sessions (system) | Keep conversations (days, default 180) | deletes conversations with the [help assistant](#help-assistant) and sessions of the data assistant that have not been continued or renamed for that long, together with their messages; while the task is active, the help dialog shows the period below the list; default daily at 03:50 |
| Back up database (system) | include files from file fields (default on) | backup like `php artisan db:backup` to `storage/backups`, the files from file fields as a ZIP alongside (only if they are stored on the server); if it fails, the run names the reason and the bell notifies the super admins; default daily 02:30 |
| Clean up backups (system) | keep backups (days, default 14); always keep at least (default 3) | deletes older backups in `storage/backups` (a backup and its ZIP count as one), the newest always stay; default daily 02:45 |
| Back up app | app (empty: all active apps); include files (default on); always keep at least (default 7); keep backups (days, default 30) | backs up the data of each app separately to `storage/backups/apps` ([backups per app](#15-apps-business-applications)); during the backup the app is read-only; if it is locked or an import or another writing job is running there, it is skipped and backed up at the next run; by default one task for all apps, daily 02:50, which can be changed and deleted |
| Start process | Run (the app's runs for everyone; personal runs are scheduled by their owner on the run itself) | starts the run with the defaults of its parameters, a run for everyone without a person, with its approval; skipped if the run is switched off, an instance is already open or, for a personal run, the owner's account is deactivated or deleted or the owner lacks the permission; belongs to the run's app ([chapter 17](#17-runs-automation)) |
| Clean up files (system) | – | deletes orphaned files from file fields: uploads from cancelled forms, files of records that no longer exist and files without entry – each only after 24 hours; the run only names missing files; default daily 03:00 |
| Reset app data (system) | apps (the installed demo apps, with the name of their app); back up first (default on) | deletes the **data** of the chosen apps and reloads the delivered state – tables, menus, reports and permissions stay; attached files of the demo tables are deleted (backed up first). For public demos; delivered switched off and only effective if the server allows it with `DEMO_RESET=true` (otherwise "skipped"); default daily 04:00 |

The list is sorted by the **displayed name**, in the person's language (umlauts like their base letter); the "Name"
column header reverses the order (second click; the first sorts explicitly in ascending order). The **search field**
above the list finds tasks by their name and the description below it, ignoring case, e.g. "back up" or the name of a
table.

Plugins can bring further kinds; they appear under **New** in "Type". The example plugin *Stock board* brings
**Warehouse: stocktaking reminder** (reports stock not counted for a configurable number of days in the run log) and
**Warehouse: report minimum stock** (notification in the bell to everyone with the permission *Stock board: View stock
matrix* when items are below minimum stock). Tasks of a switched-off or resting plugin are skipped.

Several tasks for the same table or connection are possible, e.g. weekdays at 06:00 and additionally on Sundays.
**System tasks** can be adjusted and switched off, but not deleted; if they are missing, `php artisan db:seed` creates
them again.

**Schedule:** hourly (at minute …), every N hours (2, 3, 4, 6, 8 or 12, starting at a time – e.g. from 06:00 every
4 hours: 06, 10, 14, 18, 22, 02), daily, weekdays (Mon–Fri) or weekly (day and time), in the application's time zone.
When the clocks change, wall-clock time applies; a time that does not exist (02:30 in March) runs an hour later. If the
server was down, a missed date is caught up **once**. "Active" off: the task no longer runs on schedule.

**Run now** (list or edit page) starts a task immediately; the schedule stays. The **Runs** tab shows every run with
time, trigger (schedule, manually, console), status, duration and message. A task never runs twice: if it is still
running, the new run is "skipped"; the same applies when the same table is being refreshed manually.

**Investigating a failure:** for an unexpected error the message only names a **reference**, e.g. "The task failed
(reference K7Q2M9XA)" – technical details can contain paths, table names and values. Anyone with the permission
*Scheduled tasks: see technical details* (super admins always) opens them at the run with **Details**: error, message,
location in the program, causes and trace. The same error is described in more detail under the reference in the log
file on the server (`storage/logs/laravel.log`).

**System log:** *Administration › Operations › System log* (permission *System log: view*; super admins always) shows the newest
entries of this log file, at most 500 and for large files only its end: time, level (error, warning, info …), message
and reference. Search (also for a reference) and the level filter narrow it down, **Show** opens an entry completely,
**Download extract** saves the part that was read. From the details of a run, **Show in the system log** leads there
directly. The entries may contain paths, SQL with values, email and IP addresses; every visit is recorded in the
activity log.

**Notification:** if a task fails, **all super admins** get a notification (bell, in their language) – on the first
failure and again when it succeeds for the first time afterwards; repeated failures in between are counted in the
column "Failures in a row". The dashboard widget **Scheduled tasks** shows a traffic light (all fine, failed tasks,
scheduler not running) and the latest runs.

**Requirement:** the tasks are run by the scheduler through a cron entry on the server or, where the hosting offers
no cron, through the web cron (see [system administration](SYSADMIN_GUIDE.md#4-scheduled-tasks-and-cron)). Without
either, the list says "Scheduled tasks are currently not running".

**Setting up the web cron:** in the **global settings**, tab **Web cron**, **Generate token** creates a token and
switches the web cron on. The token and the address with the token are then shown **once** for copying; after
leaving the page the token can only be renewed (the old one stops working immediately) or deleted. At the external
service, enter the address and send the token as the header `Authorization: Bearer <token>` (at cron-job.org under
"Headers": key `Authorization`, value `Bearer <token>`; the HTTP authentication with user and password stays empty)
or append it to the address as `?token=…`. **Time budget** and **minimum interval** usually stay empty. The section
shows which token applies, when the web cron was last called and with what result (tasks, of which failed, work
items, duration); the time is also shown above the list of scheduled tasks. If a token is additionally set in the
server's `.env`, the web cron stays reachable with it even when it is switched off here – the page points this out.
The permission "Global settings: edit" is required.

> **Permissions:** "Scheduled tasks: view/create/edit/delete"; "Run now" with "edit". For the widget additionally
> "Dashboard widget: Scheduled tasks (status)". Changes to tasks are recorded in the activity log.

**App:** tasks for a table belong to its [app](#15-apps-business-applications); for other tasks you choose the
app. System tasks belong to no app.


### Jobs

SAFT does long jobs in short steps with a saved intermediate state, so that they do not fail at a time limit of the
web server. Types: **Export** (list as Excel or CSV), **Import data** (check, then import; on error or cancel everything
is rolled back), **Create documents** (bulk action, emails after each saved step), **Take snapshot** (table connector),
**Recompute computed fields** (after a formula change in the table designer or `php artisan computed:recompute`, see
[System administration](SYSADMIN_GUIDE.md#4-scheduled-tasks-and-cron)) as well as **Apply data model**
(page [Design app](#15-apps-business-applications)). In addition **Back up app** (see [Apps](#15-apps-business-applications)). Plugins can bring their own types.

**Start and help briefly:** An action such as "Export" starts the job and works along for a few seconds within the
request. If the job is done by then – the normal case for small amounts –, the person gets the result as usual
(download, message). Otherwise SAFT takes them to the job's page. Limits such as 500,000 rows per export now only
protect against mistakes, not against time limits.

**Administration › Operations › Jobs** (permission *Jobs: see all*) lists the jobs of all people, the tab **Mine** only
your own. Without this permission, everyone sees their own jobs via **My jobs** in the user menu. Columns: type with
description, started by (*System* for jobs from the console), app, status (queued, running, done, failed, cancelled),
progress, started, duration and message. While something is running, the list refreshes itself.

**How a job runs:** As long as the person who started it has the job's page open, their browser drives it forward. If
they close the page, the scheduler takes over after 30 seconds, and the bell reports "done" or "failed" at the end.
With a queue worker (`WORK_DRIVER=queue`, see [System administration](SYSADMIN_GUIDE.md#4-scheduled-tasks-and-cron)) the
worker drives every job right after it starts, and the page only displays ("Running in the background."). Long,
indivisible steps such as an AI request are run by the browser only if PHP's time limit can be raised; otherwise the
scheduler takes over. If a
step is aborted (for example at the server's time limit), the next one continues from the saved state; if the same step
is aborted three times, the job counts as failed. In the background a job runs with the permissions of the person who
started it – under *View as role* with the chosen roles and the chosen person – and in the app in which it was started. Without the
scheduler (cron), jobs only continue while the page is open.

**Cancel:** your own jobs always, other people's with the permission *Jobs: cancel other people's*. A queued job ends
at once, a running one after the current step. What a writing job has changed until then stays: each step is saved
completely or not at all. Two types clean up after a cancel or failure: the **data import** deletes all created records
(all or nothing), the **snapshot** discards the half copy.

**Results:** If a job produces a file, it is available for 24 hours under **Download result** – for the person who
started it and with *Jobs: see all*. The system task **Clean up jobs** then deletes the file and, after 30 days, the job
itself.

**Failure:** As with tasks, the message gives a reference; **Details** (permission *Jobs: see technical details*) shows
error, location and trace. The dashboard widget **Scheduled tasks** reports jobs without progress for over 10 minutes
(usually the scheduler is not running) and jobs that failed in the last 24 hours. Start, end, cancellation and failure
are recorded in the activity log.

---

## 13. AI functions

SAFT has assistants that turn descriptions in your own words into a proposal. They only propose: the result lands
in the editor or form, is checked there and only takes effect with **Save** or **Create**.

The assistants for reports, tables, document templates and runs work in a **panel to the right of the editor**, which the
**Assistant** button in the page header opens and closes; when creating, it is open. The editor stays usable next to
it; on narrow screens the panel lies over it. It shows the conversation as a history with requests, questions and
applied proposals. **Yes, do it** or **Reply** with an empty field confirms a question; if it offers answer buttons,
a click is the answer and an empty field the first answer; **Undo** restores the state
before the last proposal, **Start over** begins a new conversation. For a saved report, table or template the
person's conversation is kept, also after reloading; old conversations are deleted by the system task “Clean up help
conversations and assistant sessions”.

| Assistant | Where | Permission | Can |
|---|---|---|---|
| **Reports** | Report editor, **Assistant** button ("Describe the report") | AI assistant: Reports | Choose base table, rows, columns, values, filters, sorting, number of rows and display, also a timeline with start, end, marker and colour field; in lists values of child records as a list in one column (e.g. all units per initiative); build calculated values and columns as well as figures from values with formulas; filter a calculated column in lists (e.g. days overdue greater than 0, payment due until today); ask back; change a proposal on request |
| **Tables** | Table designer, **Assistant** button: "Describe the table" when creating, "Adjust with AI" for existing tables | AI assistant: Table designer | New table with app (named in the text, otherwise the chosen one; if both are open, it asks), menu group of that app, icon, fields, types (including file fields with kinds, size and number), choices, relations to existing tables, computed fields with a formula (within the same record, e.g. `round(quantity * price, 2)`), field rules (minimum/maximum, length, e-mail, URL) and labels in all four languages. For existing tables as a conversation (questions and notes appear in the history, a further request refines the proposal, **Apply** on the proposal carries it out; a proposal not yet applied can still be applied after reloading): new fields – also computed ones with conditions and totals across child tables, e.g. "number of lines above 2 pieces" = `sum(lines.quantity > 2)`, and with result *Date* or *Date and time*, e.g. "Due on" = `add_days(invoice_date, 30)`, "First lesson" = `min(lessons.date)` or "Course length in days" = `days_between(start, end) + 1` (shown as "Computed, Date" in the preview; it does not propose `today()` and `now()` for computed fields, "overdue" belongs in a report); every formula is checked like by hand before it is proposed, including whether it fits the result type –, a different icon on request, labels, required/unique/searchable/sortable, further choices, display fields of relations, setting or removing field rules and new table rules (e.g. “delivery date not before order date”). A rule on the same two fields replaces the existing one; contradictory or unfulfillable rules are not proposed – the assistant explains why. Changing types, renaming, deleting, changing or removing existing rules and own rule messages stay manual. The assistant proposes **field descriptions** for new fields where the label does not speak for itself, and adds or changes them for existing fields on request ("Describe the fields") – in the language you write in; the other languages show this text until you add them by hand |
| **Document templates** | Create or edit a document template, **Assistant** button (“Describe the template”) | AI assistant: Documents (app permission) | Write or, on request, change recipient, content (HTML with placeholders), file name and, if wanted, the e-mail, when creating also the name; uses only fields of the base table, its relations and child tables and never calculates itself (totals come from computed fields); asks questions. Never the letterhead (see [chapter 16](#16-documents)) |
| **Design app** | Page **Design app** (Apps › "Design a new app" or row action "Design") | AI assistant: App designer (new app) or AI assistant: design the app (app permission) | Drafts the data model of a new app table by table or extends an existing one with tables and fields, using the app's business concept; checks after each step; the person creates the app or applies the additions. In the further steps reports, menus, new roles (without members), inactive copies of the patterns and groups of runs and processes and inactive document templates with content from the template assistant; in the step Test data invented records for empty tables. Sees no records ([chapter 15](#15-apps-business-applications)) |
| **Runs** | Create run, new personal run and edit run, **Assistant** button | AI assistant: Automation (app permission) | Builds or changes the whole run in the editor step by step (selection, steps per hit, decisions, preview, parameters), checks it after each step and makes a trial run without effect; the person applies it to the form and saves it there. Sees no counts and no values ([chapter 17](#assistant-for-runs)) |
| **Rules** | Create rule and edit rule, **Assistant** button | AI assistant: Automation (app permission) | Builds or changes a rule from words (trigger, condition, timing, actions), checks it after each step and explains it on request; the person applies it to the form, saves and approves it. Sees no records ([chapter 18](#assistant-for-rules)) |
| **Processes** | Create process and edit process, **Assistant** button | AI assistant: Automation (app permission) | Builds or changes a process from words (parameters, trigger, waiting, tasks for people, conditions, commands), checks it after each step, tries it up to the first wait point and explains it on request; the person applies it to the form, saves and approves it. Sees no records ([chapter 19](#assistant-for-processes)) |
| **Formulas** | In every formula editor: line “Describe what the formula should do” with **Suggest**, plus **Explain formula** | AI assistant: Formulas (app permission) | Writes a formula for exactly this place from a description (functions and notation of the place, e.g. `[Label]` in reports) and explains an existing formula in words. Only a formula that passes the check of the place is shown (one correction round); otherwise the reason or a question appears and the formula stays. The model sees names, labels, data types and descriptions of the fields, choice values only with “Send the values of selection fields”, never records and never the example. The AI saves nothing; a request counts towards the daily limit and is in the change log |
| **Help** | **?** button in the header | AI assistant: Help | Answers questions about using SAFT from the manuals the person may see, with references to the sections; proposes nothing and changes nothing |
| **Assistant · Data** | button with a **star** in the header | AI assistant: work with data (app permission) | Answers questions about the data of the current app from the data model and the menu, checks conditions and formulas, counts records and determines figures, shows numbers as cards with a link into the filtered data view, gives guides with links to pages; proposes runs that change something only after the person approves them ([chapter 17](#assistant-runs)); only the person sees records (section *Assistant · Data* below) |

### Setup

1. **Prepare the provider:** For Anthropic create an API key in the Claude Console (*API Keys*); a Claude subscription
   (Pro/Max) alone is not enough, the API is billed separately by usage. Alternatively Amazon Bedrock or Google Vertex
   AI (setup see [System administration](SYSADMIN_GUIDE.md#5-ai-functions)).
2. **Administration → Application → Global settings → AI assistants tab:**

   | Setting | Meaning |
   |---|---|
   | **Switch on the AI assistant** | Main switch for the report, table, document template, run and rule assistants, "Design app" and the data assistant |
   | **Provider, model** | Anthropic, Amazon Bedrock or Google Vertex AI; model ID, e.g. `claude-opus-5-5` (with Bedrock prefixed `anthropic.`). Empty = value from `.env` |
   | **Thinking depth** | Low, medium (default), high – higher is more thorough but slower and more expensive |
   | **API key** | Stored encrypted and never shown again; leave empty to keep it, "Delete the stored key" removes it. The activity log shows it masked |
   | **Processing region** | Optional (Anthropic), e.g. `us`; empty = workspace default |
   | **Requests per person and day** | Default for everyone (default 50) |
   | **Send the values of selection fields** | Improves filters such as "only regular customers", but passes the entries of selection lists to the provider |
   | **Switch on help assistant** | Separate switch for the help assistant, independent of the main switch above |
   | **Help assistant knows the data model** | Also sends the tables and fields the person may see (for questions like “Where do I enter suppliers?”); default off |
   | **Threshold for small counts** (area *Assistant · Data*) | For personal-data tables the AI model sees counts from 1 to below this value only as “fewer than …” and neither total and average nor smallest or largest values; default 5, 0 = off (see [Assistant · Data](#assistant--data)) |
   | **Token budget per conversation** | At most this many tokens (input and output) per session of the data assistant; after that the person starts a new session. Default 200,000, 0 = no limit |
   | **Model per assistant** | Own model for help, reports, tables, document templates, app designer, Assistant · Data, automation or formulas; empty = the model above. A lean model is often enough for help, reports and templates |

3. **Test connection** checks key and model via the provider's free model query, without saving.
4. **Grant permissions:** *AI assistant: Reports*, *AI assistant: Table designer* or *AI assistant: Documents*
   (per app) to the desired roles.
   For the help assistant: *AI assistant: Help*. For the data assistant: *AI assistant: work with data* through a role of
   the app (or a profile for all apps).
   For the assistants for runs and rules: *AI assistant: Automation* (per app), in addition to *Processes: manage* or
   *Processes: own automations*.
   For "Design app": *AI assistant: design the app* (per app, plus creating tables); for a new app *AI assistant: App
   designer* through a profile.
   For the AI help in the formula editor: *AI assistant: Formulas* (per app; the permission of the place as before).
5. **Limit per person** (optional): under **Users** in the field **AI requests per day** – empty = default, 0 = blocked.
   The limit is shared by all assistants.

### What is transmitted – privacy

- **Transmitted** are the text entered, the last rounds of the conversation (for follow-ups like "only 2026") and the
  **data model**: for the report assistant the tables and fields the person may evaluate (labels, technical names,
  types, relations; values of selection fields only with the setting above), for the table assistant the structure of
  the table designer's tables (when creating, of all apps, each with its app, plus the apps, their menu groups and the
  names of the available icons; when adjusting, only the app of the table).
- **Design app:** the description, the last rounds of the conversation, the app's **business concept**, the draft, name,
  description and tables of the app with fields (names, types, relations, formulas), the shared tables of other apps
  and the check results. No records. When creating or extending, the new labels go to the provider for translation. In the further steps also the existing reports, the app's menu tree, the app's roles with their rights and number of members (no names) or the app's templates with base table. In the step Automation the patterns, the app's tables, roles and groups and the app's rules, runs and processes with key, name, kind, group and state – without their content – and the start rights of the roles; when building a rule, run or process from words also its draft. In the step Test data per table the fields with required, limits and choices, the table rules and your hint – no records, not even the master data SAFT links to.
- **Business concept in the report assistant:** if the person has *AI assistant: design the app* in the current app,
  the app's business concept is sent along; the note above the input field mentions it.
- **Assistant for runs:** the request, the last rounds of the conversation, the run in the editor (definition without
  records), the app's business concept (if there is one), the tables and fields the person may see (values of select fields only with the setting above), and check
  results and error codes of the trial run. No records and no counts: SAFT shows the figures below the answer only to
  the person.
- **Assistant: review request:** the questions of the reviewer, the last rounds of the conversation, the requested
  version of the run (definition without records) with name and description, the note of the request, the business
  concept of the app (if stored) and the tables and fields the reviewer may see. Who made the request is not sent; no
  records, no counts, no instances and no log. The note is free text by the applicant: what they write there goes to
  the provider.
- **Assistant for rules:** the request, the last rounds of the conversation, the rule in the editor (definition without
  records), the app's business concept (if there is one), the tables and fields the person may see, and the check
  results. No records and no counts.
- **Assistant for processes:** the request, the last rounds of the conversation, the process in the form (definition
  without records), the app's business concept (if there is one), the tables and fields the person may see, the names
  of the roles, processes, reports and document templates of the app, and the check results and error codes of the
  trial run. No records and no counts.
- **Help assistant:** the question, the last six messages of the conversation, title and address of the page the
  person is on, and the manuals they see in the online help (user guide, frequently asked questions, with an
  administration permission the administrator guide), their **own roles and permissions** (so the assistant can say
  which permission is missing for something – in role simulation those of the simulated role) and their **menu** (paths
  and addresses of the entries they see); with the switch above
  also the data model as for the report assistant.
- **Assistant · Data:** the question, the last ten questions of the session with the results of its tools, description
  and manual of the app, on request the data model of the app as for the report assistant (with field descriptions)
  and the labels of the person's menu entries, the result of checked conditions (valid or error text) and **counts and
  figures** (count, filled, distinct values, smallest and largest value for numbers and dates, total and average for numbers, with *Send the values of
  selection fields* also the distribution); for personal-data tables only reduced (see
  [Assistant · Data](#assistant--data)). Smallest and largest value are single values taken from the records
  (e.g. the highest invoice amount); mark tables where this is sensitive as *Personal data*. When proposing a run, additionally the check result of the draft, the numbers
  from counting and the trial run, and errors as code with field and count, never values. For a selection card only
  the number of hits and, after the choice, a reference such as `r1`, never the record.
- **Never transmitted** are records, report results, user data or credentials.
- Above the input field people see which provider receives their description.
- The contract with the provider (data processing agreement, storage location) is the organisation's responsibility;
  the **processing region** or choosing Bedrock or Vertex in a specific region helps with this.

### How a proposal is made

The assistant sends the model three things:

1. **Fixed instructions** (system instructions, stored in the source code). They explain the structure of a report or
   table, the notation of field references, the allowed filters, formulas and displays, and rules such as "use only
   tables and fields from the data model", "ask one short question when unclear" or "prefer stored fields such as
   *purchase value* over a formula".
2. **The data model** (see above). The provider caches it for a few minutes, which makes follow-up requests faster and
   cheaper.
3. **The request** with date, language and the current state of the editor – so "as a line" changes the existing
   proposal instead of starting over.

The model answers in a **fixed JSON schema** (no free text). SAFT checks the proposal like any manual input: do the
tables and fields exist, may the person use them, do filters, formulas and display fit? Errors go back to the model
**once** for correction; if the proposal is still invalid, SAFT reports "No valid proposal" and changes nothing. So the
model cannot create anything the person could not also create by hand.

**Good descriptions** say what is counted or summed, what to group and filter by and what the result should look like:
"purchase volume per supplier for 2026, descending, as bars". The assistant answers ambiguous terms ("revenue" in a
warehouse) with a question. It cannot invent what is missing in the data model – then an additional (computed) field
in the table designer helps, e.g. *purchase value* = `round(quantity * purchase_price, 2)`.

### Help assistant

The help assistant answers questions about using SAFT, e.g. “How do I export a table to Excel?”. It answers only from
the manuals the person sees in the online help, in the language of the interface, and refers to the sections; a click
opens the section in the documentation. For questions like “where can I …?” it links the page from the person's menu.
SAFT removes references to sections or pages that do not exist or that the person does not see, as well as external
links. If something is not in
the manuals, it says so and refers to the administration.

- **Conversations** are stored and can be reopened, continued and deleted; each person sees only their own. Only the
  last six messages go to the model, the manuals are cached. The system task **Clean up help conversations and assistant sessions** deletes
  conversations after 180 days without changes (adjustable under [Scheduled tasks](#12-scheduled-tasks)); the help dialog
  shows the period.
- **Permissions:** the person's permissions apply – also in **role simulation**: if the simulated role lacks the
  permission *AI assistant: Help*, the button is missing; otherwise the assistant sees the manuals and tables of that
  role. Conversations and the daily limit belong to the real person.
- **Plugins:** the assistant knows validation rules and fields from plugins through the data model only by name, not
  their exact rule.

### Assistant · Data

The data assistant helps with the records of the current app, e.g. “How do I find bookings without a receipt?”. It has its
own button with a **star** next to **?** (help) in the header when AI is set up, the main switch is on and the person has
the permission *AI assistant: work with data* in the current app.

- **What it can do:** it reads the data model of the app as far as the person may see the tables (with field
  descriptions) and their menu, checks conditions and formulas as for an entry by hand, **counts records** and
  determines **figures** (filled, distinct values, smallest and largest value, total and average) over the records the person may see, and
  answers with an explanation, a **guide** in steps with links to pages of their menu, or a **question** with suggested answers as
  buttons. Above the answer it lists the steps it took (e.g. “Read the data model”, “Checked a condition (2×)”). SAFT
  removes links to pages that do not exist or that the person does not see, and links to the outside.
- **What it cannot do:** it changes nothing by itself and sees no records (rows, names, texts). Figures exist only for
  conditions that can be filtered entirely in the database. The Help tab answers questions about using SAFT.
- **Proposing runs:** if the person asks it to change many records, it puts together a run and presents it as a
  proposal; changes happen only after the person approves it. It may pause running runs from the conversation;
  everything else is decided by the person (see [Assistant runs](#assistant-runs)).
- **Selection card:** if the person means a particular record (“the invoices of the customer Müller”), it shows a
  card with up to 20 hits of a condition, read with the person's permissions; the person chooses with a click. The
  model only learns a reference such as `r1`, never the record. SAFT inserts the key only when a run is proposed
  (parameter “Record”), and approval checks again whether the person sees it.
- **Cards:** numbers appear in the answer as a card with the exact number and the button **Open in the data view**,
  which opens the list with the condition as a filter. If the condition cannot be opened as a filter (because part of
  it is checked in PHP) or the person may no longer see the table, the card shows a note instead of the button. In an
  old session the button follows today's permissions; the number is the one from back then.
- **Personal-data tables:** if a table is marked as *Personal data* in the table designer or the condition reads one
  (e.g. “enrolments whose student is called Meier”), the AI model sees counts from 1 to below the **threshold**
  (default 5) only as “fewer than 5” and neither total and average nor smallest or largest values; 0 and larger counts stay exact. The person sees
  the exact number on the card. This **reduces** the risk that the model learns details about individual people, **but
  does not anonymise**: differences between several counts can still reveal single values. For unmarked tables the
  model sees exact numbers.
- **Budget:** each session has the *token budget per conversation* from the settings; once it is used up, the person
  starts a new session.
- **Flow:** every question is a turn that runs as the work **Assistant answers** (visible under **Work**). The model
  calls tools; SAFT checks every input and runs the tool with the permissions of the person until there is an answer.
  A turn makes at most 12 requests to the model and 20 tool calls; in the last request the model must answer and may
  not call a tool. If the turn still ends at a limit, the chat shows a message and below it the cards produced up to
  then; the person continues asking in the same conversation. The daily limit counts a turn as one request.
- **Sessions** belong to the person and the app in which they were started; they can be reopened, continued and
  deleted under **Sessions**. The system task **Clean up help conversations and assistant sessions** deletes them with
  the same period as the help conversations.
- **Permissions:** the person's permissions in the app apply, also in **role simulation**; there is no special rule for
  the super admin beyond their permissions. The administration of the app grants *AI assistant: work with data* through
  its roles.

### Log and costs

- Every request is recorded in the **activity log** (event **AI assistant**) with person, request text, result
  (proposal, question, error), model and the **tokens** used (input, output, from cache), for the data assistant also
  with the number of tool calls.
- **Costs** are charged by the provider per token; current prices are on its website. Most of the input is the data
  model, which becomes cheaper for follow-up requests thanks to the cache. Costs are controlled by the model (also per assistant), thinking
  depth, the daily limit and the token budget per conversation; a spending limit in the provider account caps them additionally.

> **Outlook:** Organisation-specific terms (e.g. "for us, revenue means the purchase value of receipts") could in future
> be stored as **notes for the AI assistant** in the global settings and sent along with the fixed instructions. Until
> then, meaningful labels and descriptions of tables and fields help.

## 14. Plugins

Plugins extend SAFT with their own pages and functions, e.g. a specialised entry form. They are installed by the
system administration (see [System administration, chapter 7](SYSADMIN_GUIDE.md#7-plugins)); how to write a plugin is
described in the [developer guide](DEVELOPER_GUIDE.md). Plugins are program code with full rights – only have plugins
from a trusted source installed.

**How to recognise parts from plugins:** pages of a plugin carry the label **"Plugin: …"** below the title (with a
puzzle icon; anyone allowed to see this page gets here with one click), dashboard cards carry it below the card.
Buttons in data tables name the plugin in their tooltip, scheduled task types carry the addition "(plugin …)", field
rules under *Further checks* show icon and plugin, formula functions in the formula editor name the plugin in their
tooltip.

The page **Administration › Application › Plugins** (permission *Plugins: view*) lists the installed plugins:

| Column | Meaning |
|---|---|
| **Name**, **Identifier** | name and unique identifier; below it the description, the installation location (file of the plugin class, e.g. `plugins/lager-umbuchung/src/LagerUmbuchungPlugin.php`) and the Composer package. The plugin's permissions start with the identifier |
| **Version** | installed version |
| **Status** | *active*; *resting* if something the plugin needs is missing (see **Dependencies**); *switched off* if the administration has switched it off (see below) |
| **Compatible** | *Yes* if the plugin fits the plugin interface (API) of this installation (or the SAFT version, if it requires one); below it its requirement, e.g. “API ^1.0”; *No* with a hint to what it requires and what is provided; *not specified* if the plugin states nothing. The provided API version is also shown under **Documentation › About SAFT XT** |
| **Permissions** | permissions the plugin brings |
| **Extensions** | which tables the plugin checks changes on, where it shows buttons in data views, and its dashboard tiles, formula functions and validation rules |
| **Dependencies** | whether the tables and fields of the table designer the plugin needs are present (e.g. “4 tables present”), otherwise what is missing; the button next to it opens the complete list with labels and state (present, missing, deactivated). If the plugin requires another plugin (e.g. “Requires plugin: Stock transfer”), it is shown here as well – if that one is switched off or resting, this one rests too |
| **Menu entries** | how many of the suggested entries are already in the menu |

**Putting a new plugin into operation** (permission *Plugins: manage*):

1. **Create menu entries** adopts the plugin's suggestions into the menu, with a new group if needed. Afterwards they
   are ordinary menu entries that you can move and rename under **Menus**.
2. Grant the plugin's permissions under **Roles**; they are listed among the general permissions as
   “<plugin name>: <permission>”. If the plugin works with table designer tables, the role also needs the matching
   data permissions – which ones is stated in the plugin's description.

**Dependencies and protection in the table designer:** tables and fields an installed plugin needs cannot be deleted,
deactivated or renamed in the table designer; for fields the type is fixed as well. The field list marks them with a
puzzle icon, *Deactivate* and *Delete* are greyed out, and the hint names the plugin. Labels, required, display and
rules remain editable. If a plugin lacks something – for example because it was installed before the warehouse demo –,
the page reports **Plugins are resting**: the plugin's buttons and checks do not apply, and its pages show what is
missing.

**Manuals from plugins:** a plugin can ship its own user guide. It appears under **Documentation** as a further tab –
for people with one of the permissions the plugin names for it – and is knowledge for the help assistant. If the plugin
is resting or switched off, the manual disappears. The example plugins *Stock transfer*, *Stock board* and *Music school: planning* each ship one
in four languages. Validation rules from plugins also show in the table designer under **Further checks** what they
require.

**Switching plugins off** (permission *Plugins: manage*): **Switch off** in the plugin's row shuts it down without
removing it – for example for tests or when two plugins overlap in function. The power icon shows the state – green switched on, red
switched off –, its tooltip what a click does. The dialog shows beforehand what goes
away. While a plugin is switched off,

- its pages cannot be reached (not even through a saved address), its tiles disappear from the dashboard and its menu
  entries are hidden;
- its checks of changes, its buttons in data views, validation rules and formula functions do not apply, and scheduled
  tasks of its kinds are skipped;
- plugins that require it rest (the dialog names them);
- permissions, menu entries and data are kept.

**Switch on** restores everything immediately. Take care with plugins that check or complete changes (column
**Extensions**, “Checks changes”): what is entered in the meantime is not checked or completed by the plugin later
either – with the example *Stock transfer*, stock movements book no stock during that time. Every switching off and on
is recorded in the change log. System administration can also switch plugins on the console
([System administration, chapter 7](SYSADMIN_GUIDE.md#7-plugins)).

**What plugins do in data views:** a plugin can show additional buttons above a table or in its rows and check
changes. If it rejects a change, “Action not possible” appears with the plugin's reason and nothing is saved – in the
data view as well as in imports. These checks do not apply while demo data is being loaded.

**Download developer context** (permission *Plugins: manage*): a ZIP file for external developers or AI agents writing
a plugin for this installation – rules, a description of the plugin interface and the schema of the selected tables
(fields, types, select values, relations, formulas, rules), in English. Records, users and credentials are never
included, connected tables only with their fields. Table and field names can still reveal business secrets – only pass
the file on to authorised people. Every download is recorded in the activity log.

**After a plugin has been removed**, its menu entries (hidden) and permissions remain. The page then reports them as
**Leftovers of removed plugins**; **Clean up** deletes the selected items. Menu entries are preselected, permissions
are not: roles lose deleted permissions for good, even if the plugin is installed again later. The dialog names the
roles that still hold each permission. If plugins are only missing temporarily – e.g. after an update without the
development packages – install them again first instead of cleaning up.

> **Example:** the plugin *Stock transfer* (in development and demo installations) extends the warehouse demo: stock
> movements book the stock at the location (issues always negative, receipts positive; a stocktaking sets the last
> count), stock levels can only be changed through stock movements, the form *Transfer* and the “Transfer” button in
> *Stock levels* move goods between locations, and if an item's total stock falls below its minimum stock, a
> notification appears in the bell. The tile *Warehouse: minimum stock* on the dashboard shows the affected items.
> The plugin *Stock board* requires *Stock transfer* and shows the *Stock matrix* (stock per item and location), the *Stock board* (transfer stock by dragging) and the tile *Warehouse: stock by location* as well as two kinds of scheduled tasks (see [chapter 12](#12-scheduled-tasks)). The plugin *Swiss checks* brings the validation rules AHV number, IBAN, UID and postal code as well as the formula
> function `rappen()`.

## 15. Apps (business applications)

An **app** groups what belongs together: tables, menus, reports, table links, roles and scheduled tasks, e.g.
“Warehouse” or “HR”. Each of these objects belongs to exactly one app; users, sign-in, global settings, AI connection,
database connections and the rest of the administration remain shared by all apps. Background and next steps
(switching between apps, own dashboard, moving, packages): [concept](../concept/APPS.md) (in German).

**Administration → Application → Apps** (permissions *Apps: view* and *manage*) lists the apps with the number of their
tables, menus, reports, links, roles and tasks:

| Setting | Meaning |
|---|---|
| Name, description | in all languages |
| Table prefix | put in front of the technical name of new tables, e.g. `hr` → `hr_absences`. Suggested from the name when an app is created; a later change only applies to new tables |
| Version | free text, e.g. “1.2”; included in the export and the file name |
| Icon, sort order | display in lists |

The **Status** column shows *Active*, *Inactive*, *Removal from …* or *Removal failed* (the message as tooltip),
**Installed** the baseline of an installed app and **Notes** lasting warnings such as “Plugin missing: …” or connected
tables without connection.
The action menu (three dots) contains **Data model**, **Interfaces**, **Export …**, **Update …**, deactivate/activate, remove and – only for empty
apps – **Delete**; apps with content are deactivated and removed (below).

**Where the app is chosen – and where it follows:**

| Object | App |
|---|---|
| Table (table designer, import from file, table connector) | chosen when creating; required if there are several apps. Changing the app replaces the prefix in the suggested name |
| Top-level menu entry or menu group | chosen; without an app the entry belongs to the system (e.g. documentation) |
| Menu entry inside a group | app of the group; data entries the app of their table |
| Report | app of its base table |
| Table link | app of the source table |
| Role | chosen (required, see [Roles](#2-roles-and-permissions)); profiles have no app and their own list; *super-admin* and *benutzer* are profiles |
| Scheduled task | for a table: its app; otherwise chosen; system tasks without an app |

When **creating**, the **App** selection is preset with the current app of the title bar (under “View as role” with the
app of the simulated roles) and can be changed: the suggested technical name carries its prefix, the menu group is its
default, and so is the prefix when connecting several tables at once. When **editing**, the object keeps its app; **Copy** on a
role takes the app of the copied role.

**Boundary between apps:** relation fields, table links for reports, “Copy from” and formulas over child tables exist
within one app – across the app boundary only to **shared** tables (interfaces, below). The table designer offers tables
of the same app and shared tables of other apps with their name. When creating, the AI table assistant takes the app
from the text (otherwise the chosen one) and only uses menu groups of that app; it sets relations to tables of that app or to shared tables of other apps (display
only shared fields); when adjusting, it only sees
the app of the table. The administration lists – table designer, table connector, table links, roles, menus, document templates and scheduled
tasks – choose the app in the **App** select above the table, as wide as the table (order as on the “Apps” page, with the
number of entries); the current app of the
title bar is preselected. Menus and tasks also have “System” (entries without an app), all lists “All” with the
column “App”.

**Interfaces:** An app can **share** individual tables with all other apps – read only. In the table designer (edit
table, section **Interface**) switch on “Share with other apps” and choose the **shared fields** (suggested: the
searchable ones; the ID always belongs to them). Other apps can then:

- refer to the table with a **relation field** (in the choice “Item (Warehouse)”); only shared fields are available as
  display fields,
- fetch a shared value into their own table with **“Copy from”**,
- use the shared fields in **reports** through a relation field or a table link – without read permission on the other
  table; from there it does not lead further into the other app, and it is not offered as a base table,
- create **table links** to the table (target field: ID or a shared unique field; the choice names the app).

Creating, changing or deleting in the other app's table is not possible through the interface; there are no totals over
child tables of another app, and “Details” only offers tables of the own app. The shared fields are visible in relations
to everyone who sees the own record; opening the other table itself (list, preview) needs its read permission – granted
in the role in the section “Shared tables of other apps”.

What another app uses – relation fields, table links, fields in its reports – is a **contract**: the table cannot be deactivated, deleted, moved to another app or withdrawn
from sharing, used fields cannot be deleted, renamed, changed in type or deselected (the switch is then locked, used
fields are listed as “Permanently shared” above the choice, the section names the users); an app with a used interface
cannot be removed. Taking an unused field out of the sharing raises the **version** of the app's interface. If the
sharing app is **deactivated**, the referring fields show “not available” and the choice stays empty, reports report “currently not available” (the super admin still sees the values); the confirmation when deactivating points this out. On the **Apps** page the column
**Interfaces** shows the number of shared tables and the action **Interfaces** (dots menu) what the app shares, who uses
it and what it uses from other apps itself.

**Access and current app:** a person has access to an app if they have a role of that app or – through any role or
directly – data permissions on one of its tables or permissions of a plugin of that app; the super admin has all apps.
With several apps the **switcher** appears at the top (see [user guide](USER_GUIDE.md#switching-apps)). The current
app determines:

- **Navigation:** system entries (dashboard, documentation, reports, administration) and the menus of that app.
- **Dashboard:** layout per app; report cards only in their app.
- **Reports:** list and base tables in the editor from that app. The permissions *Reports: view, create, edit, delete,
  assistant* apply per app – through a role of that app or a profile (role without an app).
- **Documentation and help assistant:** the general manuals, the app's manual and the manuals of its plugins; with
  “Help assistant knows the data model” only the tables of that app.

**Manual of an app:** on the **Apps** page, **“Manual”** uploads one Markdown file per language (replace or remove); if a
language is missing, German is used. Level 2 and 3 headings form the table of contents. The “Shop” demo comes with a
manual. For an existing language the dialog shows size and last change, plus **“View”** (opens the documentation on this
app’s tab in that language, even if it is not the current app) and **“Download”** (file `<prefix>-<language>.md` to
edit and upload again; recorded in the activity log).

**Plugins:** a plugin belongs to the app that holds all tables it needs (e.g. the warehouse plugins to the app with the
warehouse tables); plugins without tables apply to all apps. Their manuals appear only in their app.

**Move to another app:** tables change app together with their menu entries, reports (with that base table), table
links and tasks; data, files and technical names stay unchanged. Three ways lead to the same dialog:

- **Table designer:** tick tables, bulk action **“Move to another app”**.
- **Menus:** on a top-level group **“Move group to another app”** – the whole group moves with all tables in it.
- **Apps:** on an app **“Move tables …”**, e.g. to split “Existing data”.

In the dialog you choose the target app. The state after moving is checked: references within the selection are fine;
if a relation, table link or report would reach across the app boundary, the dialog names it and does not move.
**“Add connected tables”** adds everything that belongs together to the selection. Menu entries go into a group of the
target app (default: a new group with the name of the current one); empty groups of the old app are removed. For each
role with permissions on the tables you choose: **new role in the target app** (default, name with the target app's
prefix, e.g. `vertrieb-lager`), transfer to an existing role of the target app – both with the members, so nobody loses
access – or remove the permissions. Moving is recorded in the activity log. Moving requires “Apps: manage” in the current and in the target app; only apps in which you have the permission are offered as targets.

**Data model:** shows the diagram of all tables of the app with their relations (like the “Data model” page of a menu
group, with “Show fields”); only tables you may read appear.

**Design app:** On the page **Design app** the assistant in *Design* mode drafts the data model of an app in a
conversation – for a new app or as an addition to an existing one. It needs a configured AI provider and the AI
assistant switched on (see [chapter 13](#13-ai-functions)); without both, business concept and draft stay visible and
a note appears above the preview.

- **Opening:** **"Design a new app"** at the top of the Apps page (permission *AI assistant: App designer*, through a
  profile) or the row action **"Design"** of an app (app permission *AI assistant: design the app*, plus creating
  tables in that app). After the update every role of an app that has *AI assistant: Table designer* has the app
  permission.
- **Layout:** On the left are the **steps** *Data model*, *Reports*, *Menus*, *Roles*, *Automation*, *Document templates* and
  *Test data* with their state (open, draft, proposal ready, created; before a new app is created "after creating"), the **business concept** and, for a new app, the **drafts**. On the right is the preview of the chosen step,
  next to it the conversation in a panel that the **Assistant** button opens and closes.
- **Business concept:** **"Add business concept"** or **"Replace business concept"** takes Markdown text or a file
  (Markdown `.md`, text `.txt` or Word `.docx`); the file fills the text field, and you can adjust the text before
  saving. At most 60,000 characters (about 20 pages); above that SAFT refuses. Every save is a new **version**; the
  page shows the current one with date and person, older ones under "… versions"; **"Enlarge"** on the
  card shows the concept full screen. The concept belongs to the app:
  everyone with *AI assistant: design the app* in that app sees and replaces it. For a new app it first belongs to
  the draft and passes to the app when it is created. The original file is part of the backup. The business concept
  goes to the AI provider with every question (see [privacy](#what-is-transmitted--privacy)) – do not put personal
  data into it.
- **Conversation:** You describe the app or what is missing, e.g. "course management with courses, participants and
  registrations" or "projects need a budget". The assistant builds the data model **table by table**: name, prefix
  and icon of the app, tables with fields, types, select values, relations (within the draft, to tables of the app or
  to shared tables of other apps), file fields, computed fields and table rules. After each building block SAFT checks
  the draft as when installing and returns errors to the assistant. Once everything is valid, it presents a
  **proposal**; below its answer it says what will be created (e.g. "2 tables, 5 fields"). Further wishes change the
  draft; the proposal applies only to the state it checked. Each question runs as the [job](#jobs) **Assistant
  answers**; you may reload or leave the page.
- **Data model step:** It works on the data model only. If you ask here for reports, roles, menus or templates, the
  assistant points to the matching step and does not change the draft for it. New tables go into the app's menu group
  automatically.
- **Steps after the data model:** *Reports*, *Menus*, *Roles*, *Automation* and *Document templates* are available as soon as the
  app exists – also for installed or hand-built apps. Each step has its own conversation (the page opens your last one
  for the app and step), knows the business concept and the state of the app from the database and does only what you
  ask for; if you ask in general ("Which roles does the app need?"), it suggests first and lets you choose. Once the
  draft is checked, it makes a **proposal**; the preview shows it with the **planned steps**, and the step's button
  applies it as a work item – with a backup first and as a local customisation, as when extending. New and renamed
  menu entries are translated on the way. If the proposal no longer fits after a change to the app, SAFT does not
  apply it.
- **Reports** (plus *Reports: create* in the app): the assistant has each report built by the report assistant; the
  preview names base table, rows, values and visualisation. **"Create reports"** creates them shared, with an entry in
  the app's "Reports" submenu. At most five per proposal; existing reports stay unchanged.
- **Menus** (plus *Menus: edit*, for new groups also *Menus: create*): new groups, move, reorder and rename the app's
  entries and change their icon. The preview shows the menu tree today and after applying, with marks (new, moved,
  renamed, reordered, icon); moving is marked as risky because people then find the entry elsewhere. System menus such
  as "Reports" can only be moved and reordered. Deleting, deactivating, changing target or permission and menus of
  other apps are done in the menu editor. Roles keep hiding the same entries afterwards. **"Apply menus"**.
- **Roles** (plus *Roles: create* in the app): only **new** roles, with rights per table, further business rights
  (view reports, generate and send documents, own automations, runs and plugin rights of the app, My reports, help and
  data assistant), hidden menu entries and **row access** for seeing and for changing (e.g. "only projects the
  signed-in person is responsible for" = `responsible.user = user()`). You must be allowed to grant every right, as in
  the role form; SAFT checks this for the proposal and again when applying. Rights to design and administer, and
  changes to existing roles, are done in the role form. The name of a new role must not yet be taken anywhere in the
  installation. The preview shows per role tables and actions, further rights, hidden entries and the row access as a
  sentence. **"Create roles"** creates them **without members**; you assign people in the app's member list.
- **Automation** (plus *Processes: manage* in the app): the assistant proposes **copies of the
  [supplied patterns](#supplied-patterns)** for tables of the app ("Request approval", "Request information",
  "Remind me", "Acknowledge") – with the responsible (role of the app, person chosen at start or starting person), deadline in days,
  group and a short description of what the copy is for in this app. It also orders runs and processes into
  **[groups](#overview-and-groups)**: new groups, renaming, describing and reordering existing ones and moving existing
  runs and processes into them; rules have no group. If you ask in general ("What automation does the app need?"), it
  first suggests patterns per table and lets you choose. The preview names the kind (run, process) in every row, the
  key facts of copies and, collapsible, **"What the process does"** in sentences. **"Create automation"** creates the
  copies **inactive and without approval** and translates names and descriptions; you check, approve and activate them
  on the page of the process and grant start rights there or in the role form. The step changes existing rules, runs
  and processes only in their group, never in content; it deletes, deactivates and approves nothing. At most twelve
  entries per proposal.
  Where no pattern fits, the assistant builds **rules, runs and processes from your words**, one after the other with
  the same building blocks and the same check as the assistants on the pages of rules, runs and processes (trigger or
  selection, parameters, steps). What fails the check does not get into the draft. The preview shows kind and name of
  every entry, its description and, collapsible, **"What the rule / run / process does"**. Responsible is always a role,
  the starting person or a person field, never a fixed person; a schedule is not part of it and is set up after the
  approval. At most three rules, runs and processes from words per proposal. SAFT forms the key from the name; if you
  name one yourself, it is used when it is valid and still free. Otherwise the assistant says why not and which one
  applies. If you also have *Roles: edit*, the assistant also proposes **start rights per role**: for a run, a process
  or a rule with a button, also for a new one from the same proposal, or for a whole group (like ["May
  start"](#start-permissions-and-who-may-do-what)). It only adds rights, takes none away and creates no role; if the
  role already has the right or has no members yet, the row says so as a note. A start right approves nothing:
  starting is possible only once you have approved and activated the definition.
- **Document templates** (plus *Documents: manage* in the app): the assistant collects the documents you want and has
  the **template assistant** write each template – from the conversation and the business concept: recipient, text
  with placeholders, positions from a child table, file name and, if you want them sent, the e-mail (to, subject,
  text). Base table and, if wanted, the file field (a file field of the base table that takes a PDF) come with it. The
  preview shows a summary per template (recipient, number of placeholders, positions, e-mail), the note of the template
  assistant and, under **"View content"**, the source. Each template costs one request of the template assistant; the
  design assistant only sees the summary, never the content. **"Create templates"** creates them **inactive**; you
  check them in the template editor with a sample record and activate them there.
- **Test data** (plus *create* per table): the assistant fills tables of the app with **invented** records that fit
  the business concept, so that reports, templates and runs can be tried out. The step is a **form**, not a
  conversation: the tables are listed in the order SAFT computes (targets of links first), with a checkbox, existing
  test data and **number** (default 10, at most 50 per table and 300 per pass); plus a **hint for the AI** (e.g.
  "projects from 2026, most of them running"). Only a table **without records** (not even in the recycle bin) other
  than test data can be chosen – no mixing with real data. A blocked table names the reason: records present,
  permission missing, required link without target or required links in a circle. **"Create test data"** runs as the
  work **Create test data**: the AI only invents values, dates spread over the last twelve and the next six months,
  choices (e.g. a status) spread, names and addresses invented. **SAFT sets the links** – to test data of the target
  table, otherwise to existing records you can see (e.g. the master data of a table *Status*); person fields get you,
  number sequences are assigned by SAFT. Every record is checked and saved as by hand (required fields, table rules,
  plugins, row access, change log); faulty rows go back to the AI once for correction, what still fails is skipped and
  listed under "… rows skipped". The list of a table shows **"Contains N test records from “Design app”"**, the
  record "Test record from “Design app”". **"Remove test data"** (plus *delete* per table) deletes all test data of the
  app **permanently**, also from the recycle bin and also edited ones; a test record that a real record now points to
  is kept and reported. Master data that were linked to stay untouched.
- **Last applied:** if a step's draft is empty, the preview shows the last applied proposal with "Last applied on …" –
  for the data model the created tables and fields (for a new app with diagram), for templates with a link into the
  template editor. The Menus step shows today's menu tree instead.
- **New app:** The preview shows name and prefix, the data model as a diagram and per table the fields with type,
  relation (`→ table`), formula (`= …`) or select values. **Nothing is created in the database.** **"Create app"**
  asks for name and prefix (a different prefix renames the tables), translates the labels into the other languages and
  creates the app: tables, detail tables, menu with data model and a **business role** with all permissions on the
  new tables. The app is then **active**, you switch into it and land on its page "Design app". Whoever is not super
  admin receives the business role. If translation fails, the app is created anyway and a note gives the reason.
- **Extending an existing app:** The assistant **only adds** – new tables and new fields on existing tables (e.g. a
  sum over the new child table). Changing, renaming and removing are done in the table designer. The preview shows
  only what is new and the **planned steps**. **"Apply additions"** backs up the app, translates only the new labels
  and creates tables and fields; the message says what is new, e.g. "App extended: 2 tables, 1 field." The additions
  count as a local adjustment: a later update of the app keeps them. If the app has changed since the proposal, SAFT
  does not apply it; then ask the assistant to check it again.
- **Applying** runs as the job **Apply data model** (translate, then create) with progress on the page. The button of
  the same name below the proposal in the conversation opens the same dialog.
- **Drafts:** A session is seen only by the person who started it. For a new app your drafts are on the left; **New
  draft** starts over, the bin deletes the conversation, draft and business concept of the draft. For an existing app
  the page opens your last conversation about this app. Open drafts from the former "Design with AI" appear here as
  drafts after the update, with a note; their report wishes are dropped.
- **Afterwards** you change the app like any other – by hand in the table designer or per table with **"Adjust with
  AI"**, reports with the assistant in the report editor. It knows the app's business concept if you have *AI
  assistant: design the app* there, and creates a report described in it when you ask for it – one per request.
- **Privacy and cost:** The AI receives your description, the business concept, the draft, the names of the tables
  and fields of the app and the structure of shared tables of other apps – never records. Business concept and state
  of the app are cached, which makes follow-up questions cheaper. Each question counts towards the daily limit and is
  recorded in the activity log.

**Export:** downloads the app as an **app definition** (file `<prefix>-<version>.saft-app.json`, format `saft-app/1`;
permission *Apps: export*). Always included are the tables with fields, rules and details, the table links and the
menus of the app; optional are reports (shared and own), roles with permissions, scheduled tasks, document templates, rules, runs and processes and the manual. Never
included are records, the letterhead, credentials of database connections (connected tables only as a reference), system menus,
profiles (roles without an app) and system tasks. Every object carries its stable key so that an installed app can be updated later.
SAFT checks the file for consistency before downloading; the export is recorded in the change log. In reports, “created/changed at and by” are included; filters on **specific people** – also on user fields – are not exported (users exist only in this installation), “is me”, “is empty” and “is not empty” remain. User fields are included as a field type, never with values. If the app contains user fields, the package names the minimum SAFT version (`saft_min`, 0.12.0); a package for a newer version is rejected with a message. **Rules, runs and processes** are included with their **approved version** (from SAFT 0.18.0, `saft_min`); the dialog names a definition without approval below the selection and leaves it out, personal definitions and proposals of the assistant are never included. **Interfaces:**
shares of tables and fields and the version of the interface are included. What the app uses from other apps is listed
under `requires` (app, version, tables, used fields). Roles only take the read permission on shared tables of other
apps along; other permissions outside the app do not belong to the definition.

**Install:** **“Install app …”** at the top of the page (permission *Apps: install*) uploads such a file and shows a
**preview**: name, version and prefix, what will be created, obstacles (red) – e.g. if the app or a table of the same
name already exists –, notes (yellow) and the diagram of the tables. It is installed as:

- **new app (as exported)** – with the same stable keys so that it can be updated later; an app that is already
  installed is refused.
- **copy (new name and prefix)** – e.g. a test copy on the same system: the tables get the new prefix
  (`lager_artikel` → `lager2_artikel`), as do all references to them (relations, totals in formulas, reports, menus,
  data permissions of roles, base table and sections such as `{{#lager_positionen}}` in document templates); all keys
  are new.

The app is created **deactivated** – check it, then activate. Rules, runs and processes are created **inactive and not approved** – check them and approve them under *Automation*; the result names check errors as notes. Their start permissions come with the roles; if a role receives the prefix, the recipients in the flows follow it. If the key of a rule, run or process (e.g. `mahnlauf`) already exists in another app, this prevents the installation; a copy puts the new prefix in front (`lager2_mahnlauf`), also in calls of other processes and the start permissions. System permissions in a role of the package are not taken over (note in the preview, when updating in the
change plan). If a role name is already taken, the role gets the prefix
of the app (e.g. `vertrieb-lager2`); reports belong to the installing person; file fields come without files. Missing
plugins do not prevent installing; the **Notes** column names them until they are installed. **Connected tables** are
created inactive: if a database connection of the same name exists, they are assigned to it and compared with the
database, otherwise they stay without connection (see [table connector](#10-table-connector), “Without connection”).
If creating fails halfway, the app stays deactivated and can be taken down with “Remove …”. The installed state is
saved as the **baseline** (column **Installed**, e.g. “Installed: 1.2 on 20.11.2026”) – the basis for updating later.
Installing is recorded in the change log.

**Required interfaces:** if the app uses tables of other apps, the preview lists them under “Uses interfaces of other
apps” (e.g. “Warehouse › lager_artikel (fields: artikelnummer, bezeichnung)”). If such a table is missing or it or a
used field is not shared, installing is prevented – install or share the other app first. If the other app is
deactivated or its interface has a different version (but the fields are there), there is only a note. A copy keeps
referring to the same table of the other app; it takes its own shares along, with version 1.

**Update:** You bring an installed app to the state of a newer file of the same app with **“Update …”** (action menu
of the app, permission *Apps: update*). How it fits together:

```
Development (source) ──Export──▶ file 1.0 ──“Install app”, new app──▶ Production
        │ develop further                                             ▲
        └──────────────Export──▶ file 1.1 ────────“Update …”───────────┘
```

- SAFT recognises **the same app** by the **app key**, every object (table, field, report, menu, role …) by its own
  key – not by its name. A renamed field thus stays the same field, the data is kept.
- Only an app that **comes from the same source** can therefore be updated: installed as “new app (as exported)”, with
  the same keys. A **copy** (new name and prefix) gets new keys and is an independent app afterwards – it can only be
  updated from its own exports, never the original from a copy or vice versa. Developing a test version that later
  updates the original needs a second system (test) on which the app is installed as a new app.
- **Never change keys by hand:** if you replace the app key in the file, all tables of the file appear as new and all
  tables of the installed app as “removed in the package” – updating would deactivate them or (on choice) delete them
  with their data.

**The change plan** compares three states: the **baseline** (state of the last install or update, column “Installed”),
the **current state** in SAFT and the **package**. What only the package changes is taken over; what was only adjusted
in SAFT stays; if both changed the same property differently, it is a **conflict** – not preselected, without a choice
the state in SAFT stays. Tables and fields created in SAFT since the baseline and missing in the package are listed under
“Only in SAFT, stays unchanged” and are never removed. An app without a baseline (created here) can be updated as well;
then every difference is a conflict.

**Rules, runs and processes when updating:** If the package changes a flow, a new version is created as a **draft**; the approved version keeps running until someone approves the draft. If a definition is missing from the package, it is deactivated (preselected); deleting is a separate, destructive step and blocked while instances are open – instances and log remain even then. A definition with the same key in SAFT is taken over as described below. **Specific people** as recipients only apply in one installation: the export leaves them out (the dialog names the definitions concerned), when installing you choose the recipients again, and when updating the people of your installation stay at their step.

**Same name in SAFT:** If the package brings a table, field, role or menu entry that already exists in SAFT under the
same name (created by hand, not from the package), the object is **taken over** (step “already exists in SAFT – take
over”, safe, preselected): it receives the app’s key, data and references (row access, formulas, reports) stay. Further
differences – such as label, required, choices or a role’s permissions – appear as a conflict; without a choice the
state in SAFT stays. If a field of the same name does not fit (different type, link to another table, settings the data
cannot take) or a table of the same name belongs to another app, the update is **blocked**: the plan names the reason
under “Not possible”, nothing is run and nothing is backed up. Rename the field in SAFT and update again. If the name of
a new role exists outside the app, it receives the app’s prefix, as when installing.

The **preview** names versions, obstacles (e.g. file of another app, missing interface) and notes (e.g. no newer
version) and lists the steps with their rating:

| Rating | Meaning | Examples |
|---|---|---|
| safe (preselected) | no data affected | new table or field, label, properties, new choices, order |
| risky (preselected) | existing data or processes affected, nothing is lost | type change with values, technical name, required or unique with existing data, field rules that existing values violate, formula, dropped choices, table rules, deactivating; revoking permissions of a role (with number of people), renaming a role, menu into another group, target of a table link, switching on writing to a connected table; removing a report, menu, table link, task or role without members |
| destructive (not preselected) | data or access is lost | deleting a field or table with data, removing a role with members – only with an additional confirmation |

If a field or table with data is missing in the package, it is first only **deactivated** (data kept); deleting is a
separate step. Without data it is deleted directly. **Not possible** (with a reason) are changes the table designer
would refuse – e.g. a type change that would lose values (e.g. “1 value is longer than 30 characters”) – and changes to
interfaces other apps use. **Table links, reports, menus, roles, tasks, document templates, manual and connected tables** are updated as well – per property (e.g.
“Report …: name A → B”, “Menu …: group A → B”, “Role …: permissions: + …, − …”):

- **Roles:** permissions and hidden menus change as a difference; permissions outside the app stay. A new role whose
  name is already taken gets the prefix of the app.
- **Reports:** new ones belong to the updating person; personal reports of others stay untouched.
- **Menus:** the group is recognised by its key – a renamed group does not move its entries.
- **Document templates:** content, recipient, file name, storage and active per property. A template removed in the
  package is deleted; documents already generated stay with their records (note with the count).
- **Not possible** is removing a table link a remaining report uses or a menu group with remaining entries, as well as a
  task of an unknown type (e.g. from a missing plugin) or without its table or connection.
- **Connected tables:** only the SAFT side (labels, properties of the columns, write permissions, export); updating does
  not change source, connection and key (note). If one is missing in the package, it is only deactivated.

If there is nothing to do, the button is **“Close”** – nothing is backed up and no new baseline is saved.

**Running:** a backup is made first; then the selected steps run through the operations of the table designer with all
protection rules (connected tables, new tables and fields, changes, sharing, table links, reports, menus, roles, tasks, document templates, manual,
finally removing, deactivating and deleting). Afterwards the package is
the new baseline and its version the version of the app. If a step fails, updating stops and reports how many steps
have already been run and where the backup is; choosing the same file again shows only the rest. Updating is recorded
in the change log.

**Deactivate and activate:** in the action menu (three dots) of an app; permission *Apps: manage*. A deactivated app
disappears for everyone except the super admin: no longer in the switcher, no menus, reports or cards, no access to its
tables (not via links, reports or export either); its scheduled tasks are skipped (with a note). Data, roles and
permissions stay unchanged – activating restores everything. The super admin sees it in the switcher marked
“(inactive)”, e.g. to build a new app before releasing it.

**Remove (with content):** only the **super admin** – there is no permission for it, so it cannot be granted to any
role – and only for a **deactivated** app. **“Remove …”** in the action menu asks twice:

1. **Overview:** what is deleted permanently (tables with number of records and their files, table connector
   connections – the external table stays –, menu entries, reports, table links, tasks, roles with number of people,
   manual), who will no longer have any app, and what prevents the removal (e.g. plugins that need tables of the app –
   they must be uninstalled first). Tick “checked”.
2. **Confirm:** type the name of the app.

The removal is then only **scheduled**: it runs no earlier than **10 minutes** later – automatically with a scheduler,
without cron (e.g. web hosting) via **“Remove now”**, which appears once the time has passed. Until then **“Cancel
removal”** withdraws it; the app can only be activated after cancelling. When running, SAFT first backs up database and
files (like `db:backup`, name of the backup in the message), then deletes tasks, reports, links, menus, roles, tables
with data and files, the manual and the app; the current app and dashboard layout of people are cleaned up. If a step
fails, the scheduled removal stays with the message (status *Removal failed*); a new attempt continues. Scheduling,
cancelling and removing are recorded in the change log.

**Backups per app:** **“Backups”** in the action menu of an app (permission *Apps: back up*) lists the backups of
this app's data: time, kind (scheduled, manual, before update, before removal, before restore), records, files, size, SAFT version and
who made the backup. A backup contains all table designer tables of the app with their records (including the trash),
the records and contents of their files and generated documents, and the structure of the app for comparison – but not
computed fields (they are recomputed), connected tables, snapshots, the change log or other apps. Format
`saft-appdata/1`, one ZIP file per backup under `storage/backups/apps/<id of the app>/`, readable only by the web
server.

- **“Back up now”** starts the backup as a [job](#jobs); small apps are done after a few seconds, otherwise the job's
  page opens with the progress.
- **During the backup the app is read-only for everyone:** reading, reports and export continue; whoever saves gets
  “The app is being backed up …” and saves again after the backup – the entries stay in the form. Nobody changes the
  app's structure (tables, fields) during that time, imports, bulk edits and other writing jobs of the app do not
  start, its tasks run at their next time. Other apps are not affected. If a writing job of the app is already running
  at the start, the backup does not begin.
- **Download** and **Delete** only for the super admin: the backups contain all personal data of the app. Both are
  recorded in the change log.
- **Scheduled** via the task [Back up app](#12-scheduled-tasks) (by default daily for all apps). **Before update and
  removal** SAFT additionally makes a backup of the app besides the full backup.
- **Retention:** scheduled backups according to the task's values, the others per app at least 5 and otherwise 90 days.

**Restore** (super admin only) resets the app data to the state of a backup. Work in other apps since the backup is
kept, as are the structure of the app, the change log and the number sequence counters.

1. **“Restore …”** on a backup first checks without changing anything (for large apps on the job page, from where
   **“Open preview”** leads back). The **preview** shows per table the records today and in the backup and how many
   will change, come back (permanently deleted since) and be deleted (new since), plus notes and the **changes since the
   backup** per person and table – this work will be lost. Tick “checked”.
2. **Confirm:** note on the lock, who wrote in the app in the last 15 minutes, type the name of the app.

Process and rules:

- **The app is locked for everyone during the restore**, including the super admin: its tables show “Restore
  running”, its menu entries are hidden, reports and tiles on its data state the reason, also in other apps. If an
  import or another writing job of the app is still running, the restore waits for it for up to 10 minutes.
- **The current state is backed up first** (kind “before restore”). If restoring fails or the job is cancelled, SAFT
  restores this state automatically; the job then ends with “failed, the previous state has been restored”. If that
  fails too, the app stays locked, the super admins get a message, and system administration restores a backup with
  `app:restore … --recover`.
- **Reconcile instead of replace:** records are changed, inserted or deleted by their number (id); identical ones stay
  untouched. References of other apps to existing records are therefore kept. If another app (or a table new since)
  refers to a record that would be deleted, the restore is not possible – the preview names the place. If the backup
  refers to a record of another app that no longer exists, the reference is emptied and listed in the report.
- **Structure changed since:** fields are matched by their key, renamed ones find their values. Removed fields and
  tables are dropped, new fields keep their value in existing records. Obstacles are a required field new since for
  returning records, values that no longer fit the field type, and duplicates in a field that is unique since.
- **Without rules and notifications:** it is a restore, not a business change. Defaults, plugin checks, e-mails and
  webhooks do not run; computed fields are recomputed afterwards. New records never get a number that was already
  used; number sequences do not go back.
- **Log:** per table one entry “restored from backup …” with the counts, shown in each record's history as a line
  “Restored from backup of …”. **Undo** in the history and for bulk changes is no longer possible for entries before
  the restore. The job page shows the report.
- Files come back if the backup contains them; files without an entry are removed later by *Clean up files*.

Older full backups from before app backups can only be used by hand:
restore them into an empty helper database, point SAFT to it and back up the app there.

**After the update:** existing installations get an app “Existing data” with all existing tables, menus, reports,
roles and tasks; system menus, profiles and system tasks stay without an app. New installations start without an
app; the demo data create one app each (Shop, Warehouse, Research). “Existing data” can be split with “Move to another app” (above).

**Row access in the Music school demo:** The *Music school* demo (from version 1.7) shows row access with a complete
example. The table *Teachers* has the user field **User account**; the role **Lehrperson** (teacher) sees only its own
courses (`lehrperson.benutzer = user()`), their lessons, enrolments and attendance (`master(…)`), the students enrolled
in them (`exists(musikschule_anmeldungen, …)`) and its own teacher record; it may record attendance and does not see
invoices, payments, rental contracts or contact persons. From version 1.8 the role also has the permissions
*Timetable* and *Record attendance* of the plugin *Music school: planning*; both pages then show only the teacher's own
teaching. The demo seeder creates one user per teacher,
`firstname.lastname@musikschule.example`, with the roles *benutzer* and *Lehrperson*, and enters it in the teacher's
record. From version 1.17 there is also the role *Schulleitung* (school management) with the user
`schulleitung@musikschule.example`: it reads everything, maintains the teaching plan (courses, lessons, teachers,
rooms, semesters), sees the finances read-only and decides on payment deferrals. The password comes from `DEMO_USER_PASSWORD` in `.env` ([sysadmin guide](SYSADMIN_GUIDE.md)), otherwise it is
random. Without signing in as a teacher: **View as role …** with *Lehrperson* and as person e.g. *Luca Moretti*
(see *View as role and person* in [chapter 2](#2-roles-and-permissions)).

## 16. Documents

SAFT generates documents such as invoices and letters as PDF. Design and content are separate:

- **Letterhead** (**Administration → Application → Letterhead**): background or header with logo, font, colours,
  margins and sender – once for the installation, per app with deviations if needed.
- **Document templates** (**Administration → Application → Document templates**): what is on the letterhead –
  recipient, subject, items, totals, texts – with placeholders for the fields of a record.

Documents are created in a record's row with the icon **“Create document”** – by persons with the permission
*Documents: generate* in the app (see [user guide, section 4.10](USER_GUIDE.md#410-creating-documents)).
For several records at once they select the rows with checkboxes and **“Create documents”** in the table header – one
PDF with all documents or a ZIP. This runs as a [job](#jobs) without a limit; the system administration can set one with
`DOCUMENTS_BATCH_MAX`.

### Letterhead

**Who it applies to:** At the top, under **Letterhead for**, choose either **All apps (installation)** or an app. The
installation's letterhead applies to all apps. An app only sets its **deviations**: empty fields take the installation
value shown in grey – for example, the music school can have its own logo and take everything else. **Remove
deviations** (only for an app) deletes the app's settings and files; the installation's letterhead then applies again.
When an app is removed, its letterhead is deleted with it.

**Permissions:** The installation's letterhead can be changed by anyone with *Global settings: edit*; an app's
letterhead by anyone with the permission *Documents: manage* in that app (through a role of the app, see
[chapter 15](#15-apps-business-applications)).

| Section | Settings |
|---|---|
| **Letterhead** | **Letterhead first page (PDF)** and **Letterhead following pages (PDF)**; without a PDF, **Logo** and **Logo height** |
| **Font and colours** | House font **regular**, **bold** and **italic** (.ttf); **Primary colour**, **Secondary colour**, **Text colour** |
| **Page layout** | Margins in mm for **First page** and **Following pages**; **Address field** left or right; **Sender line** |
| **Sender** | Company, address, VAT number, IBAN, contact – appear in the header and are available to templates as placeholders. Below, **For the QR bill**: street, house number, postcode, town, country and QR-IBAN (see [QR bill](#qr-bill)) |
| **Archiving** | **PDF/A-3b** (on by default); for an app: *as installation*, *on* or *off* |

### Letterhead as PDF

The letterhead is most accurate when it comes ready-designed as a PDF (e.g. from InDesign, Affinity or Word). SAFT
places it under every page: page 1 of the file under the first page, page 2 under the following pages. A separate
file for the following pages replaces page 2; without either, the following pages stay blank. When saving, SAFT checks
the file: a PDF that cannot be read (e.g. encrypted) is rejected; a note appears if it is not A4 or – with PDF/A –
probably contains transparency (shadows, semi-transparent areas). Export such a letterhead without transparency, e.g.
as PDF/X-1a or PDF/A.

The **margins** in the page layout determine where the text goes – choose them so that it does not run into the logo,
lines or footer of the letterhead. SAFT places the footer with **Page x / y** at the bottom right.

### Without a letterhead PDF: header with logo

Without a PDF, SAFT puts a simple **header** with logo and sender (company, address, contact) on the first page – on
the side **opposite the address field**: address field on the right (Switzerland), header on the left; address field
on the left (DIN 5008), header on the right. If the header reaches lower than the top margin, the content starts below
it.

- **Logo:** SVG, PNG or JPEG, at most 1 MB. An SVG is cleaned when saved (no scripts and no external references);
  convert text in it to paths, otherwise it appears in the default font. Crop empty space around the artwork first,
  otherwise the logo is not aligned with the sender. SAFT embeds large images reduced to 1000 pixels wide.
- **Logo height:** 5 to 40 mm, default 15 mm. The width follows from the aspect ratio, at most 80 mm – a wider logo
  is reduced accordingly.
- PNG and GIF logos need the PHP extension **gd**; if it is missing on the server, a note appears when saving (see
  [Appendix C, section 1](INSTALL_PRODUCTION.md#1-what-the-server-must-offer)).

### Font, colours and address field

- **House font:** TrueType file (.ttf); its licence must allow embedding in PDFs. SAFT checks on upload whether the
  file can be used. Bold and italic are optional – if they are missing, the regular font appears. Without a house
  font: DejaVu Sans.
- **Colours:** The **primary colour** colours titles and table headers, the **secondary colour** the sender line,
  lines, footer and small texts, the **text colour** the body text.
- **Address field:** at a fixed position for window envelopes – **left** according to DIN 5008 (20 mm from the left,
  45 mm from the top edge), **right** according to Swiss practice (118 mm and 50 mm). Above it, the **sender line** is
  shown in small print; if left empty, SAFT forms it from company and address. The content starts below the address
  field.

### PDF/A and sample page

**PDF/A-3b** is the format for long-term archiving: fonts embedded, colour profile included, nothing from the
internet. It is preset for the installation and can be changed per app.

**Sample page** (top right) downloads a PDF from the **saved** state – save first, then check. It shows the address
field, font, colours, a table of items over two pages (with repeated table header) and dummy text, so that the first
page and the following pages can be seen.

### Document templates

A template belongs to an **app** and a **base table**, e.g. “Invoice” to *Receipts*. The list shows the templates of the app chosen in the **App** select above it;
**Replicate** creates a copy to adapt. The demo apps come with one template each: **Rechnung** (invoice) in the guitar
shop and **Semesterrechnung** (semester invoice) in the music school. When an app or the base table is deleted, its templates are deleted with it.

| Field | Meaning |
|---|---|
| **Name** | unique per app |
| **App**, **Base table** | The template applies to records of this table; its child tables (e.g. items) are available in it |
| **Starting point** | only when creating: *Empty*, *Letter*, *Invoice* or *Data sheet (all fields)*. SAFT builds it from the fields of the base table as soon as it is chosen – *Invoice* takes the first child table as items and computed amounts as totals |
| **File name** | without `.pdf`, with placeholders, e.g. `Invoice-{{belegnummer}}`; SAFT replaces characters that file systems do not allow |
| **Language from field** | a field containing `de`, `en`, `fr` or `it` (e.g. correspondence language); numbers, dates and selection values then appear in this language. Empty: the language of the person. The template's fixed text stays as it is |
| **Store in file field** | a file field of the base table that allows PDF: when creating, “Store in field …” is preselected and the document is added to the record as a new, write-protected file (storing also needs the permission to edit the record). Empty: download only |
| **Formats** | **PDF** (default), **Word (DOCX)** or **PDF and Word**. With both, the format is chosen when creating |
| **Email to** | address with placeholders, e.g. `{{kunde_id.email}}` or `{{#kontaktperson}}{{email}}{{/kontaktperson}}{{^kontaktperson}}{{schueler.email}}{{/kontaktperson}}`; several separated by commas. Empty: no sending |
| **Reply to** | optional: address for replies (fixed or with placeholders), otherwise the sender address |
| **Subject**, **email text** | plain text with placeholders; the PDF is attached. The preview shows the email for the sample record |
| **Active**, **Order** | for the choice when creating |
| **Recipient (address field)** | one line per address line with placeholders; empty lines are dropped. SAFT places it in the letterhead's address field; the content starts below it. Empty: no address field |
| **Content (HTML)** | the document's text as HTML with placeholders, in the code editor with highlighting; long lines wrap. **"Indent HTML"** lays out the content like the starting points (tables and lists over several lines, one line per row, paragraph or heading, sections `{{#…}}` indented); the document stays the same, and it is stored with "Save". Assistant proposals already arrive indented this way |

**Permissions:** Templates can be edited by anyone with the permission *Documents: manage* in the app; the list only
shows these apps. Placeholders only show what the person may read (see below).

**Word version:** If the template allows Word, a DOCX file for editing is created from the same content: header with
logo and sender (instead of a letterhead PDF, which Word does not take over as background), address field in the same
place, tables with the formats of the classes (`positionen` with repeated header, `summe`, colours), page numbers in the
footer; font Arial. An SVG logo and the QR bill are only in the PDF. Word files are only downloaded – never stored or
sent by email: the PDF remains the binding version. In the bulk action they come as a ZIP. The history shows “Document
generated” with format DOCX.

**Sending by email:** Whoever also has *Documents: send* in the app sees the switch **“Send by email”** when creating –
individually with editable to, subject and text and “Copy to me”, in the bulk action per record to the address from the
template. After installation nobody but the super admin has this permission; it is granted deliberately because emails
leave the organisation. Sent documents are stored if the template has a file field and the person may edit the record.
If the address comes via a relation (`kunde_id.email`), the person must be allowed to read the related table –
otherwise it stays empty. Mail server: [chapter 7](#7-global-settings).

**AI assistant:** With the permission *AI assistant: Documents* in the app, the **Assistant** button at the top right
opens the panel **“Describe the template”** next to the form (choose app and base table first) – e.g. “Reminder with open items and payment within 10
days”, then “add a discount column”. A proposal replaces recipient, content and file name (when creating also the
name) and, if you want it sent by e-mail, to, subject and text of the e-mail; the preview shows it immediately; it is only saved with the template. **Undo** restores the state before,
**Start over** begins a new conversation. In the history the AI leaves a short note, e.g. when a requested amount is
missing as a computed field in the table. Only the description, the template and the fields of the base table, its
relations and child tables are sent to the provider (choice values only with “Send the values of selection fields”) – never
records. Check errors and PDF hints (e.g. flexbox) go back to the AI once for correction. Set-up, daily limit and log
as for the other assistants ([chapter 13](#13-ai-functions)). New templates start in the app selected in the list.

**Designing:** Font, colours, header and footer come from the letterhead. The template uses classes for them:
`primaer`, `sekundaer` (colours), `klein` (small), `fett` (bold), `rechts` (right-aligned); a table with the class
`positionen` gets a coloured header that is repeated on every page, a row with the class `summe` a line above it.
Columns and layouts are built with tables (widths with `width="40%"`); the PDF does not render flexbox, grid, `float`
or `position`. Images only embedded (`data:image/…`), nothing from the internet.

### Placeholders

A placeholder in double curly braces shows the value **as in SAFT**: number with thousands separator, date, label of
the selection value, display of the relation – in the language of the document. The **field picker** next to the
preview inserts placeholders at the cursor with a click, in the recipient or in the content.

| Notation | Meaning |
|---|---|
| `{{belegnummer}}` | field of the base table |
| `{{verantwortlich}}`, `{{verantwortlich.email}}` | user field: the person's name (a deleted user as in the list) or their e-mail, e.g. as recipient of an e-mail |
| `{{kunde_id}}`, `{{kunde_id.ort}}` | display of the relation or a field of the related record (up to three steps, e.g. `{{kunde_id.firma_id.ort}}`) |
| `{{#gitarren_buchungen}} … {{/gitarren_buchungen}}` | repeat per child record (e.g. one table row per item), in the order of entry; inside, the fields of the child table |
| `{{#bemerkung}} … {{/bemerkung}}` | only if the field has a value (yes/no: if yes) |
| `{{^gitarren_zahlungen}} … {{/gitarren_zahlungen}}` | only if there are none or the field is empty |
| `{{absender.firma}}`, `{{absender.iban}}` | sender from the letterhead: `firma`, `adresse`, `mwst`, `iban`, `kontakt` |
| `{{heute}}` | date of generation |

**Formats** follow a vertical bar and are capitalised – so SAFT never confuses them with a field:

| Format | Result |
|---|---|
| `{{summe \| CHF}}` | amount with two decimals: 1'234.50 |
| `{{menge \| Zahl}}`, `{{menge \| Zahl:2}}` | number as stored or with the number of decimals |
| `{{datum \| Datum}}`, `{{datum \| DatumLang}}` | 22/11/2026 or 22 November 2026 |
| `{{bemerkung \| Zeilen}}` | keep line breaks (multi-line text, address) |
| `{{status \| Roh}}` | stored value instead of display |
| `{{name \| Gross}}` | CAPITALS |

Totals, VAT and the like are calculated by the tables' **computed fields** – the template only shows them. So the
document and the screen show the same amounts. SAFT places page numbers in the footer itself.

**Permissions:** Related fields and child records only appear if the person generating the document may read their
table; otherwise they stay empty. The display of a relation (`{{kunde_id}}`) always appears.

### Check and preview

The **preview** on the right shows the PDF with a **sample record** (default: the newest whose recipient fields are filled) and updates about one and a
half seconds after the last input – with the unsaved state. Errors appear in red instead of the preview, with the line
number. If the recipient stays empty for the chosen record (e.g. a receipt without customer), this is shown above the
preview.

When **saving**, SAFT checks the template:

- **Errors** – saving is not possible: unknown placeholders (also fields of a child table outside its section),
  unknown formats, sections that are not or wrongly closed, more than three steps across relations, partials
  (`{{> …}}`).
- **Notes** after saving: flexbox, grid, `float`, `position` and `@media` have no effect in the PDF; external images
  are not loaded; SAFT removes scripts, frames and external stylesheets.

Placeholders do not run code; a template can only show data, not change it.

### QR bill

A template can append the **payment part with receipt** of the Swiss QR bill at the bottom (section **“QR bill”** of the
template, switch **“Attach QR bill”**). SAFT follows the *Swiss Implementation Guidelines for the QR-bill* by SIX
(version 2.4): Swiss QR Code 46 × 46 mm with Swiss cross, Liberation Sans font, separating lines with scissors.

| Setting | Meaning |
|---|---|
| **Payment part** | **On its own last page** (without letterhead) or **at the bottom of the last page if there is room** – if the content reaches into the bottom 105 mm, it goes on its own page |
| **Amount** | with placeholders, e.g. `{{offen \| Roh}}`; “1'234.50” and “1234,50” are read. Empty: box to fill in |
| **Currency** | CHF or EUR |
| **Reference** | e.g. `{{belegnummer}}`. With a regular IBAN SAFT forms an **RF reference** (ISO 11649, letters and digits), with a **QR-IBAN** a **QR reference** from the digits (at most 26, with check digit). Empty: no reference (regular IBAN only) |
| **Message** | additional information for the payer, at most 140 characters |
| **Debtor** | name, street, house number, postcode, town, country – usually via the link to the customer. Without name, postcode or town: box to fill in |

The **creditor** is the sender of the letterhead: company, IBAN or **QR-IBAN** and the address under **“For the QR
bill”** (street, house number, postcode, town, country; empty country = CH). If street, postcode and town are empty
there, SAFT takes them from the **Address** field if its last line is “postcode town” (e.g. “8610 Uster”, also
“CH-8610 Uster”). The name must match the account holder at the bank.

**House number:** The standard requires street and house number separately. If the house number field is empty, SAFT
splits a number at the end (“Bahnhofstrasse 12a”, “Hauptstrasse 3-5”) or at the beginning (“12, rue du Lac”) off the
street name; a P.O. box stays as it is. If the street name itself ends in a number, give the house number in its own
field – for the debtor e.g. with a separate field in the customer table.

**IBAN and QR-IBAN:** The IBAN must be Swiss or Liechtenstein (CH/LI); SAFT checks the check digits when the letterhead
is saved. You get the **QR-IBAN** (positions 5–9 between 30000 and 31999) from your bank; with it, payments can be
matched automatically via the QR reference. It applies **to CHF only** – for invoices in EUR SAFT always uses the
regular IBAN with an RF reference.

**Errors** (e.g. “The letterhead lacks for the QR bill: Postcode, Town”, invalid IBAN, amount not a number) are shown in
the template preview and in the “Create document” dialog; the document is then not created. To check, scan the PDF on
screen with your banking app – nothing is paid.

### Passing templates on with the app

Document templates are part of the **app definition** (part “Document templates” when exporting, preselected; see
[Apps](#15-apps-business-applications)): they travel with the app to another system and are brought up to date when
updating. In a copy of the app, the base table and sections (`{{#…}}`) get the new prefix. The **letterhead** is not
included – it belongs to the system the app runs on. If a template no longer fits after installing (e.g. a field is
missing), it is created anyway; the message after installing or updating names the errors, and the template can only
be saved again once it has been adjusted.

## 17. Runs (automation)

A **run** processes a selection of an app's records in fixed steps: ask for parameters, select records, show a
preview, and after confirmation execute the same commands for each hit – for example a dunning run that sends
reminders for overdue invoices. How users start a run is described in the
[user guide 4.12](USER_GUIDE.md#412-starting-runs). Runs belong to an app and are part of the app definition with their approved version (part “Rules, runs and processes”, see *Export* for apps); the
music school demo brings its dunning run and its invoice run this way from 1.13.

**Menu:** **Automation › Runs** (top level). The list shows each run's name, app, active, approved and latest version
and the last instance. Whoever manages sees all runs of their apps; whoever may only start sees only those.

### Creating a run

**“New run”** asks for the **app**, the **key** (lowercase letters, digits and “_”; fixed after creation), the **name**
and **description** in the application's languages and the **definition (JSON)** in the format `saft-process/1`. The
description appears at the top of the summary and in the start dialog: describe in one or two sentences what the run
does in business terms. An example, the dunning run of the music school (shortened):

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

- **`params`:** inputs in the start dialog with `name`, `type` (`date`, `number`, `text`, `boolean`, `record`),
  optionally `default` (fixed value or `today()`), `required` and `label` (label per language; without it the name is
  shown). In formulas a parameter is written `param(name)`. A **`record`** parameter names a table of the app with
  `table` and the fields the selection shows with `display`; the start dialog offers only records the person starting
  the run can see. It has no default; in formulas it is the record's key (`semester = param(semester)`).
  A **`person`** parameter offers active members of the app for selection (with search), for a process for a record
  only those who may read the record; it has no default, in formulas it is the person's ID, in the placeholder
  `{{param(name)}}` their name, and `to: { "user": "param(name)" }` makes them the recipient. A **`text`** parameter can
  carry a **choice list**: `options` with fixed values (`["high", "normal"]` or `{ "value": …, "label": { "en": … } }`)
  or `options_of` with `{ "table": …, "field": … }` for the options of a select field. The start dialog then shows a
  choice, a default must be in the list, and any other value is rejected at the start.
- **`steps`:** exactly one **`select`** (table of the app and the selection as a formula condition as in bulk edit,
  plus `order`), at most one **`preview`** with the columns in `show`, exactly one **`foreach`** with the steps per
  hit: **`command`** (`record.create`, `record.update`, `record.delete`, `record.restore`, `notify`, `task.create`, plus the commands
  on sets and documents in the next section) and **`if`** with `condition`, `then` and `else`. Every block has a unique
  `id`. Values in `values` are formulas with the hit's fields, `param(…)` and `@name.field` (a record created with
  `as`). `as` on the `foreach` names the hit itself (`@schueler`, `@schueler.rechnung_an`). `on_error` on the
  `foreach` chooses what happens after an error on a hit: `continue` (default), `pause` or `fail`.
- **`effect`:** the **declared effect** – which commands the run needs on which tables, reading as `record.search`.
  The run works only with these rights (see below).
- **`limits`:** optionally `max_records` (at most so many written records) and `max_notifications`. When a limit is
  reached the run pauses; it does not accept more hits than the bulk edit limit (default 5,000, `APP_DATA_BULK_MAX`).
  `expire_hours` (1 to 720) replaces, for this run, the waiting time from the app settings (default 24 hours) after
  which a waiting or paused instance expires.

Fields of a linked record (`link.field`, such as `kunde.gebuehr` or `{{kunde.name}}`) are read by runs for everyone
without the person's row access; the linked table belongs in the effect with `record.search`, even if only the
selection reads it. Personal runs, one-time executions and assistant proposals read them **with the person's rights**:
if they may not view the linked table, the formula is invalid. If their row permissions hide the linked record, that hit
fails with “A linked record is not visible or has been deleted”; in the selection the field counts as empty. An empty
link is not an error, the value is then empty.

If a run or rule from an earlier version uses a field of a linked record in its selection and that table is missing from
the effect, the check result shows it. Add `record.search` and approve the new version.

`user()` and `has_role()` are not possible in runs. Comparisons with an empty field are not met; for new fields without a
value write `isblank(field) or …` in the selection and `coalesce(field, 0)` in values.

### Sets and documents

Three commands act per hit on several records or create documents. One example is the music school's **invoice run**:
for each pupil with open enrolments in a semester, an invoice with one item per enrolment, then the semester invoice
(shortened):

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

- **`record.create_each`** (only in `foreach`): for each record from `children` that refers to the hit (with several
  links, `via` names the one meant) and meets the condition `where`, one record in `table`. The values are calculated
  with the child record's fields; `then` afterwards sets values on the child – this is the mark that keeps a second
  run from billing it again.
- **`record.update_where`:** sets `values` in all records of `table` that meet `where` (required), e.g.
  `kunde = @kunde and betrag >= 100`.
- **`document.generate`:** creates a document from the template `template` (name in the app) for the hit or for the
  record from `record`. `store: true` files it in the template's file field; `collect` (`pdf` or `zip`) combines all
  documents of this step into one file at the end, offered for download on the instance page. Sending by e-mail is not
  yet available in runs.

Conditions in `where` follow the selection: they may also compare a link with a fixed key (`semester = param(semester)`,
`kunde = @kunde`). `id = param(invoice)` selects exactly one record when the parameter `record` is from the same table;
there is no key typed by hand (`id = 5`), and `id` is not possible in `record.update_where`.
`param(schueler).rechnung_an` follows a field of the chosen record, also over links
(`param(schueler).rechnung_an.ort.name`), in `where`, `if`, values and placeholders `{{param(x).field}}`, not in
defaults. A run for everyone then needs reading of the parameter's table and of every table on the path in its effect;
when a person acts, SAFT reads with their row access, and a record they cannot see makes the run or the hit fail. If a
field along the way is empty, the value is empty and no comparison is met. A step with `record.create_each` or
`record.update_where` takes at most 200 records at once (`PROCESS_SET_MAX`, system administration guide); more makes the
hit fail without writing anything – larger sets belong in a run of their own with a selection and “For each hit”. Every
record written counts towards `max_records`. The declared effect needs, for `record.create_each`, reading the child
table, creating in the target table and, with `then`, changing the children; for `record.update_where` reading and
changing; for `document.generate` the command itself and, when filing, `record.update` on the template's table. The
checker derives this from the definition and names what is missing.

The collection file lies on the server in the instance's folder and is cleaned up with the jobs (task *Clean up jobs*,
after the same number of days). It may be downloaded by whoever manages the app's runs, and by the person who started
the run if no hit was hidden from them: the documents are created with the run's rights and may contain data they
cannot see.

### "Steps" form

Above the JSON there is the **"Steps"** form. It puts the same run together from building blocks; every change in the
form rewrites the JSON, and a change in the JSON refills the form. What is saved is always the JSON. The form and its
five parts are collapsed; next to each title there is a short note (such as "Invoices · with filter" or "2 steps"), so
the structure of the run stays visible at a glance.
A collapsed step names what is inside it (“Condition: offen > 0 · Then: Message to the role “Accounting””, with several
“Then: 3 steps”), and for a message, email or task its recipient. The short note also counts steps inside steps
(“3 steps, 1 of them nested”). This applies to processes too.

- **Parameters:** name, type (person, date, number, text, yes/no, record), label in the start dialog per language, default as
  a formula and required; for "Record" the table and display fields instead.
  For "Person" there is no default; for "Text" the **choice list**: fixed values or the values of a select field
  (table and field).
- **First:** steps that run once before the selection: *Run report*, *Email to …*, *Message to …*, *Task for …*,
  *Attach file* (to a record from a parameter of type "Record") and *Condition*. Typically a report whose file an
  email sends along (see [Files and reports](#files-and-reports)). Also *Export data*, *Import data* and *Start job*
  (see [Exports, imports and jobs](#exports-imports-and-jobs)), as well as *Create report*, *Change report*, *Delete
  report*, *Create menu entry* and *Change menu entry* (see [Reports and menu entries](#reports-and-menu-entries)).
- **Selection:** the switch **Select records and process each hit**, plus table, **filter** in the formula editor
  (with the fields of the table and the parameters as `param(name)`) and sort order. With the switch off, "Preview"
  and "Per hit" disappear, and the run consists only of the steps under "First".
- **Preview:** on or off, and the columns.
- **Per hit:** the steps, each type with its own form: *Change record*, *Create record* (with "As variable" it is
  available to later steps as `@name`), *Delete record*, *Message to …* (person who started the run, role, person
  from a field or specific people), *Task for …* (the same entries and a deadline), *Email to …* (plus addresses, see [Emails and sensitive steps](#emails-and-sensitive-steps)), *Attach file*, *Remove file* and *Condition* with "Then" and "Otherwise", which again contain such steps. "Which record" for change
  and delete is the hit, its parent record via a relation, or a record created by an earlier step. Below are "On an
  error" and "Hit as variable". Steps and parameters are collapsed and name the essentials in their heading; a new
  step is open.

The form enters the **effect** itself; the behaviour on a schedule (`schedule`) and the limits (`limits`) stay as they
are in the JSON. If the form cannot show a single step, only this step is locked: it is called **"JSON only"**, shows its
wording, can be moved and deleted and stays as it is in the JSON; you keep editing everything else in the form. This
applies to the commands `record.create_each`, `record.update_where` and `record.restore` and to steps with unknown
keys. *Generate document* (`document.generate`: template, record, store in the record, collective file, send by
e-mail) and a condition inside a condition have a form. The whole form is locked only if the run does not have the
fixed shape of selection, preview and "Per hit"; it can then be edited in the JSON or with the assistant. The dunning
run and the invoice run of the music school fit the form. Personal runs have the same form, without an effect; their
messages only go to the person who started the run.

### Check result and summary

When editing, the section **Definition (JSON)** is collapsed; the summary and the check result show the run, a click
on the heading opens the JSON. While editing, SAFT checks the JSON continuously against the app's data model. **Errors** (unknown field, table of
another app, command not declared, invalid formula) prevent approval. **Warnings** do not, e.g. “The run changes no
field of its selection. A second run would hit the same records again.” So mark processed records with a field that
the selection excludes (for the dunning run `mahnstufe` and `gemahnt_am`).

The **summary** describes the run in sentences: description, “Is started by hand.”, parameters with default, “Selects
records from … by a condition”, preview, for each hit the commands with fields and values, limits. Conditions are not
part of the sentence but collapsed below it as **“Exact condition”**: for the selection, for “If the condition
applies:” and, in processes, for “Repeats until the condition holds”. Fixed values appear in plain text (labels of
fields, parameters and choice values, “today”), calculated values as the formula. A notification names its title, a
task its entries and its deadline, a subprocess its record and its parameters. The person starting the run sees the
same sentences under “What this run does”, there without the sentence about the start. Rules read as one sentence
“When … then …”, also with values in plain text (“set “Registration date” to today”).

The section **“Flow diagram”** below it shows the same sentences as a picture, when viewing and editing runs and
processes: the steps one below the other, “Yes” and “No” side by side, whatever repeats or runs for each hit in a frame. It
is collapsed and, while editing, follows the state in the editor. Nothing can be changed in the diagram. On the page of an
instance it also shows the state of each step, always with the version the instance was started with.

### Versions and approval

Saving creates a **new version** only if the JSON changed; name and description do not change the version. A run
always starts with the **approved** version; a newer one stays a draft until it is approved.

**“Approve version N”** shows the declared effect as permissions (“Change records: Invoices”). Only someone with
*Processes: manage* in the app **who** also holds each of these permissions may approve; for `document.generate` these
are *Documents: generate* and the read permission on every table the template can reach (linked and child tables).
Approval switches the run active. From then on the run works with the declared effect, **not** with the rights of the person starting it – a
dunning run can set the reminder level even if accounting may not otherwise edit invoices. The preview still shows the
person starting it only what they may see; further hits appear as a number.

SAFT checks the approval **right after every change** that can make it invalid: a permission or role removed, a role
deleted, an account deactivated or deleted, the app deactivated, a table or field deactivated, changed in
type or deleted (SAFT updates a renamed field in the definitions, see [Used in](#used-in)). In addition SAFT checks at every start and before every piece of a running instance. If the approval
is invalid, the run becomes inactive and the managers receive the notification “Run … is no longer approved” with the
reason and a link to the run. The list of runs shows a warning sign in the column **“Active”** (reason in the
tooltip), the page of the run shows the section **“Approval invalid”** at the top. When the reason no longer applies
(for example because the permission was returned or the table is active again), the section says so: then **“Approve
version N again”** is enough; the run does not become active again by itself.

**Open instances** are paused until the run is approved again: a running one shows **“Paused: approval invalid”**, a
waiting one **“Waiting (approval invalid)”**; confirming and resuming are not possible, cancelling always is. The log
of the instance names the hold. Check permissions or data model and approve the version again with **“Approve version N again”**; a newer draft stays a draft. If you approve the
**same** version, resume the instance by hand or confirm the preview afterwards; if you approve **another** version,
SAFT cancels the paused instances and tells the person who started them. The waiting time of the instance keeps
running. Personal runs have no approval and are not affected.

### Permissions and instances

- **Processes: manage** (app permission): create, change, approve and delete the app's runs and start any of them;
  see and control all instances of the app.
- **Start run: <name>** (app permission, created with the run): start this run and see and control one's own
  instances. Grant it in the [role form](#2-roles-and-permissions) in the app's permission list or in the run's form in
  the field "May start: roles"; whoever has the permission of the run's group may start as well
  ([Start permissions and "Who may do what"](#start-permissions-and-who-may-do-what)).

Every start is an **instance** with parameters, frozen hits, counters and a protocol; a run's instances are listed in
its view. A run has at most **one open instance**: while one is waiting, running or paused, “Start” is blocked and the
message names person, time and state. A run with an open instance cannot be deleted. The protocol stores per hit and
step the command, the duration and, on errors, a code with the field, but no values.

**Expired:** A waiting or paused instance blocks the run only until the end of its waiting time (`limits.expire_hours`
or the default in the [app settings](#7-global-settings), 24 hours). After that it no longer counts as open and is shown as
*Expired* in the lists; the system task **Cancel expired runs** ([chapter 12](#12-scheduled-tasks)) cancels it, without
cron the next start or opening the instance does. The protocol notes “Run expired” (code `processes.preview_expired`
or `processes.paused_expired`), the person who started it receives the notification “Run … has expired”, the managers
too if wanted. SAFT refuses to confirm or resume an expired instance. The instance page and the tooltip of
“Start” state the waiting time and expiry.

Processing runs as the **job “Run”** (Administration › Operations › Jobs): without a queue worker, as long as the
page is open or the scheduler runs ([chapter 12](#12-scheduled-tasks)).

### Undo and protocol

A finished run (done, failed, cancelled) can be **undone** on the instance page: the undo reads the old values from the
change log as for a bulk edit, moves created records to the recycle bin and restores deleted ones. Records changed
since, or that fail the checks, stay and are reported; sent notifications and assigned numbers stay. Created documents
stay where they are (collection file, download); one filed in a record is detached because the change of the file field
is reverted. Children created with `record.create_each` go to the recycle bin before their master record, marked
children get their old value back. Computed fields do not count as a change. It runs as the job
“Undo” with the same rights as the run (declared effect or the owner) and can be repeated if records stayed. Whoever
may control the instance may undo it; without a change log (`ACTIVITYLOG_ENABLED=false`) or after a
[restore](#15-apps-business-applications) of an affected table there is no undo. The instance's **protocol** shows each
step in words from the summary, with record and command; the code stands small below.

### Personal runs

With the app permission **Processes: own automations**, users create their own runs
([User guide 4.13](USER_GUIDE.md#413-personal-runs)). A personal run belongs to one person, needs no approval and no
declared effect, but always works with that person's table and row permissions, also by schedule. The checker requires
a limit `limits.max_records` and notifications only to the person who started it.

Whoever has **Processes: manage** sees the app's personal runs (column and filter “Scope” with “Personal · name”, JSON, instances and
protocol), may **cancel** and **switch them off** – the owner then gets a notification – and **copy** them: as a draft
for everyone (SAFT derives the effect from the steps, it needs approval) or as their own personal run. Only the owner may change, start, confirm and
undo. A copy is inactive, without schedule and instances; the change log names its origin.

**Run once:** The same permission shows **“Run once”** in the editors of runs and processes; “Processes: manage” alone is
not enough. It creates a single instance without a definition from the state in the editor, without saving anything there
([User guide 4.13](USER_GUIDE.md#413-personal-runs)). The limits of [assistant runs](#assistant-runs) apply: trial run,
approval within 24 hours, work with the permissions of the person, notifications and tasks only to them, no written email
addresses and no roles or specific people as recipients. Parameters of every type are allowed; an address entered there at
the start is valid. The change log shows the run ID `process:<uuid>`. If the person loses the permission, SAFT holds a
waiting process. For administration these instances are in the tab **“One-time”**, with the origin *By hand from the editor*.

### Assistant runs

With the app permission **AI assistant: work with data**, the [Assistant · Data](#assistant--data) puts together runs
in the conversation ([User guide 4.14](USER_GUIDE.md#414-assistant-runs)). Such a run has no definition in the list of
runs: it is a single instance that carries its definition itself, and it is listed under **Automation › Runs** in the
tab **“One-time”**.

- **Proposal:** the assistant sets the definition step by step (selection, steps per hit). SAFT checks every step as
  for a personal run (no effect, notifications only to the person) and additionally requires: the definition starts
  with the selection and has no schedule, no preview and no limits – the limits are set by SAFT. When
  proposing, SAFT freezes the hits and makes a trial run over at most 20 hits, which is rolled back. The instance is
  then *Waiting for approval*.
- **Parameter “Record”:** parameters exist only of this type, from a selection card of the assistant. When proposing,
  SAFT inserts the chosen record (the page shows it under “Parameters”) and on approval checks again whether the
  person still sees it; otherwise SAFT refuses the approval.
- **Approval:** only the person may approve. The limit `max_records` is mandatory, suggested from the trial run and
  extrapolated to all hits; deselected hits are skipped, the approval replaces the preview. The commands
  `record.delete` and `record.update_where` count as **sensitive**; each such step is confirmed individually. After
  that the instance runs as this person, with their table and row permissions, with the origin *Assistant* and the
  identifier `assistant:<uuid>` in the change log.
- **States and expiry:** without approval a proposal expires after 24 hours, independently of the app's waiting time
  and without a notification (code `processes.proposal_expired`). *Rejected* means the person discarded it,
  *Replaced* that the assistant presented a new one in the same conversation. Neither has had any effect; both stay
  for reference until SAFT cleans them up (see “Retention”).
- **Sequences:** if several runs of the same conversation build on one another, they form a **sequence**. A next step
  after a finished run writes under the identifier of the first run and can only be approved once the previous one has
  ended. Only the whole sequence is undone, on the first run; the later runs link to it.
- **Retention:** one-time runs and processes, from the assistant as well as from the editor, are deleted after they end by
  the system task *Clean up one-time executions* ([chapter 12](#12-scheduled-tasks)): executed ones after 365 days, never
  approved ones (rejected, replaced, expired) after 30 days; both periods can be set. After an undo the period counts from
  the undo. A sequence only goes as a whole: the end of the last run counts, and as soon as one was approved, the longer
  period applies. Whatever is running, waiting, paused or still awaiting approval stays. The log, tasks and files of the
  instance go with it, and it can no longer be undone. What stays: the changed data, the change log, created to-dos,
  started subprocesses and a personal run saved from it. SAFT does not clean up instances of saved runs and processes.
- **Management:** whoever has **Processes: manage** sees the app's assistant runs, pauses and cancels them (the person
  then gets a notification). Only the person may approve, discard, resume and undo.
- **Pause** is available for every running run, also with a definition: it stops before the next hit and, like every
  paused instance, expires after the waiting time.
- **Save for me:** with the additional permission **Processes: own automations** the person saves one of their own
  assistant runs on its page as a personal run
  ([User guide 4.15](USER_GUIDE.md#415-saving-runs-and-requesting-them-for-everyone)). The definition, the limit
  `max_records` (changeable) and optionally a `preview` block after the selection are taken over. Parameters “Record”
  become required without a default and are therefore chosen in the start dialog; by schedule such a run is skipped.
  The personal run names the assistant run in the section **“Origin and request”**, and the change log records it as
  `saved_from`.

### Assistant for runs

With the app permission **AI assistant: Automation** the **Assistant** button on the pages of a run (create, create personal,
edit) opens a panel next to the form
([user guide 4.16](USER_GUIDE.md#416-building-and-changing-runs-with-the-assistant)). The person also needs the
permission of the page – **Processes: manage** for runs for everyone, **Processes: own automations** for personal runs –
as well as the main switch and a configured provider ([chapter 13](#13-ai-functions)). Only its owner changes a personal
run; others do not see the button there.

- **Explain:** On request (“Explain the run to me”) the assistant describes the run as it is in the editor in words
  and changes nothing; nothing then waits for “Apply”.
- **Draft:** The assistant works on the whole run as it is in the editor (also after manual changes) and changes blocks
  by their id anywhere: selection, steps in “for each hit”, branches of a decision, preview and parameters of all types.
  After each step SAFT checks as the page does: personal with a limit and notifications only to the person, for
  everyone with the effect derived from the steps.
- **Trial run:** as with assistant runs on at most 20 hits, rolled back, with the defaults of the parameters. If a
  parameter needs a value from the start dialog (such as “record”), there is none.
- **Data level 0:** The model sees tables, fields, formulas, the run and error codes, but no counts and no values. SAFT
  shows the figures (hits now, trial run) only to the person below the answer.
- **Apply:** puts the definition into the editor, for runs for everyone with `effect` equal to the derived effect, for
  personal runs without `effect` and with the limit from the editor. Nothing is saved, started or approved; a new
  version of a run for everyone needs approval like any other ([Versions and approval](#versions-and-approval)).
- **Conversation:** one session in the design mode per person and run, in the app of the run; each round runs as the
  work “Assistant answers”. It appears in no session list and is cleaned up with the help conversations.
- **Model:** entry “Automation” under **Model per assistant** ([Setup](#setup)), shared with the
  [assistant for rules](#assistant-for-rules).

### Requests for everyone

The owner of a personal run can request that it applies to everyone
([User guide 4.15](USER_GUIDE.md#415-saving-runs-and-requesting-them-for-everyone)), also right when saving from an
assistant run. The version in force is requested; it stays frozen for the request even if the owner changes the run
afterwards. At most one request per run is open.

- **Notification:** everyone with **Processes: manage** in the app gets a notification in the bell with a link to the
  run. The list shows “Request open” next to the run; the filter **“Open requests”** shows only such runs.
- **Review:** the section **“Origin and request”** on the run's page shows origin, requested version, note and state.
  Review is done by hand – definition (JSON), summary, instances and log – or in a conversation with the assistant.
- **Review in a conversation:** whoever may decide on the request and has the app permission **AI assistant:
  Automation** opens the dock **“Assistant: review request”** with **Assistant**. **“Explain the request”** asks the
  first question; nothing is sent before. The assistant says what the requested run does, what effect it would have
  as a run for everyone and what stands out (deleting, sending, fixed values instead of parameters, missing preview,
  limit). Below the answer are the lines by SAFT, which the model does not see: check as a run for everyone, derived
  effect, sensitive steps, matches now with **your** rights (the applicant may have other row rights), the limit and
  the summary in sentences. The assistant does not change the run and does not decide. If you ask it for a reason for
  declining, **“Use as reason”** appears: the button opens “Decline request” with the text, which you change and
  confirm yourself. After the decision the conversation stays readable; new questions are no longer possible. What is
  sent is described in [chapter 13](#13-ai-functions).
- **Accept:** **“Accept request”** creates a copy of the requested version as a **draft for everyone**, inactive, and
  opens it. SAFT derives the effect from the steps; check the draft, approve the version and set the run active; only
  then can others start it. A limit of the personal run stays in the copy but is no longer mandatory there. The
  personal run links the copy under **“Run for everyone”**.
- **Decline:** **“Decline request”** requires a **reason**; the owner sees it in the notification and in the section
  “Origin and request”.
- **Owner:** the owner gets a notification for both decisions and can withdraw the request until then. The personal
  run stays unchanged. Every step is in the change log of the run.

### Schedule

The task type **Start process** ([chapter 12](#12-scheduled-tasks)) starts a run at fixed times, with the defaults of
its parameters; a required parameter without a default makes the run fail, a “record” parameter makes the start be
skipped (it can only be chosen in the start dialog). You schedule a **run for everyone** under
*Scheduled tasks › New* (permission *Scheduled tasks: create* in the app); it starts without a person with its
approval, which is checked as at every start. Its owner schedules a **personal run** with **“Schedule”** on the
definition, without permissions for scheduled tasks; the task also appears in the list of scheduled tasks. The view of
a run shows each such task under “Schedule” with the next start.

If the run has a preview, `schedule.preview` in the JSON decides:

```json
"schedule": { "preview": "wait" }
```

- **`wait`** (default if missing): the instance waits; whoever manages the app's runs, or the owner, gets the
  notification “Run … is waiting for the preview to be confirmed” (with the date on which it expires) and confirms on
  the instance page. If it expires, the same people are told; the next date cancels an expired instance itself and
  starts again. If the waiting time is longer than the interval between dates, the next date is skipped while the
  instance is still waiting.
- **`skip`:** the run runs through without confirmation; the protocol notes “Preview skipped”.

A start is skipped (with a reason in the task's run log) if the run is switched off, an instance is already open or,
for a personal run, the owner's account is deactivated or deleted or the owner lacks *Processes: own automations*. For
the same reasons a personal instance that is already running pauses; the owner resumes it once the reason is gone.
Switching off pauses the schedule, deleting the run deletes its tasks. The scheduler or web cron drives the work of a scheduled run at its
next call.

## 18. Rules (automation)

A **rule** checks or completes a record **when it is saved**, without a plugin: "A full course accepts no more active
enrolments", "The enrolment date is today if it is left empty". It applies to every person and every way a record is
saved – form, data view, import, bulk change, runs and plugins. Unlike a [run](#17-runs-automation) nobody starts a
rule; it has no instance and no start permission.

There are rules **before saving**: they refuse saving or deleting with a message (`reject`) or set fields of the record
itself (`set`). Rules **after saving** create records in other tables, change the master record or child records and
send messages ([Rules after saving](#rules-after-saving)). A rule with the event **button** does not run when saving but
on a click for selected records ([Button in the data row](#button-in-the-data-row)). A **personal rule** is created by
each person with *Processes: own automations* themselves; it only sends a message to that person ([Personal
rules](#personal-rules)). Rules are created and changed in the ["When … and … then" form](#when--and--then-form),
directly in the JSON or with the [assistant](#assistant-for-rules). Form and JSON are collapsed on the page of a rule; a
click on the heading opens them.

**Menu:** **Automation › Rules**, visible to everyone with *Processes: manage* or *Processes: own
automations* in an app. The list shows per app name
and key, table, order, active and the versions. Rules are not listed among the runs.

### Creating a rule

**"Create"** asks for the **app**, the **key** (fixed after creation), **name** and **description**, **order** and the
**definition (JSON)** in the format `saft-process/1` with `"kind": "rule"`. An example from the music school:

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

- **`trigger`:** `table` is a table of the app's Table Designer (connected tables have no rules); `events` one or more
  of `created`, `updated` and `deleted` (also into the recycle bin). With **`fields`** the rule only runs on a change
  if one of these fields changes. **`when`** is the condition; without it the rule always runs.
- **`phase`:** `before` (before saving) or `after` (after saving, see below).
- **`steps`:** blocks with a unique `id`, one after the other. **`reject`** prevents saving or deleting; the `message`
  is a text or a text per language, `{{field}}` and `{{relation.field}}` insert values. **`set`** sets fields of this
  record with `values` (`"datum": "today()"`); there is no `set` on delete.
- **`effect`:** the declared effect as for runs: `record.update` on the own table if the rule sets fields, and
  `record.search` on every table it reads (such as `kurse` for `kurs.freie_plaetze`). The validation result names
  what is missing.

Below the editor, as for runs, you see the **validation result**, the **summary** in sentences ("If a record in
"Enrolments" is created or changed … prevent saving with the message …") and the effect.

### "When … and … then" form

Above the JSON is the **"When … and … then"** form. It puts the same rule together as a sentence; every change in the
form rewrites the JSON, and a change in the JSON refills the form. What is saved is always the JSON.

**When**, **And** and **Then** are collapsed parts; next to the title stands a short summary (table, events and
timing; the condition; the number of actions), and you open only what you are working on. The actions are also
collapsed at first and show the essentials, such as the fields, the title or the subject. After saving there is also
*Email to …* (see [Emails and sensitive steps](#emails-and-sensitive-steps)).

- **When:** **Table**, **Timing** (before or after saving), **Event** (created, changed, deleted or button) and, with
  "changed", **Only when these fields change**. "button (by hand)" excludes the other events and sets the timing to
  "after saving"; the condition is then called **Precondition**.
- **And:** the **condition** in the formula editor, with the fields of the table, `link.field`, child tables and the
  rule functions (`changed`, `old`, `isblank`, `user`, `has_role`). The button **"Template: field changes to value"**
  asks for a select or yes/no field and a value from its list and sets `changed(status) and status = 'confirmed'`, the
  events "created" and "changed" and the field; an existing condition is replaced.
- **Then:** the **actions**, each kind with its own form. Before saving: *Set fields of this record* and *Prevent
  saving* (message per language). After saving: *Create record* (table, "Only if none is linked yet"), *Change linked
  record* (link), *Change child records* (child table, link, "Only children where"), *Message to …* (person who
  saved, role, person from a field or specific people; title and text) and *Task for …* (the same entries and a deadline). A message only to yourself is a [personal
  rule](#personal-rules); the hint at "Person who saved" points this out. When creating and changing, each field of the
  target table gets a formula.

Which actions exist depends on the timing; the hints below "Timing" and below the action name the others. If you
change the timing while actions exist, SAFT asks first and removes them. The form fills in the **effect** itself. If
the form cannot show an action (for example because of an unknown key), only this action is locked: it is called
**"JSON only"**, can be moved and deleted and stays as it is in the JSON. The whole form is locked only if the JSON is
not a rule of this shape. There is no condition of its own per action: all actions run when trigger and condition apply;
a different condition needs a second rule. The check rejects a key such as `when` on an action.

**Specific people:** In *Message to …*, *Email to …* and *Task for …* – in rules, runs and processes, there also in
*Task for people* – choose one or more people with search under **"Specific people"**, at most 20 (in the JSON `"to":
{"users": [IDs]}`). The choice offers active members of the app who can see the table the action works on. It can be
combined with the person who saved, a role and a person from a field; each person receives the message once. For a task
the people form a pool like a role: one of them completes it. SAFT checks when sending whether they may see the
individual record (next paragraph). If a chosen person becomes inactive, leaves the app or loses sight of the table,
they receive nothing more; the rule stays approved and keeps running. The **check result** names such people in a note,
and the choice shows them as "Name (no longer selectable)" until you remove them. If nobody remains, the
paragraph "If there is no recipient" below applies. The tab **"Used in"** of a person shows where they are named (see
[chapter 1](#1-users)). The assistants do not choose people: they keep chosen people or
remove them; you choose new ones in the form. Personal rules and runs only know "to me".

**Only those who may see the record:** Title and text can contain values of a record. A message or email therefore only
goes to people who may see it, by table permission and row access. This applies to every kind of recipient, including
the person who saved or started, in rules, runs and processes. What counts is the record concerned (for "Per hit" the
hit) and every record the text names via `{{param(x).field}}` or `{{@name.field}}`. Without a record, the message goes
to everyone chosen. Whoever may see the record also reads values of linked records and totals that you put into the
text; only name what all recipients may know. SAFT cannot check free email addresses.

The log of a run or process gives the number of people left out, without names ("2 people left out: they may not see the
record"). A rule keeps no such log when saving; there the trial run shows it. If nobody may see the record, the message
or email is dropped and saving still succeeds. A task is always created; for a task only the record it is attached to
counts. The bell reports it to the assigned people who see that record. If none of them does, those who manage processes
receive the message **"Task nobody can see"**.

**If there is no recipient:** if all chosen people have dropped out, the role has no members or the field is empty,
saving still succeeds, and runs and processes go on:

- **Messages and emails are dropped.** The log of a run or process shows "Not sent: there is no recipient"; for a rule
  the trial run shows it. If the cause is people who dropped out or an empty role, those who manage processes receive the
  message **"… has no recipient left"**, at most once in 24 hours per action. SAFT does not report an empty field.
- **A task is always created.** Those who manage processes receive the message **"Task without a recipient"** and can
  complete the task themselves. Whoever gets an empty role later sees the task too.
- **An invalid address stays an error**, and so does, in runs and processes, an email that only goes to an empty
  address.

### Conditions and values

Conditions and values are formulas as in computed fields and bulk change, for the record being saved: fields,
`relation.field`, aggregates such as `count(anmeldungen)`, `if`, comparisons, `today()`. If the table has rules, SAFT
recomputes the computed fields first so that the condition sees current values. Rules also have:

| Function | Meaning |
|---|---|
| `changed(field)` | The field changes with this save; on creation: it is filled; on delete: never |
| `old(field)` | value before the change; empty on creation |
| `isblank(field)` | The field is empty |
| `user()` | the person saving; a field of type "User" can be compared with it (`owner = user()`) |
| `has_role('Management')` | The person saving has this role of the app; the validation result reports an unknown role |

Typical patterns: "field changes to value" as `changed(status) and status = 'confirmed'`, "no way back" as
`old(status) = 'confirmed' and status <> 'confirmed'`, "management only" as `has_role('Management') = 0`. A rule does
not read tables of other apps.

### Approval and order

Saving creates a new **version** if the JSON has changed. Only the **approved** version takes effect: **"Approve
version N"** validates the rule, shows the effect as permissions and switches the rule on – approval requires
*Processes: manage* in the app and the permissions of the effect yourself. "Active" switches a rule off without
deleting it.

SAFT checks whether the approval still holds right after changes to roles, permissions, accounts, the app and the data
model, and in addition when the rule runs. If the approving person is deactivated, lacks permissions of the effect or
the rule no longer fits the data model, the rule becomes inactive and the managers get the message "Rule … is no
longer approved and has been switched off" with a link; saving goes on without it. **“Recent runs”** shows a
row **“Switched off”** with the reason, the top of the page the section **“Approval invalid”**. The rule takes effect
again only after a new approval (**“Approve version N again”**).

Several rules of a table run by **order** (lower number first, then by key). A value set by a rule is seen by the
following rules. Rules run after defaults, "Copy from" and numbers and before the plugins and the computed fields.

### Rejections and limits

If a rule refuses, the person sees the message with the name of the rule, e.g. "Course Guitar is full. Please use the
waiting list. (rule "Course full")", and **nothing** of the change is saved. If a formula cannot be computed while
saving, SAFT refuses as well ("The rule … could not be applied"). SAFT records rejections and errors; the rule shows
them under [Recent runs](#recent-runs).

Rules do not run when demo data is loaded, when computed fields are recomputed or when numbers are assigned. Import and
bulk change run them; the check phase of a bulk change shows rejections per record. For taking over legacy data the
import dialog has the switch **"Do not run rules"**, only for people with *Processes: manage* in the app and only if
the table has rules. Rules do not yet travel with the
app definition.

**Required fields:** If a rule before saving sets a required field on **creation** (`set` with the event
"created"), form, import, runs and API do not ask for it beforehand; in the form the field shows the hint "Set by the
rule "…" on saving" instead of the asterisk. SAFT checks the requirement after the rules: if the field stays empty,
for instance because the condition was not met, SAFT refuses (""Date" is required; the rule "…" did not set a
value"). When changing a record and with "Do not run rules" the field is required as usual. The validation result
warns if a rule with a condition or only on change sets a required field.

### Rules after saving

With `"phase": "after"` a rule runs once the record is saved, but still in the same transaction: if a follow-up
action fails, **the whole change** is not saved. Its blocks are commands (`"block": "command"`):

| Command | Effect | Settings |
|---|---|---|
| `record.create` | creates a record in a table of the app | `table`, `values`; with `unless_linked: "<relation>"` only if no record points to the saved one through this relation yet – SAFT sets the relation itself |
| `record.update` with `record` | changes the master record via a relation field | `table`, `record` (the relation field), `values` |
| `record.update` with `children` | changes child records | `children` (child table), `via` (its relation to this table), optionally `where`, `values` |
| `notify` | notification in the bell | `to` with `"starter": true` (whoever saved), `role` or `user` (a user field), `title`, `text` with `{{field}}` |
| `task.create` | task in "My tasks", attached to the saved record | as `notify`, plus `timeout` (deadline; when it is reached, SAFT reminds once), see [Steps for people](#steps-for-people) |

Values are formulas for the saved record, such as `"bemerkungen": "'Rechnung storniert'"` or
`"plaetze": "kurs.plaetze + 1"`. Example from the music school: when an invoice is cancelled, its items get a 100 %
discount, the student a remark, and whoever saved a notification.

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
      "title": "Invoice {{rechnungsnummer}} cancelled",
      "text": "Items set to a 100 % discount."
    }
  ]
}
```

The effect names `record.create` or `record.update` per target table, `notify` and `record.search` on every table the
rule reads. The commands run with the rights of the effect, without the person's row access; required fields, field
and table rules of the target table always apply. Notifications go out only once everything is saved. A rule cannot
delete records; runs do that.

### Chains

What a rule writes after saving triggers rules again – a **chain**, such as order → delivery → notification. A chain
has at most **5 levels**; beyond that SAFT stops with "The chain of rules is deeper than 5 levels at “…”" and saves
nothing. The same rule runs only once per record in a chain. If rules can trigger each other, the validation result
warns ("This rule can trigger itself again through other rules"); this is not forbidden.

### Trial run

**"Trial run"** at the top of the editor runs the version currently in the editor, even if it is not approved yet. You
choose the **event** and a **record** you may see: for "created" SAFT creates a copy of it, for "updated" you enter
field and new value, for "deleted" it is deleted. All rules of the table and of the chain run along. The result shows
in words which rule ran, whether the condition was met and what it did or refused – without record values; what an
action triggers is indented below it. If a change triggers a rule again, the trace says so: it runs only once per save
and record. Afterwards everything is rolled back: nothing stays saved, no notification goes out, and `rule_runs` gets
no entry. Anyone who could approve the rule may start a trial run.

### Undo and history

Changes by a rule appear in the history of the changed record with **"(by rule "Name")"**; the person shown is whoever
saved. If a run or a bulk change triggers a rule, its follow-ups belong to it: **"Undo"** of the run or bulk change
takes them along, and the undo itself runs no rules. "Undo" in the history of a single record, however, is an ordinary
save during which rules run. Notifications cannot be undone; the summary says so for every notification.

### Recent runs

At the bottom of a rule's page, **"Recent runs"** lists when the rule took effect: **Time**, **Result** (rejected,
error and, with "Detailed log", executed and condition false), **Trigger**, **Record** (as a link into the data view
if you can see the table), **Person**, **Chain** (short id and level, as a filter: all runs of the same save),
**Version**, **Duration** and **Message**. Values from records never appear there. The list is visible to everyone
who may edit the rule.

By default SAFT records only rejections and errors. The switch **"Detailed log"** (at the top of the section "Rule",
next to "Active") adds every run and every condition that was not met – handy while setting up, but many entries during
a large import. The system task **"Prune rule log"** deletes entries older than 30 days every day at 03:35 ([Scheduled
tasks](#12-scheduled-tasks)). For a button, every click always appears in the list as "executed" or "skipped". Personal
rules do not have the switch; for them only errors appear there, the messages themselves in the bell.

### Starting a process from a rule

A rule **after saving** can start a [process](#19-processes-automation) that runs for a record of its table. In
the form it is the action **"Start process"**: you choose the process (offered are the approved processes of the app
attached to this table) and give one formula over the record for each of its parameters. In JSON:

```json
{ "id": "ueberwachen", "block": "command", "command": "process.start", "process": "zahlung_ueberwachen",
  "params": { "hinweis": "'Vom Knopf gestartet'" } }
```

- **Record:** the triggering record is passed along without being named; the process knows it as `@record`.
- **After saving:** the start happens only once the write is complete. If saving fails, nothing starts; the trial run
  names the process but does not start it.
- **Once per record:** if an instance of the process is already running for the record, no second one starts. A
  process that is switched off is skipped, saving succeeds.
- **Effect and approval:** the effect of the rule names `{ "command": "process.start", "process": "<key>" }`;
  whoever approves the rule needs *Processes: manage*. The person who saves needs no permission to start.
- **Not possible:** with the event "deleted" and in personal rules. The assistant for rules does not propose the
  action.

### Button in the data row

A rule with the event **button** (`"events": ["manual"]`) runs when someone triggers it in the data view, such as
"Create confirmation" for selected enrolments. It has the timing "after saving" and the same actions (create record,
change records, Message to …), but no fields under `fields`. The condition is the **Precondition** per record: if it
does not apply, the record is skipped. `changed()` is false, `old(field)` is the saved value and `user()` the person who
clicks.

- **Where:** in the menu of a row and as a bulk action for the selected rows, in the data view and in detail tables,
  not in the recycle bin. The label is the name of the rule.
- **Confirmation:** A dialog names the summary of the rule and the number of records. Afterwards SAFT reports
  "executed for n, skipped m".
- **All or nothing:** A click is one transaction over all selected records. If an action fails for one record, nothing
  is saved, and the message names the rule. At most as many records as for bulk actions (`APP_DATA_BULK_MAX`); records
  the person cannot see under their row permissions are not included.
- **Permission:** Approval creates the app permission **"Run rule: name"**, which you grant in the role form. The
  button is shown to people with this permission or with *Processes: manage* if they may see the table.
- **History and trial run:** Consequences appear in the history with "(by rule "name")". The [trial run](#trial-run)
  knows the event "button" with a chosen record. A click cannot yet be undone as a whole; you undo individual records
  in the history.

If the button ran for **no** record, SAFT shows a notice with the reason instead of the success message: the
**description** of the rule, and only if it has none, the condition verbatim. So put a sentence into the description of
a rule with a button that states the precondition in words, e.g. "Only for sent invoices with an open amount." If the
button ran for only some records, the same sentence is added to the success message.

### Personal rules

A **personal rule** sends its owner a message in the bell when someone else creates or changes a record and the
condition applies, such as "Tell me when an enrolment is confirmed". It is created with **"Personal rule …"** in the
list of rules, with the app permission *Processes: own automations* and the permission to see the table.

- **Form:** table, event "created" and/or "changed" (with fields), condition and as the only action **"Then: message to
  me"** with title and text. Condition and placeholders know only fields of this record, no linked records and no
  summaries. In the JSON this is a block `notify` to `{"owner": true}` without `effect`.
- **Without approval:** Every valid version applies immediately after saving. At most 20 personal rules per person and
  app.
- **What is reported:** only records the owner may see under their row permissions, and only changes by other people
  (also through import, runs and rules), not their own. If many records apply at once, 5 individual messages arrive and
  then a summary message with a link to the table. The message links to the record. A personal rule changes nothing and
  never prevents saving.
- **Paused:** Without the permission, without access to the table or with a deactivated or deleted account the rule is
  paused; the list names the reason. If the account is restored, the rule applies again. Only when the account is
  deleted permanently does SAFT delete its personal rules.
- **List:** The owner sees their personal rules, the app's administration sees all of them, with "Personal · name" in
  the column **"Scope"** and the filter of the same name. The administration can view and switch off other people's personal rules (the
  owner is informed); only the owner can change them. Personal rules are not exported with the app.
- **Reminder by date:** A rule only takes effect when saving. For "report one week before the due date" use a personal
  [run](#17-runs-automation) with a schedule.

### Assistant for rules

With the app permission **AI assistant: Automation** the **Assistant** button on **"Create"** and **"Edit"** of a rule
opens a window next to the form, as for [runs](#assistant-for-runs). The person also needs *Processes: manage* in the
app, the main switch and a configured provider ([chapter 13](#13-ai-functions)). Describe the rule in your own words,
e.g. "A project may only be set to a completed status when an end date is entered", or what should change in it.

- **Draft:** The assistant works on the rule as it is in the editor (also after changes in the form or the JSON). It
  sets table, events, fields, condition and timing and changes actions by their id; the others stay. After each step
  SAFT checks as on the page; it fixes an error once, and if one remains it names it.
- **One rule per page:** If part of the request needs a different condition (such as "priority high for must do" next
  to "completed only with end date"), the assistant builds only the one rule and describes the second; you create it
  with **"Create"** in the list, where the assistant can build it as well.
- **Below the answer:** **"Check"** (no errors or how many), warnings and the **summary** in sentences, without AI. The
  assistant makes no trial run; you start it after saving with **"Trial run"** on a record of your choice
  ([Trial run](#trial-run)).
- **Apply:** **"Apply"** puts the rule into the JSON, with the effect SAFT derives; the "When … and … then" form
  follows from it. When creating, the assistant fills the empty fields name, description and key. **"Undo"** restores
  the state before applying. Saving is done with **"Create"** or **"Save"**; the new version takes effect only with the
  [approval](#approval-and-order). The AI never saves or approves.
- **Explain:** On request ("Explain the rule to me") the assistant explains the rule in more detail and changes
  nothing. The summary below the editor stays without AI.
- **Data level 0:** The model sees tables, fields, formulas, the rule and check errors, no records and no counts. The
  conversation is a session per person and rule; when creating, it passes to the new rule with "Create".
- **Model:** entry "Automation" under **Model per assistant** ([Setup](#setup)), shared with runs.
- **Roles and personal rules:** The assistant knows the names of the app's roles and offers only these. If you want a
  message only to yourself, it refers you to "Personal rule …"; there is no assistant on the pages of personal rules.

## 19. Processes (automation)

A **process** is a sequence of commands and conditions that rests at **wait points** and continues by itself later –
for follow-ups and deadlines such as "follow up an invoice 10 days after its due date". Unlike a
[run](#17-runs-automation), a process selects no set and has no preview: it concerns one case, usually a record the
starting person passes as a parameter, and may run several times side by side. How users start a process is described
in the [User guide 4.20](USER_GUIDE.md#420-starting-processes). A process waits for **time** or for a **record** and
for a **person** (approval or input in "My tasks") or for a **subprocess**; it can repeat steps, work through sets
and starts by hand, on save, from a rule or on a schedule. Processes belong to an
app but do not travel with the app definition; the music school demo creates "Rechnung nachfassen" through the demo
seeder.

**Menu:** **Automation › Processes**, visible to everyone with *Processes: manage* and to everyone who may start a
process. The list shows per process name, active, version, **Open instances** (waiting, running, paused) and the app.

### Creating a process

**"Create process"** asks for app, key, name, description and the definition as JSON in the format `saft-process/1`
with `"kind": "process"`. Above it is the "Steps" form (see the section
"Steps" form of a process below). Below the JSON you find, as for a run, the **check result**, the **summary** in sentences ("Waits until
…", "If …, then …") and the **effect**.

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

| Block | Meaning |
|---|---|
| `command` | a command as in a run: `record.create`, `record.update`, `record.update_where`, `record.delete`, `record.restore`, `notify`, `task.create`, `document.generate` for one record; `as` remembers a created record as `@name`, across wait points too |
| `if` | condition as a formula with the branches `then` and `else`, at any depth |
| `wait` | wait point: `until` with a formula resulting in a date or a point in time, or `for` with `{ "minutes": n }`, `{ "hours": n }` or `{ "days": n }`, or `when` with a condition on a record, plus `timeout` and `on_timeout` (see "Process for a record") |
| `human` | step for people: approval or input, to people or a role, with a deadline (see "Steps for people") |
| `repeat` | repeats its steps until a condition holds (see "Repeating, subprocesses and sets") |
| `call` | starts another process as a subprocess, with or without waiting |
| `select`, `foreach` | selects a set and works through it per record, as in a run but without a preview |
| `fail` | stops with the message under `message` (per language); the instance has failed |
| `end` | ends the process early as done |

- **Record of the process:** a parameter of type `record`; you read its fields with `param(name).field`, across
  relations too. What is read is the state at the respective step, not the one at the start.
- **`wait`:** A date under `until` wakes at 00:00. If the time is already in the past when the wait point is reached,
  the process continues without stopping; the log notes it. `today()` and `now()` mean the time of the respective
  piece, not the start.
- **One piece, all or nothing:** The steps from one wait point to the next run in one transaction. If one fails, the
  whole piece is rolled back and the instance has failed.
- **Not possible yet:** `preview` and personal processes; the check rejects them with a hint.
- **From words:** On request the [assistant for processes](#assistant-for-processes) builds the process.

### "Steps" form of a process

Above the JSON there is, as for a run, the **"Steps"** form: form and JSON stay in step, the JSON is what is saved,
and the form enters the effect itself. Unlike a run, a process has no fixed shape. The form has three parts, collapsed
and with a short summary:

- **Parameters:** as for a run.
- **Trigger:** "By hand, on a schedule or as a subprocess" or "For a record" with table, the events (created,
  changed), the fields and the condition (see the section Process for a record below).
  With "For a record" there is also the toggle **"Start by hand on the record"**. For a task, message or email,
  "Person from field or parameter" offers the "Person" parameters next to the fields of type person; fixed people are
  under "Specific people" (see ["When … and … then" form](#when--and--then-form)).
- **Steps:** in any order and nested: *Wait* (for a duration, until a point in time or until a record meets a
  condition, with a deadline and the steps when the deadline passes), *Task for people* (approve or enter values),
  *Condition*, *Repeat*, *Start subprocess*, *Selection* and *Per hit*, *Abort with message*, *End process* and the
  commands of runs, including *Generate document*.

At every place the choice of the type only offers what the process allows there: no waiting and no tasks per hit, no
selection inside a repetition. At every place the formula editors know the record, the parameters and the results of
earlier steps. A step the form cannot show appears as **"JSON only"**: with its wording, movable and deletable; this
applies to the commands `record.create_each`, `record.update_where` and `record.restore`, to unknown keys and to steps
deeper than five levels. A trigger or parameters the form does not know are locked as a part; the rest stays editable.
The four processes of the music school fit the form completely.

### Process for a record

With `"trigger": { "on": "record", "table": … }` a process runs **for a record** of a table of the table designer.
The example **"Zahlung überwachen"** of the music school starts when an invoice is sent and waits for its payment:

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

- **Start on save:** with `events` (`created`, `updated`), plus `fields` and `when` as for
  [rules](#18-rules-automation) (`changed()`, `old()`). The start happens after saving; the first piece runs
  immediately. Required parameters need a default, because nobody enters them. No process starts on deletion.
- **Start from a rule:** without `events` only the action "Start process" of a rule on the same table starts the
  process (chapter 18), also through a button. Both can be combined, as in the example.
- **`@record`:** the record is available in formulas and placeholders (`offen`, `@record.status`,
  `{{rechnungsnummer}}`) and is the target of `record.update` without `table`. Each piece reads the current state.
- **Starting by hand at the record:** with `"manual": true` (see
  [Starting by hand at the record](#starting-by-hand-at-the-record)).
- **Once per record:** at most one open instance runs per process and record. There is no "Start" for such a
  process.
- **`wait` with `when`:** a condition on the record of the process or, with `record`, on another one (`@name`,
  `param(x)`). It reads only fields of this one record, including calculated ones such as a sum over child records;
  the check rejects fields of linked records, `count()` and `exists()`. If the condition already holds, the process
  does not stop.
- **`timeout` and `on_timeout`:** the deadline is a formula (date or point in time) or a duration as with `for`. When
  it is reached, the blocks under `on_timeout` run; without `on_timeout` the instance fails and the management is
  notified. Without `timeout` the check warns: the instance would otherwise wait indefinitely.
- **Waking:** every change to the record through SAFT checks the condition right after saving, even if only a
  calculated field changes (for example through a new payment). The instance page shows "Waiting for Invoices: …,
  until … at the latest"; **Continue now** goes on as if the condition were met.
- **Record deleted:** the instance ends as cancelled.
- **Connected tables:** for tables of the table connector there is neither the trigger nor `wait` with `when`; SAFT
  does not notice changes in the external database. Wait for time instead and check with `if` afterwards.
- **Notifications:** if an instance that started by itself stops, the management of the app is told, not the person
  who saved.
- **Restore:** after restoring the data of an app, open instances continue with the restored data; SAFT checks all
  wait points again and tells the management.
- **Chains:** if a process changes the table it is attached to, the check warns. If processes and rules trigger each
  other more than 5 levels deep, the triggering save fails with a message.

### Starting by hand at the record

With `"manual": true` in the trigger (in the form the toggle **"Start by hand on the record"**) a process for a record
can also be started by hand, where the occasion is: **"Start workflow"** in the record's **"Workflows"** dialog
(icon in the row of the data list) and as a bulk action for marked records ([User guide 4.23](USER_GUIDE.md#423-workflows-at-the-record)). The dialog shows the
summary and the parameters of the process. A typical pattern is "Request approval":

```json
{
  "format": "saft-process/1", "kind": "process", "key": "freigabe_einholen",
  "trigger": { "on": "record", "table": "musikschule_rechnungen", "manual": true },
  "params": [
    { "name": "pruefer", "type": "person", "required": true, "label": { "en": "Who approves?" } },
    { "name": "prioritaet", "type": "text", "options": ["hoch", "normal"], "default": "'normal'" }
  ],
  "effect": [ { "command": "record.search", "table": "musikschule_rechnungen" }, { "command": "notify" } ],
  "steps": [
    { "id": "freigabe", "block": "human", "kind": "approve", "to": { "user": "param(pruefer)" }, "as": "ok",
      "title": { "en": "Approve invoice {{rechnungsnummer}} ({{param(prioritaet)}})" } },
    { "id": "melden", "block": "command", "command": "notify", "to": { "starter": true },
      "title": { "en": "Invoice {{rechnungsnummer}}: {{param(pruefer)}} has decided" } }
  ]
}
```

- **Who may start:** whoever may start the process (*Start process* per process) and read the table. The process must
  be active and approved. There is no new permission.
- **With or without `events`:** without `events` the process starts only by hand or from a rule; with `events` also on
  saving. Required parameters then need a default.
- **Several records:** one instance per record, at most 50 per click. Records where the process is already running or
  that the starting person cannot see are skipped; the message gives the number.
- **"Person" parameter:** the choice offers active members of the app who may read the record (with several: all
  marked ones), also according to their row access. SAFT checks this again at every start. A schedule skips a process
  with a required "Person" parameter because nobody enters it.
- **"Workflows" section:** shows running instances at the record with status, assignees and a link to the task, and
  the last ten finished ones with their result. Visible to everyone who reads the record; the links only for those who
  may see the instance or task. **"Withdraw"** cancels the instance (open tasks lapse) and is available to the starting
  person and to whoever monitors or manages the processes.
- **Not included:** connected tables and personal processes.

### Supplied patterns

SAFT ships four common workflows as **patterns**. You enable a pattern for a table; SAFT then creates a **copy** as an
ordinary process for a record, with `"manual": true` and the parameters of the pattern. You then edit the copy like
any other process; the pattern itself does not change.

| Pattern | Flow | Responsible |
|---|---|---|
| **Request approval** | task "Please approve: …" until the deadline; the person who started learns "Approved" or "Rejected" with the remark | a person chosen at start, or a role |
| **Request information** | task "Please provide information: …" with the question from the start dialog until the deadline; the answer goes to the person who started | a person chosen at start, or a role |
| **Remind me** | waits until the chosen date and then reminds the person who started in the bell | – |
| **Acknowledge** | task "Please take note: …" that can only be confirmed (`"kind": "confirm"`); the person who started learns it with the remark | a role |

The texts name the record by the first display field and the table, e.g. "Please approve: R-2026-001 (Invoices)", and
exist in all languages.

**Enabling:** **"Enable pattern"** is at the top of **Automation › Processes** (there you first choose app and table)
and in the **Table designer** when editing a table (for that table). The dialog asks for:

- **Pattern** with its description. If it is already enabled for the table, a hint names the existing copies; another
  one needs a different name.
- **Responsible:** "Person, chosen at start" (the start dialog asks for the person, see parameter "Person") or "Role"
  with a role of the app.
- **Deadline in days (default):** the start dialog suggests today plus this many days; the person starting can change
  the date.
- **Key, name and description:** prefilled (key e.g. `approval_rechnungen`, for another copy `approval_rechnungen_2`),
  name and description per language. The key is fixed afterwards; the permission *Start process* derives from it.
- **May start:** roles of the app that get the permission *Start process*. Suggested are the roles that read the
  table; they are offered only if you may edit the roles of the app (permission "Roles: edit").
- **Approve and activate right away** (default on): you approve the copy with your rights as with "Approve version 1".
  Without the tick, or if approval fails because of your rights, an inactive draft is created; the message names the
  reason.
- **How it runs:** the summary of the copy as the start dialog will show it later.

Enabling requires *Processes: manage* in the app. The dialog does not offer connected or inactive tables.

**Origin:** the page of the copy shows **"Pattern: Request approval, version 1"** among its details. If a later SAFT
update brings a newer version of the pattern, a hint appears there; the copy does not change.

**In app packages:** a copy is an ordinary process and travels in the package under `automations`, without a note of
its origin. The music school ships "Request approval" for invoices (role "Musikschule") and "Remind me" for students.

### Steps for people

With the block **`human`** a process waits for a person: an **approval** (`"kind": "approve"`, approve or reject with
a remark), an **input** (`"kind": "input"` with `fields`) or an **acknowledgement** (`"kind": "confirm"`, only confirm
with a remark, no rejecting). The task appears for the assignees under **My tasks**
([User guide 4.21](USER_GUIDE.md#421-my-tasks)), in the widget of the same name and in the bell; once it is done, the
process continues immediately. The example **"Zahlungsaufschub"** (payment deferral) of the music school asks the
starting person for reason and days and submits the request to the role "Schulleitung" (the office requests, the school management decides):

```json
{
  "format": "saft-process/1", "kind": "process", "key": "zahlungsaufschub",
  "trigger": { "on": "manual" },
  "params": [ { "name": "rechnung", "type": "record", "table": "musikschule_rechnungen", "display": ["rechnungsnummer"] } ],
  "effect": [ { "command": "record.search", "table": "musikschule_rechnungen" }, { "command": "notify" } ],
  "steps": [
    { "id": "antrag", "block": "human", "kind": "input", "to": { "starter": true }, "as": "antrag",
      "record": "param(rechnung)",
      "title": { "en": "Give reasons for deferring invoice {{param(rechnung).rechnungsnummer}}" },
      "fields": [ { "name": "grund", "type": "text", "required": true, "label": { "en": "Reason" } },
                  { "name": "tage", "type": "number", "default": "30", "required": true, "label": { "en": "Days of deferral" } } ] },
    { "id": "freigabe", "block": "human", "kind": "approve", "to": { "role": "Schulleitung" }, "as": "freigabe",
      "timeout": "add_days(today(), 5)", "record": "param(rechnung)",
      "title": { "en": "Defer invoice {{param(rechnung).rechnungsnummer}} by {{@antrag.tage}} days" },
      "text": { "en": "Reason: {{@antrag.grund}}" } },
    { "id": "ergebnis", "block": "if", "condition": "@freigabe.approved",
      "then": [ { "id": "freigegeben", "block": "command", "command": "notify", "to": { "starter": true },
                  "title": { "en": "Deferral approved" } } ],
      "else": [ { "id": "abgelehnt", "block": "command", "command": "notify", "to": { "starter": true },
                  "title": { "en": "Deferral rejected" }, "text": "{{@freigabe.comment}}" } ] }
  ]
}
```

- **`to`:** as for `notify`: `"starter": true` (whoever started), `role` (a role of the app) and `user` (a formula that
  yields a person, for instance a field of type "user" on the process's record or `param(x)` with a "Person"
  parameter); several entries add up. A role
  applies continuously: whoever gets it later sees the task too. If nobody is found who can complete the task, it
  is created anyway, and those who manage processes receive the message "Task without a recipient".
- **`record`:** the record the task is about, e.g. `"record": "param(rechnung)"` or `@name` from an earlier step.
  “My tasks” shows it as a link, so nobody has to look for it. Without it the task is attached to the record of the
  process or the hit; in a process without a record (started by hand) therefore to none. If the parameter is empty
  when the process runs, the task is created without a link. In the form the field is called **“For which record”**.
- **Who sees it:** active members of the app among the assignees and, if the task is attached to a record, only those
  who may read that record; selected people must see its table. The bell, too, only reports it to them. Whoever has *Processes: manage* sees and completes every open task of
  the app. Whoever completes first completes for everyone.
- **`title` and `text`:** per language with placeholders (`{{field}}`, `{{param(x).field}}`, `{{@name.field}}`), filled
  in when the task is created.
- **`fields`** (only for `input`): the same description as `params` (name, type, label per language, required,
  default, for "record" table and display fields); the task's form is that of the start dialog.
- **`as`:** afterwards the result is available as a variable: `@name.approved` (true/false) and `@name.comment` for an
  approval, `@name.comment` for an acknowledgement, `@name.<field>` for an input – across later wait points too. An
  acknowledgement does not count as an approval: before a sensitive command the check still requires an approval
  (`approve`).
- **`timeout` and `on_timeout`:** as for `wait` with `when`. With `on_timeout` the task shows "Expired" after the
  deadline and the blocks below run. Without `on_timeout` SAFT reminds the assignees and the management once in the
  bell; the task stays open, the instance keeps waiting.
- **Who acts afterwards:** the piece after completion works with the process's effect; the activity log shows the
  person who completed it. After the next wait point it shows nobody again.
- **Instance page:** status "Waiting for task" with **"Waiting for the task …"** and **"Open task"**; the log names who
  approved, rejected, entered or took note, without the values. A step appears in the log only once it is done; while
  the instance waits for its first task, the log shows "No steps yet". "Continue now" does not exist at a task – complete it as the
  management. If the instance is cancelled or fails, its open tasks are cancelled.
- **Not in `foreach`:** `human` and `wait` never stand in a `foreach`; rules and runs do not know `human`.

**Tasks without waiting:** the command **`task.create`** creates a task **to do** without anyone waiting for it – in
rules after saving, in runs per hit and in processes. Entries as for `notify` (`to`, `title`, `text`), plus `timeout`
as a deadline: when it is reached, SAFT reminds once. The task is attached to the saved record or the hit; in runs and
processes `record` names another one as with `human` (rules do not know this). In the
effect `task.create` appears like `notify`, a trial run creates no task, and it cannot be undone. Personal runs and
rules create tasks only for their owner. In the forms the action is called **"Task for …"**.

### Repeating, subprocesses and sets

**Repeating:** `repeat` runs its `steps` and then checks `until`. If the condition does not hold, the next pass
follows, at most `max` times (default 10, at most 100). When `max` is reached, the blocks under `on_max` run and then
the rest of the process; without `on_max` the instance fails and the administration receives a notification. A pass
may wait; the log shows each pass separately. After each command the process reads the records it reads through
`param(x)` or `@name` again; `until` thus sees what the pass has changed.

```json
{ "id": "mahnen", "block": "repeat", "until": "offen <= 0 or mahnstufe >= 3", "max": 3,
  "steps": [
    { "id": "erhoehen", "block": "command", "command": "record.update", "values": { "mahnstufe": "mahnstufe + 1" } },
    { "id": "warten", "block": "wait", "for": { "days": 10 } } ],
  "on_max": [ { "id": "melden", "block": "command", "command": "notify", "to": { "role": "Musikschule" },
                "title": { "en": "Invoice {{rechnungsnummer}} still open after three reminders" } } ] }
```

**Subprocesses:** `call` starts another process of the same app that is saved for everyone and approved. `process`
names its key, `params` its parameters as formulas. A process for a record receives the record with `record` or,
without it, the caller's record or hit of the same table.

- **Waiting:** With `"wait": true` (default) the caller waits until the subprocess ends and then continues at once.
  The instance page shows "Waiting for subprocess" with **"Open subprocess"**; "Continue now" does not exist there.
  With `"wait": false` the caller continues immediately.
- **Result:** With `as`, `@name.done` (ended as done), `@name.status` (`done`, `failed`, `cancelled`) and
  `@name.started` (started) are available. Processes exchange values through records.
- **Errors:** If a subprocess that is waited for does not end as done, the caller fails too; with
  `"on_error": "continue"` it continues and can check `@name.status`.
- **Already open:** If the process already runs for the record, `call` starts no second one; the log notes "Not
  started: the process already runs for this record.", `@name.started` is false and the caller does not wait.
- **Cancelling:** Cancelling the caller also cancels the subprocess it waits for.
- **Effect and approval:** The subprocess works with its own effect and approval. The caller's effect lists "Start
  process"; only someone with *Processes: manage* may therefore approve it. If a process calls itself again through
  others, the check rejects it; more than 5 levels within each other fail.
- **Instance page:** Under details the subprocess shows **"Called by"**, the caller **"Subprocesses"**, each with a
  link.

**Sets:** `select` and directly after it `foreach` work through a set as in a run, without a preview. Each hit runs
in its own transaction; an error for one hit leaves the others intact (`on_error`: `continue`, `pause` or `fail`). The
instance page shows "Per hit: … processed · … with errors". `do` contains only `command`, `if` and `call` without
waiting; to wait per hit, call a process for a record. A repetition contains no set. The example **"Offene Rechnungen
überwachen"** of the music school starts "Zahlung überwachen" for every sent invoice with an open amount that is not
watched yet:

```json
"steps": [
  { "id": "offene", "block": "select", "table": "musikschule_rechnungen", "as": "offene",
    "where": "status = 'versendet' and offen > 0", "order": ["faellig_am"] },
  { "id": "je_rechnung", "block": "foreach", "in": "@offene", "do": [
      { "id": "ueberwachen", "block": "call", "process": "zahlung_ueberwachen", "wait": false } ] }
]
```

**Schedule:** The task type **Start process** ([chapter 17](#17-runs-automation), "Schedule") also starts a process
without a record, with the defaults of its parameters and without a person. It skips while an instance started by the
schedule is still open; manually started ones do not count. The page of a process shows its schedules. Processes for a
record cannot be scheduled.

### Approving and starting

Approval, versions and the declared effect work as for runs ([chapter 17](#17-runs-automation)): a process works with
the rights of its effect, independent of the starting person, and only someone who has *Processes: manage* in the app
and holds these rights personally may approve.

- **Permissions:** *Processes: manage* for creating, changing, approving, deleting and starting; per process the app
  permission **Start process: <name>**, which is created with the process and granted in the role form. Whoever
  starts sees and controls their own instances. *Processes: monitor* sees and controls all instances without
  changing or starting processes (see "Monitoring, retrying and undoing").
- **Several instances:** "Start" is never locked; a process runs once per case. Passing the same record twice starts
  two instances.
- **Without a person after the wait point:** Up to the first wait point the starting person is in the activity log,
  afterwards nobody. This holds whether the task, a page or "Continue now" woke the
  instance. After a step for people, the person who completed it appears until the next wait point.
- **New version:** Waiting instances finish with their version; the new version applies to new instances.

### Waiting and continuing

- **Waking:** The system task **Continue processes** ([Scheduled tasks](#12-scheduled-tasks)) runs every 5 minutes
  and continues what is due. Without cron and web cron this happens when the list of processes, the page of a process
  or an instance is opened.
- **Instance page:** state "Waiting" with **"Waiting until …"**, below it the log per step. **Continue now** (only
  with *Processes: manage*) skips the remaining waiting time after a confirmation. "Cancel" ends the instance; what it
  has done remains, and a subprocess it waits for is cancelled with it. Retrying and undoing are described
  in the next section.
- **No expiry:** Waiting and paused instances of a process do not expire; the waiting time of runs (24 hours) does not
  apply to them.
- **Notification:** If a piece fails after a wait point or pauses at a limit, the starting person and everyone with
  *Processes: manage* or *Processes: monitor* in the app get a notification in the bell with a link to the instance.
  If the starting person's account is deactivated, it only goes to managers and monitors.
- **Approval invalid:** If a process loses its approval (chapter 17), waiting instances are not woken. If you approve
  the same version again, they continue by themselves once their time is over; if you approve another version, they
  are cancelled.
- **Locked app:** During a backup or restore nothing is woken; the instances get their turn on the next pass.

### Monitoring, retrying and undoing

- **Permission *Processes: monitor*:** Whoever has it in an app sees the instances of all runs and processes for
  everyone, pauses, resumes and cancels them, retries a step and undoes them. They see the definitions read-only:
  changing, approving and starting stay with *Processes: manage* or the permission per run or process. Not included
  are "Continue now" at a wait point, completing other people's tasks and downloading the collected file of a run.
  Personal runs and assistant runs are only seen by their owner and by whoever manages the app.
- **Automation › Monitoring:** the instances of the apps in which you manage or monitor, across runs, processes and
  assistant runs. By default the filter "State" shows what is open or failed; further filters are "Kind", "Origin"
  (manually, schedule, on save, from a rule, as subprocess, assistant), **"Scope"** and "Person". The search field
  searches name, person and message. A click opens the instance.
- **Scope:** a column in the lists and an entry on every instance page, independent of the origin: *One-time* (carries its
  definition itself), *Personal · name* or *For everyone*. *Definition deleted* means that the run or process of the
  instance no longer exists; it is then called "Deleted definition". As it no longer belongs to a definition, you only find
  it here: set the filter "Scope" to *Definition deleted* and clear the filter "State".
- **Whoever only saved does not control:** If a process starts on save, from a rule or as a subprocess, the
  triggering person sees the instance, but only managers and monitors can pause and cancel it.
- **Retry step:** If a process failed because of an error in a step (a command, a formula, a rule refuses) or
  because of a failed subprocess, the instance page shows **"Retry step"**. Fix the cause first. Then the failed
  section runs again from the last wait point; what it had written in the first attempt was not saved. In a set it
  starts at the failed hit. The log keeps the failed line and marks the new ones with "Attempt 2". The button is not
  offered when the definition itself ended the process (block "fail", deadline without "on_timeout", repetition
  without "on_max"), after a cancellation and after an undo. If a calling process waited for the instance, retry the
  step there (link "Go to calling process"); it starts a new subprocess.
- **Undo:** A finished, failed or cancelled process can be undone like a run
  ([chapter 17](#17-runs-automation)) once all its subprocesses have ended too. The undo takes back the instance and
  all subprocesses in one pass; the button therefore only exists at the topmost instance. The confirmation names the
  number of subprocesses and what stays: notifications, documents, assigned numbers, tasks, and processes started
  via "process.start".
- **Deleting fields and tables:** A deactivated field or table cannot be deleted in the table designer while a
  version with open instances uses it, even an older version. The message names the run or process, the version and
  the number of instances. Wait for them to end or cancel them. The current version of a process for everyone that is
  active or has lost its approval blocks as well; first change the process or deactivate it. SAFT updates a renamed
  field in the processes ([Used in](#used-in)).


### Emails and sensitive steps

- **Building block "Email to …":** In runs ("Steps", step per hit), in rules after saving ("When … and … then") and
  in processes (JSON, command `mail`). Recipients are the person who started or saved, a role of the app, a person
  from a field of type person and **addresses**. People receive the email at the address of their account and in
  their language, addresses in the default language of the installation. Subject and text can be entered per
  language, with placeholders such as `{{nummer}}`; the reply-to address is optional.
- **Address from a field:** People without a login, such as customers or invoice recipients, receive the email via
  "Address" with a placeholder, also through a link, e.g. `{{kontaktperson.email}}` for the contact person of an
  invoice. **Address from field** offers the fields with an email address (check "Email" or "mail" in the name) and
  inserts the placeholder. The collapsible **Help on sending emails** sums this up.
- **When it is sent:** only after the step or record is saved, never in a trial run. If saving is rolled back,
  nothing goes out. The sender is the address from the settings, the name comes from the letterhead of the app. Each
  address counts against the **Emails** limit (`limits.max_mails`); when it is reached, the run pauses.
- **Sending documents:** `document.generate` with `"send": true` (in the JSON) sends each document to the address of
  the template, with its subject and text. The template needs an address; the effect names `document.send`.
- **Permissions:** Whoever approves a run, rule or process with emails needs **Emails: send**, for documents
  **Documents: send**. Personal runs send emails only to their owner, personal rules none at all; proposals of the
  assistant contain no emails.
- **Sensitive:** What goes outside and cannot be undone counts as sensitive; the summary says so ("Goes outside,
  cannot be undone"). The check warns in a process when nobody approves before a sensitive step (step for people
  "Approve"), except before a process started by hand waits for the first time; for a run, when it sends without a
  preview or on a schedule without confirmation. The bell and “Create task” are not sensitive; they stay in SAFT.
- **Failure:** If sending fails (mail server), the saved changes stay and nothing is sent again. The log of the
  instance marks the step, and the bell reports it once to the starting person and to monitoring; for a rule to the
  person who saved.
- **Undo:** Sent emails and documents remain; the confirmation names their number.

### Files and reports

- **Run report:** In runs under "First" and in processes (JSON, command `report.run`). Choose a saved report of the
  app, the file format (Excel, CSV or none) and under **As variable** a name, e.g. `attendance`. The file is the same as
  the export of the result page and is kept with the instance; the instance page offers it for download. With the
  name, later steps have: in texts `{{@attendance.count}}` (number of rows) and `{{@attendance.file}}` (file name), in
  conditions `@attendance.count > 0`. The values of single rows are not variables; they are in the file.
- **Which reports:** A run or process for everyone runs only **shared** reports of the app, without the row access of
  a person, and whoever approves it must be allowed to run the report themselves. If it is deleted or no longer shared
  later, the step fails. A personal run runs any report the owner can see, with their row access.
- **As attachment:** In the step *Email to …* choose the reports from "First" under **Attachments**; together at most
  10 MB, otherwise the step fails before anything is sent. Example "weekly report": schedule every Monday, switch
  "Select records …" off, under "First" the report as `attendance`, then a *Condition* `@attendance.count > 0` with
  *Email to …* the role school management, attachment `attendance`.
- **Attach file:** to a file field of the hit or of another record. The source is either the file of a report from
  "First" or the files of a file field of another record of the app (such as the contract of the linked customer),
  optionally only those with a given name; they are copied. Without **Replace existing files** they are added to the
  existing ones up to the maximum of the field; SAFT checks file kinds and size as for an upload.
- **Remove file:** all uploaded files of a file field or only those with a given name. Generated documents stay.
- **Permissions:** Attaching and removing need the same permissions as *Change record*, plus reading for the source;
  target and source are in the own app. There are no new permissions.
- **Undo:** Attached files go, removed ones come back; SAFT does not delete them as long as the instance exists. The
  confirmation names their number.
- **Not in rules:** Rules do not know these steps; use runs and processes for them.

### Exports, imports and jobs

- **Where:** In runs directly under "First" (not in a condition and not per hit) and in processes (JSON, commands
  `export.start`, `import.start`, `work.start`). Rules do not know these steps.
- **Export data:** a table of the app whose switch **Allow export** is on, optionally with a **condition** (formula,
  parameters as `param(name)`) and a choice of fields, as Excel or CSV. The file is the same as an export from the list.
- **Import data:** into a table of the app whose switch **Allow import** is on (not a connected table). The file (xlsx
  or csv) comes from the file field of a record, usually from a parameter of type "Record"; if the field holds several
  files, name the file. SAFT maps the columns by their headers as in an import from the list; validation rules always
  run. An import counts against the run's `max_records` limit; a bigger file fails before anything is written.
- **Start job:** a job that describes its parameters, such as "Take snapshot" for a connected table or a job
  from a plugin. Parameters appear by type: text and number as a value, date and yes/no as a formula (e.g. `today()`
  or `@export.count > 0`). A job that does not say what it does counts as "external"; the check then warns as for an
  email (see [Emails and sensitive steps](#emails-and-sensitive-steps)).
- **Wait for it to end:** With the switch on, the run only continues once the job is done; until then the instance is
  *Waiting for job*. Only then are the file and the count available. With the switch off, the run only starts the job
  and continues. **If the job fails:** cancel the run (default) or continue.
- **As variable:** With a name, e.g. `export`, later steps get `{{@export.count}}` (rows or records),
  `{{@export.status}}`, `{{@export.file}}` and in conditions `@export.done`. The file of an export goes under
  **Attachments** of an *Email to …* or with *Attach file* into a file field; the instance page offers it for download.
- **Where files live:** For files that runs import or keep, create a table of the app with a file field, e.g. "Import
  files" or "Exports", with one record per purpose. A run takes the file via a parameter of type "Record" or a fixed
  record; an export gets there with *Attach file*. Storage locations outside SAFT (directory, SFTP) do not exist yet.
- **Rights:** Whoever starts needs the same rights as for an export or import by hand (*Export*; *Create* and
  *Import*, plus reading the source), with their own row access. A run or process for everyone exports without row
  access; whoever approves it needs these rights themselves or must be allowed to start the job with the fixed
  parameters. There are no new rights.
- **Undo:** Imported records go to the recycle bin. Exports and other jobs remain; the confirmation names them.

### Reports and menu entries

- **Where:** In runs directly under “First” and in processes (JSON, commands `report.create`, `report.update`,
  `report.delete`, `menu.create`, `menu.update`). Rules do not know these steps. Document templates and scheduled
  tasks follow later.
- **Create report:** as a copy of a report of the app with a new name (placeholders allowed, e.g.
  `Revenue {{param(quarter)}}`) and description. An entirely different structure goes through the JSON
  (`definition`) or the assistant. A run for everyone creates a **shared** report; it belongs to the person who
  approves the run. A personal run creates an **own, unshared** report.
- **Change report:** name and description; empty entries stay as they are. A personal run only changes own, unshared
  reports.
- **Delete report:** The run refuses as long as a menu entry points to the report or another active run or process
  runs it or puts it into a menu. Its dashboard cards go with it.
- **Create menu entry:** label per language (placeholders allowed), target (a report, also one just created such as
  `@new`, a table, or none for a group), group (empty: the app's “Reports” group), icon and position (1 = first,
  empty: at the end). At most three levels. Only in runs and processes for everyone.
- **Change menu entry:** label, group, icon and position; empty entries stay as they are.
- **As variable:** With a name, e.g. `new`, `{{@new.title}}` (name) and `@new.report` (key), or `{{@new.menu}}` for a
  menu entry, are available.
- **Rights:** Whoever starts or approves needs the same rights as by hand: *Reports: create* and reading the table,
  the right on the report to change and delete it, *Menus: create* or *Menus: edit*. There are no new rights.
- **Undo:** Created reports and menu entries are deleted as long as they have not been changed since. Changes and
  deletions cannot be undone; the check warns about this and the summary says so. The confirmation names what remains.

### Assistant for processes

With the app permission **AI assistant: Automation** the **Assistant** button on **"Create process"** and **"Edit
process"** opens a window next to the form, as for [runs](#assistant-for-runs) and [rules](#assistant-for-rules). The
person also needs *Processes: manage* in the app, the main switch and a configured provider
([chapter 13](#13-ai-functions)). Describe the process in your own words: what starts it, what it waits for, who
decides and what happens then, e.g. "Follow-up: at the start I choose a student and a number of days. After that time
the role Musikschule should get a task to call the student."

- **Getting there:** "Create" in the lists **Rules**, **Runs** and **Processes** opens the page with the assistant's
  window when the conditions for the "Assistant" button are met; the lists have no button of their own for it.
- **Draft:** The assistant works on the process as it is in the form (also after changes in the "Steps" form or the
  JSON). It sets parameters and the trigger ("by hand" or "for a record" with table, events, fields and condition) and
  changes steps by their identifier; the others stay. It builds all steps of the form: wait, task for people,
  condition, repeat, subprocess, selection and "for each match", abort, end, and the commands, including e-mails,
  documents, reports, exports and work items. After each step SAFT checks as on the page; the assistant corrects an
  error once, and names it if it remains.
- **New process:** The template that "Create process" starts with counts as an empty process for the assistant; its
  example step does not stay. If you have already changed the template, it continues from your state.
- **One process per page:** If the request needs a second process, the assistant builds only this one and describes
  the other. It calls an existing process of the app as a **subprocess**.
- **Below the answer:** **"Check"** (without errors or with how many), warnings, the **trial run** and the **summary**
  in sentences, without AI. The trial run goes to the first wait point or to the end, saves nothing and notifies
  nobody. There is none when the process starts for a record or a required parameter has no default; the record or the
  value is missing then.
- **Apply:** **"Apply"** puts the process into the JSON, with the effect SAFT derives; the "Steps" form follows from
  it. When creating, the assistant fills the empty fields name and description. **"Undo"** restores the state before
  applying. Saving is done with **"Create"** or **"Save"**; the process only runs after
  [approval](#approving-and-starting). The AI never saves and never approves.
- **Explain:** On request ("Explain this process to me") the assistant explains the process in more detail and
  changes nothing.
- **Schedule:** The schedule is not part of the definition. For "every month" the assistant builds a process started
  by hand and points out that the schedule is set up after approval.
- **Data level 0:** The model sees tables, fields, formulas, the process, check errors and error codes of the trial
  run, plus the names of the roles, the other processes, the reports and the document templates of the app. No records
  and no counts. The conversation is one session per person and process; when creating, it moves to the new process
  with "Create".
- **Model:** Entry "Automation" under **Model per assistant** ([Setup](#setup)), shared with runs and
  rules.

### Processes of the assistant

With the app permission **AI assistant: work with data**, the [Assistant · Data](#assistant--data) also proposes
**processes** when the request is about later (“remind me”, “when paid”, “ask me first”;
[User guide 4.22](USER_GUIDE.md#422-processes-with-the-assistant)). Like its runs, such a process is a single instance
without a definition in the list; it is listed under **Automation › Processes** in the tab **“One-time”** and
in **Monitoring** with the kind *Process*.

- **What is allowed:** waiting (time, date, record with deadline), steps for people and tasks only to the person
  herself, record commands, notifications to the person, conditions, repeating and starting a process for everyone that
  the person may start. No schedule, no trigger on saving, no declared effect;
  plus e-mails, reports, files and jobs (see below).
- **Hold points mandatory:** a sensitive step (deleting, changing by condition, anything that goes outside and cannot be
  undone) after a wait point needs a step for people “Approve” to the person before it; otherwise SAFT rejects the
  proposal. Creating tasks and notifications do not count as sensitive.
- **Approval:** only the person approves. **“Run until”** is mandatory (column `run_until`), default and maximum 30
  days from today. The trial run goes up to the first wait point.
- **Who acts:** after every wait point the process acts as this person, with her table and row permissions at the time
  of the step, whoever wakes it (including “Continue now” by the managers).
- **Holding:** before every piece SAFT checks account, app permission and run time. If something is missing, SAFT holds
  the instance (**“Paused: run time or permission”**, code `processes.adhoc_held` in the log) and tells the person and
  everyone with **Processes: manage** in the bell. The task type “Continue processes” holds expired instances; without
  cron this happens when the page is opened. Only the person may continue or extend (at most 30 days), and only with a
  valid permission; the managers can pause and cancel.
- **Usages:** a field or table needed by an open, approved process of the assistant cannot be deleted while it runs;
  cancel it first.
- **Not savable:** “Save for me” does not exist for processes of the assistant.
- **E-mails, reports, files and jobs** (runs and processes of the assistant): allowed are `mail` to the person, to
  persons from a field or to addresses from placeholders (no roles, no written addresses, no `reply_to`, attachments
  only to the person), documents with sending, `report.run`, `file.attach`, `file.detach`, export, import and jobs
  that only read (`x-effect: read`), own unshared reports without menu entries. If a proposal sends, it carries the
  limit **“Send at most this many emails”** with **0**; the approval requires at least 1 and the person's rights for
  sending, export, import or job as by hand. The trial run sends nothing, starts no job and keeps no file. If the
  person lacks the right of a step after a wait point (such as *Emails: send*), SAFT holds the instance (reason in the
  log: right for a step) instead of letting it fail. An open instance keeps the reports it names: they cannot be
  deleted while it runs.

### Overview and groups

**Automation › Overview** shows the runs and processes of the current app as tiles
([User guide 4.24](USER_GUIDE.md#424-the-automation-page)). The menu entry is visible to anyone who may start a run or
process in an app, has *Processes: manage* or *Processes: monitor*, or owns personal runs.

- **Groups:** the **"Groups"** button at the top right (only with *Processes: manage*) opens the list of groups with
  tabs per app. A group has a name and a description per language and an **order** (smaller numbers come first).
  Assigning: in the form of the run or process, the **"Group"** field in the first section; only groups of the same
  app are offered, and personal runs have no such field. The lists of runs and processes have the **"Group"** column
  and filter (including "without group"). Rules have no group.
- **Deleting a group:** the confirmation says how many runs and processes will then be under **"Other"**; they keep
  running unchanged. The change appears in the history of each definition.
- **Who sees what:** a tile appears if the person may start the run or process, or for their own personal runs. Those
  with *Processes: manage* also see **inactive** and **not yet approved** definitions on the page, dimmed with
  **"Edit"**; the dashboard card shows only what can be started. Empty groups are left out.
- **"Needs attention" tab:** for *Processes: manage* and *Processes: monitor*: failures of the last 7 days, held
  instances (including "Paused: approval invalid"), definitions with an invalid approval, and for managers only open
  requests and rules with errors. **"Show all"** opens **Monitoring** with the matching filters; it has the new filter
  **"Run or process"**.
- **App package:** groups travel with the part "Rules, runs and processes", including the assignment (from SAFT 0.19.0,
  `saft_min`). On update, the change plan creates, changes and removes groups; a copy of the app gets its own groups.
  The music school demo ships "Invoicing" and "Payments" from 1.15.

### Start permissions and "Who may do what"

Roles of the app determine who may start a run or process. From SAFT 0.19.0 there are two ways that **add up**:

- **Permission per definition:** *Start run: <name>* or *Start process: <name>*.
- **Permission per group:** *Start group: <name>* is created with the [group](#overview-and-groups) and applies to
  every run and process in the group – also to ones assigned later. Whoever has it may start, even without the
  permission per definition; a definition cannot withdraw it. Whoever has *Processes: manage* may start everything
  anyway.

Both permissions can be maintained from two sides, with the same result:

- in the [role form](#2-roles-and-permissions), tab "Permissions", under **"Permissions of this app"**;
- in the form of the run, the process or the group in the field **"May start: roles"**. The roles of the app are
  offered; only people with *Roles: edit* can change them, otherwise the list is shown as text. Run and process name
  below it which roles may start via the group. Personal runs do not have the field.

Renaming a group does not change the permission, only its label. If the group is deleted, the permission is removed;
the confirmation names the roles that had it. When a role's start permission changes, SAFT checks the approvals as with
the role form.

**"Who may do what":** the button on **Automation › Overview** opens a matrix of the current app, read only. It is
visible with *Processes: manage*, *Processes: monitor* or *Roles: view*.

- **Rows:** the runs and processes by group, then "Other", last **"Buttons on records"** (rules with a button; rules
  have no group). Inactive and unapproved definitions are marked.
- **Columns:** the roles of the app. A cell shows whether the role may start – green check: permission per
  definition, blue group icon: via the group, grey shield: via *Processes: manage* – and whether it is responsible in a
  task of the flow.
- **Declared effect:** what the approved version may do (e.g. "Generate document: Invoices" or "Start process: Zahlung
  überwachen (process.start)").

Profiles and directly granted permissions are not in the matrix; check what a role really may do via **View as
role**. In the app package the group permission travels in the roles' permissions; from 1.16 the music school demo
grants the start permissions of the role "Musikschule" via "Invoicing" and "Payments".

## Appendix A – Permissions at a glance

All permissions, grouped by topic, with the label shown when editing a [role](#2-roles-and-permissions). Users receive
permissions only through roles. The **super admin** always has all permissions, including future ones; some actions are
reserved for the super admin and cannot be granted to any role: **View as role** and **removing apps with content**.
“View” is in each case the prerequisite for the other permissions of an area (page and menu entry). In a role with an app, app permissions take effect only in that app; system permissions belong in a profile ([chapter 2](#2-roles-and-permissions), “Permissions end at the app”).

**Users and access**

| Permission | Effect |
|---|---|
| Users: view | open the list of users (Administration › Users and access › Users) |
| Users: create | create and invite new users |
| Users: edit | name, e-mail, roles, activation, reset the second factor |
| Users: delete | delete users |
| Roles: view | open the “Roles” and “Profiles” lists; in a role with an app only roles of that app, “Profiles” only through a profile |
| Roles: create | create and copy roles and profiles; “Copy as profile” only through a profile |
| Roles: edit | change the permissions, data permissions and menu entries of a role; in a role with an app only permissions of that app, never system permissions; the default role and “Convert into a role of an app” only through a profile |
| Roles: delete | delete roles (not *super-admin* and not the default role) |
| Roles: assign | give people roles and take them away (“Members” tab, role selection in the user form); in a role with an app only roles of that app, profiles only through a profile, never *super-admin* |
| Identity providers: view | see the providers for signing in via SSO |
| Identity providers: create / edit / delete | set up, change, remove providers (Entra ID, SAML) |
| Authentication settings: view / edit | sign-in mode (local, SSO, both), two-factor obligation, emergency sign-in, default role of new users, “Forgot password” |
| Activity log: view | see all recorded changes (Administration › Operations) |

**Application and operations**

| Permission | Effect |
|---|---|
| Global settings: view / edit | name of the application, logo, colour scheme, AI assistants (provider, model, switches); the installation's letterhead (Administration › Application › Letterhead) |
| Documents: manage | edit an app's letterhead and document templates (app permission, see [chapter 16](#16-documents)) |
| AI assistant: Documents | AI assistant in the document templates of an app (app permission, see [chapter 16](#16-documents)) |
| AI assistant: work with data | Assistant · Data (button with a star) in an app (app permission, see [Assistant · Data](#assistant--data)) |
| Documents: send | send created documents by email (app permission, in addition to *Documents: generate*; granted to nobody after installation) |
| Emails: send | send emails from runs, rules and processes (command "Email to …"); whoever approves a run, rule or process with emails needs it (app permission, see [chapter 19](#19-processes-automation), "Emails and sensitive steps") |
| Documents: generate | create and download documents from templates (app permission, plus read permission on the table; storing in a file field also needs the edit permission, removing created documents the delete permission) |
| Processes: manage | create, change, approve and delete an app's runs and rules, start runs and control all their instances (app permission, see [chapter 17](#17-runs-automation) and [chapter 18](#18-rules-automation)) |
| Processes: monitor | see, pause, resume and cancel the instances of an app's runs and processes for everyone, retry a step and undo them; read definitions only; list *Automation › Monitoring* (app permission, see [chapter 19](#19-processes-automation), "Monitoring, retrying and undoing") |
| Processes: own automations | create, start, schedule and undo personal runs in the app; they run with one's own permissions; personal rules with "Then: message to me" (app permission, see [chapter 17](#17-runs-automation) and [Personal rules](#personal-rules)) |
| AI assistant: Automation | assistant on the pages of a run, a rule and a process (app permission, in addition to *Processes: manage* or *Processes: own automations*; see [Assistant for runs](#assistant-for-runs), [Assistant for rules](#assistant-for-rules) and [Assistant for processes](#assistant-for-processes)) |
| AI assistant: Formulas | AI help in the formula editor: “Suggest” from a description and “Explain formula” (app permission; applies in the app of the table, for reports and row restrictions in the current app) |
| Start run: <name> | start this run and control one's own instances (app permission, created with the run) |
| Start process: <name> | start this [process](#19-processes-automation) and control one's own instances (app permission, created with the process) |
| Start group: <name> | start every run and process of this group and control one's own instances, in addition to the permissions per definition (app permission, created with the group, removed with it; see [Start permissions and "Who may do what"](#start-permissions-and-who-may-do-what)) |
| Run rule: <name> | trigger the button of this rule in the data view (app permission, created with the approval of a rule with the event button, see [Button in the data row](#button-in-the-data-row)) |
| Menus: view / create / edit / delete | maintain the menu tree (groups, entries, order, permissions of entries) |
| Apps: view | open the “Apps” page and the data model per app |
| Apps: manage | create, edit, activate and deactivate apps, upload the manual, move tables, delete empty apps |
| Apps: export | download an app as a file (`saft-app/1`) |
| Apps: back up | view the backups of an app and “Back up now” (download, delete: super admin only) |
| Apps: install | install an app from such a file, also as a copy |
| Apps: update | update an installed app from a newer file of the same app (change plan) |
| AI assistant: App designer | design and create a new app on the page "Design app" (system permission, through a profile) |
| AI assistant: design the app | extend an app with tables and fields on the page "Design app" and maintain its business concept; also sends the business concept to the report assistant (app permission, plus creating tables; see [Apps](#15-apps-business-applications)) |
| Plugins: view | “Plugins” page with version, status and dependencies |
| Plugins: manage | switch plugins on and off, create their menu entries, clean up leftovers of uninstalled plugins, download the development context |
| Scheduled tasks: view | list of tasks and their runs |
| Scheduled tasks: create / edit / delete | set up, change (also “Run now”), remove tasks |
| Scheduled tasks: see technical details | error details of failed runs (stack trace) |
| Jobs: see all | "Jobs" page with the jobs of all people; download their results |
| Jobs: cancel other people's | cancel jobs of other people (everyone may cancel their own) |
| Jobs: see technical details | error details of failed jobs (stack trace) |
| System log: view | read the server's log file (read only) |
| AI assistant: Help | use the AI help assistant (“?” button) |

**Data modelling**

| Permission | Effect |
|---|---|
| Table designer: view | list of tables and their structure |
| Table designer: create | create new tables |
| Table designer: edit | change fields, rules, details, settings of a table |
| Table designer: delete | permanently delete fields and tables (after deactivating) |
| Table designer: import | create a new table with data from an Excel or CSV file |
| AI assistant: Table designer | use the AI table assistant (describe the table, adjust with AI) |
| Database connections: view / create / edit / delete | maintain and test connections to external databases |
| Table connector: view | see connected tables and their data snapshots |
| Table connector: create | connect external tables (also bulk linking) |
| Table connector: edit | change connected tables, re-read, assign a connection, manage data snapshots; keep the linked tables when deleting a connection |
| Table connector: delete | remove linked tables, also together with their connection |
| Table links: view / create / edit / delete | links for reports between tables without a relation field |

**Reports and dashboard** (the report permissions apply per app)

| Permission | Effect |
|---|---|
| Reports: view | open shared and own reports |
| Reports: create | create own reports |
| Reports: edit / delete | change or delete reports – also those of other people |
| AI assistant: Reports | use the AI report assistant |
| Dashboard widget: My last sign-in | card with the own sign-in before the current one and failed attempts since |
| Dashboard widget: My sign-ins | card with the own recent sign-ins |
| Dashboard widget: My recent changes | card with the own recent changes to data |
| Dashboard widget: My tasks | card with the own open tasks from processes, rules and runs; granted by migration to all roles with "My recent changes" |
| Dashboard widget: Changes to my account | card with changes to the own user account |
| Dashboard widget: Recent changes (system-wide) | card with all recent changes; also needs *Activity log: view* |
| Dashboard widget: My reports | pinned reports as cards; also needs *Reports: view* |
| Dashboard widget: Scheduled tasks (status) | card with the state of the tasks; also needs *Scheduled tasks: view* |
| Dashboard widget: User overview | card with the number of active and inactive users, without role and with SSO; also needs *Users: view* |
| Dashboard widget: Sign-in activity | card with the sign-ins of all users; also needs *Users: view* |
| Dashboard widget: Identity provider status | card with the state of the SSO providers; also needs *Identity providers: view* |

**Data per table (data permission matrix)** – per table of the table designer and per connected table, granted in the
matrix of the role:

| Permission | Effect |
|---|---|
| View | read records; prerequisite for all other data permissions |
| Create | enter new records |
| Edit | change records |
| Delete | delete records (to the trash) |
| Export | download the list as Excel/CSV/PDF – only if export is allowed for the table |
| Import | read new records from a file – only together with *Create* and if import is allowed |

For connected external tables, *Create*, *Edit* and *Delete* exist only if writing is enabled for the table. Tables of a
deactivated app can only be used by the super admin.

**Permissions of plugins** are listed under the plugin's name, e.g.:

| Permission | Effect |
|---|---|
| Stock transfer: Perform transfers | transfer stock between storage locations |
| Stock board: View stock matrix | open the stock board (stock per item and location) |
| Stock board: Transfer on the stock board | transfer directly on the stock board |

The **Plugins** page shows which permissions a plugin brings; if it belongs to an app, role management offers its permissions only to roles of that app. Likewise its dashboard
tiles, field rules, formula functions and task types are only offered in that app; rules, formulas and tasks already
set up stay valid. Plugins without an app of their own are available in all apps.
