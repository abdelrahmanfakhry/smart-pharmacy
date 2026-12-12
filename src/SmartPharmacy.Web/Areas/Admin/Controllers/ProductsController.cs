using Microsoft.AspNetCore.Mvc;
using SmartPharmacy.Business.Interfaces;
using SmartPharmacy.Core.Common;
using SmartPharmacy.Core.Models;
using SmartPharmacy.Web.Infrastructure;
using SmartPharmacy.Web.Security;
using SmartPharmacy.Web.ViewModels;

namespace SmartPharmacy.Web.Areas.Admin.Controllers;

/// <summary>All products across pharmacies (admin_pages/products.php) with stock adjustment and history.</summary>
public sealed class ProductsController : AdminAreaController
{
    private readonly IInventoryService _inventory;
    private readonly ICategoryService _categories;
    private readonly IPharmacyService _pharmacies;
    private readonly ProductFormHandler _form;
    private readonly CurrentUser _user;

    public ProductsController(IInventoryService inventory, ICategoryService categories, IPharmacyService pharmacies, ProductFormHandler form, CurrentUser user)
    {
        _inventory = inventory;
        _categories = categories;
        _pharmacies = pharmacies;
        _form = form;
        _user = user;
    }

    public async Task<IActionResult> Index(string? search, int? categoryId, int? pharmacyId, string? stock, string? sort, bool desc = false, int page = 1, CancellationToken ct = default)
    {
        var query = new InventoryQuery(search, categoryId, stock, pharmacyId, sort, desc, page, 20);
        ViewData["ViewMode"] = "table";
        return View(new InventoryListViewModel
        {
            Products = await _inventory.ListAsync(query, ct),
            Summary = await _inventory.GetSummaryAsync(pharmacyId, ct),
            Categories = await _categories.ListAsync(null, ct),
            Query = query,
            ShowPharmacy = true,
            Pharmacies = (await _pharmacies.ListAsync(new ListQuery(PageSize: 100, Sort: "name"), ct)).Items.Where(p => !p.IsAdmin).ToList()
        });
    }

    [HttpGet]
    public async Task<IActionResult> Edit(int id, CancellationToken ct)
    {
        var product = await _inventory.GetForEditAsync(id, null, ct);
        if (product is null) return NotFound();
        var model = ProductFormViewModel.From(product);
        await _form.PopulateAsync(model, ct);
        return View("~/Areas/Pharmacy/Views/Inventory/ProductForm.cshtml", model);
    }

    [HttpPost]
    public async Task<IActionResult> Edit(int id, ProductFormViewModel model, CancellationToken ct)
    {
        var existing = await _inventory.GetForEditAsync(id, null, ct);
        if (existing is null) return NotFound();

        if (ModelState.IsValid)
        {
            var (input, newImage) = await _form.BuildInputAsync(model, ModelState, ct);
            if (input is not null)
            {
                var result = await _inventory.UpdateAsync(id, input, null, _user.Email, ct);
                if (result.Succeeded)
                {
                    Success("Product updated successfully.");
                    return RedirectToAction(nameof(Index));
                }
                _form.Discard(newImage);
                AddErrors(result);
            }
        }

        model.Id = id;
        model.Code = existing.Code;
        model.PharmacyName = existing.PharmacyName;
        model.CurrentImage = existing.ImagePath;
        await _form.PopulateAsync(model, ct);
        return View("~/Areas/Pharmacy/Views/Inventory/ProductForm.cshtml", model);
    }

    [HttpPost]
    public async Task<IActionResult> Delete(int id, CancellationToken ct)
    {
        Flash(await _inventory.DeleteAsync(id, null, ct), "Product deleted successfully.");
        return RedirectToAction(nameof(Index));
    }

    [HttpPost]
    public async Task<IActionResult> Adjust(StockAdjustmentViewModel model, CancellationToken ct)
    {
        if (!ModelState.IsValid) Error("Enter a valid quantity.");
        else Flash(await _inventory.AdjustStockAsync(model.ProductId, model.QuantityChange, model.Note, null, _user.Email, ct), "Stock updated.");
        return RedirectToLocal(model.ReturnUrl, Url.Action(nameof(Index))!);
    }

    public async Task<IActionResult> History(int? productId, int page = 1, CancellationToken ct = default)
    {
        ProductEditDto? product = null;
        if (productId is not null)
        {
            product = await _inventory.GetForEditAsync(productId.Value, null, ct);
            if (product is null) return NotFound();
        }
        return View("~/Areas/Pharmacy/Views/Inventory/History.cshtml", new StockHistoryViewModel
        {
            Product = product,
            Movements = await _inventory.GetMovementsAsync(null, productId, page, 25, ct)
        });
    }
}
