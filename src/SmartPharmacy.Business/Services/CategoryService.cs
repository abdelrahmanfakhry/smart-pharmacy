using SmartPharmacy.Business.Interfaces;
using SmartPharmacy.Business.Validation;
using SmartPharmacy.Core.Common;
using SmartPharmacy.Core.Entities;
using SmartPharmacy.Core.Interfaces;
using SmartPharmacy.Core.Models;

namespace SmartPharmacy.Business.Services;

public sealed class CategoryService : ICategoryService
{
    private readonly IUnitOfWork _uow;
    private readonly IQueryExecutor _q;

    public CategoryService(IUnitOfWork uow, IQueryExecutor q)
    {
        _uow = uow;
        _q = q;
    }

    private IQueryable<CategoryDto> Project(IQueryable<Category> source) => source.Select(c => new CategoryDto(
        c.Id,
        c.Name,
        c.Slug,
        c.ImagePath ?? BusinessRules.DefaultImage,
        c.Description ?? BusinessRules.DefaultCategoryDescription,
        c.SortOrder,
        c.IsActive,
        c.Products.Count));

    public async Task<IReadOnlyList<CategoryDto>> GetActiveAsync(CancellationToken ct = default) =>
        await _q.ToListAsync(Project(_uow.Categories.Query().Where(c => c.IsActive).OrderBy(c => c.SortOrder).ThenBy(c => c.Name)), ct);

    public async Task<IReadOnlyList<CategoryDto>> ListAsync(string? search, CancellationToken ct = default)
    {
        var query = _uow.Categories.Query();
        var s = Guard.Clean(search);
        if (s is not null)
            query = query.Where(c => c.Name.Contains(s) || c.Slug.Contains(s) || (c.Description != null && c.Description.Contains(s)));
        return await _q.ToListAsync(Project(query.OrderBy(c => c.SortOrder).ThenBy(c => c.Name)), ct);
    }

    public Task<CategoryDto?> GetBySlugAsync(string slug, CancellationToken ct = default) =>
        _q.FirstOrDefaultAsync(Project(_uow.Categories.Query().Where(c => c.Slug == slug)), ct);

    public Task<CategoryDto?> GetAsync(int id, CancellationToken ct = default) =>
        _q.FirstOrDefaultAsync(Project(_uow.Categories.Query().Where(c => c.Id == id)), ct);

    public async Task<Result<CategoryDto>> CreateAsync(CategoryInput input, CancellationToken ct = default)
    {
        var (name, slug, errors) = Normalize(input);
        if (errors.Count > 0) return Result<CategoryDto>.Failure(errors.ToArray());

        if (await _q.AnyAsync(_uow.Categories.Query().Where(c => c.Name == name), ct))
            return Result<CategoryDto>.Failure("Category name already exists.");
        if (await _q.AnyAsync(_uow.Categories.Query().Where(c => c.Slug == slug), ct))
            return Result<CategoryDto>.Failure("Category slug already exists.");

        var category = new Category
        {
            Name = name,
            Slug = slug,
            ImagePath = Guard.Clean(input.ImagePath) ?? BusinessRules.DefaultImage,
            Description = Guard.Clean(input.Description) ?? BusinessRules.DefaultCategoryDescription,
            SortOrder = input.SortOrder,
            IsActive = input.IsActive
        };
        _uow.Categories.Add(category);
        try
        {
            await _uow.SaveChangesAsync(ct);
        }
        catch (Exception ex) when (_uow.IsUniqueConstraintViolation(ex))
        {
            return Result<CategoryDto>.Failure("Category name or slug already exists.");
        }

        return Result<CategoryDto>.Success((await GetAsync(category.Id, ct))!);
    }

    public async Task<Result> UpdateAsync(int id, CategoryInput input, CancellationToken ct = default)
    {
        var category = await _uow.Categories.FindAsync(id, ct);
        if (category is null) return Result.Failure("Category record was not found.");

        var (name, slug, errors) = Normalize(input);
        if (errors.Count > 0) return Result.Failure(errors);

        if (await _q.AnyAsync(_uow.Categories.Query().Where(c => c.Name == name && c.Id != id), ct))
            return Result.Failure("Category name already exists.");
        if (await _q.AnyAsync(_uow.Categories.Query().Where(c => c.Slug == slug && c.Id != id), ct))
            return Result.Failure("Category slug already exists.");

        category.Name = name;
        category.Slug = slug;
        category.ImagePath = Guard.Clean(input.ImagePath) ?? category.ImagePath ?? BusinessRules.DefaultImage;
        category.Description = Guard.Clean(input.Description) ?? BusinessRules.DefaultCategoryDescription;
        category.SortOrder = input.SortOrder;
        category.IsActive = input.IsActive;

        try
        {
            await _uow.SaveChangesAsync(ct);
        }
        catch (Exception ex) when (_uow.IsUniqueConstraintViolation(ex))
        {
            return Result.Failure("Category name or slug already exists.");
        }
        return Result.Success();
    }

    public async Task<Result> DeleteAsync(int id, CancellationToken ct = default)
    {
        var category = await _uow.Categories.FindAsync(id, ct);
        if (category is null) return Result.Failure("Category record was not found.");

        var used = await _q.CountAsync(_uow.Products.Query().Where(p => p.CategoryId == id), ct);
        if (used > 0)
            return Result.Failure($"This category is used by {used} product(s). Move those products or hide the category instead.");

        _uow.Categories.Remove(category);
        await _uow.SaveChangesAsync(ct);
        return Result.Success();
    }

    public async Task<Result> SetActiveAsync(int id, bool isActive, CancellationToken ct = default)
    {
        var category = await _uow.Categories.FindAsync(id, ct);
        if (category is null) return Result.Failure("Category record was not found.");
        category.IsActive = isActive;
        await _uow.SaveChangesAsync(ct);
        return Result.Success();
    }

    public async Task<Result<CategoryDto>> GetOrCreateAsync(CategoryInput input, CancellationToken ct = default)
    {
        var slug = Slug.Create(string.IsNullOrWhiteSpace(input.Slug) ? input.Name : input.Slug);
        if (string.IsNullOrWhiteSpace(input.Name)) return Result<CategoryDto>.Failure("Please enter a category name.");
        if (slug.Length == 0) return Result<CategoryDto>.Failure("Please enter a valid category slug.");

        var existing = await GetBySlugAsync(slug, ct);
        if (existing is not null) return Result<CategoryDto>.Success(existing);

        var next = await _q.FirstOrDefaultAsync(
            _uow.Categories.Query().OrderByDescending(c => c.SortOrder).Select(c => (int?)c.SortOrder), ct);

        return await CreateAsync(input with { Slug = slug, SortOrder = (next ?? 0) + 1, IsActive = true }, ct);
    }

    private static (string Name, string Slug, List<string> Errors) Normalize(CategoryInput input)
    {
        var errors = new List<string>();
        var name = Guard.Required(input.Name);
        var slug = Slug.Create(string.IsNullOrWhiteSpace(input.Slug) ? name : input.Slug);
        if (name.Length == 0) errors.Add("Category name is required.");
        else if (slug.Length == 0) errors.Add("Category slug is invalid.");
        Guard.MaxLength(errors, name, 120, "Category name");
        Guard.MaxLength(errors, slug, 120, "Slug");
        Guard.MaxLength(errors, input.Description, 255, "Description");
        Guard.MaxLength(errors, input.ImagePath, 255, "Image path");
        return (name, slug, errors);
    }
}
