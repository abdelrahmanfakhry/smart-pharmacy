using SmartPharmacy.Business.Interfaces;
using SmartPharmacy.Business.Mapping;
using SmartPharmacy.Business.Validation;
using SmartPharmacy.Core.Common;
using SmartPharmacy.Core.Entities;
using SmartPharmacy.Core.Enums;
using SmartPharmacy.Core.Interfaces;
using SmartPharmacy.Core.Models;

namespace SmartPharmacy.Business.Services;

/// <summary>
/// Products and stock. Every method takes an optional pharmacy scope: a pharmacy user always passes
/// its own id (so it can never read or change another pharmacy's products); the admin passes null.
/// </summary>
public sealed class InventoryService : IInventoryService
{
    private readonly IUnitOfWork _uow;
    private readonly IQueryExecutor _q;
    private readonly IClock _clock;
    private readonly IFileStorage _files;

    public InventoryService(IUnitOfWork uow, IQueryExecutor q, IClock clock, IFileStorage files)
    {
        _uow = uow;
        _q = q;
        _clock = clock;
        _files = files;
    }

    private DateOnly Today => DateOnly.FromDateTime(_clock.UtcNow);

    private IQueryable<Product> Scoped(int? pharmacyId, bool tracked = false)
    {
        var q = tracked ? _uow.Products.QueryTracked() : _uow.Products.Query();
        return pharmacyId is null ? q : q.Where(p => p.PharmacyId == pharmacyId);
    }

    public async Task<PagedResult<ProductCardDto>> ListAsync(InventoryQuery query, CancellationToken ct = default)
    {
        var q = Scoped(query.PharmacyId);
        var s = Guard.Clean(query.Search);
        if (s is not null)
        {
            q = q.Where(p => p.Name.Contains(s) || p.Company.Contains(s) || p.Code.Contains(s) || p.Form.Contains(s)
                             || (p.Category != null && p.Category.Name.Contains(s))
                             || (p.ActiveIngredients != null && p.ActiveIngredients.Contains(s))
                             || p.Pharmacy.Name.Contains(s) || p.Pharmacy.Code.Contains(s));
        }
        if (query.CategoryId is not null) q = q.Where(p => p.CategoryId == query.CategoryId);

        var today = Today;
        var soon = today.AddDays(BusinessRules.ExpiryWarningDays);
        q = query.StockFilter switch
        {
            "low" => q.Where(p => p.StockQuantity > 0 && p.StockQuantity <= BusinessRules.LowStockThreshold),
            "out" => q.Where(p => p.StockQuantity == 0),
            "expiring" => q.Where(p => p.ExpiryDate != null && p.ExpiryDate >= today && p.ExpiryDate <= soon),
            "expired" => q.Where(p => p.ExpiryDate != null && p.ExpiryDate < today),
            _ => q
        };

        q = (query.Sort, query.Descending) switch
        {
            ("price", false) => q.OrderBy(p => p.Price),
            ("price", true) => q.OrderByDescending(p => p.Price),
            ("stock", false) => q.OrderBy(p => p.StockQuantity).ThenBy(p => p.Name),
            ("stock", true) => q.OrderByDescending(p => p.StockQuantity).ThenBy(p => p.Name),
            ("expiry", false) => q.OrderBy(p => p.ExpiryDate == null).ThenBy(p => p.ExpiryDate),
            ("expiry", true) => q.OrderByDescending(p => p.ExpiryDate),
            ("code", false) => q.OrderBy(p => p.Id),
            ("code", true) => q.OrderByDescending(p => p.Id),
            ("name", true) => q.OrderByDescending(p => p.Name),
            _ => q.OrderBy(p => p.Name)
        };

        var page = Math.Max(1, query.Page);
        var size = query.PageSize is < 5 or > 100 ? 20 : query.PageSize;
        var total = await _q.CountAsync(q, ct);
        var items = await _q.ToListAsync(q.Skip((page - 1) * size).Take(size).Select(Projections.ProductCard), ct);
        return new PagedResult<ProductCardDto>(items, total, page, size);
    }

