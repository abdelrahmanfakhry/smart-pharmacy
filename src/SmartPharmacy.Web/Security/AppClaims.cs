using System.Security.Claims;
using SmartPharmacy.Core.Enums;
using SmartPharmacy.Core.Models;

namespace SmartPharmacy.Web.Security;

public static class Roles
{
    public const string Customer = nameof(UserRole.Customer);
    public const string Pharmacy = nameof(UserRole.Pharmacy);
    public const string Admin = nameof(UserRole.Admin);
}

public static class AppClaims
{
    public const string PharmacyCode = "sp:pharmacy_code";
    public const string Scheme = "SmartPharmacy";

    public static ClaimsPrincipal ToPrincipal(AuthenticatedUser user)
    {
        var claims = new List<Claim>
        {
            new(ClaimTypes.NameIdentifier, user.Id.ToString(System.Globalization.CultureInfo.InvariantCulture)),
            new(ClaimTypes.Name, user.DisplayName),
            new(ClaimTypes.Email, user.Email),
            new(ClaimTypes.Role, user.Role.ToString())
        };
        if (user.PharmacyCode is not null) claims.Add(new Claim(PharmacyCode, user.PharmacyCode));
        return new ClaimsPrincipal(new ClaimsIdentity(claims, Scheme));
    }

    public static AuthenticatedUser? ToUser(ClaimsPrincipal principal)
    {
        if (principal.Identity?.IsAuthenticated != true) return null;
        if (!int.TryParse(principal.FindFirstValue(ClaimTypes.NameIdentifier), out var id)) return null;
        if (!Enum.TryParse<UserRole>(principal.FindFirstValue(ClaimTypes.Role), out var role)) return null;
        return new AuthenticatedUser(id, principal.FindFirstValue(ClaimTypes.Email) ?? string.Empty,
            principal.FindFirstValue(ClaimTypes.Name) ?? string.Empty, role, principal.FindFirstValue(PharmacyCode));
    }
}
