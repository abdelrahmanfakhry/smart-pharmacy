using SmartPharmacy.Core.Enums;

namespace SmartPharmacy.Core.Models;

public sealed class ProductInput
{
    public string Name { get; set; } = string.Empty;
    public string PackSize { get; set; } = string.Empty;
    public int StockQuantity { get; set; }
    public string Form { get; set; } = string.Empty;
    public decimal Price { get; set; }
    public string Company { get; set; } = string.Empty;
    public string? ActiveIngredients { get; set; }
    public string? Description { get; set; }
    public DateOnly? ManufactureDate { get; set; }
    public DateOnly? ExpiryDate { get; set; }
    public int? CategoryId { get; set; }

    /// <summary>New image path (already stored), or null to keep the current one.</summary>
    public string? ImagePath { get; set; }
}

public sealed record ProductEditDto(
    int Id,
    string Code,
    int PharmacyId,
    string PharmacyName,
    string Name,
    string PackSize,
    int StockQuantity,
    string Form,
    decimal Price,
    string Company,
    string? ActiveIngredients,
    string? Description,
    DateOnly? ManufactureDate,
    DateOnly? ExpiryDate,
    int? CategoryId,
    string ImagePath);

public sealed record InventoryQuery(string? Search, int? CategoryId, string? StockFilter, int? PharmacyId = null, string? Sort = null, bool Descending = false, int Page = 1, int PageSize = 20);

public sealed record InventorySummary(int Products, int Units, int LowStock, int OutOfStock, int ExpiringSoon, int Expired, decimal StockValue);

public sealed record StockMovementDto(int Id, DateTime CreatedAt, int QuantityChange, int BalanceAfter, StockMovementType Type, string? Note, string? PerformedBy, string ProductName, string ProductCode);

public sealed record StockAlertDto(int ProductId, string Code, string Name, int StockQuantity, DateOnly? ExpiryDate, string PharmacyName);
