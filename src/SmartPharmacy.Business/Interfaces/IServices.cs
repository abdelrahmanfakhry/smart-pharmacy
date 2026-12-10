using SmartPharmacy.Core.Common;
using SmartPharmacy.Core.Enums;
using SmartPharmacy.Core.Models;

namespace SmartPharmacy.Business.Interfaces;

public interface IAuthService
{
    Task<Result<AuthenticatedUser>> SignInCustomerAsync(string email, string password, CancellationToken ct = default);

    /// <summary>Pharmacy sign-in. Accounts flagged as admin are returned with the Admin role.</summary>
    Task<Result<AuthenticatedUser>> SignInPharmacyAsync(string email, string password, CancellationToken ct = default);

    Task<Result<AuthenticatedUser>> RegisterCustomerAsync(CustomerRegistration input, CancellationToken ct = default);
    Task<Result> ChangeCustomerPasswordAsync(int customerId, string currentPassword, string newPassword, CancellationToken ct = default);
    Task<Result> ChangePharmacyPasswordAsync(int pharmacyId, string currentPassword, string newPassword, CancellationToken ct = default);

    /// <summary>Re-reads the account so a deleted or demoted user loses access on their next request.</summary>
    Task<bool> IsStillValidAsync(AuthenticatedUser user, CancellationToken ct = default);
}

public interface ICategoryService
{
    Task<IReadOnlyList<CategoryDto>> GetActiveAsync(CancellationToken ct = default);
    Task<IReadOnlyList<CategoryDto>> ListAsync(string? search, CancellationToken ct = default);
    Task<CategoryDto?> GetBySlugAsync(string slug, CancellationToken ct = default);
    Task<CategoryDto?> GetAsync(int id, CancellationToken ct = default);
    Task<Result<CategoryDto>> CreateAsync(CategoryInput input, CancellationToken ct = default);
    Task<Result> UpdateAsync(int id, CategoryInput input, CancellationToken ct = default);
    Task<Result> DeleteAsync(int id, CancellationToken ct = default);
    Task<Result> SetActiveAsync(int id, bool isActive, CancellationToken ct = default);

    /// <summary>Used by the pharmacy "add medicine" form: returns the category with this slug, creating it if missing.</summary>
    Task<Result<CategoryDto>> GetOrCreateAsync(CategoryInput input, CancellationToken ct = default);
}

public interface ICatalogService
{
    Task<IReadOnlyList<ProductCardDto>> GetFeaturedAsync(int count, CancellationToken ct = default);
    Task<PagedResult<ProductCardDto>> BrowseAsync(string? categorySlug, string? search, string? sort, int page, int pageSize, CancellationToken ct = default);
    Task<ProductDetailDto?> GetProductAsync(int id, CancellationToken ct = default);
    Task<IReadOnlyList<ProductCardDto>> SubstituteSearchAsync(string query, CancellationToken ct = default);
    Task<IReadOnlyList<ProductCardDto>> GetAlternativesAsync(int productId, int count, CancellationToken ct = default);
    Task<IReadOnlyList<PharmacyCardDto>> FindPharmaciesAsync(string? search, CancellationToken ct = default);
    Task<PharmacyStoreDto?> GetPharmacyStoreAsync(string pharmacyCode, string? search, string? categorySlug, CancellationToken ct = default);
    Task<IReadOnlyList<ArticleDto>> GetArticlesAsync(int count, CancellationToken ct = default);
}

public interface ICartService
{
    Task<CartDto> GetCartAsync(CancellationToken ct = default);
    int CountUnits();
    Task<Result> AddAsync(int productId, int quantity = 1, CancellationToken ct = default);
    Task<Result> UpdateAsync(int productId, int quantity, CancellationToken ct = default);
    void Remove(int productId);
    void Clear();
}

public interface IOrderService
{
    Task<Result<long>> CheckoutCartAsync(int customerId, CancellationToken ct = default);
    Task<Result<long>> BuyNowAsync(int customerId, int productId, int quantity, CancellationToken ct = default);
    Task<IReadOnlyList<OrderSummaryDto>> GetCustomerOrdersAsync(int customerId, CancellationToken ct = default);
    Task<OrderSummaryDto?> GetCustomerOrderAsync(int customerId, long orderNumber, CancellationToken ct = default);

