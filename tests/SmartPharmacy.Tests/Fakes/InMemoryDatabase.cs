using System.Reflection;
using SmartPharmacy.Core.Entities;

namespace SmartPharmacy.Tests.Fakes;

/// <summary>
/// In-memory stand-in for the SQL Server database, used by the tests (and the local UI harness).
/// It keeps one list per entity, assigns identity ids on save, copies navigation → foreign key,
/// rebuilds navigation properties from foreign keys, and applies the cascade rules of the real schema.
/// Differences from SQL Server: string comparisons are case-sensitive, and there are no transactions.
/// </summary>
public sealed class InMemoryDatabase
{
    private readonly Dictionary<Type, List<object>> _tables = new();
    private readonly Dictionary<Type, int> _ids = new();
    private readonly object _gate = new();

    public static readonly Type[] EntityTypes =
    [
        typeof(Category), typeof(Customer), typeof(MedicalInfo), typeof(Pharmacy), typeof(Product), typeof(Order),
        typeof(OrderItem), typeof(StockMovement), typeof(Symptom), typeof(Disease), typeof(SymptomDiseaseLink), typeof(Article)
    ];

    public InMemoryDatabase()
    {
        foreach (var t in EntityTypes) { _tables[t] = new List<object>(); _ids[t] = 0; }
    }

    public List<T> Table<T>() where T : class
    {
        lock (_gate) { Fixup(); return _tables[typeof(T)].Cast<T>().ToList(); }
    }

    /// <summary>Persists added and removed entities (plus new entities reachable through navigations).</summary>
    public int Save(IEnumerable<object> added, IEnumerable<object> removed)
    {
        lock (_gate)
        {
            var count = 0;
            var queue = new Queue<object>(added);
            var all = new List<object>();
            while (queue.Count > 0)
            {
                var e = queue.Dequeue();
                if (all.Contains(e) || Contains(e)) continue;
                all.Add(e);
                foreach (var child in NewChildren(e)) queue.Enqueue(child);
            }

            foreach (var e in all)
            {
                var t = e.GetType();
                var idProp = t.GetProperty("Id")!;
                if ((int)idProp.GetValue(e)! == 0) idProp.SetValue(e, ++_ids[t]);
                else _ids[t] = Math.Max(_ids[t], (int)idProp.GetValue(e)!);
                _tables[t].Add(e);
                count++;
            }
            foreach (var e in all) CopyForeignKeys(e);
            foreach (var t in EntityTypes) foreach (var e in _tables[t]) CopyForeignKeys(e);

            foreach (var e in removed) count += Delete(e);

            Fixup();
            Touch();
            return count;
        }
    }

    public T? Find<T>(int id) where T : class
    {
        lock (_gate)
        {
            Fixup();
            return _tables[typeof(T)].Cast<T>().FirstOrDefault(e => (int)typeof(T).GetProperty("Id")!.GetValue(e)! == id);
        }
    }

    private bool Contains(object e) => _tables.TryGetValue(e.GetType(), out var list) && list.Contains(e);

    private static IEnumerable<object> NewChildren(object e) => e switch
    {
        Order o => o.Items.Cast<object?>().Append(o.Customer).Where(x => x is not null)!,
        OrderItem i => new object?[] { i.Product, i.Pharmacy, i.Order }.Where(x => x is not null)!,
        Product p => new object?[] { p.Pharmacy, p.Category }.Where(x => x is not null)!,
        StockMovement m => new object?[] { m.Product }.Where(x => x is not null)!,
        MedicalInfo mi => new object?[] { mi.Customer }.Where(x => x is not null)!,
        Customer c => new object?[] { c.MedicalInfo }.Where(x => x is not null)!,
        SymptomDiseaseLink l => new object?[] { l.Symptom, l.Disease }.Where(x => x is not null)!,
        _ => []
    };

    private static void CopyForeignKeys(object e)
    {
        switch (e)
        {
            case Product p:
                if (p.Pharmacy is not null) p.PharmacyId = p.Pharmacy.Id;
                if (p.Category is not null) p.CategoryId = p.Category.Id;
                break;
            case Order o:
                if (o.Customer is not null) o.CustomerId = o.Customer.Id;
                foreach (var i in o.Items) { i.Order = o; i.OrderId = o.Id; }
                break;
            case OrderItem i:
                if (i.Order is not null) i.OrderId = i.Order.Id;
                if (i.Product is not null) i.ProductId = i.Product.Id;
                if (i.Pharmacy is not null) i.PharmacyId = i.Pharmacy.Id;
                break;
            case StockMovement m:
                if (m.Product is not null) m.ProductId = m.Product.Id;
                break;
            case MedicalInfo mi:
                if (mi.Customer is not null) mi.CustomerId = mi.Customer.Id;
                break;
            case SymptomDiseaseLink l:
                if (l.Symptom is not null) l.SymptomId = l.Symptom.Id;
                if (l.Disease is not null) l.DiseaseId = l.Disease.Id;
                break;
        }
    }

