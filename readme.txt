=== Restrict With Stripe - Sell Access to Posts and Pages with Stripe ===
Contributors: strangerstudios, dlparker1005
Tags: subscriptions, ecommerce, e-commerce, stripe, restrict access, restrict content
Requires at least: 5.2
Tested up to: 7.2
Requires PHP: 5.6
Stable tag: 1.1.3
License: GPLv3

Integrate with Stripe to sell access to restricted posts, pages, categories, and tags.

== Description ==

= The building power of WordPress combined with the payment processing power of Stripe =

WordPress has all the tools that you need to build content that is worth buying, but what is the best way to actually sell it?

Traditional e-commerce plugins typically integrate with payment gateways to process payments, but often try to recreate existing payment features such as order management directly on your WordPress website. Although handling some payment processes on-site is necessary for some e-commerce websites, it adds complexity that is not necessary for most websites.

Instead of recreating payment features within WordPress, Restrict With Stripe harnesses the full power of Stripe to handle the entire e-commerce workflow including:
* Hosted checkout page built to maximize conversions powered by Stripe Checkout
* Hosted customer portal where users can view their payment history and manage their subscriptions
* Streamlined dashboard for site administrators to manage products, customers, subscriptions, and more
* Integrated tax solution with powered by Stripe Tax
* Advanced reporting features

Build your content with WordPress. Let Stripe handle the payments.

= Streamlined Setup =

1. Connect to Stripe: Integrate your site with Stripe.
2. Create Products in Stripe: Create a product for each post, page, category, or tag that you want to sell access to.
3. Add Restrictions to Site Content: Restrict access to content you want to sell.
4. Link to Stripe Customer Portal: Link users to their payment history and let them manage their subscriptions.
5. Customize Advanced Settings: Customize the plugin to fit the needs of your specific site.

