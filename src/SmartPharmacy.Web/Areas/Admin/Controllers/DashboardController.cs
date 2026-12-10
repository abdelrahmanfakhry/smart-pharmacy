using Microsoft.AspNetCore.Mvc;
using SmartPharmacy.Business.Interfaces;

namespace SmartPharmacy.Web.Areas.Admin.Controllers;

/// <summary>Admin dashboard (admin_pages/dashboard.php).</summary>
public sealed class DashboardController : AdminAreaController
{
    private readonly IDashboardService _dashboard;

    public DashboardController(IDashboardService dashboard) => _dashboard = dashboard;

    public async Task<IActionResult> Index(CancellationToken ct) => View(await _dashboard.GetAdminDashboardAsync(ct));
}
