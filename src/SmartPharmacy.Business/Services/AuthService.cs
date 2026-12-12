using SmartPharmacy.Business.Interfaces;
using SmartPharmacy.Business.Validation;
using SmartPharmacy.Core.Common;
using SmartPharmacy.Core.Entities;
using SmartPharmacy.Core.Enums;
using SmartPharmacy.Core.Interfaces;
using SmartPharmacy.Core.Models;

namespace SmartPharmacy.Business.Services;

public sealed class AuthService : IAuthService
{
    private const string InvalidCustomerLogin = "Invalid email or password.";
    private const string InvalidPharmacyLogin = "Invalid pharmacy login credentials.";

    private readonly IUnitOfWork _uow;
    private readonly IQueryExecutor _q;
    private readonly IPasswordService _passwords;

    public AuthService(IUnitOfWork uow, IQueryExecutor q, IPasswordService passwords)
    {
        _uow = uow;
        _q = q;
        _passwords = passwords;
    }

    public async Task<Result<AuthenticatedUser>> SignInCustomerAsync(string email, string password, CancellationToken ct = default)
    {
        email = Guard.Required(email);
        if (email.Length == 0 || string.IsNullOrEmpty(password))
            return Result<AuthenticatedUser>.Failure("Please enter your email and password.");

        var customer = await _q.FirstOrDefaultAsync(_uow.Customers.QueryTracked().Where(c => c.Email == email), ct);
        if (customer is null || !await VerifyAndUpgradeAsync(customer, password, ct))
            return Result<AuthenticatedUser>.Failure(InvalidCustomerLogin);

        return Result<AuthenticatedUser>.Success(ToUser(customer));
    }

    public async Task<Result<AuthenticatedUser>> SignInPharmacyAsync(string email, string password, CancellationToken ct = default)
    {
        email = Guard.Required(email);
        if (email.Length == 0 || string.IsNullOrEmpty(password))
            return Result<AuthenticatedUser>.Failure("Please enter pharmacy email and password.");

        var pharmacy = await _q.FirstOrDefaultAsync(_uow.Pharmacies.QueryTracked().Where(p => p.Email == email), ct);
        if (pharmacy is null || !await VerifyAndUpgradeAsync(pharmacy, password, ct))
            return Result<AuthenticatedUser>.Failure(InvalidPharmacyLogin);

        return Result<AuthenticatedUser>.Success(ToUser(pharmacy));
    }

    public async Task<Result<AuthenticatedUser>> RegisterCustomerAsync(CustomerRegistration input, CancellationToken ct = default)
    {
        var errors = new List<string>();
        var first = Guard.Required(input.FirstName);
        var last = Guard.Required(input.LastName);
        var username = Guard.Required(input.Username);
        var email = Guard.Required(input.Email);

        if (first.Length == 0) errors.Add("First name is required.");
        if (last.Length == 0) errors.Add("Last name is required.");
        if (username.Length == 0) errors.Add("Username is required.");
        if (!Guard.IsEmail(email)) errors.Add("A valid email address is required.");
        if (string.IsNullOrEmpty(input.Password) || input.Password.Length < BusinessRules.MinPasswordLength)
            errors.Add($"Password must be at least {BusinessRules.MinPasswordLength} characters.");
        Guard.MaxLength(errors, first, 80, "First name");
        Guard.MaxLength(errors, last, 80, "Last name");
        Guard.MaxLength(errors, username, 80, "Username");
        Guard.MaxLength(errors, input.Address, 255, "Address");
        Guard.MaxLength(errors, input.Phone, 25, "Phone");
        Guard.MaxLength(errors, input.City, 100, "City");
        Guard.MaxLength(errors, input.Country, 100, "Country");
        Guard.MaxLength(errors, input.ZipCode, 20, "ZIP code");
        if (errors.Count > 0) return Result<AuthenticatedUser>.Failure(errors.ToArray());

        if (await _q.AnyAsync(_uow.Customers.Query().Where(c => c.Email == email || c.Username == username), ct))
            return Result<AuthenticatedUser>.Failure("This email or username is already registered.");

        var customer = new Customer
        {
            Email = email,
            Username = username,
            FirstName = first,
            LastName = last,
            PasswordHash = _passwords.Hash(input.Password),
            Phone = Guard.Clean(input.Phone),
            City = Guard.Clean(input.City),
            Country = Guard.Clean(input.Country) ?? BusinessRules.DefaultCountry,
            ZipCode = Guard.Clean(input.ZipCode),
            Address = Guard.Clean(input.Address),
        };
        _uow.Customers.Add(customer);

        try
        {
            await _uow.SaveChangesAsync(ct);
        }
        catch (Exception ex) when (_uow.IsUniqueConstraintViolation(ex))
        {
            return Result<AuthenticatedUser>.Failure("This email or username is already registered.");
        }

        return Result<AuthenticatedUser>.Success(ToUser(customer));
    }

