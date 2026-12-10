using Microsoft.Data.SqlClient;
using Microsoft.EntityFrameworkCore;
using SmartPharmacy.Core.Entities;
using SmartPharmacy.Core.Interfaces;

namespace SmartPharmacy.Data.Repositories;

internal sealed class UnitOfWork : IUnitOfWork
{
    private readonly ApplicationDbContext _db;

    public UnitOfWork(ApplicationDbContext db)
    {
        _db = db;
        Categories = new Repository<Category>(db);
        Customers = new Repository<Customer>(db);
        MedicalInfos = new Repository<MedicalInfo>(db);
        Pharmacies = new Repository<Pharmacy>(db);
        Products = new Repository<Product>(db);
        Orders = new Repository<Order>(db);
        OrderItems = new Repository<OrderItem>(db);
        StockMovements = new Repository<StockMovement>(db);
        Symptoms = new Repository<Symptom>(db);
        Diseases = new Repository<Disease>(db);
        SymptomDiseaseLinks = new Repository<SymptomDiseaseLink>(db);
        Articles = new Repository<Article>(db);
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

    public Task<int> SaveChangesAsync(CancellationToken ct = default) => _db.SaveChangesAsync(ct);

    public async Task<TResult> ExecuteInTransactionAsync<TResult>(Func<CancellationToken, Task<TResult>> work, CancellationToken ct = default)
    {
        // Already inside a transaction (e.g. nested call): just run the work.
        if (_db.Database.CurrentTransaction is not null) return await work(ct);

        var strategy = _db.Database.CreateExecutionStrategy();
        return await strategy.ExecuteAsync(async token =>
        {
            await using var tx = await _db.Database.BeginTransactionAsync(System.Data.IsolationLevel.ReadCommitted, token);
            try
            {
                var result = await work(token);
                if (result is Core.Common.Result { Succeeded: false })
                {
                    await tx.RollbackAsync(token);
                    _db.ChangeTracker.Clear();
                }
                else
                {
                    await tx.CommitAsync(token);
                }
                return result;
            }
            catch
            {
                _db.ChangeTracker.Clear();
                throw;
            }
        }, ct);
    }

    public bool IsUniqueConstraintViolation(Exception ex) =>
        FindSqlException(ex) is { } sql && (sql.Number == 2601 || sql.Number == 2627);

    public bool IsReferenceConstraintViolation(Exception ex) =>
        FindSqlException(ex) is { Number: 547 };

    public bool IsConcurrencyConflict(Exception ex) => ex is DbUpdateConcurrencyException;

    private static SqlException? FindSqlException(Exception? ex)
    {
        while (ex is not null)
        {
            if (ex is SqlException sql) return sql;
            ex = ex.InnerException;
        }
        return null;
    }
}
