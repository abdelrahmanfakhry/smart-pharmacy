using System.Text;
using Microsoft.AspNetCore.Mvc;
using SmartPharmacy.Business.Interfaces;
using SmartPharmacy.Core.Common;
using SmartPharmacy.Core.Models;
using SmartPharmacy.Web.ViewModels;

namespace SmartPharmacy.Web.Areas.Admin.Controllers;

/// <summary>System-wide sales, inventory and expiry reports with CSV export.</summary>
public sealed class ReportsController : AdminAreaController
{
    private readonly IReportService _reports;
    private readonly IPharmacyService _pharmacies;

    public ReportsController(IReportService reports, IPharmacyService pharmacies)
    {
        _reports = reports;
        _pharmacies = pharmacies;
    }

    public IActionResult Index() => RedirectToAction(nameof(Sales));

    public async Task<IActionResult> Sales(DateOnly? from, DateOnly? to, string? status, int? pharmacyId, CancellationToken ct)
    {
        var report = await _reports.GetSalesReportAsync(Query(from, to, status, pharmacyId), ct);
        return View("~/Areas/Pharmacy/Views/Reports/Sales.cshtml", new SalesReportViewModel
        {
            Report = report,
            StatusCode = report.Query.Status?.ToCode(),
            IsAdmin = true,
            Pharmacies = await PharmaciesAsync(ct)
        });
    }

    public async Task<IActionResult> SalesCsv(DateOnly? from, DateOnly? to, string? status, int? pharmacyId, CancellationToken ct)
    {
        var report = await _reports.GetSalesReportAsync(Query(from, to, status, pharmacyId), ct);
        return Csv(_reports.ToCsv(report, "Sales report – all pharmacies"), $"sales_report_{DateTime.UtcNow:yyyyMMdd_HHmmss}.csv");
    }

    public async Task<IActionResult> Inventory(bool expiring = false, int? pharmacyId = null, CancellationToken ct = default) =>
        View("~/Areas/Pharmacy/Views/Reports/Inventory.cshtml", new InventoryReportViewModel
        {
            Rows = await _reports.GetInventoryReportAsync(pharmacyId, expiring, ct),
            ExpiringOnly = expiring,
            IsAdmin = true,
            PharmacyId = pharmacyId,
            Pharmacies = await PharmaciesAsync(ct)
        });

    public async Task<IActionResult> InventoryCsv(bool expiring = false, int? pharmacyId = null, CancellationToken ct = default)
    {
        var rows = await _reports.GetInventoryReportAsync(pharmacyId, expiring, ct);
        return Csv(_reports.ToCsv(rows, expiring ? "Expiring stock" : "Inventory"), $"{(expiring ? "expiry" : "inventory")}_report_{DateTime.UtcNow:yyyyMMdd_HHmmss}.csv");
    }

    private async Task<IReadOnlyList<PharmacyDto>> PharmaciesAsync(CancellationToken ct) =>
        (await _pharmacies.ListAsync(new ListQuery(PageSize: 100, Sort: "name"), ct)).Items.Where(p => !p.IsAdmin).ToList();

    private static SalesReportQuery Query(DateOnly? from, DateOnly? to, string? status, int? pharmacyId) =>
        new(from, to, pharmacyId, OrderStatusExtensions.TryParseCode(status, out var s) ? s : null);

    private FileContentResult Csv(string csv, string fileName) =>
        File(Encoding.UTF8.GetPreamble().Concat(Encoding.UTF8.GetBytes(csv)).ToArray(), "text/csv; charset=utf-8", fileName);
}