    public async Task<Result> ChangeCustomerPasswordAsync(int customerId, string currentPassword, string newPassword, CancellationToken ct = default)
    {
        var customer = await _uow.Customers.FindAsync(customerId, ct);
        if (customer is null) return Result.Failure("Account not found.");
        return await ChangePasswordAsync(customer, currentPassword, newPassword, ct);
    }

    public async Task<Result> ChangePharmacyPasswordAsync(int pharmacyId, string currentPassword, string newPassword, CancellationToken ct = default)
    {
        var pharmacy = await _uow.Pharmacies.FindAsync(pharmacyId, ct);
        if (pharmacy is null) return Result.Failure("Account not found.");
        return await ChangePasswordAsync(pharmacy, currentPassword, newPassword, ct);
    }

    public async Task<bool> IsStillValidAsync(AuthenticatedUser user, CancellationToken ct = default) => user.Role switch
    {
        UserRole.Customer => await _q.AnyAsync(_uow.Customers.Query().Where(c => c.Id == user.Id), ct),
        UserRole.Pharmacy => await _q.AnyAsync(_uow.Pharmacies.Query().Where(p => p.Id == user.Id && !p.IsAdmin), ct),
        UserRole.Admin => await _q.AnyAsync(_uow.Pharmacies.Query().Where(p => p.Id == user.Id && p.IsAdmin), ct),
        _ => false
    };

    // ---------------------------------------------------------------- helpers

    private async Task<Result> ChangePasswordAsync(IHasPassword account, string currentPassword, string newPassword, CancellationToken ct)
    {
        if (string.IsNullOrEmpty(newPassword) || newPassword.Length < BusinessRules.MinPasswordLength)
            return Result.Failure($"New password must be at least {BusinessRules.MinPasswordLength} characters.");

        if (!await VerifyAndUpgradeAsync(account, currentPassword, ct))
            return Result.Failure("Your current password is incorrect.");

        account.PasswordHash = _passwords.Hash(newPassword);
        account.LegacyPassword = null;
        await _uow.SaveChangesAsync(ct);
        return Result.Success();
    }

    /// <summary>
    /// Verifies a password. A legacy PHP password is accepted once and immediately re-hashed with
    /// PBKDF2 (ASP.NET Core Identity v3 format), after which the legacy value is erased.
    /// </summary>
    private async Task<bool> VerifyAndUpgradeAsync(IHasPassword account, string password, CancellationToken ct)
    {
        if (string.IsNullOrEmpty(password)) return false;

        if (!string.IsNullOrEmpty(account.PasswordHash))
        {
            var check = _passwords.Verify(account.PasswordHash, password);
            if (check == PasswordCheck.Failed) return false;
            if (check == PasswordCheck.SuccessRehashNeeded)
            {
                account.PasswordHash = _passwords.Hash(password);
                await _uow.SaveChangesAsync(ct);
            }
            return true;
        }

        if (!string.IsNullOrEmpty(account.LegacyPassword) && _passwords.VerifyLegacy(account.LegacyPassword, password))
        {
            account.PasswordHash = _passwords.Hash(password);
            account.LegacyPassword = null;
            await _uow.SaveChangesAsync(ct);
            return true;
        }

        return false;
    }

    private static AuthenticatedUser ToUser(Customer c) =>
        new(c.Id, c.Email, string.IsNullOrWhiteSpace(c.FirstName) ? "Customer" : c.FirstName, UserRole.Customer);

    private static AuthenticatedUser ToUser(Pharmacy p) =>
        new(p.Id, p.Email, string.IsNullOrWhiteSpace(p.Name) ? (p.IsAdmin ? "Admin" : "Pharmacy") : p.Name,
            p.IsAdmin ? UserRole.Admin : UserRole.Pharmacy, p.Code);
}
