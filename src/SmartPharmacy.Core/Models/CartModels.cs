namespace SmartPharmacy.Core.Models;

public sealed record CartLineDto(
    int ProductId,
    string Name,
    string Company,
    string? CategoryName,
    string ImagePath,
    string PharmacyName,
    decimal UnitPrice,
    int Quantity,
    int Available)
{
    public decimal LineTotal => UnitPrice * Quantity;
    public bool ExceedsStock => Quantity > Available;
}

public sealed record CartDto(IReadOnlyList<CartLineDto> Lines)
{
    public decimal GrandTotal => Lines.Sum(l => l.LineTotal);
    public int TotalUnits => Lines.Sum(l => l.Quantity);
    public bool IsEmpty => Lines.Count == 0;
    public bool HasStockProblems => Lines.Any(l => l.ExceedsStock);
}
