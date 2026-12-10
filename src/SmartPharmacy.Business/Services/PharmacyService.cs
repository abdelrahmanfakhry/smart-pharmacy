using SmartPharmacy.Business.Interfaces;
using SmartPharmacy.Business.Mapping;
using SmartPharmacy.Business.Validation;
using SmartPharmacy.Core.Common;
using SmartPharmacy.Core.Entities;
using SmartPharmacy.Core.Interfaces;
using SmartPharmacy.Core.Models;

namespace SmartPharmacy.Business.Services;

public sealed class PharmacyService : IPharmacyService
{
    private readonly IUnitOfWork _uow;
    private readonly IQueryExecutor _q;
    private readonly IPasswordService _passwords;

    public PharmacyService(IUnitOfWork uow, IQueryExecutor q, IPasswordService passwords)
    {
        _uow = uow;
        _q = q;
        _passwords = passwords;
    }

    public Task<PharmacyDto?> GetAsync(int id, CancellationToken ct = default) =>
        _q.FirstOrDefaultAsync(_uow.Pharmacies.Query().Where(p => p.Id == id).Select(Projections.Pharmacy), ct);

    public async Task<PagedResult<PharmacyDto>> ListAsync(ListQuery query, CancellationToken ct = default)
    {
        var q = _uow.Pharmacies.Query();
        var s = Guard.Clean(query.Search);
        if (s is not null)
            q = q.Where(p => p.Code.Contains(s) || p.Username.Contains(s) || p.Name.Contains(s) || p.Email.Contains(s) || (p.City != null && p.City.Contains(s)));

        q = (query.Sort, query.Descending) switch
        {
            ("name", false) => q.OrderBy(p => p.Name),
            ("name", true) => q.OrderByDescending(p => p.Name),
            ("city", false) => q.OrderBy(p => p.City).ThenBy(p => p.Name),
            ("city", true) => q.OrderByDescending(p => p.City).ThenBy(p => p.Name),
            ("code", false) => q.OrderBy(p => p.Id),
            ("code", true) => q.OrderByDescending(p => p.Id),
            _ => q.OrderByDescending(p => p.CreatedAt).ThenByDescending(p => p.Id)
        };

        var total = await _q.CountAsync(q, ct);
        var items = await _q.ToListAsync(q.Skip((query.SafePage - 1) * query.SafePageSize).Take(query.SafePageSize).Select(Projections.Pharmacy), ct);
        return new PagedResult<PharmacyDto>(items, total, query.SafePage, query.SafePageSize);
    }

    public async Task<Result> UpdateOwnProfileAsync(int id, PharmacyInput input, CancellationToken ct = default)
    {
        var pharmacy = await _uow.Pharmacies.FindAsync(id, ct);
        if (pharmacy is null) return Result.Failure("Pharmacy account not found.");

        // Same rule as pharmacy_pages/profile.php: name, username and city are required; email is not editable here.
        var errors = Validate(input, withEmail: false);
        if (errors.Count > 0) return Result.Failure(errors);
        if (await _q.AnyAsync(_uow.Pharmacies.Query().Where(p => p.Username == input.Username.Trim() && p.Id != id), ct))
            return Result.Failure("That username is already in use.");

        ApplyProfile(pharmacy, input);
        return await SaveAsync(ct);
    }

