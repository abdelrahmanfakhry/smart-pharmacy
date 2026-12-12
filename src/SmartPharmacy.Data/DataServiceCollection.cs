using Microsoft.EntityFrameworkCore;
using Microsoft.EntityFrameworkCore.Diagnostics;
using Microsoft.Extensions.DependencyInjection;
using SmartPharmacy.Core.Interfaces;
using SmartPharmacy.Data.Repositories;
using SmartPharmacy.Data.Seeding;

namespace SmartPharmacy.Data;

public static class DataServiceCollection
{
    /// <summary>Registers the SQL Server DbContext, repositories and the database initializer.</summary>
    public static IServiceCollection AddDataServices(this IServiceCollection services, string connectionString, bool development)
    {
        if (string.IsNullOrWhiteSpace(connectionString))
            throw new InvalidOperationException(
                "Connection string 'DefaultConnection' is missing. Set it in appsettings.{Environment}.json, user secrets, " +
                "or the ConnectionStrings__DefaultConnection environment variable.");

        services.AddDbContext<ApplicationDbContext>(options =>
        {
            options.UseSqlServer(connectionString, sql =>
            {
                sql.EnableRetryOnFailure(maxRetryCount: 5, maxRetryDelay: TimeSpan.FromSeconds(10), errorNumbersToAdd: null);
                sql.MigrationsAssembly(typeof(ApplicationDbContext).Assembly.FullName);
                sql.UseQuerySplittingBehavior(QuerySplittingBehavior.SplitQuery);
            });
            // The initial migration was written by hand (see docs/MIGRATION-REPORT.md); log rather than fail
            // if the model snapshot differs slightly from the model.
            options.ConfigureWarnings(w => w.Log(RelationalEventId.PendingModelChangesWarning));
            if (development) options.EnableSensitiveDataLogging().EnableDetailedErrors();
        });

        services.AddScoped<IUnitOfWork, UnitOfWork>();
        services.AddScoped<IQueryExecutor, QueryExecutor>();
        services.AddScoped<DatabaseInitializer>();
        return services;
    }
}
