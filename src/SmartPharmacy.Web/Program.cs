using System.Threading.RateLimiting;
using Microsoft.AspNetCore.Authentication.Cookies;
using Microsoft.AspNetCore.HttpOverrides;
using Microsoft.AspNetCore.Mvc;
using SmartPharmacy.Business;
using SmartPharmacy.Core.Interfaces;
using SmartPharmacy.Data;
using SmartPharmacy.Data.Seeding;
using SmartPharmacy.Web.Filters;
using SmartPharmacy.Web.Infrastructure;
using SmartPharmacy.Web.Middleware;
using SmartPharmacy.Web.Security;

var builder = WebApplication.CreateBuilder(args);

// ---------------------------------------------------------------- configuration
builder.Services.Configure<AppOptions>(builder.Configuration.GetSection("App"));
builder.Services.Configure<SeedOptions>(builder.Configuration.GetSection("Database"));

// ---------------------------------------------------------------- layers
builder.Services.AddDataServices(
    builder.Configuration.GetConnectionString("DefaultConnection") ?? string.Empty,
    builder.Environment.IsDevelopment());
builder.Services.AddBusinessServices();

// ---------------------------------------------------------------- web infrastructure
builder.Services.AddHttpContextAccessor();
builder.Services.AddSingleton<IPasswordService, PasswordService>();
builder.Services.AddSingleton<IFileStorage, FileStorage>();
builder.Services.AddSingleton<DisplayFormatter>();
builder.Services.AddScoped<ICartStore, SessionCartStore>();
builder.Services.AddScoped<CurrentUser>();
builder.Services.AddScoped<CartCountFilter>();
builder.Services.AddScoped<ProductFormHandler>();

builder.Services.AddDistributedMemoryCache();
builder.Services.AddSession(options =>
{
    options.Cookie.Name = ".SmartPharmacy.Session";
    options.Cookie.HttpOnly = true;
    options.Cookie.IsEssential = true;
    options.Cookie.SameSite = SameSiteMode.Lax;
    options.Cookie.SecurePolicy = CookieSecurePolicy.SameAsRequest;
    options.IdleTimeout = TimeSpan.FromHours(2);
});

builder.Services
    .AddAuthentication(AppClaims.Scheme)
    .AddCookie(AppClaims.Scheme, options =>
    {
        options.Cookie.Name = ".SmartPharmacy.Auth";
        options.Cookie.HttpOnly = true;
        options.Cookie.SameSite = SameSiteMode.Lax;
        options.Cookie.SecurePolicy = CookieSecurePolicy.SameAsRequest;
        options.LoginPath = "/Account/Login";
        options.LogoutPath = "/Account/Logout";
        options.AccessDeniedPath = "/Account/AccessDenied";
        options.ExpireTimeSpan = TimeSpan.FromHours(8);
        options.SlidingExpiration = true;
        options.EventsType = typeof(CookieEvents);
    });
builder.Services.AddScoped<CookieEvents>();

builder.Services.AddAuthorizationBuilder()
    .AddPolicy("Customer", p => p.RequireRole(Roles.Customer))
    .AddPolicy("Pharmacy", p => p.RequireRole(Roles.Pharmacy))
    .AddPolicy("Admin", p => p.RequireRole(Roles.Admin));

builder.Services.AddAntiforgery(options =>
{
    options.Cookie.Name = ".SmartPharmacy.Antiforgery";
    options.Cookie.SecurePolicy = CookieSecurePolicy.SameAsRequest;
    options.HeaderName = "X-CSRF-TOKEN";
});

builder.Services.AddRateLimiter(options =>
{
    options.RejectionStatusCode = StatusCodes.Status429TooManyRequests;
    // Sign-in and registration: 10 attempts per minute per client IP.
    options.AddPolicy("auth", context => RateLimitPartition.GetFixedWindowLimiter(
        context.Connection.RemoteIpAddress?.ToString() ?? "unknown",
        _ => new FixedWindowRateLimiterOptions { PermitLimit = 10, Window = TimeSpan.FromMinutes(1), QueueLimit = 0 }));
});

builder.Services.AddControllersWithViews(options =>
{
    // CSRF protection on every POST/PUT/DELETE.
    options.Filters.Add(new AutoValidateAntiforgeryTokenAttribute());
    options.Filters.AddService<CartCountFilter>();
});

builder.Services.Configure<ForwardedHeadersOptions>(options =>
{
    options.ForwardedHeaders = ForwardedHeaders.XForwardedFor | ForwardedHeaders.XForwardedProto;
});

builder.Services.Configure<Microsoft.AspNetCore.Http.Features.FormOptions>(o => o.MultipartBodyLengthLimit = FileStorage.MaxBytes * 2);

var app = builder.Build();

// ---------------------------------------------------------------- database
using (var scope = app.Services.CreateScope())
{
    var initializer = scope.ServiceProvider.GetRequiredService<DatabaseInitializer>();
    await initializer.InitializeAsync();
}

// ---------------------------------------------------------------- pipeline
app.UseForwardedHeaders();
if (app.Environment.IsDevelopment())
{
    app.UseDeveloperExceptionPage();
}
else
{
    app.UseExceptionHandler("/Error");
    app.UseHsts();
}

app.UseStatusCodePagesWithReExecute("/Error/{0}");
app.UseMiddleware<SecurityHeadersMiddleware>();
app.UseHttpsRedirection();
app.UseStaticFiles();

app.UseRouting();
app.UseRateLimiter();
app.UseSession();
app.UseAuthentication();
app.UseAuthorization();

app.MapControllerRoute(
    name: "areas",
    pattern: "{area:exists}/{controller=Dashboard}/{action=Index}/{id?}");

app.MapControllerRoute(
    name: "default",
    pattern: "{controller=Home}/{action=Index}/{id?}");

app.Run();

/// <summary>Exposed for integration tests (WebApplicationFactory).</summary>
public partial class Program;
