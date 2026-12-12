using SmartPharmacy.Business.Interfaces;
using SmartPharmacy.Core.Common;
using SmartPharmacy.Core.Interfaces;
using SmartPharmacy.Core.Models;

namespace SmartPharmacy.Business.Services;

/// <summary>
/// Shopping cart. Only product ids and quantities are kept in the session; names, prices and
/// stock are always re-read from the database, so a tampered or stale cart cannot change a price.
/// </summary>
public sealed class CartService : ICartService
{
    private const int MaxQuantityPerLine = 999;

    private readonly ICartStore _store;
    private readonly IUnitOfWork _uow;
    private readonly IQueryExecutor _q;

    public CartService(ICartStore store, IUnitOfWork uow, IQueryExecutor q)
    {
        _store = store;
        _uow = uow;
        _q = q;
    }

    public int CountUnits() => _store.GetLines().Values.Sum();

    public async Task<CartDto> GetCartAsync(CancellationToken ct = default)
    {
        var lines = _store.GetLines();
        if (lines.Count == 0) return new CartDto(Array.Empty<CartLineDto>());

        var ids = lines.Keys.ToList();
        var products = await _q.ToListAsync(_uow.Products.Query()
            .Where(p => ids.Contains(p.Id) && !p.Pharmacy.IsAdmin)
            .Select(p => new
            {
                p.Id, p.Name, p.Company, Category = p.Category != null ? p.Category.Name : null,
                Image = p.ImagePath ?? BusinessRules.DefaultImage, Pharmacy = p.Pharmacy.Name, p.Price, p.StockQuantity
            }), ct);

        // Drop lines whose product was deleted since it was added.
        if (products.Count != lines.Count)
            _store.SetLines(lines.Where(l => products.Any(p => p.Id == l.Key)).ToDictionary(l => l.Key, l => l.Value));

        var result = products
            .Select(p => new CartLineDto(p.Id, p.Name, p.Company, p.Category, p.Image, p.Pharmacy, p.Price, lines[p.Id], p.StockQuantity))
            .OrderBy(l => l.Name)
            .ToList();
        return new CartDto(result);
    }

    public async Task<Result> AddAsync(int productId, int quantity = 1, CancellationToken ct = default)
    {
        if (quantity < 1) quantity = 1;
        var product = await _q.FirstOrDefaultAsync(_uow.Products.Query()
            .Where(p => p.Id == productId && !p.Pharmacy.IsAdmin)
            .Select(p => new { p.Name, p.StockQuantity }), ct);
        if (product is null) return Result.Failure("This product could not be found.");
        if (product.StockQuantity <= 0) return Result.Failure($"{product.Name} is currently out of stock.");

        var lines = _store.GetLines().ToDictionary(l => l.Key, l => l.Value);
        lines.TryGetValue(productId, out var current);
        var wanted = Math.Min(current + quantity, MaxQuantityPerLine);
        if (wanted > product.StockQuantity)
        {
            lines[productId] = product.StockQuantity;
            _store.SetLines(lines);
            return Result.Failure($"Only {product.StockQuantity} unit(s) of {product.Name} are available; your cart was set to that amount.");
        }

        lines[productId] = wanted;
        _store.SetLines(lines);
        return Result.Success();
    }

    public async Task<Result> UpdateAsync(int productId, int quantity, CancellationToken ct = default)
    {
        var lines = _store.GetLines().ToDictionary(l => l.Key, l => l.Value);
        if (!lines.ContainsKey(productId)) return Result.Failure("This product is not in your cart.");

        quantity = Math.Clamp(quantity, 1, MaxQuantityPerLine);
        var stock = await _q.FirstOrDefaultAsync(_uow.Products.Query().Where(p => p.Id == productId).Select(p => (int?)p.StockQuantity), ct);
        if (stock is null)
        {
            lines.Remove(productId);
            _store.SetLines(lines);
            return Result.Failure("This product is no longer available and was removed from your cart.");
        }

        if (quantity > stock.Value)
        {
            lines[productId] = Math.Max(stock.Value, 1);
            _store.SetLines(lines);
            return Result.Failure($"Only {stock.Value} unit(s) are available.");
        }

        lines[productId] = quantity;
        _store.SetLines(lines);
        return Result.Success();
    }

    public void Remove(int productId)
    {
        var lines = _store.GetLines().ToDictionary(l => l.Key, l => l.Value);
        if (lines.Remove(productId)) _store.SetLines(lines);
    }

    public void Clear() => _store.Clear();
}
