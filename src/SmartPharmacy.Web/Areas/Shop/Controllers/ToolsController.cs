using Microsoft.AspNetCore.Mvc;
using SmartPharmacy.Business.Interfaces;
using SmartPharmacy.Web.ViewModels;

namespace SmartPharmacy.Web.Areas.Shop.Controllers;

/// <summary>Health tools: substitute search and disease predictor (substitute_search.php, disease_predictor.php).</summary>
public sealed class ToolsController : ShopController
{
    private readonly ICatalogService _catalog;
    private readonly IDiseasePredictorService _predictor;

    public ToolsController(ICatalogService catalog, IDiseasePredictorService predictor)
    {
        _catalog = catalog;
        _predictor = predictor;
    }

    public async Task<IActionResult> Substitutes(string? q, CancellationToken ct) =>
        View(new SubstituteViewModel
        {
            Query = q,
            Results = string.IsNullOrWhiteSpace(q) ? [] : await _catalog.SubstituteSearchAsync(q, ct)
        });

    [HttpGet]
    public async Task<IActionResult> Predictor(CancellationToken ct) =>
        View(new PredictorViewModel { Selected = [], State = await _predictor.EvaluateAsync(null, [], ct) });

    [HttpPost]
    public async Task<IActionResult> Predictor(string? category, int[]? symp, CancellationToken ct)
    {
        var selected = symp ?? [];
        return View(new PredictorViewModel
        {
            MainSymptom = category,
            Selected = selected,
            State = await _predictor.EvaluateAsync(category, selected, ct)
        });
    }
}
