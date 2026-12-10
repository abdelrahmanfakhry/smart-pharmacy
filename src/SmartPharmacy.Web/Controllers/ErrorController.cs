using System.Diagnostics;
using Microsoft.AspNetCore.Diagnostics;
using Microsoft.AspNetCore.Mvc;

namespace SmartPharmacy.Web.Controllers;

/// <summary>Central error pages. Unhandled exceptions are logged here; users see a friendly page with a reference id.</summary>
[ApiExplorerSettings(IgnoreApi = true)]
public sealed class ErrorController : Controller
{
    private readonly ILogger<ErrorController> _logger;

    public ErrorController(ILogger<ErrorController> logger) => _logger = logger;

    [Route("/Error")]
    public IActionResult Index()
    {
        var feature = HttpContext.Features.Get<IExceptionHandlerPathFeature>();
        var requestId = Activity.Current?.Id ?? HttpContext.TraceIdentifier;
        if (feature?.Error is not null)
            _logger.LogError(feature.Error, "Unhandled exception on {Path} (request {RequestId})", feature.Path, requestId);

        Response.StatusCode = StatusCodes.Status500InternalServerError;
        return View("Error", new ErrorViewModel(500, requestId));
    }

    [Route("/Error/{code:int}")]
    public IActionResult Status(int code)
    {
        var requestId = Activity.Current?.Id ?? HttpContext.TraceIdentifier;
        return View("Error", new ErrorViewModel(code, requestId));
    }
}

public sealed record ErrorViewModel(int StatusCode, string RequestId)
{
    public string Title => StatusCode switch
    {
        400 => "Bad request",
        403 => "Access denied",
        404 => "Page not found",
        429 => "Too many attempts",
        _ => "Something went wrong"
    };

    public string Message => StatusCode switch
    {
        400 => "The request could not be processed. Please go back and try again.",
        403 => "You do not have permission to open this page.",
        404 => "The page you are looking for does not exist or was moved.",
        429 => "Too many attempts in a short time. Please wait a minute and try again.",
        _ => "An unexpected error occurred. The problem has been logged."
    };
}
