<h1><picture><source media="(prefers-color-scheme: dark)" srcset="docs/images/logo-dark.png"><img src="docs/images/logo.png" alt="CorkWall" width="400"></picture></h1>

**Noticeboard for Joomla**

<a href="docs/screenshots/README.md"><img src="docs/screenshots/cork-board.webp" alt="A cork board in a wooden frame with eight colored notes, two of them polaroids with a picture" width="800"></a>

[Download CorkWall](https://github.com/koelmanlabs/corkwall/releases/latest) · [Screenshots](docs/screenshots/README.md) · [Start](#start) · [Questions and bugs](https://github.com/koelmanlabs/corkwall/issues)

A free message board for Joomla, for short notes. Each board uses one of three templates:

- **Message board** (default): calm cards in columns, newest first.
- **Cork board**: colored notes on pins that people can move around.
- **Own style**: like the cork board, but you choose the colors, pattern, frame and font.

All have pages, search and topics, so a busy board stays readable. On a phone the filters are behind the button **Filter**.

See [all three, and the administrator, in the screenshots](docs/screenshots/README.md).

## Requirements

Joomla 5.4 or 6, PHP 8.1 or later, MySQL/MariaDB or PostgreSQL.

Tested on Joomla 5.4.12 and 6.2.2, with MySQL 8.0, MariaDB 10.11 and PostgreSQL 16. Not tested yet: dragging with a finger on a real phone.

## Start

1. Install the package.
2. Open **Components > CorkWall** and choose **New board**. Choose **Save & Close** to return to the dashboard. For more boards, use **Boards > New**.
3. On the CorkWall dashboard, choose **Create menu item** beside your board. Joomla opens its menu item form with the board and its access level already selected. Choose a menu and save. Use **View board** to open it on the site.

To link to several boards from one menu item, make an item of the type **CorkWall > List of boards**. It shows the boards that the visitor may see.

After a new installation, registered users may post notes and delete their own. Change this in the options, or for each board in its permissions. If guests may post, set a captcha in the options or in the Global Configuration of Joomla.

On a board with approval, the lifetime of a note starts when it is approved. Users who may edit the state of notes can approve a waiting note or refuse it, which deletes it.

Somebody who sends the same note twice within a minute, for example with a double click, still has one note.

When a user account is deleted, its notes and their photos go too.

Notes that expire are no longer on the board, but stay in the database. With **Delete expired notes after (days)** in the options, the scheduled task **CorkWall** deletes them and their photos.

A board without a menu item has the address `/component/corkwall/board/<ID>`. Make a menu item to give a board its own address, breadcrumbs and modules: all links to the board then go there. The access level of the board decides who sees it. Guests who open a link to a board for members are asked to log in. On a public board, guests get a link to log in, which brings them back to the form for a new note.

Notes show the user name of the author. Choose the real name in the options if you prefer that. A site that already had CorkWall before 1.11.0 keeps what it shows.

A board has a maximum number of notes, and one for each member. New boards start with 25 for each member; boards from before 1.1.0 have no maximum until you set it. Moderators and guests have none.

## Example: community centre

The example is a separate plugin, so CorkWall itself has no example data. Install `plg_corkwall_example`, open **Components > CorkWall** and choose **Load example**. This adds four boards with made-up notes: activities with a map, a cork board, requests, and a board for volunteers. The texts are in the default language of the site if that is Dutch, and in English otherwise.

- Loading only adds boards and notes, and marks them as an example. Nothing that is there already changes.
- Visitors can see these boards if they have the address, or if your site shows the list of boards or the CorkWall module.
- Activities, and requests with a date, take place in the coming four weeks and then disappear. Remove the example and load it again for new dates.
- **Remove example** deletes the boards and notes of the example, also if you changed them. Notes that you or others added stay, with the board they are on.
- If you uninstall the plugin, the example goes in the same way. If you disable it, the example stays.
- The plugin has no automatic update.
- Loading and removing needs the permissions to post, approve and delete notes in the options of CorkWall.

## House style

**Components > CorkWall > Options > House style** gives all boards the style of your organisation, without CSS: a logo and name above the board, two colors, a font, the corners, and contact details below the board. What you leave empty is not shown. Text on a color becomes white or black by itself. It is off by default.

- The list of boards and the module have the same style. A board with the template **Own style** can take its colors from it too: **Colors of the board > From the house style**.
- The header, menu and footer of your site belong to your Joomla template. Set their colors there.

## Mail templates

CorkWall sends an email when a member responds to a note, when there are new notes on a board that a member follows, and, without uddeIM, to moderators and contact people. **Components > CorkWall > Mail templates** shows them all, with an example that changes while you type.

- Change the subject, the texts and the button, for each language of your site. The buttons below the form insert words such as `%title%`, the title of the note. What you do not change keeps the standard text, also after an update.
- The logo, name, colors, font, corners and contact details come from the **House style**. Without a house style, an email has the name of the site and quiet colors.
- The logo is in the email itself, so it also shows if the mail program does not load pictures. Use PNG, JPEG, GIF or WebP. Mail programs do not show SVG, so with an SVG the email has the name instead. A large logo is made smaller.
- Every email also has a version in plain text. To send only that, turn off **Options > Notices > Emails with layout**.
- **Send me an example** sends the email on the page to yourself.
- What the texts cannot change: an email to an anonymous author has no address to answer to, and an email about new notes always has the link to stop.
- The page is for users who may change the options of CorkWall.

### Template overrides

Copy a file to the folder `html` of your template and change the copy. An update of CorkWall does not touch it, so compare it with the new original after an update.

| Original | Copy in `templates/<your template>/html/` |
|---|---|
| `components/com_corkwall/tmpl/board/` | `com_corkwall/board/` |
| `components/com_corkwall/tmpl/boards/` | `com_corkwall/boards/` |
| `components/com_corkwall/layouts/corkwall/header.php` | `layouts/com_corkwall/corkwall/header.php` |
| `components/com_corkwall/layouts/corkwall/contact.php` | `layouts/com_corkwall/corkwall/contact.php` |
| `components/com_corkwall/layouts/corkwall/mail.php` | `layouts/com_corkwall/corkwall/mail.php` |
| `modules/mod_corkwall/tmpl/default.php` | `mod_corkwall/default.php` |

A CSS file such as `brand.css` can be replaced by one in `media/templates/site/<your template>/css/com_corkwall/`.

The title of a note has a file of its own, `default_title.php`, since 1.10.0. A copy of `default_text.php` or `default_cork.php` from before that shows the title twice or not at all, so make the copy again. The page of a note is `default_note.php` in the same folder. The heart for favourites is `default_favourite.php`; copies of `default_cork.php`, `default_messages.php` or `default_note.php` from before 1.11.0 do not show it. Private details are in `default_private.php`, also since 1.11.0. So make copies of those three files again.

## What a board is for

In the settings of a board, choose what you use it for. The form then only shows what fits, and the board only has those functions.

The form starts with the basics. The other settings are on the tabs **Notes**, **Appearance**, **Neighbourhoods and activities**, **Contact**, **More** and **Permissions**. A tab without settings for your choice is not there.

| | Has |
|---|---|
| **Simple noticeboard** | Only notes. The default for a new board. |
| **Neighbourhood or club** | Neighbourhoods, activities, a map, topics, photos, mail about new notes and an RSS feed |
| **Requests and doing things together** | When, where and how many people, a button to respond, titles, **Mark as solved**, topics, photos, mail about new notes and an RSS feed |
| **Volunteers or jobs** | Contact people, anonymous notes, **I am interested**, titles, longer texts, **Mark as filled**, when, where and how many people, topics, photos, mail about new notes and an RSS feed |
| **Set up everything myself** | All functions |

- All except the simple noticeboard can also have **Private details**, see below.
- Boards from before 1.8.0 have **Set up everything myself**, so they do not change.
- You can choose something else later. Notes and settings are kept. What does not belong to your choice is off on the board, and comes back if you change it again.
- Anonymous notes always stay anonymous. New notes can only be anonymous on a board for volunteers, or if you set up everything yourself.

## Moving notes

Drag a note with the mouse, or move it with a finger on its pin or tape. With the keyboard, select the pin and use the arrow keys. On a narrow screen a board starts in columns, where notes stay in place. Tap **Show in columns** to turn that off first.

## Neighbourhoods and activities

For a neighbourhood association, a club with departments or a group that organises things. All are off until you use them, for each board.

- **Neighbourhoods**: enter one per line in the settings of the board. Authors choose one, or all of them, and visitors can filter. A filter also shows the notes for all neighbourhoods. Use another word, such as Village, if that fits better.
- **Activities**: each note has a date, and if the author wants a time and place. The next activity comes first. The note disappears after its day, in the time zone of the site, so **Days on the board** is not used.
- **Notes without a date**: on a board for a **Neighbourhood or club**, authors can also post an ordinary note, by leaving the date empty. It comes after the activities, and **Days on the board** applies to it. With **Set up everything myself**, each note on a board with activities needs a date.
- If a cork board has more than one page of activities, it shows them in columns.
- On a board with only activities, buttons and messages say *activity* instead of *note*. Notices in uddeIM and by mail still say *note*.
- **Add to my calendar**: a link on each activity gives a file for the calendar on a phone or computer.
- **Post again**: authors put an activity on the board again with another date, also when it is over. Their last five are above the form for a new note. If you let the scheduled task delete expired notes, those are gone.
- **Module**: **CorkWall: notes and activities** shows the next activities or, if you choose that under **Show**, the newest notes of one board or all boards, for example on the front page. It has no names of authors, and leaves out requests that are filled. Visitors only see what is on boards that they may see. After the installation, publish it under **Content > Site Modules**.
- **Events of JEM**: with [JEM](https://www.joomlaeventmanager.net) (Joomla Event Manager), turn on **Show events of JEM** in the settings of a board with activities. The next six events of all categories, or of those you choose, are then above the activities, and also in the module.
  - A click opens the event in JEM. CorkWall does not copy or change anything in JEM.
  - Visitors only see events that they may see in JEM. Searching and the filter for days also apply to these events. With another filter they are hidden, because they do not have the neighbourhoods, topics and places of the board.
  - Without JEM, the setting is not there. Tested with JEM 5.0.2 on Joomla 6 and JEM 4.5.0 on Joomla 5.4. JEM needs MySQL or MariaDB.
- **Map**: choose for each board, also without activities: no map, your own picture, or OpenStreetMap. Pin places such as the community centre, and authors choose one of them. The map shows how many notes each place has, and a click on a pin shows them.
  - **Your own picture** stays on your site. Make sure that you may use it.
  - **OpenStreetMap** can also let authors place a marker themselves: exactly, or rounded to about 100 metres, so it does not point to one house. The exact place is then not stored.

OpenStreetMap comes from another server, which receives the IP address of the visitor. So the map loads after a click, unless you turn that off under **Options**. There you can also enter another map server. The one of OpenStreetMap is free under its [usage policy](https://operations.osmfoundation.org/policies/tiles/), without a guarantee, and not meant for busy sites. If your site sends a Content Security Policy, allow that server under `img-src`. If your site hides the `Referer`, OpenStreetMap refuses the map.

CorkWall includes [Leaflet](https://leafletjs.com) 1.9.4 (BSD 2-Clause) to show the map.

A name and a neighbourhood together tell roughly where somebody lives. Preferably show such a board to members only. CorkWall does not ask for an address.

For a board for one group, make a user group and an access level in Joomla, and choose that level in the settings of the board.

## Requests and doing things together

For small requests between members: cooking or sports together, who can do some gardening, who has a ladder to lend. Choose **Requests and doing things together** in the settings of a board. For a new board, that fills in five kinds of requests as topics and 60 days on the board. Change these as you like.

Next to a title and a text, authors can enter:

- a date and time, or in words when it is, such as *every Tuesday evening*;
- a place;
- how many people they look for. The board also shows how many members responded with the button.

None of these is required, so *Does anybody have a ladder?* stays a short note. A request with a date has the link **Add to my calendar** and disappears after that day. Others disappear after the **Days on the board**.

Members respond with **Respond**, which works like **I am interested**, see below. When enough people responded, the author chooses **Mark as solved**: CorkWall does not do that by itself. Members can report a request, see **Reports**.

Other boards can have these fields too: turn on **When, where and how many people** on a board for volunteers, or if you set up everything yourself.

## How to reach an author

In the settings of a board, choose what authors can select for each note under **Contact: what authors can choose**. New and existing boards only have the first one, until you change it. With one way, it applies to all new notes.

- **With the name**: as before, with the link **Send a message** if uddeIM is there.
- **Anonymous**: readers see no name, photo, profile or uddeIM link. With **I am interested**, see below, they can still respond.
- **Anonymous, through a contact person**: the note also says whom to ask, such as the community centre or a volunteer coordinator. You add one or more contact people for each board; with more than one, the author chooses. Also choose the account of a contact person: this user then sees who wrote the notes that go through them, and with uddeIM 6 receives the messages of readers.
- **With a phone number**: users who are logged in see the number. Guests and search engines do not.

Who sees what:

- Moderators, users of the administrator who may see the notes, and the authors themselves always see the name. The form tells authors that moderators see it.
- An anonymous note stays anonymous if you turn this choice off later. A phone number is no longer shown then.
- An anonymous note has no marker of the author on the map, because that could point to a home. It can have a place that the administrator pinned.
- Anonymous notes are not in the Community Builder profile of the author, except for the author.
- A contact person only sees the names on their own notes. If you remove somebody, those notes stay anonymous and no longer say whom to ask.
- Guests can only choose their name or anonymous.
- A phone number stays in the database with an expired note until the note is deleted, see **Delete expired notes after (days)**.

### I am interested

Turn on **Button I am interested** in the settings of a board to let members respond without uddeIM. Their message goes by mail to the contact person or the author, with their name and email address.

- An anonymous author receives the mail too. The sender does not see who that is. An answer to that mail goes to the address of the site, so an automatic reply does not tell it either. The mail explains this.
- Only users who are logged in can respond, once to each note and to 10 notes in 24 hours.
- CorkWall remembers who responded to which note, but does not store the message.
- The site must be able to send mail. Test this in the Global Configuration of Joomla.
- A note with the link **Send a message** of uddeIM does not have this button.

### Private details

Turn on **Private details** in the settings of a board, and authors can add up to 500 characters to a note that not everybody sees, such as a phone number, an address or how to find the house. It is off by default, and a **Simple noticeboard** does not have it.

- The board only shows that a note has private details. Members choose **Ask for access** on the page of the note, with a message if they want. The author gives access to each person, or refuses, and can take access back.
- With a contact person, the author and the contact person both see the details and both can decide.
- The author hears about a request, and the member about access: in uddeIM 6, or else by mail. The details are never in a message. A mail does not tell the member who an anonymous author is, or either of them the email address of the other.
- With **Also with a password**, authors can choose a password for a note. Members who have it see the details at once, and the author sees who they are. With another password, those who came in with the old one lose their access. Somebody who was refused does not get in with the password.
- Only members who are logged in can ask or use a password. They can ask once for each note and for 10 notes in 24 hours. After 10 wrong passwords in 24 hours, or 50 of all members together for one note, passwords do not work for a while.
- Moderators see the details only if a member reports the note, on the page of the note, until they have handled the report. They cannot give others access. The form tells authors this. The administrator never shows the details. Whoever can read the database of the site can: CorkWall only stores the password as a hash, and the details as text.
- The details are not in the search, the module, articles, calendar files, mails, the Community Builder tab or on paper. They go with the note. If somebody in the administrator gives a note another author or contact person, the details are deleted.
- If you turn this off later, the details stay in the database but nobody sees them.

This is something else than the choice **With a phone number**: that number is visible to everybody who is logged in.

### Notice for the contact person

A contact person with an account hears when a note that goes through them is on the board: in uddeIM 6, or else by mail. After 10 notes of one author in 24 hours, these notices stop. Turn them off for each board with **Tell the contact person**.

CorkWall cannot hide what authors write in the text or show in a photo.

## Changing notes, titles and longer texts

Authors who are logged in can change their own notes, as long as they may post on the board. On a board with approval, a changed note waits for approval again. If the author changes a waiting note while a moderator is reading it, the board and the administrator list ask the moderator to look again. When publishing several notes from the list, the administrator skips the changed notes and shows their IDs.

In the settings of a board, for example for vacancies, you can also turn on:

- **Button Mark as filled**: the note stays on the board with the word Filled, but nobody can respond to it any more. The author or a moderator can open it again.
- **Notes with a title**: authors enter a title of at most 100 characters.
- **Longest text**: 500, 1000 or 2000 characters. Of a long message, readers first see the start.

If you turn these off later, titles and longer texts that notes already have stay.

## Mail about new notes

Turn on **Mail about new notes** in the settings of a board. Members then have **Keep me informed** on the board, and choose:

- at most one mail a day, or one a week;
- one neighbourhood or topic, if the board has them.

Nobody receives this mail without asking for it. It has the new notes of all boards that the member follows, with links and without names or phone numbers. Events of JEM and the notes of the example are not in it. If there is nothing new, there is no mail. A note that waited for approval counts from the moment it was approved.

- Each mail has a link to stop, which also works without logging in. The page behind it has a button, because some mail programs open links by themselves.
- A member who may no longer see a board receives nothing about it.
- The scheduled task **CorkWall** sends the mails, once a day. The site must be able to send mail. If a mail fails, the task tries again the next day.
- If you run the tasks from the command line, set `$live_site` in `configuration.php`, with a slash at the end.

With **Only my notes**, next to the search field, members find their own notes on a busy board.

## Favourites

Members who are logged in can keep a note of somebody else with the heart on it. They find these notes again with **Only my favourites**, next to the search field, and the list of boards shows how many they have on each board.

- Favourites are personal. Nobody else sees them, also not the author and the moderators.
- The place of a note on the board does not change. To make a note stand out for everybody, see **Featured notes**.
- When a note is no longer on the board, it is not in the favourites either.
- This is on for every board, without a setting.

## RSS feed

Turn on **RSS feed** in the settings of a board to show its newest notes on another site or in a news reader. The board then has a link to the feed at the bottom. It is off by default, and a simple noticeboard does not have it.

- Everybody can read a feed without logging in, so only a board that guests may see has one. If you close the board for guests later, the feed stops too.
- The feed has the title, text, date, place, topic and neighbourhood of a note, and a link to its page. It has no names of authors, phone numbers or photos.
- Notes that wait for approval, expired notes and requests that are filled are not in it.
- The newest note comes first, also on a board with activities. The title of an activity starts with its date.
- The number of notes is **Default Feed Limit** in the Global Configuration of Joomla, 50 at most.
- Another site can keep a copy, also after a note is changed or deleted.

## Dashboard and statistics

**Components > CorkWall** opens a dashboard: notes that wait for approval, reported notes, boards that are full, the new notes of the last 30 days and the busiest boards. **CorkWall > Statistics** shows more, for a period and a board: busiest days and hours, most active members and topics.

Users only see figures of boards where they may approve notes. Days and hours are in the time zone of the user. Notes that are deleted do not count.

The plugin **Quick Icon - CorkWall** also shows notes that wait and reported notes on the home dashboard of Joomla, under the notices about updates. The package turns it on.

## Search

The search field of a board looks on that board. To find notes with Smart Search of Joomla too:

1. Turn on the plugin **Smart Search - CorkWall** under **System > Plugins**. It is off after the installation.
2. Open **Components > Smart Search** and choose **Index**. After that, CorkWall keeps the index up to date.

Visitors only find notes on boards that they may see. Also boards without a link on your site are then in the results. Names of authors and phone numbers are not in the index, and notes that wait, expired notes and requests that are filled are not in the results. Turn the plugin off to take all notes out of the index.

## Notes in an article

Type `{corkwall 3}` in an article for the newest notes of the board with ID 3, or `{corkwall 3,10}` for ten of them, 20 at most. A board with activities shows the next ones. The IDs are in the last column of **CorkWall > Boards**. It looks the same as the module, and visitors who may not see the board see nothing. The plugin **Content - CorkWall** does this. The package turns it on.

## Reading a note on a cork board

A note on a cork board shows its title, the details, and the start of the text. Choose **More**, or click the note, and it opens on top of the board with the whole text, the whole photo, the calendar link and **Report**. **Close**, Esc or a click beside it puts it back. **Open** goes to its own page.

Turn on **Open notes under the mouse** in the settings of the board to open a note as soon as the mouse rests on it. Clicking, touch and the keyboard work the same as before. This is off by default.

## The page of a note

Each note has its own page, with an address to share. **Open** goes there, and so does the title of a note on a message board. It shows the whole note, the whole photo and a **Share** button and a **Print** button. On paper there is only the note, with the header, contact details and address, without the menus of the site. This is `print.css`, which a template can replace. The mails of CorkWall, Smart Search, the module and the articles link to this page. The page follows the rules of the board: who may not see the note on the board, does not see it there either. A note that has expired, waits for approval or is gone gives "not found", except to those who may still see it. The address has only the number of the note, not its title.

## Featured notes

A moderator can choose **Highlight** on a note, on the board or in the administrator. The note then gets a star and a glow. It keeps its place on the board. Authors cannot feature their own notes.

Notes are as wide as the space beside them allows. Next to notes that people put close together they keep their usual width, so the places that people chose stay as they are. On a narrow screen the notes hang in columns and show everything.

## Shapes of notes

On a cork board and a board with its own style, notes take turns with seven shapes: torn edge, tape, curled corner, lined paper, tear-off strips, a sticky note, and plain. A note with a photo becomes a polaroid. Authors can choose the shape of their note. Turn that off with **Authors may choose the shape**: then the board decides for all notes, also those with a chosen shape. Choose one shape for all notes, or **Plain, with a pin**, in **Shape of the notes**. This is also how boards from before 1.4.0 get their old look back.

## Reports

Members can report a note of somebody else, with a reason if they want. Moderators find the reported notes in the administrator, under **CorkWall > Reports**. On the board they see the reports on the note itself, so a moderator without access to the administrator can remove or keep it there. They get a notice with a link to the note: in uddeIM 6, or else by mail.

- A report never hides a note by itself, so members cannot use it to silence somebody.
- A member can report a note once, and 10 notes in 24 hours. Moderators see who reported.
- The author does not hear about a report.
- Turn it off for each board with **Report button**.

## Photos

Turn on **Allow photos** in the settings of a board. Users who are logged in can then add one photo to a note. This needs the GD extension of PHP.

- CorkWall makes a new JPEG file of each photo, 1600 pixels at most. Data in the photo, such as the place where it was taken, is not kept.
- Photos are in `images/corkwall`. Their names cannot be guessed, but anyone who has the address of a photo can open it, also if the board is not public.
- A photo is deleted with its note or its board, and all photos when you uninstall CorkWall.

## Privacy requests

The plugin **Privacy - CorkWall** adds notes to the privacy requests of Joomla (**Users > Privacy**). An export has the notes of the user with their private details, the favourites, the requests for access that the user made, and the boards that the user follows. A request to delete removes the notes, their photos and private details, the favourites and those requests. Notes of guests are not linked to a person, so delete those yourself. Notices and messages in uddeIM can still have the first words of a deleted note, so check the inbox of the moderators too. The package turns the plugin on.

**Users > Privacy > Extension Capabilities** tells what CorkWall keeps and who sees it. Use that for the privacy policy of your site.

## Private messages with uddeIM

With uddeIM 6, a note of another user has the link **Send a message**. The message starts with a link back to the note. If the chat window of uddeIM is on, the link opens the chat.

- Turn the button off in the options of CorkWall.
- Notes without the name of the author have no button, unless a contact person with an account answers for the author.
- The plugin **System - CorkWall** makes the link to the note. The package turns it on.
- The chat window only appears if uddeIM allows it: **Integration > Other extensions may read messages**.

CorkWall also puts notices in the inbox of uddeIM. Turn each one off in the options:

- Authors hear that their note is approved, or that somebody else removed it.
- Moderators hear that a note waits. There is at most one unread notice for each board. Without uddeIM, up to ten moderators get this notice and the one about a report by mail. As long as a note waits, there is at most one mail a day for each board.
- Authors hear that their note expires within two days. They can then renew it. The scheduled task **CorkWall** does this once a day. If you run the tasks from the command line, set `$live_site` in `configuration.php`, with a slash at the end.

## Community Builder

If Community Builder is installed, a note shows the name, photo and profile link of its author. Community Builder decides which name is shown and who may see the photo and the profile. Turn this off in the options of CorkWall.

For a tab with the notes of a user in the profile, install `plug_cbcorkwall` in **Community Builder > Plugins**, and publish it there. Tested with Community Builder 2.12.0.

## Update from an earlier version

Joomla shows new versions in **System > Update > Extensions**. You can also install the new package over the old one. The plugin for Community Builder has no automatic update: install it again in Community Builder. Boards from 0.1.0 stay cork boards.

## Build

`./build.sh` makes the packages and `pkg_corkwall-update.xml` in `build/`.

The [release checks](https://github.com/koelmanlabs/corkwall/actions/workflows/release-checks.yml) check PHP syntax, the packages and the update checksum. They also test a clean installation and an upgrade from 1.11.0 on Joomla 5.4 and 6 with MariaDB. The visibility test checks what guests and members can see on a board, in the module, in Smart Search and in RSS.

For a new version, change `<version>` in `component/corkwall.xml`, build, and make a release on GitHub with the tag `v<version>`. Add all files in `build/`. Joomla sites read `pkg_corkwall-update.xml` from the latest release.

## Support

Questions and bugs: [issues on GitHub](https://github.com/koelmanlabs/corkwall/issues).

## License

GNU General Public License version 2 or later.
