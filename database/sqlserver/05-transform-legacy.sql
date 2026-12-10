/* ============================================================================
   Legacy import – step 3: transform staging data into the new schema.

   Prerequisites: the schema exists (EF migration or 02-schema.sql) and legacy.* is loaded.
   The script refuses to run if the target tables already contain pharmacies, customers or
   orders, so existing data is never duplicated or overwritten. Everything runs in one
   transaction: either all data is imported or nothing is.

   Mapping notes
   - customer.c_email (old PK) → Customers.Email (unique); a new integer Id is generated.
   - pharmacy.p_id / products.id (old string PKs) → Pharmacies.Code / Products.Code (unique).
   - products.category (slug text) → Products.CategoryId (FK). Unknown slugs get a category row.
   - orders (one row per line) → Orders (one row per order_no) + OrderItems (one per old row).
     Order.Total is recomputed from the lines (the old column was inconsistent for carts).
   - Passwords are copied to LegacyPassword (never into PasswordHash). On the first successful
     sign-in the application re-hashes them with PBKDF2 and clears LegacyPassword.
     Plain-text passwords work immediately; PHP bcrypt hashes ($2y$...) cannot be verified by
     the .NET app, so those users need a password reset (admin → Pharmacies → Edit → new password).
   ========================================================================== */
USE [SmartPharmacy];
GO
SET XACT_ABORT ON;
SET NOCOUNT ON;

IF EXISTS (SELECT 1 FROM dbo.Pharmacies) OR EXISTS (SELECT 1 FROM dbo.Customers) OR EXISTS (SELECT 1 FROM dbo.Orders)
BEGIN
    RAISERROR(N'Target tables already contain data. Import into an empty database (or delete the data first).', 16, 1);
    RETURN;
END;

BEGIN TRANSACTION;

/* ---- Categories --------------------------------------------------------- */
INSERT INTO dbo.Categories (Name, Slug, ImagePath, Description, SortOrder, IsActive, CreatedAt)
SELECT c.name, c.slug,
       CASE WHEN NULLIF(c.image_path, N'') IS NULL THEN N'images/logo.png'
            WHEN CHARINDEX(N'/', c.image_path) > 0 THEN c.image_path
            ELSE N'images/' + c.image_path END,
       NULLIF(c.description, N''), c.sort_order, c.is_active, c.created_at
FROM legacy.categories c
WHERE NOT EXISTS (SELECT 1 FROM dbo.Categories x WHERE x.Slug = c.slug);

-- Product category slugs that have no category row (the PHP code allowed this).
INSERT INTO dbo.Categories (Name, Slug, ImagePath, Description, SortOrder, IsActive)
SELECT DISTINCT
       UPPER(LEFT(REPLACE(p.category, N'_', N' '), 1)) + SUBSTRING(REPLACE(p.category, N'_', N' '), 2, 200),
       p.category, N'images/logo.png', N'Browse products and featured items in this category.', 99, 1
FROM legacy.products p
WHERE NULLIF(p.category, N'') IS NOT NULL
  AND NOT EXISTS (SELECT 1 FROM dbo.Categories x WHERE x.Slug = p.category);

/* ---- Pharmacies ---------------------------------------------------------- */
INSERT INTO dbo.Pharmacies (Code, Username, Name, Email, PasswordHash, LegacyPassword, IsAdmin, Address, City, ZipCode, Phone,
                            Latitude, Longitude, MapsUrl, CreatedAt)
SELECT p.p_id, p.p_username, p.p_name, p.p_email, NULL, p.p_password, p.is_admin,
       NULLIF(p.p_address, N''), NULLIF(p.p_city, N''), NULLIF(p.p_zipcode, N''), NULLIF(p.p_phno, N''),
       CASE WHEN p.latitude = 0 AND p.longitude = 0 THEN NULL ELSE p.latitude END,
       CASE WHEN p.latitude = 0 AND p.longitude = 0 THEN NULL ELSE p.longitude END,
       NULLIF(p.maps_url, N''), p.created_at
FROM legacy.pharmacy p;

