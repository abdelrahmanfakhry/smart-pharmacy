namespace SmartPharmacy.Core.Entities;

/// <summary>An account that signs in with a password.</summary>
public interface IHasPassword
{
    string? PasswordHash { get; set; }
    string? LegacyPassword { get; set; }
}
