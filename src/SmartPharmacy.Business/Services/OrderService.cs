using System.Security.Cryptography;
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
/// Ordering and order-line management. Unlike the PHP version, placing an order checks and
/// deducts stock in one transaction, cancelling a line returns its stock, and prices always come
/// from the database.
/// </summary>
public sealed class OrderService : IOrderService
{
    private readonly IUnitOfWork _uow;
    private readonly IQueryExecutor _q;
    private readonly ICartService _cart;
    private readonly ICartStore _cartStore;
    private readonly IClock _clock;

    public OrderService(IUnitOfWork uow, IQueryExecutor q, ICartService cart, ICartStore cartStore, IClock clock)
    {
        _uow = uow;
        _q = q;
        _cart = cart;
        _cartStore = cartStore;
        _clock = clock;
    }

    // ------------------------------------------------------------------ placing orders

    public async Task<Result<long>> CheckoutCartAsync(int customerId, CancellationToken ct = default)
    {
        var lines = _cartStore.GetLines();
        if (lines.Count == 0) return Result<long>.Failure("Your cart is empty.");

        var result = await PlaceOrderAsync(customerId, lines, ct);
        if (result.Succeeded) _cart.Clear();
        return result;
    }

    public Task<Result<long>> BuyNowAsync(int customerId, int productId, int quantity, CancellationToken ct = default)
    {
        if (quantity < 1) quantity = 1;
        return PlaceOrderAsync(customerId, new Dictionary<int, int> { [productId] = quantity }, ct);
    }

    private async Task<Result<long>> PlaceOrderAsync(int customerId, IReadOnlyDictionary<int, int> requested, CancellationToken ct)
    {
        try
        {
            return await _uow.ExecuteInTransactionAsync(async token =>
            {
                var customer = await _uow.Customers.FindAsync(customerId, token);
                if (customer is null) return Result<long>.Failure("Your account could not be found.");

                var ids = requested.Keys.ToList();
                var products = await _q.ToListAsync(_uow.Products.QueryTracked().Where(p => ids.Contains(p.Id) && !p.Pharmacy.IsAdmin), token);

                var problems = new List<string>();
                foreach (var (productId, qty) in requested)
                {
                    var product = products.FirstOrDefault(p => p.Id == productId);
                    if (product is null) problems.Add("A product in your order is no longer available.");
                    else if (qty < 1) problems.Add($"Invalid quantity for {product.Name}.");
                    else if (qty > product.StockQuantity)
                        problems.Add(product.StockQuantity == 0
                            ? $"{product.Name} is out of stock."
                            : $"Only {product.StockQuantity} unit(s) of {product.Name} are available.");
                }
                if (problems.Count > 0) return Result<long>.Failure(problems.ToArray());

                var now = _clock.UtcNow;
                var order = new Order
                {
                    OrderNumber = await NewOrderNumberAsync(now, token),
                    CustomerId = customer.Id,
                    CustomerName = string.IsNullOrWhiteSpace(customer.FullName) ? "Customer" : customer.FullName,
                    DeliveryAddress = Guard.Clean(customer.Address) ?? "Not provided",
                    PlacedAt = now
                };

                foreach (var product in products)
                {
                    var qty = requested[product.Id];
                    var item = new OrderItem
                    {
                        Product = product,
                        PharmacyId = product.PharmacyId,
                        ItemName = product.Name,
                        UnitPrice = product.Price,
                        Quantity = qty,
                        LineTotal = product.Price * qty,
                        Status = OrderStatus.Pending,
                        UpdatedAt = now
                    };
                    order.Items.Add(item);

                    product.StockQuantity -= qty;
                    product.UpdatedAt = now;
                    _uow.StockMovements.Add(new StockMovement
                    {
                        Product = product,
                        QuantityChange = -qty,
                        BalanceAfter = product.StockQuantity,
                        Type = StockMovementType.Sale,
                        Note = $"Order #{order.OrderNumber}",
                        PerformedBy = customer.Email,
                        CreatedAt = now
                    });
                }

                order.Total = order.Items.Sum(i => i.LineTotal);
                _uow.Orders.Add(order);
                await _uow.SaveChangesAsync(token);
                return Result<long>.Success(order.OrderNumber);
            }, ct);
        }
        catch (Exception ex) when (_uow.IsConcurrencyConflict(ex))
        {
            return Result<long>.Failure("Stock changed while your order was being placed. Please review your cart and try again.");
        }
    }

    /// <summary>
    /// yyyyMMdd followed by 4 random digits (the PHP version used 2 random digits, which could collide).
    /// Uniqueness is also enforced by a unique index.
    /// </summary>
    private async Task<long> NewOrderNumberAsync(DateTime now, CancellationToken ct)
    {
        var prefix = long.Parse(now.ToString("yyyyMMdd")) * 10_000;
        for (var attempt = 0; attempt < 20; attempt++)
        {
            var candidate = prefix + RandomNumberGenerator.GetInt32(1000, 10_000);
            if (!await _q.AnyAsync(_uow.Orders.Query().Where(o => o.OrderNumber == candidate), ct)) return candidate;
        }
        throw new InvalidOperationException("Could not allocate a unique order number.");
    }

