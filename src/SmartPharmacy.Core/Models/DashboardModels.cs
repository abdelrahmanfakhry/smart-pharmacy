using SmartPharmacy.Core.Enums;

namespace SmartPharmacy.Core.Models;

public sealed record ChartSeries(IReadOnlyList<string> Labels, IReadOnlyList<decimal> Values);

public sealed record RecentOrderLineDto(int Id, long OrderNumber, DateTime PlacedAt, string CustomerName, string ItemName, int Quantity, decimal LineTotal, OrderStatus Status, string PharmacyCode);

public sealed record PharmacyDashboardDto(
    string PharmacyName,
    string? City,
    string Email,
    InventorySummary Inventory,
    int TotalOrders,
    int PendingLines,
    decimal Revenue,
    decimal RevenueLast30Days,
    ChartSeries DailySales,
    IReadOnlyDictionary<OrderStatus, int> StatusCounts,
    IReadOnlyList<ProductCardDto> RecentProducts,
    IReadOnlyList<RecentOrderLineDto> RecentOrders,
    IReadOnlyList<StockAlertDto> LowStock,
    IReadOnlyList<StockAlertDto> Expiring);

public sealed record AdminDashboardDto(
    int Pharmacies,
    int Customers,
    int Products,
    int Categories,
    int Orders,
    decimal Revenue,
    InventorySummary Inventory,
    ChartSeries MonthlyRevenue,
    ChartSeries RevenueByPharmacy,
    IReadOnlyDictionary<OrderStatus, int> StatusCounts,
    IReadOnlyList<PharmacyDto> RecentPharmacies,
    IReadOnlyList<RecentOrderLineDto> RecentOrders,
    IReadOnlyList<StockAlertDto> LowStock,
    IReadOnlyList<StockAlertDto> Expiring);

public sealed record SalesReportQuery(DateOnly? From, DateOnly? To, int? PharmacyId, OrderStatus? Status, bool IncludeCancelled = false);

public sealed record SalesReportRow(long OrderNumber, DateTime PlacedAt, string CustomerEmail, string CustomerName, string Address, string ItemName, int Quantity, decimal UnitPrice, decimal LineTotal, OrderStatus Status, string PharmacyCode, string PharmacyName);

public sealed record SalesReportDto(
    SalesReportQuery Query,
    IReadOnlyList<SalesReportRow> Rows,
    int OrderCount,
    int LineCount,
    int Units,
    decimal Revenue,
    ChartSeries DailyRevenue,
    IReadOnlyList<TopProductRow> TopProducts);

public sealed record TopProductRow(string ItemName, int Units, decimal Revenue);

public sealed record InventoryReportRow(string Code, string Name, string Company, string Category, string PharmacyName, int StockQuantity, decimal Price, decimal StockValue, DateOnly? ManufactureDate, DateOnly? ExpiryDate);
