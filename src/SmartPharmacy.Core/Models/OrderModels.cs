using SmartPharmacy.Core.Enums;

namespace SmartPharmacy.Core.Models;

public sealed record OrderLineDto(
    int Id,
    int? ProductId,
    string ItemName,
    decimal UnitPrice,
    int Quantity,
    decimal LineTotal,
    OrderStatus Status,
    string PharmacyCode,
    string PharmacyName,
    DateTime? UpdatedAt);

public sealed record OrderSummaryDto(
    int Id,
    long OrderNumber,
    DateTime PlacedAt,
    string CustomerName,
    string CustomerEmail,
    string DeliveryAddress,
    decimal Total,
    IReadOnlyList<OrderLineDto> Lines)
{
    public int ItemCount => Lines.Count;

    /// <summary>
    /// Overall status: the least-advanced active line, or Cancelled when every line is cancelled.
    /// (The PHP code used MAX(status) alphabetically, which was not meaningful.)
    /// </summary>
    public OrderStatus OverallStatus
    {
        get
        {
            var active = Lines.Where(l => l.Status != OrderStatus.Cancelled).ToList();
            return active.Count == 0 ? OrderStatus.Cancelled : active.Min(l => l.Status);
        }
    }

    public DateTime? LastUpdate => Lines.Max(l => l.UpdatedAt);
}

/// <summary>An order line as seen by a pharmacy or the admin.</summary>
public sealed record ManagedOrderLineDto(
    int Id,
    long OrderNumber,
    DateTime PlacedAt,
    string CustomerName,
    string CustomerEmail,
    string? CustomerPhone,
    string DeliveryAddress,
    string ItemName,
    decimal UnitPrice,
    int Quantity,
    decimal LineTotal,
    OrderStatus Status,
    string PharmacyCode,
    string PharmacyName);

public sealed record OrderLineQuery(string? Search, OrderStatus? Status, int Page = 1, int PageSize = 20, string? Sort = null, bool Descending = true);

public sealed record OrderLinesPage(
    Common.PagedResult<ManagedOrderLineDto> Lines,
    IReadOnlyDictionary<OrderStatus, int> StatusCounts,
    decimal Revenue);
