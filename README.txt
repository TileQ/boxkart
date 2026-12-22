Boxkart by Homik Industries - PHP + MySQL build (phases 1, 2 and 3 part 1)
=====================================================================

WHAT IS BUILT SO FAR
  Login (super admin), main menu, and five parts fully on the database:
    1. Job Work Management  - Leads, Clients, Quotation, Order Plan, Material In / Out, Payments, Reports, Master
    2. Sales Management     - Dashboard, Plan, Targets, Team performance, Category breakdown, Funnel,
                              Sales master, Category bands, Reports, Sales records
    3. Cutlist Pro          - Panel lists (panel entry, cutting plans, pressing list, costing, labels)
    4. Quotes and invoices  - (phase 2) Quotation management, Create quotation, Invoice management, Create invoice,
                              Quotation templates, Invoice templates, Tax and GST, Payment terms, Discounts,
                              Company details, Document numbering, Reports
    5. Products and prices  - (phase 3, part 1) Material library, Material rates, Stock and purchases, Trade tiers
  Settings: Change password, Activity.

DESIGN (25 Nov 2026)
  Every screen follows the Boxkart Admin look of the approved HTML: white top bar and side menu with every group
  open, the page title on the page, white cards, strip tabs. Inter font is kept in assets/fonts (no internet needed).
  The look is in assets/css/theme.css. Files only, no database change.

LEAD TO CLIENT (25 Nov 2026)
  A client can be made in two ways: Clients > + New Client (direct), or Leads > open a lead > Convert to client
  (any stage; the lead stays open). The Clients list shows where each client came from.
  Files only, no database change.

PHASE 4 · BOX LIST AND BOX PRICES (25 Nov 2026)
  Products and prices > Box list, Box builder, Price master, Standard specifications.
  171 box models in 26 categories. Each box has a price list: cost and selling price for every standard
  size in four specifications (Economy, Essential, Standard, Premium) - 16,432 prices taken from the
  approved Boxkart costing in the HTML. A size in between is priced at the next standard size up.
  Create quotation / invoice > "Add a box from the Box list" puts the box, size and rate on the document
  and uses the client's trade tier as the line discount.
  UPGRADE from phase 3: replace the files, then import database/phase4.sql once (adds 4 tables, keeps all data).
  Not carried over: changing a board or hardware rate does not re-cost the boxes by itself. Prices are moved
  in Price master (% on everything, on one specification, on one box, or a rewrite of the list prices).

PHASE 5 · TEAM LOGINS, ORDERS, PAYMENTS, DASHBOARD, ALERTS (25 Nov 2026)
  Orders > Dashboard, Alerts, Orders, New order, Order payments.   Settings > Team logins.
  Order stages: To approve > Payment due > In production > Ready to dispatch > Dispatched > Delivered (or Cancelled).
  Production starts when the advance is confirmed and dispatch when the balance is in; the office can go ahead
  earlier only by typing a reason, which is written on the order. A receipt counts after "In the bank".
  Team logins: Super admin, Admin, Designer, Production, Dispatch, Site fitter. Each login sees only its pages,
  and a new login must set its own password the first time. After sign-in everyone lands on the Dashboard.
  UPGRADE from phase 4: replace the files, then import database/phase5.sql once (adds 4 tables, keeps all data).

PHASE 6 · PRODUCTION AND DELIVERY (25 Nov 2026)
  Production and delivery > Production planning, Production update, Packing, Labels and scan, Problems, Dispatch, Site work.
  Sending an order to production makes one piece (with a label) for every box. Pieces move
  Cutting > Edge banding > Drilling > Assembly > Quality check > Packed, by ticking them or by scanning the label.
  When every piece is packed the order becomes Ready to dispatch by itself; when every piece is loaded it is
  Dispatched (part loads allowed, each with a delivery note); when every piece is received at the site it is Delivered.
  The factory and the site report problems; the office answers and closes them. Recuts send a piece back to Cutting.
  Order page > Create GST invoice drafts an invoice from the order in Quotes and invoices.
  UPGRADE from phase 5: replace the files, then import database/phase6.sql once (adds 3 tables, keeps all data).

PHASE 7 · CUSTOMERS (25 Nov 2026)
  Customers > Customers, Top customers, Follow-ups, Client accounts, Login requests, What clients see, Public site, CRM settings.
  Customers: revenue, profit on boxes, margin, orders, billing gap, outstanding, growth, status (New, Active, At risk,
  Reactivation required, Dormant) and segments (VIP, Growth, Low profit), with Excel and print. A billing is an approved order.
  Follow-ups: add, mark done with an outcome, and "Run the rules now" makes reactivation follow-ups.
  Client accounts: the Client ID (BK-1001...) and a temporary password for the client portal; reset, disable.
  Login requests: approve (makes the client and its login) or reject with a reason.
  UPGRADE from phase 6: replace the files, then import database/phase7.sql once (adds 3 tables, keeps all data).

PHASE 8 · FIXIO AND PARTNERS (25 Nov 2026)
  Fixio > Fixio dashboard, Work orders, Schedule, Service requests, Warranty and AMC, Teams and technicians, Partner desk, Fixio settings.
  A work order moves Booked > Scheduled > Team assigned > On the way > At the site > Work > Quality check > Customer approval > Completed.
  The installation checklist and the quality checklist must be fully ticked; completion starts the installation warranty.
  Partners > Registration desk, Partner assignments, Partners. A partner is verified, approved and activated; an assignment is
  offered, accepted, reported, reviewed with a rating, and its fee marked paid.
  Order page > Book installation starts a Fixio work order for that order.
  UPGRADE from phase 7: replace the files, then import database/phase8.sql once (adds 10 tables, keeps all data).

PHASE 9 · PUBLIC WEBSITE AND CLIENT PORTAL (25 Nov 2026)
  Public site (no login): home.php, catalogue.php (boxes and prices), mart.php (Material Mart), join.php (ask for a client login),
  service.php (Fixio request), partner_join.php (partner registration). The site address itself opens home.php.
  Client portal: portal_login.php with the Client ID from Customers > Client accounts. A client orders boxes at their own price,
  sends a requirement with files (Cutlist Pro, Drawing Upload, Room Planner, M2D), follows each order, tells Boxkart about a payment
  (it waits under Order payments > To check with the bank), opens invoices, and edits their contact details.
  Orders and requirements from the portal arrive in Orders at To approve; a requirement has no price until the office edits it.
  Customers > Public site switches Material Mart and the public rates on or off and holds the home page headline.
  Team login stays at login.php.
  UPGRADE from phase 8: replace the files, then import database/phase9.sql once (adds 1 table, keeps all data).
  SERVER: the folder uploads/ must not be served directly. Apache uses the .htaccess files in the package. On Nginx add
      location ~ ^/(uploads|config|includes|database)/ { deny all; }
  inside the server block (adjust the path if the software is in a sub-folder).

PHASE 10 · UPDATED TO HTML v219, PART 1 (30 Nov 2026)
  The HTML file B360_Box_Units_v219 adds versions 197 to 219. Box prices were run again from v219: all 16,432 are unchanged.
  Order flow, one owner per step: To approve > Payment due > Design check > In production > Supervisor sign-off >
  Ready to dispatch > Dispatched > Delivered.
    - Accounts team (new login role) checks payments with the bank and confirms them.
    - Production design (new login role) ticks the design checklist and releases the order to production, or sends a query to the office.
    - The factory supervisor (a Production login with Supervisor ticked) signs off when every piece is packed; dispatch cannot load before.
  New pages: Production and delivery > Design check, Supervisor sign-off.  Dashboard: a super admin block with billing against target.
  13 new units with price lists (wall panels, doors, loose furniture, partitions, false ceiling, screens, railings, light pockets).
  Material Mart: two switches in Customers > Public site (home page, client login), both off until switched on.
  Fixio services: Furniture, Commercial and After-care only.
  UPGRADE from phase 9: replace the files, then import database/phase10.sql once. Orders already in production stay there.

PHASE 11 · UPDATED TO HTML v219, PART 2: FIXIO (30 Nov 2026)
  Booking: the full form (client, site, shutdown, crew facilities, work lines by room with sq.ft, drawings) in Fixio > Work orders
  and in the client portal (Fixio > Book now).
  Schedule and quotation: prepared on the work order, sent to the client; installation per sq.ft or lump sum, optional services,
  travel, GST. The client ticks the options and accepts, or asks for changes; the office can record a phone acceptance.
  Daily work progress with photos: posted by the office or the sub-contractor; the client sees it.
  Fixio > Sub-contractors: the register with a login for each firm; a work order is offered, accepted or declined; extra-work claims.
  Fixio > Project P&L: client charge less partner cost and other expenses, with what is still to come in and go out.
  Fixio partner login: fxp_login.php (partner ID and 6-digit PIN). The partner never sees the client's charge.
  UPGRADE from phase 10: replace the files, then import database/phase11.sql once (adds 8 tables, keeps all data).
  The folder uploads/fixio must be writable by the web server, like uploads/orders.
  STILL TO COME from v219: M2D site measurement form and material specification; per-box construction and shutter opening;
  Lead Management; Sales Management update.

