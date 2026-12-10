namespace SmartPharmacy.Core.Interfaces;

/// <summary>
/// Generic repository. <see cref="Query"/> returns a no-tracking LINQ source for reads and
/// projections; <see cref="QueryTracked"/> returns entities the unit of work will save.
/// </summary>
public interface IRepository<T> where T : class
{
    IQueryable<T> Query();
    IQueryable<T> QueryTracked();
    Task<T?> FindAsync(int id, CancellationToken ct = default);
    void Add(T entity);
    void AddRange(IEnumerable<T> entities);
    void Remove(T entity);
    void RemoveRange(IEnumerable<T> entities);
}
