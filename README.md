# SellPOS: Store Point of Sale

SellPOS is a point-of-sale app for a shop counter. It handles:

- selling at the till, with a barcode scanner or the phone camera;
- printing receipts;
- tracking customers' dues and collecting them;
- taking orders for later delivery;
- managing products and stock, purchases and expenses;
- reports on sales, profit and cash.

It runs in a web browser on a computer, tablet or phone.

---

## Contents

1. [Getting started](#1-getting-started)
2. [Features at a glance](#2-features-at-a-glance)
3. [Making a sale (Checkout)](#3-making-a-sale-checkout)
4. [Barcodes and scanning](#4-barcodes-and-scanning)
5. [Dues (credit sales)](#5-dues-credit-sales)
6. [Orders](#6-orders)
7. [Products and stock](#7-products-and-stock)
8. [Purchasing (stock in)](#8-purchasing-stock-in)
9. [Customers](#9-customers)
10. [Expenses](#10-expenses)
11. [Reports](#11-reports)
12. [Settings: logo, theme, receipt, staff](#12-settings-logo-theme-receipt-staff)
13. [Receipts and printing](#13-receipts-and-printing)
14. [Keyboard shortcuts](#14-keyboard-shortcuts)
15. [Daily routine](#15-daily-routine)
16. [Questions](#16-questions)
17. [For developers](#17-for-developers)

---

## 1. Getting started

### Start the app

Run this in the project folder:

```bash
composer dev
```

Then open **http://localhost:8000** in your browser.

### First login

| Email              | Password   |
| ------------------ | ---------- |
| `admin@store.test` | `password` |

> **Change this password right away:** go to **Settings → Change your password**. Then give each staff member their own account (see [Settings](#12-settings-logo-theme-receipt-staff)).

### First steps for a new shop

1. **Settings:** enter your store name, address, phone, currency symbol, VAT % and receipt footer, then upload your logo and pick a theme.
2. **Products → Categories:** create categories, for example Grocery or Snacks.
3. **Products → New product:** add each product with its barcode, prices, stock and a photo.
4. **Customers:** add regular customers, especially anyone who buys on credit.
5. Open **Checkout** and start selling.

> The demo data has 17 sample products, 4 customers and two weeks of sales, so you can try everything. Don't use it for real trading.

---

## 2. Features at a glance

| Area            | What you can do                                                                                                                  |
| --------------- | -------------------------------------------------------------------------------------------------------------------------------- |
| **Checkout**    | Fast till screen: scan, search, or tap products with photos. Edit quantity and price, give discounts, hold and recall sales, take cash, card, mobile or bank payments. |
| **Barcodes**    | USB or Bluetooth scanner works anywhere on the page. Phone or laptop camera scanning. Beep on success or failure.                |
| **Receipts**    | 80 mm thermal-style receipt with your logo, printable from any sale.                                                             |
| **Dues**        | Sell on credit to a customer, see who owes what, collect full or part payments.                                                   |
| **Orders**      | Book an order for later, take an advance, track its status, turn it into a sale on delivery.                                     |
| **Products**    | Catalogue with photos, categories, barcode/SKU, cost and sell price, margin, stock and low-stock alerts.                          |
| **Purchasing**  | Record stock bought from suppliers. Stock goes up and the cost price updates.                                                     |
| **Customers**   | Customer list with phone and address, and a full ledger of their sales and payments.                                              |
| **Expenses**    | Rent, salary, utilities and other costs. They are subtracted to show net profit.                                                 |
| **Reports**     | Revenue, gross and net profit, cash collected, new dues, best sellers, payment methods and expenses for any date range.          |
| **Dashboard**   | Today's sales, monthly sales, money owed, open orders, 7-day chart, recent sales, low stock.                                      |
| **Branding**    | Upload your store logo and choose from 6 colour themes.                                                                           |
| **Staff**       | Several staff accounts. Each sale records who made it.                                                                           |
| **Any device**  | Works on desktop, tablet and phone, with a bottom tab bar on phones.                                                             |

---

## 3. Making a sale (Checkout)

Open **Checkout** from the sidebar (or the green **Checkout** button at the top).

### The screen

- **Left:** the search box, the cart table, the line buttons and a status line.
- **Right:** the customer, the totals, **Quick access**, the payment buttons and **PAY**.

### Step by step

1. **Add items** in any of these ways:
   - Scan the barcode with a scanner; you don't need to click anything first.
   - Type a name or barcode in **Scan or search (F2)**, pick from the list (with photos) using ↑ ↓ and **Enter**, or click a result.
   - Click **Quick access** to open a grid of product photos by category, then tap products to add them. Tap the same product again to add one more.
   - Click the **camera** button to scan with the device camera.

   Each item appears as a line in the cart. The newest line is highlighted in blue.

2. **Change a line.** First select it: click it, or use ↑ ↓. Then use:

   | Button                    | What it does                                                                                    |
   | ------------------------- | ----------------------------------------------------------------------------------------------- |
   | **−** / **+**             | One less or one more. Keys **−** / **+** also work.                                             |
   | **Qty**                   | Type an exact quantity, for example 2.5 kg. Double-clicking a line does the same.               |
   | **Line discount**         | Discount on that item: an amount (`10`) or a percent (`10%`).                                   |
   | **Price override**        | Set a different unit price for this sale only.                                                  |
   | **Void line**             | Remove the line. The **Delete** key does the same.                                              |
   | **Clear sale**            | Empty the whole cart.                                                                           |

3. **Discount on the whole bill:** click **Discount** at the top and type an amount (`50`) or a percent (`5%`).

4. **Customer:** leave it as **Walk-in customer**, or choose a customer from the list. Click the person-plus button to add a new customer on the spot.

5. **Choose the payment method:** Cash, Card, Mobile (for example bKash or Nagad) or Bank.

6. Click **PAY (F10)**. In the payment window:
   - **Amount received** starts at the full total. Change it if the customer gives a different amount, or tap a quick amount such as 500 or 1,000.
   - The box below shows the **Change to return**, or the **Due (on credit)** if they pay less.
   - **Full due** means the customer pays nothing now.
   - If there is a due, you **must choose a customer**, so the app knows who owes the money.
   - Click **Complete sale** or press **Enter**.

7. The app opens the finished invoice. Click **Print receipt** to print it.

### Hold and Recall

Use these when a customer steps away, for example to fetch one more item:

- **Hold (F4)** parks the current cart and clears the screen for the next customer.
- **Recall (F5)** lists the parked carts. Click **Recall** to bring one back.

> Held sales are saved in that browser only. They don't appear on another computer.

### Stock safety

You can't sell more than you have in stock. A line shows **"only N in stock"**, and **PAY** stays disabled until you fix it.

---

## 4. Barcodes and scanning

- A product's barcode is the **SKU / barcode** field on the product.
- **Hardware scanner (USB or Bluetooth):** it types the code very fast and presses Enter. SellPOS recognises this anywhere on the Checkout page and adds the product. You hear a beep on success and a low buzz if the code is unknown.
- **Unknown barcode:** the status line shows an **Add as new product** button. It opens the new product form with the barcode already filled in.
- **Camera:** click the camera button on Checkout to scan continuously, or the camera button next to the SKU field in a product form to fill in the barcode.
  - The browser will ask for camera permission.
  - The camera needs **https** or **localhost** to work.

---

## 5. Dues (credit sales)

A **due** is money a customer still owes on a sale.

### How a due is created

At **PAY**, choose a customer and enter less than the total in **Amount received** (or tap **Full due**). The sale is saved as:

- **Paid:** fully paid;
- **Partial:** partly paid;
- **Due:** nothing paid.

### See who owes money

- **Dues** page: every customer with an unpaid balance, and how much.
- **Dashboard:** the "Due outstanding" card shows the total.
- **Customer page:** their full ledger of sales and payments.

### Collect a due

- **From the Dues page:** click **Collect** next to a customer and enter the amount. The payment is applied to their **oldest unpaid invoices first**.
- **From a sale page:** use **Collect due** on the right to pay off that one invoice.

Every payment is recorded with its date, method and the staff member who took it.

---

## 6. Orders

Use orders when a customer books goods now and takes them later, for example a party order or something to be delivered.

1. **Orders → New order:** choose the customer, add the items, and set a delivery date and a note.
2. **Advance:** if the customer pays something now, enter it with its payment method.
3. As the order progresses, change its **status** to **Pending**, **Confirmed** or **Ready**, or **Cancel** it.
4. **On delivery:** open the order and click **Complete**.
   - It becomes a real sale, and stock goes down at that moment.
   - The advance counts toward the payment.
   - Enter what the customer pays now. Anything left becomes a due.
5. Open orders appear on the Dashboard under **Upcoming orders**.

---

## 7. Products and stock

**Products** page:

- **New product:** name, barcode/SKU, category, unit (pcs, kg, litre…), cost price, sell price, opening stock, low-stock alert level and **photo**.
- **Photo, quick way:** hover over a product's picture box in the list and click it to upload. It saves straight away.
- **Photo, in the form:** edit the product, then choose, change or remove the photo.
- **Filters:** search by name or SKU, filter by category, or show only **Low stock** or **Out of stock**.
- **Columns:** cost, price, **margin %** and stock, with a badge when stock is low or out.
- **Categories:** add, rename or delete categories. Deleting a category keeps its products, just uncategorised.
- **Low stock:** when stock drops to the product's alert level, it shows:
  - in an orange **Low stock: N** pill at the top of every page;
  - as a number next to **Products** in the sidebar;
  - in the **Low stock** list on the Dashboard.

Stock changes automatically:

| Event                     | Stock change |
| ------------------------- | ------------ |
| Sale completed            | goes down    |
| Order completed           | goes down    |
| Purchase recorded         | goes up      |

---

## 8. Purchasing (stock in)

When goods arrive from a supplier:

1. **Purchasing → New purchase** (or **Stock in** on the Dashboard or Products page).
2. Enter the supplier name and date, then add each product with its quantity and unit cost.
3. Save. Stock goes up, and each product's **cost price** updates to the new cost, so profit reports stay accurate.

---

## 9. Customers

- **Customers** page: add, edit or delete customers (name, phone, email, address, note).
- Open a customer to see their **ledger**: every sale, every payment and their current due.
- You can't delete a customer who has sales or orders, so the history stays complete.

---

## 10. Expenses

Record the shop's running costs on the **Expenses** page. Categories: Rent, Salary, Utilities, Transport, Supplies, Maintenance, Other.

Expenses are subtracted from gross profit to give **net profit** in Reports.

---

## 11. Reports

**Reports** lets you pick a date range and shows:

- **Summary:**
  - number of sales and revenue;
  - discounts and VAT;
  - cost of goods, **gross profit**, expenses and **net profit**;
  - cash actually **collected**, and **new dues** given.
- **Day by day:** sales, collections, dues and expenses for each day.
- **Best-selling products:** quantity, revenue and profit.
- **Payment methods:** how much came in by cash, card, mobile and bank.
- **Expenses by category.**

---

## 12. Settings: logo, theme, receipt, staff

### Branding & theme

- **Store logo:** click the logo box to upload (PNG, JPG or SVG, up to 2 MB). It shows in:
  - the sidebar;
  - the login page;
  - the dashboard;
  - receipts;
  - the browser tab.

  Until you upload one, the app shows your store's initials in the theme colour.
- **Colour theme:** click a card to switch. The change is instant and applies to every till.

  | Theme        | Look                                 |
  | ------------ | ------------------------------------ |
  | **Navy**     | Calm blue (default)                  |
  | **Forest**   | Deep green with emerald              |
  | **Ocean**    | Teal with bright cyan                |
  | **Espresso** | Warm coffee browns with orange       |
  | **Ruby**     | Charcoal with ruby red               |
  | **Daylight** | Bright light theme for sunny shops   |

### Store & receipt

Store name, address, phone, **currency symbol** (for example ৳ or $), **VAT %** (added at checkout; 0 means no VAT) and the **receipt footer** message.

### Your password

Change the password of the account you're signed in with.

### Staff accounts

Add an account for each staff member (name, email, password), or remove one. You can't remove your own account. Each sale and payment records which staff member made it.

---

## 13. Receipts and printing

- After a sale, the invoice page shows the receipt. Click **Print receipt**.
- Every past sale has the same button under **Sales**.
- The receipt is sized for **80 mm thermal printers** and also prints fine on A4.
- It includes:
  - your logo, store name, address and phone;
  - the invoice number, date, customer and staff name;
  - the items and totals;
  - the amount received and the due;
  - your footer message.
- Receipts always print **black on white**, whatever theme is selected.

> **Tip:** in the browser's print dialog, choose your receipt printer, set margins to "None", and turn off headers and footers.

---

## 14. Keyboard shortcuts

On the Checkout screen:

| Key            | Action                                      |
| -------------- | ------------------------------------------- |
| **F2**         | Jump to the search box                      |
| **F4**         | Hold the current sale                       |
| **F5**         | Recall a held sale                          |
| **F10** / F9   | Open payment, or complete it if it's open   |
| **Enter**      | Add the search result / complete payment    |
| **↑ ↓**        | Move between cart lines (or search results) |
| **+ / −**      | Change the selected line's quantity by 1    |
| **Delete**     | Remove the selected line                    |
| **Esc**        | Close the open window or clear the search   |

---

## 15. Daily routine

**Morning**
- Check the **Low stock** pill and the Dashboard list. Record any deliveries under **Purchasing**.
- Look at **Upcoming orders** due today.

**During the day**
- Sell from **Checkout**.
- Collect dues when customers pay, from the **Dues** page.
- Complete orders when they're delivered.

**Evening**
- Add the day's **Expenses**.
- Open **Reports** with today's date to see sales, cash collected, new dues and profit. Match the cash in the drawer with the **Cash** amount under payment methods.

---

## 16. Questions

**Where do I set the price or payment status of a sale?**
- **Price:** comes from the product, and can be changed per sale with **Price override** or **Line discount**.
- **Payment status:** set automatically from the **Amount received** in the payment window: Paid, Partial or Due.

**Can I sell on credit to a walk-in customer?**
No. A due must belong to a named customer. Add them quickly with the person-plus button.

**The scanner adds nothing.**
- Check that the product's **SKU / barcode** matches what the scanner reads. Scan into the search box to see the code.
- Make sure the scanner is set to send **Enter** after each code.

**The camera doesn't open.**
- Allow camera permission in the browser.
- Use the app over **https** or on **localhost**.

**Products show letters instead of photos.**
They have no photo yet. Upload one on the **Products** page.

**How do I fix a wrong sale?**
- For a missing payment, record it with **Collect due** on the sale.
- For anything else, ask an admin. Completed sales are kept unchanged so the accounts stay correct.

---

## 17. For developers

**Built with:** Laravel 13 (PHP 8.5), Inertia v3 with Vue 3 and TypeScript, Tailwind CSS v4 and SQLite.

### Setup

```bash
composer setup                       # install, .env, key, migrate, build
php artisan db:seed                  # admin account + demo store data
php artisan storage:link             # needed for product photos and the logo
composer dev                         # app + Vite dev server
```

For a clean start with demo data, run `php artisan migrate:fresh --seed`. **This deletes all data.**

### Checks

```bash
php artisan test                     # Pest feature tests
vendor/bin/pint                      # PHP formatting
vendor/bin/phpstan analyse           # static analysis
node_modules/.bin/vue-tsc --noEmit   # TypeScript
node_modules/.bin/vp check --fix     # JS/Vue format + lint
node_modules/.bin/vp build           # production assets
```

### Where things live

| Path                                   | What                                                    |
| -------------------------------------- | ------------------------------------------------------- |
| `app/Services/SaleService.php`         | Creating sales, payments, collecting dues (oldest first) |
| `app/Services/OrderService.php`        | Saving and completing orders                            |
| `app/Http/Controllers/`                | One controller per section                              |
| `app/Models/Setting.php`               | Store settings, themes and logo                         |
| `resources/js/pages/`                  | One Vue page per screen (`Pos/Index.vue` is the till)   |
| `resources/js/components/`             | Shared pieces: Receipt, Modal, ProductThumb, StoreLogo… |
| `resources/js/lib/scanner.ts`          | Barcode scanner detection and beeps                     |
| `resources/js/lib/themes.ts`           | Theme list for Settings                                 |
| `resources/css/app.css`                | Design system and the colour themes                     |
| `tests/Feature/`                       | Feature tests                                           |

### Notes

- Money is stored as decimal with 2 places.
- The timezone is set by `APP_TIMEZONE` in `.env` (default `Asia/Dhaka`).
- **Demo mode:** set `DEMO=true` in `.env` to make the app read-only for a public demo. Every add, edit and delete is refused with a message, a banner shows on every page, and the login page fills in the demo account. Signing in and out still work. Run `php artisan config:clear` after changing it. The check lives in `app/Http/Middleware/BlockWritesInDemo.php`.
- Uploaded photos and the logo are stored on the `public` disk under `storage/app/public/`, in the `products/` and `branding/` folders.
# sellpos
