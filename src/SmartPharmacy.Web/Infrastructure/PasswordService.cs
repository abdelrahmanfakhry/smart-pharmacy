using System.Security.Cryptography;
using System.Text;
using Microsoft.AspNetCore.Identity;
using SmartPharmacy.Core.Interfaces;

namespace SmartPharmacy.Web.Infrastructure;

/// <summary>
/// Password hashing with ASP.NET Core Identity's <see cref="PasswordHasher{TUser}"/> (PBKDF2-HMAC-SHA512,
/// 100,000 iterations, random salt – the Identity v3 format).
/// </summary>
public sealed class PasswordService : IPasswordService
{
    private sealed class Account;

    private readonly PasswordHasher<Account> _hasher = new();
    private static readonly Account Instance = new();

    public string Hash(string password) => _hasher.HashPassword(Instance, password);

    public PasswordCheck Verify(string hash, string password)
    {
        try
        {
            return _hasher.VerifyHashedPassword(Instance, hash, password) switch
            {
                PasswordVerificationResult.Success => PasswordCheck.Success,
                PasswordVerificationResult.SuccessRehashNeeded => PasswordCheck.SuccessRehashNeeded,
                _ => PasswordCheck.Failed
            };
        }
        catch (FormatException)
        {
            return PasswordCheck.Failed;
        }
    }

    /// <summary>
    /// The PHP system stored most passwords in plain text and compared them directly. Those are
    /// accepted once (constant-time comparison) and then re-hashed by the caller. PHP bcrypt hashes
    /// ("$2y$...") are not supported, so such accounts need a password reset.
    /// </summary>
    public bool VerifyLegacy(string legacyValue, string password)
    {
        if (legacyValue.StartsWith("$2", StringComparison.Ordinal) || legacyValue.StartsWith("$argon", StringComparison.Ordinal))
            return false;

        // The PHP login trimmed the password before comparing.
        var a = Encoding.UTF8.GetBytes(legacyValue);
        var b = Encoding.UTF8.GetBytes(password.Trim());
        return CryptographicOperations.FixedTimeEquals(a, b);
    }
}
