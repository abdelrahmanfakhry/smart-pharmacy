using System.ComponentModel.DataAnnotations;
using SmartPharmacy.Core.Models;

namespace SmartPharmacy.Web.ViewModels;

public sealed class CustomerProfileViewModel
{
    public string Email { get; set; } = string.Empty;
    public DateTime MemberSince { get; set; }
    public int OrderCount { get; set; }
    public decimal TotalSpent { get; set; }

    [Required, StringLength(80), Display(Name = "First name")] public string FirstName { get; set; } = string.Empty;
    [Required, StringLength(80), Display(Name = "Last name")] public string LastName { get; set; } = string.Empty;
    [Required, StringLength(80)] public string Username { get; set; } = string.Empty;
    [Phone, StringLength(25)] public string? Phone { get; set; }
    [StringLength(255)] public string? Address { get; set; }
    [StringLength(100)] public string? City { get; set; }
    [StringLength(100)] public string? Country { get; set; }
    [StringLength(20), Display(Name = "ZIP code")] public string? ZipCode { get; set; }

    [StringLength(255), Display(Name = "Ongoing medications")] public string? OngoingMedications { get; set; }
    [StringLength(255), Display(Name = "Medical conditions")] public string? MedicalConditions { get; set; }
    [StringLength(255)] public string? Allergies { get; set; }
    [Range(0, 130)] public int? Age { get; set; }
    [Range(0, 1000), Display(Name = "Weight (kg)")] public decimal? WeightKg { get; set; }
    [Range(0, 300), Display(Name = "Height (cm)")] public decimal? HeightCm { get; set; }
    [StringLength(10), Display(Name = "Blood group")] public string? BloodGroup { get; set; }

    public ChangePasswordViewModel Password { get; set; } = new();

    public static readonly string[] BloodGroups = ["A+", "A-", "B+", "B-", "AB+", "AB-", "O+", "O-"];

    public static CustomerProfileViewModel From(CustomerProfileDto dto) => new()
    {
        Email = dto.Customer.Email,
        MemberSince = dto.Customer.CreatedAt,
        OrderCount = dto.Customer.OrderCount,
        TotalSpent = dto.Customer.TotalSpent,
        FirstName = dto.Profile.FirstName,
        LastName = dto.Profile.LastName,
        Username = dto.Profile.Username,
        Phone = dto.Profile.Phone,
        Address = dto.Profile.Address,
        City = dto.Profile.City,
        Country = dto.Profile.Country,
        ZipCode = dto.Profile.ZipCode,
        OngoingMedications = dto.Profile.OngoingMedications,
        MedicalConditions = dto.Profile.MedicalConditions,
        Allergies = dto.Profile.Allergies,
        Age = dto.Profile.Age,
        WeightKg = dto.Profile.WeightKg,
        HeightCm = dto.Profile.HeightCm,
        BloodGroup = dto.Profile.BloodGroup
    };

    public CustomerProfileInput ToInput() => new()
    {
        FirstName = FirstName ?? string.Empty,
        LastName = LastName ?? string.Empty,
        Username = Username ?? string.Empty,
        Phone = Phone,
        Address = Address,
        City = City,
        Country = Country,
        ZipCode = ZipCode,
        OngoingMedications = OngoingMedications,
        MedicalConditions = MedicalConditions,
        Allergies = Allergies,
        Age = Age,
        WeightKg = WeightKg,
        HeightCm = HeightCm,
        BloodGroup = BloodGroup
    };
}

/// <summary>Pharmacy profile (pharmacy panel) and pharmacy record (admin).</summary>
public sealed class PharmacyFormViewModel
{
    public int? Id { get; set; }
    public string? Code { get; set; }
    public bool NeedsPasswordReset { get; set; }

    [Required, StringLength(120), Display(Name = "Pharmacy name")] public string Name { get; set; } = string.Empty;
    [Required, StringLength(80)] public string Username { get; set; } = string.Empty;
    [EmailAddress, StringLength(120)] public string? Email { get; set; }
    [StringLength(255)] public string? Address { get; set; }
    [Required, StringLength(100)] public string City { get; set; } = string.Empty;
    [StringLength(20), Display(Name = "ZIP code")] public string? ZipCode { get; set; }
    [Phone, StringLength(25)] public string? Phone { get; set; }
    [Range(-90, 90)] public decimal? Latitude { get; set; }
    [Range(-180, 180)] public decimal? Longitude { get; set; }
    [Url, StringLength(500), Display(Name = "Google Maps URL")] public string? MapsUrl { get; set; }
    [Display(Name = "Administrator access")] public bool IsAdmin { get; set; }

    [StringLength(200, MinimumLength = 6, ErrorMessage = "Password must be at least 6 characters."), DataType(DataType.Password)]
    public string? Password { get; set; }

    public ChangePasswordViewModel ChangePassword { get; set; } = new();

    public static PharmacyFormViewModel From(PharmacyDto p) => new()
    {
        Id = p.Id,
        Code = p.Code,
        NeedsPasswordReset = p.NeedsPasswordReset,
        Name = p.Name,
        Username = p.Username,
        Email = p.Email,
        Address = p.Address,
        City = p.City ?? string.Empty,
        ZipCode = p.ZipCode,
        Phone = p.Phone,
        Latitude = p.Latitude,
        Longitude = p.Longitude,
        MapsUrl = p.MapsUrl,
        IsAdmin = p.IsAdmin
    };

    public PharmacyInput ToInput() => new()
    {
        Name = Name ?? string.Empty,
        Username = Username ?? string.Empty,
        Email = Email ?? string.Empty,
        Address = Address,
        City = City,
        ZipCode = ZipCode,
        Phone = Phone,
        Latitude = Latitude,
        Longitude = Longitude,
        MapsUrl = MapsUrl,
        IsAdmin = IsAdmin,
        Password = Password
    };
}

public sealed class CustomerAdminViewModel
{
    public int Id { get; set; }
    public DateTime CreatedAt { get; set; }
    public int OrderCount { get; set; }
    public decimal TotalSpent { get; set; }

    [Required, EmailAddress, StringLength(120)] public string Email { get; set; } = string.Empty;
    [Required, StringLength(80)] public string Username { get; set; } = string.Empty;
    [Required, StringLength(80), Display(Name = "First name")] public string FirstName { get; set; } = string.Empty;
    [StringLength(80), Display(Name = "Last name")] public string? LastName { get; set; }
    [Phone, StringLength(25)] public string? Phone { get; set; }
    [StringLength(255)] public string? Address { get; set; }
    [StringLength(100)] public string? City { get; set; }
    [StringLength(100)] public string? Country { get; set; }
    [StringLength(20), Display(Name = "ZIP code")] public string? ZipCode { get; set; }

    public static CustomerAdminViewModel From(CustomerDto c) => new()
    {
        Id = c.Id, CreatedAt = c.CreatedAt, OrderCount = c.OrderCount, TotalSpent = c.TotalSpent,
        Email = c.Email, Username = c.Username, FirstName = c.FirstName, LastName = c.LastName, Phone = c.Phone,
        Address = c.Address, City = c.City, Country = c.Country, ZipCode = c.ZipCode
    };

    public CustomerAdminInput ToInput() => new()
    {
        Email = Email ?? string.Empty, Username = Username ?? string.Empty, FirstName = FirstName ?? string.Empty,
        LastName = LastName ?? string.Empty, Phone = Phone, Address = Address, City = City, Country = Country, ZipCode = ZipCode
    };
}