    public async Task<Result<string>> CreateAsync(PharmacyInput input, CancellationToken ct = default)
    {
        var errors = Validate(input, withEmail: true);
        if (string.IsNullOrEmpty(input.Password)) errors.Insert(0, "A password is required for a new pharmacy.");
        else if (input.Password.Length < BusinessRules.MinPasswordLength)
            errors.Add($"Password must be at least {BusinessRules.MinPasswordLength} characters.");
        if (errors.Count > 0) return Result<string>.Failure(errors.ToArray());

        var email = input.Email.Trim();
        var username = input.Username.Trim();
        if (await _q.AnyAsync(_uow.Pharmacies.Query().Where(p => p.Email == email), ct))
            return Result<string>.Failure("Pharmacy email already exists.");
        if (await _q.AnyAsync(_uow.Pharmacies.Query().Where(p => p.Username == username), ct))
            return Result<string>.Failure("Pharmacy username already exists.");

        var pharmacy = new Pharmacy
        {
            Code = await NextCodeAsync(ct),
            Email = email,
            IsAdmin = input.IsAdmin,
            PasswordHash = _passwords.Hash(input.Password!)
        };
        ApplyProfile(pharmacy, input);
        _uow.Pharmacies.Add(pharmacy);

        var saved = await SaveAsync(ct);
        return saved.Succeeded ? Result<string>.Success(pharmacy.Code) : Result<string>.Failure(saved.Errors.ToArray());
    }

    public async Task<Result> UpdateAsync(int id, PharmacyInput input, int actingAdminId, CancellationToken ct = default)
    {
        var pharmacy = await _uow.Pharmacies.FindAsync(id, ct);
        if (pharmacy is null) return Result.Failure("Pharmacy record was not found.");

        var errors = Validate(input, withEmail: true);
        if (!string.IsNullOrEmpty(input.Password) && input.Password.Length < BusinessRules.MinPasswordLength)
            errors.Add($"Password must be at least {BusinessRules.MinPasswordLength} characters.");
        if (errors.Count > 0) return Result.Failure(errors);

        var email = input.Email.Trim();
        var username = input.Username.Trim();
        if (await _q.AnyAsync(_uow.Pharmacies.Query().Where(p => p.Email == email && p.Id != id), ct))
            return Result.Failure("Pharmacy email already exists.");
        if (await _q.AnyAsync(_uow.Pharmacies.Query().Where(p => p.Username == username && p.Id != id), ct))
            return Result.Failure("Pharmacy username already exists.");

        if (pharmacy.IsAdmin && !input.IsAdmin)
        {
            var guard = await CheckCanRemoveAdminAsync(id, actingAdminId, ct);
            if (!guard.Succeeded) return guard;
        }

        pharmacy.Email = email;
        pharmacy.IsAdmin = input.IsAdmin;
        ApplyProfile(pharmacy, input);
        if (!string.IsNullOrEmpty(input.Password))
        {
            pharmacy.PasswordHash = _passwords.Hash(input.Password);
            pharmacy.LegacyPassword = null;
        }
        return await SaveAsync(ct);
    }

    public async Task<Result> SetAdminAsync(int id, bool isAdmin, int actingAdminId, CancellationToken ct = default)
    {
        var pharmacy = await _uow.Pharmacies.FindAsync(id, ct);
        if (pharmacy is null) return Result.Failure("Pharmacy record was not found.");
        if (pharmacy.IsAdmin == isAdmin) return Result.Success();

        if (!isAdmin)
        {
            var guard = await CheckCanRemoveAdminAsync(id, actingAdminId, ct);
            if (!guard.Succeeded) return guard;
        }

        pharmacy.IsAdmin = isAdmin;
        await _uow.SaveChangesAsync(ct);
        return Result.Success();
    }

    public async Task<Result> DeleteAsync(int id, int actingAdminId, CancellationToken ct = default)
    {
        if (id == actingAdminId) return Result.Failure("You cannot delete the account you are signed in with.");

        var pharmacy = await _uow.Pharmacies.FindAsync(id, ct);
        if (pharmacy is null) return Result.Failure("Pharmacy record was not found.");

        var products = await _q.CountAsync(_uow.Products.Query().Where(p => p.PharmacyId == id), ct);
        var lines = await _q.CountAsync(_uow.OrderItems.Query().Where(i => i.PharmacyId == id), ct);
        if (products > 0 || lines > 0)
            return Result.Failure($"Could not delete pharmacy: it is still linked to {products} product(s) and {lines} order line(s).");

        _uow.Pharmacies.Remove(pharmacy);
        await _uow.SaveChangesAsync(ct);
        return Result.Success();
    }

    // ------------------------------------------------------------------ helpers

