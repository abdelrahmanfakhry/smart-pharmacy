using Microsoft.AspNetCore.Authorization;
using Microsoft.AspNetCore.Mvc;
using SmartPharmacy.Web.Controllers;

namespace SmartPharmacy.Web.Areas.Shop.Controllers;

/// <summary>Base for the customer area: every action requires the Customer role.</summary>
[Area("Shop")]
[Authorize(Policy = "Customer")]
public abstract class ShopController : AppController;
