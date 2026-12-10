using Microsoft.EntityFrameworkCore;
using Microsoft.EntityFrameworkCore.Metadata.Builders;
using SmartPharmacy.Core.Entities;

namespace SmartPharmacy.Data.Configurations;

internal sealed class CustomerConfiguration : IEntityTypeConfiguration<Customer>
{
    public void Configure(EntityTypeBuilder<Customer> b)
    {
        b.ToTable("Customers");
        b.HasKey(x => x.Id);
        b.Property(x => x.Email).HasMaxLength(120).IsRequired();
        b.Property(x => x.Username).HasMaxLength(80).IsRequired();
        b.Property(x => x.FirstName).HasMaxLength(80).IsRequired();
        b.Property(x => x.LastName).HasMaxLength(80).IsRequired();
        b.Property(x => x.PasswordHash).HasMaxLength(256);
        b.Property(x => x.LegacyPassword).HasMaxLength(255);
        b.Property(x => x.Address).HasMaxLength(255);
        b.Property(x => x.Phone).HasMaxLength(25);
        b.Property(x => x.City).HasMaxLength(100);
        b.Property(x => x.Country).HasMaxLength(100);
        b.Property(x => x.ZipCode).HasMaxLength(20);
        b.Property(x => x.CreatedAt).HasDefaultValueSql("SYSUTCDATETIME()");
        b.Ignore(x => x.FullName);
        b.HasIndex(x => x.Email).IsUnique();
        b.HasIndex(x => x.Username).IsUnique();
    }
}

internal sealed class MedicalInfoConfiguration : IEntityTypeConfiguration<MedicalInfo>
{
    public void Configure(EntityTypeBuilder<MedicalInfo> b)
    {
        b.ToTable("MedicalInfos");
        b.HasKey(x => x.Id);
        b.Property(x => x.OngoingMedications).HasMaxLength(255);
        b.Property(x => x.MedicalConditions).HasMaxLength(255);
        b.Property(x => x.Allergies).HasMaxLength(255);
        b.Property(x => x.WeightKg).HasPrecision(6, 2);
        b.Property(x => x.HeightCm).HasPrecision(6, 2);
        b.Property(x => x.BloodGroup).HasMaxLength(10);
        b.Property(x => x.CreatedAt).HasDefaultValueSql("SYSUTCDATETIME()");
        b.HasIndex(x => x.CustomerId).IsUnique();
        b.HasOne(x => x.Customer).WithOne(c => c.MedicalInfo).HasForeignKey<MedicalInfo>(x => x.CustomerId).OnDelete(DeleteBehavior.Cascade);
    }
}

internal sealed class PharmacyConfiguration : IEntityTypeConfiguration<Pharmacy>
{
    public void Configure(EntityTypeBuilder<Pharmacy> b)
    {
        b.ToTable("Pharmacies");
        b.HasKey(x => x.Id);
        b.Property(x => x.Code).HasMaxLength(20).IsRequired();
        b.Property(x => x.Username).HasMaxLength(80).IsRequired();
        b.Property(x => x.Name).HasMaxLength(120).IsRequired();
        b.Property(x => x.Email).HasMaxLength(120).IsRequired();
        b.Property(x => x.PasswordHash).HasMaxLength(256);
        b.Property(x => x.LegacyPassword).HasMaxLength(255);
        b.Property(x => x.Address).HasMaxLength(255);
        b.Property(x => x.City).HasMaxLength(100);
        b.Property(x => x.ZipCode).HasMaxLength(20);
        b.Property(x => x.Phone).HasMaxLength(25);
        b.Property(x => x.Latitude).HasPrecision(10, 8);
        b.Property(x => x.Longitude).HasPrecision(11, 8);
        b.Property(x => x.MapsUrl).HasMaxLength(500);
        b.Property(x => x.CreatedAt).HasDefaultValueSql("SYSUTCDATETIME()");
        b.Ignore(x => x.HasCoordinates);
        b.Ignore(x => x.DirectionsUrl);
        b.HasIndex(x => x.Code).IsUnique();
        b.HasIndex(x => x.Email).IsUnique();
        b.HasIndex(x => x.Username).IsUnique();
        b.HasIndex(x => x.City);
    }
}
