=== AJS Contact Form ===
Contributors: atishbachhar
Author: Shuddha Enterprise
Author URI: https://atish.co.in/
Tags: contact form, forms, multi-step, conditional logic, file upload
Requires at least: 6.4
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 1.0.1
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Standalone contact form builder with grid layouts, multi-step forms, conditional logic, uploads, entries, CSV export and webhooks.

== Description ==

AJS Contact Form is a standalone WordPress form plugin inspired by the flexibility of Contact Form 7, with a much larger feature set built in. It does not require Contact Form 7 or any other plugin.

Features:

* **Visual tag editor** — insert fields with one click, edit the tag template directly, and use familiar tags such as `[text* your-name]` and `[email* your-email]`.
* **18 field types** — text, email, URL, telephone, password, number, date, color, range, textarea, select, radio, checkbox, acceptance, file, hidden, submit and raw HTML.
* **Grid layout builder** — arrange fields into responsive rows and columns (1–4 columns) with a visual editor and live preview.
* **Multi-step forms** — split long forms into steps with progress indicator, next/previous navigation and per-step validation.
* **Conditional logic** — show, hide or require fields based on the value of another field.
* **File uploads** — per-field type, size and count limits, stored in a protected uploads directory and attached to notification emails.
* **Entry management** — every submission is stored in WordPress, with an admin list, filters, detail view, read/unread status and bulk actions.
* **CSV export** — export all entries or just one form, with UTF-8 BOM and spreadsheet-safe cell escaping.
* **Email templates** — reusable global templates, per-form sender, recipients, subject, body, reply-to, CC/BCC, HTML or plain text, and `[all-fields]` mail tags.
* **Spam protection** — per-form nonce, honeypot, time trap, per-IP rate limiting and optional Google reCAPTCHA v2/v3.
* **Webhooks and REST API** — send JSON payloads with HMAC signatures, and submit/read forms through `/wp-json/ajsb-contact-form/v1/`.
* **No-JS fallback** — forms still work when JavaScript is disabled.
* **Privacy support** — personal data exporter and eraser hooks.

== Installation ==

1. Upload the `ajs-contact-form` folder to `/wp-content/plugins/`.
2. Activate the plugin through the **Plugins** screen in WordPress.
3. Go to **AJS Contact Form → Add New** to create your first form.
4. Place `[ajsb_contact_form id="123"]` in a page, post or widget (replace `123` with your form ID).

For theme or template usage:

`echo do_shortcode( '[ajsb_contact_form id="123"]' );`

== Frequently Asked Questions ==

= Is Contact Form 7 required? =

No. AJS Contact Form is completely standalone.

= Where are uploaded files stored? =

In `wp-content/uploads/ajsb-contact-form/` using unguessable filenames. Direct public access is blocked by `.htaccess`, `web.config` and `index.php` guard files, and administrators download attachments through an authenticated, nonce-protected admin link on the entry details screen.

= How do I add a field to a form? =

Open the form editor, choose a field from the tag generator and edit its name/label in the **Form** tab. Fields marked with `*` are required.

= Can I use my own field types? =

Yes. Register them with the `ajsb_contact_form_field_definitions` filter and add matching validation via `ajsb_contact_form_fields` / `ajsb_contact_form_validation_errors`.

= Can I disable stored entries? =

Yes. Turn them off globally in **Settings** or per form under **Form settings**.

== External services ==

This plugin optionally connects to **Google reCAPTCHA** to protect contact forms from spam and automated submissions. It is disabled by default and only active when enabled in **Settings** (or on an individual form) with valid site and secret keys.

* **What the service is used for:** Verifying that a form submission comes from a human visitor using Google reCAPTCHA v2 (checkbox) or v3 (score-based verification).
* **What data is sent and when:**
  * When a visitor loads a page containing a form with reCAPTCHA enabled, their browser loads Google's script from `https://www.google.com/recaptcha/api.js`, which sends standard browser/device information and the visitor's IP address to Google.
  * When the form is submitted, the plugin sends the reCAPTCHA response token, the configured secret key, and the visitor's IP address to `https://www.google.com/recaptcha/api/siteverify`.
* **Provider policies:** This service is provided by Google LLC.
  * Privacy Policy: https://policies.google.com/privacy
  * Terms of Service: https://policies.google.com/terms

== Changelog ==

= 1.0.1 =
* Removed inline `<style>`, `<script>`, and `onclick` handlers; registered the hidden Entry Details screen via `add_submenu_page()` and moved delete confirmations to the enqueued admin script.
* Tightened input sanitization across admin form saves, submissions, and REST requests; stopped mutating `$_POST` in the REST submit handler; switched form tag sanitization to `wp_kses_post()`; ensured filters receive sanitized data.
* Added capability checks alongside nonce verification on all admin actions and entry views.
* Enforced full directory-deny rules in upload `.htaccess` and `web.config` guards, removed the `file_put_contents()` fallback in favor of `WP_Filesystem`, stored uploads with unguessable filenames, removed the `application/octet-stream` MIME fallback, and added authenticated admin attachment downloads.
* Added a REST API `permission_callback` on `GET /forms/{id}` to protect non-published forms and restricted frontend rendering and submissions to published forms.
* Hardened client IP resolution for rate limiting and reCAPTCHA to use `REMOTE_ADDR` by default instead of trusting `X-Forwarded-For`.
* Documented optional Google reCAPTCHA usage (data sent, timing, Privacy Policy, and Terms of Service) under `External services` in `readme.txt`.
* Fixed comma-separated parsing for conditional logic targets and step fields, and resolved PHP 8 undefined array key warnings.

= 1.0.0 =
* Initial release.
