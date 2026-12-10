using Microsoft.AspNetCore.Mvc;
using SmartPharmacy.Business.Interfaces;
using SmartPharmacy.Core.Common;
using SmartPharmacy.Web.ViewModels;

namespace SmartPharmacy.Web.Areas.Admin.Controllers;

/// <summary>Customer accounts (admin_pages/customers.php).</summary>
public sealed class CustomersController : AdminAreaController
{
    private readonly ICustomerService _customers;

    public CustomersController(ICustomerService customers) => _customers = customers;

    public async Task<IActionResult> Index(string? search, string? sort, bool desc = false, int page = 1, CancellationToken ct = default)
    {
        var query = new ListQuery(search, sort, desc, page);
        ViewData["Query"] = query;
        return View(await _customers.ListAsync(query, ct));
    }

    [HttpGet]
    public async Task<IActionResult> Edit(int id, CancellationToken ct)
    {
        var customer = await _customers.GetAsync(id, ct);
        return customer is null ? NotFound() : View(CustomerAdminViewModel.From(customer));
    }

    [HttpPost]
    public async Task<IActionResult> Edit(int id, CustomerAdminViewModel model, CancellationToken ct)
    {
        var current = await _customers.GetAsync(id, ct);
        if (current is null) return NotFound();
        model.Id = id;
        model.CreatedAt = current.CreatedAt;
        model.OrderCount = current.OrderCount;
        model.TotalSpent = current.TotalSpent;
        if (!ModelState.IsValid) return View(model);

        var result = await _customers.UpdateAsync(id, model.ToInput(), ct);
        if (!result.Succeeded)
        {
            AddErrors(result);
            return View(model);
        }

        Success("Customer updated successfully.");
        return RedirectToAction(nameof(Index));
    }

    [HttpPost]
    public async Task<IActionResult> Delete(int id, CancellationToken ct)
    {
        Flash(await _customers.DeleteAsync(id, ct), "Customer deleted successfully.");
        return RedirectToAction(nameof(Index));
    }
}
