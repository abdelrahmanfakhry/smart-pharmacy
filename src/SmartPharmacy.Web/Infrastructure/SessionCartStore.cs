using System.Text.Json;
using SmartPharmacy.Core.Interfaces;

namespace SmartPharmacy.Web.Infrastructure;

/// <summary>Keeps the cart (product id → quantity) in the ASP.NET Core session, like $_SESSION['cart'] in PHP.</summary>
public sealed class SessionCartStore : ICartStore
{
    private const string Key = "cart.v1";
    private readonly IHttpContextAccessor _accessor;

    public SessionCartStore(IHttpContextAccessor accessor) => _accessor = accessor;

    private ISession Session => _accessor.HttpContext?.Session ?? throw new InvalidOperationException("No active session.");

    public IReadOnlyDictionary<int, int> GetLines()
    {
        var json = Session.GetString(Key);
        if (string.IsNullOrEmpty(json)) return new Dictionary<int, int>();
        try
        {
            var lines = JsonSerializer.Deserialize<Dictionary<int, int>>(json) ?? new();
            return lines.Where(l => l.Key > 0 && l.Value > 0).ToDictionary(l => l.Key, l => l.Value);
        }
        catch (JsonException)
        {
            return new Dictionary<int, int>();
        }
    }

    public void SetLines(IReadOnlyDictionary<int, int> lines) => Session.SetString(Key, JsonSerializer.Serialize(lines));

    public void Clear() => Session.Remove(Key);
}