/* ---- Customers + medical info --------------------------------------------- */
INSERT INTO dbo.Customers (Email, Username, FirstName, LastName, PasswordHash, LegacyPassword, Address, Phone, City, Country, ZipCode, CreatedAt)
SELECT c.c_email, c.c_username, c.c_fname, c.c_lname, NULL, c.c_password,
       NULLIF(c.c_address, N''), NULLIF(c.c_phnno, N''), NULLIF(c.city, N''), NULLIF(c.country, N''), NULLIF(c.zip_code, N''), c.created_at
FROM legacy.customer c;

INSERT INTO dbo.MedicalInfos (CustomerId, OngoingMedications, MedicalConditions, Allergies, Age, WeightKg, HeightCm, BloodGroup, CreatedAt)
SELECT cu.Id, NULLIF(m.ongoing_meds, N''), NULLIF(m.medical_cond, N''), NULLIF(m.allergies, N''), m.age, m.weight, m.height,
       NULLIF(m.blood_grp, N''), m.created_at
FROM (SELECT *, ROW_NUMBER() OVER (PARTITION BY cust_id ORDER BY id DESC) AS rn FROM legacy.medical_info) m
JOIN dbo.Customers cu ON cu.Email = m.cust_id
WHERE m.rn = 1;

/* ---- Products + opening stock --------------------------------------------- */
INSERT INTO dbo.Products (Code, PharmacyId, CategoryId, Name, PackSize, StockQuantity, Form, Price, Company, ActiveIngredients,
                          Description, ManufactureDate, ExpiryDate, ImagePath)
SELECT p.id, ph.Id, cat.Id, p.med_name, p.med_qty_type,
       CASE WHEN p.med_qty < 0 THEN 0 ELSE p.med_qty END,
       p.med_type, CASE WHEN p.price < 0 THEN 0 ELSE p.price END, p.company, NULLIF(p.chemicals, N''), NULLIF(p.description, N''),
       p.mfd_date, NULL,
       CASE WHEN NULLIF(p.image_name, N'') IS NULL THEN NULL
            WHEN CHARINDEX(N'/', p.image_name) > 0 THEN p.image_name
            ELSE N'medicine_images/' + p.image_name END
FROM legacy.products p
JOIN dbo.Pharmacies ph ON ph.Code = p.pharmacy_id
LEFT JOIN dbo.Categories cat ON cat.Slug = p.category;

INSERT INTO dbo.StockMovements (ProductId, QuantityChange, BalanceAfter, Type, Note, PerformedBy)
SELECT Id, StockQuantity, StockQuantity, N'InitialStock', N'Imported from the PHP system', N'migration'
FROM dbo.Products WHERE StockQuantity > 0;

/* ---- Orders --------------------------------------------------------------- */
INSERT INTO dbo.Orders (OrderNumber, CustomerId, CustomerName, DeliveryAddress, PlacedAt, Total)
SELECT o.order_no, cu.Id, MAX(o.customer_name), MAX(o.address), MIN(o.[date]), 0
FROM legacy.orders o
JOIN dbo.Customers cu ON cu.Email = o.cust_id
GROUP BY o.order_no, cu.Id;

INSERT INTO dbo.OrderItems (OrderId, ProductId, PharmacyId, ItemName, UnitPrice, Quantity, LineTotal, Status, UpdatedAt)
SELECT ord.Id,
       (SELECT TOP 1 pr.Id FROM dbo.Products pr WHERE pr.PharmacyId = ph.Id AND pr.Name = o.item_name ORDER BY pr.Id),
       ph.Id, o.item_name, ROUND(o.price, 2), o.qty, ROUND(o.total_price, 2),
       CASE LOWER(LTRIM(RTRIM(o.status)))
            WHEN N'confirmed' THEN N'confirmed' WHEN N'processing' THEN N'processing'
            WHEN N'out_for_delivery' THEN N'out_for_delivery' WHEN N'delivered' THEN N'delivered'
            WHEN N'cancelled' THEN N'cancelled' ELSE N'pending' END,
       o.updated_at
FROM legacy.orders o
JOIN dbo.Orders ord ON ord.OrderNumber = o.order_no
JOIN dbo.Pharmacies ph ON ph.Code = o.pid
WHERE o.qty > 0
ORDER BY o.id;

