using Microsoft.AspNetCore.Mvc;
using SmartPharmacy.Business.Interfaces;
using SmartPharmacy.Core.Common;
using SmartPharmacy.Web.Security;
using SmartPharmacy.Web.ViewModels;

namespace SmartPharmacy.Web.Areas.Admin.Controllers;

/// <summary>Pharmacy accounts (admin_pages/pharmacies.php).</summary>
public sealed class PharmaciesController : AdminAreaController
{
    private readonly IPharmacyService _pharmacies;
    private readonly CurrentUser _user;

    public PharmaciesController(IPharmacyService pharmacies, CurrentUser user)
    {
        _pharmacies = pharmacies;
        _user = user;
    }

    public async Task<IActionResult> Index(string? search, string? sort, bool desc = false, int page = 1, CancellationToken ct = default)
    {
        var query = new ListQuery(search, sort, desc, page);
        ViewData["Query"] = query;
        return View(await _pharmacies.ListAsync(query, ct));
    }

    [HttpGet]
    public IActionResult Create() => View("Form", new PharmacyFormViewModel());

    [HttpPost]
    public async Task<IActionResult> Create(PharmacyFormViewModel model, CancellationToken ct)
    {
        RemoveNested();
        if (string.IsNullOrWhiteSpace(model.Email)) ModelState.AddModelError(nameof(model.Email), "Email is required.");
        if (string.IsNullOrWhiteSpace(model.Password)) ModelState.AddModelError(nameof(model.Password), "A password is required for a new pharmacy.");
        if (!ModelState.IsValid) return View("Form", model);

        var result = await _pharmacies.CreateAsync(model.ToInput(), ct);
        if (!result.Succeeded)
        {
            AddErrors(result);
            return View("Form", model);
        }

        Success($"Pharmacy added successfully with ID: {result.Value}");
        return RedirectToAction(nameof(Index));
    }

    [HttpGet]
    public async Task<IActionResult> Edit(int id, CancellationToken ct)
    {
        var pharmacy = await _pharmacies.GetAsync(id, ct);
        return pharmacy is null ? NotFound() : View("Form", PharmacyFormViewModel.From(pharmacy));
    }

    [HttpPost]
    public async Task<IActionResult> Edit(int id, PharmacyFormViewModel model, CancellationToken ct)
    {
        RemoveNested();
        if (string.IsNullOrWhiteSpace(model.Email)) ModelState.AddModelError(nameof(model.Email), "Email is required.");
        var current = await _pharmacies.GetAsync(id, ct);
        if (current is null) return NotFound();
        model.Id = id;
        model.Code = current.Code;
        model.NeedsPasswordReset = current.NeedsPasswordReset;
        if (!ModelState.IsValid) return View("Form", model);

        var result = await _pharmacies.UpdateAsync(id, model.ToInput(), _user.Id, ct);
        if (!result.Succeeded)
        {
            AddErrors(result);
            return View("Form", model);
        }

        Success("Pharmacy updated successfully.");
        return RedirectToAction(nameof(Index));
    }

    [HttpPost]
    public async Task<IActionResult> SetAdmin(int id, bool isAdmin, CancellationToken ct)
    {
        Flash(await _pharmacies.SetAdminAsync(id, isAdmin, _user.Id, ct), "Admin access updated successfully.");
        return RedirectToAction(nameof(Index));
    }

    [HttpPost]
    public async Task<IActionResult> Delete(int id, CancellationToken ct)
    {
        Flash(await _pharmacies.DeleteAsync(id, _user.Id, ct), "Pharmacy deleted successfully.");
        return RedirectToAction(nameof(Index));
    }

    private void RemoveNested()
    {
        foreach (var key in ModelState.Keys.Where(k => k.StartsWith("ChangePassword", StringComparison.Ordinal)).ToList())
            ModelState.Remove(key);
    }
}
