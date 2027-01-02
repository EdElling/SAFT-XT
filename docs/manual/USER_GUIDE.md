# SAFT XT – User Guide

[Deutsch](USER_GUIDE.de.md) · **English** · [Français](USER_GUIDE.fr.md) · [Italiano](USER_GUIDE.it.md)

**Version:** 0.1 · **Audience:** users

**Other guides:** [Administrator guide](ADMIN_GUIDE.md) · [Frequently asked questions](FAQ.md) · [System administration](SYSADMIN_GUIDE.md)

> **About the figures:** The figures are screenshots of the application with the demo data. The red numbers in the
> figures refer to the explanations in the text.

---

## Contents

- [1. Basic terms](#1-basic-terms)
- [2. Signing in and out](#2-signing-in-and-out)
- [3. Interface and dashboard](#3-interface-and-dashboard)
- [4. Working with data](#4-working-with-data)
   - [4.1 The table view](#41-the-table-view)
   - [4.2 Viewing, creating, editing and deleting records](#42-viewing-creating-editing-and-deleting-records)
   - [4.3 Related tables: the master-detail view](#43-related-tables-the-master-detail-view)
   - [4.4 How the master-detail view decides what to show](#44-how-the-master-detail-view-decides-what-to-show)
   - [4.5 Taking a quick look at a related record (preview)](#45-taking-a-quick-look-at-a-related-record-preview)
   - [4.6 Validation on input](#46-validation-on-input)
   - [4.7 Exporting data](#47-exporting-data)
   - [4.8 Importing data](#48-importing-data)
   - [4.9 Reports](#49-reports)
   - [4.10 Creating documents](#410-creating-documents)
   - [4.11 Changing several records (bulk edit)](#411-changing-several-records-bulk-edit)
   - [4.12 Starting runs](#412-starting-runs)
   - [4.13 Personal runs](#413-personal-runs)
   - [4.14 Assistant runs](#414-assistant-runs)
   - [4.15 Saving runs and requesting them for everyone](#415-saving-runs-and-requesting-them-for-everyone)
   - [4.16 Building and changing runs with the assistant](#416-building-and-changing-runs-with-the-assistant)
   - [4.17 Rules when saving](#417-rules-when-saving)
   - [4.18 Buttons of rules](#418-buttons-of-rules)
   - [4.19 Personal rules](#419-personal-rules)
   - [4.20 Starting processes](#420-starting-processes)
   - [4.21 My tasks](#421-my-tasks)
   - [4.22 Processes with the assistant](#422-processes-with-the-assistant)
   - [4.23 Workflows at the record](#423-workflows-at-the-record)
   - [4.24 The "Automation" page](#424-the-automation-page)
- [Appendix A – Field types](#appendix-a--field-types)
- [Appendix B – Glossary](#appendix-b--glossary)

---
## 1. Basic terms

| Term | Meaning |
|---|---|
| **Table** | A collection of data of the same kind, e.g. *Customers* or *Articles*. Administrators create tables in the **table designer**. |
| **Record** | One row of a table, e.g. a single customer. |
| **Field / column** | A property of a record, e.g. *Company* or *City*. |
| **Relation** | A field that points to a record in another table, e.g. the field *Customer* in an order. |
| **Details** | The records that belong *to* a record through a relation, e.g. all orders of a customer ("1:n"). |
| **Role** | A group of permissions assigned to users, e.g. *sales*. |
| **Permission** | Permission for a specific action, e.g. "Data: Customers: edit". |

---

## 2. Signing in and out

![Sign-in page](images/en/01-login.png)

Depending on how the administrator has set things up, the sign-in page shows:

1. **Sign-in buttons for single sign-on**, e.g. "Sign in with Company login". You are forwarded to your company
   account (Microsoft or another sign-in portal) and come back signed in.
2. **Email and password**, the classic sign-in with an account of this application. Upper and lower case in the
   email address do not matter.
3. **"Forgot password?"**, only shown if the administrator has enabled this function. For security reasons the
   response is always the same, even if there is no account for the address. The confirmation therefore does not
   mean that an email has been sent.

Which options are offered depends on the **sign-in mode** (see [Administrator guide, chapter 5](ADMIN_GUIDE.md#5-authentication)): password only, single
sign-on only, or both.

**Language:** You can choose the language on the sign-in page with the language icon. Without a choice, the page
follows the language of your browser. After signing in, the language stored in your account applies (see
[3](#3-interface-and-dashboard)); after signing out, the browser remembers the last one chosen.

**Signing out:** via the user menu at the top right. Depending on the settings, you are also signed out of the
company login.

**Signing out after inactivity:** If you do not use the application for a longer time (default: 4 hours, set by the
administrator), you are signed out automatically, also with single sign-on. Clicks, typing, scrolling and changing
pages count as use; an open window alone does not keep you signed in. Five minutes before, the warning **Signing out
due to inactivity** appears with a countdown; **Continue working** (or any click) keeps you signed in. Unsaved input
in a form is lost when you are signed out. If you work in several tabs, use in any of them counts.

**"Remember me":** With this checkbox on the sign-in page, the sign-in survives closing the browser, but for at most
12 hours from sign-in (configurable), and only if you have not left the application unused for longer than the
inactivity limit in between. The checkbox is missing if the administrator has switched it off. Do not tick it on
other people's or shared devices.

> **Good to know:** If single sign-on is refused ("No access has been set up for your account" or similar), contact
> your administrator. Your account has not been enabled yet or is not assigned to a permitted group.

---

## 3. Interface and dashboard

![Dashboard](images/en/02-dashboard.png)

- **Language:** With the language icon at the top right next to the search, you choose one of the languages the
  administration has switched on (shipped: **Deutsch**, **English**, **Français** and **Italiano**), also on the
  sign-in page. The choice applies immediately and is stored with your account, so it also applies on other devices.
  If the administration switches your language off, you see the default language until it is switched on again. All interface texts, messages, dates and numbers follow the
  language. The administrator can maintain menu entries, names of tables and fields, and the display of selection
  values per language (see [Administrator guide, chapter 3](ADMIN_GUIDE.md#3-menus) and [Administrator guide, chapter 4](ADMIN_GUIDE.md#4-table-designer)); if a translation is missing, the text
  appears in the default language of the installation. Records and role names stay as they were entered.
- **My settings:** In the user menu (1, your initials at the top right) you find **My settings**. There you switch
  **High contrast** (2) on or off for your account; it then applies on all devices. **Automatic** (default) uses high
  contrast if "Increase contrast" is set in your operating system. High contrast uses darker text (lighter in dark
  mode, at least 7:1 according to WCAG AAA), strong borders, a clearly visible keyboard focus, underlined links and a
  framed selected row. Light, dark or system mode is chosen in the same menu; the choice is saved with your account
  and applies on every device – another person signing in on the same browser gets their own setting. Also there:
  the **number format** – **Automatic** (default: Swiss format if the preferred language of the browser is set to
  Switzerland, e.g. "German (Switzerland)"), **As the language** or **Switzerland** (1'234.50, in French 1 234,50). It
  applies to lists, details, reports and the CSV export; formulas always write decimals with a point.

  ![My settings](images/en/17-my-settings.png)

- **Change password:** also in the user menu. Enter your current password and the new one twice; you stay signed in.
  The entry is missing if your account is linked via single sign-on (your organisation manages the password then) or
  sign-in with a password is switched off.
  The new password needs at least 12 characters; SAFT does not accept a password that has already appeared in a known
  data leak. Tip: several words that only you would put together are long and easy to remember.
- **Two-factor authentication:** in *My settings* under **Two-factor authentication › Set up**. You need an
  authenticator app on your phone (e.g. Microsoft Authenticator, Google Authenticator or 2FAS). Scan the QR code and
  confirm with the 6-digit code from the app and your password. SAFT then shows **8 recovery codes** once – print them
  or keep them in a safe place. From then on, SAFT asks for the current code from the app after the password. Without
  your phone, sign in with **"Use a recovery code instead"**; each code works only once. If two-factor authentication
  is required for your account, SAFT takes you straight to the setup after signing in. It does not apply to sign-in via
  single sign-on – your organisation is responsible there. Lost phone and codes: the administration resets the second
  factor.
- **My jobs:** SAFT does long jobs – export, import, documents for many records, snapshots, designing apps – in
  steps. Small amounts are done before you notice: the file comes as a download as usual. If it takes longer, SAFT
  takes you to the job's page. In the user menu, **My jobs** shows what you have started, with status and progress. If
  you open a job, you see a progress bar; for jobs with two phases (import and bulk edit: first check, then import or
  write) it runs from 0 to 100 % per phase. As long as the page is open, SAFT keeps working at full speed. You may also
  close the page: the job continues in the background, and the bell tells you when it is done or has failed.
  **Cancel** ends it after the current step. If a job produces a file, download it with **Download result** – it stays
  available for 24 hours, even if you already downloaded it directly.
- **Confirmations:** before SAFT does something with consequences, such as deleting, cancelling or approving, a dialog
  asks a question, e.g. “Do you want to cancel the run?”. **Yes** does it; **No** closes the dialog and nothing
  happens. If you enter or choose something in the dialog, or if it shows a preview, the button says what will happen
  instead, e.g. **Undo 2 records**, with **Cancel** next to it.

- The **menu** is on the **left**. It only shows the areas you have permissions for. Under **Data** you find the
  tables, under **Administration** the management functions. Entries with an arrow **›** on the right are submenus
  (e.g. *Administration › Users and access*): a click expands and collapses them like the main groups; open, the arrow points down. Your browser remembers the
  state; the submenu with the current page is open. If such an entry has a page of its own, a click opens it.
  The arrow **‹** next to the application name hides the menu completely to make more room for tables; the **☰**
  button in the same place shows it again. Your browser remembers the choice. The menu is as wide as its longest
  entry.
- **Documentation** (in the menu right below the dashboard) shows this guide and the frequently asked questions in the
  application, with a table of contents and a search field that searches all guides while you type. People with a
  permission in the Administration area also see the administrator guide. If plugins ship their own manuals (e.g.
  *Stock transfer*), they appear as further tabs when you may work with the functions. **About SAFT XT** shows the SAFT logo and the version with its status (e.g.
  *pre-release*), refers to the *Releases* page on GitHub for updates and shows the licence terms (with a link to the
  PolyForm Project website) and the third-party components with their licences.
- **Help assistant:** if it is set up and you have the permission, the **?** button at the top right opens a side window
  where you ask questions about using SAFT, e.g. “How do I export this table?”. The answer is based on the manuals you
  may see and refers to the matching sections; the assistant knows which page you are on. When it opens, “Describe the current screen” is already in the field –
  sending is enough, or simply type over it. With **Conversations** at the top
  of the window you reopen, continue or delete earlier conversations. Conversations you do not continue for a long time are deleted by SAFT after a period set by the
  administration (default 180 days); the period is shown below the list. AI answers may contain mistakes – the manuals
  are authoritative.
- **Assistant · Data:** if you have the permission in the current app, a separate button with a **star** next to **?** at the top
  right opens the side window **Assistant · Data**. There you ask about the data of the app, e.g. “How do I find bookings without a receipt?”. The
  assistant knows the tables and fields you may see and your menu; it answers with an explanation, a guide with links
  to the matching pages, or a question with answer buttons; for a question without answer buttons, agree with
  **Yes, do it** or with **Reply** and an empty field. Above the answer you see what it looked up for it. It also
  counts records and determines figures, e.g. “How many open invoices are older than 30 days?”, and shows the result as
  a **card** with the number and the button **Open in the data view**, which opens the list already filtered. It does
  not see the records themselves. It changes data only through a **run** or **process** that it proposes and you
  approve ([4.14](#414-assistant-runs), [4.22](#422-processes-with-the-assistant)). It also determines the total and the average of a number
  field, e.g. “How much did we spend on goods in 2026 in total?”; the card shows the exact values. For tables with
  personal data it gives small counts only roughly (“fewer than 5”) and totals, averages, smallest and largest values
  not at all; the exact figures are on the card. You reopen earlier sessions under **Sessions**; they
  belong to the app in which you started them. When a session has become very long, the assistant asks you to start a
  new conversation. For each question the assistant has a limit of working steps; if it reaches it, the chat shows a
  message and below it what was produced up to then (e.g. cards). Then continue asking in the same conversation.
- The **dashboard** is the start page. The tiles (widgets) are arranged in two columns that grow downwards
  independently; wide tiles follow below across the full width. Which tiles you see is set by the administrator
  through your role; tiles from plugins can be added, e.g. *Warehouse: minimum stock* – they carry the label "Plugin: …" below them, as pages from plugins do below their title; tiles of a plugin only appear in the app the plugin belongs to. You **arrange** them yourself: **"Customize dashboard"** (top right) shows a handle and
  **"Hide"** on every tile. Drag a tile by its handle within a column, into the other column or – reports only – into
  the wide area below, where it gets the full width. Hidden tiles are listed at the top and can be shown again there.
  The arrangement is saved immediately and also applies on other devices; **"Restore default"** resets it, **"Done"**
  ends customizing.

| Widget | Content | For |
|---|---|---|
| My last sign-in | Time, method and IP of your **previous** sign-in, plus failed sign-in attempts since then | everyone |
| My sign-ins | Your recent sign-ins and sign-outs | everyone |
| My recent changes | What you changed recently | everyone |
| My tasks | open tasks, the next deadline first (at most 10), number in the heading; see [4.21](#421-my-tasks) | everyone |
| Changes to my account | What others changed in your account, e.g. your roles | everyone |
| Reports | one tile per pinned report (see [4.9](#49-reports)); charts and key figures half width at first, tables and timelines full width | everyone with the permission "Reports: view" |
| Sign-in activity | Sign-ins of the last 7 days, failed attempts, signed-in users | admins |
| User overview | Active and inactive users, users without role, with SSO | admins |
| Identity provider status | State of the single sign-on connections, expiring certificates | admins |
| Scheduled tasks | Traffic light (all fine, failed tasks, scheduler not running, stuck or failed jobs) and the latest runs | admins |
| Recent changes (system-wide) | The latest entries in the activity log | admins |

> **Security tip:** If "My last sign-in" shows a time at which you did not sign in, or failed attempts, please
> inform your administrator.

---

### Switching apps

If you work with several **apps** (business applications, e.g. “Shop” and “Warehouse”), a **switcher** with the name
of the current app appears to the left of the search. It lists the apps you have access to; a click switches the app
and opens its dashboard. The choice is kept after signing out.

The current app determines what you see: the menus of that app (plus dashboard, my tasks, documentation, reports and – depending
on your permissions – the administration), the dashboard layout, the reports and, under **Documentation**, the app's
manual if there is one. If you open a table or report of another app through a link or bookmark, SAFT switches there by
itself. With access to only one app, no switcher appears. An app deactivated by the administration is not offered.

## 4. Working with data

### 4.1 The table view

In the menu under **Data**, open a table, e.g. **Customers**.

![Table view](images/en/03-data-table.png)

1. **Search** searches the fields that are set up as "searchable".
2. **Filter**: there is a suitable filter for every column:
   - Text: "… contains"
   - Number and date: a comparison and its input. The default is **"between"** with *from* and *until*, both included;
     one side may stay empty. There are also *equals*, *greater than*, *at least*, *less than* and *at most*, for numbers
     also *does not equal* (which includes empty values).
   - Date also with periods from today: *today*, *until today*, *from today*, *this/last/next week* (Monday to Sunday),
     *month*, *year*, *last/next N days*. They apply anew each time you open the table, even if SAFT has remembered the
     filter. For date and time the whole day always counts.
   - Yes/No, selection lists and relations: choice from a list
   - Users: choice from all users, plus **"(me)"** for the signed-in person – also for **Created by** and **Changed by**. A deleted user appears as "deleted user (#5)".
   - **Empty or filled:** for text the choice *all · empty only · filled only* next to the input, for number and
     date the comparisons *is empty* and *is not empty*; for selection lists and relations the entries "(empty)" and "(filled)" at the top of the list, for Yes/No
     "(empty)". This finds, for example, invoices without a number. A field without a value is empty, for text also
     an empty text; `0` counts as filled. Required fields are never empty and do not have the choice.
   - "Deleted records": only for users with delete permission

   The filter dialog shows the fields in two columns, with the label to the left of the input; at the end there is
   the collapsed section **Created and changed**. Every filter you set appears as a chip above the table (e.g.
   "Number: empty" or "Quantity greater than “10”") and can be removed there individually.

3. **Sort**: clicking a column header sorts in ascending or descending order. Every column can be sorted.
   Selection lists are sorted by the stored value, not by the displayed label. Empty values come last, both ascending
   and descending, as in reports.
4. **Edit, Delete, …** at the end of the row (see [4.2](#42-viewing-creating-editing-and-deleting-records)); on the
   smartphone **Details**.

At the bottom you choose how many records are shown per page (10, 25, 50 or 100) and move between pages with the page numbers and arrows (on narrow screens with "Previous" and "Next"). Dates and
numbers follow the chosen language: in English e.g. `01/02/2026 14:30` and `1,234.50`, in German `01.02.2026 14:30`
and `1.234,50`, in French and Italian `01/02/2026 14:30`. With the number format **Switzerland** (see
[chapter 3](#3-interface-and-dashboard)) numbers appear as `1'234.50`.

**Test data:** If “Contains N test records from “Design app”” appears above the table, someone has filled the table
with invented records to try out reports, templates and runs. Such a record shows the hint “Test record from “Design
app””. Test data are not real data; whoever designs the app removes them again. Do not point to them from real
records.

**Restricted view:** If “Restricted view (role …)” appears above the table, you only see the records your role may
see – for example only your own courses or only customers of your region. This is not an error: count, pages, detail
tables, export, reports and documents show the same selection. The hint names the role whose condition applies; which
records belong to it is set by the administration. If a record you need is missing, contact them.
You can only edit, delete and restore records your role may edit, and a new or changed record must still belong to
them afterwards: someone who only edits customers of their region cannot give a customer another region (“After this
change you would no longer be allowed to edit the record”). Such handovers are done by the administration or a role
without restriction. The **Edit**, **Delete** and **Restore** buttons only appear on records you may edit or
delete; you can view the others. The administration can make changing narrower than seeing – e.g. see all courses but
only change individual lessons.

**Width:** A table is as wide as its columns. With few columns there is free space to the right, and the buttons of the row sit right next to the last column. If the columns do not fit into the window, the table is as wide as the window and can
be scrolled horizontally. Summaries and detail tables in the master-detail view behave the same way.

> **Which columns do I see?** The default is set by the menu entry you used to open the table. There can therefore
> be, e.g., "Orders" and "Orders (short)" with different columns. **Required fields** are always shown.
>
> With the **columns icon** to the right of the filter you show further fields or hide default ones and confirm with
> "Apply columns". SAFT remembers your choice **permanently for you personally** – per table and menu entry, also
> after signing out and on another computer. You change the **order** in the same menu by dragging the handle of a column; it is remembered as well.
> "Reset" restores the default. The columns icon and the order are also available in the detail tables of the
> master-detail view, the columns icon also in the lists of the administration.
>
> **Freezing columns:** With **"Freeze up to column"** at the bottom of the column menu, the first one to three columns
> stay in place when you scroll sideways, for example number and name. Choose the last column that should stay and
> confirm with "Apply columns". Columns are counted from the left; if you change the order later, the new first columns
> are frozen. This choice, too, applies only to you, per table and menu entry and per detail table. To leave enough room
> for scrolling, frozen columns take up at most about 60% of the width, and on a smartphone at most one stays in
> place. In a wider window your full choice applies again. The export does not change.
>
> **Created and changed:** At the end of the column menu every table offers the columns **Created at**, **Changed
> at**, **Created by** and **Changed by** – hidden at first. You can sort by the two dates; the people appear with
> their names (not sortable). In the filter you choose a period or a person for them. Connected tables do not have
> these columns.
>
> In the filter dialog these four filters are in the section **Created and changed** at the end; for the people,
> "(empty)" finds records without a person, e.g. from an import. Reports offer the same information as fields
> (section 4.9).

SAFT also remembers **filters, search, sorting and rows per page** in the data views **permanently for you
personally** – per table and menu entry, even after signing out. When you open a table again, you see it as you
left it. If the view differs from the default, the button **Reset view** appears above the table: it sets filters,
search, sorting, rows per page, the column selection and frozen columns back to the default. In the administration lists, filters,
search and sorting only last until you sign out. **Numbers** are right-aligned in all tables.

**Link with a selection:** A link can open a table with a condition, e.g. from a message or later from the
assistant – such as all group courses with free places. The condition is a formula as in calculated fields, e.g.
`kursart.form = 'Gruppe' and freie_plaetze > 0` or `offen > 0 and faellig_am < add_days(today(), -30)`. Above the table
the chip “Selection: …” then shows the condition. You only see records you may see anyway; paths such as
`kunde.region` and `exists(…)` also only count records you may see.
`notexists(…)` selects records without a matching child record, e.g. `notexists(anmeldungen, status = 'aktiv')` for
students without an active enrolment; for a file field, `isblank(beleg)` selects records without an attached file. Text
and choice values are compared without
distinguishing upper and lower case. This view is not saved: the ✕ on the chip takes you back to your saved view. If
the condition cannot be opened (e.g. an unknown field), SAFT reports the reason. If the condition calculates with fields
(e.g. `preis * 2 > budget`) or uses functions such as `days_between()`, it cannot be shown as a filter; the message names
the part and, where there is one, a way of writing it that works. In both cases you see your saved view.

### 4.2 Viewing, creating, editing and deleting records

Clicking a row selects the record (see [4.3](#43-related-tables-the-master-detail-view)). Editing is done with the
buttons at the end of the row – depending on the screen width:

**On the desktop** (from about tablet width) there are icons; the tooltip names the function:

| Icon | Function |
|---|---|
| **View** (magnifying glass) | The form with all fields, locked – computed fields too. |
| **Edit** (pencil) | Opens the input form as a window; **Save** or **Cancel** leads straight back to the table. |
| **Copy** (two sheets) | Opens “New record” with all values of the original; unique fields (e.g. item number) stay empty, computed ones are recalculated. Files and images are created as separate copies when saving. If records belong to it (e.g. the lines of an order), they are listed at the top under **Copy along** with a preselected tick – remove it to leave them out. Needs the permission to create. |
| **History** (clock) | Who changed what when, one line per field (e.g. “Status: New → Shipped”). The back arrow next to an entry “updated” undoes that change (see below). |
| **Delete** (bin) | Deletes after a question answered with **Yes** or **No**. |
| **Restore** | For deleted records instead of “Edit” and “Delete”. |
| Plugin icons | Functions from plugins, e.g. *Warehouse board*; the tooltip also names the plugin. |

Without edit permission “Edit” and “Delete” are missing.

**On the smartphone** you open the record with **"Details"** in a window sliding in from the right:

![Details window](images/en/05-details-popup.png)

The window shows all fields of the record in one list – per field the name with the value next to it (as does the
preview of linked records). "Restore" only appears for deleted records.
At the bottom you find (1):

| Button | Function |
|---|---|
| **Edit** | Opens the input form. Changes take effect as soon as you save. Not available for deleted records. Some menu entries show their own form with only part of the fields; fields with a lock are read-only in this view (set up by the administration in the menu). |
| **Copy** | Creates a new record with the values of this record (as in the table). |
| **History** | Shows who changed what and when: the last 25 entries, newest first, one line per field with the field's label and the values as shown in the application (e.g. “Status: New → Shipped”, “Customer: Müller AG → Meier GmbH”, “Amount: 120.00 → 135.50”). Linked records appear with their current name, deleted ones with “(deleted)”. Bulk edits carry the note “(bulk edit)”. **Undo:** The back arrow on the right of an entry “updated” opens a confirmation with one line per field: *Field: now → back to old*. Fields changed again since then are marked “Changed since” and not ticked; fields that already have the old value, as well as calculated fields, number sequences, files and read-only fields, are greyed out. **Undo** saves the ticked fields as when editing, with all checks; the history then shows “updated (undo)”, and this undo can itself be undone. Requires the right to edit. |
| **Delete** | Marks the record as deleted. It disappears from the list but can be restored. |
| **Restore** | Only visible for deleted records. |
| **Close** | Closes the window without changes. |

**New record:** the **"New record"** button at the top right of each list.

**Attaching files:** A field of type *File* takes images, PDFs or other documents. Drag the files into the field or
click **"browse"**; with several files you can change the order by dragging, and the ✕ removes a file. Nothing is
stored until you click **Create** or **Save**. Which kinds and sizes of files are allowed is set per field by the
administration; other files are rejected as soon as they are uploaded. In the list, images appear as small previews
and other files with a paperclip (at most three, plus "+2" etc.); the details show all of them. A click on an image or PDF – or on
"+2" – shows the file in a **preview window**: the arrows (also the arrow keys) page through all files of the field,
and at the top you find **Open in new tab**, **Download** and **Close** (also Esc). Other files are downloaded directly. Only people who may read the table can see its files. The
filter **"with files" / "without files"** finds records with or without attachments.

Which buttons you see depends on your permissions: with read permission only, "New record", "Edit" and "Delete" are
missing.

> **Cannot delete?** A record cannot be deleted while other records refer to it, e.g. an order that still has order
> lines. The message names the reason, e.g. "1 × Order lines (via "Order")". Delete the related records first.

**Viewing deleted records:** With delete permission you can also show deleted entries with the "Deleted records"
filter and bring them back with **Restore** in the row (smartphone: "Details → Restore"). If another record now has the same value in a unique field, the
message "Data conflict" appears, and the record stays deleted.

> **Changed or deleted in the meantime?** If someone changes the record while you are editing it, SAFT reports
> "Changed in the meantime" with name and time when you save, and the window stays open with your input. **Reload**
> closes it and shows the current state; **Save anyway** overwrites the other change with your input (noted in the
> history as a deliberate overwrite). If the record has been deleted, saving is rejected. The same applies to the forms
> of the administration (roles, users, menus, tables …).

> **Is the app being backed up?** During a backup the app is read-only for everyone – usually at night, after “Back up
> now” also during the day, a few seconds to minutes. Saving then reports “The app … is being backed up”, and the
> window stays open with your input; save again after a moment. Reading and exporting continue.

> **“Restore running”?** When the super admin restores the data of an app from a backup, the app is locked for
> everyone: its tables show “Restore running”, its menu entries are missing, reports state the reason. Afterwards the
> app is back, at the state of the backup; enter again what you recorded since. A record's history then shows
> “Restored from backup of …”, and older entries can no longer be undone.

### 4.3 Related tables: the master-detail view

Tables are often related: a **customer** has **orders**, an order has **order lines**. The master-detail view shows
these relationships **one below the other on one page**:

![Master-detail cascade](images/en/04-cascade.png)

How it works:

1. **Click a row**: in the list (here *Customers*), click a record. It is **highlighted in colour**.
2. **Summary**: below it, the data of the selected customer appears – the fields whose columns are visible in the list (also ones
   you showed yourself) and the required fields –, per field the name with the
   value next to it, in up to three blocks side by side (numbers right-aligned, long texts wrapped) …
3. **… and its details**: here the table of its **orders**. If you click an order there, it is highlighted as well …
4. **… and its details appear below**: here the **order lines**.
5. **Related values** (here the item names) can be clicked and show the related record in a preview (see
   [4.5](#45-taking-a-quick-look-at-a-related-record-preview)).

Further rules:

- **Clear the selection:** click the highlighted row again.
- **Select another row:** everything below is rebuilt.
- **Delete the selected record:** the selection is cleared, and the summary and details below disappear
  immediately.
- **Up to four levels** are shown one below the other (list + three detail levels).
- **Several detail tables on one level** (e.g. a customer has *Orders* and *Invoices*) appear as **tabs**. The
  label also names the relation, e.g. "Orders (via "Customer")". This keeps two relations from the same table
  distinguishable. The next level appears under the tab in which you made the selection. Another tab loads its table
  only when you open it; a loading indicator appears briefly. This keeps the click on a record fast, even if it has
  many detail tables.
- **New record in a detail table:** the relation is set automatically: a new order line always belongs to the
  currently selected order. No new records can be created below a deleted record; the button is missing there.
- **Editing** is done here, too, with the buttons in the respective row (smartphone: **"Details"**).
- **Bookmarks and links:** your selection is stored in the browser's address bar. Reloading and a shared link show
  exactly the same view. If you leave the page and come back with "Back", you find your selection again. "Back" does
  not step through individual row clicks, however: it goes to the previous page.

### 4.4 How the master-detail view decides what to show

![Logic of the cascade](images/en/10-cascade-logic.svg)

- **Which details** appear below a table is a **property of the table** and is set in the table designer (see
  [Administrator guide, chapter 4](ADMIN_GUIDE.md#4-table-designer)) – via relation fields or via [table links](ADMIN_GUIDE.md#11-table-links), also to tables of other
  databases. That is why you always see the same order lines below an order, **no matter**
  whether you came via "Data → Orders" or via "Data → Customers" and then an order.
- **Permissions apply per table:** a detail table only appears if you are allowed to **view** the table. Without
  read permission for order lines, you see the order but no lines below it.
- **Deleted records** only appear in the cascade for users with delete permission.
- **Security:** the selection in the address bar is checked on every request. If a part does not match (e.g. an
  order that does not belong to the selected customer), the selection is cut off at that point; data you are not
  meant to see is never shown.

### 4.5 Taking a quick look at a related record (preview)

Related values, e.g. the **item** in an order line or the **customer** in an order, can be clicked in tables. A
click opens a window on the right with all data of the related record, **without leaving the current page**:

![Preview](images/en/06-preview.png)

- **Close** returns to the unchanged view.
- **"Go to "Item""** (1) opens the table *Articles* with this article selected, including its details below.
- Without read permission for the related table, the value cannot be clicked.
- If the related record has been deleted, the window says so clearly.

**Web addresses:** fields of type *URL* can also be clicked in lists, details, preview and reports. They open the address
in a new tab; SAFT stays open unchanged, including the selected row. When editing, the icon on the right of the field
opens the entered address as long as it is valid.

### 4.6 Validation on input

Below some fields there is a **help text** in small print, e.g. "Date of payment, not of the receipt". It says what
belongs in the field; your administrator sets it as the description of the field.

When saving, the application checks the input against the settings in the table designer. Errors are shown at the
field concerned:

| Check | Example message |
|---|---|
| Required field | "The title field is required." |
| Length / range | maximum number of characters, minimum, maximum |
| Email / URL | the format is checked; a field of type *URL* only accepts web addresses with `https://` or `http://`, no paths to drives or servers |
| Unique | "… has already been taken" (deleted records do not count) |
| Selection list | only the predefined values |
| Relation | only existing, non-deleted records |
| User | only active users with a role in the app, or yourself; a different value already saved may stay |
| File | only allowed file kinds, at most the configured size and number |

### 4.7 Exporting data

With **"Export"** at the top of a list, you save the current view as a file on your computer: **Excel (.xlsx)** or
**CSV (.csv)**. The button appears if export is allowed for the table (see [Administrator guide, chapter 4](ADMIN_GUIDE.md#4-table-designer)) and your role
has the **Export** permission (see [Administrator guide, chapter 2](ADMIN_GUIDE.md#2-roles-and-permissions)).

The file contains what the list currently shows:

- **Records:** all hits across all pages, with the current filter, search and sorting. In a detail table these are
  only the records of the selected entry.
- **Columns:** the columns currently visible, including your own column choice and shown columns “Created at/by”
  and “Changed at/by” (people with their names).
- **Values:** as displayed, e.g. the label of a selection list and "Yes" or "No". Long texts, however, are
  included in full.

| Format | Particulars |
|---|---|
| **Excel** | Numbers and dates are real values you can calculate with. An Excel cell holds at most 32,767 characters; longer texts are cut off there. Numbers with more than 15 digits are stored as text so that no digit is lost. |
| **CSV** | In the notation of the chosen language: in English separated by commas (`1234.50`, `01/02/2026`), in German by semicolons (`1234,50`, `01.02.2026`), in French and Italian by semicolons (`1234,50`, `01/02/2026`). This way Excel in the same language opens the file directly in columns. Texts starting with `=`, `+`, `-` or `@` get a leading `'` to protect against injected formulas. |

The export runs as a **job** (see [My jobs](#3-interface-and-dashboard)): small lists come at once as a download, as
usual. If it takes longer than a few seconds, SAFT takes you to the job's page with a progress bar; at the end the file
is ready there under **Download result** and stays available for 24 hours – also under **My jobs** if you left the page
in the meantime. As a guide, SAFT manages a few hundred rows per second. By default at most 500,000 records can be
exported at once (the administration can change or lift the limit); with more hits a notice appears and no file is
created – narrow the selection with filters or search.

**Selected records only:** Tick the boxes at the start of the rows (also across all pages with **“Select all N”**; you can untick single ones afterwards) and choose **“Export selection”** in the bar above the table. The
file then contains only the selected records shown by the filter, in the order of the list and with the same columns
and formats as above; the same limit applies. This also works in detail tables and for connected tables. The boxes
appear as soon as you may export, even without the *Edit* right.

> **Data protection:** Every export is recorded in the activity log. The exported file itself, however, is no longer
> subject to any permission check. Handle it with care.

### 4.8 Importing data

**"Import"** at the top of a list creates new records from a file – for example: download an empty template, fill it
in outside SAFT and read it back in. The button appears if import is allowed for the table (see
[Administrator guide, chapter 4](ADMIN_GUIDE.md#4-table-designer)) and your role has the permissions **Create** and
**Import**.

- **Download template:** an empty Excel file with all fields that can be filled in; required fields are marked with `*`.
  An export of the table is also suitable as a template.
- **Import file …:** Excel (.xlsx) or CSV, at most 20 MB and 100,000 rows. The first row contains the column headings –
  the label of the field in one of the active languages or its technical name. Columns without a matching field, e.g.
  computed fields from an export, are skipped and listed. If the menu entry shows its own form, the template only
  contains its editable fields; columns of other fields are skipped as well.
- **Check:** SAFT checks the file as when entering data by hand: required fields, length, range, email/URL, unique
  values (also within the file) and the rules of the table. Up to 2,000 rows this happens at once in the dialog: if
  something is wrong, a list with row, column and reason appears and **nothing** is created; otherwise the second step
  shows the number of new records. Larger files are checked completely only during the import; the second step says so.
  Only **Import** creates the records.
- **As a job:** The import runs as a [job](#3-interface-and-dashboard) in two phases – first **checking**, then
  **importing** –, and the progress names both. Small files are done at once, and the message gives the number of
  records. For large ones SAFT takes you to the job's page; expect a few minutes per ten thousand rows, because every
  record is created as if entered by hand. If the check finds errors, the job ends as failed with the list of errors,
  and nothing is created. **Cancel** or an error while importing also removes all records created so far – it is always
  all or nothing.
- **Values** may be written as the export delivers them: selection lists with label or stored value, yes/no (also
  Ja/Nein, Oui/Non, Sì/No, 1/0), relations with the displayed name (e.g. "ACME AG") or the number, dates as 31.12.2026,
  31/12/2026 or 2026-12-31, numbers as 1234.50, 1234,50 or 1'234.50.
- **User fields** with the person's e-mail or name (as in the export), upper or lower case does not matter. Only the
  people the form offers qualify: active users with a role in the app, and you yourself. If a name matches several
  people, give the e-mail; a person without a role in the app is reported as an error with the row. If the field is
  empty and "Prefill with the creating user" is switched on, SAFT puts you in.
- **File fields** are not in the template and stay empty on import, even if they are required; the dialog points
  this out.
- **Only new records:** existing records are never changed. An export read back in unchanged therefore reports
  "already taken" for unique fields.
- Defaults (sequential numbers, copy from) and computed fields are set as when entering data. The activity log
  contains one entry "imported" with file and count.

### 4.9 Reports

**Reports** in the main menu summarises data of the table designer tables and of connected tables (via their
[data snapshot](ADMIN_GUIDE.md#data-snapshots-for-reports)) – as a list, table, cross table, bar, line
or pie chart, as a single key figure or as a timeline (Gantt). The permissions **Reports: view** (look at) and **create** (create your own)
are required.

**The editor** (create or edit) works like a pivot table:

| Area | Meaning |
|---|---|
| Left: base table and fields | Choose the "finest" table, e.g. items instead of orders. Below it its fields and the fields of **parent** tables, grouped by relation (e.g. "Order › Customer", up to three levels); with a search field. |
| Right: list columns | Without values the **columns of a list** (one record per row); with values the fields to group by. Date fields can be summarised by day, week, month, quarter or year. |
| Right: crosstab columns | Optionally one field whose values become columns (**cross table**). |
| Right: values | Calculations: sum, average, minimum, maximum (numbers), count, count distinct; "number of records" without a field; **＋ Calculated value** with your own formula and **＋ Figure from values** (see below). |
| Right: filters | Condition and value in a dialog matching the field type; for date fields also periods from the day the report runs: "today", "until today", "from today", "this/last/next week" (Monday to Sunday), "this/last/next month", "this/last/next year", "last N days", "next N days". A saved report "until today" shows tomorrow's dates tomorrow. |
| Right: sorting | One or more **sort levels**, e.g. "status, then priority descending, then start": **＋ Add sort level** picks a column of the report, next to it the direction (ascending or descending); change the order of the levels with the handle, ✕ removes a level. Without a level the default applies (grouped by the rows, a list in the order of entry). If a field is removed from or moved within rows or values, the sorting is dropped. Empty values come last, both ascending and descending, on every database. |
| Centre: preview | Recalculates after every change (at most 100 rows). Above it the display (table, cross table, bar, line, pie, key figure, timeline); unsuitable ones are locked, the tooltip names the reason. Clicking a column header sorts by that column (ascending, descending, none); Shift+click adds it as a further sort level. With several levels their number is shown next to the arrow. |

**Created and changed:** At the end of the field list of every table you find **Created at**, **Changed at**,
**Created by** and **Changed by** (not for connected tables and not for tables of other apps). The two dates behave
like date fields. The people appear with their names; you can use them as a column, for grouping and as a count, and
a grouped report is sorted by name. A list cannot be sorted by a person. As filters there are specific people, *is
empty*, *is not empty* and **"is me"**: the person who is running the report. A shared report "My orders" thus shows
everyone their own. **User fields** (e.g. *Responsible*) behave the same way.

**Values from child records:** A list can also show, for each record, the values of the records pointing to it – e.g.
all organisational units involved in an initiative in one cell (“FIN, BAU”). Below the field list there are collapsed
sections **Lists from child records**, one per child table, e.g. “List from Initiative OUs (via “Initiative”)”; a click
expands it, and a search opens the matching sections. They hold the fields of the child table and of its parent tables
(e.g. “Initiative OUs › Organisational unit › Code”). Such a field (sign ≡) only works as a **column of a list** – not
in values, crosstab columns, filters, formulas or the timeline; in a grouped report the sections are locked. The cell
names each value once, in ascending order and without empty values, at most 20, then “… (+n)”. Deleted child records
and those you may not see are left out; records without children have an empty cell and come last when sorting by this
column. Child tables are tables of the same app, not connected tables. To filter or group by child values, choose the
child table as the base table (one row per child record).

You **drag** fields from the list into an area or assign them with **＋** (also by keyboard); they can be moved within
and between areas, ✎ changes the label or filter, ✕ removes. Above the preview a **sentence describes the report**,
e.g. "Sum of Amount per Month (Order date), split by Category; only Status does not equal “cancelled”" – it also
appears on the result page and in the list. Deleted records never count.

**Calculated values and columns:** Where no stored field exists, a **formula** calculates per record.

- **＋ Calculated value** (under "Values") summarises a formula – as sum, average, minimum or maximum, e.g.
  *purchase volume* = sum of `[Quantity] × [Item › Purchase price]`.
- **＋ Calculated column** (under "List columns", only in lists without values) shows the result per record, e.g.
  *margin* = `[Sales price] − [Purchase price]`. The column can be sorted and exported.
- **Formula editor:** **Editor** above the formula field opens a dialog with building blocks: the reachable number
  fields – including fields of parent tables such as "Item › Purchase price" –, collapsed at first; a click inserts
  `[label]` at the cursor. There are also the operators `+ − × ÷ ( ) ;` and the functions `round(x; digits)`, `roundup(x; digits)` (round up), `rounddown(x; digits)` (round down), `abs(x)`, `min(a; b)`, `max(a; b)` and `coalesce(x; fallback)`. Instead of `×` and `÷`
  you may type `*` and `/`. When the mouse points at a block, the box on the right explains it; below it the check
  runs while you type. **Apply** puts the formula into the field. Fields of parent tables show only what you may see:
  if the parent record is hidden from you, the value is empty and so is the result of the formula.
- **AI help in the formula editor:** With the permission **“AI assistant: Formulas”** (and the AI set up and switched
  on), every formula editor shows the line **“Describe what the formula should do”** above the formula, also in bulk
  edit, in runs and in rules. Write in your own words, e.g. “price times quantity, rounded to 5 cents”, and click
  **Suggest** (or press Enter). The AI writes the formula into the editor; below it you find the check as always, in
  bulk edit the example, and new **“In words (AI)”**, a sentence saying what the formula does. You only see formulas
  that pass the check. If the AI finds no matching field, it asks back and your formula stays. **Previous formula**
  brings back the formula from before the suggestion, **Explain formula** describes an existing formula in words. The
  AI knows only the names and descriptions of the fields, no records, and it saves nothing: only **Apply** puts the
  formula into the field. Read the sentence in words before you apply. Every request counts towards your daily limit.
- **Dates:** `days_between([Start]; [End])` counts the calendar days from start to end (negative if end is earlier);
  with date and time only the date counts. Instead of a field you can use `today()` – today's date in the application's
  time zone, new each time the report is opened – or a fixed date `'2026-12-31'`. The date fields appear in the
  formula editor as a group of their own, together with the functions `days_between`, `add_days`, `today` and `now`. Examples: *Overdue* =
  `days_between([Due]; today())`, *average duration* = average of `days_between([Start]; [End])`.
  **`add_days([Date]; n)`** gives a date n days later (n may be negative), e.g. *payable by* =
  `add_days([Invoice date]; 30)`; `now()` is the date and time now. A column with a date result shows a date; as a
  calculated value over a date only minimum and maximum are possible, e.g. the latest payment date.
- **Filter on this column:** At the bottom of the dialog of a calculated column you choose a condition (equals, does
  not equal, greater than, at least, less than, at most, between, is empty, is not empty) and the value; the list then
  shows only matching records. The comparison uses the displayed, rounded value. The chip in the layout names the
  filter, e.g. “ƒ Overdue · Filter on this column: greater than 0”. This gives “overdue” (greater than 0) or “due in 14
  days” (`days_between(today(); [Due])` between 0 and 14). If the column results in a date, you choose a date or a
  period as for a date field, e.g. *payable by* “until today”.
- **Checked while typing:** Above the formula field on the right it says "Formula is valid." or shows the error, e.g.
  "“Name” is not a number". You also choose a label and the **decimal places** (default 2).
- **Empty values:** If a field is empty, the result is empty – except with `coalesce([field]; 0)`. Division by 0 also
  gives an empty result. Calculation is exact, in the database.
- In the structure, formulas are marked with **ƒ**; ✎ opens the dialog again. If you add values to a list with a
  calculated column, the column is marked red: calculated columns only exist in lists.
- **Tip:** If the value already exists as a stored (e.g. computed) field, that field is usually the better choice, such
  as *purchase value* of the stock movements: it keeps the price at the time of the movement.

The warehouse demo shows all options in **Artikel-Kalkulation** (calculated columns), **Bewegungskennzahlen je
Artikelgruppe** (calculated values) and the key figure **Lagerwert gesamt**.

**Figure from values:** A calculated value computes per record, *before* summarising. For ratios of summarised values –
e.g. *budget per publication* = project budget ÷ number of publications of the project – there is **＋ Figure from
values** (under "Values", as soon as there is a value). It computes per result row *after* summarising:

- The building blocks in the formula editor are the other **values** (e.g. "Number of records") and the **grouped number fields**
  under "List columns" (e.g. "Project › Budget (CHF)"), which have exactly one value per row. Date fields with a level
  and texts are not possible, nor is another figure from values; there are no date functions here.
- Operators, functions, checking while typing, label and decimal places as for a calculated value; division by 0 gives
  an empty result. In the structure the figure is marked **Σƒ**; it can be sorted and exported and also works in cross
  tables and charts.
- **Caution with fields of parent tables:** With the base table *Publications* the project budget appears in every
  publication row. Group by it (under "List columns") or summarise it with **average** or **maximum** – with **sum** a
  project with five publications would count its budget five times.

Example in the research demo: **Budget je Publikation** (base table Publications, columns Project and Project ›
Budget (CHF), value Number of records, figure `[Budget (CHF)] ÷ [Publikationen]`).

**AI assistant:** If it is set up and you have the permission, the **Assistant** button at the top right opens a
panel next to the editor (when creating a report it is already open). Describe in your own words what you want to see,
e.g. "purchase volume per supplier for 2026 as bars"; the proposal fills the editor next to it and can be checked and
changed as usual. Nothing is saved until you click **Save**. The panel shows the conversation as a history: your
requests, questions and applied proposals. A further entry adjusts the proposal ("only receipts", "as a line"); **Undo**
restores the state before the last proposal, **Start over** begins a new conversation. If the assistant asks a
**question**, agree with **Yes, do it** or with **Reply** and an empty field; type any other answer. If there are
several sensible ways, it offers them as **answer buttons** below the question; a click is your answer, and an empty
field then counts as the first answer (its suggestion). For a saved report
the conversation is kept, also after reloading the page. On narrow screens the panel lies over the editor and closes
after an applied proposal; the **Assistant** button opens it again. The assistant sets the
name of the report as long as you do not enter or change it yourself; **Start over** clears a name set this way. The
assistant also builds formulas, figures from values and date filters such as “until today” or “next week”; in lists also a filter on a calculated column: “overdue invoices” gives the column `days_between([Due]; today())` with the filter “greater than 0”, “30-day payment term exceeded” the column `add_days([Invoice date]; 30)` with “until today”. If a filter on the field itself is enough (e.g. “due before today”), it sets that one and no calculated column. Your description and the names of the tables and fields of the current app you may evaluate, plus shared fields of other apps, are
transmitted – **never records**. The number of requests per day is limited; the assistant shows how many are left today.

**Sharing:** A report is private or **shared**. Who sees and runs it is always decided by the **data permissions of
the person calling it**: they need read permission for every table involved, including tables used only in a
filter. Shared reports over tables you may not read do not appear in your list; calling one directly names the
missing table. Only people with **Reports: edit** edit other people's reports; **Duplicate** creates your own copy.

**In the menu:** Shared reports can be placed in a menu group as a menu entry of type **Report** (see
[Administrator guide, chapter 3](ADMIN_GUIDE.md#3-menus)).

**Timeline (Gantt):** A **list** (without values and cross-table columns) can be shown as a timeline, e.g. projects,
courses or loans: one horizontal bar per record, the list columns in their sort order on the left, the time axis on
the right. Choose **Timeline (Gantt)** above the preview; the **Timeline** bar below it takes the fields, which need not
be list columns:

| Setting | Meaning |
|---|---|
| Start, End | two date fields (date or date/time, shown by day); required. When switching, the first two date fields of the list are preselected. |
| Marker | optionally a third date field shown as a diamond, e.g. a target date. If the bar ends after it, it is **overdue** and outlined in red. |
| Colour by | optionally a choice, number, yes/no or text field. You pick a colour from the palette for each value; values without a choice get the next free colour. The legend is shown below the chart. Without a colour field all bars have one colour. |
| Scale (default) | week, month or quarter. |
| Columns on the dashboard | which list columns the dashboard tile shows next to the bars; none chosen: the first. |

The window automatically runs from the earliest to the latest date; a red line marks **today**, and in the week scale
weekends are shaded. On the result page you switch the **Scale** and pick a different start with **From** (**Whole
period** resets it); both stay in the page address. Gaps in the data: if a record only has a start, its bar runs open
until today; if it only has an end, a marker stands there. Records without start and end are listed below the chart
under **Without dates**, those with an end before the start there with the note **check dates**. Clicking a bar opens
the record. Print via the browser; Excel and CSV contain the list columns.

**To the record:** In a list, clicking a row (or the link in the first column) opens the record of the base table – on
the result page and in the tile, not in the editor preview. Grouped tables and reports on connected tables have no
such link.

**Export:** On the result page under **Export** as Excel or CSV – as the page shows the report (list, grouped table or
cross table), without the preview limit. In Excel numbers and dates stay numbers and dates; CSV uses the separators of
the language. Every export is recorded in the activity log.

**Add to my dashboard:** pins the report as its **own tile** to your personal dashboard (charts and key figures in
full, tables and timelines with the first ten rows). Charts and key figures start in one of the two columns, tables and timelines in full width;
with "Customize dashboard" you drag a tile into the wide area or back (see [chapter 3](#3-interface-and-dashboard)).
The same button removes it again. Your data permissions apply there too.

**List of reports:** the **Display** column shows table, cross table, bar, line, pie, key figure or timeline with an icon. The
search finds names and descriptions; filters narrow by **Display**, **Base table**, **Created by**, **Shared** and
**Changed** (from–until), **Only mine** shows your own.

> **Good to know:** If the data model changes (field deactivated or deleted), the report shows which field is missing
> instead of a result. Renaming does no harm – reports refer to the field itself, not to its name.

**Connected tables** (table connector) are not queried live but through their **data snapshot** – a copy in SAFT's
database (see [Administrator guide, chapter 10](ADMIN_GUIDE.md#data-snapshots-for-reports)).

The base table selection has a **search field** at the top (label, technical name, connection) and shows an icon per
table: database = SAFT table, grey cloud = connected without snapshot, green cloud = connected with snapshot (with
date). When you choose a connected table, SAFT creates missing snapshots right away – for it and for the connected
tables reachable through relations that you may read. **Read permission** on the table is sufficient. If a snapshot is
older than one day (`REPORTS_SNAPSHOT_STALE_HOURS`, default 24), a dialog asks: **Create new snapshot** or **Use
existing**.

Once a base table is chosen, only tables **linked to it through relations** can be chosen (in both directions, over
any number of levels); the others are greyed out under "Not linked to …". For an unlinked table, first use **Clear
selection** (top entry of the list). If the report already has fields, SAFT asks before changing or clearing, since
rows, columns, values and filters are emptied.

Below the table, the result names the snapshot used, e.g. "Data as of: Persons (Research) at 04.12.2026 09:30". The **newest
complete** snapshot always applies; if it is deleted, the report automatically uses the previous one. Relations
between connected tables of the same connection can be used as usual. **Across sources** – a SAFT table with a
connected table, or tables of different connections – are joined by [table links](ADMIN_GUIDE.md#11-table-links); their fields
appear in the field tree under the link's label, e.g. "Contacts › Person (Research) › Last name".

### 4.10 Creating documents

If there is a **document template** for a table (e.g. “Invoice” for receipts), the icon **“Create document”** (arrow
down) appears in a record's row; on a smartphone it is in the details window. It only appears if your role has the
permission *Documents: generate*.

1. Click the icon. If there are several templates, choose the **template**.
2. **“Store in field …”** (preselected) also stores the PDF with the record, e.g. in the receipt files. The switch only
   appears if the template has a storage field and you may edit the record.
3. **Create** downloads the PDF.

The PDF is on your organisation's letterhead, with an address field for window envelopes and page numbers. Numbers,
dates and selection values appear in the language of the template or the record; whether numbers use the Swiss
notation (1'234.50) or that of the language (1,234.50) is set by the administration in the global settings (Languages tab).

**Stored documents** are write-protected: creating again places a **new version** next to it
(`Rechnung-V-2025-001 (2).pdf`); nothing is ever overwritten. Only those who may delete records of the table may remove
such a document from the file field; otherwise a message appears immediately when removing, and the file stays. When
**copying** a record, created documents do not come along. Every created document is shown in the record's **history**
(“document generated”, with template, file name and checksum SHA-256) – also if it was only downloaded.

If the file field is full (maximum number of files), the document is only downloaded; a message points this out.

**Several records at once** (e.g. all invoices of a term):

1. In the list, choose the records with the **checkboxes** at the start of the row. The checkbox in the table header
   selects the whole page; SAFT then offers to select **all** the filter shows – also on the further pages.
2. Click **“Create documents”** in the table header, choose the template and the **output**: **one PDF with all
   documents** (for printing; each starts on a new first page of the letterhead) or **ZIP with one file per document**.
3. **“Store in field … for each record”** (preselected) stores each document with its record, as above.
4. **Create** downloads the file (e.g. `Rechnung-2026-11-22.pdf`). With many records this runs as a
   [job](#3-interface-and-dashboard): SAFT takes you to its page, the progress counts the documents, and at the end the
   file is ready there for 24 hours under **Download result**. **Cancel** ends the run; documents already stored stay
   with their records.

The message afterwards says how many documents were created and stored and, per record, what could not be stored
(e.g. field full) – these documents are in the file anyway. There is a limit only if the administration sets one; with
very many documents, ZIP is the better output, because a single PDF merges all pages at once. Deleted records are skipped
by the bulk action.

**Send by email:** If the template provides an email and your role has the permission *Documents: send*, the dialog
shows the switch **“Send by email”**. **To**, **subject** and **text** are prefilled from the template (e.g. the
customer’s address) and can be changed before sending; separate several addresses with commas. **Copy to me** sends
you a blind copy. The PDF is attached; sent documents are stored with the record where possible. The **history** shows
“document sent” with recipient and subject. In the bulk action, **“Send by email for each record”** sends each record
its email with the template’s subject and text – each as soon as the documents of a step are stored; the message
afterwards says how many emails were sent and which records have no valid address.

**QR bill:** If the template appends a QR bill, the **payment part with receipt** appears at the bottom of the last
page or on a page of its own – with amount, reference and your customer as debtor. Customers pay it with their banking
app (scan the QR code) or at the post office counter. If information is missing (e.g. a valid IBAN in the letterhead) or
the amount is not a number, a message gives the reason and the document is not created – contact your administration.

**As Word:** If the template also allows Word, choose the **Format** **PDF** or **Word** in the dialog. The Word file
(.docx) is meant for editing, e.g. to adjust a letter: it has header, address field and tables like the PDF, but without
letterhead background and without QR bill. It is only downloaded – what is stored and sent by email is always the PDF.
Several records as Word come as a ZIP.

---

### 4.11 Changing several records (bulk edit)

With a bulk edit you change a field for many records at once without opening each one – for example all enrolments
from *waiting list* to *active*, replacing a teacher in all courses of a semester, or raising the fee of all courses of
a subject by 5 %.

1. **Select:** narrow the list with a filter or search and tick the **checkboxes** at the start of the rows. The
   checkbox in the table header selects the rows of the page; the list then offers **“Select all N”** across all pages.
   Only records the filter currently shows are changed.
2. **“Change …”** in the bar above the table opens the dialog. Tick the fields to change and choose how per field:
   **set** (one value for all, with the usual input field), **clear**, **calculate**, **replace** or **formula** (see
   below). All other fields stay as they are. If the menu entry shows its own form, the dialog only offers its
   editable fields.
3. The **preview** below shows up to ten records that change, with *before → after*, counts the unchanged ones and
   gives hints, e.g. about number sequences. If a calculation fails, the reason is shown in red in the example.
4. **“Check only”** checks all selected records without changing anything; the dialog stays open.
   **“Change N records”** checks and changes.

**Calculate, replace, formula:** these kinds compute the new value per record from its previous value.

- **calculate** for numbers: + − × ÷ or “change by %” (also negative, −10 %). Rounding is commercial to the decimal
  places of the field, optionally to fewer places or to a **multiple** (e.g. 0.05). Example: fee of the courses of a
  subject plus 5 %, rounded to 0.05 – 12.34 becomes 12.95. The **rounding** is *commercial*, *round up* (away from
  0) or *round down* (towards 0, i.e. truncate); rounded up to 0.05, 12.34 becomes 13.00. Below the input for
  decimal places or multiple it says how many decimal places the field allows. For date fields: ± days or ± months, e.g. due date of open
  invoices + 30 days. At the end of a month the date stays in the month (31 Jan + 1 month = 28 Feb); a time stays as it
  is.
- **replace** for text: search text → replacement within the value, all matches. Optionally **“Match case”**, **“Whole
  word only”** (no letter or digit before and after) and **“Keep the case of the match”** (the replacement is written in
  upper or lower case like the match). Example: “str.” → “strasse” with “Keep the case of the match” turns “Bahnhofstr.
  3” into “Bahnhofstrasse 3” and “Str. des 1. Mai” into “Strasse des 1. Mai”. It is always one search text per field
  and run; there are no wildcards or regular expressions.
- **formula** for numbers, yes/no and dates: a formula as for computed fields, calculated per record. The field's name stands
  for its previous value; other fields, computed fields and sums over detail records are allowed. Example:
  `round(tarif * 1.05 / 0.05, 0) * 0.05`, rounded up `roundup(tarif * 1.05 / 0.05) * 0.05`. With dates: `days_between(start, today())` or a yes/no field
  `due < today()`; for a date field e.g. `add_days(deadline, 7)` (one week later) or `add_days(today(), 14)`, for
  date and time also `now()`. `today()` and `now()` are fixed when the bulk edit starts, even if it runs past midnight.
  If the formula gives a number for a date field or the other way round, the check says so. Below the input it says whether the formula is valid. A division by 0 is an
  error and prevents the bulk edit.
  **Fields of the linked record** are written as for computed fields, `relation.field`, e.g. in the courses
  `kursart.tarif_semester` (the fee of the course type) or `round(kursart.tarif_semester * 1.05, 2)`. If the link is
  empty, the value is empty and the record stays unchanged. Only what you may see is read: without view permission on
  the table of the link the check rejects the formula, and a linked record hidden from you reads as empty. If a link
  points to the same table (e.g. `manager`), the formula may not read a field that the same bulk edit changes – the
  result would depend on the order.
  **Formula editor:** **Editor** above the formula field opens a dialog with the fields of this table, of the linked
  record and of the detail tables (collapsed at first), the operators and functions; the search finds them, a click
  inserts them at the cursor, and the explanation on the right shows syntax and an example when you point at them.
  Fields that the same bulk edit would change through a link to the same table are left out. Below the formula you see
  at once whether it is correct and the result for the first selected record (before → after). **Apply** puts the
  formula into the "Change …" dialog.

If the previous value is empty, a text has no match or a formula yields nothing, the record stays unchanged; preview
and message count it as “without a value or match”. All kinds see the values before the bulk edit, even when several
fields are changed at once. If a result does not fit the field (too many digits, text too long), that is an error;
nothing is cut off.

SAFT checks every record as when editing by hand – required fields, validation rules, table rules and plugins (e.g. a
conflict check). It is **all or nothing**: if one record fails, none is changed, and the message names the records with
the reason. Deselect or correct them and try again. The check already sees the other selected records with their new values: a conflict can also exist between two selected records, e.g. two courses of the same teacher at the same new time. Records that already have the new value stay unchanged. With many
records the bulk edit continues as a **job**; you see the progress under *My jobs*. If someone changes one of the
records during the bulk edit, it is fully reverted.

Fields whose value SAFT determines or that cannot be set to the same value for all are not offered: number sequences,
computed fields, files and images. Unique fields cannot be set (one value for all) but can be cleared, replaced or
calculated; if a value would then occur twice, the check reports it. Required fields cannot be cleared. In a detail table (e.g.
the enrolments of a course) the link to the main table is fixed. The **history** of a record shows “(bulk edit)” for
such changes. If you change a field that decides when a number is assigned, the records get their numbers in the order
of their keys.

**Deleting and restoring:** **“Delete selected”** deletes the selected records; those referred to by other records stay
and are counted in the message. With the filter “Deleted records”, **“Restore selected”** brings deleted records back.

**Undo:** The success message of a bulk edit offers the link **“Undo”**. Later you find the same bulk edits under
**“Recent bulk edits”** above the table: the last 20 with when, who, what and count, including “Delete selected” and
“Restore selected”. Before undoing, a preview shows how many records come back and up to ten examples with *now →
after*. The old values come from the activity log. If a changed field has a different value since, the whole record stays
and the message names it; changes to other fields do not matter. Records that no longer pass a check also stay, e.g.
because the old value of a unique field is now taken. If you changed the same records several times, undo the latest
bulk edit first. An undo can itself be undone. A field renamed since is undone under its new name; a field that no longer exists or is inactive stays as it is, and the preview and the message name it. Assigned numbers, effects via plugins and sent e-mails stay. You undo your
own bulk edits with the *Edit* (or *Delete*) permission, those of other people only with the permission to view the
activity log. When the activity log is trimmed, older bulk edits also disappear from the list.

**Show records:** The link **“Show records”** in “Recent bulk edits” and in the “Undo” confirmation opens the
list with exactly the records of that bulk edit; people with the *Delete* right also see records deleted since. A chip
above the table shows “Bulk edit of …”. You can sort, filter further, export the selection or change it again. This
view is not saved: the ✕ on the chip, **“Remove all filters”** or **“Reset view”** take you back to your saved view with
your previous filters, and so does the next time you open the table from the menu.

**Bulk actions from plugins:** Plugins can add further actions for the selected records to the bar above the table,
e.g. “Generate lessons” for the ticked courses of the music school; the tooltip names the plugin. What they do is
described in the plugin's manual. They do not appear under “Recent bulk edits” and cannot be undone there. The limit per
bulk action applies to them too; with the trash filter they are not offered.

You see the button “Change …” with the *Edit* permission if the administration allows bulk edits for the table. At most
5,000 records per bulk edit unless the administration sets something else.

### 4.12 Starting runs

A **run** processes many records in fixed steps, for example the **dunning run** of the music school: it finds the
overdue invoices, shows them to you and, once you confirm, raises the reminder level of each. Runs are set up by the
administration (administrator guide, chapter 17); you start them under **Automation › Runs**. There you see the runs
you may start.

1. **Start:** **“Start”** in the run's row opens the dialog. At the top, **“What this run does”** explains in
   sentences which records it selects, what it does with each and whom it notifies. Below, fill in the
   **parameters**, e.g. the reference date and the reminder fee; the defaults are already filled in. A parameter such
   as “Semester” in the **invoice run** is a selection with search: you choose a record you may see.
2. **Preview:** After the start, SAFT looks for the hits and stops. The run's page shows the **preview** with the
   columns the run provides. Untick hits that should not be processed – deselected hits are skipped. If the run hits
   records you may not see, only their number is shown below; they are processed as well and cannot be deselected.
3. **Confirm:** **“Confirm and process N”** starts the processing in the background. You may leave the page; the run's
   page shows the progress and at the end the result (processed, with error, deselected). If the selection finds
   nothing, it says “Done: the selection found no records.” **“Cancel”** ends the run; hits already processed stay
   processed. If you have left the page, the bell tells you with the name of the run when it is waiting for the
   preview to be confirmed, is done, has failed or is paused; **“Open”** leads to the run's page.

**The run's page (instance):** Every start is an **instance** with a state (*Waiting for the preview*, *Running*,
*Paused*, *Done*, *Failed*, *Cancelled*), parameters, counters and a **protocol** per hit and step. On an error the
protocol gives the reason (e.g. “The record was changed since the preview.”), but no values. Each hit is saved on its
own: if one fails, the others stay processed and the run continues with the next one. If the run is set up to pause on
an error, **“Resume”** continues with the next hit. If it reached a limit (e.g. at most so many changed records),
cancel it; the administration can raise the limit.

**Paused: approval invalid:** If the approval of a run no longer holds, e.g. because the person who approved it lost
a permission, SAFT pauses its open instance. It then shows *Paused: approval invalid* or *Waiting (approval invalid)*;
“Confirm” and “Resume” are missing, “Cancel” works. Once the administration has approved the run again, confirm or
resume it; if a changed version was approved, SAFT cancels the instance and you get a notification.

**Documents of a run:** If a run creates documents, e.g. the invoice run the semester invoices, they lie, depending on
the setup, in the record (for the invoice run under “Documents” of the invoice) and at the end together in one file:
**“Download … (N documents)”** on the run's page downloads a PDF with all documents or a ZIP file. You see the link if
you started the run and may see all its hits, or if you manage the app's runs. The file is cleaned up after a while
(default 30 days); the documents in the record stay.

**Reports of a run:** If a run runs a report, e.g. a weekly report it sends by email, the run's page offers its file:
**“Download … (N rows)”**, with the same rights and the same retention as the documents. Some runs consist only of
such steps and select no records; they have no preview and run right after the start.

**Exports, imports and other jobs of a run:** A run can export data, import a file or start another job, such as
pulling the data snapshot of a connected table. If it waits for the end, it is *Waiting for job* with “Waiting for the job …”
and the link **“Open job”**; once the job is done, the run continues on its own. The run's page offers the file of an
export for download, like the file of a report. The bell also reports “… is finished”, as for every job.

**Hits in the data view:** **“Open hits in the data view”** shows exactly the records of this instance in the usual
table, with a chip “Hits of run … from …” above the table. These are the hits found at the start, even if they no
longer match the selection – for the dunning run, the invoices just reminded. As with a bulk edit, the ✕ on the chip
returns to your saved view.

**“Already running”:** A run has at most **one open instance** (waiting, running or paused). While one is open, “Start”
is blocked; the tooltip of “Start” says who started it, when, and in which state it is. Whoever may see the instance
opens it via the badge in the column **“Last instance”** and confirms or cancels it. If someone starts the run while
your start dialog is open, “Start” in the dialog reports “Already running” with **“Open the running instance”**. This
way two people never process the same records at the same time.

**Waiting time:** An instance waiting for its preview to be confirmed, or paused, does not block the run forever.
After a waiting time (default 24 hours; the administration can change it) it **expires**: it is cancelled, the log
notes “Run expired”, you receive the notification “Run … has expired”, and the run can be started again. Until when it
waits is shown on the run's page (“Without confirmation the preview expires on …”) and in the tooltip of
“Start”. In the list of runs an expired instance is shown as *Expired*. With a waiting preview nothing has been
processed yet; with a paused instance the hits already processed stay processed. So finish a run before you are away
for longer, or start it again afterwards.

You start the run with the permission **“Start run: <name>”**. It works with the rights the administration fixed when
approving it, not with yours: a dunning run can set the reminder level even if you may not otherwise edit invoices.

**Flow diagram:** Above the protocol, the **“Flow diagram”** shows all steps of the run or process in their order and where the
instance stands. The current step is outlined and names the state, e.g. “Waiting”; steps before it say “Done”, steps after
it “Still open”. A step with “Error” is red, a branch not taken is pale (“Not executed”). Under “Per hit” there are
counts, e.g. “4 done · 1 deselected”; a condition inside shows no state. A repetition names the pass, and its steps show
the state of that pass. While something is running, the diagram updates itself.

**Protocol in plain text:** The protocol describes each step in words, like the run's summary, e.g. “Selects records
…”, “Hit finished” or “Deselected, not processed”, with the record as a link and the command. **“Hide internal
entries”** (on by default) hides the closing lines per hit; the filter “Status” shows e.g. only the errors.

**Undo:** Once a run has ended (done, failed or cancelled), **“Undo”** on its page reverses what it wrote: created
records go to the recycle bin, changed ones get their old values from the change log, deleted ones come back. The
confirmation shows per table how many records are affected. Records that someone has changed since, or that fail the
checks, stay and are reported; sent notifications, emails and assigned numbers stay; the confirmation names the number of sent emails.
Created documents stay in the collection file; one filed in a record is
removed there. Files the run attached to records go; files it removed come back. Imported records go to the recycle
bin; exports and other jobs remain as they are. Reports and menu entries the run created are deleted as long as they
have not been changed since; reports or menu entries it changed or deleted stay that way, and the confirmation names
them. A field renamed since goes back under its new name; fields that no longer exist or are inactive stay as they are, and the confirmation and the message name them. The undo runs in the background; afterwards
the run shows *Undone*, with time and person. If records stayed, it can be repeated. Whoever started the run or manages
the app's runs may undo it; a personal run only the person who owns it. Without a change log there is no undo.

**By schedule:** The administration can have a run start at fixed times (Administrator guide, chapter 17). It starts
with the defaults of its parameters and without a person; “Started by” shows **Schedule**. A run with a parameter that
has to be chosen (e.g. “Semester”) only starts by hand. If it has a preview, it
usually waits for confirmation, and whoever manages the app's runs gets the notification “Run … is waiting for the
preview to be confirmed” with a link to its page.

### 4.13 Personal runs

With the permission **“Processes: own automations”** in an app you create runs that belong only to you, e.g. a weekly
run that marks your overdue invoices and notifies you. A personal run always works **with your permissions and row
permissions**, also by schedule: it sees and changes only what you may see and change yourself. That is why it needs no
approval.

- **Create:** **“New personal run”** under **Automation › Runs** asks for app, name, description and the definition
  as in the Administrator guide, chapter 17, but without a declared effect: in the **“Steps”** form (parameters,
  selection, preview, steps per hit) or in the JSON below it. Every personal run needs a **limit**
  `limits.max_records` (at most so many changed records) and sends notifications only to the person who started it
  (`"to": { "starter": true }`). A valid version applies at once; an invalid one is saved, but the previous one stays in
  force.
- **Fields of linked records:** In formulas and texts you read them as `link.field`, e.g. `customer.name`. The formula
  editor only offers tables you may view. If a linked record is hidden from you, the run skips that hit as an error (or
  stops, depending on **“On an error”**). The log on the run's page names it with “A linked record is not visible or has been
  deleted”.
- **Own reports:** Under “First”, a personal run creates with **“Create report”** a copy of a report as your own,
  unshared report, for example “My invoices {{param(month)}}” every month. **“Change report”** and **“Delete report”**
  only affect your own, unshared reports. Sharing and menu entries exist only in runs for everyone.
- **List:** Your runs carry “Personal · <your name>” in the column **“Scope”**; the filter “Scope” shows only them or only
  the runs for everyone. Others do not see your runs, except whoever manages the app's runs (for support and to stop them).
- **Start, preview, undo** as in 4.12. Only you start, change, confirm and undo your run.
- **Schedule:** **“Schedule”** on the run's page starts it regularly: hourly, every N hours, daily, on weekdays or
  weekly, with a time. The view shows the schedule with the next start; **“Remove schedule”** in the same dialog ends
  it. If the run has a preview, it waits for your confirmation when started by schedule, and you get a notification
  with a link; if its JSON says `"schedule": { "preview": "skip" }`, it runs through without confirmation. If your
  account is deactivated or you lack the permission, it does not start.
- **Paused:** If your account is deactivated or deleted or you lose the permission while the run is working, it pauses
  and names the reason. Once your account is active again and you have the permission, continue it on its page with
  **“Resume”**, unless it has expired. Your personal runs and rules are kept for as long as your account can be
  restored.
- **Copy:** **“Copy”** creates an inactive copy as your personal run, without schedule and instances.
- **Switch off:** Whoever manages the app's runs can **cancel** and **switch off** your run, but not change or start
  it; you then get a notification with the person's name. A run that is switched off does not start by schedule
  either; its schedule is paused. Switch it back on under “Edit” with **“Active”** and activate the schedule again in
  the **“Schedule”** dialog.

**Run once without saving:** In the editor of a run or process, **“Run once”** executes what is there right now, even
unsaved. For this you need the permission **“Processes: own automations”** in the app; “Processes: manage” alone is not
enough. The dialog shows in sentences what happens and what is left out of the one-time execution (schedule, preview,
limits), and asks for the parameters.

- **Trial run and approval:** **“Start trial run”** changes nothing. After that the execution is *Waiting for approval*;
  **“Check and approve”** opens it in a new tab, the editor stays open. Checking, deselecting hits, setting limits,
  approving and undoing work as described in [4.14](#414-assistant-runs), processes as in
  [4.22](#422-processes-with-the-assistant). Everything happens with your permissions.
- **If it is not possible,** the button is missing. The dialog then marks the line concerned and states the reason and
  the remedy below it, e.g. when a message goes to a role: here notifications and tasks go only to you.
- **Finding it again:** in the tab **“One-time”**. There you can still **“Save for me”** a run afterwards
  ([4.15](#415-saving-runs-and-requesting-them-for-everyone)). The search field searches name, person and message.
- **Retention:** SAFT deletes one-time runs and processes one year after they end, never approved ones after 30 days
  (defaults of the administration). Your data stays changed; the execution can then no longer be undone. Save for yourself
  what you need longer.

### 4.14 Assistant runs

In the window **Assistant · Data** ([chapter 3](#3-interface-and-dashboard)) you can ask the assistant to change many
records at once, e.g. “Raise the dunning level by 1 for all open invoices that have been due for 30 days”. It then puts
together a **run** and presents it to you as a **proposal**. Nothing is changed until you approve it.

- **Card in the chat:** The proposal appears as a card with its state (*Waiting for approval*, later e.g. *Running* or *Done*) and
  the link **“Review and approve”**, after approval **“Open run”**. The card always shows the current state, also in an
  older conversation.
- **Review:** The page of the proposal shows in sentences what the run does (like “What this run does” in
  [4.12](#412-starting-runs)), the result of a **trial run** with up to 20 hits (without error, with error and its
  reason, records affected; nothing was saved) and the **hits**. Clear the checkbox of hits that should not be
  processed.
- **Approve:** The section **“Approval”** contains **“Change at most this many records”**, suggested from the trial
  run; when the number is reached, the run pauses. If the run deletes records or changes all records that match a
  condition, each such step is listed with a checkbox under **“Sensitive steps, please confirm each one”**; if one is
  missing, SAFT refuses the approval with a message. **“Approve and run”** starts the run in the background. It works
  **as you**, with your permissions and row access.
- **Discard:** **“Discard”** ends the proposal after a confirmation; it stays in the list as *Rejected*. If you ask
  the assistant for a change in the same conversation, its new proposal replaces the old one (*Replaced*).
- **Expiry:** Without approval a proposal expires after **24 hours**; the page names the time (“Without approval the
  proposal expires on …”). After that, ask the assistant again.
- **Choosing a record:** If you mean a particular record, e.g. “the open invoices of the customer Müller”, the
  assistant shows a **selection card** with up to 20 matching records, read with your permissions. Click the right
  one; the card then shows “Chosen: …”. If there are more hits, the card asks you to describe more precisely which one
  you mean. The assistant does not learn which record you chose, only that you chose one. In the proposal the record
  is listed under **“Parameters”** with its label, and the selection narrows down to it via a link field (the invoices
  of *this* customer) or, if the run is about exactly that record (“cancel this invoice”), hits only it. On approval SAFT checks whether you may still see it. You can only choose on the card the last
  answer ended with; an older one shows “Not chosen”. If what the run needs is stored on the chosen record (the
  contact person an invoice goes to, stored on the pupil), the run takes it from there; you do not choose it again.

**During and after the run:** The page shows progress, counters and log like for any run ([4.12](#412-starting-runs)).
**“Pause”** stops a running run before the next hit, **“Resume”** continues, **“Cancel”** ends it; what has been
processed stays processed. Pause is available for every running run, also for the runs from 4.12. You can ask the
assistant in the conversation to pause the run; resuming, cancelling and undoing are up to you. “Origin” shows
*Assistant*, “Approved” the time of approval, and the **history** of a changed record “(assistant)”.

**Step by step:** After a finished run the assistant can propose a next step in the same conversation, e.g. “and now
a fee of 5 francs on the reminded invoices”. It also needs your approval, which is only possible once the previous
one has ended. All steps form a **sequence**: **“Undo”** is only available on the first run of the sequence and undoes
all its steps together; a later run shows **“To the first run of the sequence”** instead.

**Finding assistant runs:** Under **Automation › Runs** there are the tabs **“Runs”** and **“One-time”**. The
second appears as soon as there are runs for you that are executed only once – from the assistant or with “Run once”
([4.13](#413-personal-runs)); the column and filter **“Origin”** separate the two. It shows with a number how many are waiting for your
approval (e.g. “1 proposed”). The list then shows only runs (filter **“Kind”**); without the filter it also shows
processes ([4.22](#422-processes-with-the-assistant)), with the column “Kind”. There you filter by app; a click on a
row opens the run, and **“One-time”** on its page leads back. You see the menu entry “Runs” even if you may not start any other runs, as long as you have your own
assistant runs.

Only the person to whom the assistant proposed the run may approve, discard, resume and undo it. Whoever manages the
app's runs sees it and can pause or cancel it; if it is cancelled, you get a notification. Proposals of an AI model
can contain errors: check summary, trial run and hits before you approve.

### 4.15 Saving runs and requesting them for everyone

An assistant run applies once. To use it again, save it as a **personal run** ([4.13](#413-personal-runs)); for this
you also need the permission **“Processes: own automations”** in the app. A personal run that is useful to everyone
can be requested for everyone.

- **Save for me:** On the page of one of your own assistant runs, before or after approval, **“Save for me”** opens a
  dialog with **Name**, **Description**, **“Records written at most”** (the default is the limit of this run; with
  more, the saved run pauses), **“Show the hits before running”** (after the start the run first shows the hits, you
  confirm or deselect) and **“Request it for everyone right away”**. **“Save”** opens the new personal run for editing.
  It runs without the assistant, with your permissions; you start it under **Automation › Runs** or give it a
  schedule. If the proposal had a chosen record, the start dialog asks for it every time.
- **Fixed values as parameters:** If the run contains fixed values, such as a status, an amount or a date, the dialog
  lists them in the section **“Fixed values as parameters”**, each with the place where the value stands (e.g.
  “Selection: offen > 500” or “Value: mahngebuehr = 20”). Switch on **“As parameter”** and the start dialog asks for
  the value at every start; you give it a **Label** and a **Default** (a formula without fields, e.g. `today()`,
  `add_days(today(), -30)`, `500` or `'open'`), which the start dialog prefills and a schedule uses. A fixed date is
  already switched on, and SAFT turns it into a distance from the day of the run: if the run was on 9 December and the
  date is 9 November, the default is `add_days(today(), -30)`. What you do not switch on stays fixed. A chosen record
  stays without a default; the run asks for it at every start and therefore does not start on a schedule.
- **Origin:** The page of the assistant run then names **“Saved as”** with a link to the personal run; the personal
  run names the assistant run in the section **“Origin and request”** under **“Created from”**. From a sequence only
  the one step is saved. A replaced proposal cannot be saved; save the newer one.
- **Request for everyone:** On the page of one of your own personal runs choose **“Request for everyone”**, optionally
  with a **“Note to the managers”**, and **“Make request”**. The version in force is requested; if you change the run
  afterwards, that does not affect the request. Whoever manages the runs of the app is told in the bell. At most one
  request per run is open; the list then shows “Request open” next to the run. With **“Withdraw request”** you
  withdraw it as long as nobody has decided.
- **State of the request:** The section **“Origin and request”** shows the state (*Open*, *Accepted*, *Declined*,
  *Withdrawn*), when which version was requested, your note and who decided when.
- **Decision:** If the request is **accepted**, the managers create a copy as a **run for everyone**, add the effect
  there and approve it; the section links it under **“Run for everyone”**. If it is **declined**, the **reason** is
  shown in the section. In both cases you get a notification in the bell. Your personal run stays as it is either
  way.

### 4.16 Building and changing runs with the assistant

On the pages of a run – **Create**, **New personal run** and **Edit** – the **“Assistant”** button opens a panel to the
right of the form. There you describe in your own words what the run should do or what should change, e.g. “Raise the
dunning level by one for all open invoices older than 30 days” or “Notify me of the first reminder too”. You need the
permission **“AI assistant: Automation”** in the app and the permission for the page (“Processes: manage” for runs for
everyone, “Processes: own automations” for personal runs). Unlike the Assistant · Data ([4.14](#414-assistant-runs)),
nothing runs here: the assistant writes the definition, you apply it to the form and save it there.

- **Build and change:** The assistant works on the run as it is in the editor right now, including your own changes. On
  an existing run it changes only what you ask for; preview, parameters and decisions stay. While it works, the panel
  shows “The assistant is working on the run …”.
- **Explain:** Ask the assistant to explain the run (“Explain this run to me”): it describes in words which records
  the run selects and what it does with each, and changes nothing.
- **Below the answer:** **“Check”** (no errors or how many), **“Meets … records now”** (counted with your permissions;
  missing when the run has parameters), the result of a **trial run** on the first hits (nothing is kept) and the
  **summary** in sentences. Only you see these figures; the assistant gets no counts and no values.
- **Apply:** **“Apply”** puts the run into the editor. When creating, the assistant fills empty name and description
  fields. For a run for everyone SAFT enters the effect derived from the steps; for a personal run the limit stays.
  **“Undo”** restores the editor as it was before applying. Nothing is saved until **“Create”** or **“Save”**; a run for
  everyone then needs approval as always.
- **Particular records and changing values:** Instead of a fixed record or date the assistant sets a **parameter** that
  the start dialog asks for, e.g. the semester or a reference date with the default “30 days ago”. There is no selection
  card as with the Assistant · Data. If a parameter has no default, there is no trial run; it comes with the start.
- **Conversation:** When editing, the conversation stays with the run, also after reloading; a conversation started
  while creating moves to the new run with “Create”. **“Start over”** begins a new conversation. If you change the app
  while creating, start over as well.

Proposals of an AI model can contain mistakes: check the applied run before you save it.

### 4.17 Rules when saving

The administration of your app can set up **rules** that check or complete records when they are saved – such as "A
full course accepts no more active enrolments" or "The enrolment date is today if it is left empty". You only notice a
rule when it applies:

- **Rejection:** Instead of saving, SAFT shows a message with the name of the rule in brackets, e.g. "Course Guitar is
  full. Please use the waiting list. (rule "Course full")". **Nothing** is saved then; your entries stay in the form.
  Change what the message names and save again. A rule can also prevent deleting.
- **Completion:** A rule can set fields itself. After saving you see the value it set, such as today's date.
- **Required field without asterisk:** If a rule sets a required field itself on creation, the form shows no
  asterisk; next to the field it says “Set by the rule “…” on saving” instead. You may leave it empty. If it is still
  empty after the rule, SAFT refuses to save with a message, and you fill it in yourself.

Rules apply to every way records are saved, including import and bulk change. If a message appears that you cannot
understand, contact the administration of the app; they find the rule by its name.

A rule can also change or create other records **after saving** and send notifications, such as the items of a
cancelled invoice. This happens together with your save: if it fails, your change is not saved either. The **history**
of the changed record then shows your name with the addition **"(by rule "Name")"**. If you undo a bulk change, SAFT
takes the changes by rules along; a notification already sent remains.

### 4.18 Buttons of rules

Some rules do not run when saving but on a click: in the menu of a row or, after you have selected rows, above the
table there is then a button with the name of the rule, such as **"Create confirmation"**. You see it if your role has
the permission "Run rule: …".

1. Click the button. A dialog says in words what the rule does, and for how many records.
2. Click **Yes**. SAFT then reports for how many records the rule was executed and how many were skipped because their
   precondition did not apply (such as "only confirmed enrolments").

A click applies completely or not at all: if the rule fails for one record, nothing is saved for any of them, and the
message names the rule. What the rule changed appears in the history with "(by rule "Name")".

If the rule ran for **none** of the selected records, a yellow notice "Rule … not executed" appears instead of the
success message, with the reason, for example "Only for sent invoices with an open amount." Nothing is saved then.

### 4.19 Personal rules

With a **personal rule** you get notified when someone else creates or changes a record, such as "Tell me when an
enrolment is confirmed". For this you need the permission *Processes: own automations* in the app; you then see the
menu **Automation › Rules**.

1. Click **"Personal rule …"**.
2. Under **When**, choose the table and the event (created, changed); with "changed", optionally the fields whose
   change counts.
3. Under **And**, enter the condition, e.g. `status = 'confirmed'`, or leave it empty.
4. Under **Then: message to me** are the title and text of the message; `{{name}}` inserts the value of a field.
5. Save. The rule applies immediately; no approval is needed.

The message appears in the bell with a link to the record. **Not reported** are your own changes and records you may
not see. If many records change at once, such as during an import, you receive five individual messages and then a
summary message. A personal rule never changes data. With the switch **Active** you switch it off; the administration
of the app can switch it off as well. For reminders by date ("one week before the appointment") a personal run with a
schedule is suitable, not a rule, because a rule only takes effect when saving.

### 4.20 Starting processes

A **process** is a sequence that can wait: it does something, waits for a point in time and then continues by itself.
An example is **"Rechnung nachfassen"** (follow up an invoice) of the music school: the process waits until a few days
after the due date of an invoice and notifies the administration if an amount is still open then. Processes are set
up by the administration (Administrator guide, chapter 19); you start them under **Automation › Processes**. There you
see the processes you may start.

1. **Start:** **"Start"** in the row of the process opens the dialog. At the top **"What this process does"** is given
   in sentences; below you fill in the **parameters**, e.g. the invoice and the number of days. The same process may
   run several times at once, for instance once per invoice; "Start" is therefore never locked.
2. **Waiting:** The page of the instance shows the state **"Waiting"** and the line **"Waiting until … After that the
   instance continues by itself."** You may leave the page. Once the time is over, the process continues within a few
   minutes.
3. **Result:** The log on the page of the instance shows every step, including the wait point and which branch a
   condition took. If a step fails after a waiting time, you get a notification in the bell with a link to the
   instance. If you have left the page, the bell tells you with the name of the process when it is done, has failed
   or is paused. While it stands at a wait point the bell says nothing: it is not done then; a task for you
   announces itself with "New task". If the process sends you a message itself at the end (such as "Reminder: …"),
   the notice "is done" is left out.

**"Cancel"** ends the instance; what it has done so far remains. Processes have no preview as runs do.
After a waiting time the process no longer acts in your name but with the rights the administration approved for it;
the history of the records then shows no person.

**Retrying a step and undoing:** If a process you started failed because of an error in a step, the instance page
shows **"Retry step"**. Once the cause is fixed (for example a missing value in the record), the failed section runs
again; what it had written in the first attempt was not saved. The button is not offered when the process ended
itself with a message. After the end, **"Undo"** restores the old values as for a run (section 4.12), including what
subprocesses changed; notifications, documents, assigned numbers and tasks stay. For processes that started by
themselves, the administration retries and undoes.

**Processes that start by themselves:** some processes run **for a record** and start without you doing anything:
on save (in the music school **"Zahlung überwachen"** as soon as an invoice changes to "Sent") or through the button of
a rule (section 4.18). Such processes have no "Start". Their instance shows **"Waiting for record"**, and the page says
what for: **"Waiting for Invoices: R-2026-014, until … at the latest"**. As soon as the record meets the condition
(here: nothing open any more) or the deadline is reached, the process continues by itself. The same process runs only
once per record; if the record is deleted, the instance ends as cancelled. Some of these processes you can
also start yourself at the record, with **"Start workflow"** ([4.23](#423-workflows-at-the-record)).

**Processes with subprocesses:** a process can start other processes. In the music school **"Offene Rechnungen
überwachen"** (watch open invoices) starts the process "Zahlung überwachen" for every sent invoice with an open
amount; it skips invoices that are already watched. If an invoice is already more than ten days overdue, the reminder
comes at once, again at every start. Its page then shows **"Per hit: … processed · … with errors"** and under
**"Subprocesses"** the started instances; their page names under **"Called by"** the process that started them. If a
process waits for a subprocess, it shows **"Waiting for subprocess"** with a link **"Open subprocess"** and continues
as soon as the subprocess ends. If you cancel it, the subprocess it waits for is cancelled too. The administration can
also start some processes at fixed times (schedule).

**Processes with tasks:** a process can wait for you or your colleagues, for instance for an approval. In the music
school **"Zahlungsaufschub"** (payment deferral) first asks you for the reason and the number of days and then submits
the request to the role "Schulleitung" (school management) for approval. The instance shows **"Waiting for task"**, and the page names the
task with a link **"Open task"**. How to complete a task is described in the next section.

### 4.21 My tasks

**My tasks** (in the menu right after the dashboard) lists the tasks assigned to you or one of your roles, from all
apps you have access to. Tasks come from processes (approve, fill in) and from rules and runs that give you something
to do. The bell announces a new task with **"New task"**; the widget **"My tasks"** on the dashboard shows the open
ones, the next deadline first, with their number in the heading.

- **List:** task, app, record (with a link if you may see it), deadline (overdue in red), status and to whom it is
  assigned. The filter shows open or done tasks; you see done tasks that you completed yourself.
- **Page of a task:** a click opens it with description, record and process. If it is about a particular record, the
  record is a link right below the description and opens in a new tab; the task stays open, and you complete it
  afterwards. Depending on the kind:
  - **Approval:** **"Approve"** or **"Reject"**, each with a remark.
  - **Input:** **"Fill in"** opens the fields the process needs (e.g. reason and number of days); **"Submit"** sends
    them.
  - **To-do:** **"Done"** once you have carried out the task.
  - **Take note:** **"Noted"** with a remark; such a task cannot be rejected.
- **Who completes:** if a task goes to a role, everyone with that role sees it; whoever completes first completes for
  everyone. The process then continues immediately. In the history of the records you appear as the person who
  triggered it; the process, however, works with the rights the administration approved for it.
- **Deadline:** when the deadline is reached, the bell reminds you once with **"Deadline reached"**; the task stays
  open unless the process provides something else for this case (then it shows "Expired").
- **No longer open:** if the process is cancelled, the task shows "Cancelled". A task for a record you may not see
  does not appear for you.

### 4.22 Processes with the assistant

If your request is about **later**, the assistant builds a **process** instead of a run, e.g. “Remind me of this
invoice in two weeks and then ask me whether to send a reminder”, “Tell me as soon as the invoice is paid; if it is
still open in three weeks, create a task for me”. If you mean a specific record, first choose it on the choice card
([4.14](#414-assistant-runs)). As with a run, nothing changes until you approve it.

- **What such a process can do:** wait (for a while, until a date or until a record meets a condition, with a
  deadline), ask you (yes/no or input, in **My tasks**, [4.21](#421-my-tasks)), create a task for you, send you a
  notification, change records and start a process you may start yourself. Notifications and tasks go only to you.
- **Review:** The page shows what the process does and a **trial run** up to the first wait point (“The trial run
  reached the first wait point …”); nothing was saved.
- **Approve:** In the section “Approval” you choose **“Run until”**, preset to 30 days from today, at most 30 days. If
  the process later deletes records or changes all records a condition matches, it asks you again before; without this
  question SAFT does not accept the proposal. **“Approve and run”** starts it.
- **While it runs:** Also after every wait the process works **as you**, with your permissions at that time. The page
  says what it is waiting for and **“Runs until … at the latest”**. With **“Extend run time”** you set a new end, again
  at most 30 days from today.
- **Paused:** If the run time is over, your account is deactivated or you lack the permission *AI assistant: work with data*, SAFT
  holds the process (**“Paused: run time or permission”**) and tells you and the managers of the app in the bell. With
  **“Continue”** you choose a new end and it carries on; if a permission is missing, you need it back first.
  **“Cancel”** is always possible.
- **Finding it:** under **Automation › Processes** in the tab **“One-time”** (filter “Kind” set to
  “Process”), and via the card in the chat (**“Open process”**). Ask the assistant in the same conversation about its
  state (“What is my process waiting for?”).

**Emails, reports, files and jobs:** Runs and processes of the assistant can also act beyond the records, e.g. “Send
me the report of the open invoices as a file” or “If the invoice is still open in 14 days, ask me and then send a
reminder to the contact person”.

- **What is included:** emails to you, to persons from a field or to the address from a field (e.g. the email address
  of the contact person); documents with sending; a report as a file, attached to an email to you or to a record;
  attaching files to records or removing them; exports, imports and jobs that only read; creating, changing or
  deleting your own reports (not shared, without a menu entry). The assistant never types an address itself, sends
  nothing to roles, and attachments go only to you.
- **Viewing:** The trial run sends nothing, starts no job and keeps no file. It shows to how many addresses emails
  would go (“Nothing was sent.”) and which files would be made, with their row count. Every sending is a **sensitive
  step** with subject and recipients; you confirm it with the checkbox.
- **Approving:** If the proposal sends something, the section “Approval” shows **“Send at most this many emails”** with
  **0**. Without your entry nothing goes out: set the number to at least 1, otherwise SAFT does not accept the
  approval. Once the number is reached, the run or process stops. To approve you need the rights for sending
  (*Emails: send*, *Documents: send*), the export, the import or the job.
- **A right is missing later:** If after a wait you lack the right for a step, e.g. *Emails: send*, SAFT holds the
  process (**“Paused: run time or permission”**); the page names the step. Once you have the right again,
  **“Continue”** resumes exactly there.
- **Undoing:** Sent emails, created exports and started jobs remain; the question names them.

You cannot “save for me” a process of the assistant; that is only possible for runs
([4.15](#415-saving-runs-and-requesting-them-for-everyone)). Proposals of an AI model can contain errors: check the
summary and the trial run before you approve.

### 4.23 Workflows at the record

Some procedures begin at a particular record: having an invoice approved, getting information about a student. If the
administration has set up such a process (Administrator guide, chapter 19, "Starting by hand at the record"), you
start it directly in the data list.

1. **Start:** in the row of the record the icon **"Workflows"** (or the button at the bottom of the details), then **"Start
   workflow"** in the dialog. This way you see first whether something is already running. Next come **"What this process does"**
   and the details the process needs; if there are several, you first choose under **"Workflow"**.
   - **Person:** the choice with search offers only active people of the app who may see this record. This way no
     task arises that nobody can open.
   - **Choice list:** where the process provides fixed values (for example "high" or "normal"), you pick one of them.

   **"Start"** creates the instance; the chosen person finds their task under **My tasks** ([4.21](#421-my-tasks)).
2. **Several records:** mark the rows and choose **"Start workflow"** at the top. The dialog gives the number (at most
   50 at a time); one instance is created per record. Where the same workflow is already running or a record is not
   visible to you, SAFT skips it and says so in the message.
3. **Where does it stand?** The same dialog **"Workflows"** is the overview of the record; after the start the new
   workflow appears in it right away:
   - **Running:** workflow, status with "since …", **Assigned to** (person or role) with **"Open task"** if you may see
     the task, and who started it when.
   - **Finished:** the last ten with their **Result**, for an approval "approved" or "rejected" with the comment.

   Without the permission to start, the dialog only shows this state.
4. **Withdraw:** if you started the workflow, its row shows **"Withdraw"**. After the confirmation it is cancelled;
   open tasks lapse, whatever has already happened remains.

Everyone who sees the record sees the "Workflows" section; the name of a workflow as a link to the instance only those
who may see it. You can start only workflows you have the permission for.

**Common workflows:** often the administration has enabled one of the supplied patterns. What you enter at the start
and what you get afterwards:

- **Request approval:** responsible person (if asked), deadline and remark. The person gets "Please approve: …"; you
  learn in the bell "Approved: …" or "Rejected: …" with their remark.
- **Request information:** responsible person (if asked), your question and deadline. The answer arrives in the bell as
  "Information received: …".
- **Remind me:** date and remark. On that day the bell reminds you with "Reminder: …".
- **Acknowledge:** a remark. The role confirms with "Noted"; you learn it with their remark.

### 4.24 The "Automation" page

Under **Automation › Overview** you see on one page all runs and processes of the current app that you may start. The
page follows the app you chose at the top; without a chosen app it asks you to pick one.

1. **"Start" tab:** At the top, **"Needs me"** appears when something waits for you: open tasks (link to **My tasks**,
   [4.21](#421-my-tasks)) and previews of your runs that are not yet confirmed, with the date they expire.
2. **Tiles by group:** Below are the tiles, ordered by the groups the administration has set up (e.g. "Invoicing");
   what belongs to no group is under **"Other"**, your personal runs under **"My automations"**. A tile shows name,
   kind (run or process), description, when it last ran and with what result (or "Never run yet"), the next scheduled
   time and, for processes, how many are running and waiting.
3. **Button of the tile:** it depends on the state.
   - **"Start"** opens the same dialog as in the list ([4.12](#412-starting-runs), [4.20](#420-starting-processes)).
   - **"Open preview"**: a preview of this run is waiting for you.
   - **"Running"**: the run is under way; the button opens it.
   - **"Go to table"**: the process starts at a record ([4.23](#423-workflows-at-the-record)).
   - Plus the links **"Instances"** (for processes) or **"Last run"**.
4. **"Needs attention" tab:** only those who manage or monitor runs and processes see it. It shows what needs
   attention: failures of the last 7 days, held instances, invalid approvals, open requests and rules with errors, at
   most five entries each. **"Show all"** opens the matching filtered list **Automation › Monitoring**, where you act.

The **"Automation"** card on the dashboard shows the same tiles, with the link **"Show all"** to this page.

Whoever manages or monitors runs and processes or may view roles finds the button **"Who may do what"** at the top
right: a table of which role of the app may start which run or process (directly or via the group) and where it is
responsible in tasks. It is read only. Whether you yourself may start something is shown by the tiles: you see a tile
if your role may start the run or process or the whole group.

---

## Appendix A – Field types

| Type | Example | Particulars |
|---|---|---|
| Text (single line) | Company, item number | maximum length adjustable; optional email or URL check |
| Text (multi-line) | Note | |
| URL (link) | Project folder, website | complete web address with `https://` or `http://`, checked when saving; shown as a link that opens in a new tab, optionally with a fixed link text (e.g. "Open folder"). Lists shorten long addresses, the whole one is in the tooltip and in the details. Search, filters, sorting and export use the address, not the link text |
| Integer | Stock, year | minimum/maximum; switch off **"With thousands separator"** for years and numbers ("2024" instead of "2,024") – applies to tables, details, reports and export. Automatically off on import and for MySQL columns of type `YEAR` for year values |
| Decimal | Price | total digits and decimal places; minimum/maximum |
| Yes/No | Active | |
| Date | Order date | |
| Date and time | Timestamp | |
| Selection list | Status, country | fixed values with display label |
| Relation | Customer of an order | related table and displayed field; basis for details and preview |
| User | Responsible, teacher | a person from user management. Choice with search (name, e-mail) from the active users with a role in the app, plus yourself; optionally prefilled with the creating user. The name is shown, a deleted user as "deleted user (#5)"; search by name, not sortable, filter with "(me)". imported by e-mail or name, in reports like *Created by*, in documents with name or e-mail |
| File | Contract, product photo | images, PDF, Office documents, text/CSV or any files; maximum size and number per field; preview in list and details. Not in the import; the export contains only the file names (see [4.2](#42-viewing-creating-editing-and-deleting-records)) |
| Computed | Amount = quantity × unit price | result as integer or decimal, formula; calculated when saving, not entered (see [Computed fields](ADMIN_GUIDE.md#computed-fields)) |
| Number sequence | Invoice number R-2026-0042 | pattern with year, month and running number, optionally with a counter of its own per document type (e.g. V-2026-001 for income, E-2026-001 for expenses); assigned on create (or only once a condition is true, e.g. status *Sent*; until then the form shows "assigned when …"), unique and not changeable afterwards (see [Number sequences](ADMIN_GUIDE.md#number-sequences)) |

---

## Appendix B – Glossary

| Term | Explanation |
|---|---|
| **App** | business application, e.g. “Shop” or “Warehouse”: tables, menus, reports and roles that belong together; switch with the switcher at the top |
| **Single sign-on (SSO)** | Signing in with a central company account instead of a separate password |
| **Identity provider (IdP)** | The service that performs the sign-in with SSO, e.g. Microsoft Entra ID |
| **Entra ID** | Microsoft's identity service (formerly Azure Active Directory) |
| **SAML** | A widely used standard for SSO |
| **Master-detail** | Display of a record (master) with the records assigned to it (details) |
| **Soft delete** | "Deleting" as a mark; the record can be restored |
| **Audit / activity log** | Complete record of all changes |
| **Default language** | German; applies if neither account nor browser selects an offered language, and as a substitute for missing translations |
| **CSV** | Text file with values separated by a delimiter; readable by Excel and other programs |