    public async Task<InventorySummary> GetSummaryAsync(int? pharmacyId, CancellationToken ct = default)
    {
        var q = Scoped(pharmacyId);
        var today = Today;
        var soon = today.AddDays(BusinessRules.ExpiryWarningDays);

        var products = await _q.CountAsync(q, ct);
        var units = await _q.SumAsync(q.Select(p => p.StockQuantity), ct);
        var low = await _q.CountAsync(q.Where(p => p.StockQuantity <= BusinessRules.LowStockThreshold), ct);
        var outOfStock = await _q.CountAsync(q.Where(p => p.StockQuantity == 0), ct);
        var expiring = await _q.CountAsync(q.Where(p => p.ExpiryDate != null && p.ExpiryDate >= today && p.ExpiryDate <= soon), ct);
        var expired = await _q.CountAsync(q.Where(p => p.ExpiryDate != null && p.ExpiryDate < today), ct);
        var value = await _q.SumAsync(q.Select(p => p.Price * p.StockQuantity), ct);
        return new InventorySummary(products, units, low, outOfStock, expiring, expired, value);
    }

    public Task<ProductEditDto?> GetForEditAsync(int productId, int? pharmacyId, CancellationToken ct = default) =>
        _q.FirstOrDefaultAsync(Scoped(pharmacyId).Where(p => p.Id == productId).Select(p => new ProductEditDto(
            p.Id, p.Code, p.PharmacyId, p.Pharmacy.Name, p.Name, p.PackSize, p.StockQuantity, p.Form, p.Price, p.Company,
            p.ActiveIngredients, p.Description, p.ManufactureDate, p.ExpiryDate, p.CategoryId,
            p.ImagePath ?? BusinessRules.DefaultImage)), ct);

    public async Task<Result<int>> CreateAsync(int pharmacyId, ProductInput input, string performedBy, CancellationToken ct = default)
    {
        var errors = await ValidateAsync(input, ct);
        if (errors.Count > 0) return Result<int>.Failure(errors.ToArray());

        if (!await _q.AnyAsync(_uow.Pharmacies.Query().Where(p => p.Id == pharmacyId && !p.IsAdmin), ct))
            return Result<int>.Failure("Pharmacy account not found.");

        var now = _clock.UtcNow;
        var product = new Product { Code = await NextCodeAsync(ct), PharmacyId = pharmacyId, CreatedAt = now };
        Apply(product, input);
        if (input.ImagePath is not null) product.ImagePath = input.ImagePath;
        _uow.Products.Add(product);

        if (product.StockQuantity > 0)
        {
            _uow.StockMovements.Add(new StockMovement
            {
                Product = product,
                QuantityChange = product.StockQuantity,
                BalanceAfter = product.StockQuantity,
                Type = StockMovementType.InitialStock,
                Note = "Opening stock",
                PerformedBy = performedBy,
                CreatedAt = now
            });
        }

        for (var attempt = 0; ; attempt++)
        {
            try
            {
                await _uow.SaveChangesAsync(ct);
                return Result<int>.Success(product.Id);
            }
            catch (Exception ex) when (_uow.IsUniqueConstraintViolation(ex) && attempt < 3)
            {
                // Another product took the same code at the same moment: pick the next one and retry.
                product.Code = "m" + (int.Parse(product.Code.AsSpan(1)) + 1 + attempt);
            }
        }
    }

