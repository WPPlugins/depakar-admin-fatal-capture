=== Depakar Admin Fatal Capture ===
Contributors: depakar
Tags: fatal error, critical error, debugging, admin, troubleshooting
Requires at least: 6.0
Tested up to: 7.1
Requires PHP: 7.4
Stable tag: 1.0.1
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Opt-in capture of PHP fatals on wp-admin only. Read file, line, and message under Tools when you have no SSH or server log access.

== Description ==

Depakar Admin Fatal Capture is a narrow troubleshooting tool for one common problem: WordPress shows a “critical error” on `/wp-admin/`, and you cannot open server logs or use SSH.

It is **not** a general log viewer. It does not browse `debug.log`, PHP error logs, or the full site. It only captures PHP fatal errors on **wp-admin requests**, and only while you turn capture on.

= Who it is for =

* Site owners and agencies on shared hosting without log access
* Admins who need the fatal’s file, line, and message after a role-specific wp-admin crash
* Anyone who needs a short, local history while diagnosing, then turns capture off

= How it differs =

* **Scope:** wp-admin PHP fatals only (not front-end, not full log browsing)
* **Opt-in:** capture is off by default; enable only while diagnosing
* **Local only:** data stays in the WordPress database; no remote calls or tracking
* **Privacy:** user email is off by default; optional include if you need it
* **Lightweight:** last fatal + short history, optional email to the site admin address

= Features =

* Opt-in capture (off by default)
* Stores the last fatal and a short history
* Optional email to the site admin address
* Optional include of the logged-in user’s email (off by default for privacy)
* Clear history when you are done
* No remote calls or tracking

= How to use =

1. Activate the plugin.
2. Open Tools → Admin Fatal Capture and enable capture.
3. Reproduce the critical error (for example with an Editor account).
4. As Administrator, refresh Tools → Admin Fatal Capture and read the details.
5. Disable capture when finished.

== Installation ==

1. Upload the `depakar-admin-fatal-capture` folder to `/wp-content/plugins/`.
2. Activate **Depakar Admin Fatal Capture** through the Plugins screen.
3. Go to Tools → Admin Fatal Capture.

== Frequently Asked Questions ==

= Is this another log viewer plugin? =

No. It does not open or browse log files. It captures PHP fatals on wp-admin only, while capture is enabled, and shows them under Tools.

= Does capture run all the time? =

No. Capture is off until you enable it on the Tools page. Leave it off when you are not diagnosing.

= Does it store email addresses? =

By default it stores user ID, login, and roles only. You can optionally include the user email.

= Is this a replacement for Query Monitor or Health Check? =

No. This is a focused fatal capture for admins without log access. Query Monitor and Health Check remain better for day-to-day debugging.

= Does it send data off-site? =

No. Data stays in your WordPress database. Optional email uses `wp_mail` to your site admin address only.

== Changelog ==

= 1.0.1 =
* Clarify niche in readme: wp-admin fatal capture only, not a general log viewer.

= 1.0.0 =
* Initial release.