    private async Task<Result> CheckCanRemoveAdminAsync(int id, int actingAdminId, CancellationToken ct)
    {
        if (id == actingAdminId) return Result.Failure("You cannot remove admin access from your own account.");
        var admins = await _q.CountAsync(_uow.Pharmacies.Query().Where(p => p.IsAdmin), ct);
        return admins <= 1 ? Result.Failure("At least one admin account must remain.") : Result.Success();
    }

    private static List<string> Validate(PharmacyInput input, bool withEmail)
    {
        var errors = new List<string>();
        if (string.IsNullOrWhiteSpace(input.Name) || string.IsNullOrWhiteSpace(input.Username) || string.IsNullOrWhiteSpace(input.City)
            || (withEmail && string.IsNullOrWhiteSpace(input.Email)))
            errors.Add(withEmail ? "Please fill all required pharmacy fields." : "Pharmacy name, username, and city are required.");
        if (withEmail && !string.IsNullOrWhiteSpace(input.Email) && !Guard.IsEmail(input.Email))
            errors.Add("Please enter a valid pharmacy email.");
        if (!Guard.IsValidLatitude(input.Latitude)) errors.Add("Latitude must be between -90 and 90.");
        if (!Guard.IsValidLongitude(input.Longitude)) errors.Add("Longitude must be between -180 and 180.");
        if (!Guard.IsSafeUrl(Guard.Clean(input.MapsUrl))) errors.Add("Maps URL must start with http:// or https://.");
        Guard.MaxLength(errors, input.Name?.Trim(), 120, "Name");
        Guard.MaxLength(errors, input.Username?.Trim(), 80, "Username");
        Guard.MaxLength(errors, input.Address?.Trim(), 255, "Address");
        Guard.MaxLength(errors, input.City?.Trim(), 100, "City");
        Guard.MaxLength(errors, input.ZipCode?.Trim(), 20, "ZIP code");
        Guard.MaxLength(errors, input.Phone?.Trim(), 25, "Phone");
        Guard.MaxLength(errors, input.MapsUrl?.Trim(), 500, "Maps URL");
        return errors;
    }

    private static void ApplyProfile(Pharmacy p, PharmacyInput i)
    {
        p.Name = i.Name.Trim();
        p.Username = i.Username.Trim();
        p.Address = Guard.Clean(i.Address);
        p.City = Guard.Clean(i.City);
        p.ZipCode = Guard.Clean(i.ZipCode);
        p.Phone = Guard.Clean(i.Phone);
        p.Latitude = i.Latitude is null ? null : decimal.Round(i.Latitude.Value, 8);
        p.Longitude = i.Longitude is null ? null : decimal.Round(i.Longitude.Value, 8);
        p.MapsUrl = Guard.Clean(i.MapsUrl);
        // Same as PHP: build a maps link from the coordinates when none was given.
        if (p.MapsUrl is null && p.Latitude is not null && p.Longitude is not null)
            p.MapsUrl = FormattableString.Invariant($"https://www.google.com/maps?q={p.Latitude},{p.Longitude}");
    }

    private async Task<Result> SaveAsync(CancellationToken ct)
    {
        try
        {
            await _uow.SaveChangesAsync(ct);
            return Result.Success();
        }
        catch (Exception ex) when (_uow.IsUniqueConstraintViolation(ex))
        {
            return Result.Failure("Pharmacy email or username already exists.");
        }
    }

    /// <summary>PHP generate_next_pharmacy_id: "p" + highest numeric id + 1 (starting after p100).</summary>
    private async Task<string> NextCodeAsync(CancellationToken ct)
    {
        var codes = await _q.ToListAsync(_uow.Pharmacies.Query().Where(p => p.Code.StartsWith("p")).Select(p => p.Code), ct);
        var max = codes.Select(c => int.TryParse(c.AsSpan(1), out var n) ? n : 0).DefaultIfEmpty(0).Max();
        return "p" + (Math.Max(max, 100) + 1);
    }
}
