using SmartPharmacy.Core.Enums;

namespace SmartPharmacy.Core.Entities;

/// <summary>Audit trail of every stock change (new in the .NET version).</summary>
public class StockMovement
{
    public int Id { get; set; }
    public int ProductId { get; set; }
    public int QuantityChange { get; set; }
    public int BalanceAfter { get; set; }
    public StockMovementType Type { get; set; }
    public string? Note { get; set; }
    public int? OrderItemId { get; set; }
    public string? PerformedBy { get; set; }
    public DateTime CreatedAt { get; set; } = DateTime.UtcNow;

    public Product Product { get; set; } = null!;
}
