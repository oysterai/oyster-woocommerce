=== Oyster for WooCommerce ===
Contributors: oysterskin
Tags: woocommerce, skincare, ai, recommendations, face scan
Requires at least: 6.4
Tested up to: 7.1
Requires PHP: 8.1
WC requires at least: 8.0
WC tested up to: 11.1
Stable tag: 0.27.1
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Add Oyster's AI face-scan skincare concierge to your WooCommerce store. Shoppers scan their skin and get personalized product recommendations from your own catalog.

== Description ==

Oyster for WooCommerce connects your store to your Oyster vendor account and puts an AI-powered skin-scan widget on your storefront. Shoppers take a quick face scan, receive a personalized routine built from **your** products, and check out natively — with every order attributed back to the scan that drove it.

All AI analysis, recommendation, and reporting happens in Oyster's platform; this plugin is a thin, secure bridge between your WooCommerce store and Oyster. Analytics, orders, and billing live in your Oyster vendor dashboard, which the plugin deep-links to.

Features:

* Connect your store to an Oyster vendor account.
* Floating skin-scan launcher on your storefront, with configurable branding, position and layering.
* Inline scan via the "Oyster Skin Scan" block or the `[oyster_scan]` shortcode.
* Standalone scan page: create a ready-made landing page from **Oyster → Widget**, with a
  headline, a three-step explainer, the scan itself and an FAQ, all editable like any other
  page. It isn't added to your menus, and it stays out of search engines and your site's own
  search until you choose otherwise.
* Automatic catalog sync — published simple and variable products sync to Oyster
  whenever you save them, plus a one-click full import/re-sync under **Oyster → Catalog**.
  Bundles, grouped and external products, gift cards and free items never sync.
* Scan and booking payments at your own checkout — when your Oyster account takes them
  on your store, the shopper pays through WooCommerce and Oyster is told once it is paid.
* Richer product data for better recommendations — an **Oyster ingredients** field on
  every product (one ingredient per line), a **Skin Type** product attribute, and an
  **Oyster size / volume** field, all synced to Oyster. Populate them by hand or via the
  WooCommerce product CSV importer.
* Full attribute sync — a product's brand (native WooCommerce brands), primary category,
  and weight sync to Oyster automatically alongside price, stock and images.
* Native checkout attribution — the widget's recommended products add straight to your
  WooCommerce cart, and every resulting paid order is attributed back to the scan that
  drove it, visible in your Oyster vendor dashboard.

== Privacy ==

**Added to orders.** When an order is attributed to an Oyster skin scan, the plugin stores
a batch id, a routine id, and a widget attribution id on it (all opaque identifiers, not
personal data on their own), plus a note when the scan was matched from the shopper's
browser rather than from a checkout they started in the widget. These are included in
WordPress's built-in **Tools → Export Personal Data** and **Tools → Erase Personal Data**
requests alongside the rest of that order's data.

**Cookie.** When a shopper completes a scan, the plugin stores the scan's batch id in a
first-party cookie named `oyster_scan_batch` for 90 days. It holds nothing but that opaque
id, is never sent to any third party by the browser, and exists so a shopper who scans and
then buys through your normal store pages is still credited to the scan. If you run a
consent banner, this is the cookie to list. Shoppers who block or clear it simply aren't
matched that way.

**Sent to Oyster.** Once an order is paid, the plugin sends it to Oyster so the purchase can
be attributed: the order id and number, its line items (product id, name, SKU, quantity and
price), totals and currency, the billing email, and any scan identifiers above. Orders
containing none of the products you have synced to Oyster are not sent at all. Oyster uses
the email only to look up a shopper who has already scanned with you; it does not create an
account from it, and an order it cannot attribute is discarded.

**Not customer data.** Your Oyster vendor connection settings (business name, widget keys,
storefront URL) are store configuration and aren't part of export or erase requests.

== External services ==

