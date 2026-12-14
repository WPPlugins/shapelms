=== ShapeLMS ===
Contributors: shapekode22
Tags: courses, elearning, learning management system, education,lms
Requires at least: 6.6
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 1.0.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

A fast, modern learning management system. Build courses with lessons and quizzes, enroll students, track progress and sell courses.

== Description ==

ShapeLMS turns your WordPress site into an online school. It is built on custom database tables so it stays fast with thousands of students.

**Course building**

* Drag-and-drop course builder with topics, lessons and quizzes
* Video lessons (YouTube, Vimeo, self-hosted, embed), attachments and free preview lessons
* Course level, duration, requirements, outcomes, target audience and intro video
* Course categories and tags
* Gutenberg blocks and Elementor widgets

**Quizzes**

* Single choice, multiple choice, true/false, short answer and fill-in-the-blank questions
* Time limits, attempt limits, pass marks, random order and instant or end-of-quiz feedback
* Server-side grading; correct answers are never sent to the browser before a question is answered

**Students**

* Enrollment, progress tracking, resume where you left off
* Sequential learning (lock lessons until the previous one is done) and prerequisite courses
* Front-end Sign in, Sign up, forgot-password and reset-password pages, so students never see wp-login.php
* Student dashboard with courses, quiz attempts, wishlist, purchases and profile
* Course reviews, per-lesson Q&A and announcements

**Instructors**

* Instructor registration with admin approval
* Instructor dashboard with courses, students, Q&A and announcements
* Multiple instructors per course

**Selling**

* Free courses, or paid courses through the built-in checkout (Stripe, PayPal, cash on delivery and bank transfer) or WooCommerce

**Core**

* Email notifications with editable templates
* Reports: enrollments, completions and revenue
* Course archive with search, category, level, price and sort filters
* REST API, WP-CLI commands, course import/export and a six-course sample pack
* GDPR export and erasure, translation-ready, RTL-ready, works with any theme

== External services ==

ShapeLMS only connects to third-party services when you enable them or add their content. No data is sent to the plugin author.

**Stripe** (optional, Settings → Selling). When Stripe is enabled, the checkout page loads Stripe.js from https://js.stripe.com and, when a student pays, the plugin sends the order amount, currency, order number, the buyer's billing email, your site name and site URL to the Stripe API to create and confirm the payment. Card details are entered in Stripe's own form and never reach your server. Stripe may also call your site's webhook endpoint. [Terms](https://stripe.com/legal/ssa) · [Privacy](https://stripe.com/privacy)

**PayPal** (optional, Settings → Selling). When PayPal is enabled, the checkout page loads the PayPal JS SDK from https://www.paypal.com and, when a student pays, the plugin sends your PayPal API credentials to obtain an access token (cached), then the order amount, currency, order number and your site name to the PayPal Orders API to create and capture the payment, and calls PayPal's webhook verification endpoint to validate notifications. [Terms](https://www.paypal.com/legalhub/home) · [Privacy](https://www.paypal.com/privacy)

**YouTube** (when an instructor adds a YouTube lesson or intro video). The video is embedded from https://www.youtube-nocookie.com; the visitor's browser loads the player from YouTube, which receives the visitor's IP address and browser data. [Terms](https://www.youtube.com/t/terms) · [Privacy](https://policies.google.com/privacy)

**Vimeo** (when an instructor adds a Vimeo lesson or intro video). The video is embedded from https://player.vimeo.com with "do not track" enabled; Vimeo receives the visitor's IP address and browser data. [Terms](https://vimeo.com/terms) · [Privacy](https://vimeo.com/privacy)

**Other video providers.** If an instructor pastes a URL from another provider that WordPress supports for oEmbed, your server requests the embed code from that provider (cached for a day) and the visitor's browser loads the player from it. The provider receives your server's IP address and the video URL, and the visitor's IP address and browser data.

**Embed code.** If an instructor pastes embed code from Wistia, Loom, Bunny Stream, Dailymotion or Vidyard into a lesson, the visitor's browser loads the player from that service, which receives the visitor's IP address and browser data. Wistia: [Terms](https://wistia.com/terms) · [Privacy](https://wistia.com/privacy). Loom (Atlassian): [Terms](https://www.atlassian.com/legal/atlassian-customer-agreement) · [Privacy](https://www.atlassian.com/legal/privacy-policy). Bunny Stream: [Terms](https://bunny.net/tos/) · [Privacy](https://bunny.net/privacy/). Dailymotion: [Terms](https://www.dailymotion.com/legal/terms) · [Privacy](https://legal.dailymotion.com/en/privacy-policy/). Vidyard: [Terms](https://www.vidyard.com/terms/) · [Privacy](https://www.vidyard.com/privacy/)

**Course import.** Only when an administrator imports a course JSON file that references image URLs: your server downloads each image into the media library. The host of each image receives your server's IP address and your site URL (WordPress's standard HTTP user agent). No other data is sent.

