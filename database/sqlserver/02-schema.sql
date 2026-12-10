/* ============================================================================
   Smart Pharmacy – schema (equivalent to the EF Core migration 20261210120000_InitialCreate)

   You do NOT need this script if the application applies migrations itself
   (Database:ApplyMigrationsOnStartup = true) or you run `dotnet ef database update`.
   Use it when a DBA must create the schema by hand from SSMS. It also records the
   migration in __EFMigrationsHistory so EF Core will not try to create it again.
   ========================================================================== */
USE [SmartPharmacy];
GO
SET XACT_ABORT ON;
BEGIN TRANSACTION;

IF OBJECT_ID(N'[__EFMigrationsHistory]') IS NULL
CREATE TABLE [__EFMigrationsHistory] (
    [MigrationId] nvarchar(150) NOT NULL,
    [ProductVersion] nvarchar(32) NOT NULL,
    CONSTRAINT [PK___EFMigrationsHistory] PRIMARY KEY ([MigrationId])
);

IF NOT EXISTS (SELECT 1 FROM [__EFMigrationsHistory] WHERE [MigrationId] = N'20261210120000_InitialCreate')
BEGIN

CREATE TABLE [Articles] (
    [Id] int NOT NULL IDENTITY(1,1),
    [Title] nvarchar(255) NOT NULL,
    [Content] nvarchar(max) NOT NULL,
    [CreatedAt] datetime2 NOT NULL CONSTRAINT [DF_Articles_CreatedAt] DEFAULT (SYSUTCDATETIME()),
    CONSTRAINT [PK_Articles] PRIMARY KEY ([Id])
);

CREATE TABLE [Categories] (
    [Id] int NOT NULL IDENTITY(1,1),
    [Name] nvarchar(120) NOT NULL,
    [Slug] nvarchar(120) NOT NULL,
    [ImagePath] nvarchar(255) NULL,
    [Description] nvarchar(255) NULL,
    [SortOrder] int NOT NULL,
    [IsActive] bit NOT NULL,
    [CreatedAt] datetime2 NOT NULL CONSTRAINT [DF_Categories_CreatedAt] DEFAULT (SYSUTCDATETIME()),
    CONSTRAINT [PK_Categories] PRIMARY KEY ([Id])
);

CREATE TABLE [Customers] (
    [Id] int NOT NULL IDENTITY(1,1),
    [Email] nvarchar(120) NOT NULL,
    [Username] nvarchar(80) NOT NULL,
    [FirstName] nvarchar(80) NOT NULL,
    [LastName] nvarchar(80) NOT NULL,
    [PasswordHash] nvarchar(256) NULL,
    [LegacyPassword] nvarchar(255) NULL,
    [Address] nvarchar(255) NULL,
    [Phone] nvarchar(25) NULL,
    [City] nvarchar(100) NULL,
    [Country] nvarchar(100) NULL,
    [ZipCode] nvarchar(20) NULL,
    [CreatedAt] datetime2 NOT NULL CONSTRAINT [DF_Customers_CreatedAt] DEFAULT (SYSUTCDATETIME()),
    CONSTRAINT [PK_Customers] PRIMARY KEY ([Id])
);

CREATE TABLE [Diseases] (
    [Id] int NOT NULL IDENTITY(1,1),
    [Name] nvarchar(150) NOT NULL,
    CONSTRAINT [PK_Diseases] PRIMARY KEY ([Id])
);

CREATE TABLE [Pharmacies] (
    [Id] int NOT NULL IDENTITY(1,1),
    [Code] nvarchar(20) NOT NULL,
    [Username] nvarchar(80) NOT NULL,
    [Name] nvarchar(120) NOT NULL,
    [Email] nvarchar(120) NOT NULL,
    [PasswordHash] nvarchar(256) NULL,
    [LegacyPassword] nvarchar(255) NULL,
    [IsAdmin] bit NOT NULL,
    [Address] nvarchar(255) NULL,
    [City] nvarchar(100) NULL,
    [ZipCode] nvarchar(20) NULL,
    [Phone] nvarchar(25) NULL,
    [Latitude] decimal(10,8) NULL,
    [Longitude] decimal(11,8) NULL,
    [MapsUrl] nvarchar(500) NULL,
    [CreatedAt] datetime2 NOT NULL CONSTRAINT [DF_Pharmacies_CreatedAt] DEFAULT (SYSUTCDATETIME()),
    CONSTRAINT [PK_Pharmacies] PRIMARY KEY ([Id])
);

CREATE TABLE [Symptoms] (
    [Id] int NOT NULL IDENTITY(1,1),
    [Name] nvarchar(150) NOT NULL,
    CONSTRAINT [PK_Symptoms] PRIMARY KEY ([Id])
);

