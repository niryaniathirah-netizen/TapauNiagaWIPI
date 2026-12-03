TapauNiaga - FSKPM food pre-order system (KMK3393 Web Programming, group WiiPii)
================================================================================
Native PHP 8.1+ and MySQL/MariaDB (PDO), Bootstrap 5, fetch() for live updates.
Fonts: Young Serif (headings) and Atkinson Hyperlegible (text), loaded from Google Fonts.
Final version: 2 December 2026.

Contents
  1. Set it up on XAMPP (step by step)
  2. Test accounts
  3. Test everything before hosting (checklist)
  4. Put it online (step by step)
  5. Troubleshooting
  6. What is in each folder


1. SET IT UP ON XAMPP (STEP BY STEP, ABOUT 5 MINUTES)
-----------------------------------------------------
Step 1 - Start XAMPP
   Open "XAMPP Control Panel". Click "Start" next to Apache and next to MySQL.
   Both names must turn green. If one stays red, see section 5.

Step 2 - Put the project in htdocs
   Unzip TapauNiaga_FINAL.zip and copy the folder "TapauNiaga" into   C:\xampp\htdocs\
   You must end up with   C:\xampp\htdocs\TapauNiaga\index.php
   (not C:\xampp\htdocs\TapauNiaga\TapauNiaga\index.php).
   Keep only ONE copy of the project in htdocs, and open exactly that folder in VS Code
   (File > Open Folder > C:\xampp\htdocs\TapauNiaga). Do not use VS Code "Go Live":
   it cannot run PHP.

Step 3 - Create the database (only the first time)
   Open  http://localhost/phpmyadmin
   If there is no database called  tapauniaga_db  on the left:
     click "New" > database name  tapauniaga_db  > collation  utf8mb4_unicode_ci  > "Create".

Step 4 - Import the tables and sample data
   Click  tapauniaga_db  on the left > "Import" tab > "Choose File" >
   C:\xampp\htdocs\TapauNiaga\database\tapauniaga_db.sql  > "Import" (bottom of the page).
   You should see 9 tables: cart, cart_item, inventory, menu_item, order_item, orders,
   payment, user, vendor.
   The file removes the old TapauNiaga tables first, so you can import it again at any time
   to reset everything to the sample data. WARNING: that replaces all data in those 9 tables.

Step 5 - Open the website
   http://localhost/TapauNiaga/
   You should see "Order before the lecture ends." with the pickup ticket on the right.

Step 6 - Log in
   Use a test account from section 2, then go through the checklist in section 3.

XAMPP needs no settings file: without includes\config.local.php the app uses
localhost / root / no password and the database  tapauniaga_db  (see includes\config.php).


2. TEST ACCOUNTS (SAMPLE DATA)
------------------------------
All four sample accounts share one demo password. It is not written here because this
README is public on GitHub and the accounts also work on the live site: the password is in
the project report and in "TapauNiaga - START HERE (setup steps).txt" given to the team.

  Role     Email                   Name
  -------  ----------------------  ---------------------------------------------
  student  ahmad@siswa.unimas.my   Ahmad Razali
  student  siti@siswa.unimas.my    Siti Nurhaliza
  vendor   kaksiti@vendor.com      Kak Siti Vendor     (Warung Kak Siti FSKPM)
  vendor   dayak@vendor.com        Abang Dayak Vendor  (D Sarawak Specialty Stall)

New sign-ups are always students. Vendor accounts are created in the database (a user row with
role 'vendor' plus a row in the vendor table).
These are demo passwords only. Never reuse a real password here.


3. TEST EVERYTHING BEFORE HOSTING (CHECKLIST, MATCHES THE RUBRIC)
-----------------------------------------------------------------
Guest (not logged in)
  [ ] Home page: headline, Create account / Log in buttons, pickup ticket, About us, Contact us
  [ ] Navbar "Contact" opens the Contact Us page (address, phone, email, opening hours)
  [ ] Sign up: wrong email, short password, passwords that do not match, an email that is
      already used - each shows an error; a correct sign-up goes to the login page
  [ ] Log in with a wrong password - "Invalid email or password"

Student (log in as ahmad@siswa.unimas.my)
  [ ] Menu: all 5 dishes show their food photo (Nasi Lemak, Kuih Muih, Teh Tarik, Laksa,
      Mee Kolok); an item without a photo shows an emoji instead
  [ ] Search box (try "laksa"), stall filter chips, "Only N left" stock warning
  [ ] Add to cart (CREATE); adding from a second stall is refused (one stall per cart)
  [ ] Cart: + / - quantity (UPDATE); - on the last one removes the line (DELETE)
  [ ] Place order: choose a pickup slot and payment > order ticket page
  [ ] My orders: leave this page open while the vendor updates the order - the status badge
      changes by itself (fetch(), no reload)
  [ ] Type  http://localhost/TapauNiaga/vendor/dashboard.php  > sent back to the menu (RBAC)

