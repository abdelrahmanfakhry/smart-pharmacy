using Microsoft.EntityFrameworkCore;
using SmartPharmacy.Core.Interfaces;

namespace SmartPharmacy.Data.Repositories;

/// <summary>Runs business-layer LINQ queries with EF Core's async operators.</summary>
internal sealed class QueryExecutor : IQueryExecutor
{
    public Task<List<T>> ToListAsync<T>(IQueryable<T> query, CancellationToken ct = default) =>
        EntityFrameworkQueryableExtensions.ToListAsync(query, ct);

    public Task<T?> FirstOrDefaultAsync<T>(IQueryable<T> query, CancellationToken ct = default) =>
        EntityFrameworkQueryableExtensions.FirstOrDefaultAsync(query, ct);

    public Task<int> CountAsync<T>(IQueryable<T> query, CancellationToken ct = default) =>
        EntityFrameworkQueryableExtensions.CountAsync(query, ct);

    public Task<bool> AnyAsync<T>(IQueryable<T> query, CancellationToken ct = default) =>
        EntityFrameworkQueryableExtensions.AnyAsync(query, ct);

    public async Task<decimal> SumAsync(IQueryable<decimal> query, CancellationToken ct = default) =>
        await EntityFrameworkQueryableExtensions.SumAsync(query, ct);

    public async Task<int> SumAsync(IQueryable<int> query, CancellationToken ct = default) =>
        await EntityFrameworkQueryableExtensions.SumAsync(query, ct);
}
