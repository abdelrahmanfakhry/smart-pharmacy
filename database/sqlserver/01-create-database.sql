/* ============================================================================
   Smart Pharmacy – SQL Server database creation
   Run in SSMS (or sqlcmd) connected to the target SQL Server instance.
   Change the database name if you also change it in the connection string.
   ========================================================================== */
IF DB_ID(N'SmartPharmacy') IS NULL
BEGIN
    CREATE DATABASE [SmartPharmacy];
END
GO

ALTER DATABASE [SmartPharmacy] SET READ_COMMITTED_SNAPSHOT ON WITH ROLLBACK IMMEDIATE;
GO
