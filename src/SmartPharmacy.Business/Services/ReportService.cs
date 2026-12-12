using System.Globalization;
using System.Text;
using SmartPharmacy.Business.Interfaces;
using SmartPharmacy.Core.Common;
using SmartPharmacy.Core.Enums;
using SmartPharmacy.Core.Interfaces;
using SmartPharmacy.Core.Models;

namespace SmartPharmacy.Business.Services;

public sealed class ReportService : IReportService
{
    private const int MaxRows = 5000;

    private readonly IUnitOfWork _uow;
    private readonly IQueryExecutor _q;
    private readonly IClock _clock;

    public ReportService(IUnitOfWork uow, IQueryExecutor q, IClock clock)
    {
        _uow = uow;
        _q = q;
        _clock = clock;
    }

    public async Task<SalesReportDto> GetSalesReportAsync(SalesReportQuery query, CancellationToken ct = default)
    {
        var today = DateOnly.FromDateTime(_clock.UtcNow);
        var to = query.To ?? today;
        var from = query.From ?? to.AddDays(-29);
        if (from > to) (from, to) = (to, from);
        query = query with { From = from, To = to };

        var fromUtc = from.ToDateTime(TimeOnly.MinValue, DateTimeKind.Utc);
        var toUtcExclusive = to.AddDays(1).ToDateTime(TimeOnly.MinValue, DateTimeKind.Utc);

        var lines = _uow.OrderItems.Query().Where(i => i.Order.PlacedAt >= fromUtc && i.Order.PlacedAt < toUtcExclusive);
        if (query.PharmacyId is not null) lines = lines.Where(i => i.PharmacyId == query.PharmacyId);
        if (query.Status is not null) lines = lines.Where(i => i.Status == query.Status);
        else if (!query.IncludeCancelled) lines = lines.Where(i => i.Status != OrderStatus.Cancelled);

        var rows = await _q.ToListAsync(lines
            .OrderByDescending(i => i.Order.PlacedAt).ThenByDescending(i => i.Id)
            .Take(MaxRows)
            .Select(i => new SalesReportRow(i.Order.OrderNumber, i.Order.PlacedAt, i.Order.Customer.Email, i.Order.CustomerName,
                i.Order.DeliveryAddress, i.ItemName, i.Quantity, i.UnitPrice, i.LineTotal, i.Status, i.Pharmacy.Code, i.Pharmacy.Name)), ct);

        var counted = rows.Where(r => r.Status != OrderStatus.Cancelled).ToList();
        var days = to.DayNumber - from.DayNumber + 1;
        var labels = new List<string>();
        var values = new List<decimal>();
        if (days <= 92)
        {
            for (var d = from; d <= to; d = d.AddDays(1))
            {
                labels.Add(d.ToString("dd MMM", CultureInfo.InvariantCulture));
                values.Add(counted.Where(r => DateOnly.FromDateTime(r.PlacedAt) == d).Sum(r => r.LineTotal));
            }
        }
        else
        {
            for (var m = new DateOnly(from.Year, from.Month, 1); m <= to; m = m.AddMonths(1))
            {
                labels.Add(m.ToString("MMM yy", CultureInfo.InvariantCulture));
                values.Add(counted.Where(r => r.PlacedAt.Year == m.Year && r.PlacedAt.Month == m.Month).Sum(r => r.LineTotal));
            }
        }

        var top = counted.GroupBy(r => r.ItemName)
            .Select(g => new TopProductRow(g.Key, g.Sum(r => r.Quantity), g.Sum(r => r.LineTotal)))
            .OrderByDescending(t => t.Revenue).Take(10).ToList();

        return new SalesReportDto(query, rows,
            OrderCount: rows.Select(r => r.OrderNumber).Distinct().Count(),
            LineCount: rows.Count,
            Units: counted.Sum(r => r.Quantity),
            Revenue: counted.Sum(r => r.LineTotal),
            DailyRevenue: new ChartSeries(labels, values),
            TopProducts: top);
    }

