using Microsoft.EntityFrameworkCore;
using Microsoft.EntityFrameworkCore.Metadata.Builders;
using SmartPharmacy.Core.Entities;

namespace SmartPharmacy.Data.Configurations;

internal sealed class CategoryConfiguration : IEntityTypeConfiguration<Category>
{
    public void Configure(EntityTypeBuilder<Category> b)
    {
        b.ToTable("Categories");
        b.HasKey(x => x.Id);
        b.Property(x => x.Name).HasMaxLength(120).IsRequired();
        b.Property(x => x.Slug).HasMaxLength(120).IsRequired();
        b.Property(x => x.ImagePath).HasMaxLength(255);
        b.Property(x => x.Description).HasMaxLength(255);
        b.Property(x => x.CreatedAt).HasDefaultValueSql("SYSUTCDATETIME()");
        b.HasIndex(x => x.Slug).IsUnique();
        b.HasIndex(x => x.Name).IsUnique();
    }
}

internal sealed class ProductConfiguration : IEntityTypeConfiguration<Product>
{
    public void Configure(EntityTypeBuilder<Product> b)
    {
        b.ToTable("Products", t =>
        {
            t.HasCheckConstraint("CK_Products_StockQuantity", "[StockQuantity] >= 0");
            t.HasCheckConstraint("CK_Products_Price", "[Price] >= 0");
        });
        b.HasKey(x => x.Id);
        b.Property(x => x.Code).HasMaxLength(12).IsRequired();
        b.Property(x => x.Name).HasMaxLength(150).IsRequired();
        b.Property(x => x.PackSize).HasMaxLength(100).IsRequired();
        b.Property(x => x.Form).HasMaxLength(80).IsRequired();
        b.Property(x => x.Price).HasPrecision(10, 2);
        b.Property(x => x.Company).HasMaxLength(150).IsRequired();
        b.Property(x => x.ActiveIngredients).HasMaxLength(255);
        b.Property(x => x.Description).HasColumnType("nvarchar(max)");
        b.Property(x => x.ManufactureDate).HasColumnType("date");
        b.Property(x => x.ExpiryDate).HasColumnType("date");
        b.Property(x => x.ImagePath).HasMaxLength(500);
        b.Property(x => x.CreatedAt).HasDefaultValueSql("SYSUTCDATETIME()");
        b.Property(x => x.RowVersion).IsRowVersion();

        b.HasIndex(x => x.Code).IsUnique();
        b.HasIndex(x => x.Name);
        b.HasIndex(x => x.ExpiryDate);

        b.HasOne(x => x.Pharmacy).WithMany(p => p.Products).HasForeignKey(x => x.PharmacyId).OnDelete(DeleteBehavior.Restrict);
        b.HasOne(x => x.Category).WithMany(c => c.Products).HasForeignKey(x => x.CategoryId).OnDelete(DeleteBehavior.Restrict);
    }
}

internal sealed class StockMovementConfiguration : IEntityTypeConfiguration<StockMovement>
{
    public void Configure(EntityTypeBuilder<StockMovement> b)
    {
        b.ToTable("StockMovements");
        b.HasKey(x => x.Id);
        b.Property(x => x.Type).HasConversion<string>().HasMaxLength(30);
        b.Property(x => x.Note).HasMaxLength(255);
        b.Property(x => x.PerformedBy).HasMaxLength(120);
        b.Property(x => x.CreatedAt).HasDefaultValueSql("SYSUTCDATETIME()");
        // OrderItemId is an audit reference only (no foreign key), so history survives line deletion.
        b.HasIndex(x => new { x.ProductId, x.CreatedAt });
        b.HasOne(x => x.Product).WithMany(p => p.StockMovements).HasForeignKey(x => x.ProductId).OnDelete(DeleteBehavior.Cascade);
    }
}
