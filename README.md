# Nilotes Connection website

Plain PHP and MySQL. No WordPress, no frameworks, nothing to download. Everything the site needs is in this folder.

## Open it on this computer

1. Start **Apache** and **MySQL** in the XAMPP Control Panel.
2. Open <http://localhost/Nilotes-Connection/setup.php>, enter your name, email and a password, and press **Create the website**.
3. Website: <http://localhost/Nilotes-Connection/>. Admin panel: <http://localhost/Nilotes-Connection/admin/>.

If photographs are slow, switch on image support: XAMPP Control Panel, Apache, Config, `php.ini`, remove the semicolon before `extension=gd`, save, restart Apache.

## Everyday jobs

| Job | Where in the admin panel |
| --- | --- |
| Change any page: words, pictures, buttons, order of sections, hide a section, add your own | Pages |
| Menus, drop-downs, newsletter band, footer | Menus and footer |
| Logo, colours, search description, sharing picture | Logo and colours |
| Thank-you messages, first line of customer emails | Messages |
| Buttons, form labels, error messages and other short words | Website, Buttons and small words |
| Leadership team and governance | Pages, Our Story |
| Contact details, social links, mobile money numbers, delivery, announcement, closing the site | Settings |
| Create an event and its ticket types | Events |
| Guest lists, cancel a free ticket | Bookings & guests |
| Confirm a mobile money payment, refund, mark an order handed over | Orders |
| Scan tickets at the gate | Scan tickets (phone cameras need the live site's https address) |
| Write a community profile and record consent | Communities |
| Newsletter sign-ups, partner enquiries, waiting lists | Enquiries & sign-ups |
| See every email the site has written | Outbox |
| See how many people visit, what they read and how they arrive | Visitors |
| Save a copy of the database | Backup |

## Payments

- **Test payment** appears only on this computer. No money moves.
- **MTN or Airtel Mobile Money** appears once you enter a number in Settings. The buyer sends the money, and staff confirm it in Orders after checking that it arrived.
- Automatic payment (Pesapal or similar) is not connected yet. It needs a merchant account and its keys. `mark_paid()` in `app/lib/shop.php` is where it plugs in.

## Consent rules built into the site

- A community page shows only its directory entry until consent is **Approved**, a named person is recorded and access is **Public**.
- Archive items, and stories ticked as containing community material, cannot be published without the same approval.
- If a community refuses, the item comes off the site.
- A community reviewer sees only the communities chosen for them under Staff.
- Everything under Photographs & files has a public web address. Never upload restricted recordings or photographs.

## Visitor counter

`app/lib/visits.php` counts one visit for each person on each day, without cookies or outside services. It keeps daily totals only: no addresses, no names. Signed-in staff, robots and people whose browser asks not to be tracked are left out. It can be switched off in Settings, Website.

## Photographs

Each picture under Photographs & files can have an album, such as Dance or On stage. A festival edition's gallery shows one button for each album. The first six pictures of the latest past edition make the highlights strip on the homepage. Page headings take a photograph under Pages, in the page's heading section. The code is in `app/lib/photos.php`.

## Free books

The library holds 59 storybooks in Luo languages from African Storybook (CC BY, credits on each page and in each PDF) and links to 8 older books at the Internet Archive that are out of copyright. To add one: Books, set Access to Read free, choose the PDF, and fill in the licence. Only share a book that is out of copyright or that its author or licence allows.

## Folders

- `index.php` and `app/actions.php`: page addresses and visitor forms
- `app/views`: public pages. `app/admin`: admin panel. `app/lib`: shared code
- `assets`: design, fonts and scripts
- `uploads`: photographs. `storage`: settings, e-books and the error log. Neither goes to GitHub, so back them up.

## Before going live

Copy the folder to a host with PHP 7.4 or newer, MySQL and https. Import a database backup, then edit `storage/config.php` with the host's database details and change `'mode' => 'local'` to `'live'`, which removes the test payment. Delete `setup.php`. In Settings, enter the website address and switch on real emails. Turn on two-step sign-in for every administrator.

Font: Montserrat (SIL Open Font License). Maps and terrain: Natural Earth (public domain). QR codes: qrcode-generator (MIT) and jsQR (Apache 2.0).

## How the editable wording works

`app/lib/pages.php` lists every page, section and field with its original wording. The views read a field with `w( 'page.section.field' )`. Only what staff change is stored, in the `site` row of the `settings` table; the last ten versions of each page are in `site_was`. To make something new editable, add it to the list and read it in the view.

## What moves

`assets/site.js` and `assets/site.css` run the shared parts and the sections made first. `assets/pages.js` and `assets/pages.css` run the page openings, bookshelf, date dial, language tree, partner wall and the other inner-page pieces. Each piece is one block with a comment above it. Every page still works with JavaScript off, and movement stops for visitors who ask their device for less of it.
