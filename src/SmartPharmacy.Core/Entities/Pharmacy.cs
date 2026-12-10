namespace SmartPharmacy.Core.Entities;

/// <summary>
/// Pharmacy account (legacy table: pharmacy). A pharmacy flagged <see cref="IsAdmin"/>
/// signs in to the administration area instead of the pharmacy panel, as in the PHP system.
/// </summary>
public class Pharmacy : IHasPassword
{
    public int Id { get; set; }

    /// <summary>Public business code such as "p101" (legacy primary key p_id).</summary>
    public string Code { get; set; } = string.Empty;

    public string Username { get; set; } = string.Empty;
    public string Name { get; set; } = string.Empty;
    public string Email { get; set; } = string.Empty;
    public string? PasswordHash { get; set; }
    public string? LegacyPassword { get; set; }
    public bool IsAdmin { get; set; }
    public string? Address { get; set; }
    public string? City { get; set; }
    public string? ZipCode { get; set; }
    public string? Phone { get; set; }
    public decimal? Latitude { get; set; }
    public decimal? Longitude { get; set; }
    public string? MapsUrl { get; set; }
    public DateTime CreatedAt { get; set; } = DateTime.UtcNow;

    public ICollection<Product> Products { get; set; } = new List<Product>();
    public ICollection<OrderItem> OrderItems { get; set; } = new List<OrderItem>();

    public bool HasCoordinates => Latitude.HasValue && Longitude.HasValue && !(Latitude == 0 && Longitude == 0);

    /// <summary>Directions link: the stored maps URL, or one built from the coordinates.</summary>
    public string? DirectionsUrl => !string.IsNullOrWhiteSpace(MapsUrl)
        ? MapsUrl
        : HasCoordinates
            ? FormattableString.Invariant($"https://www.google.com/maps?q={Latitude},{Longitude}")
            : null;
}
