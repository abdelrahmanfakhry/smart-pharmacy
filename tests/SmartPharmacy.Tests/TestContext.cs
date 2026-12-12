using SmartPharmacy.Business.Services;
using SmartPharmacy.Core.Interfaces;
using SmartPharmacy.Tests.Fakes;
using SmartPharmacy.Web.Infrastructure;

namespace SmartPharmacy.Tests;

/// <summary>Wires the real business services to the in-memory data layer, loaded with the legacy sample data.</summary>
public sealed class TestContext
{
    public InMemoryDatabase Db { get; }
    public InMemoryUnitOfWork Uow { get; }
    public InMemoryQueryExecutor Q { get; } = new();
    public FakeClock Clock { get; } = new();
    public MemoryCartStore CartStore { get; } = new();
    public NullFileStorage Files { get; } = new();
    public IPasswordService Passwords { get; } = new PasswordService();

    public TestContext()
    {
        Db = LegacyFixture.Create();
        Uow = new InMemoryUnitOfWork(Db);
    }

    public AuthService Auth => new(Uow, Q, Passwords);
    public CategoryService Categories => new(Uow, Q);
    public CatalogService Catalog => new(Uow, Q);
    public CartService Cart => new(CartStore, Uow, Q);
    public OrderService Orders => new(Uow, Q, Cart, CartStore, Clock);
    public InventoryService Inventory => new(Uow, Q, Clock, Files);
    public PharmacyService Pharmacies => new(Uow, Q, Passwords);
    public CustomerService Customers => new(Uow, Q);
    public DashboardService Dashboard => new(Uow, Q, Inventory, Clock);
    public ReportService Reports => new(Uow, Q, Clock);
    public DiseasePredictorService Predictor => new(Uow, Q);

    public T One<T>(Func<T, bool> where) where T : class => Db.Table<T>().Single(where);
}