    public async Task<Result> UpdateAsync(int productId, ProductInput input, int? pharmacyId, string performedBy, CancellationToken ct = default)
    {
        var errors = await ValidateAsync(input, ct);
        if (errors.Count > 0) return Result.Failure(errors);

        var product = await _q.FirstOrDefaultAsync(Scoped(pharmacyId, tracked: true).Where(p => p.Id == productId), ct);
        if (product is null) return Result.Failure("Product record was not found.");

        var now = _clock.UtcNow;
        var oldStock = product.StockQuantity;
        var oldImage = product.ImagePath;
        Apply(product, input);
        if (input.ImagePath is not null) product.ImagePath = input.ImagePath;
        product.UpdatedAt = now;

        if (product.StockQuantity != oldStock)
        {
            _uow.StockMovements.Add(new StockMovement
            {
                ProductId = product.Id,
                QuantityChange = product.StockQuantity - oldStock,
                BalanceAfter = product.StockQuantity,
                Type = StockMovementType.ProductEdit,
                Note = "Quantity edited on the product form",
                PerformedBy = performedBy,
                CreatedAt = now
            });
        }

        try
        {
            await _uow.SaveChangesAsync(ct);
        }
        catch (Exception ex) when (_uow.IsConcurrencyConflict(ex))
        {
            return Result.Failure("This product was changed (for example by a new order) while you were editing. Reload and try again.");
        }

        if (input.ImagePath is not null && oldImage != input.ImagePath) _files.DeleteIfUploaded(oldImage);
        return Result.Success();
    }

    public async Task<Result> AdjustStockAsync(int productId, int quantityChange, string? note, int? pharmacyId, string performedBy, CancellationToken ct = default)
    {
        if (quantityChange == 0) return Result.Failure("Enter a quantity to add or remove.");
        if (Math.Abs(quantityChange) > 1_000_000) return Result.Failure("Quantity change is too large.");

        var product = await _q.FirstOrDefaultAsync(Scoped(pharmacyId, tracked: true).Where(p => p.Id == productId), ct);
        if (product is null) return Result.Failure("Product record was not found.");
        if (product.StockQuantity + quantityChange < 0)
            return Result.Failure($"Cannot remove {-quantityChange} unit(s); only {product.StockQuantity} in stock.");

        var now = _clock.UtcNow;
        product.StockQuantity += quantityChange;
        product.UpdatedAt = now;
        _uow.StockMovements.Add(new StockMovement
        {
            ProductId = product.Id,
            QuantityChange = quantityChange,
            BalanceAfter = product.StockQuantity,
            Type = StockMovementType.ManualAdjustment,
            Note = Truncate(Guard.Clean(note), 255),
            PerformedBy = performedBy,
            CreatedAt = now
        });

        try
        {
            await _uow.SaveChangesAsync(ct);
            return Result.Success();
        }
        catch (Exception ex) when (_uow.IsConcurrencyConflict(ex))
        {
            return Result.Failure("Stock changed at the same time (for example a new order). Reload and try again.");
        }
    }

    public async Task<Result> DeleteAsync(int productId, int? pharmacyId, CancellationToken ct = default)
    {
        var product = await _q.FirstOrDefaultAsync(Scoped(pharmacyId, tracked: true).Where(p => p.Id == productId), ct);
        if (product is null) return Result.Failure("Product record was not found.");

        var image = product.ImagePath;
        _uow.Products.Remove(product); // order lines keep their name/price; their product link is cleared
        await _uow.SaveChangesAsync(ct);
        _files.DeleteIfUploaded(image);
        return Result.Success();
    }

    public async Task<PagedResult<StockMovementDto>> GetMovementsAsync(int? pharmacyId, int? productId, int page, int pageSize, CancellationToken ct = default)
    {
        var q = _uow.StockMovements.Query();
        if (pharmacyId is not null) q = q.Where(m => m.Product.PharmacyId == pharmacyId);
        if (productId is not null) q = q.Where(m => m.ProductId == productId);
        q = q.OrderByDescending(m => m.CreatedAt).ThenByDescending(m => m.Id);

        page = Math.Max(1, page);
        var total = await _q.CountAsync(q, ct);
        var items = await _q.ToListAsync(q.Skip((page - 1) * pageSize).Take(pageSize).Select(m => new StockMovementDto(
            m.Id, m.CreatedAt, m.QuantityChange, m.BalanceAfter, m.Type, m.Note, m.PerformedBy, m.Product.Name, m.Product.Code)), ct);
        return new PagedResult<StockMovementDto>(items, total, page, pageSize);
    }