PHASE 12 · UPDATED TO HTML v219, PART 3: M2D (30 Nov 2026)
  Partners > Partner assignments: a site visit or design job can go to a network partner or to a Boxkart designer (team login),
  and can be tied to an M2D, drawing or room order. The order page has "Assign a site visit or design work".
  Partners > My site work: the designer sees the jobs given to them, accepts, fills the site measurement and hands it in.
  Site measurement (survey.php): 1A site conditions once per job (building, readiness, work and installation) and 1B one card
  per room (sizes, condition, walls A to D with side and length, openings, service points, list of work). Site alerts are
  worked out from the answers (no lift above floor 2, restricted truck access, flooring or power not ready, shutdown).
  A visit or design job cannot be handed in without at least one room; the office approves it or sends it back.
  Client portal > Send a requirement: a material specification step (decide later, a Boxkart specification, or the client's own:
  carcass, shutter, finishes, edge band, hardware, handle, counter top, colour theme). It shows on the order for the office.
  Box picker (office order form and client portal): box construction, top and shutter opening are chosen per box and are
  written on the order line. They do not change the price.
  UPGRADE from phase 11: replace the files, then import database/phase12.sql once.

PHASE 13 · UPDATED TO HTML v219, PART 4: LEAD DESK AND SALES (30 Nov 2026)
  Job Work > Lead desk: open pipeline value, weighted forecast, win rate, due today or late, SLA breaches, no next step,
  untouched leads. Views: Workable, Needs a next step, Due today or late, SLA breached, Untouched, On hold, Won, Lost,
  Everything. Each lead has a score out of 100 (Hot, Warm, Cold), deal value, idle days, next step and owner.
  Tick leads to book a next step, reassign round-robin among the sales owners (Master > Staff) or put on hold.
  Capture inbox: login requests from the website appear on the Lead desk; Make a lead (owner given in turn, first call due
  today) or Dismiss. A request with the phone number of an open lead is linked to that lead instead.
  Master > Lead stages: each stage now has a chance of winning % used by the forecast and the score.
  Sales Management > Live from Boxkart: order value booked and money received against the month's sales master target, leads,
  win rate, orders by stage, pieces on the factory floor and a six-month table, all read from the software's own records.
  UPGRADE from phase 12: replace the files, then import database/phase13.sql once.
  (From phase 11 straight to 13: import phase12.sql first, then phase13.sql.)

PHASE 14 · OPENING PAGE AND PRICE LOCK (30 Nov 2026)
  The site address opens the public home page in the look of the HTML site: green banner, the five steps
  (Request login > See box prices > Select and order > Manufacture > Delivery), the ways to order, phone and WhatsApp buttons.
  The headline and introduction are edited in Customers > Public site. WhatsApp number: Settings > Company details.
  Flow: a visitor sees every box and price > Request a login > the request shows in Customers > Login requests and in Alerts >
  Approve creates the client and shows the client ID and password once > the client signs in at Login and orders.
  Boxes, prices, price adjustments and specifications can be changed by the super admin only. Other logins can look.
  UPGRADE from phase 13: replace the files, then import database/phase14.sql once (it only changes the two home page texts).

PHASE 15 · BOX PICTURES (30 Nov 2026)
  Every box and unit of HTML v219 (183 models) now has its real pictures: 2D drawing, 3D render, Open view and a 360° view
  that turns by itself and by dragging. They were rendered from the HTML and are kept in assets/boxpics (about 26 MB).
  Box / units & prices (catalogue.php): full-width page, group chips with counts, search, specification, a Pictures switch for
  all cards and a 2D / 3D / Open / 360° switch on each card. The same picture is on the client's box page and the office box page.
  A box the super admin adds later has no picture until its files are put in assets/boxpics as
  CODE-2d.svg, CODE-3d.webp, CODE-open.webp and CODE-r0.webp to CODE-r11.webp. Pictures show the standard size and colour.
  UPGRADE from phase 14: replace the files (this adds assets/boxpics). No SQL to import.

PHASE 16 · EXACT BOX PRICING (30 Nov 2026)
  Box prices now follow the HTML cost engine for every standard size with every construction and top:
  Groove-in (dado), Screw and dowel, Glued dowel and screw, Minifix cam connectors; Full top or Two top rails.
  Example BU-2S 800 x 720 x 560 Standard: 6,800 · groove-in 6,830 · glued dowel 6,810 · Minifix 7,140 · two top rails 6,250.
  The shutter opening does not change the price. Checked against the HTML on 350 random cases: all the same.
  Custom size (any width, height or depth that is not a standard size): read between the nearest standard sizes plus 5%
  (Settings value box_custom_pct). This is close to the HTML but not the same, because the HTML prices a custom size from its
  own sheet cutting: half the test cases are within 3%, nine in ten within 7%.
  Trade tier prices are rounded to the rupee. A price typed in the Box list keeps its ratio for the other constructions.
  UPGRADE from phase 15: replace the files, then import database/phase16.sql once.

NOT CARRIED OVER FROM THE HTML
  Room Planner drawing tool, 3D / 360 degree / AR box views and the 2D measured drawings (browser programs inside the HTML);
  production runs with the sheet optimiser, panel-level tracking and offcuts; Unit management and the detailed cost sheet of a box;
  Messages and chat, Enquiries, M2D slot booking, Material Mart ordering; the technician app and the partner app;
  the public site's extra pages and SEO texts. Each can be added as its own phase.

UPGRADING FROM PHASE 1 (you already imported b360.sql and have data)
  1. Take a backup of the database (phpMyAdmin > Export).
  2. Replace the files on the server with the files of this package. Keep your own config/config.php.
  3. phpMyAdmin > choose the database > Import > database/phase2.sql   (once only; it adds 7 tables and keeps all data)

UPGRADING FROM PHASE 2 (you already have phases 1 and 2 running)
  1. Take a backup of the database.
  2. Replace the files on the server with the files of this package. Keep your own config/config.php.
  3. phpMyAdmin > choose the database > Import > database/phase3.sql   (once only; it adds 6 tables, the material
     list of 39 materials with 128 thicknesses and options, and 3 trade tiers; it keeps all data)
  Coming from phase 1: import phase2.sql first, then phase3.sql.
  A new installation imports only database/b360.sql; it already contains phases 2 and 3.

NEEDS
  PHP 7.0 or newer (tested on PHP 8.3) with the pdo_mysql and mbstring extensions.
  MySQL 5.7+ or MariaDB 10.2+.

INSTALL (cPanel / shared hosting)
  1. Create a MySQL database and a database user; give the user all rights on that database.
  2. phpMyAdmin > choose the database > Import > database/b360.sql
  3. Upload every file and folder of this package to the site folder (for example public_html/b360).
  4. Open config/config.php and fill DB_HOST, DB_NAME, DB_USER, DB_PASS.
  5. Make the folder uploads/designs writable by PHP (755 is normally enough; 775 if uploads fail).
  6. Open the site. Sign in:   username  admin     password  Admin@123
  7. Change the password at once: Settings > Change password.
  8. Fill Settings > Company details (GSTIN, address). They print on every quotation, invoice, challan and GRN.

INSTALL (XAMPP, for testing)
  Copy the folder to C:\xampp\htdocs\b360, import database/b360.sql in phpMyAdmin,
  keep DB_USER 'root' and DB_PASS '' in config/config.php, open http://localhost/b360/

NGINX (Hostinger VPS and similar)
  The folders config, includes, database and uploads carry .htaccess files that block direct access on Apache.
  Nginx does not read .htaccess. Add this inside the server block:
      location ~ ^/(config|includes|database|uploads)/ { deny all; return 403; }
  After the import you can also delete the database folder from the server.

FOLDERS
  config/      config.php - database and application settings
  includes/    shared code: database, login, helpers, page header and footer, Job Work rules, Sales rules, documents
  assets/      css, js and the QR code library (MIT licence, file kept beside it)
  database/    b360.sql - the full database with the master lists, no demo transactions
  uploads/     design files attached to quotations (never served directly; downloaded through quotation_file.php)
  *.php        one file per screen, one *_action.php per module for saving

FIRST STEPS IN THE SOFTWARE
  Master   > check work types, rates, routes, staff names and pick lists.
  Leads    > + New Lead > Advance stage by stage > Won creates the client.
  Quotation> + Create Quotation > Approve > Open job card.
  Order Plan > Update stage.   Material > GRN and DC.   Quotation > DC list > Raise invoice.   Payments > Record receipt.
  Sales    > Sales master (create the month) > Sales records (add prospects and fill dates as steps happen).
  Quotes and invoices > Company details (bank, UPI) and Tax and GST first, then Create quotation > Submit >
             Mark accepted > Create invoice from it > Generate and send > Record a payment.
  Products and prices > Material rates (type the buy rates; sell rate empty = buy rate + markup) >
             Material library (markups, add brands) > Stock and purchases (record a purchase, then issue stock) >
             Trade tiers (give each client a tier).

UPDATE · 1 Dec 2026 (no SQL)
  Side menu: the main groups open and close, stay as you left them, and the menu keeps its place when a page opens.
  Client accounts: Send on WhatsApp, Send by email and Copy the message for a new or reset client login.
  Public home page: the five ways to order are tabs that change in place (Room planner, Box / units, Cutlist Pro,
  Upload design, M2D Project), each with its text, steps, Login and Request a login buttons and the auto-playing demo
  from the HTML (61 frames in assets/tour). The top menu has the same items as the HTML and changes the tab.
  Home page, lower part, as on the HTML: partner band, the full box grid with 2D / 3D / Open / 360°, Client account and
  How to get access, Plan your kitchen layouts, Our factory, How an order works, Visit us, FAQ, and a footer in columns.
  The fixed wording (FAQ, factory steps, machines, factory address) is in includes/site_content.php.

PHASE 17 · INSIDE OF THE BOX (1 Dec 2026)
  For each box the client or the office can change the inside, as in the HTML box studio: number of shelves (- / +),
  inside drawers (0 to 4) and the hanging rod. The price follows: each shelf and each inside drawer is priced from the
  HTML cost engine for that box, size and specification (BU-2S 800 x 720 x 560 Standard: one shelf 840, first inside
  drawer 1,574, each more 357). The rod is hardware and does not change the price. A drawing of the inside is shown.
  71 box models can be changed inside (not panels, corner units, sink and hob units, drawer units, appliance units);
  51 of them take inside drawers (not wall units, lofts, or boxes under 350 mm deep).
  The choice is written on the order line (order_lines.inside) and in its description.
  UPGRADE from phase 16: replace the files, then import database/phase17.sql once.

