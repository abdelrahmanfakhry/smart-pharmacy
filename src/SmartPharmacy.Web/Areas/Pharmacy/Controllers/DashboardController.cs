using Microsoft.AspNetCore.Mvc;
using SmartPharmacy.Business.Interfaces;
using SmartPharmacy.Web.Security;

namespace SmartPharmacy.Web.Areas.Pharmacy.Controllers;

/// <summary>Pharmacy dashboard (pharmacy_pages/dashboard.php).</summary>
public sealed class DashboardController : PharmacyAreaController
{
    private readonly IDashboardService _dashboard;
    private readonly CurrentUser _user;

    public DashboardController(IDashboardService dashboard, CurrentUser user)
    {
        _dashboard = dashboard;
        _user = user;
    }

    public async Task<IActionResult> Index(CancellationToken ct)
    {
        var model = await _dashboard.GetPharmacyDashboardAsync(_user.Id, ct);
        return model is null ? NotFound() : View(model);
    }
}
