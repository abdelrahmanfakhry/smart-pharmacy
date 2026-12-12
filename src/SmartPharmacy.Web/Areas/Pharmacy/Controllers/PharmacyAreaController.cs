using Microsoft.AspNetCore.Authorization;
using Microsoft.AspNetCore.Mvc;
using SmartPharmacy.Web.Controllers;

namespace SmartPharmacy.Web.Areas.Pharmacy.Controllers;

/// <summary>Base for the pharmacy panel: Pharmacy role only; data is always scoped to the signed-in pharmacy.</summary>
[Area("Pharmacy")]
[Authorize(Policy = "Pharmacy")]
public abstract class PharmacyAreaController : AppController;
