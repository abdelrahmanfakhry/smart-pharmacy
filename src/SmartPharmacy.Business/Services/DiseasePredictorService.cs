using SmartPharmacy.Business.Interfaces;
using SmartPharmacy.Business.Validation;
using SmartPharmacy.Core.Interfaces;
using SmartPharmacy.Core.Models;

namespace SmartPharmacy.Business.Services;

/// <summary>Port of customer_pages/disease_predictor.php: rank diseases by matched symptoms within a main symptom.</summary>
public sealed class DiseasePredictorService : IDiseasePredictorService
{
    private readonly IUnitOfWork _uow;
    private readonly IQueryExecutor _q;

    public DiseasePredictorService(IUnitOfWork uow, IQueryExecutor q)
    {
        _uow = uow;
        _q = q;
    }

    public async Task<PredictorState> EvaluateAsync(string? mainSymptom, IReadOnlyCollection<int> symptomIds, CancellationToken ct = default)
    {
        var mains = await _q.ToListAsync(_uow.SymptomDiseaseLinks.Query().Select(l => l.MainSymptom).Distinct().OrderBy(m => m), ct);

        var main = Guard.Clean(mainSymptom);
        if (main is null || !mains.Contains(main))
            return new PredictorState(mains, Array.Empty<SymptomOption>(), Array.Empty<DiseasePrediction>());

        var links = _uow.SymptomDiseaseLinks.Query().Where(l => l.MainSymptom == main);
        var symptoms = await _q.ToListAsync(links.Select(l => new { l.Symptom.Id, l.Symptom.Name }).Distinct().OrderBy(s => s.Name), ct);
        var options = symptoms.Select(s => new SymptomOption(s.Id, s.Name)).ToList();

        var valid = symptomIds.Where(id => options.Any(o => o.Id == id)).Distinct().ToList();
        if (valid.Count == 0) return new PredictorState(mains, options, Array.Empty<DiseasePrediction>());

        var matches = await _q.ToListAsync(links
            .GroupBy(l => new { l.DiseaseId, l.Disease.Name })
            .Select(g => new
            {
                g.Key.DiseaseId,
                g.Key.Name,
                Matched = g.Count(l => valid.Contains(l.SymptomId)),
                Total = g.Count()
            }), ct);

        var predictions = matches.Where(m => m.Matched > 0)
            .OrderByDescending(m => m.Matched).ThenBy(m => m.Name)
            .Select(m => new DiseasePrediction(m.DiseaseId, m.Name, m.Matched, m.Total))
            .ToList();
        return new PredictorState(mains, options, predictions);
    }
}
