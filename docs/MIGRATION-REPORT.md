# Migration report: PHP/MySQL → ASP.NET Core MVC/SQL Server

Branch `dotnet-migration`, December 2026.

## 1. Summary

The PHP application (37 active PHP pages, MariaDB 10.4 schema `software_engg`) was rewritten as a
four-project .NET 10 solution. Every active PHP page has a Razor equivalent; the business rules were
kept, and the bugs and security problems listed in section 5 were fixed. The PHP code is kept, unchanged,
in `legacy/php/`.

**Verification status, stated plainly** (details in section 7):

| Check | Status |
|---|---|
| Core, Business and Web projects compile, including all 54 Razor views | Done, 0 errors |
| 43 business-rule tests | Done, 43/43 passing (in-memory data layer) |
| Every page opened as customer, pharmacy and admin at 360–1920 px in both themes | Done, no server errors, no horizontal overflow |
| End-to-end flows in a browser (register, cart, checkout, invoice, status change, stock return, CSRF, category CRUD, theme persistence) | Done |
| Whole solution (incl. `SmartPharmacy.Data`) built and `dotnet test` with real xUnit | Done in GitHub Actions: 43/43 passing |
| Hand-written migration matches the model (`has-pending-model-changes`) | Done in CI: no pending changes |
| EF Core migration applied to SQL Server 2022 | Done in CI |
| T-SQL scripts 01–05 run on SQL Server 2022 (schema + legacy import) | Done in CI: every row count matches (17 products, 7 order lines → 5 orders, …) |
| App started on SQL Server with sample data; every main page requested per role | Done in CI: all 200; cross-role → 403; other pharmacy's product / other customer's invoice → 404 |

The EF Core migration (`20261210120000_InitialCreate`) and its model snapshot were written by hand from
the Fluent API configuration, because `dotnet ef migrations add` could not run in the build sandbox.
CI (`.github/workflows/ci.yml`) confirms they match the model. To re-check locally:

```
dotnet build
dotnet ef migrations has-pending-model-changes --project src/SmartPharmacy.Data --startup-project src/SmartPharmacy.Web
```

If the second command reports changes, delete `src/SmartPharmacy.Data/Migrations/*` and run
`dotnet ef migrations add InitialCreate` with the same two options. The app logs rather than fails on a
snapshot mismatch (`PendingModelChangesWarning` is set to log).

## 2. Liquid Glass assets

The prompt refers to `css/liquid-glass.css`, `js/liquid-glass.js` and `LIQUID-GLASS.md` from an approved
redesign. **Those files are not in the repository** (only branch `main`, which has the earlier Bootstrap 4
pages). The design system was therefore built from the written brief: frosted translucent surfaces,
backdrop blur, ice-blue/teal/navy palette, floating sidebar, light and dark glass themes. It lives in
`wwwroot/css/liquid-glass.css` and `wwwroot/js/liquid-glass.js`, documented in `docs/LIQUID-GLASS.md`.
If you push the approved files, the tokens at the top of the CSS are the single place to align them.

## 3. Page and feature map

| PHP page | .NET (controller / view) |
|---|---|
| `front_page.php` | `HomeController.Index` → `Views/Home/Index` |
| `customer_pages/customer_login.php`, `register.php`, `logout.php` | `AccountController.Login`, `Register`, `Logout` |
| `pharmacy_pages/login.php`, `logout.php` | `AccountController.PharmacyLogin` (admins are routed to `/Admin`, as before), `Logout` |
| `customer_pages/dashboard.php` | `Shop/Dashboard` (categories, featured products, recent orders, health articles) |
| `customer_pages/products.php?type=` | `Shop/Products?type=` (same query name), now with search, sort and paging |
| `customer_pages/search_products.php` | `Shop/Products?search=` |
| `customer_pages/product_details.php` (+ buy now) | `Shop/Products/Details/{id}`, `Shop/Products/BuyNow` |
| `customer_pages/cart.php` | `Shop/Cart` (`Add`, `Update`, `Remove`, `Checkout`) |
| `customer_pages/order_history.php` | `Shop/Orders` |
| `customer_pages/generate_pdf.php` | `Shop/Orders/Invoice/{orderNo}` — printable invoice; “Save as PDF” in the print dialog (the PHP page also fell back to a printable page because FPDF was not installed) |
| `customer_pages/find_pharmacies.php` | `Shop/Pharmacies` (Leaflet map, nearest-pharmacy by geolocation, distance saved for store pages) |
| `customer_pages/pharmacy_store.php?pid=` | `Shop/Pharmacies/Store/{code}` |
| `customer_pages/substitute_search.php` | `Shop/Tools/Substitutes` |
| `customer_pages/disease_predictor.php` | `Shop/Tools/Predictor` |
| `customer_pages/profile.php` | `Shop/Profile` (+ change password) |
| `pharmacy_pages/dashboard.php`, `main.php` | `Pharmacy/Dashboard` |
| `pharmacy_pages/inventory.php` | `Pharmacy/Inventory` (table view) |
| `pharmacy_pages/display.php` | `Pharmacy/Inventory?view=grid` (gallery view; `/Pharmacy/Inventory/Gallery` redirects there) |
| `pharmacy_pages/insert.php` (incl. inline “new category”) | `Pharmacy/Inventory/Create` (inline new category kept) |
| `pharmacy_pages/update.php` | `Pharmacy/Inventory/Edit/{id}` |
| `pharmacy_pages/orders.php` | `Pharmacy/Orders` |
| `pharmacy_pages/sales_report.php`, `csv.php` | `Pharmacy/Reports/Sales`, `SalesCsv` |
| `pharmacy_pages/profile.php` | `Pharmacy/Profile` (+ change password) |
| `admin_pages/dashboard.php` | `Admin/Dashboard` |
| `admin_pages/pharmacies.php` | `Admin/Pharmacies` (`Create`, `Edit`, `SetAdmin`, `Delete`) |
| `admin_pages/customers.php` | `Admin/Customers` (`Edit`, `Delete`) |
| `admin_pages/products.php` | `Admin/Products` (`Edit`, `Delete`, `Adjust`, `History`) |
| `admin_pages/categories.php` | `Admin/Categories` (`Create`, `Edit`, `SetActive`, `Delete`) |
| `admin_pages/orders.php` | `Admin/Orders` (`UpdateStatus`, `Delete`) |
| `includes/category_helper.php` | `Core/Common/Slug`, `CategoryService`, `DisplayFormatter.ImageUrl` |
| `Archive/*`, `customer_pages/Archive/*` | Not migrated: unlinked, unused pages. The `editorial` table they used is migrated (`Articles`) and shown on the customer home page. |

