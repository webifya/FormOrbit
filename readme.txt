=== FormOrbit ===
Contributors: mahfuzar
Tags: form, form builder, drag and drop, multi-step form, contact form
Requires at least: 6.2
Tested up to: 7.1
Requires PHP: 7.4
Stable tag: 7.1.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Build responsive forms visually with multi-step layouts, templates, SMTP delivery, imports, analytics, polls, quizzes, and secure entries.

== Description ==

FormOrbit is a visual WordPress form builder for contact forms, registrations, surveys, polls, quizzes, applications, feedback forms, and multi-step workflows. Build in WordPress, keep your entries in WordPress, and publish anywhere with a shortcode.

= A WordPress form builder for real business workflows =

Create responsive contact forms, lead-generation forms, quote requests, event registrations, customer surveys, scored quizzes, polls, job applications, booking requests, newsletter forms, and multi-step onboarding forms without writing code. FormOrbit keeps form management and submission data inside WordPress while giving administrators a focused visual builder.

Free and Pro share the complete field and design toolkit and the 40 core templates. Pro adds 75 more templates and licensed connections to payment gateways, CRMs, email marketing, spreadsheets, file storage, team chat, project tools, calendars, SMS providers and automation platforms.

= Build forms without code =

* Drag-and-drop field ordering with responsive live previews
* Multi-step forms with editable stage names and progress navigation
* Text, name, email, long text, dropdown, radio, checkbox, number, date, time, phone, website, consent, upload, rating, slider, hidden, HTML, heading, page-break, and CAPTCHA fields
* Safe field-type conversion while preserving compatible labels, choices, styling, and validation
* Conditional field visibility, required fields, validation, and AJAX submission
* 40 ready-to-customize templates for common business workflows
* All style presets, font family and font sizes, heading size, line height, colors, field spacing, button design, form padding and corner radius
* Calculations, groups, repeaters, signatures, agreements, commerce and WordPress post fields
* Scoped custom CSS, saved themes, responsive field widths and configurable icons

= Collect, understand, and manage responses =

* WordPress-native entry storage with filtering, pagination, deletion, and CSV export
* Polls with live percentage results
* Scored quizzes with configurable answers and points
* Analytics for views, unique visitors, engagement, submissions, conversion, dates, and individual forms
* Admin email notifications and customizable success messages or redirects
* Login requirements, submission limits, honeypot protection, and Google reCAPTCHA support

= Email delivery and migration tools =

* Built-in SMTP presets for Mailgun, Brevo, SendGrid, Amazon SES, Postmark, Mailjet, MailerSend, Gmail, Google Workspace, Microsoft 365, Outlook, Zoho Mail, and custom SMTP
* Import tools for WPForms, Gravity Forms, Fluent Forms, Contact Form 7, Formidable Forms, and Forminator
* JSON, CSV and XML form export, plus importing from public HTML form URLs
* One-click form and field duplication and easy shortcode or PHP-template copying
* Save & Continue, personalized visitor emails and scheduled email follow-ups
* Admin-only Edit this form links on public forms

= Upgrade to FormOrbit Pro =