Vendor (log in as kaksiti@vendor.com, in another browser or a private window)
  [ ] Incoming orders: Accept > Start preparing > Mark as ready > Collected
      (fetch() - the card changes without reloading); Reject asks for confirmation
  [ ] Status chips filter the order cards
  [ ] Menu items tab: add an item (CREATE), edit name/price/stock and Save (UPDATE),
      available / sold-out switch, Delete > confirmation box (DELETE)
      - an item that is in past orders is hidden instead of deleted (soft delete)
  [ ] Menu photos: add an item with a JPG/PNG/WebP photo (max 2 MB), or choose a new photo
      in an item's row and press Save - it shows on the students' menu.
      A text file renamed to .jpg, or a photo over 2 MB, is refused with a message.
  [ ] Stall open/closed switch: a closed stall disappears from the students' menu, and
      checkout is refused for it
  [ ] Type  http://localhost/TapauNiaga/customer/menu.php  > sent back to the dashboard (RBAC)

Phone layout
  [ ] Chrome/Edge: press F12 > device toolbar (Ctrl+Shift+M) > iPhone or 375 px wide.
      No page should scroll sideways; the navbar turns into a menu button.

Reset after testing: import database\tapauniaga_db.sql again (section 1, step 4).


4. PUT IT ONLINE (STEP BY STEP, e.g. InfinityFree)
--------------------------------------------------
Do section 3 first: everything must work on XAMPP before you upload it.

Step 1 - Create the hosting account and a website (e.g. yourname.infinityfreeapp.com).
Step 2 - Control panel > "MySQL Databases" > create a database. Write down the
         MySQL host name, database name, user name and password shown there.
Step 3 - Control panel > phpMyAdmin (next to that database) > "Import" >
         database\tapauniaga_db.sql  > "Import". Check the 9 tables are there.
Step 4 - Control panel > "File Manager" (or an FTP program such as FileZilla) > open htdocs >
         upload EVERYTHING inside the TapauNiaga folder (index.php, contact.php, .htaccess,
         auth, css, customer, database, includes, js, uploads, vendor, README.txt).
         The .htaccess files start with a dot; make sure they are uploaded too.
Step 5 - In the File Manager, copy  includes/config.local.example.php  to
         includes/config.local.php  and edit it: put in the 4 values from step 2.
         (Never put that password in any file you submit or share.)
Step 6 - Open your public address and repeat the checklist in section 3.
         If you see "500 Internal Server Error" right away, delete the line
         Options -Indexes  in the main .htaccess (some hosts do not allow it).


5. TROUBLESHOOTING
------------------
 Apache or MySQL will not start      Another program is using port 80 or 3306 (often Skype,
 (stays red in XAMPP)                IIS or another MySQL). Close it, or click "Netstat" in
                                     XAMPP to see which program uses the port.
 "Index of /TapauNiaga" (a list of   index.php is missing from that folder: the project was
 files instead of the website)       copied one folder too deep, or only some files were copied.
                                     Copy the whole TapauNiaga folder again (section 1, step 2).
 "403 Forbidden" on every page       A .htaccess file was changed. Put back the .htaccess files
                                     from TapauNiaga_FINAL.zip.
 "TapauNiaga is temporarily          MySQL is not started, the database tapauniaga_db does not
 unavailable"                        exist, or (online) config.local.php has a wrong value.
 "#1050 Table 'cart' already exists" You imported an OLD .sql file. Use
                                     database\tapauniaga_db.sql from this folder.
 "Base table or view not found 1146" Some tables are missing: import database\tapauniaga_db.sql again.
 "Invalid email or password"         Re-import the .sql file to reset the sample accounts, then
                                     use the demo password (section 2). Check browser autofill did not
                                     fill in an old password.
 Photo not saved                     Must be JPG, PNG or WebP and 2 MB or smaller; the message at
                                     the top of the Menu items tab says what was wrong.
 Old design or old fonts showing     Press Ctrl+F5 to reload without the browser cache, and check
                                     the address is http://localhost/TapauNiaga/ (not Go Live).


6. WHAT IS IN EACH FOLDER
-------------------------
  index.php          public home page
  contact.php        public Contact Us page
  auth\              login, signup, logout
  customer\          student pages and handlers (menu, cart, checkout, orders)
  vendor\            vendor dashboard and handlers (orders, menu items + photos, stall switch)
  includes\          config, database connection, session, guards, header/footer, helpers
                     (blocked from the browser by includes\.htaccess)
  database\          tapauniaga_db.sql - all tables + sample data (blocked from the browser)
  uploads\menu\      menu photos (the 4 sample photos + vendors' uploads). uploads\.htaccess
                     stops anything in this folder from running as code.
  css\, js\          style.css (theme + fonts), app.js (fetch() code)