PHASE 18 · COSTING AND RATES (1 Dec 2026)
  Products and prices > Costing and rates: all 118 rates the box price is made from are in the table cost_rates and can be
  changed by the super admin: boards, back sheets and laminates per sheet, edge band per metre, hardware, factory work,
  packing and transport, yield, overheads and margin, and the per sq.ft rate card with the price mode (cost sheet / rate card).
  Recalculate box prices: works out every box price again from these rates and saves it in box_prices. It runs in the super
  admin's browser with the Boxkart pricing engine taken from the HTML (assets/engine/engine.html) and takes under a minute.
  Clients and staff always get prices from the table on the server, so a client cannot change a price.
  Checked: with the default rates the recalculation gives exactly the prices already in the table.
  UPGRADE from phase 17: replace the files, then import database/phase18.sql once.

PHASE 19 · CLIENT BOX UNITS PAGE AND BOX STUDIO (1 Dec 2026, no SQL)
  After login the client lands on Box Units (portal_units.php), laid out as in the HTML: project specification, pictures
  switch, sizes also in ft-in or inches, search; categories on the left; a card for every box with its stock code
  (BU-2S-ST/720-800-560), 2D / 3D / Open / 360° picture, H W D pickers, live price and Add to quote; the Quote panel on the
  right with lines, GST, total and Review and submit.
  Box studio (the popup on a card): standard or custom size, specification for this box only (all four with their price),
  joints, top, shutter opening, shelves, inside drawers, hanging rod, the inside drawing, price per box and per sq.ft,
  quantity and Add to quote. Every price is worked out on the server from the price table.
  The client menu is now Box Units, Room Planner, Cutlist Pro, Drawing Upload, M2D Project, Fixio, Track Orders.

PHASE 20 · FULL BOX STUDIO (1 Dec 2026, phase20.sql)
----------------------------------------------------
What is new
- Client > Box Units > "Open the box studio" now opens the same box studio as the HTML file:
  size, fronts, Minifix, box construction, shutter opening, look of the fronts, colours, handles,
  inside, all 16 specification lines for that one box, with Design / 2D / 3D / 360 pictures and a live price.
- "Add to quote" saves the box with its own specification. On the order it is stored in the table
  order_lines (sku, cfg_json, spec_json, price_src = studio, client_rate).
- Office > order page: a block "Boxes from the client's box studio" with the button
  "Check the studio prices". It works every price out again with the real rates and corrects any
  line that differs. An order cannot be approved until this is done.
- The client's browser receives selling rates only. Overhead and margin are never sent.
- If the studio cannot load in an old browser, the earlier simple studio opens instead.

New and changed files
- NEW  order_check.php, assets/engine/three.min.js, database/phase20.sql
- CHANGED  assets/engine/engine.html, assets/js/units.js, assets/css/site.css, portal_units.php,
  portal_unit_data.php, portal_action.php, portal_cart.php, order_view.php, order_action.php,
  includes/box_lib.php, includes/portal_lib.php, database/b360.sql

Install
- Upgrade: replace the files (keep config/config.php), then import database/phase20.sql once.
- Fresh: import only database/b360.sql.

PHASE 21 · CLIENT BOX UNITS PAGE = THE HTML PAGE (1 Dec 2026, phase21.sql)
--------------------------------------------------------------------------
What is new
- Client > Box Units is now the same page as the HTML file, run by the Boxkart engine (assets/engine):
  every card has 2D / 3D / Open / 360, size pickers and custom size, Fronts, Minifix, the
  specification summary, handle, handle position, shutter design, "Change the specification for
  this box", note for the factory, price build-up, price per sq.ft, dispatch days, quantity and
  Add to quote. The page also has the project specification, design models, search, units
  (mm / ft-in / inches), Tamil, several quotes, and the quote panel with pincode, delivery and GST.
- The quote in progress is saved in the table portal_drafts, so it opens the same on any device.
- "Review and submit" sends every line to the PHP cart, then the order is saved in orders and
  order_lines with its specification. The office price check from phase 20 applies.
- The menu links of that page open the PHP pages (Room Planner, Cutlist Pro, Track Orders ...).
- portal_units.php?simple=1 opens the earlier simple page. It also opens by itself if the engine
  cannot start.
- Fixed: edge-band rates for 0.5 mm and 0.8 mm were not passed to the pricing engine
  (includes/box_lib.php, box_rates_action.php). Run Box rates > Recalculate once if you changed them.

New and changed files
- NEW  database/phase21.sql
- CHANGED  portal_units.php, portal_action.php, portal_cart.php, box_rates_action.php,
  includes/box_lib.php, includes/portal_lib.php, assets/engine/engine.html, database/b360.sql

Install
- Upgrade: replace the files (keep config/config.php), then import phase20.sql (if not yet done)
  and phase21.sql, once each.
- Fresh: import only database/b360.sql.

PHASE 22 · CLIENT BOX UNITS PAGE TAKES ITS BOXES FROM MYSQL (1 Dec 2026, phase22.sql)
--------------------------------------------------------------------------------------
- The client Box Units page now reads the boxes table: a box set to Hidden disappears, a changed name,
  text or size limit shows, and the 13 boxes made with the HTML's Box builder are on the page (183 in all).
- Price master works on the client page: the % for everything, per specification level and per box.
  The office price check uses the same adjustments.
- New column boxes.model_json keeps the full definition of a builder-made box.
- Fixed: Gola handle price on the client page; rates of builder-made boxes on the client page.
- MIGRATION_TRACKER.txt lists every module with its status and what is missing.
- CHANGED: portal_units.php, portal_unit_data.php, order_check.php, order_view.php, includes/box_lib.php,
  assets/js/units.js, assets/engine/engine.html, database/b360.sql.  NEW: database/phase22.sql
- Upgrade: replace the files (keep config/config.php), import phase20.sql, phase21.sql, phase22.sql once
  each (skip the ones already imported). Fresh: import only database/b360.sql.

PHASE 23 · THE BOX BUILDER SAVES TO MYSQL (1 Dec 2026, phase23.sql)
-------------------------------------------------------------------
- Products and prices > Box builder (box_builder.php, super admin only) is the HTML's own Box builder.
  "Add the model to the catalog" and "Save and publish" store the box in MySQL: the boxes row with its full
  definition, one price row per standard size and specification level (worked out at once), and its
  pictures (2D, 3D, open, 12 frames for 360) in assets/boxpics. The folder must be writable by PHP.
- The new or changed box shows on the client Box Units page and on the public box page straight away.
- Changing a built-in box (name, text, category, hidden, sizes, limits) saves too. Removing a builder box
  hides it; it is never deleted because orders may hold it.
- Notes and photos of a box are kept in the new table engine_store.
- The tabs Cost management and Unit management of the builder are hidden for now: they are not connected
  to MySQL yet. Rates are edited in Costing and rates.
- Costing and rates > Recalculate now also covers builder-made boxes.
- NEW: box_builder.php, database/phase23.sql.  CHANGED: box_action.php, box_rates_action.php, box_rates.php,
  boxes.php, includes/header.php, includes/box_lib.php, assets/js/box_recalc.js, assets/engine/engine.html,
  database/b360.sql, MIGRATION_TRACKER.txt
- Upgrade: replace the files (keep config/config.php), import phase20 to phase23 .sql once each (skip the
  ones already imported). Fresh: import only database/b360.sql.

PHASE 24 · QUOTES IN TABLES, CHECKOUT, ESTIMATION / REVISION / QUOTATION / APPROVAL (1 Dec 2026, phase24.sql)
--------------------------------------------------------------------------------------------------------------
- The client's quotes on the Box Units page are stored in tables: portal_quotes, portal_quote_lines, portal_specs.
- "Review and submit" opens the HTML's own checkout. "Submit for Boxkart confirmation" saves the order in MySQL
  with every checkout field: company GSTIN, billing address, site contact, site address and pincode, needed-by
  date, PO number, payment terms, notes, box fitting, delivery charge, and CGST + SGST or IGST.
- The order then follows the steps of the HTML:
    office  > order page > Check the studio prices > Send the estimation   (BK-EST-yymmdd-nnn, /R2, /R3 ...)
    client  > order page > Accept the estimation, or Ask for a revision (at least 5 characters)
    office  > Send the quotation                                          (BK-QT-yymmdd-nnn)
    client  > Approve the quotation  -> the order is confirmed and the advance becomes due
- Orders the office creates itself keep the old "Approve the order" button.
- NEW: database/phase24.sql.  CHANGED: portal_units.php, portal_action.php, portal_order.php, order_view.php,
  order_action.php, includes/order_lib.php, includes/portal_lib.php, assets/engine/engine.html, database/b360.sql
- Upgrade: replace the files (keep config/config.php), import phase20 to phase24 .sql once each (skip the ones
  already imported). Fresh: import only database/b360.sql.

PHASE 25 · TRACK ORDERS AND SPECIFICATIONS AS IN THE HTML (1 Dec 2026, phase25.sql)
------------------------------------------------------------------------------------
- Client > Track Orders is the HTML's own screen (portal_units.php?pg=track): the order list with its filters,
  the 10-step bar, the next-step box, the estimation and quotation documents, the order summary and the history.
  It is filled from MySQL. Accept the estimation, Ask for a revision and Approve the quotation save in MySQL.
