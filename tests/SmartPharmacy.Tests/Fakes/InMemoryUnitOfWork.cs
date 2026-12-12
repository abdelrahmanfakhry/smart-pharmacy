using SmartPharmacy.Core.Common;
using SmartPharmacy.Core.Entities;
using SmartPharmacy.Core.Interfaces;

namespace SmartPharmacy.Tests.Fakes;

public sealed class InMemoryRepository<T> : IRepository<T> where T : class
{
    private readonly InMemoryDatabase _db;
    private readonly InMemoryUnitOfWork _uow;

    public InMemoryRepository(InMemoryDatabase db, InMemoryUnitOfWork uow)
    {
        _db = db;
        _uow = uow;
    }

    public IQueryable<T> Query() => _db.Table<T>().AsQueryable();
    public IQueryable<T> QueryTracked() => _db.Table<T>().AsQueryable();
    public Task<T?> FindAsync(int id, CancellationToken ct = default) => Task.FromResult(_db.Find<T>(id));
    public void Add(T entity) => _uow.Added.Add(entity);
    public void AddRange(IEnumerable<T> entities) => _uow.Added.AddRange(entities);
    public void Remove(T entity)
    {
        if (!_uow.Added.Remove(entity)) _uow.Removed.Add(entity);
    }
    public void RemoveRange(IEnumerable<T> entities) { foreach (var e in entities) Remove(e); }
}

/// <summary>Unit of work over <see cref="InMemoryDatabase"/>. Changes to loaded entities apply immediately (shared instances).</summary>
public sealed class InMemoryUnitOfWork : IUnitOfWork
{
    private readonly InMemoryDatabase _db;
    internal readonly List<object> Added = new();
    internal readonly List<object> Removed = new();

    public InMemoryUnitOfWork(InMemoryDatabase db)
    {
        _db = db;
        Categories = new InMemoryRepository<Category>(db, this);
        Customers = new InMemoryRepository<Customer>(db, this);
        MedicalInfos = new InMemoryRepository<MedicalInfo>(db, this);
        Pharmacies = new InMemoryRepository<Pharmacy>(db, this);
        Products = new InMemoryRepository<Product>(db, this);
        Orders = new InMemoryRepository<Order>(db, this);
        OrderItems = new InMemoryRepository<OrderItem>(db, this);
        StockMovements = new InMemoryRepository<StockMovement>(db, this);
        Symptoms = new InMemoryRepository<Symptom>(db, this);
        Diseases = new InMemoryRepository<Disease>(db, this);
        SymptomDiseaseLinks = new InMemoryRepository<SymptomDiseaseLink>(db, this);
        Articles = new InMemoryRepository<Article>(db, this);
    }

    public IRepository<Category> Categories { get; }
    public IRepository<Customer> Customers { get; }
    public IRepository<MedicalInfo> MedicalInfos { get; }
    public IRepository<Pharmacy> Pharmacies { get; }
    public IRepository<Product> Products { get; }
    public IRepository<Order> Orders { get; }
    public IRepository<OrderItem> OrderItems { get; }
    public IRepository<StockMovement> StockMovements { get; }
    public IRepository<Symptom> Symptoms { get; }
    public IRepository<Disease> Diseases { get; }
    public IRepository<SymptomDiseaseLink> SymptomDiseaseLinks { get; }
    public IRepository<Article> Articles { get; }

    public int SaveCount { get; private set; }

    public Task<int> SaveChangesAsync(CancellationToken ct = default)
    {
        var n = _db.Save(Added.ToList(), Removed.ToList());
        Added.Clear();
        Removed.Clear();
        SaveCount++;
        return Task.FromResult(n);
    }

    public async Task<TResult> ExecuteInTransactionAsync<TResult>(Func<CancellationToken, Task<TResult>> work, CancellationToken ct = default)
    {
        var result = await work(ct);
        if (result is Result { Succeeded: false }) { Added.Clear(); Removed.Clear(); }
        return result;
    }

    public bool IsUniqueConstraintViolation(Exception ex) => false;
    public bool IsReferenceConstraintViolation(Exception ex) => ex is InvalidOperationException { Message: var m } && m.StartsWith("FK violation");
    public bool IsConcurrencyConflict(Exception ex) => false;
}

public sealed class InMemoryQueryExecutor : IQueryExecutor
{
    public Task<List<T>> ToListAsync<T>(IQueryable<T> query, CancellationToken ct = default) => Task.FromResult(query.ToList());
    public Task<T?> FirstOrDefaultAsync<T>(IQueryable<T> query, CancellationToken ct = default) => Task.FromResult(query.FirstOrDefault());
    public Task<int> CountAsync<T>(IQueryable<T> query, CancellationToken ct = default) => Task.FromResult(query.Count());
    public Task<bool> AnyAsync<T>(IQueryable<T> query, CancellationToken ct = default) => Task.FromResult(query.Any());
    public Task<decimal> SumAsync(IQueryable<decimal> query, CancellationToken ct = default) => Task.FromResult(query.Sum());
    public Task<int> SumAsync(IQueryable<int> query, CancellationToken ct = default) => Task.FromResult(query.Sum());
}

public sealed class FakeClock : IClock
{
    public DateTime UtcNow { get; set; } = new(2026, 12, 10, 12, 0, 0, DateTimeKind.Utc);
}

public sealed class MemoryCartStore : ICartStore
{
    private Dictionary<int, int> _lines = new();
    public IReadOnlyDictionary<int, int> GetLines() => new Dictionary<int, int>(_lines);
    public void SetLines(IReadOnlyDictionary<int, int> lines) => _lines = new Dictionary<int, int>(lines);
    public void Clear() => _lines.Clear();
}

public sealed class NullFileStorage : IFileStorage
{
    public List<string> Deleted { get; } = new();
    public Task<Result<string>> SaveImageAsync(Stream content, string originalFileName, long length, string folder, CancellationToken ct = default) =>
        Task.FromResult(Result<string>.Success($"uploads/{folder}/{originalFileName}"));
    public void DeleteIfUploaded(string? relativePath) { if (relativePath is not null) Deleted.Add(relativePath); }
}
