using SmartPharmacy.Core.Common;

namespace SmartPharmacy.Web.ViewModels;

/// <summary>Data for the shared pager partial.</summary>
public sealed record PagerViewModel(int Page, int TotalPages, int TotalCount, int PageSize, string ItemLabel = "items")
{
    public static PagerViewModel From<T>(PagedResult<T> page, string label = "items") =>
        new(page.Page, page.TotalPages, page.TotalCount, page.PageSize, label);

    public int FirstItem => TotalCount == 0 ? 0 : (Page - 1) * PageSize + 1;
    public int LastItem => Math.Min(Page * PageSize, TotalCount);
}

/// <summary>Data for a sortable table header link.</summary>
public sealed record SortHeaderViewModel(string Label, string Key, string? CurrentSort, bool CurrentDescending, string? CssClass = null);

public sealed record StatCardViewModel(string Label, string Value, string Icon, string Tone = "accent", string? Hint = null, string? Href = null);

public sealed record EmptyStateViewModel(string Icon, string Title, string Message, string? ActionText = null, string? ActionHref = null);