This plugin connects to Oyster's API (https://api.oysterskin.com) to authenticate your
vendor account, load your widget configuration, sync the products you choose, and report
paid orders for attribution (see **Privacy** above for exactly what an order sends). It
loads the Oyster widget bundle from https://widget-lib.oysterskin.com on your storefront.
Your Oyster account credentials are used only to obtain an access token, which is stored
encrypted on your site. See https://oysterskin.com/privacy for Oyster's privacy policy and
https://oysterskin.com/terms for terms of service.

== For developers ==

A companion plugin can read this store's Oyster data without asking the merchant
for a second API key. The call is made with this store's own credential, which
never leaves this plugin:

`$result = apply_filters( 'oyster_woocommerce_api_get', null, '/api/v1/skin/delivery/' . $batch_id );`

Returns the decoded response body, or a `WP_Error` carrying the HTTP status when
the store is not connected or the request fails.

== Installation ==

1. Install and activate WooCommerce.
2. Upload the plugin to `/wp-content/plugins/oyster-woocommerce` and activate it.
3. If you don't have an Oyster vendor account yet, create one at https://dash.oysterskin.com/register
   and verify your email.
4. Go to **Oyster → Connection** in wp-admin and log in with your Oyster vendor account.
5. Configure the launcher under **Oyster → Widget**.
6. Run your first catalog sync under **Oyster → Catalog**.

== For developers ==

Two actions fire when Oyster reports on a scan at this store.

`oyster_woocommerce_scan_completed` runs when a scan has finished analysing.
`oyster_woocommerce_recommendations_ready` runs when that scan's product routine
is ready. Both receive the scan's batch ID and the full event array:

`add_action( 'oyster_woocommerce_scan_completed', function ( $batch_id, $event ) {`
`    // $event['data'] carries batch_id, vendor_id and channel.`
`}, 10, 2 );`

Neither action carries the skin analysis itself. That is deliberate: a customer's
results are not copied into your site's logs or passed to anything you hook up
later. To read the detail, call Oyster's API with this store's own connection,
using the batch ID.

These arrive as server-to-server requests, so they fire whether or not the
shopper still has your site open. A repeated delivery only fires the action once,
but write your handler so a duplicate would be harmless anyway.

Nothing to configure: the callback is registered when you connect and removed
when you disconnect. Your site does need to be reachable over HTTPS from the
internet, which a local or password-protected staging site usually is not. The
Connect screen shows when the last event arrived.

== Changelog ==

= 0.27.1 =
* Orders reported to Oyster include each item's product name, so your Oyster dashboard
  can name products you haven't synced.

= 0.27.0 =
* **Rotate connection key.** The Connection screen has a Rotate connection key button.
  If you think the store's key has leaked, replace it without disconnecting: Oyster
  retires the current key and gives the store a new one in the same step. Your widget
  settings and connection stay as they are.
* **Warning when Oyster stops accepting the key.** If the store's key is revoked or
  rotated somewhere else, wp-admin now shows an error notice and the Connection screen
  turns red with how to reconnect. Before, it kept showing "Connected" while catalog
  sync, scan payments and order attribution failed silently.

= 0.26.0 =
* **Routine discount.** Reward shoppers who buy more of the routine Oyster recommends
  after their skin scan, for example 10% off two products from the routine and 20% off
  three or more. You set the tiers in your Oyster dashboard. The discount appears at
  checkout as "Routine discount", applies only to the routine products added from the
  widget, and counts different products rather than quantity. It updates as the cart
  changes and comes off if the cart drops below your first tier. It does not combine
  with a Spin the Wheel reward or with your own individual-use coupons, and the code
  cannot be typed in by hand. Orders report it to Oyster like any other discount.

= 0.25.1 =
* Scan and booking payments taken at your checkout are confirmed to Oyster in one
  request that identifies the purchase from its payment reference, so paid services
  Oyster adds later work without a plugin update.

= 0.25.0 =
* **Spin the Wheel rewards are honoured at your WooCommerce checkout.** When a shopper
  wins, the plugin creates the coupon in your store: tied to the shopper's email, with
  the reward's usage limit and expiry, and only once however often Oyster sends the win.
  Wins meant for another store or checkout are left alone.
