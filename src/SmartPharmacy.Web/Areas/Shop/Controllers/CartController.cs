using Microsoft.AspNetCore.Mvc;
using SmartPharmacy.Business.Interfaces;
using SmartPharmacy.Web.Security;

namespace SmartPharmacy.Web.Areas.Shop.Controllers;

/// <summary>Shopping cart and checkout (cart.php). All changes are POST + anti-forgery (PHP used GET links).</summary>
public sealed class CartController : ShopController
{
    private readonly ICartService _cart;
    private readonly IOrderService _orders;
    private readonly CurrentUser _user;

    public CartController(ICartService cart, IOrderService orders, CurrentUser user)
    {
        _cart = cart;
        _orders = orders;
        _user = user;
    }

    public async Task<IActionResult> Index(CancellationToken ct) => View(await _cart.GetCartAsync(ct));

    [HttpPost]
    public async Task<IActionResult> Add(int id, int quantity = 1, string? returnUrl = null, CancellationToken ct = default)
    {
        var result = await _cart.AddAsync(id, Math.Clamp(quantity, 1, 999), ct);
        Flash(result, "Product added to cart successfully.");

        if (Request.Headers.XRequestedWith == "XMLHttpRequest")
            return Json(new { ok = result.Succeeded, message = result.Succeeded ? "Added to cart" : result.Error, count = _cart.CountUnits() });

        return RedirectToLocal(returnUrl, Url.Action(nameof(Index))!);
    }

    [HttpPost]
    public async Task<IActionResult> Update(int id, int quantity, CancellationToken ct)
    {
        Flash(await _cart.UpdateAsync(id, quantity, ct), "Cart updated successfully.");
        return RedirectToAction(nameof(Index));
    }

    [HttpPost]
    public IActionResult Remove(int id)
    {
        _cart.Remove(id);
        Success("Product removed from cart.");
        return RedirectToAction(nameof(Index));
    }

    [HttpPost]
    public async Task<IActionResult> Checkout(CancellationToken ct)
    {
        var result = await _orders.CheckoutCartAsync(_user.Id, ct);
        if (!result.Succeeded)
        {
            Error(string.Join(" ", result.Errors));
            return RedirectToAction(nameof(Index));
        }

        Success($"Order #{result.Value} placed successfully.");
        return RedirectToAction("Index", "Orders", new { placed = result.Value });
    }
}
