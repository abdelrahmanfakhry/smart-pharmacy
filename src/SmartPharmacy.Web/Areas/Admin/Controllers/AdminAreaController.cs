using Microsoft.AspNetCore.Authorization;
using Microsoft.AspNetCore.Mvc;
using SmartPharmacy.Web.Controllers;

namespace SmartPharmacy.Web.Areas.Admin.Controllers;

/// <summary>Base for the administration area: Admin role only.</summary>
[Area("Admin")]
[Authorize(Policy = "Admin")]
public abstract class AdminAreaController : AppController;
