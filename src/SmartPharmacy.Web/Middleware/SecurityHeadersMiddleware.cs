using System.Security.Cryptography;

namespace SmartPharmacy.Web.Middleware;

/// <summary>
/// Adds security headers, including a Content-Security-Policy with a per-request nonce.
/// Inline scripts must carry nonce="@Context.GetCspNonce()".
/// </summary>
public sealed class SecurityHeadersMiddleware
{
    public const string NonceKey = "csp-nonce";
    private readonly RequestDelegate _next;

    public SecurityHeadersMiddleware(RequestDelegate next) => _next = next;

    public Task Invoke(HttpContext context)
    {
        // Error pages re-execute the pipeline on the same request: keep the first nonce and headers.
        if (context.Items.ContainsKey(NonceKey)) return _next(context);

        var nonce = Convert.ToBase64String(RandomNumberGenerator.GetBytes(16));
        context.Items[NonceKey] = nonce;

        context.Response.OnStarting(() =>
        {
            var h = context.Response.Headers;
            h["X-Content-Type-Options"] = "nosniff";
            h["X-Frame-Options"] = "DENY";
            h["Referrer-Policy"] = "strict-origin-when-cross-origin";
            h["Permissions-Policy"] = "camera=(), microphone=(), geolocation=(self), payment=()";
            h["Cross-Origin-Opener-Policy"] = "same-origin";
            h["Content-Security-Policy"] =
                "default-src 'self'; " +
                $"script-src 'self' 'nonce-{nonce}'; " +
                "style-src 'self' 'unsafe-inline'; " +
                "img-src 'self' data: blob: https://*.tile.openstreetmap.org; " +
                "font-src 'self'; connect-src 'self'; " +
                "frame-ancestors 'none'; form-action 'self'; base-uri 'self'; object-src 'none'";
            return Task.CompletedTask;
        });

        return _next(context);
    }
}

public static class CspExtensions
{
    public static string GetCspNonce(this HttpContext context) =>
        context.Items.TryGetValue(SecurityHeadersMiddleware.NonceKey, out var v) ? (string)v! : string.Empty;
}
