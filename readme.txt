=== Veluno – Online-Terminbuchung ===
Contributors: vorgio
Tags: booking, appointments, scheduling, calendar, terminbuchung
Requires at least: 6.8
Tested up to: 7.2
Stable tag: 1.0.2
Requires PHP: 7.4
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Show the online booking of your Veluno account on your website: as a block or shortcode, embedded in the page or behind a button.

== Description ==

Veluno is an online booking service for studios, practices, salons, courses and rooms: your customers choose an offer, a day and a time, enter their details and get a confirmation. This plugin puts that booking on your WordPress website.

* **Connect with one click.** Under **Settings → Veluno**, click **Connect to Veluno**, confirm in Veluno that your website may show your booking, and you are back in WordPress. There is no API key to copy.
* **Block "Veluno Booking".** Choose one offer or all offers, the accent colour and whether the booking sits in the page or opens from a button.
* **Shortcode `[veluno]`** with the same output, for page builders and the classic editor.
* **Nothing is loaded from Veluno before the booking itself.** The plugin ships its own small loader script. Embedded in the page, the booking loads when it comes near the visible part of the page; behind a button, only after the click.
* **No cookie while your visitors choose.** Veluno sets a cookie only when a visitor goes on to enter their details.
* **A suggested text for your privacy policy** under Settings → Privacy → Policy guide.

You need a Veluno account (a free plan exists). Embedding the booking in your own website is part of the paid plans; with the free plan, your pages show a button that leads to your booking page at Veluno.

The plugin's interface is available in English and German.

= Shortcode =

* `[veluno]` shows the booking with the choice of all offers.
* `[veluno angebot="ID"]` starts with one offer. The settings page lists the shortcode of each offer.
* `[veluno modus="knopf" text="Book now"]` shows a button that opens the booking over the page.
* `[veluno farbe="#C9391F"]` sets the accent colour for this booking.

== Installation ==

1. In **Plugins → Add New Plugin**, search for "Veluno", click **Install Now** and then **Activate**.
2. Open **Settings → Veluno** and click **Connect to Veluno**. Log in to Veluno (or create an account), choose your provider and click **Connect**.
3. Edit a page and add the block **Veluno Booking**, or put the shortcode `[veluno]` where the booking should appear.

== Frequently Asked Questions ==

= Do I need a Veluno account? =

Yes. The plugin shows the booking of your Veluno account; the offers, times and prices are managed in Veluno at https://veluno.app.

= What does "Connect to Veluno" do? =

It opens Veluno in your browser and passes on the address of your website, the address of the settings page to return to and a random one-time value that protects the way back. After you confirm, Veluno puts your website on the list of websites that may show your booking and sends you back with the ID of your provider. That ID is public and is all the plugin stores; there is no password, key or token.

= The page shows a button to Veluno instead of the booking. Why? =

Your Veluno plan does not include embedding. The settings page says so and links to the plans.

= Does it work with Elementor, Divi or the classic editor? =

Yes, with the shortcode `[veluno]`.

= What is left behind when I remove the plugin? =

Nothing. **Disconnect** on the settings page and deleting the plugin both remove everything it stored in WordPress (the ID of your provider, the default colour and the cached list of offers). In Veluno, your website stays on the list of allowed websites until you remove it there under "Embed".

== External services ==

This plugin connects your website to Veluno, an online booking service at [https://veluno.app](https://veluno.app). Veluno provides the booking itself (offers, free times, the booking form, confirmations); the plugin is the way to show it on a WordPress website and cannot work without the service. A Veluno account is needed. Nothing is sent to Veluno when the plugin is installed or activated, and nothing until you click "Connect to Veluno".

Veluno is contacted in three situations:

* **When you click "Connect to Veluno"** on the settings page, your browser opens `https://veluno.app/verbinden/wordpress`. It passes on the address of your website (scheme and host), the address of the plugin's settings page in your admin to return to, and a random one-time value that protects the way back. Veluno then knows that this website may show your booking.
* **When the list of offers is needed** (on the settings page and in the block editor, and only while the website is connected), your WordPress server requests `https://veluno.app/rahmen/<ID of your provider>/angebote.json`. The request contains the ID of your provider and, as with every request, the IP address of your server. The answer is kept for five minutes. Visitors of your website do not cause this request.
* **When a visitor opens a page with the booking**, their browser loads the booking in a frame from `https://veluno.app/rahmen/<ID of your provider>`: embedded in the page as soon as the frame comes near the visible part of the page, behind a button only after the click on it. Veluno receives the visitor's IP address, the address of your website as the referrer, technical data of the browser, and the chosen offer and colour. No cookie is set while the visitor chooses an offer, a day and a time; a cookie that is necessary for the booking form is set only when the visitor goes on to enter their details. What visitors enter there (such as name, email address and what they book) goes to Veluno, not to your WordPress website.

The script that builds the frame is part of the plugin (`assets/js/loader.js`); no script or style is loaded from Veluno into your pages.

Veluno's terms of use: [https://veluno.app/terms-and-conditions](https://veluno.app/terms-and-conditions)
Veluno's privacy policy: [https://veluno.app/data-protection](https://veluno.app/data-protection)

== Screenshots ==

1. Settings → Veluno before connecting.
2. Settings → Veluno with the connected provider, its offers and their shortcodes.
3. The block "Veluno Booking" in the editor.
4. The booking embedded in a page.

== Changelog ==

= 1.0.2 =
* The block notices by itself when the website has been connected to Veluno in another tab; the editor no longer has to be reloaded.

= 1.0.1 =
* WordPress 6.8 is now the minimum.
* The translations are loaded by WordPress itself; the plugin no longer does it.
* The suggested text for the privacy policy and the note under "Connect to Veluno" say more precisely what is passed on to Veluno, and when.
* The link in the block that leads to Settings → Veluno works: it opens the settings in a new tab.

= 1.0.0 =
* First version: connect to Veluno, block "Veluno Booking", shortcode `[veluno]`, suggested text for the privacy policy.
