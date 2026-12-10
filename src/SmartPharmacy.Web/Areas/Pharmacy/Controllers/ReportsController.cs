using System.Text;
using Microsoft.AspNetCore.Mvc;
using SmartPharmacy.Business.Interfaces;
using SmartPharmacy.Core.Common;
using SmartPharmacy.Core.Enums;
using SmartPharmacy.Core.Models;
using SmartPharmacy.Web.Security;
using SmartPharmacy.Web.ViewModels;

namespace SmartPharmacy.Web.Areas.Pharmacy.Controllers;

/// <summary>Sales and inventory reports with CSV export (sales_report.php, csv.php).</summary>
public sealed class ReportsController : PharmacyAreaController
{
    private readonly IReportService _reports;
    private readonly CurrentUser _user;

    public ReportsController(IReportService reports, CurrentUser user)
    {
        _reports = reports;
        _user = user;
    }

    public IActionResult Index() => RedirectToAction(nameof(Sales));

    public async Task<IActionResult> Sales(DateOnly? from, DateOnly? to, string? status, CancellationToken ct)
    {
        var report = await _reports.GetSalesReportAsync(Query(from, to, status), ct);
        return View(new SalesReportViewModel { Report = report, StatusCode = report.Query.Status?.ToCode() });
    }

    public async Task<IActionResult> SalesCsv(DateOnly? from, DateOnly? to, string? status, CancellationToken ct)
    {
        var report = await _reports.GetSalesReportAsync(Query(from, to, status), ct);
        var csv = _reports.ToCsv(report, $"Sales report – {_user.DisplayName}");
        return Csv(csv, $"sales_report_{_user.User!.PharmacyCode}_{DateTime.UtcNow:yyyyMMdd_HHmmss}.csv");
    }

    public async Task<IActionResult> Inventory(bool expiring = false, CancellationToken ct = default) =>
        View(new InventoryReportViewModel { Rows = await _reports.GetInventoryReportAsync(_user.Id, expiring, ct), ExpiringOnly = expiring });

    public async Task<IActionResult> InventoryCsv(bool expiring = false, CancellationToken ct = default)
    {
        var rows = await _reports.GetInventoryReportAsync(_user.Id, expiring, ct);
        var csv = _reports.ToCsv(rows, expiring ? "Expiring stock" : "Inventory");
        return Csv(csv, $"{(expiring ? "expiry" : "inventory")}_report_{_user.User!.PharmacyCode}_{DateTime.UtcNow:yyyyMMdd_HHmmss}.csv");
    }

    private SalesReportQuery Query(DateOnly? from, DateOnly? to, string? status) =>
        new(from, to, _user.Id, OrderStatusExtensions.TryParseCode(status, out var s) ? s : null);

    /// <summary>UTF-8 with BOM so Excel opens Arabic and other non-Latin text correctly (as the PHP export did).</summary>
    private FileContentResult Csv(string csv, string fileName) =>
        File(Encoding.UTF8.GetPreamble().Concat(Encoding.UTF8.GetBytes(csv)).ToArray(), "text/csv; charset=utf-8", fileName);
}