* **Free delivery rewards.** A free delivery win becomes a free shipping coupon. It is
  offered only when every delivery zone has coupon-enabled free shipping, and the order
  reports the delivery it saved.
* **Scan events keep arriving.** The plugin checks its Oyster event endpoint every hour
  and repairs it: it registers again if the endpoint was deleted, restores a lost
  subscription, and switches a failing endpoint back on only after a test delivery gets
  through. A pause you set yourself is left alone. An event that failed part way is
  retried until its coupon is made.
* Order reports reach Oyster right after payment instead of on a later page load.

= 0.24.0 =
* **Choose which business a store connects to.** When one Oyster login runs more than
  one business, connecting now asks which business this store belongs to, between the
  password and the emailed code. The code's email and the code step both name the
  business. A login with a single business connects exactly as before.

= 0.23.2 =
* Re-issue of 0.23.1, whose release went out without its download. No code changes
  since 0.23.1.

= 0.23.1 =
* **The payment window closes once a scan or booking is paid.** After paying, the
  shopper was left in the payment window on your order-received page, free to keep
  shopping there instead of returning to the scan. Some payment pages, Paystack's among
  them, stop the widget from closing that window itself, so the order-received page of a
  scan or booking order now closes it. Where a browser does not allow that, such as some
  in-app browsers, the scan still opens on that page as before. Ordinary orders are
  unchanged.

= 0.23.0 =
* **Clinics can take booking payments at the store checkout.** When your Oyster account
  takes booking payments on your store, a booking made in the widget becomes a
  WooCommerce order with one line for each thing the shopper pays for: the appointment,
  any added services and the skin scan. The appointment is booked once the order is paid.
  Booking payments are switched on per account by Oyster support; nothing changes for a
  store that does not take them.
* **A paid scan or booking is never charged twice.** A shopper who paid and then reloaded
  the widget, or tapped Pay again, could be given a second order for the same payment.
  The store now recognises a payment it has already taken, tells Oyster again in case the
  first notice never arrived, and the widget waits for it instead of opening checkout.
* **A scan paid in another tab opens where the shopper lands.** On some phones checkout
  opens in a new tab or in-app browser, and after paying the shopper stays on the
  order-received page instead of returning to the widget. That page now names the scan
  payment, so the widget there opens straight on the scan they paid for. Ordinary orders
  are unchanged.
* **Only individual products sync to Oyster.** Bundles, grouped and external products,
  gift cards, drafts, private products and free items are left out, even when they match
  your category or tag filter. Before, saving one of them could send it to Oyster.
  Products already synced are not removed; delete them from your Oyster dashboard if you
  do not want them recommended.

= 0.22.0 =
* **You can now put the widget on a lower layer than your own pop-ups.** The widget
  has always painted on top of everything on your storefront. If your own sign-up
  modal, age gate or cookie banner opened at the same time, the widget covered it and
  a shopper had to dismiss the widget before they could deal with yours. Under
  **Oyster > Widget** there is now a **Layer (z-index)** field: give the widget a
  number below your own pop-up's and yours opens in front.
* Leave it blank and nothing changes, the same way the Primary color and Position
  fields already work: the layer saved in your Oyster dashboard applies.
* The number you set is the widget's top layer, so pick one below your own pop-up
  rather than the same. Equal layers leave the browser to decide which wins. The
  lowest the widget accepts is 1.
* **The Catalog screen no longer says your products sync by default.** They do not,
  and never have: nothing syncs until you choose a scope on that screen, which is
  what stops a store sending its whole catalogue to Oyster by accident. The screen
  warned about this lower down while the text at the top said the opposite, so a
  store that believed the top had no reason to pick a scope and waited on an import
  that was never going to run.

= 0.21.0 =
* **You can now choose where the floating launcher sits.** It has always been in the
  bottom-right corner of your storefront. If your theme already uses that corner for a
  chat bubble, a cookie banner or a back-to-top button, the two sat on top of each
  other and there was nothing you could do about it. Under **Oyster > Widget** you can
  now pick any of the four corners and set how far the launcher sits from each of that
  corner's edges.