    /// <summary>Order lines for one pharmacy, or for all pharmacies when <paramref name="pharmacyId"/> is null (admin).</summary>
    Task<OrderLinesPage> GetOrderLinesAsync(OrderLineQuery query, int? pharmacyId, CancellationToken ct = default);

    Task<Result> UpdateLineStatusAsync(int lineId, OrderStatus status, int? pharmacyId, string performedBy, CancellationToken ct = default);
    Task<Result> DeleteLineAsync(int lineId, string performedBy, CancellationToken ct = default);
}

public interface IInventoryService
{
    Task<PagedResult<ProductCardDto>> ListAsync(InventoryQuery query, CancellationToken ct = default);
    Task<InventorySummary> GetSummaryAsync(int? pharmacyId, CancellationToken ct = default);
    Task<ProductEditDto?> GetForEditAsync(int productId, int? pharmacyId, CancellationToken ct = default);
    Task<Result<int>> CreateAsync(int pharmacyId, ProductInput input, string performedBy, CancellationToken ct = default);
    Task<Result> UpdateAsync(int productId, ProductInput input, int? pharmacyId, string performedBy, CancellationToken ct = default);
    Task<Result> AdjustStockAsync(int productId, int quantityChange, string? note, int? pharmacyId, string performedBy, CancellationToken ct = default);
    Task<Result> DeleteAsync(int productId, int? pharmacyId, CancellationToken ct = default);
    Task<PagedResult<StockMovementDto>> GetMovementsAsync(int? pharmacyId, int? productId, int page, int pageSize, CancellationToken ct = default);
    Task<IReadOnlyList<StockAlertDto>> GetLowStockAsync(int? pharmacyId, int count, CancellationToken ct = default);
    Task<IReadOnlyList<StockAlertDto>> GetExpiringAsync(int? pharmacyId, int withinDays, int count, CancellationToken ct = default);
}

public interface IPharmacyService
{
    Task<PharmacyDto?> GetAsync(int id, CancellationToken ct = default);
    Task<PagedResult<PharmacyDto>> ListAsync(ListQuery query, CancellationToken ct = default);
    Task<Result> UpdateOwnProfileAsync(int id, PharmacyInput input, CancellationToken ct = default);
    Task<Result<string>> CreateAsync(PharmacyInput input, CancellationToken ct = default);
    Task<Result> UpdateAsync(int id, PharmacyInput input, int actingAdminId, CancellationToken ct = default);
    Task<Result> SetAdminAsync(int id, bool isAdmin, int actingAdminId, CancellationToken ct = default);
    Task<Result> DeleteAsync(int id, int actingAdminId, CancellationToken ct = default);
}

public interface ICustomerService
{
    Task<CustomerProfileDto?> GetProfileAsync(int customerId, CancellationToken ct = default);
    Task<Result> UpdateProfileAsync(int customerId, CustomerProfileInput input, CancellationToken ct = default);
    Task<PagedResult<CustomerDto>> ListAsync(ListQuery query, CancellationToken ct = default);
    Task<CustomerDto?> GetAsync(int id, CancellationToken ct = default);
    Task<Result> UpdateAsync(int id, CustomerAdminInput input, CancellationToken ct = default);
    Task<Result> DeleteAsync(int id, CancellationToken ct = default);
}

public interface IDashboardService
{
    Task<PharmacyDashboardDto?> GetPharmacyDashboardAsync(int pharmacyId, CancellationToken ct = default);
    Task<AdminDashboardDto> GetAdminDashboardAsync(CancellationToken ct = default);
}

public interface IReportService
{
    Task<SalesReportDto> GetSalesReportAsync(SalesReportQuery query, CancellationToken ct = default);
    Task<IReadOnlyList<InventoryReportRow>> GetInventoryReportAsync(int? pharmacyId, bool expiringOnly, CancellationToken ct = default);
    string ToCsv(SalesReportDto report, string title);
    string ToCsv(IReadOnlyList<InventoryReportRow> rows, string title);
}

public interface IDiseasePredictorService
{
    Task<PredictorState> EvaluateAsync(string? mainSymptom, IReadOnlyCollection<int> symptomIds, CancellationToken ct = default);
}