- After "Submit for Boxkart confirmation" the client lands on Track Orders with the new order open.
- Client > Specifications is the HTML's own page (portal_units.php?pg=specs). Saved specifications are stored in
  portal_specs.
- "Pay" and "Message Boxkart about this order" open the PHP order page. "Ask Boxkart to cancel" and "Request a change"
  are hidden: they are not connected yet.
- Orders made by the office, or sent before this phase, are on the PHP order list (portal_orders.php) only.
- NEW: database/phase25.sql.  CHANGED: portal_units.php, portal_action.php, includes/portal_lib.php,
  assets/engine/engine.html, database/b360.sql
- Upgrade: replace the files (keep config/config.php), import phase20 to phase25 .sql once each (skip the ones
  already imported). Fresh: import only database/b360.sql.

PHASE 26 · PAY WINDOW, CANCEL REQUEST, CHANGE REQUEST, PAYMENTS AND QUOTATIONS PAGES (1 Dec 2026, phase26.sql)
---------------------------------------------------------------------------------------------------------------
- Track Orders > Pay opens the HTML's pay window (UPI QR, bank transfer, card). The reported payment is saved in
  order_payments as "To check"; the office confirms it in Payments as before.
  Fill Settings: company_upi, company_bank, company_ifsc, so the window shows Boxkart's UPI ID and bank account.
- Track Orders > Ask Boxkart to cancel saves the request; the office sees it at the top of the order page.
- Track Orders > Request a change saves the new sizes / quantities and the note in order_changes. On the order page
  the office presses "Agree and change the order" (the lines and the total are changed) or "Decline" with a note.
  The client can withdraw an open request.
- Client > Payments and Quotations are the HTML's own pages (portal_units.php?pg=payments, ?pg=quotes).
- NEW: database/phase26.sql.  CHANGED: portal_units.php, portal_action.php, order_action.php, order_view.php,
  includes/portal_lib.php, assets/engine/engine.html, database/b360.sql
- Upgrade: replace the files (keep config/config.php), import phase20 to phase26 .sql once each (skip the ones
  already imported). Fresh: import only database/b360.sql.

PHASE 27 · CHAT, SUPPORT TICKETS AND INVOICES FOR THE CLIENT (2 Dec 2026, phase27.sql)
---------------------------------------------------------------------------------------
- Client > Chat and Support are the HTML's own pages (portal_units.php?pg=chat, ?pg=support). What the client
  writes is stored in portal_threads and portal_messages. "Message Boxkart about this order" opens the order's thread.
- Office > Orders > Messages (messages.php): every chat and ticket, unread count, reply, ticket status.
- Client > Invoices is the HTML's own page (portal_units.php?pg=invoices). An order gets its proforma invoice
  number when it is confirmed (PI/2026-27/0001) and its tax invoice number when it is dispatched (INV/2026-27/0001).
- File attachments in chat and tickets are not stored yet. Team logins and New Project are not connected yet.
- NEW: messages.php, database/phase27.sql.  CHANGED: portal_units.php, portal_unit_data.php, portal_action.php,
  includes/portal_lib.php, includes/header.php, includes/auth.php, assets/engine/engine.html, database/b360.sql
- Upgrade: replace the files (keep config/config.php), import phase20 to phase27 .sql once each (skip the ones
  already imported). Fresh: import only database/b360.sql.

PHASE 28 · CLIENT TEAM LOGINS; BUILDER TABS COST MANAGEMENT AND UNIT MANAGEMENT (2 Dec 2026, phase28.sql)
----------------------------------------------------------------------------------------------------------
- Client > Team (portal_units.php?pg=team) is the HTML's own page. The firm's own login adds a person with a role;
  the login ID (for example BK-1002-2) and a temporary password are shown once. New password, turn off / on and
  change of role work. The person signs in on the normal client login page and must set a password first.
  Roles: super admin (everything), admin (no team), designer (no payment, no team), site engineer (Track Orders,
  chat, support; amounts hidden), viewer (reads only). The server checks the role on every action.
- Box builder: the tabs Cost management and Unit management are open. Cost management saves the costing sheet to
  the rates table, and the overheads and the unit rates to engine_store. After a rate change, press Recalculate in
  Costing and rates. Client prices and the office price check use the changed unit rates at once.
- NEW: database/phase28.sql.  CHANGED: portal_units.php, portal_action.php, portal_password.php, portal_logout.php,
  box_builder.php, box_action.php, box_rates_action.php, order_view.php, includes/portal_lib.php,
  includes/box_lib.php, assets/js/box_recalc.js, assets/js/units.js, assets/engine/engine.html, database/b360.sql
- Upgrade: replace the files (keep config/config.php), import phase20 to phase28 .sql once each (skip the ones
  already imported). Fresh: import only database/b360.sql.

PHASE 29 · ROOM PLANNER AND NEW PROJECT FOR THE CLIENT (2 Dec 2026, phase29.sql)
---------------------------------------------------------------------------------
- Client > Room Planner (portal_units.php?pg=rooms) is the HTML's own planner: start a room, set its size, walls,
  doors and windows, use a suggested layout or place boxes wall by wall, see it in Plan / Wall 2D / 3D, and add
  the room to the quote. The quote is ordered through the same checkout and steps as Box Units.
- Client > New Project (portal_units.php?pg=project) is the HTML's five-step wizard. It creates the project, its
  quote and its rooms.
- Rooms and projects are stored in portal_rooms and portal_projects and open the same on any device.
- A piece the Room Planner fits to a wall (a filler across a run) may be outside the catalogue size range; the
  server accepts it within 10 to 6000 mm and the office price check still applies.
- NEW: database/phase29.sql.  CHANGED: portal_units.php, includes/portal_lib.php, assets/engine/engine.html,
  database/b360.sql
- Upgrade: replace the files (keep config/config.php), import phase20 to phase29 .sql once each (skip the ones
  already imported). Fresh: import only database/b360.sql.

PHASE 30 · DRAWING UPLOAD AND M2D BOOKING AS IN THE HTML (2 Dec 2026, no SQL)
-----------------------------------------------------------------------------
- Client > Drawing Upload (portal_units.php?pg=drawing) is the HTML's own page. "Send to Boxkart" creates a drawing
  request in Orders with the real files (uploads/orders) and the areas the client entered. The office prices it on
  the order form and sends the estimation; the client accepts, asks for a revision, and approves the quotation on
  the Quotations page. After approval the client opens the order to pay.
- Client > M2D Project (portal_units.php?pg=m2d) is the HTML's own booking page. The booking is saved as an M2D
  request with the visit day. The visit fee is not collected online yet.
- No database change in this phase.
- CHANGED: portal_units.php, portal_action.php, includes/portal_lib.php, assets/engine/engine.html
- Cutlist Pro for the client is still the request form.

PHASE 31 · CUTLIST PRO FOR THE CLIENT (2 Dec 2026, phase31.sql)
---------------------------------------------------------------
- Client > Cutlist Pro (portal_units.php?pg=cutlist) is the HTML's own page: boards, panels with sizes, quantity,
  grain and edge bands, import from a quote / room / file / pasted rows. The list being worked on is saved in
  portal_cutlists.
- "Send to Homik for a quotation" creates a cutlist request in Orders with the whole panel list. On the order page
  the office sees the boards and panels and can download them as CSV, prices the request on the order form and
  sends the estimation. The client follows the same steps as for a drawing request, on the Quotations page.
- NEW: database/phase31.sql.  CHANGED: portal_units.php, portal_action.php, order_view.php, includes/portal_lib.php,
  includes/order_lib.php, assets/engine/engine.html, database/b360.sql
- Upgrade: replace the files (keep config/config.php), import phase20 to phase29 and phase31 .sql once each (skip
  the ones already imported; there is no phase30.sql). Fresh: import only database/b360.sql.

PHASE 32 · OFFICE: BUILD THE QUOTE WITH BOX UNITS, NEW ORDER IN A CLIENT'S NAME, QUOTATION WORKFLOW (2 Dec 2026, no SQL)
-------------------------------------------------------------------------------------------------------------------------
- Order page (under review or revision asked) > "Build the quote with Box Units": the office picks boxes or plans a
  room on the same screens the client uses, with the real rates. "Review and submit" puts the lines on the order.
  These lines need no price check. Use it to price a drawing, M2D or cutlist request, or to change an order.
- Orders > New order with Box Units: choose a client, build the quote, and the order is created under review.
- Orders > Quotation workflow: every order between submission and confirmation, by step, with what is next.
- OFFICE_COMPARISON.txt lists the HTML's 77 admin screens against the PHP software.
- No database change. NEW: order_quote.php, order_flow.php, OFFICE_COMPARISON.txt.
  CHANGED: order_action.php, order_view.php, includes/header.php, assets/engine/engine.html

PHASE 33 · M2D SLOTS (2 Dec 2026, phase33.sql)
-----------------------------------------------
- Orders > M2D slots (m2d_slots.php): measurement visits day by day. Confirm a visit (who will measure), move it to
  another day and time, note the visit fee and mark it received, mark the site as measured. Settings on the same
  screen: teams out at one time, hours one visit blocks, the fee for each of the three zones.
- The client's M2D booking page shows free times counted over every client's bookings, with these settings. The
  server refuses a time that is already full. Client > M2D Slots shows the visit and its steps.
- NEW: m2d_slots.php, database/phase33.sql.  CHANGED: portal_units.php, portal_action.php, includes/portal_lib.php,
  includes/order_lib.php, includes/header.php, includes/auth.php, assets/engine/engine.html, database/b360.sql
- Upgrade: replace the files (keep config/config.php), import phase33.sql once (phases 20 to 29 and 31 must already
  be imported; there is no phase30.sql or phase32.sql). Fresh: import only database/b360.sql.

