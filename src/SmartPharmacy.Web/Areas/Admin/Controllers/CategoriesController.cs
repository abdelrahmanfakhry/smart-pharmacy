using Microsoft.AspNetCore.Mvc;
using SmartPharmacy.Business.Interfaces;
using SmartPharmacy.Core.Interfaces;
using SmartPharmacy.Web.ViewModels;

namespace SmartPharmacy.Web.Areas.Admin.Controllers;

/// <summary>Store categories (admin_pages/categories.php).</summary>
public sealed class CategoriesController : AdminAreaController
{
    private readonly ICategoryService _categories;
    private readonly IFileStorage _files;

    public CategoriesController(ICategoryService categories, IFileStorage files)
    {
        _categories = categories;
        _files = files;
    }

    public async Task<IActionResult> Index(string? search, CancellationToken ct)
    {
        ViewData["Search"] = search;
        return View(await _categories.ListAsync(search, ct));
    }

    [HttpGet]
    public IActionResult Create() => View("Form", new CategoryFormViewModel());

    [HttpPost]
    public async Task<IActionResult> Create(CategoryFormViewModel model, CancellationToken ct)
    {
        if (!ModelState.IsValid) return View("Form", model);
        var image = await SaveImageAsync(model, ct);
        if (!ModelState.IsValid) return View("Form", model);

        var result = await _categories.CreateAsync(model.ToInput(image), ct);
        if (!result.Succeeded)
        {
            _files.DeleteIfUploaded(image);
            AddErrors(result);
            return View("Form", model);
        }
        Success("Category added successfully.");
        return RedirectToAction(nameof(Index));
    }

    [HttpGet]
    public async Task<IActionResult> Edit(int id, CancellationToken ct)
    {
        var category = await _categories.GetAsync(id, ct);
        return category is null ? NotFound() : View("Form", CategoryFormViewModel.From(category));
    }

    [HttpPost]
    public async Task<IActionResult> Edit(int id, CategoryFormViewModel model, CancellationToken ct)
    {
        var current = await _categories.GetAsync(id, ct);
        if (current is null) return NotFound();
        model.Id = id;
        model.ProductCount = current.ProductCount;
        if (!ModelState.IsValid) return View("Form", model);

        var image = await SaveImageAsync(model, ct);
        if (!ModelState.IsValid) return View("Form", model);

        var result = await _categories.UpdateAsync(id, model.ToInput(image), ct);
        if (!result.Succeeded)
        {
            _files.DeleteIfUploaded(image);
            AddErrors(result);
            return View("Form", model);
        }
        if (image is not null && current.ImagePath != image) _files.DeleteIfUploaded(current.ImagePath);
        Success("Category updated successfully.");
        return RedirectToAction(nameof(Index));
    }

    [HttpPost]
    public async Task<IActionResult> SetActive(int id, bool isActive, CancellationToken ct)
    {
        Flash(await _categories.SetActiveAsync(id, isActive, ct), "Category visibility updated successfully.");
        return RedirectToAction(nameof(Index));
    }

    [HttpPost]
    public async Task<IActionResult> Delete(int id, CancellationToken ct)
    {
        var current = await _categories.GetAsync(id, ct);
        var result = await _categories.DeleteAsync(id, ct);
        if (result.Succeeded) _files.DeleteIfUploaded(current?.ImagePath);
        Flash(result, "Category deleted successfully.");
        return RedirectToAction(nameof(Index));
    }

    private async Task<string?> SaveImageAsync(CategoryFormViewModel model, CancellationToken ct)
    {
        if (model.Image is not { Length: > 0 } file) return null;
        await using var stream = file.OpenReadStream();
        var saved = await _files.SaveImageAsync(stream, file.FileName, file.Length, "categories", ct);
        if (!saved.Succeeded) ModelState.AddModelError(nameof(model.Image), saved.Error!);
        return saved.Value;
    }
}
