/* ============================================================================
   Legacy import – step 1: staging tables
   Creates schema [legacy] with tables that mirror the PHP/MySQL tables column for
   column, so MySQL data can be loaded unchanged before it is transformed.

   Load the staging tables with ONE of:
     a) 04-legacy-data.sql  – the data from legacy/php/software_engg.sql (already converted), or
     b) your latest production data: export each MySQL table to CSV (phpMyAdmin → Export → CSV,
        or `mysql -e "SELECT ..." > file.csv`) and load it with SSMS "Import Flat File" or BULK INSERT
        into the matching legacy.* table.
   Then run 05-transform-legacy.sql.
   ========================================================================== */
USE [SmartPharmacy];
GO
IF SCHEMA_ID(N'legacy') IS NULL EXEC(N'CREATE SCHEMA [legacy]');
GO
DROP TABLE IF EXISTS legacy.symp_dis_relation, legacy.symptoms, legacy.diseases, legacy.editorial,
                     legacy.orders, legacy.products, legacy.medical_info, legacy.customer, legacy.pharmacy, legacy.categories;
GO
CREATE TABLE legacy.categories (
    id int NOT NULL, name nvarchar(120) NOT NULL, slug nvarchar(120) NOT NULL, image_path nvarchar(255) NULL,
    image_name nvarchar(255) NULL, description nvarchar(255) NULL, sort_order int NOT NULL DEFAULT 0,
    is_active bit NOT NULL DEFAULT 1, created_at datetime2 NOT NULL DEFAULT SYSUTCDATETIME());
CREATE TABLE legacy.customer (
    c_email nvarchar(120) NOT NULL, c_username nvarchar(80) NOT NULL, c_fname nvarchar(80) NOT NULL, c_lname nvarchar(80) NOT NULL,
    c_password nvarchar(255) NOT NULL, c_address nvarchar(255) NULL, c_phnno nvarchar(25) NULL, city nvarchar(100) NULL,
    country nvarchar(100) NULL, zip_code nvarchar(20) NULL, created_at datetime2 NOT NULL DEFAULT SYSUTCDATETIME());
CREATE TABLE legacy.diseases (dis_id int NOT NULL, disease nvarchar(150) NOT NULL);
CREATE TABLE legacy.editorial (id int NOT NULL, a_name nvarchar(255) NOT NULL, a_ct nvarchar(max) NOT NULL, created_at datetime2 NOT NULL DEFAULT SYSUTCDATETIME());
CREATE TABLE legacy.medical_info (
    id int NOT NULL, cust_id nvarchar(120) NOT NULL, ongoing_meds nvarchar(255) NULL, medical_cond nvarchar(255) NULL,
    allergies nvarchar(255) NULL, age int NULL, weight decimal(6,2) NULL, height decimal(6,2) NULL, blood_grp nvarchar(10) NULL,
    created_at datetime2 NOT NULL DEFAULT SYSUTCDATETIME());
CREATE TABLE legacy.orders (
    id int NOT NULL, cust_id nvarchar(120) NOT NULL, customer_name nvarchar(200) NOT NULL, address nvarchar(500) NOT NULL,
    [date] datetime2 NOT NULL, order_no bigint NOT NULL, total decimal(10,3) NOT NULL DEFAULT 0, item_name nvarchar(200) NOT NULL,
    price decimal(10,3) NOT NULL DEFAULT 0, qty int NOT NULL DEFAULT 1, total_price decimal(10,3) NOT NULL DEFAULT 0,
    pid nvarchar(20) NOT NULL, status nvarchar(50) NOT NULL DEFAULT 'pending', updated_at datetime2 NULL);
CREATE TABLE legacy.pharmacy (
    p_id nvarchar(20) NOT NULL, p_username nvarchar(80) NOT NULL, p_name nvarchar(120) NOT NULL, p_email nvarchar(120) NOT NULL,
    p_password nvarchar(255) NOT NULL, is_admin bit NOT NULL DEFAULT 0, p_address nvarchar(255) NULL, p_city nvarchar(100) NULL,
    p_zipcode nvarchar(20) NULL, p_phno nvarchar(25) NULL, latitude decimal(10,8) NULL, longitude decimal(11,8) NULL,
    maps_url nvarchar(500) NULL, created_at datetime2 NOT NULL DEFAULT SYSUTCDATETIME());
CREATE TABLE legacy.products (
    id nvarchar(12) NOT NULL, pharmacy_id nvarchar(20) NOT NULL, med_name nvarchar(150) NOT NULL, med_qty_type nvarchar(100) NOT NULL,
    med_qty int NOT NULL DEFAULT 0, med_type nvarchar(80) NOT NULL, price decimal(10,2) NOT NULL DEFAULT 0, company nvarchar(150) NOT NULL,
    chemicals nvarchar(255) NULL, description nvarchar(max) NULL, mfd_date date NULL, category nvarchar(100) NOT NULL,
    image_name nvarchar(500) NULL);
CREATE TABLE legacy.symptoms (id int NOT NULL, symptoms nvarchar(150) NOT NULL);
CREATE TABLE legacy.symp_dis_relation (relation_id int NOT NULL, id int NOT NULL, dis_id int NOT NULL, main_symp nvarchar(100) NOT NULL);
GO
