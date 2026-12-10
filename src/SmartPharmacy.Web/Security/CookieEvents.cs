using Microsoft.AspNetCore.Authentication;
using Microsoft.AspNetCore.Authentication.Cookies;
using SmartPharmacy.Business.Interfaces;

namespace SmartPharmacy.Web.Security;

/// <summary>
/// Cookie events: sends people to the right login page for the area they tried to open, and
/// re-checks the account periodically so a deleted or demoted account loses access.
/// </summary>
public sealed class CookieEvents : CookieAuthenticationEvents
{
    private const string LastCheckKey = "sp.lastcheck";
    private static readonly TimeSpan CheckInterval = TimeSpan.FromMinutes(2);

    public override Task RedirectToLogin(RedirectContext<CookieAuthenticationOptions> context)
    {
        var path = context.Request.Path;
        var login = path.StartsWithSegments("/Pharmacy") || path.StartsWithSegments("/Admin")
            ? "/Account/PharmacyLogin"
            : "/Account/Login";
        var returnUrl = context.Request.PathBase + context.Request.Path + context.Request.QueryString;
        context.RedirectUri = $"{login}?returnUrl={Uri.EscapeDataString(returnUrl)}";
        return base.RedirectToLogin(context);
    }

    public override async Task ValidatePrincipal(CookieValidatePrincipalContext context)
    {
        var user = context.Principal is null ? null : AppClaims.ToUser(context.Principal);
        if (user is null)
        {
            await Reject(context);
            return;
        }

        var now = DateTimeOffset.UtcNow;
        if (context.Properties.Items.TryGetValue(LastCheckKey, out var raw)
            && DateTimeOffset.TryParse(raw, out var last)
            && now - last < CheckInterval)
        {
            return;
        }

        var auth = context.HttpContext.RequestServices.GetRequiredService<IAuthService>();
        if (!await auth.IsStillValidAsync(user, context.HttpContext.RequestAborted))
        {
            await Reject(context);
            return;
        }

        context.Properties.Items[LastCheckKey] = now.ToString("O");
        context.ShouldRenew = true;
    }

    private static async Task Reject(CookieValidatePrincipalContext context)
    {
        context.RejectPrincipal();
        await context.HttpContext.SignOutAsync(AppClaims.Scheme);
    }
}