PHASE 34 · MATERIAL ORDERS (2 Dec 2026, phase34.sql)
-----------------------------------------------------
- Client: Material Mart now opens on the HTML's own pages (all materials and one page per type; list and cards
  view; thickness or option, colour, quantity, rate; My material list; delivery note; Send order request;
  My material orders). The catalogue is the PHP materials library; only selling rates reach the browser, and the
  server reads the rates again when the list is sent. It is open only when "Material Mart for clients" is turned
  on in What clients see (off by default, as in the HTML).
- Office: Orders > Material orders (order_mart.php): items, total incl. GST, status, reply to the client.
- M2D: the client's "Cancel the booking" is now saved (it was lost on reload in phase 33).
- NEW: order_mart.php, database/phase34.sql.  CHANGED: portal_units.php, portal_action.php,
  includes/portal_lib.php, includes/header.php, assets/engine/engine.html, database/b360.sql
- Upgrade: replace the files (keep config/config.php), import phase33.sql if not yet imported, then phase34.sql
  once. Fresh: import only database/b360.sql.

PHASE 35 · SUPER ADMIN DASHBOARD AND MESSAGE ATTACHMENTS (2 Dec 2026, phase35.sql)
-----------------------------------------------------------------------------------
- Super admin dashboard (dashboard_super.php): the HTML's page with MySQL figures. The super admin lands on it
  after login; other roles still land on Dashboard. The month target comes from Sales management > Sales master.
- Chat and Support: files the client attaches are now stored (PDF, JPG, PNG, WEBP, XLSX, XLS, CSV, DWG, DXF, up to
  UPLOAD_MAX_MB each, 8 per message). The client and the office download them from the message.
- NEW: dashboard_super.php, database/phase35.sql.  CHANGED: login.php, messages.php, order_file.php,
  portal_file.php, portal_units.php, portal_action.php, includes/portal_lib.php, includes/header.php,
  includes/auth.php, assets/engine/engine.html, database/b360.sql
- Upgrade: replace the files (keep config/config.php), import phase33.sql, phase34.sql, phase35.sql once each, in
  that order, skipping any already imported. Fresh: import only database/b360.sql.
- If a client page shows HTTP 500 after an upgrade, a phase SQL file has not been imported.

FACTORY COMPARISON (2 Dec 2026, no code change, no SQL)
--------------------------------------------------------
- FACTORY_COMPARISON.txt: the ten HTML factory screens against the PHP ones, feature by feature.
- Result: the HTML factory works panel by panel, the PHP factory box by box. Two screens are missing
  (Production = sheet-wise cutting, and Job cards for box orders). The file ends with the steps to close the gap.

PHASE 36 · FACTORY STEP 1: PRODUCTION PLANNING ON THE HTML SCREEN (2 Dec 2026, phase36.sql)
--------------------------------------------------------------------------------------------
- Production and delivery > Production Planning (panels) (factory.php): the HTML's own Production Planning
  screen with MySQL orders. Open project shows every box with drawing, materials and label; the documents
  (Design files, Box details, Material list, Box packing list, Drawings) open as in the HTML.
- The first time an order opens there, its job card and every panel are stored: prod_jobs, prod_panels.
- Shown: orders in production, at sign-off or ready to dispatch that were placed on the Box Units screens.
  Older orders stay on the present screens and are named in the top bar.
- The present factory screens (prod_plan.php, prod_update.php, packing.php …) are unchanged and still used.
- NEW: factory.php, factory_action.php, includes/factory_lib.php, database/phase36.sql, FACTORY_COMPARISON.txt
  CHANGED: includes/init.php, includes/header.php, includes/auth.php, assets/engine/engine.html, database/b360.sql
- Upgrade: replace the files (keep config/config.php), import phase33 to phase36 .sql once each, in order,
  skipping any already imported. Fresh: import only database/b360.sql.

PHASE 37 · FACTORY STEP 2: SCANNING ON THE HTML SCREEN (2 Dec 2026, phase37.sql)
---------------------------------------------------------------------------------
- factory.php?tab=prod: the HTML's own Production Update screen with MySQL orders: job card, Scan station,
  Panel tracking, the supervisor's step by hand, production documents.
- Every scan is a row in prod_scans. The box progress is carried to the present screens (order_pieces) and the
  order moves to Supervisor sign-off when every panel is packed.
- Closed until later steps: Plan a run, Runs, Offcuts, Problems, the Loading station.
- NEW: database/phase37.sql.  CHANGED: factory.php, factory_action.php, includes/factory_lib.php,
  assets/engine/engine.html, database/b360.sql
- Upgrade: replace the files (keep config/config.php), import phase33 to phase37 .sql once each, in order,
  skipping any already imported. Fresh: import only database/b360.sql.

PHASE 38 · FACTORY STEP 3: RUNS, SHEETS, OFFCUTS (2 Dec 2026, phase38.sql)
---------------------------------------------------------------------------
- Production Update > Plan a run, Runs, Offcuts are open. factory.php?tab=sheets is the HTML's Production
  screen (sheet-wise cutting, sheet scan with machine).
- Tables: prod_runs, prod_run_orders, prod_offcuts, prod_part_sizes.
- The sheet layouts are worked out by the engine in the browser from the run's orders, the sheet size of the
  costing sheet and the offcuts; they are not stored.
- NEW: database/phase38.sql.  CHANGED: factory.php, factory_action.php, includes/factory_lib.php,
  assets/engine/engine.html, database/b360.sql
- Upgrade: replace the files (keep config/config.php), import phase33 to phase38 .sql once each, in order,
  skipping any already imported. Fresh: import only database/b360.sql.

PHASE 39 · FACTORY STEP 4: PACKING AND SIGN-OFF (2 Dec 2026, phase39.sql)
--------------------------------------------------------------------------
- factory.php?tab=oppack: the HTML's Packing screen (scan each panel into its box, mark packing completed,
  box label). factory.php?tab=psign: the HTML's Supervisor sign-off.
- Table: prod_box_done. The sign-off moves the order to Ready to dispatch exactly as the present page does.
- NEW: database/phase39.sql.  CHANGED: factory.php, factory_action.php, includes/factory_lib.php,
  assets/engine/engine.html, database/b360.sql
- Upgrade: replace the files (keep config/config.php), import phase33 to phase39 .sql once each, in order,
  skipping any already imported. Fresh: import only database/b360.sql.

PHASE 40 · FACTORY STEP 5: JOB CARDS, ALLOCATION, LABELS, PROBLEMS (2 Dec 2026, phase40.sql)
---------------------------------------------------------------------------------------------
- factory.php?tab=jobs (Job cards) and factory.php?tab=trace (Labels and scan): the HTML's own screens.
  Problems and Report a problem are open in Production Update.
- Tables: prod_job_log, prod_alloc, prod_alloc_scans, prod_excess, prod_issues, prod_issue_log; prod_jobs has
  ten more columns.
- Each role sees the factory screens the HTML gives it (see FACTORY_COMPARISON.txt, step E).
- NEW: database/phase40.sql.  CHANGED: factory.php, factory_action.php, includes/factory_lib.php,
  assets/engine/engine.html, database/b360.sql
- Upgrade: replace the files (keep config/config.php), import phase33 to phase40 .sql once each, in order,
  skipping any already imported. Fresh: import only database/b360.sql.

PHASE 41 · FACTORY STEP 6, PART 1: DISPATCH (2 Dec 2026, no SQL)
-----------------------------------------------------------------
- factory.php?tab=dispatch: the HTML's Dispatch screen. A load is saved with the same records as the present
  Dispatch page; both pages show the same loads. Rule kept from PHP: the full balance must be in before a load
  leaves (the HTML lets it leave after the advance).
- The factory screens now check the role themselves, so a dispatch login opens factory.php and sees only Dispatch.
- CHANGED: factory.php, factory_action.php, includes/factory_lib.php, includes/auth.php, assets/engine/engine.html
- Upgrade: replace the files (keep config/config.php). No new SQL in this phase; phase33 to phase40 .sql must be
  imported. Fresh: import only database/b360.sql.

PHASE 42 · FACTORY STEP 6, PART 2: SITE WORK AND SITE READY (3 Dec 2026, phase42.sql)
--------------------------------------------------------------------------------------
- factory.php?tab=fit: the HTML's Site work screen (receive a load, damaged or short, replacements, boxes fixed,
  fitting documents), saved with the same records as the present Site work page.
- Client > Track Orders: the "site is ready" form is saved (eleven site_* columns in orders). Dispatch shows it.
- Job card tabs Site inward and Installation are stored per panel (prod_panel_site).
- NEW: database/phase42.sql.  CHANGED: factory.php, factory_action.php, portal_action.php, portal_units.php,
  includes/factory_lib.php, includes/order_lib.php, includes/portal_lib.php, assets/engine/engine.html,
  database/b360.sql
- Upgrade: replace the files (keep config/config.php), import phase33 to phase40 .sql and phase42.sql once each,
  in order, skipping any already imported (there is no phase41.sql). Fresh: import only database/b360.sql.

PHASE 43 · DESIGN CHECK ON THE HTML SCREEN, ENQUIRIES (3 Dec 2026, phase43.sql)
--------------------------------------------------------------------------------
- factory.php?tab=dcheck: the HTML's Design check (boxes with HSN and room position, drawings, automatic checks,
  six ticks, release, query), saved with the same records as the present Design check page.
- Enquiries: public form enquiry.php ("Talk to us", linked from the home page and the site header) and the office
  screen Customers > Enquiries (enquiries.php) with status, note and CSV. Counted on the Super admin dashboard.