    public async Task<IReadOnlyList<StockAlertDto>> GetLowStockAsync(int? pharmacyId, int count, CancellationToken ct = default) =>
        await _q.ToListAsync(Scoped(pharmacyId)
            .Where(p => p.StockQuantity <= BusinessRules.LowStockThreshold)
            .OrderBy(p => p.StockQuantity).ThenBy(p => p.Name)
            .Take(count)
            .Select(Projections.StockAlert), ct);

    public async Task<IReadOnlyList<StockAlertDto>> GetExpiringAsync(int? pharmacyId, int withinDays, int count, CancellationToken ct = default)
    {
        var limit = Today.AddDays(withinDays);
        return await _q.ToListAsync(Scoped(pharmacyId)
            .Where(p => p.ExpiryDate != null && p.ExpiryDate <= limit)
            .OrderBy(p => p.ExpiryDate)
            .Take(count)
            .Select(Projections.StockAlert), ct);
    }

    // ------------------------------------------------------------------ helpers

    private static string? Truncate(string? value, int max) => value is null || value.Length <= max ? value : value[..max];

    private static void Apply(Product p, ProductInput i)
    {
        p.Name = Guard.Required(i.Name);
        p.PackSize = Guard.Required(i.PackSize);
        p.StockQuantity = i.StockQuantity;
        p.Form = Guard.Required(i.Form);
        p.Price = decimal.Round(i.Price, 2);
        p.Company = Guard.Required(i.Company);
        p.ActiveIngredients = Guard.Clean(i.ActiveIngredients);
        p.Description = Guard.Clean(i.Description);
        p.ManufactureDate = i.ManufactureDate;
        p.ExpiryDate = i.ExpiryDate;
        p.CategoryId = i.CategoryId;
    }

    private async Task<List<string>> ValidateAsync(ProductInput i, CancellationToken ct)
    {
        var errors = new List<string>();
        if (string.IsNullOrWhiteSpace(i.Name) || string.IsNullOrWhiteSpace(i.PackSize) || string.IsNullOrWhiteSpace(i.Form)
            || string.IsNullOrWhiteSpace(i.Company) || i.CategoryId is null)
            errors.Add("Please fill all required fields.");
        if (i.StockQuantity < 0) errors.Add("Quantity cannot be negative.");
        if (i.Price < 0) errors.Add("Price cannot be negative.");
        if (i.Price > 99_999_999m) errors.Add("Price is too large.");
        if (i.ManufactureDate is not null && i.ManufactureDate > Today) errors.Add("Manufacture date cannot be in the future.");
        if (i.ManufactureDate is not null && i.ExpiryDate is not null && i.ExpiryDate <= i.ManufactureDate)
            errors.Add("Expiry date must be after the manufacture date.");
        Guard.MaxLength(errors, i.Name?.Trim(), 150, "Medicine name");
        Guard.MaxLength(errors, i.PackSize?.Trim(), 100, "Pack size");
        Guard.MaxLength(errors, i.Form?.Trim(), 80, "Type");
        Guard.MaxLength(errors, i.Company?.Trim(), 150, "Company");
        Guard.MaxLength(errors, i.ActiveIngredients?.Trim(), 255, "Active ingredients");
        Guard.MaxLength(errors, i.Description?.Trim(), 4000, "Description");

        if (i.CategoryId is not null && !await _q.AnyAsync(_uow.Categories.Query().Where(c => c.Id == i.CategoryId), ct))
            errors.Add("Please choose a valid category.");
        return errors;
    }

    /// <summary>Same rule as the PHP trigger: "m" + (highest numeric code, at least 100) + 1.</summary>
    private async Task<string> NextCodeAsync(CancellationToken ct)
    {
        var codes = await _q.ToListAsync(_uow.Products.Query().Where(p => p.Code.StartsWith("m")).Select(p => p.Code), ct);
        var max = codes.Select(c => int.TryParse(c.AsSpan(1), out var n) ? n : 0).DefaultIfEmpty(0).Max();
        return "m" + (Math.Max(max, 100) + 1);
    }
}
