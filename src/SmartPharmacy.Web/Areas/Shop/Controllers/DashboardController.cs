using Microsoft.AspNetCore.Mvc;
using SmartPharmacy.Business.Interfaces;
using SmartPharmacy.Web.Security;
using SmartPharmacy.Web.ViewModels;

namespace SmartPharmacy.Web.Areas.Shop.Controllers;

/// <summary>Customer home (customer_pages/dashboard.php).</summary>
public sealed class DashboardController : ShopController
{
    private readonly ICatalogService _catalog;
    private readonly ICategoryService _categories;
    private readonly IOrderService _orders;
    private readonly CurrentUser _user;

    public DashboardController(ICatalogService catalog, ICategoryService categories, IOrderService orders, CurrentUser user)
    {
        _catalog = catalog;
        _categories = categories;
        _orders = orders;
        _user = user;
    }

    public async Task<IActionResult> Index(CancellationToken ct)
    {
        var orders = await _orders.GetCustomerOrdersAsync(_user.Id, ct);
        return View(new ShopHomeViewModel
        {
            CustomerName = _user.DisplayName,
            Categories = await _categories.GetActiveAsync(ct),
            Featured = await _catalog.GetFeaturedAsync(8, ct),
            Articles = await _catalog.GetArticlesAsync(3, ct),
            RecentOrders = orders.Take(3).ToList()
        });
    }
}
