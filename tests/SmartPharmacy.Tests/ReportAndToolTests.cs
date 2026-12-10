using SmartPharmacy.Business.Services;
using SmartPharmacy.Core.Common;
using SmartPharmacy.Core.Entities;
using SmartPharmacy.Core.Enums;
using SmartPharmacy.Core.Interfaces;
using SmartPharmacy.Core.Models;
using SmartPharmacy.Web.Infrastructure;
using Xunit;

namespace SmartPharmacy.Tests;

public class ReportAndToolTests
{
    [Fact]
    public async Task Sales_report_totals_match_the_order_lines()
    {
        var t = new TestContext();
        var p101 = t.One<Pharmacy>(p => p.Code == "p101").Id;
        var report = await t.Reports.GetSalesReportAsync(new SalesReportQuery(new DateOnly(2026, 3, 1), new DateOnly(2026, 3, 31), p101, null));
        Assert.Equal(6, report.LineCount);
        Assert.Equal(4, report.OrderCount);
        Assert.Equal(1086m, report.Revenue);
        Assert.Equal(31, report.DailyRevenue.Labels.Count);
        Assert.Equal(1086m, report.DailyRevenue.Values.Sum());
        Assert.Equal("Scalpe Plus Expert Anti Dandruff Shampoo", report.TopProducts[0].ItemName);
    }

    [Fact]
    public async Task Csv_export_escapes_commas_quotes_and_formulas()
    {
        var t = new TestContext();
        var report = await t.Reports.GetSalesReportAsync(new SalesReportQuery(new DateOnly(2026, 3, 1), new DateOnly(2026, 3, 31), null, null));
        var csv = t.Reports.ToCsv(report, "Test");
        Assert.Contains("Order No,Customer Email", csv);
        Assert.Contains("500002,sara@test.com", csv);
        Assert.Equal("\"a,b\"", ReportService.Escape("a,b"));
        Assert.Equal("\"say \"\"hi\"\"\"", ReportService.Escape("say \"hi\""));
        Assert.Equal("'=HYPERLINK(1)", ReportService.Escape("=HYPERLINK(1)"));
        Assert.Equal("-12.50", ReportService.Escape("-12.50"));
    }

    [Fact]
    public async Task Dashboards_show_real_figures()
    {
        var t = new TestContext();
        var admin = await t.Dashboard.GetAdminDashboardAsync();
        Assert.Equal(4, admin.Pharmacies);
        Assert.Equal(2, admin.Customers);
        Assert.Equal(17, admin.Products);
        Assert.Equal(5, admin.Orders);
        Assert.Equal(1356m, admin.Revenue);
        Assert.Equal(12, admin.MonthlyRevenue.Labels.Count);

        var p101 = t.One<Pharmacy>(p => p.Code == "p101").Id;
        var ph = (await t.Dashboard.GetPharmacyDashboardAsync(p101))!;
        Assert.Equal(4, ph.TotalOrders);
        Assert.Equal(5, ph.PendingLines);
        Assert.Equal(9, ph.Inventory.Products);
    }

    [Fact]
    public async Task Disease_predictor_ranks_by_matched_symptoms()
    {
        var t = new TestContext();
        var runny = t.One<Symptom>(s => s.Name == "runny nose").Id;
        var throat = t.One<Symptom>(s => s.Name == "sore throat").Id;
        var cough = t.One<Symptom>(s => s.Name == "cough").Id;
        var state = await t.Predictor.EvaluateAsync("fever less than 100.4 F", [runny, throat, cough]);
        Assert.Single(state.MainSymptoms);
        Assert.Equal(6, state.Symptoms.Count);
        Assert.Equal("Common Cold", state.Predictions[0].Disease); // 3 of 4
        Assert.Equal(3, state.Predictions[0].MatchedCount);
        Assert.DoesNotContain(state.Predictions, p => p.Disease == "Viral Fever");

        var unknown = await t.Predictor.EvaluateAsync("made up", [runny]);
        Assert.Empty(unknown.Predictions);
    }

    [Fact]
    public async Task Catalogue_search_finder_and_substitutes()
    {
        var t = new TestContext();
        var subs = await t.Catalog.SubstituteSearchAsync("paracetamol");
        Assert.Equal(2, subs.Count); // Crocin Cold and Flu Max, Calpol

        var cairo = await t.Catalog.FindPharmaciesAsync("Cairo");
        Assert.Single(cairo); // the admin account (also in Cairo) is not listed
        Assert.NotNull(cairo[0].Latitude);

        var general = await t.Catalog.BrowseAsync("general_purpose", null, "price", 1, 24);
        Assert.Equal(9, general.TotalCount);
        Assert.Equal(30m, general.Items[0].Price);

        var store = await t.Catalog.GetPharmacyStoreAsync("p103", null, null);
        Assert.Equal(4, store!.Products.Count);
        Assert.Null(await t.Catalog.GetPharmacyStoreAsync("p999", null, null));

        var calpol = t.One<Product>(p => p.Code == "m105").Id;
        var alternatives = await t.Catalog.GetAlternativesAsync(calpol, 4);
        Assert.Contains(alternatives, a => a.Code == "m103");
    }

    [Fact]
    public void Status_codes_round_trip_with_the_legacy_values()
    {
        Assert.Equal("out_for_delivery", OrderStatus.OutForDelivery.ToCode());
        Assert.Equal(OrderStatus.Cancelled, OrderStatusExtensions.FromCode("CANCELLED"));
        Assert.Equal(OrderStatus.Pending, OrderStatusExtensions.FromCode("garbage"));
        Assert.False(OrderStatusExtensions.TryParseCode("shipped", out _));
        foreach (var s in OrderStatusExtensions.All) Assert.Equal(s, OrderStatusExtensions.FromCode(s.ToCode()));
    }

    [Fact]
    public void Slug_matches_the_php_helper()
    {
        Assert.Equal("general_purpose", Slug.Create("  General Purpose! "));
        Assert.Equal("a_b_c", Slug.Create("A--B__C"));
        Assert.Equal("Medical Equipments", Slug.ToTitle("medical_equipments"));
    }

    [Fact]
    public void Password_service_hashes_and_accepts_only_plain_legacy_values()
    {
        var s = new PasswordService();
        var hash = s.Hash("Pa55word!");
        Assert.Equal(PasswordCheck.Success, s.Verify(hash, "Pa55word!"));
        Assert.Equal(PasswordCheck.Failed, s.Verify(hash, "pa55word!"));
        Assert.Equal(PasswordCheck.Failed, s.Verify("not-a-hash", "x"));
        Assert.True(s.VerifyLegacy("123456", "123456"));
        Assert.True(s.VerifyLegacy("123456", " 123456 ")); // PHP trimmed input
        Assert.False(s.VerifyLegacy("123456", "12345"));
        Assert.False(s.VerifyLegacy("$2y$10$abc", "$2y$10$abc"));
    }

    [Fact]
    public void Image_urls_are_encoded_and_local()
    {
        Assert.Equal("/images/medical%20equipments.jpg", DisplayFormatter.ImageUrl("images/medical equipments.jpg"));
        Assert.Equal("/images/logo.png", DisplayFormatter.ImageUrl(null));
        Assert.Equal("/a/%3Cscript%3E.png", DisplayFormatter.ImageUrl("/a/<script>.png"));
    }
}