= Building a Membership Site? =
Restrict With Stripe is a great streamlined solution for selling access to posts and pages, but if you are trying to build a more advanced membership website and need additional features such as restricting other types of content, adding custom fields at checkout, building a member directory or integrating with other WordPress plugins, then [Paid Memberships Pro](https://www.paidmembershipspro.com/) (our sister plugin), may be a better option for your website.

== Installation ==

= Download, Install and Activate! =
1. Go to Plugins > Add New to find and install Restrict With Stripe.
2. Or, download the latest version of the plugin, then go to Plugins > Add New and click the "Upload Plugin" button to upload your .zip file.
3. Activate the plugin.

= Complete the Initial Plugin Setup =
Go to Settings > Restrict With Stripe in the WordPress admin to begin setup.

== Frequently Asked Questions ==

= How can I test this plugin without processing real payments? =
You can connect to a Stripe account in test mode by adding the following line of code to a code snippet before connecting to Stripe:
`add_action( 'rwstripe_connect_in_test_mode', '__return_true' );`

= What additional fees apply when using this plugin? =
When you connect with Stripe Connect, a 2% fee, in addition to the standard Stripe processing fee, is applied to all payments. This fee goes to Stranger Studios, the developers of Restrict With Stripe, to help support ongoing development. [Learn More](https://restrictwithstripe.com/docs/#fees)

No application fee is added when you use your own restricted key instead of Stripe Connect.

= Can I use my own Stripe restricted key instead of Stripe Connect? =
Yes. Go to Settings > Restrict With Stripe and, under "Or use your own restricted key", paste a restricted key (`rk_live_...` or `rk_test_...`). The environment (live or test) is set by the key. A secret key (`sk_...`) also works, but Stripe recommends a restricted key with only the permissions the plugin needs. You do not need a publishable key: the plugin only calls Stripe from your server. The key is never shown again after saving; the settings page shows only its last four characters. Stripe Connect and your own key are mutually exclusive: disconnect from Stripe before saving a key, and remove the key before connecting.

Create the key in the Stripe Dashboard under Developers > API keys > Create restricted key ([Stripe docs](https://docs.stripe.com/keys/restricted-api-keys)) with these permissions:

* Products: Read - list products to restrict content and build the paywall.
* Prices: Read - show prices and look up the price being bought.
* Customers: Write - create a Stripe customer for each user and keep their email in sync.
* Subscriptions: Read - check active or trialing subscriptions.
* Invoices: Read - check paid one-time purchases.
* Checkout Sessions: Write - create Stripe Checkout sessions.
* Customer portal: Write - create the portal configuration and customer portal sessions.
* Accounts: Read - read your account ID when the key is saved, so restrictions and customers stay tied to your Stripe account and carry over from a previous Stripe Connect connection. A key without this permission is not saved.

After you save the key, the plugin checks its permissions with read-only requests and lists each one as granted or missing, with Stripe's error message. Write permissions can only be confirmed by a real request, so they are listed as "verified on first use". Use the "Check Key Permissions" button to check again after editing the key in Stripe. If Stripe rejects the key or reports a missing permission, a "Check your restricted key" notice appears in the WordPress admin.

= I need help installing, configuring, or customizing the plugin. =
Please visit the [WordPress support forum](https://wordpress.org/support/plugin/restrict-with-stripe/) for more documentation and our support forums.

= I found a bug in the plugin. =
If you find an issue/bug, let us know by [creating a detailed GitHub issue](https://github.com/strangerstudios/restrict-with-stripe/issues/new).

== Changelog ==
= 1.1.3 - 2026-12-17 =
* SECURITY: Comments on restricted posts are no longer shown to users without access through the REST API, comment feeds or comment lists. #40 (@dparker1005, @kta1kri)
* SECURITY: Excerpts of restricted posts are now also hidden from the REST API, feeds and embeds when excerpts are turned off. #40 (@dparker1005)
* SECURITY: Restricted content is now also restricted when a theme or plugin loads it over AJAX. #41 (@dparker1005)
* SECURITY: Stripe connection details for the settings page are now only loaded for administrators. #40 (@dparker1005)
* BUG FIX: Fixed the purchase button not starting checkout in forms that are added to the page after it loads. #41 (@dparker1005)

= 1.1.2 - 2026-12-10 =
* SECURITY: Fixed an issue where saving a category or tag outside of its edit screen, such as with Quick Edit or WP-CLI, removed its content restrictions. #35 (@dparker1005)
* SECURITY: Fixed an issue where comments on restricted content were visible to everyone on block themes. #36 (@dparker1005)
* BUG FIX: Fixed an issue where passwords entered at checkout could be changed before being saved, preventing the member from logging in with the password they chose. #37 (@dparker1005)
* BUG FIX: Fixed an issue where customers with more than 10 subscriptions or paid invoices in Stripe could be denied access to content they purchased. #38 (@dparker1005)
* BUG FIX: Fixed an issue where classic editor restrictions could be saved when previewing a published post or saved to the wrong post, and now check that the user can edit the post before saving them. #39 (@dparker1005)

= 1.1.1 - 2026-12-10 =
* SECURITY: Restricted content is no longer shown to logged-in users when a Stripe API call fails while checking access. `RWStripe_Stripe::customer_has_product()` now always returns `true` or `false`. #33 (@dparker1005)
* SECURITY: Resolved Plugin Check security findings, including direct file access protection, escaping and request input handling, and removed development scripts bundled with the Stripe library. #32 (@dparker1005)

= 1.1 - 2026-11-20 =
* SECURITY: Now checking a nonce when saving or removing Stripe Connect credentials. #30 (@dparker1005, @kta1kri)
* FEATURE: Added the option to connect with your own Stripe restricted key instead of Stripe Connect. Payments made with your own key do not include the Stripe Connect application fee. #26 (@flintfromthebasement)
* BUG FIX: Fixed the customer portal failing to load for Stripe accounts that do not have a default portal configuration yet. #27 (@flintfromthebasement)

= 1.0.10 - 2024-09-09 =
* ENHANCEMENT: Added a disclosure to the settings page to inform users about the 2% Stripe application fee.
* BUG FIX: Fixed an issue where URLs with query strings or anchors may cause creating Stripe Checkout sessions to fail.

= 1.0.9 - 2023-06-09 =
* ENHANCEMENT: Added a new filter `rwstripe_checkout_session_params` to allow developers to modify the parameters sent to Stripe Checkout.
* ENHANCEMENT: Added a new filter `rwstripe_format_price` to allow developers to modify how product prices are displayed.
* ENHANCEMENT: Added a new filter `rwstripe_restricted_content_message` to allow developers to modify the "purchase product" box.

= 1.0.8 - 2023-06-08 =
* ENHANCEMENT: Changing `the_content` filter priority to 15 to allow other plugins to run before the content is restricted. Adds compatibility with plugins like Elementor.

= 1.0.7 - 2023-04-20 =
* BUG FIX/ENHANCEMENT: Now showing link to manage Stripe products in classic editor.
* BUG FIX/ENHANCEMENT: Now showing "No products found" message when applicable in classic editor and terms pages.
* BUG FIX: Fixed duplicated settings in block editor.

= 1.0.6 - 2023-03-29 =
* ENHANCEMENT: Post restrictions can now be set in classic editor.

= 1.0.5 - 2023-03-21 =
* ENHANCEMENT: Stripe Customer ID can now be added when creating a user.
* ENHANCEMENT: Stripe Customer ID can now be edited when editing a user.

= 1.0.4 - 2023-03-15 =
* BUG FIX: Fixed issue where advanced settings may not be saved correctly.
* BUG FIX: Fixed issue where application fee may not be calculated correctly.

= 1.0.3 - 2022-12-09 =
* ENHANCEMENT: Now supports "Customer chooses price" option for Stripe Prices.
* ENHANCEMENT: Free subscriptions no longer need to be created alongside one-time payment prices.
* BUG FIX: Fixed issue where "log in" link would not display correctly for logged out users.
* BUG FIX: Fixed issue where the "choose price" dropdown may be cut off while using some themes.

= 1.0.2 - 2022-11-04 =
* ENHANCEMENT: Updated pot file.
* REFACTOR: Better escaping to avoid scanner issues.

= 1.0.1 - 2022-11-02 =
* SECURITY: Improved escaping and sanitization.

= 1.0 - 2022-10-31 =
* NOTE: Initial Release. Enjoy!
