using Microsoft.AspNetCore.Mvc;
using SmartPharmacy.Core.Common;

namespace SmartPharmacy.Web.Controllers;

/// <summary>Base controller: flash messages (shown as toasts) and result helpers.</summary>
public abstract class AppController : Controller
{
    public const string FlashSuccess = "flash.success";
    public const string FlashError = "flash.error";

    protected void Success(string message) => TempData[FlashSuccess] = message;

    protected void Error(string message) => TempData[FlashError] = message;

    protected void Flash(Result result, string successMessage)
    {
        if (result.Succeeded) Success(successMessage);
        else Error(string.Join(" ", result.Errors));
    }

    /// <summary>Copies business errors into ModelState so the form shows them.</summary>
    protected void AddErrors(Result result)
    {
        foreach (var error in result.Errors) ModelState.AddModelError(string.Empty, error);
    }

    /// <summary>Redirects to a local URL only (prevents open redirects), otherwise to the fallback.</summary>
    protected IActionResult RedirectToLocal(string? returnUrl, string fallback) =>
        !string.IsNullOrEmpty(returnUrl) && Url.IsLocalUrl(returnUrl) ? LocalRedirect(returnUrl) : LocalRedirect(fallback);
}