    public async Task<IReadOnlyList<InventoryReportRow>> GetInventoryReportAsync(int? pharmacyId, bool expiringOnly, CancellationToken ct = default)
    {
        var q = _uow.Products.Query();
        if (pharmacyId is not null) q = q.Where(p => p.PharmacyId == pharmacyId);
        if (expiringOnly)
        {
            var limit = DateOnly.FromDateTime(_clock.UtcNow).AddDays(BusinessRules.ExpiryWarningDays);
            q = q.Where(p => p.ExpiryDate != null && p.ExpiryDate <= limit).OrderBy(p => p.ExpiryDate);
        }
        else
        {
            q = q.OrderBy(p => p.Name);
        }

        return await _q.ToListAsync(q.Take(MaxRows).Select(p => new InventoryReportRow(
            p.Code, p.Name, p.Company, p.Category != null ? p.Category.Name : "Uncategorised", p.Pharmacy.Name,
            p.StockQuantity, p.Price, p.Price * p.StockQuantity, p.ManufactureDate, p.ExpiryDate)), ct);
    }

    public string ToCsv(SalesReportDto report, string title)
    {
        var sb = Begin(title);
        sb.AppendLine(Row("Period", $"{report.Query.From:yyyy-MM-dd} to {report.Query.To:yyyy-MM-dd}"));
        sb.AppendLine(Row("Revenue", Money(report.Revenue)));
        sb.AppendLine();
        sb.AppendLine(Row("Order No", "Customer Email", "Customer Name", "Address", "Date (UTC)", "Item Name", "Qty", "Unit Price", "Line Total", "Status", "Pharmacy ID", "Pharmacy"));
        foreach (var r in report.Rows)
        {
            sb.AppendLine(Row(r.OrderNumber.ToString(CultureInfo.InvariantCulture), r.CustomerEmail, r.CustomerName, r.Address,
                r.PlacedAt.ToString("yyyy-MM-dd HH:mm:ss", CultureInfo.InvariantCulture), r.ItemName,
                r.Quantity.ToString(CultureInfo.InvariantCulture), Money(r.UnitPrice), Money(r.LineTotal), r.Status.ToLabel(),
                r.PharmacyCode, r.PharmacyName));
        }
        return sb.ToString();
    }

    public string ToCsv(IReadOnlyList<InventoryReportRow> rows, string title)
    {
        var sb = Begin(title);
        sb.AppendLine();
        sb.AppendLine(Row("Code", "Name", "Company", "Category", "Pharmacy", "Stock", "Price", "Stock Value", "Manufactured", "Expires"));
        foreach (var r in rows)
        {
            sb.AppendLine(Row(r.Code, r.Name, r.Company, r.Category, r.PharmacyName, r.StockQuantity.ToString(CultureInfo.InvariantCulture),
                Money(r.Price), Money(r.StockValue), r.ManufactureDate?.ToString("yyyy-MM-dd") ?? "", r.ExpiryDate?.ToString("yyyy-MM-dd") ?? ""));
        }
        return sb.ToString();
    }

    private StringBuilder Begin(string title)
    {
        var sb = new StringBuilder();
        sb.AppendLine(Row("Report", title));
        sb.AppendLine(Row("Generated At (UTC)", _clock.UtcNow.ToString("yyyy-MM-dd HH:mm:ss", CultureInfo.InvariantCulture)));
        return sb;
    }

    private static string Money(decimal value) => value.ToString("0.00", CultureInfo.InvariantCulture);

    private static string Row(params string[] cells) => string.Join(',', cells.Select(Escape));

    /// <summary>RFC 4180 quoting, plus a leading apostrophe on values that a spreadsheet would run as a formula.</summary>
    internal static string Escape(string? value)
    {
        value ??= string.Empty;
        if (value.Length > 0 && "=+-@\t\r".Contains(value[0]) && !decimal.TryParse(value, NumberStyles.Number, CultureInfo.InvariantCulture, out _))
            value = "'" + value;
        return value.IndexOfAny([',', '"', '\n', '\r']) >= 0 ? "\"" + value.Replace("\"", "\"\"") + "\"" : value;
    }
}
