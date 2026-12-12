# Smart Pharmacy (ASP.NET Core MVC + SQL Server)

A multi-pharmacy ordering and inventory system: customers browse and order medicines from local
pharmacies; each pharmacy manages its own medicines, stock, expiry dates, orders and reports; an
administrator manages pharmacies, customers, categories, products and orders.

This is the .NET rewrite of the original PHP/MySQL project, which is kept unchanged in
[`legacy/php/`](legacy/php) for reference (the `main` branch still has it at the root).

- **Stack:** C# 13, ASP.NET Core MVC (.NET 10), Entity Framework Core 10, SQL Server, Razor views,
  Bootstrap 5, Chart.js, Leaflet. No PHP or MySQL is used at run time.
- **Design:** Apple-inspired “Liquid Glass” UI with light and dark themes — see [docs/LIQUID-GLASS.md](docs/LIQUID-GLASS.md).
- **What changed and why:** [docs/MIGRATION-REPORT.md](docs/MIGRATION-REPORT.md).

## Solution layout

```
SmartPharmacy.sln
├─ src/SmartPharmacy.Core       Entities, enums, DTOs, repository and infrastructure interfaces (no dependencies)
├─ src/SmartPharmacy.Business   Services with all business rules (depends on Core only)
├─ src/SmartPharmacy.Data       EF Core DbContext, Fluent API configurations, repositories, migrations, seeding
├─ src/SmartPharmacy.Web        MVC controllers (areas Shop / Pharmacy / Admin), Razor views, view models,
│                               authentication, security middleware, wwwroot (CSS, JS, images)
├─ tests/SmartPharmacy.Tests    xUnit tests for the business rules (in-memory data layer)
├─ database/sqlserver           T-SQL: create DB, schema, legacy data import
└─ legacy/php                   The original PHP application (reference only)
```

Dependency direction: `Web → Business → Core` and `Web → Data → Core`. Business code never references
EF Core: it composes LINQ queries over `IRepository<T>` and runs them through `IQueryExecutor`.

## Requirements

- Visual Studio 2026 (or 2022 17.14+ with the .NET 10 SDK) or the .NET 10 SDK on its own
- SQL Server 2019+ (LocalDB, Express, Developer or full) and, optionally, SQL Server Management Studio
- Internet access to nuget.org for the first restore

## Run it

1. **Open** `SmartPharmacy.sln` in Visual Studio and set `SmartPharmacy.Web` as the startup project.
   Packages restore automatically (or run `dotnet restore`).

2. **Configure SQL Server.** Development uses LocalDB by default
   (`src/SmartPharmacy.Web/appsettings.Development.json`):
   ```
   Server=(localdb)\MSSQLLocalDB;Database=SmartPharmacy;Trusted_Connection=True;MultipleActiveResultSets=true;TrustServerCertificate=True
   ```
   For another server, keep credentials out of source control and use user secrets:
   ```
   cd src/SmartPharmacy.Web
   dotnet user-secrets set "ConnectionStrings:DefaultConnection" "Server=.\SQLEXPRESS;Database=SmartPharmacy;User Id=sp_app;Password=<secret>;TrustServerCertificate=True"
   ```
   In production set the environment variable `ConnectionStrings__DefaultConnection`.

3. **Create the database.** Pick one:
   - Let the app do it: with `Database:ApplyMigrationsOnStartup = true` (the default) the first start applies
     the EF Core migration. In Development, `Database:SeedLegacySampleData = true` also loads the sample data
     from the PHP project.
   - Or with the EF tools: `dotnet tool install --global dotnet-ef` then
     `dotnet ef database update --project src/SmartPharmacy.Data --startup-project src/SmartPharmacy.Web`
   - Or from SSMS: run `database/sqlserver/01-create-database.sql` and `02-schema.sql`.

4. **Run** with F5 (or `dotnet run --project src/SmartPharmacy.Web`) and open the URL shown.

### Sample accounts (Development seed / legacy import)

| Role | Sign-in page | Email | Password |
|---|---|---|---|
| Customer | `/Account/Login` | demo@smartpharmacy.com | 123456 |
| Customer | `/Account/Login` | sara@test.com | 123456 |
| Pharmacy (p101) | `/Account/PharmacyLogin` | pharmacy@smartpharmacy.com | 123456 |
| Pharmacy (p102, p103) | `/Account/PharmacyLogin` | healthplus@ / carefirst@smartpharmacy.com | 123456 |
| Admin | `/Account/PharmacyLogin` | admin@smartpharmacy.com | 123456 |

These are the PHP project's plain-text demo passwords. Each is hashed (PBKDF2) on first sign-in.
Change them before any real use. For a database without sample data, set `Database:AdminEmail` and
`Database:AdminPassword` (8+ characters) to create the first admin account at start-up.

## Moving your real MySQL data

1. Create the schema (step 3 above) in an **empty** database.
2. Run `database/sqlserver/03-legacy-staging.sql` — creates `legacy.*` tables that mirror the MySQL tables.
3. Load them: either run `04-legacy-data.sql` (the data from `software_engg.sql`), or export each MySQL table
   to CSV (phpMyAdmin → Export → CSV) and load it with SSMS **Import Flat File** into the matching `legacy.*` table.
4. Run `05-transform-legacy.sql`. It imports everything in one transaction, then prints a row-count
   comparison and any rows it could not import.
5. Copy uploaded images: `legacy/php/medicine_images/*` → `src/SmartPharmacy.Web/wwwroot/medicine_images/`
   and `legacy/php/images/*` → `wwwroot/images/` (the repository copies are already there).

## Tests and CI

```
dotnet test
```
`.github/workflows/ci.yml` builds the solution, runs the tests, applies the migration and the T-SQL import scripts on SQL Server 2022, and smoke-tests every page on each push. The 43 tests cover sign-in and the legacy password upgrade, ordering and stock, status changes, pharmacy data
isolation, inventory, categories, pharmacies, customers, reports and CSV escaping, dashboards, the
symptom checker and the catalogue. They run the real business services against an in-memory data layer
loaded with the PHP project's sample data.

## Configuration reference

| Key | Default | Meaning |
|---|---|---|
| `ConnectionStrings:DefaultConnection` | (LocalDB in Development) | SQL Server connection string |
| `Database:ApplyMigrationsOnStartup` | `true` | Apply pending EF Core migrations at start-up |
| `Database:SeedLegacySampleData` | `false` (`true` in Development) | Load the PHP sample data into an empty database |
| `Database:AdminEmail` / `AdminPassword` | empty | Create an admin account if none exists |
| `App:TimeZone` | `Africa/Cairo` | Time zone for displaying dates (stored in UTC) |
| `App:CurrencyCode` | `EGP` | Currency shown with prices |
