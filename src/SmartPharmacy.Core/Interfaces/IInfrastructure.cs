namespace SmartPharmacy.Core.Interfaces;

/// <summary>Password hashing abstraction (implemented with ASP.NET Core Identity's PasswordHasher).</summary>
public interface IPasswordService
{
    string Hash(string password);
    PasswordCheck Verify(string hash, string password);

    /// <summary>Checks a password carried over from the PHP system (plain text, or bcrypt from password_hash).</summary>
    bool VerifyLegacy(string legacyValue, string password);
}

public enum PasswordCheck
{
    Failed,
    Success,
    SuccessRehashNeeded
}

/// <summary>Stores uploaded images under wwwroot.</summary>
public interface IFileStorage
{
    /// <summary>Validates and saves an image; returns its path relative to wwwroot.</summary>
    Task<Common.Result<string>> SaveImageAsync(Stream content, string originalFileName, long length, string folder, CancellationToken ct = default);

    void DeleteIfUploaded(string? relativePath);
}

/// <summary>Per-user shopping cart storage (session in the web app).</summary>
public interface ICartStore
{
    IReadOnlyDictionary<int, int> GetLines();
    void SetLines(IReadOnlyDictionary<int, int> lines);
    void Clear();
}

public interface IClock
{
    DateTime UtcNow { get; }
}