### Added within the existing modules

The prompt lists inventory, expiry and reporting capabilities that the PHP code lacked. These were added
because they are about the products the system already manages:

- Expiry date on products, expiry badges, “expiring/expired” filters, expiry report and dashboard alerts.
- Stock movement history (opening stock, sales, cancellations, manual adjustments, edits) and a
  “Adjust stock” dialog for deliveries and write-offs.
- Stock report and expiry report with CSV export; admin sales report across pharmacies.
- Notification menu for staff (pending lines, low stock, expiring stock) and dashboard charts.
- Change-password for customers and pharmacies; admin can set a new pharmacy password.

**Not added:** suppliers, purchase orders and purchase reports. The PHP system has no supplier or purchase
data and the prompt says not to invent modules; they can be added later on the same patterns.

## 4. Database

| MySQL | SQL Server | Notes |
|---|---|---|
| `categories` | `Categories` | `Slug` and `Name` unique. `image_name` dropped (duplicate of `image_path`). |
| `customer` (PK `c_email`) | `Customers` (PK `Id` identity, `Email` unique) | The PHP admin page could change a customer's email (the PK, cascading by `ON UPDATE CASCADE`). EF Core cannot update a key, so a surrogate key was introduced. |
| `medical_info` | `MedicalInfos` | One per customer (unique `CustomerId`), cascades on customer delete. |
| `pharmacy` (PK `p_id` "p101") | `Pharmacies` (`Id` identity, `Code` = old p_id, unique) | `is_admin` kept. |
| `products` (PK "m101", `category` slug text) | `Products` (`Id`, `Code` unique, `CategoryId` FK) | New: `ExpiryDate`, `CreatedAt`, `UpdatedAt`, `RowVersion` (concurrency), check constraints price ≥ 0, stock ≥ 0. `trg_products_before_insert` → `InventoryService.NextCodeAsync` (same “m” + max + 1 rule). |
| `orders` (one row per line, header repeated) | `Orders` + `OrderItems` | Normalised. Status stays per line (one cart can span pharmacies). `OrderItems.ProductId` links to the product (set null if the product is deleted). `Total` recomputed from lines. |
| — | `StockMovements` | New audit table. |
| `symptoms`, `diseases`, `symp_dis_relation` | `Symptoms`, `Diseases`, `SymptomDiseaseLinks` | Original ids kept by the import. |
| `editorial` | `Articles` | |
| views `products2`, `stock` | dropped | Unused; equivalent to `Products`. |

Types: `varchar` → `nvarchar` (Unicode, for Arabic), `timestamp` → `datetime2` stored in UTC, `date` → `date`
(`DateOnly`), money → `decimal(10,2)` / `decimal(12,2)`, coordinates `decimal(10,8)` / `decimal(11,8)`,
`tinyint(1)` → `bit`, order status → `nvarchar(30)` with the original codes (`pending`, `out_for_delivery`…).

Referential rules: products and order lines restrict deleting a pharmacy; orders restrict deleting a
customer (the PHP UI already warned that this “may fail”); products restrict deleting a category
(hide it instead); deleting a product keeps order lines (product link set to null).

## 5. Bugs and security problems fixed

