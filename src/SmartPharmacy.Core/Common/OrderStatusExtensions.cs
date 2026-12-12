using SmartPharmacy.Core.Enums;

namespace SmartPharmacy.Core.Common;

public static class OrderStatusExtensions
{
    private static readonly Dictionary<OrderStatus, (string Code, string Label)> Map = new()
    {
        [OrderStatus.Pending] = ("pending", "Pending"),
        [OrderStatus.Confirmed] = ("confirmed", "Confirmed"),
        [OrderStatus.Processing] = ("processing", "Processing"),
        [OrderStatus.OutForDelivery] = ("out_for_delivery", "Out for Delivery"),
        [OrderStatus.Delivered] = ("delivered", "Delivered"),
        [OrderStatus.Cancelled] = ("cancelled", "Cancelled"),
    };

    /// <summary>Database/legacy code, e.g. "out_for_delivery".</summary>
    public static string ToCode(this OrderStatus status) => Map[status].Code;

    public static string ToLabel(this OrderStatus status) => Map[status].Label;

    public static bool TryParseCode(string? code, out OrderStatus status)
    {
        foreach (var (key, value) in Map)
        {
            if (string.Equals(value.Code, code?.Trim(), StringComparison.OrdinalIgnoreCase))
            {
                status = key;
                return true;
            }
        }
        status = OrderStatus.Pending;
        return false;
    }

    public static OrderStatus FromCode(string? code) => TryParseCode(code, out var s) ? s : OrderStatus.Pending;

    /// <summary>True when the line no longer holds stock (stock was returned).</summary>
    public static bool ReleasesStock(this OrderStatus status) => status == OrderStatus.Cancelled;

    public static IReadOnlyList<OrderStatus> All { get; } = Enum.GetValues<OrderStatus>();
}
