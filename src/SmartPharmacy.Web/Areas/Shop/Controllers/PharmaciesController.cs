using Microsoft.AspNetCore.Mvc;
using SmartPharmacy.Business.Interfaces;
using SmartPharmacy.Core.Interfaces;
using SmartPharmacy.Web.ViewModels;

namespace SmartPharmacy.Web.Areas.Shop.Controllers;

/// <summary>Pharmacy finder with map and pharmacy stores (find_pharmacies.php, pharmacy_store.php).</summary>
public sealed class PharmaciesController : ShopController
{
    private readonly ICatalogService _catalog;
    private readonly ICartStore _cart;

    public PharmaciesController(ICatalogService catalog, ICartStore cart)
    {
        _catalog = catalog;
        _cart = cart;
    }

    public async Task<IActionResult> Index(string? city, CancellationToken ct) =>
        View(new PharmacyFinderViewModel { City = city, Pharmacies = await _catalog.FindPharmaciesAsync(city, ct) });

    /// <param name="id">Pharmacy code, e.g. "p101".</param>
    public async Task<IActionResult> Store(string id, string? search, string? type, CancellationToken ct)
    {
        var store = await _catalog.GetPharmacyStoreAsync(id, search, type, ct);
        if (store is null) return NotFound();
        return View(new PharmacyStoreViewModel { Store = store, Search = search, Type = type, CartQuantities = _cart.GetLines() });
    }
}
