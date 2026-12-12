using Microsoft.AspNetCore.Mvc;
using SmartPharmacy.Business.Interfaces;
using SmartPharmacy.Web.Security;
using SmartPharmacy.Web.ViewModels;

namespace SmartPharmacy.Web.Areas.Pharmacy.Controllers;

/// <summary>Pharmacy profile and location (pharmacy_pages/profile.php) plus password change.</summary>
public sealed class ProfileController : PharmacyAreaController
{
    private readonly IPharmacyService _pharmacies;
    private readonly IAuthService _auth;
    private readonly CurrentUser _user;

    public ProfileController(IPharmacyService pharmacies, IAuthService auth, CurrentUser user)
    {
        _pharmacies = pharmacies;
        _auth = auth;
        _user = user;
    }

    [HttpGet]
    public async Task<IActionResult> Index(CancellationToken ct)
    {
        var pharmacy = await _pharmacies.GetAsync(_user.Id, ct);
        return pharmacy is null ? NotFound() : View(PharmacyFormViewModel.From(pharmacy));
    }

    [HttpPost]
    public async Task<IActionResult> Index(PharmacyFormViewModel model, CancellationToken ct)
    {
        foreach (var key in ModelState.Keys.Where(k => k.StartsWith("ChangePassword", StringComparison.Ordinal) || k is nameof(model.Email) or nameof(model.Password)).ToList())
            ModelState.Remove(key);

        if (ModelState.IsValid)
        {
            var result = await _pharmacies.UpdateOwnProfileAsync(_user.Id, model.ToInput(), ct);
            if (result.Succeeded)
            {
                Success("Profile updated successfully.");
                return RedirectToAction(nameof(Index));
            }
            AddErrors(result);
        }

        var current = await _pharmacies.GetAsync(_user.Id, ct);
        model.Code = current?.Code;
        model.Email = current?.Email;
        return View(model);
    }

    [HttpPost]
    public async Task<IActionResult> ChangePassword([Bind(Prefix = "ChangePassword")] ChangePasswordViewModel model, CancellationToken ct)
    {
        if (!ModelState.IsValid)
        {
            Error(string.Join(" ", ModelState.Values.SelectMany(v => v.Errors).Select(e => e.ErrorMessage)));
            return RedirectToAction(nameof(Index));
        }
        Flash(await _auth.ChangePharmacyPasswordAsync(_user.Id, model.CurrentPassword, model.NewPassword, ct), "Your password was changed.");
        return RedirectToAction(nameof(Index));
    }
}