- NEW: enquiry.php, enquiries.php, database/phase43.sql.  CHANGED: factory.php, factory_action.php,
  public_action.php, home.php, dashboard_super.php, includes/factory_lib.php, includes/portal_lib.php,
  includes/header.php, includes/auth.php, assets/engine/engine.html, database/b360.sql
- Upgrade: replace the files (keep config/config.php), import phase33 to phase40, phase42 and phase43 .sql once
  each, in order, skipping any already imported. Fresh: import only database/b360.sql.

PHASE 44 · WHAT CLIENTS SEE, PUBLIC SITE, DEMO VIDEOS (3 Dec 2026, phase44.sql)
--------------------------------------------------------------------------------
- Customers > What clients see: the HTML's list (box views, ways of ordering, order page, documents), with a
  default for every client and a change for any one client (pick the client in "Settings for").
- Customers > Public site: Material Mart on the home page / in the client login, box prices and Material Mart
  rates before login, and the home page headline and introduction (moved here from What clients see).
- Settings > Demo videos (super admin): a YouTube, Vimeo or .mp4 link per module, starting with https://.
  The client sees them at portal_units.php?pg=howto ("How it works and demos").
- NEW: public_site.php, demo_videos.php, database/phase44.sql.  CHANGED: client_see.php, portal_units.php,
  includes/portal_lib.php, includes/header.php, includes/auth.php, crm_action.php, assets/engine/engine.html,
  database/b360.sql
- Upgrade: replace the files (keep config/config.php), import phase33 to phase40, phase42, phase43 and
  phase44 .sql once each, in order, skipping any already imported. Fresh: import only database/b360.sql.

PHASE 45 · COMPANY DOCUMENTS, PARTNERS AND FIXIO COMPARED WITH THE HTML (3 Dec 2026, no SQL)
--------------------------------------------------------------------------------
- New file PARTNERS_FIXIO_COMPARISON.txt: 25 office screens compared field by field.
- Create quotation / Create invoice: "Project or order" offers the orders to pick (a name can still be typed).
- CHANGED: com_edit.php. No database change. Upgrade: replace the files (keep config/config.php).

PHASE 46 · PARTNERS: REGISTRATION DESK, ASSIGNMENTS AND PARTNERS ON THE HTML'S OWN SCREENS (3 Dec 2026, phase46.sql)
--------------------------------------------------------------------------------
- Partners > Registration desk, Partner assignments, Partners now open the HTML's own screens; every change is
  saved to MySQL at once (the top bar says "Saved in the database").
- Until the partner login is built, an approved partner is made active with "Mark activated by the office".
- The public form partner_join.php asks four more details (WhatsApp, work location, skills, portfolio link).
- Boxkart designers' page My site work understands "Changes asked" and writes to the assignment timeline.
- NEW: includes/partner_engine.php, database/phase46.sql.  CHANGED: partner_desk.php, partner_jobs.php,
  partners.php, partner_action.php, partner_join.php, public_action.php, design_work.php, survey.php,
  dashboard_super.php, includes/fx_lib.php, assets/engine/engine.html, database/b360.sql
- Upgrade: replace the files (keep config/config.php), import phase33 to phase40, phase42, phase43, phase44 and
  phase46 .sql once each, in order, skipping any already imported (there is no phase41 or phase45 .sql).
  Fresh: import only database/b360.sql.

PHASE 47 · PARTNERS: PARTNER LOGIN AND FULL REGISTRATION (3 Dec 2026, phase47.sql)
--------------------------------------------------------------------------------
- Public pages: partner_join.php (full registration with photo, work samples, documents), partner_status.php
  (Check my registration), partner_login.php (log in / activate). Linked from the home page.
- partner_app.php: the partner's own app (HTML screens): accept, start, upload, measurements, QC checklist,
  submit, messages, fees, profile.
- Registration desk: after Approve, send the activation link (WhatsApp or email button) or read out the ID and code.
- The folder uploads/partners must be writable by PHP (it is made automatically if uploads/ is writable).
- NEW: partner_login.php, partner_logout.php, partner_status.php, partner_app.php, partner_app_action.php,
  partner_file.php, database/phase47.sql.  CHANGED: partner_join.php, public_action.php, home.php,
  includes/fx_lib.php, includes/partner_engine.php, assets/engine/engine.html, database/b360.sql
- Upgrade: replace the files (keep config/config.php), import phase46.sql and then phase47.sql once each
  (after the earlier phases). Fresh: import only database/b360.sql.

PHASE 48 · FIXIO: NINE OFFICE SCREENS ON THE HTML'S OWN SCREENS (3 Dec 2026, phase48.sql)
--------------------------------------------------------------------------------
- Fixio > Dashboard, Work orders, Schedule, Service requests, Warranty and AMC, Teams and technicians,
  Sub-contractors, Project P&L, Partner desk open the HTML's own screens from MySQL.
- Opening a work order, or "+ New work order", goes to the present PHP pages (next step).
- A new PIN is shown once in the green message at the top right: note it before leaving the page.
- By-hand entries: "+ Request by phone", "+ Add a cover", "+ Register a partner" in the top bar (fx_add.php).
- NEW: includes/fixio_engine.php, fx_engine_action.php, fx_add.php, database/phase48.sql.
  CHANGED: fixio.php, fx_orders.php, fx_schedule.php, fx_requests.php, fx_warranty.php, fx_teams.php,
  fx_partners.php, fx_subs.php, fx_pnl.php, includes/fx_lib.php, assets/engine/engine.html, database/b360.sql
- Upgrade: replace the files (keep config/config.php), import phase46, phase47 and phase48 .sql once each, in
  order, skipping any already imported. Fresh: import only database/b360.sql.

PHASE 49 · FIXIO: THE WORK ORDER ON THE HTML'S OWN SCREEN (3 Dec 2026, phase49.sql)
--------------------------------------------------------------------------------
- Fixio > Work orders > Open shows the work order on the HTML screen: payment, work order form (status, charge,
  date, team, technician, supervisor, inspector), booking details, completion report.
- "Open them ›" at the foot of a work order goes to the earlier page for the schedule and quotation, daily
  progress, sub-contract and expenses. "← Work order screen" there comes back.
- "+ New work order" is the HTML's short form; "+ Full booking form" in the top bar is PHP's 5-part form.
- NEW: database/phase49.sql.  CHANGED: fx_engine_action.php, fx_action.php, fx_order_view.php,
  includes/fixio_engine.php, includes/fx_lib.php, assets/engine/engine.html, database/b360.sql
- Upgrade: replace the files (keep config/config.php), import phase46 to phase49 .sql once each, in order,
  skipping any already imported. Fresh: import only database/b360.sql.

PHASE 50 · FIXIO: THE WHOLE WORK ORDER ON THE HTML'S OWN SCREEN (3 Dec 2026, phase50.sql)
--------------------------------------------------------------------------------
- A work order now has, on the same screen: schedule and quotation, daily progress with photos, sub-contract
  (offer, claims, payments), expenses with bills. "Open them" is gone; old links arrive on the new screen.
- "Record the acceptance" (under Schedule and quotation) is for a customer who agreed by phone.
- The folder uploads/fixio must be writable by PHP (photos and bills).
- NEW: database/phase50.sql.  REMOVED: includes/fx_order_more.php.  CHANGED: fx_order_view.php and fx_quote.php
  (now redirects), fx_engine_action.php, fx_job_action.php, fxp.php, includes/fx_lib.php,
  includes/fixio_engine.php, assets/engine/engine.html, database/b360.sql
- Upgrade: replace the files (keep config/config.php; delete includes/fx_order_more.php), import phase46 to
  phase50 .sql once each, in order, skipping any already imported. Fresh: import only database/b360.sql.

HOW MUCH IS DONE (estimate, 3 Dec 2026): about 87% done, 13% left.
  Left: Fixio client and public pages, technician app, Room Planner record for site visits, the HTML's
  Quotations screen and assisted submission, client dashboard as in the HTML, prices worked out on the server,
  WhatsApp and alerts, and testing on your server, PHP 7.0 and phone.


PHASE 51 · FIXIO: THE CLIENT'S FIXIO AND THE PUBLIC FIXIO PAGE (3 Dec 2026, phase51.sql)
- Client: Fixio in the client menu opens the HTML's own Fixio page (portal_units.php?pg=fixio). Every action is
  checked and saved by portal_fx_action.php; a client reaches only their own jobs; no cost figure is sent.
- Public: service.php has Book an installation, Track my job and Become a Fixio partner.
- NEW: database/phase51.sql, portal_fx_action.php, portal_fx_file.php.  CHANGED: service.php, portal_units.php,
  portal_fixio.php, portal_fixio_book.php, portal_fx.php (redirects), portal_action.php, public_action.php,
  includes/fx_lib.php, includes/portal_lib.php, assets/engine/engine.html.
- Upgrade: replace the files (keep config/config.php), import database/phase51.sql once (after phases 1 to 50).
  Fresh: import only database/b360.sql.
- Overall estimate after this phase: about 90% done, 10% left.


