using SmartPharmacy.Business.Interfaces;
using SmartPharmacy.Business.Mapping;
using SmartPharmacy.Business.Validation;
using SmartPharmacy.Core.Common;
using SmartPharmacy.Core.Entities;
using SmartPharmacy.Core.Interfaces;
using SmartPharmacy.Core.Models;

namespace SmartPharmacy.Business.Services;

/// <summary>Customer-facing catalogue: browsing, search, substitutes, pharmacy finder and stores.</summary>
public sealed class CatalogService : ICatalogService
{
    private readonly IUnitOfWork _uow;
    private readonly IQueryExecutor _q;

    public CatalogService(IUnitOfWork uow, IQueryExecutor q)
    {
        _uow = uow;
        _q = q;
    }

    /// <summary>Products from active (non-admin) pharmacies only.</summary>
    private IQueryable<Product> Listed() => _uow.Products.Query().Where(p => !p.Pharmacy.IsAdmin);

    public async Task<IReadOnlyList<ProductCardDto>> GetFeaturedAsync(int count, CancellationToken ct = default) =>
        // Same rule as the PHP home page: highest priced first, then by name.
        await _q.ToListAsync(Listed()
            .Where(p => p.StockQuantity > 0)
            .OrderByDescending(p => p.Price).ThenBy(p => p.Name)
            .Take(count)
            .Select(Projections.ProductCard), ct);

    public async Task<PagedResult<ProductCardDto>> BrowseAsync(string? categorySlug, string? search, string? sort, int page, int pageSize, CancellationToken ct = default)
    {
        var query = Listed();
        var slug = Guard.Clean(categorySlug);
        if (slug is not null) query = query.Where(p => p.Category != null && p.Category.Slug == slug);

        var s = Guard.Clean(search);
        if (s is not null)
        {
            // PHP search_products.php: name, company, category, type, pharmacy name.
            query = query.Where(p =>
                p.Name.Contains(s) || p.Company.Contains(s) || p.Form.Contains(s) || p.Pharmacy.Name.Contains(s)
                || (p.Category != null && (p.Category.Name.Contains(s) || p.Category.Slug.Contains(s)))
                || (p.ActiveIngredients != null && p.ActiveIngredients.Contains(s)));
        }

        query = sort switch
        {
            "price" => query.OrderBy(p => p.Price).ThenBy(p => p.Name),
            "price_desc" => query.OrderByDescending(p => p.Price).ThenBy(p => p.Name),
            "newest" => query.OrderByDescending(p => p.CreatedAt).ThenBy(p => p.Name),
            _ => query.OrderBy(p => p.Name)
        };

        page = Math.Max(1, page);
        var total = await _q.CountAsync(query, ct);
        var items = await _q.ToListAsync(query.Skip((page - 1) * pageSize).Take(pageSize).Select(Projections.ProductCard), ct);
        return new PagedResult<ProductCardDto>(items, total, page, pageSize);
    }

    public async Task<ProductDetailDto?> GetProductAsync(int id, CancellationToken ct = default)
    {
        var card = await _q.FirstOrDefaultAsync(Listed().Where(p => p.Id == id).Select(Projections.ProductCard), ct);
        if (card is null) return null;

        var extra = await _q.FirstOrDefaultAsync(_uow.Products.Query().Where(p => p.Id == id).Select(p => new
        {
            p.ActiveIngredients,
            p.Description,
            p.ManufactureDate,
            p.Pharmacy.Email,
            p.Pharmacy.Address,
            p.Pharmacy.ZipCode,
            p.Pharmacy.Phone,
            p.Pharmacy.MapsUrl,
            p.Pharmacy.Latitude,
            p.Pharmacy.Longitude
        }), ct);
        if (extra is null) return null;

        var directions = new Pharmacy { MapsUrl = extra.MapsUrl, Latitude = extra.Latitude, Longitude = extra.Longitude }.DirectionsUrl;
        return new ProductDetailDto(card, extra.ActiveIngredients, extra.Description, extra.ManufactureDate,
            extra.Email, extra.Address, extra.ZipCode, extra.Phone, directions);
    }

    public async Task<IReadOnlyList<ProductCardDto>> SubstituteSearchAsync(string query, CancellationToken ct = default)
    {
        var s = Guard.Clean(query);
        if (s is null) return Array.Empty<ProductCardDto>();

        // PHP substitute_search.php: name, chemicals or company, first 18 by name.
        return await _q.ToListAsync(Listed()
            .Where(p => p.Name.Contains(s) || p.Company.Contains(s) || (p.ActiveIngredients != null && p.ActiveIngredients.Contains(s)))
            .OrderBy(p => p.Name)
            .Take(18)
            .Select(Projections.ProductCard), ct);
    }

