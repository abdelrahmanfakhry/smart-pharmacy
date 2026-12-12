namespace SmartPharmacy.Core.Entities;

/// <summary>Registered storefront customer (legacy table: customer, keyed by c_email).</summary>
public class Customer : IHasPassword
{
    public int Id { get; set; }
    public string Email { get; set; } = string.Empty;
    public string Username { get; set; } = string.Empty;
    public string FirstName { get; set; } = string.Empty;
    public string LastName { get; set; } = string.Empty;

    /// <summary>ASP.NET Core Identity v3 (PBKDF2) password hash.</summary>
    public string? PasswordHash { get; set; }

    /// <summary>
    /// Password carried over from the PHP system (plain text or bcrypt) until the user's
    /// first successful sign-in, when it is re-hashed into <see cref="PasswordHash"/> and cleared.
    /// </summary>
    public string? LegacyPassword { get; set; }

    public string? Address { get; set; }
    public string? Phone { get; set; }
    public string? City { get; set; }
    public string? Country { get; set; }
    public string? ZipCode { get; set; }
    public DateTime CreatedAt { get; set; } = DateTime.UtcNow;

    public string FullName => $"{FirstName} {LastName}".Trim();

    public MedicalInfo? MedicalInfo { get; set; }
    public ICollection<Order> Orders { get; set; } = new List<Order>();
}