| Problem in the PHP code | Fix |
|---|---|
| Passwords stored and compared in plain text | PBKDF2 hashing (ASP.NET Core Identity `PasswordHasher`). Legacy values are accepted once, then re-hashed and erased. |
| SQL built by string concatenation in most pages (`mysqli_real_escape_string`) | EF Core parameterised queries only. |
| No CSRF protection; deletes and cart changes via GET links (`inventory.php?delete=`) | Global anti-forgery validation; all changes are POST. |
| Placing an order never reduced stock; any quantity could be ordered | Stock checked and deducted in a transaction, with a `rowversion` concurrency check; cancelling returns stock, re-opening takes it again. |
| Cart prices taken from the session | Prices and stock re-read from the database at checkout. |
| Order number `yyyymmdd*100 + rand(10..99)` could collide (90 per day) | `yyyymmdd` + 4 random digits, checked, plus a unique index. |
| Cart orders stored each line's total in the order `total` column | Order total = sum of its lines. |
| Order status shown as `MAX(status)` (alphabetical) | Overall status = least-advanced active line. |
| Revenue included cancelled lines | Cancelled lines excluded everywhere. |
| Admin account listed in the customer pharmacy finder and stores | Admin accounts excluded from the storefront. |
| Session not regenerated on customer login; cart could leak between users | Session cleared on sign-in and sign-out; cookie auth with HttpOnly, SameSite, sliding expiry; accounts re-validated every 2 minutes. |
| Uploads saved with the original name and only an extension check | Signature (magic byte) check, 5 MB limit, random file names, fixed upload folders. |
| `maps_url` rendered as a link without validation | Only `http(s)` URLs accepted. |
| CSV export open to spreadsheet formula injection | Cells starting with `= + - @` are prefixed. |
| Admin could remove admin rights from the last admin or delete themself | Prevented. |
| No brute-force protection | Rate limit: 10 sign-in/registration attempts per minute per IP. |
| No security headers | CSP with per-request nonce, `X-Frame-Options`, `nosniff`, `Referrer-Policy`, `Permissions-Policy`, HSTS in production. |
| Errors printed to the page (`die(...)`) | Central exception handler, logged with a reference id; 403/404/429 pages. |

## 6. Architecture notes

- **Controllers are thin**: they bind a view model, call one service and pick a view. Areas `Shop`,
  `Pharmacy` and `Admin` each have a base controller with an `[Authorize(Policy = …)]` attribute.
- **Authorisation on the server**: every pharmacy-panel service call passes the signed-in pharmacy's id as
  a scope, so a pharmacy can never read or change another pharmacy's products or order lines (tested).
  Customer invoices are looked up by customer id and order number together.
- **ASP.NET Core Identity** is used for password hashing. The full Identity user store was not used,
  because the system has two account tables (customers and pharmacies) whose data had to be preserved
  as they are; cookie authentication with role claims (`Customer`, `Pharmacy`, `Admin`) gives the same
  protections without reshaping that data.
- **Repository + unit of work** in Data; Business composes LINQ against `IQueryable` and executes through
  `IQueryExecutor`, so Business has no EF Core dependency and is unit-testable.
- **Views never touch the database**; they receive DTOs/view models. The one exception by design is the
  staff notification menu partial, which calls business services (not the database) through DI.

## 7. Verification log

Environment: Ubuntu 24.04, .NET SDK 10.0.115. nuget.org blocked; no SQL Server.

1. **Build.** Core, Business and Web (with all Razor views compiled) build with 0 errors, using a copy of
   Web without the Data project reference. Data was reviewed by hand but not compiled.
2. **Tests.** The 43 tests in `tests/SmartPharmacy.Tests` were run with a minimal stand-in for the xUnit API
   (xUnit could not be downloaded): **43 passed, 0 failed**. Run `dotnet test` for the real xUnit run.
3. **Browser checks.** The Web app was started with the in-memory data layer and the legacy sample data,
   and Chrome (Playwright) opened all 50 pages for each role at 360, 390, 430, 768, 1024, 1100, 1366 and
   1920 px wide, in light and dark themes: no 5xx responses, no JavaScript errors, no horizontal overflow.
   Cross-role access returned 403; another customer's invoice and another pharmacy's product returned 404.
   Map tiles could not load (OpenStreetMap blocked in the sandbox); they load normally on an open network.
4. **Flows.** Register → add to cart (AJAX and form) → checkout → invoice; pharmacy cancels the line and
   the units return to stock with a history entry; POST without an anti-forgery token → 400; admin
   creates and deletes a category through the confirmation dialog; theme choice survives a reload.

5. **CI on GitHub Actions** (every push to `main` / `dotnet-migration` and every pull request): restore and
   build the full solution, run xUnit, start SQL Server 2022 in Docker, check the migration against the model,
   apply it, run all five T-SQL scripts, then start the app on SQL Server with the sample data and request
   every main page as each role (`.github/scripts/smoke.sh`). All steps pass.

Still not covered automatically: the browser-level checks in steps 3–4 (layout, JavaScript, themes) were
run against the in-memory data layer, and form submissions other than sign-in are exercised on SQL Server
only through the business services, not through the UI.
