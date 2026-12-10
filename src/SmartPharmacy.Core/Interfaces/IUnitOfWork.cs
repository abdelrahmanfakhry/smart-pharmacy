using SmartPharmacy.Core.Entities;

namespace SmartPharmacy.Core.Interfaces;

/// <summary>Repositories plus a single save/transaction boundary.</summary>
public interface IUnitOfWork
{
    IRepository<Category> Categories { get; }
    IRepository<Customer> Customers { get; }
    IRepository<MedicalInfo> MedicalInfos { get; }
    IRepository<Pharmacy> Pharmacies { get; }
    IRepository<Product> Products { get; }
    IRepository<Order> Orders { get; }
    IRepository<OrderItem> OrderItems { get; }
    IRepository<StockMovement> StockMovements { get; }
    IRepository<Symptom> Symptoms { get; }
    IRepository<Disease> Diseases { get; }
    IRepository<SymptomDiseaseLink> SymptomDiseaseLinks { get; }
    IRepository<Article> Articles { get; }

    Task<int> SaveChangesAsync(CancellationToken ct = default);

    /// <summary>Runs <paramref name="work"/> in a database transaction (with the provider's retry strategy).</summary>
    Task<TResult> ExecuteInTransactionAsync<TResult>(Func<CancellationToken, Task<TResult>> work, CancellationToken ct = default);

    /// <summary>True when the exception is a unique-key violation.</summary>
    bool IsUniqueConstraintViolation(Exception ex);

    /// <summary>True when the exception is a foreign-key (reference) violation.</summary>
    bool IsReferenceConstraintViolation(Exception ex);

    /// <summary>True when the exception is an optimistic concurrency conflict.</summary>
    bool IsConcurrencyConflict(Exception ex);
}
