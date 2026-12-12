using Microsoft.AspNetCore.Mvc;
using SmartPharmacy.Business.Interfaces;
using SmartPharmacy.Core.Models;
using SmartPharmacy.Web.Infrastructure;
using SmartPharmacy.Web.Security;
using SmartPharmacy.Web.ViewModels;

namespace SmartPharmacy.Web.Areas.Pharmacy.Controllers;

/// <summary>Medicines and stock (inventory.php, display.php, insert.php, update.php) plus stock adjustments and history.</summary>
public sealed class InventoryController : PharmacyAreaController
{
    private readonly IInventoryService _inventory;
    private readonly ICategoryService _categories;
    private readonly ProductFormHandler _form;
    private readonly CurrentUser _user;

    public InventoryController(IInventoryService inventory, ICategoryService categories, ProductFormHandler form, CurrentUser user)
    {
        _inventory = inventory;
        _categories = categories;
        _form = form;
        _user = user;
    }

    public async Task<IActionResult> Index(string? search, int? categoryId, string? stock, string? sort, bool desc = false, int page = 1, string view = "table", CancellationToken ct = default)
    {
        var query = new InventoryQuery(search, categoryId, stock, _user.Id, sort, desc, page, view == "grid" ? 24 : 20);
        ViewData["ViewMode"] = view == "grid" ? "grid" : "table";
        return View(new InventoryListViewModel
        {
            Products = await _inventory.ListAsync(query, ct),
            Summary = await _inventory.GetSummaryAsync(_user.Id, ct),
            Categories = await _categories.ListAsync(null, ct),
            Query = query
        });
    }

    /// <summary>The PHP "Display" gallery page is the grid view of the inventory.</summary>
    public IActionResult Gallery() => RedirectToAction(nameof(Index), new { view = "grid" });

    [HttpGet]
    public async Task<IActionResult> Create(CancellationToken ct)
    {
        var model = new ProductFormViewModel();
        await _form.PopulateAsync(model, ct);
        return View("ProductForm", model);
    }

    [HttpPost]
    public async Task<IActionResult> Create(ProductFormViewModel model, CancellationToken ct)
    {
        if (ModelState.IsValid)
        {
            var (input, newImage) = await _form.BuildInputAsync(model, ModelState, ct);
            if (input is not null)
            {
                var result = await _inventory.CreateAsync(_user.Id, input, _user.Email, ct);
                if (result.Succeeded)
                {
                    Success("Medicine added successfully.");
                    return RedirectToAction(nameof(Index));
                }
                _form.Discard(newImage);
                AddErrors(result);
            }
        }

        await _form.PopulateAsync(model, ct);
        return View("ProductForm", model);
    }

    [HttpGet]
    public async Task<IActionResult> Edit(int id, CancellationToken ct)
    {
        var product = await _inventory.GetForEditAsync(id, _user.Id, ct);
        if (product is null) return NotFound();
        var model = ProductFormViewModel.From(product);
        await _form.PopulateAsync(model, ct);
        return View("ProductForm", model);
    }

    [HttpPost]
    public async Task<IActionResult> Edit(int id, ProductFormViewModel model, CancellationToken ct)
    {
        var existing = await _inventory.GetForEditAsync(id, _user.Id, ct);
        if (existing is null) return NotFound();

        if (ModelState.IsValid)
        {
            var (input, newImage) = await _form.BuildInputAsync(model, ModelState, ct);
            if (input is not null)
            {
                var result = await _inventory.UpdateAsync(id, input, _user.Id, _user.Email, ct);
                if (result.Succeeded)
                {
                    Success("Medicine updated successfully.");
                    return RedirectToAction(nameof(Edit), new { id });
                }
                _form.Discard(newImage);
                AddErrors(result);
            }
        }

        model.Id = id;
        model.Code = existing.Code;
        model.CurrentImage = existing.ImagePath;
        await _form.PopulateAsync(model, ct);
        return View("ProductForm", model);
    }

    [HttpPost]
    public async Task<IActionResult> Delete(int id, CancellationToken ct)
    {
        Flash(await _inventory.DeleteAsync(id, _user.Id, ct), "Product deleted successfully.");
        return RedirectToAction(nameof(Index));
    }

    [HttpPost]
    public async Task<IActionResult> Adjust(StockAdjustmentViewModel model, CancellationToken ct)
    {
        if (!ModelState.IsValid) Error("Enter a valid quantity.");
        else Flash(await _inventory.AdjustStockAsync(model.ProductId, model.QuantityChange, model.Note, _user.Id, _user.Email, ct), "Stock updated.");
        return RedirectToLocal(model.ReturnUrl, Url.Action(nameof(Index))!);
    }

    public async Task<IActionResult> History(int? productId, int page = 1, CancellationToken ct = default)
    {
        ProductEditDto? product = null;
        if (productId is not null)
        {
            product = await _inventory.GetForEditAsync(productId.Value, _user.Id, ct);
            if (product is null) return NotFound();
        }
        return View(new StockHistoryViewModel
        {
            Product = product,
            Movements = await _inventory.GetMovementsAsync(_user.Id, productId, page, 25, ct)
        });
    }
}
