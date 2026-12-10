using System.ComponentModel.DataAnnotations;
using Microsoft.AspNetCore.Mvc.Rendering;
using SmartPharmacy.Core.Common;
using SmartPharmacy.Core.Models;

namespace SmartPharmacy.Web.ViewModels;

public sealed class ProductFormViewModel : IValidatableObject
{
    public int? Id { get; set; }
    public string? Code { get; set; }
    public string? PharmacyName { get; set; }
    public string? CurrentImage { get; set; }

    [Required(ErrorMessage = "Medicine name is required."), StringLength(150), Display(Name = "Medicine name")]
    public string Name { get; set; } = string.Empty;

    [Required(ErrorMessage = "Pack size is required."), StringLength(100), Display(Name = "Pack size")]
    public string PackSize { get; set; } = string.Empty;

    [Range(0, 1_000_000), Display(Name = "Quantity in stock")]
    public int StockQuantity { get; set; }

    [Required(ErrorMessage = "Type is required."), StringLength(80), Display(Name = "Type / form")]
    public string Form { get; set; } = string.Empty;

    [Range(typeof(decimal), "0", "99999999", ErrorMessage = "Enter a valid price."), Display(Name = "Price (EGP)")]
    public decimal Price { get; set; }

    [Required(ErrorMessage = "Company is required."), StringLength(150)]
    public string Company { get; set; } = string.Empty;

    [StringLength(255), Display(Name = "Active ingredients")]
    public string? ActiveIngredients { get; set; }

    [StringLength(4000)]
    public string? Description { get; set; }

    [DataType(DataType.Date), Display(Name = "Manufacture date")]
    public DateOnly? ManufactureDate { get; set; }

    [DataType(DataType.Date), Display(Name = "Expiry date")]
    public DateOnly? ExpiryDate { get; set; }

    /// <summary>Category id, or "new" to create a category inline (as the PHP form allowed).</summary>
    [Required(ErrorMessage = "Please choose a category."), Display(Name = "Category")]
    public string? CategoryChoice { get; set; }

    [StringLength(120), Display(Name = "New category name")]
    public string? NewCategoryName { get; set; }

    [StringLength(255), Display(Name = "New category description")]
    public string? NewCategoryDescription { get; set; }

    [Display(Name = "Product image")]
    public IFormFile? Image { get; set; }

    public IEnumerable<SelectListItem> Categories { get; set; } = [];

    public const string NewCategoryValue = "new";

    public IEnumerable<ValidationResult> Validate(ValidationContext validationContext)
    {
        if (CategoryChoice == NewCategoryValue && string.IsNullOrWhiteSpace(NewCategoryName))
            yield return new ValidationResult("Please enter a category name.", [nameof(NewCategoryName)]);
        if (ManufactureDate is not null && ExpiryDate is not null && ExpiryDate <= ManufactureDate)
            yield return new ValidationResult("Expiry date must be after the manufacture date.", [nameof(ExpiryDate)]);
    }

    public static ProductFormViewModel From(ProductEditDto p) => new()
    {
        Id = p.Id, Code = p.Code, PharmacyName = p.PharmacyName, CurrentImage = p.ImagePath,
        Name = p.Name, PackSize = p.PackSize, StockQuantity = p.StockQuantity, Form = p.Form, Price = p.Price,
        Company = p.Company, ActiveIngredients = p.ActiveIngredients, Description = p.Description,
        ManufactureDate = p.ManufactureDate, ExpiryDate = p.ExpiryDate,
        CategoryChoice = p.CategoryId?.ToString(System.Globalization.CultureInfo.InvariantCulture)
    };

    public ProductInput ToInput(int? categoryId, string? imagePath) => new()
    {
        Name = Name ?? string.Empty, PackSize = PackSize ?? string.Empty, StockQuantity = StockQuantity, Form = Form ?? string.Empty,
        Price = Price, Company = Company ?? string.Empty, ActiveIngredients = ActiveIngredients, Description = Description,
        ManufactureDate = ManufactureDate, ExpiryDate = ExpiryDate, CategoryId = categoryId, ImagePath = imagePath
    };
}

public sealed class InventoryListViewModel
{
    public required PagedResult<ProductCardDto> Products { get; init; }
    public required InventorySummary Summary { get; init; }
    public required IReadOnlyList<CategoryDto> Categories { get; init; }
    public required InventoryQuery Query { get; init; }
    public bool ShowPharmacy { get; init; }
    public IReadOnlyList<PharmacyDto> Pharmacies { get; init; } = [];
}

public sealed class StockAdjustmentViewModel
{
    public int ProductId { get; set; }

    [Range(-1_000_000, 1_000_000), Display(Name = "Quantity change")]
    public int QuantityChange { get; set; }

    [StringLength(255)]
    public string? Note { get; set; }

    public string? ReturnUrl { get; set; }
}

public sealed class StockHistoryViewModel
{
    public required PagedResult<StockMovementDto> Movements { get; init; }
    public ProductEditDto? Product { get; init; }
}

public sealed class CategoryFormViewModel
{
    public int? Id { get; set; }
    public int ProductCount { get; set; }

    [Required, StringLength(120)] public string Name { get; set; } = string.Empty;
    [StringLength(120), Display(Name = "Slug (URL key)")] public string? Slug { get; set; }
    [StringLength(255)] public string? Description { get; set; }
    [StringLength(255), Display(Name = "Image path")] public string? ImagePath { get; set; }
    [Range(0, 10_000), Display(Name = "Sort order")] public int SortOrder { get; set; }
    [Display(Name = "Visible in the store")] public bool IsActive { get; set; } = true;
    [Display(Name = "Upload image")] public IFormFile? Image { get; set; }

    public static CategoryFormViewModel From(CategoryDto c) => new()
    {
        Id = c.Id, ProductCount = c.ProductCount, Name = c.Name, Slug = c.Slug, Description = c.Description,
        ImagePath = c.ImagePath, SortOrder = c.SortOrder, IsActive = c.IsActive
    };

    public CategoryInput ToInput(string? imagePath) =>
        new(Name ?? string.Empty, Slug, imagePath ?? ImagePath, Description, SortOrder, IsActive);
}
