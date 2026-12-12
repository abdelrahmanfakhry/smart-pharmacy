using Microsoft.AspNetCore.Mvc;
using SmartPharmacy.Web.Security;

namespace SmartPharmacy.Web.Controllers;

/// <summary>Public landing page (front_page.php).</summary>
public sealed class HomeController : AppController
{
    private readonly CurrentUser _user;

    public HomeController(CurrentUser user) => _user = user;

    [HttpGet("/")]
    public IActionResult Index()
    {
        ViewData["SignedInHome"] = _user.IsCustomer ? "/Shop" : _user.IsPharmacy ? "/Pharmacy" : _user.IsAdmin ? "/Admin" : null;
        return View();
    }
}
