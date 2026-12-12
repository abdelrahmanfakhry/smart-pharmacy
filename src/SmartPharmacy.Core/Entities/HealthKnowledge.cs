namespace SmartPharmacy.Core.Entities;

/// <summary>Symptom used by the disease predictor (legacy table: symptoms).</summary>
public class Symptom
{
    public int Id { get; set; }
    public string Name { get; set; } = string.Empty;
    public ICollection<SymptomDiseaseLink> Links { get; set; } = new List<SymptomDiseaseLink>();
}

/// <summary>Disease used by the disease predictor (legacy table: diseases).</summary>
public class Disease
{
    public int Id { get; set; }
    public string Name { get; set; } = string.Empty;
    public ICollection<SymptomDiseaseLink> Links { get; set; } = new List<SymptomDiseaseLink>();
}

/// <summary>Symptom ↔ disease relation grouped by a main symptom (legacy table: symp_dis_relation).</summary>
public class SymptomDiseaseLink
{
    public int Id { get; set; }
    public int SymptomId { get; set; }
    public int DiseaseId { get; set; }
    public string MainSymptom { get; set; } = string.Empty;

    public Symptom Symptom { get; set; } = null!;
    public Disease Disease { get; set; } = null!;
}

/// <summary>
/// Health article (legacy table: editorial). Only the archived PHP pages used it; the data is
/// preserved and published on the customer home page.
/// </summary>
public class Article
{
    public int Id { get; set; }
    public string Title { get; set; } = string.Empty;
    public string Content { get; set; } = string.Empty;
    public DateTime CreatedAt { get; set; } = DateTime.UtcNow;
}