    // ------------------------------------------------------------------ customer views

    public async Task<IReadOnlyList<OrderSummaryDto>> GetCustomerOrdersAsync(int customerId, CancellationToken ct = default)
    {
        var orders = await _q.ToListAsync(_uow.Orders.Query()
            .Where(o => o.CustomerId == customerId)
            .OrderByDescending(o => o.PlacedAt)
            .Select(o => new { o.Id, o.OrderNumber, o.PlacedAt, o.CustomerName, o.Customer.Email, o.DeliveryAddress, o.Total }), ct);
        if (orders.Count == 0) return Array.Empty<OrderSummaryDto>();

        var ids = orders.Select(o => o.Id).ToList();
        var lines = await LoadLinesAsync(_uow.OrderItems.Query().Where(i => ids.Contains(i.OrderId)), ct);

        return orders.Select(o => new OrderSummaryDto(o.Id, o.OrderNumber, o.PlacedAt, o.CustomerName, o.Email, o.DeliveryAddress, o.Total,
            lines.Where(l => l.OrderId == o.Id).Select(l => l.Line).ToList())).ToList();
    }

    public async Task<OrderSummaryDto?> GetCustomerOrderAsync(int customerId, long orderNumber, CancellationToken ct = default)
    {
        var o = await _q.FirstOrDefaultAsync(_uow.Orders.Query()
            .Where(x => x.CustomerId == customerId && x.OrderNumber == orderNumber)
            .Select(x => new { x.Id, x.OrderNumber, x.PlacedAt, x.CustomerName, x.Customer.Email, x.DeliveryAddress, x.Total }), ct);
        if (o is null) return null;

        var lines = await LoadLinesAsync(_uow.OrderItems.Query().Where(i => i.OrderId == o.Id), ct);
        return new OrderSummaryDto(o.Id, o.OrderNumber, o.PlacedAt, o.CustomerName, o.Email, o.DeliveryAddress, o.Total,
            lines.Select(l => l.Line).ToList());
    }

    private async Task<List<(int OrderId, OrderLineDto Line)>> LoadLinesAsync(IQueryable<OrderItem> source, CancellationToken ct)
    {
        var rows = await _q.ToListAsync(source.OrderBy(i => i.Id).Select(i => new
        {
            i.OrderId, i.Id, i.ProductId, i.ItemName, i.UnitPrice, i.Quantity, i.LineTotal, i.Status,
            PharmacyCode = i.Pharmacy.Code, PharmacyName = i.Pharmacy.Name, i.UpdatedAt
        }), ct);
        return rows.Select(r => (r.OrderId, new OrderLineDto(r.Id, r.ProductId, r.ItemName, r.UnitPrice, r.Quantity, r.LineTotal,
            r.Status, r.PharmacyCode, r.PharmacyName, r.UpdatedAt))).ToList();
    }

    // ------------------------------------------------------------------ pharmacy / admin management

    public async Task<OrderLinesPage> GetOrderLinesAsync(OrderLineQuery query, int? pharmacyId, CancellationToken ct = default)
    {
        var scoped = _uow.OrderItems.Query();
        if (pharmacyId is not null) scoped = scoped.Where(i => i.PharmacyId == pharmacyId);

        var counts = (await _q.ToListAsync(scoped.GroupBy(i => i.Status).Select(g => new { g.Key, Count = g.Count() }), ct))
            .ToDictionary(x => x.Key, x => x.Count);
        foreach (var s in OrderStatusExtensions.All) counts.TryAdd(s, 0);

        var revenue = await _q.SumAsync(scoped.Where(i => i.Status != OrderStatus.Cancelled).Select(i => i.LineTotal), ct);

        var filtered = scoped;
        if (query.Status is not null) filtered = filtered.Where(i => i.Status == query.Status);
        var s2 = Guard.Clean(query.Search);
        if (s2 is not null)
        {
            var asNumber = long.TryParse(s2, out var n) ? n : (long?)null;
            filtered = filtered.Where(i =>
                (asNumber != null && i.Order.OrderNumber == asNumber)
                || i.Order.CustomerName.Contains(s2)
                || i.Order.Customer.Email.Contains(s2)
                || i.ItemName.Contains(s2)
                || i.Pharmacy.Code.Contains(s2)
                || i.Pharmacy.Name.Contains(s2));
        }

        filtered = (query.Sort, query.Descending) switch
        {
            ("total", true) => filtered.OrderByDescending(i => i.LineTotal),
            ("total", false) => filtered.OrderBy(i => i.LineTotal),
            ("customer", true) => filtered.OrderByDescending(i => i.Order.CustomerName),
            ("customer", false) => filtered.OrderBy(i => i.Order.CustomerName),
            ("status", true) => filtered.OrderByDescending(i => i.Status),
            ("status", false) => filtered.OrderBy(i => i.Status),
            ("date", false) => filtered.OrderBy(i => i.Order.PlacedAt).ThenBy(i => i.Id),
            _ => filtered.OrderByDescending(i => i.Order.PlacedAt).ThenByDescending(i => i.Id)
        };

        var page = Math.Max(1, query.Page);
        var size = query.PageSize is < 5 or > 100 ? 20 : query.PageSize;
        var total = await _q.CountAsync(filtered, ct);
        var items = await _q.ToListAsync(filtered.Skip((page - 1) * size).Take(size).Select(Projections.ManagedLine), ct);

        return new OrderLinesPage(new PagedResult<ManagedOrderLineDto>(items, total, page, size), counts, revenue);
    }