CREATE TABLE [MedicalInfos] (
    [Id] int NOT NULL IDENTITY(1,1),
    [CustomerId] int NOT NULL,
    [OngoingMedications] nvarchar(255) NULL,
    [MedicalConditions] nvarchar(255) NULL,
    [Allergies] nvarchar(255) NULL,
    [Age] int NULL,
    [WeightKg] decimal(6,2) NULL,
    [HeightCm] decimal(6,2) NULL,
    [BloodGroup] nvarchar(10) NULL,
    [CreatedAt] datetime2 NOT NULL CONSTRAINT [DF_MedicalInfos_CreatedAt] DEFAULT (SYSUTCDATETIME()),
    CONSTRAINT [PK_MedicalInfos] PRIMARY KEY ([Id]),
    CONSTRAINT [FK_MedicalInfos_Customers_CustomerId] FOREIGN KEY ([CustomerId]) REFERENCES [Customers] ([Id]) ON DELETE CASCADE
);

CREATE TABLE [Orders] (
    [Id] int NOT NULL IDENTITY(1,1),
    [OrderNumber] bigint NOT NULL,
    [CustomerId] int NOT NULL,
    [CustomerName] nvarchar(200) NOT NULL,
    [DeliveryAddress] nvarchar(500) NOT NULL,
    [PlacedAt] datetime2 NOT NULL CONSTRAINT [DF_Orders_PlacedAt] DEFAULT (SYSUTCDATETIME()),
    [Total] decimal(12,2) NOT NULL,
    CONSTRAINT [PK_Orders] PRIMARY KEY ([Id]),
    CONSTRAINT [CK_Orders_Total] CHECK ([Total] >= 0),
    CONSTRAINT [FK_Orders_Customers_CustomerId] FOREIGN KEY ([CustomerId]) REFERENCES [Customers] ([Id])
);

CREATE TABLE [Products] (
    [Id] int NOT NULL IDENTITY(1,1),
    [Code] nvarchar(12) NOT NULL,
    [PharmacyId] int NOT NULL,
    [CategoryId] int NULL,
    [Name] nvarchar(150) NOT NULL,
    [PackSize] nvarchar(100) NOT NULL,
    [StockQuantity] int NOT NULL,
    [Form] nvarchar(80) NOT NULL,
    [Price] decimal(10,2) NOT NULL,
    [Company] nvarchar(150) NOT NULL,
    [ActiveIngredients] nvarchar(255) NULL,
    [Description] nvarchar(max) NULL,
    [ManufactureDate] date NULL,
    [ExpiryDate] date NULL,
    [ImagePath] nvarchar(500) NULL,
    [CreatedAt] datetime2 NOT NULL CONSTRAINT [DF_Products_CreatedAt] DEFAULT (SYSUTCDATETIME()),
    [UpdatedAt] datetime2 NULL,
    [RowVersion] rowversion NOT NULL,
    CONSTRAINT [PK_Products] PRIMARY KEY ([Id]),
    CONSTRAINT [CK_Products_Price] CHECK ([Price] >= 0),
    CONSTRAINT [CK_Products_StockQuantity] CHECK ([StockQuantity] >= 0),
    CONSTRAINT [FK_Products_Categories_CategoryId] FOREIGN KEY ([CategoryId]) REFERENCES [Categories] ([Id]),
    CONSTRAINT [FK_Products_Pharmacies_PharmacyId] FOREIGN KEY ([PharmacyId]) REFERENCES [Pharmacies] ([Id])
);

CREATE TABLE [SymptomDiseaseLinks] (
    [Id] int NOT NULL IDENTITY(1,1),
    [SymptomId] int NOT NULL,
    [DiseaseId] int NOT NULL,
    [MainSymptom] nvarchar(100) NOT NULL,
    CONSTRAINT [PK_SymptomDiseaseLinks] PRIMARY KEY ([Id]),
    CONSTRAINT [FK_SymptomDiseaseLinks_Diseases_DiseaseId] FOREIGN KEY ([DiseaseId]) REFERENCES [Diseases] ([Id]) ON DELETE CASCADE,
    CONSTRAINT [FK_SymptomDiseaseLinks_Symptoms_SymptomId] FOREIGN KEY ([SymptomId]) REFERENCES [Symptoms] ([Id]) ON DELETE CASCADE
);

