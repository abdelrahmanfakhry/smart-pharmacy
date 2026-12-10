using System.Globalization;
using Microsoft.Extensions.Options;
using SmartPharmacy.Core.Common;
using SmartPharmacy.Core.Enums;

namespace SmartPharmacy.Web.Infrastructure;

public sealed class AppOptions
{
    /// <summary>IANA or Windows time-zone id used to display dates (stored in UTC).</summary>
    public string TimeZone { get; set; } = "Africa/Cairo";
    public string CurrencyCode { get; set; } = BusinessRules.CurrencyCode;
}

/// <summary>Formatting helpers injected into views (money, local dates, status badges, image URLs).</summary>
public sealed class DisplayFormatter
{
    private readonly TimeZoneInfo _zone;
    private readonly string _currency;

    public DisplayFormatter(IOptions<AppOptions> options)
    {
        _currency = options.Value.CurrencyCode;
        try
        {
            _zone = TimeZoneInfo.FindSystemTimeZoneById(options.Value.TimeZone);
        }
        catch (Exception ex) when (ex is TimeZoneNotFoundException or InvalidTimeZoneException)
        {
            _zone = TimeZoneInfo.Utc;
        }
    }

    public string Currency => _currency;

    public string Money(decimal value) => $"{_currency} {value.ToString("N2", CultureInfo.InvariantCulture)}";

    public string Number(decimal value) => value.ToString("N0", CultureInfo.InvariantCulture);

    public System.DateTime ToLocal(System.DateTime utc) =>
        TimeZoneInfo.ConvertTimeFromUtc(utc.Kind == DateTimeKind.Utc ? utc : System.DateTime.SpecifyKind(utc, DateTimeKind.Utc), _zone);

    public string DateTime(System.DateTime? utc) => utc is null ? "—" : ToLocal(utc.Value).ToString("dd MMM yyyy, HH:mm", CultureInfo.InvariantCulture);

    public string Date(System.DateTime? utc) => utc is null ? "—" : ToLocal(utc.Value).ToString("dd MMM yyyy", CultureInfo.InvariantCulture);

    public string Date(DateOnly? date) => date?.ToString("dd MMM yyyy", CultureInfo.InvariantCulture) ?? "—";

    public DateOnly Today => DateOnly.FromDateTime(ToLocal(System.DateTime.UtcNow));

    /// <summary>URL for an image path stored relative to wwwroot (each segment is URL-encoded).</summary>
    public static string ImageUrl(string? relativePath)
    {
        var path = string.IsNullOrWhiteSpace(relativePath) ? BusinessRules.DefaultImage : relativePath.TrimStart('/');
        return "/" + string.Join('/', path.Split('/').Select(Uri.EscapeDataString));
    }

    public static string StatusTone(OrderStatus status) => status switch
    {
        OrderStatus.Pending => "neutral",
        OrderStatus.Confirmed => "info",
        OrderStatus.Processing => "accent",
        OrderStatus.OutForDelivery => "warning",
        OrderStatus.Delivered => "success",
        OrderStatus.Cancelled => "danger",
        _ => "neutral"
    };

    public static string StatusIcon(OrderStatus status) => status switch
    {
        OrderStatus.Pending => "bi-hourglass-split",
        OrderStatus.Confirmed => "bi-check2-circle",
        OrderStatus.Processing => "bi-gear",
        OrderStatus.OutForDelivery => "bi-truck",
        OrderStatus.Delivered => "bi-box-seam",
        OrderStatus.Cancelled => "bi-x-circle",
        _ => "bi-circle"
    };

    /// <summary>Stock badge: tone and text for a quantity.</summary>
    public static (string Tone, string Text) StockBadge(int quantity) => quantity switch
    {
        0 => ("danger", "Out of stock"),
        <= BusinessRules.LowStockThreshold => ("warning", $"Low stock ({quantity})"),
        _ => ("success", $"In stock ({quantity})")
    };

    public (string Tone, string Text)? ExpiryBadge(DateOnly? expiry)
    {
        if (expiry is null) return null;
        var days = expiry.Value.DayNumber - Today.DayNumber;
        if (days < 0) return ("danger", "Expired");
        if (days <= BusinessRules.ExpiryWarningDays) return ("warning", $"Expires in {days}d");
        return null;
    }
}
