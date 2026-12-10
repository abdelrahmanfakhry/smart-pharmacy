namespace SmartPharmacy.Core.Models;

public sealed record CategoryDto(int Id, string Name, string Slug, string ImagePath, string Description, int SortOrder, bool IsActive, int ProductCount);

public sealed record CategoryInput(string Name, string? Slug, string? ImagePath, string? Description, int SortOrder, bool IsActive);

/// <summary>Product card as shown in listings.</summary>
public sealed record ProductCardDto(
    int Id,
    string Code,
    string Name,
    string Company,
    string PackSize,
    string Form,
    decimal Price,
    int StockQuantity,
    string? CategorySlug,
    string CategoryName,
    string ImagePath,
    int PharmacyId,
    string PharmacyCode,
    string PharmacyName,
    string? PharmacyCity,
    DateOnly? ExpiryDate)
{
    public bool InStock => StockQuantity > 0;
}

public sealed record ProductDetailDto(
    ProductCardDto Card,
    string? ActiveIngredients,
    string? Description,
    DateOnly? ManufactureDate,
    string? PharmacyEmail,
    string? PharmacyAddress,
    string? PharmacyZip,
    string? PharmacyPhone,
    string? PharmacyDirectionsUrl);

public sealed record PharmacyCardDto(
    int Id,
    string Code,
    string Name,
    string Email,
    string? Address,
    string? City,
    string? ZipCode,
    string? Phone,
    decimal? Latitude,
    decimal? Longitude,
    string? DirectionsUrl,
    int ProductCount);

public sealed record PharmacyStoreDto(
    PharmacyCardDto Pharmacy,
    IReadOnlyList<ProductCardDto> Products,
    IReadOnlyList<ProductCardDto> Latest,
    IReadOnlyList<CategoryDto> Categories);

public sealed record ArticleDto(int Id, string Title, string Content, DateTime CreatedAt);

public sealed record PredictorState(
    IReadOnlyList<string> MainSymptoms,
    IReadOnlyList<SymptomOption> Symptoms,
    IReadOnlyList<DiseasePrediction> Predictions);

public sealed record SymptomOption(int Id, string Name);

public sealed record DiseasePrediction(int DiseaseId, string Disease, int MatchedCount, int TotalSymptoms)
{
    public int MatchPercent => TotalSymptoms == 0 ? 0 : (int)Math.Round(100.0 * MatchedCount / TotalSymptoms);
}