* Leave the fields blank and nothing changes: the position saved in your Oyster
  dashboard applies, the same way the Primary color field already works. It works
  field by field, so setting only a corner still takes the spacing from your dashboard.
* The launcher stays on screen whatever you enter, so a large number moves it as far
  as the space allows rather than off the edge of the page.

= 0.20.2 =
* **Scan events now set themselves up on stores that were already connected.** The
  callback that tells this plugin a scan has finished was only ever created at the
  moment a store connected, so a store connected before that feature existed never
  got one and quietly received nothing. There was no sign of it beyond a line on the
  Oyster → Connect screen, and the only way out was disconnecting and reconnecting.
  The plugin now sets it up on its own, with nothing for you to do.

= 0.20.1 =
* **Other plugins can now react when a customer finishes a scan.** The plugin
  fires two WordPress actions, `oyster_woocommerce_scan_completed` and
  `oyster_woocommerce_recommendations_ready`, so a developer can send an email,
  tag a customer, add a note to an order, or trigger anything else at the
  moment a scan lands and at the moment its product routine is ready.
* Both actions receive the scan's batch ID and the full event. They deliberately
  do not carry the skin analysis itself, so a customer's results are not copied
  into your site's logs; a plugin that needs the detail fetches it from Oyster
  using this store's own connection.
* Events arrive as signed server-to-server requests, so they still fire when the
  shopper has closed their browser. Each one is verified before anything runs,
  and a repeated delivery only fires once.
* Set up automatically when you connect, and removed when you disconnect. There
  is nothing to paste. The Connect screen shows when the last event arrived, and
  the address events are delivered to, so you can tell whether your site is
  reachable and whether it is still the right address. If your store has moved
  domain since you connected, the screen now says so instead of quietly
  receiving nothing.
* **A companion plugin can read this store's Oyster data without a second API
  key.** The `oyster_woocommerce_api_get` filter makes the request using the
  credential this plugin already holds, so nothing else on your site handles it
  and access ends when you disconnect. See **For developers** above.
* A requirements warning is now shown only to users who can actually install a
  plugin, rather than to everyone who opens wp-admin.

= 0.19.0 =
* **Sales that came from a scan now count even when the shopper did not check
  out from the widget.** Attribution only ever credited someone who pressed
  Checkout inside the scan itself. A shopper who scanned, closed the widget,
  and then bought a recommended product through your normal store pages
  counted as nobody, which is most of them. Those purchases are now credited
  to the scan that recommended them.
* Two things make that work. When a scan finishes, the plugin remembers it in
  a first-party cookie on that shopper's browser, and an order placed later
  from the same browser is matched back to it. Separately, every paid order
  containing a product you have synced to Oyster is now reported, so a shopper
  Oyster already recognises can be credited even from a different device.
* A purchase is only ever credited when the order contains something that scan
  recommended. Knowing that a browser scanned is not the same as knowing the
  purchase came from it, and Oyster makes that judgement rather than the
  plugin assuming it. Orders made up entirely of products you have not synced
  are still never sent, since nothing in them could be attributed.
* Attribution applies to orders placed from the update onwards. An order
  already in your store cannot be credited retrospectively, because nothing
  recorded the scan against it at the time.
* **If you run a consent banner, there is a new cookie to list:**
  `oyster_scan_batch`, first-party, 90 days. It holds one opaque scan id and
  nothing else. A shopper who blocks or clears it is simply not matched that
  way, and nothing else about your store changes.
* The **Privacy** and **External services** sections of this readme now set out
  exactly what a paid order sends to Oyster and what the cookie holds. Paid
  orders were already being reported before this release without being
  described there, so that is a gap in the disclosure being closed, not a
  change in what the plugin does.
* Fixed: uninstalling the plugin left two of its own settings behind in the
  database, the catalog sync filter and the setup guide's progress. Both are
  removed on uninstall now.

