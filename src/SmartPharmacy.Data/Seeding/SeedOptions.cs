namespace SmartPharmacy.Data.Seeding;

/// <summary>Bound from the "Database" configuration section.</summary>
public sealed class SeedOptions
{
    /// <summary>Apply pending EF Core migrations at start-up.</summary>
    public bool ApplyMigrationsOnStartup { get; set; } = true;

    /// <summary>When the database is empty, load the sample data that shipped with the PHP project (software_engg.sql).</summary>
    public bool SeedLegacySampleData { get; set; }

    /// <summary>When no admin account exists, create one with these credentials.</summary>
    public string? AdminEmail { get; set; }
    public string? AdminPassword { get; set; }
}
