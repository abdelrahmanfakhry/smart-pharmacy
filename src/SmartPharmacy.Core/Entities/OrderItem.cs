using SmartPharmacy.Core.Enums;

namespace SmartPharmacy.Core.Entities;

/// <summary>
/// One order line. Status is tracked per line because a single cart can contain items
/// from several pharmacies, and each pharmacy manages its own lines (as in the PHP system).
/// </summary>
public class OrderItem
{
    public int Id { get; set; }
    public int OrderId { get; set; }

    /// <summary>Product sold. Nullable: legacy rows only stored the item name, and products can be deleted.</summary>
    public int? ProductId { get; set; }

    public int PharmacyId { get; set; }
    public string ItemName { get; set; } = string.Empty;
    public decimal UnitPrice { get; set; }
    public int Quantity { get; set; }
    public decimal LineTotal { get; set; }
    public OrderStatus Status { get; set; } = OrderStatus.Pending;
    public DateTime? UpdatedAt { get; set; }

    public Order Order { get; set; } = null!;
    public Product? Product { get; set; }
    public Pharmacy Pharmacy { get; set; } = null!;
}