= 0.18.2 =
* Fixed: sales driven by a scan were not being attributed on most stores. If
  your store uses the newer block checkout, or your shoppers pay by cash on
  delivery, bank transfer or cheque, those orders never reached your Oyster
  dashboard at all. Nothing looked wrong along the way: the recommended
  products went into the cart, the order was placed and paid normally, and the
  attribution was lost between the two. Both causes are fixed. Attribution now
  works on the block checkout as well as the classic one, and on every payment
  method including the offline ones.
* Orders that were placed before you update cannot be attributed
  retrospectively, because the scan they came from was never recorded on them.
  Attribution applies from the update onwards.
* Paid orders are now reported to Oyster in the background rather than while
  the shopper is placing the order. Nobody waits on that request at checkout
  any more, and a report that does not get through is retried instead of
  abandoned.
* Fixed: a scan payment this store could not report to Oyster could leave a
  shopper charged with no scan and no sign of it, on an order that looked paid
  and complete. Anything that cannot be reported now leaves an order note and
  a log entry, a payment that failed can still be settled if the shopper pays
  the order afterwards, and the one problem that does not clear up on its own
  raises a notice in wp-admin until it does.
* Fixed: connecting a store to an Oyster account that already has one now
  reads as the instruction it is, rather than being prefixed as an error. The
  refusal is deliberate: it stops a new store taking over and leaving the
  first one with a credential that no longer works.

= 0.18.1 =
* Fixed: on some themes the scan page rendered as a narrow column with every
  word wrapped onto its own line. 0.18.0 gave the page a template of its own to
  get it out of the theme's blog column, and a template like that cannot be made
  safe: a theme is free to build its page layout as a grid that expects its own
  markup inside it, and the page then lands in whatever space is left over.
* The scan page now renders through your theme's own page template, like every
  other page on your site, and its design fits the width your theme gives it.
  Updating is all that is needed; there is nothing to change on the page.
* A scan page created by 0.18.0 has its **Page Attributes > Template** setting
  tidied back to your theme's default the next time you open wp-admin.
* The scan page's hero opens on the headline now: the small "AI-powered skin
  analysis" label above it is gone. A page you already created keeps the label,
  since a page's content is yours once it exists; delete that block in the editor
  to match.
* The scan now gets the full width of the page on a phone. It was sitting inside
  the section's padding and a bordered card, which together cost it about a sixth
  of a 390px screen: width a camera framing a face can use better than a frame
  can.

= 0.18.0 =
* **The scan page is now a landing page.** Creating one from **Oyster > Widget** gives you
  a headline, an explainer of how the scan works, a section on what the report covers, the
  scan itself, an FAQ and a closing call to action. Every part of it is ordinary blocks, so
  you can rewrite the copy, drop a section or add your own in the editor.
* It is built to run the full width of the screen rather than sit in the narrow column a
  blog post gets. On a classic theme the page uses a template that keeps your header and
  footer and drops the sidebar; you can switch it back to your theme's own template from
  **Page Attributes** at any time.
* The page takes its colour from your widget colour, so the buttons, highlights and tinted
  sections match the scan rather than sitting next to it.
* Pages you created before this update keep the content they already have. To get the new
  layout, delete the old page and create it again from **Oyster > Widget**.

= 0.17.1 =
* Fixed: the color you set on your Oyster dashboard now reaches the widget. The
  plugin was sending a color of its own on every page, and the widget reads a
  color coming from the page as the storefront deliberately overriding you, so
  your dashboard setting never got a chance to apply. Leave **Primary color**
  blank on **Oyster > Widget** to follow your dashboard, or set one there to
  override it for this store only.

= 0.17.0 =
* **New: a scan page.** **Oyster → Widget** can now create a page with the scan on
  it, so you can share a link to the scan without putting it on your storefront.
  Useful for a soft launch, a campaign, or trying the scan on a live site before
  showing it to every shopper.
