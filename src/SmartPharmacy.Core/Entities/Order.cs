namespace SmartPharmacy.Core.Entities;

/// <summary>
/// Order header. The legacy "orders" table stored one row per line with the header repeated;
/// it is normalised here into <see cref="Order"/> and <see cref="OrderItem"/>.
/// </summary>
public class Order
{
    public int Id { get; set; }
    public long OrderNumber { get; set; }
    public int CustomerId { get; set; }
    public string CustomerName { get; set; } = string.Empty;
    public string DeliveryAddress { get; set; } = string.Empty;
    public DateTime PlacedAt { get; set; } = DateTime.UtcNow;
    public decimal Total { get; set; }

    public Customer Customer { get; set; } = null!;
    public ICollection<OrderItem> Items { get; set; } = new List<OrderItem>();
}