UPDATE ord SET Total = x.Total
FROM dbo.Orders ord
JOIN (SELECT OrderId, SUM(LineTotal) AS Total FROM dbo.OrderItems GROUP BY OrderId) x ON x.OrderId = ord.Id;

/* ---- Disease predictor (keeps the original ids) --------------------------- */
SET IDENTITY_INSERT dbo.Symptoms ON;
INSERT INTO dbo.Symptoms (Id, Name) SELECT id, symptoms FROM legacy.symptoms;
SET IDENTITY_INSERT dbo.Symptoms OFF;

SET IDENTITY_INSERT dbo.Diseases ON;
INSERT INTO dbo.Diseases (Id, Name) SELECT dis_id, disease FROM legacy.diseases;
SET IDENTITY_INSERT dbo.Diseases OFF;

INSERT INTO dbo.SymptomDiseaseLinks (SymptomId, DiseaseId, MainSymptom)
SELECT r.id, r.dis_id, r.main_symp FROM legacy.symp_dis_relation r ORDER BY r.relation_id;

/* ---- Articles (editorial) ------------------------------------------------- */
INSERT INTO dbo.Articles (Title, Content, CreatedAt)
SELECT a_name, a_ct, created_at FROM legacy.editorial ORDER BY id;

COMMIT;

/* ---- Verification report --------------------------------------------------- */
SELECT N'categories'   AS [table], (SELECT COUNT(*) FROM legacy.categories)        AS legacy_rows, (SELECT COUNT(*) FROM dbo.Categories) AS imported_rows
UNION ALL SELECT N'pharmacy',     (SELECT COUNT(*) FROM legacy.pharmacy),          (SELECT COUNT(*) FROM dbo.Pharmacies)
UNION ALL SELECT N'customer',     (SELECT COUNT(*) FROM legacy.customer),          (SELECT COUNT(*) FROM dbo.Customers)
UNION ALL SELECT N'medical_info', (SELECT COUNT(*) FROM legacy.medical_info),      (SELECT COUNT(*) FROM dbo.MedicalInfos)
UNION ALL SELECT N'products',     (SELECT COUNT(*) FROM legacy.products),          (SELECT COUNT(*) FROM dbo.Products)
UNION ALL SELECT N'orders (lines)',(SELECT COUNT(*) FROM legacy.orders),           (SELECT COUNT(*) FROM dbo.OrderItems)
UNION ALL SELECT N'orders (distinct order_no)', (SELECT COUNT(DISTINCT order_no) FROM legacy.orders), (SELECT COUNT(*) FROM dbo.Orders)
UNION ALL SELECT N'symptoms',     (SELECT COUNT(*) FROM legacy.symptoms),          (SELECT COUNT(*) FROM dbo.Symptoms)
UNION ALL SELECT N'diseases',     (SELECT COUNT(*) FROM legacy.diseases),          (SELECT COUNT(*) FROM dbo.Diseases)
UNION ALL SELECT N'symp_dis_relation', (SELECT COUNT(*) FROM legacy.symp_dis_relation), (SELECT COUNT(*) FROM dbo.SymptomDiseaseLinks)
UNION ALL SELECT N'editorial',    (SELECT COUNT(*) FROM legacy.editorial),         (SELECT COUNT(*) FROM dbo.Articles);

-- Rows that could not be imported (should all be empty):
SELECT N'order rows with unknown customer' AS issue, o.* FROM legacy.orders o WHERE NOT EXISTS (SELECT 1 FROM dbo.Customers c WHERE c.Email = o.cust_id);
SELECT N'order rows with unknown pharmacy' AS issue, o.* FROM legacy.orders o WHERE NOT EXISTS (SELECT 1 FROM dbo.Pharmacies p WHERE p.Code = o.pid);
SELECT N'products with unknown pharmacy' AS issue, p.* FROM legacy.products p WHERE NOT EXISTS (SELECT 1 FROM dbo.Pharmacies x WHERE x.Code = p.pharmacy_id);
SELECT N'accounts that need a password reset (bcrypt)' AS issue, Email FROM dbo.Pharmacies WHERE LegacyPassword LIKE N'$2%'
UNION ALL SELECT N'accounts that need a password reset (bcrypt)', Email FROM dbo.Customers WHERE LegacyPassword LIKE N'$2%';
GO