* The page starts unlisted: it stays out of your menus, out of search engines and
  out of your site's own search until you press **Make it discoverable**. Adding
  it to a menu yourself works at any time, whichever state it is in.
* It is an ordinary WordPress page containing the "Oyster Skin Scan" block, so you
  can edit it, write your own copy around the scan, and style it like any other
  page. The floating launcher, the block and the `[oyster_scan]` shortcode are
  unchanged, and nothing about an existing storefront changes until you create the
  page yourself.
* Fixed: a product whose image filename contains a space, square brackets or a
  non-ASCII character no longer fails to sync. WordPress reports those links
  unescaped, which makes them invalid URLs, and the product was being rejected
  over the name of its picture.

= 0.16.0 =
* **Scan pricing has moved to your Oyster dashboard.** What shoppers pay for a scan,
  and how your scan pack is priced, are now set in one place instead of two. **Oyster
  > Scan payments** links you straight there.
* Nothing about your prices changes. Whatever you had set is what shoppers are
  charged, and your checkout keeps collecting exactly as it did.
* Why: pricing is held on your Oyster account, not in WordPress. Editing it from here
  meant this plugin had to be updated and released before you could use anything new
  we added to pricing, and an out-of-date plugin could describe options that had
  already changed.
* **Oyster > Scan payments** now does one job: choosing which of your checkout's
  payment methods a shopper may pay for a scan with. That stays here, because it is
  a fact about your checkout.

= 0.15.1 =
* The Scan payments screen now says which price each field sets. The cost, shopper
  price and margin at the top are for a **single scan**, and the amount field says
  so — your pricing option applies to packs as well, which the screen never
  mentioned.
* Prices changed on your Oyster dashboard now show here straight away. The screen
  was serving a cached copy for up to five minutes and only refreshed it when you
  saved something in WordPress, so the two could disagree with nothing saying why.
* Trimmed the helper text on that screen to what tells you how to use a control.

= 0.15.0 =
* **The floating launcher is now off until you turn it on.** If you never opened
  **Oyster > Widget**, your storefront was showing the floating scan button because
  that was the old default — it will stop showing after this update. Tick **Show
  floating launcher** on that screen to bring it back. If you had already saved
  that screen, whatever you chose there is untouched.
* You can now sell **scan packs**: a shopper pays once and gets several scans,
  running the rest whenever they like with the payment reference we email them.
  Set the number of scans, how long a pack lasts and what it costs under
  **Oyster > Scan payments**. Your Oyster account decides whether packs are
  available to your store.
* The whole pack is settled when it is bought, so a scan taken weeks later costs
  you nothing more.
* Fixed: a shopper buying a discounted pack could be charged the price of a single
  scan instead of the pack price they were quoted. Orders are now never raised
  above the cheapest thing your store sells.
* If your store no longer sells single scans, the single-scan pricing form is
  hidden rather than asking you to price something you cannot sell.

= 0.14.1 =
* If your store's connection is not permitted to read scan pricing, the Scan
  payments screen now says so and offers to reconnect, instead of asking you to
  reload a page that could never have loaded.

= 0.14.0 =
* If you collect scan payments through your own checkout, you can now choose
  which of your payment methods a shopper may pay for a scan with, under
  **Oyster > Scan payments**. Tick nothing — the default, and what your store
  does today — and every method you have enabled stays on offer.
* Worth knowing before you choose: a method that settles an order without taking
  money, such as cash on delivery, cheque or direct bank transfer, hands the scan
  over as soon as the order is marked paid. That is useful while you are testing
  the integration, and expensive on a live storefront — the shopper gets their
  scan, you are billed for it, and nothing was collected.
* Only methods your checkout has enabled can be picked, and the screen says so if
  the ones you picked are later all disabled — that would leave a shopper with no
  way to pay for a scan at all.
* The scan widget no longer opens itself on your cart or checkout, whatever you
  have set under Oyster > Widget. A shopper who has reached those pages has
  decided what they are buying, and a scan opening over one of them has to be
  dismissed before they can finish. The floating launcher stays put — starting a
  scan from there is still theirs to choose.
