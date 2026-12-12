using SmartPharmacy.Business.Interfaces;
using SmartPharmacy.Business.Validation;
using SmartPharmacy.Core.Common;
using SmartPharmacy.Core.Entities;
using SmartPharmacy.Core.Enums;
using SmartPharmacy.Core.Interfaces;
using SmartPharmacy.Core.Models;

namespace SmartPharmacy.Business.Services;

public sealed class CustomerService : ICustomerService
{
    private static readonly string[] BloodGroups = ["A+", "A-", "B+", "B-", "AB+", "AB-", "O+", "O-"];

    private readonly IUnitOfWork _uow;
    private readonly IQueryExecutor _q;

    public CustomerService(IUnitOfWork uow, IQueryExecutor q)
    {
        _uow = uow;
        _q = q;
    }

    private static IQueryable<CustomerDto> Project(IQueryable<Customer> source) => source.Select(c => new CustomerDto(
        c.Id, c.Email, c.Username, c.FirstName, c.LastName, c.Phone, c.Address, c.City, c.Country, c.ZipCode, c.CreatedAt,
        c.Orders.Count,
        c.Orders.SelectMany(o => o.Items).Where(i => i.Status != OrderStatus.Cancelled).Sum(i => (decimal?)i.LineTotal) ?? 0m));

    public async Task<CustomerProfileDto?> GetProfileAsync(int customerId, CancellationToken ct = default)
    {
        var customer = await GetAsync(customerId, ct);
        if (customer is null) return null;

        var medical = await _q.FirstOrDefaultAsync(_uow.MedicalInfos.Query().Where(m => m.CustomerId == customerId), ct);
        var profile = new CustomerProfileInput
        {
            FirstName = customer.FirstName,
            LastName = customer.LastName,
            Username = customer.Username,
            Phone = customer.Phone,
            Address = customer.Address,
            City = customer.City,
            Country = customer.Country,
            ZipCode = customer.ZipCode,
            OngoingMedications = medical?.OngoingMedications,
            MedicalConditions = medical?.MedicalConditions,
            Allergies = medical?.Allergies,
            Age = medical?.Age,
            WeightKg = medical?.WeightKg,
            HeightCm = medical?.HeightCm,
            BloodGroup = medical?.BloodGroup
        };
        return new CustomerProfileDto(customer, profile);
    }

    public async Task<Result> UpdateProfileAsync(int customerId, CustomerProfileInput input, CancellationToken ct = default)
    {
        var customer = await _uow.Customers.FindAsync(customerId, ct);
        if (customer is null) return Result.Failure("Account not found.");

        var errors = new List<string>();
        var first = Guard.Required(input.FirstName);
        var last = Guard.Required(input.LastName);
        var username = Guard.Required(input.Username);
        if (first.Length == 0 || last.Length == 0 || username.Length == 0)
            errors.Add("First name, last name, and username are required.");
        if (input.Age is < 0 or > 130) errors.Add("Age must be between 0 and 130.");
        if (input.WeightKg is < 0 or > 1000) errors.Add("Weight must be between 0 and 1000 kg.");
        if (input.HeightCm is < 0 or > 300) errors.Add("Height must be between 0 and 300 cm.");
        var blood = Guard.Clean(input.BloodGroup)?.ToUpperInvariant();
        if (blood is not null && !BloodGroups.Contains(blood)) errors.Add("Please choose a valid blood group.");
        Guard.MaxLength(errors, first, 80, "First name");
        Guard.MaxLength(errors, last, 80, "Last name");
        Guard.MaxLength(errors, username, 80, "Username");
        Guard.MaxLength(errors, input.Address, 255, "Address");
        Guard.MaxLength(errors, input.OngoingMedications, 255, "Ongoing medications");
        Guard.MaxLength(errors, input.MedicalConditions, 255, "Medical conditions");
        Guard.MaxLength(errors, input.Allergies, 255, "Allergies");
        if (errors.Count > 0) return Result.Failure(errors);

        if (await _q.AnyAsync(_uow.Customers.Query().Where(c => c.Username == username && c.Id != customerId), ct))
            return Result.Failure("That username is already in use.");

        customer.FirstName = first;
        customer.LastName = last;
        customer.Username = username;
        customer.Phone = Guard.Clean(input.Phone);
        customer.Address = Guard.Clean(input.Address);
        customer.City = Guard.Clean(input.City);
        customer.Country = Guard.Clean(input.Country);
        customer.ZipCode = Guard.Clean(input.ZipCode);

        var medical = await _q.FirstOrDefaultAsync(_uow.MedicalInfos.QueryTracked().Where(m => m.CustomerId == customerId), ct);
        if (medical is null)
        {
            medical = new MedicalInfo { CustomerId = customerId };
            _uow.MedicalInfos.Add(medical);
        }
        medical.OngoingMedications = Guard.Clean(input.OngoingMedications);
        medical.MedicalConditions = Guard.Clean(input.MedicalConditions);
        medical.Allergies = Guard.Clean(input.Allergies);
        medical.Age = input.Age;
        medical.WeightKg = input.WeightKg is null ? null : decimal.Round(input.WeightKg.Value, 2);
        medical.HeightCm = input.HeightCm is null ? null : decimal.Round(input.HeightCm.Value, 2);
        medical.BloodGroup = blood;

        try
        {
            await _uow.SaveChangesAsync(ct);
            return Result.Success();
        }
        catch (Exception ex) when (_uow.IsUniqueConstraintViolation(ex))
        {
            return Result.Failure("That username is already in use.");
        }
    }

