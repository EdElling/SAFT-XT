# SAFT XT – Frequently Asked Questions

[Deutsch](FAQ.de.md) · **English** · [Français](FAQ.fr.md) · [Italiano](FAQ.it.md)

**Version:** 0.1 · **Audience:** everyone

**Other guides:** [User guide](USER_GUIDE.md) · [Administrator guide](ADMIN_GUIDE.md) · [System administration](SYSADMIN_GUIDE.md)

---

## Contents

- [Sign-in and session](#sign-in-and-session)
   - [I used "Forgot password" but did not receive an email.](#i-used-forgot-password-but-did-not-receive-an-email)
   - [I lost my phone with the authenticator app.](#i-lost-my-phone-with-the-authenticator-app)
   - [Why was I signed out?](#why-was-i-signed-out)
- [Language](#language)
   - [In which language does the application appear?](#in-which-language-does-the-application-appear)
   - [I chose English, but a menu entry or a table still has a German name.](#i-chose-english-but-a-menu-entry-or-a-table-still-has-a-german-name)
- [Menu, apps and permissions](#menu-apps-and-permissions)
   - [I cannot see a table in the menu.](#i-cannot-see-a-table-in-the-menu)
   - [I do not see an "Export" button.](#i-do-not-see-an-export-button)
   - [A table has no "New record" and "Edit".](#a-table-has-no-new-record-and-edit)
   - [An app has disappeared from the switcher.](#an-app-has-disappeared-from-the-switcher)
   - [I do not see the data assistant.](#i-do-not-see-the-data-assistant)
   - [The assistant asked a question. How do I agree?](#the-assistant-asked-a-question-how-do-i-agree)
   - [Updating an app says a field already exists.](#updating-an-app-says-a-field-already-exists)
   - [Where has “Design with AI” gone?](#where-has-design-with-ai-gone)
   - [The assistant in “Design app” does not change an existing field.](#the-assistant-in-design-app-does-not-change-an-existing-field)
   - [The new role has no members, the new template is inactive.](#the-new-role-has-no-members-the-new-template-is-inactive)
   - [The process from the Automation step does not start.](#the-process-from-the-automation-step-does-not-start)
   - [The report assistant does not know the business concept.](#the-report-assistant-does-not-know-the-business-concept)
   - [No table can be ticked in the step Test data.](#no-table-can-be-ticked-in-the-step-test-data)
- [Records and lists](#records-and-lists)
   - [No lines appear below an order.](#no-lines-appear-below-an-order)
   - [I cannot delete a record.](#i-cannot-delete-a-record)
   - [How do I pass on a specific view to someone?](#how-do-i-pass-on-a-specific-view-to-someone)
   - [Checkboxes for selecting are missing in a list.](#checkboxes-for-selecting-are-missing-in-a-list)
   - [When and by whom was a record created?](#when-and-by-whom-was-a-record-created)
   - [Why do fewer columns stay in place than I froze?](#why-do-fewer-columns-stay-in-place-than-i-froze)
   - [How do I undo a single change?](#how-do-i-undo-a-single-change)
   - [Records are missing from the timeline of a report.](#records-are-missing-from-the-timeline-of-a-report)
   - [How do I show the values of a child table in one column per record?](#how-do-i-show-the-values-of-a-child-table-in-one-column-per-record)
- [Fields and files](#fields-and-files)
   - [I cannot change a column to another type.](#i-cannot-change-a-column-to-another-type)
   - [A folder path or an address is rejected.](#a-folder-path-or-an-address-is-rejected)
   - [A file cannot be uploaded.](#a-file-cannot-be-uploaded)
   - [A table is missing from the choice for a relation.](#a-table-is-missing-from-the-choice-for-a-relation)
   - [I cannot remove a document from a file field.](#i-cannot-remove-a-document-from-a-file-field)
- [Formulas and filters](#formulas-and-filters)
   - [How do I find records in which a field is empty?](#how-do-i-find-records-in-which-a-field-is-empty)
   - [How do I show records with an overdue date?](#how-do-i-show-records-with-an-overdue-date)
   - [How do I calculate the time from the first to the last lesson?](#how-do-i-calculate-the-time-from-the-first-to-the-last-lesson)
   - [How do I show the fee of its course type in a course?](#how-do-i-show-the-fee-of-its-course-type-in-a-course)
- [Bulk edit](#bulk-edit)
   - [How do I change many records at once?](#how-do-i-change-many-records-at-once)
   - [The bulk edit reports “Nothing changed”.](#the-bulk-edit-reports-nothing-changed)
   - [Some records stayed unchanged in the bulk edit.](#some-records-stayed-unchanged-in-the-bulk-edit)
   - [How do I undo a bulk edit?](#how-do-i-undo-a-bulk-edit)
   - [Which records did a bulk edit change?](#which-records-did-a-bulk-edit-change)
   - [How do I set the fee of their course type for many courses?](#how-do-i-set-the-fee-of-their-course-type-for-many-courses)
- [Export, import and background jobs](#export-import-and-background-jobs)
   - [How do I export only some records?](#how-do-i-export-only-some-records)
   - [Instead of the file, a page “Job” with a progress bar appears.](#instead-of-the-file-a-page-job-with-a-progress-bar-appears)
   - [Importing a large file takes long.](#importing-a-large-file-takes-long)
- [Documents and sending](#documents-and-sending)
   - [A document could not be sent by email.](#a-document-could-not-be-sent-by-email)
   - [The QR bill is missing or the banking app cannot read it.](#the-qr-bill-is-missing-or-the-banking-app-cannot-read-it)
   - [The Word file looks different from the PDF.](#the-word-file-looks-different-from-the-pdf)
- [Number sequences](#number-sequences)
   - [How do invoices get a consecutive number?](#how-do-invoices-get-a-consecutive-number)
   - [How do I take over existing invoice numbers into a number sequence?](#how-do-i-take-over-existing-invoice-numbers-into-a-number-sequence)
   - [How does an invoice get its number only when it is sent?](#how-does-an-invoice-get-its-number-only-when-it-is-sent)
   - [How do invoices and credit notes get numbers of their own?](#how-do-invoices-and-credit-notes-get-numbers-of-their-own)
- [Runs](#runs)
   - [Why can't I start the run?](#why-cant-i-start-the-run)
   - [A hit in the preview of a run cannot be deselected.](#a-hit-in-the-preview-of-a-run-cannot-be-deselected)
   - [A run does not hit a record I expected.](#a-run-does-not-hit-a-record-i-expected)
   - [The assistant proposed a run. What has already been changed?](#the-assistant-proposed-a-run-what-has-already-been-changed)
   - [An assistant run has no “Undo”.](#an-assistant-run-has-no-undo)
   - [The assistant says it has reached the limit for this question.](#the-assistant-says-it-has-reached-the-limit-for-this-question)
   - [The record I am looking for is missing on the assistant's selection card.](#the-record-i-am-looking-for-is-missing-on-the-assistants-selection-card)
   - [Can the assistant propose a run for exactly one record?](#can-the-assistant-propose-a-run-for-exactly-one-record)
   - [“Save for me” is missing on an assistant run.](#save-for-me-is-missing-on-an-assistant-run)
   - [Can I run a run or process once without saving it?](#can-i-run-a-run-or-process-once-without-saving-it)
   - [A one-time execution is gone.](#a-one-time-execution-is-gone)
   - [What happens to my request “for everyone”?](#what-happens-to-my-request-for-everyone)
   - [How do I start a saved assistant run with other values?](#how-do-i-start-a-saved-assistant-run-with-other-values)
   - [The “Assistant” button is missing on the page of a run.](#the-assistant-button-is-missing-on-the-page-of-a-run)
   - [The assistant changed the run, but nothing is saved.](#the-assistant-changed-the-run-but-nothing-is-saved)
- [Backup and restore](#backup-and-restore)
   - [When saving, SAFT says the app is being backed up.](#when-saving-saft-says-the-app-is-being-backed-up)
   - [How do I get back an earlier state of the data after a mistake?](#how-do-i-get-back-an-earlier-state-of-the-data-after-a-mistake)
   - [An app is locked because it is being restored.](#an-app-is-locked-because-it-is-being-restored)
- [Row-level access: records of a person](#row-level-access-records-of-a-person)
   - [How do I assign records to a person?](#how-do-i-assign-records-to-a-person)
   - [I do not see all records.](#i-do-not-see-all-records)
   - [When saving, it says “After this change you would no longer be allowed to edit the record”.](#when-saving-it-says-after-this-change-you-would-no-longer-be-allowed-to-edit-the-record)
   - [Why is “Edit” or “Delete” missing on some records?](#why-is-edit-or-delete-missing-on-some-records)
   - [How does each person see only the customers of their region?](#how-does-each-person-see-only-the-customers-of-their-region)
- [Roles and administration of an app](#roles-and-administration-of-an-app)
   - [What are the new profiles like admin-system?](#what-are-the-new-profiles-like-admin-system)
   - [In administration I only see the entries of one app.](#in-administration-i-only-see-the-entries-of-one-app)
   - [Why are user permissions missing in a role of my app?](#why-are-user-permissions-missing-in-a-role-of-my-app)
   - [How do I give people a role of my app?](#how-do-i-give-people-a-role-of-my-app)

---

## Sign-in and session

### I used "Forgot password" but did not receive an email.

The confirmation always appears, even if there is no account for the address. Check the spelling of the address and
your spam folder, and wait a moment before trying again, because repeated requests are blocked. If this does not
help, contact your administrator.

### I lost my phone with the authenticator app.

Sign in with one of your **recovery codes**: after the password, click **"Use a recovery code instead"**. Each code
works only once. Then set up the app on the new phone in *My settings*. If you no longer have the codes either, the
administration resets the second factor; after that the password is enough until you have set it up again.

### Why was I signed out?

After a longer time without use, the application signs you out (default: 4 hours; the administrator can change or
switch off the limit). An open window alone does not count as use, but clicks, typing, scrolling and changing pages
do. Five minutes before, a warning appears with **Continue working**. With "Remember me", the sign-in survives closing
the browser, but for at most 12 hours from sign-in. See [User guide, chapter 2](USER_GUIDE.md#2-signing-in-and-out).

## Language

### In which language does the application appear?

The following order applies: the choice stored in your account, the choice in this session or on this device, the
language of the browser, and finally the default language of the installation. If the administration has switched
off your stored language, the default language applies until it is switched on again; your choice stays stored.

### I chose English, but a menu entry or a table still has a German name.

No English label is maintained for this entry, so the text appears in the default language of the installation
(usually German). The administrator can add it under Menus
or in the table designer. Data such as company names is never translated.

## Menu, apps and permissions

### I cannot see a table in the menu.

You have no read permission for it, there is no menu entry, or your role hides the entry. Contact your administrator
(Roles → Data permissions or Menu entries, or Menus). If the table belongs to another **app**, first switch to
that app with the switcher at the top.

### I do not see an "Export" button.

Either export is not allowed for this table (Table designer → Allow export), or your role lacks the permission
(Roles → Data permissions → Export).

### A table has no "New record" and "Edit".

It is a linked table of an external database (table connector) for which writing is not enabled (table connector →
Writing), or your role lacks the permission (Roles → Data permissions).

### An app has disappeared from the switcher.

The administration has deactivated it – e.g. for rework or before it is removed. Its data is kept; as soon as it is
activated again, it appears as before. Ask the administration.

### I do not see the data assistant.

The button with the **star** (**Assistant · Data**) next to **?** at the top right only appears when AI is set up and switched on and you have the
permission *AI assistant: work with data* in the current app. The permission applies per app: if you switch the app, the
button may be missing. Ask the administration.

### The help says it cannot change data or plan anything.

The **help** (button **?**) answers questions about using SAFT from the manuals; it reads no data and builds no runs
or processes. That is what **Assistant · Data** is for (button with the **star**): it counts, searches and proposes
runs and processes, e.g. “Delete this draft in two weeks if it is still a draft then”.

### The assistant writes “fewer than 5”, but the card shows an exact number.

That is intended. For tables with personal data (marked as *Personal data* in the setup) the AI model sees small
counts only roughly, so that it learns as little as possible about individual people. SAFT determines the exact number
for you and shows it on the card; with **Open in the data view** you see the records themselves.

### The assistant gives no total, but the card shows it.

That is intended, too. For tables with personal data – or when the condition reads such a table – the AI model learns
no figures about the values of fields: neither total and average nor smallest or largest value, because with few records they reveal the
value of a single person. SAFT shows you the exact values on the card. For other tables the assistant states the total
and the average itself, e.g. “How much did we spend on goods in 2026 in total?”.

### The assistant asked a question. How do I agree?

Click **Yes, do it** below the question, or leave the input field empty and click **Reply** – both count as
agreement. While a question is open, the button is called **Reply** instead of **Adjust**. If you want something else,
type your answer. If the data assistant offers answer buttons, choose one of them; an empty field does not count as
agreement there, because it would not be clear which answer is meant. The assistants for reports, tables, document
templates and runs also offer answer buttons when there are several sensible ways; there an empty field counts as the
first answer, the assistant's suggestion. **Yes, do it** only appears for a question without answer buttons. You open the assistants for reports, tables and
document templates with the **Assistant** button at the top right of the page; the panel sits next to the editor.

### Updating an app says a field already exists.

The field was created by hand in SAFT, and the package brings one with the same name. If it fits (same type), the
change plan takes the field over with its data and row access – step “already exists in SAFT – take over”. If it is
listed under “Not possible” (e.g. different type), rename the field in the table designer and start “Update …” again;
until then nothing is changed (administrator guide, Apps).

### Where has “Design with AI” gone?

The page is now called **Design app**: on the **Apps** page the button **"Design a new app"**, for an existing app
the row action **"Design"**. Open drafts were taken over and are listed on the left under **Drafts**; their report
wishes are dropped – create reports with the assistant in the report editor. If the button is missing, you lack the
permission *AI assistant: App designer* or, in the app, *AI assistant: design the app* (administrator guide, Apps).

### The assistant in “Design app” does not change an existing field.

When extending an existing app the assistant only adds: new tables and new fields. You rename a field, change its type
or delete it in the table designer, if you like per table with **"Adjust with AI"**. Reports, roles, menus and
document templates have their own steps on the page.

### The new role has no members, the new template is inactive.

That is intended. In the **Roles** step the assistant only creates new roles and never assigns people – you do that in
the app's member list. In the **Document templates** step the template assistant writes text, recipient, positions and,
if wanted, the e-mail, but the template is created **inactive**: check it in the template editor with a sample record,
adjust it there (if you like with its assistant) and activate it (Administrator guide, Apps).


### The process from the Automation step does not start.

It is not approved yet. In the **Automation** step of “Design app” the assistant creates copies of the supplied
patterns and rules, runs and processes from your words **inactive and without approval**. Open the process under
**Automation › Processes** (runs and rules in their lists), check the flow and the responsible, approve and activate
it; this needs *Processes: manage*. A start right the assistant gave a role also takes effect only then. Who may
start it you set there or in the role form, also for a whole group (Administrator guide, Apps and Supplied
patterns).

### The report assistant does not know the business concept.

It receives the business concept of the current app only if you have the permission *AI assistant: design the app*
there; the note above the input field then mentions it. Check that the right app is selected and that a business
concept is stored on its page **Design app**. It creates a report from the concept only when you ask for it – one
per request.

### No table can be ticked in the step Test data.

Test data only go into tables **without records** (not even in the recycle bin), so that they do not mix with real
data; the reason is shown in orange in the row. Empty the tables to be filled, or use an app without data. Tables with
data, such as master data like *Status*, stay blocked but serve as targets of the links. A child table needs test data
in its main table: choose both. Without the permission *create* in the table or without a set-up AI it does not work
either (Administrator guide, Apps).

## Records and lists

### No lines appear below an order.

Either no details are set for the table (Table designer → Details), or you lack read permission for the order lines.

### I cannot delete a record.

Other records still refer to it (see the message). Delete those first.

### How do I pass on a specific view to someone?

Copy the address from the browser; it contains the table, the column selection and the selected records. The
recipient only sees what they have permissions for.

### Checkboxes for selecting are missing in a list.

Checkboxes for selecting several records only appear if there is a bulk action you may use: **“Change …”** (permission
*Edit*, and the administration allows bulk edits for the table; user guide, section 4.11), **“Delete selected”**
(permission *Delete*), **“Export selection”** (permission *Export* and export enabled for the table; section 4.7) or **“Create documents”** (active document template and permission *Documents: generate*; section
4.10). Linked tables have no bulk edit, but they do have “Export selection”.

### When and by whom was a record created?

In the column menu (columns icon next to the filter), show the columns **Created at**, **Created by**, **Changed at**
and **Changed by**; they are at the end of the list. You can sort by the dates and choose a period in the filter,
and filter by people. Who changed what exactly is shown in a record's **history**. See
[User guide 4.1](USER_GUIDE.md#41-the-table-view).

### Why do fewer columns stay in place than I froze?

Frozen columns take up at most about 60% of the width, so that there is room for scrolling next to them; on a smartphone
at most one stays in place. Whatever does not fit scrolls along. Your choice remains saved and applies in full again in a
wider window. It helps to drag narrow columns to the front in the column menu. See
[User guide 4.1](USER_GUIDE.md#41-the-table-view).

### How do I undo a single change?

Open the record's **history** (clock icon in the row, on a smartphone under “Details”) and click the back arrow next
to the entry “updated”. The confirmation shows *now → back to* for each field; untick the fields that should stay and
choose **Undo**. Fields changed again since then are not ticked – tick them if you want to undo them anyway. If the
arrow is missing, the entry is not an update (e.g. “created”), all fields already have the old value, or you lack the
right to edit. Whole bulk edits are undone via “Recent bulk edits”. See
[User guide 4.1](USER_GUIDE.md#41-the-table-view).

### Records are missing from the timeline of a report.

The timeline shows all records of the list, including those with gaps: without start and end they are listed below
the chart under **Without dates**, with an end before the start there with the note **check dates**; with only a start
an open bar runs until today. If a record is missing altogether, check the **filters** of the report in the editor
(e.g. "Start is not empty") and your row permissions. If a bar lies outside the window because you picked a later start
with **From**, **Whole period** resets it. The dashboard tile shows only the first ten rows and the number without
dates; **Show all** shows the rest. See [User guide 4.9](USER_GUIDE.md#49-reports).

### How do I show the values of a child table in one column per record?

Choose the parent table as the base table (e.g. Initiatives) and leave values and columns empty so that it is a list.
Below the field list, expand the child table under **Lists from child records** (e.g. “List from Initiative OUs (via
“Initiative”)”) and drag the field you want into the columns of the list, e.g. “Initiative OUs › Organisational unit ›
Code”. The cell then shows “FIN, BAU”. If the section is missing, no table of the same app has a relation field pointing
to the base table, or you may not read it. Filtering or grouping by these values is not possible; choose the child
table as the base table for that. See [User guide 4.9](USER_GUIDE.md#49-reports).

## Fields and files

### I cannot change a column to another type.

The change would alter existing data. It is only possible with an empty column or for lossless type changes (see
[Administrator guide, chapter 4](ADMIN_GUIDE.md#4-table-designer)).

### A folder path or an address is rejected.

A field of type *URL* only accepts complete web addresses that start with `https://` or `http://`. For security reasons a
browser does not open paths such as `\\server\projects` or `C:\Projects`. If the folder is in SharePoint or a similar
storage, copy the link there. If there is only the path, store it in a text field and open it in the file explorer. See
[User guide, Appendix A](USER_GUIDE.md#appendix-a--field-types).

### A file cannot be uploaded.

The field only allows certain file kinds and a maximum size and number (Table designer → field → Allowed files,
Maximum size per file). The content is checked: a renamed file with the wrong extension is rejected. If even small allowed
files fail, the server's limit is too low (system administration: `upload_max_filesize` and `post_max_size`).

### A table is missing from the choice for a relation.

Relations exist between tables of the same app; tables of another app only appear if that app has **shared them as an
interface** – then with the app name in brackets, and only the shared fields are offered as display fields
(administrator guide, chapter 15). If the table is missing, ask the administration to share it – or create the new
table in that app.

### I cannot remove a document from a file field.

Documents that SAFT created from a template and stored with the record (e.g. an invoice) are write-protected: only
those who may delete records of the table may remove them. This keeps it traceable which document was sent. Simply
create a corrected document again – it appears as a new version next to it (user guide, section 4.10). If a document
really has to go, ask someone with the delete permission.

## Formulas and filters

### How do I find records in which a field is empty?

Open the filter of the table. For text fields choose **empty only** (or **filled only**) next to the input, for number
and date fields the comparison **is empty** (or **is not empty**); for selection lists, relations and Yes/No choose the entry **"(empty)"** in the list. A chip such as "Invoice
number: empty" appears above the table. You can keep working with the filtered list: export it, or select all and
change them together. Required fields do not have the choice because they are never empty. See
[User guide 4.1](USER_GUIDE.md#41-the-table-view).

### How do I show records with an overdue date?

Create a **report** as a list and add a **calculated column**, e.g. *Overdue* = `days_between([Due]; today())` – the
days from the due date to today. In the same dialog, choose “greater than” and the value 0 under **Filter on this
column**; the list then shows only records whose date has passed, and you can sort by the column. “Due in the next 14
days” is `days_between(today(); [Due])` with the filter “between” 0 and 14. Today is the date in the application's time
zone, new every day. `today()` is not possible in a **computed field**: its value is kept when the record is saved and
would be wrong from the next day. There you calculate durations between two fields, e.g. `days_between(start, end) + 1`.
See [user guide 4.9](USER_GUIDE.md#49-reports) and [Computed fields](ADMIN_GUIDE.md#computed-fields).

For periods from today you need no formula: the filter of a date field offers **“until today”**, **“from today”**,
**“next week”**, **“next N days”** and more. They apply anew on every run; “all lessons of the following week” is
therefore the filter *next week* on the date of the lesson. The filter of the data view has the same comparisons; for a
quick list, *until today* on the due date is often enough there. See [User guide 4.1](USER_GUIDE.md#41-the-table-view).

### How do I calculate the time from the first to the last lesson?

With a **computed field** in the parent table, e.g. in the course: *course length* =
`days_between(min(lessons.date), max(lessons.date)) + 1` with the result *Integer*. `min(lessons.date)` is the date of
the first lesson, `max(…)` that of the last; the `+ 1` counts the first day. A field *first lesson* =
`min(lessons.date)` with the result *Date* shows the date itself. When a lesson changes, SAFT recalculates the course;
without lessons the fields are empty. See [Computed fields](ADMIN_GUIDE.md#computed-fields).

### How do I show the fee of its course type in a course?

With a **computed field** in the course that reads the field of the course type through the relation: *course type fee* =
`kursart.tarif_semester` (before the dot the column name of the relation). Unlike “Copy from” the value follows the
course type: if you change the fee there, SAFT recalculates the courses of this course type, in the background if there
are very many. The field can be filtered and sorted in the data view. Without a course type it is empty. See
[Computed fields](ADMIN_GUIDE.md#computed-fields).

### Can the AI write or explain a formula for me?

Yes, in the **formula editor** (button **Editor** at every formula), if the AI is set up and switched on and you have
the permission **“AI assistant: Formulas”** in the app. Write what you need into the line **“Describe what the formula
should do”** and click **Suggest**. The formula then stands in the editor, with the check and a sentence in words
below. **Explain formula** describes an existing formula. The AI sees only names and descriptions of the fields, no
records; nothing is saved until you click **Apply** and then save the form. If the line is missing, the permission is
missing or the AI is switched off.

## Bulk edit

### How do I change many records at once?

Filter the list, tick the checkboxes (or “Select all N”) and click **“Change …”**. Tick the fields, choose the kind (*set*, *clear*, *calculate*,
*replace*, *formula*) and check the preview; **“Check only”** changes nothing yet. Music school example: filter semester and teacher, select
all courses, set *Teacher* to the new one. Likewise: *calculate* the fee of the courses of a subject “change by %” 5,
rounded to a multiple of 0.05 (with the rounding *round up* always upwards); *replace* “str.” with “strasse” in addresses. See
[User guide 4.11](USER_GUIDE.md#411-changing-several-records-bulk-edit).

### The bulk edit reports “Nothing changed”.

At least one selected record fails the checks – the same as when editing by hand (required field, validation rule, table
rule, plugin). The message names the records with the reason. It is all or nothing: deselect these records or correct
them one by one and start the bulk edit again. If it says “changed by someone else in the meantime”, someone saved
during the bulk edit; it was fully reverted and can simply be repeated. With calculations and formulas there are two more
reasons: **“Division by 0”** (the formula divides by a value of 0 for this record; `if(field = 0, …, …)` avoids it)
and **“The number is too large for the field”** (the result has more digits before the decimal point than the field
allows). The preview already shows both in red. If the message names a conflict with a record you cannot find (e.g. “already teaches on Wednesday 23:00 …”), it lies between two selected records: the check already sees the other selected ones with their new values.

### Some records stayed unchanged in the bulk edit.

That is intended when nothing would change for them: they already had the new value (“already like that”), or when
calculating the previous value was empty, when replacing the search text did not occur, or the formula yielded nothing
(“without a value or match”). Preview and message count both. To fill empty values, filter for “empty” and choose
*set*. If *replace* finds less than expected, check the boxes “Match case” and “Whole word only”: “Str.” as a whole word
does not match in “Bahnhofstr.” because a letter comes before it.

### How do I undo a bulk edit?

Via the link **“Undo”** in the success message or later via **“Recent bulk edits”** above the table. The confirmation
shows beforehand how many records come back and examples with *now → after*. Records where a changed field has a
different value since stay and the message names them. If the button is disabled (“No record would be undone”), all
records were changed again since, often by a later bulk edit: undo that one first. Assigned numbers and sent e-mails
stay. Only those who may view the activity log undo other people's bulk edits. Bulk actions from plugins (e.g. “Generate
lessons”) are not in the list and cannot be undone there. See
[User guide 4.11](USER_GUIDE.md#411-changing-several-records-bulk-edit).

### Which records did a bulk edit change?

Open **“Recent bulk edits”** above the table and click **“Show records”** next to the bulk edit (the link is also in
the “Undo” confirmation). The list then shows exactly those records, with a chip “Bulk edit of …” above the table.
Your saved view is kept: the ✕ on the chip or “Reset view” brings your previous filters back. See
[User guide 4.11](USER_GUIDE.md#411-changing-several-records-bulk-edit).

### How do I set the fee of their course type for many courses?

With a **bulk edit**: select (or filter) the courses, field *Fee*, kind **formula**, e.g. `kursart.tarif_semester` or
`round(kursart.tarif_semester * 1.05, 2)` for 5 % more. The preview shows examples; courses without a course type stay
unchanged. Unlike a computed field this is a one-time change; the fee does not follow the course type afterwards. See
[Bulk edit](USER_GUIDE.md#411-changing-several-records-bulk-edit).

## Export, import and background jobs

### How do I export only some records?

Tick the records at the start of the rows and choose **“Export selection”** (Excel or CSV) in the bar above the table.
The file contains only the selected records, in the order of the list and with the visible columns. To select across
all pages, use the checkbox in the table header and **“Select all N”**; you can untick single ones afterwards.
“Export” at the top, by contrast, exports all matches of the filter. See
[User guide 4.7](USER_GUIDE.md#47-exporting-data).

### Instead of the file, a page “Job” with a progress bar appears.

Export, import, “Create documents” for many records and snapshots run as a **job** in steps. Small amounts are done
before you notice, and the file comes as usual. If it takes longer, SAFT shows the job's page: leaving it open is
fastest; but you may also close it – the job continues in the background, the bell reports the end, and the file is
ready for download for 24 hours under **My jobs** (user menu).

### Importing a large file takes long.

Every record is created as if entered by hand – with defaults, computed fields, sums in parent records and the rules of
the plugins. That costs a few milliseconds per record; with tens of thousands of rows this adds up to minutes. The
progress shows **checking** first, then **importing**. You may leave the page; on errors or cancel nothing is created,
or everything created is removed again.

## Documents and sending

### A document could not be sent by email.

- **No switch “Send by email”:** the template provides no email, or your role lacks the permission *Documents: send*.
- **“To” is empty or “no valid email address”:** the record or the related customer has no address – or you may not
  read the related table. Enter the address by hand.
- **“The mail server rejects the sender address …”** or another message from the server: this is a setting of the
  administration (global settings, Email tab). The document was created anyway and – if provided – stored.

### The QR bill is missing or the banking app cannot read it.

- **“The QR bill is invalid” or “The letterhead lacks for the QR bill”:** creditor details (postcode, town, IBAN) are
  missing in the letterhead or the IBAN is wrong – the administration corrects the letterhead (Administrator guide,
  chapter 16, “QR bill”).
- **“The amount of the QR bill is not a number”:** the record has no amount or it is not a number.
- **The banking app does not recognise the code:** show the PDF at original size on screen or print it (not scaled down,
  “fit to page” off). The code must be 46 × 46 mm.

### The Word file looks different from the PDF.

The Word version is meant for editing, not as a replacement for the PDF: a letterhead as PDF background, an SVG logo and
the QR bill are only in the PDF; Word instead shows the logo (PNG/JPEG) and sender as text in the header and uses the
Arial font. For sending and storing, SAFT always uses the PDF.

## Number sequences

### How do invoices get a consecutive number?

With a field of type **Number sequence**, e.g. with the pattern `R-{YYYY}-{0000}` and a yearly restart. SAFT assigns
the number on create, never twice and not again after deletion; afterwards it cannot be changed. That is why the form
only shows "assigned when saving". Set it up in the table designer, see
[Administrator guide, Number sequences](ADMIN_GUIDE.md#number-sequences).

### How do I take over existing invoice numbers into a number sequence?

Change the existing field (text, integer or choice) to the type **Number sequence** in the table designer. Beforehand,
SAFT shows how many values match the pattern and where the numbers continue; values that do not match stay unchanged.
Empty values can be filled right away or later with **Number now**, and with **Set counter** e.g. the next year starts
at 1000. See [Administrator guide, Converting existing fields](ADMIN_GUIDE.md#converting-existing-fields).

### How does an invoice get its number only when it is sent?

Enter a condition under **Assign when** for the number sequence, e.g. `status <> 'draft'`. The number then stays empty
for drafts and is assigned on the first save on which the condition is true; after that it is fixed. Discarded drafts
therefore leave no gaps. See
[Administrator guide, Assigning only when a condition holds](ADMIN_GUIDE.md#assigning-only-when-a-condition-holds).

### How do invoices and credit notes get numbers of their own?

Under **Group** in the number sequence, choose the select field with the document type and put `{GROUP}` into the
pattern, e.g. `{GROUP}-{YYYY}-{000}`. Enter a code for each choice, e.g. `R` for invoice and `G` for credit note; each
document type then counts on its own (`R-2026-001`, `G-2026-001`). See
[Administrator guide, A counter per group](ADMIN_GUIDE.md#a-counter-per-group).

## Runs

### Why can't I start the run?

- **“Already running”:** A run has at most one open instance; while it is open, “Start” is blocked. The tooltip of
  “Start” says who started it, when, and in which state it is; whoever may see the instance opens it via the badge in
  the column “Last instance” and confirms or cancels it. A waiting or paused instance expires after its waiting time
  (default 24 hours, the tooltip gives the date); after that the run can be started again.
- **“The run … is not active”:** It is not approved yet, switched off, or its approval no longer holds (e.g. because a
  field was deleted). The app's administration checks it and approves it again.
- **No “Start” button, or the run is missing from the list:** You lack the permission “Start run: <name>”.

See [user guide 4.12](USER_GUIDE.md#412-starting-runs) and [administrator guide, chapter 17](ADMIN_GUIDE.md#17-runs-automation).

### A hit in the preview of a run cannot be deselected.

You can deselect only hits you may see. If the run also hits records outside your row permissions, only their number
is shown below the preview; they are processed with the rights of the run. If such a record should not be processed,
cancel the run and ask someone who can see it to start it.

### A run does not hit a record I expected.

The selection usually excludes records already processed – the dunning run of the music school, for instance, skips
invoices reminded in the last 30 days or already at reminder level 3. What a run selects is shown under “What this run
does” in the start dialog, the exact condition in the run's summary. Hits are frozen at the start: a record changed
afterwards is included only at the next start; if a hit was changed between preview and processing, the run does not
process it and the protocol says “The record was changed since the preview.”

### My run shows “Paused: approval invalid”.

The approval of the run no longer holds: the person who approved it lacks a permission, their account is deactivated,
or the run no longer fits the data model. SAFT has therefore switched the run off and paused the open instance; you
can cancel it at any time. The managers of the app have been notified. Once they approve the run again, resume the
instance or confirm the preview. See [Administrator guide, Versions and approval](ADMIN_GUIDE.md#versions-and-approval).

### How do I undo a run?

On the page of the finished run, **“Undo”** reverses what it wrote: created records go to the recycle bin, changed ones
get their old values, deleted ones come back. What someone has changed since stays and is reported; sent notifications
and assigned numbers stay. If it is still running, cancel it first. See [User guide 4.12](USER_GUIDE.md#412-starting-runs).

### Where do I find the documents of a run, e.g. the invoices?

If the run files them in the record, they are there under “Documents” (for the music school's invoice run in the
invoice). The collection file with all documents is downloaded with **“Download … (N documents)”** on the run's page.
If the link is missing, you cannot see all hits of the run or did not start it – then whoever manages the app's runs
downloads it – or the file has already been cleaned up (after 30 days); the documents in the record stay. See
[user guide 4.12](USER_GUIDE.md#412-starting-runs).

### My personal run no longer starts by schedule.

- It is **switched off** (you got a notification saying who did it): set “Active” again under “Edit” and activate the
  schedule again in the **“Schedule”** dialog.
- You lack the permission **“Processes: own automations”** or your account was deactivated or deleted: the task is
  skipped with this reason. Once your account is active again, the run starts at the next scheduled time.
- An instance is still **open**, e.g. it is waiting for you to confirm the preview: confirm or cancel it.

See [User guide 4.13](USER_GUIDE.md#413-personal-runs).

### My account was deleted and has been restored. Are my personal rules and runs still there?

Yes. While your account was deleted or deactivated they were paused; now they apply again, including the schedules. A
run that would have been working during that time is “Paused”: open it and choose **“Resume”**. If it has expired in the
meantime, start it again. Personal rules and runs are only lost when the administration deletes an account
**permanently**; copies for everyone remain even then. See [User guide 4.13](USER_GUIDE.md#413-personal-runs).

### Why does a run started by schedule wait instead of running through?

If a run has a preview, it waits for a confirmation even when started by schedule; the notification “Run … is waiting
for the preview to be confirmed” leads to its page. To run through without confirmation, its JSON says
`"schedule": { "preview": "skip" }`. See [Administrator guide, chapter 17](ADMIN_GUIDE.md#17-runs-automation).

### The assistant proposed a run. What has already been changed?

Nothing. A proposal only changes something once you approve it on its page with **“Approve and run”**; the trial run
shown there saves nothing. You open it with **“Review and approve”** on the card in the chat or under **Automation ›
Runs** in the tab **“One-time”**. If you do not approve it, it expires after 24 hours; **“Discard”** ends it
right away. See [User guide 4.14](USER_GUIDE.md#414-assistant-runs).

### An assistant run has no “Undo”.

- The run is a **later step of a sequence**: only the whole sequence is undone, on the first run. The page shows
  **“To the first run of the sequence”** for this.
- The run is **still running** or paused: cancel it first.
- You are **not the person** to whom the assistant proposed the run: only that person undoes it.

See [User guide 4.14](USER_GUIDE.md#414-assistant-runs).

### The assistant says it has reached the limit for this question.

For each question the assistant may only take a certain number of working steps. What was produced up to then, e.g. a
card with a proposal, is shown below the message. Continue asking in the same conversation, e.g. “Go on” or with a
narrower question; the assistant knows the conversation so far.

### The record I am looking for is missing on the assistant's selection card.

- The card only shows records that **you may see**, and at most 20. If it says “There are more than 20 records”
  below, describe more precisely to the assistant which one you mean, e.g. by its name.
- **“Not chosen”** is shown on a card on which you can no longer choose because the conversation has moved on. Ask
  the assistant to show the selection again.

See [User guide 4.14](USER_GUIDE.md#414-assistant-runs).

### Can the assistant propose a run for exactly one record?

- Yes. Say for example “Cancel this invoice”. The assistant shows a **selection card**; the run then hits exactly the
  record you choose there and no other.
- Nobody types a key or a number into the condition: it reads `id = param(invoice)`, and SAFT fills in your choice. On
  approval SAFT checks whether you may still see the record.
- If you save the run for yourself, it asks at every start which record it should work on.
- What is stored on the chosen record, the run takes from there: for “the invoice to the contact person of pupil
  Meier” you choose the pupil, and the run follows `param(schueler).rechnung_an`. You do not choose the contact person
  a second time.

See [User guide 4.14](USER_GUIDE.md#414-assistant-runs).

### “Save for me” is missing on an assistant run.

- You lack the permission **“Processes: own automations”** in the app; ask the administration.
- The run was **not proposed to you**: only the person it applies to can save it.
- The proposal has been **replaced**: save the newer one from the same conversation.
- A **view as role** is active: end it first.

See [User guide 4.15](USER_GUIDE.md#415-saving-runs-and-requesting-them-for-everyone).

### Can I run a run or process once without saving it?

Yes, with **“Run once”** in the editor. SAFT first makes a trial run; nothing changes until you approve. Nothing is saved
in the editor.

- **The button is missing:** you lack the permission **“Processes: own automations”** in the app, or no app is chosen yet
  when creating.
- **The dialog does not offer “Start trial run”:** it marks the line that prevents it, with reason and remedy. Often a
  message goes to a role; in a one-time execution notifications and tasks go only to you.

See [User guide 4.13](USER_GUIDE.md#413-personal-runs).

### A one-time execution is gone.

SAFT cleans up one-time runs and processes: executed ones one year after they end, never approved ones after 30 days. The
administration can change both periods. The changed data and its history stay; only the execution can no longer be undone.
A card in the chat then shows “This execution no longer exists.” Save what you need longer beforehand with **“Save for
me”**. See [User guide 4.13](USER_GUIDE.md#413-personal-runs).

### What happens to my request “for everyone”?

Whoever manages the runs of the app gets a notification and reviews your run. If the request is accepted, a copy is
created as a run for everyone, first as an inactive draft; it is only available to everyone once the managers have
checked and approved it. If it is declined, the reason is in the notification and in the section **“Origin
and request”**. Your personal run stays unchanged in every case. As long as nobody has decided, you withdraw the
request with **“Withdraw request”**. The managers may have an AI assistant explain your run to them: the requested
version and your note then go to the AI provider, but not who made the request and no records; a person always
decides. See [User guide 4.15](USER_GUIDE.md#415-saving-runs-and-requesting-them-for-everyone).

### How do I start a saved assistant run with other values?

When saving, switch on the values you want to change in the section **“Fixed values as parameters”**, for example
the status, the amount or the due date. The start dialog then asks for them at every start, prefilled with the
**Default**; a schedule uses the default. SAFT makes a fixed date relative, so the date of back then becomes e.g.
`add_days(today(), -30)`. If you already saved the run without parameters, save the assistant run again or adjust the
JSON of the personal run. See [User guide 4.15](USER_GUIDE.md#415-saving-runs-and-requesting-them-for-everyone).

### Nothing can be changed in the “Steps” form of a run.

Then the run does not have the fixed shape of selection, preview and “Per hit”; a note at the top of the form says so.
The run is not faulty because of that: it can be edited in the “Definition (JSON)” section or with the assistant, and
summary and check result show it as usual. If the form cannot show just a single step, such as “create per child
record”, only this step is locked: it is called “JSON only”, can be moved and deleted, and you keep editing everything
else in the form. The same applies to rules and processes (see
[Administrator guide, chapter 17](ADMIN_GUIDE.md#steps-form)).

### The “Assistant” button is missing on the page of a run.

SAFT shows the button on “Create run”, “New personal run” and “Edit run” when AI is configured and switched on and you
have the permission **“AI assistant: Automation”** in the app, plus the permission of the page (“Processes: manage” or
“Processes: own automations”). When creating, the chosen app counts. You cannot change a personal run of another
person, so the button is missing there as well (see
[user guide 4.16](USER_GUIDE.md#416-building-and-changing-runs-with-the-assistant)).

### The assistant changed the run, but nothing is saved.

That is intended: the assistant only writes a draft. **“Apply”** puts it into the editor; it is saved only with
**“Create”** or **“Save”**. A run for everyone then needs approval of the new version; until then the version approved
before starts. **“Undo”** brings back the state before applying.

## Rules

### When saving, a message with "(rule …)" appears. What happened?

A **rule** of the app refused saving; the name in brackets says which one. Nothing was saved, your entries are still
in the form. Change what the message names and save again (see
[User guide 4.17](USER_GUIDE.md#417-rules-when-saving)). If you think the rule is wrong, contact the administration of
the app.

### After saving, a field has a value I did not enter.

Probably a rule set it, such as an empty date to today. The administration of the app sees which rules a table has
under **Automation › Rules**. Defaults and "Copy from" also set values when saving.

### I changed a rule, but it works as before.

The **approved** version always applies. After saving a change, approve the new version with **"Approve version N"**
(see [Administrator guide, chapter 18](ADMIN_GUIDE.md#18-rules-automation)). If a rule no longer works at all, it may
have been switched off: if the approval becomes invalid – for example because the approving person was deactivated –
SAFT switches the rule off and notifies the administration.

### The history says "(by rule …)". Who changed this?

A **rule after saving** changed the record when someone saved another record; the person shown is whoever saved. The
rule's name says which one. If the save belonged to a run or a bulk change, "Undo" there also reverts this change (see
[Administrator guide, chapter 18](ADMIN_GUIDE.md#undo-and-history)).

### When saving, it says the chain of rules is deeper than 5 levels.

Rules trigger further rules through their follow-up changes. After 5 levels SAFT stops and saves nothing, so that rules
do not trigger each other endlessly. This points to rules that set each other off in a circle; the administration of
the app checks them with the **trial run** in the rule's editor.

### A required field has no asterisk but the hint “Set by the rule … on saving”.

A rule fills the field itself on creation, so the form does not ask for it. If the rule's condition is not met, the
field stays empty and SAFT reports ““…” is required; the rule “…” did not set a value”. Then fill it in yourself and
save again.

### Where can I see when a rule took effect?

On the rule's page under **"Recent runs"**, visible to everyone who may edit the rule. By default only rejections and
errors are listed; with **"Detailed log"** also every run and every condition that was not met. The system task
"Prune rule log" deletes entries older than 30 days (see [Administrator guide, chapter 18](ADMIN_GUIDE.md#recent-runs)).

### Can the assistant build a rule for me?

Yes. On **"Create"** and **"Edit"** of a rule the **"Assistant"** button opens a window when AI is set up and switched
on and you have **"AI assistant: Automation"** and **"Processes: manage"** in the app. Describe the rule in your own
words; **"Apply"** puts it into the form, saving is done with "Create" or "Save", and it takes effect only after
approval. On request the assistant explains a rule without changing it. If part of your request needs a different
condition, it builds only one rule and describes the second, which you create with "Create" (see [Administrator
guide, chapter 18](ADMIN_GUIDE.md#assistant-for-rules)).

### My personal rule reports nothing. Why?

A personal rule only reports changes by **other** people; what you save yourself it does not report. Nor does it
report records you may not see. If the list of rules says "paused", you lack the permission *Processes: own
automations* or access to the table. And it only takes effect when saving: a condition such as
`soll_termin <= add_days(today(), 7)` does not report by itself when the date draws near. For that use a personal run
with a schedule (see [User guide, 4.19](USER_GUIDE.md#419-personal-rules)).

### How do I send a message to specific people?

In a rule for everyone, a run or a process, choose one or more people (at most 20) under **"Specific people"** in
*Message to …*, *Email to …*, *Task for …* or *Task for people*, also together with a role or a person from a field. The
choice offers active members of the app who can see the table. If a chosen person later becomes inactive or leaves the
app, they receive nothing; the rule keeps running, and the **check result** names them in a note. For a task, one of
the chosen people completes it. The assistant does not choose people; you do that in the form. People do not travel in
the app package (see [Administrator guide, chapter 18](ADMIN_GUIDE.md#when--and--then-form)).

**Someone does not receive the message?** SAFT only sends it to people who may see the record, by table permission and
row access; this also applies to roles and person fields. The log of a run gives the number of people left out; for a
rule the trial run shows it.

### Someone is leaving. Where is this person named as a recipient?

Open the person under *Users* and there the tab **"Used in"**. It lists the rules, runs and processes that name them
under "Specific people" and says whether they are the only recipient there. Enter someone else there first and approve
the new version. SAFT also points this out when you deactivate, delete or remove the person from a role, but blocks
nothing. If nobody is left, records can still be saved: messages and emails are dropped, tasks are completed by those who
manage the processes, and the bell tells them. If only a number is shown instead of a name, ask those who manage the processes of that app (see
[Administrator guide, chapter 1](ADMIN_GUIDE.md#1-users)).

### Where is the switch "Detailed log"?

On the page of a rule, for everyone at the top of the section **"Rule"**, next to the switch "Active". Personal rules do
not have it; for them only errors appear under "Recent runs", the messages themselves in the bell.

### A rule's button reports an error, and nothing is saved.

A click applies to all selected records completely or not at all. If the rule fails for one record (for instance
because a value is already taken), SAFT undoes everything. The message names the rule; deselect the record or contact
the administration of the app (see [Administrator guide, chapter 18](ADMIN_GUIDE.md#button-in-the-data-row)).

## Processes

### What is the difference between a run and a process?

A **run** processes many records at once, with a preview and a confirmation. A **process** concerns one case, usually
one record, and can **wait**: it rests until a point in time and then continues by itself, for example "Rechnung
nachfassen" (follow up an invoice). A process may run several times at once and has no preview (see
[User guide 4.20](USER_GUIDE.md#420-starting-processes)).

### A run or process is missing from the automation overview.

**Automation › Overview** shows the runs and processes of the app chosen at the top; switch the app if needed. A tile
only appears if you may start the run or process and it is active and approved. Those who manage runs and processes
also see inactive and not yet approved ones on the page, dimmed with "Edit"; the dashboard card shows only what can be
started. A group without tiles is left out (see [User guide 4.24](USER_GUIDE.md#424-the-automation-page)).

### What is the difference between "Needs attention" and Monitoring?

The **"Needs attention"** tab on the **Automation › Overview** page is the starting point: it shows only what needs
attention (failures of the last 7 days, held instances, invalid approvals, open requests, rules with errors), at most
five entries each. **Automation › Monitoring** is the complete list of all instances, where you search, filter, pause,
resume and cancel. "Show all" in the tab leads to the matching filtered Monitoring list.

### Why may a role start a run although it lacks the permission for it?

Start permissions add up: besides the permission per run or process there is the permission **"Start group: <name>"**
for a whole group, and *Processes: manage* allows everything anyway. Which role may start in which way is shown by the
button **"Who may do what"** on **Automation › Overview** (see [Administrator guide, "Start permissions and "Who may do
what""](ADMIN_GUIDE.md#start-permissions-and-who-may-do-what)). A group permission cannot be withdrawn for a single run;
take the run out of the group instead.

### Can the assistant build a process for me?

Yes. On **"Create process"** and **"Edit process"** the **"Assistant"** button opens a window when AI is set up and
switched on and you have **"AI assistant: Automation"** and **"Processes: manage"** in the app; from the list of
processes **"Create"** leads there. Describe what starts the process, what it waits
for, who decides and what happens then. **"Apply"** puts it into the form, saving is done with "Create" or "Save", and
it only runs after approval. On request the assistant explains a process without changing it. It does not set up a
schedule; you create that after approval (see [Administrator guide, chapter 19](ADMIN_GUIDE.md#assistant-for-processes)).

### My process says "Waiting". Do I have to do anything?

No. The page of the instance names the time ("Waiting until …"); after that the process continues by itself within a
few minutes. You can close the page. Only the administration of the app can shorten the waiting time, with **"Continue
now"**.

### The waiting time is over, but the process does not continue.

Processes are continued every 5 minutes by the task "Continue processes"; without cron set up, only when someone opens
the list of processes or the instance. If the instance says **"Waiting (approval invalid)"**, the administration has
to approve the process again; after that it continues by itself (see
[Administrator guide, chapter 19](ADMIN_GUIDE.md#19-processes-automation)).

### The history of a record shows a change without a person. Who was that?

A process after a wait point. It then no longer acts in the name of the person who started it, but with the rights
approved for it. The administration of the app finds the instance under **Automation › Processes**.

### A process has started although nobody started it. How come?

Some processes run **for a record** and start by themselves: on save, when their condition applies (for example
"Zahlung überwachen" as soon as an invoice is sent), or from a rule. On the instance page, "Details" shows which record
it runs for and whether saving or a rule started it. The same process runs only once per record.

### My process shows "Waiting for record". When does it continue?

As soon as the record named meets the condition of the process, for example when nothing is open any more on an
invoice. This happens right when the change is saved, even if only a calculated value changes. If the page names a
deadline ("until … at the latest"), the process continues then at the latest and does what is intended for that case.
If the record is deleted, the instance ends as cancelled.

### Where do I see what I have to do in a process?

Under **My tasks** in the menu, right after the dashboard, and in the widget of the same name. The bell also announces
a new task. There you approve, reject, fill in or set "Done" (see [User guide 4.21](USER_GUIDE.md#421-my-tasks)).

### My process shows "Waiting for task". Who has to do something?

The person or role the task is assigned to; the instance page names them and leads there with **"Open task"**. As soon
as someone completes the task, the process continues immediately. If it has been left lying, the management of the app
can complete it themselves; "Continue now" does not exist at a task.

### A task should be with me, but I do not see it.

You see a task only as an active member of the app and, if it belongs to a record, only if you may see that record. A
task that is already done appears under "Done" only for the person who completed it. Otherwise ask the management of
the app about your roles.

### My process shows "Waiting for subprocess". What does that mean?

The process has started another process and waits until it ends; the instance page leads there with **"Open
subprocess"**. When the subprocess ends, the process continues at once. "Continue now" does not exist here; if you
cancel the process, the subprocess is cancelled too.

### A process did not start a subprocess for a record. Why?

Because the same process already runs for this record: a process runs only once per record. The log of the instance
notes it with "Not started: the process already runs for this record." You find the running instance in the list of
instances of the called process.

### My process has failed. Do I have to start it again?

Usually not. If a step failed because of an error, the instance page shows **"Retry step"**: fix the cause, then the
failed section runs again from the last wait point. Nothing from the first attempt was saved, so nothing is created
twice. If the button is missing, the process ended itself (message, deadline or maximum number of repetitions), or
you did not start it yourself; then the administration helps. If a subprocess failed, retry the step at the calling
process.

### How do I have a record approved by a particular person?

With a process for a record that is started by hand: trigger "For a record" with the toggle **"Start by hand on the
record"**, a parameter of type **"Person"** and a task "Approve or reject" to this parameter. In the data list, open
**"Workflows"** in the row, choose **"Start workflow"** and then the person. See
[Administrator guide, Starting by hand at the record](ADMIN_GUIDE.md#starting-by-hand-at-the-record).

### Why is a person missing from the "Person" choice?

Only active people with access to the app who may read the record are offered, also according to their row access.
With several marked records they must be able to read all of them. If they lack read access to the table or do not see
the record because of a restriction, the task would not appear for them; that is why they are not offered.

### Where do I see which workflows are running on a record?

Via the icon **"Workflows"** in the row or the button at the bottom of the details: running ones with status and
assignees, below them the last ten finished ones with their result. A workflow you started is withdrawn there with
**"Withdraw"**. See [User guide 4.23](USER_GUIDE.md#423-workflows-at-the-record).

### Are there ready-made workflows I only need to enable?

Yes, four patterns: **Request approval**, **Request information**, **Remind me** and **Acknowledge**. **"Enable
pattern"** is at the top of *Automation › Processes* and in the table designer when editing a table. You choose the
pattern, who is responsible (a person at start or a role), the deadline and the roles that may start it; SAFT creates
a copy as a process and approves it right away. See
[Administrator guide, Supplied patterns](ADMIN_GUIDE.md#supplied-patterns).

### Why does the log of a process say "No steps yet"?

A step appears in the log only once it is done. While the process waits for its first task or for a point in time,
none is recorded yet; the page shows the status at the top ("Waiting for task" with "Open task").

### Can I undo a process?

Yes, once it has ended (finished, failed or cancelled) and you started it or you manage or monitor the processes of
the app. **"Undo"** is at the topmost instance and takes back all subprocesses as well; as long as one of them is
still running or waiting, it is not possible. Notifications, documents, assigned numbers and tasks stay.

### A field cannot be deleted because "open instances" use it.

A run or process that is still running or waiting needs the field in the version it started with, even if the
current version no longer uses it. The message names it. Wait for the instances to end or cancel them
(**Automation › Monitoring**), then delete the field.

If the message reads "… version N of "…" uses it", the current version of a rule, run or process needs the field, even
if the definition has already lost its approval. Change the definition so that it no longer names the field and
approve it, or deactivate it. The **Used in** tab of the table shows which definitions name a field.

### What happens to rules, runs and processes when I rename a field?

SAFT writes the new name into their definitions, including drafts and versions of open instances. The approval stays
valid, waiting instances continue, and no new version is created. Fields of the same name in other tables stay
untouched. See [Administrator guide, Used in](ADMIN_GUIDE.md#used-in).

### How do I send an email to the invoice recipient with a run?

In the "Steps" form, add the step **"Email to …"** under "Per hit". Invoice recipients usually have no login in SAFT;
"Person from field" therefore stays empty, it only offers fields of type person. Enter the address under
**"Address"** as a placeholder, also through a link, e.g. `{{kontaktperson.email}}`; **"Address from field"**
suggests suitable fields. Whoever approves the run needs the permission "Emails: send". Emails go out after each hit
is saved, not in a trial run, and an email cannot be undone. See
[Administrator guide, chapter 19](ADMIN_GUIDE.md#emails-and-sensitive-steps).

### The check warns that nobody approves before an email. Do I have to change something?

No, it is a warning. An email goes outside and cannot be undone. In a process that waits or starts by itself, nobody
looks at it before it goes out. If you want that, put a step for people "Approve" before it. For a run, the preview
is the check; the warning appears when a run sends without a preview or on a schedule without confirmation.

### How do I send a report by email every week?

With a run without a selection. In the form “Steps”, switch off **“Select records and process each hit”** under
“Selection”. Under **“First”** add the step **“Run report”**: the report, the format (Excel or CSV) and under “As
variable” a name, e.g. `attendance`. Below it follows **“Email to …”**; under **“Attachments”** choose `attendance`. You
set the schedule (e.g. every Monday) as for any run. A run for everyone only takes shared reports of the app. See
[Administrator guide, chapter 19](ADMIN_GUIDE.md#files-and-reports).

### How do I refer to the report in the email?

By the name you give under **“As variable”** in “Run report”, e.g. `attendance`. In the text of the email you write it
with `@` in double curly braces: `{{@attendance.count}}` inserts the number of rows, `{{@attendance.file}}` the file
name. Under “Attachments” you pick the name from the list. The values of single rows, such as name and attendance rate
per pupil, are not variables; they are in the attached file. To send an email only when the report finds something,
put it in a **Condition** `@attendance.count > 0`.

### How does a run export data regularly and send the file?

In the form “Steps” under **“First”** with the step **“Export data”**: table, format, optionally a condition, **“Wait
for it to end”** switched on and under “As variable” a name, e.g. `export`. Below it follows **“Email to …”** with
`export` under **“Attachments”**; set the schedule as for any run. The table needs **“Allow export”** in its master
data. See [Administrator guide, chapter 19](ADMIN_GUIDE.md#exports-imports-and-jobs).

### Where does a run take the file for an import from?

From the file field of a record of the app. A table of its own works well, e.g. “Import files”, with a file field and
one record per purpose (“Supplier list”). Upload the file there and start the run with this record as a parameter, or
name it fixed in the step **“Import data”**. The table's validation rules run; on undo the imported records go to the
recycle bin. A directory or SFTP as a source does not exist yet.

### How does a run create a report and put it into the menu?

In the “Steps” form under **“First”**: **“Create report”** with the template under “As a copy of”, a name such as
`Revenue {{param(quarter)}}` and under “As variable” e.g. `new`. Below it **“Create menu entry”** with the label
`{{@new.title}}` and the target `@new`; without a group the entry goes under “Reports”. A run for everyone needs
approval for this; the report is shared and belongs to the approving person. On undo, both are deleted again as long as
they are unchanged. A run does not delete a report that a menu entry or another active run still points to. See
[Administrator guide, chapter 19](ADMIN_GUIDE.md#reports-and-menu-entries).

### Can the assistant remind me of something later?

Yes. In **Assistant · Data** ask, e.g., “Remind me of this invoice in two weeks and then ask me whether to send a
reminder”. The assistant proposes a **process** that waits, then asks you and only changes something after your yes.
Nothing changes until you approve it; when approving you choose **“Run until”**, at most 30 days. See
[User guide 4.22](USER_GUIDE.md#422-processes-with-the-assistant).

### My process of the assistant shows “Paused: run time or permission”.

SAFT held it because the **run time** is over, your account is deactivated or you lack the permission *AI assistant:
work with data* in the app; the page names the reason. With **“Continue”** you choose a new end (at most 30 days from
today) and it carries on. If a permission is missing, ask the administration first. Cancelling is always possible. See
[User guide 4.22](USER_GUIDE.md#422-processes-with-the-assistant).

### Can the assistant send me a report or a reminder by email?

Yes. Ask in **Assistant · Data**, e.g. “Send me the report of the open invoices as a file”. In the trial run the proposal
shows to how many addresses emails would go and which files would be made; nothing is sent. At the approval **“Send at
most this many emails”** is set to **0**: set the number to at least 1, otherwise nothing goes out. Emails go only to
you or to addresses from fields of the records, attachments only to you. See
[User guide 4.22](USER_GUIDE.md#422-processes-with-the-assistant).

### Why does a process of the assistant ask me again before deleting?

Days can pass between the approval and the deletion. A process of the assistant must therefore ask you again before
every sensitive step after a wait (deleting, changing all records a condition matches); without this question SAFT
does not accept the proposal. The question then appears in **My tasks**. Tasks and notifications to you do not count
as sensitive.

## Backup and restore

### When saving, SAFT says the app is being backed up.

While an app is being backed up it is read-only for everyone – a few seconds for small apps, a few minutes for large
ones. Your entries stay in the form: wait a moment and save again. Reading, reports and export continue during the
backup, other apps are not affected. The scheduled backup usually runs at night. See [Administrator guide, chapter 15](ADMIN_GUIDE.md#15-apps-business-applications).

### How do I get back an earlier state of the data after a mistake?

By default SAFT backs up the data of each app separately every night, and also before every update and removal of an
app. The list is available at the app under **Backups** (permission *Apps: back up*). You undo single changes in the
record's history, a bulk edit under “Recent bulk edits”. The super admin resets a whole app to a
backup under **Backups → Restore …**: the preview first shows what changes and whose work since the backup is lost;
other apps stay untouched, and the current state is backed up first. See [Administrator guide, chapter 15](ADMIN_GUIDE.md#15-apps-business-applications).

### An app is locked because it is being restored.

While the super admin restores the data of an app from a backup, the app is locked for everyone: its tables show
“Restore running”, its menu entries are missing, reports and tiles on its data state the reason. This usually takes a
few minutes; afterwards everything is back, at the state of the backup. Enter again what you recorded since the
backup – the restore preview tells the administrators who is affected. Other apps keep working normally. See
[Administrator guide, chapter 15](ADMIN_GUIDE.md#15-apps-business-applications).

## Row-level access: records of a person

### How do I assign records to a person?

Create a field of type **User** in the table designer, e.g. *Responsible*. In the form you choose the person from
the active users with a role in the app; with "Prefill with the creating user" the person creating the record is
filled in automatically. In the list you find your own records with the filter **"(me)"**. Unlike *Created by* the
field can be changed, e.g. when an order is handed over. A report with the filter **"is me"** on the field shows
everyone their own records; when importing, give the person's e-mail or name. See
[Administrator guide, chapter 4](ADMIN_GUIDE.md#4-table-designer).

### I do not see all records.

If **“Restricted view (role …)”** appears above the table, your role may only see certain records – for example your
own courses or the customers of your region. List, detail tables, export, reports and documents show the same
selection, and relations only offer visible records. The condition is set by the administration in the role; there
they can check with the *test count* how many records you see. If you need a missing record, contact your
administration. See [Administrator guide, chapter 2](ADMIN_GUIDE.md#2-roles-and-permissions).

### When saving, it says “After this change you would no longer be allowed to edit the record”.

Your role may only edit certain records (see above), and after your change the record would no longer belong to them
– e.g. because you give a customer another region. Nothing was saved. Handovers to others are done by the
administration or a role without restriction. The same check applies when creating (“You may not create this record
like this”), importing (the message names the row, nothing is imported), bulk editing and undoing. “The linked record
is not visible to you” means: the chosen link points to a record your role does not see. See
[Administrator guide, chapter 2](ADMIN_GUIDE.md#2-roles-and-permissions).

### Why is “Edit” or “Delete” missing on some records?

Your role may only change or delete certain records, even if it may see more – e.g. see all courses but only change
individual lessons. **Edit**, **Delete** and **Restore** then only appear on the records you may change, in the list,
in the details and in detail tables; you can view all visible ones. The condition is set by the administration in the
role (“Change and delete only if …”). See [Administrator guide, chapter 2](ADMIN_GUIDE.md#2-roles-and-permissions).

### How does each person see only the customers of their region?

Maintain the region as an ordinary field of the app with the person, e.g. in a table *Employees* with a field of type
**User**. In the role, under row access for *Customers*, write `region = me('employees').region`: `me()` is the
record in *Employees* whose user field points to the signed-in person. Whoever has no such record sees no customers
through this condition. Write exceptions for management with `has_role('Management') or …`. In the editor, both
appear under “Own record” and “Roles of the app”. See [Administrator guide, chapter 2](ADMIN_GUIDE.md#2-roles-and-permissions).

## Roles and administration of an app

### What are the new profiles like admin-system?

Since version 0.15, system permissions – such as “Users: edit”, settings or database connections – take effect only
through a profile (a role without an app). If a role of an app contained such permissions, the update moved them into
a new profile ending in *-system* (e.g. *admin-system*) and gave it to the same people and SSO groups. Nothing changes
for the people. Profiles are under *Users and access › Profiles*; there you can rename the profile or merge it with
another profile. See [Administrator guide, chapter 2](ADMIN_GUIDE.md#2-roles-and-permissions).

### In administration I only see the entries of one app.

Your administration permissions (e.g. table designer, menus, scheduled tasks) come from a role of an app and apply
only there: tables, menus, links, tasks and work of other apps are missing, and the app selection shows only your
apps. Whoever should administer all apps needs the permissions through a profile (role without an app). See [Administrator guide, chapter 2](ADMIN_GUIDE.md#2-roles-and-permissions).

### Why are user permissions missing in a role of my app?

Users, settings, database connections, plugins and logs are system permissions. They take effect only through a
profile (a role without an app) and are therefore not listed under “Permissions” for a role with an app. If a profile
has such permissions and you convert it into a role of an app, they are removed (the dialog names them). Whoever manages the roles of an
app grants only permissions of that app. See [Administrator guide, chapter 2](ADMIN_GUIDE.md#2-roles-and-permissions).

### How do I give people a role of my app?

Open the role under *Roles* and choose “Add person” in the **Members** tab; the search covers all active people by name
or e-mail. You need the permission “Roles: assign” in this app (plus “Roles: view”). Only central administration can
create accounts. **People of the app** above the role list shows who has which role. See
[Administrator guide, chapter 2](ADMIN_GUIDE.md#2-roles-and-permissions).

### Where do I find the permission to start a run in a role?

The **Permissions** tab has two groups: **General permissions**, which exist in every app, and **Permissions of this
app** with "Start run", "Run rule" and "Start process" per definition and the permissions of the app's plugins. Each
group has its own search field.
