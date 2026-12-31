# FarmConnect

FarmConnect is a local marketplace for produce, livestock and other farm products in Nepal. Farmers set their prices and pickup locations. Buyers can compare wholesale rates, message a farmer and agree on a purchase before collection.

## Start here

Open [FarmConnect](http://127.0.0.1:8080/) and [the local demo accounts](var/demo-accounts.txt). Try the buyer in a normal browser window and the farmer in a private window. The example names, phone numbers, listings and asking prices are fictional.

If the site is offline, run these commands in a terminal.

```sh
cd "/home/unique/antigravityproj/clzfarm project"
./bin/start-local.sh
```

The launcher records the address in `var/url`. For another port, run `FARM_PORT=8085 ./bin/start-local.sh`. Press Ctrl+C in the launching terminal to stop both servers. If you started the demo as a temporary user service, stop it with `systemctl --user stop farmconnect-local`. After a reboot, use the launcher above.

The launcher creates a private MariaDB database in `var/mysql` and upgrades earlier installations automatically. It uses Apache with PHP on this computer and falls back to PHP's local server if the Apache PHP module is unavailable. Listings, photos, requests and messages survive a restart.

## Five-minute demo

1. **Buyer** — Sign in as `buyer@farmconnect.test`. Search for `golbheda` or `गोलभेडा` in Kavrepalanchok. Open Local Tomatoes, choose **Chat with farmer** and ask about morning pickup.
2. **Farmer** — Sign in as `farmer@farmconnect.test` in the other window. Open **Messages** and reply. The conversation updates every five seconds while open.
3. **Buyer** — Choose **View listing & make offer**. Enter 3 kg and offer Rs. 55 per kg. Choose **Send purchase request**. Leaving the offer blank would use the listed price of Rs. 65 per kg.
4. **Farmer** — Open **Requests → Suggest a different price**. Enter Rs. 60 per kg and send the counteroffer. All 80 kg are still available on a fresh installation.
5. **Buyer** — Open **My requests → Accept counteroffer**. Check the Rs. 180 total, the farmer’s phone number and the 77 kg remaining. The farmer can now see the buyer’s number and choose **Mark collected** after handover.
6. **Support** — As the buyer, open **Messages → Customer support** and send the request number. Log out of the farmer window, sign in as `admin@farmconnect.test` and reply through **Support**.

## Grant admin access

Sign in as the primary administrator and open **Administration → Accounts**. Find the person's buyer or farmer account by email, select **Grant admin access**, and confirm with your administrator password. After they sign in again with their own email and password, the standard login opens Administration. They can change modes from the account menu.

Appointed administrators can review farmer applications, handle reports and appeals, moderate marketplace content, monitor requests and answer support messages. The primary administrator manages access from the same Accounts tab. **Revoke admin access** takes effect on the person's next request, including in a session with Administration already open.

## Moderate the marketplace

Open [Administration](http://127.0.0.1:8080/?page=admin) from an administrator account.

| Area | What administrators can do |
| --- | --- |
| Accounts | Search accounts, verify farmers, correct a name or district, issue warnings, suspend or restore regular accounts, and revoke farmer verification. |
| Listings and reviews | Correct listing titles and descriptions, hide or restore listings, and hide or restore buyer reviews. Farmers manage prices, stock and pickup. |
| Moderation queue | Filter listing, account and review reports, purchase disputes and appeals. Open a case, review its submitted details and evidence, take action from the linked record, then close the case with a private reply. |
| Categories | Create, pause or restore categories. |
| Marketplace settings | Update the homepage description or post an announcement. |
| Action history | Filter recorded actions and see the administrator, time and reason. Listing and profile corrections also show the changed fields. |
| Requests and support | Inspect purchase records and reply in customer support. Buyer–farmer conversations are private to their participants. |

A reason recorded for an enforcement action appears in the affected user's **Moderation inbox**. The person who submitted a report sees its outcome there. Buyers and farmers can appeal an active suspension, listing or review removal, or revoked verification. A suspended user can sign in to reach the inbox and file an appeal. Reversing an eligible appeal restores access or visibility in the same operation. Administrators need a colleague to decide cases they are part of. Only the primary administrator assigns and revokes administrator access.

## Find, save and review purchases

Open the seller's name from a listing to see the verified farm's district, available listings and average rating. Buyers can save listings with the heart button. Signing in moves the current browser's saved listings into the account for access on other devices.

After the farmer marks a purchase **Collected**, the buyer can post one public 1–5 star rating with an optional comment from **My requests**. Signed-in users can report listings, verified farm profiles and other buyers' reviews. Purchase participants can report a problem from the relevant request.

## Publish something from your farm

If you already buy here, sign in and choose **Become a farmer** in the main navigation or under your initial at the top right. [Open the farmer application](http://127.0.0.1:8080/?page=sell). New users can choose **For farmers → Sell products** at signup.

1. Check the name and mobile number from your profile. Enter the farm’s district, municipality, ward and the products you grow or raise.
2. Give a cooperative name and membership number, a farm registration number and issuing office, or a proposed time for a farm visit. Select **Submit for verification**.
3. An administrator opens **Administration → Accounts → Review application**. The administrator must check the information with the cooperative or issuing office, or visit the farm, and record the result before choosing **Verify farmer**. Verification is manual. **Request changes** sends the note back to the applicant for correction and resubmission.
4. Check **Farmer verification** or **My farm** to see the result. Use the account menu to **Switch to buyer** or **Switch to farmer**. One login keeps your purchase history and messages. **My requests** shows your purchases and **Requests** in farmer mode shows incoming orders.

The sample farmer accounts already have approval. To publish once approved, use farmer mode.

1. Choose **My listings → Add listing**. Type a product name in English or Nepali, with an optional second name for local searches. For example, enter `Purple Cauliflower` and `बैजनी काउली`. Choose **Vegetables** or use **Other farm products** for items outside the categories.
2. Choose one of Nepal’s 77 pickup districts. Add a village, ward or market in **Pickup area**. Set the price in rupees, unit, stock and description. Upload one JPG, PNG or WebP photo up to 5 MB and 50 megapixels, then select **Publish listing**.
3. Use **Edit** to change the name, price, stock, pickup details or photo. The sales unit stays fixed for the listing. **Pause** takes it off the marketplace and **Resume** restores it when stock is available.

For domestic animals, select **Livestock**. Type the animal type and optionally include breed and age. Set a price per animal or bird and enter the whole count available. Search for `Khari` or `Panchkhal` to see the sample Hill Goats.

## Compare wholesale prices

Open [Market prices](http://127.0.0.1:8080/?page=prices) and search in English or Nepali. The table shows minimum, maximum and average prices. **Compare averages** displays a bar chart for one unit at a time. Check the date above the table. The figures describe wholesale trading in Kathmandu. Farmers choose their own asking prices for each district, grade and quantity.

Opening the page checks [Kalimati Market Board](https://kalimatimarket.gov.np/price) when the previous check is at least 30 minutes old. An empty or unavailable report triggers a notice and the page uses the last valid report in `var/prices.json`, falling back to the packaged [snapshot](database/price-snapshot.json). The packaged report covers 116 commodities on 28 December 2026.

## How to work on the project

Read [the build plan](PLAN.md) for the roles, database relationships, milestones and pilot questions. For a first code walkthrough, follow a purchase request through these files.

| Location | Responsibility |
| --- | --- |
| `public/index.php` | Starts the session, routes pages, checks access and dispatches forms. |
| `views/edit.php`, `views/product.php` | Publish a listing, display pickup and livestock details, and collect a quantity, optional offer and note. |
| `app/requests.php` | Checks ownership, stock and request status. Updates stock and status together. |
| `views/requests.php` | Shows the appropriate history and actions for each role. |
| `app/messages.php`, `views/messages.php` | Manage listing conversations, customer support and unread counts. |
| `app/prices.php`, `views/prices.php` | Read and cache the wholesale report, then display the searchable table and chart. |
| `app/verification.php`, `views/sell.php`, `views/review.php` | Collect and review private applications and record decisions. |
| `database/schema.sql` | Defines tables, relationships and constraints. |
| `app/accounts.php`, `app/catalog.php`, `app/admin.php` | Handle sign-in, profiles, product discovery, listing changes and administrator actions. |
| `public/assets/` | Contains the stylesheet, browser interactions, photographs, icons and fonts. |

Kilograms and litres allow fractional quantities. Every other unit uses whole numbers. Requests retain the original listing price, quantity and pickup location. Acceptance uses the buyer's offer or the farmer's accepted counteroffer. Buyers and farmers handle pickup and payment directly.

## Verification

Run the regression tests from the project folder.

```sh
python3 tests/stock.py
python3 -B tests/verification.py
python3 -B tests/admin_access.py
python3 -B tests/moderation.py
```

These tests use Python 3, Requests and Beautiful Soup. Each starts a temporary copy and removes its database at the end. The stock test checks competing approvals, a stale edit and repeated counteroffer acceptance. The verification test checks that an existing buyer needs approval to publish, can correct an application and retains their purchase history. The admin access test checks concurrent appointment, support access, mode switching and revocation in an open session. The moderation test covers reports, appeals, corrections, review eligibility, saved listings, public farm profiles and access boundaries.

The local build was checked with PHP 8.4, Apache 2.4, MariaDB 11.8 and Chromium. Browser checks covered registration, verification, custom produce and livestock, photo replacement, search, filters, saved listings, chat, unread counts, negotiation, collection, admin support, suspension, moderation and the price chart. Layout checks included 320 px, 390 px, 900 px and 1440 px.

## College MySQL / Apache setup

The local launcher is for Linux with Bash, PHP 8.1+ with PDO MySQL, MariaDB server and client tools, and `flock`. On another computer with a managed MySQL or XAMPP installation, use the steps below. This configuration still needs a trial on the college machine.

1. Create a fresh MySQL 8 database named `farmconnect` with `utf8mb4` and import [database/schema.sql](database/schema.sql) using phpMyAdmin or the MySQL client.
2. Create an application database account with SELECT, INSERT and UPDATE privileges on this database. Set `FARM_DSN` to `mysql:host=127.0.0.1;port=3306;dbname=farmconnect;charset=utf8mb4`, and set `FARM_USER` and `FARM_PASSWORD` in both PHP's command-line environment and Apache's environment.
3. For an empty pilot database, set `FARM_ADMIN_EMAIL` and `FARM_ADMIN_PASSWORD` for the setup command, then run `php bin/setup.php`. Use a password of 12–72 bytes. For a separate classroom database with sample data, run `php bin/setup.php --demo` instead. Setup only seeds accounts when the users table is empty.
4. Point the web server's document root at the project's `public/` directory. Use PHP 8.1+ with PDO MySQL, set `upload_max_filesize` to 5M and `post_max_size` to at least 6M. Give the PHP process write access to `var/` for the price cache and `var/uploads/` for photos. Enable HTTPS URL reads in PHP for price updates. Open the address configured for that virtual host.

For an older managed database, back it up and import `database/schema.sql` to add any missing tables, including farmer applications, admin access, saved listings, reviews, marketplace settings and moderation records. Existing verified farmers keep their approval. Check `products` and `purchase_requests` for the `pickup_area` column. For each table missing that column, run its upgrade script once with an account that can alter tables. Use [upgrade-products.sql](database/upgrade-products.sql) and [upgrade-purchase_requests.sql](database/upgrade-purchase_requests.sql) respectively. Run `php bin/setup.php` again to add the new categories.

When sharing the source, leave out `var/`. It holds local data, uploaded files, session files and generated credentials.

## Design references

The listing shows price per unit, district and available stock before a buyer opens the details. The search also checks the local names entered by farmers. The lettering, forest green and gold refer back to the title defence.

- [Kalimati daily wholesale market](https://kalimatimarket.gov.np/price) and [Farmers Market](https://www.farmersmarket.com/) informed the local produce and pickup details.
- [Baymard on product listings](https://baymard.com/research-articles/product-listing-information) and [Nielsen Norman Group on visual hierarchy](https://www.nngroup.com/articles/aesthetic-minimalist-design/) informed the comparison layout and visible prices.
- [Frontend design guidance](https://claude.com/resources/articles/improving-frontend-design-through-skills) informed the project-specific typography and photography.
- [Photo credits](public/assets/photos/credits.txt), [Lucide license](public/assets/icons/LICENSE.txt), [DM Sans license](public/assets/fonts/fontsource-variable-dm-sans-LICENSE.txt) and [DM Serif Text license](public/assets/fonts/fontsource-dm-serif-text-LICENSE.txt).

- [Etsy's reporting flow](https://help.etsy.com/hc/en-us/articles/360000344568-How-to-Report-an-Item-or-Shop) and [suspension appeals](https://help.etsy.com/hc/en-us/articles/6298920789271-How-to-File-an-Appeal-for-a-Permanently-Suspended-Account) informed the case queue, decisions and inbox.
- [eBay's listing policies](https://www.ebay.com/help/policies/listing-policies/listing-policies?id=4213) informed listing reports, corrections and reasons for hiding content.
- [Etsy's review system](https://help.etsy.com/hc/en-us/articles/360000572708-How-the-Review-System-Works-for-Sellers) informed the five-star rating linked to a completed purchase.
- [GitHub's organization audit log](https://docs.github.com/en/organizations/keeping-your-organization-secure/managing-security-settings-for-your-organization/reviewing-the-audit-log-for-your-organization) informed the timestamped history of administrator actions.