    public async Task<PagedResult<CustomerDto>> ListAsync(ListQuery query, CancellationToken ct = default)
    {
        var q = _uow.Customers.Query();
        var s = Guard.Clean(query.Search);
        if (s is not null)
            q = q.Where(c => c.Email.Contains(s) || c.Username.Contains(s) || c.FirstName.Contains(s) || c.LastName.Contains(s)
                             || (c.City != null && c.City.Contains(s)) || (c.Phone != null && c.Phone.Contains(s)));

        q = (query.Sort, query.Descending) switch
        {
            ("name", false) => q.OrderBy(c => c.FirstName).ThenBy(c => c.LastName),
            ("name", true) => q.OrderByDescending(c => c.FirstName).ThenByDescending(c => c.LastName),
            ("email", false) => q.OrderBy(c => c.Email),
            ("email", true) => q.OrderByDescending(c => c.Email),
            ("city", false) => q.OrderBy(c => c.City),
            ("city", true) => q.OrderByDescending(c => c.City),
            ("joined", false) => q.OrderBy(c => c.CreatedAt),
            _ => q.OrderByDescending(c => c.CreatedAt).ThenByDescending(c => c.Id)
        };

        var total = await _q.CountAsync(q, ct);
        var items = await _q.ToListAsync(Project(q.Skip((query.SafePage - 1) * query.SafePageSize).Take(query.SafePageSize)), ct);
        return new PagedResult<CustomerDto>(items, total, query.SafePage, query.SafePageSize);
    }

    public Task<CustomerDto?> GetAsync(int id, CancellationToken ct = default) =>
        _q.FirstOrDefaultAsync(Project(_uow.Customers.Query().Where(c => c.Id == id)), ct);

    public async Task<Result> UpdateAsync(int id, CustomerAdminInput input, CancellationToken ct = default)
    {
        var customer = await _uow.Customers.FindAsync(id, ct);
        if (customer is null) return Result.Failure("Customer record was not found.");

        var email = Guard.Required(input.Email);
        var username = Guard.Required(input.Username);
        var first = Guard.Required(input.FirstName);
        if (email.Length == 0 || username.Length == 0 || first.Length == 0)
            return Result.Failure("Please fill all required customer fields.");
        if (!Guard.IsEmail(email)) return Result.Failure("Please enter a valid customer email.");
        if (await _q.AnyAsync(_uow.Customers.Query().Where(c => c.Email == email && c.Id != id), ct))
            return Result.Failure("Customer email already exists.");
        if (await _q.AnyAsync(_uow.Customers.Query().Where(c => c.Username == username && c.Id != id), ct))
            return Result.Failure("Customer username already exists.");

        customer.Email = email;
        customer.Username = username;
        customer.FirstName = first;
        customer.LastName = Guard.Required(input.LastName);
        customer.Phone = Guard.Clean(input.Phone);
        customer.Address = Guard.Clean(input.Address);
        customer.City = Guard.Clean(input.City);
        customer.Country = Guard.Clean(input.Country);
        customer.ZipCode = Guard.Clean(input.ZipCode);

        try
        {
            await _uow.SaveChangesAsync(ct);
            return Result.Success();
        }
        catch (Exception ex) when (_uow.IsUniqueConstraintViolation(ex))
        {
            return Result.Failure("Customer email or username already exists.");
        }
    }

    public async Task<Result> DeleteAsync(int id, CancellationToken ct = default)
    {
        var customer = await _uow.Customers.FindAsync(id, ct);
        if (customer is null) return Result.Failure("Customer record was not found.");

        var orders = await _q.CountAsync(_uow.Orders.Query().Where(o => o.CustomerId == id), ct);
        if (orders > 0)
            return Result.Failure($"Could not delete customer: they have {orders} order(s), which are kept as sales records.");

        _uow.Customers.Remove(customer); // medical info is removed with the customer
        await _uow.SaveChangesAsync(ct);
        return Result.Success();
    }
}
