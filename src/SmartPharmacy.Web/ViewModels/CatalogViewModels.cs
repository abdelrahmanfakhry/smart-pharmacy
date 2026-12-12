using SmartPharmacy.Core.Common;
using SmartPharmacy.Core.Models;

namespace SmartPharmacy.Web.ViewModels;

public sealed class ShopHomeViewModel
{
    public required string CustomerName { get; init; }
    public required IReadOnlyList<CategoryDto> Categories { get; init; }
    public required IReadOnlyList<ProductCardDto> Featured { get; init; }
    public required IReadOnlyList<ArticleDto> Articles { get; init; }
    public required IReadOnlyList<OrderSummaryDto> RecentOrders { get; init; }
}

public sealed class ProductListViewModel
{
    public required PagedResult<ProductCardDto> Products { get; init; }
    public required IReadOnlyList<CategoryDto> Categories { get; init; }
    public CategoryDto? SelectedCategory { get; init; }
    public string? Search { get; init; }
    public string? Sort { get; init; }
    public required IReadOnlyDictionary<int, int> CartQuantities { get; init; }
    public string Title => SelectedCategory?.Name ?? (string.IsNullOrWhiteSpace(Search) ? "All Products" : $"Results for “{Search}”");
}

public sealed class ProductDetailsViewModel
{
    public required ProductDetailDto Product { get; init; }
    public required IReadOnlyList<ProductCardDto> Alternatives { get; init; }
    public int InCart { get; init; }
    public required string BackUrl { get; init; }
    public required string BackText { get; init; }
}

public sealed class PharmacyFinderViewModel
{
    public string? City { get; init; }
    public required IReadOnlyList<PharmacyCardDto> Pharmacies { get; init; }
}

public sealed class PharmacyStoreViewModel
{
    public required PharmacyStoreDto Store { get; init; }
    public string? Search { get; init; }
    public string? Type { get; init; }
    public required IReadOnlyDictionary<int, int> CartQuantities { get; init; }
}

public sealed class SubstituteViewModel
{
    public string? Query { get; init; }
    public required IReadOnlyList<ProductCardDto> Results { get; init; }
}

public sealed class PredictorViewModel
{
    public string? MainSymptom { get; init; }
    public required IReadOnlyList<int> Selected { get; init; }
    public required PredictorState State { get; init; }
}

public sealed class OrderHistoryViewModel
{
    public required IReadOnlyList<OrderSummaryDto> Orders { get; init; }
    public long? JustPlaced { get; init; }
}
