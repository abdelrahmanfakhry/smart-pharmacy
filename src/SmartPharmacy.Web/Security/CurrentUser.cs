using SmartPharmacy.Core.Enums;
using SmartPharmacy.Core.Models;

namespace SmartPharmacy.Web.Security;

/// <summary>The signed-in user for the current request (read from the authentication cookie claims).</summary>
public sealed class CurrentUser
{
    private readonly Lazy<AuthenticatedUser?> _user;

    public CurrentUser(IHttpContextAccessor accessor) =>
        _user = new Lazy<AuthenticatedUser?>(() => accessor.HttpContext is { } ctx ? AppClaims.ToUser(ctx.User) : null);

    public AuthenticatedUser? User => _user.Value;
    public bool IsAuthenticated => User is not null;
    public bool IsCustomer => User?.Role == UserRole.Customer;
    public bool IsPharmacy => User?.Role == UserRole.Pharmacy;
    public bool IsAdmin => User?.Role == UserRole.Admin;

    /// <summary>Id of the signed-in user. Only call from actions protected by [Authorize].</summary>
    public int Id => User?.Id ?? throw new InvalidOperationException("No signed-in user.");

    public string Email => User?.Email ?? "anonymous";
    public string DisplayName => User?.DisplayName ?? string.Empty;
}
