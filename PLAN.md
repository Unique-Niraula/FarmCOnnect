# FarmConnect implementation plan

Start with two browser windows. A buyer finds Local Tomatoes in Kavrepalanchok, asks about pickup and offers Rs. 55 per kg for 3 kg. The farmer proposes Rs. 60. The buyer accepts, both see Rs. 180 and the available stock drops from 80 kg to 77 kg. Follow the [five-minute demo](README.md#five-minute-demo) to try it on a fresh classroom database.

The four development phases from the title defence are implemented locally. The remaining step is a supervised college pilot with a farmer, a buyer and an administrator.

## Build order

| Part | What to build | How to check it |
| --- | --- | --- |
| 1. Planning and design | Map the three roles, request lifecycle and six related tables. Prepare the local database with sample farms. | Restart the app and check existing accounts, photos and requests. |
| 2. User management | Let a buyer apply as a farmer, switch modes and keep their purchase history. Require a farm review before publishing. | Request a correction, review the resubmission, approve the farmer and switch back to buying. |
| 3. Marketplace | Publish custom crops, animals and other products. Search by name and location, compare wholesale rates, chat and negotiate a purchase. | Try a Nepali search, a pickup area and a livestock breed. Change a photo and price. Confirm that a counteroffer affects stock only after acceptance. |
| 4. Administration and validation | Manage categories and listings, monitor requests and answer support messages. Test stock decisions and layouts. | Run `python3 tests/stock.py`, try the demo in two windows and reply to a customer from the administrator inbox. |

## Pages and permissions

- Visitors can search the marketplace, filter by any of Nepal’s 77 districts and compare dated Kalimati wholesale prices in a table or chart. The chart compares products sold by the same unit.
- Buyers can message a farmer privately before ordering. They can send a request at the asking price or offer another amount per unit, then track the decision in **My requests**.
- Verified farmers can publish and edit their own listings, replace a photo, set pickup details and prices, and pause or resume sales. Livestock listings include a species, optional breed and age, and a whole number of animals or birds.
- Administrators verify farmers, manage accounts, categories and listing visibility, monitor requests and answer support questions. Buyers and farmers open their own support conversation under **Messages → Customer support**.

## Data and decisions

```mermaid
erDiagram
    USERS ||--o{ FARMER_APPLICATIONS : submits
    USERS o|--o{ FARMER_APPLICATIONS : reviews
    USERS ||--o{ PRODUCTS : lists
    CATEGORIES ||--o{ PRODUCTS : groups
    USERS ||--o{ PURCHASE_REQUESTS : submits
    PRODUCTS ||--o{ PURCHASE_REQUESTS : receives
    USERS ||--o{ MESSAGES : sends
    USERS ||--o{ MESSAGES : customer
    PRODUCTS o|--o{ MESSAGES : concerns
```

A farmer can buy from other farms using the same account. The session selects buyer or farmer mode. Both modes share an inbox. Each application records the farm location, products, verification method and evidence. An administrator checks the reference or visits the farm, then records a decision. A correction creates a new application so an old approval form cannot approve a later submission.

Each listing conversation pairs a buyer with one product. The product identifies the farmer. A message with a null product ID belongs to the customer’s support conversation. Administrators see those conversations in **Support**.

| Request status | Who can act | Stock effect |
| --- | --- | --- |
| Pending | The farmer can accept, decline or send one counteroffer. The buyer can cancel. | Stock stays available until acceptance. |
| Countered | The buyer can accept or cancel. The farmer can withdraw the counteroffer. | Stock stays available until acceptance. |
| Accepted | Both parties see contact numbers. The farmer can mark the order collected. | Acceptance deducts the agreed quantity once. |
| Completed, cancelled or declined | Both parties can review the outcome. | No further stock changes. |

The request stores the product name, unit, quantity, pickup location and quoted prices. Acceptance checks current availability and saves the decision and stock deduction in one database transaction. An older edit form cannot overwrite that deduction. The [regression test](tests/stock.py) covers competing requests, a stale edit and a repeated counteroffer acceptance.

Prices use Nepalese rupees. A farmer chooses the asking price. The [Kalimati report](https://kalimatimarket.gov.np/price) provides a Kathmandu wholesale reference. When the latest report is unavailable, the page shows the saved report’s date and a notice. The buyer and farmer arrange payment and pickup directly.

## College pilot

1. Set up a separate classroom database on the college machine using the [Apache and MySQL instructions](README.md#college-mysql--apache-setup). Confirm that uploads and price updates work there.
2. Ask a farmer to publish a local variety, set a pickup area and replace the photo. Ask the buyer to find it using a name they normally use, compare prices and negotiate a quantity. Let them work without coaching.
3. Ask each participant which price they agreed to, how much stock is left and when a phone number becomes visible. Have the administrator respond to a pickup question through Support.
4. Record their search terms, any point of hesitation, the observed outcome and the change needed. Repeat the affected task after each fix before using real listings.

## Suggested team split

One teammate can own account, listing and admin screens. The other can own discovery, requests and stock transactions. Review each other's changes by running the same farmer-to-buyer demo after each milestone. Keep test users and sample prices separate from pilot data.
