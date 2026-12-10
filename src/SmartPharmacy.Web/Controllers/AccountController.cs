using Microsoft.AspNetCore.Authentication;
using Microsoft.AspNetCore.Authorization;
using Microsoft.AspNetCore.Mvc;
using Microsoft.AspNetCore.RateLimiting;
using SmartPharmacy.Business.Interfaces;
using SmartPharmacy.Core.Enums;
using SmartPharmacy.Core.Models;
using SmartPharmacy.Web.Security;
using SmartPharmacy.Web.ViewModels;

namespace SmartPharmacy.Web.Controllers;

/// <summary>Sign-in, registration and sign-out (customer_login.php, register.php, pharmacy_pages/login.php, logout.php).</summary>
public sealed class AccountController : AppController
{
    private readonly IAuthService _auth;
    private readonly CurrentUser _user;

    public AccountController(IAuthService auth, CurrentUser user)
    {
        _auth = auth;
        _user = user;
    }

    // ---------------------------------------------------------------- customer

    [HttpGet, AllowAnonymous]
    public IActionResult Login(string? returnUrl)
    {
        if (_user.IsAuthenticated) return Redirect(HomeFor(_user.User!.Role));
        return View(new LoginViewModel { ReturnUrl = returnUrl });
    }

    [HttpPost, AllowAnonymous, EnableRateLimiting("auth")]
    public async Task<IActionResult> Login(LoginViewModel model, CancellationToken ct)
    {
        if (!ModelState.IsValid) return View(model);

        var result = await _auth.SignInCustomerAsync(model.Email, model.Password, ct);
        if (!result.Succeeded)
        {
            AddErrors(result);
            model.Password = string.Empty;
            return View(model);
        }

        await SignInAsync(result.Value!, model.RememberMe);
        return RedirectToLocal(model.ReturnUrl, "/Shop");
    }

    [HttpGet, AllowAnonymous]
    public IActionResult Register()
    {
        if (_user.IsAuthenticated) return Redirect(HomeFor(_user.User!.Role));
        return View(new RegisterViewModel());
    }

    [HttpPost, AllowAnonymous, EnableRateLimiting("auth")]
    public async Task<IActionResult> Register(RegisterViewModel model, CancellationToken ct)
    {
        if (!ModelState.IsValid) return View(model);

        var result = await _auth.RegisterCustomerAsync(new CustomerRegistration
        {
            FirstName = model.FirstName,
            LastName = model.LastName,
            Username = model.Username,
            Email = model.Email,
            Password = model.Password,
            Phone = model.Phone,
            City = model.City,
            Country = model.Country,
            ZipCode = model.ZipCode,
            Address = model.Address
        }, ct);

        if (!result.Succeeded)
        {
            AddErrors(result);
            return View(model);
        }

        await SignInAsync(result.Value!, persistent: false);
        Success($"Welcome to Smart Pharmacy, {result.Value!.DisplayName}!");
        return LocalRedirect("/Shop");
    }

    // ---------------------------------------------------------------- pharmacy / admin

    [HttpGet, AllowAnonymous]
    public IActionResult PharmacyLogin(string? returnUrl)
    {
        if (_user.IsAuthenticated) return Redirect(HomeFor(_user.User!.Role));
        return View(new LoginViewModel { ReturnUrl = returnUrl });
    }

    [HttpPost, AllowAnonymous, EnableRateLimiting("auth")]
    public async Task<IActionResult> PharmacyLogin(LoginViewModel model, CancellationToken ct)
    {
        if (!ModelState.IsValid) return View(model);

        var result = await _auth.SignInPharmacyAsync(model.Email, model.Password, ct);
        if (!result.Succeeded)
        {
            AddErrors(result);
            model.Password = string.Empty;
            return View(model);
        }

        await SignInAsync(result.Value!, model.RememberMe);
        var home = HomeFor(result.Value!.Role);
        // Only follow returnUrl into the area this account may use.
        var returnUrl = model.ReturnUrl is not null && model.ReturnUrl.StartsWith(home, StringComparison.OrdinalIgnoreCase) ? model.ReturnUrl : null;
        return RedirectToLocal(returnUrl, home);
    }

    // ---------------------------------------------------------------- common

    [HttpPost, Authorize]
    public async Task<IActionResult> Logout()
    {
        var wasStaff = !_user.IsCustomer;
        HttpContext.Session.Clear();
        await HttpContext.SignOutAsync(AppClaims.Scheme);
        return RedirectToAction(wasStaff ? nameof(PharmacyLogin) : nameof(Login));
    }

    [HttpGet, AllowAnonymous]
    public IActionResult AccessDenied()
    {
        Response.StatusCode = StatusCodes.Status403Forbidden;
        return View("~/Views/Error/Error.cshtml", new ErrorViewModel(403, HttpContext.TraceIdentifier));
    }

    private async Task SignInAsync(AuthenticatedUser user, bool persistent)
    {
        // New session for the new identity (no cart or data carried over from another user).
        HttpContext.Session.Clear();
        await HttpContext.SignInAsync(AppClaims.Scheme, AppClaims.ToPrincipal(user), new AuthenticationProperties
        {
            IsPersistent = persistent,
            AllowRefresh = true
        });
    }

    private static string HomeFor(UserRole role) => role switch
    {
        UserRole.Admin => "/Admin",
        UserRole.Pharmacy => "/Pharmacy",
        _ => "/Shop"
    };
}
