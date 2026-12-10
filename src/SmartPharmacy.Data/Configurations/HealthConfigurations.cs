using Microsoft.EntityFrameworkCore;
using Microsoft.EntityFrameworkCore.Metadata.Builders;
using SmartPharmacy.Core.Entities;

namespace SmartPharmacy.Data.Configurations;

internal sealed class SymptomConfiguration : IEntityTypeConfiguration<Symptom>
{
    public void Configure(EntityTypeBuilder<Symptom> b)
    {
        b.ToTable("Symptoms");
        b.HasKey(x => x.Id);
        b.Property(x => x.Name).HasMaxLength(150).IsRequired();
    }
}

internal sealed class DiseaseConfiguration : IEntityTypeConfiguration<Disease>
{
    public void Configure(EntityTypeBuilder<Disease> b)
    {
        b.ToTable("Diseases");
        b.HasKey(x => x.Id);
        b.Property(x => x.Name).HasMaxLength(150).IsRequired();
    }
}

internal sealed class SymptomDiseaseLinkConfiguration : IEntityTypeConfiguration<SymptomDiseaseLink>
{
    public void Configure(EntityTypeBuilder<SymptomDiseaseLink> b)
    {
        b.ToTable("SymptomDiseaseLinks");
        b.HasKey(x => x.Id);
        b.Property(x => x.MainSymptom).HasMaxLength(100).IsRequired();
        b.HasIndex(x => x.MainSymptom);
        b.HasOne(x => x.Symptom).WithMany(s => s.Links).HasForeignKey(x => x.SymptomId).OnDelete(DeleteBehavior.Cascade);
        b.HasOne(x => x.Disease).WithMany(d => d.Links).HasForeignKey(x => x.DiseaseId).OnDelete(DeleteBehavior.Cascade);
    }
}

internal sealed class ArticleConfiguration : IEntityTypeConfiguration<Article>
{
    public void Configure(EntityTypeBuilder<Article> b)
    {
        b.ToTable("Articles");
        b.HasKey(x => x.Id);
        b.Property(x => x.Title).HasMaxLength(255).IsRequired();
        b.Property(x => x.Content).HasColumnType("nvarchar(max)").IsRequired();
        b.Property(x => x.CreatedAt).HasDefaultValueSql("SYSUTCDATETIME()");
    }
}
