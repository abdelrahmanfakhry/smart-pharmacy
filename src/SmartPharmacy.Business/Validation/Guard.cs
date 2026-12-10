using System.Net.Mail;

namespace SmartPharmacy.Business.Validation;

/// <summary>Server-side validation helpers shared by the services.</summary>
internal static class Guard
{
    public static string? Clean(string? value) => string.IsNullOrWhiteSpace(value) ? null : value.Trim();

    public static string Required(string? value) => (value ?? string.Empty).Trim();

    public static bool IsEmail(string? value)
    {
        if (string.IsNullOrWhiteSpace(value) || value.Length > 120) return false;
        try
        {
            var address = new MailAddress(value.Trim());
            return address.Address == value.Trim() && address.Host.Contains('.');
        }
        catch (FormatException)
        {
            return false;
        }
    }

    public static void MaxLength(List<string> errors, string? value, int max, string field)
    {
        if (value is not null && value.Length > max) errors.Add($"{field} must be {max} characters or fewer.");
    }

    public static bool IsValidLatitude(decimal? lat) => lat is null || (lat >= -90 && lat <= 90);

    public static bool IsValidLongitude(decimal? lng) => lng is null || (lng >= -180 && lng <= 180);

    /// <summary>Only http(s) URLs are stored, so a javascript: URL can never be rendered as a link.</summary>
    public static bool IsSafeUrl(string? url) =>
        url is null
        || (Uri.TryCreate(url, UriKind.Absolute, out var uri) && (uri.Scheme == Uri.UriSchemeHttps || uri.Scheme == Uri.UriSchemeHttp));
}
