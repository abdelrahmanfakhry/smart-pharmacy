namespace SmartPharmacy.Core.Entities;

/// <summary>Optional health profile attached to a customer (legacy table: medical_info).</summary>
public class MedicalInfo
{
    public int Id { get; set; }
    public int CustomerId { get; set; }
    public string? OngoingMedications { get; set; }
    public string? MedicalConditions { get; set; }
    public string? Allergies { get; set; }
    public int? Age { get; set; }
    public decimal? WeightKg { get; set; }
    public decimal? HeightCm { get; set; }
    public string? BloodGroup { get; set; }
    public DateTime CreatedAt { get; set; } = DateTime.UtcNow;

    public Customer Customer { get; set; } = null!;
}
