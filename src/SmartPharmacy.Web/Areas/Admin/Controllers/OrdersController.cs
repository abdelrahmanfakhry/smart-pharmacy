using Microsoft.AspNetCore.Mvc;
using SmartPharmacy.Business.Interfaces;
using SmartPharmacy.Core.Common;
using SmartPharmacy.Core.Enums;
using SmartPharmacy.Core.Models;
using SmartPharmacy.Web.Security;
using SmartPharmacy.Web.ViewModels;

namespace SmartPharmacy.Web.Areas.Admin.Controllers;

/// <summary>All order lines (admin_pages/orders.php).</summary>
public sealed class OrdersController : AdminAreaController
{
    private readonly IOrderService _orders;
    private readonly CurrentUser _user;

    public OrdersController(IOrderService orders, CurrentUser user)
    {
        _orders = orders;
        _user = user;
    }

    public async Task<IActionResult> Index(string? status, string? search, string? sort, bool desc = true, int page = 1, CancellationToken ct = default)
    {
        OrderStatus? filter = OrderStatusExtensions.TryParseCode(status, out var s) ? s : null;
        var query = new OrderLineQuery(search, filter, page, 20, sort, desc);
        return View("~/Areas/Pharmacy/Views/Orders/Index.cshtml", new OrderLinesViewModel
        {
            Page = await _orders.GetOrderLinesAsync(query, null, ct),
            Query = query,
            StatusCode = filter?.ToCode(),
            IsAdmin = true
        });
    }

    [HttpPost]
    public async Task<IActionResult> UpdateStatus(int id, string status, string? returnUrl, CancellationToken ct)
    {
        if (!OrderStatusExtensions.TryParseCode(status, out var newStatus)) Error("Invalid order status update request.");
        else Flash(await _orders.UpdateLineStatusAsync(id, newStatus, null, _user.Email, ct), "Order status updated successfully.");
        return RedirectToLocal(returnUrl, Url.Action(nameof(Index))!);
    }

    [HttpPost]
    public async Task<IActionResult> Delete(int id, string? returnUrl, CancellationToken ct)
    {
        Flash(await _orders.DeleteLineAsync(id, _user.Email, ct), "Order row deleted successfully.");
        return RedirectToLocal(returnUrl, Url.Action(nameof(Index))!);
    }
}