CREATE TABLE [OrderItems] (
    [Id] int NOT NULL IDENTITY(1,1),
    [OrderId] int NOT NULL,
    [ProductId] int NULL,
    [PharmacyId] int NOT NULL,
    [ItemName] nvarchar(200) NOT NULL,
    [UnitPrice] decimal(10,2) NOT NULL,
    [Quantity] int NOT NULL,
    [LineTotal] decimal(12,2) NOT NULL,
    [Status] nvarchar(30) NOT NULL,
    [UpdatedAt] datetime2 NULL,
    CONSTRAINT [PK_OrderItems] PRIMARY KEY ([Id]),
    CONSTRAINT [CK_OrderItems_Quantity] CHECK ([Quantity] > 0),
    CONSTRAINT [CK_OrderItems_UnitPrice] CHECK ([UnitPrice] >= 0),
    CONSTRAINT [FK_OrderItems_Orders_OrderId] FOREIGN KEY ([OrderId]) REFERENCES [Orders] ([Id]) ON DELETE CASCADE,
    CONSTRAINT [FK_OrderItems_Pharmacies_PharmacyId] FOREIGN KEY ([PharmacyId]) REFERENCES [Pharmacies] ([Id]),
    CONSTRAINT [FK_OrderItems_Products_ProductId] FOREIGN KEY ([ProductId]) REFERENCES [Products] ([Id]) ON DELETE SET NULL
);

CREATE TABLE [StockMovements] (
    [Id] int NOT NULL IDENTITY(1,1),
    [ProductId] int NOT NULL,
    [QuantityChange] int NOT NULL,
    [BalanceAfter] int NOT NULL,
    [Type] nvarchar(30) NOT NULL,
    [Note] nvarchar(255) NULL,
    [OrderItemId] int NULL,
    [PerformedBy] nvarchar(120) NULL,
    [CreatedAt] datetime2 NOT NULL CONSTRAINT [DF_StockMovements_CreatedAt] DEFAULT (SYSUTCDATETIME()),
    CONSTRAINT [PK_StockMovements] PRIMARY KEY ([Id]),
    CONSTRAINT [FK_StockMovements_Products_ProductId] FOREIGN KEY ([ProductId]) REFERENCES [Products] ([Id]) ON DELETE CASCADE
);

CREATE UNIQUE INDEX [IX_Categories_Name] ON [Categories] ([Name]);
CREATE UNIQUE INDEX [IX_Categories_Slug] ON [Categories] ([Slug]);
CREATE UNIQUE INDEX [IX_Customers_Email] ON [Customers] ([Email]);
CREATE UNIQUE INDEX [IX_Customers_Username] ON [Customers] ([Username]);
CREATE UNIQUE INDEX [IX_MedicalInfos_CustomerId] ON [MedicalInfos] ([CustomerId]);
CREATE INDEX [IX_OrderItems_OrderId] ON [OrderItems] ([OrderId]);
CREATE INDEX [IX_OrderItems_PharmacyId_Status] ON [OrderItems] ([PharmacyId], [Status]);
CREATE INDEX [IX_OrderItems_ProductId] ON [OrderItems] ([ProductId]);
CREATE INDEX [IX_OrderItems_Status] ON [OrderItems] ([Status]);
CREATE INDEX [IX_Orders_CustomerId] ON [Orders] ([CustomerId]);
CREATE UNIQUE INDEX [IX_Orders_OrderNumber] ON [Orders] ([OrderNumber]);
CREATE INDEX [IX_Orders_PlacedAt] ON [Orders] ([PlacedAt]);
CREATE INDEX [IX_Pharmacies_City] ON [Pharmacies] ([City]);
CREATE UNIQUE INDEX [IX_Pharmacies_Code] ON [Pharmacies] ([Code]);
CREATE UNIQUE INDEX [IX_Pharmacies_Email] ON [Pharmacies] ([Email]);
CREATE UNIQUE INDEX [IX_Pharmacies_Username] ON [Pharmacies] ([Username]);
CREATE INDEX [IX_Products_CategoryId] ON [Products] ([CategoryId]);
CREATE UNIQUE INDEX [IX_Products_Code] ON [Products] ([Code]);
CREATE INDEX [IX_Products_ExpiryDate] ON [Products] ([ExpiryDate]);
CREATE INDEX [IX_Products_Name] ON [Products] ([Name]);
CREATE INDEX [IX_Products_PharmacyId] ON [Products] ([PharmacyId]);
CREATE INDEX [IX_StockMovements_ProductId_CreatedAt] ON [StockMovements] ([ProductId], [CreatedAt]);
CREATE INDEX [IX_SymptomDiseaseLinks_DiseaseId] ON [SymptomDiseaseLinks] ([DiseaseId]);
CREATE INDEX [IX_SymptomDiseaseLinks_MainSymptom] ON [SymptomDiseaseLinks] ([MainSymptom]);
CREATE INDEX [IX_SymptomDiseaseLinks_SymptomId] ON [SymptomDiseaseLinks] ([SymptomId]);

INSERT INTO [__EFMigrationsHistory] ([MigrationId], [ProductVersion])
VALUES (N'20261210120000_InitialCreate', N'10.0.0');

END;

COMMIT;
GO
