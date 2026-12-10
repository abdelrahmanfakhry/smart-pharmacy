using SmartPharmacy.Core.Common;
using SmartPharmacy.Core.Interfaces;

namespace SmartPharmacy.Web.Infrastructure;

/// <summary>
/// Saves uploaded images under wwwroot/uploads/{folder}. The content is checked by its file signature
/// (not just the extension), the size is limited, and a random file name is used, so an upload can
/// never overwrite another file or be served as a script.
/// </summary>
public sealed class FileStorage : IFileStorage
{
    public const long MaxBytes = 5 * 1024 * 1024;
    private const string UploadRoot = "uploads";

    private static readonly Dictionary<string, byte[][]> Signatures = new(StringComparer.OrdinalIgnoreCase)
    {
        [".jpg"] = [[0xFF, 0xD8, 0xFF]],
        [".jpeg"] = [[0xFF, 0xD8, 0xFF]],
        [".png"] = [[0x89, 0x50, 0x4E, 0x47, 0x0D, 0x0A, 0x1A, 0x0A]],
        [".webp"] = [[0x52, 0x49, 0x46, 0x46]], // "RIFF" ... "WEBP" checked below
    };

    private static readonly HashSet<string> Folders = new(StringComparer.OrdinalIgnoreCase) { "products", "categories" };

    private readonly IWebHostEnvironment _env;
    private readonly ILogger<FileStorage> _logger;

    public FileStorage(IWebHostEnvironment env, ILogger<FileStorage> logger)
    {
        _env = env;
        _logger = logger;
    }

    public async Task<Result<string>> SaveImageAsync(Stream content, string originalFileName, long length, string folder, CancellationToken ct = default)
    {
        if (!Folders.Contains(folder)) throw new ArgumentException("Unknown upload folder.", nameof(folder));
        if (length <= 0) return Result<string>.Failure("The selected file is empty.");
        if (length > MaxBytes) return Result<string>.Failure("Images must be 5 MB or smaller.");

        var ext = Path.GetExtension(originalFileName ?? string.Empty).ToLowerInvariant();
        if (!Signatures.TryGetValue(ext, out var signatures))
            return Result<string>.Failure("Image must be JPG, JPEG, PNG, or WEBP.");

        var header = new byte[12];
        var read = await content.ReadAtLeastAsync(header, header.Length, throwOnEndOfStream: false, ct);
        var matches = signatures.Any(sig => read >= sig.Length && header.AsSpan(0, sig.Length).SequenceEqual(sig));
        if (matches && ext == ".webp") matches = read >= 12 && header.AsSpan(8, 4).SequenceEqual("WEBP"u8);
        if (!matches) return Result<string>.Failure("The file content is not a valid image.");

        var fileName = $"{Guid.NewGuid():N}{(ext == ".jpeg" ? ".jpg" : ext)}";
        var directory = Path.Combine(_env.WebRootPath, UploadRoot, folder);
        Directory.CreateDirectory(directory);
        var fullPath = Path.Combine(directory, fileName);

        await using (var target = new FileStream(fullPath, FileMode.CreateNew, FileAccess.Write, FileShare.None, 81920, useAsync: true))
        {
            await target.WriteAsync(header.AsMemory(0, read), ct);
            await content.CopyToAsync(target, ct);
        }

        return Result<string>.Success($"{UploadRoot}/{folder}/{fileName}");
    }

    public void DeleteIfUploaded(string? relativePath)
    {
        if (string.IsNullOrWhiteSpace(relativePath) || !relativePath.StartsWith(UploadRoot + "/", StringComparison.Ordinal)) return;

        var root = Path.GetFullPath(Path.Combine(_env.WebRootPath, UploadRoot));
        var full = Path.GetFullPath(Path.Combine(_env.WebRootPath, relativePath));
        if (!full.StartsWith(root + Path.DirectorySeparatorChar, StringComparison.Ordinal)) return;

        try
        {
            if (File.Exists(full)) File.Delete(full);
        }
        catch (IOException ex)
        {
            _logger.LogWarning(ex, "Could not delete uploaded file {Path}", relativePath);
        }
    }
}