    public async Task<Result> UpdateLineStatusAsync(int lineId, OrderStatus status, int? pharmacyId, string performedBy, CancellationToken ct = default)
    {
        if (!Enum.IsDefined(status)) return Result.Failure("Invalid order update request.");

        try
        {
            return await _uow.ExecuteInTransactionAsync(async token =>
            {
                var item = await _q.FirstOrDefaultAsync(_uow.OrderItems.QueryTracked().Where(i => i.Id == lineId), token);
                // A pharmacy can only touch its own lines; report "not found" rather than "forbidden".
                if (item is null || (pharmacyId is not null && item.PharmacyId != pharmacyId))
                    return Result.Failure("Order line was not found.");

                if (item.Status == status) return Result.Success();

                var product = item.ProductId is null ? null : await _uow.Products.FindAsync(item.ProductId.Value, token);
                var now = _clock.UtcNow;

                if (!item.Status.ReleasesStock() && status.ReleasesStock())
                {
                    // Cancelling: give the units back.
                    if (product is not null)
                    {
                        product.StockQuantity += item.Quantity;
                        product.UpdatedAt = now;
                        AddMovement(product, item.Quantity, StockMovementType.SaleCancelled, item, performedBy, now);
                    }
                }
                else if (item.Status.ReleasesStock() && !status.ReleasesStock())
                {
                    // Re-opening a cancelled line: take the units again if they are still there.
                    if (product is not null)
                    {
                        if (product.StockQuantity < item.Quantity)
                            return Result.Failure($"Cannot re-open this line: only {product.StockQuantity} unit(s) of {product.Name} are in stock.");
                        product.StockQuantity -= item.Quantity;
                        product.UpdatedAt = now;
                        AddMovement(product, -item.Quantity, StockMovementType.SaleRestored, item, performedBy, now);
                    }
                }

                item.Status = status;
                item.UpdatedAt = now;
                await _uow.SaveChangesAsync(token);
                return Result.Success();
            }, ct);
        }
        catch (Exception ex) when (_uow.IsConcurrencyConflict(ex))
        {
            return Result.Failure("Stock was changed by someone else at the same time. Please try again.");
        }
    }

    public async Task<Result> DeleteLineAsync(int lineId, string performedBy, CancellationToken ct = default)
    {
        return await _uow.ExecuteInTransactionAsync(async token =>
        {
            var item = await _q.FirstOrDefaultAsync(_uow.OrderItems.QueryTracked().Where(i => i.Id == lineId), token);
            if (item is null) return Result.Failure("Order row was not found.");

            var now = _clock.UtcNow;
            if (!item.Status.ReleasesStock() && item.ProductId is not null)
            {
                var product = await _uow.Products.FindAsync(item.ProductId.Value, token);
                if (product is not null)
                {
                    product.StockQuantity += item.Quantity;
                    product.UpdatedAt = now;
                    AddMovement(product, item.Quantity, StockMovementType.SaleCancelled, item, performedBy, now, "Order line deleted by admin");
                }
            }

            var order = (await _uow.Orders.FindAsync(item.OrderId, token))!;
            _uow.OrderItems.Remove(item);
            await _uow.SaveChangesAsync(token);

            var remaining = await _q.ToListAsync(_uow.OrderItems.Query().Where(i => i.OrderId == order.Id).Select(i => i.LineTotal), token);
            if (remaining.Count == 0) _uow.Orders.Remove(order);
            else order.Total = remaining.Sum();
            await _uow.SaveChangesAsync(token);
            return Result.Success();
        }, ct);
    }

    private void AddMovement(Product product, int change, StockMovementType type, OrderItem item, string performedBy, DateTime now, string? note = null) =>
        _uow.StockMovements.Add(new StockMovement
        {
            ProductId = product.Id,
            QuantityChange = change,
            BalanceAfter = product.StockQuantity,
            Type = type,
            OrderItemId = item.Id,
            Note = note ?? $"Order line #{item.Id}",
            PerformedBy = performedBy,
            CreatedAt = now
        });
}
