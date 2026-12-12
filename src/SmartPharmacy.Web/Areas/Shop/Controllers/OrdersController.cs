using Microsoft.AspNetCore.Mvc;
using SmartPharmacy.Business.Interfaces;
using SmartPharmacy.Web.Security;
using SmartPharmacy.Web.ViewModels;

namespace SmartPharmacy.Web.Areas.Shop.Controllers;

/// <summary>Order history and printable invoices (order_history.php, generate_pdf.php).</summary>
public sealed class OrdersController : ShopController
{
    private readonly IOrderService _orders;
    private readonly CurrentUser _user;

    public OrdersController(IOrderService orders, CurrentUser user)
    {
        _orders = orders;
        _user = user;
    }

    public async Task<IActionResult> Index(long? placed, CancellationToken ct) =>
        View(new OrderHistoryViewModel { Orders = await _orders.GetCustomerOrdersAsync(_user.Id, ct), JustPlaced = placed });

    /// <summary>Printable invoice; the browser's "Save as PDF" produces the PDF (as in the PHP fallback page).</summary>
    public async Task<IActionResult> Invoice(long id, CancellationToken ct)
    {
        // Scoped to the signed-in customer, so one customer can never open another's invoice.
        var order = await _orders.GetCustomerOrderAsync(_user.Id, id, ct);
        return order is null ? NotFound() : View(order);
    }
}
