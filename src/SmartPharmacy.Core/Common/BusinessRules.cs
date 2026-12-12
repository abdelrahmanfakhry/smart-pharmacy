namespace SmartPharmacy.Core.Common;

/// <summary>Business constants carried over from the PHP code.</summary>
public static class BusinessRules
{
    /// <summary>A product with this many units or fewer is "low stock" (PHP: med_qty &lt;= 10).</summary>
    public const int LowStockThreshold = 10;

    /// <summary>Products expiring within this many days are flagged on dashboards and reports.</summary>
    public const int ExpiryWarningDays = 90;

    /// <summary>Minimum password length (PHP registration rule).</summary>
    public const int MinPasswordLength = 6;

    public const string DefaultCountry = "Egypt";
    public const string DefaultCategoryDescription = "Browse products and featured items in this category.";
    public const string DefaultImage = "images/logo.png";
    public const string CurrencyCode = "EGP";
}
