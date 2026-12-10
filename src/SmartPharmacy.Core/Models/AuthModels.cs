using SmartPharmacy.Core.Enums;

namespace SmartPharmacy.Core.Models;

/// <summary>Identity of a signed-in user, turned into claims by the web layer.</summary>
public sealed record AuthenticatedUser(int Id, string Email, string DisplayName, UserRole Role, string? PharmacyCode = null);

public sealed class CustomerRegistration
{
    public string FirstName { get; set; } = string.Empty;
    public string LastName { get; set; } = string.Empty;
    public string Username { get; set; } = string.Empty;
    public string Email { get; set; } = string.Empty;
    public string Password { get; set; } = string.Empty;
    public string? Phone { get; set; }
    public string? City { get; set; }
    public string? Country { get; set; }
    public string? ZipCode { get; set; }
    public string? Address { get; set; }
}
