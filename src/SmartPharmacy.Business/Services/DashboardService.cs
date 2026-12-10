using System.Globalization;
using SmartPharmacy.Business.Interfaces;
using SmartPharmacy.Business.Mapping;
using SmartPharmacy.Core.Common;
using SmartPharmacy.Core.Entities;
using SmartPharmacy.Core.Enums;
using SmartPharmacy.Core.Interfaces;
using SmartPharmacy.Core.Models;

namespace SmartPharmacy.Business.Services;

/// <summary>Dashboard figures, all computed from the database (cancelled lines are excluded from revenue).</summary>
public sealed class DashboardService : IDashboardService
{
    private readonly IUnitOfWork _uow;
    private readonly IQueryExecutor _q;
    private readonly IInventoryService _inventory;
    private readonly IClock _clock;

    public DashboardService(IUnitOfWork uow, IQueryExecutor q, IInventoryService inventory, IClock clock)
    {
        _uow = uow;
        _q = q;
        _inventory = inventory;
        _clock = clock;
    }

    public async Task<PharmacyDashboardDto?> GetPharmacyDashboardAsync(int pharmacyId, CancellationToken ct = default)
    {
        var pharmacy = await _q.FirstOrDefaultAsync(_uow.Pharmacies.Query().Where(p => p.Id == pharmacyId)
            .Select(p => new { p.Name, p.City, p.Email }), ct);
        if (pharmacy is null) return null;

        var lines = _uow.OrderItems.Query().Where(i => i.PharmacyId == pharmacyId);
        var sold = lines.Where(i => i.Status != OrderStatus.Cancelled);
        var since30 = _clock.UtcNow.Date.AddDays(-29);

        var inventory = await _inventory.GetSummaryAsync(pharmacyId, ct);
        var totalOrders = await _q.CountAsync(lines.Select(i => i.OrderId).Distinct(), ct);
        var pending = await _q.CountAsync(lines.Where(i => i.Status == OrderStatus.Pending), ct);
        var revenue = await _q.SumAsync(sold.Select(i => i.LineTotal), ct);
        var revenue30 = await _q.SumAsync(sold.Where(i => i.Order.PlacedAt >= since30).Select(i => i.LineTotal), ct);
        var daily = await DailySeriesAsync(sold, since30, 30, ct);
        var counts = await StatusCountsAsync(lines, ct);

        var recentProducts = await _q.ToListAsync(_uow.Products.Query().Where(p => p.PharmacyId == pharmacyId)
            .OrderByDescending(p => p.Id).Take(6).Select(Projections.ProductCard), ct);
        var recentOrders = await _q.ToListAsync(lines.OrderByDescending(i => i.Order.PlacedAt).ThenByDescending(i => i.Id)
            .Take(6).Select(Projections.RecentLine), ct);
        var low = await _inventory.GetLowStockAsync(pharmacyId, 8, ct);
        var expiring = await _inventory.GetExpiringAsync(pharmacyId, BusinessRules.ExpiryWarningDays, 8, ct);

        return new PharmacyDashboardDto(pharmacy.Name, pharmacy.City, pharmacy.Email, inventory, totalOrders, pending,
            revenue, revenue30, daily, counts, recentProducts, recentOrders, low, expiring);
    }

