namespace SmartPharmacy.Core.Interfaces;

/// <summary>
/// Executes LINQ queries asynchronously, so the business layer can compose queries
/// without depending on Entity Framework Core.
/// </summary>
public interface IQueryExecutor
{
    Task<List<T>> ToListAsync<T>(IQueryable<T> query, CancellationToken ct = default);
    Task<T?> FirstOrDefaultAsync<T>(IQueryable<T> query, CancellationToken ct = default);
    Task<int> CountAsync<T>(IQueryable<T> query, CancellationToken ct = default);
    Task<bool> AnyAsync<T>(IQueryable<T> query, CancellationToken ct = default);
    Task<decimal> SumAsync(IQueryable<decimal> query, CancellationToken ct = default);
    Task<int> SumAsync(IQueryable<int> query, CancellationToken ct = default);
}
