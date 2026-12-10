<p align="center">
  <a href="https://webninjallc.com/plugins/formorbit"><img src=".github/media/hero.png" alt="FormOrbit: a visual WordPress form builder" width="100%"></a>
</p>

<p align="center">
  <a href="https://wordpress.org/plugins/formorbit/"><img alt="WordPress.org" src="https://img.shields.io/wordpress/plugin/v/formorbit?label=WordPress.org&color=7c5cff&style=flat-square"></a>
  <img alt="Requires WordPress 6.2+" src="https://img.shields.io/badge/WordPress-6.2%2B-0c0d24?style=flat-square&logo=wordpress">
  <img alt="Tested up to 7.1" src="https://img.shields.io/badge/tested%20up%20to-7.1-0c0d24?style=flat-square">
  <img alt="PHP 7.4+" src="https://img.shields.io/badge/PHP-7.4%2B-0c0d24?style=flat-square&logo=php&logoColor=white">
  <a href="LICENSE"><img alt="GPLv2 or later" src="https://img.shields.io/badge/license-GPLv2%2B-3ee6c1?style=flat-square"></a>
</p>

<p align="center">
  <a href="https://webninjallc.com/plugins/formorbit"><b>Website</b></a> ·
  <a href="https://wordpress.org/plugins/formorbit/"><b>WordPress.org</b></a> ·
  <a href="https://licenses.webninjallc.com/products/formorbit-pro/buy"><b>Get Pro</b></a> ·
  <a href="readme.txt"><b>Changelog</b></a>
</p>

---

FormOrbit is a visual form builder for WordPress. Build contact forms, multi-step applications, bookings, surveys, polls and scored quizzes on one drag-and-drop canvas. Publish them anywhere with a shortcode, and keep every entry inside your own WordPress database.

Free and Pro share the complete builder: every field type, the 40 core templates, design controls and export formats. Pro adds 75 more templates and licensed connections to payment gateways, CRMs, spreadsheets, chat, project tools, calendars, SMS and automation platforms.

## Build

<img src=".github/media/builder.png" alt="FormOrbit builder with pages, fields and settings panel" width="100%">

- Drag-and-drop canvas with named pages, five progress styles and a live interactive preview at desktop, tablet and phone sizes
- 25+ field types, including name, phone with country codes, address, date and time, rating, slider, upload, signature, repeater, groups, calculations, products and post fields
- Multi-rule conditional logic (show or hide, match all or any, across pages), validation, bulk editing, undo and redo, and autosave
- 40 individually designed templates in 12 categories: contact, quotes, bookings, hiring, onboarding, events, surveys, orders and donations, membership, applications, calculators and file collection
- Presets, saved themes, Google Fonts, per-field typography, spacing, radius, icons and scoped custom CSS

<table>
  <tr>
    <td width="62%"><img src=".github/media/templates.png" alt="Template gallery"></td>
    <td width="38%"><img src=".github/media/frontend.png" alt="A published multi-step job application"></td>
  </tr>
  <tr>
    <td><sub>Browse, filter and preview 40 templates</sub></td>
    <td><sub>The published form inherits your theme</sub></td>
  </tr>
</table>

## Collect

<img src=".github/media/entries.png" alt="Entries screen with submitted data and status badges" width="100%">

- WordPress-native entries with filtering, status badges, deletion and CSV export
- Save & Continue with secure, expiring resume links sent by email
- Admin and visitor emails, scheduled follow-ups and PDF attachments
- Honeypot, timing checks, rate limits, login requirements, submission limits and Google reCAPTCHA (classic or Enterprise)
- Built-in SMTP delivery with presets for Mailgun, Brevo, SendGrid, Amazon SES, Postmark, Gmail, Microsoft 365 and more

## Understand

<img src=".github/media/analytics.png" alt="Analytics with views, visitors, engagement and conversion per form" width="100%">

Views, unique visitors, engagement, submissions and conversion for each form and date range, with live poll percentages and quiz scoring.

## Move in, move out

- Import from WPForms, Gravity Forms, Fluent Forms, Contact Form 7, Formidable Forms and Forminator
- Rebuild any public HTML form from its URL
- Export forms as JSON, CSV or XML

<img src=".github/media/forms.png" alt="All forms with shortcodes, entry counts and embeds" width="100%">

## Getting started

1. Install **FormOrbit** from *Plugins → Add New*, or upload a release zip.
2. Open **FormOrbit → Templates**, pick a template and press **Use template** (or start blank from **Add New**), then **Publish**.
3. Paste the shortcode into any page:

```text
[formorbit id="123"]
```

The builder's **Embed** button also gives you a PHP snippet for theme templates.

## FormOrbit Pro

| Plan | Websites | Price |
| --- | --- | --- |
| [Pro annual](https://licenses.webninjallc.com/products/formorbit-pro/buy) | 1 | $19.99 / year |
| [Pro bundle](https://licenses.webninjallc.com/products/formorbit-pro-bundle/buy) | 10 | $99.99 / year |
| [Lifetime](https://licenses.webninjallc.com/products/formorbit-lifetime/buy) | 3 | $249.99 once |

Pro adds 75 templates and connects forms to Stripe, PayPal and Square checkout; HighLevel, HubSpot, Salesforce, Zoho CRM and Pipedrive; Mailchimp, AWeber, Brevo, ActiveCampaign, Kit and GetResponse; Google Sheets, Airtable, Notion, Google Drive and Dropbox; Slack, Teams, Discord and Telegram; Trello, Asana, ClickUp and monday.com; Google, Outlook and Apple calendars, Calendly, Cal.com and Acuity; Twilio, Vonage, MessageBird and Telnyx SMS; and signed webhooks for n8n, Make, Zapier and Pabbly.

## Development

```bash
php .github/tests/parity.php
```

```bash
FORMORBIT_TEST_DEPS=/path/to/node_modules node .github/tests/builder.cjs
```

The builder test drives the real editor in Chromium through Playwright. CI runs both on every push. Pushing a version tag that matches `formorbit.php` and the `Stable tag` deploys to WordPress.org.

## License

GPLv2 or later. Built by [Web Ninja LLC](https://webninjallc.com).