    public async Task<AdminDashboardDto> GetAdminDashboardAsync(CancellationToken ct = default)
    {
        var lines = _uow.OrderItems.Query();
        var sold = lines.Where(i => i.Status != OrderStatus.Cancelled);

        var pharmacies = await _q.CountAsync(_uow.Pharmacies.Query(), ct);
        var customers = await _q.CountAsync(_uow.Customers.Query(), ct);
        var products = await _q.CountAsync(_uow.Products.Query(), ct);
        var categories = await _q.CountAsync(_uow.Categories.Query().Where(c => c.IsActive), ct);
        var orders = await _q.CountAsync(_uow.Orders.Query(), ct);
        var revenue = await _q.SumAsync(sold.Select(i => i.LineTotal), ct);
        var inventory = await _inventory.GetSummaryAsync(null, ct);

        // Revenue per month for the last 12 months.
        var firstMonth = new DateTime(_clock.UtcNow.Year, _clock.UtcNow.Month, 1, 0, 0, 0, DateTimeKind.Utc).AddMonths(-11);
        var monthly = await _q.ToListAsync(sold.Where(i => i.Order.PlacedAt >= firstMonth)
            .GroupBy(i => new { i.Order.PlacedAt.Year, i.Order.PlacedAt.Month })
            .Select(g => new { g.Key.Year, g.Key.Month, Total = g.Sum(i => i.LineTotal) }), ct);
        var monthLabels = new List<string>();
        var monthValues = new List<decimal>();
        for (var m = 0; m < 12; m++)
        {
            var month = firstMonth.AddMonths(m);
            monthLabels.Add(month.ToString("MMM yy", CultureInfo.InvariantCulture));
            monthValues.Add(monthly.FirstOrDefault(x => x.Year == month.Year && x.Month == month.Month)?.Total ?? 0m);
        }

        var byPharmacy = await _q.ToListAsync(sold.GroupBy(i => new { i.Pharmacy.Code, i.Pharmacy.Name })
            .Select(g => new { g.Key.Name, Total = g.Sum(i => i.LineTotal) })
            .OrderByDescending(x => x.Total).Take(8), ct);

        var recentPharmacies = await _q.ToListAsync(_uow.Pharmacies.Query().OrderByDescending(p => p.CreatedAt).ThenByDescending(p => p.Id)
            .Take(6).Select(Projections.Pharmacy), ct);
        var recentOrders = await _q.ToListAsync(lines.OrderByDescending(i => i.Order.PlacedAt).ThenByDescending(i => i.Id)
            .Take(8).Select(Projections.RecentLine), ct);

        return new AdminDashboardDto(pharmacies, customers, products, categories, orders, revenue, inventory,
            new ChartSeries(monthLabels, monthValues),
            new ChartSeries(byPharmacy.Select(x => x.Name).ToList(), byPharmacy.Select(x => x.Total).ToList()),
            await StatusCountsAsync(lines, ct),
            recentPharmacies, recentOrders,
            await _inventory.GetLowStockAsync(null, 8, ct),
            await _inventory.GetExpiringAsync(null, BusinessRules.ExpiryWarningDays, 8, ct));
    }

    private async Task<IReadOnlyDictionary<OrderStatus, int>> StatusCountsAsync(IQueryable<OrderItem> lines, CancellationToken ct)
    {
        var raw = await _q.ToListAsync(lines.GroupBy(i => i.Status).Select(g => new { g.Key, Count = g.Count() }), ct);
        return OrderStatusExtensions.All.ToDictionary(s => s, s => raw.FirstOrDefault(r => r.Key == s)?.Count ?? 0);
    }

    internal async Task<ChartSeries> DailySeriesAsync(IQueryable<OrderItem> sold, DateTime fromUtc, int days, CancellationToken ct)
    {
        var raw = await _q.ToListAsync(sold.Where(i => i.Order.PlacedAt >= fromUtc)
            .GroupBy(i => new { i.Order.PlacedAt.Year, i.Order.PlacedAt.Month, i.Order.PlacedAt.Day })
            .Select(g => new { g.Key.Year, g.Key.Month, g.Key.Day, Total = g.Sum(i => i.LineTotal) }), ct);

        var labels = new List<string>(days);
        var values = new List<decimal>(days);
        for (var d = 0; d < days; d++)
        {
            var day = fromUtc.Date.AddDays(d);
            labels.Add(day.ToString("dd MMM", CultureInfo.InvariantCulture));
            values.Add(raw.FirstOrDefault(r => r.Year == day.Year && r.Month == day.Month && r.Day == day.Day)?.Total ?? 0m);
        }
        return new ChartSeries(labels, values);
    }
}
