using SmartPharmacy.Core.Entities;
using SmartPharmacy.Core.Enums;
using SmartPharmacy.Core.Models;
using Xunit;

namespace SmartPharmacy.Tests;

public class InventoryTests
{
    private static ProductInput Input(TestContext t) => new()
    {
        Name = "Panadol Extra", PackSize = "strip of 12 tablets", StockQuantity = 25, Form = "tablets", Price = 45.5m,
        Company = "GSK", ActiveIngredients = "paracetamol, caffeine", CategoryId = t.One<Category>(c => c.Slug == "general_purpose").Id,
        ManufactureDate = new DateOnly(2026, 1, 1), ExpiryDate = new DateOnly(2027, 1, 1)
    };

    [Fact]
    public async Task New_product_gets_the_next_code_and_opening_stock_history()
    {
        var t = new TestContext();
        var p101 = t.One<Pharmacy>(p => p.Code == "p101").Id;
        var result = await t.Inventory.CreateAsync(p101, Input(t), "pharmacy@smartpharmacy.com");

        Assert.True(result.Succeeded);
        var product = t.One<Product>(p => p.Id == result.Value);
        Assert.Equal("m118", product.Code); // PHP trigger rule: highest "m" number + 1
        var movement = t.Db.Table<StockMovement>().Single(m => m.ProductId == product.Id);
        Assert.Equal(StockMovementType.InitialStock, movement.Type);
        Assert.Equal(25, movement.BalanceAfter);
    }

    [Fact]
    public async Task Validation_rejects_bad_input()
    {
        var t = new TestContext();
        var p101 = t.One<Pharmacy>(p => p.Code == "p101").Id;
        var bad = Input(t);
        bad.Name = "";
        bad.Price = -1;
        bad.StockQuantity = -5;
        bad.ExpiryDate = new DateOnly(2025, 1, 1);
        var r = await t.Inventory.CreateAsync(p101, bad, "x");
        Assert.False(r.Succeeded);
        Assert.True(r.Errors.Count >= 4);
    }

    [Fact]
    public async Task Pharmacy_scope_prevents_reading_or_editing_other_pharmacies_products()
    {
        var t = new TestContext();
        var p102 = t.One<Pharmacy>(p => p.Code == "p102").Id;
        var calpol = t.One<Product>(p => p.Code == "m105").Id; // belongs to p101
        Assert.Null(await t.Inventory.GetForEditAsync(calpol, p102));
        Assert.False((await t.Inventory.UpdateAsync(calpol, Input(t), p102, "x")).Succeeded);
        Assert.False((await t.Inventory.DeleteAsync(calpol, p102)).Succeeded);
        Assert.False((await t.Inventory.AdjustStockAsync(calpol, 5, null, p102, "x")).Succeeded);
        Assert.NotNull(await t.Inventory.GetForEditAsync(calpol, null)); // admin
    }

    [Fact]
    public async Task Stock_adjustment_cannot_go_below_zero_and_is_recorded()
    {
        var t = new TestContext();
        var id = t.One<Product>(p => p.Code == "m116").Id; // 7
        Assert.False((await t.Inventory.AdjustStockAsync(id, -8, "damaged", null, "admin")).Succeeded);
        Assert.True((await t.Inventory.AdjustStockAsync(id, 20, "delivery", null, "admin")).Succeeded);
        Assert.Equal(27, t.One<Product>(p => p.Id == id).StockQuantity);
        var m = t.Db.Table<StockMovement>().Single(x => x.ProductId == id);
        Assert.Equal(StockMovementType.ManualAdjustment, m.Type);
        Assert.Equal("delivery", m.Note);
    }

    [Fact]
    public async Task Editing_quantity_records_a_movement_and_deleting_keeps_order_lines()
    {
        var t = new TestContext();
        var calpol = t.One<Product>(p => p.Code == "m105");
        var input = Input(t);
        input.Name = calpol.Name;
        input.StockQuantity = 50;
        Assert.True((await t.Inventory.UpdateAsync(calpol.Id, input, calpol.PharmacyId, "x")).Succeeded);
        Assert.Contains(t.Db.Table<StockMovement>(), m => m.ProductId == calpol.Id && m.QuantityChange == 36);

        var linesBefore = t.Db.Table<OrderItem>().Count(i => i.ItemName == "Calpol 650 mg tablet");
        Assert.True((await t.Inventory.DeleteAsync(calpol.Id, calpol.PharmacyId)).Succeeded);
        var lines = t.Db.Table<OrderItem>().Where(i => i.ItemName == "Calpol 650 mg tablet").ToList();
        Assert.Equal(linesBefore, lines.Count);
        Assert.All(lines, l => Assert.Null(l.ProductId));
    }

    [Fact]
    public async Task Summary_and_alerts_use_the_low_stock_and_expiry_rules()
    {
        var t = new TestContext();
        t.One<Product>(p => p.Code == "m116").ExpiryDate = new DateOnly(2027, 1, 15); // within 90 days of 2026-12-10
        t.One<Product>(p => p.Code == "m115").ExpiryDate = new DateOnly(2026, 11, 1); // expired

        var s = await t.Inventory.GetSummaryAsync(null);
        Assert.Equal(17, s.Products);
        Assert.Equal(2, s.LowStock); // m115 (9) and m116 (7)
        Assert.Equal(1, s.ExpiringSoon);
        Assert.Equal(1, s.Expired);
        var expiring = await t.Inventory.GetExpiringAsync(null, 90, 10);
        Assert.Equal(2, expiring.Count);
        Assert.Equal("m115", expiring[0].Code);

        var lowPage = await t.Inventory.ListAsync(new InventoryQuery(null, null, "low"));
        Assert.Equal(2, lowPage.TotalCount);
    }
}