* "Scan pricing" is now **Oyster > Scan payments**, since it covers both what a
  scan costs and how it can be paid for.
* Deleting the plugin now clears the last of the settings it stored.

= 0.13.1 =
* The scan widget no longer appears over the checkout when a shopper is paying
  for their scan. That checkout opens in a new window mid-scan, so the launcher
  was inviting them to start a scan on top of the one they were already paying
  for, and had to be dismissed first. Ordinary order payment pages are unchanged.
* If your storefront greets visitors with a popup, chat bubble or banner, those
  appear in that window too — they belong to your other plugins rather than this
  one, so this release adds a hook to hide them. The page now carries an
  `oyster-scan-payment` body class you can target with CSS, for example:
  `body.oyster-scan-payment .newsletter-modal { display: none; }`

= 0.13.0 =
* If you take scan payments through your own checkout, you can now set what you
  charge for them. Add a percentage, add a fixed amount, or set your own price —
  Oyster's rate becomes your cost rather than your price. Find it under
  Oyster > Scan pricing, which also shows what a scan costs you and what you
  keep. This changes what a shopper is charged, never whether they are charged.
* Your products list now shows which products reached Oyster, and you can filter
  it by synced, failed, or not yet synced.
* When a product does not sync, the reason is shown against that product instead
  of only a count on the sync screen — including for products that never get
  sent, most often because they have no price. Database errors are translated
  into plain language, so a clash between two products sharing a SKU says so.
* Scan orders are raised at no less than the price you set, so the amount charged
  cannot be altered from the browser.

= 0.12.1 =
* Same changes as 0.12.0, re-issued. 0.12.0 was withdrawn before it could be
  installed, so upgrade straight to this one.

= 0.12.0 =
* If Oyster has set your account up to take scan payments yourself, shoppers now
  pay for their scan through your own checkout instead of Oyster's — using the
  payment methods you already accept, and appearing in your orders like any
  other sale. Their scan starts as soon as the order is paid. Nothing to set up
  here: it switches on from your Oyster account, and stores that aren't set up
  this way are unaffected.
* Scan payments appear as ordinary orders against a hidden "Skin scan" product,
  so refunds, taxes and reporting all work the way you'd expect. The product
  stays out of your storefront and search, and is safe to delete — it comes back
  when it's next needed.

= 0.11.0 =
* Connecting your store now takes a second step: after your password, Oyster
  emails you a one-time code to enter. Connecting creates a credential this
  store keeps using, so a password on its own no longer hands one out — if
  someone learns your password, they still cannot connect a store to your
  account without also reading your email.
* Your store now has its own connection credential instead of borrowing the
  login of whoever set it up. Two things stop breaking as a result: the
  connection no longer expires after about a month and quietly stops syncing,
  and it no longer dies when the person who connected it leaves or has their
  access changed.
* Disconnecting now actually disconnects. It used to clear this site's copy
  and leave the connection live on Oyster's side; it is now retired properly.
  Deleting the plugin does the same on its way out, so a store you take down
  does not leave a working connection behind.

= 0.10.0 =
* Shoppers coming back from their Oyster scan email now land straight on your
  checkout with the recommended routine already in the cart, instead of having
  to find the widget on your store and add every product again. Anything not
  synced yet or out of stock is left out, and if nothing can be added they land
  on the cart with a note explaining why rather than on an empty checkout.
  These orders are attributed to the scan exactly like ones started in the
  widget. Nothing to configure — it works as soon as this update is installed.

= 0.9.2 =
* The Oyster logo now appears where you'd expect it: the **Oyster** item in the
  wp-admin sidebar carries the Oyster mark instead of a generic placeholder, and
  the plugin shows its own icon on the **Updates** screen rather than WordPress's
  default puzzle piece.

= 0.9.1 =
* Fixed "Check for updates" causing a critical error. Part of the bundled
  update library was missing from the release package, so checking for a new
  version crashed instead of finding one — which also meant automatic updates
  could never install. Updating to 0.9.1 (once, by hand) fixes update checks
  from then on.