PHASE 52 · FIXIO: TECHNICIAN APP AND FIXIO PARTNER APP (3 Dec 2026, phase52.sql)
- Technician: fxt_login.php (technician ID like FXT-001 + the PIN made on the Fixio Teams screen), then fxt.php.
- Fixio partner firm: fxp_login.php (partner ID like FXP-101 + PIN), then fxp.php (now the HTML's own screen).
- Location sharing works only on https (a browser rule). Without it the step is saved as "location not shared".
- NEW: database/phase52.sql, fxt_login.php, fxt.php, fxt_action.php, fxt_file.php, fxt_logout.php, fxp_file.php.
  CHANGED: fxp.php, fxp_action.php, fx_engine_action.php, service.php, portal_units.php, includes/fx_lib.php,
  includes/fixio_engine.php, includes/portal_lib.php, assets/engine/engine.html.
- Upgrade: replace the files (keep config/config.php), import database/phase52.sql once (after phases 1 to 51).
  Fresh: import only database/b360.sql.
- Overall estimate after this phase: about 92% done, 8% left.


PHASE 53 · SITE VISIT: STEP 1 AND THE ROOM PLANNER RECORD (4 Dec 2026, phase53.sql)
- Partner's app: a site visit or design job now has Step 1 (initial site measurement) and Step 2 (Room Planner).
- Office: Partner assignments shows both, with a read-only planner view; approval adds the rooms to the client.
- NEW: database/phase53.sql.  CHANGED: partner_app_action.php, partner_action.php, partner_app.php,
  includes/fx_lib.php, includes/partner_engine.php, assets/engine/engine.html.
- Upgrade: replace the files (keep config/config.php), import database/phase53.sql once (after phases 1 to 52).
  Fresh: import only database/b360.sql.
- Overall estimate after this phase: about 94% done, 6% left.


PHASE 54 · ASSISTED SUBMISSION (4 Dec 2026, phase54.sql)
- Orders → Assisted submission (assist.php): choose a client and what to prepare; the client's own pages open
  in assisted mode. End the session with the button on the bar. Only the super admin and admins.
- NEW: database/phase54.sql, assist.php, assist_action.php.  CHANGED: portal_action.php, portal_fx_action.php,
  portal_units.php, portal_logout.php, portal_password.php, logout.php, includes/portal_lib.php,
  includes/auth.php, includes/header.php, assets/engine/engine.html.
- Upgrade: replace the files (keep config/config.php), import database/phase54.sql once (after phases 1 to 53).
  Fresh: import only database/b360.sql.
- Overall estimate after this phase: about 95% done, 5% left.


PHASE 55 · OFFICE QUOTATIONS SCREEN (4 Dec 2026, no SQL)
- Orders → Quotations (quotations.php). NEW: quotations.php. CHANGED: includes/header.php, includes/auth.php.
- Upgrade: replace the files (keep config/config.php). No SQL in this phase. Fresh: import only database/b360.sql.
- Overall estimate after this phase: about 96% done, 4% left.


PHASE 56 · CLIENT DASHBOARD AS IN THE HTML (4 Dec 2026, no SQL)
- The client's Dashboard is the HTML's own page. CHANGED: portal.php (redirect), portal_units.php,
  includes/portal_lib.php, includes/order_lib.php, assets/engine/engine.html.
- Upgrade: replace the files (keep config/config.php). No SQL in this phase. Fresh: import only database/b360.sql.
- Overall estimate after this phase: about 97% done, 3% left.


PHASE 57 · COST FIGURES KEPT OUT OF THE CLIENT'S BROWSER (4 Dec 2026, no SQL)
- Every screen now loads the engine through assets/engine/e.php. A client gets a copy with selling rates only.
- NEW: assets/engine/e.php, assets/engine/.htaccess, uploads/cache/index.php.
  CHANGED: includes/box_lib.php, portal_unit_data.php, portal_units.php, fxp.php, fxt.php, partner_app.php,
  box_builder.php, factory.php, order_quote.php, order_view.php, includes/fixio_engine.php,
  includes/partner_engine.php.
- SERVER: the folder uploads/cache must be writable by the web server (like uploads/orders).
- SERVER: assets/engine/engine.html must not be served directly. Apache uses the .htaccess file in that folder.
  On Nginx add, inside the server block (adjust the path if the software is in a sub-folder):
      location = /assets/engine/engine.html { deny all; return 403; }
  Check after installing: opening  https://your-site/assets/engine/engine.html  must give "403 Forbidden".
- Upgrade: replace the files (keep config/config.php). No SQL in this phase. Fresh: import only database/b360.sql.
- Overall estimate after this phase: about 98% done, 2% left.


PHASE 58 · TEAM ALERTS AND WHATSAPP MESSAGES (4 Dec 2026, phase58.sql)
- Alerts now lists what just happened, with WhatsApp buttons. Add each person's mobile in Team logins.
- NEW: database/phase58.sql.  CHANGED: alerts.php, order_view.php, portal_action.php, portal_fx_action.php,
  service.php, partner_join.php, partner_app_action.php, includes/alert_lib.php, includes/fx_lib.php,
  includes/header.php.
- Upgrade: replace the files (keep config/config.php), import database/phase58.sql once (after phase 54;
  phases 55 to 57 have no SQL). Fresh: import only database/b360.sql.
- Overall estimate after this phase: about 99% done, 1% left.


PHASE 59 · ROOM PLANNER STEP FOR Boxkart'S OWN DESIGNERS (4 Dec 2026, no SQL)
- A designer: Partners → My site work → Open my work app.
- NEW: design_work_app.php.  CHANGED: design_work.php, partner_app_action.php, partner_file.php, includes/fx_lib.php.
- Upgrade: replace the files (keep config/config.php). No SQL in this phase. Fresh: import only database/b360.sql.
- SQL to have imported by now, in order: phase 1 ... phase 54, then phase 58 (55, 56, 57, 59 have none).
- The conversion steps are finished. What is still partly different from the HTML is listed at the end of
  MIGRATION_TRACKER.txt. Before go-live: test on the real server, PHP 7.0 and a phone.



FAVICON (8 Dec 2026, no SQL)
- The Boxkart logo of the home page is now the browser tab icon on every page: assets/favicon.svg.
  CHANGED: includes/portal_lib.php, includes/partner_engine.php, includes/fixio_engine.php, factory.php, portal_units.php,
  fxp.php, fxt.php, design_work_app.php, partner_app.php, order_quote.php, box_builder.php. NEW: assets/favicon.svg.

UPGRADE TO BOXKART (phase 60, 17 Dec 2026)
- Replace the files, keep config/config.php. There is no SQL file for this step.
- Sign in as super admin, open Settings > Data & backup > Rename records to Boxkart, take a database backup,
  then press the button once. It renames the saved B360- numbers and client logins to BK-.
- Clients can sign in with the old B360- ID or the new BK- ID.

PHASE 61 (17 Dec 2026) · Material master
- Upgrade: replace the files, keep config/config.php, then import database/phase61.sql once (after phase 58).
  It has 5 statements; in a tool that runs one statement at a time, run its 5 blocks one by one.
- Then open Purchasing & stock > Material master once: it brings every material in by itself.
- Fresh install: only b360-full.sql (140 tables, 1650 columns).

PHASE 62 (17 Dec 2026) · engine v266
- Upgrade: replace the files (keep config/config.php), import database/phase62.sql (one statement; it sets the
  advance for new orders to 80%. Skip it to stay on 50%).
- Then sign in as super admin and press Costing and rates > Recalculate box prices once.
- uploads/cache must be writable (the client's copy of the engine is rebuilt there on the first visit).
- Upgrade order of SQL files: phases 1 to 54, 58, 61, 62.

PHASE 63 (17 Dec 2026) · Cost management masters
- Upgrade: replace the files, keep config/config.php. No SQL file.
- Open Cost management > Cost management once as super admin: the starting masters are saved in the database.
  They are the HTML's example figures; replace them with your own.

PHASE 64 (17 Dec 2026) · purchase rate approval
- Upgrade: replace the files, keep config/config.php, import database/phase64.sql (one statement).
- Upgrade order of SQL files: phases 1 to 54, 58, 61, 62, 64. Fresh install: 141 tables, 1663 columns.

PHASE 65 (17 Dec 2026) · Client material store
- Upgrade: replace the files, keep config/config.php, import database/phase65.sql (one statement).
- Upgrade order of SQL files: phases 1 to 54, 58, 61, 62, 64, 65. Fresh install: 142 tables, 1679 columns.

PHASE 66 (17 Dec 2026) · Purchasing
- Upgrade: replace the files, keep config/config.php, import database/phase66.sql (8 statements; in a tool that
  runs one statement at a time, run its 8 blocks one by one).
- Upgrade order of SQL files: phases 1 to 54, 58, 61, 62, 64, 65, 66. Fresh install: 149 tables, 1741 columns.

PHASE 67 (17 Dec 2026) · quotation and invoice registers
- Upgrade: replace the files, keep config/config.php. No SQL file.

PHASE 68 (17 Dec 2026) · Calendar and bell
- Upgrade: replace the files, keep config/config.php, import database/phase68.sql (one statement).
- Upgrade order of SQL files: phases 1 to 54, 58, 61, 62, 64, 65, 66, 68. Fresh install: 150 tables, 1753 columns.

PHASE 69 (17 Dec 2026) · Attendance, movement, daily report
- Upgrade: replace the files, keep config/config.php, import database/phase69.sql (one statement).
- The place at check-in needs the site on https (browsers give no location on plain http).
- Upgrade order of SQL files: phases 1 to 54, 58, 61, 62, 64, 65, 66, 68, 69. Fresh install: 151 tables, 1765 columns.

PHASE 70 (17 Dec 2026) · People
- Upgrade: replace the files, keep config/config.php, import database/phase70.sql (8 statements; run the 8 blocks one by one in a one-statement tool).
- Upgrade order of SQL files: phases 1 to 54, 58, 61, 62, 64, 65, 66, 68, 69, 70. Fresh install: 159 tables, 1835 columns.

PHASE 71 (17 Dec 2026) · Cash flow and budget, machines, approvals
- Upgrade: replace the files, keep config/config.php, import database/phase71.sql (5 statements; run the 5 blocks one by one in a one-statement tool).
- Upgrade order of SQL files: phases 1 to 54, 58, 61, 62, 64, 65, 66, 68, 69, 70, 71. Fresh install: 164 tables, 1871 columns.

PHASE 72 (17 Dec 2026) · Materials & brands
- Upgrade: replace the files, keep config/config.php. No SQL file in this phase.
- Replace assets/engine/engine.html and assets/engine/e.php together.

PHASE 73 (18 Dec 2026) · New public home page, box shop and basket, policy pages
- Upgrade: replace the files, keep config/config.php. No SQL file in this phase.
- New folders and files to upload: assets/home/, assets/css/home266.css, assets/js/basket.js, policy.php, includes/home_static.php, includes/policy_text.php.
- Read the three policy texts (policy.php) before going live: they are the HTML's drafts.

PHASE 74 (18 Dec 2026) · Way pages, six languages, new demo pictures
- Upgrade: replace the files, keep config/config.php. No SQL file in this phase.
- New: way.php, assets/lang/, assets/js/lang.js, includes/home_slides.php, includes/way_static.php. The folder assets/tour/ is replaced (60 new pictures).

PHASE 75 (18 Dec 2026) · Client daily updates
- Upgrade: replace the files, keep config/config.php, import database/phase75.sql (1 statement).
- Upgrade order of SQL files: phases 1 to 54, 58, 61, 62, 64, 65, 66, 68, 69, 70, 71, 75. Fresh install: 165 tables, 1880 columns.

PHASE 76 (18 Dec 2026) · Material Management, part 1
- Upgrade: replace the files, keep config/config.php, import database/phase76.sql (5 statements; run the 5 blocks one by one in a one-statement tool).
- Upgrade order of SQL files: phases 1 to 54, 58, 61, 62, 64, 65, 66, 68, 69, 70, 71, 75, 76. Fresh install: 169 tables, 1920 columns.

PHASE 77 (18 Dec 2026) · Cost dashboard, cost sheets by order, profitability, cost reports
- Upgrade: replace the files, keep config/config.php. No SQL file in this phase.
- Replace assets/engine/engine.html together with the PHP files.

PHASE 78 (18 Dec 2026) · Accountant export, payslip, leave and payroll settings
- Upgrade: replace the files, keep config/config.php. No SQL file in this phase.

PHASE 79 (18 Dec 2026) · Calendar notes board and task board; site labour attendance and labour cost
- Upgrade: replace the files, keep config/config.php, import database/phase79.sql (5 statements; run the 5 blocks one
  by one in a one-statement tool, each block once). Fresh install: import only database/b360.sql.
- Home > Calendar now has four views: Month, List, Notes Board, Task Board (also in the menu).
  Notes Board: every entry the teams added, in five columns by status (Scheduled, In progress, On hold, Postponed,
  Completed). Task Board: the tasks in seven stages (Assigned, Accepted, In Progress, Waiting Material, Waiting
  Client, QC Review, Completed), with eight totals, Kanban View and Table View (All, Overdue, Upcoming, Completed,
  search), Task Summary, Today's Schedule, Team Productivity by department and Upcoming Deadlines.
  A card is dragged to another column, or moved with the list on the card (phones). A task gets a number (TK-0001),
  an assignee, priority, project or site, room, department, list of work and progress. Completed = done on the
  calendar and the bell. The person who added an entry, the person it is given to, or the office may change it.
- People > Site labour (labour.php): who checked in at which site and for how long, on site now (the office can check
  someone out), the points on the grid with Google Maps links, by person, the register (CSV), and the hourly rates.
  Fixio technicians check in and out on each job in their app; Boxkart site staff on each order under Site work.
  Hours × hourly rate = labour cost; a check-out keeps the rate of that day. A Fixio job's site labour is in its
  Project P&L. A team member's site check-in counts as the check-in for the day.
TESTED: see MIGRATION_TRACKER.txt, phase 79.
NOT TESTED: a phone at a real site (GPS), Railway, PHP 7.0.
- Upgrade order of SQL files: phases 1 to 54, 58, 61, 62, 64, 65, 66, 68, 69, 70, 71, 75, 76, 79. Fresh install: 171 tables, 1952 columns.

PHASE 80 (18 Dec 2026) · Material needs from the cutting plans; purchase returns with a debit note
- Upgrade: replace the files, keep config/config.php, import database/phase80.sql (3 statements; run the 3 blocks one
  by one in a one-statement tool, each block once). Fresh install: import only database/b360.sql.
- Purchasing > Material needs now starts with "Board sheets needed": for every order paid for and not yet cut (design
  check or production, no panel scanned as cut), the 8 × 4 ft sheets its optimised cutting plan needs, by board and
  thickness, against stock and open purchase orders, with what is short. Tick, choose the supplier: the purchase order
  is filled in. A board is matched to the Material library through the Material master (the library item must stand
  for the same master material as the box builder's board); where none does, the row says "Link a library material".
- Purchasing > Purchase returns (new tab; pur_return.php): choose the purchase order, enter what goes back and why.
  Posting takes the material out of stock and raises a debit note (DN-…) that is taken off what Boxkart owes the
  supplier. The office closes it one of three ways: the supplier's credit note set against one of their bills (the
  bill's due falls), a refund, or the material replaced (it comes back into stock). Print, WhatsApp, CSV report.
TESTED: see MIGRATION_TRACKER.txt, phase 80.
NOT TESTED: Railway, PHP 7.0; the sheet counts against a real day of cutting.
- Upgrade order of SQL files: phases 1 to 54, 58, 61, 62, 64, 65, 66, 68, 69, 70, 71, 75, 76, 79, 80. Fresh install: 173 tables, 1979 columns.

PHASE 81 (18 Dec 2026) · The row of tabs at the top of a page; supplier price comparison
- Upgrade: replace the files, keep config/config.php, import database/phase81.sql (1 statement). Fresh install: import
  only database/b360.sql.
- The menu now shows one line for each menu entry (as the HTML's v260 menu): the pages of the entry open from a row
  of tabs at the top of the page. Example: Purchasing & stock > Purchasing opens Material needs, with the tabs
  Material needs, Purchase orders, Purchase returns, Price comparison, Suppliers. No page was removed and no access
  changed. An entry that holds a full-screen Boxkart screen (factory, Fixio, box builder, cost management, partner
  desk, lead desk) stays opened out in the menu, because those screens have their own bar and not this header.
- Purchasing > Price comparison (new tab): type in each supplier's quote for a material (rate, GST, minimum order,
  delivery days, valid till). For one material the page sets supplier against supplier: latest quote, the quote
  before, what was last bought from them, lowest, and "the pick" = the lowest valid quote that arrives within 7 days.
  "Order" drafts a purchase order on that supplier at the quoted rate. WhatsApp link to ask the others for a quote.
  History of quotes; CSV. A quote changes no rate and no price.
TESTED: see MIGRATION_TRACKER.txt, phase 81.
NOT TESTED: Railway, PHP 7.0, the menu on a phone.
- Upgrade order of SQL files: phases 1 to 54, 58, 61, 62, 64, 65, 66, 68, 69, 70, 71, 75, 76, 79, 80, 81. Fresh install: 174 tables, 1991 columns.

PHASE 82 (18 Dec 2026) · Menu follows each page's own rule; Find a page; debit notes in the accountant export
- Upgrade: replace the files, keep config/config.php. No SQL file in this phase.
- The menu no longer shows a line whose page would send the login back (Messages, M2D slots, Material orders, New
  order, New order with Box Units, Assisted submission: super admin and admin; Order payments: also accounts;
  Box builder: super admin; Sheets and panels: the factory roles).
- "Find a page" at the top of the menu: type part of a page's name; the list shows every page the login may open,
  with its group and entry; Enter opens the first, the arrow keys move.
- Accountant export: a purchase return is a Debit Note voucher on the day the material left (supplier debited,
  Purchases credited); a refund received is a Receipt; a replacement is a Purchase voucher that undoes the debit
  note. The purchase register lists debit notes with a minus total.
TESTED: see MIGRATION_TRACKER.txt, phase 82.
NOT TESTED: an import into a real Tally company; Railway; PHP 7.0.

PHASE 83 (18 Dec 2026) · Site labour in the order cost report; GST inside supplier bills
- Upgrade: replace the files, keep config/config.php, import database/phase83.sql (1 statement, once). Fresh install:
  import only database/b360.sql.
- Purchasing & stock > Store > Stock reports > "Material and labour by order": each order's material from the store
  and its site labour (hours checked in at the site × hourly rates), together and as a share of the order value.
  The order page shows the site labour too. A login that may not open People > Site labour sees hours, not cost.
- Finance > Payables: a supplier bill can be booked with "Of which GST". Taxable value = amount less GST. CGST + SGST,
  or IGST when the supplier's GSTIN begins with another state's code. Bills booked before stay as one amount.
- Accountant export: such a bill goes to Purchases at the taxable value and to Input CGST / SGST / IGST (ledger names
  on the page); the purchase register has Taxable, CGST, SGST, IGST. A debit note takes its GST back off the input
  ledgers when that supplier's bills are booked with GST.
- Upgrade order of SQL files: phases 1 to 54, 58, 61, 62, 64, 65, 66, 68, 69, 70, 71, 75, 76, 79, 80, 81, 83. Fresh install: 174 tables, 1994 columns.

FIXES FOUND IN THE FULL FLOW TEST (21 Dec 2026, no SQL)
- factory_action.php: a production run released on "Plan a run" was not saved since the engine numbers runs BK-PR-0001
  (the check still expected PR-0001). Now both are accepted.
- includes/factory_lib.php: the next run number is read from the last part of the number, so the second run is BK-PR-0002.
- factory.php: a "NOT SAVED" message is no longer replaced by a later "saved" message; it stays until the page is reloaded.
