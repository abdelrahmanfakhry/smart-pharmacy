using Microsoft.AspNetCore.Mvc;
using SmartPharmacy.Business.Interfaces;
using SmartPharmacy.Core.Interfaces;
using SmartPharmacy.Web.Security;
using SmartPharmacy.Web.ViewModels;

namespace SmartPharmacy.Web.Areas.Shop.Controllers;

/// <summary>Product browsing, search and details (products.php, search_products.php, product_details.php).</summary>
public sealed class ProductsController : ShopController
{
    private const int PageSize = 24;

    private readonly ICatalogService _catalog;
    private readonly ICategoryService _categories;
    private readonly IOrderService _orders;
    private readonly ICartStore _cart;
    private readonly CurrentUser _user;

    public ProductsController(ICatalogService catalog, ICategoryService categories, IOrderService orders, ICartStore cart, CurrentUser user)
    {
        _catalog = catalog;
        _categories = categories;
        _orders = orders;
        _cart = cart;
        _user = user;
    }

    /// <param name="type">Category slug (same query name as the PHP page).</param>
    public async Task<IActionResult> Index(string? type, string? search, string? sort, int page = 1, CancellationToken ct = default)
    {
        var categories = await _categories.GetActiveAsync(ct);
        var selected = string.IsNullOrWhiteSpace(type) ? null : categories.FirstOrDefault(c => c.Slug == type);
        var products = await _catalog.BrowseAsync(selected?.Slug ?? (string.IsNullOrWhiteSpace(type) ? null : type), search, sort, page, PageSize, ct);

        return View(new ProductListViewModel
        {
            Products = products,
            Categories = categories,
            SelectedCategory = selected,
            Search = search,
            Sort = sort,
            CartQuantities = _cart.GetLines()
        });
    }

    public async Task<IActionResult> Details(int id, string? from, string? returnSearch, string? returnPid, CancellationToken ct)
    {
        var product = await _catalog.GetProductAsync(id, ct);
        if (product is null) return NotFound();

        var (backUrl, backText) = from switch
        {
            "dashboard" => (Url.Action("Index", "Dashboard")!, "Back to Home"),
            "search" => (Url.Action("Index", new { search = returnSearch })!, "Back to Search Results"),
            "pharmacy_store" => (Url.Action("Store", "Pharmacies", new { id = returnPid ?? product.Card.PharmacyCode })!, "Back to Pharmacy Store"),
            "products" => (Url.Action("Index", new { type = product.Card.CategorySlug })!, "Back to Products"),
            _ => (Url.Action("Index", new { type = product.Card.CategorySlug })!, "Back to Products")
        };

        _cart.GetLines().TryGetValue(id, out var inCart);
        return View(new ProductDetailsViewModel
        {
            Product = product,
            Alternatives = await _catalog.GetAlternativesAsync(id, 4, ct),
            InCart = inCart,
            BackUrl = backUrl,
            BackText = backText
        });
    }

    /// <summary>"Buy now" on the product page: places a single-item order immediately.</summary>
    [HttpPost]
    public async Task<IActionResult> BuyNow(int id, int quantity, CancellationToken ct)
    {
        var result = await _orders.BuyNowAsync(_user.Id, id, Math.Clamp(quantity, 1, 999), ct);
        if (!result.Succeeded)
        {
            Error(string.Join(" ", result.Errors));
            return RedirectToAction(nameof(Details), new { id });
        }

        Success($"Order #{result.Value} placed successfully.");
        return RedirectToAction("Index", "Orders", new { placed = result.Value });
    }
}
