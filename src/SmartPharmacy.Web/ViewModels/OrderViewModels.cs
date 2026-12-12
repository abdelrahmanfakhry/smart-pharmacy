using SmartPharmacy.Core.Enums;
using SmartPharmacy.Core.Models;

namespace SmartPharmacy.Web.ViewModels;

public sealed class OrderLinesViewModel
{
    public required OrderLinesPage Page { get; init; }
    public required OrderLineQuery Query { get; init; }
    public string? StatusCode { get; init; }

    /// <summary>Admin view: shows the pharmacy column and the delete action.</summary>
    public bool IsAdmin { get; init; }

    public int TotalLines => Page.StatusCounts.Values.Sum();
}

public sealed class SalesReportViewModel
{
    public required SalesReportDto Report { get; init; }
    public string? StatusCode { get; init; }
    public bool IsAdmin { get; init; }
    public IReadOnlyList<PharmacyDto> Pharmacies { get; init; } = [];
    public OrderStatus? Status => Report.Query.Status;
}

public sealed class InventoryReportViewModel
{
    public required IReadOnlyList<InventoryReportRow> Rows { get; init; }
    public bool ExpiringOnly { get; init; }
    public bool IsAdmin { get; init; }
    public int? PharmacyId { get; init; }
    public IReadOnlyList<PharmacyDto> Pharmacies { get; init; } = [];
}
