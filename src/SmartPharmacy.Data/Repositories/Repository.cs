using Microsoft.EntityFrameworkCore;
using SmartPharmacy.Core.Interfaces;

namespace SmartPharmacy.Data.Repositories;

internal sealed class Repository<T> : IRepository<T> where T : class
{
    private readonly DbSet<T> _set;

    public Repository(ApplicationDbContext db) => _set = db.Set<T>();

    public IQueryable<T> Query() => _set.AsNoTracking();
    public IQueryable<T> QueryTracked() => _set;
    public async Task<T?> FindAsync(int id, CancellationToken ct = default) => await _set.FindAsync([id], ct);
    public void Add(T entity) => _set.Add(entity);
    public void AddRange(IEnumerable<T> entities) => _set.AddRange(entities);
    public void Remove(T entity) => _set.Remove(entity);
    public void RemoveRange(IEnumerable<T> entities) => _set.RemoveRange(entities);
}
