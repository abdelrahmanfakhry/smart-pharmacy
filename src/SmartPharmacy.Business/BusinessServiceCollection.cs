using Microsoft.Extensions.DependencyInjection;
using SmartPharmacy.Business.Interfaces;
using SmartPharmacy.Business.Services;
using SmartPharmacy.Core.Interfaces;

namespace SmartPharmacy.Business;

public static class BusinessServiceCollection
{
    /// <summary>Registers all business services (scoped: one per web request).</summary>
    public static IServiceCollection AddBusinessServices(this IServiceCollection services)
    {
        services.AddSingleton<IClock, SystemClock>();
        services.AddScoped<IAuthService, AuthService>();
        services.AddScoped<ICategoryService, CategoryService>();
        services.AddScoped<ICatalogService, CatalogService>();
        services.AddScoped<ICartService, CartService>();
        services.AddScoped<IOrderService, OrderService>();
        services.AddScoped<IInventoryService, InventoryService>();
        services.AddScoped<IPharmacyService, PharmacyService>();
        services.AddScoped<ICustomerService, CustomerService>();
        services.AddScoped<IDashboardService, DashboardService>();
        services.AddScoped<IReportService, ReportService>();
        services.AddScoped<IDiseasePredictorService, DiseasePredictorService>();
        return services;
    }
}
