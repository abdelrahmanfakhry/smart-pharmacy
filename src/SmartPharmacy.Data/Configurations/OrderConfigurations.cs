using Microsoft.EntityFrameworkCore;
using Microsoft.EntityFrameworkCore.Metadata.Builders;
using Microsoft.EntityFrameworkCore.Storage.ValueConversion;
using SmartPharmacy.Core.Common;
using SmartPharmacy.Core.Entities;
using SmartPharmacy.Core.Enums;

namespace SmartPharmacy.Data.Configurations;

internal sealed class OrderConfiguration : IEntityTypeConfiguration<Order>
{
    public void Configure(EntityTypeBuilder<Order> b)
    {
        b.ToTable("Orders", t => t.HasCheckConstraint("CK_Orders_Total", "[Total] >= 0"));
        b.HasKey(x => x.Id);
        b.Property(x => x.CustomerName).HasMaxLength(200).IsRequired();
        b.Property(x => x.DeliveryAddress).HasMaxLength(500).IsRequired();
        b.Property(x => x.PlacedAt).HasDefaultValueSql("SYSUTCDATETIME()");
        b.Property(x => x.Total).HasPrecision(12, 2);
        b.HasIndex(x => x.OrderNumber).IsUnique();
        b.HasIndex(x => x.PlacedAt);
        // Orders are sales records: a customer with orders cannot be deleted.
        b.HasOne(x => x.Customer).WithMany(c => c.Orders).HasForeignKey(x => x.CustomerId).OnDelete(DeleteBehavior.Restrict);
    }
}

internal sealed class OrderItemConfiguration : IEntityTypeConfiguration<OrderItem>
{
    /// <summary>Stores the status with the legacy codes ("pending", "out_for_delivery", ...).</summary>
    internal static readonly ValueConverter<OrderStatus, string> StatusConverter = new(
        v => v.ToCode(),
        v => OrderStatusExtensions.FromCode(v));

    public void Configure(EntityTypeBuilder<OrderItem> b)
    {
        b.ToTable("OrderItems", t =>
        {
            t.HasCheckConstraint("CK_OrderItems_Quantity", "[Quantity] > 0");
            t.HasCheckConstraint("CK_OrderItems_UnitPrice", "[UnitPrice] >= 0");
        });
        b.HasKey(x => x.Id);
        b.Property(x => x.ItemName).HasMaxLength(200).IsRequired();
        b.Property(x => x.UnitPrice).HasPrecision(10, 2);
        b.Property(x => x.LineTotal).HasPrecision(12, 2);
        b.Property(x => x.Status).HasConversion(StatusConverter).HasMaxLength(30);
        b.HasIndex(x => x.Status);
        b.HasIndex(x => new { x.PharmacyId, x.Status });

        b.HasOne(x => x.Order).WithMany(o => o.Items).HasForeignKey(x => x.OrderId).OnDelete(DeleteBehavior.Cascade);
        b.HasOne(x => x.Product).WithMany().HasForeignKey(x => x.ProductId).OnDelete(DeleteBehavior.SetNull);
        b.HasOne(x => x.Pharmacy).WithMany(p => p.OrderItems).HasForeignKey(x => x.PharmacyId).OnDelete(DeleteBehavior.Restrict);
    }
}
