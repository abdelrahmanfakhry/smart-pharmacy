using Microsoft.EntityFrameworkCore;
using Microsoft.Extensions.Logging;
using Microsoft.Extensions.Options;
using SmartPharmacy.Core.Entities;
using SmartPharmacy.Core.Interfaces;

namespace SmartPharmacy.Data.Seeding;

/// <summary>Applies migrations and seeds required data at start-up.</summary>
public sealed class DatabaseInitializer
{
    private readonly ApplicationDbContext _db;
    private readonly IPasswordService _passwords;
    private readonly SeedOptions _options;
    private readonly ILogger<DatabaseInitializer> _logger;

    public DatabaseInitializer(ApplicationDbContext db, IPasswordService passwords, IOptions<SeedOptions> options, ILogger<DatabaseInitializer> logger)
    {
        _db = db;
        _passwords = passwords;
        _options = options.Value;
        _logger = logger;
    }

    public async Task InitializeAsync(CancellationToken ct = default)
    {
        if (_options.ApplyMigrationsOnStartup)
        {
            _logger.LogInformation("Applying database migrations...");
            await _db.Database.MigrateAsync(ct);
        }

        if (_options.SeedLegacySampleData && !await _db.Pharmacies.AnyAsync(ct) && !await _db.Customers.AnyAsync(ct))
        {
            _logger.LogInformation("Empty database: loading the legacy sample data.");
            await LegacySampleData.SeedAsync(_db, _passwords, ct);
        }

        if (!await _db.Categories.AnyAsync(ct))
        {
            _db.Categories.AddRange(LegacySampleData.Categories());
            await _db.SaveChangesAsync(ct);
        }

        await EnsureAdminAsync(ct);
    }

    private async Task EnsureAdminAsync(CancellationToken ct)
    {
        if (await _db.Pharmacies.AnyAsync(p => p.IsAdmin, ct)) return;

        if (string.IsNullOrWhiteSpace(_options.AdminEmail) || string.IsNullOrWhiteSpace(_options.AdminPassword))
        {
            _logger.LogWarning("No admin account exists. Set Database:AdminEmail and Database:AdminPassword to create one.");
            return;
        }

        if (_options.AdminPassword.Length < 8)
        {
            _logger.LogWarning("Database:AdminPassword must be at least 8 characters; admin account not created.");
            return;
        }

        var email = _options.AdminEmail.Trim();
        var existing = await _db.Pharmacies.FirstOrDefaultAsync(p => p.Email == email, ct);
        if (existing is not null)
        {
            existing.IsAdmin = true;
        }
        else
        {
            var codes = await _db.Pharmacies.Select(p => p.Code).ToListAsync(ct);
            var next = codes.Select(c => int.TryParse(c.AsSpan(1), out var n) ? n : 0).DefaultIfEmpty(100).Max() + 1;
            _db.Pharmacies.Add(new Pharmacy
            {
                Code = "p" + next,
                Username = "admin_" + next,
                Name = "Smart Pharmacy Admin",
                Email = email,
                IsAdmin = true,
                City = "Cairo",
                PasswordHash = _passwords.Hash(_options.AdminPassword)
            });
        }
        await _db.SaveChangesAsync(ct);
        _logger.LogInformation("Admin account {Email} is ready.", email);
    }
}