**Demo and sample courses.** If you install the demo course from the setup wizard or the sample course pack (ShapeLMS → Tools → Import / Export), their lessons and intro videos are embedded from YouTube and Vimeo. Visitors who open them connect to those services as described above.

== Source code ==

The JavaScript for the admin app, course builder and blocks is shipped unminified in the `src/` folder; the built files are in `assets/build/`. To rebuild: `npm install && npm run build`.

== Credits ==

The course builder uses [dnd kit](https://github.com/clauderic/dnd-kit) (MIT license, Copyright (c) 2021 Claudéric Demers) for drag and drop. The licence text is in `licenses/dnd-kit-LICENSE.txt`.

== Installation ==

1. Upload the plugin to `/wp-content/plugins/` or install it from the Plugins screen.
2. Activate it. The setup wizard opens automatically. Activation creates five pages: Dashboard, Checkout, Become an Instructor, Sign in and Sign up. You can assign other pages in ShapeLMS → Settings → General.
3. Create your first course under ShapeLMS → Courses → New course.

== Frequently Asked Questions ==

= Is there a limit on courses or students? =

No. There are no limits and no locked features.

= Can I use my own theme? =

Yes. Templates can be overridden by copying them to `your-theme/shapelms/`.

= What happens when I delete the plugin? =

Nothing is deleted unless ShapeLMS → Settings → General → "Delete all data on uninstall" is checked. When it is, courses, enrollments, progress, orders and the plugin's pages and settings are removed.

= Does it work with WooCommerce? =

Yes. Choose WooCommerce as the commerce engine in Settings → Selling. Each paid course gets a hidden product automatically and its price stays in sync. Buyers need an account, and they get access when the order is completed.

= Do I need WooCommerce to sell courses? =

No. ShapeLMS has its own checkout with Stripe, PayPal, cash on delivery and bank transfer. Turn on the gateways you want in ShapeLMS → Settings → Payments. WooCommerce is optional.

= Can I offer free courses? =

Yes. Choose Free in the course builder's Pricing tab and students can enroll with one click. You can mix free and paid courses on the same site.

= Do students need an account? =

Yes. Students sign in to enroll, so their progress, quiz attempts and purchases are saved. ShapeLMS adds its own Sign in, Sign up and password reset pages, so students never see wp-login.php. You can also make a free course public, so visitors can open its lessons and quizzes without signing in.

= Which video sources can I use in lessons? =

YouTube, Vimeo, self-hosted video from the media library, any URL WordPress can embed, and embed code from Wistia, Loom, Bunny Stream, Dailymotion and Vidyard.

= Which question types do quizzes support? =

Single choice, multiple choice, true/false, short answer and fill-in-the-blank. Each quiz can have a time limit, an attempt limit, a pass mark, random question order and instant or end-of-quiz feedback.

= Can I make students finish lessons in order? =

Yes. Turn on sequential learning for a course and each lesson stays locked until the previous one is done. You can also require other courses to be completed first (prerequisites).

= Can a course have more than one instructor? =

Yes. Add as many instructors as you need to a course. Users can apply on the Become an Instructor page. By default an administrator approves each application, and you can turn approval off.

= Does it work with the block editor and Elementor? =

Yes. ShapeLMS adds blocks for the course grid, curriculum, enroll button, dashboard, checkout, sign in and sign up. With Elementor active, it also adds Course Grid, Curriculum and Enroll Button widgets.

= Which shortcodes are available? =

`[shapelms_courses]`, `[shapelms_dashboard]`, `[shapelms_checkout]`, `[shapelms_cart]`, `[shapelms_instructor_registration]`, `[shapelms_login]` and `[shapelms_register]`.

= Can I try it with sample content? =

Yes. Install the demo course from the setup wizard, or import the six-course sample pack from ShapeLMS → Tools → Import / Export.

= Can I move courses from one site to another? =

Yes. Export a course as a JSON file in ShapeLMS → Tools → Import / Export and import it on the other site. Images referenced in the file are downloaded into the media library.

= Will it slow down my site? =

No. Enrollments, progress, quiz attempts and orders live in their own database tables, not in post meta, and the plugin's scripts and styles load only on ShapeLMS pages.

= Is ShapeLMS translation-ready and RTL-ready? =

Yes. Every text can be translated, and the layouts work in right-to-left languages.

= Is it GDPR friendly? =

Yes. ShapeLMS adds its data to WordPress's personal data export and erasure tools, and it sends no data to the plugin author.

= Can I customise the emails? =

Yes. Each notification email has an editable subject and body, and you can switch each one on or off.

= Is there a REST API or WP-CLI support? =

Yes. Every feature has a REST endpoint under `/wp-json/shapelms/v1/`. WP-CLI commands cover enrolling students, importing and exporting courses, running migrations and installing demo content (`wp shapelms --help`).

== Screenshots ==

1. Course builder
2. Course page
3. Lesson player
4. Quiz
5. Student dashboard
6. Admin reports

== Changelog ==

= 1.0.0 =
* Initial release.