    public async Task<IReadOnlyList<ProductCardDto>> GetAlternativesAsync(int productId, int count, CancellationToken ct = default)
    {
        var ingredients = await _q.FirstOrDefaultAsync(_uow.Products.Query().Where(p => p.Id == productId).Select(p => p.ActiveIngredients), ct);
        var first = ingredients?.Split(',', StringSplitOptions.RemoveEmptyEntries | StringSplitOptions.TrimEntries).FirstOrDefault();
        if (string.IsNullOrWhiteSpace(first)) return Array.Empty<ProductCardDto>();

        return await _q.ToListAsync(Listed()
            .Where(p => p.Id != productId && p.ActiveIngredients != null && p.ActiveIngredients.Contains(first))
            .OrderBy(p => p.Price)
            .Take(count)
            .Select(Projections.ProductCard), ct);
    }

    public async Task<IReadOnlyList<PharmacyCardDto>> FindPharmaciesAsync(string? search, CancellationToken ct = default)
    {
        // The PHP finder also listed the admin account; admin accounts are excluded here.
        var query = _uow.Pharmacies.Query().Where(p => !p.IsAdmin);
        var s = Guard.Clean(search);
        if (s is not null) query = query.Where(p => (p.City != null && p.City.Contains(s)) || p.Name.Contains(s));
        query = query.OrderBy(p => p.City).ThenBy(p => p.Name);
        if (s is null) query = query.Take(50);

        var rows = await _q.ToListAsync(query.Select(p => new
        {
            p.Id, p.Code, p.Name, p.Email, p.Address, p.City, p.ZipCode, p.Phone, p.Latitude, p.Longitude, p.MapsUrl,
            Count = p.Products.Count
        }), ct);

        return rows.Select(r =>
        {
            var directions = new Pharmacy { MapsUrl = r.MapsUrl, Latitude = r.Latitude, Longitude = r.Longitude };
            var hasCoords = directions.HasCoordinates;
            return new PharmacyCardDto(r.Id, r.Code, r.Name, r.Email, r.Address, r.City, r.ZipCode, r.Phone,
                hasCoords ? r.Latitude : null, hasCoords ? r.Longitude : null, directions.DirectionsUrl, r.Count);
        }).ToList();
    }

    public async Task<PharmacyStoreDto?> GetPharmacyStoreAsync(string pharmacyCode, string? search, string? categorySlug, CancellationToken ct = default)
    {
        var all = await FindPharmacyCardAsync(pharmacyCode, ct);
        if (all is null) return null;

        var products = Listed().Where(p => p.PharmacyId == all.Id);
        var slug = Guard.Clean(categorySlug);
        if (slug is not null) products = products.Where(p => p.Category != null && p.Category.Slug == slug);
        var s = Guard.Clean(search);
        if (s is not null)
            products = products.Where(p => p.Name.Contains(s) || p.Company.Contains(s) || (p.Category != null && p.Category.Name.Contains(s)));

        var list = await _q.ToListAsync(products.OrderByDescending(p => p.Id).Select(Projections.ProductCard), ct);
        var latest = await _q.ToListAsync(Listed().Where(p => p.PharmacyId == all.Id).OrderByDescending(p => p.Id).Take(6).Select(Projections.ProductCard), ct);

        var categories = await _q.ToListAsync(_uow.Categories.Query()
            .Where(c => c.Products.Any(p => p.PharmacyId == all.Id))
            .OrderBy(c => c.SortOrder).ThenBy(c => c.Name)
            .Select(c => new CategoryDto(c.Id, c.Name, c.Slug, c.ImagePath ?? BusinessRules.DefaultImage,
                c.Description ?? BusinessRules.DefaultCategoryDescription, c.SortOrder, c.IsActive,
                c.Products.Count(p => p.PharmacyId == all.Id))), ct);

        return new PharmacyStoreDto(all, list, latest, categories);
    }

    public async Task<IReadOnlyList<ArticleDto>> GetArticlesAsync(int count, CancellationToken ct = default) =>
        await _q.ToListAsync(_uow.Articles.Query().OrderByDescending(a => a.CreatedAt).Take(count)
            .Select(a => new ArticleDto(a.Id, a.Title, a.Content, a.CreatedAt)), ct);

    private async Task<PharmacyCardDto?> FindPharmacyCardAsync(string code, CancellationToken ct)
    {
        var c = Guard.Clean(code);
        if (c is null) return null;
        var row = await _q.FirstOrDefaultAsync(_uow.Pharmacies.Query().Where(p => p.Code == c && !p.IsAdmin).Select(p => new
        {
            p.Id, p.Code, p.Name, p.Email, p.Address, p.City, p.ZipCode, p.Phone, p.Latitude, p.Longitude, p.MapsUrl,
            Count = p.Products.Count
        }), ct);
        if (row is null) return null;
        var helper = new Pharmacy { MapsUrl = row.MapsUrl, Latitude = row.Latitude, Longitude = row.Longitude };
        return new PharmacyCardDto(row.Id, row.Code, row.Name, row.Email, row.Address, row.City, row.ZipCode, row.Phone,
            helper.HasCoordinates ? row.Latitude : null, helper.HasCoordinates ? row.Longitude : null, helper.DirectionsUrl, row.Count);
    }
}