    /// <summary>Applies the delete rules of the SQL Server schema (cascade, set null, restrict).</summary>
    private int Delete(object e)
    {
        var count = 0;
        switch (e)
        {
            case Product p:
                if (_tables[typeof(Product)].Contains(p))
                {
                    foreach (var i in _tables[typeof(OrderItem)].Cast<OrderItem>().Where(i => i.ProductId == p.Id)) { i.ProductId = null; i.Product = null; }
                    count += _tables[typeof(StockMovement)].RemoveAll(m => ((StockMovement)m).ProductId == p.Id);
                }
                break;
            case Order o:
                count += _tables[typeof(OrderItem)].RemoveAll(i => ((OrderItem)i).OrderId == o.Id);
                break;
            case Customer c:
                if (_tables[typeof(Order)].Cast<Order>().Any(o => o.CustomerId == c.Id))
                    throw new InvalidOperationException("FK violation: customer has orders.");
                count += _tables[typeof(MedicalInfo)].RemoveAll(m => ((MedicalInfo)m).CustomerId == c.Id);
                break;
            case Pharmacy ph:
                if (_tables[typeof(Product)].Cast<Product>().Any(p => p.PharmacyId == ph.Id) || _tables[typeof(OrderItem)].Cast<OrderItem>().Any(i => i.PharmacyId == ph.Id))
                    throw new InvalidOperationException("FK violation: pharmacy has products or order lines.");
                break;
            case Category c:
                if (_tables[typeof(Product)].Cast<Product>().Any(p => p.CategoryId == c.Id))
                    throw new InvalidOperationException("FK violation: category has products.");
                break;
        }
        if (_tables[e.GetType()].Remove(e)) count++;
        return count;
    }

    /// <summary>Rebuilds every navigation property from the foreign keys.</summary>
    private void Fixup()
    {
        var categories = _tables[typeof(Category)].Cast<Category>().ToDictionary(x => x.Id);
        var customers = _tables[typeof(Customer)].Cast<Customer>().ToDictionary(x => x.Id);
        var pharmacies = _tables[typeof(Pharmacy)].Cast<Pharmacy>().ToDictionary(x => x.Id);
        var products = _tables[typeof(Product)].Cast<Product>().ToDictionary(x => x.Id);
        var orders = _tables[typeof(Order)].Cast<Order>().ToDictionary(x => x.Id);
        var symptoms = _tables[typeof(Symptom)].Cast<Symptom>().ToDictionary(x => x.Id);
        var diseases = _tables[typeof(Disease)].Cast<Disease>().ToDictionary(x => x.Id);

        foreach (var c in categories.Values) c.Products = new List<Product>();
        foreach (var c in customers.Values) { c.Orders = new List<Order>(); c.MedicalInfo = null; }
        foreach (var p in pharmacies.Values) { p.Products = new List<Product>(); p.OrderItems = new List<OrderItem>(); }
        foreach (var o in orders.Values) o.Items = new List<OrderItem>();
        foreach (var p in products.Values)
        {
            p.StockMovements = new List<StockMovement>();
            p.Pharmacy = pharmacies.GetValueOrDefault(p.PharmacyId)!;
            p.Category = p.CategoryId is null ? null : categories.GetValueOrDefault(p.CategoryId.Value);
            p.Pharmacy?.Products.Add(p);
            p.Category?.Products.Add(p);
        }
        foreach (var o in orders.Values)
        {
            o.Customer = customers.GetValueOrDefault(o.CustomerId)!;
            o.Customer?.Orders.Add(o);
        }
        foreach (var i in _tables[typeof(OrderItem)].Cast<OrderItem>())
        {
            i.Order = orders.GetValueOrDefault(i.OrderId)!;
            i.Pharmacy = pharmacies.GetValueOrDefault(i.PharmacyId)!;
            i.Product = i.ProductId is null ? null : products.GetValueOrDefault(i.ProductId.Value);
            i.Order?.Items.Add(i);
            i.Pharmacy?.OrderItems.Add(i);
        }
        foreach (var m in _tables[typeof(StockMovement)].Cast<StockMovement>())
        {
            m.Product = products.GetValueOrDefault(m.ProductId)!;
            m.Product?.StockMovements.Add(m);
        }
        foreach (var mi in _tables[typeof(MedicalInfo)].Cast<MedicalInfo>())
        {
            mi.Customer = customers.GetValueOrDefault(mi.CustomerId)!;
            if (mi.Customer is not null) mi.Customer.MedicalInfo = mi;
        }
        foreach (var s in symptoms.Values) s.Links = new List<SymptomDiseaseLink>();
        foreach (var d in diseases.Values) d.Links = new List<SymptomDiseaseLink>();
        foreach (var l in _tables[typeof(SymptomDiseaseLink)].Cast<SymptomDiseaseLink>())
        {
            l.Symptom = symptoms.GetValueOrDefault(l.SymptomId)!;
            l.Disease = diseases.GetValueOrDefault(l.DiseaseId)!;
            l.Symptom?.Links.Add(l);
            l.Disease?.Links.Add(l);
        }
    }

    private void Touch()
    {
        // Simulate rowversion changes so code paths that read it keep working.
        foreach (var p in _tables[typeof(Product)].Cast<Product>()) p.RowVersion ??= [];
    }
}
