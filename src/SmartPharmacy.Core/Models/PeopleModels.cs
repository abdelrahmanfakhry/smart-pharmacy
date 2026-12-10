namespace SmartPharmacy.Core.Models;

public sealed class CustomerProfileInput
{
    public string FirstName { get; set; } = string.Empty;
    public string LastName { get; set; } = string.Empty;
    public string Username { get; set; } = string.Empty;
    public string? Phone { get; set; }
    public string? Address { get; set; }
    public string? City { get; set; }
    public string? Country { get; set; }
    public string? ZipCode { get; set; }
    public string? OngoingMedications { get; set; }
    public string? MedicalConditions { get; set; }
    public string? Allergies { get; set; }
    public int? Age { get; set; }
    public decimal? WeightKg { get; set; }
    public decimal? HeightCm { get; set; }
    public string? BloodGroup { get; set; }
}

/// <summary>Admin edit of a customer (email can be changed, as in the PHP admin page).</summary>
public sealed class CustomerAdminInput
{
    public string Email { get; set; } = string.Empty;
    public string Username { get; set; } = string.Empty;
    public string FirstName { get; set; } = string.Empty;
    public string LastName { get; set; } = string.Empty;
    public string? Phone { get; set; }
    public string? Address { get; set; }
    public string? City { get; set; }
    public string? Country { get; set; }
    public string? ZipCode { get; set; }
}

public sealed record CustomerDto(
    int Id,
    string Email,
    string Username,
    string FirstName,
    string LastName,
    string? Phone,
    string? Address,
    string? City,
    string? Country,
    string? ZipCode,
    DateTime CreatedAt,
    int OrderCount,
    decimal TotalSpent);

public sealed record CustomerProfileDto(CustomerDto Customer, CustomerProfileInput Profile);

public sealed class PharmacyInput
{
    public string Username { get; set; } = string.Empty;
    public string Name { get; set; } = string.Empty;
    public string Email { get; set; } = string.Empty;
    public string? Address { get; set; }
    public string? City { get; set; }
    public string? ZipCode { get; set; }
    public string? Phone { get; set; }
    public decimal? Latitude { get; set; }
    public decimal? Longitude { get; set; }
    public string? MapsUrl { get; set; }
    public bool IsAdmin { get; set; }

    /// <summary>Required when creating; optional on edit (resets the password when set).</summary>
    public string? Password { get; set; }
}

public sealed record PharmacyDto(
    int Id,
    string Code,
    string Username,
    string Name,
    string Email,
    string? Address,
    string? City,
    string? ZipCode,
    string? Phone,
    decimal? Latitude,
    decimal? Longitude,
    string? MapsUrl,
    bool IsAdmin,
    DateTime CreatedAt,
    int ProductCount,
    bool NeedsPasswordReset);
