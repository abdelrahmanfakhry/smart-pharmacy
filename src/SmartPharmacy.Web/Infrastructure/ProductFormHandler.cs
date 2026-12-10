using System.Globalization;
using Microsoft.AspNetCore.Mvc.ModelBinding;
using Microsoft.AspNetCore.Mvc.Rendering;
using SmartPharmacy.Business.Interfaces;
using SmartPharmacy.Core.Common;
using SmartPharmacy.Core.Interfaces;
using SmartPharmacy.Core.Models;
using SmartPharmacy.Web.ViewModels;

namespace SmartPharmacy.Web.Infrastructure;

/// <summary>
/// Shared logic for the product form used by the pharmacy panel and the admin area:
/// category list, inline "new category", and image upload.
/// </summary>
public sealed class ProductFormHandler
{
    private readonly ICategoryService _categories;
    private readonly IFileStorage _files;

    public ProductFormHandler(ICategoryService categories, IFileStorage files)
    {
        _categories = categories;
        _files = files;
    }

    public async Task PopulateAsync(ProductFormViewModel model, CancellationToken ct)
    {
        var categories = await _categories.ListAsync(null, ct);
        model.Categories = categories
            .Select(c => new SelectListItem(c.IsActive ? c.Name : $"{c.Name} (hidden)", c.Id.ToString(CultureInfo.InvariantCulture)))
            .Append(new SelectListItem("+ Create a new category…", ProductFormViewModel.NewCategoryValue))
            .ToList();
    }

    /// <summary>
    /// Resolves the category (creating it if requested) and stores the uploaded image.
    /// Returns the ProductInput, or null with errors added to ModelState.
    /// </summary>
    public async Task<(ProductInput? Input, string? NewImage)> BuildInputAsync(ProductFormViewModel model, ModelStateDictionary modelState, CancellationToken ct)
    {
        int? categoryId = null;
        if (model.CategoryChoice == ProductFormViewModel.NewCategoryValue)
        {
            var created = await _categories.GetOrCreateAsync(new CategoryInput(model.NewCategoryName ?? string.Empty, null, null, model.NewCategoryDescription, 0, true), ct);
            if (!created.Succeeded)
            {
                foreach (var e in created.Errors) modelState.AddModelError(nameof(model.NewCategoryName), e);
                return (null, null);
            }
            categoryId = created.Value!.Id;
            model.CategoryChoice = categoryId.Value.ToString(CultureInfo.InvariantCulture);
        }
        else if (int.TryParse(model.CategoryChoice, NumberStyles.None, CultureInfo.InvariantCulture, out var id))
        {
            categoryId = id;
        }
        else
        {
            modelState.AddModelError(nameof(model.CategoryChoice), "Please choose a category.");
            return (null, null);
        }

        string? imagePath = null;
        if (model.Image is { Length: > 0 } file)
        {
            await using var stream = file.OpenReadStream();
            var saved = await _files.SaveImageAsync(stream, file.FileName, file.Length, "products", ct);
            if (!saved.Succeeded)
            {
                modelState.AddModelError(nameof(model.Image), saved.Error!);
                return (null, null);
            }
            imagePath = saved.Value;
        }

        return (model.ToInput(categoryId, imagePath), imagePath);
    }

    /// <summary>Removes an image saved for a form that then failed validation.</summary>
    public void Discard(string? newImage) => _files.DeleteIfUploaded(newImage);

    public static void AddErrors(ModelStateDictionary modelState, Result result)
    {
        foreach (var e in result.Errors) modelState.AddModelError(string.Empty, e);
    }
}
