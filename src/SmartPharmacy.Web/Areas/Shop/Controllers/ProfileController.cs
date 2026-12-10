using Microsoft.AspNetCore.Mvc;
using SmartPharmacy.Business.Interfaces;
using SmartPharmacy.Web.Security;
using SmartPharmacy.Web.ViewModels;

namespace SmartPharmacy.Web.Areas.Shop.Controllers;

/// <summary>Customer profile and health information (customer_pages/profile.php) plus password change.</summary>
public sealed class ProfileController : ShopController
{
    private readonly ICustomerService _customers;
    private readonly IAuthService _auth;
    private readonly CurrentUser _user;

    public ProfileController(ICustomerService customers, IAuthService auth, CurrentUser user)
    {
        _customers = customers;
        _auth = auth;
        _user = user;
    }

    [HttpGet]
    public async Task<IActionResult> Index(CancellationToken ct)
    {
        var profile = await _customers.GetProfileAsync(_user.Id, ct);
        return profile is null ? NotFound() : View(CustomerProfileViewModel.From(profile));
    }

    [HttpPost]
    public async Task<IActionResult> Index(CustomerProfileViewModel model, CancellationToken ct)
    {
        ModelState.Remove(nameof(model.Password));
        foreach (var key in ModelState.Keys.Where(k => k.StartsWith("Password.", StringComparison.Ordinal)).ToList()) ModelState.Remove(key);

        if (ModelState.IsValid)
        {
            var result = await _customers.UpdateProfileAsync(_user.Id, model.ToInput(), ct);
            if (result.Succeeded)
            {
                Success("Profile updated successfully.");
                return RedirectToAction(nameof(Index));
            }
            AddErrors(result);
        }

        var current = await _customers.GetProfileAsync(_user.Id, ct);
        if (current is not null)
        {
            model.Email = current.Customer.Email;
            model.MemberSince = current.Customer.CreatedAt;
            model.OrderCount = current.Customer.OrderCount;
            model.TotalSpent = current.Customer.TotalSpent;
        }
        return View(model);
    }

    [HttpPost]
    public async Task<IActionResult> ChangePassword([Bind(Prefix = "Password")] ChangePasswordViewModel model, CancellationToken ct)
    {
        if (!ModelState.IsValid)
        {
            Error(string.Join(" ", ModelState.Values.SelectMany(v => v.Errors).Select(e => e.ErrorMessage)));
            return RedirectToAction(nameof(Index));
        }

        var result = await _auth.ChangeCustomerPasswordAsync(_user.Id, model.CurrentPassword, model.NewPassword, ct);
        Flash(result, "Your password was changed.");
        return RedirectToAction(nameof(Index));
    }
}