= 0.9.0 =
* Creating an Oyster account now happens in the Oyster dashboard rather than in
  wp-admin. The **Oyster → Connection** screen links straight to the sign-up page
  and keeps the log-in form for connecting an account you already have. If you're
  already connected, nothing changes for you.

= 0.8.0 =
* Self-updating: the plugin now checks for and installs updates directly (no
  wordpress.org listing yet), so you'll see "Update available" on the Plugins
  screen the same way you would for any other plugin.
* Catalog sync now defaults to syncing nothing until you choose a scope —
  protects stores with a lot of non-skincare inventory from accidentally
  syncing their whole catalog. Pick "sync all," or scope to specific
  categories/tags, on the **Oyster → Catalog** screen.
* Fixed the checkout handoff occasionally failing silently — the widget's
  "add to cart" step is now more reliable, and any failure sends the shopper
  to a normal page with a clear notice instead of leaving them stuck.
* New "Get set up with Oyster" checklist on the **Oyster → Connection**
  screen, walking through connecting, syncing your catalog, customizing the
  widget, and confirming your first scan.

= 0.7.0 =
* Per-product sync tracking: after each successful catalog push, the plugin records
  the product's Oyster id and sync timestamp in post meta (`_oyster_product_id`,
  `_oyster_synced_at`). A new **Oyster** column in **WooCommerce > Products** shows
  a green check with a "Synced X ago" tooltip for synced products and a dash for
  those not yet pushed, so merchants can see at a glance what's live in Oyster.
  The state is cleared automatically when a product is removed from Oyster.

= 0.6.0 =
* Catalog sync now carries a product's **brand** (from WooCommerce's native brands
  taxonomy, with the existing `oyster_woocommerce_product_brand` filter still able to
  override for third-party brand plugins), its **primary category**, and its **weight**
  and weight unit — so Oyster's recommendations and storefront can use them.
* Adds an **Oyster size / volume** product field (a number plus a unit, e.g. 300 ml) in
  the Product data > Inventory panel, since WooCommerce has no native volume field. It
  syncs to Oyster and can be populated in bulk via `Meta: _oyster_size_volume` and
  `Meta: _oyster_size_volume_unit` importer columns.

= 0.5.0 =
* Product data for recommendations: adds an **Oyster ingredients** field (one ingredient
  per line) to the product editor and registers a **Skin Type** global product attribute
  (Normal, Dry, Oily, Combination, Sensitive, Acne-prone, Mature). Both are sent with the
  catalog sync so Oyster can match products to a shopper's skin more accurately, and both
  can be populated in bulk via the WooCommerce product CSV importer
  (`Meta: _oyster_ingredients` and a global `Skin Type` attribute column).

= 0.4.0 =
* "Open Oyster dashboard" link now on every connected admin screen (Connection, Widget,
  Catalog), not just Connection — one click to analytics, orders, and billing from
  wherever you are.
* GDPR: order attribution fields (scan batch id, routine id, widget attribution id) are
  now included in WordPress's built-in personal-data export and erasure tools.
* Added `bin/build-release-zip.sh` for maintainers to package a distributable plugin zip.

= 0.3.0 =
* Checkout attribution: the widget's "Add to cart" adds recommended products straight to
  your WooCommerce cart (resolved server-side, so no vendor credentials ever reach the
  browser) and carries the originating scan through checkout. Paid orders are reported to
  your Oyster vendor dashboard for attribution — silently, with no effect on order
  processing, emails, or fulfilment.

= 0.2.0 =
* Catalog sync: WooCommerce product create/update/delete hooks push to Oyster automatically
  (via Action Scheduler, so a product save never waits on the network); a new
  **Oyster → Catalog** screen reports sync status and triggers the initial full import
  or a forced re-sync.

= 0.1.0 =
* Initial scaffold: connection flow, storefront widget (float launcher + inline block/shortcode).