[FormOrbit Pro](https://www.webninjallc.com/plugins/formorbit/) extends the same builder with:

* 75 Pro templates with their own designs, progress styles, calculations and multi-step flows
* Stripe, PayPal, and Square hosted checkout plus bank-transfer workflows
* An integrations directory: GoHighLevel, HubSpot, Salesforce (Web-to-Lead), Zoho CRM, Pipedrive, Mailchimp, AWeber, Brevo, ActiveCampaign, Kit, GetResponse, Google Sheets, Airtable, Notion, Google Drive, Dropbox, Slack, Microsoft Teams, Discord, Telegram, Trello, Asana, ClickUp, monday.com, calendars, and signed webhooks for n8n, Make, Zapier and Pabbly Connect
* Per-form automations with field mapping, conditions, payment triggers, retries and an activity log
* Twilio, Vonage, MessageBird, and Telnyx SMS notifications and scheduled SMS follow-ups, PDF attachments

Plans:

* [Single-site annual — $19.99/year](https://licenses.webninjallc.com/products/formorbit-pro/buy)
* [Up to 10 sites — $99.99/year](https://licenses.webninjallc.com/products/formorbit-pro-bundle/buy)
* [Up to 3 sites, lifetime — $249.99 one time](https://licenses.webninjallc.com/products/formorbit-lifetime/buy)

FormOrbit is created by Mahfuzar Rahman and maintained by Web Ninja LLC.

== Frequently Asked Questions ==

= Can I build multi-step forms in the free version? =

Yes. Add and rename stages, move fields between them, and publish the completed form with the generated shortcode.

= Where are submissions stored? =

Entries are stored in your WordPress database and managed from the FormOrbit Entries screen. FormOrbit does not require a third-party form-storage account.

= Can I send email through my own provider? =

Yes. Email Delivery includes presets for popular SMTP services and a custom SMTP option. Your provider may require an app password, SMTP credential, or verified sender domain.

= Does FormOrbit include spam protection? =

Yes. Forms use WordPress nonces, server-side validation, sanitization, a honeypot, rate protection, and optional Google reCAPTCHA.

= Can I import forms from another plugin? =

Yes. The Tools screen supports several popular WordPress form-builder exports. Both editions can also inspect a supported public HTML form from a website URL and convert its fields into an editable form.

= Does the free plugin collect payments? =

Product, quantity, price, donation and total fields are included in Free. Connecting a payment gateway requires Pro and a configured provider account. Card details are collected on the provider's secure hosted checkout page, not stored by FormOrbit.

= Will my forms disappear if FormOrbit Pro is deactivated? =

No. With FormOrbit Free 6.0 or newer active, all fields and design controls continue to work. External Pro integrations require an active Pro license. Saved service settings are retained when switching editions.

= Do I need FormOrbit Free when using Pro? =

No. FormOrbit Pro includes the shared builder and can run by itself. If both editions are installed, keep both updated to compatible versions.

== Installation ==

1. Upload the `formorbit` folder to `/wp-content/plugins/`.
2. Activate FormOrbit in the Plugins screen.
3. Open FormOrbit > Add New.
4. Build and save your form.
5. Copy the generated `[formorbit id="123"]` shortcode into any post or page.

== Screenshots ==

1. The builder: field library, multi-page canvas with layout controls, and field settings.
2. A published multi-step job application with step progress.
3. Template gallery with categories, search, feature filters and previews.
4. All forms with shortcodes, entry counts, conversion and status.
5. Entries with filters, starring, bulk actions and payment status.
6. Analytics with activity, conversion by form and a submission funnel.
7. Email Delivery with SMTP presets and a test email.
8. Import and export tools, including importing from a public form URL.

== Changelog ==

= 7.1.0 =
* Builder: "Add field" inside a page opens a searchable field picker and inserts into that page. Adding or switching pages scrolls only the canvas, so the builder no longer gets stuck. The Style tab always stays visible. Panel spacing, button spacing and field library names were tidied.
* Builder: the restore prompt only appears when an autosave really differs from the saved form.
* Preview: a real, interactive preview that uses the published renderer with your unsaved changes, in desktop, tablet and mobile sizes. Nothing submitted in the preview is saved, emailed, charged or sent to integrations.
* Fields: a Hide label option on every field, one type scale across all inputs, a redesigned rating field (3 to 10 points, stars, hearts, dots or numbers, sizes, colour and end labels), a slider with a filled track, live value, prefix and suffix, a compact phone country code that also accepts full international numbers, name fields that respect their width, and long text as a real resizable text area.
* Fields: text and number fields accept a default value, and number fields accept decimals.
* Multi-step forms: choose steps, bar, dots, a step counter or no progress indicator. Radios and checkboxes follow the form colours on light and dark designs.
* Follow-ups: email follow-ups are separate from SMS. SMS options only appear when FormOrbit Pro and an SMS provider are set up; saved SMS settings are kept while they are unavailable.
* Import and export: export one, several or all forms with dated, title-based file names. Several forms download as one file that imports in one step; older single-form files still import. Exports never include API keys, tokens, webhook URLs or license data.
* Import Public Form is now its own page that validates the address, explains why a page cannot be read, and lets you review the detected fields before a draft is created.
* Templates: the gallery separates Free and Pro templates. All 40 core templates remain free.

= 7.0.0 =
* New interface across every FormOrbit screen: a shared app bar, consistent page layouts, cleaner tables, and toasts in place of browser alerts. Built to sit comfortably inside WordPress admin.
* Builder: full-height three-pane workspace with a searchable field library, drag fields from the library onto any page, select several fields at once for bulk required/optional, duplicate, delete or move, full-screen mode, and device previews.
* Builder: undo and redo for every change, keyboard shortcuts (Ctrl+S, Ctrl+Z, Ctrl+D, Alt+arrows, Delete, /), and server-side autosave every few seconds with a restore prompt. Saving as a draft keeps a form off the site until you publish it.
* Conditional logic: multiple rules per field with show or hide, match all or any, a "does not contain" operator, and rules that read answers from earlier pages.
* Fields: optional help text shown under any field and announced to screen readers.
* Templates: a new library of 40 individually designed templates in 12 categories, including multi-step applications, bookings, orders and donations, calculators and assessments, surveys and file collection. Every template installs in the free plugin with one click; payment templates note that collecting money needs a Pro gateway.
* Templates gallery with category navigation, search, feature filters and a full preview of every page before you install.
* Each template has its own design: a palette, a system font stack, field shape, button style, width and one of five layouts. The gallery previews show each template's actual design.
* Appearance: a new field layout setting (stacked labels, labels beside fields, underlined, filled fields, or a card with a header band) and six more system font stacks that load no external files.
* Donation fields can offer up to six suggested amounts as buttons next to a custom amount, with a currency prefix.
* Entries: filter by form, read state, starred, drafts, date range and keyword; bulk mark read, unread, star or delete; an entry detail view with previous and next, print, payment details and internal notes.
* Entries CSV export now follows the active filters and writes one row per entry, with columns keyed by field ID. Fields that share a label get separate columns, labelled with the field ID, so values never overwrite each other. The 6.x layout (one row per field value, now with a Field ID column) is still available as "Legacy CSV" on the Entries screen. Spreadsheet apps open both with the correct encoding.
* Analytics: date ranges, comparison with the previous period, a daily activity chart, conversion by form and a view-to-submit funnel.
* Front end: refreshed step indicator and progress bar, page transitions that respect reduced-motion settings, focus moves to each new page, fields with errors are highlighted and marked for assistive technology, a loading state on submit, and a clearer confirmation.
* Fixed: total fields placed on a page now update live as products, quantities and shipping change.
* Fixed: the forms list search box now filters forms.
* Fixed: forms with their own total field no longer show a second automatic order total.
* All 6.x forms, entries, settings, payments and shortcodes keep working without changes.

= 6.0.5 =
* Moved optional site-profile reporting to the new Web Ninja license service host, with automatic fallback to its legacy route.
* Pro plan buttons now open checkout directly; the Lifetime plan covers up to 3 websites.
* Added an entry-status hook so add-ons can show payment state beside each entry.
* Choice values stored with prices (Option|19.99) now display as "Option (19.99)" in entries, CSV exports, emails, PDFs and merge tags.
* Fixed PHP warnings for date rules and nested field widths saved before those settings existed.
* Fixed an invalid pattern on the reCAPTCHA project ID field that modern browsers rejected.
* Save & Continue resume links now keep the current page on private-network and staging hosts.
* Moving a form to the trash now reports failures instead of silently doing nothing.
* Product, option and shipping choices are checked against the form's configured options on submission, and quantity and donation amounts against their limits.
* Price and total fields remember their currency, and live totals now handle field groups, repeaters and zero-decimal currencies such as JPY.
* The Product Order and Donation templates now use priced product, quantity and donation fields.
* New WordPress.org banner and screenshots; External services section clarified.

= 6.0.4 =
* Wait at least 30 days from recorded first use before showing the review request, regardless of the number of forms.

= 6.0.3 =
* Keep third-party and review notices out of FormOrbit admin panels.
* Preserve actionable FormOrbit notices outside panel content and leave other WordPress screens unchanged.

= 6.0.2 =
* Rename editor stages to pages, preserving custom names.
* Page tabs and newly added pages scroll to their editor section with keyboard focus and reduced-motion support.

= 6.0.1 =
* Hide the Pro field catalog in Free while preserving existing saved fields.
* Hide calling codes when country selection is disabled.
* Add per-field font family, size, weight and italic controls.
* Preserve edited preset colors and improve appearance settings layout.

= 6.0.0 =
* Shared builder feature set across Free and Pro: advanced fields, all templates and presets, typography, custom CSS, saved themes, access controls, Save & Continue, visitor email templates and PDF notifications.
* Form exports in JSON, CSV and XML and public HTML form importing are now available in Free.
* Pro licensing now gates external payment, CRM, calendar, SMS and automation integrations rather than field and design controls.
* Added heading size, line height, form padding, form corner radius, input padding and label-weight settings.
* Added admin-only public-form editing links and a WordPress toolbar menu.
* Fixed cross-stage drag-and-drop commits, responsive field widths, nested field editing and move-out controls, icon alignment and save error feedback.
* Improved preview typography and submit styling, retained nested saved-progress values, refreshed expired draft tokens, and corrected access scheduling to use the WordPress timezone.
* Preserved existing form IDs, shortcodes, fields, entries and dormant service configuration.

= 5.0.2 =
* Automatically refresh expired submission tokens and retry once without clearing entered fields.
* Keep security validation enabled and avoid retrying ambiguous network failures.

= 5.0.1 =
* Fix preview stylesheet loading so the popup does not appear at the page bottom.
* Keep editor scroll position while opening and closing preview.
= 5.0.0 =
* Display stages as connected editor sections and move fields between them.
* Duplicate fields, configure scoped custom CSS, and use rich-text confirmation messages.
* Show the submit button on the editor canvas with left, center, or right alignment.
* Reveal embed codes immediately after saving a new form.
* Customize stage heading size and hide public stage names.
* Add hex color inputs and seven distinct free appearance presets.
* Improve national phone-number grouping for supported default countries.

= 4.9.5 =
* Renamed Usage Insights to Compatibility Profile and replaced the technical explanation with concise customer-friendly guidance.
* Clarified that compatibility reporting never includes forms, entries, passwords, payment information, or visitor data.
* Expanded the WordPress.org description with practical form use cases and Pro workflow examples.

= 4.9.4 =
* Replaced the style-preview Dashicon with a centered, self-contained preview symbol.
* Matched the preview button height and alignment to the adjacent Style Preset selector.

= 4.9.3 =
* Replaced the Create Form Dashicon with a self-contained SVG so the symbol remains visible with FormOrbit Pro and custom admin styles.
* Normalized the Create Form icon size, alignment, and contrast across supported WordPress admin themes.

= 4.9.2 =
* Improved site-profile compatibility and surfaced server validation messages.
* Made profile synchronization automatic when a valid Pro license is active.
* Rebuilt the Upgrade to Pro screen with a complete categorized feature showcase.

= 4.9.1 =
* Added support for the reorganized Pro form Settings workspace.
* Improved direct links to editor settings and document options.

= 4.9.0 =
* Added optional site-profile reporting for Free and Pro installations.
* Added transparent usage-sharing controls and disclosure in FormOrbit Settings.
* Added daily profile refreshes with a stable installation identifier.

= 4.8.3 =
* Replaced the Plugins screen Settings shortcut with a direct Add New Form action.
* Corrected vertical alignment for icons in create, preview, field, embed, copy, and resource buttons.
* Improved consistent button spacing across the form manager, builder, and Tools screens.

= 4.8.2 =
* Improved the installed-plugin description to communicate FormOrbit's main use cases and capabilities.
* Added a prominent Go Pro action beside Settings and Deactivate; it disappears automatically when Pro is active.

= 4.8.1 =
* Rebuilt the WordPress.org description around clear use cases, Free features, migration tools, security, and data ownership.
* Added a complete FAQ and transparent FormOrbit Pro feature and pricing information.

= 4.8.0 =
* Added builder compatibility and upgrade previews for Pro commerce fields, SMS providers, scheduled follow-ups, and public URL importing.
* Extended safe field-type conversion for the new Pro field families.

= 4.7.1 =
* Merged the standard and recommended Pro field catalogs into one field picker.
* Added provider presets for Mailgun, Brevo, SendGrid, Amazon SES, Postmark, Mailjet, MailerSend, Gmail, Microsoft 365, Zoho Mail, and custom SMTP.
* Clarified safe field-type conversion in the builder.

= 4.7.0 =
* Added Analytics & Reporting with form views, session-based unique visitors, engaged visitors, submissions, conversion, daily activity, form filters, and date ranges.
* Added safe field-type conversion to the field settings panel.
* Added a Settings action beside Deactivate on the WordPress Plugins screen.
* Added a polite, dismissible WordPress.org review request for established Free installations.
* Corrected editor field-icon vertical alignment.
* Improved Pro integration empty states and prevented audience/list controls from being cut off.
* Added the Free-side compatibility layer and upgrade preview for Pro WordPress Post Fields.

= 4.6.3 =
* Added WordPress.org plugin banners, icons, and screenshots.
* Improved plugin branding, directory listing presentation, and readme formatting.
* Fixed minor interface inconsistencies.

= 4.6.1 =
* Added directory screenshots, plugin icons, and banner assets.
* Fixed minor presentation issues.

= 4.6.0 =
* Added international phone entry with a configurable default country, visitor country selector, live formatting, and E.164-style server validation.
* Added customizable child-field widths inside Pro groups and repeaters, with responsive full-width defaults for newly added children.
* Added a compact live width control beside nested child actions.
* Improved live move-out and drag-out behavior for fields nested inside Pro containers.

= 4.5.0 =
* Kept the stage and Add field toolbar visible while scrolling long forms.
* Added responsive one-to-four-column option layouts for checkbox, radio, poll, and quiz fields.
* Expanded the native icon gallery with common business, communication, product, scheduling, accessibility, and social icons.
* Improved the live builder and real-form preview for option-column layouts.
* Added a guided advanced-calculation editor for FormOrbit Pro.

= 4.4.4 =
* Fixed the Group and Repeater child-field popup layout so controls remain organized and responsive.
* Added persistent live-canvas actions for moving or deleting child fields.
* Added drag-out support for moving a nested child back into the main form.
* Replaced the wide Pro duplicate-field button with a compact accessible icon action.

= 4.4.3 =
* Kept general product information in Free while moving licensed documentation, changelog, and support resources to Pro.

= 4.4.2 =
* Moved Field Group and Repeater child settings into a spacious responsive modal.
* Made child fields on the live canvas and in the sidebar open the same focused editor.
* Improved child-field labels, numeric controls, choices, content editors, and actions at every screen size.

= 4.4.1 =
* Added direct selection and focused editing for fields nested inside Pro groups and repeaters.
* Replaced the crowded advanced child-field layout with a compact field navigator and organized single-field editor.
* Improved nested-field action reliability and added a responsive baseline for every public form.

= 4.4.0 =
* Rebuilt Field Group and Repeater editing as an interactive live-builder experience.
* Added drag-and-drop movement of compatible top-level fields into groups and repeated rows.
* Added inline editing for group, repeater, and child-field labels directly on the canvas.
* Added drag handles for reordering fields inside containers and inline child removal.
* Added a one-click action for moving a child field back to the main form.
* Added automatic expansion of Name and Address fields into their editable component fields.
* Moved detailed child options into a compact Advanced settings panel.
* Preserved licensed container schemas when Pro is temporarily inactive.

= 4.3.1 =
* Reorganized the FormOrbit admin menu around common form-building workflows.
* Moved Import / Export into a consolidated Tools screen.
* Added a Resources area with direct links to the FormOrbit changelog and product page.
* Moved licensed Support & Feedback access into Tools to reduce sidebar clutter.
* Preserved old Import / Export bookmarks with an automatic redirect to Tools.

= 4.3.0 =
* Replaced the example-only style preview with the form currently open in the builder.
* Added a Preview button beside Save form for opening the current unsaved form in a same-page modal.
* Added desktop, tablet, and mobile viewport controls to the live preview.
* Added live multi-stage navigation and current appearance settings, field layouts, Pro fields, and safely scoped custom CSS to previews.
* Added shared Undo and Redo controls with keyboard shortcuts and a 60-step builder history.
* Added history coverage for fields, stages, nested containers, appearance settings, confirmations, and access controls.

= 4.2.0 =
* Added nested-field builder support for true Pro Field Group and Repeater containers.
* Added compact child-field editing with type, label, placeholder, choices, required status, and numeric controls.
* Added drag-to-reorder controls for fields inside Pro containers.
* Added an explicit compatibility conversion path for legacy groups and single-value repeaters.
* Improved builder previews so groups and repeaters display their actual child-field layouts.

= 4.1.2 =
* Replaced the large editor Embed panel with a compact Embed button beside Save form.
* Added an accessible, responsive Embed dialog for copying the WordPress shortcode or PHP template code.
* Added overlay and Escape-key closing with focus returned to the Embed button.

= 4.1.1 =
* Added a persistent Embed panel directly to the form editor.
* Added one-click copying for the WordPress shortcode.
* Added a ready-to-copy PHP template snippet for trusted theme and plugin templates.
* Revealed both embed formats immediately after a new form is saved for the first time.

= 4.1.0 =
* Added the advanced Divider design panel used by FormOrbit Pro.
* Added live Divider previews for labels, solid, dashed, dotted, and double rules.
* Expanded the searchable Pro field-icon gallery with 28 additional business, content, device, and workflow icons.
* Added a Pro-only one-click field duplication shortcut in the builder.

= 4.0.0 =
* Completed the FormOrbit filename transition by removing the legacy webform.php entry file.
* Standardized the distributable package on formorbit.php and FormOrbit-branded include filenames.
* Established a clean major-version baseline for future WordPress.org and direct updates.

= 3.2.0 =
* Renamed the primary plugin entry file to formorbit.php.
* Renamed all PHP include files from class-webform-* to class-formorbit-*.
* Added an automatic legacy entry-file migration so existing installations remain activated after updating.

= 3.1.1 =
* Renamed generated form-management, email-delivery, import, submission, and AJAX actions to FormOrbit.
* Kept legacy action handlers so existing saved links and integrations continue working.

= 3.1.0 =
* Renamed all user-facing admin page URLs from webform to formorbit, with safe redirects for saved legacy links.
* Added an accessible Hide label on public form option for supported fields.
* Added compatibility support for the new Pro Divider element.
* Fixed Pro field schema sanitization when premium field types are enabled.

= 3.0.3 =
* Changed the generated and displayed shortcode to `[formorbit id="123"]`.
* Kept the previous shortcode available only as a compatibility alias for existing embeds.
* Moved every upgrade action to the organized `/plugins/formorbit/` marketing page.

= 3.0.2 =
* Connected every Free upgrade action to the dedicated FormOrbit Pro marketing page.
* Updated product branding and campaign tracking for the new FormOrbit purchase journey.

= 3.0.1 =
* Renamed the plugin to FormOrbit with the unique `formorbit` slug and text domain.
* Updated Free and Pro upgrade messaging, menus, settings, and documentation to the FormOrbit product identity.
* Preserved the existing shortcode, stored forms, entries, hooks, and internal identifiers for backward compatibility.

= 3.0.0 =
* Moved webhook delivery completely into the separately distributed Pro add-on.
* Sanitized submitted field values before validation, conditions, and extension hooks.
* Hardened decoded builder settings and form schemas before storage.
* Expanded the Google reCAPTCHA external-service disclosure.
* Updated the WordPress.org contributor identity and removed the unavailable generic plugin URI.

= 2.7.1 =
* Added past-only, future-only, unrestricted, and custom ranges for Date fields.
* Added server-side date range validation using the WordPress site date.
* Added adjustable visible rows for Long Text fields with live builder previews.
* Added shared support for the expanded Pro field-icon gallery.

= 2.7.0 =
* Added a dedicated Name field with responsive first-name and last-name inputs.
* Added the Rich Text / Agreement field to the visible Pro field catalog.
* Added shared builder support for Pro rich-text editing, media, previews, and safe frontend rendering.
* Preserved Rich Text fields in locked mode when FormOrbit Pro is unavailable.

= 2.6.2 =
* Moved the secure Preview shortcut beside each active form title.
* Simplified hover actions by removing the duplicate Preview link.

= 2.6.1 =
* Redesigned the Forms screen as a unified, compact management dashboard.
* Added segmented All Forms and Trash navigation with clear counts.
* Added instant form-title and ID search.
* Added one-click shortcode copying with visual confirmation.
* Improved form metadata, action discoverability, entry links, status badges, dates, and responsive mobile cards.

= 2.6.0 =
* Added an All/Trash switch to the Forms screen with secure restore and permanent-delete actions.
* Permanently deleting a trashed form now also removes its stored entries.
* Consolidated confirmation-related extension controls into the Confirmation panel.
* Added discoverable previews for Pro visitor emails, Save & Continue, and PDF attachments.
* Clarified the difference between admin notification delivery and visitor confirmations.

= 2.5.1 =
* Fixed empty builder alignment on blank and failed-import forms.
* Improved Formidable XML field discovery and normalized JSON or serialized choice data into individual options.
* Prevented imports without a usable form structure from creating empty forms.

== Upgrade Notice ==

= 7.1.0 =
Fixes the builder issues reported in 7.0.0, adds a real preview, new field options and multi-form import and export. Existing forms, entries and settings are unchanged.

= 7.0.0 =
A redesigned FormOrbit with a new builder, 40 templates and better entries and analytics. Existing forms and entries are unchanged. Entries CSV exports now use one row per entry; the previous layout remains available as Legacy CSV.

= 4.0.0 =
This release removes the historical webform.php compatibility loader. Sites upgrading directly from a version older than 3.2.0 may need to reactivate FormOrbit once after installing the update.
* Moved Email Delivery directly below Add New for faster access.
* Added the safe label markup extension used by licensed field icons.

= 2.5.0 =
* Added JSON, CSV, and XML form imports with automatic format detection.
* Added dedicated Formidable Forms and Forminator migration support.
* Added a unified Import / Export screen with licensed Pro export tools.
* Preserved stages, fields, settings, conditional rules, and Pro field data when moving FormOrbit exports.

= 2.4.1 =
* Upgraded the Forms screen with native hover actions for editing, settings, duplication, trash, and secure previews.
* Added entry, embed, status, creation date, and update date columns.
* Added responsive form-list behavior and direct editor settings links.

= 2.0.0 =
* Added desktop, tablet, and mobile builder preview widths.
* Added Free previews for reusable Pro themes and per-field styling.
* Added a licensed field-style schema and frontend extension path.
* Improved responsive field layouts and mobile fallbacks.

= 1.9.0 =
* Added a transparent Free/Pro preset selector with all premium preset names visible.
* Added previews of Pro typography, color, layout, border, button, and custom CSS controls.
* Added frontend design variables for licensed typography, sizing, colors, width, spacing, and corner controls.
* Added a safe extension pipeline for scoped per-form Pro CSS.

= 1.8.0 =
* Added accurate visual builder previews for every standard field type.
* Added native-looking upload, consent, choice, date, time, rating, slider, CAPTCHA, HTML, hidden, and heading previews.
* Added dedicated calculation, field-group, and e-signature previews when FormOrbit Pro is active.
* Improved field-card spacing, labels, responsive behavior, and selected-state clarity.

= 1.7.1 =
* Redesigned the reCAPTCHA settings screen and corrected checkbox sizing.
* Added Google Cloud reCAPTCHA checkbox support using Enterprise assessments.
* Kept classic and migrated v2 SiteVerify compatibility for existing keys.
* Added Site Key, Cloud project, restricted API key, and expected-action controls.
* Added Pro integration cards to the locked Pro feature section.

= 1.7.0 =
* Replaced the permanent field sidebar with a spacious, icon-based Add Field picker.
* Added an Integrations tab inside the form editor with clear Free and Pro states.
* Improved the Pro feature recommendations and expanded the main form canvas.
* Added accessible keyboard and backdrop controls for the field picker.

= 1.6.1 =
* Added template and style-preset extension APIs for licensed Pro releases.

= 1.6.0 =
* Reorganized form settings into Field, Confirmation, Access, and Style panels.
* Made the field palette more compact and professional.
* Added locked Pro field previews to the free builder.
* Added global Google reCAPTCHA v2 configuration and server verification.
* Added import conversion for WPForms, Gravity Forms, Fluent Forms, and Contact Form 7 exports.
* Suppressed unrelated plugin notices only inside the form editor.
* Improved color controls and settings-page styling.

= 1.5.0 =
* Added visible stage rename controls.
* Added an automatic template chooser when creating a new form.
* Added time, slider, rating, hidden, safe HTML, math CAPTCHA, and page-break tools.
* Added Modern, Minimal, and Rounded presets with configurable colors.
* Added extension APIs for Pro calculations, grouped layouts, and signatures.

= 1.4.1 =
* Added a filtered submission response for licensed payment and automation add-ons.

= 1.4.0 =
* Changed the author URI to Mahfuzar Rahman's WordPress.org profile.
* Added poll fields with live aggregate results after submission.
* Added scored quiz questions with configurable correct answers and points.
* Added 10 free starter templates plus a blank-form option.
* Added a template library page and one-click template loading.
* Updated the Pro offer to include 20 additional premium templates.

= 1.3.0 =
* Added direct checkout links for annual single-site, annual 10-site bundle, and lifetime FormOrbit Pro plans.
* Added Pro capability previews inside the form builder.
* Added login requirements, submission limits, and custom closed-form messages.
* Added submission timing checks to strengthen automated spam protection.
* Prevented file uploads before non-file validation succeeds and cleaned up partial multi-file failures.
* Improved upload error handling and extension points for licensed add-ons.

= 1.2.1 =
* Updated plugin branding for Mahfuzar Rahman and Web Ninja LLC.
* Added complete GPL-compatible license headers.
* Updated WordPress compatibility metadata through version 7.0.
* Corrected field-label internationalization for WordPress.org validation.
* Added documented extension hooks for optional add-ons and integrations.
* Removed development-only hidden files from the distribution.

= 1.2.0 =
* Added visual conditional logic for showing fields from earlier answers.
* Added secure file uploads with extension and size restrictions.
* Added URL and consent fields.
* Added configurable submit labels and confirmation redirects.

= 1.1.0 =
* Added entry filtering, pagination, deletion, and safe CSV export.
* Added one-click form duplication and unsaved-change protection.
* Prevented duplicate labels from overwriting submission data.
* Strengthened option validation, schema limits, field identifiers, and rate limiting.
* Improved multi-step accessibility and checkbox validation.
* Added backward compatibility for existing v1.0 submission data.

= 1.0.0 =
* Initial release.

== External services ==

= Google Fonts (optional) =

Selecting a Google font loads its stylesheet and font files from Google on pages containing the form. The visitor browser connects to Google, which receives normal request information such as the IP address. Choose Theme default or a system font to avoid these requests. Terms: https://policies.google.com/terms . Privacy: https://policies.google.com/privacy .

= Public form importing =

When an administrator supplies a public form URL, FormOrbit requests that page from its website to read supported HTML fields. The destination receives the server IP address and requested URL. No form entries, license keys or integration credentials are included. Only import forms you have permission to reuse.

= Google reCAPTCHA (optional) =

Used only when an administrator enables reCAPTCHA, supplies credentials and adds a CAPTCHA field to a form. On those pages the browser loads the reCAPTCHA script from `google.com`. On submission, classic mode sends the response token and visitor IP address to Google's SiteVerify API; reCAPTCHA Enterprise mode sends the response token, site key, action, visitor IP address and browser user agent to the reCAPTCHA Enterprise assessments API.

Service: https://www.google.com/recaptcha/about/ . Terms: https://policies.google.com/terms . Privacy: https://policies.google.com/privacy . Google Cloud terms: https://cloud.google.com/terms/service-terms .

= SMTP email delivery (optional) =

When an administrator enables SMTP on the Email Delivery page, outgoing WordPress and form emails (recipients, subject, message and attachments) are sent through the mail server the administrator selects, such as Mailgun, Brevo, SendGrid, Amazon SES, Postmark, Mailjet, MailerSend, Gmail, Microsoft 365 or Zoho. Each provider's own terms and privacy policy apply.

= Compatibility Profile (optional, off by default) =

Only after an administrator turns on "Compatibility profile" in FormOrbit settings, the site sends a daily profile to Web Ninja LLC at `licenses.webninjallc.com` to help with compatibility and support. It contains the site URL, site name, administrator email, WordPress, PHP and theme versions, locale, timezone, multisite status, environment type and FormOrbit version. It never includes forms, entries, visitor data, passwords or payment information. Turn the setting off at any time to stop it. An active FormOrbit Pro license sends the same profile as part of license validation.

Terms and privacy: https://www.webninjallc.com/plugins/formorbit/ .

Site owners are responsible for disclosing this service in their own privacy policy and complying with Google's terms, privacy policy, quotas, and billing requirements.
