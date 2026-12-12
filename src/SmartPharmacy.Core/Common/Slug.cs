using System.Text.RegularExpressions;

namespace SmartPharmacy.Core.Common;

/// <summary>Port of the PHP sp_slugify helper: lower-case, non-alphanumerics become "_".</summary>
public static partial class Slug
{
    public static string Create(string? value)
    {
        var lowered = (value ?? string.Empty).Trim().ToLowerInvariant();
        return NonAlphaNumeric().Replace(lowered, "_").Trim('_');
    }

    /// <summary>Fallback title for a slug without a category row, e.g. "general_purpose" → "General Purpose".</summary>
    public static string ToTitle(string? slug)
    {
        if (string.IsNullOrWhiteSpace(slug)) return string.Empty;
        var words = slug.Replace('_', ' ').Split(' ', StringSplitOptions.RemoveEmptyEntries);
        return string.Join(' ', words.Select(w => char.ToUpperInvariant(w[0]) + w[1..]));
    }

    [GeneratedRegex("[^a-z0-9]+")]
    private static partial Regex NonAlphaNumeric();
}
